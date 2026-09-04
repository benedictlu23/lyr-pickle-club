<?php

declare(strict_types=1);

use App\Models\Booking;
use App\Models\BookingSlot;
use App\Models\Court;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Livewire\Volt\Volt;

it('renders customer dashboard with upcoming bookings', function () {
    $user = User::factory()->create(['role' => 'customer']);
    $court = Court::create([
        'name'        => 'Center Court',
        'code'        => 'COURT-TEST',
        'hourly_rate' => 300.00,
        'is_active'   => true,
    ]);

    $futureDate = Carbon::tomorrow()->toDateString();

    $booking = Booking::create([
        'user_id'         => $user->id,
        'reference_code'  => 'LYR-TEST01',
        'customer_name'   => $user->name,
        'customer_email'  => $user->email,
        'customer_phone'  => '09170001111',
        'total_amount'    => 300.00,
        'payment_status'  => 'paid',
        'status'          => 'confirmed',
    ]);

    BookingSlot::create([
        'booking_id' => $booking->id,
        'court_id'   => $court->id,
        'date'       => $futureDate,
        'start_time' => '10:00:00',
        'end_time'   => '11:00:00',
        'price'      => 300.00,
    ]);

    $this->actingAs($user)
        ->get(route('customer.dashboard'))
        ->assertOk()
        ->assertSee('LYR-TEST01')
        ->assertSee('Center Court')
        ->assertSee('Receipt / QR');
});

it('allows cancellation if within the facility cancellation window', function () {
    $user = User::factory()->create(['role' => 'customer']);
    $court = Court::create([
        'name'        => 'East Court',
        'code'        => 'COURT-EAST',
        'hourly_rate' => 300.00,
        'is_active'   => true,
    ]);

    // Slot is 3 days in the future (well within >24h window)
    $futureDate = Carbon::now()->addDays(3)->toDateString();

    $booking = Booking::create([
        'user_id'         => $user->id,
        'reference_code'  => 'LYR-CANCEL1',
        'customer_name'   => $user->name,
        'customer_email'  => $user->email,
        'customer_phone'  => '09170002222',
        'total_amount'    => 300.00,
        'payment_status'  => 'paid',
        'status'          => 'confirmed',
    ]);

    BookingSlot::create([
        'booking_id' => $booking->id,
        'court_id'   => $court->id,
        'date'       => $futureDate,
        'start_time' => '14:00:00',
        'end_time'   => '15:00:00',
        'price'      => 300.00,
    ]);

    expect($booking->canBeCancelled())->toBeTrue();

    Volt::actingAs($user)
        ->test('customer.dashboard')
        ->call('openCancelModal', $booking->id)
        ->set('cancellationReason', 'Emergency trip')
        ->call('cancelBooking');

    $booking->refresh();
    expect($booking->status)->toBe('cancelled');
});

it('prevents cancellation if within 24 hours of game time', function () {
    $user = User::factory()->create(['role' => 'customer']);
    $court = Court::create([
        'name'        => 'West Court',
        'code'        => 'COURT-WEST',
        'hourly_rate' => 300.00,
        'is_active'   => true,
    ]);

    // Slot is in 2 hours (<24 hours)
    $todayDate = Carbon::now()->toDateString();
    $startTime = Carbon::now()->addHours(2)->format('H:i:s');
    $endTime = Carbon::now()->addHours(3)->format('H:i:s');

    $booking = Booking::create([
        'user_id'         => $user->id,
        'reference_code'  => 'LYR-NOCANCEL',
        'customer_name'   => $user->name,
        'customer_email'  => $user->email,
        'customer_phone'  => '09170003333',
        'total_amount'    => 300.00,
        'payment_status'  => 'paid',
        'status'          => 'confirmed',
    ]);

    BookingSlot::create([
        'booking_id' => $booking->id,
        'court_id'   => $court->id,
        'date'       => $todayDate,
        'start_time' => $startTime,
        'end_time'   => $endTime,
        'price'      => 300.00,
    ]);

    expect($booking->canBeCancelled())->toBeFalse();

    Volt::actingAs($user)
        ->test('customer.dashboard')
        ->call('openCancelModal', $booking->id);

    $booking->refresh();
    expect($booking->status)->toBe('confirmed');
});

it('allows customer to update profile credentials and upload avatar', function () {
    Storage::fake('public');

    $user = User::factory()->create([
        'name'         => 'Old Name',
        'email'        => 'oldemail@example.com',
        'phone_number' => '09171111111',
        'role'         => 'customer',
    ]);

    $file = UploadedFile::fake()->image('my-avatar.png', 200, 200);

    Volt::actingAs($user)
        ->test('customer.profile')
        ->set('name', 'New Updated Name')
        ->set('email', 'newemail@example.com')
        ->set('phone_number', '09179998888')
        ->set('avatar', $file)
        ->call('updateProfile');

    $user->refresh();
    expect($user->name)->toBe('New Updated Name');
    expect($user->email)->toBe('newemail@example.com');
    expect($user->phone_number)->toBe('09179998888');
    expect($user->avatar_path)->not->toBeNull();

    Storage::disk('public')->assertExists($user->avatar_path);
});

it('allows customer to change password with current password verification', function () {
    $user = User::factory()->create([
        'password' => Hash::make('CurrentSecret123!'),
        'role'     => 'customer',
    ]);

    Volt::actingAs($user)
        ->test('customer.profile')
        ->set('current_password', 'WrongPassword')
        ->set('new_password', 'BrandNewPassword123!')
        ->set('new_password_confirmation', 'BrandNewPassword123!')
        ->call('updatePassword')
        ->assertHasErrors(['current_password']);

    Volt::actingAs($user)
        ->test('customer.profile')
        ->set('current_password', 'CurrentSecret123!')
        ->set('new_password', 'BrandNewPassword123!')
        ->set('new_password_confirmation', 'BrandNewPassword123!')
        ->call('updatePassword')
        ->assertHasNoErrors();

    $user->refresh();
    expect(Hash::check('BrandNewPassword123!', $user->password))->toBeTrue();
});
