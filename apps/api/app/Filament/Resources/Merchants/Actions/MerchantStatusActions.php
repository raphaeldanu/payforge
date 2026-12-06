<?php

namespace App\Filament\Resources\Merchants\Actions;

use App\Actions\Merchant\UpdateMerchantStatus;
use App\Enums\MerchantStatus;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;

class MerchantStatusActions
{
    public static function activate(): Action
    {
        return Action::make('activate')
            ->label('Activate')
            ->icon(Heroicon::OutlinedCheckCircle)
            ->color('success')
            ->tooltip('Activate merchant')
            ->requiresConfirmation()
            ->modalHeading('Activate merchant')
            ->modalDescription('The merchant will be able to process payments again.')
            ->visible(fn (User $record): bool => $record->merchantDetail !== null
                && $record->merchantDetail->status !== MerchantStatus::ACTIVE)
            ->action(function (User $record): void {
                app(UpdateMerchantStatus::class)->execute($record, MerchantStatus::ACTIVE);

                Notification::make()
                    ->success()
                    ->title('Merchant activated')
                    ->send();
            });
    }

    public static function suspend(): Action
    {
        return Action::make('suspend')
            ->label('Suspend')
            ->icon(Heroicon::OutlinedNoSymbol)
            ->color('danger')
            ->tooltip('Suspend merchant')
            ->requiresConfirmation()
            ->modalHeading('Suspend merchant')
            ->modalDescription('The merchant will no longer be able to process payments until reactivated.')
            ->visible(fn (User $record): bool => $record->merchantDetail?->status === MerchantStatus::ACTIVE)
            ->action(function (User $record): void {
                app(UpdateMerchantStatus::class)->execute($record, MerchantStatus::SUSPENDED);

                Notification::make()
                    ->success()
                    ->title('Merchant suspended')
                    ->send();
            });
    }
}
