<?php

namespace App\Filament\Resources\Sales\Pages;

use App\Actions\CollectPayment;
use App\Filament\Resources\Sales\SaleResource;
use App\Models\Payment;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;

class ViewSale extends ViewRecord
{
    protected static string $resource = SaleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('collectPayment')
                ->label(fn () => $this->record->payment_type === 'emi' ? 'Collect EMI payment' : 'Collect due')
                ->icon('heroicon-o-banknotes')
                ->color('success')
                ->visible(fn () => CollectPayment::canCollect($this->record, auth()->user()))
                ->fillForm(function () {
                    // Suggest the next instalment for EMI, or the full due for cash sales.
                    $next = $this->record->installments()->where('status', '!=', 'paid')->first();
                    $amount = $next ? (float) $next->amount - (float) $next->paid_amount : (float) $this->record->due;

                    return ['amount' => min($amount, (float) $this->record->due), 'method' => 'cash'];
                })
                ->schema([
                    TextInput::make('amount')->label('Amount (BDT)')->numeric()->prefix('৳')->required()
                        ->minValue(1)->maxValue(fn () => (float) $this->record->due)
                        ->helperText(fn () => 'Due: ৳'.number_format($this->record->due, 2)),
                    Select::make('method')->options(Payment::METHODS)->required(),
                    TextInput::make('note'),
                ])
                ->action(function (array $data) {
                    CollectPayment::run($this->record, (float) $data['amount'], $data['method'], auth()->user(), $data['note'] ?? null);
                    $this->record->refresh();
                    Notification::make()->success()->title('Payment of ৳'.number_format($data['amount'], 2).' recorded')->send();
                }),
            Action::make('print')
                ->label('Print slip')
                ->icon('heroicon-o-printer')
                ->url(fn () => route('filament.admin.sales.slip', $this->record))
                ->openUrlInNewTab(),
        ];
    }
}
