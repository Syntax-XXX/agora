<?php
/** Serves public CSS/JS of installed extensions: /ext-assets/{vendor}/{name}/{css|js}/{file}. Strict names, no traversal. */
use Moothold\Core\Router;

Router::get('/ext-assets/{vendor}/{name}/{type}/{file}', function ($params = []) {
    $v = (string)($params['vendor'] ?? ''); $n = (string)($params['name'] ?? '');
    $t = (string)($params['type'] ?? ''); $f = (string)($params['file'] ?? '');
    if (!preg_match('/^[a-z0-9_-]+$/', $v) || !preg_match('/^[a-z0-9_-]+$/', $n)
        || !in_array($t, ['css', 'js'], true) || !preg_match('/^[A-Za-z0-9_-][A-Za-z0-9._-]*\.(css|js)$/', $f) || str_contains($f, '..')) {
        http_response_code(404); echo 'Not found'; exit;
    }
    $path = dirname(__DIR__) . "/extensions/$v/$n/assets/$t/$f";
    if (!is_file($path)) { http_response_code(404); echo 'Not found'; exit; }
    header('Content-Type: ' . ($t === 'css' ? 'text/css' : 'application/javascript') . '; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: public, max-age=300');
    readfile($path);
    exit;
});
