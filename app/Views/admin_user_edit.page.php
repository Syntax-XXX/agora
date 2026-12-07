<?php $pageTitle='Edit User Profile'; $adminActive='users'; $adminSubtitle='Update user details such as name, email, and bio.'; require __DIR__.'/_admin_top.php'; ?>
<?php if (!empty($success)): ?><div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>

<!-- User Edit Form -->
<section class="admin-section">
    <div class="admin-section-header">
        <div>
            <h2>Edit User Profile</h2>
            <p>Update the user's username, email, and bio.</p>
        </div>
    </div>
    <form method="POST" action="/admin/users/<?= e($u->id) ?>/edit" style="display: flex; flex-wrap: wrap; gap: var(--space-3); align-items: end;">
        <?= csrf_field() ?>
        <div class="form-group" style="flex: 1; min-width: 160px;">
            <label for="username">Username</label>
            <input type="text" id="username" name="username" class="form-input" required maxlength="30" value="<?= e($values['username'] ?? '') ?>" style="width: 100%;">
        </div>
        <div class="form-group" style="width: 100px; min-width: 80px;">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" class="form-input" required value="<?= e($values['email'] ?? '') ?>" style="width: 100%;">
        </div>
        <div class="form-group" style="flex: 0 0 140px;">
            <label for="bio">Bio</label>
            <textarea id="bio" name="bio" class="form-input" rows="5" maxlength="500" style="width: 100%;"><?= e($values['bio'] ?? '') ?></textarea>
        </div>
        <button type="submit" class="btn btn-primary">Save profile</button>
        <a href="/admin/users" class="btn btn-outline">Back to users</a>
    </form>
</section>

<?php require __DIR__.'/_admin_bottom.php'; ?>