<?php

namespace App\Filament\Resources\Merchants\Pages;

use App\Actions\Merchant\CreateMerchant as CreateMerchantAction;
use App\Filament\Resources\Merchants\MerchantResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Override;

class CreateMerchant extends CreateRecord
{
    protected static string $resource = MerchantResource::class;

    #[Override]
    protected function handleRecordCreation(array $data): Model
    {
        return app(CreateMerchantAction::class)->execute([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],

            'business_name' => $data['merchant_business_name'],
            'legal_name' => $data['merchant_legal_name'] ?? null,
            'business_email' => $data['business_email'] ?? null,
            'phone' => $data['merchant_phone'] ?? null,
            'website' => $data['merchant_website'] ?? null,
            'country_code' => $data['merchant_country_code'],
            'currency_id' => $data['merchant_currency_id'],
            'notes' => $data['merchant_notes'] ?? null,
        ]);
    }
}
