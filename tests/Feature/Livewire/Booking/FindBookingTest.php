<?php

declare(strict_types=1);

use App\Models\Booking;
use App\Models\Court;
use Carbon\Carbon;
use Livewire\Volt\Volt;

test('it finds booking by reference code', function () {
    $court = Court::factory()->create(['name' => 'Court 1']);
    $booking = Booking::create([
        'reference_code'        => 'LYR-TEST01',
        'customer_name'         => 'Maria Ressa',
        'customer_email'        => 'maria@example.com',
        'customer_phone'        => '09181234567',
        'total_amount'          => 350.00,
        'subtotal_amount'       => 350.00,
        'payment_method'        => 'gcash',
        'status'                => 'confirmed',
    ]);

    $booking->slots()->create([
        'court_id'   => $court->id,
        'date'       => Carbon::today()->format('Y-m-d'),
        'start_time' => '10:00:00',
        'end_time'   => '11:00:00',
        'price'      => 350.00,
    ]);

    Volt::test('booking.find-booking')
        ->set('query', 'LYR-TEST01')
        ->call('search')
        ->assertSet('foundBooking', fn ($b) => $b && $b->reference_code === 'LYR-TEST01')
        ->assertSee('Maria Ressa')
        ->assertSee('LYR-TEST01');
});

test('it cancels booking via customer lookup', function () {
    $court = Court::factory()->create(['name' => 'Court 1']);
    $booking = Booking::create([
        'reference_code'  => 'LYR-CANCEL',
        'customer_name'   => 'Cancel Test',
        'customer_email'  => 'cancel@example.com',
        'customer_phone'  => '09199998888',
        'total_amount'    => 350.00,
        'status'          => 'pending',
    ]);

    $booking->slots()->create([
        'court_id'   => $court->id,
        'date'       => Carbon::today()->format('Y-m-d'),
        'start_time' => '12:00:00',
        'end_time'   => '13:00:00',
        'price'      => 350.00,
    ]);

    Volt::test('booking.find-booking')
        ->set('query', 'LYR-CANCEL')
        ->call('search')
        ->call('cancelBooking')
        ->assertSet('cancelMessage', 'Your reservation has been successfully cancelled.');

    expect($booking->fresh()->status)->toBe('cancelled');
});
