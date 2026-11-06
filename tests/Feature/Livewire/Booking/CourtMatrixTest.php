<?php

declare(strict_types=1);

use App\Models\Court;
use Carbon\Carbon;
use Livewire\Volt\Volt;

test('court matrix renders successfully with active courts', function () {
    $court = Court::factory()->create(['name' => 'Center Court', 'is_active' => true]);

    Volt::test('booking.court-matrix')
        ->assertStatus(200)
        ->assertSee('Center Court')
        ->assertSee('Book Your Pickleball Court');
});

test('slots can be selected and checkout modal opens', function () {
    $court = Court::factory()->create(['name' => 'Court 1', 'hourly_rate' => 350.00, 'is_active' => true]);
    $today = Carbon::today()->format('Y-m-d');

    Volt::test('booking.court-matrix')
        ->call('toggleSlot', $court->id, $today, '10:00:00', '11:00:00', 350.00, 350.00, 'Court 1', '10:00 AM - 11:00 AM', false, null)
        ->assertSet('selectedSlots', function ($slots) {
            return count($slots) === 1;
        })
        ->call('openCheckout')
        ->assertSet('showCheckoutModal', true);
});

test('customer can complete court booking paying cash at desk without proof of payment', function () {
    $court = Court::factory()->create(['name' => 'Court 1', 'hourly_rate' => 350.00, 'is_active' => true]);
    $today = Carbon::today()->format('Y-m-d');

    Volt::test('booking.court-matrix')
        ->call('toggleSlot', $court->id, $today, '15:00:00', '16:00:00', 350.00, 350.00, 'Court 1', '3:00 PM - 4:00 PM', false, null)
        ->set('customerName', 'Carlos Yulo')
        ->set('customerEmail', 'carlos@example.com')
        ->set('customerPhone', '09171234567')
        ->set('paymentMethod', 'cash')
        ->assertDontSee('Proof of Payment Image')
        ->call('submitBooking')
        ->assertHasNoErrors()
        ->assertSet('showConfirmationModal', true)
        ->assertSet('confirmedBooking', function ($confirmed) {
            return str_starts_with($confirmed['reference_code'], 'LYR-')
                && $confirmed['customer_name'] === 'Carlos Yulo'
                && count($confirmed['slots']) === 1
                && !empty($confirmed['slots'][0]['date'])
                && !empty($confirmed['slots'][0]['time_label']);
        });

    $this->assertDatabaseHas('pickle_bookings', [
        'customer_name'         => 'Carlos Yulo',
        'customer_email'        => 'carlos@example.com',
        'customer_phone'        => '09171234567',
        'payment_method'        => 'cash',
        'proof_of_payment_path' => null,
        'status'                => 'pending',
    ]);
});

test('customer booking with gcash requires proof of payment', function () {
    $court = Court::factory()->create(['name' => 'Court 2', 'hourly_rate' => 350.00, 'is_active' => true]);
    $today = Carbon::today()->format('Y-m-d');
    $file = \Illuminate\Http\UploadedFile::fake()->image('receipt.png');

    Volt::test('booking.court-matrix')
        ->call('toggleSlot', $court->id, $today, '16:00:00', '17:00:00', 350.00, 350.00, 'Court 2', '4:00 PM - 5:00 PM', false, null)
        ->set('customerName', 'Maria Santos')
        ->set('customerEmail', 'maria@example.com')
        ->set('customerPhone', '09181234567')
        ->set('paymentMethod', 'gcash')
        ->call('submitBooking')
        ->assertHasErrors(['paymentProof'])
        ->set('paymentProof', $file)
        ->call('submitBooking')
        ->assertHasNoErrors()
        ->assertSet('showConfirmationModal', true);
});

test('date selection and navigation works across 1-month range', function () {
    $today = Carbon::today()->format('Y-m-d');
    $nextWeek = Carbon::today()->addDays(7)->format('Y-m-d');
    $nextMonth = Carbon::today()->addDays(25)->format('Y-m-d');

    Volt::test('booking.court-matrix')
        ->assertSet('selectedDate', $today)
        ->call('setDate', $nextWeek)
        ->assertSet('selectedDate', $nextWeek)
        ->call('nextDay')
        ->assertSet('selectedDate', Carbon::parse($nextWeek)->addDay()->format('Y-m-d'))
        ->call('previousDay')
        ->assertSet('selectedDate', $nextWeek)
        ->call('setDate', $nextMonth)
        ->assertSet('selectedDate', $nextMonth)
        ->call('jumpToToday')
        ->assertSet('selectedDate', $today);
});

test('uploaded proof of payment can be deleted via deleteUpload', function () {
    $file = \Illuminate\Http\UploadedFile::fake()->image('receipt.png');

    Volt::test('booking.court-matrix')
        ->set('paymentProof', $file)
        ->assertSet('paymentProof', $file)
        ->call('deleteUpload', ['temporary_name' => 'receipt.png'])
        ->assertSet('paymentProof', null);
});

