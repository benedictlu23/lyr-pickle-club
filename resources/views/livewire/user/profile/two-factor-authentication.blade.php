<?php

use App\Livewire\Traits\Alert;
use App\Models\User;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Actions\ConfirmTwoFactorAuthentication;
use Laravel\Fortify\Actions\DisableTwoFactorAuthentication;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use Laravel\Fortify\Fortify;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Volt\Component;

new class extends Component {
    use Alert;

    public User $user;
    public ?string $current_password = null;
    public ?string $code = null;

    protected array $validationAttributes = [
        'current_password' => 'current password',
        'code'             => 'authentication code',
    ];

    #[On('mount')]
    public function mount(): void
    {
        $this->user = user();
    }

    #[Computed]
    public function enabled(): bool
    {
        return $this->user->hasEnabledTwoFactorAuthentication();
    }

    #[Computed]
    public function pending(): bool
    {
        return filled($this->user->two_factor_secret) && $this->user->two_factor_confirmed_at === null;
    }

    #[Computed]
    public function qrCodeUrl(): ?string
    {
        if (! $this->pending()) {
            return null;
        }

        return $this->user->twoFactorQrCodeUrl();
    }

    #[Computed]
    public function setupKey(): ?string
    {
        if (! $this->pending() || blank($this->user->two_factor_secret)) {
            return null;
        }

        return Fortify::currentEncrypter()->decrypt($this->user->two_factor_secret);
    }

    public function enable(EnableTwoFactorAuthentication $enable): void
    {
        $this->validateCurrentPassword();

        try {
            $enable($this->user);

            $this->refreshUser();
            $this->reset('current_password', 'code');

            return;
        } catch (\Exception $e) {
            report($e);
        }

        $this->error();
    }

    public function confirm(ConfirmTwoFactorAuthentication $confirm): void
    {
        $this->validate([
            'code' => ['required', 'string'],
        ]);

        try {
            $confirm($this->user, $this->code);

            $this->refreshUser();
            $this->reset('code', 'current_password');
            $this->js('setTimeout(() => $tsui.open.modal("recovery-codes"), 250)');

            return;
        } catch (ValidationException) {
            throw ValidationException::withMessages(['code' => [__('The provided two factor authentication code was invalid.')]]);
        } catch (\Exception $e) {
            report($e);
        }

        $this->error();
    }

    public function disable(DisableTwoFactorAuthentication $disable): void
    {
        $this->validateCurrentPassword();

        try {
            $disable($this->user);

            $this->refreshUser();
            $this->reset('current_password', 'code');

            return;
        } catch (\Exception $e) {
            report($e);
        }

        $this->error();
    }

    public function cancel(DisableTwoFactorAuthentication $disable): void
    {
        if ($this->user->hasEnabledTwoFactorAuthentication()) {
            return;
        }

        try {
            $disable($this->user);

            $this->refreshUser();
            $this->reset('code', 'current_password');

            return;
        } catch (\Exception $e) {
            report($e);
        }

        $this->error();
    }

    protected function validateCurrentPassword(): void
    {
        $this->validate(['current_password' => ['required', 'string', 'current_password']]);
    }

    protected function refreshUser(): void
    {
        $this->user = $this->user->fresh() ?? user();

        unset($this->enabled, $this->pending, $this->qrCodeUrl, $this->setupKey);
    }
}; ?>

<div class="space-y-6">
    @if ($this->enabled)
        <x-alert :text="__('Two-factor authentication is enabled on your account.')" color="green" icon="shield-check" />

        <form id="disable-two-factor" wire:submit="disable" class="space-y-2">
            <x-password label="{{ __('Current Password') }} *"
                        wire:model="current_password"
                        autocomplete="current-password"
                        required />
        </form>

        <div class="flex flex-wrap items-center justify-end gap-2">
            <x-button :text="__('Show Recovery Codes')"
                      color="primary"
                      round
                      sm
                      x-on:click="$tsui.open.modal('recovery-codes')" />

            <x-button submit form="disable-two-factor" :text="__('Disable')" color="red" round loading="disable" />
        </div>
    @elseif ($this->pending)
        <x-alert :text="__('Scan the QR code with your authenticator app, then enter the 6-digit code to finish enabling two-factor authentication.')"
                 color="primary"
                 icon="qr-code" />

        <div class="flex flex-col items-center gap-4 sm:flex-row sm:items-start">
            <x-qr-code :link="$this->qrCodeUrl" size="lg" />

            <div class="w-full space-y-4">
                <x-clipboard :text="$this->setupKey" label="{{ __('Setup key') }}" secret />

                <form id="confirm-two-factor" wire:submit="confirm" class="space-y-2">
                    <x-pin wire:model="code" label="{{ __('Authentication Code') }} *" :length="6" numbers />
                </form>
            </div>
        </div>

        <div class="flex justify-end items-center gap-2">
            <x-button :text="__('Cancel')" color="red" round wire:click="cancel" loading="cancel" sm />

            <x-button submit form="confirm-two-factor" :text="__('Confirm')" round loading="confirm" />
        </div>
    @else
        <p class="text-sm text-dark-600 dark:text-gray-100">
            {{ __('When two-factor authentication is enabled, you will be prompted for a secure, random token during authentication. You can retrieve this token from your phone\'s Google Authenticator application.') }}
        </p>

        <form id="enable-two-factor" wire:submit="enable" class="space-y-2">
            <x-password label="{{ __('Current Password') }} *"
                        wire:model="current_password"
                        autocomplete="current-password"
                        required />
        </form>

        <div class="flex justify-end">
            <x-button submit form="enable-two-factor" :text="__('Enable')" loading="enable" round />
        </div>
    @endif

    @if ($this->enabled || $this->pending)
        <livewire:user.profile.recovery-codes />
    @endif
</div>
