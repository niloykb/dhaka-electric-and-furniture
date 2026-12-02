<?php

namespace App\Support;

use App\Models\EmiInstallment;
use App\Models\Payment;
use App\Models\Sale;
use App\Models\SaleReturn;
use App\Models\Stock;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Report figures for one shop (or all shops when $shopId is null) over a date range.
 * Employees are always limited to their own shop by the BelongsToShop global scope as well.
 */
class ShopReport
{
    public function __construct(
        public ?int $shopId,
        public CarbonImmutable $from,
        public CarbonImmutable $to,
    ) {}

    /**
     * @param  array{shop_id?: int|string|null, startDate?: string|null, endDate?: string|null}  $filters
     */
    public static function fromFilters(array $filters, User $user): self
    {
        $shopId = $user->isOwner() ? (filled($filters['shop_id'] ?? null) ? (int) $filters['shop_id'] : null) : $user->shop_id;
        $from = self::parseDate($filters['startDate'] ?? null);
        $to = self::parseDate($filters['endDate'] ?? null);

        return $from->greaterThan($to) ? new self($shopId, $to, $from) : new self($shopId, $from, $to);
    }

    private static function parseDate(?string $date): CarbonImmutable
    {
        try {
            return filled($date) ? CarbonImmutable::parse($date)->startOfDay() : CarbonImmutable::today();
        } catch (\Throwable) {
            return CarbonImmutable::today();
        }
    }

    public function periodLabel(): string
    {
        return $this->from->isSameDay($this->to)
            ? $this->from->format('d M Y')
            : $this->from->format('d M Y').' – '.$this->to->format('d M Y');
    }

    /**
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    public function scope(Builder $query, ?string $dateColumn = 'created_at'): Builder
    {
        return $query
            ->when($this->shopId, fn (Builder $query) => $query->where($query->qualifyColumn('shop_id'), $this->shopId))
            ->when($dateColumn, fn (Builder $query) => $query->whereBetween($query->qualifyColumn($dateColumn), [$this->from->startOfDay(), $this->to->endOfDay()]));
    }

    /**
     * @return array{count: int, total: float, discount: float}
     */
    public function salesTotals(): array
    {
        $row = $this->scope(Sale::query()->where('status', 'completed'))
            ->selectRaw('count(*) as sales_count, coalesce(sum(total), 0) as total, coalesce(sum(discount + coupon_discount), 0) as discount')
            ->toBase()
            ->first();

        return ['count' => (int) $row->sales_count, 'total' => (float) $row->total, 'discount' => (float) $row->discount];
    }

    /** Net cash received in the period (refunds are negative payments). */
    public function collected(): float
    {
        return (float) $this->scope(Payment::query())->sum('amount');
    }

    /**
     * @return Collection<string, float> amount keyed by payment type or method
     */
    public function collectionsBy(string $column): Collection
    {
        abort_unless(in_array($column, ['type', 'method'], true), 400);

        return $this->scope(Payment::query())
            ->selectRaw("{$column} as label, sum(amount) as amount")
            ->groupBy($column)
            ->orderByDesc('amount')
            ->pluck('amount', 'label')
            ->map(fn ($amount): float => (float) $amount);
    }

    /**
     * Daily net collections, including days with nothing collected.
     *
     * @return array<string, float> amount keyed by Y-m-d
     */
    public function dailyCollections(): array
    {
        $amounts = $this->scope(Payment::query())
            ->selectRaw('date(created_at) as day, sum(amount) as amount')
            ->groupBy('day')
            ->pluck('amount', 'day');

        $days = [];

        foreach (CarbonPeriod::create($this->from, $this->to) as $day) {
            $days[$day->format('Y-m-d')] = (float) ($amounts[$day->format('Y-m-d')] ?? 0);
        }

        return $days;
    }

    /**
     * Sellers ranked by completed sales in the period, with the cash each one collected.
     *
     * @return Builder<User>
     */
    public function sellersQuery(): Builder
    {
        $completedSales = fn (Builder $query) => $this->scope($query->where('status', 'completed'));
        $payments = fn (Builder $query) => $this->scope($query);

        return User::query()
            ->where(fn (Builder $query) => $query->whereHas('sales', $completedSales)->orWhereHas('collections', $payments))
            ->withCount(['sales as sales_count' => $completedSales])
            ->withSum(['sales as sales_total' => $completedSales], 'total')
            ->withSum(['collections as collected' => $payments], 'amount')
            ->orderByDesc('sales_total');
    }

    /** Money still owed on completed sales (not limited to the period). */
    public function outstandingDue(): float
    {
        return (float) $this->scope(Sale::query()->where('status', 'completed'), null)->sum('due');
    }

    public function overdueInstallments(): int
    {
        return EmiInstallment::query()
            ->where('status', '!=', 'paid')
            ->whereDate('due_date', '<', today())
            ->whereHas('sale', fn (Builder $query) => $this->scope($query, null))
            ->count();
    }

    /** @return Builder<Stock> */
    public function lowStockQuery(): Builder
    {
        return $this->scope(Stock::query(), null)->whereColumn('quantity', '<=', 'low_stock_alert');
    }

    /** Stock valued at current selling prices. */
    public function stockValue(): float
    {
        return (float) $this->scope(Stock::query(), null)
            ->join('products', 'products.id', '=', 'stocks.product_id')
            ->sum(DB::raw('stocks.quantity * products.price'));
    }

    public function pendingApprovals(): int
    {
        return $this->scope(Sale::query()->where('status', 'pending'), null)->count()
            + $this->scope(SaleReturn::query()->where('status', 'pending'), null)->count();
    }
}
