<?php
declare(strict_types=1);

namespace Moothold\Core;

/** Semver constraint checks (^, ~, >=, <=, >, <, =, exact, ||, space = AND, pre-releases). */
final class VersionConstraint
{
    /** @return array{0:array<int,int>,1:array<int,string>}|null */
    private static function parse(string $v): ?array
    {
        if (!preg_match('/^v?(\d+)(?:\.(\d+))?(?:\.(\d+))?(?:-([0-9A-Za-z.-]+))?(?:\+.*)?$/', trim($v), $m)) {
            return null;
        }
        $pre = isset($m[4]) && $m[4] !== '' ? explode('.', $m[4]) : [];
        return [[(int)$m[1], (int)($m[2] ?? 0), (int)($m[3] ?? 0)], $pre];
    }

    private static function cmp(array $a, array $b): int
    {
        $c = $a[0] <=> $b[0];
        if ($c !== 0) return $c;
        $pa = $a[1]; $pb = $b[1];
        if (!$pa && !$pb) return 0;
        if (!$pa) return 1;
        if (!$pb) return -1;
        $n = max(count($pa), count($pb));
        for ($i = 0; $i < $n; $i++) {
            if (!isset($pa[$i])) return -1;
            if (!isset($pb[$i])) return 1;
            $x = $pa[$i]; $y = $pb[$i];
            $nx = ctype_digit($x); $ny = ctype_digit($y);
            if ($nx && $ny) { $d = (int)$x <=> (int)$y; }
            elseif ($nx) { $d = -1; }
            elseif ($ny) { $d = 1; }
            else { $d = strcmp($x, $y) <=> 0; }
            if ($d !== 0) return $d;
        }
        return 0;
    }

    private static function comparator(array $ver, string $tok): bool
    {
        if ($tok === '' || $tok === '*') return true;
        if (!preg_match('/^(\^|~|>=|<=|>|<|=)?\s*(.+)$/', $tok, $m)) return false;
        $op = $m[1] !== '' ? $m[1] : '=';
        $base = self::parse($m[2]);
        if ($base === null) return false;
        $c = self::cmp($ver, $base);
        switch ($op) {
            case '=': return $c === 0;
            case '>': return $c > 0;
            case '<': return $c < 0;
            case '>=': return $c >= 0;
            case '<=': return $c <= 0;
        }
        [$x, $y, $z] = $base[0];
        if ($op === '~') $upper = [$x, $y + 1, 0];
        elseif ($x > 0) $upper = [$x + 1, 0, 0];
        elseif ($y > 0) $upper = [0, $y + 1, 0];
        else $upper = [0, 0, $z + 1];
        return $c >= 0 && self::cmp($ver, [$upper, ['0']]) < 0;
    }

    public static function satisfies(string $version, string $constraint): bool
    {
        $ver = self::parse($version);
        if ($ver === null) return false;
        $constraint = trim($constraint);
        if ($constraint === '') return true;
        foreach (explode('||', $constraint) as $alt) {
            $ok = true;
            // glue "op version" written with a space (">= 1.0") into one token
            $alt = preg_replace('/(\^|~|>=|<=|>|<|=)\s+/', '$1', trim($alt));
            foreach (preg_split('/\s+/', $alt, -1, PREG_SPLIT_NO_EMPTY) ?: [''] as $tok) {
                if (!self::comparator($ver, $tok)) { $ok = false; break; }
            }
            if ($ok) return true;
        }
        return false;
    }

    /** null = fine, otherwise an English error message. Only the keys "moothold" and "php" are compared. */
    public static function check(array $requires, string $coreVersion, string $phpVersion = PHP_VERSION): ?string
    {
        $core = $requires['moothold'] ?? null;
        if (is_string($core) && !self::satisfies($coreVersion, $core)) {
            return "Requires Moothold $core, but this forum runs $coreVersion.";
        }
        $php = $requires['php'] ?? null;
        if (is_string($php) && !self::satisfies($phpVersion, $php)) {
            return "Requires PHP $php, but this server runs PHP $phpVersion.";
        }
        return null;
    }
}
