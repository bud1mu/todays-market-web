<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!function_exists('basePath')) {
    function basePath(): string
    {
        $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
        $dir = rtrim($dir, '/');
        if ($dir === '/' || $dir === '') {
            return '';
        }

        if (substr($dir, -7) === '/public') {
            return substr($dir, 0, -7);
        }

        return $dir;
    }
}

if (!function_exists('redirectTo')) {
    function redirectTo(string $path): void
    {
        $base = basePath();
        $target = $base . '/' . ltrim($path, '/');
        header('Location: ' . $target);
        exit;
    }
}

if (!function_exists('requireLogin')) {
    function requireLogin(): void
    {
        if (empty($_SESSION['user_id'])) {
            redirectTo('login');
        }
    }
}

if (!function_exists('isLoggedIn')) {
    function isLoggedIn(): bool
    {
        return !empty($_SESSION['user_id']);
    }
}

if (!function_exists('requireAdmin')) {
    function requireAdmin(): void
    {
        if (empty($_SESSION['user_id'])) {
            redirectTo('../login');
        }

        if (empty($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
            redirectTo('beranda');
        }
    }
}
