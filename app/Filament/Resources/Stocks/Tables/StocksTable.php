<?php

namespace App\Filament\Resources\Stocks\Tables;

use App\Models\Stock;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\Summarizers\Summarizer;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

class StocksTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->groups([
                Group::make('shop.name')->label('Shop')->collapsible(),
            ])
            ->columns([
                TextColumn::make('shop.name')->label('Shop')->sortable()->visible(fn () => auth()->user()->isOwner()),
                TextColumn::make('product.sku')->label('SKU')->searchable(),
                TextColumn::make('product.name')->label('Product')->searchable()->sortable(),
                TextColumn::make('quantity')
                    ->sortable()
                    ->badge()
                    ->color(fn (Stock $record) => $record->isLow() ? 'danger' : 'success')
                    ->summarize(Sum::make()->label('Units')),
                TextColumn::make('product.price')->label('Price')->money('BDT')->toggleable(),
                TextColumn::make('stock_value')
                    ->label('Stock value')
                    ->state(fn (Stock $record): float => $record->quantity * (float) $record->product->price)
                    ->money('BDT')
                    ->summarize(Summarizer::make()->label('Total value')->money('BDT')
                        ->using(fn (QueryBuilder $query): float => (float) $query->join('products', 'products.id', '=', 'stocks.product_id')->sum(DB::raw('stocks.quantity * products.price')))),
                TextColumn::make('low_stock_alert')->label('Alert at')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')->label('Last updated')->since()->sortable(),
            ])
            ->filters([
                SelectFilter::make('shop')->relationship('shop', 'name')->visible(fn () => auth()->user()->isOwner()),
                Filter::make('low_stock')->label('Low stock only')
                    ->query(fn (Builder $query) => $query->whereColumn('quantity', '<=', 'low_stock_alert')),
            ])
            ->recordActions([
                Action::make('addStock')
                    ->label('Add stock')
                    ->icon('heroicon-o-plus-circle')
                    ->color('success')
                    ->visible(fn (Stock $record) => auth()->user()->can('update', $record))
                    ->schema([TextInput::make('amount')->label('Quantity received')->integer()->minValue(1)->required()])
                    ->action(function (Stock $record, array $data) {
                        $record->increment('quantity', $data['amount']);
                        Notification::make()->title("Added {$data['amount']} to stock")->success()->send();
                    }),
                EditAction::make(),
            ]);
    }
}
