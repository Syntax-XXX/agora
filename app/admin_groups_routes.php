<?php
/**
 * Moothold Forum — Admin User Groups routes
 *
 * Handles /admin/groups (list), POST /admin/groups/create,
 * POST /admin/groups/{id}/delete, POST /admin/groups/{id}/members,
 * POST /admin/groups/{id}/members/remove
 *
 * Data is stored in JSON files (storage/data/user_groups.json,
 * storage/data/user_group_members.json) via Database::select / insert.
 */

require_once __DIR__ . '/Core/Database.php';
require_once __DIR__ . '/Core/Moderation/AuditLog.php';
require_once __DIR__ . '/Core/Auth/User.php';
require_once __DIR__ . '/Core/Auth/AuthManager.php';
require_once __DIR__ . '/Core/helpers.php';

use Moothold\Core\Database;
use Moothold\Core\Moderation\AuditLog;
use Moothold\Core\Auth\User;
use Moothold\Core\Auth\AuthManager;
use Moothold\Core\Router;

/**
 * Ensure the user_groups and user_group_members JSON files exist.
 */
function admin_groups_ensure_tables(): void
{
    // Database::insert/select create the collections lazily.
}

/**
 * Handle GET /admin/groups
 */
Router::get('/admin/groups', function () {
    AuthManager::require_admin();
    admin_groups_ensure_tables();

    $db = Database::getInstance();
    $groups = $db->select('user_groups', [], []);
    $members = $db->select('user_group_members', [], []);

    // Build member counts per group
    $memberCounts = [];
    foreach ($members as $m) {
        $gid = (int)($m['group_id'] ?? 0);
        if (!isset($memberCounts[$gid])) $memberCounts[$gid] = 0;
        $memberCounts[$gid]++;
    }

    // Enrich groups with member_count and member_details (for the view)
    foreach ($groups as &$g) {
        $gid = (int)($g['id'] ?? 0);
        $g['member_count'] = $memberCounts[$gid] ?? 0;
        // Build member_details: list of [id, username]
        $g['member_details'] = [];
        foreach ($members as $m) {
            if ((int)($m['group_id'] ?? 0) === $gid) {
                $uid = (int)($m['user_id'] ?? 0);
                // Look up the username
                $user = User::find((string)$uid);
                $uname = $user !== null ? $user->username : "user{$uid}";
                $g['member_details'][] = ['id' => $uid, 'username' => $uname];
            }
        }
    }

    // Sort by name
    usort($groups, function ($a, $b) {
        return strcmp($a['name'] ?? '', $b['name'] ?? '');
    });

    // All users for the add-member form
    $allUsers = User::all();

    $error = null;
    $success = null;
    $flash = $_SESSION['flash'] ?? null;
    $_SESSION['flash'] = null;
    if ($flash) {
        if (isset($flash['error'])) $error = $flash['error'];
        if (isset($flash['success'])) $success = $flash['success'];
    }

    $pageTitle = 'User Groups';
    $adminActive = 'groups';
    $adminSubtitle = 'Organise members into groups with custom badges.';

    ob_start();
    require __DIR__ . '/Views/admin_groups.page.php';
    echo ob_get_clean();
});

/**
 * Handle POST /admin/groups/create
 */
Router::post('/admin/groups/create', function () {
    AuthManager::require_admin();
    admin_groups_ensure_tables();

    // CSRF validation
    $token = $_POST['csrf_token'] ?? '';
    if (!validate_csrf($token)) {
        http_response_code(403);
        echo 'Invalid CSRF token.';
        exit;
    }

    $name = trim($_POST['name'] ?? '');
    $colour = trim($_POST['colour'] ?? '');
    $badge = trim($_POST['badge'] ?? '');

    // Validate name
    if ($name === '') {
        $_SESSION['flash'] = ['error' => 'Group name is required.'];
        redirect('/admin/groups');
        exit;
    }
    if (mb_strlen($name) > 40) {
        $_SESSION['flash'] = ['error' => 'Group name must be 40 characters or fewer.'];
        redirect('/admin/groups');
        exit;
    }

    // Validate colour (must be #rrggbb)
    if (!preg_match('/^#[0-9a-fA-F]{6}$/', $colour)) {
        $_SESSION['flash'] = ['error' => 'Colour must be a valid hex colour (e.g. #FF5733).'];
        redirect('/admin/groups');
        exit;
    }

    // Validate badge length
    if (mb_strlen($badge) > 12) {
        $_SESSION['flash'] = ['error' => 'Badge text must be 12 characters or fewer.'];
        redirect('/admin/groups');
        exit;
    }

    $db = Database::getInstance();

    // Check duplicate
    $existing = $db->select('user_groups', [], ['name' => $name]);
    if (count($existing) > 0) {
        $_SESSION['flash'] = ['error' => "A group named '{$name}' already exists."];
        redirect('/admin/groups');
        exit;
    }

    // Insert (returns the created record with id)
    $newGroup = $db->insert('user_groups', [
        'name' => $name,
        'colour' => $colour,
        'badge_text' => $badge,
    ]);

    $groupId = (int)($newGroup['id'] ?? 0);
    $user = AuthManager::get_current_user();
    AuditLog::log('create_group', $user->username, "Created group '{$name}' (id {$groupId})");

    $_SESSION['flash'] = ['success' => "Group '{$name}' created successfully."];
    redirect('/admin/groups');
    exit;
});

/**
 * Handle POST /admin/groups/{id}/delete
 */
Router::post('/admin/groups/{id}/delete', function (array $params) {
    AuthManager::require_admin();
    admin_groups_ensure_tables();

    $groupId = (int)($params['id'] ?? 0);
    if ($groupId <= 0) {
        $_SESSION['flash'] = ['error' => 'Invalid group ID.'];
        redirect('/admin/groups');
        exit;
    }

    // CSRF validation
    $token = $_POST['csrf_token'] ?? '';
    if (!validate_csrf($token)) {
        http_response_code(403);
        echo 'Invalid CSRF token.';
        exit;
    }

    $db = Database::getInstance();

    // Get group name before deletion
    $row = $db->select('user_groups', [], ['id' => $groupId]);
    if (count($row) === 0) {
        $_SESSION['flash'] = ['error' => 'Group not found.'];
        redirect('/admin/groups');
        exit;
    }
    $name = $row[0]['name'];

    // Remove all members first
    $db->deleteWhere('user_group_members', ['group_id' => $groupId]);
    // Delete the group
    $db->deleteWhere('user_groups', ['id' => $groupId]);

    $user = AuthManager::get_current_user();
    AuditLog::log('delete_group', $user->username, "Deleted group '{$name}' (id {$groupId})");

    $_SESSION['flash'] = ['success' => "Group '{$name}' deleted."];
    redirect('/admin/groups');
    exit;
});

/**
 * Handle POST /admin/groups/{id}/members
 */
Router::post('/admin/groups/{id}/members', function (array $params) {
    AuthManager::require_admin();
    admin_groups_ensure_tables();

    $groupId = (int)($params['id'] ?? 0);
    if ($groupId <= 0) {
        $_SESSION['flash'] = ['error' => 'Invalid group ID.'];
        redirect('/admin/groups');
        exit;
    }

    // CSRF validation
    $token = $_POST['csrf_token'] ?? '';
    if (!validate_csrf($token)) {
        http_response_code(403);
        echo 'Invalid CSRF token.';
        exit;
    }

    $username = trim($_POST['username'] ?? '');
    if ($username === '') {
        $_SESSION['flash'] = ['error' => 'Username is required.'];
        redirect('/admin/groups');
        exit;
    }

    // Find user (User::find matches by username or ID)
    $user = User::find($username);
    if ($user === null) {
        $_SESSION['flash'] = ['error' => "Unknown user '{$username}'."];
        redirect('/admin/groups');
        exit;
    }

    $db = Database::getInstance();

    // Check already a member
    $existing = $db->select('user_group_members', [], [
        'group_id' => $groupId,
        'user_id'  => $user->id,
    ]);
    if (count($existing) > 0) {
        $_SESSION['flash'] = ['error' => "User '{$username}' is already in this group."];
        redirect('/admin/groups');
        exit;
    }

    $db->insert('user_group_members', ['group_id' => $groupId, 'user_id' => $user->id]);

    // Get group name
    $groupNameRow = $db->select('user_groups', [], ['id' => $groupId]);
    $groupName = count($groupNameRow) > 0 ? $groupNameRow[0]['name'] : "group {$groupId}";

    $currentUser = AuthManager::get_current_user();
    AuditLog::log('add_member', $currentUser->username, "Added user '{$username}' to group '{$groupName}'");

    $_SESSION['flash'] = ['success' => "User '{$username}' added to group '{$groupName}'."];
    redirect('/admin/groups');
    exit;
});

/**
 * Handle POST /admin/groups/{id}/members/remove
 */
Router::post('/admin/groups/{id}/members/remove', function (array $params) {
    AuthManager::require_admin();
    admin_groups_ensure_tables();

    $groupId = (int)($params['id'] ?? 0);
    if ($groupId <= 0) {
        $_SESSION['flash'] = ['error' => 'Invalid group ID.'];
        redirect('/admin/groups');
        exit;
    }

    // CSRF validation
    $token = $_POST['csrf_token'] ?? '';
    if (!validate_csrf($token)) {
        http_response_code(403);
        echo 'Invalid CSRF token.';
        exit;
    }

    $userId = (int)($_POST['user_id'] ?? 0);
    if ($userId <= 0) {
        $_SESSION['flash'] = ['error' => 'Invalid user ID.'];
        redirect('/admin/groups');
        exit;
    }

    $db = Database::getInstance();

    // Get username before removal (need to look up the user)
    $memberships = $db->select('user_group_members', [], ['group_id' => $groupId]);
    $username = null;
    foreach ($memberships as $mem) {
        if ((int)($mem['user_id'] ?? 0) === $userId) {
            $user = User::find((string)$userId);
            if ($user !== null) {
                $username = $user->username;
            }
            break;
        }
    }
    if ($username === null) {
        $_SESSION['flash'] = ['error' => 'User not found in this group.'];
        redirect('/admin/groups');
        exit;
    }

    $db->deleteWhere('user_group_members', ['group_id' => $groupId, 'user_id' => $userId]);

    // Get group name
    $groupNameRow = $db->select('user_groups', [], ['id' => $groupId]);
    $groupName = count($groupNameRow) > 0 ? $groupNameRow[0]['name'] : "group {$groupId}";

    $currentUser = AuthManager::get_current_user();
    AuditLog::log('remove_member', $currentUser->username, "Removed user '{$username}' from group '{$groupName}'");

    $_SESSION['flash'] = ['success' => "User '{$username}' removed from group '{$groupName}'."];
    redirect('/admin/groups');
    exit;
});
