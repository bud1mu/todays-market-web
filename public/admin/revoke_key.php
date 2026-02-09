<?php
// public/admin/revoke_key.php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../_auth_web.php';
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirectTo('index');
}

$apiKeyId = (int)($_POST['api_key_id'] ?? 0);
if ($apiKeyId <= 0) {
    redirectTo('index');
}

try {
    $stmt = $pdo->prepare("DELETE FROM api_keys WHERE api_key_id = :id");
    $stmt->execute(['id' => $apiKeyId]);
} catch (Exception $e) {
    // Ignore to keep UX simple
}

redirectTo('index');
