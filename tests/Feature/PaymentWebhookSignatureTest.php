<?php

use Illuminate\Support\Facades\Log;

beforeEach(function () {
    Log::spy();

    config([
        'services.paystack.mode' => 'test',
        'services.paystack.test_sk' => 'sk_test_webhook_secret',
        'services.paystack.webhook_secret' => null,
    ]);
});

test('paystack webhook rejects requests without a signature', function () {
    $response = $this->postJson('/api/payment/webhook', [
        'event' => 'unknown.event',
        'data' => ['id' => 1],
    ]);

    $response->assertStatus(401)
        ->assertJson([
            'status' => false,
            'message' => 'Invalid webhook signature.',
        ]);
});

test('paystack webhook rejects requests with an invalid signature', function () {
    $body = json_encode([
        'event' => 'unknown.event',
        'data' => ['id' => 1],
    ], JSON_THROW_ON_ERROR);

    $response = $this->call('POST', '/api/payment/webhook', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_PAYSTACK_SIGNATURE' => 'invalid-signature',
    ], $body);

    $response->assertStatus(401);
});

test('paystack webhook accepts requests with a valid signature', function () {
    $body = json_encode([
        'event' => 'unknown.event',
        'data' => ['id' => 1],
    ], JSON_THROW_ON_ERROR);

    $signature = hash_hmac('sha512', $body, 'sk_test_webhook_secret');

    $response = $this->call('POST', '/api/payment/webhook', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_PAYSTACK_SIGNATURE' => $signature,
    ], $body);

    $response->assertOk()
        ->assertJson(['status' => true]);
});
