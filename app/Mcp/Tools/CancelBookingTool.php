<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Models\User;
use App\Models\Booking;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Tool;
use App\Services\BookingService;
use App\Mcp\Concerns\ResolvesUser;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Server\Attributes\Description;
use Illuminate\Contracts\JsonSchema\JsonSchema;

#[Description('Cancel a booking by reference code. Customers may only cancel inside the configured cancellation window (default 24 hours before the first slot); admins and court managers may cancel any booking at any time. Notifies staff and broadcasts the change.')]
class CancelBookingTool extends Tool
{
    use ResolvesUser;

    /**
     * Handle the tool request.
     */
    public function handle(Request $request): Response
    {
        $data = $request->validate([
            'reference_code' => ['required', 'string', 'max:20'],
            'reason'         => ['nullable', 'string', 'max:2000'],
            'api_token'      => ['nullable', 'string'],
        ]);

        $booking = Booking::where('reference_code', mb_strtoupper($data['reference_code']))->first();

        if ($booking === null) {
            return Response::error("Booking {$data['reference_code']} was not found.");
        }

        // Resolve the acting identity when a token is supplied.
        $actor = isset($data['api_token']) && is_string($data['api_token']) && $data['api_token'] !== ''
            ? User::where('api_token', hash('sha256', $data['api_token']))->first()
            : null;

        $isManager = $actor?->isManager() ?? false;

        if (! $isManager && ! $booking->canBeCancelled()) {
            $window = (int) config('pickleball.cancellation_window_hours', 24);

            return Response::error(sprintf(
                'This booking can no longer be cancelled online. Cancellations are allowed up to %d hours before the first slot. Contact the venue for assistance.',
                $window,
            ));
        }

        if ($isManager && $booking->isCancelled()) {
            return Response::error('This booking is already cancelled.');
        }

        $booking = app(BookingService::class)->updateBookingStatus(
            $booking,
            'cancelled',
            $data['reason'] ?? ($isManager ? 'Cancelled by staff.' : 'Cancelled by customer via app.'),
        );

        return Response::text(json_encode([
            'success'        => true,
            'message'        => "Booking {$booking->reference_code} has been cancelled.",
            'reference_code' => $booking->reference_code,
            'status'         => $booking->status,
            'payment_status' => $booking->payment_status,
            'cancelled_by'   => $isManager ? 'staff' : 'customer',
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
            'reason' => $schema->string()
                ->description('Reason for cancellation, stored as admin notes')
                ->max(2000)
                ->nullable(),
            'api_token' => $schema->string()
                ->description('Optional api_token; a manager token bypasses the cancellation window')
                ->nullable(),
        ];
    }
}
