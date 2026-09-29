<?php

declare(strict_types=1);

namespace App\Http\Controllers\API\Resources;

use Illuminate\Http\Request;
use App\Models\CarouselSlide;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin CarouselSlide
 */
class CarouselSlideResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'          => $this->id,
            'title'       => $this->title,
            'description' => $this->description,
            'image_url'   => $this->image_url,
            'sort_order'  => $this->sort_order,
            'is_active'   => $this->is_active,
        ];
    }
}
