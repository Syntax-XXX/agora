<?php
require_once __DIR__ . '/../../app/Core/helpers.php';
require_once __DIR__ . '/../../app/Core/Auth/AuthManager.php';
use Agora\Core\Auth\AuthManager;

AuthManager::require_admin();
$lang = require __DIR__ . '/../../app/Lang/en.php';
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Categories | Agora</title>
    <link rel="stylesheet" href="/assets/css/forum.css">
    <link rel="stylesheet" href="/assets/css/admin.css">
</head>
<body>
    <div class="admin-layout">
        <!-- Admin Sidebar -->
        <aside class="admin-sidebar">
            <div class="admin-sidebar-brand">
                <a href="/" class="forum-logo" aria-label="Agora Forum">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M12 3v8l6 4L12 15l-6-4 6-4z"/></svg>
                    <span>Agora</span>
                </a>
            </div>
            <nav class="admin-nav" aria-label="Main navigation">
                <ul role="menu">
                    <li>
                        <a href="/admin" class="<?= !isset($_GET['page']) || $_GET['page'] !== 'categories' ? '' : 'active' ?>"
                           aria-current="page">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M3 9l9 6 9-6v-2a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v2z"/><line x1="12" y1="3" x2="12" y2="21"/><path d="M19 21V5a2 2 0 0 0-2-2H7a2 2 0 0 0-2 2v16"/></svg>
                            Dashboard
                        </a>
                    </li>
                    <li>
                        <a href="/admin/categories" class="<?= isset($_GET['page']) && $_GET['page'] === 'categories' ? 'active' : '' ?>"
                           aria-current="page">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M12 3v8l6 4L12 15l-6-4 6-4z"/><path d="M18 15l2-6-2-6-2 6L12 9l-6 2 6 2 6-2z"/></svg>
                            Categories
                        </a>
                    </li>
                    <li>
                        <a href="/admin/users" class="<?= isset($_GET['page']) && $_GET['page'] === 'users' ? 'active' : '' ?>"
                           aria-current="page">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M3 9l9 6 9-6v-2a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v2z"/><line x1="12" y1="3" x2="12" y2="21"/><path d="M19 21V5a2 2 0 0 0-2-2H7a2 2 0 0 0-2 2v16"/></svg>
                            Users
                        </a>
                    </li>
                    <li>
                        <a href="/admin/settings" class="<?= isset($_GET['page']) && $_GET['page'] === 'settings' ? 'active' : '' ?>"
                           aria-current="page">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
                            Settings
                        </a>
                    </li>
                    <li>
                        <a href="/admin/extensions" class="<?= isset($_GET['page']) && $_GET['page'] === 'extensions' ? 'active' : '' ?>"
                           aria-current="page">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                            Extensions
                        </a>
                    </li>
                    <li>
                        <a href="/admin/logs" class="<?= isset($_GET['page']) && $_GET['page'] === 'logs' ? 'active' : '' ?>"
                           aria-current="page">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M14 2H6a2 2 0 0 0-2 2v3"/><path d="M18 2h4a2 2 0 0 1 2 2v3l-4 4L14 22l4-4H6a2 2 0 0 0-2-2V7a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v3l4 4"/><path d="M12 1l-2-6h4"/></svg>
                            Logs
                        </a>
                    </li>
                    <li>
                        <a href="/admin/backups" class="<?= isset($_GET['page']) && $_GET['page'] === 'backups' ? 'active' : '' ?>"
                           aria-current="page">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
\                            <li>
                                <a href="/admin/threads" class="<?= isset($_GET['page']) && $_GET['page'] === 'threads' ? 'active' : '' ?>" aria-current="page">
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M3 9l9 6 9-6v-2a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v2z"/><line x1="12" y1="3" x2="12" y2="21"/><path d="M19 21V5a2 2 0 0 0-2-2H7a2 2 0 0 0-2 2v16"/></svg>
                                    Threads
                                </a>
                            </li>
                            Backups
                        </a>
                    </li>
                </ul>
            </nav>
        </aside>

        <main class="admin-content">
            <div class="admin-page-header">
                <h1>Categories</h1>
                <p class="text-muted">Organize your forum content into groups</p>
            </div>

            <!-- Add Category Button -->
            <div class="admin-action-row">
                <button class="btn btn-primary" id="addCategoryBtn" aria-label="Add new category">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>
                    Add Category
                </button>
            </div>

            <!-- Category Table -->
            <div class="admin-table-wrapper">
                <?php if (empty($categories)): ?>
                    <!-- Empty State -->
                    <div class="empty-state">
                        <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M12 5v14M5 12h14"/></svg>
                        <h3>No categories yet</h3>
                        <p>Organize your forum content into groups. Categories help members find relevant topics.</p>
                        <button class="btn btn-primary" id="addCategoryEmptyBtn" aria-label="Add first category">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>
                            Add First Category
                        </button>
                    </div>
                <?php else: ?>
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th style="width: 40px;">Color</th>
                                <th>Name</th>
                                <th style="width: 180px;">Slug</th>
                                <th style="width: 100px;">Threads</th>
                                <th style="width: 160px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($categories as $cat): ?>
                                <tr>
                                    <td>
                                        <span class="color-dot"
                                              style="width: 20px; height: 20px; background: <?= e($cat['color'] ?? '#1F6F5C') ?>; border: 2px solid var(--border); border-radius: var(--radius-sm)"></span>
                                    </td>
                                    <td><?= e($cat['name'] ?? '') ?></td>
                                    <td style="font-family: var(--font-mono);"><?= e($cat['slug'] ?? '') ?></td>
                                    <td style="font-family: var(--font-mono);"><?= e($cat['thread_count'] ?? 0) ?></td>
                                    <td class="actions">
                                        <a href="/admin/categories/edit/<?= e($cat['id'] ?? '') ?>"
                                           class="btn btn-sm btn-outline" title="Edit category"
                                           aria-label="Edit category<?= e($cat['id'] ?? '') ?>">
                                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a1 1 0 0 1 0 1.82l-7.17 2.12a1 1 0 0 1-1.86 0L2.16 2.5a1 1 0 0 1 0-1.82l7.18-2.12a1 1 0 0 1 1.86 0z"/><path d="M9 10v5h2v-5H9zM12 10v5h2v-5h-2z"/></svg>
                                        </a>
                                        <form action="/admin/categories/delete/<?= e($cat['id'] ?? '') ?>" method="POST"
                                              style="display:inline;"
                                              onsubmit="return confirm('Are you sure you want to delete this category? This cannot be undone.');">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="confirm" value="1">
                                            <button type="submit"
                                                    class="btn btn-sm btn-danger"
                                                    title="Delete category"
                    aria-label="Delete category<?= e($cat['id'] ?? '') ?>">
                                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M3 6h18"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6"/><path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/><path d="M3 6h7l1-3H9l1 3z"/></svg>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>

            <!-- Category Form (Add/Edit) -->
            <div id="categoryForm" class="card" style="display: none;">
                <h2 id="formTitle">Create Category</h2>
                <form method="POST" action="/admin/categories">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="category_id" id="categoryId">
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="name">Name <span class="required">*</span></label>
                            <input type="text" id="name" name="name" required
                                   placeholder="Category name"
                                   value="<?= isset($cat['name']) ? e($cat['name']) : '' ?>">
                        </div>
                        <div class="form-group">
                            <label for="slug">Slug <span class="required">*</span></label>
                            <input type="text" id="slug" name="slug" required
                                   placeholder="category-slug"
                                   value="<?= isset($cat['slug']) ? e($cat['slug']) : '' ?>">
                            <small class="text-muted">Used in URL. Lowercase, hyphens only.</small>
                        </div>
                        <div class="form-group">
                            <label for="color">Color</label>
                            <input type="color" id="color" name="color"
                                   value="#1F6F5C">
                        </div>
                        <div class="form-group">
                            <label for="description">Description</label>
                            <input type="text" id="description" name="description"
                                   placeholder="Category description">
                        </div>
                    </div>
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">Save Category</button>
                        <button type="button" class="btn btn-outline" onclick="hideCategoryForm()"
                                aria-label="Cancel">
                            Cancel
                        </button>
                    </div>
                </form>
            </div>
        </main>
    </div>

    <script>
        // Category form toggle
        function showCategoryForm(category = null) {
            document.getElementById('categoryForm').style.display = 'block';
            document.getElementById('formTitle').textContent = category ? 'Edit Category' : 'Create Category';
            if (category) {
                document.getElementById('categoryId').value = category.id;
                document.getElementById('name').value = category.name || '';
                document.getElementById('slug').value = category.slug || '';
                document.getElementById('color').value = category.color || '#1F6F5C';
                document.getElementById('description').value = category.description || '';
            } else {
                document.getElementById('categoryId').value = '';
                document.getElementById('name').value = '';
                document.getElementById('slug').value = '';
                document.getElementById('color').value = '#1F6F5C';
                document.getElementById('description').value = '';
            }
        }

        function hideCategoryForm() {
            document.getElementById('categoryForm').style.display = 'none';
        }

        // Initialize: show form on Add button click
        document.getElementById('addCategoryBtn')?.addEventListener('click', function() {
            showCategoryForm();
        });

        // Show form on empty state button click
        document.getElementById('addCategoryEmptyBtn')?.addEventListener('click', function() {
            showCategoryForm();
        });
    </script>
</body>
</html>