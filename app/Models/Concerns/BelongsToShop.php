<?php

namespace App\Models\Concerns;

use App\Models\Shop;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * "Own shop only" rule: employees only see and create records for their own shop.
 * The owner sees every shop. Use this on shop-specific models (stock, sales, payments...).
 */
trait BelongsToShop
{
    public static function bootBelongsToShop(): void
    {
        static::addGlobalScope('shop', function (Builder $query) {
            $user = auth()->user();

            if ($user && ! $user->isOwner()) {
                $query->where($query->qualifyColumn('shop_id'), $user->shop_id);
            }
        });

        static::creating(function (Model $model) {
            $user = auth()->user();

            if ($user && ! $user->isOwner()) {
                $model->shop_id = $user->shop_id;
            }
        });
    }

    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }
}
