<?php

use App\Actions\Merchant\CreateMerchant;
use App\Enums\MerchantStatus;
use App\Enums\UserAccountType;
use App\Models\Currency;
use App\Models\MerchantDetail;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function createMerchantPayload(array $overrides = []): array
{
    return [
        'name' => 'Jamie Merchant',
        'email' => 'jamie@example.test',
        'password' => 'secret-password',
        'business_name' => 'Jamie Store',
        'legal_name' => 'Jamie Store LLC',
        'phone' => '+1-555-0101',
        'website' => 'https://jamie.example.test',
        'country_code' => 'US',
        'currency_id' => Currency::factory()->create(['code' => 'USD'])->id,
        'notes' => 'Created from a test.',
        ...$overrides,
    ];
}

it('creates a merchant account with a pending merchant detail', function () {
    $payload = createMerchantPayload();

    $merchant = app(CreateMerchant::class)->execute($payload);

    expect($merchant->name)->toBe('Jamie Merchant')
        ->and($merchant->email)->toBe('jamie@example.test')
        ->and($merchant->fresh()->is_admin)->toBeFalse()
        ->and($merchant->account_type)->toBe(UserAccountType::MERCHANT)
        ->and($merchant->merchantDetail)->not->toBeNull()
        ->and($merchant->merchantDetail->business_name)->toBe('Jamie Store')
        ->and($merchant->merchantDetail->legal_name)->toBe('Jamie Store LLC')
        ->and($merchant->merchantDetail->email)->toBe('jamie@example.test')
        ->and($merchant->merchantDetail->phone)->toBe('+1-555-0101')
        ->and($merchant->merchantDetail->website)->toBe('https://jamie.example.test')
        ->and($merchant->merchantDetail->country_code)->toBe('US')
        ->and($merchant->merchantDetail->currency_id)->toBe($payload['currency_id'])
        ->and($merchant->merchantDetail->status)->toBe(MerchantStatus::PENDING)
        ->and($merchant->merchantDetail->notes)->toBe('Created from a test.');
});

it('hashes the merchant password', function () {
    $merchant = app(CreateMerchant::class)->execute(createMerchantPayload());

    expect($merchant->password)->not->toBe('secret-password')
        ->and(Hash::check('secret-password', $merchant->password))->toBeTrue();
});

it('generates a public id for the merchant detail', function () {
    $merchant = app(CreateMerchant::class)->execute(createMerchantPayload());

    expect($merchant->merchantDetail->public_id)->toBeString()->not->toBeEmpty();
});

it('stores optional merchant detail fields as null when omitted', function () {
    $currency = Currency::factory()->create(['code' => 'USD']);

    $merchant = app(CreateMerchant::class)->execute([
        'name' => 'Jamie Merchant',
        'email' => 'jamie@example.test',
        'password' => 'secret-password',
        'business_name' => 'Jamie Store',
        'country_code' => 'US',
        'currency_id' => $currency->id,
    ]);

    expect($merchant->merchantDetail->legal_name)->toBeNull()
        ->and($merchant->merchantDetail->phone)->toBeNull()
        ->and($merchant->merchantDetail->website)->toBeNull()
        ->and($merchant->merchantDetail->notes)->toBeNull();
});

it('stores a distinct business email when one is provided', function () {
    $merchant = app(CreateMerchant::class)->execute(createMerchantPayload([
        'business_email' => 'billing@jamie.example.test',
    ]));

    expect($merchant->merchantDetail->email)->toBe('billing@jamie.example.test')
        ->and($merchant->email)->toBe('jamie@example.test');
});

it('returns the merchant with its detail and currency loaded', function () {
    $merchant = app(CreateMerchant::class)->execute(createMerchantPayload());

    expect($merchant->relationLoaded('merchantDetail'))->toBeTrue()
        ->and($merchant->merchantDetail->relationLoaded('currency'))->toBeTrue();
});

it('rejects an inactive currency', function () {
    $currency = Currency::factory()->inactive()->create(['code' => 'JPY']);

    expect(fn () => app(CreateMerchant::class)->execute(createMerchantPayload([
        'currency_id' => $currency->id,
    ])))->toThrow(fn (ValidationException $exception) => expect($exception->errors())
        ->toHaveKey('currency_id'));

    expect(User::count())->toBe(0);
});

it('rolls back the merchant account when the merchant detail cannot be created', function () {
    $existingMerchant = User::factory()->merchant()->create();

    MerchantDetail::factory()->forUser($existingMerchant)->create([
        'email' => 'taken@example.test',
    ]);

    expect(fn () => app(CreateMerchant::class)->execute(createMerchantPayload([
        'business_email' => 'taken@example.test',
    ])))->toThrow(UniqueConstraintViolationException::class);

    expect(User::query()->where('email', 'jamie@example.test')->exists())->toBeFalse();
});

it('rejects an unknown currency', function () {
    expect(fn () => app(CreateMerchant::class)->execute(createMerchantPayload([
        'currency_id' => 999_999,
    ])))->toThrow(fn (ValidationException $exception) => expect($exception->errors())
        ->toHaveKey('currency_id'));

    expect(User::count())->toBe(0);
});
