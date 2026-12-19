<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Model::shouldBeStrict(! $this->app->isProduction());
        DB::prohibitDestructiveCommands($this->app->isProduction());

        RateLimiter::for('api-financial', function (Request $request) {
            return Limit::perMinute(120)->by(
                $request->header('X-Device-Id') ?: ($request->user()?->id ?: $request->ip())
            );
        });

        RateLimiter::for('api-auth', function (Request $request) {
            return Limit::perMinute(20)->by($request->ip().'|'.(string) $request->input('email'));
        });
    }
}
