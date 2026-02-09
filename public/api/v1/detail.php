<?php

require_once __DIR__ . '/_bootstrap.php';

$requestStart = microtime(true);
$authUser = requireApiKey($pdo, $requestStart);

$id = $_GET['id'] ?? null;
if ($id === null || $id === '') {
    apiLogAndError($pdo, $authUser, 400, "Parameter 'id' is required.", $requestStart);
}

try {
    $eventModel = new EventModel($pdo);
    $detail = $eventModel->getOccurrenceDetail($id);

    if (!$detail) {
        apiLogAndError($pdo, $authUser, 404, 'Occurrence ID not found.', $requestStart);
    }

    $history = $eventModel->getEventHistory((int) $detail['event_id'], 10);

    logApiRequest($pdo, (int) $authUser['user_id'], (int) $authUser['api_key_id'], 200, $requestStart);
    apiRespond(200, [
        'status' => 'success',
        'data' => [
            'info' => $detail,
            'history' => $history,
        ],
    ]);
} catch (Throwable $e) {
    error_log('API detail error: ' . $e->getMessage());
    logApiRequest($pdo, (int) $authUser['user_id'], (int) $authUser['api_key_id'], 500, $requestStart);
    apiError(500, 'Internal server error.');
}
