<?php

namespace App\Filament\Resources\Coupons\Schemas;

use App\Models\Coupon;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class CouponForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                TextInput::make('code')->required()->unique(ignoreRecord: true)->maxLength(30)
                    ->placeholder('e.g. EID500')->helperText('Customers tell this code to the seller.'),
                Select::make('type')->options(Coupon::TYPES)->default('fixed')->required()->live(),
                TextInput::make('value')->numeric()->minValue(0.01)->required()
                    ->suffix(fn (Get $get): string => $get('type') === 'percent' ? '%' : 'BDT')
                    ->maxValue(fn (Get $get): ?int => $get('type') === 'percent' ? 100 : null),
                TextInput::make('max_discount')->label('Maximum discount (BDT)')->numeric()->minValue(0)
                    ->helperText('Optional cap for percent coupons.')
                    ->visible(fn (Get $get): bool => $get('type') === 'percent'),
                TextInput::make('min_purchase')->label('Minimum purchase (BDT)')->numeric()->minValue(0)->default(0)->required(),
                TextInput::make('max_uses')->label('Maximum uses')->integer()->minValue(1)->helperText('Leave empty for unlimited.'),
                DatePicker::make('expires_at')->label('Expires on')->minDate(today()),
                Toggle::make('is_active')->label('Active')->default(true),
            ]);
    }
}
