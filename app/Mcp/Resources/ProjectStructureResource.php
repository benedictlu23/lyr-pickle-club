<?php

declare(strict_types=1);

namespace App\Mcp\Resources;

use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Resource;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Read-only map of the Laravel backend project structure: where models, controllers, services, MCP primitives, routes, and configuration live, with the responsibilities of each layer.')]
class ProjectStructureResource extends Resource
{
    protected string $uri = 'lyr://project/structure';

    protected string $mimeType = 'application/json';

    /**
     * Handle the resource request.
     */
    public function handle(Request $request): Response
    {
        return Response::json([
            'stack' => [
                'framework' => 'Laravel (PHP 8.2+) with strict_types',
                'frontend'  => 'Livewire Volt + TallStackUI (admin web)',
                'realtime'  => 'Laravel Reverb (broadcasting)',
                'auth'      => 'Fortify (web) + phone OTP / bearer tokens (API)',
            ],
            'directories' => [
                'app/Models'                         => 'Eloquent models: Booking, BookingSlot, Court, OperatingHour, PricingRule, SlotOverride, CarouselSlide, OtpVerification, User',
                'app/Services'                       => 'Business logic; BookingService is the single source for pricing, availability matrix, and booking lifecycle',
                'app/Http/Controllers/API'           => 'Stateless REST controllers for the Android client (AuthController, CustomerBookingController, Admin/*)',
                'app/Http/Controllers/API/Resources' => 'JSON API Resources (response transformers) for every entity',
                'app/Http/Middleware'                => 'ApiTokenAuth: Bearer token middleware with optional :admin parameter',
                'app/Mcp/Tools'                      => 'MCP tools exposing business actions to AI agents',
                'app/Mcp/Resources'                  => 'MCP resources exposing read-only state',
                'app/Mcp/Prompts'                    => 'MCP prompts guiding Android app code generation',
                'routes/api.php'                     => 'REST endpoint declarations (/api/...)',
                'routes/ai.php'                      => 'MCP server registration (Mcp::web / Mcp::local)',
                'config/pickleball.php'              => 'Business rule config (cancellation window)',
                'config/custom.php'                  => 'Venue-specific config (admin dashboard URL)',
                'database/migrations'                => 'Schema: pickle_courts, pickle_operating_hours, pickle_pricing_rules, pickle_slot_overrides, pickle_bookings, pickle_booking_slots, carousel_slides, otp_verifications',
            ],
            'key_services' => [
                'BookingService'      => 'getMatrixSchedule(date), calculateSlotPrice(court, date, start, end), createBooking(customer, slots) atomic, updateBookingStatus(booking, status), findBooking(query)',
                'SmsServiceInterface' => 'sendOtp(phone, code); drivers: LocalSmsService, ProductionSmsService, VonageSmsService',
            ],
            'conventions' => [
                'Every API response wraps payload as { success: bool, message?: string, data: ... , meta?: pagination }',
                'Controllers validate via $request->validate([...]) and return response()->json()',
                'All PHP files declare(strict_types=1) and follow Pint laravel preset',
                'Times are H:i or H:i:s strings; dates are Y-m-d strings',
            ],
        ]);
    }
}
