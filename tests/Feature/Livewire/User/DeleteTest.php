<?php

declare(strict_types=1);

use App\Models\User;
use Livewire\Volt\Volt;

beforeEach(function () {
    $this->user = User::factory()->create();

    $this->actingAs($this->user);
});

it('renders successfully', function () {
    Volt::test('user.profile.delete')
        ->assertOk();
});

it('requires the current password', function () {
    Volt::test('user.profile.delete')
        ->set('password', '')
        ->call('delete')
        ->assertHasErrors(['password' => 'required']);
});

it('rejects an invalid password', function () {
    Volt::test('user.profile.delete')
        ->set('password', 'wrong-password')
        ->call('delete')
        ->assertHasErrors(['password']);
});

it('deletes the profile and logs the user out', function () {
    Volt::test('user.profile.delete')
        ->set('password', 'Test123!')
        ->call('delete')
        ->assertHasNoErrors()
        ->assertRedirect(route('welcome'));

    $this->assertGuest();

    expect(User::query()->whereKey($this->user->id)->exists())->toBeFalse();
});
