<?php

namespace App\Filament\Resources\SaleReturns\Pages;

use App\Actions\ProcessReturn;
use App\Filament\Resources\SaleReturns\SaleReturnResource;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateSaleReturn extends CreateRecord
{
    protected static string $resource = SaleReturnResource::class;

    protected static ?string $title = 'New return / exchange';

    protected function handleRecordCreation(array $data): Model
    {
        return ProcessReturn::request($data, auth()->user());
    }

    protected function getCreatedNotification(): ?Notification
    {
        return $this->record->status === 'approved'
            ? Notification::make()->success()->title('Return processed')->body(ProcessReturn::balanceText($this->record))
            : Notification::make()->warning()->title('Sent to the owner for approval')->body('Stock and money will be adjusted after approval.');
    }

    protected function getRedirectUrl(): string
    {
        return SaleReturnResource::getUrl('view', ['record' => $this->record]);
    }
}
