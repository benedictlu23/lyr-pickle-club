<?php

declare(strict_types=1);

namespace App\Http\Controllers\API\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin User
 */
class UserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'                 => $this->id,
            'name'               => $this->name,            'email' => $this->when($this->email !== null, $this->email),
            'phone_number'       => $this->phone_number,
            'role'               => $this->role,
            'avatar_url'         => $this->avatar_url,
            'is_manager'         => $this->isManager(),
            'has_verified_phone' => $this->hasVerifiedPhone(),
            'created_at'         => $this->created_at?->toIso8601String(),
        ];
    }
}
