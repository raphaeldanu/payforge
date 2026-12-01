<?php

use App\Enums\CurrencyStatus;
use App\Filament\Resources\Currencies\Pages\ListCurrencies;
use App\Models\Currency;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    $this->actingAs(User::factory()->admin()->create());
});

it('lists currencies', function () {
    $dollar = Currency::factory()->create(['code' => 'USD']);
    $yen = Currency::factory()->create(['code' => 'JPY']);

    Livewire::test(ListCurrencies::class)
        ->assertCanSeeTableRecords([$dollar, $yen]);
});

it('searches currencies by code', function () {
    $dollar = Currency::factory()->create([
        'code' => 'USD',
        'name' => 'US Dollar',
        'symbol' => '$',
    ]);

    $yen = Currency::factory()->create([
        'code' => 'JPY',
        'name' => 'Japanese Yen',
        'symbol' => '¥',
    ]);

    Livewire::test(ListCurrencies::class)
        ->searchTable('USD')
        ->assertCanSeeTableRecords([$dollar])
        ->assertCanNotSeeTableRecords([$yen]);
});

it('searches currencies by name', function () {
    $dollar = Currency::factory()->create([
        'code' => 'USD',
        'name' => 'US Dollar',
        'symbol' => '$',
    ]);

    $yen = Currency::factory()->create([
        'code' => 'JPY',
        'name' => 'Japanese Yen',
        'symbol' => '¥',
    ]);

    Livewire::test(ListCurrencies::class)
        ->searchTable('Japanese')
        ->assertCanSeeTableRecords([$yen])
        ->assertCanNotSeeTableRecords([$dollar]);
});

it('filters currencies by status', function () {
    $active = Currency::factory()->create(['code' => 'AAA']);
    $inactive = Currency::factory()->inactive()->create(['code' => 'BBB']);

    Livewire::test(ListCurrencies::class)
        ->filterTable('status', CurrencyStatus::INACTIVE->value)
        ->assertCanSeeTableRecords([$inactive])
        ->assertCanNotSeeTableRecords([$active]);
});

it('paginates currencies using the configured page size', function () {
    $currencies = collect(range(1, 12))->map(
        fn (int $index): Currency => Currency::factory()->create([
            'code' => sprintf('C%02d', $index),
            'name' => "Currency {$index}",
        ]),
    );

    Livewire::test(ListCurrencies::class)
        ->set('tableRecordsPerPage', 10)
        ->assertCanSeeTableRecords($currencies->take(10))
        ->assertCanNotSeeTableRecords($currencies->slice(10));
});

it('shows the empty state when there are no currencies', function () {
    Livewire::test(ListCurrencies::class)
        ->assertSee('No currencies yet');
});
