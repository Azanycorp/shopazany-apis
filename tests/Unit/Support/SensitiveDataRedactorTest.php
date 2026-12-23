<?php

use App\Support\SensitiveDataRedactor;

test('it redacts sensitive keys recursively', function () {
    $redacted = SensitiveDataRedactor::redact([
        'email' => 'user@example.com',
        'password' => 'secret-password',
        'password_confirmation' => 'secret-password',
        'nested' => [
            'access_token' => 'token-value',
            'cvv' => '123',
            'safe' => 'keep-me',
        ],
    ]);

    expect($redacted['email'])->toBe('user@example.com');
    expect($redacted['password'])->toBe('[REDACTED]');
    expect($redacted['password_confirmation'])->toBe('[REDACTED]');
    expect($redacted['nested']['access_token'])->toBe('[REDACTED]');
    expect($redacted['nested']['cvv'])->toBe('[REDACTED]');
    expect($redacted['nested']['safe'])->toBe('keep-me');
});
