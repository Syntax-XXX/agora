<?php
$pageTitle = 'Appearance'; $adminActive = 'appearance'; $adminSubtitle = 'Colours, shape and texts. The preview updates as you change values; nothing is live until you publish.';
require __DIR__ . '/_admin_top.php';
$ap = $cur;
?>
<?php if (!empty($success)): ?><div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
<div class="appearance-grid">
<form method="POST" action="/admin/appearance" id="appearanceForm" class="settings-form">
<?= csrf_field() ?>
<section class="admin-settings-section card"><h3>Colours</h3><p class="section-desc">Accent colour for links, buttons and highlights.</p>
  <div class="setting-row"><div class="setting-label"><label for="accent">Accent (light mode)</label><small id="accentWarn" role="status"></small></div><div class="setting-control"><input type="color" id="accent" name="accent" value="<?= e($ap['accent']) ?>"></div></div>
  <div class="setting-row"><div class="setting-label"><label for="accent_dark">Accent (dark mode)</label><small id="accentDarkWarn" role="status"></small></div><div class="setting-control"><input type="color" id="accent_dark" name="accent_dark" value="<?= e($ap['accent_dark']) ?>"></div></div>
</section>
<section class="admin-settings-section card"><h3>Shape and density</h3>
  <div class="setting-row"><div class="setting-label"><label for="radius">Corner radius</label></div><div class="setting-control"><select id="radius" name="radius" class="form-input">
    <?php foreach (['sharp' => 'Sharp', 'default' => 'Default', 'round' => 'Round'] as $v => $l): ?><option value="<?= $v ?>"<?= $ap['radius'] === $v ? ' selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></div></div>
  <div class="setting-row"><div class="setting-label"><label for="density">Density</label></div><div class="setting-control"><select id="density" name="density" class="form-input">
    <option value="comfortable"<?= $ap['density'] === 'comfortable' ? ' selected' : '' ?>>Comfortable</option><option value="compact"<?= $ap['density'] === 'compact' ? ' selected' : '' ?>>Compact</option></select></div></div>
</section>
<section class="admin-settings-section card"><h3>Texts</h3>
  <div class="setting-row"><div class="setting-label"><label for="tagline">Tagline</label></div><div class="setting-control"><input type="text" id="tagline" name="tagline" maxlength="160" class="form-input" value="<?= e($ap['tagline']) ?>"></div></div>
  <div class="setting-row"><div class="setting-label"><label for="footer_text">Footer text</label><small>Shown above the copyright line.</small></div><div class="setting-control"><input type="text" id="footer_text" name="footer_text" maxlength="300" class="form-input" value="<?= e($ap['footer_text']) ?>"></div></div>
</section>
<section class="admin-settings-section card"><h3>Custom CSS <span class="badge">advanced</span></h3><p class="section-desc">No @import, external url() or scripts. Braces must be balanced.</p>
  <textarea name="custom_css" id="custom_css" rows="8" class="form-input" style="font-family:var(--font-mono);width:100%" aria-label="Custom CSS"><?= e($ap['custom_css']) ?></textarea>
</section>
<div class="settings-actions" style="display:flex;gap:var(--space-3);margin-top:var(--space-4)">
  <button type="submit" class="btn btn-primary">Publish</button>
  <button type="submit" name="reset" value="1" class="btn btn-secondary" onclick="return confirm('Reset all appearance settings to the defaults?')">Reset</button>
</div>
</form>
<aside class="appearance-preview" aria-label="Preview">
  <iframe id="previewFrame" src="/" title="Live preview" loading="lazy"></iframe>
</aside>
</div>
<style>
.appearance-grid{display:grid;grid-template-columns:minmax(0,560px) minmax(0,1fr);gap:var(--space-6,24px);align-items:start}
.appearance-preview{position:sticky;top:72px}
.appearance-preview iframe{width:100%;height:70vh;border:var(--border-width) solid var(--border);border-radius:var(--radius-panel);background:var(--surface)}
@media (max-width:1000px){.appearance-grid{grid-template-columns:1fr}.appearance-preview{position:static}.appearance-preview iframe{height:50vh}}
</style>
<script>
(function(){
  var f=document.getElementById('previewFrame');
  function lum(h){var c=[1,3,5].map(function(i){var v=parseInt(h.substr(i,2),16)/255;return v<=0.03928?v/12.92:Math.pow((v+0.055)/1.055,2.4)});return .2126*c[0]+.7152*c[1]+.0722*c[2]}
  function ratio(a,b){var x=lum(a),y=lum(b);return (Math.max(x,y)+.05)/(Math.min(x,y)+.05)}
  function warn(id,hex,bg){var r=ratio(hex,bg);document.getElementById(id).textContent=r<4.5?'Low contrast ('+r.toFixed(1)+':1, AA needs 4.5:1) on '+(bg==='#ffffff'?'light':'dark')+' background.':''}
  function apply(){
    var a=document.getElementById('accent').value,d=document.getElementById('accent_dark').value;
    warn('accentWarn',a,'#ffffff');warn('accentDarkWarn',d,'#16181b');
    var doc;try{doc=f.contentDocument}catch(e){return}
    if(!doc||!doc.documentElement)return;
    var radius={sharp:['2px','3px'],default:['6px','10px'],round:['10px','18px']}[document.getElementById('radius').value];
    var dark=doc.documentElement.getAttribute('data-theme')==='dark';
    var st=doc.getElementById('moothold-preview')||doc.head.appendChild(Object.assign(doc.createElement('style'),{id:'moothold-preview'}));
    st.textContent=':root,[data-theme]{--accent:'+(dark?d:a)+' !important;--radius-control:'+radius[0]+' !important;--radius-panel:'+radius[1]+' !important}'+document.getElementById('custom_css').value.replace(/@import|<\/?style|expression\s*\(/gi,'');
  }
  ['accent','accent_dark','radius','density','custom_css'].forEach(function(id){document.getElementById(id).addEventListener('input',apply)});
  f.addEventListener('load',apply);apply();
})();
</script>
<section class="admin-settings-section card"><h3>Export / import theme</h3>
<p class="section-desc">Download your appearance settings as a file, or load a theme file exported from another Moothold forum.</p>
<p><a class="btn" href="/admin/appearance/export">Export theme</a></p>
<form method="POST" action="/admin/appearance/import" enctype="multipart/form-data">
<?= csrf_field() ?>
<input type="file" name="theme" accept=".json,application/json" required aria-label="Theme file">
<button type="submit" class="btn btn-primary">Import theme</button>
</form></section>
<?php require __DIR__ . '/_admin_bottom.php'; ?>
