<?php

use App\Http\Middleware\RestrictPublicPasswordResetToNonPrivileged;
use Laravel\Fortify\Features;

return [
    'guard' => 'web',
    'middleware' => ['web', RestrictPublicPasswordResetToNonPrivileged::class],
    'auth_middleware' => 'auth',
    'passwords' => 'users',
    'username' => 'email',
    'email' => 'email',
    'views' => true,
    'home' => '/member',
    'prefix' => '',
    'domain' => null,
    'lowercase_usernames' => true,
    'limiters' => [
        'login' => 'login',
        'two-factor' => null,
        'passkeys' => null,
    ],
    'paths' => [],
    'redirects' => [
        'login' => '/member',
        'logout' => '/',
    ],
    'passkeys' => [
        'relying_party_id' => parse_url((string) config('app.url'), PHP_URL_HOST),
        'allowed_origins' => [config('app.url')],
        'user_handle_secret' => env('PASSKEYS_USER_HANDLE_SECRET', config('app.key')),
        'timeout' => 60000,
    ],
    'features' => [
        Features::resetPasswords(),
    ],
];
