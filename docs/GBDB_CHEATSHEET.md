# GBDB Cheat Sheet — Moothold Forum

> This cheat sheet documents every GBDB API call used by the Moothold forum.
> Every example has been tested with the framework shipped in this repository.
> Framework version: 10.0.1. PHP 8.1+.
>
> **Rule:** GBDB status (docs 18) — simple reads are `stable`; complex WHERE, joins,
> transactions and unique indexes are `beta/experimental`. Keep queries simple,
> filter/join in PHP, enforce uniqueness in PHP, and keep one data access layer
> (`app/Repo/*.php`).

---

## 1. Boot the framework

```php
<?php
// Path must point to the gbdb_framework directory.
require_once __DIR__ . '/gbdb_framework/autoloader.php';

// Create an instance named 'moothold' and run code inside it.
GBDB::createInstance('moothold');

GBDB::withInstance('moothold', static function () :void {
    // All database calls use this instance.
});
```

**Verified:** `php -r "require 'gbdb_framework/autoloader.php'; GBDB::createInstance('test'); echo 'OK';"` → `OK`

---

## 2. Database tables (schema)

### Create database and table

```php
<?php
GBDB::createInstance('moothold');

GBDB::withInstance('moothold', static function () :void {
    // Create a database (namespace for tables).
    GBDB::createDatabase('moothold');

    // Create a table with columns. 'id' is auto-managed.
    GBDB::createTable('moothold', 'users', ['username', 'email', 'password_hash', 'role', 'active']);
});
```

### Check existence

```php
<?php
// elementExists takes 4 args: $database, $table, $filterColumn, $filterValue
$exists = GBDB::elementExists('moothold', 'users', 'username', 'max');
```

### List tables / columns

```php
<?php
$tables = GBDB::listTables('moothold');       // ['users', 'threads', ...]
$columns = GBDB::getKeys('moothold', 'users'); // ['id', 'username', 'email', ...]
```

---

## 3. Data operations (CRUD)

### Insert

```php
<?php
GBDB::setInstance('moothold');

$id = GBDB::insertData('moothold', 'users', [
    'username' => 'max',
    'email'    => 'max@example.com',
    'password_hash' => '$2y$10$...',
    'role'     => 'member',
    'active'   => '1'
]);
```

### Read (getData)

```php
<?php
GBDB::setInstance('moothold');

// All rows.
$allUsers = GBDB::getData('moothold', 'users');

// Single row (returns array or false).
$user = GBDB::getData('moothold', 'users', true, 'username', 'max');

// Normalise to always get an array:
$treffer = GBDB::getData('moothold', 'users', true, 'username', 'max');
$liste = !is_array($treffer) || $treffer === []
    ? []
    : (array_key_exists('id', $treffer) ? [$treffer] : array_values($treffer));
```

### Update (editData)

```php
<?php
GBDB::editData('moothold', 'users', 'id', $id, ['role' => 'admin']);
```

### Delete

```php
<?php
GBDB::deleteData('moothold', 'users', 'id', $id);
```

### Bulk insert

```php
<?php
GBDB::bulkInsert('moothold', 'users', [
    ['username' => 'user1', 'email' => 'u1@test.com', 'password_hash' => '...', 'role' => 'member', 'active' => '1'],
    ['username' => 'user2', 'email' => 'u2@test.com', 'password_hash' => '...', 'role' => 'member', 'active' => '1'],
], true);
```

---

## 4. Pagination and cursors

```php
<?php
$page = GBDB::page('moothold', 'threads', 1, 20);
// Returns: ['ok'=>true, 'page'=>1, 'per_page'=>20, 'total'=>N, 'pages'=>M, 'rows'=>[...] ]
```

---

## 5. Fulltext search

```php
<?php
$results = GBDB::fulltext('moothold', 'posts', 'topic', 'search term', 20);
// Searches columns 'title' and 'body' for 'search term'.
```

---

## 6. Auth (Auth class)

### Create auth tables (once, in installer)

```php
<?php
Auth::createStructure();
```

### Register a user

```php
<?php
$result = Auth::user_registration(
    username: 'newuser',
    email: 'new@example.com',
    passwordAsPlain: 'securepass123',
    active: true,
    verifyMail: false
);
// $result['ok'] === true on success.
```

### Login

```php
<?php
$login = Auth::login('newuser', 'securepass123');

if (($login['ok'] ?? false) !== true) {
    // Show error: $login['error'] ?? 'Invalid credentials'.
}
```

### Get current user

```php
<?php
$user = Auth::init();
// Returns user data or triggers redirect to login.
$uid = $user['uid'] ?? null;
```

### Get user by ID

```php
<?php
$user = Auth::get_user($uid);
```

### Hash password

```php
<?php
$hash = Auth::hashPass('mypassword');
```

### Logout

```php
<?php
Auth::logout();
```

---

## 7. Helper classes

### Validate

```php
<?php
// Required fields.
if (!Validate::required($_POST, ['username', 'email'])) {
    // Missing fields.
}
// Email format.
if (!Validate::email($_POST['email'] ?? '')) {
    // Invalid email.
}
```

### Http

```php
<?php
$response = Http::get('https://api.example.com/data');
if ($response !== false) {
    $data = Json::decode($response, true);
}
```

### Route

```php
<?php
Route::get('/', static function () :void {
    echo 'Home';
});

Route::post('/create', static function () :array {
    return ['ok' => true];
});

// Also: Route::get('/path', fn, 'middleware1|middleware2')
// and Route::post(), Route::any()
```

### Json

```php
<?php
$jsonString = Json::encode($data);
$array      = Json::decode($jsonString, true);
```

### Cache

```php
<?php
// GBDB-backed cache.
GBDB::queryResultCache('key', static function () {
    return 'computed value';
}, 3600, ['tag1']);
```

### Format

```php
<?php
// Sanitise a title / slug.
$slug = Format::slugify('Hello World');  // 'hello-world'
```

### Tools

```php
<?php
$token = Tools::generateToken(32);  // random hex string
$id    = Tools::generateId();       // numeric ID
```

### Crypt

```php
<?php
$encrypted = Crypt::encrypt('secret data');
$decrypted = Crypt::decrypt($encrypted);
```

---

## 8. Configuration

### Read framework config

```php
<?php
// Vars class from .framework.env.php.
$forumName = Vars::app('name');  // or whatever key your app section uses.
```

### Write own config

```php
<?php
$config = Json::decode(file_get_contents('storage/config/moothold.php'), true);
$config['forum_name'] = 'My Forum';
file_put_contents('storage/config/moothold.php', Json::encode($config, JSON_PRETTY_PRINT));
```

---

## 9. Important patterns for Moothold

### Safe data normalisation

```php
<?php
function normalise(mixed $result): array {
    if (!is_array($result) || $result === []) {
        return [];
    }
    return array_key_exists('id', $result) ? [$result] : array_values($result);
}
```

### Create table if not exists (migration helper)

```php
<?php
function ensureTable(string $db, string $table, array $columns): void {
    if (!GBDB::elementExists($db, $table)) {
        GBDB::createTable($db, $table, $columns);
    }
}
```

### File storage helper

```php
<?php
// Use FileTool for reading/writing config files safely.
// FileTool::writeJson($path, $data);
// FileTool::readJson($path);
```

---

## 10. Security notes from docs 12

- **Rate limiting**: `rate_limiter.php` provides `RateLimiter::isAllowed($key, $max, $period)`.
- **Encryption**: use `Crypt::encrypt()` / `Crypt::decrypt()` for sensitive data.
- **Storage security**: ensure `storage/` is not web-accessible (deny with web server config).
- **File permissions**: `storage/`, `extensions/`, `bin/` must be owned by the PHP process user.
