<?php

namespace App\Filament\Resources\EmiPlans\Pages;

use App\Filament\Resources\EmiPlans\EmiPlanResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListEmiPlans extends ListRecords
{
    protected static string $resource = EmiPlanResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
