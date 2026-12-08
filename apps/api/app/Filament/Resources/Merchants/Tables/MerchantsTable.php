<?php

namespace App\Filament\Resources\Merchants\Tables;

use App\Enums\MerchantStatus;
use App\Filament\Resources\Merchants\Actions\MerchantPasswordActions;
use App\Filament\Resources\Merchants\Actions\MerchantStatusActions;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class MerchantsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('merchantDetail.public_id')
                    ->label('Merchant ID')
                    ->searchable()
                    ->copyable(),

                TextColumn::make('merchantDetail.business_name')
                    ->label('Business Name')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('name')
                    ->label('Account Name')
                    ->searchable(),

                TextColumn::make('email')
                    ->label('Login Email')
                    ->searchable(),

                TextColumn::make('merchantDetail.currency.code')
                    ->label('Currency'),

                TextColumn::make('merchantDetail.status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn ($state) => $state instanceof MerchantStatus
                        ? $state->label()
                        : ucfirst((string) $state))
                    ->color(fn ($state) => match ($state instanceof MerchantStatus
                        ? $state
                        : MerchantStatus::tryFrom((string) $state)) {
                        MerchantStatus::ACTIVE => 'success',
                        MerchantStatus::PENDING => 'warning',
                        MerchantStatus::SUSPENDED => 'danger',
                        MerchantStatus::INACTIVE => 'gray',
                        default => 'gray',
                    }),
            ])
            ->filters([
                SelectFilter::make('merchant_status')
                    ->label('Merchant Status')
                    ->options([
                        'pending' => 'Pending',
                        'active' => 'Active',
                        'suspended' => 'Suspended',
                        'inactive' => 'Inactive',
                    ])
                    ->query(function ($query, array $data) {
                        if (blank($data['value'] ?? null)) {
                            return $query;
                        }

                        return $query->whereHas(
                            'merchantDetail',
                            fn ($query) => $query->where(
                                'status',
                                $data['value']
                            )
                        );
                    }),
            ])
            ->recordActions([
                ActionGroup::make([
                    EditAction::make()
                        ->hiddenLabel()
                        ->tooltip('Edit merchant'),

                    MerchantStatusActions::activate()->hiddenLabel(),
                    MerchantStatusActions::suspend()->hiddenLabel(),
                    MerchantPasswordActions::resetPassword()->hiddenLabel(),
                ])->buttonGroup(),
            ])
            ->defaultSort('created_at', 'desc');
    }
}
