<?php

namespace App\Filament\Resources\Currencies\Actions;

use App\Enums\CurrencyStatus;
use App\Models\Currency;
use App\Services\CurrencyService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;

class CurrencyStatusActions
{
    public static function activate(): Action
    {
        return Action::make('activate')
            ->label('Activate')
            ->icon(Heroicon::OutlinedCheckCircle)
            ->color('success')
            ->requiresConfirmation()
            ->modalHeading('Activate currency')
            ->modalDescription('This currency will be available in the default active currency list.')
            ->visible(fn (Currency $record): bool => $record->status === CurrencyStatus::INACTIVE)
            ->authorize('update')
            ->action(function (Currency $record): void {
                app(CurrencyService::class)->activate($record);

                Notification::make()
                    ->success()
                    ->title('Currency activated')
                    ->send();
            });
    }

    public static function deactivate(): Action
    {
        return Action::make('deactivate')
            ->label('Deactivate')
            ->icon(Heroicon::OutlinedXCircle)
            ->color('danger')
            ->requiresConfirmation()
            ->modalHeading('Deactivate currency')
            ->modalDescription('This currency will no longer appear in the default active currency list. Existing records are not deleted.')
            ->visible(fn (Currency $record): bool => $record->status === CurrencyStatus::ACTIVE)
            ->authorize('update')
            ->action(function (Currency $record): void {
                app(CurrencyService::class)->deactivate($record);

                Notification::make()
                    ->success()
                    ->title('Currency deactivated')
                    ->send();
            });
    }
}
