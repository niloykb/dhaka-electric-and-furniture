<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

#[Fillable(['code', 'type', 'value', 'min_purchase', 'max_discount', 'max_uses', 'used_count', 'expires_at', 'is_active'])]
class Coupon extends Model
{
    public const TYPES = ['percent' => 'Percent (%)', 'fixed' => 'Fixed amount (BDT)'];

    protected function casts(): array
    {
        return [
            'value' => 'decimal:2', 'min_purchase' => 'decimal:2', 'max_discount' => 'decimal:2',
            'max_uses' => 'integer', 'used_count' => 'integer', 'expires_at' => 'date', 'is_active' => 'boolean',
        ];
    }

    protected function code(): Attribute
    {
        return Attribute::make(set: fn (string $value): string => strtoupper(trim($value)));
    }

    /**
     * Finds a usable coupon for the amount or fails with a form error.
     *
     * @throws ValidationException
     */
    public static function findValid(string $code, float $amount): self
    {
        $coupon = self::where('code', strtoupper(trim($code)))->first();

        $error = match (true) {
            ! $coupon, ! $coupon->is_active => 'This coupon does not exist or is not active.',
            $coupon->expires_at?->isBefore(today()) => 'This coupon has expired.',
            $coupon->max_uses !== null && $coupon->used_count >= $coupon->max_uses => 'This coupon has been fully used.',
            $amount < (float) $coupon->min_purchase => 'This coupon needs a minimum purchase of ৳'.number_format($coupon->min_purchase, 2).'.',
            default => null,
        };

        if ($error) {
            throw ValidationException::withMessages(['data.coupon_code' => $error]);
        }

        return $coupon;
    }

    public function discountFor(float $amount): float
    {
        $discount = $this->type === 'percent' ? $amount * $this->value / 100 : (float) $this->value;

        if ($this->max_discount !== null) {
            $discount = min($discount, (float) $this->max_discount);
        }

        return round(min($discount, $amount), 2);
    }
}
