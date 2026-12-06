<?php
/**
 * Moothold Forum — Language Pack Manager
 *
 * Manages available, enabled, and installed language packs.
 * Reads pack manifests from /extensions/ directory.
 * Stores enabled packs in config/storage.
 */

namespace Moothold\Core;

class LanguagePackManager
{
    /** @var string */
    private const STORAGE_DIR = '/mnt/Volume/devteam/forum/storage';

    /** @var string */
    private const EXTENSIONS_DIR = '/mnt/Volume/devteam/forum/extensions';

    /** @var string */
    private const CONFIG_FILE = '/mnt/Volume/devteam/forum/storage/config/forum_config.json';

    // ─── Listing ──────────────────────────────────────────────────

    /**
     * List all available language packs from the extensions directory.
     *
     * @return array
     */
    public static function listAvailable(): array
    {
        $packs = [];
        $extDir = self::EXTENSIONS_DIR;

        if (!is_dir($extDir)) {
            return $packs;
        }

        $vendors = scandir($extDir);
        if ($vendors === false) {
            return $packs;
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

                // Only include language pack type
                if (($data['type'] ?? '') !== 'language') continue;

                $packCode = $data['id'] ?? $vendor . '/' . $item;
                $packs[] = [
                    'code'        => $packCode,
                    'name'        => $data['name'] ?? $packCode,
                    'description' => $data['description'] ?? '',
                    'version'     => $data['version'] ?? '0.0.0',
                    'author'      => $data['author'] ?? 'Unknown',
                    'enabled'     => (bool)($data['enabled'] ?? false),
                    'language'    => $data['language'] ?? '',
                    'locale'      => $data['locale'] ?? '',
                    'path'        => $itemPath,
                ];
            }
        }

        return $packs;
    }

    // ─── Enabling / Disabling ─────────────────────────────────────

    /**
     * Enable a language pack by code.
     * Updates the pack's enabled flag in its extension.json.
     *
     * @param string $code Language pack code
     * @return bool
     */
    public static function enablePack(string $code): bool
    {
        $packInfo = self::findPackByCode($code);
        if ($packInfo === null) {
            return false;
        }

        $extensionJson = $packInfo['path'] . '/extension.json';
        if (!file_exists($extensionJson)) {
            return false;
        }

        $data = json_decode(file_get_contents($extensionJson), true) ?? [];
        $data['enabled'] = true;

        $result = file_put_contents(
            $extensionJson,
            json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
            LOCK_EX
        );

        return $result !== false;
    }

    /**
     * Disable a language pack by code.
     *
     * @param string $code Language pack code
     * @return bool
     */
    public static function disablePack(string $code): bool
    {
        $packInfo = self::findPackByCode($code);
        if ($packInfo === null) {
            return false;
        }

        $extensionJson = $packInfo['path'] . '/extension.json';
        if (!file_exists($extensionJson)) {
            return false;
        }

        $data = json_decode(file_get_contents($extensionJson), true) ?? [];
        $data['enabled'] = false;

        $result = file_put_contents(
            $extensionJson,
            json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
            LOCK_EX
        );

        return $result !== false;
    }

    // ─── Download & Install ───────────────────────────────────────

    /**
     * Download and install a language pack from a URL.
     * The URL should point to a .tar.gz or .zip archive containing
     * the extension with an extension.json manifest.
     *
     * @param string $url Download URL
     * @param string $code Target language pack code
     * @return array Result with 'ok' boolean and 'message'
     */
    public static function downloadPack(string $url, string $code): array
    {
        // Validate URL
        $parsed = parse_url($url);
        if ($parsed === false || !isset($parsed['scheme'])) {
            return ['ok' => false, 'message' => 'Invalid URL'];
        }

        // Sanitize the code
        $code = preg_replace('/[^a-zA-Z0-9\/_-]/', '', $code);
        if (empty($code)) {
            return ['ok' => false, 'message' => 'Invalid pack code'];
        }

        // Download the archive
        $tempFile = self::STORAGE_DIR . '/tmp/language_pack_' . $code . '.tar.gz';
        $downloadOk = self::downloadFile($url, $tempFile);

        if (!$downloadOk) {
            @unlink($tempFile);
            return ['ok' => false, 'message' => 'Download failed'];
        }

        // Determine archive type
        $isZip = false;
        if (preg_match('/\.zip$/i', $url)) {
            $isZip = true;
        }

        // Extract archive
        $extractDir = self::STORAGE_DIR . '/tmp/pack_extract_' . uniqid();
        $extractOk = self::extractArchive($tempFile, $extractDir, $isZip);

        @unlink($tempFile);

        if (!$extractOk) {
            self::rrmdir($extractDir);
            return ['ok' => false, 'message' => 'Extraction failed'];
        }

        // Find the extension directory
        $extensionPath = self::locateExtensionDir($extractDir, $code);
        if ($extensionPath === null) {
            self::rrmdir($extractDir);
            return ['ok' => false, 'message' => 'Could not locate extension in archive'];
        }

        // Validate extension.json
        $extensionJson = $extensionPath . '/extension.json';
        if (!file_exists($extensionJson)) {
            self::rrmdir($extractDir);
            return ['ok' => false, 'message' => 'Missing extension.json manifest'];
        }

        $extData = json_decode(file_get_contents($extensionJson), true);
        if (!is_array($extData)) {
            self::rrmdir($extractDir);
            return ['ok' => false, 'message' => 'Invalid extension.json'];
        }

        // Ensure type is language
        if (($extData['type'] ?? '') !== 'language') {
            self::rrmdir($extractDir);
            return ['ok' => false, 'message' => 'Package is not a language pack'];
        }

        // Ensure the code matches
        $extData['id'] = $code;
        $extData['enabled'] = true;

        // Install to extensions directory
        $extDir = self::EXTENSIONS_DIR;
        if (!is_dir($extDir)) {
            @mkdir($extDir, 0755, true);
        }

        $targetPath = $extDir . '/' . $code;

        // Handle vendor/name format
        if (strpos($code, '/') !== false) {
            $vendorDir = dirname($targetPath);
            if (!is_dir($vendorDir)) {
                @mkdir($vendorDir, 0755, true);
            }
            $targetPath = $extDir . '/' . $code;
        }

        // Remove existing target if present
        if (is_dir($targetPath)) {
            self::rrmdir($targetPath);
        }

        // Move extracted content to target
        $result = rename($extensionPath, $targetPath);
        self::rrmdir($extractDir);

        if (!$result) {
            return ['ok' => false, 'message' => 'Installation failed'];
        }

        // Write updated extension.json
        file_put_contents(
            $targetPath . '/extension.json',
            json_encode($extData, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
            LOCK_EX
        );

        return ['ok' => true, 'message' => "Language pack '$code' installed successfully"];
    }

    // ─── Helpers ──────────────────────────────────────────────────

    /**
     * Find a pack by its code.
     *
     * @param string $code
     * @return array|null
     */
    private static function findPackByCode(string $code): ?array
    {
        $packs = self::listAvailable();
        foreach ($packs as $pack) {
            if ($pack['code'] === $code) {
                return $pack;
            }
        }
        return null;
    }

    /**
     * Download a file from URL to local path.
     *
     * @param string $url
     * @param string $target
     * @return bool
     */
    private static function downloadFile(string $url, string $target): bool
    {
        if (!function_exists('curl_init')) {
            // Fallback to file_get_contents
            $context = stream_context_create([
                'http' => ['timeout' => 30, 'header' => 'User-Agent: Moothold Forum/1.0'],
            ]);
            $data = @file_get_contents($url, false, $context);
            if ($data === false) {
                return false;
            }
            return file_put_contents($target, $data, LOCK_EX) !== false;
        }

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL            => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT        => 60,
            CURLOPT_USERAGENT      => 'Moothold Forum/1.0',
        ]);

        $data = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($data === false || $httpCode < 200 || $httpCode >= 300) {
            return false;
        }

        return file_put_contents($target, $data, LOCK_EX) !== false;
    }

    /**
     * Extract an archive (tar.gz or zip) to a directory.
     *
     * @param string $archive
     * @param string $destination
     * @param bool $isZip
     * @return bool
     */
    private static function extractArchive(string $archive, string $destination, bool $isZip = false): bool
    {
        @mkdir($destination, 0755, true);

        if ($isZip) {
            return self::extractZip($archive, $destination);
        }

        // tar.gz extraction
        $result = shell_exec(
            sprintf('tar xzf %s -C %s 2>&1', escapeshellarg($archive), escapeshellarg($destination))
        );

        return $result === '';
    }

    /**
     * Extract a zip archive using PHP's ZipArchive.
     *
     * @param string $archive
     * @param string $destination
     * @return bool
     */
    private static function extractZip(string $archive, string $destination): bool
    {
        if (!class_exists('ZipArchive')) {
            return false;
        }

        $zip = new \ZipArchive();
        $openResult = $zip->open($archive, \ZipArchive::RDONLY);
        if ($openResult !== true) {
            return false;
        }

        $zip->extractTo($destination);
        $zip->close();

        return true;
    }

    /**
     * Locate the extension directory within an extracted archive.
     *
     * @param string $extractDir
     * @param string $code
     * @return string|null
     */
    private static function locateExtensionDir(string $extractDir, string $code): ?string
    {
        // Direct path
        $direct = $extractDir . '/' . $code;
        if (is_dir($direct) && file_exists($direct . '/extension.json')) {
            return $direct;
        }

        // Search for extension.json files
        $files = @glob($extractDir . '/**/extension.json');
        if ($files !== false) {
            foreach ($files as $jsonFile) {
                $path = dirname($jsonFile);
                $data = json_decode(file_get_contents($jsonFile), true);
                if (is_array($data) && ($data['id'] ?? '') === $code) {
                    return $path;
                }
            }
        }

        // Fallback: first directory with extension.json
        if ($files !== false) {
            foreach ($files as $jsonFile) {
                return dirname($jsonFile);
            }
        }

        return null;
    }

    /**
     * Recursively remove a directory.
     *
     * @param string $dir
     */
    private static function rrmdir(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }

        $items = scandir($dir);
        if ($items === false) {
            return;
        }

        foreach ($items as $item) {
            if ($item === '.' || $item === '..') continue;

            $path = $dir . '/' . $item;
            if (is_dir($path)) {
                self::rrmdir($path);
            } else {
                @unlink($path);
            }
        }

        @rmdir($dir);
    }
}
