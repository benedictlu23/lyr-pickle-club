<?php

declare(strict_types=1);

namespace App\Http\Controllers\API\Resources;

use Illuminate\Http\Request;
use App\Models\OperatingHour;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin OperatingHour
 */
class OperatingHourResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'           => $this->id,
            'day_of_week'  => $this->day_of_week,
            'opening_time' => mb_substr((string) $this->opening_time, 0, 5),
            'closing_time' => mb_substr((string) $this->closing_time, 0, 5),
            'is_closed'    => $this->is_closed,
        ];
    }
}
