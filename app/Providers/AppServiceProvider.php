<?php

namespace App\Providers;

use App\Services\LoginUserProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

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
        Auth::provider('login', function ($app, array $config) {
            return new LoginUserProvider;
        });

        RateLimiter::for('password-login', function (Request $request) {
            $login = $request->input('login');
            $loginKey = is_string($login) ? Str::lower($login) : '';

            return Limit::perMinute(5)->by(
                $loginKey.'|'.$request->ip()
            );
        });

        RateLimiter::for('backup-login', function (Request $request) {
            $login = $request->input('login');
            $loginKey = is_string($login) ? Str::lower($login) : '';

            return Limit::perMinute(5)->by(
                $loginKey.'|'.$request->ip()
            );
        });

        RateLimiter::for('friend-code-create', function (Request $request) {
            return Limit::perMinute(6)->by($this->rateLimitActor($request));
        });

        RateLimiter::for('friend-code-lookup', function (Request $request) {
            return Limit::perMinute(30)->by($this->rateLimitActor($request));
        });

        RateLimiter::for('friend-code-send', function (Request $request) {
            return Limit::perMinute(10)->by($this->rateLimitActor($request));
        });
    }

    private function rateLimitActor(Request $request): string
    {
        $user = $request->user();

        return $user ? 'user:'.$user->id : 'ip:'.$request->ip();
    }
}
