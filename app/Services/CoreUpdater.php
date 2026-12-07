<?php

namespace Moothold\Services;

require_once __DIR__.'/../Extension/Registry.php';
require_once __DIR__.'/BackupService.php';

class CoreUpdater
{
    private string $basePath;

    public function __construct(?string $basePath = null)
    {
        $this->basePath = $basePath ?? dirname(__DIR__, 2);
    }

    public function currentVersion(): string
    {
        $versionFile = $this->basePath . '/VERSION';
        if (!file_exists($versionFile)) {
            return '0.0.0';
        }
        return trim(file_get_contents($versionFile));
    }

    public function check(): array
    {
        $registry = new \Moothold\Extension\Registry($this->basePath);
        $index = $registry->fetchIndex();
        
        if (isset($index['error'])) {
            return [
                'has_update' => false,
                'current' => $this->currentVersion(),
                'error' => $index['error']
            ];
        }
        
        $core = $index['core'] ?? [];
        if (!is_array($core) || !isset($core['version']) || !isset($core['download']) || !isset($core['sha256']) || !isset($core['changelog'])) {
            return [
                'has_update' => false,
                'current' => $this->currentVersion(),
                'version' => '0.0.0',
                'download' => '',
                'sha256' => '',
                'changelog' => ''
            ];
        }
        
        $currentVersion = $this->currentVersion();
        $hasUpdate = version_compare($core['version'], $currentVersion, '>');
        
        return [
            'has_update' => $hasUpdate,
            'current' => $currentVersion,
            'version' => $core['version'],
            'download' => $core['download'],
            'sha256' => $core['sha256'],
            'changelog' => $core['changelog']
        ];
    }

    public function apply(): array
    {
        $check = $this->check();
        if (!$check['has_update']) {
            return [
                'ok' => false,
                'message' => 'No update available'
            ];
        }
        
        $downloadUrl = $check['download'];
        $expectedSha256 = $check['sha256'];
        
        $tempFile = $this->basePath . '/storage/tmp/update.tar.gz';
        
        $context = [
            'http' => [
                'method' => 'GET',
                'header' => 'User-Agent: Moothold-Updater' . "\r\n" . "Content-Type: application/octet-stream",
                'timeout' => 120
            ]
        ];
        
        $file = @file_get_contents($downloadUrl, false, stream_context_create($context));
        if ($file === false) {
            return [
                'ok' => false,
                'message' => 'Failed to download update'
            ];
        }
        
        $fileHandle = fopen($tempFile, 'wb');
        if (!$fileHandle) {
            return [
                'ok' => false,
                'message' => 'Failed to write temporary file'
            ];
        }
        
        fwrite($fileHandle, $file);
        fclose($fileHandle);
        
        // Validate SHA256
        $actualSha256 = hash_file('sha256', $tempFile);
        if (strtolower($expectedSha256) !== strtolower($actualSha256)) {
            unlink($tempFile);
            return [
                'ok' => false,
                'message' => 'SHA-256 mismatch'
            ];
        }
        
        // Validate archive
        if (!class_exists('\PharData')) {
            unlink($tempFile);
            return [
                'ok' => false,
                'message' => 'PharData extension is not available'
            ];
        }
        
        $phar = new \PharData($tempFile);
        
        // Check for unsafe paths
        $iterator = new \RecursiveIteratorIterator($phar);
        foreach ($iterator as $entry) {
            $path = $entry->getPath();
            if (strpos($path, '..') !== false || strpos($path, '/') === 0 || strpos($path, '\') !== false || strpos($path, '\0') !== false) {
                unlink($tempFile);
                return [
                    'ok' => false,
                    'message' => 'Unsafe path in archive'
                ];
            }
        }
        
        // Extract to temporary directory
        $tempDir = $this->basePath . '/storage/tmp/update_' . uniqid();
        $extracted = $this->extractArchive($phar, $tempDir);
        if (!$extracted) {
            unlink($tempFile);
            return [
                'ok' => false,
                'message' => 'Failed to extract archive'
            ];
        }
        
        // Find root directory with VERSION file
        $rootDir = null;
        $versionFile = $tempDir . '/VERSION';
        if (file_exists($versionFile)) {
            $rootDir = $tempDir;
        } else {
            $dirs = new \DirectoryIterator($tempDir);
            foreach ($dirs as $dir) {
                if ($dir->isDir() && file_exists($dir->getPathname() . '/VERSION')) {
                    $rootDir = $dir->getPathname();
                    break;
                }
            }
        }
        
        if (!$rootDir) {
            unlink($tempFile);
            unlink($tempDir);
            return [
                'ok' => false,
                'message' => 'Archive has no VERSION file'
            ];
        }
        
        // Verify new version is newer
        $newVersion = trim(file_get_contents($rootDir . '/VERSION'));
        if (!version_compare($newVersion, $this->currentVersion(), '>')) {
            unlink($tempFile);
            unlink($tempDir);
            return [
                'ok' => false,
                'message' => 'Not a newer version than installed'
            ];
        }
        
        // Create backup
        $backupService = new \Moothold\Services\BackupService($this->basePath);
        $backupService->create('pre_update');
        
        // Write maintenance lock
        file_put_contents($this->basePath . '/storage/maintenance.lock', date('c'));
        
        // Move and copy files
        $oldPath = $this->basePath . '/storage/update-old';
        if (is_dir($oldPath)) {
            $this->rmTree($oldPath);
        }
        
        $pathsToMove = [
            'app',
            'public',
            'bin',
            'config',
            'forum_routes.php',
            'VERSION'
        ];
        
        foreach ($pathsToMove as $path) {
            $source = $rootDir . '/' . $path;
            $target = $this->basePath . '/' . $path;
            
            if (is_dir($source)) {
                $this->copyTree($source, $this->basePath . '/storage/update-old/' . $path);
                $this->copyTree($source, $target);
            } else if (is_file($source)) {
                $this->copyTree($source, $this->basePath . '/storage/update-old/' . $path);
                $this->copyTree($source, $target);
            }
        }
        
        // Copy config files back
        $configDir = $this->basePath . '/config';
        $configFiles = [
            'registry.pub',
            'registry.local.json'
        ];
        
        foreach ($configFiles as $file) {
            $source = $rootDir . '/config/' . $file;
            if (file_exists($source)) {
                $this->copyTree($source, $this->basePath . '/storage/update-old/' . $file);
                $this->copyTree($source, $configDir . '/' . $file);
            }
        }
        
        // Remove temporary files
        unlink($tempFile);
        
        return [
            'ok' => true,
            'message' => 'Updated to ' . $newVersion,
            'version' => $newVersion
        ];
    }

    private function extractArchive(\PharData $phar, string $targetDir): bool
    {
        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0755, true);
        }
        
        $iterator = new \RecursiveIteratorIterator($phar);
        foreach ($iterator as $entry) {
            $path = $entry->getPath();
            $fullPath = $targetDir . '/' . $path;
            
            if ($entry->isDir()) {
                if (!is_dir($fullPath)) {
                    mkdir($fullPath, 0755, true);
                }
            } else {
                $content = $entry->getStream()->read($entry->getSize());
                $file = fopen($fullPath, 'wb');
                if (!$file) {
                    return false;
                }
                fwrite($file, $content);
                fclose($file);
            }
        }
        
        return true;
    }

    private function copyTree(string $source, string $destination): void
    {
        if (!is_dir($source)) {
            return;
        }
        
        if (!is_dir($destination)) {
            mkdir($destination, 0755, true);
        }
        
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($source, \RecursiveDirectoryIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::SELF_FIRST
        );
        
        foreach ($iterator as $item) {
            $relativePath = str_replace($source, $destination, $item->getPathname());
            
            if ($item->isDir()) {
                if (!is_dir($relativePath)) {
                    mkdir($relativePath, 0755, true);
                }
            } else {
                copy($item->getPathname(), $relativePath);
            }
        }
    }

    private function rmTree(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($dir, \RecursiveDirectoryIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );
        
        foreach ($iterator as $item) {
            if ($item->isDir()) {
                rmdir($item->getPathname());
            } else {
                unlink($item->getPathname());
            }
        }
        
        rmdir($dir);
    }

    private function moveToOld(string $name): void
    {
        $source = $this->basePath . '/' . $name;
        $destination = $this->basePath . '/storage/update-old/' . $name;
        
        if (is_dir($source)) {
            if (is_dir($destination)) {
                $this->rmTree($destination);
            }
            $this->copyTree($source, $destination);
        } else if (is_file($source)) {
            if (is_file($destination)) {
                unlink($destination);
            }
            copy($source, $destination);
        }
    }

    private function rollback(): array
    {
        $oldPath = $this->basePath . '/storage/update-old';
        if (!is_dir($oldPath)) {
            return [
                'ok' => false,
                'message' => 'Nothing to roll back'
            ];
        }
        
        // Restore files
        $pathsToRestore = [
            'app',
            'public',
            'bin',
            'config',
            'forum_routes.php',
            'VERSION'
        ];
        
        foreach ($pathsToRestore as $path) {
            $source = $oldPath . '/' . $path;
            $target = $this->basePath . '/' . $path;
            
            if (is_dir($source)) {
                $this->copyTree($source, $target);
            } else if (is_file($source)) {
                $this->copyTree($source, $target);
            }
        }
        
        // Restore config files
        $configDir = $this->basePath . '/config';
        $configFiles = [
            'registry.pub',
            'registry.local.json'
        ];
        
        foreach ($configFiles as $file) {
            $source = $oldPath . '/' . $file;
            if (is_file($source)) {
                $this->copyTree($source, $configDir . '/' . $file);
            }
        }
        
        // Remove maintenance lock
        $lockFile = $this->basePath . '/storage/maintenance.lock';
        if (file_exists($lockFile)) {
            unlink($lockFile);
        }
        
        $this->rmTree($oldPath);
        
        return [
            'ok' => true,
            'message' => 'Rolled back successfully'
        ];
    }
}