<?php /* Shared page chrome (mobile tabs, footer, scripts). Expects $lang, $forumName, $unreadCount. */ use Moothold\Core\Auth\AuthManager; ?>
    <!-- ===== Mobile Bottom Tab Bar ===== -->
    <nav class="forum-mobile-tabs" aria-label="Mobile navigation">
      <a href="/threads" class="forum-mobile-tab<?= (strpos($_SERVER['REQUEST_URI'], '/threads') === 0 || $_SERVER['REQUEST_URI'] === '/') ? ' active' : '' ?>" aria-label="Home">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
        <span><?= e($lang['nav_home'] ?? 'Home') ?></span>
      </a>
      <a href="/search" class="forum-mobile-tab<?= strpos($_SERVER['REQUEST_URI'], '/search') === 0 ? ' active' : '' ?>" aria-label="Search">
        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
        <span><?= e($lang['nav_search'] ?? 'Search') ?></span>
      </a>
      <?php if (AuthManager::is_authenticated()): ?>
        <a href="<?= AuthManager::is_authenticated() ? "/new" : "/login?next=/new" ?>" class="forum-mobile-tab" aria-label="New thread">
          <svg viewBox="0 0 24 24" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
          <span><?= e($lang['nav_new'] ?? 'New') ?></span>
        </a>
        <a href="/notifications" class="forum-mobile-tab<?= $unreadCount > 0 ? ' has-unread' : '' ?>" aria-label="Notifications">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
          <span><?= e($lang['nav_notifications'] ?? 'Notifications') ?></span>
          <?php if ($unreadCount > 0): ?><span class="forum-tab-badge"><?= $unreadCount ?></span><?php endif; ?>
        </a>
        <a href="/profile" class="forum-mobile-tab" aria-label="Profile">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
          <span><?= e($lang['nav_me'] ?? 'Me') ?></span>
        </a>
      <?php else: ?>
        <a href="/login" class="forum-mobile-tab" aria-label="Login">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" y1="12" x2="3" y2="12"/></svg>
          <span><?= e($lang['nav_login'] ?? 'Login') ?></span>
        </a>
        <a href="/register" class="forum-mobile-tab" aria-label="Register">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 8v6"/><path d="M19 11h6"/></svg>
          <span><?= e($lang['nav_register'] ?? 'Register') ?></span>
        </a>
      <?php endif; ?>
    </nav>

    <!-- ===== Footer ===== -->
    <footer class="forum-footer">
      <div class="footer-inner">
        <div class="footer-links">
          <a href="/legal/imprint"><?= e($lang['footer_imprint'] ?? 'Imprint') ?></a>
          <a href="/legal/privacy"><?= e($lang['footer_privacy'] ?? 'Privacy') ?></a>
          <a href="/legal/rules"><?= e($lang['footer_rules'] ?? 'Rules') ?></a>
        </div>
        <?php $__ft = (string)(($__c['appearance']['footer_text'] ?? '')); if ($__ft !== ''): ?><p class="footer-custom"><?= e($__ft) ?></p><?php endif; ?>
        <p class="footer-copy"><?= e($lang['footer_powered'] ?? 'Powered by') ?> <a href="https://github.com/syntax-xxx/moothold-forum" rel="noopener">Moothold</a> · v<?= e(is_file(__DIR__ . '/../../VERSION') ? trim((string)file_get_contents(__DIR__ . '/../../VERSION')) : 'dev') ?></p>
      </div>
    </footer>


    <!-- Mobile drawer toggle -->
    <script>
      (function() {
        var btn = document.querySelector('.forum-mobile-menu-btn');
        var drawer = document.getElementById('mobileDrawer');
        if (!btn || !drawer) return;
        btn.addEventListener('click', function() {
          var open = drawer.classList.toggle('open');
          btn.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
        // Close on link click
        drawer.querySelectorAll('a').forEach(function(a) {
          a.addEventListener('click', function() { drawer.classList.remove('open'); btn.setAttribute('aria-expanded', 'false'); });
        });
        // Close on outside click
        document.addEventListener('click', function(e) {
          if (!drawer.contains(e.target) && !btn.contains(e.target)) {
            drawer.classList.remove('open');
            btn.setAttribute('aria-expanded', 'false');
          }
        });
      })();
    </script>

    <!-- View slot: post.footer -->
    <!-- View slot: profile.tabs -->
    <!-- View slot: settings.tabs -->
    <!-- View slot: admin.menu -->
    <!-- View slot: admin.dashboard.widgets -->
</body>
</html>