<?php

require_once __DIR__ . '/_bootstrap.php';

$requestStart = microtime(true);
$authUser = requireApiKey($pdo, $requestStart);

try {
    $eventModel = new EventModel($pdo);
    $countries = $eventModel->getFilterCountries();
    $categories = $eventModel->getFilterCategories();

    $categoryTranslations = [
        'employment' => 'Ketenagakerjaan',
        'inflation' => 'Inflasi',
        'central_banks' => 'Bank Sentral',
        'central_bank' => 'Bank Sentral',
        'bonds' => 'Obligasi',
        'economic_activity' => 'Aktivitas Ekonomi',
        'confidence_index' => 'Indeks Kepercayaan',
        'balance' => 'Neraca Pembayaran',
        'balance_of_payments' => 'Neraca Pembayaran',
        'credit' => 'Kredit',
        'housing' => 'Perumahan',
        'prices' => 'Harga-harga',
        'government' => 'Pemerintah',
        'business' => 'Bisnis',
        'consumer' => 'Konsumen',
        'gdp' => 'PDB (GDP)',
        'labor_market' => 'Pasar Tenaga Kerja',
        'trade' => 'Perdagangan',
        'taxes' => 'Pajak',
        'commodities' => 'Komoditas',
        'currencies' => 'Mata Uang',
    ];

    $formattedCategories = [];
    foreach ($categories as $category) {
        $key = strtolower((string) $category['category']);
        $formattedCategories[] = [
            'value' => $category['category'],
            'label' => $categoryTranslations[$key] ?? ucwords(str_replace('_', ' ', $key)),
        ];
    }

    logApiRequest($pdo, (int) $authUser['user_id'], (int) $authUser['api_key_id'], 200, $requestStart);
    apiRespond(200, [
        'status' => 'success',
        'data' => [
            'countries' => $countries,
            'categories' => $formattedCategories,
            'volatility' => [
                ['value' => 'high', 'label' => 'High (Tinggi)'],
                ['value' => 'medium', 'label' => 'Medium (Sedang)'],
                ['value' => 'low', 'label' => 'Low (Rendah)'],
            ],
        ],
    ]);
} catch (Throwable $e) {
    error_log('API options error: ' . $e->getMessage());
    logApiRequest($pdo, (int) $authUser['user_id'], (int) $authUser['api_key_id'], 500, $requestStart);
    apiError(500, 'Internal server error.');
}
