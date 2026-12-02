<?php

namespace App\Filament\Resources\Payments\Tables;

use App\Filament\Resources\Sales\SaleResource;
use App\Models\Payment;
use Carbon\Carbon;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PaymentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->groups([
                Group::make('created_at')->label('Date')->date()->collapsible(),
                Group::make('collector.name')->label('Collected by')->collapsible(),
                Group::make('method')->getTitleFromRecordUsing(fn (Payment $record): string => Payment::METHODS[$record->method] ?? $record->method),
                Group::make('type')->getTitleFromRecordUsing(fn (Payment $record): string => Payment::TYPES[$record->type] ?? $record->type),
                Group::make('shop.name')->label('Shop'),
            ])
            ->columns([
                TextColumn::make('created_at')->label('Date')->dateTime('d M Y, h:i A')->sortable(),
                TextColumn::make('sale.invoice_no')->label('Invoice')->searchable()
                    ->url(fn (Payment $record) => SaleResource::getUrl('view', ['record' => $record->sale_id])),
                TextColumn::make('shop.name')->label('Shop')->visible(fn () => auth()->user()->isOwner()),
                TextColumn::make('collector.name')->label('Collected by'),
                TextColumn::make('type')->badge()->formatStateUsing(fn ($state) => Payment::TYPES[$state] ?? $state),
                TextColumn::make('method')->formatStateUsing(fn ($state) => Payment::METHODS[$state] ?? $state),
                TextColumn::make('amount')->money('BDT')->sortable()->summarize(Sum::make()->money('BDT')->label('Total')),
            ])
            ->filters([
                Filter::make('date')
                    ->schema([DatePicker::make('from')->default(today()), DatePicker::make('until')])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['from'] ?? null, fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
                        ->when($data['until'] ?? null, fn ($q, $d) => $q->whereDate('created_at', '<=', $d)))
                    ->indicateUsing(fn (array $data) => array_filter([
                        filled($data['from'] ?? null) ? 'From '.Carbon::parse($data['from'])->format('d M Y') : null,
                        filled($data['until'] ?? null) ? 'Until '.Carbon::parse($data['until'])->format('d M Y') : null,
                    ])),
                SelectFilter::make('type')->options(Payment::TYPES),
                SelectFilter::make('method')->options(Payment::METHODS),
                SelectFilter::make('shop')->relationship('shop', 'name')->visible(fn () => auth()->user()->isOwner()),
                SelectFilter::make('user_id')->label('Collected by')->relationship('collector', 'name'),
            ]);
    }
}
