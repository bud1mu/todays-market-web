<?php

require_once __DIR__ . '/_bootstrap.php';

$requestStart = microtime(true);
$authUser = requireApiKey($pdo, $requestStart);

$date = $_GET['date'] ?? date('Y-m-d');
$period = $_GET['period'] ?? 'daily';

if (!apiIsValidDate($date)) {
    apiLogAndError($pdo, $authUser, 400, 'Invalid date format. Use YYYY-MM-DD.', $requestStart);
}

if (!in_array($period, ['daily', 'week'], true)) {
    apiLogAndError($pdo, $authUser, 400, "Invalid period. Use 'daily' or 'week'.", $requestStart);
}

$countryRaw = (string) ($_GET['country'] ?? '');
$countryArray = [];
if ($countryRaw !== '') {
    $countryArray = array_values(array_filter(array_map(
        static fn (string $code): string => strtoupper(trim($code)),
        explode(',', $countryRaw)
    )));
}

$category = trim((string) ($_GET['category'] ?? ''));
$importance = trim((string) ($_GET['importance'] ?? ''));

$startDate = $date;
$endDate = null;
if ($period === 'week') {
    $timestamp = strtotime($date);
    $startDate = date('Y-m-d', strtotime('monday this week', $timestamp));
    $endDate = date('Y-m-d', strtotime('sunday this week', $timestamp));
}

$filters = [
    'country' => $countryArray,
    'category' => $category,
    'importance' => $importance,
];

try {
    $eventModel = new EventModel($pdo);
    $events = $eventModel->getDailyEvents($startDate, $filters, $endDate);

    logApiRequest($pdo, (int) $authUser['user_id'], (int) $authUser['api_key_id'], 200, $requestStart);
    apiRespond(200, [
        'status' => 'success',
        'meta' => [
            'period' => $period,
            'start_date' => $startDate,
            'end_date' => $endDate ?? $startDate,
            'count' => count($events),
        ],
        'data' => $events,
    ]);
} catch (Throwable $e) {
    error_log('API calendar error: ' . $e->getMessage());
    logApiRequest($pdo, (int) $authUser['user_id'], (int) $authUser['api_key_id'], 500, $requestStart);
    apiError(500, 'Internal server error.');
}
