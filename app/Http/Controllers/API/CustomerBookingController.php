<?php

declare(strict_types=1);

namespace App\Http\Controllers\API;

use Carbon\Carbon;
use App\Models\User;
use App\Models\Booking;
use Illuminate\Http\Request;
use App\Services\BookingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Illuminate\Validation\ValidationException;
use App\Http\Controllers\API\Resources\BookingResource;

/**
 * Customer-facing booking endpoints (public lookups by reference code,
 * guest checkout, and authenticated account history).
 */
class CustomerBookingController extends Controller
{
    public function __construct(private readonly BookingService $bookings) {}

    /**
     * GET /api/bookings?query=LYR-XXXXXX|09XXXXXXXX
     * Public lookup by reference code or phone fragment.
     */
    public function index(Request $request): JsonResponse
    {
        $data = $request->validate([
            'query' => ['required', 'string', 'min:3', 'max:120'],
        ]);

        $booking = $this->bookings->findBooking($data['query']);

        if ($booking === null) {
            return response()->json([
                'success' => false,
                'message' => 'No booking found for that reference code or phone number.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data'    => new BookingResource($booking),
        ]);
    }

    /**
     * POST /api/bookings — guest or authenticated checkout.
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'customer_name'      => ['required', 'string', 'max:255'],
            'customer_email'     => ['required', 'email', 'max:255'],
            'customer_phone'     => ['required', 'string', 'max:20'],
            'payment_method'     => ['nullable', 'string', 'in:gcash,maya,bank_transfer,cash'],
            'notes'              => ['nullable', 'string', 'max:2000'],
            'slots'              => ['required', 'array', 'min:1', 'max:20'],
            'slots.*.court_id'   => ['required', 'integer', 'exists:pickle_courts,id'],
            'slots.*.date'       => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'slots.*.start_time' => ['required', 'date_format:H:i'],
            'slots.*.end_time'   => ['required', 'date_format:H:i', 'different:slots.*.start_time'],
        ]);

        $booking = $this->bookings->createBooking(
            $data,
            array_map(
                static fn (array $slot): array => [
                    'court_id'   => (int) $slot['court_id'],
                    'date'       => (string) $slot['date'],
                    'start_time' => ((string) $slot['start_time']).':00',
                    'end_time'   => ((string) $slot['end_time']).':00',
                ],
                $data['slots'],
            ),
        );

        // Attach to the authenticated account when the phone matches.
        /** @var User|null $user */
        $user = $request->user();

        if ($user !== null && $user->phone_number !== null
            && $user->phone_number === $booking->customer_phone) {
            $booking->user()->associate($user);
            $booking->save();
        }

        return response()->json([
            'success' => true,
            'message' => "Booking placed. Your reference code is {$booking->reference_code}.",
            'data'    => new BookingResource($booking),
        ], 201);
    }

    /**
     * GET /api/bookings/{referenceCode}/receipt
     */
    public function receipt(string $referenceCode): JsonResponse
    {
        $booking = Booking::with(['slots.court'])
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
     * GET /api/bookings/{referenceCode}/proof-of-payment
     */
    public function proofOfPayment(string $referenceCode): JsonResponse|\Symfony\Component\HttpFoundation\BinaryFileResponse
    {
        $booking = Booking::where('reference_code', mb_strtoupper($referenceCode))->first();

        if ($booking === null || ! $booking->hasProofOfPayment()) {
            return response()->json([
                'success' => false,
                'message' => 'No proof of payment uploaded for this booking.',
            ], 404);
        }

        $path = storage_path('app/public/'.$booking->proof_of_payment_path);

        if (! is_file($path)) {
            return response()->json([
                'success' => false,
                'message' => 'Proof of payment file is missing.',
            ], 404);
        }

        return response()->file($path);
    }

    /**
     * POST /api/bookings/{referenceCode}/proof-of-payment — upload receipt image.
     */
    public function uploadProofOfPayment(Request $request, string $referenceCode): JsonResponse
    {
        $booking = Booking::where('reference_code', mb_strtoupper($referenceCode))->first();

        if ($booking === null) {
            return response()->json([
                'success' => false,
                'message' => 'Booking not found.',
            ], 404);
        }

        if ($booking->isCancelled()) {
            throw ValidationException::withMessages([
                'booking' => 'This booking was cancelled and can no longer accept payment proof.',
            ]);
        }

        $data = $request->validate([
            'proof' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $path = $data['proof']->store('proof-of-payments', 'public');

        $booking->update(['proof_of_payment_path' => $path]);

        return response()->json([
            'success' => true,
            'message' => 'Proof of payment uploaded. Awaiting admin confirmation.',
            'data'    => new BookingResource($booking->refresh()),
        ]);
    }

    /**
     * POST /api/bookings/{referenceCode}/cancel — customer-initiated cancellation
     * inside the configured cancellation window.
     */
    public function cancel(string $referenceCode): JsonResponse
    {
        $booking = Booking::where('reference_code', mb_strtoupper($referenceCode))->first();

        if ($booking === null) {
            return response()->json([
                'success' => false,
                'message' => 'Booking not found.',
            ], 404);
        }

        if (! $booking->canBeCancelled()) {
            return response()->json([
                'success' => false,
                'message' => sprintf(
                    'This booking can no longer be cancelled online. Cancellation window: %d hours before start.',
                    (int) config('pickleball.cancellation_window_hours', 24),
                ),
            ], 422);
        }

        $booking = $this->bookings->updateBookingStatus(
            $booking,
            'cancelled',
            'Cancelled by customer via mobile app.',
        );

        return response()->json([
            'success' => true,
            'message' => 'Booking cancelled.',
            'data'    => new BookingResource($booking),
        ]);
    }

    /**
     * GET /api/customer/bookings — history for the authenticated customer.
     */
    public function history(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $status = $request->string('status')->toString();

        $bookings = $user->bookings()
            ->with(['slots.court'])
            ->when($status !== '', static fn ($query) => $query->where('status', $status))
            ->latest()
            ->paginate(min((int) $request->query('per_page', '15'), 50));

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
     * GET /api/availability?date=Y-m-d — consolidated schedule matrix used by
     * the Android booking screen.
     */
    public function availability(Request $request, BookingService $service): JsonResponse
    {
        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
        ]);

        $matrix = $service->getMatrixSchedule(Carbon::parse($data['date']));

        return response()->json([
            'success' => true,
            'data'    => $matrix,
        ]);
    }
}
