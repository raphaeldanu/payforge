<?php

use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

it('does not run outside the local environment', function () {
    config([
        'app.admin_email' => 'admin@example.test',
        'app.admin_password' => 'secret-password',
    ]);

    $this->seed(AdminUserSeeder::class);

    expect(User::count())->toBe(0);
});

it('skips when admin credentials are not configured in local', function () {
    $this->app['env'] = 'local';

    config([
        'app.admin_email' => null,
        'app.admin_password' => null,
    ]);

    $this->seed(AdminUserSeeder::class);

    expect(User::count())->toBe(0);
});

it('creates and promotes an admin user', function () {
    $this->app['env'] = 'local';

    config([
        'app.admin_email' => 'admin@example.test',
        'app.admin_password' => 'secret-password',
    ]);

    $this->seed(AdminUserSeeder::class);

    $user = User::query()->where('email', 'admin@example.test')->first();

    expect($user)->not->toBeNull()
        ->and($user->name)->toBe('PayForge Admin')
        ->and($user->is_admin)->toBeTrue()
        ->and(Hash::check('secret-password', $user->password))->toBeTrue();
});

it('is idempotent when run repeatedly', function () {
    $this->app['env'] = 'local';

    config([
        'app.admin_email' => 'admin@example.test',
        'app.admin_password' => 'secret-password',
    ]);

    $this->seed(AdminUserSeeder::class);
    $this->seed(AdminUserSeeder::class);

    expect(User::query()->where('email', 'admin@example.test')->count())->toBe(1);
});
