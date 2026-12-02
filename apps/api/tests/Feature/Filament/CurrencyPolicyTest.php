<?php

use App\Models\Currency;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('allows admins to view and manage currencies', function () {
    $admin = User::factory()->admin()->create();
    $currency = Currency::factory()->create();

    expect($admin->can('viewAny', Currency::class))->toBeTrue()
        ->and($admin->can('view', $currency))->toBeTrue()
        ->and($admin->can('create', Currency::class))->toBeTrue()
        ->and($admin->can('update', $currency))->toBeTrue();
});

it('denies non-admins from viewing or managing currencies', function () {
    $user = User::factory()->create();
    $currency = Currency::factory()->create();

    expect($user->can('viewAny', Currency::class))->toBeFalse()
        ->and($user->can('view', $currency))->toBeFalse()
        ->and($user->can('create', Currency::class))->toBeFalse()
        ->and($user->can('update', $currency))->toBeFalse()
        ->and($user->can('delete', $currency))->toBeFalse();
});

it('never allows currencies to be deleted or restored', function () {
    $admin = User::factory()->admin()->create();
    $currency = Currency::factory()->create();

    expect($admin->can('delete', $currency))->toBeFalse()
        ->and($admin->can('deleteAny', Currency::class))->toBeFalse()
        ->and($admin->can('restore', $currency))->toBeFalse()
        ->and($admin->can('restoreAny', Currency::class))->toBeFalse()
        ->and($admin->can('forceDelete', $currency))->toBeFalse();
});
