<?php

namespace App\Providers;

use App\Models\Manuscript;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        \Laravel\Socialite\Facades\Socialite::extend('microsoft', function ($app) { return \Laravel\Socialite\Facades\Socialite::buildProvider(\App\Socialite\MicrosoftProvider::class, $app['config']['services.microsoft']); });
        foreach ([\Illuminate\Auth\Events\Login::class, \Illuminate\Auth\Events\Logout::class, \Illuminate\Auth\Events\Registered::class, \Illuminate\Auth\Events\PasswordReset::class] as $event) { \Illuminate\Support\Facades\Event::listen($event, [\App\Listeners\AuditAuthentication::class, 'handle']); }
        Relation::enforceMorphMap(['manuscript' => Manuscript::class, 'project' => 'App\\Models\\Project', 'user' => \App\Models\User::class]);
    }
}


