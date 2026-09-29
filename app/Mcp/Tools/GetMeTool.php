<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Tool;
use App\Mcp\Concerns\ResolvesUser;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Server\Attributes\Description;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use App\Http\Controllers\API\Resources\UserResource;

#[Description('Return the profile of the user that owns the provided api_token. Use it to verify a token, check the current role, or detect when re-authentication is required.')]
class GetMeTool extends Tool
{
    use ResolvesUser;

    /**
     * Handle the tool request.
     */
    public function handle(Request $request): Response
    {
        $user = $this->resolveUser($request);

        return Response::text(json_encode([
            'success'       => true,
            'user'          => (new UserResource($user))->resolve(),
            'is_manager'    => $user->isManager(),
            'booking_count' => $user->bookings()->count(),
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
            'api_token' => $schema->string()
                ->description('Bearer api_token obtained from login or OTP verification')
                ->required(),
        ];
    }
}
