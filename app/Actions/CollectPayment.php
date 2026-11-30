<?php

namespace App\Actions;

use App\Models\Payment;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CollectPayment
{
    public static function canCollect(Sale $sale, User $user): bool
    {
        return $sale->status === 'completed'
            && $sale->due > 0
            && $user->can($sale->payment_type === 'emi' ? 'Create:Payment' : 'ManageDue:Sale');
    }

    /** Records a payment on a sale. EMI payments are applied to the oldest unpaid instalments first. */
    public static function run(Sale $sale, float $amount, string $method, User $user, ?string $note = null): Payment
    {
        return DB::transaction(function () use ($sale, $amount, $method, $user, $note) {
            // Re-read with a lock; the "own shop" scope makes other shops' sales unreachable.
            $sale = Sale::whereKey($sale->id)->lockForUpdate()->firstOrFail();

            if (! self::canCollect($sale, $user)) {
                throw new AuthorizationException('You are not allowed to collect payment for this sale.');
            }

            if ($amount <= 0 || $amount > (float) $sale->due) {
                throw ValidationException::withMessages(['amount' => 'Amount must be more than 0 and at most the due ৳'.number_format($sale->due, 2).'.']);
            }

            $payment = $sale->payments()->create([
                'shop_id' => $sale->shop_id,
                'user_id' => $user->id,
                'amount' => $amount,
                'type' => $sale->payment_type === 'emi' ? 'installment' : 'due',
                'method' => $method,
                'note' => $note,
            ]);

            if ($sale->payment_type === 'emi') {
                $left = $amount;

                foreach ($sale->installments()->where('status', '!=', 'paid')->get() as $installment) {
                    $pay = min($left, $installment->amount - $installment->paid_amount);
                    $paid = round($installment->paid_amount + $pay, 2);
                    $isPaid = $paid >= (float) $installment->amount;
                    $installment->update(['paid_amount' => $paid, 'status' => $isPaid ? 'paid' : 'partial', 'paid_at' => $isPaid ? now() : null]);
                    $left = round($left - $pay, 2);

                    if ($left <= 0) {
                        break;
                    }
                }
            }

            $sale->update(['paid' => round($sale->paid + $amount, 2), 'due' => round($sale->due - $amount, 2)]);

            return $payment;
        });
    }
}
