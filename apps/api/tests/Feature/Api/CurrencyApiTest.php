<?php

use App\Models\Currency;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('lists only active currencies by default', function () {
    Currency::factory()->create(['code' => 'USD']);
    Currency::factory()->inactive()->create(['code' => 'JPY']);

    $this->getJson('/api/v1/currencies')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.code', 'USD');
});

it('lists all currencies when show_all is requested', function () {
    Currency::factory()->create(['code' => 'USD']);
    Currency::factory()->inactive()->create(['code' => 'JPY']);

    $this->getJson('/api/v1/currencies?show_all=true')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.code', 'JPY')
        ->assertJsonPath('data.1.code', 'USD');
});

it('returns the documented currency contract', function () {
    $currency = Currency::factory()->create([
        'code' => 'USD',
        'name' => 'US Dollar',
        'symbol' => '$',
        'minor_unit' => 2,
        'status' => 'active',
    ]);

    $this->getJson("/api/v1/currencies/{$currency->code}")
        ->assertOk()
        ->assertJsonStructure([
            'data' => [
                'id',
                'code',
                'name',
                'symbol',
                'minor_unit',
                'status',
                'created_at',
                'updated_at',
            ],
        ])
        ->assertJsonPath('data.code', 'USD')
        ->assertJsonPath('data.name', 'US Dollar')
        ->assertJsonPath('data.symbol', '$')
        ->assertJsonPath('data.minor_unit', 2)
        ->assertJsonPath('data.status', 'active');
});

it('looks up a currency case-insensitively', function () {
    Currency::factory()->create(['code' => 'USD']);

    $this->getJson('/api/v1/currencies/usd')
        ->assertOk()
        ->assertJsonPath('data.code', 'USD');
});

it('returns a 404 for an unknown currency code', function () {
    $this->getJson('/api/v1/currencies/XXX')
        ->assertNotFound();
});

it('stays publicly accessible without authentication', function () {
    Currency::factory()->create(['code' => 'USD']);

    $this->getJson('/api/v1/currencies')
        ->assertOk();
});
