<?php

declare(strict_types=1);

namespace App\Mcp\Prompts;

use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Prompt;
use Laravel\Mcp\Server\Prompts\Argument;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Generates the customer booking flow UI for Android: home with carousel, date picker, availability grid with cell states, slot selection cart, price quote, guest checkout, and proof-of-payment upload — matching the backend availability matrix and booking endpoints exactly.')]
class BookingFlowUiPrompt extends Prompt
{
    /**
     * Handle the prompt request.
     */
    public function handle(Request $request): Response
    {
        $framework = (string) $request->get('ui_framework', 'Jetpack Compose');

        $brief = <<<MARKDOWN
        You are a senior Android UI engineer. Generate the customer booking flow screens in {$framework} for the LYR Pickleball Club app.

        ## Screens to generate
        1. **Home**: active carousel from GET /carousel (horizontal pager, image_url, auto-advance 5s), courts list from GET /courts (name, hourly_rate as "₱350.00/hr", is_indoor badge, surface_type).
        2. **Date & Availability**: date chip row (today + 13 days) → GET /availability?date=... Render the matrix:
           - Grid: sticky leading time column (time_label), one column per court (courts[] order matters).
           - Cell states → styles: available (clickable, shows price, lime accent), booked (slate fill, lock, disabled), pending (amber fill "Awaiting Payment"), blocked (dim + reason on long-press), open_play (orange, title + fee_per_person + "Join" CTA — it is not a slot booking).
           - Selection: multi-select across courts/dates, max 20 slots, sticky bottom bar with count + running total (use GetPriceQuote semantics: sum of per-slot prices with peak adjustments).
        3. **Checkout**: form (customer_name, customer_email, customer_phone, payment_method segmented control: gcash|maya|bank_transfer|cash, notes optional) → POST /bookings with slots[] = {court_id, date, start_time "HH:mm", end_time "HH:mm"}. Show returned reference_code (LYR-XXXXXX) prominently with copy button.
        4. **Payment proof**: upload screen → POST /bookings/{referenceCode}/proof-of-payment multipart field "proof" (jpg/png/webp ≤ 5MB). After upload show "Awaiting confirmation" state from GET /bookings/{referenceCode}/receipt.
        5. **My Bookings**: GET /customer/bookings (paginated, status filter chips). Each card: reference_code (monospace), first slot summary, total_amount, status chip, actions: View receipt, Upload proof (when unpaid + pending), Cancel (only when can_be_cancelled === true from the API — never compute this client-side).

        ## Design system (from lyr://design/ui-guidelines)
        - Primary lime #84CC16, surfaces slate-50, headers slate-900, CTA orange-600.
        - Status chips: pending amber / confirmed green / cancelled red / completed slate.
        - Times: API gives H:i — display as "g:i A". Amounts: "₱" + 2 decimals.

        ## Rules
        - All state from the API envelope; never infer availability locally — always refetch on date change.
        - Validation errors: 422 response has {message, errors:{field:[...]}} — bind errors to inputs.
        - Offline: cache last availability per date; show "updated X ago" banner.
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
