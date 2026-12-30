<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require_once __DIR__ . '/function.php';
putenv('APP_ENCRYPTION_KEY=' . base64_encode(random_bytes(32)));
function check(bool $ok, string $name): void {
    if (!$ok) {
        throw new RuntimeException('Failed: ' . $name);
    }
    echo "PASS: " . $name . PHP_EOL;
}
function rejects(callable $operation): bool {
    try {
        $operation();
        return false;
    } catch (RuntimeException $e) {
        return true;
    }
}
$a = encrypt_field('Synthetic User', 'first_name');
$b = encrypt_field('Synthetic User', 'first_name');
check($a !== $b, 'random nonce produces different ciphertext');
check(decrypt_field($a, 'first_name') === 'Synthetic User', 'round trip');
check(rejects(fn() => decrypt_field($a, 'last_name')), 'wrong field rejected');
$raw = base64_decode(substr($a, 3), true);
$raw[12] = chr(ord($raw[12]) ^ 1);
check(rejects(fn() => decrypt_field('v1:' . base64_encode($raw), 'first_name')), 'tampered tag rejected');
check(rejects(fn() => decrypt_field('legacy-ciphertext', 'first_name')), 'legacy format rejected');
putenv('APP_ENCRYPTION_KEY=' . base64_encode(random_bytes(32)));
check(rejects(fn() => decrypt_field($a, 'first_name')), 'wrong key rejected');
putenv('APP_ENCRYPTION_KEY');
check(rejects(fn() => encrypt_field('Synthetic User', 'first_name')), 'missing key rejected');
