<?php

declare(strict_types=1);

namespace App\Mcp\Prompts;

use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Prompt;
use Laravel\Mcp\Server\Prompts\Argument;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Generates the auth/onboarding screens for Android: phone OTP entry with countdown, verification code input, optional name registration for new customers, and role-aware routing after login.')]
class OnboardWorkflowPrompt extends Prompt
{
    /**
     * Handle the prompt request.
     */
    public function handle(Request $request): Response
    {
        $framework = (string) $request->get('ui_framework', 'Jetpack Compose');

        $brief = <<<MARKDOWN
        You are an Android engineer. Generate the onboarding/auth module in {$framework}.

        ## Flow (server-authoritative)
        1. **Phone entry**: validate format locally (PH mobile: 09XXXXXXXXX or +63XXXXXXXXXX) → POST /auth/phone/otp/request {phone_number}. Handle the 422 rate-limit response ("Please wait a minute...") with a disabled resend button + 60s countdown.
        2. **OTP verification**: 6-box code input (digits only) → POST /auth/phone/otp/verify {phone_number, otp_code, name?}. The "name" field is sent only when the server response indicates a new account was created — retry pattern: first submit without name; if the API response/data shows a fresh registration, offer a profile completion screen afterwards.
        3. **Email login (staff)**: alternate tab with email + password → POST /auth/login. After success, route by role: admin/court_manager → admin dashboard, customer → home.
        4. **Token storage**: persist access_token from the response envelope in EncryptedSharedPreferences; attach as Bearer on every request; on 401 anywhere, wipe and return to phone entry.
        5. **Profile**: GET /auth/me drives the profile screen (avatar_url fallback to ui-avatars.com, name, phone, verified badge from has_verified_phone); logout button → POST /auth/logout.

        ## UX requirements
        - Auto-advance and paste support in the OTP boxes; error shake on 422 invalid code ("The verification code is invalid or has expired.").
        - Never log or persist the OTP beyond the request.
        MARKDOWN;

        return Response::text($brief);
    }

    /**
     * Get the prompt's arguments.
     *
     * @return array<int, Argument>
     */
    public function arguments(): array
    {
        return [
            new Argument(
                name: 'ui_framework',
                description: 'UI toolkit to target: Jetpack Compose (default) or XML Views',
                required: false,
            ),
        ];
    }
}
