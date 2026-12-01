<?php

use App\Enums\CurrencyStatus;
use App\Filament\Resources\Currencies\Pages\CreateCurrency;
use App\Models\Currency;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    $this->actingAs(User::factory()->admin()->create());
});

it('creates a currency', function () {
    Livewire::test(CreateCurrency::class)
        ->fillForm([
            'code' => 'ZWL',
            'name' => 'Zimbabwe Dollar',
            'symbol' => 'Z$',
            'minor_unit' => 2,
            'status' => CurrencyStatus::ACTIVE->value,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $this->assertDatabaseHas('currencies', [
        'code' => 'ZWL',
        'name' => 'Zimbabwe Dollar',
        'symbol' => 'Z$',
        'minor_unit' => 2,
        'status' => CurrencyStatus::ACTIVE->value,
    ]);
});

it('uppercases a lowercase currency code', function () {
    Livewire::test(CreateCurrency::class)
        ->fillForm([
            'code' => 'zwl',
            'name' => 'Zimbabwe Dollar',
            'minor_unit' => 2,
            'status' => CurrencyStatus::ACTIVE->value,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $this->assertDatabaseHas('currencies', ['code' => 'ZWL']);
});

it('trims surrounding whitespace from the currency code', function () {
    Livewire::test(CreateCurrency::class)
        ->fillForm([
            'code' => ' zwl ',
            'name' => 'Zimbabwe Dollar',
            'minor_unit' => 2,
            'status' => CurrencyStatus::ACTIVE->value,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $this->assertDatabaseHas('currencies', ['code' => 'ZWL']);
});

it('rejects a duplicate currency code case-insensitively', function () {
    Currency::factory()->create(['code' => 'USD']);

    Livewire::test(CreateCurrency::class)
        ->fillForm([
            'code' => 'usd',
            'name' => 'Duplicate Dollar',
            'minor_unit' => 2,
            'status' => CurrencyStatus::ACTIVE->value,
        ])
        ->call('create')
        ->assertHasFormErrors(['code']);

    $this->assertDatabaseCount('currencies', 1);
});

it('requires a code and name', function () {
    Livewire::test(CreateCurrency::class)
        ->fillForm([
            'code' => '',
            'name' => '',
        ])
        ->call('create')
        ->assertHasFormErrors(['code', 'name']);

    $this->assertDatabaseCount('currencies', 0);
});

it('rejects a minor unit outside the supported range', function () {
    Livewire::test(CreateCurrency::class)
        ->fillForm([
            'code' => 'XTS',
            'name' => 'Test Currency',
            'minor_unit' => 5,
            'status' => CurrencyStatus::ACTIVE->value,
        ])
        ->call('create')
        ->assertHasFormErrors(['minor_unit']);

    $this->assertDatabaseCount('currencies', 0);
});

it('creates an inactive currency when inactive is selected', function () {
    Livewire::test(CreateCurrency::class)
        ->fillForm([
            'code' => 'XTS',
            'name' => 'Test Currency',
            'minor_unit' => 0,
            'status' => CurrencyStatus::INACTIVE->value,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $this->assertDatabaseHas('currencies', [
        'code' => 'XTS',
        'minor_unit' => 0,
        'status' => CurrencyStatus::INACTIVE->value,
    ]);
});

it('converts a unique constraint race into a validation error', function () {
    Currency::factory()->create(['code' => 'RCE']);

    $page = new CreateCurrency;
    $method = new ReflectionMethod($page, 'handleRecordCreation');
    $method->setAccessible(true);

    try {
        $method->invoke($page, [
            'code' => 'RCE',
            'name' => 'Race Currency',
            'symbol' => null,
            'minor_unit' => 2,
        ]);

        $this->fail('Expected a ValidationException to be thrown.');
    } catch (ValidationException $exception) {
        expect($exception->errors())->toHaveKey('data.code');
    }
});
