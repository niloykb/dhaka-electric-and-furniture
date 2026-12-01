<?php

namespace Tests\Feature;

use App\Actions\PlaceSale;
use App\Actions\ProcessReturn;
use App\Models\Coupon;
use App\Models\Customer;
use App\Models\EmiPlan;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Stock;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ApprovalsAndReturnsTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private User $owner;

    private User $employee;

    private Product $fan;

    private Product $tv;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::where('email', 'owner@dhaka.test')->first();
        $this->employee = User::where('email', 'employee1@dhaka.test')->first(); // Shop 1, limit ৳500
        $this->fan = Product::where('sku', 'EL-003')->first(); // ৳4,200
        $this->tv = Product::where('sku', 'EL-002')->first(); // ৳48,500
        Stock::withoutGlobalScopes()->update(['quantity' => 10]);
    }

    private function sell(User $user, Product $product, int $quantity, array $extra = []): Sale
    {
        $this->actingAs($user);

        return PlaceSale::run(array_merge([
            'shop_id' => 1,
            'items' => [['product_id' => $product->id, 'quantity' => $quantity]],
            'discount' => 0,
        ], $extra), $user);
    }

    private function stock(Product $product, int $shopId = 1): int
    {
        return Stock::withoutGlobalScopes()->where(['shop_id' => $shopId, 'product_id' => $product->id])->value('quantity');
    }

    public function test_discount_above_limit_waits_for_owner_and_approval_reduces_stock(): void
    {
        $sale = $this->sell($this->employee, $this->fan, 1, ['discount' => 1000]);

        $this->assertSame('pending', $sale->status);
        $this->assertSame(10, $this->stock($this->fan));
        $this->assertCount(1, $this->owner->notifications);

        $this->actingAs($this->owner);
        $sale->approve($this->owner);

        $this->assertSame('completed', $sale->fresh()->status);
        $this->assertSame(9, $this->stock($this->fan));
        $this->assertEquals(3200, $sale->fresh()->paid);
        $this->assertCount(1, $this->employee->fresh()->notifications);
    }

    public function test_rejected_sale_keeps_stock_and_releases_coupon(): void
    {
        $sale = $this->sell($this->employee, $this->tv, 1, ['discount' => 1000, 'coupon_code' => 'eid10']);
        $this->assertSame(1, Coupon::where('code', 'EID10')->value('used_count'));

        $this->actingAs($this->owner);
        $sale->reject($this->owner, 'Too much');

        $this->assertSame('rejected', $sale->fresh()->status);
        $this->assertSame(10, $this->stock($this->tv));
        $this->assertSame(0, Coupon::where('code', 'EID10')->value('used_count'));
    }

    public function test_coupon_discount_does_not_count_against_employee_limit(): void
    {
        // ৳48,500 − ৳300 manual = ৳48,200; EID10 = 10% capped at ৳3,000.
        $sale = $this->sell($this->employee, $this->tv, 1, ['discount' => 300, 'coupon_code' => 'EID10']);

        $this->assertSame('completed', $sale->status);
        $this->assertEquals(3000, $sale->coupon_discount);
        $this->assertEquals(45200, $sale->total);
    }

    public function test_invalid_coupons_are_rejected(): void
    {
        Coupon::create(['code' => 'OLD', 'type' => 'fixed', 'value' => 100, 'expires_at' => today()->subDay()]);

        foreach (['OLD' => 'expired', 'WELCOME500' => 'minimum purchase', 'NOPE' => 'does not exist'] as $code => $message) {
            try {
                $this->sell($this->employee, $this->fan, 1, ['coupon_code' => $code]); // ৳4,200 < WELCOME500 minimum ৳5,000
                $this->fail("Coupon {$code} should be rejected.");
            } catch (ValidationException $exception) {
                $this->assertStringContainsString($message, $exception->errors()['data.coupon_code'][0]);
            }
        }
    }

    public function test_employee_return_needs_owner_approval_then_restocks_and_refunds(): void
    {
        $sale = $this->sell($this->employee, $this->fan, 2, ['discount' => 400]); // ৳8,000 paid, effective ৳4,000 each
        $return = ProcessReturn::request([
            'sale_id' => $sale->id, 'type' => 'return', 'reason' => 'Broken',
            'returned_items' => [['sale_item_id' => $sale->items->first()->id, 'quantity' => 1]],
        ], $this->employee);

        $this->assertSame('pending', $return->status);
        $this->assertSame(8, $this->stock($this->fan));

        $this->expectException(AuthorizationException::class);
        ProcessReturn::approve($return, $this->employee);
    }

    public function test_owner_approves_return(): void
    {
        $sale = $this->sell($this->employee, $this->fan, 2, ['discount' => 400]);
        $return = ProcessReturn::request([
            'sale_id' => $sale->id, 'type' => 'return', 'reason' => 'Broken',
            'returned_items' => [['sale_item_id' => $sale->items->first()->id, 'quantity' => 1]],
        ], $this->employee);

        $this->actingAs($this->owner);
        ProcessReturn::approve($return, $this->owner);

        $this->assertSame('approved', $return->fresh()->status);
        $this->assertSame(9, $this->stock($this->fan));
        $this->assertEquals(-4000, $sale->payments()->where('type', 'refund')->value('amount'));
    }

    public function test_exchange_moves_both_items_and_charges_the_difference(): void
    {
        $sale = $this->sell($this->owner, $this->fan, 1);
        $return = ProcessReturn::request([
            'sale_id' => $sale->id, 'type' => 'exchange', 'reason' => 'Wants a TV',
            'returned_items' => [['sale_item_id' => $sale->items->first()->id, 'quantity' => 1]],
            'new_items' => [['product_id' => $this->tv->id, 'quantity' => 1]],
        ], $this->owner); // owner requests are approved immediately

        $this->assertSame('approved', $return->status);
        $this->assertSame(10, $this->stock($this->fan));
        $this->assertSame(9, $this->stock($this->tv));
        $this->assertEquals(44300, $sale->payments()->where('type', 'exchange')->value('amount'));
    }

    public function test_cannot_return_more_than_bought_including_pending_requests(): void
    {
        $sale = $this->sell($this->employee, $this->fan, 1);
        $request = fn () => ProcessReturn::request([
            'sale_id' => $sale->id, 'type' => 'return', 'reason' => 'x',
            'returned_items' => [['sale_item_id' => $sale->items->first()->id, 'quantity' => 1]],
        ], $this->employee);

        $request();
        $this->expectException(ValidationException::class);
        $request();
    }

    public function test_emi_sales_cannot_be_returned(): void
    {
        $customer = Customer::create(['name' => 'Rahim', 'phone' => '01700000000']);
        $sale = $this->sell($this->employee, $this->tv, 1, [
            'customer_id' => $customer->id, 'payment_type' => 'emi',
            'emi_plan_id' => EmiPlan::where('months', 6)->value('id'), 'upfront_amount' => 10000,
        ]);

        $this->assertFalse(ProcessReturn::isReturnable($sale));
    }
}
