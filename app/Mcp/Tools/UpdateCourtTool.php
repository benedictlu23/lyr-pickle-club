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

#[Description('Update an existing court: rename, change hourly rate, toggle availability, or edit display details. Requires an admin or court manager api_token. Only supplied fields are changed.')]
class UpdateCourtTool extends Tool
{
    use ResolvesUser;

    /**
     * Handle the tool request.
     */
    public function handle(Request $request): Response
    {
        $this->resolveManager($request);

        $data = $request->validate([
            'court_id'      => ['required', 'integer', 'exists:pickle_courts,id'],
            'name'          => ['sometimes', 'string', 'max:255', 'unique:pickle_courts,name'],
            'hourly_rate'   => ['sometimes', 'numeric', 'min:0', 'max:100000'],
            'is_active'     => ['sometimes', 'boolean'],
            'display_order' => ['sometimes', 'integer', 'min:0', 'max:1000'],
            'surface_type'  => ['sometimes', 'string', 'max:255'],
            'is_indoor'     => ['sometimes', 'boolean'],
            'description'   => ['nullable', 'string', 'max:2000'],
        ]);

        $court = Court::findOrFail($data['court_id']);

        $court->update(collect($data)->except('court_id')->all());

        return Response::text(json_encode([
            'success' => true,
            'message' => "Court '{$court->name}' updated.",
            'court'   => [
                'id'            => $court->id,
                'name'          => $court->name,
                'hourly_rate'   => (float) $court->hourly_rate,
                'is_active'     => $court->is_active,
                'display_order' => $court->display_order,
                'surface_type'  => $court->surface_type,
                'is_indoor'     => $court->is_indoor,
                'description'   => $court->description,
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
            'court_id'      => $schema->integer()->description('ID of the court to update')->required(),
            'name'          => $schema->string()->description('New court display name')->max(255)->nullable(),
            'hourly_rate'   => $schema->number()->description('New hourly rate in PHP')->min(0)->nullable(),
            'is_active'     => $schema->boolean()->description('Set false to hide the court from customers without deleting it')->nullable(),
            'display_order' => $schema->integer()->description('Sort position in the app')->min(0)->nullable(),
            'surface_type'  => $schema->string()->description('Playing surface description')->max(255)->nullable(),
            'is_indoor'     => $schema->boolean()->description('Whether the court is indoors')->nullable(),
            'description'   => $schema->string()->description('Marketing description')->max(2000)->nullable(),
        ];
    }
}
