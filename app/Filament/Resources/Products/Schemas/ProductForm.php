<?php

namespace App\Filament\Resources\Products\Schemas;

use App\Models\Product;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class ProductForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')->required(),
                TextInput::make('sku')->label('SKU / Code')->required()->unique(ignoreRecord: true),
                Select::make('category')->options(Product::CATEGORIES)->required(),
                TextInput::make('brand'),
                // Price changes are owner-only; employees can only set the price when creating.
                TextInput::make('price')
                    ->label('Selling price (BDT)')
                    ->numeric()
                    ->minValue(0)
                    ->required()
                    ->disabled(fn (string $operation) => $operation === 'edit' && ! auth()->user()->isOwner())
                    ->helperText(fn (string $operation) => $operation === 'edit' && ! auth()->user()->isOwner() ? 'Only the owner can change the price.' : null),
                Toggle::make('is_active')->label('Active')->default(true),
                Textarea::make('description')->columnSpanFull(),
            ]);
    }
}
