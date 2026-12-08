<?php

use App\Enums\MerchantStatus;
use App\Enums\UserAccountType;
use App\Models\Currency;
use App\Models\User;
use Database\Seeders\CurrencySeeder;
use Database\Seeders\MerchantSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(CurrencySeeder::class);

    config([
        'app.merchant_email' => 'merchant@example.test',
        'app.merchant_password' => 'secret-password',
    ]);
});

it('does not run outside the local environment', function () {
    $this->seed(MerchantSeeder::class);

    expect(User::count())->toBe(0);
});

it('skips when merchant credentials are not configured in local', function () {
    $this->app['env'] = 'local';

    config([
        'app.merchant_email' => null,
        'app.merchant_password' => null,
    ]);

    $this->seed(MerchantSeeder::class);

    expect(User::count())->toBe(0);
});

it('skips when the USD currency has not been seeded', function () {
    $this->app['env'] = 'local';

    Currency::query()->where('code', 'USD')->delete();

    $this->seed(MerchantSeeder::class);

    expect(User::count())->toBe(0);
});

it('creates a merchant user with a USD merchant detail', function () {
    $this->app['env'] = 'local';

    $this->seed(MerchantSeeder::class);

    $user = User::query()->where('email', 'merchant@example.test')->first();

    expect($user)->not->toBeNull()
        ->and($user->account_type)->toBe(UserAccountType::MERCHANT)
        ->and($user->is_admin)->toBeFalse()
        ->and(Hash::check('secret-password', $user->password))->toBeTrue()
        ->and($user->merchantDetail)->not->toBeNull()
        ->and($user->merchantDetail->business_name)->toBe('PayForge Demo Store')
        ->and($user->merchantDetail->country_code)->toBe('US')
        ->and($user->merchantDetail->status)->toBe(MerchantStatus::ACTIVE)
        ->and($user->merchantDetail->currency->code)->toBe('USD');
});

it('does not convert an existing non-merchant user', function () {
    $this->app['env'] = 'local';

    $admin = User::factory()->admin()->create([
        'email' => 'merchant@example.test',
    ]);

    $this->seed(MerchantSeeder::class);

    expect($admin->fresh()->is_admin)->toBeTrue()
        ->and($admin->fresh()->account_type)->not->toBe(UserAccountType::MERCHANT)
        ->and($admin->merchantDetail)->toBeNull();
});

it('is idempotent when run repeatedly', function () {
    $this->app['env'] = 'local';

    $this->seed(MerchantSeeder::class);
    $this->seed(MerchantSeeder::class);

    expect(User::query()->where('email', 'merchant@example.test')->count())->toBe(1)
        ->and(User::query()->where('email', 'merchant@example.test')->first()->merchantDetail()->count())->toBe(1);
});
