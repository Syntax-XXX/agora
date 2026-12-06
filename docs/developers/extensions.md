# Extension SDK

!!! warning "Preview API"
    The extension API works, but it is a preview: names and signatures can change before Moothold 1.0. Declare the
    Moothold version you tested with (`"requires": {"moothold": "^1.0"}`) and watch the release notes.
    Scaffolding commands (`make:extension`, `ext:validate`, `ext:pack`) are planned.

An extension is a folder with a manifest and a PHP bootstrap class. It can add routes, admin pages, settings,
permissions, CSS and JavaScript, and it can listen to events.

## Layout

```
my-extension/
├── extension.json          manifest (required)
├── src/
│   └── Extension.php       bootstrap class (required)
├── migrations/             optional: 001_create_things.up.sql, 001_create_things.down.sql
└── assets/
    ├── css/
    └── js/
```

Migrations run in order when an extension is installed or updated; which ones ran is recorded in
`storage/data/migrations.json`.

## Manifest: `extension.json`

```json
{
  "id": "acme/hello-world",
  "type": "extension",
  "version": "1.0.0",
  "name": { "en": "Hello World", "de": "Hallo Welt" },
  "description": { "en": "Adds a /hello page.", "de": "Fügt eine Seite /hello hinzu." },
  "requires": { "moothold": "^1.0", "php": ">=8.1" },
  "dependencies": {},
  "category": "community",
  "icon": "smile",
  "license": "MIT",
  "bootstrap": "src/Extension.php"
}
```

| Field | Required | Meaning |
|---|---|---|
| `id` | yes | `vendor/name`, lowercase, unique. `moothold/…` is reserved for official packages |
| `type` | yes | `extension`, `theme` or `flavor` |
| `version` | yes | Semantic version. Raise it with every release, otherwise forums do not update |
| `name`, `description` | yes | Plain string or an object per language (`en`, `de`, …) |
| `requires` | yes | Moothold and PHP version constraints |
| `dependencies` | no | Packages that must be installed first, e.g. `{"moothold/mentions": "^1.0"}` |
| `category`, `icon` | no | Used by the catalog and the admin area; `icon` is a [Lucide](https://lucide.dev) icon name |
| `license` | yes | SPDX identifier |
| `bootstrap` | yes | Path to the bootstrap class |

## Bootstrap class

The class is called `Extension` and implements `Moothold\Extension\ExtensionInterface`:

```php
<?php

namespace Acme\HelloWorld;

use Moothold\Extension\Api;
use Moothold\Extension\ExtensionInterface;

class Extension implements ExtensionInterface
{
    public function register(Api $api): void
    {
        $api->addRoute('GET', '/hello', fn() => '<h1>Hello from an extension</h1>');

        $api->addPermission('hello.use', 'Use the hello page');
        $api->addAssets('css', '/assets/css/hello.css');

        $api->addAdminSetting('hello.greeting', [
            'type' => 'text',
            'label' => 'Greeting',
            'default' => 'Hello',
        ]);
    }

    public function boot(): void {}        // after all extensions have registered
    public function onEnable(): void {}    // when an admin enables the extension
    public function onDisable(): void {}   // when it is disabled: keep the data
    public function onUninstall(): void {} // when it is removed: clean up data
}
```

## The `Api` object

| Method | What it does |
|---|---|
| `addRoute(string $method, string $pattern, callable $handler, array $options = [])` | Register an HTTP route. `$method` is `GET`, `POST` or `ANY`. Path parameters use `{name}` and arrive in the handler's first argument. Options: `csrf` (default `true`), `permission` (default none) |
| `addRoutes(array $routes)` | Several routes at once: `['GET /a' => fn…, 'POST /b' => fn…]` |
| `addEvent(string $event, callable $listener)` | Listen to an event |
| `addEvents(array $events)` | Several listeners at once |
| `dispatchEvent(string $event, array $args = [])` | Fire an event; returns the listeners' results |
| `addAssets(string\|array $type, string $path = '', int $priority = 10)` | Add a stylesheet (`css`) or script (`js`) to every page; lower priority loads first |
| `addPermission(string $name, string $description = '')` | Declare a permission that groups can be given |
| `addAdminPage(string $title, string $path, callable $handler, array $options = [])` | Add a page to the admin area |
| `addAdminSetting(string $key, array $config)` | Declare a setting (`type`, `label`, `default`, …) for the admin area |
| `getExtensionId()` | The id of the extension that owns this `Api` instance |

!!! note "Events"
    Extensions can register and dispatch their own events today. The core does not yet fire events for its own
    actions (post created, user registered, …); the list of core events will be documented here when it lands
    (milestone M17 on the [roadmap](../roadmap.md)).

## Rules for well-behaved extensions

- **Self-hosted only.** Never load fonts, scripts, images or anything else from another server in the browser. Fetch
  remote data on the server, or load it only after the member clicks. See
  [Privacy and self-hosting](../handbook/privacy.md).
- **Escape output** with `htmlspecialchars()` and keep CSRF protection on for state-changing routes (the default).
- **Keep data on disable.** Only delete data in `onUninstall()`.
- **Use the design tokens** described in [Themes](themes.md) so the extension fits every theme.

## Package and publish

Build a zip and a registry index with the tools from the
[moothold-extensions](https://github.com/Syntax-XXX/moothold-extensions) repository:

```bash
php tools/build.php path/to/my-extension --output dist/                                  # one zip
php tools/build.php --all --base-url https://example.org/registry --output dist/        # all + index.json
```

Install a local build for testing:

```bash
php bin/moothold ext install ./dist/hello-world.zip
```

To distribute it, propose it for the official registry with a pull request to `moothold-extensions`, or host your own
registry (see [Registry](registry.md)).
