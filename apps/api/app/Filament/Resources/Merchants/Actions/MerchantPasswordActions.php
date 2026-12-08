<?php

namespace App\Filament\Resources\Merchants\Actions;

use App\Filament\Resources\Merchants\MerchantResource;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;

class MerchantPasswordActions
{
    public static function resetPassword(): Action
    {
        return Action::make('resetPassword')
            ->label('Reset Password')
            ->icon(Heroicon::OutlinedKey)
            ->color('warning')
            ->tooltip('Reset merchant password')
            ->visible(fn (): bool => auth()->user()?->isAdmin() ?? false)
            ->url(fn (User $record): string => MerchantResource::getUrl('reset-password', [
                'record' => $record,
            ]));
    }
}
