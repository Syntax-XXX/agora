<?php
/**
 * Moothold Forum — Extension Manager
 * 
 * Manages the full extension lifecycle:
 * - listExtensions(): list all installed extensions
 * - getInstalledExtension(): get details of a specific extension
 * - enableExtension(): enable an extension
 * - disableExtension(): disable an extension
 * - updateExtension(): update an extension to a new version
 * - uninstallExtension(): remove an extension completely
 * - enableSafeMode(): disable all extensions (for debugging)
 * - disableSafeMode(): re-enable all extensions
 * - isSafeMode(): check if safe mode is active
 * - semverCompare(): compare two semver versions
 * - hasVersionUpgrade(): check if new version > current version
 */

namespace Moothold\Extension;

require_once __DIR__ . '/MigrationRunner.php';

class ExtensionManager
{
    /** @var string */
    private $basePath;

    /** @var string */
    private $safeModeFile;

    /** @var array Cache of extension data */
    private $cache = [];

    /** @var array Cache of extension Api instances for route registration */
    private $apiInstances = [];

    public function __construct(string $basePath)
    {
        $this->basePath = rtrim($basePath, '/');
        $this->safeModeFile = $this->basePath . '/storage/safe_mode.lock';
    }

    // ─── Helpers ──────────────────────────────────────────────────

    /**
     * Extract a zip file to a target directory using system unzip command.
     * @param string $zipPath
     * @param string $targetDir
     * @return bool
     */
    private function extractZip(string $zipPath, string $targetDir): bool
    {
        $cmd = sprintf('unzip -q -o %s -d %s', escapeshellarg($zipPath), escapeshellarg($targetDir));
        $output = [];
        $returnCode = 0;
        exec($cmd, $output, $returnCode);
        return $returnCode === 0 && is_dir($targetDir);
    }

    // ─── Listing ──────────────────────────────────────────────────

    /**
     * List all installed extensions.
     * @return array List of extension info
     */
    public function listExtensions(): array
    {
        $extensions = [];
        $extDir = $this->basePath . '/extensions';
        
        if (!is_dir($extDir)) {
            return $extensions;
        }

        $items = scandir($extDir);
        if ($items === false) {
            return $extensions;
        }

        foreach ($items as $item) {
            if ($item === '.' || $item === '..') continue;
            
            // Extensions are in vendor/name format
            $vendorPath = $extDir . '/' . $item;
            if (!is_dir($vendorPath)) continue;
            
            $vendorItems = @scandir($vendorPath);
            if ($vendorItems === false) continue;
            
            foreach ($vendorItems as $subItem) {
                if ($subItem === '.' || $subItem === '..') continue;
                
                $configFile = $vendorPath . '/' . $subItem . '/extension.json';
                if (!file_exists($configFile)) continue;
                
                $config = json_decode(file_get_contents($configFile), true);
                if (!$config) continue;
                
                $id = $config['id'] ?? ($vendorPath . '/' . $subItem);
                $name = $config['name'] ?? $subItem;
                $version = $config['version'] ?? '0.0.0';
                
                // Check safe mode
                $enabled = ($config["enabled"] ?? true) !== false;
                if ($this->isSafeMode()) {
                    $enabled = false;
                }
                
                $extensions[] = [
                    'id' => $id,
                    'name' => is_array($name) ? ($name['en'] ?? json_encode($name)) : $name,
                    'version' => $version,
                    'enabled' => $enabled,
                    'safe_mode_disabled' => $this->isSafeMode(),
                    'path' => $vendorPath . '/' . $subItem,
                ];
            }
        }

        return $extensions;
    }

    /**
     * Get a specific installed extension's details.
     * @param string $id Extension ID (e.g. 'moothold/reactions')
     * @return array|null Extension data or null if not found
     */
    public function getInstalledExtension(string $id): ?array
    {
        // Search for the extension
        $extDir = $this->basePath . '/extensions';
        if (!is_dir($extDir)) {
            return null;
        }

        // Try direct path (vendor/name)
        $searchPaths = [
            $extDir . '/' . $id,
        ];
        
        foreach ($searchPaths as $searchPath) {
            $configFile = $searchPath . '/extension.json';
            if (file_exists($configFile)) {
                $config = json_decode(file_get_contents($configFile), true);
                if ($config) {
                    $name = $config['name'] ?? $id;
                    $enabled = ($config["enabled"] ?? true) !== false;
                    if ($this->isSafeMode()) {
                        $enabled = false;
                    }
                    return [
                        'id' => $config['id'] ?? $id,
                        'name' => is_array($name) ? ($name['en'] ?? json_encode($name)) : $name,
                        'version' => $config['version'] ?? '0.0.0',
                        'enabled' => $enabled,
                        'safe_mode_disabled' => $this->isSafeMode(),
                        'path' => $searchPath,
                    ];
                }
            }
        }

        return null;
    }

    // ─── Enable / Disable ─────────────────────────────────────────

    /**
     * Enable an extension.
     * @param string $id Extension ID
     * @return array Result with 'ok' boolean
     */
    public function enableExtension(string $id): array
    {
        $ext = $this->getInstalledExtension($id);
        if (!$ext) {
            return ['ok' => false, 'message' => "Extension '$id' not found."];
        }

        $configFile = $ext['path'] . '/extension.json';
        $config = json_decode(file_get_contents($configFile), true);
        $config['enabled'] = true;
        file_put_contents($configFile, json_encode($config, JSON_PRETTY_PRINT));

        // Try onEnable callback if bootstrap exists
        $this->runCallback($ext, 'onEnable');

        // Register extension routes
        $this->registerExtensionRoutes($ext);

        return ['ok' => true, 'message' => "Extension '$id' enabled."];
    }

    /**
     * Disable an extension.
     * @param string $id Extension ID
     * @return array Result with 'ok' boolean
     */
    public function disableExtension(string $id): array
    {
        $ext = $this->getInstalledExtension($id);
        if (!$ext) {
            return ['ok' => false, 'message' => "Extension '$id' not found."];
        }

        $configFile = $ext['path'] . '/extension.json';
        $config = json_decode(file_get_contents($configFile), true);
        $config['enabled'] = false;
        file_put_contents($configFile, json_encode($config, JSON_PRETTY_PRINT));

        // Try onDisable callback
        $this->runCallback($ext, 'onDisable');

        return ['ok' => true, 'message' => "Extension '$id' disabled."];
    }

    /**
     * Run a callback on an extension if its bootstrap exists.
     * @param array $ext Extension data
     * @param string $callback Callback name
     * @return void
     */
    private function runCallback(array $ext, string $callback): void
    {
        $bootstrap = $ext['path'] . '/' . ($ext['bootstrap'] ?? 'src/Extension.php');
        if (!file_exists($bootstrap)) return;

        // Ensure ExtensionInterface is loaded
        require_once $this->basePath . '/app/Extension/ExtensionInterface.php';
        require_once $this->basePath . '/app/Extension/Api.php';

        try { require_once $bootstrap; } catch (\Throwable $e) { error_log('Extension ' . ($ext['id'] ?? '?') . ' failed to load: ' . $e->getMessage()); return; }
        
        $className = 'Moothold\\' . str_replace('/', '\\', $ext['id']);
        if (class_exists($className)) {
            $instance = new $className();
            if (method_exists($instance, $callback)) {
                $instance->$callback();
            }
        }
    }

    // ─── Route Registration ────────────────────────────────────────

    /**
     * Register routes for an enabled extension by calling its register() method.
     * @param array $ext Extension data
     * @return void
     */
    private function registerExtensionRoutes(array $ext): void
    {
        $bootstrap = $ext['path'] . '/' . ($ext['bootstrap'] ?? 'src/Extension.php');
        if (!file_exists($bootstrap)) return;

        // Ensure ExtensionInterface is loaded
        require_once $this->basePath . '/app/Extension/ExtensionInterface.php';
        require_once $this->basePath . '/app/Extension/Api.php';
        require_once $this->basePath . '/app/Core/Router.php';

        try { require_once $bootstrap; } catch (\Throwable $e) { error_log('Extension ' . ($ext['id'] ?? '?') . ' failed to load: ' . $e->getMessage()); return; }
        
        // Resolve class name from extension ID
        // ID format: vendor/name (e.g., moothold/auth-oidc, moothold/reactions)
        // Namespace: Vendor\\Name\\Extension (e.g., Moothold\\auth_oidc\\Extension)
        // Class: Extension
        $parts = explode('/', $ext['id']);
        if (count($parts) !== 2) return;
        $vendor = $parts[0];
        $name = str_replace('-', '_', $parts[1]);
        $className = "Moothold\\{$name}\\Extension\\Extension";

        if (!class_exists($className)) return;

        $instance = new $className();
        if (method_exists($instance, 'setBasePath')) {
            $instance->setBasePath($this->basePath);
        }
        if (!method_exists($instance, 'register')) return;

        $api = new Api($ext['id']);
        $instance->register($api);

        // Store API instance for later route registration
        $this->apiInstances[$ext['id']] = $api;

        // Register routes with main Router
        $this->registerApiRoutes($api);
    }

    /**
     * Register all routes from an Api instance with the main Router.
     * @param Api $api
     * @return void
     */
    private function registerApiRoutes(Api $api): void
    {
        $routes = $api->getRoutes();
        foreach ($routes as $route) {
            $method = $route['method'];
            $pattern = $route['pattern'];
            $callback = $route['callback'];
            
            // Convert pattern to Router format
            $routerPattern = $pattern;
            if (strpos($pattern, '{') !== false) {
                // Pattern already uses {param} format, which Router understands
            }
            
            // Wrap callback to handle response format
            $wrappedCallback = function ($params = []) use ($callback) {
                $result = $callback($params);
                if (is_array($result)) {
                    header('Content-Type: application/json');
                    echo json_encode($result);
                }
            };
            
            // Register with Router
            \Moothold\Core\Router::add($method, $routerPattern, $wrappedCallback);
        }
    }

    /**
     * Register routes for all enabled extensions.
     * Should be called during Router::boot() or application bootstrap.
     * @return void
     */
    public function registerAllEnabledExtensionRoutes(): void
    {
        if ($this->isSafeMode()) return;
        
        $extensions = $this->listExtensions();
        foreach ($extensions as $ext) {
            if (!$ext['enabled']) continue;
            $this->registerExtensionRoutes($ext);
        }
    }

    // ─── Update ───────────────────────────────────────────────────

    /**
     * Update an extension to a new version.
     * Copies the new version from $newPath, runs migrations, verifies boot.
     * On failure, rolls back to the old version.
     * @param string $id Extension ID
     * @param string $newPath Path to the new version directory
     * @param string $newVersion Version string
     * @return array Result with 'ok' boolean
     */
    public function updateExtension(string $id, string $newPath, string $newVersion = ''): array
    {
        $ext = $this->getInstalledExtension($id);
        if (!$ext) {
            return ['ok' => false, 'message' => "Extension '$id' not found."];
        }

        $oldVersion = $ext['version'];
        $oldPath = $ext['path'];
        $configFile = $oldPath . '/extension.json';
        
        // Backup old extension
        $backupDir = $this->basePath . '/storage/backups/extensions';
        mkdir($backupDir, 0755, true);
        $backupPath = $backupDir . '/' . $id . '_' . date('Ymd_His');
        $this->copyDirectory($newPath, $backupPath);
        
        // If newVersion not provided, read from new path
        if ($newVersion === '' && file_exists($newPath . '/extension.json')) {
            $newConfig = json_decode(file_get_contents($newPath . '/extension.json'), true);
            $newVersion = $newConfig['version'] ?? $oldVersion;
        }

        // Check if new version is actually newer
        if ($this->semverCompare($newVersion, $oldVersion) <= 0) {
            $this->rrmdir($backupPath);
            return ['ok' => false, 'message' => "Version $newVersion is not newer than $oldVersion."];
        }

        // Swap: copy new files over old
        $this->copyDirectory($newPath, $oldPath);

        // Update version in extension.json
        $config = json_decode(file_get_contents($configFile), true);
        $config['version'] = $newVersion;
        if (!isset($config['id'])) {
            $config['id'] = $id;
        }
        if (!isset($config['enabled'])) {
            $config['enabled'] = true;
        }
        file_put_contents($configFile, json_encode($config, JSON_PRETTY_PRINT));

        // Clear cache
        $this->cache = [];

        // Run up migrations if any
        $migrationPath = $oldPath . '/migrations';
        if (is_dir($migrationPath)) {
            $migrationRunner = new MigrationRunner($id, $oldPath, $this->basePath);
            $migrationResult = $migrationRunner->migrateUp();
            if (!$migrationResult['ok']) {
                // Rollback: restore from backup
                $this->rrmdir($oldPath);
                $this->copyDirectory($backupPath, $oldPath);
                // Restore old version
                $config = json_decode(file_get_contents($configFile), true);
                $config['version'] = $oldVersion;
                file_put_contents($configFile, json_encode($config, JSON_PRETTY_PRINT));
                $this->rrmdir($backupPath);
                return ['ok' => false, 'message' => "Migration failed: " . $migrationResult['message']];
            }
        }

        // Try onEnable on the updated version
        $this->runCallback([
            'id' => $id,
            'path' => $oldPath,
            'bootstrap' => $config['bootstrap'] ?? 'src/Extension.php',
        ], 'onEnable');

        $this->rrmdir($backupPath);

        return [
            'ok' => true,
            'message' => "Extension '$id' updated to $newVersion.",
            'old_version' => $oldVersion,
            'new_version' => $newVersion,
        ];
    }

    // ─── Install ──────────────────────────────────────────────────

    /**
     * Install an extension from a path (unpack from zip or copy).
     * @param string $zipPath Path to zip file or directory
     * @param string $targetId Extension ID (e.g. 'vendor/name')
     * @return array Result with 'ok' boolean
     */
    public function installExtension(string $zipPath, string $targetId = ''): array
    {
        $tempDir = $this->basePath . '/storage/tmp/extension_install';
        @mkdir($tempDir, 0755, true);

        // Unpack zip or copy directory
        if (is_file($zipPath) && pathinfo($zipPath, PATHINFO_EXTENSION) === 'zip') {
            if (!$this->extractZip($zipPath, $tempDir)) {
                return ['ok' => false, 'message' => 'Invalid ZIP file.'];
            }
        } elseif (is_dir($zipPath)) {
            foreach (scandir($zipPath) as $item) {
                if ($item === '.' || $item === '..') continue;
                $srcItem = $zipPath . '/' . $item;
                if (is_file($srcItem)) {
                    copy($srcItem, $tempDir . '/' . $item);
                } else {
                    $this->copyDirectory($srcItem, $tempDir . '/' . $item);
                }
            }
        } else {
            return ['ok' => false, 'message' => 'Invalid source path.'];
        }

        // Find the extension directory (might be nested)
        $extPath = $this->findExtensionDir($tempDir);
        if (!$extPath) {
            $this->rrmdir($tempDir);
            return ['ok' => false, 'message' => 'No extension.json found in package.'];
        }

        // Read extension info
        $configFile = $extPath . '/extension.json';
        $config = json_decode(file_get_contents($configFile), true);
        if (!$config) {
            $this->rrmdir($tempDir);
            return ['ok' => false, 'message' => 'Invalid extension.json.'];
        }

        // Use targetId if provided, otherwise read from config
        $id = $targetId ?: ($config['id'] ?? basename(dirname($extPath)) . '/' . basename($extPath));
        $config['id'] = $id;
        require_once __DIR__ . '/../Core/VersionConstraint.php';
        $why = \Moothold\Core\VersionConstraint::check((array)($config['requires'] ?? []), trim((string)@file_get_contents($this->basePath . '/VERSION')));
        if ($why !== null) { $this->rrmdir($tempDir); return ['ok' => false, 'message' => "Cannot install '$id': " . $why]; }

        // Determine install path
        $installPath = $this->basePath . '/extensions/' . str_replace('/', '/', $id);
        $installPath = preg_replace('#/+#', '/', $installPath);

        // Check if already installed
        if (is_dir($installPath) && file_exists($installPath . '/extension.json')) {
            $this->rrmdir($tempDir);
            return ['ok' => false, 'message' => "Extension '$id' is already installed."];
        }

        // Move to install path
        @mkdir(dirname($installPath), 0755, true);
        rename($extPath, $installPath);

        try {
            // Clear version if installing (keep version from config)
            file_put_contents($installPath . "/extension.json", json_encode($config, JSON_PRETTY_PRINT));

            // Run migrations if any
            $migrationPath = $installPath . '/migrations';
            if (is_dir($migrationPath)) {
                $migrationRunner = new MigrationRunner($id, $installPath, $this->basePath);
                $migrationResult = $migrationRunner->migrateUp();
                if (!$migrationResult['ok']) {
                    // Rollback: remove extension
                    $this->rrmdir($installPath);
                    $this->rrmdir($tempDir);
                    return ['ok' => false, 'message' => "Installation failed (migrations): " . $migrationResult['message']];
                }
            }

            // Try onEnable
            $this->runCallback([
                'id' => $id,
                'path' => $installPath,
                'bootstrap' => $config['bootstrap'] ?? 'src/Extension.php',
            ], 'onEnable');

        } catch (\Throwable $e) {
            // All-or-nothing: any error after install path creation means rollback
            $this->rrmdir($installPath);
            $this->rrmdir($tempDir);
            return ['ok' => false, 'message' => "Installation failed: " . $e->getMessage()];
        }

        $this->rrmdir($tempDir);

        return [
            'ok' => true,
            'message' => "Extension '$id' installed.",
            'id' => $id,
            'version' => $config['version'] ?? '1.0.0',
        ];
    }

    /**
     * Find the extension directory (may be nested in zip).
     * @param string $path
     * @return string|null
     */
    private function findExtensionDir(string $path): ?string
    {
        if (file_exists($path . '/extension.json')) {
            return $path;
        }
        
        foreach (scandir($path) as $item) {
            if ($item === '.' || $item === '..') continue;
            $subPath = $path . '/' . $item;
            if (is_dir($subPath)) {
                $result = $this->findExtensionDir($subPath);
                if ($result) return $result;
            }
        }
        return null;
    }

    // ─── Uninstall ────────────────────────────────────────────────

    /**
     * Uninstall an extension (runs down migrations, removes files).
     * @param string $id Extension ID
     * @return array Result with 'ok' boolean
     */
    public function uninstallExtension(string $id): array
    {
        $ext = $this->getInstalledExtension($id);
        if (!$ext) {
            return ['ok' => false, 'message' => "Extension '$id' not found."];
        }

        // Run down migrations
        $migrationPath = $ext['path'] . '/migrations';
        if (is_dir($migrationPath)) {
            $migrationRunner = new MigrationRunner($id, $ext['path'], $this->basePath);
            $migrationResult = $migrationRunner->migrateDown();
            if (!$migrationResult['ok']) {
                // Log but don't block uninstall
                error_log("Migration down failed for $id: " . $migrationResult['message']);
            }
        }

        // Try onUninstall
        $this->runCallback([
            'id' => $id,
            'path' => $ext['path'],
            'bootstrap' => ($ext['bootstrap'] ?? 'src/Extension.php'),
        ], 'onUninstall');

        // Remove extension directory
        $this->rrmdir($ext['path']);

        return ['ok' => true, 'message' => "Extension '$id' uninstalled."];
    }

    // ─── Safe Mode ────────────────────────────────────────────────

    /**
     * Enable safe mode (disable all extensions).
     * @return array Result
     */
    public function enableSafeMode(): array
    {
        // Create lock file
        file_put_contents($this->safeModeFile, date('c'));

        // Disable all extensions
        $extensions = $this->listExtensions();
        foreach ($extensions as $ext) {
            if ($ext['enabled']) {
                $this->disableExtension($ext['id']);
            }
        }

        return ['ok' => true, 'message' => 'Safe mode enabled. All extensions disabled.'];
    }

    /**
     * Disable safe mode (re-enable all extensions).
     * @return array Result
     */
    public function disableSafeMode(): array
    {
        // Remove lock file
        if (file_exists($this->safeModeFile)) {
            unlink($this->safeModeFile);
        }

        // Re-enable all extensions
        $extensions = $this->listExtensions();
        foreach ($extensions as $ext) {
            if (!$ext['enabled']) {
                $this->enableExtension($ext['id']);
            }
        }

        return ['ok' => true, 'message' => 'Safe mode disabled.'];
    }

    /**
     * Check if safe mode is active.
     * @return bool
     */
    public function isSafeMode(): bool
    {
        return file_exists($this->safeModeFile);
    }

    // ─── Version Comparison ───────────────────────────────────────

    /**
     * Compare two semver version strings.
     * @param string $v1
     * @param string $v2
     * @return int -1 if v1 < v2, 0 if equal, 1 if v1 > v2
     */
    public function semverCompare(string $v1, string $v2): int
    {
        // Strip leading 'v' or 'V'
        $v1 = ltrim($v1, 'vV');
        $v2 = ltrim($v2, 'vV');

        $parts1 = explode('.', $v1);
        $parts2 = explode('.', $v2);

        // Pad to same length
        while (count($parts1) < 3) $parts1[] = '0';
        while (count($parts2) < 3) $parts2[] = '0';

        for ($i = 0; $i < 3; $i++) {
            $p1 = (int)preg_replace('/[^0-9]/', '', $parts1[$i] ?? '0');
            $p2 = (int)preg_replace('/[^0-9]/', '', $parts2[$i] ?? '0');
            if ($p1 < $p2) return -1;
            if ($p1 > $p2) return 1;
        }

        return 0;
    }

    /**
     * Check if new version is higher than current version.
     * @param string $current
     * @param string $new
     * @return bool
     */
    public function hasVersionUpgrade(string $current, string $new): bool
    {
        return $this->semverCompare($current, $new) < 0;
    }

    // ─── Helpers ──────────────────────────────────────────────────

    /**
     * Copy a directory recursively.
     * @param string $src
     * @param string $dst
     * @return void
     */
    private function copyDirectory(string $src, string $dst): void
    {
        @mkdir($dst, 0755, true);
        foreach (scandir($src) as $item) {
            if ($item === '.' || $item === '..') continue;
            $srcPath = $src . '/' . $item;
            $dstPath = $dst . '/' . $item;
            if (is_dir($srcPath)) {
                $this->copyDirectory($srcPath, $dstPath);
            } else {
                copy($srcPath, $dstPath);
            }
        }
    }

    /**
     * Recursively remove a directory.
     * @param string $dir
     * @return void
     */
    private static function rrmdir(string $dir): void
    {
        if (!is_dir($dir)) return;
        $files = array_diff(scandir($dir), ['.', '..']);
        foreach ($files as $file) {
            $path = $dir . '/' . $file;
            is_dir($path) ? self::rrmdir($path) : @unlink($path);
        }
        @rmdir($dir);
    }

    // ─── Registry Update ───────────────────────────────────────────────

    /**
     * Update an extension from the registry.
     * Downloads from registry URL, verifies integrity, atomically swaps files.
     * Rollback on any failure.
     * @param string  Extension ID (e.g. 'vendor/name')
     * @param string  Base URL of the registry (e.g. 'https://registry.moothold.example/api')
     * @param string  API key for the registry (optional)
     * @return array ['ok'=>true, 'new_version'=>..., 'old_version'=>...] or error
     */
    public function updateFromRegistry(string $extensionId, string $registryUrl, string $apiKey = ''): array {
        $info = $this->getInstalledExtension($extensionId);
        if (!$info) {
            return ['ok' => false, 'message' => "Extension '$extensionId' not installed."];
        }

        $oldVersion = $info['version'];
        $extensionPath = $info['path'];
        $extensionJson = $extensionPath . '/extension.json';

        // 1. Download from registry
        $downloadUrl = rtrim($registryUrl, '/') . '/extensions/' . urlencode($extensionId) . '/download';
        $zipPath = sys_get_temp_dir() . '/moothold_ext_' . preg_replace('/[^a-zA-Z0-9_]/', '_', $extensionId) . '.zip';

        $context = stream_context_create([
            'http' => [
                'header' => $apiKey ? "Authorization: Bearer $apiKey\r\n" : '',
                'timeout' => 30,
            ],
        ]);
        $zipContent = @file_get_contents($downloadUrl, false, $context);
        if ($zipContent === false) {
            @unlink($zipPath);
            return ['ok' => false, 'message' => "Failed to download extension '$extensionId' from registry."];
        }
        file_put_contents($zipPath, $zipContent);

        // 2. Verify integrity (SHA-256 hash)
        $hashUrl = rtrim($registryUrl, '/') . '/extensions/' . urlencode($extensionId) . '/sha256';
        $expectedHash = @file_get_contents($hashUrl, false, $context);
        if ($expectedHash !== false) {
            $actualHash = hash_file('sha256', $zipPath);
            if ($actualHash !== trim($expectedHash)) {
                @unlink($zipPath);
                return ['ok' => false, 'message' => "SHA-256 verification failed for $extensionId"];
            }
        }

        // 3. Extract to temp directory
        $tempDir = $this->basePath . '/storage/tmp/extension_update';
        @mkdir($tempDir, 0755, true);
        if (!$this->extractZip($zipPath, $tempDir)) {
            @unlink($zipPath);
            self::rrmdir($tempDir);
            return ['ok' => false, 'message' => 'Failed to open downloaded extension zip.'];
        }
        @unlink($zipPath);

        // Find the extracted directory (might be nested)
        $items = scandir($tempDir);
        foreach ($items as $item) {
            $itemPath = $tempDir . '/' . $item;
            if ($item !== '.' && $item !== '..' && is_dir($itemPath)) {
                $extractDir = $itemPath;
                break;
            }
        }
        $extractDir = $extractDir ?? $tempDir;

        // 4. Check version is newer
        $newJson = $extractDir . '/extension.json';
        if (!file_exists($newJson)) {
            self::rrmdir($tempDir);
            return ['ok' => false, 'message' => "Invalid extension package for '$extensionId'."];
        }
        $newInfo = json_decode(file_get_contents($newJson), true);
        $newVersion = $newInfo['version'] ?? $oldVersion;
        if ($this->semverCompare($newVersion, $oldVersion) <= 0) {
            self::rrmdir($tempDir);
            return ['ok' => false, 'message' => "No version upgrade available."];
        }

        // 5. Atomic swap: backup old, copy new, then remove old
        $backupDir = $this->basePath . '/storage/backups/extensions/' . $extensionId . '_' . date('Ymd_His');
        self::rrmdir($backupDir);
        self::copyDirectory($extensionPath, $backupDir);
        self::rrmdir($extensionPath);
        self::copyDirectory($extractDir, $extensionPath);
        self::rrmdir($extractDir);

        // Update version
        $extData = json_decode(file_get_contents($extensionJson), true);
        $extData['version'] = $newVersion;
        if (!isset($extData['enabled'])) $extData['enabled'] = true;
        file_put_contents($extensionJson, json_encode($extData, JSON_PRETTY_PRINT));

        // 6. Run migrations
        $migrationDir = $extensionPath . '/migrations';
        if (is_dir($migrationDir)) {
            $runner = new MigrationRunner($extensionId, $migrationDir, $this->basePath);
            $result = $runner->migrateUp();
            if (!$result['ok']) {
                // Rollback: restore from backup
                self::rrmdir($extensionPath);
                self::copyDirectory($backupDir, $extensionPath);
                $extData = json_decode(file_get_contents($extensionJson), true);
                $extData['version'] = $oldVersion;
                file_put_contents($extensionJson, json_encode($extData, JSON_PRETTY_PRINT));
                self::rrmdir($backupDir);
                return ['ok' => false, 'message' => "Migration failed after update, rolled back: " . $result['message']];
            }
        }

        // Try onEnable
        $this->runCallback(['id' => $extensionId, 'path' => $extensionPath, 'bootstrap' => $extData['bootstrap'] ?? 'src/Extension.php'], 'onEnable');

        self::rrmdir($tempDir);
        $this->cache = [];

        return ['ok' => true, 'message' => "Extension '$extensionId' updated to $newVersion.", 'old_version' => $oldVersion, 'new_version' => $newVersion];
    }
}
