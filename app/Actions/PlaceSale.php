<?php

namespace App\Actions;

use App\Models\Coupon;
use App\Models\EmiPlan;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use App\Support\Notifier;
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
        // Coupons are set by the owner, so they never count against the seller's discount limit.
        $coupon = filled($data['coupon_code'] ?? null) ? Coupon::findValid($data['coupon_code'], $subtotal - $discount) : null;
        $couponDiscount = $coupon?->discountFor($subtotal - $discount) ?? 0;
        $price = $subtotal - $discount - $couponDiscount;
        $paymentType = ($data['payment_type'] ?? 'cash') === 'emi' ? 'emi' : 'cash';
        $plan = null;
        $interest = 0;

        if ($paymentType === 'emi') {
            $plan = EmiPlan::where('is_active', true)->find($data['emi_plan_id'] ?? null)
                ?? throw ValidationException::withMessages(['data.emi_plan_id' => 'Choose an EMI plan.']);
            $upfront = (float) ($data['upfront_amount'] ?? 0);
            $minDown = $plan->minDownPayment($price);

            if ($upfront < $minDown || $upfront >= $price) {
                throw ValidationException::withMessages(['data.upfront_amount' => 'Down payment must be at least ৳'.number_format($minDown, 2).' and less than ৳'.number_format($price, 2).'.']);
            }

            $interest = $plan->terms($price, $upfront)['interest'];
        } else {
            // Partial payment (leaving a due) is only for authorized users; everyone else pays in full.
            $upfront = $user->can('ManageDue:Sale') && filled($data['upfront_amount'] ?? null) ? (float) $data['upfront_amount'] : $price;

            if ($upfront < 0 || $upfront > $price) {
                throw ValidationException::withMessages(['data.upfront_amount' => 'Paying now must be between 0 and ৳'.number_format($price, 2).'.']);
            }
        }

        if (($paymentType === 'emi' || $upfront < $price) && empty($data['customer_id'])) {
            throw ValidationException::withMessages(['data.customer_id' => 'A customer is required for EMI or due sales.']);
        }

        $total = $price + $interest;

        return DB::transaction(function () use ($data, $user, $shopId, $lines, $subtotal, $discount, $coupon, $couponDiscount, $interest, $total, $upfront, $paymentType, $plan, $needsApproval) {
            $sale = Sale::create([
                'shop_id' => $shopId,
                'user_id' => $user->id,
                'customer_id' => $data['customer_id'] ?? null,
                'payment_type' => $paymentType,
                'emi_plan_id' => $plan?->id,
                'coupon_id' => $coupon?->id,
                'status' => 'pending',
                'subtotal' => $subtotal,
                'discount' => $discount,
                'coupon_discount' => $couponDiscount,
                'interest' => $interest,
                'total' => $total,
                'upfront_amount' => $upfront,
                'paid' => 0,
                'due' => $total,
                'note' => $data['note'] ?? null,
            ]);
            $sale->update(['invoice_no' => sprintf('INV-%s-%05d', now()->format('ymd'), $sale->id)]);
            $sale->items()->createMany($lines);

            $coupon?->increment('used_count');

            if ($needsApproval) {
                Notifier::notifyOwners(
                    "Discount approval needed: {$sale->invoice_no}",
                    "{$user->name} gave a ৳".number_format($discount, 2).' discount (limit ৳'.number_format($user->discount_limit, 2).').',
                    $sale,
                );
            } else {
                $sale->complete(); // checks and deducts stock
            }

            return $sale;
        });
    }
}
