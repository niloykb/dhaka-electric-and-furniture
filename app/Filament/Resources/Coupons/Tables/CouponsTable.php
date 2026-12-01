<?php

namespace App\Filament\Resources\Coupons\Tables;

use App\Models\Coupon;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CouponsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')->searchable()->weight('bold')->copyable(),
                TextColumn::make('value')
                    ->formatStateUsing(fn (Coupon $record): string => $record->type === 'percent' ? rtrim(rtrim($record->value, '0'), '.').'%' : '৳'.number_format($record->value)),
                TextColumn::make('min_purchase')->label('Min purchase')->money('BDT'),
                TextColumn::make('used_count')->label('Used')
                    ->formatStateUsing(fn (Coupon $record): string => $record->used_count.' / '.($record->max_uses ?? '∞')),
                TextColumn::make('expires_at')->label('Expires')->date('d M Y')->placeholder('Never')->sortable(),
                IconColumn::make('is_active')->label('Active')->boolean(),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }
}
