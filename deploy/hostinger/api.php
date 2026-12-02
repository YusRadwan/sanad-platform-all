<?php
/**
 * Hostinger (shared hosting) front controller for the Laravel API.
 *
 * Lives in the site's web root (public_html) next to the built React app.
 * .htaccess sends every /api/* request here. The Laravel backend itself
 * (app/, config/, vendor/, storage/, .env …) sits OUTSIDE the web root in
 * `sanad-backend/`, so none of it can ever be fetched over HTTP — the same
 * security boundary docs/DEPLOYMENT.md §3 describes for Nginx.
 */

define('LARAVEL_START', microtime(true));

$candidates = [
    __DIR__ . '/../sanad-backend',      // domains/<domain>/sanad-backend (default)
    __DIR__ . '/../../sanad-backend',   // subdomain folder inside public_html
    __DIR__ . '/../../../sanad-backend',
];

$backend = null;
foreach ($candidates as $path) {
    if (is_file($path . '/vendor/autoload.php') && is_file($path . '/bootstrap/app.php')) {
        $backend = realpath($path);
        break;
    }
}

if ($backend === null) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'message' => 'backend_not_found'], JSON_UNESCAPED_UNICODE);
    exit;
}

if (file_exists($maintenance = $backend . '/storage/framework/maintenance.php')) {
    require $maintenance;
}

require $backend . '/vendor/autoload.php';

/** @var Illuminate\Foundation\Application $app */
$app = require $backend . '/bootstrap/app.php';
$app->usePublicPath(__DIR__);

$app->handleRequest(Illuminate\Http\Request::capture());
