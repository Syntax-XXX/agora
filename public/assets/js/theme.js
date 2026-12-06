/* Early theme: stored choice (light|dark|system) else system preference. Loaded in <head>, no flash. */
(function () {
  var pref = 'system';
  try { pref = localStorage.getItem('moothold_theme') || 'system'; } catch (e) {}
  var dark = pref === 'dark' || (pref === 'system' && window.matchMedia && matchMedia('(prefers-color-scheme: dark)').matches);
  document.documentElement.setAttribute('data-theme', dark ? 'dark' : 'light');
  document.addEventListener('click', function (ev) {
    var t = ev.target.closest && ev.target.closest('.form-input-toggle');
    if (t) { var i = t.parentNode.querySelector('input'); if (i) { var show = i.type === 'password'; i.type = show ? 'text' : 'password'; t.classList.toggle('on', show); } return; }
    var b = ev.target.closest && ev.target.closest('[data-theme-toggle]');
    if (!b) return;
    var next = document.documentElement.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
    try { localStorage.setItem('moothold_theme', next); } catch (e) {}
    document.documentElement.setAttribute('data-theme', next);
  });
})();
