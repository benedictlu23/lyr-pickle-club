<?php

declare(strict_types=1);

namespace App\Mcp\Concerns;

use App\Models\User;
use Laravel\Mcp\Request;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Resolves the acting user for MCP tool calls. The MCP client presents the
 * same Bearer token issued by POST /api/auth/login (or the OTP flow), so the
 * mobile app and AI agents share one identity chain.
 */
trait ResolvesUser
{
    /**
     * @throws AuthenticationException when no valid token is presented
     */
    protected function resolveUser(Request $request): User
    {
        $token = (string) config('mcp_lyr.dev_token', '');

        $bearer = $request->get('api_token');

        $raw = is_string($bearer) && $bearer !== '' ? $bearer : $token;

        if ($raw === '') {
            throw new AuthenticationException('Missing api_token argument.');
        }

        $user = User::where('api_token', hash('sha256', $raw))->first();

        if ($user === null) {
            throw new AuthenticationException('Invalid or expired api_token.');
        }

        return $user;
    }

    /**
     * @throws AuthenticationException when unauthenticated
     * @throws AuthorizationException when the user is not admin/manager level
     */
    protected function resolveManager(Request $request): User
    {
        $user = $this->resolveUser($request);

        if (! $user->isManager()) {
            throw new AuthorizationException('This action requires admin or court manager privileges.');
        }

        return $user;
    }
}
