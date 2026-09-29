<?php

declare(strict_types=1);

namespace App\Http\Controllers\API\Resources;

use App\Models\Court;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Court
 */
class CourtResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'            => $this->id,
            'name'          => $this->name,
            'hourly_rate'   => (float) $this->hourly_rate,
            'is_active'     => $this->is_active,
            'display_order' => $this->display_order,
            'surface_type'  => $this->surface_type,
            'is_indoor'     => $this->is_indoor,
            'description'   => $this->description,
        ];
    }
}
