<?php

namespace App\Filament\Resources\Currencies\Schemas;

use App\Enums\CurrencyStatus;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class CurrencyInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('code')
                    ->label('Currency code'),
                TextEntry::make('name'),
                TextEntry::make('symbol')
                    ->formatStateUsing(fn (?string $state): string => filled($state) ? $state : '—'),
                TextEntry::make('minor_unit')
                    ->label('Minor unit'),
                TextEntry::make('status')
                    ->badge()
                    ->formatStateUsing(fn (CurrencyStatus $state): string => ucfirst($state->value))
                    ->color(fn (CurrencyStatus $state): string => $state === CurrencyStatus::ACTIVE ? 'success' : 'gray'),
                TextEntry::make('created_at')
                    ->label('Created')
                    ->dateTime(),
                TextEntry::make('updated_at')
                    ->label('Updated')
                    ->dateTime(),
            ]);
    }
}
