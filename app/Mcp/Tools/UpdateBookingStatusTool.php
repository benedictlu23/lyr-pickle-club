<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Models\Booking;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Tool;
use App\Services\BookingService;
use App\Mcp\Concerns\ResolvesUser;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Server\Attributes\Description;
use Illuminate\Contracts\JsonSchema\JsonSchema;

#[Description('Transition a booking status as staff: confirm (approve payment), cancel (decline), or complete. Syncs payment status, notifies the customer, and broadcasts the update. Requires an admin or court manager api_token.')]
class UpdateBookingStatusTool extends Tool
{
    use ResolvesUser;

    /**
     * Handle the tool request.
     */
    public function handle(Request $request): Response
    {
        $this->resolveManager($request);

        $data = $request->validate([
            'reference_code' => ['required', 'string', 'max:20'],
            'status'         => ['required', 'string', 'in:pending,confirmed,cancelled,completed'],
            'admin_notes'    => ['nullable', 'string', 'max:2000'],
        ]);

        $booking = Booking::where('reference_code', mb_strtoupper($data['reference_code']))->first();

        if ($booking === null) {
            return Response::error("Booking {$data['reference_code']} was not found.");
        }

        $booking = app(BookingService::class)->updateBookingStatus(
            $booking,
            $data['status'],
            $data['admin_notes'] ?? null,
        );

        return Response::text(json_encode([
            'success'           => true,
            'message'           => "Booking {$booking->reference_code} is now {$booking->status}.",
            'reference_code'    => $booking->reference_code,
            'status'            => $booking->status,
            'payment_status'    => $booking->payment_status,
            'customer_notified' => true,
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
            'api_token'      => $schema->string()->description('Admin or court manager api_token')->required(),
            'reference_code' => $schema->string()
                ->description('Booking reference code, e.g. LYR-A1B2C3')
                ->max(20)
                ->required(),
            'status' => $schema->string()
                ->description('New booking status: confirmed approves payment, cancelled declines, completed closes it out')
                ->enum(['pending', 'confirmed', 'cancelled', 'completed'])
                ->required(),
            'admin_notes' => $schema->string()->description('Optional staff notes stored on the booking')->max(2000)->nullable(),
        ];
    }
}
