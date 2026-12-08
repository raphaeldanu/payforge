<?php

namespace App\Filament\Resources\Currencies\Tables;

use App\Enums\CurrencyStatus;
use App\Filament\Resources\Currencies\Actions\CurrencyStatusActions;
use App\Filament\Resources\Currencies\Schemas\CurrencyForm;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class CurrenciesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')
                    ->label('Code')
                    ->weight(FontWeight::Bold)
                    ->searchable()
                    ->sortable()
                    ->copyable(),
                TextColumn::make('name')
                    ->searchable()
                    ->sortable()
                    ->wrap(),
                TextColumn::make('symbol')
                    ->searchable()
                    ->placeholder('—'),
                TextColumn::make('minor_unit')
                    ->label('Minor unit')
                    ->numeric()
                    ->alignCenter()
                    ->sortable(),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (CurrencyStatus $state): string => ucfirst($state->value))
                    ->color(fn (CurrencyStatus $state): string => $state === CurrencyStatus::ACTIVE ? 'success' : 'gray')
                    ->sortable(),
            ])
            ->defaultSort('code')
            ->searchPlaceholder('Search by code, name, or symbol')
            ->filters([
                SelectFilter::make('status')
                    ->options(CurrencyForm::statusOptions()),
            ])
            ->recordActions([
                ActionGroup::make([
                    ViewAction::make()->hiddenLabel(),
                    EditAction::make()->hiddenLabel(),
                    CurrencyStatusActions::activate()->hiddenLabel(),
                    CurrencyStatusActions::deactivate()->hiddenLabel(),
                ])->buttonGroup(),
            ])
            ->paginated([10, 25, 50, 100])
            ->defaultPaginationPageOption(25)
            ->emptyStateHeading('No currencies yet')
            ->emptyStateDescription('Create a currency to get started.')
            ->emptyStateIcon(Heroicon::OutlinedCurrencyDollar);
    }
}
