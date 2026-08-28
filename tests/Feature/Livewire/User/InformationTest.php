<?php

declare(strict_types=1);

use App\Models\User;
use Livewire\Volt\Volt;

beforeEach(function () {
    $this->user = User::factory()->create();

    $this->actingAs($this->user);
});

it('renders successfully', function () {
    Volt::test('user.profile.information')
        ->assertOk();
});

it('mounts with authenticated user data', function () {
    Volt::test('user.profile.information')
        ->assertSet('user.id', $this->user->id)
        ->assertSet('user.name', $this->user->name);
});

it('validates required name', function () {
    Volt::test('user.profile.information')
        ->set('user.name', '')
        ->call('save')
        ->assertHasErrors(['user.name' => 'required']);
});

it('validates maximum length of name', function () {
    Volt::test('user.profile.information')
        ->set('user.name', str_repeat('a', 256))
        ->call('save')
        ->assertHasErrors(['user.name' => 'max']);
});

it('updates the name without changing the email', function () {
    $email = $this->user->email;

    Volt::test('user.profile.information')
        ->set('user.name', 'Updated Name')
        ->call('save')
        ->assertHasNoErrors()
        ->assertDispatched('updated');

    expect($this->user->refresh())
        ->name->toBe('Updated Name')
        ->email->toBe($email);
});

it('dispatches success alert after saving', function () {
    Volt::test('user.profile.information')
        ->set('user.name', 'Updated Again')
        ->call('save')
        ->assertDispatched('updated')
        ->assertDispatched('ts-ui:dialog', function (string $event, array $params) {
            return $event === 'ts-ui:dialog' &&
                $params['type'] === 'success' &&
                $params['title'] === 'Done!';
        });
});
