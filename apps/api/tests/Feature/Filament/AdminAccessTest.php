<?php

use App\Models\User;
use Filament\Facades\Filament;
use Filament\Panel;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

it('redirects guests from the admin panel to the login page', function () {
    $this->get('/admin')->assertRedirect('/admin/login');
});

it('forbids non-admin users from the admin panel', function () {
    $this->actingAs(User::factory()->create())
        ->get('/admin')
        ->assertForbidden();
});

it('forbids merchant accounts from the admin panel', function () {
    $this->actingAs(User::factory()->merchant()->create())
        ->get('/admin')
        ->assertForbidden();
});

it('allows admin users to access the admin panel', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->get('/admin')
        ->assertOk();
});

it('only permits admins to access the admin panel', function () {
    $panel = Filament::getPanel('admin');

    expect(User::factory()->admin()->make()->canAccessPanel($panel))->toBeTrue()
        ->and(User::factory()->make()->canAccessPanel($panel))->toBeFalse()
        ->and(User::factory()->admin()->make()->canAccessPanel(Panel::make()->id('other')))->toBeFalse();
});
