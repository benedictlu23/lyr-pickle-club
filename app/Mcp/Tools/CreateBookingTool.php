<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Models\User;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use App\Models\BookingSlot;
use Laravel\Mcp\Server\Tool;
use App\Services\BookingService;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Server\Attributes\Description;
use Illuminate\Contracts\JsonSchema\JsonSchema;

#[Description('Create a booking for one or more court slots (guest or authenticated checkout). Runs atomic conflict detection, dynamic pricing, and admin notifications. Returns the booking with its LYR-XXXXXX reference code and payment instructions.')]
class CreateBookingTool extends Tool
{
    /**
     * Handle the tool request.
     */
    public function handle(Request $request): Response
    {
        $data = $request->validate([
            'customer_name'      => ['required', 'string', 'max:255'],
            'customer_email'     => ['required', 'email', 'max:255'],
            'customer_phone'     => ['required', 'string', 'max:20'],
            'payment_method'     => ['nullable', 'string', 'in:gcash,maya,bank_transfer,cash'],
            'notes'              => ['nullable', 'string', 'max:2000'],
            'slots'              => ['required', 'array', 'min:1', 'max:20'],
            'slots.*.court_id'   => ['required', 'integer'],
            'slots.*.date'       => ['required', 'date_format:Y-m-d'],
            'slots.*.start_time' => ['required', 'date_format:H:i'],
            'slots.*.end_time'   => ['required', 'date_format:H:i'],
            'api_token'          => ['nullable', 'string'],
        ]);

        $service = app(BookingService::class);

        $booking = $service->createBooking(
            [
                'customer_name'  => $data['customer_name'],
                'customer_email' => $data['customer_email'],
                'customer_phone' => $data['customer_phone'],
                'payment_method' => $data['payment_method'] ?? 'gcash',
                'notes'          => $data['notes'] ?? null,
            ],
            array_map(static fn (array $slot): array => [
                'court_id'   => (int) $slot['court_id'],
                'date'       => (string) $slot['date'],
                'start_time' => ((string) $slot['start_time']).':00',
                'end_time'   => ((string) $slot['end_time']).':00',
            ], $data['slots']),
        );

        // Associate with the authenticated account when the phone matches.
        $user = isset($data['api_token']) && is_string($data['api_token']) && $data['api_token'] !== ''
            ? User::where('api_token', hash('sha256', $data['api_token']))->first()
            : null;

        if ($user !== null && $user->phone_number === $booking->customer_phone) {
            $booking->user()->associate($user);
            $booking->save();
        }

        /** @var \Illuminate\Database\Eloquent\Collection<int, BookingSlot> $slots */
        $slots = $booking->slots;

        return Response::text(json_encode([
            'success'               => true,
            'message'               => "Booking created. Reference code: {$booking->reference_code}.",
            'reference_code'        => $booking->reference_code,
            'status'                => $booking->status,
            'payment_status'        => $booking->payment_status,
            'payment_method'        => $booking->payment_method,
            'total_amount'          => (float) $booking->total_amount,
            'subtotal_amount'       => (float) $booking->subtotal_amount,
            'discount_or_surcharge' => (float) $booking->discount_or_surcharge,
            'slots'                 => $slots->map(static fn (BookingSlot $slot): array => [
                'court_name' => $slot->court->name,
                'date'       => $slot->date->format('Y-m-d'),
                'start_time' => mb_substr((string) $slot->start_time, 0, 5),
                'end_time'   => mb_substr((string) $slot->end_time, 0, 5),
                'price'      => (float) $slot->price,
            ])->all(),
            'next_steps' => [
                'Upload proof of payment via POST /api/bookings/'.$booking->reference_code.'/proof-of-payment (multipart field: proof).',
                'Admin confirms payment via the UpdateBookingStatus tool; booking then becomes "confirmed".',
            ],
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES));
    }

    /**
     * Get the tool's input schema.
     *
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'customer_name'  => $schema->string()->description('Full name of the customer')->max(255)->required(),
            'customer_email' => $schema->string()->description('Customer email for the receipt')->format('email')->required(),
            'customer_phone' => $schema->string()->description('Customer mobile number, e.g. +639171234567')->max(20)->required(),
            'payment_method' => $schema->string()
                ->description('Intended payment channel')
                ->enum(['gcash', 'maya', 'bank_transfer', 'cash'])
                ->default('gcash')
                ->nullable(),
            'notes'     => $schema->string()->description('Optional customer notes for staff')->max(2000)->nullable(),
            'api_token' => $schema->string()
                ->description('Optional api_token to attach the booking to an existing customer account')
                ->nullable(),
            'slots' => $schema->array()
                ->description('Selected slots; each must match an available cell from GetAvailability')
                ->min(1)
                ->max(20)
                ->items($schema->object([
                    'court_id'   => $schema->integer()->description('Court ID')->required(),
                    'date'       => $schema->string()->description('Slot date (Y-m-d)')->format('date')->required(),
                    'start_time' => $schema->string()->description('Slot start time (H:i)')->required(),
                    'end_time'   => $schema->string()->description('Slot end time (H:i)')->required(),
                ]))
                ->required(),
        ];
    }
}
