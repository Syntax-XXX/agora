<?php $pageTitle = 'Imprint'; require __DIR__ . "/_chrome_top.php"; ?>
<div class="forum-layout"><main class="forum-main page-narrow" id="main">
<div class="page-header"><h1>Imprint</h1></div><div class="panel prose"><?php $__lc = (function(){ $f = __DIR__."/../../storage/app.config.json"; return is_file($f) ? (json_decode(file_get_contents($f), true) ?: []) : []; })(); $__txt = trim((string)($__lc["legal_imprint"] ?? "")); ?>
<?php if ($__txt !== ""): foreach (preg_split("/\n{2,}/", str_replace("\r", "", $__txt)) as $__para): ?><p><?= nl2br(e($__para)) ?></p><?php endforeach; else: ?><p class="template-note">Vorlage – bitte vom Betreiber anpassen. This is a template, not legal advice.</p>
<p><strong>Operator:</strong> [Name of the operator]</p>
<p><strong>Address:</strong> [Street, ZIP, City, Country]</p>
<p><strong>Contact:</strong> [E-mail address]</p>
<p>Responsible for content: [Name, address]</p>
<?php endif; ?>
</div>
</main></div>
<?php require __DIR__ . "/_chrome_bottom.php"; ?>
