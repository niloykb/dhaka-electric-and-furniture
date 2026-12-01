<?php

namespace App\Filament\Resources\SaleReturns\Schemas;

use App\Actions\ProcessReturn;
use App\Filament\Resources\Sales\SaleResource;
use App\Models\SaleReturn;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class SaleReturnInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()->columns(3)->columnSpanFull()->schema([
                    TextEntry::make('sale.invoice_no')->label('Sale')
                        ->url(fn (SaleReturn $record): string => SaleResource::getUrl('view', ['record' => $record->sale_id])),
                    TextEntry::make('type')->badge()->formatStateUsing(fn (string $state): string => SaleReturn::TYPES[$state] ?? $state),
                    TextEntry::make('status')->badge()
                        ->formatStateUsing(fn (string $state): string => SaleReturn::STATUSES[$state] ?? $state)
                        ->color(fn (string $state): string => self::statusColor($state)),
                    TextEntry::make('shop.name')->label('Shop'),
                    TextEntry::make('requester.name')->label('Requested by'),
                    TextEntry::make('created_at')->label('Requested at')->dateTime('d M Y, h:i A'),
                    TextEntry::make('decider.name')->label('Decided by')->placeholder('—'),
                    TextEntry::make('decided_at')->label('Decided at')->dateTime('d M Y, h:i A')->placeholder('—'),
                    TextEntry::make('reason')->columnSpanFull(),
                ]),
                RepeatableEntry::make('items')->columnSpanFull()->table([
                    RepeatableEntry\TableColumn::make(''),
                    RepeatableEntry\TableColumn::make('Product'),
                    RepeatableEntry\TableColumn::make('Qty'),
                    RepeatableEntry\TableColumn::make('Unit price'),
                ])->schema([
                    TextEntry::make('direction')->badge()
                        ->formatStateUsing(fn (string $state): string => $state === 'in' ? 'Returned' : 'Given')
                        ->color(fn (string $state): string => $state === 'in' ? 'warning' : 'info'),
                    TextEntry::make('product.name'),
                    TextEntry::make('quantity'),
                    TextEntry::make('unit_price')->money('BDT'),
                ]),
                Section::make()->columns(3)->columnSpanFull()->schema([
                    TextEntry::make('returned_value')->label('Returned value')->money('BDT'),
                    TextEntry::make('new_items_value')->label('Exchange items value')->money('BDT'),
                    TextEntry::make('balance')->label('Settlement')->weight('bold')
                        ->formatStateUsing(fn (SaleReturn $record): string => ProcessReturn::balanceText($record)),
                ]),
            ]);
    }

    public static function statusColor(string $status): string
    {
        return match ($status) {
            'approved' => 'success',
            'pending' => 'warning',
            default => 'danger',
        };
    }
}
