<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Models\User;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Illuminate\Support\Str;
use Laravel\Mcp\Server\Tool;
use App\Models\OtpVerification;
use Illuminate\Support\Facades\Hash;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Server\Attributes\Description;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use App\Http\Controllers\API\Resources\UserResource;

#[Description('Verify a 6-digit phone OTP and either log the existing customer in or register a new account. Returns the user profile and a Bearer api_token to authenticate subsequent tool calls and REST API requests.')]
class VerifyOtpTool extends Tool
{
    /**
     * Handle the tool request.
     */
    public function handle(Request $request): Response
    {
        $data = $request->validate([
            'phone_number' => ['required', 'string'],
            'otp_code'     => ['required', 'digits:6'],
            'name'         => ['nullable', 'string', 'max:255'],
        ]);

        $phone = $this->normalizePhone($data['phone_number']);

        if (! OtpVerification::verify($phone, $data['otp_code'])) {
            return Response::error('The verification code is invalid or has expired.');
        }

        $user = User::where('phone_number', $phone)->first();

        if ($user === null) {
            $user = User::create([
                'name'              => $data['name'] ?? 'Pickleball Player',
                'phone_number'      => $phone,
                'role'              => 'customer',
                'phone_verified_at' => now(),
                'password'          => Hash::make(Str::random(32)),
            ]);
        } elseif (! $user->hasVerifiedPhone()) {
            $user->update(['phone_verified_at' => now()]);
        }

        $rawToken = Str::random(60);

        $user->forceFill(['api_token' => hash('sha256', $rawToken)])->save();

        return Response::text(json_encode([
            'success'    => true,
            'message'    => 'Phone verified. Store this api_token securely; it is shown only once.',
            'user'       => (new UserResource($user))->resolve(),
            'token_type' => 'Bearer',
            'api_token'  => $rawToken,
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
                ->description('The phone number the OTP was sent to')
                ->min(10)
                ->max(20)
                ->required(),
            'otp_code' => $schema->string()
                ->description('The 6-digit verification code')
                ->pattern('^[0-9]{6}$')
                ->required(),
            'name' => $schema->string()
                ->description('Display name used when registering a brand-new customer')
                ->max(255)
                ->nullable(),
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
