<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Tool;
use App\Models\OtpVerification;
use Illuminate\JsonSchema\Types\Type;
use App\Contracts\SmsServiceInterface;
use Laravel\Mcp\Server\Attributes\Description;
use Illuminate\Contracts\JsonSchema\JsonSchema;

#[Description('Request a 6-digit phone verification OTP for a customer. The code is delivered by SMS and is valid for 10 minutes. Rate limited to one request per minute per phone number.')]
class RequestOtpTool extends Tool
{
    /**
     * Handle the tool request.
     */
    public function handle(Request $request): Response
    {
        $data = $request->validate([
            'phone_number' => ['required', 'string', 'min:10', 'max:20', 'regex:/^[+0-9 ()-]+$/'],
        ]);

        $phone = $this->normalizePhone($data['phone_number']);

        if (OtpVerification::isRateLimited($phone)) {
            return Response::error('Rate limited: please wait one minute before requesting another code.');
        }

        $otp = OtpVerification::generateFor($phone);

        $sent = app(SmsServiceInterface::class)->sendOtp($phone, $otp->otp_code);

        return Response::text(json_encode([
            'success'            => true,
            'phone_number'       => $phone,
            'expires_in_minutes' => 10,
            'sms_dispatched'     => $sent,
            'message'            => 'Verification code generated. Ask the customer for the 6-digit code they received.',
            'debug_code'         => app()->isLocal() ? $otp->otp_code : null,
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES));
    }

    /**
     * Get the tool's input schema.
     *
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'phone_number' => $schema->string()
                ->description('Customer phone number, e.g. +639171234567 or 09171234567')
                ->min(10)
                ->max(20)
                ->pattern('^[+0-9 ()-]+$')
                ->required(),
        ];
    }

    private function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/[^0-9]/', '', $phone) ?? '';

        if (str_starts_with($digits, '63')) {
            return '+'.$digits;
        }

        if (str_starts_with($digits, '0')) {
            return '+63'.mb_substr($digits, 1);
        }

        return $phone;
    }
}
