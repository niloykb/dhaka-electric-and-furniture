<?php

namespace App\Filament\Resources\Stocks\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rules\Unique;

class StockForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                // Owner picks the shop; employees are locked to their own shop automatically.
                Select::make('shop_id')
                    ->relationship('shop', 'name')
                    ->required()
                    ->visible(fn () => auth()->user()->isOwner()),
                Select::make('product_id')
                    ->relationship('product', 'name', fn ($query) => $query->where('is_active', true))
                    ->searchable()
                    ->preload()
                    ->required()
                    ->disabledOn('edit')
                    ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule, Get $get) => $rule
                        ->where('shop_id', auth()->user()->isOwner() ? $get('shop_id') : auth()->user()->shop_id))
                    ->validationMessages(['unique' => 'This product already has a stock row for this shop. Edit that row instead.']),
                TextInput::make('quantity')->numeric()->minValue(0)->default(0)->required(),
                TextInput::make('low_stock_alert')->label('Low stock alert at')->numeric()->minValue(0)->default(2)->required(),
            ]);
    }
}
