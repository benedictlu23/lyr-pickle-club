<?php

declare(strict_types=1);

namespace App\Http\Controllers\API\Admin;

use App\Models\SlotOverride;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use App\Http\Controllers\API\Resources\SlotOverrideResource;

/**
 * Admin CRUD for slot overrides: open play sessions, maintenance windows,
 * court blocks, and private events.
 */
class SlotOverrideController extends Controller
{
    /**
     * GET /api/admin/slot-overrides?date=...
     */
    public function index(Request $request): JsonResponse
    {
        $overrides = SlotOverride::with('court')
            ->when($request->filled('date'), static fn ($query) => $query->where('date', $request->string('date')))
            ->when($request->filled('type'), static fn ($query) => $query->where('type', $request->string('type')))
            ->orderBy('date')
            ->orderBy('start_time')
            ->paginate(min((int) $request->query('per_page', '50'), 200));

        return response()->json([
            'success' => true,
            'data'    => SlotOverrideResource::collection($overrides->items()),
            'meta'    => [
                'current_page' => $overrides->currentPage(),
                'last_page'    => $overrides->lastPage(),
                'per_page'     => $overrides->perPage(),
                'total'        => $overrides->total(),
            ],
        ]);
    }

    /**
     * POST /api/admin/slot-overrides
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'court_id'         => ['nullable', 'integer', 'exists:pickle_courts,id'],
            'date'             => ['required', 'date_format:Y-m-d'],
            'start_time'       => ['required', 'date_format:H:i'],
            'end_time'         => ['required', 'date_format:H:i'],
            'type'             => ['required', 'string', Rule::in(['open_play', 'maintenance', 'blocked', 'private_event', 'unavailable'])],
            'title'            => ['nullable', 'string', 'max:255'],
            'reason'           => ['nullable', 'string', 'max:2000'],
            'fee_per_person'   => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'max_participants' => ['nullable', 'integer', 'min:1', 'max:500'],
        ]);

        $override = SlotOverride::create([
            ...$data,
            'start_time' => $data['start_time'].':00',
            'end_time'   => $data['end_time'].':00',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Slot override created.',
            'data'    => new SlotOverrideResource($override),
        ], 201);
    }

    /**
     * GET /api/admin/slot-overrides/{slotOverride}
     */
    public function show(SlotOverride $slotOverride): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data'    => new SlotOverrideResource($slotOverride->load('court')),
        ]);
    }

    /**
     * PUT/PATCH /api/admin/slot-overrides/{slotOverride}
     */
    public function update(Request $request, SlotOverride $slotOverride): JsonResponse
    {
        $data = $request->validate([
            'court_id'         => ['nullable', 'integer', 'exists:pickle_courts,id'],
            'date'             => ['sometimes', 'date_format:Y-m-d'],
            'start_time'       => ['sometimes', 'date_format:H:i'],
            'end_time'         => ['sometimes', 'date_format:H:i'],
            'type'             => ['sometimes', 'string', Rule::in(['open_play', 'maintenance', 'blocked', 'private_event', 'unavailable'])],
            'title'            => ['nullable', 'string', 'max:255'],
            'reason'           => ['nullable', 'string', 'max:2000'],
            'fee_per_person'   => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'max_participants' => ['nullable', 'integer', 'min:1', 'max:500'],
        ]);

        if (isset($data['start_time'])) {
            $data['start_time'] .= ':00';
        }

        if (isset($data['end_time'])) {
            $data['end_time'] .= ':00';
        }

        $slotOverride->update($data);

        return response()->json([
            'success' => true,
            'message' => 'Slot override updated.',
            'data'    => new SlotOverrideResource($slotOverride),
        ]);
    }

    /**
     * DELETE /api/admin/slot-overrides/{slotOverride}
     */
    public function destroy(SlotOverride $slotOverride): JsonResponse
    {
        $slotOverride->delete();

        return response()->json([
            'success' => true,
            'message' => 'Slot override deleted.',
        ]);
    }
}
