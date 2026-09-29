<?php

declare(strict_types=1);

namespace App\Services\Sms;

use Throwable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use App\Contracts\SmsServiceInterface;

class VonageSmsService implements SmsServiceInterface
{
    protected ?string $apiKey;

    protected ?string $apiSecret;

    protected string $senderId;

    public function __construct()
    {
        $this->apiKey    = config('services.vonage.key');
        $this->apiSecret = config('services.vonage.secret');
        $this->senderId  = config('services.vonage.sms_from', 'LYRPickle');
    }

    public function sendOtp(string $phoneNumber, string $code): bool
    {
        if (empty($this->apiKey) || empty($this->apiSecret)) {
            Log::warning('[SMS SERVICE] Vonage driver selected but API keys are not configured.');

            return false;
        }

        try {
            // Ensure phone number is in international E.164 format without leading '+'
            $to = preg_replace('/[^0-9]/', '', $phoneNumber);

            if (str_starts_with($to, '0') && mb_strlen($to) === 11) {
                // Convert Philippine 09XXXXXXXXX to 639XXXXXXXXX
                $to = '63'.mb_substr($to, 1);
            }

            $message = "Your LYR Pickleball Club verification code is: {$code}. Valid for 10 minutes. Do not share this code.";

            $response = Http::asForm()->timeout(10)->post('https://rest.nexmo.com/sms/json', [
                'api_key'    => $this->apiKey,
                'api_secret' => $this->apiSecret,
                'to'         => $to,
                'from'       => $this->senderId,
                'text'       => $message,
            ]);

            if ($response->successful() && isset($response->json()['messages'][0]['status']) && $response->json()['messages'][0]['status'] === '0') {
                Log::info("[SMS SERVICE] OTP sent successfully to {$phoneNumber} via Vonage");

                return true;
            }

            Log::error("[SMS SERVICE] Failed to send SMS to {$phoneNumber} via Vonage: ".$response->body());

            return false;
        } catch (Throwable $e) {
            Log::error("[SMS SERVICE] Exception sending SMS to {$phoneNumber} via Vonage: ".$e->getMessage());

            return false;
        }
    }
}
