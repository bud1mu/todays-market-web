<?php
// public/logout.php
require_once __DIR__ . '/_auth_web.php';

$_SESSION = [];
session_destroy();

redirectTo('login');
