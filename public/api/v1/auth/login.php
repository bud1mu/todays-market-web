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
    $stmt = $pdo->prepare('SELECT user_id, email, password_hash, role, status FROM users WHERE email = :email LIMIT 1');
    $stmt->execute(['email' => $email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        apiError(401, 'Email atau password salah.');
    }

    if (($user['status'] ?? 'active') !== 'active') {
        apiError(403, 'Akun tidak aktif. Silahkan hubungi admin.');
    }

    apiRespond(200, [
        'status' => 'success',
        'message' => 'Login berhasil.',
        'data' => [
            'user_id' => (int) $user['user_id'],
            'email' => $user['email'],
            'role' => $user['role'],
        ],
    ]);
} catch (Throwable $e) {
    error_log('API auth login error: ' . $e->getMessage());
    apiError(500, 'Internal server error.');
}
