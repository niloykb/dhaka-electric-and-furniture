<?php

namespace App\Actions;

use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PlaceSale
{
    /**
     * Prices always come from the database, never from the form.
     * Discount above the seller's limit => sale is saved as "pending" for owner approval, stock untouched.
     */
    public static function run(array $data, User $user): Sale
    {
        $shopId = $user->isOwner() ? $data['shop_id'] : $user->shop_id;

        $quantities = collect($data['items'] ?? [])
            ->filter(fn ($item) => filled($item['product_id'] ?? null))
            ->groupBy('product_id')
            ->map(fn ($rows) => $rows->sum(fn ($row) => (int) $row['quantity']));

        if ($quantities->isEmpty()) {
            throw ValidationException::withMessages(['data.items' => 'Add at least one product.']);
        }

        $products = Product::whereIn('id', $quantities->keys())->where('is_active', true)->get()->keyBy('id');
        $lines = [];
        $subtotal = 0;

        foreach ($quantities as $productId => $quantity) {
            $product = $products[$productId] ?? null;

            if (! $product || $quantity < 1) {
                throw ValidationException::withMessages(['data.items' => 'Invalid product or quantity.']);
            }

            $lineTotal = $product->price * $quantity;
            $subtotal += $lineTotal;
            $lines[] = ['product_id' => $productId, 'quantity' => $quantity, 'unit_price' => $product->price, 'line_total' => $lineTotal];
        }

        $discount = (float) ($data['discount'] ?? 0);

        if ($discount < 0 || $discount > $subtotal) {
            throw ValidationException::withMessages(['data.discount' => 'Discount must be between 0 and the subtotal.']);
        }

        $needsApproval = ! $user->isOwner() && $discount > (float) $user->discount_limit;
        $total = $subtotal - $discount;

        return DB::transaction(function () use ($data, $user, $shopId, $lines, $subtotal, $discount, $total, $needsApproval) {
            $sale = Sale::create([
                'shop_id' => $shopId,
                'user_id' => $user->id,
                'customer_id' => $data['customer_id'] ?? null,
                'payment_type' => 'cash',
                'status' => 'pending',
                'subtotal' => $subtotal,
                'discount' => $discount,
                'total' => $total,
                'paid' => 0,
                'due' => $total,
                'note' => $data['note'] ?? null,
            ]);
            $sale->update(['invoice_no' => sprintf('INV-%s-%05d', now()->format('ymd'), $sale->id)]);
            $sale->items()->createMany($lines);

            if (! $needsApproval) {
                $sale->complete(); // checks and deducts stock
            }

            return $sale;
        });
    }
}
