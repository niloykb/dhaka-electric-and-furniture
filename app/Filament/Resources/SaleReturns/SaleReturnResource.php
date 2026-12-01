<?php

namespace App\Filament\Resources\SaleReturns;

use App\Filament\Resources\SaleReturns\Pages\CreateSaleReturn;
use App\Filament\Resources\SaleReturns\Pages\ListSaleReturns;
use App\Filament\Resources\SaleReturns\Pages\ViewSaleReturn;
use App\Filament\Resources\SaleReturns\Schemas\SaleReturnForm;
use App\Filament\Resources\SaleReturns\Schemas\SaleReturnInfolist;
use App\Filament\Resources\SaleReturns\Tables\SaleReturnsTable;
use App\Models\SaleReturn;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class SaleReturnResource extends Resource
{
    protected static ?string $model = SaleReturn::class;

    protected static ?string $modelLabel = 'return / exchange';

    protected static ?string $pluralModelLabel = 'returns & exchanges';

    public static function getNavigationBadge(): ?string
    {
        $pending = auth()->user()?->isOwner() ? SaleReturn::where('status', 'pending')->count() : 0;

        return $pending ? (string) $pending : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowUturnLeft;

    public static function form(Schema $schema): Schema
    {
        return SaleReturnForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return SaleReturnInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SaleReturnsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSaleReturns::route('/'),
            'create' => CreateSaleReturn::route('/create'),
            'view' => ViewSaleReturn::route('/{record}'),
        ];
    }
}
