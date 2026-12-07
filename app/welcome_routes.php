<?php
/** M15 welcome screen: onboarding for new members. */
require_once __DIR__ . '/Core/helpers.php';
require_once __DIR__ . '/Core/Auth/AuthManager.php';

use Moothold\Core\Auth\AuthManager;
use Moothold\Core\Database;
use Moothold\Core\Router;

/** Route GET /welcome: new-member onboarding screen. */
Router::get('/welcome', function ($params = []) {
    $user = AuthManager::get_current_user();
    if (!$user) {
        header('Location: /login');
        exit;
    }

    $pageTitle = 'Welcome';
    $lang = moothold_lang();
    $viewSlots = [];
    $user = AuthManager::get_current_user();

    $steps = [
        [
            'title' => 'Add an avatar',
            'text' => 'Upload a photo to represent you.',
            'href' => '/settings',
            'done' => !empty($user->avatar_url)
        ],
        [
            'title' => 'Choose how you are notified',
            'text' => 'Set up notification preferences for threads and posts.',
            'href' => '/settings/notifications',
            'done' => false
        ],
        [
            'title' => 'Say hello',
            'text' => 'Post your first message to start participating.',
            'href' => '/new',
            'done' => Database::getInstance()->select('posts', [], ['user_id' => $user->id]) !== []
        ]
    ];

    require __DIR__ . '/Views/welcome.page.php';
});