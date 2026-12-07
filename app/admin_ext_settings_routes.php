<?php
/**
 * Moothold Forum - generated settings form per extension (A7).
 * GET/POST /admin/extensions/settings?id=vendor/name ; values in storage/data/ext_settings.json
 */

require_once __DIR__ . '/Core/Auth/AuthManager.php';
require_once __DIR__ . '/Core/helpers.php';

use Moothold\Core\Auth\AuthManager;
use Moothold\Core\Router;

function admin_ext_settings_file(): string
{
    $dir = __DIR__ . '/../storage/data';
    if (!is_dir($dir)) @mkdir($dir, 0775, true);
    return $dir . '/ext_settings.json';
}

function admin_ext_settings_all(): array
{
    $f = admin_ext_settings_file();
    $d = is_file($f) ? json_decode((string)file_get_contents($f), true) : [];
    return is_array($d) ? $d : [];
}

function admin_ext_settings_load(string $id): array
{
    $a = admin_ext_settings_all();
    return is_array($a[$id] ?? null) ? $a[$id] : [];
}

function admin_ext_settings_save(string $id, array $values): void
{
    $f = admin_ext_settings_file();
    $fp = fopen($f, 'c+');
    if (!$fp) return;
    flock($fp, LOCK_EX);
    $d = json_decode((string)stream_get_contents($fp), true);
    if (!is_array($d)) $d = [];
    $d[$id] = $values;
    ftruncate($fp, 0);
    rewind($fp);
    fwrite($fp, json_encode($d, JSON_PRETTY_PRINT));
    fflush($fp);
    flock($fp, LOCK_UN);
    fclose($fp);
}

function ext_setting(string $id, string $key, $default = null)
{
    $v = admin_ext_settings_load($id);
    return array_key_exists($key, $v) ? $v[$key] : $default;
}

function admin_ext_settings_valid_id($id): bool
{
    return is_string($id) && preg_match('/^[a-z0-9_-]+\/[a-z0-9_-]+$/', $id) === 1;
}

/** Settings definitions an extension registers via Api::addAdminSetting(). */
function admin_ext_settings_defs(string $id): array
{
    if (!admin_ext_settings_valid_id($id)) return [];
    $dir = __DIR__ . '/../extensions/' . $id;
    $cfg = is_file($dir . '/extension.json') ? json_decode((string)file_get_contents($dir . '/extension.json'), true) : null;
    if (!is_array($cfg)) return [];
    $bootstrap = $dir . '/' . ($cfg['bootstrap'] ?? 'src/Extension.php');
    if (!is_file($bootstrap)) return [];
    try {
        require_once __DIR__ . '/Extension/ExtensionInterface.php';
        require_once __DIR__ . '/Extension/Api.php';
        require_once $bootstrap;
        $name = str_replace('-', '_', explode('/', $id)[1]);
        $class = 'Moothold\\' . $name . '\\Extension\\Extension';
        if (!class_exists($class)) return [];
        $inst = new $class();
        if (method_exists($inst, 'setBasePath')) $inst->setBasePath(dirname(__DIR__));
        $api = new \Moothold\Extension\Api($id);
        $inst->register($api);
        return array_values($api->getSettings());
    } catch (\Throwable $e) {
        error_log('ext settings ' . $id . ': ' . $e->getMessage());
        return [];
    }
}

Router::get('/admin/extensions/settings', function () {
    AuthManager::require_admin();
    $extId = $_GET['id'] ?? '';
    if (!admin_ext_settings_valid_id($extId) || !is_dir(__DIR__ . '/../extensions/' . $extId)) {
        http_response_code(404);
        echo 'Not found';
        return;
    }
    $defs = admin_ext_settings_defs($extId);
    $values = admin_ext_settings_load($extId);
    foreach ($defs as $d) {
        if (!array_key_exists($d['key'], $values)) $values[$d['key']] = $d['default'] ?? '';
    }
    $pageTitle = 'Extension settings';
    $adminActive = 'extensions';
    $adminSubtitle = 'Settings for ' . $extId;
    ob_start();
    require __DIR__ . '/Views/admin_ext_settings.page.php';
    echo ob_get_clean();
});

Router::post('/admin/extensions/settings', function () {
    AuthManager::require_admin();
    if (!validate_csrf($_POST['csrf_token'] ?? '')) {
        http_response_code(403);
        echo 'Invalid CSRF token.';
        return;
    }
    $extId = $_POST['id'] ?? '';
    if (!admin_ext_settings_valid_id($extId) || !is_dir(__DIR__ . '/../extensions/' . $extId)) {
        http_response_code(404);
        echo 'Not found';
        return;
    }
    $in = is_array($_POST['s'] ?? null) ? $_POST['s'] : [];
    $values = admin_ext_settings_load($extId);
    foreach (admin_ext_settings_defs($extId) as $d) {
        $k = $d['key'];
        $raw = $in[$k] ?? '';
        $raw = is_string($raw) ? $raw : '';
        switch ($d['type'] ?? 'text') {
            case 'bool':
            case 'checkbox':
                $values[$k] = ($raw === '1') ? '1' : '0';
                break;
            case 'number':
                $values[$k] = is_numeric($raw) ? $raw + 0 : ($d['default'] ?? 0);
                break;
            default:
                $values[$k] = mb_substr(trim($raw), 0, 500);
        }
    }
    admin_ext_settings_save($extId, $values);
    $_SESSION['flash'] = ['success' => 'Settings saved.'];
    redirect('/admin/extensions/settings?id=' . urlencode($extId));
});
