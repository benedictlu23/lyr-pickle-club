<?php

declare(strict_types=1);

namespace App\Contracts;

interface SmsServiceInterface
{
    /**
     * Send an OTP verification code to the given phone number.
     *
     * @param  string  $phoneNumber  Normalized phone number (e.g., +639123456789 or 09123456789)
     * @param  string  $code  6-digit OTP code
     * @return bool True if successfully dispatched/logged, false otherwise
     */
    public function sendOtp(string $phoneNumber, string $code): bool;
}
