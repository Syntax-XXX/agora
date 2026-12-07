<?php
namespace Moothold\Core;

class Suspension {
    private const FILE_PATH = __DIR__.'/../../storage/data/suspensions.json';

    public static function set(int $userId, string $reason, ?int $until): void {
        $data = self::load();
        $data[$userId] = [
            'reason' => $reason,
            'until' => $until,
            'at' => time()
        ];
        self::save($data);
    }

    public static function get(int $userId): ?array {
        $data = self::load();
        return $data[$userId] ?? null;
    }

    public static function clear(int $userId): void {
        $data = self::load();
        unset($data[$userId]);
        self::save($data);
    }

    public static function isExpired(int $userId): bool {
        $entry = self::get($userId);
        if (!$entry) {
            return false;
        }
        return $entry['until'] !== null && $entry['until'] <= time();
    }

    private static function load(): array {
        $path = self::FILE_PATH;
        $dir = dirname($path);
        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }
        $content = @file_get_contents($path);
        if ($content === false) {
            return [];
        }
        $data = json_decode($content, true);
        if (!is_array($data)) {
            return [];
        }
        return $data;
    }

    private static function save(array $data): void {
        $path = self::FILE_PATH;
        $json = json_encode($data, JSON_PRETTY_PRINT);
        file_put_contents($path, $json, LOCK_EX);
    }
}