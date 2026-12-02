<?php

namespace App\Filament\Resources\Currencies\Pages;

use App\Enums\CurrencyStatus;
use App\Filament\Resources\Currencies\CurrencyResource;
use App\Models\Currency;
use App\Services\CurrencyService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateCurrency extends CreateRecord
{
    protected static string $resource = CurrencyResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $status = $data['status'] ?? CurrencyStatus::ACTIVE->value;
        unset($data['status']);

        try {
            return DB::transaction(function () use ($data, $status): Currency {
                $service = app(CurrencyService::class);
                $currency = $service->create($data);

                if ($status === CurrencyStatus::INACTIVE->value) {
                    $currency = $service->deactivate($currency);
                }

                return $currency;
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'data.code' => 'This currency code already exists.',
            ]);
        }
    }
}
