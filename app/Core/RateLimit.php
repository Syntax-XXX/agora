<?php
namespace Moothold\Core;

/** Tiny file-based sliding-window rate limiter (storage/ratelimit/). Used for login, register, password reset. */
final class RateLimit
{
    private static function file(string $bucket, string $key): string
    {
        $dir = dirname(__DIR__, 2) . '/storage/ratelimit';
        if (!is_dir($dir)) { @mkdir($dir, 0775, true); }
        return $dir . '/' . preg_replace('/[^a-z_]/', '', $bucket) . '-' . hash('sha256', $key) . '.json';
    }

    /** @return int[] timestamps still inside the window */
    private static function load(string $f, int $window): array
    {
        $t = is_file($f) ? (json_decode((string)file_get_contents($f), true) ?: []) : [];
        $min = time() - $window;
        return array_values(array_filter($t, fn($x) => is_int($x) && $x > $min));
    }

    public static function tooMany(string $bucket, string $key, int $max, int $window): bool
    {
        return count(self::load(self::file($bucket, $key), $window)) >= $max;
    }

    public static function hit(string $bucket, string $key, int $window): void
    {
        $f = self::file($bucket, $key);
        $t = self::load($f, $window);
        $t[] = time();
        file_put_contents($f, json_encode($t), LOCK_EX);
    }

    public static function clear(string $bucket, string $key): void
    {
        @unlink(self::file($bucket, $key));
    }

    public static function ip(): string
    {
        return (string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
    }
}
