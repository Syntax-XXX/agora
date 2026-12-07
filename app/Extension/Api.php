<?php
/**
 * Moothold Forum — Extension API
 * 
 * Provides the interface that extensions use to integrate with the core:
 * - addRoute(): register HTTP routes
 * - addEvent(): register event listeners
 * - dispatchEvent(): fire an event
 * - addAssets(): register CSS/JS assets
 * - addPermission(): register permission checks
 * - addAdminPage(): register admin pages
 * - addAdminSetting(): register admin settings
 */

namespace Moothold\Extension;

use Closure;

class Api
{
    /** @var array */
    private $routes = [];

    /** @var array */
    private $listeners = [];

    /** @var array */
    private $assets = ['css' => [], 'js' => []];

    /** @var array */
    private $permissions = [];

    /** @var array */
    private $adminPages = [];

    /** @var array */
    private $settings = [];

    /** @var array */
    private $events = [];

    /** @var string */
    private $extensionId;

    /** @var array<string, self> */
    private static array $instances = [];

    public function __construct(string $extensionId)
    {
        $this->extensionId = $extensionId;
        self::$instances[$extensionId] = $this;
    }

    /** Fire an event on every registered extension Api; listener errors are logged, never thrown. */
    public static function fire(string $event, array $args = []): array
    {
        $all = [];
        error_log('DEBUG Api::fire event=' . $event . ' instances=' . count(self::$instances));
        foreach (self::$instances as $id => $api) {
            try {
                $results = $api->dispatchEvent($event, $args);
                error_log('DEBUG Api::fire id=' . $id . ' results_count=' . count($results));
                foreach ($results as $r) {
                    error_log('DEBUG Api::fire result_type=' . gettype($r) . ' keys=' . (is_array($r) ? implode(',', array_keys($r)) : 'N/A'));
                    $all[] = $r;
                }
            }
            catch (\Throwable $e) { error_log('Event ' . $event . ' listener failed: ' . $e->getMessage()); }
        }
        return $all;
    }

    /**
     * Register an HTTP route.
     * @param string $method HTTP method (GET, POST, ANY)
     * @param string $pattern URL pattern (e.g. '/admin/extensions/<action>')
     * @param callable $callback Handler function
     * @param array $options Route options (permission, csrf, etc.)
     * @return void
     */
    public function addRoute(string $method, string $pattern, callable $callback, array $options = []): void
    {
        $this->routes[] = [
            'method' => strtoupper($method),
            'pattern' => $pattern,
            'callback' => $callback,
            'options' => array_merge(['csrf' => true, 'permission' => null], $options),
        ];
    }

    /**
     * Register multiple HTTP routes at once.
     * @param array $routes Array of 'METHOD /path' => callback
     * @return void
     */
    public function addRoutes(array $routes): void
    {
        foreach ($routes as $key => $callback) {
            if (is_string($key)) {
                // Format: 'METHOD /path' => callback
                $parts = explode(' ', $key, 2);
                if (count($parts) === 2) {
                    $this->addRoute($parts[0], $parts[1], $callback);
                }
            }
        }
    }

    /**
     * Register an event listener.
     * @param string $event Event name (e.g. 'post.created', 'cron.hourly')
     * @param callable $listener Handler function
     * @return void
     */
    public function addEvent(string $event, callable $listener): void
    {
        if (!isset($this->listeners[$event])) {
            $this->listeners[$event] = [];
        }
        $this->listeners[$event][] = $listener;
    }

    /**
     * Register multiple event listeners at once.
     * @param array $events Array of event => listener
     * @return void
     */
    public function addEvents(array $events): void
    {
        foreach ($events as $event => $listener) {
            $this->addEvent($event, $listener);
        }
    }

    /**
     * Fire an event. All registered listeners are called.
     * @param string $event
     * @param array $args
     * @return array Results from all listeners
     */
    public function dispatchEvent(string $event, array $args = []): array
    {
        $results = [];
        if (isset($this->listeners[$event])) {
            foreach ($this->listeners[$event] as $listener) {
                $results[] = call_user_func_array($listener, $args);
            }
        }
        return $results;
    }

    /**
     * Register CSS/JS assets.
     * @param string|array $type 'css' or 'js', or array with 'css' and 'js' keys
     * @param string $path Asset path (when $type is string)
     * @param int $priority Load priority (lower = first)
     * @return void
     */
    public function addAssets($type, string $path = '', int $priority = 10): void
    {
        if (is_array($type)) {
            // Bulk mode: array with 'css' and 'js' keys
            if (isset($type['css'])) {
                foreach ($type['css'] as $p) {
                    $this->addAssets('css', $p, $priority);
                }
            }
            if (isset($type['js'])) {
                foreach ($type['js'] as $p) {
                    $this->addAssets('js', $p, $priority);
                }
            }
            return;
        }
        
        // Single asset mode
        $type = strtolower($type);
        if (isset($this->assets[$type])) {
            $this->assets[$type][] = ['path' => $path, 'priority' => $priority];
        }
    }

    /**
     * Register a permission check.
     * @param string $name Permission name (e.g. 'manage_extensions')
     * @param string $description Human-readable description
     * @return void
     */
    public function addPermission(string $name, string $description = ''): void
    {
        $this->permissions[$name] = $description;
    }

    /**
     * Register an admin page.
     * @param string $title Page title
     * @param string $path URL path
     * @param callable $callback Handler
     * @param array $options Options (permission, etc.)
     * @return void
     */
    public function addAdminPage(string $title, string $path, callable $callback, array $options = []): void
    {
        $this->adminPages[] = [
            'title' => $title,
            'path' => $path,
            'callback' => $callback,
            'permission' => $options['permission'] ?? null,
        ];
    }

    /**
     * Register an admin setting.
     * @param string $key Setting key
     * @param array $config Setting config (type, default, label, etc.)
     * @return void
     */
    public function addAdminSetting(string $key, array $config): void
    {
        $config['key'] = $key;
        $this->settings[] = $config;
    }

    /**
     * Get registered routes.
     * @return array
     */
    public function getRoutes(): array
    {
        return $this->routes;
    }

    /**
     * Get registered event listeners.
     * @return array
     */
    public function getListeners(): array
    {
        return $this->listeners;
    }

    /**
     * Get registered assets.
     * @return array
     */
    public function getAssets(): array
    {
        return $this->assets;
    }

    /**
     * Get registered permissions.
     * @return array
     */
    public function getPermissions(): array
    {
        return $this->permissions;
    }

    /**
     * Get registered admin pages.
     * @return array
     */
    public function getAdminPages(): array
    {
        return $this->adminPages;
    }

    /**
     * Get registered settings.
     * @return array
     */
    public function getSettings(): array
    {
        return $this->settings;
    }

    /**
     * Get the extension ID.
     * @return string
     */
    public function getExtensionId(): string
    {
        return $this->extensionId;
    }
}
