<?php

declare(strict_types=1);

namespace App\Http\Controllers\API\Resources;

use App\Models\SlotOverride;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin SlotOverride
 */
class SlotOverrideResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'               => $this->id,
            'court_id'         => $this->court_id,            'court_name' => $this->whenLoaded('court', fn () => $this->court->name),
            'date'             => $this->date->format('Y-m-d'),
            'start_time'       => mb_substr((string) $this->start_time, 0, 5),
            'end_time'         => mb_substr((string) $this->end_time, 0, 5),
            'type'             => $this->type,
            'title'            => $this->title,
            'reason'           => $this->reason,
            'fee_per_person'   => $this->fee_per_person === null ? null : (float) $this->fee_per_person,
            'max_participants' => $this->max_participants,
        ];
    }
}
