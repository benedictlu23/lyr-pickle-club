<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use Carbon\Carbon;
use App\Models\Court;
use App\Models\Booking;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Tool;
use App\Mcp\Concerns\ResolvesUser;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Server\Attributes\Description;
use Illuminate\Contracts\JsonSchema\JsonSchema;

#[Description('Get the admin dashboard KPI snapshot: pending bookings awaiting payment approval, confirmed bookings, completions today, active courts, and revenue for today and the current month. Requires an admin or court manager api_token.')]
class GetDashboardStatsTool extends Tool
{
    use ResolvesUser;

    /**
     * Handle the tool request.
     */
    public function handle(Request $request): Response
    {
        $this->resolveManager($request);

        return Response::text(json_encode([
            'success'            => true,
            'pending_bookings'   => Booking::where('status', 'pending')->count(),
            'confirmed_bookings' => Booking::where('status', 'confirmed')->count(),
            'completed_today'    => Booking::where('status', 'completed')->whereDate('created_at', Carbon::today())->count(),
            'active_courts'      => Court::active()->count(),
            'total_courts'       => Court::count(),
            'today_revenue'      => (float) Booking::whereIn('status', ['confirmed', 'completed'])->whereDate('updated_at', Carbon::today())->sum('total_amount'),
            'month_revenue'      => (float) Booking::whereIn('status', ['confirmed', 'completed'])->whereBetween('updated_at', [Carbon::now()->startOfMonth(), Carbon::now()->endOfMonth()])->sum('total_amount'),
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES));
    }

    /**
     * Get the tool's input schema.
     *
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'api_token' => $schema->string()->description('Admin or court manager api_token')->required(),
        ];
    }
}
