<?php

namespace App\Support;

use App\Filament\Resources\SaleReturns\SaleReturnResource;
use App\Filament\Resources\Sales\SaleResource;
use App\Models\Sale;
use App\Models\SaleReturn;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Collection;

/** Sends bell (database) notifications in the admin panel. */
class Notifier
{
    /**
     * @param  User|Collection<int, User>  $users
     */
    public static function notify(User|Collection $users, string $title, string $body, string $status, Sale|SaleReturn $record): void
    {
        $url = $record instanceof Sale
            ? SaleResource::getUrl('view', ['record' => $record])
            : SaleReturnResource::getUrl('view', ['record' => $record]);

        Notification::make()
            ->title($title)
            ->body($body)
            ->status($status)
            ->actions([Action::make('open')->label('Open')->url($url)->markAsRead()])
            ->sendToDatabase($users);
    }

    public static function notifyOwners(string $title, string $body, Sale|SaleReturn $record): void
    {
        self::notify(User::role('owner')->get(), $title, $body, 'warning', $record);
    }
}
