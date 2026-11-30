<?php

namespace App\Filament\Resources\Sales\Tables;

use App\Models\Sale;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class SalesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('invoice_no')->label('Invoice')->searchable(),
                TextColumn::make('created_at')->label('Date')->dateTime('d M Y, h:i A')->sortable(),
                TextColumn::make('shop.name')->label('Shop')->visible(fn () => auth()->user()->isOwner()),
                TextColumn::make('seller.name')->label('Sold by'),
                TextColumn::make('customer.name')->label('Customer')->placeholder('Walk-in')->searchable(),
                TextColumn::make('total')->money('BDT')->sortable(),
                TextColumn::make('status')->badge()
                    ->formatStateUsing(fn ($state) => Sale::STATUSES[$state] ?? $state)
                    ->color(fn ($state) => match ($state) { 'completed' => 'success', 'pending' => 'warning', default => 'danger' }),
            ])
            ->filters([
                SelectFilter::make('status')->options(Sale::STATUSES),
                SelectFilter::make('shop')->relationship('shop', 'name')->visible(fn () => auth()->user()->isOwner()),
            ])
            ->recordActions([
                ViewAction::make(),
                Action::make('print')->label('Slip')->icon('heroicon-o-printer')
                    ->url(fn (Sale $record) => route('filament.admin.sales.slip', $record))
                    ->openUrlInNewTab(),
            ]);
    }
}
