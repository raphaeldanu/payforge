<?php

use App\Enums\MerchantStatus;
use App\Enums\UserAccountType;
use App\Filament\Resources\Merchants\Pages\EditMerchant;
use App\Models\Currency;
use App\Models\MerchantDetail;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    $this->actingAs(User::factory()->admin()->create());
});

/**
 * @return array{0: User, 1: MerchantDetail}
 */
function createEditableMerchant(): array
{
    $merchant = User::factory()->merchant()->create([
        'name' => 'Jamie Merchant',
        'email' => 'jamie@example.test',
        'password' => 'secret-password',
    ]);

    $detail = MerchantDetail::factory()->forUser($merchant)->create([
        'business_name' => 'Jamie Store',
        'legal_name' => 'Jamie Store LLC',
        'phone' => '+1-555-0101',
        'website' => 'https://jamie.example.test',
        'country_code' => 'US',
        'status' => MerchantStatus::PENDING,
        'notes' => 'Original notes.',
    ]);

    return [$merchant, $detail];
}

it('prefills the merchant account and business fields', function () {
    [$merchant, $detail] = createEditableMerchant();

    Livewire::test(EditMerchant::class, ['record' => $merchant->getRouteKey()])
        ->assertFormSet([
            'name' => 'Jamie Merchant',
            'email' => 'jamie@example.test',
            'merchant_business_name' => 'Jamie Store',
            'merchant_legal_name' => 'Jamie Store LLC',
            'merchant_phone' => '+1-555-0101',
            'merchant_website' => 'https://jamie.example.test',
            'merchant_country_code' => 'US',
            'merchant_currency_id' => $detail->currency_id,
            'merchant_notes' => 'Original notes.',
        ]);
});

it('updates the merchant account and business fields', function () {
    [$merchant] = createEditableMerchant();

    Livewire::test(EditMerchant::class, ['record' => $merchant->getRouteKey()])
        ->fillForm([
            'name' => 'Jamie Updated',
            'email' => 'jamie.updated@example.test',
            'merchant_business_name' => 'Updated Store',
            'merchant_legal_name' => 'Updated Store LLC',
            'business_email' => 'billing@updated.example.test',
            'merchant_phone' => '+1-555-0202',
            'merchant_website' => 'https://updated.example.test',
            'merchant_notes' => 'Updated notes.',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $merchant->refresh();

    expect($merchant->name)->toBe('Jamie Updated')
        ->and($merchant->email)->toBe('jamie.updated@example.test')
        ->and($merchant->merchantDetail->business_name)->toBe('Updated Store')
        ->and($merchant->merchantDetail->legal_name)->toBe('Updated Store LLC')
        ->and($merchant->merchantDetail->email)->toBe('billing@updated.example.test')
        ->and($merchant->merchantDetail->phone)->toBe('+1-555-0202')
        ->and($merchant->merchantDetail->website)->toBe('https://updated.example.test')
        ->and($merchant->merchantDetail->notes)->toBe('Updated notes.')
        ->and($merchant->merchantDetail->status)->toBe(MerchantStatus::PENDING);
});

it('does not change the merchant currency', function () {
    [$merchant, $detail] = createEditableMerchant();
    $otherCurrency = Currency::factory()->create(['code' => 'EUR']);

    Livewire::test(EditMerchant::class, ['record' => $merchant->getRouteKey()])
        ->fillForm(['merchant_currency_id' => $otherCurrency->id])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($detail->fresh()->currency_id)->toBe($detail->currency_id);
});

it('keeps the existing password when the merchant is saved', function () {
    [$merchant] = createEditableMerchant();

    Livewire::test(EditMerchant::class, ['record' => $merchant->getRouteKey()])
        ->fillForm(['name' => 'Renamed Merchant'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(Hash::check('secret-password', $merchant->fresh()->password))->toBeTrue();
});

it('does not change the account type or admin flag', function () {
    [$merchant] = createEditableMerchant();

    Livewire::test(EditMerchant::class, ['record' => $merchant->getRouteKey()])
        ->fillForm(['name' => 'Renamed Merchant'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($merchant->fresh()->account_type)->toBe(UserAccountType::MERCHANT)
        ->and($merchant->fresh()->is_admin)->toBeFalse();
});

it('rejects a duplicate email address', function () {
    [$merchant] = createEditableMerchant();

    User::factory()->create(['email' => 'taken@example.test']);

    Livewire::test(EditMerchant::class, ['record' => $merchant->getRouteKey()])
        ->fillForm(['email' => 'taken@example.test'])
        ->call('save')
        ->assertHasFormErrors(['email']);

    expect($merchant->fresh()->email)->toBe('jamie@example.test');
});

it('rejects a business email that another merchant already uses', function () {
    [$merchant] = createEditableMerchant();

    $otherMerchant = User::factory()->merchant()->create();

    MerchantDetail::factory()->forUser($otherMerchant)->create([
        'email' => 'taken@example.test',
    ]);

    Livewire::test(EditMerchant::class, ['record' => $merchant->getRouteKey()])
        ->fillForm(['business_email' => 'taken@example.test'])
        ->call('save')
        ->assertHasFormErrors(['business_email']);

    expect($merchant->fresh()->merchantDetail->email)->toBe('jamie@example.test');
});

it('does not open the edit page for users that are not merchants', function () {
    $admin = User::factory()->admin()->create();

    $this->get("/admin/merchants/{$admin->getRouteKey()}/edit")
        ->assertNotFound();
});

it('requires the account and business fields', function () {
    [$merchant] = createEditableMerchant();

    Livewire::test(EditMerchant::class, ['record' => $merchant->getRouteKey()])
        ->fillForm([
            'name' => '',
            'email' => '',
            'merchant_business_name' => '',
            'merchant_legal_name' => '',
        ])
        ->call('save')
        ->assertHasFormErrors([
            'name',
            'email',
            'merchant_business_name',
            'merchant_legal_name',
        ]);

    expect($merchant->fresh()->name)->toBe('Jamie Merchant');
});
