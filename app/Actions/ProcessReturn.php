<?php

namespace App\Actions;

use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleReturn;
use App\Models\Stock;
use App\Models\User;
use App\Support\Notifier;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Returns and exchanges: anyone allowed can request, only the owner approves.
 * Approval puts returned items back in stock, takes exchange items out, and records the refund / extra payment.
 */
class ProcessReturn
{
    /**
     * @param  array{sale_id: int, type: string, reason: string, returned_items: array<array{sale_item_id: int, quantity: int}>, new_items?: array<array{product_id: int, quantity: int}>}  $data
     */
    public static function request(array $data, User $user): SaleReturn
    {
        $sale = Sale::with('items.product')->find($data['sale_id'] ?? null);

        if (! $sale || ! self::isReturnable($sale)) {
            throw ValidationException::withMessages(['data.sale_id' => 'Only completed, fully paid cash sales can be returned or exchanged.']);
        }

        $type = ($data['type'] ?? 'return') === 'exchange' ? 'exchange' : 'return';
        $lines = [];
        $returnedValue = 0;

        foreach (collect($data['returned_items'] ?? [])->filter(fn ($row) => filled($row['sale_item_id'] ?? null) && (int) ($row['quantity'] ?? 0) > 0) as $row) {
            $item = $sale->items->firstWhere('id', (int) $row['sale_item_id']);
            $quantity = (int) $row['quantity'];

            if (! $item || $quantity > $sale->returnableQuantity($item)) {
                throw ValidationException::withMessages(['data.returned_items' => 'Return quantity is more than what can still be returned'.($item ? " for {$item->product->name} (max {$sale->returnableQuantity($item)})." : '.')]);
            }

            $unitPrice = $sale->effectiveUnitPrice($item);
            $returnedValue += $unitPrice * $quantity;
            $lines[] = ['direction' => 'in', 'sale_item_id' => $item->id, 'product_id' => $item->product_id, 'quantity' => $quantity, 'unit_price' => $unitPrice];
        }

        if (! $lines) {
            throw ValidationException::withMessages(['data.returned_items' => 'Choose at least one item to return.']);
        }

        $newValue = 0;

        if ($type === 'exchange') {
            $newRows = collect($data['new_items'] ?? [])->filter(fn ($row) => filled($row['product_id'] ?? null) && (int) ($row['quantity'] ?? 0) > 0);

            if ($newRows->isEmpty()) {
                throw ValidationException::withMessages(['data.new_items' => 'Choose the product(s) given in exchange.']);
            }

            foreach ($newRows as $row) {
                $product = Product::where('is_active', true)->findOrFail($row['product_id']);
                $newValue += $product->price * (int) $row['quantity'];
                $lines[] = ['direction' => 'out', 'sale_item_id' => null, 'product_id' => $product->id, 'quantity' => (int) $row['quantity'], 'unit_price' => $product->price];
            }
        }

        $saleReturn = DB::transaction(function () use ($sale, $user, $type, $data, $returnedValue, $newValue, $lines) {
            $saleReturn = SaleReturn::create([
                'sale_id' => $sale->id,
                'shop_id' => $sale->shop_id,
                'user_id' => $user->id,
                'type' => $type,
                'status' => 'pending',
                'returned_value' => round($returnedValue, 2),
                'new_items_value' => round($newValue, 2),
                'balance' => round($newValue - $returnedValue, 2),
                'reason' => $data['reason'],
            ]);
            $saleReturn->items()->createMany($lines);

            return $saleReturn;
        });

        if ($user->isOwner()) {
            self::approve($saleReturn, $user);
        } else {
            Notifier::notifyOwners("{$saleReturn->type} request for {$sale->invoice_no}", "{$user->name}: {$saleReturn->reason}", $saleReturn);
        }

        return $saleReturn->refresh();
    }

    public static function isReturnable(Sale $sale): bool
    {
        return $sale->status === 'completed' && $sale->payment_type === 'cash' && (float) $sale->due === 0.0;
    }

    public static function approve(SaleReturn $saleReturn, User $owner): void
    {
        self::ensureOwnerAndPending($saleReturn, $owner);

        DB::transaction(function () use ($saleReturn, $owner) {
            foreach ($saleReturn->items()->with('product')->get() as $item) {
                $stock = Stock::withoutGlobalScopes()->lockForUpdate()
                    ->firstOrCreate(['shop_id' => $saleReturn->shop_id, 'product_id' => $item->product_id]);

                if ($item->direction === 'in') {
                    $stock->increment('quantity', $item->quantity);
                } elseif ($stock->quantity < $item->quantity) {
                    throw ValidationException::withMessages(['status' => "Not enough stock for {$item->product->name} (available: {$stock->quantity})."]);
                } else {
                    $stock->decrement('quantity', $item->quantity);
                }
            }

            if ((float) $saleReturn->balance !== 0.0) {
                $saleReturn->sale->payments()->create([
                    'shop_id' => $saleReturn->shop_id,
                    'user_id' => $saleReturn->user_id,
                    'amount' => $saleReturn->balance,
                    'type' => $saleReturn->balance > 0 ? 'exchange' : 'refund',
                    'method' => 'cash',
                    'note' => "Return #{$saleReturn->id}",
                ]);
            }

            $saleReturn->update(['status' => 'approved', 'decided_by' => $owner->id, 'decided_at' => now()]);
        });

        if ($saleReturn->user_id !== $owner->id) {
            Notifier::notify($saleReturn->requester, "Return #{$saleReturn->id} approved", self::balanceText($saleReturn), 'success', $saleReturn);
        }
    }

    public static function reject(SaleReturn $saleReturn, User $owner, ?string $reason = null): void
    {
        self::ensureOwnerAndPending($saleReturn, $owner);
        $saleReturn->update(['status' => 'rejected', 'decided_by' => $owner->id, 'decided_at' => now()]);
        Notifier::notify($saleReturn->requester, "Return #{$saleReturn->id} rejected", $reason ?: 'The owner rejected this request.', 'danger', $saleReturn);
    }

    public static function balanceText(SaleReturn $saleReturn): string
    {
        $balance = (float) $saleReturn->balance;

        return match (true) {
            $balance > 0 => 'Customer pays ৳'.number_format($balance, 2).'.',
            $balance < 0 => 'Refund the customer ৳'.number_format(-$balance, 2).'.',
            default => 'No money changes hands.',
        };
    }

    protected static function ensureOwnerAndPending(SaleReturn $saleReturn, User $owner): void
    {
        if (! $owner->isOwner()) {
            throw new AuthorizationException('Only the owner can approve or reject returns.');
        }

        if ($saleReturn->status !== 'pending') {
            throw ValidationException::withMessages(['status' => 'This request has already been decided.']);
        }
    }
}
