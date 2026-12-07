<?php $pageTitle='Edit User Profile'; $adminActive='users'; $adminSubtitle='Update user details such as name, email, and bio.'; require __DIR__.'/_admin_top.php'; ?>

<?php if (!empty($success)): ?><div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>

<!-- User Edit Form -->
<section class="admin-section">
    <form method="POST" action="/admin/users/<?= e($u->id) ?>/edit" style="display:flex;flex-direction:column;gap:var(--space-4);max-width:560px;">
        <?= csrf_field() ?>
        <div class="form-group" style="display:flex;flex-direction:column;gap:var(--space-2);">
            <label for="username">Username</label>
            <input type="text" id="username" name="username" class="form-input" required maxlength="30" value="<?= e($values['username'] ?? '') ?>" style="width:100%;box-sizing:border-box;">
        </div>
        <div class="form-group" style="display:flex;flex-direction:column;gap:var(--space-2);">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" class="form-input" required value="<?= e($values['email'] ?? '') ?>" style="width:100%;box-sizing:border-box;">
        </div>
        <div class="form-group" style="display:flex;flex-direction:column;gap:var(--space-2);">
            <label for="bio">Bio</label>
            <textarea id="bio" name="bio" class="form-input" rows="8" maxlength="500" style="width:100%;box-sizing:border-box;" ></textarea>
        </div>
        <div style="display:flex;gap:var(--space-3);flex-wrap:wrap;align-items:center;">
            <button type="submit" class="btn btn-primary">Save profile</button>
            <a href="/admin/users" class="btn btn-outline">Back to users</a>
        </div>
    </form>
</section>

<?php require __DIR__.'/_admin_bottom.php'; ?>