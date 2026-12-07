<?php
/**
 * Moothold Forum — User Model
 * 
 * Represents a forum user with properties for:
 * - Identity: id, username, email
 * - Roles: admin, moderator, member
 * - Status: active, suspended, pending
 * - Timestamps: created_at, updated_at
 */

namespace Moothold\Core\Auth;

/**
 * Forum user entity.
 */
class User {
    public ?int $id = null;
    public string $username;
    public string $email;
    public string $password_hash;
    public string $role = 'member'; // admin, moderator, member
    public string $status = 'pending'; // active, suspended, pending
    public ?string $email_verified_at = null;
    public ?string $two_fa_secret = null;
    public ?string $avatar_url = null;
    public ?string $bio = null;
    public string $created_at;
    public ?string $updated_at = null;
    public ?int $last_login_at = null;
    public int $post_count = 0;
    public int $login_attempts = 0;
    public ?string $remember_token = null;

    private array $data = [];

    /**
     * Create a new User from an associative array.
     * @param array $data
     */
    public function __construct(array $data) {
        $this->id            = $data['id'] ?? null;
        $this->username      = $data['username'] ?? '';
        $this->email         = $data['email'] ?? '';
        $this->password_hash = $data['password_hash'] ?? '';
        $this->role          = $data['role'] ?? 'member';
        $this->status        = $data['status'] ?? 'active';
        $this->email_verified_at = $data['email_verified_at'] ?? null;
        $this->two_fa_secret = $data['two_fa_secret'] ?? null;
        $this->avatar_url    = $data['avatar_url'] ?? null;
        $this->bio           = $data['bio'] ?? null;
        $this->created_at    = $data['created_at'] ?? date('Y-m-d H:i:s');
        $this->updated_at    = $data['updated_at'] ?? null;
        $this->last_login_at = $data['last_login_at'] ?? null;
        $this->post_count    = $data['post_count'] ?? 0;
        $this->login_attempts = $data['login_attempts'] ?? 0;
        $this->remember_token = $data['remember_token'] ?? null;
        $this->data          = $data;
    }

    /**
     * Find a user by username or ID.
     * @param int|string $identifier Username or ID
     * @return User|null
     */
    public static function find($identifier): ?User {
        $storageDir = __DIR__ . '/../../../storage/data/';
        if (!is_dir($storageDir)) return null;

        $usersFile = $storageDir . 'users.json';
        $users = [];
        if (file_exists($usersFile)) {
            $users = json_decode(file_get_contents($usersFile), true) ?? [];
        }

        foreach ($users as $userData) {
            if (
                ($identifier === $userData['username'] && $userData['username']) ||
                ($identifier == $userData['id'])
            ) {
                return new User($userData);
            }
        }

        return null;
    }

    /**
     * Find a user by ID.
     * @param int $id
     * @return User|null
     */
    public static function findUserById(int $id): ?User {
        $storageDir = __DIR__ . '/../../../storage/data/';
        $usersFile = $storageDir . 'users.json';
        if (!file_exists($usersFile)) return null;

        $users = json_decode(file_get_contents($usersFile), true) ?? [];
        foreach ($users as $userData) {
            if (($userData['id'] ?? null) == $id) {
                return new User($userData);
            }
        }
        return null;
    }

    /**
     * Find a user by email.
     * @param string $email
     * @return User|null
     */
    public static function findByEmail(string $email): ?User {
        $storageDir = __DIR__ . '/../../../storage/data/';
        $usersFile = $storageDir . 'users.json';
        if (!file_exists($usersFile)) return null;

        $users = json_decode(file_get_contents($usersFile), true) ?? [];
        foreach ($users as $userData) {
            if (($userData['email'] ?? '') === $email) {
                return new User($userData);
            }
        }

        return null;
    }

    /**
     * Find a user by username or email.
     * @param string $identifier
     * @return User|null
     */
    public static function findByUsernameOrEmail(string $identifier): ?User {
        // Try as username first (same as find())
        $user = self::find($identifier);
        if ($user !== null) return $user;
        // Try as email
        return self::findByEmail($identifier);
    }

    /**
     * Get all users.
     * @return array
     */
    public static function all(): array {
        $storageDir = __DIR__ . '/../../../storage/data/';
        $usersFile = $storageDir . 'users.json';
        if (!file_exists($usersFile)) return [];

        $users = json_decode(file_get_contents($usersFile), true) ?? [];
        return array_map(fn($data) => new User($data), $users);
    }

    /**
     * Save this user to storage.
     * @return bool
     */
    public function save(): bool {
        $this->updated_at = date('Y-m-d H:i:s');

        $storageDir = __DIR__ . '/../../../storage/data/';
        $usersFile = $storageDir . 'users.json';
        $users = file_exists($usersFile) ? json_decode(file_get_contents($usersFile), true) ?? [] : [];

        // Update or add
        $found = false;
        foreach ($users as $i => $userData) {
            if (($this->id && $userData['id'] == $this->id) || ($userData['username'] ?? '') === $this->username) {
                $users[$i] = $this->toArray();
                $found = true;
                break;
            }
        }

        if (!$found) {
            $users[] = $this->toArray();
        }

        return file_put_contents($usersFile, json_encode($users, JSON_PRETTY_PRINT)) !== false;
    }

    /**
     * Delete this user from storage.
     * @return bool
     */
    public function delete(): bool {
        $storageDir = __DIR__ . '/../../../storage/data/';
        $usersFile = $storageDir . 'users.json';
        if (!file_exists($usersFile)) return false;

        $users = json_decode(file_get_contents($usersFile), true) ?? [];
        $users = array_filter($users, function($u) {
            return !($this->id && $u['id'] == $this->id) && ($u['username'] ?? '') !== $this->username;
        });
        $users = array_values($users);

        return file_put_contents($usersFile, json_encode($users, JSON_PRETTY_PRINT)) !== false;
    }

    /**
     * Convert to array.
     * @return array
     */
    public function toArray(): array {
        return [
            'id'               => $this->id,
            'username'         => $this->username,
            'email'            => $this->email,
            'password_hash'    => $this->password_hash,
            'role'             => $this->role,
            'status'           => $this->status,
            'email_verified_at' => $this->email_verified_at,
            'two_fa_secret'    => $this->two_fa_secret,
            'avatar_url'       => $this->avatar_url,
            'bio'              => $this->bio,
            'created_at'       => $this->created_at,
            'updated_at'       => $this->updated_at,
            'last_login_at'    => $this->last_login_at,
            'post_count'       => $this->post_count,
            'login_attempts'   => $this->login_attempts,
            'remember_token'   => $this->remember_token,
        ];
    }

    /**
     * Check if user is an admin.
     * @return bool
     */
    public function isAdmin(): bool {
        return $this->role === 'admin';
    }

    /**
     * Check if user is a moderator or admin.
     * @return bool
     */
    public function isModerator(): bool {
        return in_array($this->role, ['admin', 'moderator']);
    }

    /**
     * Check if user is active.
     * @return bool
     */
    public function isActive(): bool {
        return $this->status === 'active';
    }

    /**
     * Check if user is suspended.
     * @return bool
     */
    public function isSuspended(): bool {
        if ($this->status === 'suspended' && $this->id) {
            require_once __DIR__ . '/../Suspension.php';
            if (\Moothold\Core\Suspension::isExpired((int)$this->id)) { return false; }
        }
        return in_array($this->status, ['suspended', 'banned'], true);
    }

    /**
     * Check if user has verified their email.
     * @return bool
     */
    public function isEmailVerified(): bool {
        return $this->email_verified_at !== null && $this->email_verified_at !== '';
    }

    /**
     * Check if 2FA is enabled.
     * @return bool
     */
    public function has2FA(): bool {
        return $this->two_fa_secret !== null && $this->two_fa_secret !== '';
    }

    /**
     * Verify a plain-text password against the stored hash.
     * @param string $password
     * @return bool
     */
    public function verifyPassword(string $password): bool {
        return password_verify($password, $this->password_hash);
    }

    /**
     * Increment post count.
     * @return $this
     */
    public function incrementPosts(): self {
        $this->post_count++;
        return $this;
    }

    /**
     * Increment login attempts.
     * @return $this
     */
    public function incrementLoginAttempts(): self {
        $this->login_attempts++;
        return $this;
    }

    /**
     * Reset login attempts.
     * @return $this
     */
    public function resetLoginAttempts(): self {
        $this->login_attempts = 0;
        return $this;
    }

    /**
     * Find a user by remember token.
     * @param string $token
     * @return User|null
     */
    public static function findByRememberToken(string $token): ?User
    {
        $storageDir = __DIR__ . '/../../../storage/data/';
        $usersFile = $storageDir . 'users.json';
        if (!file_exists($usersFile)) return null;

        $users = json_decode(file_get_contents($usersFile), true) ?? [];
        foreach ($users as $userData) {
            if (($userData['remember_token'] ?? '') === $token) {
                return new User($userData);
            }
        }

        return null;
    }

    /**
     * Set the remember token for this user.
     * @param string $token
     * @return $this
     */
    public function setRememberToken(string $token): self
    {
        $this->remember_token = $token;
        return $this;
    }
}