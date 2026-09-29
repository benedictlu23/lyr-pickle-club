<?php

declare(strict_types=1);

namespace App\Http\Controllers\API\Admin;

use Carbon\Carbon;
use App\Models\Court;
use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;

/**
 * Dashboard metrics and revenue reporting for admins and court managers.
 */
class DashboardController extends Controller
{
    /**
     * GET /api/admin/dashboard — KPI snapshot for the admin home screen.
     */
    public function stats(): JsonResponse
    {
        $pending        = Booking::where('status', 'pending')->count();
        $confirmed      = Booking::where('status', 'confirmed')->count();
        $completedToday = Booking::where('status', 'completed')
            ->whereDate('created_at', Carbon::today())
            ->count();

        $todayRevenue = (float) Booking::whereIn('status', ['confirmed', 'completed'])
            ->whereDate('updated_at', Carbon::today())
            ->sum('total_amount');

        $monthRevenue = (float) Booking::whereIn('status', ['confirmed', 'completed'])
            ->whereBetween('updated_at', [Carbon::now()->startOfMonth(), Carbon::now()->endOfMonth()])
            ->sum('total_amount');

        return response()->json([
            'success' => true,
            'data'    => [
                'pending_bookings'   => $pending,
                'confirmed_bookings' => $confirmed,
                'completed_today'    => $completedToday,
                'active_courts'      => Court::active()->count(),
                'total_courts'       => Court::count(),
                'today_revenue'      => $todayRevenue,
                'month_revenue'      => $monthRevenue,
            ],
        ]);
    }

    /**
     * GET /api/admin/reports/revenue?from=...&to=... — daily revenue series.
     */
    public function revenue(Request $request): JsonResponse
    {
        $data = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to'   => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);

        $from = isset($data['from']) ? Carbon::parse($data['from']) : Carbon::now()->startOfMonth();
        $to   = isset($data['to']) ? Carbon::parse($data['to']) : Carbon::now();

        $rows = Booking::whereIn('status', ['confirmed', 'completed'])
            ->whereBetween('updated_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->get(['total_amount', 'updated_at'])
            ->groupBy(static fn (Booking $booking): string => $booking->updated_at->format('Y-m-d'))
            ->map(static fn ($dayBookings): array => [
                'date'     => $dayBookings->first()->updated_at->format('Y-m-d'),
                'bookings' => $dayBookings->count(),
                'revenue'  => (float) $dayBookings->sum('total_amount'),
            ])
            ->sortKeys()
            ->values();

        return response()->json([
            'success' => true,
            'data'    => $rows,
            'meta'    => [
                'from'          => $from->format('Y-m-d'),
                'to'            => $to->format('Y-m-d'),
                'total_revenue' => (float) $rows->sum('revenue'),
            ],
        ]);
    }
}
