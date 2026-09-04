<?php

declare(strict_types=1);

namespace App\Services\Sms;

use App\Contracts\SmsServiceInterface;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;

class LocalSmsService implements SmsServiceInterface
{
    public function sendOtp(string $phoneNumber, string $code): bool
    {
        $message = "[SMS SERVICE - LOCAL DRIVER] OTP verification code for {$phoneNumber}: {$code}";
        
        Log::info($message);

        // Flash to session for debug visibility in local environment
        if (app()->environment('local', 'testing')) {
            Session::flash('debug_otp', [
                'phone' => $phoneNumber,
                'code'  => $code,
                'time'  => now()->toTimeString(),
            ]);
        }

        return true;
    }
}
