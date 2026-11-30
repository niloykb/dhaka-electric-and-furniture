<?php

namespace App\Filament\Resources\EmiPlans;

use App\Filament\Resources\EmiPlans\Pages\CreateEmiPlan;
use App\Filament\Resources\EmiPlans\Pages\EditEmiPlan;
use App\Filament\Resources\EmiPlans\Pages\ListEmiPlans;
use App\Filament\Resources\EmiPlans\Schemas\EmiPlanForm;
use App\Filament\Resources\EmiPlans\Tables\EmiPlansTable;
use App\Models\EmiPlan;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class EmiPlanResource extends Resource
{
    protected static ?string $model = EmiPlan::class;

    protected static ?string $modelLabel = 'EMI plan';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    public static function form(Schema $schema): Schema
    {
        return EmiPlanForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return EmiPlansTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEmiPlans::route('/'),
            'create' => CreateEmiPlan::route('/create'),
            'edit' => EditEmiPlan::route('/{record}/edit'),
        ];
    }
}
