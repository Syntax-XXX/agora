/**
 * keyboard_shortcuts.js — Keyboard shortcuts for Moothold forum
 *
 * Defines j/k, n, r, /, u, h, ? shortcuts and a help dialog modal.
 * Shortcuts only fire when not focused inside an input/textarea/contenteditable element.
 */
(function () {
  'use strict';

  /** Keyboard shortcuts list. */
  var shortcuts = [
    { key: 'j', label: 'Next thread' },
    { key: 'k', label: 'Previous thread' },
    { key: 'n', label: 'New thread' },
    { key: 'r', label: 'Reply' },
    { key: '/', label: 'Search' },
    { key: 'u', label: 'Unread' },
    { key: 'h', label: 'Home' },
    { key: '?', label: 'Show this help' }
  ];

  var _dialogEl = null;
  var _overlayEl = null;
  var _trapStart = null;
  var _trapEnd = null;
  var _initialFocus = null;

  /**
   * List of elements where the user is actively typing.
   * Shortcuts are ignored when focus lands in any of these.
   */
  function isFocusInInput() {
    var el = document.activeElement;
    if (!el) return false;
    var tag = el.tagName.toLowerCase();
    if (tag === 'input' || tag === 'textarea') return true;
    if (el.getAttribute && el.getAttribute('contenteditable') === 'true') return true;
    // Walk up: check if any ancestor is an input-like element
    var node = el;
    while (node && node !== document.body) {
      var t = node.tagName ? node.tagName.toLowerCase() : '';
      if (t === 'input' || t === 'textarea') return true;
      if (node.getAttribute && node.getAttribute('contenteditable') === 'true') return true;
      node = node.parentNode;
    }
    return false;
  }

  /** Get or create the help dialog from the static modal in the page. */
  function getDialog() {
    if (_dialogEl) return _dialogEl;
    _overlayEl = document.getElementById('shortcutsModal');
    if (!_overlayEl) {
      // Fallback: create dynamically if static modal not present
      createHelpDialog();
    } else {
      _dialogEl = _overlayEl.querySelector('.shortcuts-modal-content') || _overlayEl;
      // Populate the shortcuts list
      var listEl = _overlayEl.querySelector('#shortcutsList');
      if (listEl) {
        var rows = shortcuts.map(function (s) {
          return '<div class="shortcut-row">' +
            '<kbd class="shortcut-key">' + s.key + '</kbd>' +
            '<span class="shortcut-label">' + s.label + '</span>' +
            '</div>';
        }).join('');
        listEl.innerHTML = rows;
      }
    }
    return _dialogEl;
  }

  /** Create fallback help dialog if static modal not present. */
  function createHelpDialog() {
    var rows = shortcuts.map(function (s) {
      return '<div class="shortcut-row">' +
        '<kbd class="shortcut-key">' + s.key + '</kbd>' +
        '<span class="shortcut-label">' + s.label + '</span>' +
        '</div>';
    }).join('');

    _dialogEl = document.createElement('div');
    _dialogEl.className = 'help-dialog';
    _dialogEl.setAttribute('role', 'dialog');
    _dialogEl.setAttribute('aria-modal', 'true');
    _dialogEl.setAttribute('aria-label', 'Keyboard shortcuts');
    _dialogEl.setAttribute('tabindex', '-1');
    _dialogEl.innerHTML =
      '<div class="help-dialog-inner">' +
        '<h2 class="help-dialog-title">Keyboard Shortcuts</h2>' +
        '<div class="help-dialog-body">' + rows + '</div>' +
        '<p class="help-dialog-hint">Press Esc to close</p>' +
      '</div>';

    _overlayEl = document.createElement('div');
    _overlayEl.className = 'help-dialog-overlay';
    _overlayEl.appendChild(_dialogEl);

    document.body.appendChild(_overlayEl);
  }

  /**
   * Collect focusable elements inside the dialog for focus trapping.
   */
  function getFocusableElements(container) {
    var selector = 'a[href], button:not([disabled]), input:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';
    return Array.prototype.slice.call(container.querySelectorAll(selector));
  }

  /**
   * Open the help dialog — trap focus, capture ESC.
   */
  function openDialog() {
    getDialog();
    _overlayEl.style.display = 'flex';
    _overlayEl.removeAttribute('hidden');
    _overlayEl.removeAttribute('inert');
    document.body.style.overflow = 'hidden';

    _initialFocus = document.activeElement;

    // Focus the dialog itself
    _dialogEl.focus();

    var focusables = getFocusableElements(_dialogEl);
    if (focusables.length > 0) {
      _trapStart = focusables[0];
      _trapEnd = focusables[focusables.length - 1];
    } else {
      _trapStart = _dialogEl;
      _trapEnd = _dialogEl;
    }
  }

  /**
   * Close the help dialog — restore previous focus.
   */
  function closeDialog() {
    if (!_overlayEl) return;
    _overlayEl.style.display = 'none';
    _overlayEl.setAttribute('hidden', '');
    _overlayEl.setAttribute('inert', '');
    document.body.style.overflow = '';

    if (_initialFocus && _initialFocus.focus) {
      _initialFocus.focus();
    }
  }

  /**
   * Handle keydown inside the dialog for focus trapping.
   */
  function handleTrap(e) {
    if (e.key !== 'Tab') return;
    var focusables = getFocusableElements(_dialogEl);
    if (focusables.length === 0) return;

    if (e.shiftKey) {
      if (document.activeElement === _trapStart) {
        e.preventDefault();
        _trapEnd.focus();
      }
    } else {
      if (document.activeElement === _trapEnd) {
        e.preventDefault();
        _trapStart.focus();
      }
    }
  }

  /**
   * Global keydown listener.
   */
  function onKeydown(e) {
    // If dialog is open, delegate to close / trap
    if (_overlayEl && (_overlayEl.style.display === 'flex' || !_overlayEl.hasAttribute('hidden'))) {
      if (e.key === 'Escape') {
        e.preventDefault();
        closeDialog();
        return;
      }
      handleTrap(e);
      return;
    }

    // Ignore shortcuts inside inputs / textareas / contenteditable
    if (isFocusInInput()) return;

    var key = e.key;

    // Single-key shortcuts (no modifier)
    switch (key) {
      case 'j':
        e.preventDefault();
        // Next thread — look for the next thread link in the thread list
        var nextLink = document.querySelector('.thread-list a.thread-link:not(.visited)');
        if (nextLink) {
          nextLink.click();
        }
        break;

      case 'k':
        e.preventDefault();
        // Previous thread
        var prevLink = document.querySelector('.thread-list a.thread-link');
        if (prevLink) {
          prevLink.click();
        }
        break;

      case 'n':
        e.preventDefault();
        var newThreadBtn = document.querySelector('.forum-new-thread-btn, a[href*="/thread/new"], a[href*="/new-thread"]');
        if (newThreadBtn) {
          newThreadBtn.click();
        }
        break;

      case 'r':
        e.preventDefault();
        var replyBtn = document.querySelector('.reply-btn, a[href*="/reply"]');
        if (replyBtn) {
          replyBtn.click();
        }
        break;

      case '/':
        e.preventDefault();
        var searchInput = document.querySelector('.forum-search-input, input[type="search"], .search-input');
        if (searchInput) {
          searchInput.focus();
          searchInput.select();
        }
        break;

      case 'u':
        e.preventDefault();
        var unreadLink = document.querySelector('a[href*="/unread"], .unread-link');
        if (unreadLink) {
          unreadLink.click();
        }
        break;

      case 'h':
        e.preventDefault();
        var homeLink = document.querySelector('.home-link, a[href="/"], a[href*="/index"], a[data-nav="home"]');
        if (homeLink) {
          homeLink.click();
        }
        break;

      case '?':
        e.preventDefault();
        openDialog();
        break;
    }
  }

  /**
   * Handle click on the backdrop to close the dialog.
   */
  function onOverlayClick(e) {
    if (_overlayEl && e.target === _overlayEl) {
      closeDialog();
    }
  }

  /**
   * Attach all event listeners.
   */
  function init() {
    document.addEventListener('keydown', onKeydown);
    document.addEventListener('click', onOverlayClick);
  }

  // Expose the init function on window for script-tag loading
  window.KeyboardShortcuts = { init: init };

  // Auto-init when DOM is ready (handles <script defer> case)
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }

})();