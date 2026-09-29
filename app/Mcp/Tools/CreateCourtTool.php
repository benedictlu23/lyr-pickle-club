<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Models\Court;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Tool;
use App\Mcp\Concerns\ResolvesUser;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Server\Attributes\Description;
use Illuminate\Contracts\JsonSchema\JsonSchema;

#[Description('Create a new pickleball court with its hourly rate and display settings. Requires an admin or court manager api_token.')]
class CreateCourtTool extends Tool
{
    use ResolvesUser;

    /**
     * Handle the tool request.
     */
    public function handle(Request $request): Response
    {
        $this->resolveManager($request);

        $data = $request->validate([
            'name'          => ['required', 'string', 'max:255', 'unique:pickle_courts,name'],
            'hourly_rate'   => ['required', 'numeric', 'min:0', 'max:100000'],
            'display_order' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'surface_type'  => ['nullable', 'string', 'max:255'],
            'is_indoor'     => ['nullable', 'boolean'],
            'description'   => ['nullable', 'string', 'max:2000'],
        ]);

        $court = Court::create([
            'name'          => $data['name'],
            'hourly_rate'   => $data['hourly_rate'],
            'display_order' => $data['display_order'] ?? 0,
            'surface_type'  => $data['surface_type'] ?? 'Pro Cushion Acrylic',
            'is_indoor'     => $data['is_indoor'] ?? false,
            'description'   => $data['description'] ?? null,
            'is_active'     => true,
        ]);

        return Response::text(json_encode([
            'success' => true,
            'message' => "Court '{$court->name}' created.",
            'court'   => [
                'id'            => $court->id,
                'name'          => $court->name,
                'hourly_rate'   => (float) $court->hourly_rate,
                'display_order' => $court->display_order,
                'surface_type'  => $court->surface_type,
                'is_indoor'     => $court->is_indoor,
                'is_active'     => $court->is_active,
            ],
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
            'api_token'     => $schema->string()->description('Admin or court manager api_token')->required(),
            'name'          => $schema->string()->description('Court display name, e.g. "Court 2 (Championship)"')->max(255)->required(),
            'hourly_rate'   => $schema->number()->description('Hourly rate in PHP')->min(0)->required(),
            'display_order' => $schema->integer()->description('Sort position in the app (lower first)')->min(0)->default(0)->nullable(),
            'surface_type'  => $schema->string()->description('Playing surface description')->max(255)->default('Pro Cushion Acrylic')->nullable(),
            'is_indoor'     => $schema->boolean()->description('Whether the court is indoors')->default(false)->nullable(),
            'description'   => $schema->string()->description('Marketing description shown to customers')->max(2000)->nullable(),
        ];
    }
}
