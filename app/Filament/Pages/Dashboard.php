<?php

namespace App\Filament\Pages;

use App\Models\Shop;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class Dashboard extends BaseDashboard
{
    use HasFiltersForm;

    protected static ?string $title = 'Dashboard & Reports';

    public function filtersForm(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->columnSpanFull()
                    ->columns(3)
                    ->schema([
                        Select::make('shop_id')
                            ->label('Shop')
                            ->placeholder('All shops')
                            ->options(fn (): array => Shop::pluck('name', 'id')->all())
                            ->visible(fn (): bool => auth()->user()->isOwner()),
                        DatePicker::make('startDate')->label('From')->default(today())->maxDate(today()),
                        DatePicker::make('endDate')->label('To')->default(today())->maxDate(today()),
                    ]),
            ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('print')
                ->label('Print report')
                ->icon('heroicon-o-printer')
                ->url(fn (): string => route('filament.admin.reports.print', array_filter($this->filters ?? [])))
                ->openUrlInNewTab(),
        ];
    }
}
