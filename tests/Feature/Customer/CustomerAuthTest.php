<?php

declare(strict_types=1);

use App\Contracts\SmsServiceInterface;
use App\Models\OtpVerification;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Livewire\Volt\Volt;

it('renders the login page with social auth and phone auth buttons', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertSee('Continue with Google')
        ->assertSee('Continue with Facebook')
        ->assertSee('Sign in with Phone Number');
});

it('renders the register page with social auth and phone auth buttons', function () {
    $this->get(route('register'))
        ->assertOk()
        ->assertSee('Register with Google')
        ->assertSee('Register with Facebook')
        ->assertSee('Register with Phone Number');
});

it('renders phone login component', function () {
    Volt::test('auth.phone-login')
        ->assertSee('Phone Number Auth')
        ->assertSee('Mobile Phone Number');
});

it('sends OTP code via SMS service and creates verification record', function () {
    $phone = '09171234567';

    Volt::test('auth.phone-login')
        ->set('phone', $phone)
        ->call('requestOtp')
        ->assertSet('step', 2)
        ->assertSee('Enter 6-Digit OTP Code');

    $this->assertDatabaseHas('otp_verifications', [
        'phone_number' => $phone,
        'is_used'      => false,
    ]);
});

it('authenticates or registers a new user with valid OTP', function () {
    $phone = '09189876543';
    $otpRecord = OtpVerification::generateFor($phone);

    Volt::test('auth.phone-login')
        ->set('phone', $phone)
        ->set('name', 'Maria Santos')
        ->set('step', 2)
        ->set('otp', $otpRecord->otp_code)
        ->call('verifyOtp')
        ->assertRedirect(route('customer.dashboard'));

    $this->assertAuthenticated();
    $this->assertDatabaseHas('users', [
        'phone_number' => $phone,
        'name'         => 'Maria Santos',
        'role'         => 'customer',
    ]);
});

it('rejects invalid OTP', function () {
    $phone = '09181112222';
    OtpVerification::generateFor($phone);

    Volt::test('auth.phone-login')
        ->set('phone', $phone)
        ->set('step', 2)
        ->set('otp', '000000')
        ->call('verifyOtp')
        ->assertSee('Invalid or expired verification code');

    $this->assertGuest();
});

it('resets password via SMS OTP', function () {
    $user = User::factory()->create([
        'phone_number' => '09193334444',
        'password'     => Hash::make('OldPassword123!'),
    ]);

    $otpRecord = OtpVerification::generateFor($user->phone_number);

    Volt::test('auth.phone-password-reset')
        ->set('phone', $user->phone_number)
        ->set('step', 2)
        ->set('otp', $otpRecord->otp_code)
        ->set('password', 'NewSecurePassword123!')
        ->set('password_confirmation', 'NewSecurePassword123!')
        ->call('resetPassword')
        ->assertRedirect(route('login'));

    $user->refresh();
    expect(Hash::check('NewSecurePassword123!', $user->password))->toBeTrue();
});

it('handles Google OAuth callback and creates new customer user and redirects to register phone if missing', function () {
    $socialUser = Mockery::mock(SocialiteUser::class);
    $socialUser->shouldReceive('getId')->andReturn('google-unique-id-12345');
    $socialUser->shouldReceive('getEmail')->andReturn('googleplayer@example.com');
    $socialUser->shouldReceive('getName')->andReturn('Google Player');
    $socialUser->shouldReceive('getNickname')->andReturn('GPlayer');
    $socialUser->shouldReceive('getAvatar')->andReturn('https://lh3.googleusercontent.com/google-profile.png');

    $provider = Mockery::mock('Laravel\Socialite\Two\GoogleProvider');
    $provider->shouldReceive('user')->andReturn($socialUser);

    Socialite::shouldReceive('driver')->with('google')->andReturn($provider);

    $response = $this->get(route('auth.social.callback', 'google'));
    $response->assertRedirect(route('auth.phone.register'));

    $this->assertAuthenticated();
    $this->assertDatabaseHas('users', [
        'email'     => 'googleplayer@example.com',
        'google_id' => 'google-unique-id-12345',
        'role'      => 'customer',
        'google_avatar_url' => 'https://lh3.googleusercontent.com/google-profile.png',
    ]);

    expect(User::where('google_id', 'google-unique-id-12345')->firstOrFail()->avatar_url)
        ->toBe('https://lh3.googleusercontent.com/google-profile.png');
});

it('handles Google OAuth callback and redirects to dashboard if phone number is already registered', function () {
    $user = User::factory()->create([
        'email'        => 'existinggoogle@example.com',
        'google_id'    => 'google-unique-id-99999',
        'phone_number' => '09171234567',
        'role'         => 'customer',
    ]);

    $socialUser = Mockery::mock(SocialiteUser::class);
    $socialUser->shouldReceive('getId')->andReturn('google-unique-id-99999');
    $socialUser->shouldReceive('getEmail')->andReturn('existinggoogle@example.com');
    $socialUser->shouldReceive('getName')->andReturn('Existing Google Player');
    $socialUser->shouldReceive('getNickname')->andReturn('EGPlayer');
    $socialUser->shouldReceive('getAvatar')->andReturn('https://lh3.googleusercontent.com/updated-profile.png');

    $provider = Mockery::mock('Laravel\Socialite\Two\GoogleProvider');
    $provider->shouldReceive('user')->andReturn($socialUser);

    Socialite::shouldReceive('driver')->with('google')->andReturn($provider);

    $response = $this->get(route('auth.social.callback', 'google'));
    $response->assertRedirect(route('customer.dashboard'));

    $this->assertAuthenticatedAs($user);
    $user->refresh();
    expect($user->avatar_url)->toBe('https://lh3.googleusercontent.com/updated-profile.png');
});

it('handles Facebook OAuth callback and links existing user by email', function () {
    $user = User::factory()->create([
        'email'        => 'fbplayer@example.com',
        'facebook_id'  => null,
    ]);

    $socialUser = Mockery::mock(SocialiteUser::class);
    $socialUser->shouldReceive('getId')->andReturn('facebook-unique-id-67890');
    $socialUser->shouldReceive('getEmail')->andReturn('fbplayer@example.com');
    $socialUser->shouldReceive('getName')->andReturn('FB Player');
    $socialUser->shouldReceive('getNickname')->andReturn(null);

    $provider = Mockery::mock('Laravel\Socialite\Two\FacebookProvider');
    $provider->shouldReceive('user')->andReturn($socialUser);

    Socialite::shouldReceive('driver')->with('facebook')->andReturn($provider);

    $response = $this->get(route('auth.social.callback', 'facebook'));
    $response->assertRedirect(route('customer.dashboard'));

    $this->assertAuthenticatedAs($user);
    $user->refresh();
    expect($user->facebook_id)->toBe('facebook-unique-id-67890');
});
