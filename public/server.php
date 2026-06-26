<?php
// Router script for PHP built-in server.
// Serve existing static files directly, otherwise route to Laravel's index.php.
$uri = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
$requested = __DIR__ . $uri;

if ($uri !== '/' && file_exists($requested)) {
    return false;
}

require_once __DIR__ . '/index.php';
