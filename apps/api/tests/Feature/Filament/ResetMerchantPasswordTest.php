<?php

use App\Enums\UserAccountType;
use App\Filament\Resources\Merchants\MerchantResource;
use App\Filament\Resources\Merchants\Pages\ListMerchants;
use App\Filament\Resources\Merchants\Pages\ResetMerchantPassword;
use App\Models\Currency;
use App\Models\MerchantDetail;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    $this->actingAs(User::factory()->admin()->create());
});

function createMerchantForPasswordReset(string $password = 'old-password'): User
{
    $merchant = User::factory()->merchant()->create([
        'password' => $password,
    ]);

    MerchantDetail::factory()->forUser($merchant)->create([
        'currency_id' => Currency::factory()->create(['code' => 'USD'])->id,
    ]);

    return $merchant;
}

it('offers a reset password action on the merchant table', function () {
    $merchant = createMerchantForPasswordReset();

    Livewire::test(ListMerchants::class)
        ->assertTableActionVisible('resetPassword', $merchant);
});

it('opens the reset password form for a merchant', function () {
    $merchant = createMerchantForPasswordReset();

    $this->get(MerchantResource::getUrl('reset-password', ['record' => $merchant]))
        ->assertOk();
});

it('shows the merchant email as a read-only field', function () {
    $merchant = createMerchantForPasswordReset();

    Livewire::test(ResetMerchantPassword::class, ['record' => $merchant->getRouteKey()])
        ->assertFormSet(['email' => $merchant->email])
        ->assertSeeHtml('id="form.email"');
});

it('resets a merchant password without asking for the old password', function () {
    $merchant = createMerchantForPasswordReset();

    Livewire::test(ResetMerchantPassword::class, ['record' => $merchant->getRouteKey()])
        ->fillForm([
            'password' => 'new-secret-password',
            'password_confirmation' => 'new-secret-password',
        ])
        ->call('resetPassword')
        ->assertHasNoFormErrors()
        ->assertRedirect(MerchantResource::getUrl('index'));

    expect(Hash::check('new-secret-password', $merchant->fresh()->password))->toBeTrue()
        ->and(Hash::check('old-password', $merchant->fresh()->password))->toBeFalse();
});

it('requires a password of at least eight characters', function () {
    $merchant = createMerchantForPasswordReset();

    Livewire::test(ResetMerchantPassword::class, ['record' => $merchant->getRouteKey()])
        ->fillForm([
            'password' => 'short',
            'password_confirmation' => 'short',
        ])
        ->call('resetPassword')
        ->assertHasFormErrors(['password']);

    expect(Hash::check('old-password', $merchant->fresh()->password))->toBeTrue();
});

it('requires the password confirmation to match', function () {
    $merchant = createMerchantForPasswordReset();

    Livewire::test(ResetMerchantPassword::class, ['record' => $merchant->getRouteKey()])
        ->fillForm([
            'password' => 'new-secret-password',
            'password_confirmation' => 'another-password',
        ])
        ->call('resetPassword')
        ->assertHasFormErrors(['password']);

    expect(Hash::check('old-password', $merchant->fresh()->password))->toBeTrue();
});

it('does not open the reset password page for users that are not merchants', function () {
    $admin = User::factory()->admin()->create();

    $this->get("/admin/merchants/{$admin->getRouteKey()}/reset-password")
        ->assertNotFound();
});

it('only allows admins to access the reset password page', function () {
    $merchant = createMerchantForPasswordReset();

    expect(ResetMerchantPassword::canAccess())->toBeTrue();

    $this->actingAs($merchant);

    expect(ResetMerchantPassword::canAccess())->toBeFalse();
});

it('hides the reset password action from non-admin users', function () {
    $merchant = createMerchantForPasswordReset();

    $this->actingAs(User::factory()->merchant()->create([
        'account_type' => UserAccountType::MERCHANT,
    ]));

    Livewire::test(ListMerchants::class)
        ->assertTableActionHidden('resetPassword', $merchant);
});
