<?php
namespace Moothold\Core;

/** Registration + posting safety (SPEC A3 invites, A4): invite codes, word filter, link limits. */
class Safety
{
    private static function file(): string { return __DIR__ . '/../../storage/data/invites.json'; }

    /** @return array<int,array> */
    public static function invites(): array
    {
        $f = self::file();
        return is_file($f) ? (json_decode((string)file_get_contents($f), true) ?: []) : [];
    }

    private static function saveInvites(array $list): void
    {
        $f = self::file();
        if (!is_dir(dirname($f))) { mkdir(dirname($f), 0775, true); }
        file_put_contents($f, json_encode(array_values($list), JSON_PRETTY_PRINT), LOCK_EX);
    }

    /** Create an invite. $maxUses 0 = unlimited; $days 0 = never expires. Returns the invite. */
    public static function createInvite(int $maxUses, int $days, string $note = ''): array
    {
        $list = self::invites();
        $inv = ['code' => bin2hex(random_bytes(8)), 'max_uses' => max(0, $maxUses), 'uses' => 0,
                'expires_at' => $days > 0 ? date('Y-m-d H:i:s', time() + $days * 86400) : null,
                'note' => mb_substr(trim(strip_tags($note)), 0, 80), 'created_at' => date('Y-m-d H:i:s')];
        $list[] = $inv;
        self::saveInvites($list);
        return $inv;
    }

    public static function revokeInvite(string $code): void
    {
        self::saveInvites(array_filter(self::invites(), fn($i) => !hash_equals($i['code'], $code)));
    }

    /** True when the code exists, is not expired and not used up. */
    public static function inviteValid(string $code): bool
    {
        foreach (self::invites() as $i) {
            if (hash_equals($i['code'], $code)) {
                if ($i['expires_at'] && strtotime($i['expires_at']) < time()) { return false; }
                return $i['max_uses'] === 0 || $i['uses'] < $i['max_uses'];
            }
        }
        return false;
    }

    /** Count one use. Call only after inviteValid() and a successful registration. */
    public static function consumeInvite(string $code): void
    {
        $list = self::invites();
        foreach ($list as &$i) { if (hash_equals($i['code'], $code)) { $i['uses']++; } }
        unset($i);
        self::saveInvites($list);
    }

    /** First banned word/phrase (one per line in $wordList, case-insensitive) contained in $text, or null. */
    public static function bannedWord(string $text, string $wordList): ?string
    {
        foreach (preg_split('/\R/', $wordList) as $w) {
            $w = trim($w);
            if ($w !== '' && mb_stripos($text, $w) !== false) { return $w; }
        }
        return null;
    }

    public static function linkCount(string $text): int
    {
        return preg_match_all('~(?:https?://|www\.)\S+~i', $text);
    }
}
