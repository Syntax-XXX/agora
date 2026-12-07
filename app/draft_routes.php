<?php
/** M15 drafts: store and retrieve user drafts by key. */
require_once __DIR__ . '/Core/helpers.php';
require_once __DIR__ . '/Core/Database.php';
require_once __DIR__ . '/Core/Auth/AuthManager.php';

use Moothold\Core\Auth\AuthManager;
use Moothold\Core\Database;
use Moothold\Core\Router;

/**
 * GET /draft?key=KEY: guest -> 401; invalid key -> 422; valid key -> 200 with content.
 * POST /draft: guest -> 401; invalid csrf -> 403; bad key -> 422; content > 20000 chars -> 422;
 * trim(content)==='' -> delete row; else upsert content and updated_at.
 */

Router::get('/draft', function ($params = []) {
    $key = (string)($_GET['key'] ?? '');
    if (!$key) {
        moothold_json_exit(422, ['error' => 'bad key']);
    }
    if (!preg_match('/^(new|thread-[0-9]+)$/', $key)) {
        moothold_json_exit(422, ['error' => 'bad key']);
    }

    $user = AuthManager::get_current_user();
    if (!$user) {
        moothold_json_exit(401, ['error' => 'Login required']);
    }

    $db = Database::getInstance();
    $row = $db->select('drafts', [], ['user_id' => (int)$user->id, 'draft_key' => $key]);
    $content = $row ? $row[0]['content'] ?? '' : '';
    moothold_json_exit(200, ['content' => $content]);
});

Router::post('/draft', function ($params = []) {
    $key = $_POST['key'] ?? '';
    $content = $_POST['content'] ?? '';
    $csrf_token = $_POST['csrf_token'] ?? '';

    $user = AuthManager::get_current_user();
    if (!$user) {
        moothold_json_exit(401, ['error' => 'Login required']);
    }

    if (!validate_csrf($csrf_token)) {
        moothold_json_exit(403, ['error' => 'Invalid CSRF token']);
    }

    if (!$key) {
        moothold_json_exit(422, ['error' => 'bad key']);
    }
    if (!preg_match('/^(new|thread-[0-9]+)$/', $key)) {
        moothold_json_exit(422, ['error' => 'bad key']);
    }

    if (mb_strlen($content) > 20000) {
        moothold_json_exit(422, ['error' => 'content too long']);
    }

    if (trim($content) === '') {
        $db = Database::getInstance();
        $db->deleteWhere('drafts', ['user_id' => (int)$user->id, 'draft_key' => $key]);
        moothold_json_exit(200, ['ok' => true]);
    }

    $db = Database::getInstance();
    $existing = $db->select('drafts', [], ['user_id' => (int)$user->id, 'draft_key' => $key]);
    if ($existing) {
        $db->update('drafts', ['content' => $content, 'updated_at' => date('Y-m-d H:i:s')], ['user_id' => (int)$user->id, 'draft_key' => $key]);
    } else {
        $db->insert('drafts', [
            'user_id' => (int)$user->id,
            'draft_key' => $key,
            'content' => $content,
            'updated_at' => date('Y-m-d H:i:s')
        ]);
    }
    moothold_json_exit(200, ['ok' => true]);
});