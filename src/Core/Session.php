<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Manages PHP sessions for CSRF tokens, flash notifications, saved filters,
 * light/dark theme preference, and a visible session activity log.
 */
final class Session
{
    private const FLASH_KEY = '_flowstate_flashes';
    private const CSRF_KEY = '_flowstate_csrf_token';
    private const THEME_KEY = '_flowstate_theme';
    private const ACTIVITY_KEY = '_flowstate_activity_log';
    private const MAX_ACTIVITY_ENTRIES = 12;

    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        $isHttps = (
            (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443)
            || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https')
        );

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');

        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        session_start();
    }

    public static function setFlash(string $type, string $message): void
    {
        self::start();
        $_SESSION[self::FLASH_KEY][] = [
            'type' => $type,
            'message' => $message,
        ];
    }

    /**
     * @return array<int, array{type: string, message: string}>
     */
    public static function consumeFlashes(): array
    {
        self::start();
        $flashes = $_SESSION[self::FLASH_KEY] ?? [];
        unset($_SESSION[self::FLASH_KEY]);

        return is_array($flashes) ? $flashes : [];
    }

    public static function getCsrfToken(): string
    {
        self::start();
        if (empty($_SESSION[self::CSRF_KEY]) || !is_string($_SESSION[self::CSRF_KEY])) {
            $_SESSION[self::CSRF_KEY] = bin2hex(random_bytes(32));
        }

        return $_SESSION[self::CSRF_KEY];
    }

    public static function verifyCsrfToken(?string $token): bool
    {
        self::start();
        if (!is_string($token) || empty($_SESSION[self::CSRF_KEY])) {
            return false;
        }

        return hash_equals($_SESSION[self::CSRF_KEY], $token);
    }

    public static function getTheme(): string
    {
        self::start();
        $theme = $_SESSION[self::THEME_KEY] ?? 'light';
        return $theme === 'dark' ? 'dark' : 'light';
    }

    public static function setTheme(string $theme): string
    {
        self::start();
        $clean = $theme === 'dark' ? 'dark' : 'light';
        if (self::getTheme() !== $clean) {
            $_SESSION[self::THEME_KEY] = $clean;
            self::logActivity('Theme', 'Switched interface to ' . ucfirst($clean) . ' mode');
        }

        return $clean;
    }

    public static function toggleTheme(): string
    {
        $next = self::getTheme() === 'dark' ? 'light' : 'dark';
        return self::setTheme($next);
    }

    public static function logActivity(string $action, string $detail): void
    {
        self::start();
        $log = $_SESSION[self::ACTIVITY_KEY] ?? [];
        if (!is_array($log)) {
            $log = [];
        }

        array_unshift($log, [
            'time' => date('H:i:s'),
            'action' => $action,
            'detail' => $detail,
        ]);

        $_SESSION[self::ACTIVITY_KEY] = array_slice($log, 0, self::MAX_ACTIVITY_ENTRIES);
    }

    /**
     * @return array<int, array{time: string, action: string, detail: string}>
     */
    public static function getActivityLog(): array
    {
        self::start();
        $log = $_SESSION[self::ACTIVITY_KEY] ?? [];
        return is_array($log) ? $log : [];
    }

    public static function clearActivityLog(): void
    {
        self::start();
        unset($_SESSION[self::ACTIVITY_KEY]);
    }

    public static function set(string $key, mixed $value): void
    {
        self::start();
        $_SESSION[$key] = $value;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        self::start();
        return $_SESSION[$key] ?? $default;
    }

    public static function remove(string $key): void
    {
        self::start();
        unset($_SESSION[$key]);
    }
}
