<?php

require_once __DIR__ . '/_bootstrap.php';

apiRequireMethod('POST');
$input = apiReadInput();

$email = trim((string) ($input['email'] ?? ''));
$password = (string) ($input['password'] ?? '');

if ($email === '' || $password === '') {
    apiError(400, 'Email dan password wajib diisi.');
}

try {
    $stmt = $pdo->prepare('SELECT user_id, email, password_hash, status FROM users WHERE email = :email LIMIT 1');
    $stmt->execute(['email' => $email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        apiError(401, 'Email atau password salah.');
    }

    if (($user['status'] ?? 'active') !== 'active') {
        apiError(403, 'Forbidden. User is not active.');
    }

    $delete = $pdo->prepare('DELETE FROM api_keys WHERE user_id = :uid');
    $delete->execute(['uid' => $user['user_id']]);

    $plainKey = bin2hex(random_bytes(32));
    $keyPrefix = substr($plainKey, 0, 8);
    $keyHash = hash('sha256', $plainKey);

    $insert = $pdo->prepare('INSERT INTO api_keys (user_id, key_prefix, key_hash, key_plain, status) VALUES (:uid, :prefix, :hash, :plain, \'active\')');
    $insert->execute([
        'uid' => $user['user_id'],
        'prefix' => $keyPrefix,
        'hash' => $keyHash,
        'plain' => $plainKey,
    ]);

    apiRespond(201, [
        'status' => 'success',
        'message' => 'API key berhasil dibuat.',
        'data' => [
            'api_key' => $plainKey,
            'key_prefix' => $keyPrefix,
        ],
    ]);
} catch (Throwable $e) {
    error_log('API auth create_key error: ' . $e->getMessage());
    apiError(500, 'Internal server error.');
}
