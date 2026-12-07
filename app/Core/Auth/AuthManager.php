<?php
/**
 * Moothold Forum — Authentication Manager
 * 
 * Handles local user authentication: register, login, logout,
 * password hashing, session management, email verification.
 * 
 * Uses the framework's Auth facade if available, otherwise
 * falls back to a lightweight file-based auth layer.
 */

namespace Moothold\Core\Auth;

class AuthManager
{
    /** @var \Moothold\Core\Auth\User|null */
    private static ?User $currentUser = null;

    /** @var bool */
    private static bool $isAuthenticated = false;

    /** @var string */
    private const SESSION_PREFIX = 'moothold_';

    /**
     * Get the currently logged-in user, or null.
     * 
     * @return User|null
     */
    /** End the session and forget remember tokens of a suspended/banned user (REVIEW 48). */
    private static function dropSession(): void
    {
        if (self::$currentUser !== null && self::$currentUser->remember_token) {
            self::$currentUser->remember_token = null;
            self::$currentUser->save();
        }
        self::$currentUser = null;
        self::$isAuthenticated = false;
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
        if (isset($_COOKIE[self::SESSION_PREFIX . 'remember']) && !headers_sent()) {
            setcookie(self::SESSION_PREFIX . 'remember', '', ['expires' => time() - 86400, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
        }
    }

    public static function get_current_user(): ?User
    {
        if (self::$isAuthenticated && self::$currentUser !== null) {
            if (!self::$currentUser->isSuspended()) {
                return self::$currentUser;
            }
            self::dropSession();
            return null;
        }

        // Try to load from session
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $userId = $_SESSION[self::SESSION_PREFIX . 'user_id'] ?? null;
        if ($userId !== null) {
            self::$currentUser = User::find($userId);
            if (self::$currentUser !== null && self::$currentUser->isSuspended()) {
                self::dropSession();
                return null;
            }
            if (self::$currentUser !== null) {
                self::$isAuthenticated = true;
                return self::$currentUser;
            }
        }

        // Try remember me cookie
        $rememberCookie = $_COOKIE[self::SESSION_PREFIX . 'remember'] ?? null;
        if ($rememberCookie) {
            self::$currentUser = User::findByRememberToken($rememberCookie);
            if (self::$currentUser !== null && self::$currentUser->isSuspended()) {
                self::dropSession();
                return null;
            }
            if (self::$currentUser !== null) {
                self::$isAuthenticated = true;
                return self::$currentUser;
            }
        }

        return null;
    }

    /**
     * Get the current user's ID, or null if not authenticated.
     * 
     * @return int|null
     */
    public static function get_current_user_id(): ?int
    {
        $user = self::get_current_user();
        return $user?->id;
    }

    /**
     * Authenticate a user with username/email and password.
     * 
     * @param string $identifier username or email
     * @param string $password plain text password
     * @return User|null
     */
    public static function attempt(string $identifier, string $password): ?User
    {
        $user = User::findByUsernameOrEmail($identifier);
        if ($user === null || !$user->verifyPassword($password)) {
            return null;
        }

        if ($user->isSuspended() || $user->status === 'pending') {
            return null;
        }

        self::login($user);
        return $user;
    }

    /**
     * Login a user and create a session.
     * 
     * @param User $user
     * @param bool $remember
     */
    public static function login(User $user, bool $remember = false): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        // Regenerate session ID to prevent session fixation
        if (session_id() === '') {
            session_regenerate_id(true);
        }

        $_SESSION[self::SESSION_PREFIX . 'user_id'] = $user->id;
        $_SESSION[self::SESSION_PREFIX . 'logged_in_at'] = time();
        $_SESSION[self::SESSION_PREFIX . 'csrf_token'] = bin2hex(random_bytes(32));
        $user->last_login_at = time();
        try { $user->save(); } catch (\Throwable $e) { /* stats only */ }

        // Remember me cookie (30 days)
        if ($remember) {
            $token = bin2hex(random_bytes(32));
            $user->setRememberToken($token);
            setcookie(self::SESSION_PREFIX . 'remember', $token, [
                'expires' => time() + (30 * 86400),
                'path' => '/',
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }

        self::$currentUser = $user;
        self::$isAuthenticated = true;
    }

    /**
     * Log out the current user.
     */
    public static function logout(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        // Clear session
        $_SESSION = [];
        session_destroy();

        // Clear remember cookie
        if (isset($_COOKIE[self::SESSION_PREFIX . 'remember'])) {
            setcookie(self::SESSION_PREFIX . 'remember', '', [
                'expires' => time() - 86400,
                'path' => '/',
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }

        self::$currentUser = null;
        self::$isAuthenticated = false;
    }

    /**
     * Check if the user is authenticated.
     * This ensures the session is checked by calling get_current_user().
     * 
     * @return bool
     */
    public static function is_authenticated(): bool
    {
        if (self::$isAuthenticated && self::$currentUser !== null) {
            return true;
        }
        // Force session check
        return self::get_current_user() !== null;
    }

    /**
     * Require the user to be logged in, redirect to login otherwise.
     * 
     * @param string|null $redirectUrl URL to redirect to after login
     */
    public static function require_login(?string $redirectUrl = null): void
    {
        if (self::is_authenticated()) {
            return;
        }

        $loginUrl = '/login';
        if ($redirectUrl && $redirectUrl !== '/login') {
            $loginUrl .= '?redirect=' . urlencode($redirectUrl);
        }

        header('Location: ' . $loginUrl, true, 302);
        exit;
    }

    /**
     * Require admin access.
     */
    public static function require_admin(): void
    {
        $user = self::get_current_user();
        if ($user === null || !$user->isAdmin()) {
            abort(403, 'Administrators only.');
        }
    }

    /**
     * Register a new user.
     * 
     * @param array $data ['username', 'email', 'password', 'password_confirmation']
     * @return User The created user
     */
    public static function register(array $data): User
    {
        // Validate
        $errors = [];
        if (empty($data['username'])) $errors[] = 'username_required';
        if (empty($data['email'])) $errors[] = 'email_required';
        if (empty($data['password'])) $errors[] = 'password_required';
        if (isset($data['password']) && isset($data['password_confirmation']) && $data['password'] !== $data['password_confirmation']) {
            $errors[] = 'password_mismatch';
        }

        if (!empty($errors)) {
            throw new \InvalidArgumentException('Validation failed: ' . implode(', ', $errors));
        }

        // Check uniqueness
        if (User::find($data['username']) !== null) {
            throw new \InvalidArgumentException('Username taken');
        }
        if (User::findByEmail($data['email']) !== null) {
            throw new \InvalidArgumentException('Email already registered');
        }

        // Create user
        $user = new User([
            'username' => $data['username'],
            'email' => $data['email'],
            'password_hash' => password_hash($data['password'], PASSWORD_BCRYPT, ['cost' => 12]),
            'role' => 'member',
        ]);
        $user->save();

        return $user;
    }

    /**
     * Check if the user is an administrator.
     * 
     * @return bool
     */
    public static function is_admin(): bool
    {
        $user = self::get_current_user();
        return $user !== null && $user->isAdmin();
    }

    /**
     * Check if the user is a moderator.
     * 
     * @return bool
     */
    public static function is_moderator(): bool
    {
        $user = self::get_current_user();
        return $user !== null && $user->isModerator();
    }

    /**
     * Check if the user is a guest (not logged in).
     * 
     * @return bool
     */
    public static function is_guest(): bool
    {
        return !self::$isAuthenticated;
    }
}
