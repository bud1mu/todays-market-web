<?php

require_once __DIR__ . '/_bootstrap.php';

$requestStart = microtime(true);
$authUser = requireApiKey($pdo, $requestStart);

$date = $_GET['date'] ?? date('Y-m-d');
if (!apiIsValidDate($date)) {
    apiLogAndError($pdo, $authUser, 400, 'Invalid date format. Use YYYY-MM-DD.', $requestStart);
}

try {
    $eventModel = new EventModel($pdo);
    $summary = $eventModel->getAiSummaryByDate($date);

    if (!$summary) {
        apiLogAndError($pdo, $authUser, 404, 'Summary not found for the given date.', $requestStart);
    }

    logApiRequest($pdo, (int) $authUser['user_id'], (int) $authUser['api_key_id'], 200, $requestStart);
    apiRespond(200, [
        'status' => 'success',
        'data' => $summary,
    ]);
} catch (Throwable $e) {
    error_log('API summary error: ' . $e->getMessage());
    logApiRequest($pdo, (int) $authUser['user_id'], (int) $authUser['api_key_id'], 500, $requestStart);
    apiError(500, 'Internal server error.');
}
