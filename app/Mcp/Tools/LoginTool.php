<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Models\User;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Illuminate\Support\Str;
use Laravel\Mcp\Server\Tool;
use Illuminate\Support\Facades\Hash;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Server\Attributes\Description;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use App\Http\Controllers\API\Resources\UserResource;

#[Description('Authenticate with email and password. Returns the user profile (including role) and a Bearer api_token required by all authenticated tools and REST endpoints. Use this for admin and court manager access.')]
class LoginTool extends Tool
{
    /**
     * Handle the tool request.
     */
    public function handle(Request $request): Response
    {
        $data = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $data['email'])->first();

        if ($user === null || ! Hash::check($data['password'], $user->password)) {
            return Response::error('These credentials do not match our records.');
        }

        $rawToken = Str::random(60);

        $user->forceFill(['api_token' => hash('sha256', $rawToken)])->save();

        return Response::text(json_encode([
            'success'    => true,
            'message'    => 'Authenticated as '.$user->name.' ('.$user->role.').',
            'user'       => (new UserResource($user))->resolve(),
            'token_type' => 'Bearer',
            'api_token'  => $rawToken,
            'is_manager' => $user->isManager(),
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
            'email' => $schema->string()
                ->description('Account email address')
                ->format('email')
                ->required(),
            'password' => $schema->string()
                ->description('Account password')
                ->required(),
        ];
    }
}
