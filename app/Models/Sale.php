<?php

namespace App\Models;

use App\Models\Concerns\BelongsToShop;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

#[Fillable(['invoice_no', 'shop_id', 'user_id', 'customer_id', 'payment_type', 'status', 'subtotal', 'discount', 'total', 'paid', 'due', 'note'])]
class Sale extends Model
{
    use BelongsToShop;

    public const STATUSES = ['completed' => 'Completed', 'pending' => 'Pending approval', 'rejected' => 'Rejected'];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2', 'discount' => 'decimal:2', 'total' => 'decimal:2',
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

            $this->update(['status' => 'completed', 'paid' => $this->total, 'due' => 0]);
        });
    }
}
