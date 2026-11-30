<?php

namespace App\Filament\Resources\Sales\Schemas;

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
                        ->color(fn ($state) => match ($state) { 'completed' => 'success', 'pending' => 'warning', default => 'danger' }),
                    TextEntry::make('shop.name')->label('Shop'),
                    TextEntry::make('seller.name')->label('Sold by'),
                    TextEntry::make('customer.name')->label('Customer')->placeholder('Walk-in customer'),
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
                Section::make()->columns(5)->columnSpanFull()->schema([
                    TextEntry::make('subtotal')->money('BDT'),
                    TextEntry::make('discount')->money('BDT'),
                    TextEntry::make('total')->money('BDT')->weight('bold'),
                    TextEntry::make('paid')->money('BDT'),
                    TextEntry::make('due')->money('BDT'),
                ]),
                TextEntry::make('note')->columnSpanFull()->placeholder('—'),
            ]);
    }
}
