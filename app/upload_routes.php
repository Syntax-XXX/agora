<?php
/** M15 uploads: avatar (POST /settings/avatar[/remove]) and composer images (POST /upload). All images are re-encoded by ImageUpload. */
require_once __DIR__ . '/Core/helpers.php';
require_once __DIR__ . '/Core/Database.php';
require_once __DIR__ . '/Core/Auth/AuthManager.php';
require_once __DIR__ . '/Core/ImageUpload.php';

use Moothold\Core\Auth\AuthManager;
use Moothold\Core\Database;
use Moothold\Core\ImageUpload;
use Moothold\Core\Router;

function moothold_json_exit(int $code, array $data): never
{
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

/** Logged-in user + valid CSRF token, or a JSON error (401 / 403). */
function moothold_upload_user()
{
    $user = AuthManager::get_current_user();
    if (!$user) { moothold_json_exit(401, ['error' => 'Login required']); }
    if (!validate_csrf($_POST['csrf_token'] ?? '')) { moothold_json_exit(403, ['error' => 'Invalid CSRF token']); }
    return $user;
}

function moothold_upload_dir(): string { return dirname(__DIR__) . '/storage/uploads'; }

function moothold_delete_old_avatar($user): void
{
    if (preg_match('#^/media/(avatar-[0-9a-f]+\.[a-z]+)$#', (string)$user->avatar_url, $m) && is_file(moothold_upload_dir() . '/' . $m[1])) {
        @unlink(moothold_upload_dir() . '/' . $m[1]);
    }
}

Router::post('/settings/avatar', function ($params = []) {
    $user = moothold_upload_user();
    $f = $_FILES['avatar'] ?? null;
    if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) { redirect('/settings?avatar=missing'); exit; }
    $res = ImageUpload::process($f, moothold_upload_dir(), 'avatar', 256, true, 2097152);
    if (empty($res['ok'])) { redirect('/settings?avatar=error'); exit; }
    moothold_delete_old_avatar($user);
    $user->avatar_url = '/media/' . $res['filename'];
    $user->save();
    redirect('/settings?avatar=ok');
    exit;
});

Router::post('/settings/avatar/remove', function ($params = []) {
    $user = moothold_upload_user();
    moothold_delete_old_avatar($user);
    $user->avatar_url = null;
    $user->save();
    redirect('/settings?avatar=removed');
    exit;
});

Router::post('/upload', function ($params = []) {
    $user = moothold_upload_user();
    if (!user_can('upload')) { moothold_json_exit(403, ['error' => 'You are not allowed to upload files']); }
    $db = Database::getInstance();
    $since = date('Y-m-d H:i:s', time() - 3600);
    $recent = array_filter($db->select('uploads', [], ['user_id' => (int)$user->id]), fn($u) => ($u['created_at'] ?? '') >= $since);
    if (count($recent) >= 20) { moothold_json_exit(429, ['error' => 'Upload limit reached (20 per hour). Try again later.']); }
    $f = $_FILES['file'] ?? null;
    if (!$f) { moothold_json_exit(422, ['error' => 'No file received']); }
    $res = ImageUpload::process($f, moothold_upload_dir(), 'img', 1600, false, 5242880);
    if (empty($res['ok'])) { moothold_json_exit(422, ['error' => $res['error'] ?? 'Upload failed']); }
    $db->insert('uploads', ['user_id' => (int)$user->id, 'filename' => $res['filename'], 'created_at' => date('Y-m-d H:i:s')]);
    moothold_json_exit(200, ['url' => '/media/' . $res['filename'], 'markdown' => '![image](/media/' . $res['filename'] . ')']);
});
