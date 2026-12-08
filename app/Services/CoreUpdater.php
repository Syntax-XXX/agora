<?php

namespace Moothold\Services;

require_once __DIR__ . '/../Extension/Registry.php';
require_once __DIR__ . '/BackupService.php';

/**
 * Core updater (A8). The release info comes from the signed registry index
 * (index['core'] = {version, download, sha256, changelog}); the package is a tar.gz
 * whose sha256 is part of the signed index. Nothing is extracted outside storage/tmp
 * until every entry path was validated; the old tree is kept in storage/update-old
 * so rollback() can restore it.
 */
class CoreUpdater
{
    private const REPLACE = ['app', 'public', 'bin', 'config', 'forum_routes.php', 'VERSION'];
    private const KEEP_CONFIG = ['registry.pub', 'registry.local.json'];

    private string $basePath;

    public function __construct(?string $basePath = null)
    {
        $this->basePath = rtrim($basePath ?? dirname(__DIR__, 2), '/');
    }

    public function currentVersion(): string
    {
        $f = $this->basePath . '/VERSION';
        $v = is_file($f) ? trim((string)file_get_contents($f)) : '';
        return $v !== '' ? $v : '0.0.0';
    }

    public function check(): array
    {
        $cur = $this->currentVersion();
        $idx = (new \Moothold\Extension\Registry($this->basePath))->fetchIndex();
        if (isset($idx['error'])) {
            return ['has_update' => false, 'current' => $cur, 'error' => (string)$idx['error']];
        }
        $core = $idx['index']['core'] ?? null;
        if (!is_array($core) || empty($core['version'])) {
            return ['has_update' => false, 'current' => $cur];
        }
        return [
            'has_update' => version_compare((string)$core['version'], $cur, '>'),
            'current' => $cur,
            'version' => (string)$core['version'],
            'download' => (string)($core['download'] ?? ''),
            'sha256' => (string)($core['sha256'] ?? ''),
            'changelog' => (string)($core['changelog'] ?? ''),
        ];
    }

    public function apply(): array
    {
        $c = $this->check();
        if (empty($c['has_update'])) {
            return ['ok' => false, 'message' => $c['error'] ?? 'No update available'];
        }
        $dir = $this->basePath . '/storage/tmp';
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        $ctx = stream_context_create(['http' => ['timeout' => 120, 'user_agent' => 'Moothold-Updater']]);
        $data = @file_get_contents($c['download'], false, $ctx);
        if ($data === false) {
            return ['ok' => false, 'message' => 'Failed to download update'];
        }
        $tmp = $dir . '/update_' . bin2hex(random_bytes(6)) . '.tar.gz';
        file_put_contents($tmp, $data);
        try {
            return $this->applyArchive($tmp, $c['sha256']);
        } finally {
            @unlink($tmp);
        }
    }

    public function applyArchive(string $tarGzPath, string $expectedSha256): array
    {
        $expectedSha256 = strtolower(trim($expectedSha256));
        if ($expectedSha256 === '') {
            return ['ok' => false, 'message' => 'missing sha256', 'version' => null];
        }
        $real = realpath($tarGzPath);
        if ($real === false || !hash_equals($expectedSha256, strtolower((string)hash_file('sha256', $real)))) {
            return ['ok' => false, 'message' => 'SHA-256 mismatch', 'version' => null];
        }
        $tmpBase = $this->basePath . '/storage/tmp';
        if (!is_dir($tmpBase)) {
            @mkdir($tmpBase, 0755, true);
        }
        $copy = null;
        $work = $tmpBase . '/update_' . bin2hex(random_bytes(6));
        try {
            if (!str_ends_with($real, '.tar.gz')) {
                $copy = $tmpBase . '/upd_' . bin2hex(random_bytes(6)) . '.tar.gz';
                copy($real, $copy);
                $real = $copy;
            }
            if (!$this->rawNamesSafe($real)) {
                return ['ok' => false, 'message' => 'unsafe path in archive', 'version' => null];
            }
            $phar = new \PharData($real);
            $prefix = 'phar://' . $real . '/';
            // 1. validate every entry path before anything is written
            foreach (new \RecursiveIteratorIterator($phar, \RecursiveIteratorIterator::SELF_FIRST) as $entry) {
                $rel = substr($entry->getPathname(), strlen($prefix));
                if ($rel === '' || str_contains($rel, '..') || $rel[0] === '/' || str_contains($rel, '\\') || str_contains($rel, "\0")) {
                    return ['ok' => false, 'message' => 'unsafe path in archive', 'version' => null];
                }
            }
            mkdir($work, 0755, true);
            $phar->extractTo($work, null, true);
            // 2. locate root (dir holding VERSION)
            $root = null;
            if (is_file($work . '/VERSION')) {
                $root = $work;
            } else {
                foreach (glob($work . '/*', GLOB_ONLYDIR) ?: [] as $d) {
                    if (is_file($d . '/VERSION')) { $root = $d; break; }
                }
            }
            if ($root === null) {
                return ['ok' => false, 'message' => 'archive has no VERSION', 'version' => null];
            }
            $new = trim((string)file_get_contents($root . '/VERSION'));
            if ($new === '' || !version_compare($new, $this->currentVersion(), '>')) {
                return ['ok' => false, 'message' => 'not newer than installed', 'version' => null];
            }
            // 3. backup, lock, swap
            try { (new BackupService())->create('pre_update'); } catch (\Throwable $e) { /* backup is best effort */ }
            $lock = $this->basePath . '/storage/maintenance.lock';
            file_put_contents($lock, date('c'));
            $old = $this->basePath . '/storage/update-old';
            $this->rmTree($old);
            mkdir($old, 0755, true);
            try {
                foreach (self::REPLACE as $name) {
                    if (!file_exists($root . '/' . $name)) {
                        continue;
                    }
                    $live = $this->basePath . '/' . $name;
                    if (file_exists($live) && !rename($live, $old . '/' . $name)) {
                        throw new \RuntimeException("cannot move $name");
                    }
                    $this->copyTree($root . '/' . $name, $live);
                }
                foreach (self::KEEP_CONFIG as $f) {
                    if (is_file($old . '/config/' . $f)) {
                        @mkdir($this->basePath . '/config', 0755, true);
                        copy($old . '/config/' . $f, $this->basePath . '/config/' . $f);
                    }
                }
            } catch (\Throwable $e) {
                $this->rollback();
                return ['ok' => false, 'message' => 'update failed, rolled back: ' . $e->getMessage(), 'version' => null];
            }
            @unlink($lock);
            return ['ok' => true, 'message' => 'Updated to ' . $new, 'version' => $new];
        } finally {
            if ($copy !== null) {
                @unlink($copy);
            }
            $this->rmTree($work);
        }
    }

    public function rollback(): array
    {
        $old = $this->basePath . '/storage/update-old';
        if (!is_dir($old)) {
            return ['ok' => false, 'message' => 'nothing to roll back'];
        }
        foreach (scandir($old) ?: [] as $name) {
            if ($name === '.' || $name === '..') {
                continue;
            }
            $live = $this->basePath . '/' . $name;
            if (is_dir($live) && !is_link($live)) {
                $this->rmTree($live);
            } elseif (file_exists($live)) {
                @unlink($live);
            }
            rename($old . '/' . $name, $live);
        }
        @rmdir($old);
        @unlink($this->basePath . '/storage/maintenance.lock');
        return ['ok' => true, 'message' => 'Rolled back to previous version'];
    }

    /** Scan the raw tar headers (PharData silently drops bad names, we want to refuse them). */
    private function rawNamesSafe(string $gz): bool
    {
        $h = @gzopen($gz, 'rb');
        if (!$h) {
            return false;
        }
        $longName = null;
        $ok = true;
        while (($blk = gzread($h, 512)) !== false && strlen($blk) === 512) {
            if (trim($blk, "\0") === '') {
                break;
            }
            $name = rtrim(substr($blk, 0, 100), "\0");
            $prefix = rtrim(substr($blk, 345, 155), "\0");
            if ($prefix !== '') {
                $name = $prefix . '/' . $name;
            }
            if ($longName !== null) {
                $name = $longName;
                $longName = null;
            }
            $size = (int)octdec(trim(substr($blk, 124, 12), "\0 "));
            $type = $blk[156];
            if (!in_array($type, ['0', "\0", '5', 'L', 'x', 'g'], true)) {
                $ok = false;
                break;
            }
            $data = $size > 0 ? gzread($h, (int)(ceil($size / 512) * 512)) : '';
            if ($type === 'L') {
                $longName = rtrim(substr((string)$data, 0, $size), "\0");
                continue;
            }
            if ($name === '' || $name[0] === '/' || str_contains($name, '..') || str_contains($name, '\\')) {
                $ok = false;
                break;
            }
        }
        gzclose($h);
        return $ok;
    }

    private function copyTree(string $src, string $dst): void
    {
        if (is_file($src)) {
            @mkdir(dirname($dst), 0755, true);
            copy($src, $dst);
            return;
        }
        @mkdir($dst, 0755, true);
        $it = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($src, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::SELF_FIRST
        );
        foreach ($it as $item) {
            $target = $dst . '/' . substr($item->getPathname(), strlen($src) + 1);
            if ($item->isDir()) {
                @mkdir($target, 0755, true);
            } else {
                copy($item->getPathname(), $target);
            }
        }
    }

    private function rmTree(string $dir): void
    {
        if (!is_dir($dir) || is_link($dir)) {
            return;
        }
        $it = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($it as $item) {
            $item->isDir() && !$item->isLink() ? @rmdir($item->getPathname()) : @unlink($item->getPathname());
        }
        @rmdir($dir);
    }
}
