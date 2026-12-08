<?php

namespace AbdullahDheir\Mapit\Middleware;

/** What Laravel 11+ registers by itself (`Foundation\Configuration\Middleware`). */
final class FrameworkMiddleware
{
    public const ALIASES = [
        'auth' => 'Illuminate\Auth\Middleware\Authenticate',
        'auth.basic' => 'Illuminate\Auth\Middleware\AuthenticateWithBasicAuth',
        'auth.session' => 'Illuminate\Session\Middleware\AuthenticateSession',
        'cache.headers' => 'Illuminate\Http\Middleware\SetCacheHeaders',
        'can' => 'Illuminate\Auth\Middleware\Authorize',
        'guest' => 'Illuminate\Auth\Middleware\RedirectIfAuthenticated',
        'password.confirm' => 'Illuminate\Auth\Middleware\RequirePassword',
        'precognitive' => 'Illuminate\Foundation\Http\Middleware\HandlePrecognitiveRequests',
        'signed' => 'Illuminate\Routing\Middleware\ValidateSignature',
        'throttle' => 'Illuminate\Routing\Middleware\ThrottleRequests',
        'verified' => 'Illuminate\Auth\Middleware\EnsureEmailIsVerified',
    ];

    /** @return array<string, list<string>> */
    public static function groups(?int $laravelMajor): array
    {
        // Laravel 13 renamed the CSRF middleware.
        $csrf = $laravelMajor !== null && $laravelMajor < 13 ? 'ValidateCsrfToken' : 'PreventRequestForgery';

        return [
            'web' => [
                'Illuminate\Cookie\Middleware\EncryptCookies',
                'Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse',
                'Illuminate\Session\Middleware\StartSession',
                'Illuminate\View\Middleware\ShareErrorsFromSession',
                "Illuminate\\Foundation\\Http\\Middleware\\{$csrf}",
                'Illuminate\Routing\Middleware\SubstituteBindings',
            ],
            'api' => ['Illuminate\Routing\Middleware\SubstituteBindings'],
        ];
    }
}
