<?php

use App\Http\Middleware\BurstGuard;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;

uses(RefreshDatabase::class);

beforeEach(function () {
    config([
        'security.header_key' => 'X-SHPAZY-AUTH',
        'security.header_value' => 'test-header-value',
        'rate_limits.limiters.auth.login' => 2,
        'rate_limits.limiters.auth.ip' => 100,
        'rate_limits.limiters.registration.attempts' => 2,
        'rate_limits.limiters.registration.ip' => 100,
    ]);
});

test('login endpoint returns 429 with rate limit headers once the limit is exceeded', function () {
    $headers = ['X-SHPAZY-AUTH' => 'test-header-value'];
    $payload = ['email' => 'rate-limit@example.com', 'password' => ''];

    $this->postJson('/api/connect/login', $payload, $headers)->assertStatus(422);
    $this->postJson('/api/connect/login', $payload, $headers)->assertStatus(422);

    $response = $this->postJson('/api/connect/login', $payload, $headers);

    $response->assertStatus(429);
    $response->assertHeader('Retry-After');
    $response->assertHeader('X-RateLimit-Limit', '2');
    $response->assertHeader('X-RateLimit-Remaining', '0');
});

test('different emails sharing an IP address have independent auth buckets', function () {
    $headers = ['X-SHPAZY-AUTH' => 'test-header-value'];

    $this->postJson('/api/connect/login', [
        'email' => 'first@example.com',
        'password' => '',
    ], $headers)->assertStatus(422);

    $this->postJson('/api/connect/login', [
        'email' => 'first@example.com',
        'password' => '',
    ], $headers)->assertStatus(422);

    $this->postJson('/api/connect/login', [
        'email' => 'first@example.com',
        'password' => '',
    ], $headers)->assertStatus(429);

    $this->postJson('/api/connect/login', [
        'email' => 'second@example.com',
        'password' => '',
    ], $headers)->assertStatus(422);
});

test('auth and registration limiters use independent counters', function () {
    $headers = ['X-SHPAZY-AUTH' => 'test-header-value'];

    $this->postJson('/api/connect/login', [
        'email' => 'independent@example.com',
        'password' => '',
    ], $headers)->assertStatus(422);

    $this->postJson('/api/connect/login', [
        'email' => 'independent@example.com',
        'password' => '',
    ], $headers)->assertStatus(422);

    $this->postJson('/api/connect/login', [
        'email' => 'independent@example.com',
        'password' => '',
    ], $headers)->assertStatus(429);

    $this->postJson('/api/connect/signup', [], $headers)->assertStatus(422);
});

test('burst guard returns 429 with retry headers after exceeding the short window', function () {
    config([
        'rate_limits.burst_guard.max_per_5s' => 2,
        'rate_limits.burst_guard.max_per_60s' => 100,
        'rate_limits.burst_guard.ban_seconds' => 60,
    ]);

    $middleware = resolve(BurstGuard::class);
    $request = Request::create('/burst-guard-test', 'POST');
    $request->setUserResolver(fn () => null);
    $next = fn () => response('ok');

    expect($middleware->handle($request, $next)->getStatusCode())->toBe(200);
    expect($middleware->handle($request, $next)->getStatusCode())->toBe(200);

    $response = $middleware->handle($request, $next);

    expect($response->getStatusCode())->toBe(429);
    expect($response->headers->get('Retry-After'))->not->toBeNull();
    expect($response->headers->get('X-RateLimit-Remaining'))->toBe('0');
    expect($response->headers->get('X-RateLimit-Reason'))->toBe('burst-guard');
});
