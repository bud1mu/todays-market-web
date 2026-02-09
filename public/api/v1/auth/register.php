<?php

require_once __DIR__ . '/_bootstrap.php';

apiRequireMethod('POST');
$input = apiReadInput();

$fullName = trim((string) ($input['full_name'] ?? ''));
$email = trim((string) ($input['email'] ?? ''));
$password = (string) ($input['password'] ?? '');

if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    apiError(400, 'Email tidak valid.');
}

if (strlen($password) < 6) {
    apiError(400, 'Password minimal 6 karakter.');
}

try {
    $stmt = $pdo->prepare('SELECT user_id FROM users WHERE email = :email LIMIT 1');
    $stmt->execute(['email' => $email]);
    if ($stmt->fetch()) {
        apiError(409, 'Email sudah terdaftar.');
    }

    $role = 'user';
    $status = 'active';
    $passwordHash = password_hash($password, PASSWORD_DEFAULT);

    $insert = $pdo->prepare('INSERT INTO users (email, password_hash, full_name, role, status) VALUES (:email, :password_hash, :full_name, :role, :status)');
    $insert->execute([
        'email' => $email,
        'password_hash' => $passwordHash,
        'full_name' => $fullName,
        'role' => $role,
        'status' => $status,
    ]);

    apiRespond(201, [
        'status' => 'success',
        'message' => 'Registrasi berhasil.',
        'data' => [
            'user_id' => (int) $pdo->lastInsertId(),
            'email' => $email,
            'full_name' => $fullName,
            'role' => $role,
        ],
    ]);
} catch (Throwable $e) {
    error_log('API auth register error: ' . $e->getMessage());
    apiError(500, 'Internal server error.');
}
