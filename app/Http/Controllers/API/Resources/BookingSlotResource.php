<?php

declare(strict_types=1);

namespace App\Http\Controllers\API\Resources;

use App\Models\BookingSlot;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin BookingSlot
 */
class BookingSlotResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'             => $this->id,
            'booking_id'     => $this->booking_id,
            'court_id'       => $this->court_id,            'court_name' => $this->whenLoaded('court', fn () => $this->court->name),
            'date'           => $this->date->format('Y-m-d'),
            'start_time'     => mb_substr((string) $this->start_time, 0, 5),
            'end_time'       => mb_substr((string) $this->end_time, 0, 5),
            'formatted_time' => $this->formatted_time,
            'slot_type'      => $this->slot_type,
            'price'          => (float) $this->price,
        ];
    }
}
