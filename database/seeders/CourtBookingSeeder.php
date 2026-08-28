<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\BookingSlot;
use App\Models\Court;
use App\Models\OperatingHour;
use App\Models\PricingRule;
use App\Models\SlotOverride;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class CourtBookingSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Seed Users (Super Admin, Manager, Customer)
        User::updateOrCreate(
            ['email' => 'admin@lyrpickle.com'],
            [
                'name'              => 'Super Admin',
                'phone'             => '09170001111',
                'role'              => 'admin',
                'password'          => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );

        User::updateOrCreate(
            ['email' => 'manager@lyrpickle.com'],
            [
                'name'              => 'Court Manager Tagum',
                'phone'             => '09170002222',
                'role'              => 'manager',
                'password'          => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );

        // 2. Seed Courts
        $courtsData = [
            [
                'name'          => 'Court 1 (Championship Showcourt)',
                'hourly_rate'   => 350.00,
                'is_active'     => true,
                'display_order' => 1,
                'surface_type'  => 'Pro Cushion Acrylic',
                'is_indoor'     => false,
                'description'   => 'Tournament-grade covered showcourt with LED stadium lighting and spectator seating.',
            ],
            [
                'name'          => 'Court 2 (Pro Hardcourt)',
                'hourly_rate'   => 350.00,
                'is_active'     => true,
                'display_order' => 2,
                'surface_type'  => 'Pro Cushion Acrylic',
                'is_indoor'     => false,
                'description'   => 'High-traction covered court optimized for fast rallies and competitive doubles.',
            ],
            [
                'name'          => 'Court 3 (Standard Blue)',
                'hourly_rate'   => 300.00,
                'is_active'     => true,
                'display_order' => 3,
                'surface_type'  => 'Hardcourt Acrylic',
                'is_indoor'     => false,
                'description'   => 'Classic open-air standard court, ideal for casual games and drills.',
            ],
            [
                'name'          => 'Court 4 (VIP Air-Conditioned)',
                'hourly_rate'   => 450.00,
                'is_active'     => true,
                'display_order' => 4,
                'surface_type'  => 'Pro Cushion Shock-Absorb',
                'is_indoor'     => true,
                'description'   => 'Fully indoor air-conditioned VIP court with private lounge area and sound system.',
            ],
        ];

        $createdCourts = [];
        foreach ($courtsData as $cData) {
            $createdCourts[] = Court::updateOrCreate(['name' => $cData['name']], $cData);
        }

        // 3. Seed Operating Hours (Monday - Sunday)
        $days = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];
        foreach ($days as $day) {
            OperatingHour::updateOrCreate(
                ['day_of_week' => $day],
                [
                    'opening_time' => '06:00:00',
                    'closing_time' => '24:00:00',
                    'is_closed'    => false,
                ]
            );
        }

        // 4. Seed Pricing Rules
        PricingRule::updateOrCreate(
            ['name' => 'Peak Evening Prime (+20%)'],
            [
                'start_time'      => '18:00:00',
                'end_time'        => '22:00:00',
                'type'            => 'multiplier',
                'rate_adjustment' => 1.20,
                'days_of_week'    => ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'],
                'is_active'       => true,
            ]
        );

        PricingRule::updateOrCreate(
            ['name' => 'Weekend Prime (+₱50)'],
            [
                'start_time'      => '08:00:00',
                'end_time'        => '18:00:00',
                'type'            => 'flat',
                'rate_adjustment' => 50.00,
                'days_of_week'    => ['saturday', 'sunday'],
                'is_active'       => true,
            ]
        );

        // 5. Seed Slot Overrides (Open Play & Maintenance)
        $today = Carbon::today()->format('Y-m-d');
        $tomorrow = Carbon::tomorrow()->format('Y-m-d');

        // Open Play on Court 1 & 2 today 08:00 to 11:00
        SlotOverride::updateOrCreate(
            [
                'date'       => $today,
                'start_time' => '08:00:00',
                'court_id'   => $createdCourts[0]->id,
                'type'       => 'open_play',
            ],
            [
                'end_time'         => '11:00:00',
                'title'            => 'Morning Open Play Rally',
                'reason'           => 'Paddle stack system. All skill levels welcome. Balls provided.',
                'fee_per_person'   => 150.00,
                'max_participants' => 24,
            ]
        );

        SlotOverride::updateOrCreate(
            [
                'date'       => $today,
                'start_time' => '08:00:00',
                'court_id'   => $createdCourts[1]->id,
                'type'       => 'open_play',
            ],
            [
                'end_time'         => '11:00:00',
                'title'            => 'Morning Open Play Rally',
                'reason'           => 'Paddle stack system. All skill levels welcome. Balls provided.',
                'fee_per_person'   => 150.00,
                'max_participants' => 24,
            ]
        );

        // Maintenance on Court 3 tomorrow 13:00 to 15:00
        SlotOverride::updateOrCreate(
            [
                'date'       => $tomorrow,
                'start_time' => '13:00:00',
                'court_id'   => $createdCourts[2]->id,
                'type'       => 'maintenance',
            ],
            [
                'end_time' => '15:00:00',
                'title'    => 'Court Maintenance & Resurfacing',
                'reason'   => 'Scheduled net inspection and acrylic surface buffing.',
            ]
        );

        // 6. Seed Sample Bookings
        // Confirmed booking for Juan Dela Cruz today 18:00 - 20:00 on Court 1
        $booking1 = Booking::updateOrCreate(
            ['reference_code' => 'LYR-DINK01'],
            [
                'customer_name'         => 'Juan Dela Cruz',
                'customer_email'        => 'juan@example.com',
                'customer_phone'        => '09171234567',
                'total_amount'          => 840.00, // 350 * 1.2 * 2 hours
                'subtotal_amount'       => 700.00,
                'discount_or_surcharge' => 140.00,
                'payment_method'        => 'gcash',
                'payment_status'        => 'paid',
                'status'                => 'confirmed',
                'notes'                 => 'Please prepare 2 extra rental paddles.',
            ]
        );

        BookingSlot::updateOrCreate(
            [
                'booking_id' => $booking1->id,
                'court_id'   => $createdCourts[0]->id,
                'date'       => $today,
                'start_time' => '18:00:00',
            ],
            [
                'end_time'  => '19:00:00',
                'slot_type' => 'regular',
                'price'     => 420.00,
            ]
        );

        BookingSlot::updateOrCreate(
            [
                'booking_id' => $booking1->id,
                'court_id'   => $createdCourts[0]->id,
                'date'       => $today,
                'start_time' => '19:00:00',
            ],
            [
                'end_time'  => '20:00:00',
                'slot_type' => 'regular',
                'price'     => 420.00,
            ]
        );

        // Pending booking for Maria Santos today 20:00 - 21:00 on Court 2
        $booking2 = Booking::updateOrCreate(
            ['reference_code' => 'LYR-TAGUM2'],
            [
                'customer_name'         => 'Maria Santos',
                'customer_email'        => 'maria@example.com',
                'customer_phone'        => '09189876543',
                'total_amount'          => 420.00,
                'subtotal_amount'       => 350.00,
                'discount_or_surcharge' => 70.00,
                'payment_method'        => 'maya',
                'payment_status'        => 'unpaid',
                'status'                => 'pending',
                'notes'                 => 'Will pay via Maya on arrival.',
            ]
        );

        BookingSlot::updateOrCreate(
            [
                'booking_id' => $booking2->id,
                'court_id'   => $createdCourts[1]->id,
                'date'       => $today,
                'start_time' => '20:00:00',
            ],
            [
                'end_time'  => '21:00:00',
                'slot_type' => 'regular',
                'price'     => 420.00,
            ]
        );
    }
}
