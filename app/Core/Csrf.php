<?php

declare(strict_types=1);

namespace App\Core;

final class Csrf
{
    private const SESSION_KEY = '_csrf_token';

    private const FIELD_NAME = '_token';

    private const TOKEN_BYTES = 32;

    private function __construct()
    {
    }

    /**
     * Generate and store a new CSRF token.
     */
    private static function generate(): string
    {
        $token = bin2hex(
            random_bytes(self::TOKEN_BYTES)
        );

        Session::set(self::SESSION_KEY, $token);

        return $token;
    }

    /**
     * Get the current token or generate a new one.
     */
    public static function token(): string
    {
        $token = Session::get(self::SESSION_KEY);

        if (
            !is_string($token)
            || strlen($token) !== self::TOKEN_BYTES * 2
            || !ctype_xdigit($token)
        ) {
            return self::generate();
        }

        return $token;
    }

    /**
     * Get the CSRF form field name.
     */
    public static function fieldName(): string
    {
        return self::FIELD_NAME;
    }

    /**
     * Generate a hidden HTML input field.
     */
    public static function field(): string
    {
        return sprintf(
            '<input type="hidden" name="%s" value="%s">',
            self::FIELD_NAME,
            View::escape(self::token())
        );
    }

    /**
     * Verify a submitted CSRF token.
     */
    public static function verify(mixed $token): bool
    {
        if (
            !is_string($token)
            || strlen($token) !== self::TOKEN_BYTES * 2
            || !ctype_xdigit($token)
        ) {
            return false;
        }

        $storedToken = Session::get(self::SESSION_KEY);

        if (
            !is_string($storedToken)
            || strlen($storedToken) !== self::TOKEN_BYTES * 2
            || !ctype_xdigit($storedToken)
        ) {
            return false;
        }

        return hash_equals($storedToken, $token);
    }

    /**
     * Validate a token from a POST form or HTTP header.
     */
    public static function validateRequest(): bool
    {
        $token = $_POST[self::FIELD_NAME]
            ?? $_SERVER['HTTP_X_CSRF_TOKEN']
            ?? null;

        return self::verify($token);
    }

    /**
     * Reject a request with an invalid CSRF token.
     */
    public static function protect(): void
    {
        if (self::validateRequest()) {
            return;
        }

        http_response_code(403);

        header('Content-Type: text/plain; charset=utf-8');

        exit('403 - Invalid CSRF token.');
    }

    /**
     * Replace the current CSRF token.
     */
    public static function regenerate(): string
    {
        return self::generate();
    }

    /**
     * Remove the current CSRF token.
     */
    public static function remove(): void
    {
        Session::remove(self::SESSION_KEY);
    }
}
