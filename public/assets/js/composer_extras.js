(function() {
  'use strict';

  document.addEventListener('DOMContentLoaded', function() {
    // Feature A: Draft autosave
    const ta = document.getElementById('replyContent');
    if (!ta) return;

    const form = ta.closest('form');
    if (!form) return;

    const key = form.dataset.draftKey;
    const csrfInput = form.querySelector('input[name=csrf_token]');
    const csrf = csrfInput ? csrfInput.value : '';

    // Restore draft on load
    if (ta.value === '') {
      fetch(`/draft?key=${encodeURIComponent(key)}`, {
        method: 'GET',
        credentials: 'same-origin'
      })
      .then(response => response.json())
      .then(data => {
        if (data.content) {
          ta.value = data.content;
          const statusSpan = document.getElementById('draftStatus');
          if (!statusSpan) {
            const status = document.createElement('span');
            status.id = 'draftStatus';
            status.className = 'draft-status';
            status.textContent = 'Draft restored';
            ta.parentNode.insertBefore(status, ta.nextSibling);
          } else {
            statusSpan.textContent = 'Draft restored';
          }
        }
      })
      .catch(() => {});
    }

    // Debounced autosave on input
    let autosaveTimer;
    ta.addEventListener('input', function() {
      clearTimeout(autosaveTimer);
      autosaveTimer = setTimeout(() => {
        fetch('/draft', {
          method: 'POST',
          credentials: 'same-origin',
          body: new URLSearchParams({
            key,
            content: ta.value,
            csrf_token: csrf
          })
        })
        .then(() => {
          const statusSpan = document.getElementById('draftStatus');
          if (statusSpan) {
            statusSpan.textContent = 'Draft saved';
          }
        })
        .catch(() => {});
      }, 1500);
    });

    // On form submit, clear draft via a fetch with empty content
    form.addEventListener('submit', function() {
      clearTimeout(autosaveTimer);
      fetch('/draft', {
        method: 'POST',
        credentials: 'same-origin',
        body: new URLSearchParams({
          key,
          content: '',
          csrf_token: csrf
        })
      })
      .catch(() => {});
    });

    // Feature B: New replies banner
    const b = document.getElementById('newRepliesBanner');
    if (b) {
      const tid = b.dataset.threadId;
      let last = parseInt(b.dataset.lastPostId, 10) || 0;

      const interval = setInterval(() => {
        if (document.hidden) return;
        fetch(`/t/${tid}/new-count?after=${last}`, {
          credentials: 'same-origin'
        })
        .then(response => response.json())
        .then(data => {
          if (data.count > 0) {
            b.textContent = `${data.count} ${data.count === 1 ? 'new reply' : 'new replies'} - click to load`;
            b.removeAttribute('hidden');
            b.setAttribute('role', 'button');
            b.setAttribute('tabindex', '0');
          }
        })
        .catch(() => {});
      }, 20000);

      // Click event to reload
      b.addEventListener('click', () => {
        window.location.reload();
      });

      // Enter key triggers click
      b.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') {
          e.preventDefault();
          b.click();
        }
      });
    }
  });
})();