<?php

namespace App\Filament\Widgets;

use App\Support\ShopReport;
use Carbon\CarbonImmutable;
use Filament\Widgets\ChartWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

class CollectionsChart extends ChartWidget
{
    use InteractsWithPageFilters;

    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    protected ?string $maxHeight = '260px';

    public function getHeading(): string
    {
        return 'Daily cash collection';
    }

    protected function getData(): array
    {
        $report = ShopReport::fromFilters($this->pageFilters ?? [], auth()->user());

        // A single day is not much of a chart, so show the 14 days up to it.
        if ($report->from->isSameDay($report->to)) {
            $report = new ShopReport($report->shopId, $report->to->subDays(13), $report->to);
        }

        $days = $report->dailyCollections();

        return [
            'datasets' => [['label' => 'Collected (BDT)', 'data' => array_values($days), 'fill' => true]],
            'labels' => array_map(fn (string $day): string => CarbonImmutable::parse($day)->format('d M'), array_keys($days)),
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
