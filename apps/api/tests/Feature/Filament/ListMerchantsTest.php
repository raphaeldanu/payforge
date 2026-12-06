<?php

use App\Enums\MerchantStatus;
use App\Filament\Resources\Merchants\Pages\ListMerchants;
use App\Models\Currency;
use App\Models\MerchantDetail;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    $this->actingAs(User::factory()->admin()->create());
});

/**
 * @param  array<string, mixed>  $accountAttributes
 * @param  array<string, mixed>  $detailAttributes
 */
function createListedMerchant(
    MerchantStatus $status = MerchantStatus::PENDING,
    array $accountAttributes = [],
    array $detailAttributes = [],
): User {
    $merchant = User::factory()->merchant()->create($accountAttributes);

    MerchantDetail::factory()->forUser($merchant)->create([
        'status' => $status,
        ...$detailAttributes,
    ]);

    return $merchant;
}

it('lists only merchant accounts', function () {
    $merchant = createListedMerchant(detailAttributes: ['business_name' => 'Alpha Store']);
    $otherMerchant = createListedMerchant(detailAttributes: ['business_name' => 'Beta Store']);
    $admin = User::factory()->admin()->create();
    $user = User::factory()->create();

    Livewire::test(ListMerchants::class)
        ->assertCanSeeTableRecords([$merchant, $otherMerchant])
        ->assertCanNotSeeTableRecords([$admin, $user]);
});

it('searches merchants by business name', function () {
    $merchant = createListedMerchant(detailAttributes: ['business_name' => 'Acme Rockets']);
    $otherMerchant = createListedMerchant(detailAttributes: ['business_name' => 'Beta Widgets']);

    Livewire::test(ListMerchants::class)
        ->searchTable('Acme')
        ->assertCanSeeTableRecords([$merchant])
        ->assertCanNotSeeTableRecords([$otherMerchant]);
});

it('searches merchants by merchant id', function () {
    $merchant = createListedMerchant();
    $otherMerchant = createListedMerchant();

    Livewire::test(ListMerchants::class)
        ->searchTable($merchant->merchantDetail->public_id)
        ->assertCanSeeTableRecords([$merchant])
        ->assertCanNotSeeTableRecords([$otherMerchant]);
});

it('searches merchants by account name', function () {
    $merchant = createListedMerchant(accountAttributes: ['name' => 'Acme Owner']);
    $otherMerchant = createListedMerchant(accountAttributes: ['name' => 'Beta Owner']);

    Livewire::test(ListMerchants::class)
        ->searchTable('Acme Owner')
        ->assertCanSeeTableRecords([$merchant])
        ->assertCanNotSeeTableRecords([$otherMerchant]);
});

it('searches merchants by login email', function () {
    $merchant = createListedMerchant(accountAttributes: ['email' => 'acme@example.test']);
    $otherMerchant = createListedMerchant(accountAttributes: ['email' => 'beta@example.test']);

    Livewire::test(ListMerchants::class)
        ->searchTable('acme@example.test')
        ->assertCanSeeTableRecords([$merchant])
        ->assertCanNotSeeTableRecords([$otherMerchant]);
});

it('filters merchants by status', function () {
    $pending = createListedMerchant(MerchantStatus::PENDING);
    $active = createListedMerchant(MerchantStatus::ACTIVE);

    Livewire::test(ListMerchants::class)
        ->filterTable('merchant_status', MerchantStatus::ACTIVE->value)
        ->assertCanSeeTableRecords([$active])
        ->assertCanNotSeeTableRecords([$pending]);
});

it('shows the empty state when there are no merchants', function () {
    Livewire::test(ListMerchants::class)
        ->assertCountTableRecords(0)
        ->assertSee('No Merchants');
});

it('paginates merchants using the configured page size', function () {
    $currency = Currency::factory()->create(['code' => 'USD']);

    $merchants = collect(range(1, 12))->map(function (int $index) use ($currency): User {
        return createListedMerchant(
            accountAttributes: [
                'name' => "Merchant {$index}",
                'created_at' => now()->subMinutes($index),
            ],
            detailAttributes: [
                'business_name' => "Business {$index}",
                'currency_id' => $currency->id,
            ],
        );
    });

    Livewire::test(ListMerchants::class)
        ->set('tableRecordsPerPage', 10)
        ->assertCanSeeTableRecords($merchants->take(10))
        ->assertCanNotSeeTableRecords($merchants->slice(10));
});

it('only offers the activate action to merchants that are not active', function () {
    $pending = createListedMerchant(MerchantStatus::PENDING);
    $active = createListedMerchant(MerchantStatus::ACTIVE);

    Livewire::test(ListMerchants::class)
        ->assertTableActionVisible('activate', $pending)
        ->assertTableActionHidden('activate', $active);
});

it('only offers the suspend action to active merchants', function () {
    $pending = createListedMerchant(MerchantStatus::PENDING);
    $active = createListedMerchant(MerchantStatus::ACTIVE);

    Livewire::test(ListMerchants::class)
        ->assertTableActionVisible('suspend', $active)
        ->assertTableActionHidden('suspend', $pending);
});
