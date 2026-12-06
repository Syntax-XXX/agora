<?php $pageTitle = 'Forum rules'; require __DIR__ . "/_chrome_top.php"; ?>
<div class="forum-layout"><main class="forum-main page-narrow" id="main">
<div class="page-header"><h1>Forum rules</h1></div><div class="panel prose"><?php $__lc = (function(){ $f = __DIR__."/../../storage/app.config.json"; return is_file($f) ? (json_decode(file_get_contents($f), true) ?: []) : []; })(); $__txt = trim((string)($__lc["legal_rules"] ?? "")); ?>
<?php if ($__txt !== ""): foreach (preg_split("/\n{2,}/", str_replace("\r", "", $__txt)) as $__para): ?><p><?= nl2br(e($__para)) ?></p><?php endforeach; else: ?><p class="template-note">Vorlage – bitte vom Betreiber anpassen. This is a template, not legal advice.</p>
<ol>
<li>Be respectful to other members.</li>
<li>No spam or self-promotion.</li>
<li>No hate speech or discrimination.</li>
<li>No illegal content.</li>
<li>Report violations to the moderators.</li>
</ol>
<p>Violations may lead to warnings, suspension or a ban. [Operator: adapt these rules.]</p>
<?php endif; ?>
</div>
</main></div>
<?php require __DIR__ . "/_chrome_bottom.php"; ?>
