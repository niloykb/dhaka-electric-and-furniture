<?php

namespace App\Filament\Resources\SaleReturns\Pages;

use App\Actions\ProcessReturn;
use App\Filament\Resources\SaleReturns\SaleReturnResource;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;

class ViewSaleReturn extends ViewRecord
{
    protected static string $resource = SaleReturnResource::class;

    protected function getHeaderActions(): array
    {
        $canDecide = fn (): bool => auth()->user()->isOwner() && $this->record->status === 'pending';

        return [
            Action::make('approve')
                ->icon('heroicon-o-check-circle')
                ->color('success')
                ->visible($canDecide)
                ->requiresConfirmation()
                ->modalDescription(fn (): string => 'Stock will be adjusted. '.ProcessReturn::balanceText($this->record))
                ->action(function (): void {
                    ProcessReturn::approve($this->record, auth()->user());
                    $this->record->refresh();
                    Notification::make()->success()->title('Return approved')->body(ProcessReturn::balanceText($this->record))->send();
                }),
            Action::make('reject')
                ->icon('heroicon-o-x-circle')
                ->color('danger')
                ->visible($canDecide)
                ->schema([Textarea::make('reason')->label('Reason (sent to the employee)')])
                ->action(function (array $data): void {
                    ProcessReturn::reject($this->record, auth()->user(), $data['reason'] ?? null);
                    $this->record->refresh();
                    Notification::make()->success()->title('Return rejected')->send();
                }),
        ];
    }
}
