<?php

require_once __DIR__ . '/ApiHttp.php';

if (!function_exists('getApiKeyFromHeaders')) {
    function getApiKeyFromHeaders(): string
    {
        if (isset($_SERVER['HTTP_X_API_KEY']) && $_SERVER['HTTP_X_API_KEY'] !== '') {
            return (string) $_SERVER['HTTP_X_API_KEY'];
        }

        if (isset($_SERVER['HTTP_AUTHORIZATION'])) {
            $auth = trim((string) $_SERVER['HTTP_AUTHORIZATION']);
            if (stripos($auth, 'Bearer ') === 0) {
                return trim(substr($auth, 7));
            }
        }

        if (function_exists('getallheaders')) {
            $headers = getallheaders();
            foreach ($headers as $name => $value) {
                if (strtoupper((string) $name) === 'X-API-KEY') {
                    return (string) $value;
                }

                if (strtoupper((string) $name) === 'AUTHORIZATION') {
                    $auth = trim((string) $value);
                    if (stripos($auth, 'Bearer ') === 0) {
                        return trim(substr($auth, 7));
                    }
                }
            }
        }

        return '';
    }
}

if (!function_exists('logApiRequest')) {
    function logApiRequest(PDO $pdo, ?int $userId, ?int $apiKeyId, int $statusCode, ?float $startTime = null): void
    {
        try {
            $endpoint = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '';
            $method = $_SERVER['REQUEST_METHOD'] ?? '';
            $ip = $_SERVER['REMOTE_ADDR'] ?? null;
            $ua = $_SERVER['HTTP_USER_AGENT'] ?? null;
            $latencyMs = $startTime ? (int) round((microtime(true) - $startTime) * 1000) : null;

            $stmt = $pdo->prepare('INSERT INTO api_request_logs (user_id, api_key_id, endpoint, method, status_code, latency_ms, ip_address, user_agent) VALUES (:user_id, :api_key_id, :endpoint, :method, :status_code, :latency_ms, :ip_address, :user_agent)');
            $stmt->execute([
                'user_id' => $userId,
                'api_key_id' => $apiKeyId,
                'endpoint' => $endpoint,
                'method' => $method,
                'status_code' => $statusCode,
                'latency_ms' => $latencyMs,
                'ip_address' => $ip,
                'user_agent' => $ua,
            ]);
        } catch (Exception $e) {
            // Logging failure must never break API response.
        }
    }
}

if (!function_exists('apiLogAndError')) {
    function apiLogAndError(PDO $pdo, ?array $authUser, int $statusCode, string $message, ?float $startTime = null): void
    {
        logApiRequest(
            $pdo,
            isset($authUser['user_id']) ? (int) $authUser['user_id'] : null,
            isset($authUser['api_key_id']) ? (int) $authUser['api_key_id'] : null,
            $statusCode,
            $startTime
        );

        apiError($statusCode, $message);
    }
}

if (!function_exists('requireApiKey')) {
    function requireApiKey(PDO $pdo, float $startTime): array
    {
        $apiKey = getApiKeyFromHeaders();
        if ($apiKey === '') {
            logApiRequest($pdo, null, null, 401, $startTime);
            apiError(401, 'Unauthorized. API Key is required.');
        }

        $hash = hash('sha256', $apiKey);
        $sql = 'SELECT ak.api_key_id, ak.user_id, u.email, u.role, u.status
                FROM api_keys ak
                JOIN users u ON ak.user_id = u.user_id
                WHERE ak.key_hash = :hash AND ak.status = \'active\'
                LIMIT 1';
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['hash' => $hash]);
        $row = $stmt->fetch();

        if (!$row) {
            logApiRequest($pdo, null, null, 401, $startTime);
            apiError(401, 'Unauthorized. Invalid API Key.');
        }

        if (isset($row['status']) && $row['status'] !== 'active') {
            logApiRequest($pdo, (int) $row['user_id'], (int) $row['api_key_id'], 403, $startTime);
            apiError(403, 'Forbidden. User is not active.');
        }

        $upd = $pdo->prepare('UPDATE api_keys SET last_used_at = NOW() WHERE api_key_id = :id');
        $upd->execute(['id' => $row['api_key_id']]);

        return $row;
    }
}
