<?php

namespace App\Filament\Resources\Merchants\Schemas;

use App\Models\Currency;
use App\Models\MerchantDetail;
use App\Models\User;
use Closure;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class MerchantForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Account Information')
                    ->description('Merchant Login Credentials')
                    ->schema([
                        TextInput::make('name')
                            ->label('Name')
                            ->required()
                            ->maxLength(255),

                        TextInput::make('email')
                            ->label('Email')
                            ->email()
                            ->required()
                            ->autocomplete(false)
                            ->unique(ignoreRecord: true)
                            ->maxLength(255)
                            ->rule(function (?User $record, Get $get): Closure {
                                return function (string $attribute, mixed $value, Closure $fail) use ($record, $get): void {
                                    if (filled($get('business_email'))) {
                                        return;
                                    }

                                    $email = trim((string) $value);

                                    if ($email === '') {
                                        return;
                                    }

                                    $query = MerchantDetail::query()->where('email', $email);

                                    if ($record !== null) {
                                        $query->where('user_id', '!=', $record->getKey());
                                    }

                                    if ($query->exists()) {
                                        $fail('This email is already used as a merchant business email.');
                                    }
                                };
                            }),

                        TextInput::make('password')
                            ->label('Password')
                            ->password()
                            ->required()
                            ->revealable()
                            ->autocomplete(false)
                            ->minLength(8)
                            ->dehydrated(fn ($state) => filled($state))
                            ->visibleOn('create'),

                        TextInput::make('password_confirmation')
                            ->label('Confirm Password')
                            ->password()
                            ->required()
                            ->revealable()
                            ->autocomplete(false)
                            ->same('password')
                            ->dehydrated(false)
                            ->visibleOn('create'),
                    ])->columns(2),

                Section::make('Business Information')
                    ->description('Merchant business detail.')
                    ->schema([
                        TextInput::make('merchant_business_name')
                            ->label('Business Name')
                            ->required()
                            ->maxLength(150),

                        TextInput::make('merchant_legal_name')
                            ->label('Legal Name')
                            ->required()
                            ->maxLength(200),

                        TextInput::make('business_email')
                            ->label('Business Email')
                            ->email()
                            ->maxLength(255)
                            ->rule(function (?User $record): Closure {
                                return function (string $attribute, mixed $value, Closure $fail) use ($record): void {
                                    $email = trim((string) $value);

                                    if ($email === '') {
                                        return;
                                    }

                                    $query = MerchantDetail::query()->where('email', $email);

                                    if ($record !== null) {
                                        $query->where('user_id', '!=', $record->getKey());
                                    }

                                    if ($query->exists()) {
                                        $fail('This business email is already in use.');
                                    }
                                };
                            }),

                        TextInput::make('merchant_phone')
                            ->label('Phone')
                            ->tel()
                            ->maxLength(30),

                        TextInput::make('merchant_website')
                            ->label('Website')
                            ->url()
                            ->maxLength(200),

                        TextInput::make('merchant_country_code')
                            ->label('Country Code')
                            ->required()
                            ->minLength(2)
                            ->maxLength(2)
                            ->dehydrateStateUsing(fn (?string $state): string => strtoupper(trim((string) $state)))
                            ->helperText('Two-letter country code, for example US.'),

                        Select::make('merchant_currency_id')
                            ->label('Currency')
                            ->options(fn () => Currency::query()
                                ->where('status', 'active')
                                ->orderBy('code')
                                ->pluck('code', 'id')
                                ->all())
                            ->searchable()
                            ->required()
                            ->disabledOn('edit'),

                        Textarea::make('merchant_notes')
                            ->label('Notes')
                            ->rows(3)
                            ->columnSpanFull(),
                    ])->columns(2),
            ])->columns(1);
    }
}
