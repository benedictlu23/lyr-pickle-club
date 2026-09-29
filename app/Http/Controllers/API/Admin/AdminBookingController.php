<?php

declare(strict_types=1);

namespace App\Http\Controllers\API\Admin;

use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Services\BookingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use App\Http\Controllers\API\Resources\BookingResource;

/**
 * Admin booking management: list, inspect, and transition booking status.
 */
class AdminBookingController extends Controller
{
    public function __construct(private readonly BookingService $bookings) {}

    /**
     * GET /api/admin/bookings
     */
    public function index(Request $request): JsonResponse
    {
        $bookings = Booking::with(['slots.court', 'user'])
            ->when($request->filled('status'), static fn ($query) => $query->where('status', $request->string('status')))
            ->when($request->filled('payment_status'), static fn ($query) => $query->where('payment_status', $request->string('payment_status')))
            ->when($request->filled('date'), static function ($query) use ($request): void {
                $query->whereHas('slots', static fn ($slots) => $slots->where('date', $request->string('date')));
            })
            ->when($request->filled('search'), static function ($query) use ($request): void {
                $term = '%'.$request->string('search').'%';
                $query->where(static function ($sub) use ($term): void {
                    $sub->where('reference_code', 'like', $term)
                        ->orWhere('customer_name', 'like', $term)
                        ->orWhere('customer_phone', 'like', $term);
                });
            })
            ->latest()
            ->paginate(min((int) $request->query('per_page', '15'), 100));

        return response()->json([
            'success' => true,
            'data'    => BookingResource::collection($bookings->items()),
            'meta'    => [
                'current_page' => $bookings->currentPage(),
                'last_page'    => $bookings->lastPage(),
                'per_page'     => $bookings->perPage(),
                'total'        => $bookings->total(),
            ],
        ]);
    }

    /**
     * GET /api/admin/bookings/{referenceCode}
     */
    public function show(string $referenceCode): JsonResponse
    {
        $booking = Booking::with(['slots.court', 'user'])
            ->where('reference_code', mb_strtoupper($referenceCode))
            ->first();

        if ($booking === null) {
            return response()->json([
                'success' => false,
                'message' => 'Booking not found.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data'    => new BookingResource($booking),
        ]);
    }

    /**
     * PUT/PATCH /api/admin/bookings/{referenceCode} — update admin notes.
     */
    public function update(Request $request, string $referenceCode): JsonResponse
    {
        $booking = Booking::where('reference_code', mb_strtoupper($referenceCode))->first();

        if ($booking === null) {
            return response()->json([
                'success' => false,
                'message' => 'Booking not found.',
            ], 404);
        }

        $data = $request->validate([
            'admin_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $booking->update($data);

        return response()->json([
            'success' => true,
            'message' => 'Booking updated.',
            'data'    => new BookingResource($booking),
        ]);
    }

    /**
     * POST /api/admin/bookings/{referenceCode}/status — transition status
     * (pending → confirmed/cancelled/completed) and notify customers.
     */
    public function updateStatus(Request $request, string $referenceCode): JsonResponse
    {
        $booking = Booking::where('reference_code', mb_strtoupper($referenceCode))->first();

        if ($booking === null) {
            return response()->json([
                'success' => false,
                'message' => 'Booking not found.',
            ], 404);
        }

        $data = $request->validate([
            'status'      => ['required', 'string', Rule::in(['pending', 'confirmed', 'cancelled', 'completed'])],
            'admin_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $booking = $this->bookings->updateBookingStatus(
            $booking,
            $data['status'],
            $data['admin_notes'] ?? null,
        );

        return response()->json([
            'success' => true,
            'message' => "Booking {$booking->reference_code} updated to {$booking->status}.",
            'data'    => new BookingResource($booking),
        ]);
    }
}
