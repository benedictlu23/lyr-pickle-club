<?php

declare(strict_types=1);

namespace App\Mcp\Servers;

use Laravel\Mcp\Server;
use App\Mcp\Tools\GetMeTool;
use App\Mcp\Tools\LoginTool;
use App\Mcp\Tools\VerifyOtpTool;
use App\Mcp\Tools\RequestOtpTool;
use App\Mcp\Tools\CreateCourtTool;
use App\Mcp\Tools\FindBookingTool;
use App\Mcp\Tools\UpdateCourtTool;
use App\Mcp\Tools\ListBookingsTool;
use App\Mcp\Tools\CancelBookingTool;
use App\Mcp\Tools\CreateBookingTool;
use App\Mcp\Tools\GetPriceQuoteTool;
use App\Mcp\Tools\GetAvailabilityTool;
use Laravel\Mcp\Server\Attributes\Name;
use App\Mcp\Prompts\BookingFlowUiPrompt;
use App\Mcp\Tools\GetBookingReceiptTool;
use App\Mcp\Tools\GetDashboardStatsTool;
use App\Mcp\Resources\ApiCatalogResource;
use App\Mcp\Tools\CreateSlotOverrideTool;
use App\Mcp\Prompts\OnboardWorkflowPrompt;
use App\Mcp\Resources\DataSchemasResource;
use App\Mcp\Tools\UpdateBookingStatusTool;
use Laravel\Mcp\Server\Attributes\Version;
use App\Mcp\Prompts\AdminDashboardUiPrompt;
use App\Mcp\Resources\SystemConfigResource;
use App\Mcp\Resources\UiGuidelinesResource;
use App\Mcp\Prompts\ApiClientIntegrationPrompt;
use App\Mcp\Resources\ProjectStructureResource;
use App\Mcp\Resources\ScheduleTemplateResource;
use Laravel\Mcp\Server\Attributes\Instructions;
use App\Mcp\Prompts\AndroidAppArchitecturePrompt;
use App\Mcp\Resources\AndroidArchitectureResource;

#[Name('LYR Pickleball Platform')]
#[Version('1.0.0')]
#[Instructions(<<<'MARKDOWN'
    MCP server for the LYR Pickleball Club platform (Laravel backend + Android client).

    ## Typical customer conversation flow
    1. Authenticate: LoginTool (email/password) or RequestOtpTool + VerifyOtpTool (phone). Keep the returned api_token; every authenticated tool needs it.
    2. Browse: GetAvailabilityTool for a date, GetPriceQuoteTool for cost confirmation.
    3. Book: CreateBookingTool, then guide the customer to upload proof of payment; GetBookingReceiptTool to verify.
    4. Manage: FindBookingTool or CancelBookingTool (respect the cancellation window).

    ## Typical admin conversation flow
    - LoginTool with a manager account, then ListBookingsTool to review pending payments, UpdateBookingStatusTool to approve/decline, GetDashboardStatsTool for KPIs, CreateCourtTool / UpdateCourtTool / CreateSlotOverrideTool for court and schedule management.

    ## Reference data (read-only resources)
    - lyr://api/catalog — every REST endpoint for the Android app.
    - lyr://data/schemas — entity fields, types, relations.
    - lyr://config/system — live business rules and enums.
    - lyr://design/ui-guidelines — brand palette and component conventions.
    - lyr://schedule/template — live availability matrix example.
    - lyr://project/structure — backend project layout.
    - lyr://android/architecture — Android app generation guidance.

    Use the prompts (android-architecture, booking-flow-ui, admin-dashboard-ui, api-client-integration, onboard-workflow) to generate the matching Android implementation. Server-enforced rules (cancellation window, slot conflicts, pricing) always win over client logic.
    MARKDOWN)]
class LyrPickleballServer extends Server
{
    /**
     * @var array<int, class-string<Server\Tool>>
     */
    protected array $tools = [
        // Authentication
        LoginTool::class,
        RequestOtpTool::class,
        VerifyOtpTool::class,
        GetMeTool::class,

        // Customer workflow
        GetAvailabilityTool::class,
        GetPriceQuoteTool::class,
        CreateBookingTool::class,
        GetBookingReceiptTool::class,
        FindBookingTool::class,
        CancelBookingTool::class,

        // Admin workflow
        ListBookingsTool::class,
        UpdateBookingStatusTool::class,
        GetDashboardStatsTool::class,
        CreateCourtTool::class,
        UpdateCourtTool::class,
        CreateSlotOverrideTool::class,
    ];

    /**
     * @var array<int, class-string<Server\Resource>>
     */
    protected array $resources = [
        SystemConfigResource::class,
        ProjectStructureResource::class,
        ApiCatalogResource::class,
        DataSchemasResource::class,
        UiGuidelinesResource::class,
        ScheduleTemplateResource::class,
        AndroidArchitectureResource::class,
    ];

    /**
     * @var array<int, class-string<Server\Prompt>>
     */
    protected array $prompts = [
        AndroidAppArchitecturePrompt::class,
        BookingFlowUiPrompt::class,
        AdminDashboardUiPrompt::class,
        ApiClientIntegrationPrompt::class,
        OnboardWorkflowPrompt::class,
    ];
}
