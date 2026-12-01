<?php

namespace App\Filament\Resources\SaleReturns\Schemas;

use App\Actions\ProcessReturn;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SaleReturn;
use App\Models\Stock;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class SaleReturnForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                Select::make('sale_id')
                    ->label('Sale (invoice)')
                    ->options(fn (): array => Sale::with('customer')
                        ->where('status', 'completed')->where('payment_type', 'cash')->where('due', 0)
                        ->latest()->limit(200)->get()
                        ->mapWithKeys(fn (Sale $sale): array => [$sale->id => "{$sale->invoice_no} — ".($sale->customer->name ?? 'Walk-in').' — ৳'.number_format($sale->total)])
                        ->all())
                    ->default(fn (): ?int => request()->integer('sale') ?: null)
                    ->searchable()
                    ->required()
                    ->live()
                    ->afterStateUpdated(function (Set $set): void {
                        $set('returned_items', [['sale_item_id' => null, 'quantity' => 1]]);
                        $set('new_items', []);
                    })
                    ->helperText('Only completed, fully paid cash sales can be returned.'),
                Radio::make('type')->options(SaleReturn::TYPES)->default('return')->inline()->required()->live(),
                Repeater::make('returned_items')
                    ->label('Items the customer is returning')
                    ->schema([
                        Select::make('sale_item_id')
                            ->label('Item')
                            ->options(fn (Get $get): array => self::returnableItems($get('../../sale_id')))
                            ->required()
                            ->columnSpan(2),
                        TextInput::make('quantity')->integer()->minValue(1)->default(1)->required()->live(onBlur: true),
                    ])
                    ->columns(3)
                    ->defaultItems(1)
                    ->minItems(1)
                    ->live()
                    ->columnSpanFull(),
                Repeater::make('new_items')
                    ->label('Products given in exchange')
                    ->schema([
                        Select::make('product_id')
                            ->label('Product')
                            ->options(fn (Get $get): array => self::inStockProducts($get('../../sale_id')))
                            ->searchable()
                            ->required()
                            ->columnSpan(2),
                        TextInput::make('quantity')->integer()->minValue(1)->default(1)->required()->live(onBlur: true),
                    ])
                    ->columns(3)
                    ->defaultItems(1)
                    ->live()
                    ->visible(fn (Get $get): bool => $get('type') === 'exchange')
                    ->columnSpanFull(),
                Textarea::make('reason')->required()->columnSpanFull()->placeholder('e.g. Fan motor not working, customer wants a different model'),
                TextEntry::make('summary')
                    ->label('Settlement')
                    ->columnSpanFull()
                    ->weight('bold')
                    ->state(fn (Get $get): string => self::summary($get)),
            ]);
    }

    /** @return array<int, string> */
    public static function returnableItems(?int $saleId): array
    {
        $sale = $saleId ? Sale::with('items.product')->find($saleId) : null;

        if (! $sale) {
            return [];
        }

        return $sale->items
            ->filter(fn (SaleItem $item): bool => $sale->returnableQuantity($item) > 0)
            ->mapWithKeys(fn (SaleItem $item): array => [$item->id => "{$item->product->name} — can return {$sale->returnableQuantity($item)} of {$item->quantity} at ৳".number_format($sale->effectiveUnitPrice($item), 2)])
            ->all();
    }

    /** @return array<int, string> */
    public static function inStockProducts(?int $saleId): array
    {
        $shopId = $saleId ? Sale::whereKey($saleId)->value('shop_id') : null;

        if (! $shopId) {
            return [];
        }

        return Stock::withoutGlobalScopes()->where('shop_id', $shopId)->where('quantity', '>', 0)
            ->whereHas('product', fn ($query) => $query->where('is_active', true))
            ->with('product')->get()
            ->mapWithKeys(fn (Stock $stock): array => [$stock->product_id => "{$stock->product->name} — ৳".number_format($stock->product->price)." ({$stock->quantity} in stock)"])
            ->all();
    }

    public static function summary(Get $get): string
    {
        $sale = $get('sale_id') ? Sale::with('items')->find($get('sale_id')) : null;

        if (! $sale) {
            return 'Choose a sale first.';
        }

        $returned = collect($get('returned_items') ?? [])->sum(function (array $row) use ($sale): float {
            $item = $sale->items->firstWhere('id', (int) ($row['sale_item_id'] ?? 0));

            return $item ? $sale->effectiveUnitPrice($item) * (int) ($row['quantity'] ?? 0) : 0;
        });
        $prices = Product::whereIn('id', collect($get('new_items') ?? [])->pluck('product_id')->filter())->pluck('price', 'id');
        $new = $get('type') === 'exchange'
            ? collect($get('new_items') ?? [])->sum(fn (array $row): float => ($prices[$row['product_id'] ?? 0] ?? 0) * (int) ($row['quantity'] ?? 0))
            : 0;

        return 'Returned ৳'.number_format($returned, 2).' | Given ৳'.number_format($new, 2).' → '
            .ProcessReturn::balanceText(new SaleReturn(['balance' => round($new - $returned, 2)]));
    }
}
