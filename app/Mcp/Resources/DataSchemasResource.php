<?php

declare(strict_types=1);

namespace App\Mcp\Resources;

use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Resource;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Data schemas for every entity in the platform: table names, fields with types, casts, and relationships. Use this to build Kotlin data classes, Room entities, and serializers that match the backend exactly.')]
class DataSchemasResource extends Resource
{
    protected string $uri = 'lyr://data/schemas';

    protected string $mimeType = 'application/json';

    /**
     * Handle the resource request.
     */
    public function handle(Request $request): Response
    {
        return Response::json([
            'booking' => [
                'table'  => 'pickle_bookings',
                'fields' => [
                    'id'                    => 'int', 'reference_code' => 'string (LYR-XXXXXX)', 'customer_name' => 'string',
                    'customer_email'        => 'string', 'customer_phone' => 'string',
                    'total_amount'          => 'decimal(10,2)', 'subtotal_amount' => 'decimal(10,2)',
                    'discount_or_surcharge' => 'decimal(10,2)', 'payment_method' => 'string enum',
                    'payment_status'        => 'string enum', 'status' => 'string enum',
                    'notes'                 => 'string?', 'admin_notes' => 'string? (admin only)',
                    'proof_of_payment_path' => 'string?', 'user_id' => 'int?',
                ],
                'relations' => ['slots' => 'hasMany BookingSlot', 'user' => 'belongsTo User'],
                'computed'  => ['can_be_cancelled' => 'bool (window check)', 'proof_of_payment_url' => 'string?', 'earliest_slot' => 'datetime?'],
            ],
            'booking_slot' => [
                'table'  => 'pickle_booking_slots',
                'fields' => [
                    'id'        => 'int', 'booking_id' => 'int', 'court_id' => 'int',
                    'date'      => 'date Y-m-d', 'start_time' => 'time H:i:s', 'end_time' => 'time H:i:s',
                    'slot_type' => 'string (regular|open_play|blocked)', 'price' => 'decimal(10,2)',
                ],
                'relations' => ['booking' => 'belongsTo Booking', 'court' => 'belongsTo Court'],
            ],
            'court' => [
                'table'  => 'pickle_courts',
                'fields' => [
                    'id'        => 'int', 'name' => 'string', 'hourly_rate' => 'decimal(10,2)',
                    'is_active' => 'bool', 'display_order' => 'int', 'surface_type' => 'string',
                    'is_indoor' => 'bool', 'description' => 'string?',
                ],
                'relations' => ['bookingSlots' => 'hasMany BookingSlot', 'slotOverrides' => 'hasMany SlotOverride'],
            ],
            'operating_hour' => [
                'table'  => 'pickle_operating_hours',
                'fields' => ['id' => 'int', 'day_of_week' => 'string (monday..sunday)', 'opening_time' => 'time H:i:s', 'closing_time' => 'time H:i:s (00:00:00 = midnight)', 'is_closed' => 'bool'],
                'notes'  => 'Closing time earlier than opening time means the session crosses midnight',
            ],
            'pricing_rule' => [
                'table'  => 'pickle_pricing_rules',
                'fields' => [
                    'id'           => 'int', 'name' => 'string', 'start_time' => 'time', 'end_time' => 'time',
                    'type'         => 'string (multiplier|flat)', 'rate_adjustment' => 'decimal(10,2)',
                    'days_of_week' => 'string[] (JSON)', 'is_active' => 'bool',
                ],
                'pricing_math' => 'multiplier: price = base * adjustment; flat: price = base + adjustment',
            ],
            'slot_override' => [
                'table'  => 'pickle_slot_overrides',
                'fields' => [
                    'id'             => 'int', 'court_id' => 'int? (null = all courts)', 'date' => 'date Y-m-d',
                    'start_time'     => 'time', 'end_time' => 'time',
                    'type'           => 'string (open_play|maintenance|blocked|private_event|unavailable)',
                    'title'          => 'string?', 'reason' => 'string?',
                    'fee_per_person' => 'decimal(8,2)?', 'max_participants' => 'int?',
                ],
            ],
            'carousel_slide' => [
                'table'    => 'carousel_slides',
                'fields'   => ['id' => 'int', 'title' => 'string', 'description' => 'string?', 'image_path' => 'string', 'sort_order' => 'int', 'is_active' => 'bool'],
                'computed' => ['image_url' => 'absolute URL'],
            ],
            'user' => [
                'table'  => 'users',
                'fields' => [
                    'id'                => 'int', 'name' => 'string', 'email' => 'string?', 'phone_number' => 'string? unique',
                    'role'              => 'string (admin|court_manager|customer)', 'avatar_path' => 'string?',
                    'phone_verified_at' => 'datetime?', 'created_at' => 'datetime',
                ],
                'computed' => ['avatar_url' => 'URL', 'is_manager' => 'bool'],
            ],
            'schedule_matrix_cell' => [
                'description'           => 'One cell of the availability grid (per time slot x court)',
                'states'                => ['available', 'booked', 'pending', 'blocked', 'open_play'],
                'available_cell_fields' => ['court_id', 'court_name', 'date', 'start_time', 'end_time', 'time_label', 'base_rate', 'price', 'is_peak', 'rule_name', 'adjustment', 'is_clickable'],
                'booked_cell_fields'    => ['booking_id', 'reference_code', 'customer_name (admin only visible in admin)', 'state_label'],
                'override_cell_fields'  => ['override_id', 'title', 'reason', 'state_label', 'fee_per_person (open_play)', 'max_participants (open_play)'],
            ],
        ]);
    }
}
