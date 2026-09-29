<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use Carbon\Carbon;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Tool;
use App\Services\BookingService;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Server\Attributes\Description;
use Illuminate\Contracts\JsonSchema\JsonSchema;

#[Description('Fetch the consolidated booking schedule matrix for one date: operating hours, courts, hourly time slots, peak pricing, and cell states (available, booked, pending, blocked, open_play). This is the exact payload the Android booking grid renders.')]
class GetAvailabilityTool extends Tool
{
    /**
     * Handle the tool request.
     */
    public function handle(Request $request): Response
    {
        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
        ]);

        $matrix = app(BookingService::class)->getMatrixSchedule(Carbon::parse($data['date']));

        return Response::text(json_encode([
            'success'        => true,
            'date'           => $matrix['date'],
            'date_formatted' => $matrix['date_formatted'],
            'is_closed'      => $matrix['is_closed'],
            'courts'         => $matrix['courts']->map(static fn ($court): array => [
                'id'          => $court->id,
                'name'        => $court->name,
                'hourly_rate' => (float) $court->hourly_rate,
                'is_indoor'   => $court->is_indoor,
            ])->values()->all(),
            'time_slots'      => $matrix['time_slots'],
            'total_available' => $matrix['total_available'],
            'cells'           => collect($matrix['cells'])->map(static fn (array $row): array => collect($row)->values()->all())->all(),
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
            'date' => $schema->string()
                ->description('Schedule date in Y-m-d format, e.g. 2026-10-01')
                ->format('date')
                ->required(),
        ];
    }
}
