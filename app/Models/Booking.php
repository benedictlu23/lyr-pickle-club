<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\Carbon;
use DateTimeInterface;
use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

/**
 * @property int $id
 * @property string $reference_code
 * @property string $customer_name
 * @property string $customer_email
 * @property string $customer_phone
 * @property string $payment_method
 * @property string $payment_status
 * @property string $status
 * @property string|null $proof_of_payment_path
 * @property string|null $notes
 * @property string|null $admin_notes
 */
class Booking extends Model
{
    use HasFactory;

    protected $table = 'pickle_bookings';

    protected $fillable = [
        'user_id',
        'reference_code',
        'customer_name',
        'customer_email',
        'customer_phone',
        'total_amount',
        'subtotal_amount',
        'discount_or_surcharge',
        'payment_method',
        'proof_of_payment_path',
        'payment_status',
        'status',
        'notes',
        'admin_notes',
    ];

    protected $casts = [
        'total_amount'          => 'decimal:2',
        'subtotal_amount'       => 'decimal:2',
        'discount_or_surcharge' => 'decimal:2',
    ];

    public static function generateReferenceCode(): string
    {
        do {
            $code = 'LYR-'.mb_strtoupper(Str::random(6));
        } while (static::where('reference_code', $code)->exists());

        return $code;
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<BookingSlot, $this>
     */
    public function slots(): HasMany
    {
        return $this->hasMany(BookingSlot::class);
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isConfirmed(): bool
    {
        return $this->status === 'confirmed';
    }

    public function isCancelled(): bool
    {
        return $this->status === 'cancelled';
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', ['pending', 'confirmed']);
    }

    public function getProofOfPaymentUrlAttribute(): ?string
    {
        if (! $this->proof_of_payment_path) {
            return null;
        }

        return asset('storage/'.$this->proof_of_payment_path);
    }

    public function hasProofOfPayment(): bool
    {
        return ! empty($this->proof_of_payment_path);
    }

    /**
     * Get the earliest Carbon date/time among all booked slots.
     */
    public function earliestSlotDateTime(): ?Carbon
    {
        $earliest = null;

        foreach ($this->slots as $slot) {
            $slotDateStr = $slot->date instanceof DateTimeInterface
                ? $slot->date->format('Y-m-d')
                : mb_substr((string) $slot->date, 0, 10);

            $slotDateTime = Carbon::parse($slotDateStr.' '.$slot->start_time);

            if (! $earliest || $slotDateTime->isBefore($earliest)) {
                $earliest = $slotDateTime;
            }
        }

        return $earliest;
    }

    /**
     * Determine if booking can still be cancelled based on facility cancellation window.
     * Must be pending or confirmed, and now() must be prior to (earliest slot - window hours).
     */
    public function canBeCancelled(): bool
    {
        if (! in_array($this->status, ['pending', 'confirmed'], true)) {
            return false;
        }

        $earliest = $this->earliestSlotDateTime();

        if (! $earliest) {
            return true;
        }

        $windowHours          = config('pickleball.cancellation_window_hours', 24);
        $cancellationDeadline = $earliest->copy()->subHours($windowHours);

        return Carbon::now()->isBefore($cancellationDeadline);
    }
}
