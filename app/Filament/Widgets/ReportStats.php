<?php

namespace App\Filament\Widgets;

use App\Support\ShopReport;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ReportStats extends StatsOverviewWidget
{
    use InteractsWithPageFilters;

    protected static ?int $sort = 1;

    protected ?string $pollingInterval = null;

    protected function getStats(): array
    {
        $report = ShopReport::fromFilters($this->pageFilters ?? [], auth()->user());
        $sales = $report->salesTotals();
        $lowStock = $report->lowStockQuery()->count();
        $overdue = $report->overdueInstallments();

        $stats = [
            Stat::make('Sales — '.$report->periodLabel(), self::money($sales['total']))
                ->description($sales['count'].' completed sales, '.self::money($sales['discount']).' discounts')
                ->descriptionIcon('heroicon-m-shopping-cart')
                ->color('primary'),
            Stat::make('Cash collected', self::money($report->collected()))
                ->description('Net of refunds')
                ->chart(array_values($report->dailyCollections()))
                ->color('success'),
            Stat::make('Outstanding due', self::money($report->outstandingDue()))
                ->description($overdue ? $overdue.' EMI '.str('instalment')->plural($overdue).' overdue' : 'No overdue instalments')
                ->descriptionIcon($overdue ? 'heroicon-m-exclamation-triangle' : 'heroicon-m-check-circle')
                ->color($overdue ? 'danger' : 'gray'),
            Stat::make('Stock value', self::money($report->stockValue()))
                ->description($lowStock ? $lowStock.' '.str('item')->plural($lowStock).' low on stock' : 'Stock levels OK')
                ->color($lowStock ? 'warning' : 'gray'),
        ];

        if (auth()->user()->isOwner()) {
            $stats[] = Stat::make('Waiting for your approval', (string) $report->pendingApprovals())
                ->description('Discounts and returns')
                ->color($report->pendingApprovals() ? 'warning' : 'gray');
        }

        return $stats;
    }

    public static function money(float $amount): string
    {
        return '৳'.number_format($amount, 2);
    }
}
