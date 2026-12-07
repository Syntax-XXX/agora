<?php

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
 * Handle GET /admin/users/{id}/edit
 */
Router::get('/admin/users/{id}/edit', function (array $params) {
    AuthManager::require_admin();
    
    $id = (int)$params['id'];
    $u = Moothold\Core\Auth\User::findUserById($id);
    
    if ($u === null) {
        http_response_code(404);
        echo 'User not found.';
        exit;
    }
    
    // Set flash messages
    $error = $_SESSION['flash']['error'] ?? null;
    $success = $_SESSION['flash']['success'] ?? null;
    
    if ($error !== null) {
        $_SESSION['flash'] = [];
    } else if ($success !== null) {
        $_SESSION['flash'] = [];
    }
    
    $values = [
        'username' => $u->username,
        'email' => $u->email,
        'bio' => $u->bio ?? ''
    ];
    
    $pageTitle = 'Edit user';
    $adminActive = 'users';
    $adminSubtitle = 'Edit profile of ' . $u->username;
    
    ob_start();
    require __DIR__ . '/Views/admin_user_edit.page.php';
    echo ob_get_clean();
});

/**
 * Handle POST /admin/users/{id}/edit
 */
Router::post('/admin/users/{id}/edit', function (array $params) {
    AuthManager::require_admin();
    
    // CSRF validation
    $token = $_POST['csrf_token'] ?? '';
    if (!validate_csrf($token)) {
        http_response_code(403);
        echo 'Invalid CSRF token.';
        exit;
    }
    
    $id = (int)$params['id'];
    $u = Moothold\Core\Auth\User::findUserById($id);
    
    if ($u === null) {
        http_response_code(404);
        echo 'User not found.';
        exit;
    }
    
    // Extract and sanitize POST data
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $bio = trim($_POST['bio'] ?? '');
    
    // Validate username
    if (!preg_match('/^[A-Za-z0-9_.-]{3,30}$/', $username)) {
        $_SESSION['flash'] = ['error' => 'Invalid username (3-30 letters, digits, _ . -).'];
        // Re-render the form with submitted values
        return;
    }
    
    // Validate email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['flash'] = ['error' => 'Invalid email address.'];
        // Re-render the form with submitted values
        return;
    }
    
    // Validate bio length
    if (mb_strlen($bio) > 500) {
        $_SESSION['flash'] = ['error' => 'Bio is too long (max 500).'];
        // Re-render the form with submitted values
        return;
    }
    
    // Check if username is already taken by another user
    $existingUser = Moothold\Core\Auth\User::find($username);
    if ($existingUser !== null && $existingUser->id !== $u->id) {
        $_SESSION['flash'] = ['error' => 'Username is already taken.'];
        // Re-render the form with submitted values
        return;
    }
    
    // Check if email is already taken by another user
    $existingEmail = Moothold\Core\Auth\User::findByEmail($email);
    if ($existingEmail !== null && $existingEmail->id !== $u->id) {
        $_SESSION['flash'] = ['error' => 'Email is already taken.'];
        // Re-render the form with submitted values
        return;
    }
    
    // Update user data
    $u->username = $username;
    $u->email = $email;
    $u->bio = $bio;
    
    $u->save();
    
    // Log audit
    $currentUser = AuthManager::get_current_user();
    AuditLog::log('edit_user', $currentUser->username, "Edited profile of user {id}"
        . " (from {old_username} to {new_username}, from {old_email} to {new_email})");
    
    // Set success message
    $_SESSION['flash'] = ['success' => 'Profile saved.'];
    
    // Re-render the edit view with success message
    return;
});