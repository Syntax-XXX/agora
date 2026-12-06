<?php
/**
 * Moothold Forum — Mail Templates
 *
 * Default templates for 'reset', 'verify', 'notification'.
 * Overridable in storage/data/mail_templates.json.
 * render($name, $vars) replaces variables (plain text, strip CR/LF from subject).
 */

namespace Moothold\Core;

class MailTemplates
{
    private const FILE = 'mail_templates.json';

    private static function path(): string
    {
        return dirname(__DIR__, 2) . '/storage/data/' . self::FILE;
    }

    private static function defaults(): array
    {
        return [
            'reset' => [
                'subject' => 'Reset your password on {site}',
                'body'    => "Hello {user},\n\nYou requested a password reset for your account on {site}.\n\nClick the link below to set a new password:\n{link}\n\nThis link expires in 1 hour. If you didn't request this, you can safely ignore this email.\n\n— The {site} Team",
            ],
            'verify' => [
                'subject' => 'Verify your email address on {site}',
                'body'    => "Hello {user},\n\nThank you for registering on {site}.\n\nPlease verify your email address by clicking the link below:\n{link}\n\nThis link expires in 48 hours.\n\n— The {site} Team",
            ],
            'notification' => [
                'subject' => 'Notification from {site}',
                'body'    => "Hello {user},\n\n{message}\n\n— The {site} Team",
            ],
        ];
    }

    private static function load(): array
    {
        $file = self::path();
        if (!is_file($file)) {
            return self::defaults();
        }
        $data = json_decode(file_get_contents($file), true);
        if (!is_array($data)) {
            return self::defaults();
        }
        // Merge with defaults to ensure all templates exist
        return array_merge(self::defaults(), $data);
    }

    private static function save(array $templates): void
    {
        $dir = dirname(self::path());
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        file_put_contents(self::path(), json_encode($templates, JSON_PRETTY_PRINT), LOCK_EX);
    }

    /**
     * Get all templates (defaults merged with overrides).
     * @return array
     */
    public static function all(): array
    {
        return self::load();
    }

    /**
     * Get a single template by name.
     * @param string $name
     * @return array|null ['subject' => ..., 'body' => ...]
     */
    public static function get(string $name): ?array
    {
        $templates = self::load();
        return $templates[$name] ?? null;
    }

    /**
     * Update a template (admin use).
     * @param string $name
     * @param string $subject
     * @param string $body
     * @return bool
     */
    public static function set(string $name, string $subject, string $body): bool
    {
        $validNames = ['reset', 'verify', 'notification'];
        if (!in_array($name, $validNames, true)) {
            return false;
        }
        $templates = self::load();
        $templates[$name] = [
            'subject' => trim($subject),
            'body'    => trim($body),
        ];
        self::save($templates);
        return true;
    }

    /**
     * Reset a template to its default.
     * @param string $name
     * @return bool
     */
    public static function reset(string $name): bool
    {
        $defaults = self::defaults();
        if (!isset($defaults[$name])) {
            return false;
        }
        $templates = self::load();
        $templates[$name] = $defaults[$name];
        self::save($templates);
        return true;
    }

    /**
     * Render a template with variables.
     * Strips CR/LF from subject.
     * @param string $name   Template name ('reset', 'verify', 'notification')
     * @param array  $vars   Variables to replace: {site}, {user}, {link}, {message}, etc.
     * @return array         ['subject' => ..., 'body' => ...]
     */
    public static function render(string $name, array $vars): array
    {
        $template = self::get($name);
        if (!$template) {
            throw new \InvalidArgumentException("Unknown template: $name");
        }

        $subject = $template['subject'];
        $body = $template['body'];

        foreach ($vars as $key => $value) {
            $placeholder = '{' . $key . '}';
            $subject = str_replace($placeholder, $value, $subject);
            $body = str_replace($placeholder, $value, $body);
        }

        // Strip CR/LF from subject
        $subject = trim(preg_replace('/[\r\n]+/', ' ', $subject));

        return ['subject' => $subject, 'body' => $body];
    }
}
