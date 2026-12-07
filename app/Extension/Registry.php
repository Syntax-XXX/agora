<?php
/**
 * Moothold Forum — Official Registry client.
 *
 * Fetches the signed index, caches it, and installs extensions
 * from the registry (download, sha256 verify, then ExtensionManager).
 */

namespace Moothold\Extension;

class Registry
{
    private string $basePath;
    private string $url;
    private ?array $cachedIndex = null;
    private ?string $lastError = null;
    private static int $cacheTtl = 600; // 10 minutes

    public function __construct(string $basePath)
    {
        $this->basePath = $basePath;

        // Resolve registry URL: config > env > default
        $this->url = $this->resolveRegistryUrl();
    }

    /**
     * Resolve registry URL from config, env var, then default.
     */
    private function resolveRegistryUrl(): string
    {
        // 1) Config (storage/app.config.json)
        $configPath = $this->basePath . '/storage/app.config.json';
        if (file_exists($configPath)) {
            $json = @file_get_contents($configPath);
            if ($json !== false) {
                $config = json_decode($json, true);
                if (is_array($config) && !empty($config['registry_url'])) {
                    return rtrim($config['registry_url'], '/');
                }
            }
        }

        // 2) Environment variable
        $envUrl = getenv('MOOTHOLD_REGISTRY_URL');
        if ($envUrl !== false && $envUrl !== '') {
            return rtrim($envUrl, '/');
        }

        // 3) Default
        return 'https://syntax-xxx.github.io/moothold-extensions';
    }

    public function url(): string
    {
        return $this->url;
    }

    /**
     * Get the public key path for signature verification.
     */
    private function publicKeyPath(): ?string
    {
        // Try config first
        $configPath = $this->basePath . '/storage/app.config.json';
        if (file_exists($configPath)) {
            $json = @file_get_contents($configPath);
            if ($json !== false) {
                $config = json_decode($json, true);
                if (is_array($config) && !empty($config['registry_key']) && file_exists($config['registry_key'])) {
                    return $config['registry_key'];
                }
            }
        }

        // Fall back to config/registry.pub
        $keyPath = $this->basePath . '/config/registry.pub';
        if (file_exists($keyPath)) {
            return $keyPath;
        }

        return null;
    }

    /**
     * Fetch and verify the registry index.
     *
     * Returns an array on success:
     *   ['index' => $decoded, 'packages' => [...], 'flavors' => [...]]
     * Returns ['error' => $message] on failure.
     */
    public function fetchIndex(): array
    {
        // Try cache first (storage/cache/registry-index.json)
        $cachePath = $this->basePath . '/storage/cache/registry-index.json';
        if (file_exists($cachePath)) {
            $json = @file_get_contents($cachePath);
            if ($json !== false) {
                $data = json_decode($json, true);
                if (is_array($data) && isset($data['_fetched_at']) && isset($data['index'])) {
                    $age = time() - (int)$data['_fetched_at'];
                    if ($age < self::$cacheTtl) {
                        return ['index' => $data['index'], 'packages' => $data['index']['packages'] ?? [], 'flavors' => $data['index']['flavors'] ?? []];
                    }
                }
            }
        }

        return $this->fetchAndCache($cachePath);
    }

    private function fetchAndCache(string $cachePath): array
    {
        $context = stream_context_create([
            'http' => [
                'timeout' => 15,
                'user_agent' => 'Moothold/1.0',
            ],
        ]);

        $indexUrl = $this->url . '/index.json';
        $content = @file_get_contents($indexUrl, false, $context);
        if ($content === false) {
            $this->lastError = "Failed to fetch index from {$indexUrl}";
            return ['error' => $this->lastError];
        }

        $index = json_decode($content, true);
        if ($index === null) {
            $this->lastError = "Failed to parse index JSON from {$indexUrl}";
            return ['error' => $this->lastError];
        }

        // Verify signature — fail CLOSED: no public key = refuse
        $pubKeyPath = $this->publicKeyPath();
        if (!$pubKeyPath || !file_exists($pubKeyPath)) {
            $this->lastError = "registry key missing";
            return ['error' => $this->lastError];
        }

        $sigUrl = $indexUrl . '.sig';
        $signature = @file_get_contents($sigUrl, false, $context);
        if ($signature === false) {
            $this->lastError = "Could not fetch signature from {$sigUrl}";
            return ['error' => $this->lastError];
        }

        $publicKeyPem = @file_get_contents($pubKeyPath);
        if ($publicKeyPem === false) {
            $this->lastError = "Could not read public key from {$pubKeyPath}";
            return ['error' => $this->lastError];
        }

        $publicKey = openssl_pkey_get_public($publicKeyPem);
        if ($publicKey === false) {
            $this->lastError = "Could not load public key from {$pubKeyPath}";
            return ['error' => $this->lastError];
        }

        $ok = openssl_verify($content, $signature, $publicKey, OPENSSL_ALGO_SHA256);
        if ($ok !== 1) {
            $this->lastError = "Index signature verification failed";
            return ['error' => $this->lastError];
        }

        // Cache the index
        $cacheDir = dirname($cachePath);
        if (!is_dir($cacheDir)) {
            @mkdir($cacheDir, 0755, true);
        }
        $cacheData = [
            '_fetched_at' => time(),
            'index' => $index,
        ];
        @file_put_contents($cachePath, json_encode($cacheData, JSON_PRETTY_PRINT), LOCK_EX);

        return [
            'index' => $index,
            'packages' => $index['packages'] ?? [],
            'flavors' => $index['flavors'] ?? [],
        ];
    }

    /**
     * Get the last error message (if any).
     */
    public function lastError(): ?string
    {
        return $this->lastError;
    }

    /**
     * Install an extension from the registry.
     *
     * Downloads the zip, verifies sha256, then calls ExtensionManager::installExtension.
     * Returns ['ok' => bool, 'message' => string, ...].
     */
    public function install(string $id): array
    {
        $result = $this->fetchIndex();
        if (isset($result['error'])) {
            return ['ok' => false, 'message' => $result['error']];
        }

        // Find the package
        $package = null;
        foreach (($result['packages'] ?? []) as $pkg) {
            if (isset($pkg['id']) && $pkg['id'] === $id) {
                $package = $pkg;
                break;
            }
        }

        if ($package === null) {
            return ['ok' => false, 'message' => "Extension '$id' not found in registry"];
        }

        // Get download URL, rewrite host to our registry base
        $downloadUrl = $package['download_url'] ?? '';
        if ($downloadUrl !== '') {
            $parsed = parse_url($downloadUrl);
            if ($parsed && isset($parsed['path'])) {
                $pos = strpos($parsed['path'], '/packages/');
                $rel = $pos !== false ? substr($parsed['path'], $pos + 1) : ltrim($parsed['path'], '/');
                $downloadUrl = rtrim($this->url, '/') . '/' . $rel;
            }
        }

        if ($downloadUrl === '') {
            return ['ok' => false, 'message' => "Extension '$id' has no download_url"];
        }

        // Create a temp file in storage/tmp
        $tmpDir = $this->basePath . '/storage/tmp';
        if (!is_dir($tmpDir)) {
            @mkdir($tmpDir, 0755, true);
        }
        $tempFile = $tmpDir . '/registry_' . bin2hex(random_bytes(8)) . '.zip';

        // Download zip
        $context = stream_context_create([
            'http' => [
                'timeout' => 30,
                'user_agent' => 'Moothold/1.0',
            ],
        ]);
        $zipContent = @file_get_contents($downloadUrl, false, $context);
        if ($zipContent === false) {
            @unlink($tempFile);
            return ['ok' => false, 'message' => "Failed to download '$id'"];
        }

        if (file_put_contents($tempFile, $zipContent) === false) {
            @unlink($tempFile);
            return ['ok' => false, 'message' => "Failed to save downloaded '$id'"];
        }

        // Verify sha256
        $expectedSha = $package['sha256'] ?? '';
        if ($expectedSha !== '' && sha1_file($tempFile) !== null) {
            $actualSha = hash_file('sha256', $tempFile);
            if (!hash_equals($actualSha, $expectedSha)) {
                @unlink($tempFile);
                return ['ok' => false, 'message' => "SHA-256 verification failed for '$id'"];
            }
        }

        // Install using ExtensionManager
        $managerPath = $this->basePath . '/app/Extension/ExtensionManager.php';
        if (!file_exists($managerPath)) {
            @unlink($tempFile);
            return ['ok' => false, 'message' => "ExtensionManager.php not found"];
        }
        require_once $managerPath;

        $manager = new \Moothold\Extension\ExtensionManager($this->basePath);
        $installResult = $manager->installExtension($tempFile);

        @unlink($tempFile);

        if ($installResult['ok']) {
            return ['ok' => true, 'message' => $installResult['message'] ?? "Extension '$id' installed successfully"];
        }

        return ['ok' => false, 'message' => $installResult['message'] ?? "Failed to install '$id'"];
    }
}
