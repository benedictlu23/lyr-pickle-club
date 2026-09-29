<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Models\Booking;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use App\Models\BookingSlot;
use Laravel\Mcp\Server\Tool;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Server\Attributes\Description;
use Illuminate\Contracts\JsonSchema\JsonSchema;

#[Description('Retrieve the full receipt for a booking by reference code: line items per slot with prices, subtotal, adjustments, payment status, proof-of-payment state, and cancellation eligibility.')]
class GetBookingReceiptTool extends Tool
{
    /**
     * Handle the tool request.
     */
    public function handle(Request $request): Response
    {
        $data = $request->validate([
            'reference_code' => ['required', 'string', 'max:20'],
        ]);

        $booking = Booking::with(['slots.court'])
            ->where('reference_code', mb_strtoupper($data['reference_code']))
            ->first();

        if ($booking === null) {
            return Response::error("Booking {$data['reference_code']} was not found.");
        }

        /** @var \Illuminate\Database\Eloquent\Collection<int, BookingSlot> $slots */
        $slots = $booking->slots;

        return Response::text(json_encode([
            'success' => true,
            'receipt' => [
                'reference_code' => $booking->reference_code,
                'customer'       => [
                    'name'  => $booking->customer_name,
                    'email' => $booking->customer_email,
                    'phone' => $booking->customer_phone,
                ],
                'slots' => $slots->map(static fn (BookingSlot $slot): array => [
                    'court_name' => $slot->court->name,
                    'date'       => $slot->date->format('Y-m-d'),
                    'time'       => $slot->formatted_time,
                    'slot_type'  => $slot->slot_type,
                    'price'      => (float) $slot->price,
                ])->all(),
                'subtotal_amount'       => (float) $booking->subtotal_amount,
                'discount_or_surcharge' => (float) $booking->discount_or_surcharge,
                'total_amount'          => (float) $booking->total_amount,
                'payment_method'        => $booking->payment_method,
                'payment_status'        => $booking->payment_status,
                'status'                => $booking->status,
                'notes'                 => $booking->notes,
                'has_proof_of_payment'  => $booking->hasProofOfPayment(),
                'proof_of_payment_url'  => $booking->proof_of_payment_url,
                'can_be_cancelled'      => $booking->canBeCancelled(),
                'created_at'            => $booking->created_at?->toIso8601String(),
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
            'reference_code' => $schema->string()
                ->description('Booking reference code, e.g. LYR-A1B2C3')
                ->max(20)
                ->required(),
        ];
    }
}
