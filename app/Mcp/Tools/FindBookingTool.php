<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Models\Booking;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use App\Models\BookingSlot;
use Laravel\Mcp\Server\Tool;
use App\Services\BookingService;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Server\Attributes\Description;
use Illuminate\Contracts\JsonSchema\JsonSchema;

#[Description('Find booking(s) by reference code (e.g. LYR-A1B2C3) or by phone number fragment. Returns the booking with slots, amounts, payment and status so an LLM can answer "where is my booking" questions.')]
class FindBookingTool extends Tool
{
    /**
     * Handle the tool request.
     */
    public function handle(Request $request): Response
    {
        $data = $request->validate([
            'query' => ['required', 'string', 'min:3', 'max:120'],
        ]);

        $service = app(BookingService::class);

        $bookings = $service->findBookingsByPhone($data['query']);

        if ($bookings->isEmpty()) {
            $single = $service->findBooking($data['query']);

            $bookings = $single === null ? $bookings : $bookings->push($single);
        }

        if ($bookings->isEmpty()) {
            return Response::text(json_encode([
                'success' => false,
                'message' => 'No bookings matched the reference code or phone number.',
            ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES));
        }

        /** @var \Illuminate\Database\Eloquent\Collection<int, Booking> $bookings */
        $bookings = $bookings->values();

        return Response::text(json_encode([
            'success'  => true,
            'count'    => $bookings->count(),
            'bookings' => $bookings->map(static function (Booking $booking): array {
                return [
                    'reference_code'       => $booking->reference_code,
                    'customer_name'        => $booking->customer_name,
                    'customer_phone'       => $booking->customer_phone,
                    'status'               => $booking->status,
                    'payment_status'       => $booking->payment_status,
                    'payment_method'       => $booking->payment_method,
                    'total_amount'         => (float) $booking->total_amount,
                    'can_be_cancelled'     => $booking->canBeCancelled(),
                    'has_proof_of_payment' => $booking->hasProofOfPayment(),
                    'slots'                => $booking->slots->map(static fn (BookingSlot $slot): array => [
                        'court_name' => $slot->court->name,
                        'date'       => $slot->date->format('Y-m-d'),
                        'start_time' => mb_substr((string) $slot->start_time, 0, 5),
                        'end_time'   => mb_substr((string) $slot->end_time, 0, 5),
                    ])->all(),
                ];
            })->values()->all(),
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
            'query' => $schema->string()
                ->description('Booking reference code (LYR-XXXXXX) or customer phone number (full or fragment)')
                ->min(3)
                ->max(120)
                ->required(),
        ];
    }
}
