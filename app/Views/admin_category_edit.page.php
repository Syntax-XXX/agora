<?php $pageTitle='Edit category'; $adminActive='categories'; $adminSubtitle='Change name, colour and description'; require __DIR__.'/_admin_top.php'; ?>
<?php if (!empty($success)): ?><div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
<section class="dash-card cat-create">
  <form method="POST" action="/admin/categories/edit/<?= (int)$cat['id'] ?>" class="cat-form">
    <?= csrf_field() ?>
    <div class="form-group"><label for="name">Name</label><input type="text" id="name" name="name" class="form-input" required value="<?= e($cat['name'] ?? '') ?>"></div>
    <div class="form-group"><label for="description">Description</label><input type="text" id="description" name="description" class="form-input" value="<?= e($cat['description'] ?? '') ?>"></div>
    <div class="form-group"><label for="color">Colour</label><input type="color" id="color" name="color" class="color-input" value="<?= e($cat['color'] ?? '#1F6F5C') ?>"></div>
    <button type="submit" class="btn btn-primary">Save</button>
  </form>
  <p style="margin-top:var(--space-3)"><a href="/admin/categories">&larr; Back to categories</a></p>
</section>
<?php require __DIR__.'/_admin_bottom.php'; ?>
