<?php

namespace App\Models;

use App\Models\Concerns\BelongsToShop;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

#[Fillable(['invoice_no', 'shop_id', 'user_id', 'customer_id', 'payment_type', 'emi_plan_id', 'status', 'subtotal', 'discount', 'interest', 'total', 'upfront_amount', 'paid', 'due', 'note'])]
class Sale extends Model
{
    use BelongsToShop;

    public const STATUSES = ['completed' => 'Completed', 'pending' => 'Pending approval', 'rejected' => 'Rejected'];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2', 'discount' => 'decimal:2', 'interest' => 'decimal:2', 'total' => 'decimal:2', 'upfront_amount' => 'decimal:2',
            'paid' => 'decimal:2', 'due' => 'decimal:2',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function emiPlan(): BelongsTo
    {
        return $this->belongsTo(EmiPlan::class);
    }

    public function installments(): HasMany
    {
        return $this->hasMany(EmiInstallment::class)->orderBy('number');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->latest();
    }

    /** Deducts stock and marks the sale completed. Also used later when the owner approves a pending sale. */
    public function complete(): void
    {
        DB::transaction(function () {
            foreach ($this->items()->with('product')->get() as $item) {
                $stock = Stock::withoutGlobalScopes()
                    ->where('shop_id', $this->shop_id)
                    ->where('product_id', $item->product_id)
                    ->lockForUpdate()
                    ->first();

                if (! $stock || $stock->quantity < $item->quantity) {
                    throw ValidationException::withMessages([
                        'data.items' => "Not enough stock for {$item->product->name} (available: ".($stock->quantity ?? 0).').',
                    ]);
                }

                $stock->decrement('quantity', $item->quantity);
            }

            $upfront = (float) $this->upfront_amount;

            if ($upfront > 0) {
                $this->payments()->create([
                    'shop_id' => $this->shop_id,
                    'user_id' => $this->user_id,
                    'amount' => $upfront,
                    'type' => $this->payment_type === 'emi' ? 'down_payment' : 'sale',
                    'method' => 'cash',
                ]);
            }

            $this->update(['status' => 'completed', 'paid' => $upfront, 'due' => round($this->total - $upfront, 2)]);

            if ($this->payment_type === 'emi') {
                $this->createInstallments();
            }
        });
    }

    /** Splits the remaining amount into monthly instalments; the last one absorbs rounding. */
    protected function createInstallments(): void
    {
        $months = $this->emiPlan->months;
        $remaining = (float) $this->due;
        $monthly = round($remaining / $months, 2);

        for ($i = 1; $i <= $months; $i++) {
            $this->installments()->create([
                'number' => $i,
                'due_date' => now()->addMonthsNoOverflow($i)->toDateString(),
                'amount' => $i === $months ? round($remaining - $monthly * ($months - 1), 2) : $monthly,
            ]);
        }
    }
}
