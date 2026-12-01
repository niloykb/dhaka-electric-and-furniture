<?php

namespace App\Models;

use App\Models\Concerns\BelongsToShop;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['sale_id', 'shop_id', 'user_id', 'type', 'status', 'returned_value', 'new_items_value', 'balance', 'reason', 'decided_by', 'decided_at'])]
class SaleReturn extends Model
{
    use BelongsToShop;

    public const TYPES = ['return' => 'Return (refund)', 'exchange' => 'Exchange'];

    public const STATUSES = ['pending' => 'Pending approval', 'approved' => 'Approved', 'rejected' => 'Rejected'];

    protected function casts(): array
    {
        return ['returned_value' => 'decimal:2', 'new_items_value' => 'decimal:2', 'balance' => 'decimal:2', 'decided_at' => 'datetime'];
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(SaleReturnItem::class);
    }

    public function returnedItems(): HasMany
    {
        return $this->items()->where('direction', 'in');
    }

    public function newItems(): HasMany
    {
        return $this->items()->where('direction', 'out');
    }
}
