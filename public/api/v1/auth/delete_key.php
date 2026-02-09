<?php

require_once __DIR__ . '/_bootstrap.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

apiRequireMethod('POST');

if (empty($_SESSION['user_id'])) {
    apiError(401, 'Unauthorized. Please login.');
}

try {
    $stmt = $pdo->prepare('DELETE FROM api_keys WHERE user_id = :uid');
    $stmt->execute(['uid' => (int) $_SESSION['user_id']]);

    apiRespond(200, [
        'status' => 'success',
        'message' => 'API key berhasil dihapus.',
    ]);
} catch (Throwable $e) {
    error_log('API auth delete_key error: ' . $e->getMessage());
    apiError(500, 'Internal server error.');
}
