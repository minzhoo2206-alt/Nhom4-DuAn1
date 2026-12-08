<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use InvalidArgumentException;
use PDO;
use PDOException;
use DomainException;

final class User
{
    public const ROLE_ADMIN = 1;

    public const ROLE_CUSTOMER = 2;

    public const STATUS_ACTIVE = 'active';

    public const STATUS_LOCKED = 'locked';

    private PDO $db;

    /**
     * Initialize database connection.
     */
    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getConnection();
    }

    /**
     * Find a user by ID without exposing password hash.
     */
    public function findById(int $id): ?array
    {
        $sql = '
            SELECT
                id,
                role_id,
                name,
                email,
                phone,
                status,
                created_at
            FROM users
            WHERE id = :id
            LIMIT 1
        ';

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            'id' => $id,
        ]);

        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        return $user === false ? null : $user;
    }

    /**
     * Find a user by email without password hash.
     */
    public function findByEmail(string $email): ?array
    {
        $sql = '
            SELECT
                id,
                role_id,
                name,
                email,
                phone,
                status,
                created_at
            FROM users
            WHERE email = :email
            LIMIT 1
        ';

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            'email' => $this->normalizeEmail($email),
        ]);

        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        return $user === false ? null : $user;
    }

    /**
     * Find authentication data by email.
     *
     * This method must only be used for authentication.
     */
    public function findForAuth(string $email): ?array
    {
        $sql = '
            SELECT
                id,
                role_id,
                name,
                email,
                password_hash,
                status
            FROM users
            WHERE email = :email
            LIMIT 1
        ';

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            'email' => $this->normalizeEmail($email),
        ]);

        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        return $user === false ? null : $user;
    }

    /**
     * Check whether an email already exists.
     */
    public function emailExists(string $email): bool
    {
        $sql = '
            SELECT 1
            FROM users
            WHERE email = :email
            LIMIT 1
        ';

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            'email' => $this->normalizeEmail($email),
        ]);

        return $stmt->fetchColumn() !== false;
    }

    /**
     * Create a new customer account.
     */
    public function create(
        string $name,
        string $email,
        string $password,
        ?string $phone = null
    ): int {
        $name = trim($name);

        $email = $this->normalizeEmail($email);

        $phone = $this->normalizePhone($phone);

        if ($name === '') {
            throw new InvalidArgumentException(
                'Name cannot be empty.'
            );
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException(
                'Invalid email address.'
            );
        }

        $passwordHash = $this->hashPassword($password);

        $sql = '
            INSERT INTO users (
                role_id,
                name,
                email,
                password_hash,
                phone,
                status,
                created_at
            ) VALUES (
                :role_id,
                :name,
                :email,
                :password_hash,
                :phone,
                :status,
                NOW()
            )
        ';

        $stmt = $this->db->prepare($sql);

        try {
            $stmt->execute([
                'role_id' => self::ROLE_CUSTOMER,
                'name' => $name,
                'email' => $email,
                'password_hash' => $passwordHash,
                'phone' => $phone,
                'status' => self::STATUS_ACTIVE,
            ]);
        } catch (PDOException $exception) {
            if (
                (int) ($exception->errorInfo[1] ?? 0)
                    === 1062
                && $this->emailExists($email)
            ) {
                throw new DomainException(
                    'Email already exists.'
                );
            }

            throw $exception;
        }

        return (int) $this->db->lastInsertId();
    }

    /**
     * Update basic profile information.
     */
    public function updateProfile(
        int $id,
        string $name,
        ?string $phone = null
    ): bool {
        $name = trim($name);

        if ($name === '') {
            throw new InvalidArgumentException(
                'Name cannot be empty.'
            );
        }

        $sql = '
            UPDATE users
            SET
                name = :name,
                phone = :phone
            WHERE id = :id
        ';

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            'id' => $id,
            'name' => $name,
            'phone' => $this->normalizePhone($phone),
        ]);
    }

    /**
     * Update the password of a user.
     */
    public function updatePassword(
        int $id,
        string $password
    ): bool {
        $sql = '
            UPDATE users
            SET password_hash = :password_hash
            WHERE id = :id
        ';

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            'id' => $id,
            'password_hash' => $this->hashPassword(
                $password
            ),
        ]);
    }

    /**
     * Check whether an account is active.
     */
    public function isActive(int $id): bool
    {
        $sql = '
            SELECT 1
            FROM users
            WHERE id = :id
                AND status = :status
            LIMIT 1
        ';

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            'id' => $id,
            'status' => self::STATUS_ACTIVE,
        ]);

        return $stmt->fetchColumn() !== false;
    }

    /**
     * Update a customer account status.
     *
     * Administrator accounts cannot be modified here.
     */
    public function updateStatus(
        int $id,
        string $status
    ): bool {
        if (!in_array(
            $status,
            [
                self::STATUS_ACTIVE,
                self::STATUS_LOCKED,
            ],
            true
        )) {
            throw new InvalidArgumentException(
                'Invalid account status.'
            );
        }

        $sql = '
            UPDATE users
            SET status = :status
            WHERE id = :id
                AND role_id = :role_id
        ';

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            'id' => $id,
            'status' => $status,
            'role_id' => self::ROLE_CUSTOMER,
        ]);

        return $stmt->rowCount() > 0;
    }

    /**
     * Lock a customer account.
     */
    public function lock(int $id): bool
    {
        return $this->updateStatus(
            $id,
            self::STATUS_LOCKED
        );
    }

    /**
     * Unlock a customer account.
     */
    public function unlock(int $id): bool
    {
        return $this->updateStatus(
            $id,
            self::STATUS_ACTIVE
        );
    }

    /**
     * Get a paginated list of users.
     */
    public function getAll(
        int $limit = 20,
        int $offset = 0
    ): array {
        $limit = max(1, min(100, $limit));

        $offset = max(0, $offset);

        $sql = '
            SELECT
                id,
                role_id,
                name,
                email,
                phone,
                status,
                created_at
            FROM users
            ORDER BY id DESC
            LIMIT :limit OFFSET :offset
        ';

        $stmt = $this->db->prepare($sql);

        $stmt->bindValue(
            ':limit',
            $limit,
            PDO::PARAM_INT
        );

        $stmt->bindValue(
            ':offset',
            $offset,
            PDO::PARAM_INT
        );

        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Count all user accounts.
     */
    public function count(): int
    {
        $sql = 'SELECT COUNT(*) FROM users';

        return (int) $this->db
            ->query($sql)
            ->fetchColumn();
    }

    /**
     * Normalize an email address.
     */
    private function normalizeEmail(
        string $email
    ): string {
        return strtolower(trim($email));
    }

    /**
     * Normalize an optional phone number.
     */
    private function normalizePhone(
        ?string $phone
    ): ?string {
        if ($phone === null) {
            return null;
        }

        $phone = trim($phone);

        return $phone === '' ? null : $phone;
    }

    /**
     * Generate a secure password hash.
     */
    private function hashPassword(
        string $password
    ): string {
        if (
            !mb_check_encoding($password, 'UTF-8')
            || mb_strlen($password, 'UTF-8') < 8
            || strlen($password) > 72
            || trim($password) === ''
            || str_contains($password, "\0")
        ) {
            throw new InvalidArgumentException(
                'Password must contain at least 8 characters '
                . 'and must not exceed 72 bytes.'
            );
        }

        return password_hash(
            $password,
            PASSWORD_BCRYPT
        );
    }
}
