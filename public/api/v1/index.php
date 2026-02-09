<?php

require_once __DIR__ . '/../../../src/Support/ApiHttp.php';

apiSetJsonHeaders();

$baseUrl = apiBuildBaseUrl();

apiRespond(200, [
    'status' => 'success',
    'message' => 'Available API endpoints',
    'base_url' => $baseUrl,
    'docs' => $baseUrl . '/docs',
    'auth' => [
        'api_key_header' => 'X-API-KEY: <API_KEY>',
        'bearer' => 'Authorization: Bearer <API_KEY>',
    ],
    'endpoints' => [
        [
            'name' => 'Calendar',
            'method' => 'GET',
            'path' => '/calendar',
            'auth' => 'api_key',
            'params' => [
                'date' => 'YYYY-MM-DD (optional)',
                'period' => 'daily|week (optional)',
                'country' => 'US,ID,JP (optional)',
                'category' => 'inflation, employment, ... (optional)',
                'importance' => 'high|medium|low (optional)',
            ],
        ],
        [
            'name' => 'Detail',
            'method' => 'GET',
            'path' => '/detail?id={occurrence_id}',
            'auth' => 'api_key',
        ],
        [
            'name' => 'Options',
            'method' => 'GET',
            'path' => '/options',
            'auth' => 'api_key',
        ],
        [
            'name' => 'Summary',
            'method' => 'GET',
            'path' => '/summary?date=YYYY-MM-DD',
            'auth' => 'api_key',
        ],
        [
            'name' => 'Register',
            'method' => 'POST',
            'path' => '/auth/register',
            'auth' => 'none',
        ],
        [
            'name' => 'Login',
            'method' => 'POST',
            'path' => '/auth/login',
            'auth' => 'none',
        ],
        [
            'name' => 'Create API Key',
            'method' => 'POST',
            'path' => '/auth/create_key',
            'auth' => 'none (email/password)',
        ],
        [
            'name' => 'Delete API Key',
            'method' => 'POST',
            'path' => '/auth/delete_key',
            'auth' => 'session',
        ],
    ],
]);
