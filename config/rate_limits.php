<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Rate Limiting Cache Store
    |--------------------------------------------------------------------------
    |
    | The cache store used by the rate limiter. When null, Laravel falls back
    | to the application's default cache store. Distributed deployments should
    | set RATE_LIMIT_STORE=redis so counters are shared across instances.
    |
    */

    'store' => env('RATE_LIMIT_STORE') ?: null,

    /*
    |--------------------------------------------------------------------------
    | Named Rate Limiters
    |--------------------------------------------------------------------------
    |
    | Each limiter has independent counters. Limits are expressed per minute.
    | "guest" limits are keyed by IP address; authenticated limits are keyed
    | by the authenticated user's identifier.
    |
    */

    'limiters' => [

        'apis' => [
            'authenticated' => (int) env('RATE_LIMIT_APIS_AUTHENTICATED', 120),
            'guest' => (int) env('RATE_LIMIT_APIS_GUEST', 60),
        ],

        'auth' => [
            'login' => (int) env('RATE_LIMIT_AUTH_LOGIN', 10),
            'ip' => (int) env('RATE_LIMIT_AUTH_IP', 30),
        ],

        'registration' => [
            'attempts' => (int) env('RATE_LIMIT_REGISTRATION', 6),
            'ip' => (int) env('RATE_LIMIT_REGISTRATION_IP', 20),
        ],

        'password-reset' => [
            'attempts' => (int) env('RATE_LIMIT_PASSWORD_RESET', 6),
            'ip' => (int) env('RATE_LIMIT_PASSWORD_RESET_IP', 20),
        ],

        'verification' => [
            'attempts' => (int) env('RATE_LIMIT_VERIFICATION', 5),
            'ip' => (int) env('RATE_LIMIT_VERIFICATION_IP', 15),
        ],

        'payment' => [
            'authenticated' => (int) env('RATE_LIMIT_PAYMENT_AUTHENTICATED', 30),
            'guest' => (int) env('RATE_LIMIT_PAYMENT_GUEST', 10),
        ],

        'public' => [
            'authenticated' => (int) env('RATE_LIMIT_PUBLIC_AUTHENTICATED', 120),
            'guest' => (int) env('RATE_LIMIT_PUBLIC_GUEST', 120),
        ],

        'webhook' => [
            'attempts' => (int) env('RATE_LIMIT_WEBHOOK', 300),
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Burst Guard
    |--------------------------------------------------------------------------
    |
    | Short-window burst protection for sensitive write endpoints. A breach
    | of either window triggers a temporary ban for the offending actor.
    |
    */

    'burst_guard' => [
        'max_per_5s' => (int) env('RATE_LIMIT_BURST_5S', 5),
        'max_per_60s' => (int) env('RATE_LIMIT_BURST_60S', 20),
        'ban_seconds' => (int) env('RATE_LIMIT_BURST_BAN_SECONDS', 300),
    ],

    /*
    |--------------------------------------------------------------------------
    | Login Failure Protection
    |--------------------------------------------------------------------------
    |
    */

    'login_failure' => [
        'max_attempts' => (int) env('RATE_LIMIT_LOGIN_FAILURES', 5),
        'decay_minutes' => (int) env('RATE_LIMIT_LOGIN_FAILURE_DECAY', 30),
    ],

];
