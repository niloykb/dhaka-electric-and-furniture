<?php

namespace App\Filament\Resources\Sales\Tables;

use App\Models\Sale;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class SalesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->groups([
                Group::make('created_at')->label('Date')->date()->collapsible(),
                Group::make('seller.name')->label('Seller')->collapsible(),
                Group::make('shop.name')->label('Shop'),
            ])
            ->columns([
                TextColumn::make('invoice_no')->label('Invoice')->searchable(),
                TextColumn::make('created_at')->label('Date')->dateTime('d M Y, h:i A')->sortable(),
                TextColumn::make('shop.name')->label('Shop')->visible(fn () => auth()->user()->isOwner()),
                TextColumn::make('seller.name')->label('Sold by'),
                TextColumn::make('customer.name')->label('Customer')->placeholder('Walk-in')->searchable(),
                TextColumn::make('payment_type')->label('Payment')->badge()->formatStateUsing(fn ($state) => strtoupper($state))
                    ->color(fn ($state) => $state === 'emi' ? 'info' : 'gray'),
                TextColumn::make('total')->money('BDT')->sortable()
                    ->summarize(Sum::make()->money('BDT')->label('Total')->query(fn ($query) => $query->where('status', 'completed'))),
                TextColumn::make('due')->money('BDT')->sortable()->color(fn ($state) => $state > 0 ? 'danger' : null)
                    ->summarize(Sum::make()->money('BDT')->label('Due')),
                TextColumn::make('status')->badge()
                    ->formatStateUsing(fn ($state) => Sale::STATUSES[$state] ?? $state)
                    ->color(fn ($state) => match ($state) {
                        'completed' => 'success', 'pending' => 'warning', default => 'danger'
                    }),
            ])
            ->filters([
                Filter::make('date')
                    ->schema([DatePicker::make('from'), DatePicker::make('until')])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['from'] ?? null, fn (Builder $query, string $date) => $query->whereDate('created_at', '>=', $date))
                        ->when($data['until'] ?? null, fn (Builder $query, string $date) => $query->whereDate('created_at', '<=', $date))),
                SelectFilter::make('status')->options(Sale::STATUSES),
                SelectFilter::make('user_id')->label('Seller')->relationship('seller', 'name'),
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
