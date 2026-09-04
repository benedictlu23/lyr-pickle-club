<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(\App\Contracts\SmsServiceInterface::class, function () {
            $driver = config('services.sms.driver', 'local');

            return match ($driver) {
                'production' => new \App\Services\Sms\ProductionSmsService(),
                'vonage'     => new \App\Services\Sms\VonageSmsService(),
                default      => new \App\Services\Sms\LocalSmsService(),
            };
        });
    }

    public function boot(): void
    {
        //
    }
}
