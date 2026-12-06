<?php
/**
 * Moothold Forum — CSRF Protection
 * 
 * Provides CSRF token generation, validation, and HTML field output.
 * Tokens are stored in the user's session.
 */

use \Moothold\Core;

/**
 * Generate a new CSRF token and return it.
 * @return string The CSRF token
 */
function generate_token(): string {
    session_start();
    if (empty($_SESSION['csrf_tokens'])) {
        $_SESSION['csrf_tokens'] = [];
    }
    $token = bin2hex(random_bytes(32));
    $_SESSION['csrf_tokens'][$token] = time();
    // Prune old tokens (older than 1 hour)
    $cutoff = time() - 3600;
    foreach ($_SESSION['csrf_tokens'] as $t => $ts) {
        if ($ts < $cutoff) {
            unset($_SESSION['csrf_tokens'][$t]);
        }
    }
    return $token;
}

/**
 * Validate a CSRF token.
 * @param string $token The token to validate
 * @return bool True if valid
 */
function validate_token(string $token): bool {
    session_start();
    if (empty($_SESSION['csrf_tokens'][$token])) {
        return false;
    }
    // One-time use: remove the token after validation
    unset($_SESSION['csrf_tokens'][$token]);
    return true;
}

/**
 * Generate and output a hidden CSRF input field.
 * @return string HTML hidden input
 */
function token_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(generate_token(), ENT_QUOTES, 'UTF-8') . '">';
}

/**
 * Generate and output a hidden CSRF input field (convenience alias).
 * @return string
 */
function csrf_field(): string {
    return token_field();
}
