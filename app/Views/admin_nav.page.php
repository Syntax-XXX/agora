<?php $pageTitle='Navigation'; $adminActive='navigation'; $adminSubtitle='Manage navigation menu items.'; require __DIR__.'/_admin_top.php'; ?>
<?php if (!empty($success)): ?><div class="alert alert-success"><?= e($success) ?></div><?php endif; ?><?php if (!empty($error)): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>

<!-- Navigation Form -->
<section class="admin-section">
    <form method="POST" action="/admin/navigation/save" style="display: block;">
        <?= csrf_field() ?>

        <div class="admin-table-wrapper" style="overflow-x: auto;">
            <p class="empty-state" id="nav-empty" style="display: none;">No custom links yet.</p>
            <ul class="nav-editor" id="nav-editor">
                <?php if (!empty($links)): ?>
                    <?php foreach ($links as $index => $link): ?>
                        <li class="nav-row">
                            <input type="text" name="links[<?= e($index) ?>][label]" value="<?= e($link['label'] ?? '') ?>" class="form-input" placeholder="Enter label" aria-label="Label for row <?= e($index) ?>">
                            <input type="text" name="links[<?= e($index) ?>][url]" value="<?= e($link['url'] ?? '') ?>" class="form-input" placeholder="Enter URL" aria-label="URL for row <?= e($index) ?>">
                            <button type="button" data-act="up" class="btn btn-sm" aria-label="Move up" title="Move up">
                                ↑
                            </button>
                            <button type="button" data-act="down" class="btn btn-sm" aria-label="Move down" title="Move down">
                                ↓
                            </button>
                            <button type="button" data-act="remove" class="btn btn-sm" aria-label="Remove" title="Remove">
                                Remove
                            </button>
                        </li>
                    <?php endforeach; ?>
                <?php endif; ?>
            </ul>

            <div class="actions" style="margin-top: var(--space-4);">
                <button type="button" id="nav-add" class="btn">Add item</button>
                <button type="submit" class="btn btn-primary">Save navigation</button>
            </div>
        </div>
    </form>
</section>
<script>
(function(){var ul=document.getElementById('nav-editor'),empty=document.getElementById('nav-empty'),form=ul.closest('form');
function sync(){empty.style.display=ul.children.length?'none':'';}
function row(){var li=document.createElement('li');li.className='nav-row';li.innerHTML='<input type="text" class="form-input" data-f="label" placeholder="Label" aria-label="Label"><input type="text" class="form-input" data-f="url" placeholder="URL" aria-label="URL"><button type="button" data-act="up" class="btn btn-sm" aria-label="Move up">↑</button><button type="button" data-act="down" class="btn btn-sm" aria-label="Move down">↓</button><button type="button" data-act="remove" class="btn btn-sm">Remove</button>';return li;}
document.getElementById('nav-add').addEventListener('click',function(){var li=row();ul.appendChild(li);li.querySelector('input').focus();sync();});
ul.addEventListener('click',function(ev){var b=ev.target.closest('button[data-act]');if(!b)return;var li=b.closest('li'),a=b.dataset.act;if(a==='remove')li.remove();else if(a==='up'&&li.previousElementSibling)ul.insertBefore(li,li.previousElementSibling);else if(a==='down'&&li.nextElementSibling)ul.insertBefore(li.nextElementSibling,li);sync();});
form.addEventListener('submit',function(){Array.prototype.forEach.call(ul.children,function(li,i){var ins=li.querySelectorAll('input');ins[0].name='links['+i+'][label]';ins[1].name='links['+i+'][url]';});});sync();})();
</script>
<?php require __DIR__.'/_admin_bottom.php'; ?>
