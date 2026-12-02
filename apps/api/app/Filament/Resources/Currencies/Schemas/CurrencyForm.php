<?php

namespace App\Filament\Resources\Currencies\Schemas;

use App\Enums\CurrencyStatus;
use App\Models\Currency;
use Closure;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class CurrencyForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('code')
                    ->label('Currency code')
                    ->trim()
                    ->required()
                    ->minLength(3)
                    ->maxLength(3)
                    ->regex('/^[A-Za-z]{3}$/')
                    ->dehydrateStateUsing(fn (?string $state): string => strtoupper(trim((string) $state)))
                    ->rule(function (?Currency $record): Closure {
                        return function (string $attribute, mixed $value, Closure $fail) use ($record): void {
                            $code = strtoupper(trim((string) $value));

                            $query = Currency::query()->whereRaw('UPPER(code) = ?', [$code]);

                            if ($record !== null) {
                                $query->whereKeyNot($record->getKey());
                            }

                            if ($query->exists()) {
                                $fail('This currency code already exists.');
                            }
                        };
                    })
                    ->disabledOn('edit')
                    ->dehydrated(fn (string $operation): bool => $operation === 'create')
                    ->helperText('Three-letter ISO currency code, for example USD. Cannot be changed after creation.')
                    ->columnSpanFull(),
                TextInput::make('name')
                    ->required()
                    ->maxLength(100)
                    ->columnSpanFull(),
                TextInput::make('symbol')
                    ->maxLength(10)
                    ->dehydrateStateUsing(fn (?string $state): ?string => filled($state) ? $state : null)
                    ->helperText('Optional display symbol, for example $, €, or Rp.'),
                Select::make('minor_unit')
                    ->label('Minor unit')
                    ->options(self::minorUnitOptions())
                    ->default(2)
                    ->required()
                    ->disabledOn('edit')
                    ->dehydrated(fn (string $operation): bool => $operation === 'create')
                    ->helperText('Decimal places used when storing amounts. Cannot be changed after creation.'),
                Select::make('status')
                    ->options(self::statusOptions())
                    ->default(CurrencyStatus::ACTIVE->value)
                    ->required()
                    ->formatStateUsing(fn (CurrencyStatus|string|null $state): ?string => $state instanceof CurrencyStatus ? $state->value : $state)
                    ->disabledOn('edit')
                    ->dehydrated(fn (string $operation): bool => $operation === 'create')
                    ->helperText('Use the list actions to change status after creation.'),
            ]);
    }

    /**
     * @return array<int, string>
     */
    public static function minorUnitOptions(): array
    {
        return [
            0 => '0 — no decimal places (for example JPY, IDR)',
            1 => '1 decimal place',
            2 => '2 decimal places (for example USD, EUR)',
            3 => '3 decimal places',
            4 => '4 decimal places',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function statusOptions(): array
    {
        return collect(CurrencyStatus::cases())
            ->mapWithKeys(fn (CurrencyStatus $status): array => [$status->value => ucfirst($status->value)])
            ->all();
    }
}
