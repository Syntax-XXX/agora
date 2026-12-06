<?php
/**
 * Moothold Forum — Rate Limiter
 * 
 * Simple file-based rate limiter using storage/cache/.
 * Tracks failed login attempts, registration attempts, and POST frequency.
 * 
 * Storage: files named {prefix}_{hash} in storage/cache/rate_limit/
 * 
 * Usage:
 *   $limiter = new RateLimiter();
 *   $limiter->check('login_' . $ip, 5, 900); // 5 attempts per 15 minutes
 */

namespace Moothold\Security;

class RateLimiter
{
    /** @var string */
    private const CACHE_DIR = '/cache/rate_limit/';

    /**
     * Check if a key has exceeded the rate limit.
     * 
     * @param string $key Unique identifier (e.g., 'login_192.168.1.1')
     * @param int $maxAttempts Maximum allowed attempts
     * @param int $windowSeconds Time window in seconds (e.g., 900 for 15 minutes)
     * @return true|null Returns true if rate limit exceeded, null otherwise
     */
    public static function check(string $key, int $maxAttempts, int $windowSeconds): bool|null
    {
        $filePath = __DIR__ . '/../../storage' . self::CACHE_DIR . self::sanitizeFilename($key);

        if (!is_dir(dirname($filePath))) {
            mkdir(dirname($filePath), 0700, true);
        }

        $now = time();
        $windowStart = $now - $windowSeconds;

        // Read existing attempts
        $attempts = [];
        if (file_exists($filePath)) {
            $data = @file_get_contents($filePath);
            if ($data) {
                $attempts = @json_decode($data, true) ?? [];
            }
        }

        // Filter out attempts outside the window
        $attempts = array_values(array_filter($attempts, fn($t) => $t > $windowStart));

        // Check limit
        if (count($attempts) >= $maxAttempts) {
            // Write back cleaned data
            file_put_contents($filePath, json_encode($attempts));
            return true;
        }

        // Record this attempt
        $attempts[] = $now;
        file_put_contents($filePath, json_encode($attempts));

        return null;
    }

    /**
     * Increment the attempt counter for a key.
     * 
     * @param string $key
     * @param int $windowSeconds
     * @return int Current attempt count
     */
    public static function increment(string $key, int $windowSeconds = 900): int
    {
        $filePath = __DIR__ . '/../../storage' . self::CACHE_DIR . self::sanitizeFilename($key);

        if (!is_dir(dirname($filePath))) {
            mkdir(dirname($filePath), 0700, true);
        }

        $now = time();
        $windowStart = $now - $windowSeconds;

        $attempts = [];
        if (file_exists($filePath)) {
            $data = @file_get_contents($filePath);
            if ($data) {
                $attempts = @json_decode($data, true) ?? [];
            }
        }

        // Filter out old attempts
        $attempts = array_values(array_filter($attempts, fn($t) => $t > $windowStart));
        $attempts[] = $now;

        file_put_contents($filePath, json_encode($attempts));
        return count($attempts);
    }

    /**
     * Reset the rate limit for a key.
     * 
     * @param string $key
     */
    public static function reset(string $key): void
    {
        $filePath = __DIR__ . '/../../storage' . self::CACHE_DIR . self::sanitizeFilename($key);
        if (file_exists($filePath)) {
            unlink($filePath);
        }
    }

    /**
     * Get the remaining attempts for a key.
     * 
     * @param string $key
     * @param int $maxAttempts
     * @param int $windowSeconds
     * @return int Remaining attempts
     */
    public static function remaining(string $key, int $maxAttempts, int $windowSeconds = 900): int
    {
        $filePath = __DIR__ . '/../../storage' . self::CACHE_DIR . self::sanitizeFilename($key);

        $now = time();
        $windowStart = $now - $windowSeconds;

        $attempts = [];
        if (file_exists($filePath)) {
            $data = @file_get_contents($filePath);
            if ($data) {
                $attempts = @json_decode($data, true) ?? [];
            }
        }

        $attempts = array_values(array_filter($attempts, fn($t) => $t > $windowStart));
        return max(0, $maxAttempts - count($attempts));
    }

    /**
     * Clean up expired rate limit files (run periodically via cron).
     */
    public static function cleanup(): void
    {
        $dir = __DIR__ . '/../../storage' . self::CACHE_DIR;
        if (!is_dir($dir)) {
            return;
        }

        foreach (scandir($dir) as $file) {
            if ($file === '.' || $file === '..') {
                continue;
            }
            $filePath = $dir . '/' . $file;
            // Delete files older than 24 hours
            if (time() - filemtime($filePath) > 86400) {
                unlink($filePath);
            }
        }
    }

    /**
     * Sanitize a filename for rate limit storage.
     * 
     * @param string $key
     * @return string
     */
    private static function sanitizeFilename(string $key): string
    {
        // Replace non-alphanumeric chars with underscore, hash the result
        $sanitized = preg_replace('/[^a-zA-Z0-9_-]/', '_', $key);
        return md5($sanitized) . '.json';
    }
}
