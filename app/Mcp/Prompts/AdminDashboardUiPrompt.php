<?php

declare(strict_types=1);

namespace App\Mcp\Prompts;

use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Prompt;
use Laravel\Mcp\Server\Prompts\Argument;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Generates the admin/court-manager screens for Android: KPI dashboard, booking worklist with approve/decline actions, court management, schedule overrides (maintenance, open play, private events), and revenue report — wired to the /admin/* endpoints.')]
class AdminDashboardUiPrompt extends Prompt
{
    /**
     * Handle the prompt request.
     */
    public function handle(Request $request): Response
    {
        $framework = (string) $request->get('ui_framework', 'Jetpack Compose');

        $brief = <<<MARKDOWN
        You are a senior Android engineer. Generate the admin module of the LYR Pickleball app in {$framework}, consuming the manager-only /admin/* API. Gate the whole module behind role check (role ∈ {admin, court_manager} from GET /auth/me).

        ## Screens
        1. **Dashboard**: GET /admin/dashboard → KPI cards (pending_bookings, confirmed_bookings, completed_today, today_revenue, month_revenue, active_courts/total_courts). Badge the Bookings tab with pending_bookings. Subscribe to Reverb channel "hhrl-channel" events "update-booking" and "new-notification" to refresh counters live.
        2. **Booking worklist**: GET /admin/bookings with filters (status, payment_status, date, search). Card shows reference_code, customer_name/phone, slots (court_name, date, time), total_amount, has_proof_of_payment → thumbnail from proof_of_payment_url. Actions per state:
           - pending → "Approve" (POST /admin/bookings/{ref}/status {status:"confirmed"}) and "Decline" ({status:"cancelled", admin_notes}).
           - confirmed → "Mark Completed" ({status:"completed"}) and "Cancel".
           - Show a confirm dialog for declines requiring admin_notes.
        3. **Courts**: list from GET /admin/courts; add (POST) and edit (PUT) name, hourly_rate, display_order, surface_type, is_indoor, description; toggle is_active (deactivate rather than delete when bookings exist).
        4. **Schedule overrides**: GET /admin/slot-overrides?date=. Create sheet (POST /admin/slot-overrides): court picker with "All courts" (court_id null), date, start/end time, type (open_play|maintenance|blocked|private_event|unavailable), title, reason; when open_play also fee_per_person and max_participants. Show type-colored banners on the affected grid cells.
        5. **Revenue report**: GET /admin/reports/revenue?from&to with date range picker; simple bar chart (date → revenue) plus total.
        6. **Users** (admin only): GET /admin/users with role filter; create/edit user, change role (admin|court_manager|customer).

        ## Rules
        - Every mutation shows optimistic-free, explicit success/failure using the API envelope message.
        - 403 responses → show "Manager privileges required" and keep the rest of the app usable.
        - Money: PHP 2-decimals with ₱ prefix. Never round client-side beyond display.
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
