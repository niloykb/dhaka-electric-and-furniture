<?php

namespace App\Filament\Resources\Users\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable(),
                TextColumn::make('email')->searchable(),
                TextColumn::make('phone')->searchable(),
                TextColumn::make('roles.name')->badge(),
                TextColumn::make('shop.name')->label('Shop')->placeholder('All shops'),
                TextColumn::make('discount_limit')->label('Discount limit')->money('BDT')->sortable(),
                IconColumn::make('is_active')->label('Active')->boolean(),
            ])
            ->filters([
                SelectFilter::make('shop')->relationship('shop', 'name'),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
