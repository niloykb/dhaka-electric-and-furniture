<?php

namespace App\Filament\Resources\EmiPlans\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class EmiPlanForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')->required()->placeholder('e.g. 6 Months EMI'),
                TextInput::make('months')->integer()->minValue(1)->maxValue(60)->required(),
                TextInput::make('interest_rate')->label('Interest (flat %)')->numeric()->minValue(0)->suffix('%')->default(0)->required(),
                TextInput::make('min_down_payment_percent')->label('Minimum down payment')->numeric()->minValue(0)->maxValue(99)->suffix('%')->default(0)->required(),
                Toggle::make('is_active')->label('Active')->default(true),
            ]);
    }
}
