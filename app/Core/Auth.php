<?php

declare(strict_types=1);

namespace App\Core;

use App\Models\User;
use DomainException;
use RuntimeException;

final class Auth
{
    private const SESSION_KEY = 'auth_user_id';

    /**
     * Dummy bcrypt hash used when an account does not exist.
     */
    private const DUMMY_HASH =
        '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';

    private function __construct()
    {
    }

    /**
     * Attempt to authenticate a user.
     */
    public static function attempt(
        string $email,
        string $password
    ): bool {
        $email = strtolower(trim($email));

        if (
            strlen($email) > 190
            || filter_var(
                $email,
                FILTER_VALIDATE_EMAIL
            ) === false
            || $password === ''
            || strlen($password) > 72
            || str_contains($password, "\0")
        ) {
            return false;
        }

        $userModel = new User();

        $user = $userModel->findForAuth($email);

        $hash = $user['password_hash']
            ?? self::DUMMY_HASH;

        $passwordValid = password_verify(
            $password,
            $hash
        );

        if (
            $user === null
            || !$passwordValid
            || !self::isAllowedUser($user)
        ) {
            return false;
        }

        try {
            self::login((int) $user['id']);
        } catch (DomainException $exception) {
            return false;
        }

        return true;
    }

    /**
     * Establish a session for a trusted, verified user.
     *
     * Never call this directly with an ID from a request.
     */
    public static function login(int $userId): void
    {
        $userModel = new User();

        $user = $userModel->findById($userId);

        if (
            $user === null
            || !self::isAllowedUser($user)
        ) {
            throw new DomainException(
                'Account is not available.'
            );
        }

        Session::remove(self::SESSION_KEY);

        Session::regenerate();

        Csrf::regenerate();

        Session::set(
            self::SESSION_KEY,
            (int) $user['id']
        );
    }

    /**
     * Get the currently authenticated user.
     */
    public static function user(): ?array
    {
        $userId = Session::get(self::SESSION_KEY);

        if ($userId === null) {
            return null;
        }

        if (!is_int($userId) || $userId <= 0) {
            self::logout();

            return null;
        }

        $userModel = new User();

        $user = $userModel->findById($userId);

        if (
            $user === null
            || !self::isAllowedUser($user)
        ) {
            self::logout();

            return null;
        }

        return $user;
    }

    /**
     * Get the authenticated user's ID.
     */
    public static function id(): ?int
    {
        $user = self::user();

        return $user === null
            ? null
            : (int) $user['id'];
    }

    /**
     * Check whether a user is authenticated.
     */
    public static function check(): bool
    {
        return self::user() !== null;
    }

    /**
     * Check whether the current visitor is a guest.
     */
    public static function guest(): bool
    {
        return !self::check();
    }

    /**
     * Check whether the user has a specific role.
     */
    public static function hasRole(int $roleId): bool
    {
        $user = self::user();

        return $user !== null
            && (int) $user['role_id'] === $roleId;
    }

    /**
     * Check administrator permission.
     */
    public static function isAdmin(): bool
    {
        return self::hasRole(User::ROLE_ADMIN);
    }

    /**
     * Check customer permission.
     */
    public static function isCustomer(): bool
    {
        return self::hasRole(User::ROLE_CUSTOMER);
    }

    /**
     * Log out and invalidate authentication data.
     */
    public static function logout(): void
    {
        Session::clear();

        Session::regenerate();

        Csrf::regenerate();
    }

    /**
     * Require an authenticated user.
     */
    public static function requireLogin(): void
    {
        if (self::check()) {
            return;
        }

        Session::flash(
            'error',
            'Vui lòng đăng nhập để tiếp tục.'
        );

        self::redirect('/login');
    }

    /**
     * Require administrator permission.
     */
    public static function requireAdmin(): void
    {
        self::requireRole(User::ROLE_ADMIN);
    }

    /**
     * Require customer permission.
     */
    public static function requireCustomer(): void
    {
        self::requireRole(User::ROLE_CUSTOMER);
    }

    /**
     * Require a specific user role.
     */
    public static function requireRole(int $roleId): void
    {
        $user = self::user();

        if ($user === null) {
            Session::flash(
                'error',
                'Vui lòng đăng nhập để tiếp tục.'
            );

            self::redirect('/login');
        }

        if ((int) $user['role_id'] !== $roleId) {
            self::forbidden();
        }
    }

    /**
     * Restrict a page to unauthenticated visitors.
     */
    public static function requireGuest(): void
    {
        $user = self::user();

        if ($user === null) {
            return;
        }

        if ((int) $user['role_id'] === User::ROLE_ADMIN) {
            self::redirect('/admin');
        }

        self::redirect('/');
    }

    /**
     * Check account status and supported roles.
     */
    private static function isAllowedUser(
        array $user
    ): bool {
        return ($user['status'] ?? null)
                === User::STATUS_ACTIVE
            && in_array(
                (int) ($user['role_id'] ?? 0),
                [
                    User::ROLE_ADMIN,
                    User::ROLE_CUSTOMER,
                ],
                true
            );
    }

    /**
     * Redirect to an internal application URL.
     */
    private static function redirect(
        string $url
    ): never {
        if (headers_sent()) {
            throw new RuntimeException(
                'Cannot redirect after output has been sent.'
            );
        }

        header('Location: ' . $url, true, 302);

        exit;
    }

    /**
     * Reject an unauthorized request.
     */
    private static function forbidden(): never
    {
        http_response_code(403);

        header(
            'Content-Type: text/plain; charset=utf-8'
        );

        exit('403 - Forbidden');
    }
}
