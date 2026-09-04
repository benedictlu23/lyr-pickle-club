<?php

declare(strict_types=1);

use App\Models\Booking;
use App\Models\Court;
use App\Models\User;
use Carbon\Carbon;
use Livewire\Volt\Volt;

beforeEach(function () {
    $this->admin = User::factory()->create([
        'role' => 'admin',
    ]);
    $this->actingAs($this->admin);
});

test('admin dashboard renders successfully', function () {
    Volt::test('admin.dashboard')
        ->assertStatus(200)
        ->assertSee('Venue Overview');
});

test('admin can create and toggle active status on court', function () {
    Volt::test('admin.courts.index')
        ->set('name', 'New Arena Court 5')
        ->set('hourlyRate', 400.00)
        ->set('surfaceType', 'Pro Cushion Acrylic')
        ->set('displayOrder', 5)
        ->call('save')
        ->assertHasNoErrors();

    $court = Court::where('name', 'New Arena Court 5')->first();
    expect($court)->not->toBeNull();
    expect((float) $court->hourly_rate)->toBe(400.0);

    // Toggle active
    Volt::test('admin.courts.index')
        ->call('toggleActive', $court->id);

    expect($court->fresh()->is_active)->toBeFalse();
});

test('admin can update operating hours with 12am midnight closing', function () {
    Volt::test('admin.operating-hours.index')
        ->set('hours.sunday.opening_time', '16:00')
        ->set('hours.sunday.closing_time', '00:00')
        ->call('saveOperatingHours')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('pickle_operating_hours', [
        'day_of_week'  => 'sunday',
        'opening_time' => '16:00:00',
        'closing_time' => '00:00:00',
    ]);
});

test('admin can update operating hours and create and edit slot overrides', function () {
    $court = Court::factory()->create(['name' => 'Court 1']);
    $date = Carbon::today()->format('Y-m-d');

    // 1. Create Override
    $component = Volt::test('admin.operating-hours.index')
        ->set('overrideDate', $date)
        ->set('courtId', $court->id)
        ->set('startTime', '08:00')
        ->set('endTime', '11:00')
        ->set('overrideType', 'open_play')
        ->set('overrideTitle', 'Weekend Open Rally')
        ->set('feePerPerson', 180.00)
        ->call('saveSlotOverride')
        ->assertHasNoErrors();

    $override = \App\Models\SlotOverride::where('title', 'Weekend Open Rally')->first();
    expect($override)->not->toBeNull();
    expect((float) $override->fee_per_person)->toBe(180.0);

    // 2. Edit Override
    $component->call('openEditOverrideModal', $override->id)
        ->set('overrideTitle', 'Updated Open Rally')
        ->set('feePerPerson', 200.00)
        ->call('saveSlotOverride')
        ->assertHasNoErrors();

    expect($override->fresh()->title)->toBe('Updated Open Rally');
    expect((float) $override->fresh()->fee_per_person)->toBe(200.0);
});

test('admin can create pricing rule', function () {
    Volt::test('admin.pricing-rules.index')
        ->set('name', 'Midnight Super Peak')
        ->set('startTime', '22:00')
        ->set('endTime', '24:00')
        ->set('type', 'multiplier')
        ->set('rateAdjustment', 1.30)
        ->set('daysOfWeek', ['friday', 'saturday'])
        ->call('save')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('pickle_pricing_rules', [
        'name'            => 'Midnight Super Peak',
        'rate_adjustment' => 1.30,
    ]);
});

test('admin can approve pending booking and create walk-in booking', function () {
    $court = Court::factory()->create(['name' => 'Court 1', 'hourly_rate' => 350.00]);
    $date = Carbon::today()->format('Y-m-d');

    $booking = Booking::create([
        'reference_code'  => 'LYR-PENDING1',
        'customer_name'   => 'Walkin Tester',
        'customer_email'  => 'test@example.com',
        'customer_phone'  => '09170000000',
        'total_amount'    => 350.00,
        'status'          => 'pending',
    ]);

    $booking->slots()->create([
        'court_id'   => $court->id,
        'date'       => $date,
        'start_time' => '17:00:00',
        'end_time'   => '18:00:00',
        'price'      => 350.00,
    ]);

    // Test approve booking
    Volt::test('admin.bookings.index')
        ->call('updateStatus', $booking->id, 'confirmed');

    expect($booking->fresh()->status)->toBe('confirmed');

    // Test create walk-in booking
    Volt::test('admin.bookings.index')
        ->set('walkInCourtId', $court->id)
        ->set('walkInDate', $date)
        ->set('walkInStartTime', '07:00')
        ->set('walkInEndTime', '08:00')
        ->set('walkInName', 'Walkin Guest')
        ->set('walkInPhone', '09175555555')
        ->set('walkInPaymentMethod', 'cash')
        ->call('saveWalkInBooking')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('pickle_bookings', [
        'customer_name'  => 'Walkin Guest',
        'customer_phone' => '09175555555',
        'status'         => 'confirmed',
        'payment_status' => 'paid',
    ]);
});
