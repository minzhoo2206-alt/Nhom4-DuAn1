<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use DateTimeImmutable;
use DateTimeZone;
use DomainException;
use InvalidArgumentException;
use PDO;
use PDOException;
use PDOStatement;
use RuntimeException;

final class Coupon
{
    public const STATUS_ACTIVE = 1;

    public const STATUS_INACTIVE = 0;

    public const MAX_DISCOUNT = 99999999999999;

    public const MAX_LIMIT_COUNT = 4294967295;

    public const MAX_CODE_LENGTH = 50;

    private PDO $pdo;

    private DateTimeZone $timezone;

    /**
     * Khoi tao Model.
     *
     * Su dung chung PDO voi cac Service
     * va Model khac trong Transaction.
     */
    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::getConnection();

        $this->timezone = new DateTimeZone(
            $_ENV['APP_TIMEZONE'] ?? 'Asia/Ho_Chi_Minh'
        );
    }

    /**
     * Cau truy van co so.
     *
     * Dem luot su dung tu coupon_usages.
     */
    private function baseSelect(): string
    {
        return '
            SELECT
                c.id,
                c.code,
                c.discount,
                c.expires_at,
                c.limit_count,
                c.active,
                c.created_at,

                (
                    SELECT COUNT(*)
                    FROM coupon_usages AS cu
                    WHERE cu.coupon_id = c.id
                ) AS used_count

            FROM coupons AS c
        ';
    }

    /**
     * Lay tat ca ma giam gia.
     */
    public function getAll(): array
    {
        $sql = $this->baseSelect() . '
            ORDER BY c.id DESC
        ';

        return $this->fetchMany($sql);
    }

    /**
     * Lay danh sach ma giam gia co phan trang.
     */
    public function getPaginated(
        int $limit = 20,
        int $offset = 0
    ): array {
        $limit = max(1, min(100, $limit));

        $offset = max(0, $offset);

        $sql = $this->baseSelect() . '
            ORDER BY c.id DESC
            LIMIT :limit OFFSET :offset
        ';

        return $this->fetchMany(
            $sql,
            [
                'limit' => $limit,
                'offset' => $offset,
            ]
        );
    }

    /**
     * Tim ma giam gia theo ID.
     */
    public function findById(int $id): ?array
    {
        $this->validateId($id);

        $sql = $this->baseSelect() . '
            WHERE c.id = :id
            LIMIT 1
        ';

        return $this->fetchOne(
            $sql,
            ['id' => $id]
        );
    }

    /**
     * Tim ma giam gia theo code.
     */
    public function findByCode(string $code): ?array
    {
        $code = self::normalizeCode($code);

        $sql = $this->baseSelect() . '
            WHERE c.code = :code
            LIMIT 1
        ';

        return $this->fetchOne(
            $sql,
            ['code' => $code]
        );
    }

    /**
     * Kiem tra ma da ton tai hay chua.
     *
     * excludeId dung khi cap nhat.
     */
    public function codeExists(
        string $code,
        ?int $excludeId = null
    ): bool {
        $code = self::normalizeCode($code);

        $sql = '
            SELECT 1
            FROM coupons
            WHERE code = :code
        ';

        $params = [
            'code' => $code,
        ];

        if ($excludeId !== null) {
            $this->validateId($excludeId);

            $sql .= ' AND id <> :exclude_id';

            $params['exclude_id'] = $excludeId;
        }

        $sql .= ' LIMIT 1';

        return $this->execute(
            $sql,
            $params
        )->fetchColumn() !== false;
    }

    /**
     * Tao ma giam gia.
     *
     * Mac dinh tao o trang thai inactive.
     */
    public function create(
        string $code,
        int $discount,
        string $expiresAt,
        int $limitCount,
        int $active = self::STATUS_INACTIVE
    ): int {
        $code = self::normalizeCode($code);

        $this->validateDiscount($discount);

        $this->validateLimitCount($limitCount);

        $this->validateStatus($active);

        $expiresAt = $this->normalizeExpiresAt(
            $expiresAt
        );

        $sql = '
            INSERT INTO coupons (
                code,
                discount,
                expires_at,
                limit_count,
                active
            ) VALUES (
                :code,
                :discount,
                :expires_at,
                :limit_count,
                :active
            )
        ';

        try {
            $this->execute(
                $sql,
                [
                    'code' => $code,
                    'discount' => $discount,
                    'expires_at' => $expiresAt,
                    'limit_count' => $limitCount,
                    'active' => $active,
                ]
            );
        } catch (PDOException $exception) {
            $this->handleWriteException($exception);
        }

        $id = (int) $this->pdo->lastInsertId();

        if ($id <= 0) {
            throw new RuntimeException(
                'Cannot determine coupon ID.'
            );
        }

        return $id;
    }

    /**
     * Cap nhat thong tin ma giam gia.
     *
     * Neu active = null thi giu nguyen
     * trang thai hien tai.
     */
    public function update(
        int $id,
        string $code,
        int $discount,
        string $expiresAt,
        int $limitCount,
        ?int $active = null
    ): bool {
        $this->validateId($id);

        $code = self::normalizeCode($code);

        $this->validateDiscount($discount);

        $this->validateLimitCount($limitCount);

        $expiresAt = $this->normalizeExpiresAt(
            $expiresAt
        );

        $sql = '
            UPDATE coupons
            SET
                code = :code,
                discount = :discount,
                expires_at = :expires_at,
                limit_count = :limit_count
        ';

        $params = [
            'id' => $id,
            'code' => $code,
            'discount' => $discount,
            'expires_at' => $expiresAt,
            'limit_count' => $limitCount,
        ];

        if ($active !== null) {
            $this->validateStatus($active);

            $sql .= ', active = :active';

            $params['active'] = $active;
        }

        $sql .= ' WHERE id = :id';

        try {
            $statement = $this->execute(
                $sql,
                $params
            );
        } catch (PDOException $exception) {
            $this->handleWriteException($exception);
        }

        return $statement->rowCount() > 0
            || $this->findById($id) !== null;
    }

    /**
     * Cap nhat trang thai.
     */
    public function updateStatus(
        int $id,
        int $active
    ): bool {
        $this->validateId($id);

        $this->validateStatus($active);

        $sql = '
            UPDATE coupons
            SET active = :active
            WHERE id = :id
        ';

        $statement = $this->execute(
            $sql,
            [
                'id' => $id,
                'active' => $active,
            ]
        );

        return $statement->rowCount() > 0
            || $this->findById($id) !== null;
    }

    /**
     * Kich hoat ma.
     */
    public function activate(int $id): bool
    {
        return $this->updateStatus(
            $id,
            self::STATUS_ACTIVE
        );
    }

    /**
     * Vo hieu hoa ma.
     */
    public function deactivate(int $id): bool
    {
        return $this->updateStatus(
            $id,
            self::STATUS_INACTIVE
        );
    }

    /**
     * Dem so luong ma giam gia.
     *
     * Co the loc theo trang thai active.
     */
    public function count(
        ?int $active = null
    ): int {
        $sql = '
            SELECT COUNT(*)
            FROM coupons
        ';

        $params = [];

        if ($active !== null) {
            $this->validateStatus($active);

            $sql .= ' WHERE active = :active';

            $params['active'] = $active;
        }

        return (int) $this->execute(
            $sql,
            $params
        )->fetchColumn();
    }

    /**
     * Dem tong luot da su dung.
     *
     * Day la du lieu doc thong thuong,
     * khong dung de dam bao quota khi Checkout.
     */
    public function getUsedCount(
        int $couponId
    ): int {
        $this->validateId($couponId);

        $sql = '
            SELECT COUNT(*)
            FROM coupon_usages
            WHERE coupon_id = :coupon_id
        ';

        return (int) $this->execute(
            $sql,
            ['coupon_id' => $couponId]
        )->fetchColumn();
    }

    /**
     * Lay so luot con lai.
     */
    public function getRemainingCount(
        int $couponId
    ): int {
        $coupon = $this->findById($couponId);

        if ($coupon === null) {
            throw new DomainException(
                'Ma giam gia khong ton tai.'
            );
        }

        return $coupon['remaining_count'];
    }

    /**
     * Kiem tra ma khi hien thi gio hang.
     *
     * Khong ghi nhan luot su dung.
     * Khong giu cho su dung ma.
     */
    public function validateForCart(
        string $code,
        int $subtotal
    ): array {
        $this->validateSubtotal($subtotal);

        $coupon = $this->findByCode($code);

        return $this->buildValidationResult(
            $coupon,
            $subtotal
        );
    }

    /**
     * Khoa coupon theo ID.
     *
     * Bat buoc co Transaction.
     */
    public function lockForUpdate(
        int $id
    ): ?array {
        $this->validateId($id);

        $this->requireTransaction();

        $sql = '
            SELECT
                id,
                code,
                discount,
                expires_at,
                limit_count,
                active,
                created_at
            FROM coupons
            WHERE id = :id
            LIMIT 1
            FOR UPDATE
        ';

        return $this->fetchLockedCoupon(
            $sql,
            ['id' => $id]
        );
    }

    /**
     * Khoa coupon theo code.
     */
    public function lockByCodeForUpdate(
        string $code
    ): ?array {
        $code = self::normalizeCode($code);

        $this->requireTransaction();

        $sql = '
            SELECT
                id,
                code,
                discount,
                expires_at,
                limit_count,
                active,
                created_at
            FROM coupons
            WHERE code = :code
            LIMIT 1
            FOR UPDATE
        ';

        return $this->fetchLockedCoupon(
            $sql,
            ['code' => $code]
        );
    }

    /**
     * Kiem tra ma trong Checkout Transaction.
     *
     * Khoa coupon va doc luot su dung hien tai.
     *
     * Service phai giu khoa den khi ghi
     * coupon_usages va commit.
     */
    public function validateForCheckout(
        string $code,
        int $subtotal
    ): array {
        $this->validateSubtotal($subtotal);

        $this->requireTransaction();

        $coupon = $this->lockByCodeForUpdate(
            $code
        );

        return $this->buildValidationResult(
            $coupon,
            $subtotal
        );
    }

    /**
     * Chuan hoa code.
     *
     * Chi cho phep chu cai ASCII, chu so,
     * dau gach ngang va gach duoi.
     */
    public static function normalizeCode(
        string $code
    ): string {
        $code = strtoupper(trim($code));

        if (
            $code === ''
            || strlen($code) > self::MAX_CODE_LENGTH
            || !preg_match(
                '/\A[A-Z0-9]+(?:[-_][A-Z0-9]+)*\z/',
                $code
            )
        ) {
            throw new InvalidArgumentException(
                'Ma giam gia khong hop le.'
            );
        }

        return $code;
    }

    /**
     * Doc coupon da khoa va dem luot su dung
     * bang locking read.
     */
    private function fetchLockedCoupon(
        string $sql,
        array $params
    ): ?array {
        $this->requireTransaction();

        $row = $this->execute(
            $sql,
            $params
        )->fetch(PDO::FETCH_ASSOC);

        if ($row === false) {
            return null;
        }

        $row['used_count'] = $this
            ->getUsedCountForUpdate(
                (int) $row['id']
            );

        return $this->hydrate($row);
    }

    /**
     * Dem luot su dung bang current read.
     *
     * Khoa cac dong coupon_usages lien quan.
     * Coupon cha phai duoc khoa truoc.
     */
    private function getUsedCountForUpdate(
        int $couponId
    ): int {
        $this->requireTransaction();

        $sql = '
            SELECT id
            FROM coupon_usages
            WHERE coupon_id = :coupon_id
            ORDER BY id ASC
            FOR UPDATE
        ';

        $statement = $this->execute(
            $sql,
            ['coupon_id' => $couponId]
        );

        $count = 0;

        while (
            $statement->fetchColumn() !== false
        ) {
            $count++;
        }

        $statement->closeCursor();

        return $count;
    }

    /**
     * Tao ket qua kiem tra ma giam gia.
     */
    private function buildValidationResult(
        ?array $coupon,
        int $subtotal
    ): array {
        if ($coupon === null) {
            return $this->invalidResult(
                'not_found',
                'Ma giam gia khong ton tai.',
                $subtotal
            );
        }

        if (!$coupon['is_active']) {
            return $this->invalidResult(
                'inactive',
                'Ma giam gia da bi vo hieu hoa.',
                $subtotal,
                $coupon
            );
        }

        if ($coupon['is_expired']) {
            return $this->invalidResult(
                'expired',
                'Ma giam gia da het han.',
                $subtotal,
                $coupon
            );
        }

        if ($coupon['remaining_count'] <= 0) {
            return $this->invalidResult(
                'limit_reached',
                'Ma giam gia da het luot su dung.',
                $subtotal,
                $coupon
            );
        }

        if ($subtotal === 0) {
            return $this->invalidResult(
                'empty_subtotal',
                'Gio hang khong co gia tri thanh toan.',
                $subtotal,
                $coupon
            );
        }

        $discount = min(
            $coupon['discount'],
            $subtotal
        );

        return [
            'valid' => true,
            'reason' => null,
            'message' => 'Ma giam gia hop le.',

            'coupon' => $coupon,
            'coupon_id' => $coupon['id'],
            'code' => $coupon['code'],

            'subtotal' => $subtotal,
            'discount' => $discount,
            'total' => $subtotal - $discount,
        ];
    }

    /**
     * Tao ket qua khi ma khong hop le.
     */
    private function invalidResult(
        string $reason,
        string $message,
        int $subtotal,
        ?array $coupon = null
    ): array {
        return [
            'valid' => false,
            'reason' => $reason,
            'message' => $message,

            'coupon' => $coupon,
            'coupon_id' => null,
            'code' => $coupon['code'] ?? null,

            'subtotal' => $subtotal,
            'discount' => 0,
            'total' => $subtotal,
        ];
    }

    /**
     * Chuan hoa du lieu tu Database.
     */
    private function hydrate(array $row): array
    {
        $discount = (int) $row['discount'];

        $limitCount = (int) $row['limit_count'];

        $usedCount = (int) $row['used_count'];

        $active = (int) ($row['active'] ?? 0);

        $expiresAt = (string) $row['expires_at'];

        $expiresDate = $this->parseExpiresAt(
            $expiresAt
        );

        $now = new DateTimeImmutable(
            'now',
            $this->timezone
        );

        $isExpired = $expiresDate <= $now;

        $remainingCount = max(
            0,
            $limitCount - $usedCount
        );

        $isActive = $active === self::STATUS_ACTIVE;

        return [
            'id' => (int) $row['id'],
            'code' => (string) $row['code'],
            'discount' => $discount,

            'expires_at' => $expiresAt,
            'limit_count' => $limitCount,
            'used_count' => $usedCount,
            'remaining_count' => $remainingCount,

            'active' => $active,
            'is_active' => $isActive,
            'is_expired' => $isExpired,

            'is_available' => $isActive
                && !$isExpired
                && $remainingCount > 0,

            'created_at' => (string) $row['created_at'],
        ];
    }

    /**
     * Chuan hoa thoi gian het han.
     *
     * Chap nhan:
     * YYYY-MM-DD HH:MM:SS
     * YYYY-MM-DDTHH:MM
     */
    private function normalizeExpiresAt(
        string $expiresAt
    ): string {
        $expiresAt = trim($expiresAt);

        if (
            preg_match(
                '/\A\d{4}-\d{2}-\d{2}T\d{2}:\d{2}\z/',
                $expiresAt
            )
        ) {
            $expiresAt = str_replace(
                'T',
                ' ',
                $expiresAt
            ) . ':00';
        }

        return $this->parseExpiresAt(
            $expiresAt
        )->format('Y-m-d H:i:s');
    }

    /**
     * Kiem tra ngay gio nghiem ngat.
     *
     * Khong chap nhan ngay khong ton tai.
     */
    private function parseExpiresAt(
        string $expiresAt
    ): DateTimeImmutable {
        if (
            !preg_match(
                '/\A[1-9][0-9]{3}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}\z/',
                $expiresAt
            )
        ) {
            throw new InvalidArgumentException(
                'Thoi gian het han khong hop le.'
            );
        }

        $date = DateTimeImmutable::createFromFormat(
            '!Y-m-d H:i:s',
            $expiresAt,
            $this->timezone
        );

        $errors = DateTimeImmutable::getLastErrors();

        if (
            $date === false
            || (
                $errors !== false
                && (
                    $errors['warning_count'] > 0
                    || $errors['error_count'] > 0
                )
            )
            || $date->format('Y-m-d H:i:s') !== $expiresAt
        ) {
            throw new InvalidArgumentException(
                'Thoi gian het han khong hop le.'
            );
        }

        return $date;
    }

    /**
     * Thuc thi Prepared Statement.
     */
    private function execute(
        string $sql,
        array $params = []
    ): PDOStatement {
        $statement = $this->pdo->prepare($sql);

        foreach ($params as $key => $value) {
            $type = is_int($value)
                ? PDO::PARAM_INT
                : PDO::PARAM_STR;

            $statement->bindValue(
                ':' . $key,
                $value,
                $type
            );
        }

        $statement->execute();

        return $statement;
    }

    /**
     * Lay mot coupon.
     */
    private function fetchOne(
        string $sql,
        array $params = []
    ): ?array {
        $row = $this->execute(
            $sql,
            $params
        )->fetch(PDO::FETCH_ASSOC);

        return $row === false
            ? null
            : $this->hydrate($row);
    }

    /**
     * Lay danh sach coupon.
     */
    private function fetchMany(
        string $sql,
        array $params = []
    ): array {
        $rows = $this->execute(
            $sql,
            $params
        )->fetchAll(PDO::FETCH_ASSOC);

        return array_map(
            fn (array $row): array => $this->hydrate($row),
            $rows
        );
    }

    /**
     * Xu ly loi ghi Database.
     */
    private function handleWriteException(
        PDOException $exception
    ): never {
        $errorCode = (int) (
            $exception->errorInfo[1] ?? 0
        );

        if ($errorCode === 1062) {
            throw new DomainException(
                'Ma giam gia da ton tai.',
                0,
                $exception
            );
        }

        throw $exception;
    }

    /**
     * Kiem tra ID.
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
     * Kiem tra gia tri giam gia.
     */
    private function validateDiscount(
        int $discount
    ): void {
        if (
            $discount < 0
            || $discount > self::MAX_DISCOUNT
        ) {
            throw new InvalidArgumentException(
                'Gia tri giam gia khong hop le.'
            );
        }
    }

    /**
     * Kiem tra gioi han luot su dung.
     */
    private function validateLimitCount(
        int $limitCount
    ): void {
        if (
            $limitCount < 0
            || $limitCount > self::MAX_LIMIT_COUNT
        ) {
            throw new InvalidArgumentException(
                'Gioi han luot su dung khong hop le.'
            );
        }
    }

    /**
     * Kiem tra trang thai.
     */
    private function validateStatus(
        int $active
    ): void {
        if (
            !in_array(
                $active,
                [
                    self::STATUS_ACTIVE,
                    self::STATUS_INACTIVE,
                ],
                true
            )
        ) {
            throw new InvalidArgumentException(
                'Trang thai ma giam gia khong hop le.'
            );
        }
    }

    /**
     * Kiem tra tong tien hang.
     */
    private function validateSubtotal(
        int $subtotal
    ): void {
        if ($subtotal < 0) {
            throw new InvalidArgumentException(
                'Tong tien hang khong hop le.'
            );
        }
    }

    /**
     * Bat buoc co Transaction khi khoa du lieu.
     */
    private function requireTransaction(): void
    {
        if (!$this->pdo->inTransaction()) {
            throw new RuntimeException(
                'An active database transaction is required.'
            );
        }
    }
}
