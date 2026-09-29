<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use App\Models\SlotOverride;
use Laravel\Mcp\Server\Tool;
use App\Mcp\Concerns\ResolvesUser;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Server\Attributes\Description;
use Illuminate\Contracts\JsonSchema\JsonSchema;

#[Description('Create a slot override for the booking grid: block courts, schedule maintenance or a private event, or open an open-play session with per-person pricing. Pass a null court_id to apply to ALL courts for that window. Requires an admin or court manager api_token.')]
class CreateSlotOverrideTool extends Tool
{
    use ResolvesUser;

    /**
     * Handle the tool request.
     */
    public function handle(Request $request): Response
    {
        $this->resolveManager($request);

        $data = $request->validate([
            'court_id'         => ['nullable', 'integer', 'exists:pickle_courts,id'],
            'date'             => ['required', 'date_format:Y-m-d'],
            'start_time'       => ['required', 'date_format:H:i'],
            'end_time'         => ['required', 'date_format:H:i'],
            'type'             => ['required', 'string', 'in:open_play,maintenance,blocked,private_event,unavailable'],
            'title'            => ['nullable', 'string', 'max:255'],
            'reason'           => ['nullable', 'string', 'max:2000'],
            'fee_per_person'   => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'max_participants' => ['nullable', 'integer', 'min:1', 'max:500'],
        ]);

        $override = SlotOverride::create([
            ...collect($data)->except('start_time', 'end_time')->all(),
            'start_time' => $data['start_time'].':00',
            'end_time'   => $data['end_time'].':00',
        ]);

        return Response::text(json_encode([
            'success' => true,
            'message' => sprintf(
                '%s override created for %s %s-%s%s.',
                str_replace('_', ' ', $override->type),
                $override->date->format('Y-m-d'),
                $data['start_time'],
                $data['end_time'],
                $override->court_id === null ? ' (all courts)' : '',
            ),
            'override_id' => $override->id,
            'court_id'    => $override->court_id,
            'date'        => $override->date->format('Y-m-d'),
            'start_time'  => $data['start_time'],
            'end_time'    => $data['end_time'],
            'type'        => $override->type,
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
            'api_token'  => $schema->string()->description('Admin or court manager api_token')->required(),
            'court_id'   => $schema->integer()->description('Court to override; omit or null to apply to all courts')->nullable(),
            'date'       => $schema->string()->description('Override date (Y-m-d)')->format('date')->required(),
            'start_time' => $schema->string()->description('Override start time (H:i)')->required(),
            'end_time'   => $schema->string()->description('Override end time (H:i); 00:00 means midnight')->required(),
            'type'       => $schema->string()
                ->description('Override kind: open_play (public session with fee), maintenance, blocked, private_event, unavailable')
                ->enum(['open_play', 'maintenance', 'blocked', 'private_event', 'unavailable'])
                ->required(),
            'title'            => $schema->string()->description('Display title, e.g. "Thursday Night Open Play"')->max(255)->nullable(),
            'reason'           => $schema->string()->description('Reason shown to customers in the grid')->max(2000)->nullable(),
            'fee_per_person'   => $schema->number()->description('Open-play admission fee in PHP (open_play only)')->min(0)->nullable(),
            'max_participants' => $schema->integer()->description('Open-play capacity')->min(1)->max(500)->nullable(),
        ];
    }
}
