<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'months', 'interest_rate', 'min_down_payment_percent', 'is_active'])]
class EmiPlan extends Model
{
    protected function casts(): array
    {
        return ['months' => 'integer', 'interest_rate' => 'decimal:2', 'min_down_payment_percent' => 'decimal:2', 'is_active' => 'boolean'];
    }

    public function label(): string
    {
        return "{$this->name} — {$this->months} months, {$this->interest_rate}% interest, min {$this->min_down_payment_percent}% down";
    }

    public function minDownPayment(float $price): float
    {
        return round($price * $this->min_down_payment_percent / 100, 2);
    }

    /** EMI terms for a price after discount and a down payment. */
    public function terms(float $price, float $downPayment): array
    {
        $financed = max(0, $price - $downPayment);
        $interest = round($financed * $this->interest_rate / 100, 2);
        $payable = $financed + $interest;

        return [
            'interest' => $interest,
            'payable' => $payable,
            'monthly' => $this->months ? round($payable / $this->months, 2) : 0,
        ];
    }
}
