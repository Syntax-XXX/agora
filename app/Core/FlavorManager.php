<?php
/**
 * Moothold Forum — Flavor Manager
 *
 * Manages forum flavors: listing available flavors, installing them
 * (with dependency resolution), and retrieving feature toggles.
 *
 * Flavors are located in /extensions/ (vendor/name format) with an
 * extension.json manifest file.
 */

namespace Moothold\Core;

class FlavorManager
{
    /** @var string */
    private const STORAGE_DIR = '/mnt/Volume/devteam/forum/storage';

    /** @var string */
    private const EXTENSIONS_DIR = '/mnt/Volume/devteam/forum/extensions';

    /** @var string */
    private const CONFIG_FILE = '/mnt/Volume/devteam/forum/storage/config/forum_config.json';

    // ─── Listing ──────────────────────────────────────────────────

    /**
     * List all available flavors from the extensions directory.
     *
     * @return array
     */
    public static function listFlavors(): array
    {
        $flavors = [];
        $extDir = self::EXTENSIONS_DIR;

        if (!is_dir($extDir)) {
            return $flavors;
        }

        $vendors = scandir($extDir);
        if ($vendors === false) {
            return $flavors;
        }

        foreach ($vendors as $vendor) {
            if ($vendor === '.' || $vendor === '..') continue;

            $vendorPath = $extDir . '/' . $vendor;
            if (!is_dir($vendorPath)) continue;

            $items = scandir($vendorPath);
            if ($items === false) continue;

            foreach ($items as $item) {
                if ($item === '.' || $item === '..') continue;

                $itemPath = $vendorPath . '/' . $item;
                if (!is_dir($itemPath)) continue;

                $extensionJson = $itemPath . '/extension.json';
                if (!file_exists($extensionJson)) continue;

                $data = json_decode(file_get_contents($extensionJson), true);
                if (!is_array($data)) continue;

                // Only include items marked as flavor type
                if (($data['type'] ?? '') !== 'flavor') continue;

                $flavorId = $data['id'] ?? $vendor . '/' . $item;
                $flavors[] = [
                    'id'           => $flavorId,
                    'name'         => $data['name'] ?? $flavorId,
                    'description'  => $data['description'] ?? '',
                    'version'      => $data['version'] ?? '0.0.0',
                    'author'       => $data['author'] ?? 'Unknown',
                    'enabled'      => (bool)($data['enabled'] ?? true),
                    'dependencies' => $data['requires'] ?? [],
                    'features'     => $data['features'] ?? [],
                ];
            }
        }

        return $flavors;
    }

    // ─── Retrieval ────────────────────────────────────────────────

    /**
     * Get flavor data including dependencies by id.
     *
     * @param string $id
     * @return array|null
     */
    public static function getFlavor(string $id): ?array
    {
        $flavors = self::listFlavors();

        foreach ($flavors as $flavor) {
            if ($flavor['id'] === $id) {
                return $flavor;
            }
        }

        return null;
    }

    // ─── Installation ─────────────────────────────────────────────

    /**
     * Install a flavor, resolving and installing all dependencies.
     *
     * @param string $id Flavor identifier
     * @return array Result with 'ok' boolean and 'message'
     */
    public static function installFlavor(string $id): array
    {
        $flavor = self::getFlavor($id);
        if ($flavor === null) {
            return ['ok' => false, 'message' => "Flavor '$id' not found"];
        }

        // Resolve dependencies
        $resolved = self::resolveDependencies($id, []);
        if (isset($resolved['error'])) {
            return ['ok' => false, 'message' => $resolved['error']];
        }

        $installed = [];
        foreach ($resolved['dependencies'] as $depId) {
            $result = self::doInstallFlavor($depId);
            if (!$result['ok']) {
                return ['ok' => false, 'message' => "Failed to install dependency '$depId': " . $result['message']];
            }
            $installed[] = $depId;
        }

        // Install the flavor itself
        $result = self::doInstallFlavor($id);
        if (!$result['ok']) {
            return ['ok' => false, 'message' => "Failed to install flavor '$id': " . $result['message']];
        }
        $installed[] = $id;

        // Update config to mark the flavor as active
        self::updateActiveFlavor($id);

        return ['ok' => true, 'message' => "Flavor '$id' installed with " . count($installed) . " dependencies", 'installed' => $installed];
    }

    /**
     * Actually install a flavor (set enabled flag).
     *
     * @param string $id
     * @return array
     */
    private static function doInstallFlavor(string $id): array
    {
        $flavor = self::getFlavor($id);
        if ($flavor === null) {
            return ['ok' => false, 'message' => "Flavor '$id' not found"];
        }

        // Find the extension path
        $extDir = self::EXTENSIONS_DIR;
        $pathParts = explode('/', $id);

        if (count($pathParts) >= 2) {
            $vendorPath = $extDir . '/' . $pathParts[0] . '/' . $pathParts[1];
        } else {
            $vendorPath = $extDir . '/' . $id;
        }

        $extensionJson = $vendorPath . '/extension.json';
        if (!file_exists($extensionJson)) {
            return ['ok' => false, 'message' => "Extension manifest not found at '$vendorPath'"];
        }

        $data = json_decode(file_get_contents($extensionJson), true) ?? [];
        $data['enabled'] = true;

        $result = file_put_contents(
            $extensionJson,
            json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
            LOCK_EX
        );

        if ($result === false) {
            return ['ok' => false, 'message' => "Failed to write extension.json for '$id'"];
        }

        return ['ok' => true, 'message' => "Flavor '$id' enabled"];
    }

    /**
     * Recursively resolve all dependencies for a flavor.
     *
     * @param string $id
     * @param array $visited
     * @return array
     */
    private static function resolveDependencies(string $id, array $visited = []): array
    {
        // Cycle detection
        if (in_array($id, $visited)) {
            return ['error' => "Circular dependency detected involving '$id'"];
        }

        $visited[] = $id;
        $flavor = self::getFlavor($id);
        if ($flavor === null) {
            return ['error' => "Flavor '$id' not found"];
        }

        $dependencies = [];
        $requires = $flavor['dependencies'] ?? [];
        require_once __DIR__ . '/VersionConstraint.php';
        $why = VersionConstraint::check((array)$requires, trim((string)@file_get_contents(__DIR__ . '/../../VERSION')));
        if ($why !== null) { return ['error' => "Flavor '$id': " . $why]; }

        foreach ($requires as $depId => $constraint) {
            if ($depId === 'moothold' || $depId === 'php') continue;
            // Skip if constraint is not a string (already resolved or non-versioned)
            if (is_string($constraint) && strpos($constraint, '^') !== false) {
                // Version constraint - just check existence
                $dep = self::getFlavor($depId);
                if ($dep === null) {
                    return ['error' => "Required dependency '$depId' for '$id' is not available"];
                }
            } elseif (is_string($constraint)) {
                // Simple dependency
                $dep = self::getFlavor($depId);
                if ($dep === null) {
                    return ['error' => "Required dependency '$depId' for '$id' is not available"];
                }
            }

            // Recursively resolve transitive dependencies
            $dep = self::getFlavor($depId);
            if ($dep !== null) {
                $transitive = self::resolveDependencies($depId, $visited);
                if (isset($transitive['error'])) {
                    return $transitive;
                }
                foreach ($transitive['dependencies'] as $tdep) {
                    if (!in_array($tdep, $dependencies)) {
                        $dependencies[] = $tdep;
                    }
                }
            }

            if (!in_array($depId, $dependencies)) {
                $dependencies[] = $depId;
            }
        }

        return ['dependencies' => $dependencies];
    }

    /**
     * Update the active flavor in the config file.
     *
     * @param string $flavorId
     */
    private static function updateActiveFlavor(string $flavorId): void
    {
        $configFile = self::CONFIG_FILE;

        if (file_exists($configFile)) {
            $config = json_decode(file_get_contents($configFile), true) ?? [];
        } else {
            $config = [];
        }

        $config['flavor'] = $flavorId;

        file_put_contents(
            $configFile,
            json_encode($config, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
            LOCK_EX
        );
    }

    // ─── Feature Toggles ──────────────────────────────────────────

    /**
     * Get all enabled feature toggles from installed flavors.
     *
     * @return array
     */
    public static function getFeatureToggles(): array
    {
        $flavors = self::listFlavors();
        $toggles = [];

        foreach ($flavors as $flavor) {
            if (!($flavor['enabled'] ?? false)) {
                continue;
            }

            $features = $flavor['features'] ?? [];
            if (is_array($features)) {
                foreach ($features as $feature => $value) {
                    $toggles[$feature] = $value === true || $value === 'true' || $value === 1;
                }
            }

            // Also check extension.json for additional toggles
            $extDir = self::EXTENSIONS_DIR;
            $pathParts = explode('/', $flavor['id']);

            if (count($pathParts) >= 2) {
                $vendorPath = $extDir . '/' . $pathParts[0] . '/' . $pathParts[1];
            } else {
                $vendorPath = $extDir . '/' . $flavor['id'];
            }

            $extensionJson = $vendorPath . '/extension.json';
            if (file_exists($extensionJson)) {
                $data = json_decode(file_get_contents($extensionJson), true);
                if (is_array($data)) {
                    $extFeatures = $data['features'] ?? [];
                    if (is_array($extFeatures)) {
                        foreach ($extFeatures as $feature => $value) {
                            $toggles[$feature] = $value === true || $value === 'true' || $value === 1;
                        }
                    }
                }
            }
        }

        return $toggles;
    }
}
