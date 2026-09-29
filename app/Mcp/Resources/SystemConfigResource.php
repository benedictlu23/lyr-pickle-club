<?php

declare(strict_types=1);

namespace App\Mcp\Resources;

use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Resource;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Live system configuration for the LYR Pickleball platform: business rules (cancellation window), payment channels, enums used across the API, and broadcast channel names.')]
class SystemConfigResource extends Resource
{
    protected string $uri = 'lyr://config/system';

    protected string $mimeType = 'application/json';

    /**
     * Handle the resource request.
     */
    public function handle(Request $request): Response
    {
        return Response::json([
            'app' => [
                'name'     => config('app.name'),
                'env'      => app()->environment(),
                'url'      => config('app.url'),
                'timezone' => config('app.timezone'),
            ],
            'business_rules' => [
                'cancellation_window_hours' => (int) config('pickleball.cancellation_window_hours', 24),
                'admin_dashboard_url'       => config('custom.hhrl'),
            ],
            'payments' => [
                'methods'        => ['gcash', 'maya', 'bank_transfer', 'cash'],
                'statuses'       => ['unpaid', 'paid', 'refunded'],
                'default_method' => 'gcash',
            ],
            'enums' => [
                'booking_status'      => ['pending', 'confirmed', 'cancelled', 'completed'],
                'user_roles'          => ['admin', 'court_manager', 'customer'],
                'slot_override_types' => ['open_play', 'maintenance', 'blocked', 'private_event', 'unavailable'],
                'pricing_rule_types'  => ['multiplier', 'flat'],
                'days_of_week'        => array_values(\App\Models\OperatingHour::days()),
            ],
            'pricing' => [
                'currency'              => 'PHP',
                'default_hourly_rate'   => 350.00,
                'open_play_default_fee' => 150.00,
            ],
            'realtime' => [
                'driver'             => config('broadcasting.default'),
                'channel'            => 'hhrl-channel',
                'booking_event'      => 'update-booking',
                'notification_event' => 'new-notification',
            ],
        ]);
    }
}
