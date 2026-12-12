<?php

namespace App\Providers;

use App\Mail\GmailApiTransport;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\{Mail, URL};
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        Paginator::useBootstrapFive();
        \Carbon\Carbon::setLocale('vi');
        Mail::extend('gmail', fn () => new GmailApiTransport(config('services.gmail')));
        if ($this->app->environment('production')) URL::forceScheme('https');   // phía sau proxy của Render
    }
}
