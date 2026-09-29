<?php

declare(strict_types=1);

namespace App\Mcp\Prompts;

use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Prompt;
use Laravel\Mcp\Server\Prompts\Argument;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Generates a complete Android app architecture plan for the LYR Pickleball Club client: module layout, DI, networking, auth flow, realtime, and offline strategy, matched exactly to the Laravel backend workflows.')]
class AndroidAppArchitecturePrompt extends Prompt
{
    /**
     * Handle the prompt request.
     */
    public function handle(Request $request): Response
    {
        $appName = (string) $request->get('app_name', 'LYR Pickleball');
        $minSdk  = (string) $request->get('min_sdk', '26');

        $brief = <<<MARKDOWN
        You are a senior Android architect. Generate the full architecture for the "{$appName}" Android app (minSdk {$minSdk}) that consumes the LYR Pickleball Club Laravel API.

        ## Backend facts (authoritative — do not invent alternatives)
        - REST base: {BASE_URL}/api, JSON envelope { success, message?, data?, meta? }.
        - Auth: phone OTP (POST /auth/phone/otp/request → /auth/phone/otp/verify) or email/password (POST /auth/login). Bearer token in Authorization header. GET /auth/me validates.
        - Booking flow: GET /availability?date=Y-m-d (matrix of courts × hourly slots; cell states available|booked|pending|blocked|open_play) → optional POST /bookings quote via GET /bookings → POST /bookings with slots[] → upload proof (POST /bookings/{ref}/proof-of-payment, multipart field "proof") → admin confirms (status pending→confirmed).
        - Customer can cancel via POST /bookings/{ref}/cancel only inside the cancellation window (default 24h before first slot; server enforces).
        - Admin endpoints under /admin/* require a manager token: dashboard KPIs, booking worklist + status transitions, courts CRUD, operating-hours, pricing-rules, slot-overrides, users, revenue report.
        - Realtime: Laravel Reverb websockets on private channel "hhrl-channel", events "update-booking" and "new-notification".

        ## Deliverables
        1. Module graph (app / core:network / core:designsystem / feature:auth / feature:booking / feature:mybookings / feature:admin) with dependency rules.
        2. Recommended stack (state: ViewModel + StateFlow; DI: Hilt; networking: Retrofit + OkHttp + kotlinx.serialization; paging: Paging 3; realtime: OkHttp WebSocket or scarlet for Reverb) — justify briefly.
        3. Kotlin data classes for every schema in lyr://data/schemas (nullable fields exactly as listed; Y-m-d dates and H:i times as Strings with serializers).
        4. Auth chain: TokenAuthenticator storing the token in EncryptedSharedPreferences, auto-logout on 401, role-based navigation (customer vs admin/manager).
        5. Repository interfaces per feature with Result-wrapped errors mapping the API envelope.
        6. Error model: map 422 validation errors ({message, errors:{field:[...]}}) and 401/403 to UI states.

        Output a step-by-step implementation plan first, then the module graph, then the data classes. Do not write full feature implementations yet.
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
                name: 'app_name',
                description: 'Display name of the Android app being generated',
                required: false,
            ),
            new Argument(
                name: 'min_sdk',
                description: 'Android minimum SDK version (default 26)',
                required: false,
            ),
        ];
    }
}
