<?php

namespace App\Filament\Resources\Sales\Schemas;

use App\Models\EmiInstallment;
use App\Models\Payment;
use App\Models\Sale;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class SaleInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Section::make()->columns(3)->columnSpanFull()->schema([
                    TextEntry::make('invoice_no')->label('Invoice'),
                    TextEntry::make('created_at')->label('Date')->dateTime(),
                    TextEntry::make('status')->badge()
                        ->formatStateUsing(fn ($state) => Sale::STATUSES[$state] ?? $state)
                        ->color(fn ($state) => match ($state) {
                            'completed' => 'success', 'pending' => 'warning', default => 'danger'
                        }),
                    TextEntry::make('shop.name')->label('Shop'),
                    TextEntry::make('seller.name')->label('Sold by'),
                    TextEntry::make('customer.name')->label('Customer')->placeholder('Walk-in customer')
                        ->formatStateUsing(fn ($state, Sale $record) => "{$state} ({$record->customer->phone})"),
                    TextEntry::make('payment_type')->label('Payment')->badge()->formatStateUsing(fn ($state) => strtoupper($state)),
                    TextEntry::make('emiPlan.name')->label('EMI plan')->visible(fn (Sale $record) => $record->payment_type === 'emi'),
                ]),
                RepeatableEntry::make('items')->columnSpanFull()->table([
                    RepeatableEntry\TableColumn::make('Product'),
                    RepeatableEntry\TableColumn::make('Qty'),
                    RepeatableEntry\TableColumn::make('Unit price'),
                    RepeatableEntry\TableColumn::make('Line total'),
                ])->schema([
                    TextEntry::make('product.name'),
                    TextEntry::make('quantity'),
                    TextEntry::make('unit_price')->money('BDT'),
                    TextEntry::make('line_total')->money('BDT'),
                ]),
                Section::make()->columns(['default' => 2, 'md' => 4])->columnSpanFull()->schema([
                    TextEntry::make('subtotal')->money('BDT'),
                    TextEntry::make('discount')->money('BDT'),
                    TextEntry::make('coupon_discount')->label(fn (Sale $record): string => $record->coupon ? "Coupon ({$record->coupon->code})" : 'Coupon')->money('BDT'),
                    TextEntry::make('interest')->label('EMI interest')->money('BDT'),
                    TextEntry::make('total')->money('BDT')->weight('bold'),
                    TextEntry::make('paid')->money('BDT'),
                    TextEntry::make('due')->money('BDT')->color(fn ($state) => $state > 0 ? 'danger' : null),
                ]),
                RepeatableEntry::make('installments')->label('EMI schedule')->columnSpanFull()
                    ->visible(fn (Sale $record) => $record->installments->isNotEmpty())
                    ->table([
                        RepeatableEntry\TableColumn::make('#'),
                        RepeatableEntry\TableColumn::make('Due date'),
                        RepeatableEntry\TableColumn::make('Amount'),
                        RepeatableEntry\TableColumn::make('Paid'),
                        RepeatableEntry\TableColumn::make('Status'),
                    ])->schema([
                        TextEntry::make('number'),
                        TextEntry::make('due_date')->date('d M Y'),
                        TextEntry::make('amount')->money('BDT'),
                        TextEntry::make('paid_amount')->money('BDT'),
                        TextEntry::make('status')->badge()
                            ->state(fn (EmiInstallment $record) => $record->isOverdue() ? 'overdue' : $record->status)
                            ->color(fn ($state) => match ($state) {
                                'paid' => 'success', 'partial' => 'warning', 'overdue' => 'danger', default => 'gray'
                            }),
                    ]),
                RepeatableEntry::make('payments')->label('Payments received')->columnSpanFull()
                    ->visible(fn (Sale $record) => $record->payments->isNotEmpty())
                    ->table([
                        RepeatableEntry\TableColumn::make('Date'),
                        RepeatableEntry\TableColumn::make('Type'),
                        RepeatableEntry\TableColumn::make('Method'),
                        RepeatableEntry\TableColumn::make('Collected by'),
                        RepeatableEntry\TableColumn::make('Amount'),
                    ])->schema([
                        TextEntry::make('created_at')->dateTime('d M Y, h:i A'),
                        TextEntry::make('type')->formatStateUsing(fn ($state) => Payment::TYPES[$state] ?? $state),
                        TextEntry::make('method')->formatStateUsing(fn ($state) => Payment::METHODS[$state] ?? $state),
                        TextEntry::make('collector.name'),
                        TextEntry::make('amount')->money('BDT'),
                    ]),
                TextEntry::make('note')->columnSpanFull()->placeholder('—'),
            ]);
    }
}
