<?php

namespace Tests\Feature;

use App\Actions\PlaceSale;
use App\Actions\ProcessReturn;
use App\Filament\Resources\SaleReturns\Pages\CreateSaleReturn;
use App\Filament\Resources\SaleReturns\Pages\ViewSaleReturn;
use App\Filament\Resources\Sales\Pages\CreateSale;
use App\Filament\Resources\Sales\Pages\ViewSale;
use App\Models\Sale;
use App\Models\Stock;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminPagesTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function user(string $email): User
    {
        return User::where('email', $email)->first();
    }

    private function pendingSale(): Sale
    {
        $employee = $this->user('employee1@dhaka.test');
        $this->actingAs($employee);

        return PlaceSale::run(['items' => [['product_id' => 3, 'quantity' => 1]], 'discount' => 1000], $employee);
    }

    /**
     * @return array<string, array{string, string, int}>
     */
    public static function pages(): array
    {
        return [
            'owner coupons' => ['owner@dhaka.test', '/admin/coupons', 200],
            'owner coupon create' => ['owner@dhaka.test', '/admin/coupons/create', 200],
            'owner returns' => ['owner@dhaka.test', '/admin/sale-returns', 200],
            'owner return create' => ['owner@dhaka.test', '/admin/sale-returns/create', 200],
            'employee coupons blocked' => ['employee1@dhaka.test', '/admin/coupons', 403],
            'employee returns' => ['employee1@dhaka.test', '/admin/sale-returns', 200],
            'employee return create' => ['employee1@dhaka.test', '/admin/sale-returns/create', 200],
            'employee payments' => ['employee1@dhaka.test', '/admin/payments', 200],
        ];
    }

    #[DataProvider('pages')]
    public function test_page_access(string $email, string $url, int $status): void
    {
        Stock::withoutGlobalScopes()->update(['quantity' => 10]);

        $this->actingAs($this->user($email))->get($url)->assertStatus($status);
    }

    public function test_owner_approves_pending_sale_from_the_sale_page(): void
    {
        Stock::withoutGlobalScopes()->update(['quantity' => 10]);
        $sale = $this->pendingSale();
        $owner = $this->user('owner@dhaka.test');
        $this->actingAs($owner);

        $this->get("/admin/sales/{$sale->id}")->assertOk()->assertSee('Approve discount');
        Livewire::test(ViewSale::class, ['record' => $sale->id])->callAction('approve')->assertHasNoActionErrors();

        $this->assertSame('completed', $sale->fresh()->status);
    }

    public function test_employee_cannot_see_approve_button(): void
    {
        Stock::withoutGlobalScopes()->update(['quantity' => 10]);
        $sale = $this->pendingSale();

        Livewire::test(ViewSale::class, ['record' => $sale->id])->assertActionHidden('approve');
    }

    public function test_sale_form_applies_coupon(): void
    {
        Stock::withoutGlobalScopes()->update(['quantity' => 10]);
        $employee = $this->user('employee1@dhaka.test');
        $this->actingAs($employee);

        Livewire::test(CreateSale::class)
            ->set('data.items', ['a' => ['product_id' => 2, 'quantity' => 1]])
            ->set('data.coupon_code', 'welcome500')
            ->assertSee('Coupon applied')
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertEquals(500, Sale::latest('id')->first()->coupon_discount);
    }

    public function test_return_created_from_form_and_approved_from_page(): void
    {
        Stock::withoutGlobalScopes()->update(['quantity' => 10]);
        $employee = $this->user('employee1@dhaka.test');
        $this->actingAs($employee);
        $sale = PlaceSale::run(['items' => [['product_id' => 3, 'quantity' => 2]], 'discount' => 0], $employee);

        Livewire::withQueryParams(['sale' => $sale->id])->test(CreateSaleReturn::class)
            ->assertSet('data.sale_id', $sale->id)
            ->set('data.returned_items', ['a' => ['sale_item_id' => $sale->items->first()->id, 'quantity' => 1]])
            ->set('data.reason', 'Noisy motor')
            ->assertSee('Refund the customer ৳4,200.00')
            ->call('create')
            ->assertHasNoFormErrors();

        $return = $sale->returns()->first();
        $this->assertSame('pending', $return->status);

        $this->actingAs($this->user('owner@dhaka.test'));
        Livewire::test(ViewSaleReturn::class, ['record' => $return->id])->callAction('approve')->assertHasNoActionErrors();

        $this->assertSame('approved', $return->fresh()->status);
        $this->assertTrue(ProcessReturn::isReturnable($sale));
    }
}
