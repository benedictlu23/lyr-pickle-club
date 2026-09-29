<?php

declare(strict_types=1);

namespace App\Http\Controllers\API\Admin;

use App\Models\Court;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use App\Http\Controllers\API\Resources\CourtResource;

/**
 * Admin CRUD for pickleball courts.
 */
class CourtController extends Controller
{
    /**
     * GET /api/admin/courts
     */
    public function index(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data'    => CourtResource::collection(Court::ordered()->get()),
        ]);
    }

    /**
     * POST /api/admin/courts
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name'          => ['required', 'string', 'max:255', 'unique:pickle_courts,name'],
            'hourly_rate'   => ['required', 'numeric', 'min:0', 'max:100000'],
            'is_active'     => ['nullable', 'boolean'],
            'display_order' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'surface_type'  => ['nullable', 'string', 'max:255'],
            'is_indoor'     => ['nullable', 'boolean'],
            'description'   => ['nullable', 'string', 'max:2000'],
        ]);

        $court = Court::create([
            ...$data,
            'is_active'     => $data['is_active'] ?? true,
            'display_order' => $data['display_order'] ?? 0,
            'surface_type'  => $data['surface_type'] ?? 'Pro Cushion Acrylic',
            'is_indoor'     => $data['is_indoor'] ?? false,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Court created.',
            'data'    => new CourtResource($court),
        ], 201);
    }

    /**
     * GET /api/admin/courts/{court}
     */
    public function show(Court $court): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data'    => new CourtResource($court),
        ]);
    }

    /**
     * PUT/PATCH /api/admin/courts/{court}
     */
    public function update(Request $request, Court $court): JsonResponse
    {
        $data = $request->validate([
            'name'          => ['sometimes', 'string', 'max:255', 'unique:pickle_courts,name,'.$court->id],
            'hourly_rate'   => ['sometimes', 'numeric', 'min:0', 'max:100000'],
            'is_active'     => ['sometimes', 'boolean'],
            'display_order' => ['sometimes', 'integer', 'min:0', 'max:1000'],
            'surface_type'  => ['sometimes', 'string', 'max:255'],
            'is_indoor'     => ['sometimes', 'boolean'],
            'description'   => ['nullable', 'string', 'max:2000'],
        ]);

        $court->update($data);

        return response()->json([
            'success' => true,
            'message' => 'Court updated.',
            'data'    => new CourtResource($court),
        ]);
    }

    /**
     * DELETE /api/admin/courts/{court} — soft-deactivate when slots exist.
     */
    public function destroy(Court $court): JsonResponse
    {
        if ($court->bookingSlots()->exists()) {
            $court->update(['is_active' => false]);

            return response()->json([
                'success' => true,
                'message' => 'Court has existing bookings; it was deactivated instead of deleted.',
                'data'    => new CourtResource($court),
            ]);
        }

        $court->delete();

        return response()->json([
            'success' => true,
            'message' => 'Court deleted.',
        ]);
    }
}
