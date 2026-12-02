<?php

namespace App\Filament\Widgets;

use App\Support\ShopReport;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\TableWidget;

class SellerPerformance extends TableWidget
{
    use InteractsWithPageFilters;

    protected static ?int $sort = 3;

    public function table(Table $table): Table
    {
        return $table
            ->heading('Seller report')
            ->query(fn () => ShopReport::fromFilters($this->pageFilters ?? [], auth()->user())->sellersQuery())
            ->columns([
                TextColumn::make('name')->label('Seller'),
                TextColumn::make('shop.name')->label('Shop')->placeholder('Owner'),
                TextColumn::make('sales_count')->label('Sales'),
                TextColumn::make('sales_total')->label('Sales amount')->money('BDT')->default(0),
                TextColumn::make('collected')->label('Cash collected')->money('BDT')->default(0),
            ])
            ->paginated(false);
    }
}
