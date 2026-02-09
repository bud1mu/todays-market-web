<?php

if (!function_exists('apiSetJsonHeaders')) {
    function apiSetJsonHeaders(string $allowOrigin = '*'): void
    {
        header('Content-Type: application/json; charset=UTF-8');
        header('Access-Control-Allow-Origin: ' . $allowOrigin);
    }
}

if (!function_exists('apiRespond')) {
    function apiRespond(int $statusCode, array $payload): void
    {
        http_response_code($statusCode);
        echo json_encode($payload, JSON_UNESCAPED_UNICODE);
        exit;
    }
}

if (!function_exists('apiError')) {
    function apiError(int $statusCode, string $message, array $extra = []): void
    {
        apiRespond($statusCode, array_merge([
            'status' => 'error',
            'message' => $message,
        ], $extra));
    }
}

if (!function_exists('apiRequireMethod')) {
    function apiRequireMethod(string $method): void
    {
        if (strtoupper($_SERVER['REQUEST_METHOD'] ?? '') !== strtoupper($method)) {
            apiError(405, 'Method not allowed. Use ' . strtoupper($method) . '.');
        }
    }
}

if (!function_exists('apiReadInput')) {
    function apiReadInput(): array
    {
        $input = json_decode(file_get_contents('php://input'), true);
        if (!is_array($input)) {
            $input = $_POST;
        }

        return is_array($input) ? $input : [];
    }
}

if (!function_exists('apiBuildBaseUrl')) {
    function apiBuildBaseUrl(): string
    {
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $basePath = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');

        return $scheme . '://' . $host . $basePath;
    }
}

if (!function_exists('apiIsValidDate')) {
    function apiIsValidDate(string $date): bool
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return false;
        }

        [$year, $month, $day] = array_map('intval', explode('-', $date));
        return checkdate($month, $day, $year);
    }
}
