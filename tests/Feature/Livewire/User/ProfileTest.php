<?php

declare(strict_types=1);

use App\Models\User;
use Livewire\Volt\Volt;

beforeEach(function () {
    $this->user = User::factory()->create();

    $this->actingAs($this->user);
});

it('renders the profile page with tabs', function () {
    Volt::test('user.profile')
        ->assertOk()
        ->assertSee(__('Profile'))
        ->assertSee(__('Password'))
        ->assertSee(__('Two Factor Authentication'));
});
