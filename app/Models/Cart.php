<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use DomainException;
use InvalidArgumentException;
use PDO;
use PDOException;
use RuntimeException;

final class Cart
{
    private PDO $pdo;

    /**
     * Khoi tao Model.
     *
     * Cho phep dung chung PDO voi cac Model
     * va Service khac trong Transaction.
     */
    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::getConnection();
    }

    /**
     * Tim gio hang theo ID.
     *
     * Chi dung noi bo.
     * Khong dung truc tiep de cap quyen khach hang.
     */
    public function findById(int $id): ?array
    {
        $this->validateId($id);

        $sql = '
            SELECT
                id,
                user_id,
                created_at
            FROM carts
            WHERE id = :id
            LIMIT 1
        ';

        $statement = $this->pdo->prepare($sql);

        $statement->bindValue(
            ':id',
            $id,
            PDO::PARAM_INT
        );

        $statement->execute();

        $row = $statement->fetch(PDO::FETCH_ASSOC);

        return $row === false
            ? null
            : $this->hydrate($row);
    }

    /**
     * Tim gio hang theo ID khach hang.
     *
     * Moi khach hang chi co toi da mot gio hang.
     */
    public function findByUserId(int $userId): ?array
    {
        $this->validateId($userId);

        $sql = '
            SELECT
                id,
                user_id,
                created_at
            FROM carts
            WHERE user_id = :user_id
            LIMIT 1
        ';

        $statement = $this->pdo->prepare($sql);

        $statement->bindValue(
            ':user_id',
            $userId,
            PDO::PARAM_INT
        );

        $statement->execute();

        $row = $statement->fetch(PDO::FETCH_ASSOC);

        return $row === false
            ? null
            : $this->hydrate($row);
    }

    /**
     * Tim gio hang thuoc ve khach hang.
     *
     * Tra ve null neu khong ton tai
     * hoac khong thuoc quyen so huu.
     */
    public function findOwnedById(
        int $id,
        int $userId
    ): ?array {
        $this->validateId($id);

        $this->validateId($userId);

        $sql = '
            SELECT
                id,
                user_id,
                created_at
            FROM carts
            WHERE id = :id
              AND user_id = :user_id
            LIMIT 1
        ';

        $statement = $this->pdo->prepare($sql);

        $statement->bindValue(
            ':id',
            $id,
            PDO::PARAM_INT
        );

        $statement->bindValue(
            ':user_id',
            $userId,
            PDO::PARAM_INT
        );

        $statement->execute();

        $row = $statement->fetch(PDO::FETCH_ASSOC);

        return $row === false
            ? null
            : $this->hydrate($row);
    }

    /**
     * Kiem tra quyen so huu gio hang.
     */
    public function belongsToUser(
        int $id,
        int $userId
    ): bool {
        return $this->findOwnedById(
            $id,
            $userId
        ) !== null;
    }

    /**
     * Kiem tra khach hang da co gio hang hay chua.
     */
    public function existsForUser(int $userId): bool
    {
        return $this->findByUserId(
            $userId
        ) !== null;
    }

    /**
     * Tao gio hang moi.
     *
     * Nem DomainException neu khach hang
     * da co gio hang hoac khong ton tai.
     */
    public function create(int $userId): int
    {
        $this->validateId($userId);

        $sql = '
            INSERT INTO carts (
                user_id
            ) VALUES (
                :user_id
            )
        ';

        try {
            $statement = $this->pdo->prepare($sql);

            $statement->bindValue(
                ':user_id',
                $userId,
                PDO::PARAM_INT
            );

            $statement->execute();
        } catch (PDOException $exception) {
            $errorCode = (int) (
                $exception->errorInfo[1] ?? 0
            );

            if ($errorCode === 1062) {
                throw new DomainException(
                    'Nguoi dung da co gio hang.',
                    0,
                    $exception
                );
            }

            if ($errorCode === 1452) {
                throw new DomainException(
                    'Nguoi dung khong ton tai.',
                    0,
                    $exception
                );
            }

            throw $exception;
        }

        $id = (int) $this->pdo->lastInsertId();

        if ($id <= 0) {
            throw new RuntimeException(
                'Cannot determine cart ID.'
            );
        }

        return $id;
    }

    /**
     * Lay gio hang hien tai hoac tao gio hang moi.
     *
     * Su dung UNIQUE KEY user_id de ngan
     * tao trung gio hang khi co nhieu request.
     *
     * Tra ve day du thong tin gio hang.
     */
    public function getOrCreate(int $userId): array
    {
        $this->validateId($userId);

        $sql = '
            INSERT INTO carts (
                user_id
            ) VALUES (
                :user_id
            )
            ON DUPLICATE KEY UPDATE
                id = LAST_INSERT_ID(id)
        ';

        try {
            $statement = $this->pdo->prepare($sql);

            $statement->bindValue(
                ':user_id',
                $userId,
                PDO::PARAM_INT
            );

            $statement->execute();
        } catch (PDOException $exception) {
            $errorCode = (int) (
                $exception->errorInfo[1] ?? 0
            );

            if ($errorCode === 1452) {
                throw new DomainException(
                    'Nguoi dung khong ton tai.',
                    0,
                    $exception
                );
            }

            throw $exception;
        }

        $id = (int) $this->pdo->lastInsertId();

        if ($id <= 0) {
            throw new RuntimeException(
                'Cannot determine cart ID.'
            );
        }

        /*
         * Neu dang o trong Transaction,
         * dung locking read de lay du lieu hien tai.
         */
        $cart = $this->pdo->inTransaction()
            ? $this->lockForUpdate($id)
            : $this->findById($id);

        if (
            $cart === null
            || $cart['user_id'] !== $userId
        ) {
            throw new RuntimeException(
                'Cannot retrieve the user cart.'
            );
        }

        return $cart;
    }

    /**
     * Khoa gio hang theo ID.
     *
     * Bat buoc phai co Transaction.
     *
     * Dung trong CartService va CheckoutService
     * de dong bo cac thao tac ghi gio hang.
     */
    public function lockForUpdate(int $id): ?array
    {
        $this->validateId($id);

        $this->requireTransaction();

        $sql = '
            SELECT
                id,
                user_id,
                created_at
            FROM carts
            WHERE id = :id
            LIMIT 1
            FOR UPDATE
        ';

        $statement = $this->pdo->prepare($sql);

        $statement->bindValue(
            ':id',
            $id,
            PDO::PARAM_INT
        );

        $statement->execute();

        $row = $statement->fetch(PDO::FETCH_ASSOC);

        return $row === false
            ? null
            : $this->hydrate($row);
    }

    /**
     * Khoa gio hang theo ID khach hang.
     *
     * Tra ve null neu khach hang chua co gio hang.
     */
    public function lockByUserIdForUpdate(
        int $userId
    ): ?array {
        $this->validateId($userId);

        $this->requireTransaction();

        $sql = '
            SELECT
                id,
                user_id,
                created_at
            FROM carts
            WHERE user_id = :user_id
            LIMIT 1
            FOR UPDATE
        ';

        $statement = $this->pdo->prepare($sql);

        $statement->bindValue(
            ':user_id',
            $userId,
            PDO::PARAM_INT
        );

        $statement->execute();

        $row = $statement->fetch(PDO::FETCH_ASSOC);

        return $row === false
            ? null
            : $this->hydrate($row);
    }

    /**
     * Dem tong so gio hang trong he thong.
     *
     * Khong phai so gio hang dang co san pham.
     */
    public function count(): int
    {
        $sql = '
            SELECT COUNT(*)
            FROM carts
        ';

        return (int) $this->pdo
            ->query($sql)
            ->fetchColumn();
    }

    /**
     * Kiem tra ID hop le.
     */
    private function validateId(int $id): void
    {
        if ($id <= 0) {
            throw new InvalidArgumentException(
                'ID phai la so nguyen duong.'
            );
        }
    }

    /**
     * Bat buoc phai co Transaction
     * truoc khi su dung SELECT FOR UPDATE.
     */
    private function requireTransaction(): void
    {
        if (!$this->pdo->inTransaction()) {
            throw new RuntimeException(
                'An active database transaction is required.'
            );
        }
    }

    /**
     * Chuan hoa kieu du lieu tu PDO.
     */
    private function hydrate(array $row): array
    {
        return [
            'id' => (int) $row['id'],
            'user_id' => (int) $row['user_id'],
            'created_at' => (string) $row['created_at'],
        ];
    }
}
