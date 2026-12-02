<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Stocks\StockResource;
use App\Support\ShopReport;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\TableWidget;

class LowStock extends TableWidget
{
    use InteractsWithPageFilters;

    protected static ?int $sort = 4;

    public function table(Table $table): Table
    {
        return $table
            ->heading('Low stock')
            ->query(fn () => ShopReport::fromFilters($this->pageFilters ?? [], auth()->user())->lowStockQuery()->with('product', 'shop'))
            ->columns([
                TextColumn::make('product.name')->label('Product'),
                TextColumn::make('shop.name')->label('Shop')->visible(fn (): bool => auth()->user()->isOwner()),
                TextColumn::make('quantity')->badge()->color('danger'),
                TextColumn::make('low_stock_alert')->label('Alert at'),
            ])
            ->recordUrl(fn ($record): string => StockResource::getUrl('edit', ['record' => $record]))
            ->defaultSort('quantity')
            ->paginated([5, 10, 25]);
    }
}
