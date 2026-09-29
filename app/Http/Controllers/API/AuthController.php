<?php

declare(strict_types=1);

namespace App\Http\Controllers\API;

use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use App\Models\OtpVerification;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Hash;
use App\Contracts\SmsServiceInterface;
use Illuminate\Validation\ValidationException;
use App\Http\Controllers\API\Resources\UserResource;

/**
 * Phone OTP + email/password authentication for the Android client.
 */
class AuthController extends Controller
{
    /**
     * POST /api/auth/phone/otp/request
     */
    public function requestOtp(Request $request, SmsServiceInterface $sms): JsonResponse
    {
        $data = $request->validate([
            'phone_number' => ['required', 'string', 'min:10', 'max:20', 'regex:/^[+0-9 ()-]+$/'],
        ]);

        $phone = $this->normalizePhone($data['phone_number']);

        if (OtpVerification::isRateLimited($phone)) {
            throw ValidationException::withMessages([
                'phone_number' => 'Please wait a minute before requesting another code.',
            ]);
        }

        $otp = OtpVerification::generateFor($phone);

        $sent = $sms->sendOtp($phone, $otp->otp_code);

        return response()->json([
            'success' => true,
            'message' => $sent
                ? 'Verification code sent via SMS.'
                : 'Verification code generated but the SMS gateway is unavailable.',
            'data' => [
                'phone_number'       => $phone,
                'expires_in_minutes' => 10,
                // Never expose the code in production; kept for local driver debugging.
                'debug_code' => app()->isLocal() ? $otp->otp_code : null,
            ],
        ]);
    }

    /**
     * POST /api/auth/phone/otp/verify
     */
    public function verifyOtp(Request $request): JsonResponse
    {
        $data = $request->validate([
            'phone_number' => ['required', 'string'],
            'otp_code'     => ['required', 'digits:6'],
            'name'         => ['nullable', 'string', 'max:255'],
        ]);

        $phone = $this->normalizePhone($data['phone_number']);

        if (! OtpVerification::verify($phone, $data['otp_code'])) {
            throw ValidationException::withMessages([
                'otp_code' => 'The verification code is invalid or has expired.',
            ]);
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

        return response()->json([
            'success' => true,
            'message' => 'Phone number verified.',
            'data'    => $this->tokenPayload($user),
        ]);
    }

    /**
     * POST /api/auth/login
     */
    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email'    => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $credentials['email'])->first();

        if ($user === null || ! Hash::check($credentials['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => 'These credentials do not match our records.',
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Authenticated.',
            'data'    => $this->tokenPayload($user),
        ]);
    }

    /**
     * GET /api/auth/me
     */
    public function me(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return response()->json([
            'success' => true,
            'data'    => new UserResource($user),
        ]);
    }

    /**
     * POST /api/auth/logout — revoke the current token.
     */
    public function logout(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        // Clear the hashed api_token; Sanctum is not used by this API.
        $user->forceFill(['api_token' => null])->save();

        return response()->json([
            'success' => true,
            'message' => 'Logged out.',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function tokenPayload(User $user): array
    {
        // Raw token is shown to the client only once, at issuance;
        // only its SHA-256 hash is persisted.
        $rawToken = Str::random(60);

        $user->forceFill(['api_token' => hash('sha256', $rawToken)])->save();

        return [
            'user'         => new UserResource($user),
            'token_type'   => 'Bearer',
            'access_token' => $rawToken,
            'expires_in'   => null,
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
