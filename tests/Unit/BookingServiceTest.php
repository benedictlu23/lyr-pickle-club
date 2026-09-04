<?php

declare(strict_types=1);

use App\Models\Booking;
use App\Models\Court;
use App\Models\PricingRule;
use App\Models\SlotOverride;
use App\Services\BookingService;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    $this->bookingService = new BookingService();
});

test('it generates time slots within operating hours', function () {
    $slots = $this->bookingService->generateTimeSlots('06:00:00', '10:00:00');

    expect($slots)->toHaveCount(4);
    expect($slots[0]['key'])->toBe('06:00');
    expect($slots[0]['start_time'])->toBe('06:00:00');
    expect($slots[3]['key'])->toBe('09:00');
});

test('it calculates standard slot price without peak rules', function () {
    $court = Court::factory()->create(['hourly_rate' => 300.00]);
    $date = Carbon::parse('2026-08-31'); // Monday

    $priceInfo = $this->bookingService->calculateSlotPrice($court, $date, '10:00:00', '11:00:00');

    expect($priceInfo['base_rate'])->toBe(300.0);
    expect($priceInfo['price'])->toBe(300.0);
    expect($priceInfo['is_peak'])->toBeFalse();
});

test('it calculates peak slot price with multiplier rule', function () {
    $court = Court::factory()->create(['hourly_rate' => 350.00]);
    $date = Carbon::parse('2026-08-31'); // Monday

    PricingRule::create([
        'name'            => 'Peak Evening',
        'start_time'      => '18:00:00',
        'end_time'        => '22:00:00',
        'type'            => 'multiplier',
        'rate_adjustment' => 1.20,
        'days_of_week'    => ['monday'],
        'is_active'       => true,
    ]);

    $priceInfo = $this->bookingService->calculateSlotPrice($court, $date, '18:00:00', '19:00:00');

    expect($priceInfo['base_rate'])->toBe(350.0);
    expect($priceInfo['price'])->toBe(420.0); // 350 * 1.20 = 420.00
    expect($priceInfo['is_peak'])->toBeTrue();
    expect($priceInfo['rule_name'])->toBe('Peak Evening');
});

test('it prevents creating booking when slot is already booked', function () {
    $court = Court::factory()->create(['hourly_rate' => 350.00, 'is_active' => true]);
    $date = '2026-08-31';

    // First booking
    $this->bookingService->createBooking(
        [
            'customer_name'  => 'Player 1',
            'customer_email' => 'player1@example.com',
            'customer_phone' => '09171111111',
            'payment_method' => 'gcash',
        ],
        [
            [
                'court_id'   => $court->id,
                'date'       => $date,
                'start_time' => '10:00:00',
                'end_time'   => '11:00:00',
            ],
        ]
    );

    // Second booking attempting same slot should fail
    $this->expectException(ValidationException::class);

    $this->bookingService->createBooking(
        [
            'customer_name'  => 'Player 2',
            'customer_email' => 'player2@example.com',
            'customer_phone' => '09172222222',
            'payment_method' => 'gcash',
        ],
        [
            [
                'court_id'   => $court->id,
                'date'       => $date,
                'start_time' => '10:00:00',
                'end_time'   => '11:00:00',
            ],
        ]
    );
});

test('it generates time slots for midnight closing time', function () {
    $slots = $this->bookingService->generateTimeSlots('06:00:00', '00:00:00');

    expect($slots)->toHaveCount(18);
    expect($slots[0]['key'])->toBe('06:00');
    expect($slots[0]['start_label'])->toBe('6:00 AM');
    expect($slots[17]['key'])->toBe('23:00');
    expect($slots[17]['start_label'])->toBe('11:00 PM');
    expect($slots[17]['end_label'])->toBe('12:00 AM');
});

test('it generates time slots for overnight hours spanning past midnight (e.g. 4pm to 2am)', function () {
    $slots = $this->bookingService->generateTimeSlots('16:00:00', '02:00:00');

    expect($slots)->toHaveCount(10);
    expect($slots[0]['key'])->toBe('16:00');
    expect($slots[0]['start_label'])->toBe('4:00 PM');
    expect($slots[7]['key'])->toBe('23:00');
    expect($slots[7]['start_label'])->toBe('11:00 PM');
    expect($slots[7]['end_label'])->toBe('12:00 AM');
    expect($slots[8]['key'])->toBe('00:00');
    expect($slots[8]['start_label'])->toBe('12:00 AM');
    expect($slots[8]['end_label'])->toBe('1:00 AM');
    expect($slots[9]['key'])->toBe('01:00');
    expect($slots[9]['start_label'])->toBe('1:00 AM');
    expect($slots[9]['end_label'])->toBe('2:00 AM');
});

test('it generates time slots for wide overnight hours (e.g. 4pm to 11am)', function () {
    $slots = $this->bookingService->generateTimeSlots('16:00:00', '11:00:00');

    expect($slots)->toHaveCount(19);
    expect($slots[0]['key'])->toBe('16:00');
    expect($slots[18]['key'])->toBe('10:00');
    expect($slots[18]['start_label'])->toBe('10:00 AM');
    expect($slots[18]['end_label'])->toBe('11:00 AM');
});

test('it calculates pricing for overnight peak rule spanning past midnight', function () {
    $court = Court::factory()->create(['hourly_rate' => 300.00]);
    $date = Carbon::parse('2026-08-31'); // Monday

    PricingRule::create([
        'name'            => 'Late Night Special',
        'start_time'      => '22:00:00',
        'end_time'        => '02:00:00',
        'type'            => 'flat',
        'rate_adjustment' => 50.00,
        'days_of_week'    => ['monday'],
        'is_active'       => true,
    ]);

    $priceInfoAt23 = $this->bookingService->calculateSlotPrice($court, $date, '23:00:00', '00:00:00');
    expect($priceInfoAt23['price'])->toBe(350.0);
    expect($priceInfoAt23['is_peak'])->toBeTrue();

    $priceInfoAt01 = $this->bookingService->calculateSlotPrice($court, $date, '01:00:00', '02:00:00');
    expect($priceInfoAt01['price'])->toBe(350.0);
    expect($priceInfoAt01['is_peak'])->toBeTrue();
});

test('it detects slot override intersection when slot or override ends at midnight', function () {
    $court = Court::factory()->create(['hourly_rate' => 350.00]);
    $date = '2026-08-31';

    $override = SlotOverride::create([
        'court_id'   => $court->id,
        'date'       => $date,
        'start_time' => '22:00:00',
        'end_time'   => '00:00:00',
        'type'       => 'maintenance',
        'title'      => 'Late Maintenance',
    ]);

    expect($override->intersectsSlot($court->id, $date, '23:00:00', '00:00:00'))->toBeTrue();
    expect($override->intersectsSlot($court->id, $date, '21:00:00', '22:00:00'))->toBeFalse();
});

test('it prevents creating booking when slot is in maintenance', function () {
    $court = Court::factory()->create(['hourly_rate' => 350.00, 'is_active' => true]);
    $date = '2026-08-31';

    SlotOverride::create([
        'court_id'   => $court->id,
        'date'       => $date,
        'start_time' => '14:00:00',
        'end_time'   => '16:00:00',
        'type'       => 'maintenance',
        'title'      => 'Court Cleaning',
    ]);

    $this->expectException(ValidationException::class);

    $this->bookingService->createBooking(
        [
            'customer_name'  => 'Player 1',
            'customer_email' => 'player1@example.com',
            'customer_phone' => '09171111111',
            'payment_method' => 'gcash',
        ],
        [
            [
                'court_id'   => $court->id,
                'date'       => $date,
                'start_time' => '14:00:00',
                'end_time'   => '15:00:00',
            ],
        ]
    );
});
