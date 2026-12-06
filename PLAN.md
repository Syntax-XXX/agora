# Forum Build Plan — M1–M9

## Framework: GBDB PHP (v10.0.0)
## Entry Point: gbdb_framework/public/index.php
## Auth Facade: GBDBAuthEngine (via Auth::login(), Auth::user_registration(), Auth::get_jwt_user(), etc.)
## Routing: Route::get()/post()/dispatch() in core/route.php
## Validation: Validate class in core/validate.php
## HTTP: Http class in core/http.php (includes Http::jsonResponse())
## DB: GBDB engine (GBDB::get(), GBDB::create(), GBDB::edit(), GBDB::delete())

---

## M1: Design CSS (S — worker)
**File:** `gbdb_framework/public/css/forum_design.css`
- CSS variables: --primary, --secondary, --bg, --card-bg, --text, --border, --radius
- Header bar (nav), sidebar, content area, footer
- Thread list card, post card, reply box, user profile card
- Buttons, forms, badges (pinned, locked), pagination
- Responsive: mobile-first, breakpoint at 768px
- Verification: `devteam-browser check http://localhost/gbdb/public/ --mobile`

## M2: Auth Integration (M → split into S1, S2)
### M2-S1: Registration & Login Page (worker)
**Files:** `gbdb_framework/public/includes/forum_auth.page.php`, `gbdb_framework/public/includes/forum_auth.logic.php`
- Page: render register/login forms
- Logic: validate inputs with Validate class, call Auth::user_registration(), Auth::login()
- Session check on login success, redirect to forum index
- Verification: `devteam-browser run --base http://localhost/gbdb/public/ --steps '[{"url": "/forum/auth.php?action=register", "inputs": {"username": "testuser", "email": "test@example.com", "password": "Test1234!", "password_confirm": "Test1234!"}, "wait": 1}]'`

### M2-S2: Session Middleware (worker)
**File:** `gbdb_framework/core/forum_auth.php`
- Session init, JWT cookie validation via GBDBAuthEngine
- `require_login()` middleware for Route::middleware()
- `get_current_user()` returns array with user data
- Verification: `php -r "require 'gbdb_framework/autoloader.php'; require 'gbdb_framework/core/forum_auth.php'; echo function_exists('get_current_user') ? 'OK' : 'FAIL';"`

## M3: Database Schema & Routes (M → split into S1, S2)
### M3-S1: Forum Schema (worker)
**File:** `gbdb_framework/GBDB_GQL/forum_schema.trait.php`
- create forum DB + threads table (id, title, author_id, author_name, category, tags, posts_count, views, is_pinned, is_locked, created_at, updated_at)
- create posts table (id, thread_id, author_id, author_name, content, created_at, updated_at)
- Verification: `php -r "require 'gbdb_framework/autoloader.php'; require_once 'gbdb_framework/.config/.framework.env.php'; require_once 'gbdb_framework/core/forum_auth.php'; require_once 'gbdb_framework/GBDB_GQL/forum_schema.trait.php'; class TestGBDB { use GBDB_ForumSchema; } TestGBDB::createForumTables(); echo GBDB::exists('forum') ? 'OK' : 'FAIL';"`

### M3-S2: Forum Routes (worker)
**File:** `gbdb_framework/core/forum_routes.php`
- Register routes: GET /forum/ (index), GET /forum/thread/{id} (thread view), GET /forum/thread/new (create form)
- POST /forum/thread (create thread)
- POST /forum/post (create post)
- GET /forum/api/threads (JSON list)
- GET /forum/api/posts/{thread_id} (JSON posts)
- Verification: `php -r "require 'gbdb_framework/autoloader.php'; require_once 'gbdb_framework/core/forum_routes.php'; echo count(Route::getRoutes() ?? []) > 0 ? 'OK' : 'FAIL';"`

## M4: Markdown & Sanitization (S — worker)
**File:** `gbdb_framework/core/forum_markdown.php`
- `sanitize_post(string $input): string` — strip HTML, allow safe tags
- `markdown_to_html(string $input): string` — parse markdown, return safe HTML
- `sanitize_title(string $title): string` — strip tags, limit length, URL-safe
- `sanitize_tags(array $tags): array` — lowercase, trim, validate
- Verification: `php -r "require 'gbdb_framework/core/forum_markdown.php'; echo strlen(sanitize_title('<script>alert(1)</script>')) < 10 ? 'OK' : 'FAIL';"`

## M5: Thread & Post Pages (M → split into S1, S2)
### M5-S1: Thread Index Page (worker)
**File:** `gbdb_framework/public/includes/forum_thread.page.php`
- Render thread listing with pagination (15 per page)
- Show: title, author, category, posts count, views, last post, created_at
- Filter by category, sort by newest/replies/views
- Links: New Thread, View Thread
- Verification: `devteam-browser check http://localhost/gbdb/public/forum/`

### M5-S2: Single Thread View (worker)
**File:** `gbdb_framework/public/includes/forum_post.page.php`
- Render thread title, all posts with author info, timestamps
- Reply form (requires login)
- Markdown rendering of post content
- Pagination for posts (20 per page)
- Verification: `devteam-browser run --base http://localhost/gbdb/public/ --steps '[{"url": "/forum/thread/1", "wait": 1}]'`

## M6: Admin & Moderation (L → agent tests, worker impl)
### M6-L1: Agent writes tests for moderation
**File:** `tests/test_moderation.php`
- Test: lock thread → posts_count won't increment
- Test: pin thread → pinned threads sort first
- Test: delete post → soft delete, only admin/author can
- Test: CSRF token validation
- Test: role-based permissions (moderator vs admin)

### M6-S2: Admin Logic & Pages (worker)
**Files:** `gbdb_framework/public/includes/forum_admin.logic.php`, `gbdb_framework/public/includes/forum_admin.page.php`
- Logic: lock_thread, unlock_thread, pin_thread, unpin_thread, delete_post, delete_thread
- CSRF token: generate + validate via session
- Pages: admin panel, per-thread moderation dropdown
- Verification: `php -r "require 'gbdb_framework/core/forum_admin.php'; echo function_exists('generate_csrf_token') ? 'OK' : 'FAIL';"`

## M7: AJAX & JavaScript (M → split into S1, S2)
### M7-S1: JavaScript Interactions (worker)
**File:** `gbdb_framework/public/js/forum_interactions.js`
- AJAX create post (POST /forum/api/posts.json)
- AJAX create thread (POST /forum/api/threads.json)
- Like/dislike button (AJAX)
- Notification bell (poll /forum/api/notifications.json)
- Pagination with AJAX load
- Search bar with debounce

### M7-S2: AJAX Logic Endpoints (worker)
**Files:** `gbdb_framework/public/includes/forum_ajax.logic.php`, `gbdb_framework/core/forum_ajax.php`
- REST endpoints: GET /forum/api/threads.json, GET /forum/api/posts.json, POST /forum/api/posts.json, POST /forum/api/threads.json
- JSON responses with proper status codes
- Pagination support in API

## M8: Cheatsheet (S — agent)
**File:** `docs/GBDB_CHEATSHEET.md`
- Document framework shortcuts with tested examples

## M9: Finalization (S — agent)
**File:** `PROGRESS.md`
- Update to STATUS: COMPLETE

---

## Build Order (dependencies)
1. M1 (CSS) — no dependencies, foundation for all pages
2. M2 (Auth) — needed by M3+, M5+, M6+
3. M3 (Schema/Routes) — needed by M5+
4. M4 (Markdown) — needed by M5
5. M5 (Pages) — the main forum views
6. M6 (Admin) — moderation features
7. M7 (AJAX/JS) — interactivity
8. M8 (Cheatsheet) — documentation
9. M9 (Progress) — final status

## Parallel Opportunities
- M6-S2 and M7-S1 can run in parallel (different files)
- M4 can run after M3-S1 (needs DB schema for validation)
- M5-S1 and M5-S2 can run in parallel after M3-S2 (different files)
