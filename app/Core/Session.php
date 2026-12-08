<?php

declare(strict_types=1);

namespace App\Core;

use InvalidArgumentException;
use RuntimeException;

final class Session
{
    private const FLASH_KEY = '__flash';

    private function __construct()
    {
    }

    /**
     * Check whether the session is active.
     */
    public static function isStarted(): bool
    {
        return session_status() === PHP_SESSION_ACTIVE;
    }

    /**
     * Ensure the session has been initialized.
     */
    private static function ensureStarted(): void
    {
        if (!self::isStarted()) {
            throw new RuntimeException(
                'Session has not been started.'
            );
        }
    }

    /**
     * Validate a normal session key.
     */
    private static function validateKey(string $key): void
    {
        if ($key === '' || $key === self::FLASH_KEY) {
            throw new InvalidArgumentException(
                'Invalid session key.'
            );
        }
    }

    /**
     * Store a value in the session.
     */
    public static function set(
        string $key,
        mixed $value
    ): void {
        self::ensureStarted();
        self::validateKey($key);

        $_SESSION[$key] = $value;
    }

    /**
     * Retrieve a session value.
     */
    public static function get(
        string $key,
        mixed $default = null
    ): mixed {
        self::ensureStarted();
        self::validateKey($key);

        return array_key_exists($key, $_SESSION)
            ? $_SESSION[$key]
            : $default;
    }

    /**
     * Check whether a session key exists.
     */
    public static function has(string $key): bool
    {
        self::ensureStarted();
        self::validateKey($key);

        return array_key_exists($key, $_SESSION);
    }

    /**
     * Remove a session value.
     */
    public static function remove(string $key): void
    {
        self::ensureStarted();
        self::validateKey($key);

        unset($_SESSION[$key]);
    }

    /**
     * Retrieve and remove a session value.
     */
    public static function pull(
        string $key,
        mixed $default = null
    ): mixed {
        $value = self::get($key, $default);

        self::remove($key);

        return $value;
    }

    /**
     * Store a one-time flash message.
     */
    public static function flash(
        string $key,
        mixed $value
    ): void {
        self::ensureStarted();
        self::validateKey($key);

        $_SESSION[self::FLASH_KEY][$key] = $value;
    }

    /**
     * Check whether a flash message exists.
     */
    public static function hasFlash(string $key): bool
    {
        self::ensureStarted();
        self::validateKey($key);

        return array_key_exists(
            $key,
            $_SESSION[self::FLASH_KEY] ?? []
        );
    }

    /**
     * Retrieve and consume a flash message.
     */
    public static function getFlash(
        string $key,
        mixed $default = null
    ): mixed {
        self::ensureStarted();
        self::validateKey($key);

        if (!self::hasFlash($key)) {
            return $default;
        }

        $value = $_SESSION[self::FLASH_KEY][$key];

        unset($_SESSION[self::FLASH_KEY][$key]);

        if (empty($_SESSION[self::FLASH_KEY])) {
            unset($_SESSION[self::FLASH_KEY]);
        }

        return $value;
    }

    /**
     * Regenerate the session ID.
     */
    public static function regenerate(): void
    {
        self::ensureStarted();

        if (!session_regenerate_id(true)) {
            throw new RuntimeException(
                'Unable to regenerate session ID.'
            );
        }
    }

    /**
     * Remove all session data.
     */
    public static function clear(): void
    {
        self::ensureStarted();

        $_SESSION = [];
    }

    /**
     * Destroy the current session and its cookie.
     */
    public static function destroy(): void
    {
        self::ensureStarted();

        self::clear();

        if ((bool) ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();

            $deleted = setcookie(
                session_name(),
                '',
                [
                    'expires' => time() - 3600,
                    'path' => $params['path'],
                    'domain' => $params['domain'],
                    'secure' => $params['secure'],
                    'httponly' => $params['httponly'],
                    'samesite' => $params['samesite'] ?? 'Lax',
                ]
            );

            if (!$deleted) {
                throw new RuntimeException(
                    'Unable to delete session cookie.'
                );
            }
        }

        if (!session_destroy()) {
            throw new RuntimeException(
                'Unable to destroy session.'
            );
        }
    }
}
