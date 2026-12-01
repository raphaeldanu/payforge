<?php

use App\Enums\CurrencyStatus;
use App\Filament\Resources\Currencies\Pages\EditCurrency;
use App\Filament\Resources\Currencies\Pages\ListCurrencies;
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

it('updates the currency name and symbol', function () {
    $currency = Currency::factory()->create([
        'code' => 'USD',
        'name' => 'US Dollar',
        'symbol' => '$',
    ]);

    Livewire::test(EditCurrency::class, ['record' => $currency->getRouteKey()])
        ->fillForm([
            'name' => 'United States Dollar',
            'symbol' => 'US$',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $currency->refresh();

    expect($currency->name)->toBe('United States Dollar')
        ->and($currency->symbol)->toBe('US$');
});

it('stores an empty symbol as null', function () {
    $currency = Currency::factory()->create([
        'code' => 'USD',
        'symbol' => '$',
    ]);

    Livewire::test(EditCurrency::class, ['record' => $currency->getRouteKey()])
        ->fillForm(['symbol' => ''])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($currency->refresh()->symbol)->toBeNull();
});

it('ignores changes to immutable code, minor unit, and status fields', function () {
    $currency = Currency::factory()->create([
        'code' => 'USD',
        'name' => 'US Dollar',
        'minor_unit' => 2,
        'status' => CurrencyStatus::ACTIVE,
    ]);

    Livewire::test(EditCurrency::class, ['record' => $currency->getRouteKey()])
        ->fillForm([
            'code' => 'XXX',
            'name' => 'Tampered Dollar',
            'minor_unit' => 4,
            'status' => CurrencyStatus::INACTIVE->value,
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $currency->refresh();

    expect($currency->code)->toBe('USD')
        ->and($currency->minor_unit)->toBe(2)
        ->and($currency->status)->toBe(CurrencyStatus::ACTIVE)
        ->and($currency->name)->toBe('Tampered Dollar');
});

it('deactivates a currency from the table action', function () {
    $currency = Currency::factory()->create(['status' => CurrencyStatus::ACTIVE]);

    Livewire::test(ListCurrencies::class)
        ->callAction(TestAction::make('deactivate')->table($currency));

    expect($currency->refresh()->status)->toBe(CurrencyStatus::INACTIVE);
});

it('activates a currency from the table action', function () {
    $currency = Currency::factory()->inactive()->create();

    Livewire::test(ListCurrencies::class)
        ->callAction(TestAction::make('activate')->table($currency));

    expect($currency->refresh()->status)->toBe(CurrencyStatus::ACTIVE);
});
