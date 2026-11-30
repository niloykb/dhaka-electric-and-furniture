<?php

namespace App\Filament\Resources\EmiPlans\Pages;

use App\Filament\Resources\EmiPlans\EmiPlanResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditEmiPlan extends EditRecord
{
    protected static string $resource = EmiPlanResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
