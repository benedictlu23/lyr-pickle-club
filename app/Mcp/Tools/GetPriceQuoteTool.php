<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use Carbon\Carbon;
use App\Models\Court;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Tool;
use App\Services\BookingService;
use Illuminate\JsonSchema\Types\Type;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Server\Attributes\Description;
use Illuminate\Contracts\JsonSchema\JsonSchema;

#[Description('Calculate a price quote for one or more court slots before booking. Returns per-slot pricing with base rate, peak rule applied, adjustment, and the grand total. Use it to show customers a cost breakdown before checkout.')]
class GetPriceQuoteTool extends Tool
{
    /**
     * Handle the tool request.
     */
    public function handle(Request $request): Response
    {
        $data = $request->validate([
            'slots'              => ['required', 'array', 'min:1', 'max:20'],
            'slots.*.court_id'   => ['required', 'integer'],
            'slots.*.date'       => ['required', 'date_format:Y-m-d'],
            'slots.*.start_time' => ['required', 'date_format:H:i'],
            'slots.*.end_time'   => ['required', 'date_format:H:i'],
        ]);

        $service = app(BookingService::class);

        $lines    = [];
        $subtotal = 0.0;
        $total    = 0.0;

        foreach ($data['slots'] as $slot) {
            $courtId = (int) $slot['court_id'];
            $court   = Court::find($courtId);

            if ($court === null || ! $court->is_active) {
                throw ValidationException::withMessages([
                    'slots' => "Court {$courtId} does not exist or is inactive.",
                ]);
            }

            $quote = $service->calculateSlotPrice(
                $court,
                Carbon::parse($slot['date']),
                ((string) $slot['start_time']).':00',
                ((string) $slot['end_time']).':00',
            );

            $subtotal += $quote['base_rate'];
            $total += $quote['price'];

            $lines[] = [
                'court_id'   => $court->id,
                'court_name' => $court->name,
                'date'       => $slot['date'],
                'start_time' => $slot['start_time'],
                'end_time'   => $slot['end_time'],
                'base_rate'  => $quote['base_rate'],
                'price'      => $quote['price'],
                'is_peak'    => $quote['is_peak'],
                'rule_name'  => $quote['rule_name'],
                'adjustment' => $quote['adjustment'],
            ];
        }

        return Response::text(json_encode([
            'success'  => true,
            'lines'    => $lines,
            'subtotal' => round($subtotal, 2),
            'total'    => round($total, 2),
            'currency' => 'PHP',
            'note'     => 'Prices include active peak/off-peak rules. Discounts or surcharges appear as a negative or positive adjustment per line.',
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
            'slots' => $schema->array()
                ->description('Slot selections to price')
                ->min(1)
                ->max(20)
                ->items($schema->object([
                    'court_id'   => $schema->integer()->description('Court ID from the availability matrix')->required(),
                    'date'       => $schema->string()->description('Slot date (Y-m-d)')->format('date')->required(),
                    'start_time' => $schema->string()->description('Slot start time (H:i)')->required(),
                    'end_time'   => $schema->string()->description('Slot end time (H:i)')->required(),
                ]))
                ->required(),
        ];
    }
}
