<?php

declare(strict_types=1);

use App\Models\User;
use Laravel\Fortify\Fortify;
use Livewire\Volt\Volt;
use PragmaRX\Google2FA\Google2FA;

beforeEach(function () {
    $this->user = User::factory()->create();

    $this->actingAs($this->user);
});

it('renders successfully', function () {
    Volt::test('user.profile.two-factor-authentication')
        ->assertOk()
        ->assertSet('enabled', false)
        ->assertSet('pending', false);
});

it('requires the current password to enable', function () {
    Volt::test('user.profile.two-factor-authentication')
        ->set('current_password', 'wrong-password')
        ->call('enable')
        ->assertHasErrors(['current_password']);
});

it('enables two factor authentication', function () {
    Volt::test('user.profile.two-factor-authentication')
        ->set('current_password', 'Test123!')
        ->call('enable')
        ->assertHasNoErrors()
        ->assertSet('pending', true)
        ->assertSet('enabled', false);

    expect($this->user->refresh()->two_factor_secret)->not->toBeNull()
        ->and($this->user->two_factor_confirmed_at)->toBeNull();
});

it('confirms two factor authentication', function () {
    Volt::test('user.profile.two-factor-authentication')
        ->set('current_password', 'Test123!')
        ->call('enable');

    $user = $this->user->refresh();
    $code = app(Google2FA::class)->getCurrentOtp(
        Fortify::currentEncrypter()->decrypt($user->two_factor_secret)
    );

    Volt::test('user.profile.two-factor-authentication')
        ->set('code', $code)
        ->call('confirm')
        ->assertHasNoErrors()
        ->assertSet('enabled', true);

    expect($this->user->refresh()->two_factor_confirmed_at)->not->toBeNull();
});

it('requires the current password to disable', function () {
    $user = User::factory()->withTwoFactor()->create();

    $this->actingAs($user);

    Volt::test('user.profile.two-factor-authentication')
        ->set('current_password', 'wrong-password')
        ->call('disable')
        ->assertHasErrors(['current_password']);
});

it('disables two factor authentication', function () {
    $user = User::factory()->withTwoFactor()->create();

    $this->actingAs($user);

    Volt::test('user.profile.two-factor-authentication')
        ->set('current_password', 'Test123!')
        ->call('disable')
        ->assertHasNoErrors()
        ->assertSet('enabled', false);

    expect($user->refresh()->two_factor_secret)->toBeNull()
        ->and($user->two_factor_confirmed_at)->toBeNull()
        ->and($user->two_factor_recovery_codes)->toBeNull();
});

it('cancels pending two factor authentication', function () {
    Volt::test('user.profile.two-factor-authentication')
        ->set('current_password', 'Test123!')
        ->call('enable');

    expect($this->user->refresh()->two_factor_secret)->not->toBeNull();

    Volt::test('user.profile.two-factor-authentication')
        ->call('cancel')
        ->assertHasNoErrors()
        ->assertSet('pending', false);

    expect($this->user->refresh()->two_factor_secret)->toBeNull();
});
