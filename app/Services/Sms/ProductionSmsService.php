<?php

declare(strict_types=1);

namespace App\Services\Sms;

use Throwable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use App\Contracts\SmsServiceInterface;

class ProductionSmsService implements SmsServiceInterface
{
    protected ?string $apiUrl;

    protected ?string $apiKey;

    protected string $senderId;

    public function __construct()
    {
        $this->apiUrl   = config('services.sms.api_url');
        $this->apiKey   = config('services.sms.api_key');
        $this->senderId = config('services.sms.sender_id', 'LYRPickle');
    }

    public function sendOtp(string $phoneNumber, string $code): bool
    {
        if (empty($this->apiUrl) || empty($this->apiKey)) {
            Log::warning('[SMS SERVICE] Production driver selected but SMS_API_URL or SMS_API_KEY is not configured.');

            return false;
        }

        try {
            $message = "Your LYR Pickleball Club verification code is: {$code}. Valid for 10 minutes. Do not share this code.";

            $response = Http::withHeaders([
                'Authorization' => "Bearer {$this->apiKey}",
                'Accept'        => 'application/json',
            ])->timeout(10)->post($this->apiUrl, [
                'recipient' => $phoneNumber,
                'sender_id' => $this->senderId,
                'message'   => $message,
                'code'      => $code,
            ]);

            if ($response->successful()) {
                Log::info("[SMS SERVICE] OTP sent successfully to {$phoneNumber}");

                return true;
            }

            Log::error("[SMS SERVICE] Failed to send SMS to {$phoneNumber}: ".$response->body());

            return false;
        } catch (Throwable $e) {
            Log::error("[SMS SERVICE] Exception sending SMS to {$phoneNumber}: ".$e->getMessage());

            return false;
        }
    }
}
