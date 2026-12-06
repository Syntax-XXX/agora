<?php
/**
 * Moothold Forum — Static File Router
 *
 * PHP built-in server entry point that:
 * 1. Serves static files (CSS, JS, images, etc.) directly
 * 2. Falls back to the front controller (index.php) for PHP pages
 *
 * Usage: php -S 127.0.0.1:8088 public/serve.php
 */

$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$uri = parse_url($uri, PHP_URL_PATH); // double parse to handle encoded chars
$uri = rtrim($uri, '/') ?: '/';
$uri = $uri === '/' ? '/' : $uri; // keep trailing slash for /

// Map requests to filesystem paths (relative to public/)
$requestFile = __DIR__ . '/' . ltrim($uri, '/');
if ($requestFile === __DIR__ . '/') {
    $requestFile = __DIR__ . '/index.php';
}

// If the request maps to an existing FILE (not directory), serve it directly
if (is_file($requestFile)) {
    // Determine MIME type
    $ext = strtolower(pathinfo($requestFile, PATHINFO_EXTENSION));
    $mimeTypes = [
        'css'  => 'text/css',
        'js'   => 'application/javascript',
        'json' => 'application/json',
        'ico'  => 'image/x-icon',
        'png'  => 'image/png',
        'jpg'  => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'gif'  => 'image/gif',
        'svg'  => 'image/svg+xml',
        'woff' => 'font/woff',
        'woff2'=> 'font/woff2',
        'ttf'  => 'font/ttf',
        'otf'  => 'font/otf',
        'eot'  => 'application/vnd.ms-fontobject',
        'webp' => 'image/webp',
        'txt'  => 'text/plain',
        'xml'  => 'text/xml',
        'map'  => 'application/json',
    ];

    $contentType = $mimeTypes[$ext] ?? null;
    if ($contentType === null && $ext === '') {
        $contentType = 'text/html';
    }

    if ($contentType !== null) {
        // Only serve static files — do not serve .php files as static
        // (they need to go through the router for proper routing/status codes)
        if ($ext === 'php') {
            // Fall through to router
        } else {
            header("Content-Type: $contentType");
            // Cache static assets for 1 hour (dev mode)
            header('Cache-Control: max-age=3600, public');
            readfile($requestFile);
            return true;
        }
    }
}

// Not a static file — forward to the front controller
$_SERVER['SCRIPT_FILENAME'] = __DIR__ . '/index.php';
$_SERVER['SCRIPT_NAME'] = '/index.php';

// Include the front controller
require __DIR__ . '/index.php';
