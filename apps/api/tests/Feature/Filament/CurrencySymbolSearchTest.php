<?php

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

it('searches currencies by symbol', function () {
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
        ->searchTable('¥')
        ->assertCanSeeTableRecords([$yen])
        ->assertCanNotSeeTableRecords([$dollar]);
});
