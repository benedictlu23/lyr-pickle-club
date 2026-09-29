<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Token authentication for the mobile API. Accepts either a plain API token
 * (Bearer token stored in the users.api_token column) or a Sanctum personal
 * access token. Optionally restricts the endpoint to admin-level users by
 * appending ":admin" to the middleware declaration.
 */
class ApiTokenAuth
{
    public function handle(Request $request, Closure $next, ?string $role = null): Response
    {
        $user = $this->resolveUser($request);

        if (! $user instanceof User) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated. Provide a valid API token.',
            ], 401);
        }

        if ($role === 'admin' && ! $user->isManager()) {
            return response()->json([
                'success' => false,
                'message' => 'Forbidden. Administrator privileges required.',
            ], 403);
        }

        Auth::setUser($user);

        return $next($request);
    }

    private function resolveUser(Request $request): ?User
    {
        $token = $request->bearerToken();

        if ($token === null || $token === '') {
            return null;
        }

        // Plain token lookup against the hashed api_token column.
        return User::where('api_token', hash('sha256', $token))->first();
    }
}
