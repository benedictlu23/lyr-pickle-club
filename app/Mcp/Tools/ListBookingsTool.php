<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Models\Booking;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use App\Models\BookingSlot;
use Laravel\Mcp\Server\Tool;
use App\Mcp\Concerns\ResolvesUser;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Server\Attributes\Description;
use Illuminate\Contracts\JsonSchema\JsonSchema;

#[Description('List bookings for admin review with filters (status, payment status, date, search) and pagination. Requires an admin or court manager api_token. This is the worklist for verifying proof-of-payment and approving reservations.')]
class ListBookingsTool extends Tool
{
    use ResolvesUser;

    /**
     * Handle the tool request.
     */
    public function handle(Request $request): Response
    {
        $this->resolveManager($request);

        $data = $request->validate([
            'status'         => ['nullable', 'string', 'in:pending,confirmed,cancelled,completed'],
            'payment_status' => ['nullable', 'string', 'in:unpaid,paid,refunded'],
            'date'           => ['nullable', 'date_format:Y-m-d'],
            'search'         => ['nullable', 'string', 'max:120'],
            'per_page'       => ['nullable', 'integer', 'min:1', 'max:100'],
            'page'           => ['nullable', 'integer', 'min:1'],
        ]);

        $bookings = Booking::with(['slots.court', 'user'])
            ->when($data['status'] ?? null, static fn ($query, $status) => $query->where('status', $status))
            ->when($data['payment_status'] ?? null, static fn ($query, $payment) => $query->where('payment_status', $payment))
            ->when($data['date'] ?? null, static function ($query, $date): void {
                $query->whereHas('slots', static fn ($slots) => $slots->where('date', $date));
            })
            ->when($data['search'] ?? null, static function ($query, $term): void {
                $like = '%'.$term.'%';
                $query->where(static function ($sub) use ($like): void {
                    $sub->where('reference_code', 'like', $like)
                        ->orWhere('customer_name', 'like', $like)
                        ->orWhere('customer_phone', 'like', $like);
                });
            })
            ->latest()
            ->paginate(perPage: $data['per_page'] ?? 15, page: $data['page'] ?? 1);

        /** @var \Illuminate\Support\Collection<int, Booking> $rows */
        $rows = collect($bookings->items());

        return Response::text(json_encode([
            'success'      => true,
            'total'        => $bookings->total(),
            'current_page' => $bookings->currentPage(),
            'last_page'    => $bookings->lastPage(),
            'bookings'     => $rows->map(static fn (Booking $booking): array => [
                'reference_code'       => $booking->reference_code,
                'customer_name'        => $booking->customer_name,
                'customer_phone'       => $booking->customer_phone,
                'status'               => $booking->status,
                'payment_status'       => $booking->payment_status,
                'payment_method'       => $booking->payment_method,
                'total_amount'         => (float) $booking->total_amount,
                'has_proof_of_payment' => $booking->hasProofOfPayment(),
                'proof_of_payment_url' => $booking->proof_of_payment_url,
                'slots'                => $booking->slots->map(static fn (BookingSlot $slot): array => [
                    'court_name' => $slot->court->name,
                    'date'       => $slot->date->format('Y-m-d'),
                    'time'       => $slot->formatted_time,
                ])->all(),
            ])->all(),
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
            'api_token' => $schema->string()->description('Admin or court manager api_token')->required(),
            'status'    => $schema->string()
                ->description('Filter by booking status')
                ->enum(['pending', 'confirmed', 'cancelled', 'completed'])
                ->nullable(),
            'payment_status' => $schema->string()
                ->description('Filter by payment status')
                ->enum(['unpaid', 'paid', 'refunded'])
                ->nullable(),
            'date'     => $schema->string()->description('Only bookings with slots on this date (Y-m-d)')->format('date')->nullable(),
            'search'   => $schema->string()->description('Match reference code, customer name, or phone')->max(120)->nullable(),
            'per_page' => $schema->integer()->description('Results per page (1-100)')->min(1)->max(100)->default(15)->nullable(),
            'page'     => $schema->integer()->description('Page number')->min(1)->default(1)->nullable(),
        ];
    }
}
