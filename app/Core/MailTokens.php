<?php
/**
 * Moothold Forum — Mail Tokens
 *
 * Single-use tokens for email verification and password reset.
 * Hash of token stored (never the token itself).
 * Type 'reset' expiry 1h, 'verify' expiry 48h.
 * consume() deletes the token after successful validation.
 */

namespace Moothold\Core;

class MailTokens
{
    private const FILE = 'mail_tokens.json';

    private static function path(): string
    {
        return dirname(__DIR__, 2) . '/storage/data/' . self::FILE;
    }

    private static function load(): array
    {
        $file = self::path();
        if (!is_file($file)) {
            return [];
        }
        $data = json_decode(file_get_contents($file), true);
        return is_array($data) ? $data : [];
    }

    private static function save(array $tokens): void
    {
        $dir = dirname(self::path());
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        file_put_contents(self::path(), json_encode($tokens, JSON_PRETTY_PRINT), LOCK_EX);
    }

    /**
     * Create a new token for a user.
     * @param int    $userId  User ID
     * @param string $type    'reset' (1h) or 'verify' (48h)
     * @return string         The plain token (only returned once, caller must send it)
     */
    public static function create(int $userId, string $type): string
    {
        $validTypes = ['reset' => 3600, 'verify' => 172800]; // 1h, 48h
        if (!isset($validTypes[$type])) {
            throw new \InvalidArgumentException("Invalid token type: $type");
        }

        $token = bin2hex(random_bytes(32));
        $hash = hash('sha256', $token);

        $tokens = self::load();
        $tokens[] = [
            'hash'        => $hash,
            'user_id'     => $userId,
            'type'        => $type,
            'created_at'  => time(),
            'expires_at'  => time() + $validTypes[$type],
        ];

        self::save($tokens);
        return $token;
    }

    /**
     * Validate and consume a token.
     * @param string $token  Plain token from URL
     * @param string $type   Expected type ('reset' or 'verify')
     * @return int|null      User ID if valid and consumed, null otherwise
     */
    public static function consume(string $token, string $type): ?int
    {
        $hash = hash('sha256', $token);
        $tokens = self::load();
        $now = time();

        foreach ($tokens as $i => $t) {
            if (!hash_equals($t['hash'] ?? '', $hash)) {
                continue;
            }
            if (($t['type'] ?? '') !== $type) {
                continue;
            }
            if (($t['expires_at'] ?? 0) < $now) {
                // Expired - remove it
                unset($tokens[$i]);
                self::save(array_values($tokens));
                return null;
            }

            $userId = (int)($t['user_id'] ?? 0);
            // Remove the token (single-use)
            unset($tokens[$i]);
            self::save(array_values($tokens));
            return $userId;
        }

        return null;
    }

    /**
     * Check if a token is valid without consuming it.
     * @param string $token
     * @param string $type
     * @return int|null
     */
    public static function check(string $token, string $type): ?int
    {
        $hash = hash('sha256', $token);
        $tokens = self::load();
        $now = time();

        foreach ($tokens as $t) {
            if (!hash_equals($t['hash'] ?? '', $hash)) {
                continue;
            }
            if (($t['type'] ?? '') !== $type) {
                continue;
            }
            if (($t['expires_at'] ?? 0) < $now) {
                return null;
            }
            return (int)($t['user_id'] ?? 0);
        }

        return null;
    }

    /**
     * Clean up expired tokens.
     * @return int Number of removed tokens
     */
    public static function cleanup(): int
    {
        $tokens = self::load();
        $now = time();
        $before = count($tokens);
        $tokens = array_filter($tokens, fn($t) => ($t['expires_at'] ?? 0) >= $now);
        self::save(array_values($tokens));
        return $before - count($tokens);
    }
}
