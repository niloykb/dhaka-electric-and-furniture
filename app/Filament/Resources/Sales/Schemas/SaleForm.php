<?php

namespace App\Filament\Resources\Sales\Schemas;

use App\Models\Product;
use App\Models\Shop;
use App\Models\Stock;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class SaleForm
{
    public static function configure(Schema $schema): Schema
    {
        $isOwner = fn () => auth()->user()->isOwner();

        return $schema
            ->columns(2)
            ->components([
                Select::make('shop_id')
                    ->label('Shop')
                    ->options(fn () => Shop::where('is_active', true)->pluck('name', 'id'))
                    ->required()
                    ->live()
                    ->afterStateUpdated(fn (Set $set) => $set('items', []))
                    ->visible($isOwner),
                Select::make('customer_id')
                    ->label('Customer')
                    ->relationship('customer', 'name')
                    ->getOptionLabelFromRecordUsing(fn ($record) => "{$record->name} ({$record->phone})")
                    ->searchable(['name', 'phone'])
                    ->createOptionForm([
                        TextInput::make('name')->required(),
                        TextInput::make('phone')->tel()->required()->unique('customers', 'phone'),
                        TextInput::make('address'),
                    ])
                    ->helperText('Optional for cash sales.'),
                Repeater::make('items')
                    ->label('Products')
                    ->schema([
                        Select::make('product_id')
                            ->label('Product')
                            ->options(fn (Get $get) => self::productOptions($get('../../shop_id')))
                            ->searchable()
                            ->required()
                            ->live()
                            ->afterStateUpdated(fn ($state, Set $set) => $set('unit_price', Product::find($state)?->price))
                            ->columnSpan(2),
                        TextInput::make('quantity')->integer()->minValue(1)->default(1)->required()->live(onBlur: true),
                        TextInput::make('unit_price')->label('Unit price')->prefix('৳')->disabled()->dehydrated(false),
                    ])
                    ->columns(4)
                    ->defaultItems(1)
                    ->minItems(1)
                    ->live()
                    ->columnSpanFull(),
                TextInput::make('discount')
                    ->label('Discount (BDT)')
                    ->numeric()
                    ->minValue(0)
                    ->default(0)
                    ->prefix('৳')
                    ->live(onBlur: true)
                    ->helperText(fn () => auth()->user()->isOwner()
                        ? null
                        : 'Your limit: ৳'.number_format(auth()->user()->discount_limit).'. A bigger discount is sent to the owner for approval.'),
                TextEntry::make('summary')
                    ->label('Total')
                    ->state(function (Get $get) {
                        $subtotal = self::subtotal($get('items') ?? []);
                        $total = max(0, $subtotal - (float) $get('discount'));

                        return '৳'.number_format($subtotal, 2).' − ৳'.number_format((float) $get('discount'), 2).' = ৳'.number_format($total, 2);
                    })
                    ->size('lg')
                    ->weight('bold'),
                Textarea::make('note')->columnSpanFull(),
            ]);
    }

    /** Products that have stock in the shop (employees: their own shop, via the global scope). */
    public static function productOptions(?int $shopId): array
    {
        if (auth()->user()->isOwner() && ! $shopId) {
            return [];
        }

        return Stock::query()
            ->when(auth()->user()->isOwner(), fn ($q) => $q->where('shop_id', $shopId))
            ->where('quantity', '>', 0)
            ->whereHas('product', fn ($q) => $q->where('is_active', true))
            ->with('product')
            ->get()
            ->mapWithKeys(fn (Stock $s) => [$s->product_id => "{$s->product->name} — ৳".number_format($s->product->price)." ({$s->quantity} in stock)"])
            ->all();
    }

    public static function subtotal(array $items): float
    {
        $prices = Product::whereIn('id', collect($items)->pluck('product_id')->filter())->pluck('price', 'id');

        return collect($items)->sum(fn ($i) => ($prices[$i['product_id'] ?? 0] ?? 0) * (int) ($i['quantity'] ?? 0));
    }
}
