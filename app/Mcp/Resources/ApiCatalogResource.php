<?php

declare(strict_types=1);

namespace App\Mcp\Resources;

use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Resource;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Complete catalog of REST API endpoints for the Android app: method, path, auth requirement, request payload, and response shape for every route in routes/api.php.')]
class ApiCatalogResource extends Resource
{
    protected string $uri = 'lyr://api/catalog';

    protected string $mimeType = 'application/json';

    /**
     * Handle the resource request.
     */
    public function handle(Request $request): Response
    {
        return Response::json([
            'base_url'          => config('app.url').'/api',
            'auth_scheme'       => 'Authorization: Bearer <access_token> (plain token; stored hashed server-side)',
            'response_envelope' => [
                'success' => 'boolean',
                'message' => 'string (on errors and mutations)',
                'data'    => 'object|array (payload)',
                'meta'    => 'object (pagination when applicable: current_page, last_page, per_page, total)',
            ],
            'endpoints' => [
                ['method' => 'POST', 'path' => '/auth/phone/otp/request', 'auth' => 'public', 'body' => ['phone_number' => 'string'], 'returns' => 'message + expires_in_minutes'],
                ['method' => 'POST', 'path' => '/auth/phone/otp/verify', 'auth' => 'public', 'body' => ['phone_number' => 'string', 'otp_code' => 'digits:6', 'name' => 'string?'], 'returns' => 'user + access_token'],
                ['method' => 'POST', 'path' => '/auth/login', 'auth' => 'public', 'body' => ['email' => 'string', 'password' => 'string'], 'returns' => 'user + access_token'],
                ['method' => 'GET', 'path' => '/auth/me', 'auth' => 'bearer', 'returns' => 'UserResource'],
                ['method' => 'POST', 'path' => '/auth/logout', 'auth' => 'bearer', 'returns' => 'message'],
                ['method' => 'GET', 'path' => '/courts', 'auth' => 'public', 'returns' => 'CourtResource[] (active, ordered)'],
                ['method' => 'GET', 'path' => '/carousel', 'auth' => 'public', 'returns' => 'CarouselSlideResource[] (active, sorted by sort_order)'],
                ['method' => 'GET', 'path' => '/availability', 'auth' => 'public', 'query' => ['date' => 'Y-m-d'], 'returns' => 'schedule matrix {courts, time_slots, cells, total_available, is_closed}'],
                ['method' => 'GET', 'path' => '/bookings', 'auth' => 'public', 'query' => ['query' => 'reference code or phone'], 'returns' => 'BookingResource'],
                ['method' => 'POST', 'path' => '/bookings', 'auth' => 'optional bearer', 'body' => ['customer_name' => 'string', 'customer_email' => 'email', 'customer_phone' => 'string', 'payment_method' => 'enum?', 'notes' => 'string?', 'slots' => 'array<{court_id, date, start_time, end_time}>'], 'returns' => 'BookingResource (201)'],
                ['method' => 'GET', 'path' => '/bookings/{referenceCode}/receipt', 'auth' => 'public', 'returns' => 'BookingResource'],
                ['method' => 'GET', 'path' => '/bookings/{referenceCode}/proof-of-payment', 'auth' => 'public', 'returns' => 'image file or 404'],
                ['method' => 'POST', 'path' => '/bookings/{referenceCode}/proof-of-payment', 'auth' => 'public', 'body' => 'multipart: proof (image, max 5MB)', 'returns' => 'BookingResource'],
                ['method' => 'POST', 'path' => '/bookings/{referenceCode}/cancel', 'auth' => 'public', 'returns' => 'BookingResource (422 when outside cancellation window)'],
                ['method' => 'GET', 'path' => '/customer/bookings', 'auth' => 'bearer', 'query' => ['status' => 'enum?', 'per_page' => 'int?'], 'returns' => 'BookingResource[] paginated'],
                ['method' => 'GET', 'path' => '/admin/dashboard', 'auth' => 'bearer (admin)', 'returns' => 'KPI snapshot'],
                ['method' => 'GET', 'path' => '/admin/reports/revenue', 'auth' => 'bearer (admin)', 'query' => ['from' => 'Y-m-d?', 'to' => 'Y-m-d?'], 'returns' => 'daily revenue series'],
                ['method' => 'GET', 'path' => '/admin/bookings', 'auth' => 'bearer (admin)', 'query' => ['status', 'payment_status', 'date', 'search', 'per_page', 'page'], 'returns' => 'BookingResource[] paginated'],
                ['method' => 'GET', 'path' => '/admin/bookings/{referenceCode}', 'auth' => 'bearer (admin)', 'returns' => 'BookingResource'],
                ['method' => 'PUT', 'path' => '/admin/bookings/{referenceCode}', 'auth' => 'bearer (admin)', 'body' => ['admin_notes' => 'string?'], 'returns' => 'BookingResource'],
                ['method' => 'POST', 'path' => '/admin/bookings/{referenceCode}/status', 'auth' => 'bearer (admin)', 'body' => ['status' => 'enum', 'admin_notes' => 'string?'], 'returns' => 'BookingResource'],
                ['method' => 'GET|POST|PUT|DELETE', 'path' => '/admin/courts[/{id}]', 'auth' => 'bearer (admin)', 'returns' => 'CourtResource CRUD'],
                ['method' => 'GET|POST|PUT|DELETE', 'path' => '/admin/operating-hours[/{id}]', 'auth' => 'bearer (admin)', 'returns' => 'OperatingHourResource CRUD (POST upserts by day_of_week)'],
                ['method' => 'GET|POST|PUT|DELETE', 'path' => '/admin/pricing-rules[/{id}]', 'auth' => 'bearer (admin)', 'returns' => 'PricingRuleResource CRUD'],
                ['method' => 'GET|POST|PUT|DELETE', 'path' => '/admin/carousel[/{id}]', 'auth' => 'bearer (admin)', 'returns' => 'CarouselSlideResource CRUD (multipart image supported)'],
                ['method' => 'GET|POST|PUT|DELETE', 'path' => '/admin/users[/{id}]', 'auth' => 'bearer (admin)', 'returns' => 'UserResource CRUD'],
                ['method' => 'GET|POST|PUT|DELETE', 'path' => '/admin/slot-overrides[/{id}]', 'auth' => 'bearer (admin)', 'returns' => 'SlotOverrideResource CRUD'],
            ],
        ]);
    }
}
