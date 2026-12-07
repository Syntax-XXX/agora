/* Early theme: stored choice (light|dark|system) else system preference. Loaded in <head>, no flash. */
(function () {
  var pref = 'system';
  try { pref = localStorage.getItem('moothold_theme') || 'system'; } catch (e) {}

  function applyTheme(dark) {
    document.documentElement.setAttribute('data-theme', dark ? 'dark' : 'light');
  }

  function getOSDark() {
    return window.matchMedia && matchMedia('(prefers-color-scheme: dark)').matches;
  }

  // Respect server-set theme if it's explicitly 'light' or 'dark' (not 'system')
  var serverTheme = document.documentElement.getAttribute('data-theme');
  var dark;
  if (serverTheme === 'light' || serverTheme === 'dark') {
    dark = serverTheme === 'dark';
  } else {
    dark = pref === 'dark' || (pref === 'system' && getOSDark());
  }
  applyTheme(dark);

  // When pref is 'system' (or unknown/none), listen for OS color-scheme changes.
  if (pref === 'system') {
    var mq = matchMedia('(prefers-color-scheme: dark)');
    var onChange = function (e) {
      var cur = 'system'; try { cur = localStorage.getItem('moothold_theme') || 'system'; } catch (x) {}
      if (cur === 'system') applyTheme(e.matches);
    };
    if (mq.addEventListener) {
      mq.addEventListener('change', onChange);
    } else if (mq.addListener) {
      // IE11 fallback
      mq.addListener(onChange);
    }
  }

  document.addEventListener('click', function (ev) {
    var t = ev.target.closest && ev.target.closest('.form-input-toggle');
    if (t) { var i = t.parentNode.querySelector('input'); if (i) { var show = i.type === 'password'; i.type = show ? 'text' : 'password'; t.classList.toggle('on', show); } return; }
    var b = ev.target.closest && ev.target.closest('[data-theme-toggle]');
    if (!b) return;
    var next = document.documentElement.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
    try { localStorage.setItem('moothold_theme', next); } catch (e) {}
    applyTheme(next === 'dark');
  });
})();
