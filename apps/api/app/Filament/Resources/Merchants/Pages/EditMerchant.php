<?php

namespace App\Filament\Resources\Merchants\Pages;

use App\Actions\Merchant\UpdateMerchant as UpdateMerchantAction;
use App\Filament\Resources\Merchants\MerchantResource;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Override;

class EditMerchant extends EditRecord
{
    protected static string $resource = MerchantResource::class;

    #[Override]
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $merchant = $this->record->merchantDetail;

        $data['merchant_business_name'] = $merchant?->business_name;
        $data['merchant_legal_name'] = $merchant?->legal_name;
        $data['business_email'] = $merchant?->email;
        $data['merchant_phone'] = $merchant?->phone;
        $data['merchant_website'] = $merchant?->website;
        $data['merchant_country_code'] = $merchant?->country_code;
        $data['merchant_currency_id'] = $merchant?->currency_id;
        $data['merchant_notes'] = $merchant?->notes;

        return $data;
    }

    #[Override]
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return app(UpdateMerchantAction::class)->execute(
            $record,
            [
                'name' => $data['name'],
                'email' => $data['email'],

                'business_name' => $data['merchant_business_name'],
                'legal_name' => $data['merchant_legal_name'] ?? null,
                'business_email' => $data['business_email'] ?? null,
                'phone' => $data['merchant_phone'] ?? null,
                'website' => $data['merchant_website'] ?? null,
                'country_code' => $data['merchant_country_code'],
                'notes' => $data['merchant_notes'] ?? null,
            ]
        );
    }
}
