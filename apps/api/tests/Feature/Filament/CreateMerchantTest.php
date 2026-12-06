<?php

use App\Enums\MerchantStatus;
use App\Enums\UserAccountType;
use App\Filament\Resources\Merchants\Pages\CreateMerchant;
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
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function createMerchantFormData(array $overrides = []): array
{
    return [
        'name' => 'Jamie Merchant',
        'email' => 'jamie@example.test',
        'password' => 'secret-password',
        'password_confirmation' => 'secret-password',
        'merchant_business_name' => 'Jamie Store',
        'merchant_legal_name' => 'Jamie Store LLC',
        'business_email' => 'billing@jamie.example.test',
        'merchant_phone' => '+1-555-0101',
        'merchant_website' => 'https://jamie.example.test',
        'merchant_country_code' => 'us',
        'merchant_currency_id' => Currency::factory()->create(['code' => 'USD'])->id,
        'merchant_notes' => 'Created from the admin panel.',
        ...$overrides,
    ];
}

it('creates a merchant from the admin panel', function () {
    $data = createMerchantFormData();

    Livewire::test(CreateMerchant::class)
        ->fillForm($data)
        ->call('create')
        ->assertHasNoFormErrors();

    $merchant = User::query()->where('email', 'jamie@example.test')->firstOrFail();

    expect($merchant->is_admin)->toBeFalse()
        ->and($merchant->account_type)->toBe(UserAccountType::MERCHANT)
        ->and(Hash::check('secret-password', $merchant->password))->toBeTrue()
        ->and($merchant->merchantDetail)->not->toBeNull()
        ->and($merchant->merchantDetail->business_name)->toBe('Jamie Store')
        ->and($merchant->merchantDetail->legal_name)->toBe('Jamie Store LLC')
        ->and($merchant->merchantDetail->email)->toBe('billing@jamie.example.test')
        ->and($merchant->merchantDetail->phone)->toBe('+1-555-0101')
        ->and($merchant->merchantDetail->website)->toBe('https://jamie.example.test')
        ->and($merchant->merchantDetail->country_code)->toBe('US')
        ->and($merchant->merchantDetail->currency_id)->toBe($data['merchant_currency_id'])
        ->and($merchant->merchantDetail->status)->toBe(MerchantStatus::PENDING)
        ->and($merchant->merchantDetail->notes)->toBe('Created from the admin panel.');
});

it('requires the account and business fields', function () {
    Livewire::test(CreateMerchant::class)
        ->fillForm([
            'name' => '',
            'email' => '',
            'password' => '',
            'password_confirmation' => '',
            'merchant_business_name' => '',
            'merchant_legal_name' => '',
            'merchant_country_code' => '',
            'merchant_currency_id' => null,
        ])
        ->call('create')
        ->assertHasFormErrors([
            'name',
            'email',
            'password',
            'merchant_business_name',
            'merchant_legal_name',
            'merchant_country_code',
            'merchant_currency_id',
        ]);

    expect(User::query()->where('account_type', UserAccountType::MERCHANT)->count())->toBe(0);
});

it('rejects a password shorter than eight characters', function () {
    Livewire::test(CreateMerchant::class)
        ->fillForm(createMerchantFormData([
            'password' => 'short',
            'password_confirmation' => 'short',
        ]))
        ->call('create')
        ->assertHasFormErrors(['password']);

    expect(User::query()->where('account_type', UserAccountType::MERCHANT)->count())->toBe(0);
});

it('rejects a password confirmation that does not match', function () {
    Livewire::test(CreateMerchant::class)
        ->fillForm(createMerchantFormData([
            'password_confirmation' => 'another-password',
        ]))
        ->call('create')
        ->assertHasFormErrors(['password_confirmation']);

    expect(User::query()->where('account_type', UserAccountType::MERCHANT)->count())->toBe(0);
});

it('rejects a business email that another merchant already uses', function () {
    $existingMerchant = User::factory()->merchant()->create();

    MerchantDetail::factory()->forUser($existingMerchant)->create([
        'email' => 'taken@example.test',
    ]);

    Livewire::test(CreateMerchant::class)
        ->fillForm(createMerchantFormData([
            'business_email' => 'taken@example.test',
        ]))
        ->call('create')
        ->assertHasFormErrors(['business_email']);

    expect(User::query()->where('account_type', UserAccountType::MERCHANT)->count())->toBe(1);
});

it('rejects a login email that matches another merchant business email', function () {
    $existingMerchant = User::factory()->merchant()->create();

    MerchantDetail::factory()->forUser($existingMerchant)->create([
        'email' => 'shared@example.test',
    ]);

    Livewire::test(CreateMerchant::class)
        ->fillForm(createMerchantFormData([
            'email' => 'shared@example.test',
            'business_email' => '',
        ]))
        ->call('create')
        ->assertHasFormErrors(['email']);

    expect(User::query()->where('email', 'shared@example.test')->exists())->toBeFalse();
});

it('rejects a duplicate email address', function () {
    User::factory()->create(['email' => 'jamie@example.test']);

    Livewire::test(CreateMerchant::class)
        ->fillForm(createMerchantFormData())
        ->call('create')
        ->assertHasFormErrors(['email']);

    expect(User::query()->where('account_type', UserAccountType::MERCHANT)->count())->toBe(0);
});
