<?php

namespace App\Filament\Resources\Sales\Pages;

use App\Actions\PlaceSale;
use App\Filament\Resources\Sales\SaleResource;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateSale extends CreateRecord
{
    protected static string $resource = SaleResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return PlaceSale::run($data, auth()->user());
    }

    protected function getCreatedNotification(): ?Notification
    {
        return $this->record->status === 'pending'
            ? Notification::make()->warning()->title('Discount is above your limit')->body('The sale was sent to the owner for approval. Stock is not reduced yet.')
            : Notification::make()->success()->title("Sale {$this->record->invoice_no} completed");
    }

    protected function getRedirectUrl(): string
    {
        return SaleResource::getUrl('view', ['record' => $this->record]);
    }
}
