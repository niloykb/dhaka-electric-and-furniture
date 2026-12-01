<?php

namespace App\Filament\Resources\Sales\Pages;

use App\Actions\CollectPayment;
use App\Actions\ProcessReturn;
use App\Filament\Resources\SaleReturns\SaleReturnResource;
use App\Filament\Resources\Sales\SaleResource;
use App\Models\Payment;
use App\Models\SaleReturn;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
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
            Action::make('approve')
                ->label('Approve discount')
                ->icon('heroicon-o-check-circle')
                ->color('success')
                ->visible(fn (): bool => auth()->user()->isOwner() && $this->record->status === 'pending')
                ->requiresConfirmation()
                ->modalDescription(fn (): string => 'Discount ৳'.number_format($this->record->discount, 2).' by '.$this->record->seller->name.' (limit ৳'.number_format($this->record->seller->discount_limit, 2).'). Stock will be reduced.')
                ->action(function (): void {
                    $this->record->approve(auth()->user());
                    $this->record->refresh();
                    Notification::make()->success()->title('Sale approved')->send();
                }),
            Action::make('reject')
                ->icon('heroicon-o-x-circle')
                ->color('danger')
                ->visible(fn (): bool => auth()->user()->isOwner() && $this->record->status === 'pending')
                ->schema([Textarea::make('reason')->label('Reason (sent to the seller)')])
                ->action(function (array $data): void {
                    $this->record->reject(auth()->user(), $data['reason'] ?? null);
                    $this->record->refresh();
                    Notification::make()->success()->title('Sale rejected')->send();
                }),
            Action::make('return')
                ->label('Return / exchange')
                ->icon('heroicon-o-arrow-uturn-left')
                ->color('gray')
                ->visible(fn (): bool => ProcessReturn::isReturnable($this->record) && auth()->user()->can('create', SaleReturn::class))
                ->url(fn (): string => SaleReturnResource::getUrl('create', ['sale' => $this->record->id])),
            Action::make('print')
                ->label('Print slip')
                ->icon('heroicon-o-printer')
                ->url(fn () => route('filament.admin.sales.slip', $this->record))
                ->openUrlInNewTab(),
        ];
    }
}
