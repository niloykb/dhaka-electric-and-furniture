<?php

namespace App\Models;

use App\Models\Concerns\BelongsToShop;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['sale_id', 'shop_id', 'user_id', 'amount', 'type', 'method', 'note'])]
class Payment extends Model
{
    use BelongsToShop;

    public const TYPES = ['sale' => 'Sale', 'down_payment' => 'EMI down payment', 'installment' => 'EMI instalment', 'due' => 'Due collection', 'exchange' => 'Exchange difference', 'refund' => 'Refund'];

    public const METHODS = ['cash' => 'Cash', 'bkash' => 'bKash', 'nagad' => 'Nagad', 'card' => 'Card', 'bank' => 'Bank'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2'];
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    public function collector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
