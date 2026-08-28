<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Livewire\Volt\Volt;

beforeEach(function () {
    $this->auth = User::factory()->create();

    Auth::login($this->auth);

    User::factory()->count(15)->create();
});

it('renders the users index component', function () {
    Volt::test('users.index')
        ->assertOk();
});

it('initializes with default settings', function () {
    Volt::test('users.index')
        ->assertSet('quantity', 5)
        ->assertSet('search', null)
        ->assertSet('sort', [
            'column'    => 'created_at',
            'direction' => 'desc',
        ]);
});

it('verifies component headers', function () {
    $component = Volt::test('users.index');

    $headers = [
        ['index' => 'id', 'label' => '#'],
        ['index' => 'name', 'label' => 'Name'],
        ['index' => 'email', 'label' => 'E-mail'],
        ['index' => 'created_at', 'label' => 'Created'],
        ['index' => 'action', 'sortable' => false],
    ];

    $component->assertSet('headers', $headers);
});

it('fetches paginated users excluding authenticated user', function () {
    $rows = Volt::test('users.index')->get('rows');

    expect($rows)
        ->toBeInstanceOf(LengthAwarePaginator::class)
        ->and($rows->total())
        ->toBe(15)
        ->and($rows->pluck('id'))->not()->toContain($this->auth->id);
});

it('filters users by search term', function () {
    $user = User::factory()->create([
        'name'  => 'John Unique Searchable',
        'email' => 'john.unique@example.com',
    ]);

    $component = Volt::test('users.index')
        ->set('search', 'John Unique');

    $rows = $component->get('rows');

    expect($rows->total())
        ->toBe(1)
        ->and($rows->first()->id)
        ->toBe($user->id);
});

it('supports searching by email', function () {
    $user = User::factory()->create([
        'name'  => 'Unique Search User',
        'email' => 'unique.searchable@example.com',
    ]);

    $component = Volt::test('users.index')->set('search', 'unique.searchable');

    $rows = $component->get('rows');

    expect($rows->total())
        ->toBe(1)
        ->and($rows->first()->id)
        ->toBe($user->id);
});

it('supports changing pagination quantity', function () {
    $component = Volt::test('users.index')->set('quantity', 5);

    $rows = $component->get('rows');

    expect($rows->perPage())
        ->toBe(5)
        ->and($rows->total())
        ->toBe(15);
});

it('supports sorting by different columns', function () {
    $component = Volt::test('users.index')
        ->set('sort', [
            'column'    => 'name',
            'direction' => 'asc',
        ]);

    $sort = $component->get('rows')->pluck('name')->toArray();

    expect($sort === array_values(Arr::sort($sort)))->toBeTrue();
});

it('handles empty search results', function () {
    $component = Volt::test('users.index')->set('search', 'non-existent-user');

    expect($component->get('rows')->total())->toBe(0);
});
