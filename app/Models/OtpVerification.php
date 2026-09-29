<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class OtpVerification extends Model
{
    use HasFactory;

    protected $table = 'otp_verifications';

    protected $fillable = [
        'phone_number',
        'otp_code',
        'expires_at',
        'is_used',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
        'is_used'    => 'boolean',
    ];

    /**
     * Generate a new 6-digit OTP code for a phone number.
     * Invalidates previous unused OTP codes for the same phone.
     */
    public static function generateFor(string $phoneNumber, int $validMinutes = 10): self
    {
        // Mark previous pending codes for this phone as used/expired
        self::where('phone_number', $phoneNumber)
            ->where('is_used', false)
            ->update(['is_used' => true]);

        // Generate random 6-digit code
        $code = sprintf('%06d', random_int(100000, 999999));

        return self::create([
            'phone_number' => $phoneNumber,
            'otp_code'     => $code,
            'expires_at'   => Carbon::now()->addMinutes($validMinutes),
            'is_used'      => false,
        ]);
    }

    /**
     * Verify an OTP code for a phone number.
     */
    public static function verify(string $phoneNumber, string $code): bool
    {
        $record = self::where('phone_number', $phoneNumber)
            ->where('otp_code', mb_trim($code))
            ->where('is_used', false)
            ->where('expires_at', '>', Carbon::now())
            ->latest()
            ->first();

        if ($record) {
            $record->update(['is_used' => true]);

            return true;
        }

        return false;
    }

    /**
     * Check if phone number is rate-limited from requesting another OTP (e.g. 60 seconds cooldown).
     */
    public static function isRateLimited(string $phoneNumber, int $cooldownSeconds = 60): bool
    {
        $latest = self::where('phone_number', $phoneNumber)->latest()->first();

        if (! $latest) {
            return false;
        }

        return $latest->created_at->addSeconds($cooldownSeconds)->isFuture();
    }
}
