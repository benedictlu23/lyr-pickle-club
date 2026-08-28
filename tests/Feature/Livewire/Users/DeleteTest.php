<?php

declare(strict_types=1);

use App\Models\User;
use Livewire\Volt\Volt;
use function Pest\Laravel\assertModelExists;
use function Pest\Laravel\assertModelMissing;
use function Pest\Laravel\assertDatabaseMissing;

beforeEach(fn () => $this->user = User::factory()->create());

it('renders the delete component', function () {
    Volt::test('users.delete', ['user' => $this->user])
        ->assertOk()
        ->assertSee('svg')
        ->assertSeeHtml('wire:click="confirm"');
});

it('calls confirm method', function () {
    Volt::test('users.delete', ['user' => $this->user])
        ->call('confirm')
        ->assertDispatched('ts-ui:dialog');
});

it('deletes user successfully', function () {
    $component = Volt::test('users.delete', ['user' => $this->user]);

    $component->call('delete');

    assertDatabaseMissing('users', ['id' => $this->user->id]);

    $component->assertDispatched('deleted');
});

it('handles deleting non-existent user', function () {
    $user = User::factory()->create();
    $user->delete();

    $component = Volt::test('users.delete', ['user' => $user]);

    $component->call('delete');

    assertDatabaseMissing('users', ['id' => $user->id]);
});

it('dispatches success after deletion', function () {
    Volt::test('users.delete', ['user' => $this->user])
        ->call('delete')
        ->assertDispatched('ts-ui:dialog');

    assertModelMissing($this->user);
});

it('confirms before deletion via question method', function () {
    Volt::test('users.delete', ['user' => $this->user])
        ->call('confirm')
        ->assertDispatched('ts-ui:dialog');

    assertModelExists($this->user);
});

it('passes correct user to delete method', function () {
    Volt::test('users.delete', ['user' => $this->user])->call('delete');

    assertDatabaseMissing('users', ['id' => $this->user->id]);
});
