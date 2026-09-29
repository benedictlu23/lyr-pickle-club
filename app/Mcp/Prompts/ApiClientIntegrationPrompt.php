<?php

declare(strict_types=1);

namespace App\Mcp\Prompts;

use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Prompt;
use Laravel\Mcp\Server\Prompts\Argument;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Generates the type-safe API integration layer for the Android app: Retrofit service interfaces, DTOs with kotlinx.serialization, envelope + pagination handling, auth interceptor, and error mapping — endpoint-for-endpoint against lyr://api/catalog.')]
class ApiClientIntegrationPrompt extends Prompt
{
    /**
     * Handle the prompt request.
     */
    public function handle(Request $request): Response
    {
        $language = (string) $request->get('language', 'Kotlin');

        $brief = <<<MARKDOWN
        You are an API integration specialist. Generate the networking layer in {$language} for the LYR Pickleball Android app, using the endpoint catalog from lyr://api/catalog and schemas from lyr://data/schemas.

        ## Generate
        1. **DTOs** for every entity (Booking, BookingSlot, Court, OperatingHour, PricingRule, SlotOverride, CarouselSlide, User, ScheduleMatrixCell) with nullable fields exactly as cataloged; kotlinx.serialization with explicit names matching snake_case JSON.
        2. **Envelope generics**: ApiResponse<T>{success, message, data, meta} and Paginated<T>{data, meta{current_page, last_page, per_page, total}}.
        3. **Retrofit service** covering every endpoint in the catalog: auth (OTP request/verify, login, me, logout), public discovery (courts, carousel, availability), customer bookings (find, create, receipt, proof upload multipart, cancel, history), admin (dashboard, revenue, bookings CRUD + status, courts, operating-hours, pricing-rules, carousel, users, slot-overrides).
        4. **Auth**: OkHttp interceptor adding "Authorization: Bearer <token>" from EncryptedSharedPreferences; Authenticator-free 401 handling → clear token + emit LoggedOut event.
        5. **Error mapping**: sealed NetworkError{Validation(errors map), Unauthorized, Forbidden, NotFound, Server, Offline}; parse Laravel 422 {message, errors:{field:[...]}} into field-level errors.
        6. **Repositories** exposing Flow<Result<T>> per feature; availability repository keyed by date with in-memory cache + refetch-on-foreground.

        ## Constraints
        - Times "H:i" / dates "Y-m-d" stay Strings end-to-end; convert to display format only in the UI layer.
        - Never generate client-side booking conflict logic — the server is the sole authority; surface its messages verbatim.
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
                name: 'language',
                description: 'Implementation language: Kotlin (default)',
                required: false,
            ),
        ];
    }
}
