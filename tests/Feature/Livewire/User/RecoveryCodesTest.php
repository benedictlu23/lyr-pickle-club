<?php

declare(strict_types=1);

use App\Models\User;
use Livewire\Volt\Volt;

beforeEach(function () {
    $this->user = User::factory()->withTwoFactor()->create();

    $this->actingAs($this->user);
});

it('renders successfully', function () {
    Volt::test('user.profile.recovery-codes')
        ->assertOk();
});

it('downloads the recovery codes', function () {
    Volt::test('user.profile.recovery-codes')
        ->call('download')
        ->assertFileDownloaded('recovery_codes-'.config('app.name').'_'.$this->user->email.'.txt');
});

it('regenerates recovery codes', function () {
    $original = $this->user->recoveryCodes();

    Volt::test('user.profile.recovery-codes')
        ->call('regenerate')
        ->assertHasNoErrors();

    expect($this->user->refresh()->recoveryCodes())->not->toBe($original);
});
