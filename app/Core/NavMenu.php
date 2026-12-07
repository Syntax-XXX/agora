<?php
namespace Moothold\Core;

/** Custom navigation links (SPEC A1), stored in storage/app.config.json under "nav_links". */
class NavMenu
{
    public const MAX = 12;

    /** Keep only valid ['label','url'] entries: relative path or http(s) URL, label stripped of tags. */
    public static function sanitize(array $items): array
    {
        $out = [];
        foreach ($items as $it) {
            if (!is_array($it)) { continue; }
            $label = mb_substr(trim(strip_tags((string)($it['label'] ?? ''))), 0, 40);
            $url = trim((string)($it['url'] ?? ''));
            if ($label === '' || $url === '' || str_starts_with($url, '//')) { continue; }
            if (!preg_match('#^(/[A-Za-z0-9._~!$&\'()*+,;=:@%/?\#-]*|https?://[^\s<>"\']+)$#', $url)) { continue; }
            $out[] = ['label' => $label, 'url' => $url];
            if (count($out) >= self::MAX) { break; }
        }
        return $out;
    }

    private static function file(): string { return dirname(__DIR__, 2) . '/storage/app.config.json'; }

    public static function load(): array
    {
        $f = self::file();
        if (!is_file($f)) { return []; }
        $cfg = json_decode((string)file_get_contents($f), true) ?: [];
        return self::sanitize((array)($cfg['nav_links'] ?? []));
    }

    public static function save(array $items): void
    {
        $f = self::file();
        $cfg = is_file($f) ? (json_decode((string)file_get_contents($f), true) ?: []) : [];
        $cfg['nav_links'] = self::sanitize($items);
        file_put_contents($f, json_encode($cfg, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), LOCK_EX);
    }
}
