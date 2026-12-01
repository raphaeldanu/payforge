<?php

namespace App\Filament\Resources\Currencies\Pages;

use App\Filament\Resources\Currencies\Actions\CurrencyStatusActions;
use App\Filament\Resources\Currencies\CurrencyResource;
use App\Services\CurrencyService;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditCurrency extends EditRecord
{
    protected static string $resource = CurrencyResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            CurrencyStatusActions::activate(),
            CurrencyStatusActions::deactivate(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        unset($data['code'], $data['minor_unit'], $data['status']);

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        unset($data['code'], $data['minor_unit'], $data['status']);

        return app(CurrencyService::class)->update($record, $data);
    }
}
