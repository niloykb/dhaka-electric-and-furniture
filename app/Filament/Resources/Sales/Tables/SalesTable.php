<?php

namespace App\Filament\Resources\Sales\Tables;

use App\Models\Sale;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;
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
                TextColumn::make('payment_type')->label('Payment')->badge()->formatStateUsing(fn ($state) => strtoupper($state))
                    ->color(fn ($state) => $state === 'emi' ? 'info' : 'gray'),
                TextColumn::make('total')->money('BDT')->sortable(),
                TextColumn::make('due')->money('BDT')->sortable()->color(fn ($state) => $state > 0 ? 'danger' : null),
                TextColumn::make('status')->badge()
                    ->formatStateUsing(fn ($state) => Sale::STATUSES[$state] ?? $state)
                    ->color(fn ($state) => match ($state) { 'completed' => 'success', 'pending' => 'warning', default => 'danger' }),
            ])
            ->filters([
                SelectFilter::make('status')->options(Sale::STATUSES),
                SelectFilter::make('payment_type')->label('Payment')->options(['cash' => 'Cash', 'emi' => 'EMI']),
                Filter::make('has_due')->label('With due only')->query(fn (Builder $query) => $query->where('due', '>', 0)->where('status', 'completed')),
                Filter::make('overdue')->label('Overdue EMI')->query(fn (Builder $query) => $query->whereHas('installments', fn ($q) => $q->where('status', '!=', 'paid')->whereDate('due_date', '<', today()))),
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
