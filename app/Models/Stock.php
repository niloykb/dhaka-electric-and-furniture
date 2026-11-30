<?php

namespace App\Models;

use App\Models\Concerns\BelongsToShop;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['shop_id', 'product_id', 'quantity', 'low_stock_alert'])]
class Stock extends Model
{
    use BelongsToShop;

    protected function casts(): array
    {
        return ['quantity' => 'integer', 'low_stock_alert' => 'integer'];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function isLow(): bool
    {
        return $this->quantity <= $this->low_stock_alert;
    }
}
