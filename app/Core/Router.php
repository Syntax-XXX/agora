<?php
/**
 * Moothold Forum — Simple Router
 * 
 * A minimal PSR-15-like router that:
 * - Parses the URL path
 * - Matches routes against HTTP methods
 * - Dispatches to page handlers (PHP files)
 * - Handles 404 pages
 * 
 * Route registration happens in forum_routes.php.
 */

namespace Moothold\Core;

class Router {
    /**
     * Registered routes: ['GET /path' => handler]
     * @var array
     */
    private static array $routes = [];

    /**
     * Registered routes with parameters: ['GET /threads/{id}' => handler]
     * @var array
     */
    private static array $paramRoutes = [];

    /**
     * Register a route.
     * @param string $method HTTP method
     * @param string $path URL path
     * @param callable $handler Handler callback
     */
    public static function add(string $method, string $path, callable $handler): void {
        if (strpos($path, '{') === false) {
            self::$routes[$method . ' ' . $path] = $handler;
        } else {
            self::$paramRoutes[] = ['method' => $method, 'path' => $path, 'handler' => $handler];
        }
    }

    /**
     * Register a GET route.
     * @param string $path
     * @param callable $handler
     */
    public static function get(string $path, callable $handler): void {
        self::add('GET', $path, $handler);
    }

    /**
     * Register a POST route.
     * @param string $path
     * @param callable $handler
     */
    public static function post(string $path, callable $handler): void {
        self::add('POST', $path, $handler);
    }

    /**
     * Register a DELETE route.
     * @param string $path
     * @param callable $handler
     */
    public static function delete(string $path, callable $handler): void {
        self::add('DELETE', $path, $handler);
    }

    /**
     * Register a route for both GET and POST.
     * @param string $path
     * @param callable $handler
     */
    public static function any(string $path, callable $handler): void {
        self::add('GET', $path, $handler);
        self::add('POST', $path, $handler);
    }

    /**
     * Register an API route (JSON response).
     * @param string $method
     * @param string $path
     * @param callable $handler
     */
    public static function api(string $method, string $path, callable $handler): void {
        self::add($method, '/api' . $path, $handler);
    }

    /**
     * Load all routes from the registered route files.
     * Called once at bootstrap.
     */
    public static function boot(): void {
        // Load forum_routes.php
        $routesFile = __DIR__ . '/../../forum_routes.php';
        if (file_exists($routesFile)) {
            require_once $routesFile;
        }

        // Load GBDB routes
        $gbdbRoutes = __DIR__ . '/../../gbdb_framework/core/routes.php';
        if (file_exists($gbdbRoutes)) {
            require_once $gbdbRoutes;
        }

        // Load extension routes
        $manager = new \Moothold\Extension\ExtensionManager(FORUM_ROOT);
        $manager->registerAllEnabledExtensionRoutes();
    }

    /**
     * Dispatch the current request.
     * @return void
     */
    public static function dispatch(): void {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
        $uri = rtrim($uri, '/');
        $uri = $uri ?: '/';

        // Check exact match first
        $key = $method . ' ' . $uri;
        if (isset(self::$routes[$key])) {
            self::$routes[$key]();
            return;
        }

        // Check parameterized routes
        foreach (self::$paramRoutes as $route) {
            if ($route['method'] !== $method) continue;

            $pattern = preg_replace('/\{(\w+)\}/', '(?P<$1>[^/]+)', $route['path']);
            $pattern = '#^' . $pattern . '$#';

            if (preg_match($pattern, $uri, $matches)) {
                // Extract named parameters
                $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
                $_route_params = $params;
                $route['handler']($params);
                return;
            }
        }

        // 404
        self::notFound();
    }

    /**
     * Handle a 404 response.
     */
    private static function notFound(): void {
        $lang = require __DIR__ . '/../Lang/en.php';
        http_response_code(404);
        $views = FORUM_ROOT . '/app/Views/404.page.php';
        if (file_exists($views)) include $views;
    }

    /**
     * Get the current path.
     * @return string
     */
    public static function currentPath(): string {
        return parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    }

    /**
     * Check if the current path matches a route pattern.
     * @param string $pattern
     * @return bool
     */
    public static function matches(string $pattern): bool {
        $current = self::currentPath();
        $regex = '#^' . str_replace(['{', '}', '*'], ['(\\w+)', '\\1', '.*'], $pattern) . '$#';
        return (bool) preg_match($regex, $current);
    }
}

/**
 * Route — Convenience alias for Router.
 * Provides Route::get(), Route::post(), Route::any() for route registration.
 */
class Route {
    /**
     * Register a GET route.
     */
    public static function get(string $path, callable $handler): void {
        Router::get($path, $handler);
    }

    /**
     * Register a POST route.
     */
    public static function post(string $path, callable $handler): void {
        Router::post($path, $handler);
    }

    /**
     * Register any HTTP method route.
     */
    public static function any(string $path, callable $handler): void {
        Router::get($path, $handler);
        Router::post($path, $handler);
    }
}
