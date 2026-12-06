<?php
require_once __DIR__ . '/../../app/Core/helpers.php';
require_once __DIR__ . '/../../app/Core/Auth/AuthManager.php';
use Agora\Core\Auth\AuthManager;

AuthManager::require_admin();
$lang = require __DIR__ . '/../../app/Lang/en.php';
?>
<?php $pageTitle='Categories'; $adminActive='categories'; $adminSubtitle='Organize your forum content into groups'; require __DIR__.'/_admin_top.php'; ?>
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
<?php require __DIR__.'/_admin_bottom.php'; ?>
