<?php

namespace App\Providers;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Disable SSL verification globally for dev — fixes cURL error 60 on Windows
        // when calling https://mock-simulation.omts.in
        Http::globalOptions(['verify' => false]);
    }
}
