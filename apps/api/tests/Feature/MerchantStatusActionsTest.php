<?php

use App\Enums\MerchantStatus;
use App\Enums\UserAccountType;
use App\Filament\Resources\Merchants\Actions\MerchantStatusActions;
use App\Filament\Resources\Merchants\Pages\ListMerchants;
use App\Models\Currency;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    $this->actingAs(User::factory()->admin()->create());
});

function createMerchantWithStatus(MerchantStatus $status): User
{
    $currency = Currency::factory()->create(['code' => 'USD']);

    $merchant = User::factory()->create([
        'account_type' => UserAccountType::MERCHANT,
    ]);

    $merchant->merchantDetail()->create([
        'business_name' => 'Demo Store',
        'email' => $merchant->email,
        'country_code' => 'US',
        'currency_id' => $currency->id,
        'status' => $status,
    ]);

    return $merchant;
}

it('activates a pending merchant from the table action', function () {
    $merchant = createMerchantWithStatus(MerchantStatus::PENDING);

    Livewire::test(ListMerchants::class)
        ->callAction(TestAction::make('activate')->table($merchant));

    expect($merchant->refresh()->merchantDetail->status)->toBe(MerchantStatus::ACTIVE);
});

it('suspends an active merchant from the table action', function () {
    $merchant = createMerchantWithStatus(MerchantStatus::ACTIVE);

    Livewire::test(ListMerchants::class)
        ->callAction(TestAction::make('suspend')->table($merchant));

    expect($merchant->refresh()->merchantDetail->status)->toBe(MerchantStatus::SUSPENDED);
});

it('provides a tooltip for each status action', function () {
    expect(MerchantStatusActions::activate()->getTooltip())->toBe('Activate merchant')
        ->and(MerchantStatusActions::suspend()->getTooltip())->toBe('Suspend merchant');
});
