/**
 * Moothold Forum — Interactive JavaScript
 * 
 * Handles AJAX interactions, moderation tools, quote-replies,
 * post reactions, notifications, and theme switching.
 * 
 * Features:
 * - fetch-based AJAX for moderation actions
 * - XMLHttpRequest fallback for older browsers
 * - Quote-reply popup
 * - Post reaction buttons (likes)
 * - Notification system
 * - Theme toggle (light/dark/system)
 * - Markdown preview
 * - Auto-refresh for thread updates
 */

(function() {
    'use strict';

    var Moothold = window.Moothold = window.Moothold || {};

    // ============================================================
    // CSRF Token Management
    // ============================================================

    /**
     * Get CSRF token from meta tag or cookie.
     * @returns {string|null}
     */
    Moothold.getCsrfToken = function() {
        var metaTag = document.querySelector('meta[name="csrf-token"]');
        if (metaTag) return metaTag.getAttribute('content');
        return null;
    };

    /**
     * Create a fetch request with CSRF token.
     * @param {string} url
     * @param {Object} options
     * @returns {Promise<Response>}
     */
    Moothold.fetchJson = function(url, options) {
        options = options || {};
        options.method = options.method || 'POST';
        options.headers = options.headers || {};

        // Set Content-Type for non-file requests
        if (!options.headers['Content-Type'] && !(options.body instanceof FormData)) {
            options.headers['Content-Type'] = 'application/json';
        }

        // Add CSRF token
        var csrfToken = Moothold.getCsrfToken();
        if (csrfToken) {
            options.headers['X-CSRF-Token'] = csrfToken;
        }

        // Handle JSON response
        options.headers['Accept'] = 'application/json';

        return fetch(url, options).then(function(response) {
            var contentType = response.headers.get('Content-Type') || '';
            if (contentType.includes('application/json')) {
                return response.json().then(function(data) {
                    return { response: response, data: data };
                });
            }
            return { response: response, data: null };
        });
    };

    // ============================================================
    // AJAX Helpers (XMLHttpRequest fallback)
    // ============================================================

    /**
     * AJAX request using XMLHttpRequest.
     * @param {string} method
     * @param {string} url
     * @param {Object} data
     * @param {Function} onSuccess
     * @param {Function} onError
     */
    Moothold.ajax = function(method, url, data, onSuccess, onError) {
        var xhr = new XMLHttpRequest();
        xhr.open(method, url, true);
        xhr.setRequestHeader('Content-Type', 'application/json');

        var csrfToken = Moothold.getCsrfToken();
        if (csrfToken) {
            xhr.setRequestHeader('X-CSRF-Token', csrfToken);
        }

        xhr.onreadystatechange = function() {
            if (xhr.readyState === 4) {
                if (xhr.status >= 200 && xhr.status < 300) {
                    var response = null;
                    try { response = JSON.parse(xhr.responseText); } catch(e) {}
                    onSuccess(response, xhr);
                } else {
                    onError(xhr.status, xhr.responseText, xhr);
                }
            }
        };

        xhr.send(JSON.stringify(data || {}));
    };

    // ============================================================
    // Quote-Reply
    // ============================================================

    /**
     * Initialize quote-reply functionality.
     */
    Moothold.initQuoteReply = function() {
        var buttons = document.querySelectorAll('[data-action="quote"]');
        buttons.forEach(function(btn) {
            btn.addEventListener('click', function() {
                var postId = btn.getAttribute('data-post-id');
                var postCard = document.querySelector('[data-post-id="' + postId + '"]');
                if (!postCard) return;

                var author = postCard.querySelector('.author-name')?.textContent || '';
                var content = postCard.querySelector('.post-content')?.textContent?.trim() || '';
                var maxLen = 500;
                if (content.length > maxLen) {
                    content = content.substring(0, maxLen) + '...';
                }

                // Create or find quote reply form
                var textarea = document.querySelector('textarea[name="content"]');
                if (!textarea) return;

                var quoteHtml = '[quote="' + author + '"]\n' + content + '\n[/quote]';
                textarea.value = (textarea.value ? textarea.value + '\n\n' : '') + quoteHtml;
                textarea.focus();
            });
        });
    };

    // ============================================================
    // Post Reactions (Likes)
    // ============================================================

    /**
     * Toggle a post reaction (like/unlike).
     * @param {number} postId
     */
    Moothold.toggleReaction = function(postId) {
        var likeBtn = document.querySelector('[data-action="like"][data-post-id="' + postId + '"]');
        if (!likeBtn) return;

        Moothold.fetchJson('/api/reaction/' + postId, {
            method: 'POST',
            body: JSON.stringify({})
        }).then(function(result) {
            if (result.data && result.data.success) {
                likeBtn.classList.toggle('liked');
                var countEl = likeBtn.querySelector('.reaction-count');
                if (countEl) {
                    countEl.textContent = result.data.count || 0;
                }
            }
        }).catch(function() {});
    };

    /**
     * Initialize reaction buttons.
     */
    Moothold.initReactions = function() {
        var likeBtns = document.querySelectorAll('[data-action="like"]');
        likeBtns.forEach(function(btn) {
            btn.addEventListener('click', function() {
                var postId = btn.getAttribute('data-post-id');
                Moothold.toggleReaction(postId);
            });
        });
    };

    // ============================================================
    // Notifications
    // ============================================================

    /**
     * Update notification count in header.
     * @param {number} count
     */
    Moothold.updateNotifications = function(count) {
        var bell = document.getElementById('notificationBell');
        if (!bell) return;

        var badge = bell.querySelector('.badge');
        if (!badge) return;

        if (count > 0) {
            badge.textContent = count > 99 ? '99+' : count;
            badge.style.display = '';
        } else {
            badge.style.display = 'none';
        }
    };

    /**
     * Poll for new notifications.
     */
    Moothold.pollNotifications = function() {
        Moothold.fetchJson('/api/notifications/count', { method: 'GET' }).then(function(result) {
            if (result.data) {
                Moothold.updateNotifications(result.data.count || 0);
            }
        }).catch(function() {});
    };

    /**
     * Initialize notification polling.
     */
    Moothold.initNotifications = function() {
        Moothold.pollNotifications();
        // Poll every 60 seconds
        setInterval(Moothold.pollNotifications, 60000);
    };

    // ============================================================
    // Theme Toggle
    // ============================================================

    /**
     * Apply theme (light, dark, or auto for system preference).
     * @param {string} theme
     */
    Moothold.applyTheme = function(theme) {
        var html = document.documentElement;
        if (theme === 'system') {
            var prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
            html.setAttribute('data-theme', prefersDark ? 'dark' : 'light');
        } else {
            html.setAttribute('data-theme', theme);
        }
        localStorage.setItem('moothold_theme', theme);
    };

    /**
     * Initialize theme toggle.
     */
    Moothold.initTheme = function() {
        // Initialize theme from localStorage or default
        var theme = localStorage.getItem('moothold_theme') || 'system';
        Moothold.applyTheme(theme);

        // Listen for system theme changes
        window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', function(e) {
            if (localStorage.getItem('moothold_theme') === 'system') {
                Moothold.applyTheme('system');
            }
        });

        // Theme switcher dropdown (if present)
        var themeSelect = document.getElementById('themeSelect');
        if (themeSelect) {
            themeSelect.value = theme;
            themeSelect.addEventListener('change', function() {
                Moothold.applyTheme(this.value);
            });
        }
    };

    // ============================================================
    // Markdown Preview
    // ============================================================

    /**
     * Toggle markdown preview.
     */
    Moothold.initMarkdownPreview = function() {
        var previewBtn = document.querySelector('.md-preview-btn');
        var previewContent = document.getElementById('previewContent');
        var textarea = document.getElementById('replyContent');

        if (!previewBtn || !textarea) return;

        previewBtn.addEventListener('click', function() {
            if (previewContent.style.display === 'none') {
                // Show preview
                var text = textarea.value;
                previewContent.textContent = '';
                previewContent.innerHTML = Moothold.markdownToHtml(text);
                previewContent.style.display = 'block';
            } else {
                previewContent.style.display = 'none';
            }
        });

        // Live preview on typing (debounced)
        var debounceTimer = null;
        textarea.addEventListener('input', function() {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(function() {
                if (previewContent.style.display !== 'none') {
                    var text = textarea.value;
                    previewContent.innerHTML = Moothold.markdownToHtml(text);
                }
            }, 300);
        });
    };

    /**
     * Simple markdown to HTML converter (client-side).
     * @param {string} markdown
     * @returns {string}
     */
    Moothold.markdownToHtml = function(markdown) {
        var html = markdown
            // Code blocks
            .replace(/```(\w*)\n([\s\S]*?)```/g, function(match, lang, code) {
                return '<pre class="code-block"><code class="language-' + lang + '">' + escapeHtml(code.trim()) + '</code></pre>';
            })
            // Inline code
            .replace(/`([^`]+)`/g, '<code>$1</code>')
            // Headers
            .replace(/^###### (.+)$/gm, '<h6>$1</h6>')
            .replace(/^##### (.+)$/gm, '<h5>$1</h5>')
            .replace(/^#### (.+)$/gm, '<h4>$1</h4>')
            .replace(/^### (.+)$/gm, '<h3>$1</h3>')
            .replace(/^## (.+)$/gm, '<h2>$1</h2>')
            .replace(/^# (.+)$/gm, '<h1>$1</h1>')
            // Bold
            .replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>')
            .replace(/__(.+?)__/g, '<strong>$1</strong>')
            // Italic
            .replace(/\*(.+?)\*/g, '<em>$1</em>')
            .replace(/_(.+?)_/g, '<em>$1</em>')
            // Links
            .replace(/\[([^\]]+)\]\(([^)]+)\)/g, '<a href="$2" rel="nofollow ugc" target="_blank">$1</a>')
            // Images
            .replace(/!\[([^\]]*)\]\(([^)]+)\)/g, '<img src="$2" alt="$1" loading="lazy">')
            // Blockquotes
            .replace(/^&gt; (.+)$/gm, '<blockquote>$1</blockquote>')
            // Lists
            .replace(/^- (.+)$/gm, '<li>$1</li>')
            // Horizontal rules
            .replace(/^---+$/gm, '<hr>')
            // Line breaks
            .replace(/\n/g, '<br>');

        // Wrap list items in <ul>
        html = html.replace(/((?:<li>.*<\/li>\s*)+)/s, '<ul>$1</ul>');

        return html;
    };

    /**
     * Escape HTML entities.
     * @param {string} text
     * @returns {string}
     */
    function escapeHtml(text) {
        var div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    // ============================================================
    // Moderation Actions
    // ============================================================

    /**
     * Pin a thread.
     * @param {number} threadId
     */
    Moothold.pinThread = function(threadId) {
        Moothold.fetchJson('/api/threads/' + threadId + '/pin', { method: 'POST' })
            .then(function(result) {
                if (result.data && result.data.success) {
                    Moothold.showNotification('Thread pinned.');
                }
            }).catch(function() {});
    };

    /**
     * Unpin a thread.
     * @param {number} threadId
     */
    Moothold.unpinThread = function(threadId) {
        Moothold.fetchJson('/api/threads/' + threadId + '/unpin', { method: 'POST' })
            .then(function(result) {
                if (result.data && result.data.success) {
                    Moothold.showNotification('Thread unpinned.');
                }
            }).catch(function() {});
    };

    /**
     * Lock a thread.
     * @param {number} threadId
     */
    Moothold.lockThread = function(threadId) {
        Moothold.fetchJson('/api/threads/' + threadId + '/lock', { method: 'POST' })
            .then(function(result) {
                if (result.data && result.data.success) {
                    Moothold.showNotification('Thread locked.');
                }
            }).catch(function() {});
    };

    /**
     * Unlock a thread.
     * @param {number} threadId
     */
    Moothold.unlockThread = function(threadId) {
        Moothold.fetchJson('/api/threads/' + threadId + '/unlock', { method: 'POST' })
            .then(function(result) {
                if (result.data && result.data.success) {
                    Moothold.showNotification('Thread unlocked.');
                }
            }).catch(function() {});
    };

    /**
     * Delete a thread.
     * @param {number} threadId
     */
    Moothold.deleteThread = function(threadId) {
        if (!confirm('Are you sure you want to delete this thread?')) return;
        Moothold.fetchJson('/api/threads/' + threadId, { method: 'DELETE' })
            .then(function(result) {
                if (result.data && result.data.success) {
                    window.location.href = '/threads';
                }
            }).catch(function() {});
    };

    /**
     * Delete a post.
     * @param {number} postId
     */
    Moothold.deletePost = function(postId) {
        if (!confirm('Are you sure you want to delete this post?')) return;
        Moothold.fetchJson('/api/posts/' + postId, { method: 'DELETE' })
            .then(function(result) {
                if (result.data && result.data.success) {
                    var post = document.querySelector('[data-post-id="' + postId + '"]');
                    if (post) post.remove();
                }
            }).catch(function() {});
    };

    /**
     * Initialize moderation toolbar.
     */
    Moothold.initModeration = function() {
        var pinBtn = document.querySelector('[data-action="pin"]');
        if (pinBtn) {
            pinBtn.addEventListener('click', function() {
                var threadId = pinBtn.getAttribute('data-thread-id');
                Moothold.pinThread(threadId);
            });
        }

        var lockBtn = document.querySelector('[data-action="lock"]');
        if (lockBtn) {
            lockBtn.addEventListener('click', function() {
                var threadId = lockBtn.getAttribute('data-thread-id');
                if (lockBtn.classList.contains('locked')) {
                    Moothold.unlockThread(threadId);
                    lockBtn.classList.remove('locked');
                } else {
                    Moothold.lockThread(threadId);
                    lockBtn.classList.add('locked');
                }
            });
        }

        var deleteBtn = document.querySelector('[data-action="delete"]');
        if (deleteBtn) {
            deleteBtn.addEventListener('click', function() {
                var threadId = deleteBtn.getAttribute('data-thread-id');
                Moothold.deleteThread(threadId);
            });
        }
    };

    // ============================================================
    // Notifications Toast
    // ============================================================

    /**
     * Show a toast notification.
     * @param {string} message
     * @param {string} type - 'success', 'error', 'info'
     */
    Moothold.showNotification = function(message, type) {
        type = type || 'info';

        var container = document.getElementById('notificationContainer');
        if (!container) {
            container = document.createElement('div');
            container.id = 'notificationContainer';
            container.className = 'notification-container';
            document.body.appendChild(container);
        }

        var toast = document.createElement('div');
        toast.className = 'notification toast notification-' + type;
        toast.innerHTML = '<span>' + message + '</span><button class="notification-close">&times;</button>';

        container.appendChild(toast);

        // Auto-hide after 5 seconds
        setTimeout(function() {
            if (toast.parentNode) {
                toast.parentNode.removeChild(toast);
            }
        }, 5000);

        // Close button
        toast.querySelector('.notification-close').addEventListener('click', function() {
            if (toast.parentNode) {
                toast.parentNode.removeChild(toast);
            }
        });
    };

    // ============================================================
    // Thread Auto-Refresh
    // ============================================================

    /**
     * Check for new posts on a thread.
     * @param {number} threadId
     */
    Moothold.checkThreadUpdates = function(threadId) {
        Moothold.fetchJson('/api/threads/' + threadId + '/updates')
            .then(function(result) {
                if (result.data && result.data.newPosts && result.data.newPosts.length > 0) {
                    Moothold.showNotification(result.data.newPosts.length + ' new reply' + (result.data.newPosts.length > 1 ? 's' : '') + '!');
                }
            }).catch(function() {});
    };

    /**
     * Initialize auto-refresh on thread pages.
     */
    Moothold.initAutoRefresh = function() {
        var threadContainer = document.querySelector('.thread-container');
        if (!threadContainer) return;

        var threadId = threadContainer.getAttribute('data-thread-id');
        if (!threadId) return;

        // Check every 30 seconds for new posts
        setInterval(function() {
            Moothold.checkThreadUpdates(parseInt(threadId));
        }, 30000);
    };

    // ============================================================
    // Search
    // ============================================================

    /**
     * Initialize search autocomplete (if available).
     */
    Moothold.initSearch = function() {
        var searchInput = document.querySelector('.header-search input[name="q"]');
        if (!searchInput) return;

        var debounceTimer = null;
        searchInput.addEventListener('input', function() {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(function() {
                // Could load autocomplete suggestions here
                // For now, just let the form submit work naturally
            }, 500);
        });
    };

    // ============================================================
    // Form Helpers
    // ============================================================

    /**
     * Prevent form submission if textarea is empty.
     */
    Moothold.initFormValidation = function() {
        var replyForm = document.getElementById('replyForm');
        if (!replyForm) return;

        replyForm.addEventListener('submit', function(e) {
            var content = document.getElementById('replyContent');
            if (!content || !content.value.trim()) {
                e.preventDefault();
                Moothold.showNotification('Please write something before posting.', 'error');
                content.focus();
            }
        });
    };

    // ============================================================
    // Markdown Toolbar
    // ============================================================

    /** Choose an image, upload it to /upload (server re-encodes it) and insert the returned markdown. */
    Moothold.uploadImageInto = function(textarea) {
        var input = document.createElement('input');
        input.type = 'file';
        input.accept = 'image/png,image/jpeg,image/gif,image/webp';
        input.addEventListener('change', function() {
            if (!input.files || !input.files[0]) return;
            var tokenEl = document.querySelector('input[name=csrf_token]');
            var fd = new FormData();
            fd.append('file', input.files[0]);
            fd.append('csrf_token', tokenEl ? tokenEl.value : '');
            fetch('/upload', { method: 'POST', body: fd, credentials: 'same-origin' })
                .then(function(r) { return r.json().then(function(j) { return { ok: r.ok, json: j }; }); })
                .then(function(res) {
                    if (!res.ok) { alert(res.json.error || 'Upload failed'); return; }
                    var s = textarea.selectionStart;
                    textarea.setRangeText(res.json.markdown, s, textarea.selectionEnd, 'end');
                    textarea.focus();
                })
                .catch(function() { alert('Upload failed'); });
        });
        input.click();
    };

    /**
     * Initialize markdown formatting toolbar.
     */
    Moothold.initMarkdownToolbar = function() {
        var buttons = document.querySelectorAll('.md-btn[data-md]');
        buttons.forEach(function(btn) {
            btn.addEventListener('click', function() {
                var textarea = document.getElementById('replyContent');
                if (!textarea) return;

                var action = this.getAttribute('data-md');
                var start = textarea.selectionStart;
                var end = textarea.selectionEnd;
                var text = textarea.value;
                var selectedText = text.substring(start, end);
                var replacement = '';
                var cursorOffset = 0;

                switch (action) {
                    case 'bold':
                        replacement = '**' + selectedText + '**';
                        cursorOffset = selectedText.length + 4;
                        break;
                    case 'italic':
                        replacement = '*' + selectedText + '*';
                        cursorOffset = selectedText.length + 2;
                        break;
                    case 'strikethrough':
                        replacement = '~~' + selectedText + '~~';
                        cursorOffset = selectedText.length + 4;
                        break;
                    case 'code':
                        replacement = '`' + selectedText + '`';
                        cursorOffset = selectedText.length + 2;
                        break;
                    case 'quote':
                        replacement = '[quote]' + selectedText + '[/quote]';
                        cursorOffset = selectedText.length + 14;
                        break;
                    case 'link':
                        replacement = '[text](url)';
                        cursorOffset = 5;
                        break;
                    case 'list':
                        replacement = '- ' + selectedText;
                        cursorOffset = 2 + selectedText.length;
                        break;
                    case 'image':
                        Moothold.uploadImageInto(textarea);
                        return;
                }

                textarea.value = text.substring(0, start) + replacement + text.substring(end);
                textarea.focus();
                textarea.setSelectionRange(start, start + cursorOffset);
            });
        });
    };

    // ============================================================
    // Dropdown Menu
    // ============================================================

    /**
     * Initialize dropdown menus.
     */
    Moothold.initDropdowns = function() {
        document.addEventListener('click', function(e) {
            var userMenu = e.target.closest('.user-menu');
            if (!userMenu) return;

            var avatarBtn = userMenu.querySelector('.avatar-btn');
            var dropdown = userMenu.querySelector('.dropdown-menu');
            if (!avatarBtn || !dropdown) return;

            if (avatarBtn.contains(e.target)) {
                // Toggle dropdown
                var isOpen = dropdown.style.display === 'block';
                dropdown.style.display = isOpen ? 'none' : 'block';
            } else if (!dropdown.contains(e.target)) {
                dropdown.style.display = 'none';
            }
        });
    };

    // ============================================================
    // Navigation
    // ============================================================

    /**
     * Highlight active nav link.
     */
    Moothold.initNavHighlight = function() {
        var path = window.location.pathname;
        var navLinks = document.querySelectorAll('.nav-link');
        navLinks.forEach(function(link) {
            if (link.getAttribute('href') === path) {
                link.classList.add('active');
            }
        });
    };

    // ============================================================
    // Relative Time
    // ============================================================

    /**
     * Update all relative time elements.
     */
    Moothold.updateRelativeTime = function() {
        var timeElements = document.querySelectorAll('[data-relative-time]');
        timeElements.forEach(function(el) {
            var timestamp = new Date(el.getAttribute('data-relative-time'));
            if (isNaN(timestamp.getTime())) return;

            var diff = Date.now() - timestamp.getTime();
            var seconds = Math.floor(diff / 1000);
            var minutes = Math.floor(seconds / 60);
            var hours = Math.floor(minutes / 60);
            var days = Math.floor(hours / 24);
            var weeks = Math.floor(days / 7);
            var months = Math.floor(days / 30);
            var years = Math.floor(days / 365);

            if (seconds < 60) el.textContent = 'just now';
            else if (minutes < 60) el.textContent = minutes + 'm ago';
            else if (hours < 24) el.textContent = hours + 'h ago';
            else if (days < 7) el.textContent = days + 'd ago';
            else if (weeks < 4) el.textContent = weeks + 'w ago';
            else if (months < 12) el.textContent = months + 'mo ago';
            else el.textContent = years + 'y ago';
        });
    };

    // ============================================================
    // Scroll-to-bottom
    // ============================================================

    /**
     * Scroll to bottom of page (useful for new replies).
     */
    Moothold.scrollToBottom = function() {
        window.scrollTo(0, document.body.scrollHeight);
    };

    // ============================================================
    // Initialize
    // ============================================================

    document.addEventListener('DOMContentLoaded', function() {
        Moothold.initTheme();
        Moothold.initQuoteReply();
        Moothold.initReactions();
        Moothold.initNotifications();
        Moothold.initModeration();
        Moothold.initMarkdownPreview();
        Moothold.initMarkdownToolbar();
        Moothold.initFormValidation();
        Moothold.initDropdowns();
        Moothold.initNavHighlight();
        Moothold.initSearch();
        Moothold.initAutoRefresh();
        Moothold.updateRelativeTime();

        // Update relative time every minute
        setInterval(Moothold.updateRelativeTime, 60000);
    });

})();
