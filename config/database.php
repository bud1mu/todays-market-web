<?php

require_once __DIR__ . '/env.php';

$timezone = (string) env('APP_TIMEZONE', 'Asia/Jakarta');
if (@date_default_timezone_get() !== $timezone) {
    date_default_timezone_set($timezone);
}

$host = (string) env('DB_HOST', 'localhost');
$port = (string) env('DB_PORT', '3306');
$dbName = (string) env('DB_NAME', 'todays_market');
$user = (string) env('DB_USER', 'root');
$pass = (string) env('DB_PASS', 'password');
$charset = (string) env('DB_CHARSET', 'utf8mb4');

$dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=%s', $host, $port, $dbName, $charset);
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    error_log('Database connection failed: ' . $e->getMessage());
    if ((string) env('APP_DEBUG', '0') === '1') {
        die('Koneksi Database Gagal: ' . $e->getMessage());
    }

    die('Koneksi Database Gagal.');
}
