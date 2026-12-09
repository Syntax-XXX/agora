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
        <a href="/new" class="forum-mobile-tab<?= strpos($_SERVER['REQUEST_URI'], '/new') === 0 ? ' active' : '' ?>" aria-label="New thread">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
          <span><?= e($lang['nav_new'] ?? 'New') ?></span>
        </a>
        <a href="/notifications" class="forum-mobile-tab<?= $unreadCount > 0 ? ' has-unread' : '' ?>" aria-label="Notifications">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
          <span><?= e($lang['nav_notifications'] ?? 'Notifications') ?></span>
          <?php if ($unreadCount > 0): ?><span class="forum-tab-badge"><?= $unreadCount ?></span><?php endif; ?>
        </a>
        <a href="/profile" class="forum-mobile-tab" aria-label="Profile">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M16 21v2a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v2a2 2 0 0 1-2 2H19"/><circle cx="16" cy="7" r="5"/></svg>
          <span><?= e($lang['nav_profile'] ?? 'Me') ?></span>
        </a>
      <?php else: ?>
        <a href="/login" class="forum-mobile-tab" aria-label="Login">
          <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="11" width="18" height="2"/><rect x="3" y="3" width="18" height="2"/><rect x="3" y=19" width="18" height="2"/></svg>
          <span><?= e($lang['nav_login'] ?? 'Login') ?></span>
        </a>
      <?php endif; ?>
    </nav>

    <!-- Keyboard shortcuts help modal -->
    <div class="shortcuts-modal" id="shortcutsModal" role="dialog" aria-modal="true" aria-labelledby="shortcutsTitle" hidden inert>
      <div class="shortcuts-modal-content">
        <header class="shortcuts-modal-header">
          <h2 class="shortcuts-modal-title" id="shortcutsTitle"><?= e($lang['shortcuts_title'] ?? 'Keyboard Shortcuts') ?></h2>
          <button class="shortcuts-modal-close" aria-label="Close">
            <svg viewBox="0 0 24 24" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
          </button>
        </header>
        <div class="shortcuts-list" id="shortcutsList"></div>
      </div>
    </div>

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