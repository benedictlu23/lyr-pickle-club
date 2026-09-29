<?php

declare(strict_types=1);

namespace App\Http\Controllers\API\Resources;

use App\Models\PricingRule;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin PricingRule
 */
class PricingRuleResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'              => $this->id,
            'name'            => $this->name,
            'start_time'      => mb_substr((string) $this->start_time, 0, 5),
            'end_time'        => mb_substr((string) $this->end_time, 0, 5),
            'type'            => $this->type,
            'rate_adjustment' => (float) $this->rate_adjustment,
            'days_of_week'    => $this->days_of_week ?? [],
            'is_active'       => $this->is_active,
        ];
    }
}
