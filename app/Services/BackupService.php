<?php

namespace Moothold\Services;

/** Backups of storage/data, storage/uploads and storage/app.config.json (SPEC A9). Restore is zip-slip safe. */
class BackupService
{
    private string $storageDir;
    private string $backupDir;

    public function __construct(?string $storageDir = null)
    {
        $this->storageDir = rtrim($storageDir ?? dirname(__DIR__, 2) . '/storage', '/');
        $this->backupDir = $this->storageDir . '/backups';
    }

    public static function isValidName(string $n): bool
    {
        return (bool)preg_match('/^backup_[A-Za-z0-9_-]{1,80}\.tar\.gz$/', $n);
    }

    public function create(string $label = ''): array
    {
        if (!class_exists('PharData')) { return ['ok' => false, 'name' => '', 'message' => 'The PHP phar extension is not available.']; }
        if (!is_dir($this->backupDir) && !mkdir($this->backupDir, 0775, true) && !is_dir($this->backupDir)) {
            return ['ok' => false, 'name' => '', 'message' => 'Cannot create the backup directory.'];
        }
        $label = substr(preg_replace('/[^A-Za-z0-9_]/', '', $label), 0, 40);
        $base = 'backup_' . date('Ymd_His') . ($label !== '' ? '-' . $label : '');
        for ($i = 2, $b0 = $base; file_exists($this->backupDir . '/' . $base . '.tar.gz'); $i++) { $base = $b0 . '_' . $i; }
        $tar = $this->backupDir . '/' . $base . '.tar';
        try {
            $ar = new \PharData($tar);
            $n = 0;
            foreach (['data', 'uploads'] as $d) {
                $dir = $this->storageDir . '/' . $d;
                if (!is_dir($dir)) { continue; }
                $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS));
                foreach ($it as $f) {
                    if ($f->isFile() && !$f->isLink()) { $ar->addFile($f->getPathname(), $d . '/' . str_replace('\\', '/', $it->getSubPathname())); $n++; }
                }
            }
            if (is_file($this->storageDir . '/app.config.json')) { $ar->addFile($this->storageDir . '/app.config.json', 'app.config.json'); $n++; }
            if ($n === 0) { $ar->addFromString('data/.keep', ''); }
            $ar->compress(\Phar::GZ);
            unset($ar);
            \Phar::unlinkArchive($tar);
        } catch (\Throwable $e) {
            @unlink($tar); @unlink($tar . '.gz');
            return ['ok' => false, 'name' => '', 'message' => 'Backup failed: ' . $e->getMessage()];
        }
        $name = $base . '.tar.gz';
        @chmod($this->backupDir . '/' . $name, 0600);
        return ['ok' => true, 'name' => $name, 'message' => 'Backup created: ' . $name];
    }

    public function listBackups(): array
    {
        $out = [];
        foreach (glob($this->backupDir . '/*.tar.gz') ?: [] as $f) {
            if (!self::isValidName(basename($f))) { continue; }
            $out[] = ['name' => basename($f), 'size' => (int)filesize($f), 'date' => date('Y-m-d H:i', (int)filemtime($f)), 'ts' => (int)filemtime($f)];
        }
        usort($out, fn($a, $b) => [$b['ts'], $b['name']] <=> [$a['ts'], $a['name']]);
        return $out;
    }

    public function path(string $name): ?string
    {
        if (!self::isValidName($name)) { return null; }
        $p = $this->backupDir . '/' . $name;
        return is_file($p) ? $p : null;
    }

    /**
     * Reads the RAW tar headers (PharData normalises names, so it cannot be trusted for validation).
     * Calls $each(name, typeflag, size, $gz) per entry; $each must consume exactly $size bytes of data (or return false to skip them).
     */
    private function walkTar(string $path, callable $each): bool
    {
        $gz = @gzopen($path, 'rb');
        if (!$gz) { return false; }
        $ok = true;
        while (true) {
            $h = gzread($gz, 512);
            if ($h === false || strlen($h) < 512 || trim($h, "\0") === '') { break; }
            $name = rtrim(substr($h, 0, 100), "\0");
            $prefix = rtrim(substr($h, 345, 155), "\0");
            if ($prefix !== '') { $name = $prefix . '/' . $name; }
            $size = (int)octdec(trim(substr($h, 124, 12), "\0 "));
            $type = $h[156];
            $padded = (int)(ceil($size / 512) * 512);
            if ($each($name, $type, $size, $gz) === false) { gzseek($gz, $padded, SEEK_CUR); }
            elseif ($padded > $size) { gzread($gz, $padded - $size); }
        }
        gzclose($gz);
        return $ok;
    }

    private static function safeEntry(string $e, string $type): bool
    {
        if ($e === '' || str_contains($e, '..') || str_contains($e, '\\') || str_contains($e, "\0") || $e[0] === '/' || preg_match('#(^|/)\./#', $e)) { return false; }
        if ($type !== '0' && $type !== "\0" && $type !== '5') { return false; } // no symlinks, hardlinks, devices
        return $e === 'app.config.json' || str_starts_with($e, 'data/') || str_starts_with($e, 'uploads/');
    }

    /** Validates every entry (raw headers) first; extracts nothing when one is unsafe. Makes a pre-restore backup first. */
    public function restore(string $name): array
    {
        $p = $this->path($name);
        if ($p === null) { return ['ok' => false, 'message' => 'Backup not found.']; }
        $unsafe = false; $count = 0;
        if (!$this->walkTar($p, function ($e, $type, $size, $gz) use (&$unsafe, &$count) {
            $count++;
            if (!self::safeEntry(rtrim($e, '/'), $type)) { $unsafe = true; }
            return false;
        })) { return ['ok' => false, 'message' => 'Cannot read the backup file.']; }
        if ($unsafe) { return ['ok' => false, 'message' => 'Unsafe entry in archive - nothing was restored.']; }
        if ($count === 0) { return ['ok' => false, 'message' => 'The backup is empty or unreadable.']; }
        $pre = $this->create('pre-restore');
        if (!$pre['ok']) { return ['ok' => false, 'message' => 'Could not make a safety backup: ' . $pre['message']]; }
        $err = '';
        $this->walkTar($p, function ($e, $type, $size, $gz) use (&$err) {
            if ($type === '5' || str_ends_with($e, '/')) { return false; }
            $target = $this->storageDir . '/' . $e;
            $dir = dirname($target);
            if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) { $err = 'Cannot create ' . $e; return false; }
            $out = fopen($target, 'wb');
            for ($left = $size; $left > 0; $left -= 8192) { fwrite($out, (string)gzread($gz, min(8192, $left))); }
            fclose($out);
            return true;
        });
        if ($err !== '') { return ['ok' => false, 'message' => $err]; }
        return ['ok' => true, 'message' => 'Restored ' . $name . ' (safety backup: ' . $pre['name'] . ').'];
    }

    public function delete(string $name): bool
    {
        $p = $this->path($name);
        return $p !== null && unlink($p);
    }

    private function configFile(): string { return $this->storageDir . '/app.config.json'; }

    public function getSchedule(): string
    {
        $c = is_file($this->configFile()) ? (json_decode((string)file_get_contents($this->configFile()), true) ?: []) : [];
        $s = (string)($c['backup_schedule'] ?? 'off');
        return in_array($s, ['off', 'daily', 'weekly'], true) ? $s : 'off';
    }

    public function setSchedule(string $s): bool
    {
        if (!in_array($s, ['off', 'daily', 'weekly'], true)) { return false; }
        $c = is_file($this->configFile()) ? (json_decode((string)file_get_contents($this->configFile()), true) ?: []) : [];
        $c['backup_schedule'] = $s;
        return file_put_contents($this->configFile(), json_encode($c, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), LOCK_EX) !== false;
    }

    /** Lazy scheduler: creates an "-auto" backup when the newest one is older than the interval; keeps 10 auto backups. */
    public function runIfDue(): ?array
    {
        $s = $this->getSchedule();
        if ($s === 'off') { return null; }
        $interval = $s === 'daily' ? 86400 : 604800;
        $auto = array_values(array_filter($this->listBackups(), fn($b) => str_ends_with($b['name'], '-auto.tar.gz')));
        if ($auto && time() - $auto[0]['ts'] < $interval) { return null; }
        $r = $this->create('auto');
        foreach (array_slice(array_values(array_filter($this->listBackups(), fn($b) => str_ends_with($b['name'], '-auto.tar.gz'))), 10) as $old) {
            $this->delete($old['name']);
        }
        return $r;
    }
}
