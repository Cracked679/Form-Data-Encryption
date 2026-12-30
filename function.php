<?php
declare(strict_types=1);

const DEMO_FIELDS = ['first_name', 'last_name', 'phone', 'email'];

function demo_key(): string {
    $encoded = getenv('APP_ENCRYPTION_KEY');
    $key = is_string($encoded) ? base64_decode($encoded, true) : false;
    if ($key === false || strlen($key) !== 32) {
        throw new RuntimeException('Configure a 32-byte base64 encryption key.');
    }
    return $key;
}

function encrypt_field(string $value, string $field): string {
    if (!in_array($field, DEMO_FIELDS, true)) {
        throw new InvalidArgumentException('Unknown field.');
    }
    $nonce = random_bytes(12);
    $tag = '';
    $ciphertext = openssl_encrypt(
        $value, 'aes-256-gcm', demo_key(), OPENSSL_RAW_DATA,
        $nonce, $tag, 'form-demo:v1:' . $field, 16
    );
    if ($ciphertext === false || strlen($tag) !== 16) {
        throw new RuntimeException('Encryption failed.');
    }
    return 'v1:' . base64_encode($nonce . $tag . $ciphertext);
}

function decrypt_field(string $value, string $field): string {
    if (!in_array($field, DEMO_FIELDS, true) || !str_starts_with($value, 'v1:')) {
        throw new RuntimeException('Unsupported encrypted record.');
    }
    $payload = base64_decode(substr($value, 3), true);
    if ($payload === false || strlen($payload) < 28) {
        throw new RuntimeException('Invalid encrypted record.');
    }
    $plaintext = openssl_decrypt(
        substr($payload, 28), 'aes-256-gcm', demo_key(), OPENSSL_RAW_DATA,
        substr($payload, 0, 12), substr($payload, 12, 16), 'form-demo:v1:' . $field
    );
    if ($plaintext === false) {
        throw new RuntimeException('Record authentication failed.');
    }
    return $plaintext;
}

function escape_html(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
