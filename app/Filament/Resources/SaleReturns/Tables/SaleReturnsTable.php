<?php

namespace App\Filament\Resources\SaleReturns\Tables;

use App\Actions\ProcessReturn;
use App\Filament\Resources\SaleReturns\Schemas\SaleReturnInfolist;
use App\Models\SaleReturn;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class SaleReturnsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('id')->label('#'),
                TextColumn::make('created_at')->label('Date')->dateTime('d M Y, h:i A')->sortable(),
                TextColumn::make('sale.invoice_no')->label('Sale')->searchable(),
                TextColumn::make('shop.name')->label('Shop')->visible(fn (): bool => auth()->user()->isOwner()),
                TextColumn::make('type')->badge()->formatStateUsing(fn (string $state): string => SaleReturn::TYPES[$state] ?? $state),
                TextColumn::make('requester.name')->label('Requested by'),
                TextColumn::make('balance')->label('Settlement')
                    ->formatStateUsing(fn (SaleReturn $record): string => ProcessReturn::balanceText($record)),
                TextColumn::make('status')->badge()
                    ->formatStateUsing(fn (string $state): string => SaleReturn::STATUSES[$state] ?? $state)
                    ->color(fn (string $state): string => SaleReturnInfolist::statusColor($state)),
            ])
            ->filters([
                SelectFilter::make('status')->options(SaleReturn::STATUSES),
                SelectFilter::make('type')->options(SaleReturn::TYPES),
            ])
            ->recordActions([ViewAction::make()]);
    }
}
