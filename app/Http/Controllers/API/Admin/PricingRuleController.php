<?php

declare(strict_types=1);

namespace App\Http\Controllers\API\Admin;

use App\Models\PricingRule;
use Illuminate\Http\Request;
use App\Models\OperatingHour;
use Illuminate\Validation\Rule;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use App\Http\Controllers\API\Resources\PricingRuleResource;

/**
 * Admin CRUD for peak/off-peak pricing rules.
 */
class PricingRuleController extends Controller
{
    /**
     * GET /api/admin/pricing-rules
     */
    public function index(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data'    => PricingRuleResource::collection(PricingRule::orderBy('name')->get()),
        ]);
    }

    /**
     * POST /api/admin/pricing-rules
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name'            => ['required', 'string', 'max:255'],
            'start_time'      => ['required', 'date_format:H:i'],
            'end_time'        => ['required', 'date_format:H:i'],
            'type'            => ['required', 'string', Rule::in(['multiplier', 'flat'])],
            'rate_adjustment' => ['required', 'numeric', 'min:-1000', 'max:10000'],
            'days_of_week'    => ['required', 'array', 'min:1'], 'days_of_week.*' => ['string', Rule::in(array_keys(OperatingHour::days()))],
            'is_active'       => ['nullable', 'boolean'],
        ]);

        $rule = PricingRule::create([
            ...$data,
            'is_active' => $data['is_active'] ?? true,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Pricing rule created.',
            'data'    => new PricingRuleResource($rule),
        ], 201);
    }

    /**
     * GET /api/admin/pricing-rules/{pricingRule}
     */
    public function show(PricingRule $pricingRule): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data'    => new PricingRuleResource($pricingRule),
        ]);
    }

    /**
     * PUT/PATCH /api/admin/pricing-rules/{pricingRule}
     */
    public function update(Request $request, PricingRule $pricingRule): JsonResponse
    {
        $data = $request->validate([
            'name'            => ['sometimes', 'string', 'max:255'],
            'start_time'      => ['sometimes', 'date_format:H:i'],
            'end_time'        => ['sometimes', 'date_format:H:i'],
            'type'            => ['sometimes', 'string', Rule::in(['multiplier', 'flat'])],
            'rate_adjustment' => ['sometimes', 'numeric', 'min:-1000', 'max:10000'],
            'days_of_week'    => ['sometimes', 'array', 'min:1'], 'days_of_week.*' => ['string', Rule::in(array_keys(OperatingHour::days()))],
            'is_active'       => ['sometimes', 'boolean'],
        ]);

        $pricingRule->update($data);

        return response()->json([
            'success' => true,
            'message' => 'Pricing rule updated.',
            'data'    => new PricingRuleResource($pricingRule),
        ]);
    }

    /**
     * DELETE /api/admin/pricing-rules/{pricingRule}
     */
    public function destroy(PricingRule $pricingRule): JsonResponse
    {
        $pricingRule->delete();

        return response()->json([
            'success' => true,
            'message' => 'Pricing rule deleted.',
        ]);
    }
}
