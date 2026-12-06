<?php

namespace Moothold\Services;

use Moothold\Core\Database;

/**
 * Manages core forum updates from the registry.
 */
class CoreUpdater
{
    private string $registryUrl;
    private string $apiKey;
    private string $basePath;

    /**
     * @param string $registryUrl
     * @param string $apiKey
     * @param string $basePath
     */
    public function __construct(string $registryUrl, string $apiKey = '', string $basePath = '')
    {
        $this->registryUrl = $registryUrl;
        $this->apiKey = $apiKey;
        $this->basePath = $basePath ?: dirname(__DIR__, 3);
    }

    /**
     * Check for available updates from the registry.
     *
     * @return array
     */
    public function checkForUpdates(): array
    {
        // Read current version from storage/config/forum_config.json
        $configFile = $this->basePath . '/storage/config/forum_config.json';
        $currentVersion = '1.0.0';
        if (file_exists($configFile)) {
            $config = json_decode(file_get_contents($configFile), true);
            if (is_array($config) && isset($config['version'])) {
                $currentVersion = $config['version'];
            }
        }

        // Fetch latest info from registry
        $url = $this->registryUrl . '/core/latest.json';
        $response = $this->httpGet($url);

        if ($response === false) {
            return ['has_update' => false, 'error' => 'Network error fetching registry'];
        }

        $data = json_decode($response, true);
        if (!is_array($data)) {
            return ['has_update' => false, 'error' => 'Invalid response from registry'];
        }

        $registryVersion = $data['version'] ?? null;
        if ($registryVersion === null) {
            return ['has_update' => false, 'error' => 'No version in registry response'];
        }

        // Compare versions
        if ($this->versionCompare($registryVersion, $currentVersion) > 0) {
            return [
                'has_update' => true,
                'version' => $registryVersion,
                'download' => $data['download'] ?? '',
                'sha256' => $data['sha256'] ?? '',
                'changelog' => $data['changelog'] ?? '',
            ];
        }

        return ['has_update' => false];
    }

    /**
     * Perform the update.
     *
     * @return array
     */
    public function update(): array
    {
        $update = $this->checkForUpdates();

        if (!$update['has_update']) {
            return ['ok' => false, 'message' => 'No update available'];
        }

        $tempDir = sys_get_temp_dir() . '/moothold_update_' . uniqid();
        $tempZip = $tempDir . '/update.zip';

        // Backup current storage
        $this->backupStorage();

        // Download the update zip
        $downloadUrl = $update['download'];
        $zipContent = $this->httpGet($downloadUrl, 60);
        if ($zipContent === false) {
            @unlink($tempZip);
            @rmdir($tempDir);
            return ['ok' => false, 'message' => 'Failed to download update'];
        }

        // Write to temp file
        file_put_contents($tempZip, $zipContent);

        // Verify SHA-256 hash
        if (!empty($update['sha256'])) {
            $actualHash = sha256_file($tempZip);
            if (strtolower($actualHash) !== strtolower($update['sha256'])) {
                @unlink($tempZip);
                @rmdir($tempDir);
                return ['ok' => false, 'message' => 'SHA-256 hash mismatch'];
            }
        }

        // Extract to temp directory
        $zip = new \ZipArchive();
        if ($zip->open($tempZip) !== true) {
            @unlink($tempZip);
            @rmdir($tempDir);
            return ['ok' => false, 'message' => 'Failed to open update archive'];
        }
        $zip->extractTo($tempDir);
        $zip->close();
        @unlink($tempZip);

        // Activate maintenance mode
        $this->activateMaintenance();

        // Determine source path in temp (app may be at root or in a subfolder)
        $sourceApp = $tempDir . '/app';
        if (!is_dir($sourceApp)) {
            $dirs = glob($tempDir . '/*', GLOB_ONLYDIR);
            if (count($dirs) === 1) {
                $sourceApp = $dirs[0] . '/app';
            } else {
                @unlink($tempDir . '/.gitkeep');
                $this->deactivateMaintenance();
                return ['ok' => false, 'message' => 'Could not find app directory in archive'];
            }
        }

        // Move old app/ to app.old/
        $oldApp = $this->basePath . '/app.old';
        $currentApp = $this->basePath . '/app';

        if (is_dir($oldApp)) {
            $this->rrmdir($oldApp);
        }
        if (is_dir($currentApp)) {
            rename($currentApp, $oldApp);
        }

        // Extract new app/
        if (is_dir($sourceApp)) {
            $this->copyDir($sourceApp, $currentApp);
        }

        // Check extension compatibility
        $compatible = $this->checkExtensionCompatibility();

        if ($compatible) {
            // Remove maintenance mode
            $this->deactivateMaintenance();

            // Clear cache
            $this->clearCache();

            // Cleanup
            $this->rrmdir($tempDir);

            return ['ok' => true, 'version' => $update['version']];
        } else {
            // Rollback
            $this->rollbackInternal($oldApp, $currentApp);

            // Cleanup
            $this->rrmdir($tempDir);

            return ['ok' => false, 'message' => 'Extension incompatibility'];
        }
    }

    /**
     * Rollback to the previous version.
     *
     * @return array
     */
    public function rollback(): array
    {
        $oldApp = $this->basePath . '/app.old';
        $currentApp = $this->basePath . '/app';

        if (is_dir($oldApp)) {
            if (is_dir($currentApp)) {
                $this->rrmdir($currentApp);
            }
            rename($oldApp, $currentApp);
            // app.old/ is now gone (renamed to app)
        }

        // Remove maintenance lock if it exists
        $lockFile = $this->basePath . '/storage/maintenance.lock';
        if (file_exists($lockFile)) {
            @unlink($lockFile);
        }

        return ['ok' => true, 'message' => 'Core rolled back'];
    }

    // ─── Internal Helper Methods ───────────────────────────────────────

    /**
     * HTTP GET request using file_get_contents with stream context.
     *
     * @param string $url
     * @param int $timeout
     * @return string|false
     */
    private function httpGet(string $url, int $timeout = 30): string|false
    {
        $context = stream_context_create([
            'http' => [
                'method' => 'GET',
                'timeout' => $timeout,
                'header' => "Accept: application/json\r\n" .
                            "User-Agent: Moothold Forum Updater\r\n",
            ],
            'ssl' => [
                'verify_peer' => true,
                'verify_peer_name' => true,
            ],
        ]);

        $result = file_get_contents($url, false, $context);
        return $result === false ? false : $result;
    }

    /**
     * Compare two version strings.
     * Positive if $a > $b, negative if $a < $b, 0 if equal.
     *
     * @param string $a
     * @param string $b
     * @return int
     */
    private function versionCompare(string $a, string $b): int
    {
        $aParts = explode('.', $a);
        $bParts = explode('.', $b);

        // Pad shorter array with zeros
        $maxParts = max(count($aParts), count($bParts));
        while (count($aParts) < $maxParts) {
            $aParts[] = '0';
        }
        while (count($bParts) < $maxParts) {
            $bParts[] = '0';
        }

        for ($i = 0; $i < $maxParts; $i++) {
            $aVal = intval($aParts[$i]);
            $bVal = intval($bParts[$i]);
            if ($aVal > $bVal) return 1;
            if ($aVal < $bVal) return -1;
        }

        return 0;
    }

    /**
     * Create a zip backup of the storage directory.
     */
    private function backupStorage(): void
    {
        $storageDir = $this->basePath . '/storage';
        $backupDir = $this->basePath . '/storage/backups';

        if (!is_dir($backupDir)) {
            mkdir($backupDir, 0755, true);
        }

        $timestamp = date('Ymd_His');
        $backupFile = $backupDir . '/core_' . $timestamp . '.zip';

        $zip = new \ZipArchive();
        if ($zip->open($backupFile, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            return;
        }

        // Recursively add storage directory contents
        $this->addDirToZip($zip, $storageDir, 'storage');
        $zip->close();
    }

    /**
     * Recursively add files from a directory to a ZipArchive.
     *
     * @param \ZipArchive $zip
     * @param string $dirPath
     * @param string $basePath
     */
    private function addDirToZip(\ZipArchive $zip, string $dirPath, string $basePath): void
    {
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($dirPath, \RecursiveDirectoryIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::LEAVES_ONLY
        );

        foreach ($iterator as $file) {
            $path = $file->getPathname();
            $relativePath = $basePath . '/' . substr($path, strlen($dirPath) + 1);
            if ($file->isDir()) {
                $zip->addEmptyDir($relativePath);
            } else {
                $zip->addFile($path, $relativePath);
            }
        }
    }

    /**
     * Write maintenance.lock file.
     */
    private function activateMaintenance(): void
    {
        $lockFile = $this->basePath . '/storage/maintenance.lock';
        $dir = dirname($lockFile);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        file_put_contents($lockFile, date('c'));
    }

    /**
     * Delete maintenance.lock file.
     */
    private function deactivateMaintenance(): void
    {
        $lockFile = $this->basePath . '/storage/maintenance.lock';
        if (file_exists($lockFile)) {
            @unlink($lockFile);
        }
    }

    /**
     * Clear the application cache.
     */
    private function clearCache(): void
    {
        $cacheDir = $this->basePath . '/storage/cache';
        if (is_dir($cacheDir)) {
            $this->rrmdir($cacheDir);
            mkdir($cacheDir, 0755, true);
        }
    }

    /**
     * Check if all enabled extensions are compatible with the new version.
     *
     * @return bool
     */
    private function checkExtensionCompatibility(): bool
    {
        $extensionDir = $this->basePath . '/Extension';
        if (!is_dir($extensionDir)) {
            return true;
        }

        $extensions = glob($extensionDir . '/*', GLOB_ONLYDIR);

        foreach ($extensions as $extPath) {
            $configFile = $extPath . '/extension.json';
            if (!file_exists($configFile)) {
                continue;
            }

            $extConfig = json_decode(file_get_contents($configFile), true);
            if (!is_array($extConfig)) {
                continue;
            }

            // Check if extension is enabled
            if (!($extConfig['enabled'] ?? false)) {
                continue;
            }

            // Check requires field
            $requires = $extConfig['requires'] ?? [];
            if (is_array($requires)) {
                foreach ($requires as $dep) {
                    // Simple check: if requires is a list of extension names, ensure they exist
                    // and are enabled
                    if (is_string($dep)) {
                        $depPath = $extensionDir . '/' . $dep;
                        if (is_dir($depPath)) {
                            $depConfigFile = $depPath . '/extension.json';
                            if (file_exists($depConfigFile)) {
                                $depConfig = json_decode(file_get_contents($depConfigFile), true);
                                if (!($depConfig['enabled'] ?? false)) {
                                    return false;
                                }
                            }
                        }
                    }
                }
            }
        }

        return true;
    }

    /**
     * Internal rollback during update (restore app.old, delete it).
     *
     * @param string $oldApp
     * @param string $currentApp
     */
    private function rollbackInternal(string $oldApp, string $currentApp): void
    {
        if (is_dir($currentApp)) {
            $this->rrmdir($currentApp);
        }
        if (is_dir($oldApp)) {
            rename($oldApp, $currentApp);
        }
        $this->deactivateMaintenance();
    }

    /**
     * Copy a directory recursively.
     *
     * @param string $source
     * @param string $destination
     */
    private function copyDir(string $source, string $destination): void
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
            $path = $item->getPathname();
            $relativePath = str_replace($source, $destination, $path);

            if ($item->isDir()) {
                if (!is_dir($relativePath)) {
                    mkdir($relativePath, 0755, true);
                }
            } else {
                copy($path, $relativePath);
            }
        }
    }

    /**
     * Recursively remove a directory.
     *
     * @param string $dir
     */
    private function rrmdir(string $dir): void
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
                @unlink($item->getPathname());
            }
        }

        @rmdir($dir);
    }
}
