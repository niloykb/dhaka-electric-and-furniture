<?php

namespace App\Filament\Resources\Sales\Schemas;

use App\Models\Coupon;
use App\Models\EmiPlan;
use App\Models\Product;
use App\Models\Shop;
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
use Illuminate\Validation\ValidationException;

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
                    ->helperText('Required for EMI or when leaving a due amount.'),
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
                TextInput::make('coupon_code')
                    ->label('Coupon code')
                    ->live(onBlur: true)
                    ->dehydrateStateUsing(fn (?string $state): ?string => filled($state) ? strtoupper(trim($state)) : null)
                    ->helperText(fn (Get $get): ?string => self::couponMessage($get)),
                Radio::make('payment_type')
                    ->label('Payment')
                    ->options(['cash' => 'Cash', 'emi' => 'EMI (instalments)'])
                    ->default('cash')
                    ->inline()
                    ->live(),
                Select::make('emi_plan_id')
                    ->label('EMI plan')
                    ->options(fn () => EmiPlan::where('is_active', true)->get()->mapWithKeys(fn (EmiPlan $p) => [$p->id => $p->label()]))
                    ->required()
                    ->live()
                    ->visible(fn (Get $get) => $get('payment_type') === 'emi'),
                TextInput::make('upfront_amount')
                    ->label(fn (Get $get) => $get('payment_type') === 'emi' ? 'Down payment (BDT)' : 'Paying now (BDT)')
                    ->numeric()
                    ->minValue(0)
                    ->prefix('৳')
                    ->live(onBlur: true)
                    ->required(fn (Get $get) => $get('payment_type') === 'emi')
                    ->visible(fn (Get $get) => $get('payment_type') === 'emi' || auth()->user()->can('ManageDue:Sale'))
                    ->helperText(fn (Get $get) => $get('payment_type') === 'emi'
                        ? (($plan = EmiPlan::find($get('emi_plan_id'))) ? 'Minimum: ৳'.number_format($plan->minDownPayment(self::price($get)), 2) : null)
                        : 'Leave empty for full payment. The rest is recorded as due.'),
                TextEntry::make('summary')
                    ->label('Total')
                    ->columnSpanFull()
                    ->state(fn (Get $get) => self::summary($get))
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

    public static function price(Get $get): float
    {
        $afterDiscount = max(0, self::subtotal($get('items') ?? []) - (float) $get('discount'));

        return max(0, $afterDiscount - self::couponDiscount($get, $afterDiscount));
    }

    public static function couponDiscount(Get $get, float $amount): float
    {
        try {
            return filled($get('coupon_code')) ? Coupon::findValid($get('coupon_code'), $amount)->discountFor($amount) : 0;
        } catch (ValidationException) {
            return 0;
        }
    }

    public static function couponMessage(Get $get): ?string
    {
        if (blank($get('coupon_code'))) {
            return null;
        }

        $amount = max(0, self::subtotal($get('items') ?? []) - (float) $get('discount'));

        try {
            return '✓ Coupon applied: −৳'.number_format(Coupon::findValid($get('coupon_code'), $amount)->discountFor($amount), 2);
        } catch (ValidationException $exception) {
            return '✗ '.collect($exception->errors())->flatten()->first();
        }
    }

    public static function summary(Get $get): string
    {
        $price = self::price($get);
        $subtotal = self::subtotal($get('items') ?? []);
        $coupon = self::couponDiscount($get, max(0, $subtotal - (float) $get('discount')));
        $text = '৳'.number_format($subtotal, 2).' − ৳'.number_format((float) $get('discount'), 2)
            .($coupon > 0 ? ' − coupon ৳'.number_format($coupon, 2) : '').' = ৳'.number_format($price, 2);
        $plan = $get('payment_type') === 'emi' ? EmiPlan::find($get('emi_plan_id')) : null;

        if ($plan) {
            $terms = $plan->terms($price, (float) $get('upfront_amount'));
            $text .= ' | EMI: + ৳'.number_format($terms['interest'], 2).' interest → '.$plan->months.' × ৳'.number_format($terms['monthly'], 2).' per month';
        } elseif (filled($get('upfront_amount')) && (float) $get('upfront_amount') < $price) {
            $text .= ' | Due: ৳'.number_format($price - (float) $get('upfront_amount'), 2);
        }

        return $text;
    }

    public static function subtotal(array $items): float
    {
        $prices = Product::whereIn('id', collect($items)->pluck('product_id')->filter())->pluck('price', 'id');

        return collect($items)->sum(fn ($i) => ($prices[$i['product_id'] ?? 0] ?? 0) * (int) ($i['quantity'] ?? 0));
    }
}
