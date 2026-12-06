<?php
/**
 * Moothold Forum — Theme Manager
 *
 * Manages forum themes: listing installed themes, loading theme data,
 * applying themes globally and per-user, and previewing themes.
 *
 * Themes are located in /extensions/ (vendor/name format) with an
 * extension.json manifest file.
 */

namespace Moothold\Core;

class ThemeManager
{
    /** @var string */
    private const STORAGE_DIR = '/mnt/Volume/devteam/forum/storage';

    /** @var string */
    private const EXTENSIONS_DIR = '/mnt/Volume/devteam/forum/extensions';

    /** @var string */
    private const CONFIG_FILE = '/mnt/Volume/devteam/forum/storage/config/forum_config.json';

    /** @var string */
    private const USERS_FILE = '/mnt/Volume/devteam/forum/storage/data/users.json';

    // ─── Listing ──────────────────────────────────────────────────

    /**
     * List all installed themes with their ids, names, and stylesheets.
     *
     * @return array
     */
    public static function listThemes(): array
    {
        $themes = [];
        $extDir = self::EXTENSIONS_DIR;

        if (!is_dir($extDir)) {
            return $themes;
        }

        $vendors = scandir($extDir);
        if ($vendors === false) {
            return $themes;
        }

        foreach ($vendors as $vendor) {
            if ($vendor === '.' || $vendor === '..') continue;

            $vendorPath = $extDir . '/' . $vendor;
            if (!is_dir($vendorPath)) continue;

            $themes = self::scanThemeVendor($vendorPath, $themes);
        }

        return $themes;
    }

    /**
     * Scan a vendor directory for theme extensions.
     *
     * @param string $vendorPath
     * @param array $themes
     * @return array
     */
    private static function scanThemeVendor(string $vendorPath, array $themes): array
    {
        $items = scandir($vendorPath);
        if ($items === false) {
            return $themes;
        }

        foreach ($items as $item) {
            if ($item === '.' || $item === '..') continue;

            $itemPath = $vendorPath . '/' . $item;
            if (!is_dir($itemPath)) continue;

            $extensionJson = $itemPath . '/extension.json';
            if (!file_exists($extensionJson)) continue;

            $data = json_decode(file_get_contents($extensionJson), true);
            if (!is_array($data)) continue;

            // Only include items marked as theme type
            if (($data['type'] ?? '') !== 'theme') continue;

            $themeId = $data['id'] ?? $vendor . '/' . $item;
            $themes[] = [
                'id'           => $themeId,
                'name'         => $data['name'] ?? $themeId,
                'description'  => $data['description'] ?? '',
                'version'      => $data['version'] ?? '0.0.0',
                'stylesheet'   => self::getThemeStylesheet($itemPath),
                'author'       => $data['author'] ?? 'Unknown',
                'enabled'      => (bool)($data['enabled'] ?? true),
            ];
        }

        return $themes;
    }

    /**
     * Determine the main stylesheet path for a theme.
     *
     * @param string $themePath
     * @return string
     */
    private static function getThemeStylesheet(string $themePath): string
    {
        // Look for common stylesheet locations
        $paths = [
            $themePath . '/style.css',
            $themePath . '/assets/style.css',
            $themePath . '/css/style.css',
            $themePath . '/public/style.css',
        ];

        foreach ($paths as $path) {
            if (file_exists($path)) {
                return $path;
            }
        }

        // Fallback: find first .css in theme directory
        $files = @glob($themePath . '/*.css');
        if ($files !== false && count($files) > 0) {
            return $files[0];
        }

        return '';
    }

    // ─── Retrieval ────────────────────────────────────────────────

    /**
     * Get theme data by id.
     *
     * @param string $id
     * @return array|null
     */
    public static function getTheme(string $id): ?array
    {
        $themes = self::listThemes();

        foreach ($themes as $theme) {
            if ($theme['id'] === $id) {
                return $theme;
            }
        }

        return null;
    }

    // ─── Applying ─────────────────────────────────────────────────

    /**
     * Apply a theme globally by setting the active theme in the config file.
     *
     * @param string $id Theme identifier
     * @return bool
     */
    public static function applyTheme(string $id): bool
    {
        $theme = self::getTheme($id);
        if ($theme === null) {
            return false;
        }

        $configFile = self::CONFIG_FILE;
        if (!file_exists($configFile)) {
            // Create minimal config structure
            $config = ['forum_name' => '', 'flavor' => 'bare'];
        } else {
            $config = json_decode(file_get_contents($configFile), true) ?? ['forum_name' => '', 'flavor' => 'bare'];
        }

        $config['theme'] = $id;
        $result = file_put_contents(
            $configFile,
            json_encode($config, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
            LOCK_EX
        );

        return $result !== false;
    }

    /**
     * Switch the theme for a specific user.
     *
     * @param string $id Theme identifier
     * @param int $userId User id
     * @return bool
     */
    public static function switchTheme(string $id, int $userId): bool
    {
        $theme = self::getTheme($id);
        if ($theme === null) {
            return false;
        }

        $usersFile = self::USERS_FILE;
        if (!file_exists($usersFile)) {
            return false;
        }

        $users = json_decode(file_get_contents($usersFile), true) ?? [];
        if (!is_array($users)) {
            return false;
        }

        foreach ($users as &$user) {
            if (($user['id'] ?? null) === $userId) {
                $user['theme'] = $id;
                break;
            }
        }

        $result = file_put_contents(
            $usersFile,
            json_encode($users, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
            LOCK_EX
        );

        return $result !== false;
    }

    // ─── Preview ──────────────────────────────────────────────────

    /**
     * Get CSS override rules for a theme preview.
     * Reads the theme's style.css and returns parsed CSS rules.
     *
     * @param string $id
     * @return array CSS override rules
     */
    public static function previewTheme(string $id): array
    {
        $theme = self::getTheme($id);
        if ($theme === null) {
            return [];
        }

        $stylesheet = $theme['stylesheet'];
        if (empty($stylesheet) || !file_exists($stylesheet)) {
            return [
                'id'     => $id,
                'name'   => $theme['name'] ?? $id,
                'css'    => '',
                'rules'  => [],
            ];
        }

        $css = file_get_contents($stylesheet);
        $rules = self::parseCssRules($css);

        return [
            'id'     => $id,
            'name'   => $theme['name'] ?? $id,
            'css'    => $css,
            'rules'  => $rules,
        ];
    }

    /**
     * Parse CSS file into structured rules.
     *
     * @param string $css
     * @return array
     */
    private static function parseCssRules(string $css): array
    {
        // Remove comments
        $css = preg_replace('/\/\*[\s\S]*?\*\//', '', $css);
        // Remove @import and @charset declarations
        $css = preg_replace('/@(import|charset)[^;]*;/', '', $css);

        $rules = [];
        // Match selector { ... } blocks
        $pattern = '/([^{}]+?)\s*\{([^}]*)\}/';
        $matches = [];

        if (preg_match_all($pattern, $css, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $match) {
                $selector = trim($match[1]);
                $declarations = trim($match[2]);

                if ($selector === '' || $declarations === '') continue;

                $properties = [];
                $props = explode(';', $declarations);
                foreach ($props as $prop) {
                    $prop = trim($prop);
                    if ($prop === '') continue;

                    $colonPos = strpos($prop, ':');
                    if ($colonPos === false) continue;

                    $property = trim(substr($prop, 0, $colonPos));
                    $value = trim(substr($prop, $colonPos + 1));

                    if ($property !== '' && $value !== '') {
                        $properties[$property] = $value;
                    }
                }

                if (!empty($properties)) {
                    $rules[$selector] = $properties;
                }
            }
        }

        return $rules;
    }
}
