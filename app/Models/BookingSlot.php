<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

/**
 * @property int $id
 * @property int $booking_id
 * @property int $court_id
 * @property \Carbon\Carbon $date
 * @property string $start_time
 * @property string $end_time
 * @property string $slot_type
 * @property string $price
 * @property Court $court
 * @property Booking $booking
 */
class BookingSlot extends Model
{
    use HasFactory;

    protected $table = 'pickle_booking_slots';

    protected $fillable = [
        'booking_id',
        'court_id',
        'date',
        'start_time',
        'end_time',
        'slot_type', // 'regular', 'open_play', 'blocked'
        'price',
    ];

    protected $casts = [
        'date'  => 'date:Y-m-d',
        'price' => 'decimal:2',
    ];

    /**
     * @return BelongsTo<Booking, $this>
     */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    /**
     * @return BelongsTo<Court, $this>
     */
    public function court(): BelongsTo
    {
        return $this->belongsTo(Court::class);
    }

    public function getFormattedTimeAttribute(): string
    {
        $start = mb_substr($this->start_time, 0, 5);
        $end   = mb_substr($this->end_time, 0, 5);

        return "{$start} - {$end}";
    }
}
