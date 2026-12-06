<?php $pageTitle = 'Privacy'; require __DIR__ . "/_chrome_top.php"; ?>
<div class="forum-layout"><main class="forum-main page-narrow" id="main">
<div class="page-header"><h1>Privacy</h1></div><div class="panel prose"><?php $__lc = (function(){ $f = __DIR__."/../../storage/app.config.json"; return is_file($f) ? (json_decode(file_get_contents($f), true) ?: []) : []; })(); $__txt = trim((string)($__lc["legal_privacy"] ?? "")); ?>
<?php if ($__txt !== ""): foreach (preg_split("/\n{2,}/", str_replace("\r", "", $__txt)) as $__para): ?><p><?= nl2br(e($__para)) ?></p><?php endforeach; else: ?><p class="template-note">Vorlage – bitte vom Betreiber anpassen. This is a template, not legal advice.</p>
<h2>What this forum stores</h2>
<p>Username, e-mail address, a password hash, your posts and threads, and basic account dates. Server logs may contain IP addresses.</p>
<h2>Cookies</h2>
<p>Only one session cookie (login and CSRF protection) and, if you choose a theme, a theme preference. No tracking and no third-party requests; all fonts and scripts are served by this forum.</p>
<h2>Your rights</h2>
<p>You can export and delete your data in your account settings. [Operator contact for privacy requests]</p>
<?php endif; ?>
</div>
</main></div>
<?php require __DIR__ . "/_chrome_bottom.php"; ?>
