<?php
namespace Moothold\Core;
final class DashStats {
    public static function perDay(array $rows, string $field, int $days = 30, ?int $now = null): array
    {
        $now = $now ?? time();
        $index = [];
        for ($i = 0; $i < $days; $i++) { $index[date('Y-m-d', $now - ($days - 1 - $i) * 86400)] = $i; }
        $result = array_fill(0, $days, 0);
        foreach ($rows as $row) {
            $value = $row[$field] ?? null;
            if (!is_string($value) || strlen($value) < 10) { continue; }
            $d = substr($value, 0, 10);
            if (isset($index[$d])) { $result[$index[$d]]++; }
        }
        return $result;
    }

    public static function activeUsers(array $users, int $days, ?int $now = null): int
    {
        $now = $now ?? time();
        $threshold = $now - $days * 86400;
        $count = 0;
        
        foreach ($users as $user) {
            $lastLogin = $user['last_login_at'] ?? null;
            if (!$lastLogin) {
                continue;
            }
            
            if (is_string($lastLogin)) {
                $timestamp = strtotime($lastLogin);
                if ($timestamp === false) {
                    continue;
                }
            } else {
                $timestamp = $lastLogin;
            }
            
            if ($timestamp > $threshold) {
                $count++;
            }
        }
        
        return $count;
    }

    public static function sparkline(array $values, int $w = 240, int $h = 48): string
    {
        $values = array_values(array_map('intval', $values));
        $n = count($values);
        $max = max(1, $n ? max($values) : 1);
        $pts = [];
        foreach ($values as $i => $v) {
            $x = $n > 1 ? $i * $w / ($n - 1) : $w / 2;
            $y = ($h - 3) - ($v / $max) * ($h - 6);
            $pts[] = round($x, 1) . ',' . round($y, 1);
        }
        return '<svg viewBox="0 0 ' . $w . ' ' . $h . '" width="100%" height="' . $h . '" role="img" aria-label="Trend over the last ' . $n . ' days, total ' . array_sum($values)
            . '" preserveAspectRatio="none"><polyline fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" stroke-linecap="round" points="' . implode(' ', $pts) . '"/></svg>';
    }
}
