<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use DomainException;
use InvalidArgumentException;
use PDO;
use PDOException;
use RuntimeException;

final class Address
{
    public const MAX_RECIPIENT_LENGTH = 120;

    public const MAX_PHONE_LENGTH = 20;

    public const MAX_ADDRESS_LENGTH = 500;

    public const MAX_SHIPPING_ADDRESS_LENGTH = 700;

    private PDO $pdo;

    /**
     * Khoi tao Model.
     *
     * Cho phep truyen PDO tu ben ngoai
     * de dung chung Database Transaction.
     */
    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::getConnection();
    }

    /**
     * Tim dia chi theo ID.
     *
     * Chi dung noi bo.
     * Controller khach hang phai kiem tra quyen so huu.
     */
    public function findById(int $id): ?array
    {
        $this->validateId($id);

        $sql = '
            SELECT
                id,
                user_id,
                recipient,
                phone,
                address,
                created_at
            FROM addresses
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
     * Lay danh sach dia chi cua mot khach hang.
     */
    public function findByUserId(int $userId): array
    {
        $this->validateId($userId);

        $sql = '
            SELECT
                id,
                user_id,
                recipient,
                phone,
                address,
                created_at
            FROM addresses
            WHERE user_id = :user_id
            ORDER BY id DESC
        ';

        $statement = $this->pdo->prepare($sql);

        $statement->bindValue(
            ':user_id',
            $userId,
            PDO::PARAM_INT
        );

        $statement->execute();

        $rows = $statement->fetchAll(
            PDO::FETCH_ASSOC
        );

        return array_map(
            fn (array $row): array => $this->hydrate($row),
            $rows
        );
    }

    /**
     * Tim dia chi thuoc ve mot khach hang.
     *
     * Tra ve null neu dia chi khong ton tai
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
                recipient,
                phone,
                address,
                created_at
            FROM addresses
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
     * Lay dia chi duoc them gan nhat.
     *
     * Khong phai dia chi mac dinh.
     */
    public function findLatestByUserId(
        int $userId
    ): ?array {
        $this->validateId($userId);

        $sql = '
            SELECT
                id,
                user_id,
                recipient,
                phone,
                address,
                created_at
            FROM addresses
            WHERE user_id = :user_id
            ORDER BY id DESC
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
     * Kiem tra quyen so huu dia chi.
     */
    public function belongsToUser(
        int $id,
        int $userId
    ): bool {
        $this->validateId($id);

        $this->validateId($userId);

        $sql = '
            SELECT 1
            FROM addresses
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

        return $statement->fetchColumn() !== false;
    }

    /**
     * Them dia chi giao hang.
     *
     * Tra ve ID cua dia chi vua tao.
     */
    public function create(
        int $userId,
        string $recipient,
        string $phone,
        string $address
    ): int {
        $this->validateId($userId);

        $recipient = $this->normalizeRecipient(
            $recipient
        );

        $phone = $this->normalizePhone($phone);

        $address = $this->normalizeAddress(
            $address
        );

        if (!$this->userExists($userId)) {
            throw new DomainException(
                'Nguoi dung khong ton tai.'
            );
        }

        $sql = '
            INSERT INTO addresses (
                user_id,
                recipient,
                phone,
                address
            ) VALUES (
                :user_id,
                :recipient,
                :phone,
                :address
            )
        ';

        try {
            $statement = $this->pdo->prepare($sql);

            $statement->bindValue(
                ':user_id',
                $userId,
                PDO::PARAM_INT
            );

            $statement->bindValue(
                ':recipient',
                $recipient,
                PDO::PARAM_STR
            );

            $statement->bindValue(
                ':phone',
                $phone,
                PDO::PARAM_STR
            );

            $statement->bindValue(
                ':address',
                $address,
                PDO::PARAM_STR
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
                'Cannot determine address ID.'
            );
        }

        return $id;
    }

    /**
     * Cap nhat dia chi cua khach hang.
     *
     * Khong cho phep thay doi user_id.
     */
    public function update(
        int $id,
        int $userId,
        string $recipient,
        string $phone,
        string $address
    ): bool {
        $this->validateId($id);

        $this->validateId($userId);

        $recipient = $this->normalizeRecipient(
            $recipient
        );

        $phone = $this->normalizePhone($phone);

        $address = $this->normalizeAddress(
            $address
        );

        $sql = '
            UPDATE addresses
            SET
                recipient = :recipient,
                phone = :phone,
                address = :address
            WHERE id = :id
              AND user_id = :user_id
        ';

        $statement = $this->pdo->prepare($sql);

        $statement->bindValue(
            ':recipient',
            $recipient,
            PDO::PARAM_STR
        );

        $statement->bindValue(
            ':phone',
            $phone,
            PDO::PARAM_STR
        );

        $statement->bindValue(
            ':address',
            $address,
            PDO::PARAM_STR
        );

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

        if ($statement->rowCount() > 0) {
            return true;
        }

        // UPDATE khong doi du lieu van duoc xem
        // la thanh cong neu dia chi thuoc ve user.
        return $this->belongsToUser(
            $id,
            $userId
        );
    }

    /**
     * Xoa dia chi thuoc ve khach hang.
     */
    public function delete(
        int $id,
        int $userId
    ): bool {
        $this->validateId($id);

        $this->validateId($userId);

        $sql = '
            DELETE FROM addresses
            WHERE id = :id
              AND user_id = :user_id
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

        return $statement->rowCount() === 1;
    }

    /**
     * Dem so dia chi cua khach hang.
     */
    public function countByUserId(
        int $userId
    ): int {
        $this->validateId($userId);

        $sql = '
            SELECT COUNT(*)
            FROM addresses
            WHERE user_id = :user_id
        ';

        $statement = $this->pdo->prepare($sql);

        $statement->bindValue(
            ':user_id',
            $userId,
            PDO::PARAM_INT
        );

        $statement->execute();

        return (int) $statement->fetchColumn();
    }

    /**
     * Tao snapshot dia chi giao hang.
     *
     * Dung de luu vao orders.shipping_address.
     * Khong phu thuoc vao dia chi sau khi dat hang.
     */
    public function buildShippingAddress(
        int $id,
        int $userId
    ): ?string {
        $row = $this->findOwnedById(
            $id,
            $userId
        );

        if ($row === null) {
            return null;
        }

        $snapshot = sprintf(
            '%s | %s | %s',
            $row['recipient'],
            $row['phone'],
            $row['address']
        );

        if (
            !mb_check_encoding($snapshot, 'UTF-8')
            || mb_strlen($snapshot, 'UTF-8')
                > self::MAX_SHIPPING_ADDRESS_LENGTH
        ) {
            throw new DomainException(
                'Dia chi giao hang khong hop le.'
            );
        }

        return $snapshot;
    }

    /**
     * Kiem tra nguoi dung ton tai.
     */
    private function userExists(
        int $userId
    ): bool {
        $sql = '
            SELECT 1
            FROM users
            WHERE id = :id
            LIMIT 1
        ';

        $statement = $this->pdo->prepare($sql);

        $statement->bindValue(
            ':id',
            $userId,
            PDO::PARAM_INT
        );

        $statement->execute();

        return $statement->fetchColumn() !== false;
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
     * Chuan hoa ten nguoi nhan.
     */
    private function normalizeRecipient(
        string $recipient
    ): string {
        return $this->normalizeText(
            $recipient,
            self::MAX_RECIPIENT_LENGTH,
            'Ten nguoi nhan'
        );
    }

    /**
     * Chuan hoa so dien thoai Viet Nam.
     *
     * Chap nhan 0xxxxxxxxx hoac +84xxxxxxxxx.
     * Luu ve dinh dang bat dau bang 0.
     */
    private function normalizePhone(
        string $phone
    ): string {
        if (
            !mb_check_encoding($phone, 'UTF-8')
            || preg_match('/[\x00-\x1F\x7F]/', $phone)
        ) {
            throw new InvalidArgumentException(
                'So dien thoai khong hop le.'
            );
        }

        $phone = trim($phone);

        if (
            $phone === ''
            || strlen($phone) > self::MAX_PHONE_LENGTH
        ) {
            throw new InvalidArgumentException(
                'So dien thoai khong hop le.'
            );
        }

        if (
            !preg_match(
                '/\A(?:0|\+84)[35789][0-9]{8}\z/',
                $phone
            )
        ) {
            throw new InvalidArgumentException(
                'So dien thoai Viet Nam khong hop le.'
            );
        }

        if (str_starts_with($phone, '+84')) {
            $phone = '0' . substr($phone, 3);
        }

        return $phone;
    }

    /**
     * Chuan hoa dia chi giao hang.
     */
    private function normalizeAddress(
        string $address
    ): string {
        return $this->normalizeText(
            $address,
            self::MAX_ADDRESS_LENGTH,
            'Dia chi giao hang'
        );
    }

    /**
     * Kiem tra chuoi UTF-8 va do dai.
     */
    private function normalizeText(
        string $value,
        int $maxLength,
        string $field
    ): string {
        if (!mb_check_encoding($value, 'UTF-8')) {
            throw new InvalidArgumentException(
                $field . ' khong dung dinh dang UTF-8.'
            );
        }

        if (preg_match('/[\x00-\x1F\x7F]/', $value)) {
            throw new InvalidArgumentException(
                $field . ' chua ky tu khong hop le.'
            );
        }

        $value = trim($value);

        if (
            $value === ''
            || preg_match('/\A[\s\p{Z}]+\z/u', $value)
        ) {
            throw new InvalidArgumentException(
                $field . ' khong duoc de trong.'
            );
        }

        if (
            mb_strlen($value, 'UTF-8') > $maxLength
        ) {
            throw new InvalidArgumentException(
                $field
                . ' khong duoc vuot qua '
                . $maxLength
                . ' ky tu.'
            );
        }

        return $value;
    }

    /**
     * Chuan hoa kieu du lieu tra ve tu PDO.
     */
    private function hydrate(array $row): array
    {
        return [
            'id' => (int) $row['id'],
            'user_id' => (int) $row['user_id'],
            'recipient' => (string) $row['recipient'],
            'phone' => (string) $row['phone'],
            'address' => (string) $row['address'],
            'created_at' => (string) $row['created_at'],
        ];
    }
}
