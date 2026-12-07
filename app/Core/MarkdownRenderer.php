<?php
/**
 * Moothold Forum — Safe Markdown Renderer
 * 
 * Renders user-submitted markdown to HTML with strict sanitisation:
 * - Strips all HTML tags (no raw HTML from users)
 * - Converts safe markdown syntax (headings, bold, italic, lists, links, code, quotes, tables, images)
 * - Links get rel="nofollow ugc" (SEO safety)
 * - Code blocks are highlighted with language labels
 * - Images are restricted to own uploads only
 * 
 * Functions:
 * - sanitize_title(string $title): Sanitise a thread/post title
 * - sanitize_post(string $body): Sanitise a post body (strip tags before markdown)
 * - markdown_to_html(string $markdown): Convert markdown to safe HTML
 */

namespace Moothold\Core;

class MarkdownRenderer
{
    /**
     * Sanitise a post body: escape HTML tags, then render markdown.
     * This is the first line of defence against XSS.
     * 
     * @param string $body
     * @return string
     */
    public static function sanitize_post(string $body): string
    {
        // First, escape all HTML tags from user input (preserve markdown syntax)
        $clean = self::escape_html_tags($body);
        return self::markdown_to_html(trim($clean));
    }

    /**
     * Escape HTML tags but preserve markdown syntax characters.
     * 
     * @param string $text
     * @return string
     */
    private static function escape_html_tags(string $text): string
    {
        // Escape < and > that form HTML tags, but not markdown syntax
        // This regex matches HTML tags and escapes the brackets
        return preg_replace_callback(
            '/<([a-zA-Z][a-zA-Z0-9]*)\b[^>]*>/',
            function ($matches) {
                // $matches[0] is the full tag like "<script>", $matches[1] is the tag name "script"
                // We need to escape the entire tag content
                $tagContent = substr($matches[0], 1, -1); // Remove < and >
                return '&lt;' . $tagContent . '&gt;';
            },
            $text
        );
    }

    /**
     * Sanitise a title for display.
     * Strips all HTML, trims, and limits length.
     * 
     * @param string $title
     * @return string
     */
    public static function sanitize_title(string $title): string
    {
        $title = strip_tags($title);
        $title = html_entity_decode($title, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $title = trim($title);
        return mb_substr($title, 0, 200);
    }

    /**
     * Convert markdown to safe HTML.
     * 
     * @param string $markdown
     * @return string
     */
    public static function markdown_to_html(string $markdown): string
    {
        $html = $markdown;

        // === CODE BLOCKS FIRST (protect from further processing) ===
        $codeBlocks = [];
        $codeIndex = 0;
        $html = preg_replace_callback(
            '/```(\w*)\n([\s\S]*?)```/',
            function ($matches) use (&$codeBlocks, &$codeIndex) {
                $lang = $matches[1] ?: 'text';
                $code = htmlspecialchars($matches[2], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                $placeholder = "%%CODEBLOCK_{$codeIndex}%%";
                $codeBlocks[$placeholder] = "<pre class=\"code-block\"><code class=\"language-{$lang}\"><span class=\"code-lang\">{$lang}</span>{$code}</code></pre>";
                $codeIndex++;
                return $placeholder;
            },
            $html
        );

        // === INLINE CODE ===
        $codeInline = [];
        $codeInlineIndex = 0;
        $html = preg_replace_callback(
            '/`([^`]+)`/',
            function ($matches) use (&$codeInline, &$codeInlineIndex) {
                $placeholder = "%%CODEINLINE_{$codeInlineIndex}%%";
                $codeInline[$placeholder] = '<code>' . htmlspecialchars($matches[1], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) . '</code>';
                $codeInlineIndex++;
                return $placeholder;
            },
            $html
        );

        // === HEADINGS ===
        $html = preg_replace('/^######\s+(.+)$/m', '<h6>$1</h6>', $html);
        $html = preg_replace('/^#####\s+(.+)$/m', '<h5>$1</h5>', $html);
        $html = preg_replace('/^####\s+(.+)$/m', '<h4>$1</h4>', $html);
        $html = preg_replace('/^###\s+(.+)$/m', '<h3>$1</h3>', $html);
        $html = preg_replace('/^##\s+(.+)$/m', '<h2>$1</h2>', $html);
        $html = preg_replace('/^#\s+(.+)$/m', '<h1>$1</h1>', $html);

        // === HORIZONTAL RULES ===
        $html = preg_replace('/^---+$/m', '<hr>', $html);
        $html = preg_replace('/^\*\*\*+$/m', '<hr>', $html);

        // === BLOCKQUOTES ===
        $html = preg_replace_callback(
            '/^&gt;\s+(.+)$/m',
            fn($m) => '<blockquote>' . nl2br(htmlspecialchars($m[1])) . '</blockquote>',
            $html
        );

        // === IMAGES (only files our own upload endpoint produced) ===
        $html = preg_replace_callback(
            '/!\[([^\]]*)\]\(([^)]+)\)/',
            function ($matches) {
                $alt = htmlspecialchars($matches[1], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false);
                $src = trim(html_entity_decode($matches[2], ENT_QUOTES, 'UTF-8'));
                if (preg_match('#^/media/(img|avatar)-[0-9a-f]{8,32}\.(png|jpg|webp)$#', $src)) {
                    return '<img src="' . htmlspecialchars($src, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '" alt="' . $alt . '" loading="lazy" class="post-image">';
                }
                // Not one of ours (external images would leak readers' IPs): show as inert text, brackets escaped so it is not re-parsed as a link
                return '&#33;&#91;' . $alt . '&#93;&#40;' . htmlspecialchars($src, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '&#41;';
            },
            $html
        );

        // === LINKS (nofollow + ugc for SEO; only http, https, mailto, relative) ===
        $html = preg_replace_callback(
            '/\[([^\]]+)\]\(([^)]+)\)/',
            function ($matches) {
                $text = htmlspecialchars($matches[1], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false);
                $raw = trim(html_entity_decode($matches[2], ENT_QUOTES, 'UTF-8'));
                // strip control chars browsers ignore inside schemes (e.g. "java\tscript:")
                $probe = preg_replace('/[\x00-\x20\x7f]+/', '', $raw);
                $ok = preg_match('#^(https?://[^\s]+|mailto:[^\s]+|/(?!/)[^\s]*|\#[^\s]*)$#i', $probe) && !preg_match('#^[a-z][a-z0-9+.-]*:#i', $probe) || preg_match('#^(https?://|mailto:)#i', $probe);
                if (!$ok || $probe !== $raw) { return $text . ' (' . htmlspecialchars($raw, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . ')'; }
                $url = htmlspecialchars($raw, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                return '<a href="' . $url . '" rel="nofollow ugc noopener" target="_blank">' . $text . '</a>';
            },
            $html
        );

        // === BOLD ===
        $html = preg_replace('/\*\*(.+?)\*\*/', '<strong>$1</strong>', $html);
        $html = preg_replace('/__(.+?)__/', '<strong>$1</strong>', $html);

        // === ITALIC ===
        $html = preg_replace('/\*(.+?)\*/', '<em>$1</em>', $html);
        $html = preg_replace('/_(.+?)_/', '<em>$1</em>', $html);

        // === STRIKETHROUGH ===
        $html = preg_replace('/~~(.+?)~~/', '<del>$1</del>', $html);

        // === CHECKBOXES (task lists) ===
        $html = preg_replace_callback(
            '/^- \[( |x|X)\] (.+)$/mi',
            function ($matches) {
                $checked = ($matches[1] !== ' ') ? ' checked' : '';
                return '<li class="task-item"><input disabled type="checkbox"' . $checked . '> ' . $matches[2] . '</li>';
            },
            $html
        );
        $html = preg_replace('/^[\*\-]\s+(.+)$/m', '<li>$1</li>', $html);
        $html = preg_replace('/((?:<li>.*<\/li>\s*)+)/s', '<ul>$1</ul>', $html);

        // === ORDERED LISTS ===
        $html = preg_replace('/^\d+\.\s+(.+)$/m', '<li>$1</li>', $html);

        // === PARAGRAPHS ===
        $html = preg_replace('/^(?!<[huplb]|<\/|%%)(.+)$/m', '<p>$1</p>', $html);

        // === TABLES ===
        $html = self::convert_tables($html);

        // === REPLACE PLACEHOLDERS ===
        foreach ($codeBlocks as $placeholder => $replacement) {
            $html = str_replace($placeholder, $replacement, $html);
        }
        foreach ($codeInline as $placeholder => $replacement) {
            $html = str_replace($placeholder, $replacement, $html);
        }

        // === CLEANUP ===
        // Remove empty paragraphs
        $html = preg_replace('/<p>\s*<\/p>/', '', $html);
        // Wrap consecutive <p> tags without breaks
        $html = preg_replace('/<\/p>\s*<p>/', '<br>', $html);

        return $html;
    }

    /**
     * Convert simple table syntax to HTML.
     * 
     * @param string $html
     * @return string
     */
    private static function convert_tables(string $html): string
    {
        $lines = explode("\n", $html);
        $result = [];
        $inTable = false;
        $tableHtml = '';

        foreach ($lines as $line) {
            // Check for table separator row: |---|---|
            if (preg_match('/^\|[\s\-:|]+\|$/', $line)) {
                if (strpos($tableHtml, '<thead>') !== false) {
                    $inTable = true; // closing a table header
                }
                continue;
            }

            // Check for table data row: | cell | cell |
            if (preg_match('/^\|.*\|$/', $line) && preg_match('/^\|.+\|$/', $line)) {
                $cells = explode('|', trim($line, '|'));
                $cells = array_map('trim', $cells);

                if ($inTable) {
                    // End previous table
                    $tableHtml .= '</tbody></table>';
                    $result[] = $tableHtml;
                    $tableHtml = '';
                    $inTable = false;
                }

                $tableHtml .= self::buildTableRow($cells, 'td');
                continue;
            }

            // End table if open
            if ($tableHtml !== '') {
                $tableHtml .= '</tbody></table>';
                $result[] = $tableHtml;
                $tableHtml = '';
            }

            if (trim($line) !== '') {
                $result[] = $line;
            }
        }

        // Flush remaining table
        if ($tableHtml !== '') {
            $tableHtml .= '</tbody></table>';
            $result[] = $tableHtml;
        }

        return implode("\n", $result);
    }

    /**
     * Build a table row (thead or tbody).
     */
    private static function buildTableRow(array $cells, string $tag): string
    {
        $row = '<tr>';
        foreach ($cells as $cell) {
            $cell = htmlspecialchars(trim($cell), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $row .= "<{$tag}>{$cell}</{$tag}>";
        }
        return $row . '</tr>';
    }

    /**
     * Render a quote block (for quote-reply).
     * 
     * @param string $username
     * @param string $content
     * @return string
     */
    public static function render_quote(string $username, string $content): string
    {
        $name = htmlspecialchars($username, ENT_QUOTES, 'UTF-8');
        return '<blockquote class="quote-block"><cite>' . $name . ' wrote:</cite>' . self::sanitize_post($content) . '</blockquote>';
    }
}
