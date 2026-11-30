<?php

namespace App\Filament\Resources\Products\Tables;

use App\Models\Product;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ProductsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            // Stock total respects the "own shop" scope: employees see their shop's count only.
            ->modifyQueryUsing(fn (Builder $query) => $query->withSum('stocks', 'quantity'))
            ->columns([
                TextColumn::make('sku')->label('SKU')->searchable(),
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('category')->badge()->formatStateUsing(fn ($state) => Product::CATEGORIES[$state] ?? $state),
                TextColumn::make('brand')->searchable()->toggleable(),
                TextColumn::make('price')->money('BDT')->sortable(),
                TextColumn::make('stocks_sum_quantity')
                    ->label(fn () => auth()->user()->isOwner() ? 'Stock (all shops)' : 'Stock (my shop)')
                    ->default(0),
                IconColumn::make('is_active')->label('Active')->boolean(),
            ])
            ->filters([
                SelectFilter::make('category')->options(Product::CATEGORIES),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([DeleteBulkAction::make()]),
            ]);
    }
}
