<?php

namespace App\Providers;

use App\Services\Payments\DemoGateway;
use App\Services\Payments\MpesaGateway;
use App\Services\Payments\PaymentGateway;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(PaymentGateway::class, function () {
            $driver = config('mpesa.driver');

            // The demo gateway grants purchases for free: never allow it in production.
            abort_if($driver === 'demo' && app()->isProduction(), 500, 'The demo payment driver is disabled in production.');

            return $driver === 'demo' ? new DemoGateway : new MpesaGateway;
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        // At least 6 characters, no composition rules. In production the password is also
        // checked against known data breaches (Have I Been Pwned), which rejects "123456" and co.
        // Every sign-in also needs the emailed one-time code.
        Password::defaults(fn (): Password => app()->isProduction()
            ? Password::min(6)->uncompromised()
            : Password::min(6),
        );
    }
}
