<?php

declare(strict_types=1);

namespace App\Http\Controllers\API\Admin;

use Illuminate\Http\Request;
use App\Models\OperatingHour;
use Illuminate\Validation\Rule;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use App\Http\Controllers\API\Resources\OperatingHourResource;

/**
 * Admin CRUD for weekly operating hours.
 */
class OperatingHourController extends Controller
{
    /**
     * GET /api/admin/operating-hours
     */
    public function index(): JsonResponse
    {
        $days = OperatingHour::days();

        $hours = OperatingHour::all()->sortBy(static function (OperatingHour $hour) use ($days): int {
            return array_search($hour->day_of_week, array_keys($days), true);
        })->values();

        return response()->json([
            'success' => true,
            'data'    => OperatingHourResource::collection($hours),
        ]);
    }

    /**
     * POST /api/admin/operating-hours — upsert one day at a time.
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'day_of_week'  => ['required', 'string', Rule::in(array_keys(OperatingHour::days()))],
            'opening_time' => ['required_unless:is_closed,true', 'nullable', 'date_format:H:i'],
            'closing_time' => ['required_unless:is_closed,true', 'nullable', 'date_format:H:i'],
            'is_closed'    => ['nullable', 'boolean'],
        ]);

        $hour = OperatingHour::updateOrCreate(
            ['day_of_week' => $data['day_of_week']],
            [
                'opening_time' => $data['opening_time'] ?? null,
                'closing_time' => $data['closing_time'] ?? null,
                'is_closed'    => $data['is_closed'] ?? false,
            ],
        );

        return response()->json([
            'success' => true,
            'message' => 'Operating hours saved.',
            'data'    => new OperatingHourResource($hour),
        ], 201);
    }

    /**
     * GET /api/admin/operating-hours/{operatingHour}
     */
    public function show(OperatingHour $operatingHour): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data'    => new OperatingHourResource($operatingHour),
        ]);
    }

    /**
     * PUT/PATCH /api/admin/operating-hours/{operatingHour}
     */
    public function update(Request $request, OperatingHour $operatingHour): JsonResponse
    {
        $data = $request->validate([
            'opening_time' => ['sometimes', 'nullable', 'date_format:H:i'],
            'closing_time' => ['sometimes', 'nullable', 'date_format:H:i'],
            'is_closed'    => ['sometimes', 'boolean'],
        ]);

        $operatingHour->update($data);

        return response()->json([
            'success' => true,
            'message' => 'Operating hours updated.',
            'data'    => new OperatingHourResource($operatingHour),
        ]);
    }

    /**
     * DELETE /api/admin/operating-hours/{operatingHour}
     */
    public function destroy(OperatingHour $operatingHour): JsonResponse
    {
        $operatingHour->delete();

        return response()->json([
            'success' => true,
            'message' => 'Operating hours deleted.',
        ]);
    }
}
