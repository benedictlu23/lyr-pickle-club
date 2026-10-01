<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use Throwable;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Http\RedirectResponse;
use Laravel\Socialite\Facades\Socialite;

class SocialAuthController
{
    protected array $allowedProviders = ['google', 'facebook'];

    /**
     * Redirect to the specified OAuth provider.
     */
    public function redirect(string $provider): RedirectResponse
    {
        if (! in_array($provider, $this->allowedProviders, true)) {
            abort(404, "OAuth provider [{$provider}] is not supported.");
        }

        $clientId     = config("services.{$provider}.client_id");
        $clientSecret = config("services.{$provider}.client_secret");

        if (empty($clientId) || empty($clientSecret)) {
            return redirect()->route('login')->with(
                'error',
                ucfirst($provider) . ' login is not configured yet. Please configure ' . mb_strtoupper($provider) . '_CLIENT_ID and ' . mb_strtoupper($provider) . '_CLIENT_SECRET in .env.'
            );
        }

        return Socialite::driver($provider)->redirect();
    }

    /**
     * Handle the callback from the OAuth provider.
     */
    public function callback(string $provider): RedirectResponse
    {
        if (! in_array($provider, $this->allowedProviders, true)) {
            abort(404, "OAuth provider [{$provider}] is not supported.");
        }

        try {
            /** @var \Laravel\Socialite\Contracts\User $socialUser */
            $socialUser = Socialite::driver($provider)->user();
        } catch (Throwable $e) {
            Log::error("[OAUTH CALLBACK ERROR] {$provider}: " . $e->getMessage());

            return redirect()->route('login')->with('error', 'Failed to authenticate via ' . ucfirst($provider) . '. Please try again.');
        }

        $socialId = $socialUser->getId();
        $email    = $socialUser->getEmail();
        $name     = $socialUser->getName() ?? $socialUser->getNickname() ?? 'Player';
        $avatarUrl = $provider === 'google' ? $socialUser->getAvatar() : null;

        $idColumn = $provider === 'google' ? 'google_id' : 'facebook_id';

        // 1. Find user by social provider ID
        $user = User::where($idColumn, $socialId)->first();

        // 2. If not found, check by email if available
        if (! $user && ! empty($email)) {
            $user = User::where('email', $email)->first();

            if ($user) {
                // Link account
                $user->update([
                    $idColumn => $socialId,
                ]);
            }
        }

        // 3. If still not found, create new customer user
        if (! $user) {
            // Generate fallback unique email if provider didn't return an email (e.g. some FB scopes)
            $userEmail = ! empty($email) ? $email : "{$provider}_{$socialId}@social.lyrpickle.com";

            $user = User::create([
                'name'              => $name,
                'email'             => $userEmail,
                $idColumn           => $socialId,
                'role'              => 'customer',
                'password'          => Hash::make(Str::random(32)),
                'email_verified_at' => now(),
            ]);
        }

        if ($avatarUrl) {
            $user->update(['google_avatar_url' => $avatarUrl]);
        }

        Auth::login($user, remember: true);

        // If user does not have a registered phone number yet, redirect to register phone
        if (empty($user->phone_number)) {
            return redirect()->route('auth.phone.register')
                ->with('status', 'Please register your mobile phone number to complete your profile and autofill future court bookings.');
        }

        return redirect()->intended(
            $user->isCustomer() ? route('customer.dashboard') : route('dashboard')
        );
    }
}
