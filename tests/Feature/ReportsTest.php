<?php

namespace Tests\Feature;

use App\Actions\CollectPayment;
use App\Actions\PlaceSale;
use App\Filament\Resources\Payments\Pages\ListPayments;
use App\Filament\Resources\Sales\Pages\ListSales;
use App\Filament\Resources\Stocks\Pages\ListStocks;
use App\Filament\Widgets\ReportStats;
use App\Filament\Widgets\SellerPerformance;
use App\Models\Customer;
use App\Models\Sale;
use App\Models\Stock;
use App\Models\User;
use App\Support\ShopReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ReportsTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private User $owner;

    private User $employee1;

    private User $employee3;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::where('email', 'owner@dhaka.test')->first();
        $this->employee1 = User::where('email', 'employee1@dhaka.test')->first(); // Shop 1
        $this->employee3 = User::where('email', 'employee3@dhaka.test')->first(); // Shop 2
        Stock::withoutGlobalScopes()->update(['quantity' => 10, 'low_stock_alert' => 2]);

        // Shop 1: fan ৳4,200 − ৳200 = ৳4,000 cash; Shop 2: TV ৳48,500 with ৳20,000 paid now (due ৳28,500).
        $this->sell($this->employee1, ['items' => [['product_id' => 3, 'quantity' => 1]], 'discount' => 200]);
        $this->employee3->givePermissionTo('ManageDue:Sale');
        $customer = Customer::create(['name' => 'Karim', 'phone' => '01800000000']);
        $this->sell($this->employee3, ['items' => [['product_id' => 2, 'quantity' => 1]], 'customer_id' => $customer->id, 'upfront_amount' => 20000]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function sell(User $user, array $data): Sale
    {
        $this->actingAs($user);

        return PlaceSale::run(array_merge(['discount' => 0], $data), $user);
    }

    public function test_owner_sees_all_shops_and_can_filter_one(): void
    {
        $this->actingAs($this->owner);

        $all = ShopReport::fromFilters([], $this->owner);
        $this->assertSame(['count' => 2, 'total' => 52500.0, 'discount' => 200.0], $all->salesTotals());
        $this->assertSame(24000.0, $all->collected());
        $this->assertSame(28500.0, $all->outstandingDue());

        $shop2 = ShopReport::fromFilters(['shop_id' => 2], $this->owner);
        $this->assertSame(48500.0, $shop2->salesTotals()['total']);
        $this->assertSame(['sale' => 20000.0], $shop2->collectionsBy('type')->all());
    }

    public function test_employee_is_limited_to_own_shop_even_when_asking_for_another(): void
    {
        $this->actingAs($this->employee1);

        $report = ShopReport::fromFilters(['shop_id' => 2], $this->employee1);

        $this->assertSame(1, $report->shopId);
        $this->assertSame(4000.0, $report->salesTotals()['total']);
        $this->assertSame(0.0, $report->outstandingDue());
        $this->assertSame(['Employee 1'], $report->sellersQuery()->pluck('name')->all());
    }

    public function test_seller_report_counts_sales_and_collections_per_person(): void
    {
        $this->actingAs($this->employee3);
        CollectPayment::run(Sale::where('due', '>', 0)->first(), 8500, 'bkash', $this->employee3);
        $this->actingAs($this->owner);

        $sellers = ShopReport::fromFilters([], $this->owner)->sellersQuery()->get()->keyBy('name');

        $this->assertEquals(48500, $sellers['Employee 3']->sales_total);
        $this->assertEquals(28500, $sellers['Employee 3']->collected);
        $this->assertEquals(4000, $sellers['Employee 1']->collected);
    }

    public function test_date_range_excludes_other_days_and_fills_empty_days(): void
    {
        $this->actingAs($this->owner);
        Sale::withoutGlobalScopes()->first()->payments()->update(['created_at' => now()->subDays(3)]);

        $report = ShopReport::fromFilters(['startDate' => now()->subDays(4)->toDateString(), 'endDate' => today()->toDateString()], $this->owner);

        $this->assertCount(5, $report->dailyCollections());
        $this->assertSame(4000.0, $report->dailyCollections()[now()->subDays(3)->toDateString()]);
        $this->assertSame(20000.0, ShopReport::fromFilters([], $this->owner)->collected());
    }

    public function test_stock_value_and_low_stock(): void
    {
        $this->actingAs($this->owner);
        Stock::withoutGlobalScopes()->where(['shop_id' => 1, 'product_id' => 1])->update(['quantity' => 1]);

        $report = ShopReport::fromFilters(['shop_id' => 1], $this->owner);

        $this->assertSame(1, $report->lowStockQuery()->count());
        $this->assertGreaterThan(0, $report->stockValue());
    }

    public function test_owner_dashboard_and_printed_report(): void
    {
        $this->actingAs($this->owner)->get('/admin')->assertOk()->assertSee('Dashboard &amp; Reports', false);
        Livewire::test(ReportStats::class, ['pageFilters' => ['shop_id' => 2]])
            ->assertSee('৳48,500.00')->assertSee('৳28,500.00')->assertSee('Waiting for your approval');

        $this->actingAs($this->owner)->get('/admin/reports/print?shop_id=2')
            ->assertOk()->assertSee('Shop 2')->assertSee('48,500.00')->assertSee('Employee 3');
    }

    public function test_employee_dashboard_and_printed_report_stay_in_own_shop(): void
    {
        $this->actingAs($this->employee1)->get('/admin')->assertOk();
        Livewire::test(ReportStats::class, ['pageFilters' => ['shop_id' => 2]])
            ->assertSee('৳4,000.00')->assertDontSee('48,500')->assertDontSee('Waiting for your approval');
        Livewire::test(SellerPerformance::class)->assertSee('Employee 1')->assertDontSee('Employee 3');

        $this->actingAs($this->employee1)->get('/admin/reports/print?shop_id=2')
            ->assertOk()->assertSee('Shop 1')->assertDontSee('Employee 3');
    }

    public function test_report_tables_render_with_groups_and_totals(): void
    {
        $this->actingAs($this->owner);

        Livewire::test(ListPayments::class)->set('tableGrouping', 'collector.name')->assertSee('Employee 3')->assertSee('24,000.00');
        Livewire::test(ListSales::class)->set('tableGrouping', 'seller.name')->assertSee('52,500.00');
        Livewire::test(ListStocks::class)->assertSee('Total value');
    }
}
