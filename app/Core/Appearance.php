<?php
namespace Moothold\Core;

/** Theme customizer settings (REVIEW/SPEC A1): stored in storage/app.config.json under key "appearance". */
class Appearance
{
    public const RADIUS = ['sharp' => ['2px', '3px'], 'default' => ['6px', '10px'], 'round' => ['10px', '18px']];
    public const DENSITY = ['comfortable', 'compact'];

    public static function defaults(): array
    {
        return ['accent' => '#1F6F5C', 'accent_dark' => '#4DB394', 'radius' => 'default', 'density' => 'comfortable',
                'footer_text' => '', 'tagline' => '', 'custom_css' => ''];
    }

    /** Validate + normalise posted values. Returns [settings, errors]. */
    public static function sanitize(array $in, array $current = []): array
    {
        $out = array_merge(self::defaults(), $current);
        $err = [];
        foreach (['accent', 'accent_dark'] as $k) {
            if (isset($in[$k])) {
                if (preg_match('/^#[0-9a-fA-F]{6}$/', (string)$in[$k])) { $out[$k] = strtoupper($in[$k]); }
                else { $err[] = "Invalid colour for $k."; }
            }
        }
        if (isset($in['radius'])) { $out['radius'] = isset(self::RADIUS[$in['radius']]) ? $in['radius'] : 'default'; }
        if (isset($in['density'])) { $out['density'] = in_array($in['density'], self::DENSITY, true) ? $in['density'] : 'comfortable'; }
        foreach (['footer_text' => 300, 'tagline' => 160] as $k => $max) {
            if (isset($in[$k])) { $out[$k] = mb_substr(trim(strip_tags((string)$in[$k])), 0, $max); }
        }
        if (isset($in['custom_css'])) {
            $css = trim((string)$in['custom_css']);
            $e = self::cssError($css);
            if ($e) { $err[] = $e; } else { $out['custom_css'] = $css; }
        }
        return [$out, $err];
    }

    /** Returns an error message when the custom CSS is unsafe/invalid, otherwise null. */
    public static function cssError(string $css): ?string
    {
        if (strlen($css) > 20000) { return 'Custom CSS is too long (max 20 000 characters).'; }
        if (preg_match('/<\s*\/?\s*(style|script)|@import|expression\s*\(|javascript:|behaviou?r\s*:|-moz-binding|url\s*\(\s*[\'"]?\s*(https?:|\/\/|data:text|javascript)/i', $css)) {
            return 'Custom CSS may not contain @import, external url(), scripts or HTML.';
        }
        if (strpos($css, '\\') !== false || strpos($css, '/*') !== false || strpos($css, '*/') !== false) {
            return 'Custom CSS may not contain backslash escapes or comments.';
        }
        if (preg_match('/image-set\s*\(|(?<![a-z-])(image|cross-fade|element|src)\s*\(|@import|@namespace|:\/\//i', $css)) {
            return 'Custom CSS may not contain @import, image-set() or external references.';
        }
        if (preg_match_all('/url\s*\(\s*([^)]*)\)/i', $css, $m)) {
            foreach ($m[1] as $u) {
                $u = trim($u, " \t\r\n'\"");
                if (!preg_match('#^/(media|assets)/[A-Za-z0-9._/-]*$#', $u) || strpos($u, '..') !== false) {
                    return 'Custom CSS url() may only point to /media/ or /assets/.';
                }
            }
        }
        if (substr_count($css, '{') !== substr_count($css, '}')) { return 'Custom CSS has unbalanced braces.'; }
        return null;
    }

    /** CSS block injected into every page head. */
    public static function css(array $cfg): string
    {
        $a = array_merge(self::defaults(), (array)($cfg['appearance'] ?? []));
        [$rc, $rp] = self::RADIUS[$a['radius']] ?? self::RADIUS['default'];
        $css = ':root{--accent:' . $a['accent'] . ';--radius-control:' . $rc . ';--radius-panel:' . $rp . ';'
             . '--accent-soft:color-mix(in srgb,' . $a['accent'] . ' 12%,var(--surface));}'
             . '[data-theme="dark"]{--accent:' . $a['accent_dark'] . ';--accent-soft:color-mix(in srgb,' . $a['accent_dark'] . ' 18%,var(--surface));}';
        if ($a['density'] === 'compact') { $css .= ':root{--space-4:12px;--space-3:9px;--space-5:16px;}'; }
        $css .= $a['custom_css'];
        return str_replace('</', '<\/', $css);
    }

    /** Relative luminance contrast ratio of two #rrggbb colours. */
    public static function contrast(string $a, string $b): float
    {
        $l = function (string $h): float {
            $c = array_map(fn($x) => hexdec($x) / 255, str_split(ltrim($h, '#'), 2));
            $c = array_map(fn($v) => $v <= 0.03928 ? $v / 12.92 : pow(($v + 0.055) / 1.055, 2.4), $c);
            return 0.2126 * $c[0] + 0.7152 * $c[1] + 0.0722 * $c[2];
        };
        [$x, $y] = [$l($a), $l($b)];
        return (max($x, $y) + 0.05) / (min($x, $y) + 0.05);
    }
}
