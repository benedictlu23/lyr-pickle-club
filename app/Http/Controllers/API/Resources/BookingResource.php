<?php

declare(strict_types=1);

namespace App\Http\Controllers\API\Resources;

use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Booking
 */
class BookingResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'                    => $this->id,
            'reference_code'        => $this->reference_code,
            'customer_name'         => $this->customer_name,
            'customer_email'        => $this->customer_email,
            'customer_phone'        => $this->customer_phone,
            'user_id'               => $this->user_id,
            'slots'                 => BookingSlotResource::collection($this->whenLoaded('slots')),
            'total_amount'          => (float) $this->total_amount,
            'subtotal_amount'       => (float) $this->subtotal_amount,
            'discount_or_surcharge' => (float) $this->discount_or_surcharge,
            'payment_method'        => $this->payment_method,
            'payment_status'        => $this->payment_status,
            'status'                => $this->status,
            'notes'                 => $this->notes,
            'admin_notes'           => $this->when($request->user()?->isManager() === true, $this->admin_notes),
            'proof_of_payment_url'  => $this->when($this->hasProofOfPayment(), $this->proof_of_payment_url),
            'can_be_cancelled'      => $this->canBeCancelled(),
            'earliest_slot'         => $this->earliestSlotDateTime()?->toIso8601String(),
            'created_at'            => $this->created_at?->toIso8601String(),
            'updated_at'            => $this->updated_at?->toIso8601String(),
        ];
    }
}
