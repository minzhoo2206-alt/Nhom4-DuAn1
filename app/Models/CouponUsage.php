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

final class CouponUsage
{
    private PDO $pdo;

    private Coupon $couponModel;

    private DateTimeZone $timezone;

    /**
     * Khoi tao Model.
     *
     * Coupon va CouponUsage phai su dung chung PDO
     * de tham gia cung mot Transaction.
     */
    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::getConnection();

        $this->couponModel = new Coupon($this->pdo);

        $this->timezone = new DateTimeZone(
            $_ENV['APP_TIMEZONE'] ?? 'Asia/Ho_Chi_Minh'
        );
    }

    /**
     * Cau truy van co so.
     */
    private function baseSelect(): string
    {
        return '
            SELECT
                cu.id,
                cu.coupon_id,
                cu.order_id,
                cu.user_id,
                cu.created_at,

                c.code AS coupon_code,
                c.discount AS current_coupon_discount,

                o.subtotal,
                o.discount AS applied_discount,
                o.total AS order_total,
                o.status AS order_status,

                u.name AS user_name,
                u.email AS user_email

            FROM coupon_usages AS cu

            INNER JOIN coupons AS c
                ON c.id = cu.coupon_id

            INNER JOIN orders AS o
                ON o.id = cu.order_id

            INNER JOIN users AS u
                ON u.id = cu.user_id
        ';
    }

    /**
     * Lay toan bo lich su su dung coupon.
     *
     * Uu tien getPaginated khi du lieu lon.
     */
    public function getAll(): array
    {
        $sql = $this->baseSelect() . '
            ORDER BY cu.id DESC
        ';

        return $this->fetchMany($sql);
    }

    /**
     * Lay lich su co phan trang.
     *
     * Co the loc theo coupon va user.
     */
    public function getPaginated(
        int $limit = 20,
        int $offset = 0,
        ?int $couponId = null,
        ?int $userId = null
    ): array {
        $limit = max(1, min(100, $limit));

        $offset = max(0, $offset);

        [$where, $params] = $this->buildFilters(
            $couponId,
            $userId
        );

        $sql = $this->baseSelect()
            . $where
            . '
                ORDER BY cu.id DESC
                LIMIT :limit OFFSET :offset
            ';

        $params['limit'] = $limit;

        $params['offset'] = $offset;

        return $this->fetchMany(
            $sql,
            $params
        );
    }

    /**
     * Tim luot su dung theo ID.
     */
    public function findById(int $id): ?array
    {
        $this->validateId($id);

        $sql = $this->baseSelect() . '
            WHERE cu.id = :id
            LIMIT 1
        ';

        return $this->fetchOne(
            $sql,
            ['id' => $id]
        );
    }

    /**
     * Tim luot su dung theo Order ID.
     *
     * Moi order chi co toi da mot usage.
     */
    public function findByOrderId(
        int $orderId
    ): ?array {
        $this->validateId($orderId);

        $sql = $this->baseSelect() . '
            WHERE cu.order_id = :order_id
            LIMIT 1
        ';

        return $this->fetchOne(
            $sql,
            ['order_id' => $orderId]
        );
    }

    /**
     * Lay lich su su dung theo Coupon ID.
     */
    public function findByCouponId(
        int $couponId,
        int $limit = 50,
        int $offset = 0
    ): array {
        return $this->getPaginated(
            $limit,
            $offset,
            $couponId
        );
    }

    /**
     * Lay lich su su dung theo User ID.
     */
    public function findByUserId(
        int $userId,
        int $limit = 50,
        int $offset = 0
    ): array {
        return $this->getPaginated(
            $limit,
            $offset,
            null,
            $userId
        );
    }

    /**
     * Kiem tra order da co usage hay chua.
     *
     * Day la truy van doc thong thuong.
     */
    public function existsForOrder(
        int $orderId
    ): bool {
        $this->validateId($orderId);

        $sql = '
            SELECT 1
            FROM coupon_usages
            WHERE order_id = :order_id
            LIMIT 1
        ';

        return $this->execute(
            $sql,
            ['order_id' => $orderId]
        )->fetchColumn() !== false;
    }

    /**
     * Dem luot su dung.
     */
    public function count(
        ?int $couponId = null,
        ?int $userId = null
    ): int {
        [$where, $params] = $this->buildFilters(
            $couponId,
            $userId
        );

        $sql = '
            SELECT COUNT(*)
            FROM coupon_usages AS cu
        ' . $where;

        return (int) $this->execute(
            $sql,
            $params
        )->fetchColumn();
    }

    /**
     * Dem luot su dung cua mot coupon.
     */
    public function countByCouponId(
        int $couponId
    ): int {
        return $this->count($couponId);
    }

    /**
     * Dem luot su dung cua mot user.
     */
    public function countByUserId(
        int $userId
    ): int {
        return $this->count(
            null,
            $userId
        );
    }

    /**
     * Dem so lan user da su dung mot coupon.
     *
     * Chua ap dung gioi han theo tung user.
     */
    public function countByCouponAndUser(
        int $couponId,
        int $userId
    ): int {
        return $this->count(
            $couponId,
            $userId
        );
    }

    /**
     * Thong ke lich su su dung coupon.
     *
     * Bao gom ca cac don hang da huy.
     */
    public function getSummary(
        ?int $couponId = null,
        ?int $userId = null
    ): array {
        [$where, $params] = $this->buildFilters(
            $couponId,
            $userId
        );

        $sql = '
            SELECT
                COUNT(*) AS total_usages,

                COUNT(DISTINCT cu.coupon_id)
                    AS unique_coupons,

                COUNT(DISTINCT cu.user_id)
                    AS unique_users,

                COALESCE(
                    SUM(o.discount),
                    0
                ) AS total_discount,

                COALESCE(
                    SUM(o.total),
                    0
                ) AS total_order_value,

                COALESCE(
                    SUM(
                        CASE
                            WHEN o.status = \'cancelled\'
                            THEN 1
                            ELSE 0
                        END
                    ),
                    0
                ) AS cancelled_usages

            FROM coupon_usages AS cu

            INNER JOIN orders AS o
                ON o.id = cu.order_id
        ' . $where;

        $row = $this->execute(
            $sql,
            $params
        )->fetch(PDO::FETCH_ASSOC);

        if ($row === false) {
            throw new RuntimeException(
                'Cannot load coupon usage summary.'
            );
        }

        return [
            'total_usages' => (int) $row['total_usages'],

            'unique_coupons' => (int) $row['unique_coupons'],

            'unique_users' => (int) $row['unique_users'],

            // Giu chuoi de tranh tran so khi SUM lon.
            'total_discount' => (string) $row['total_discount'],

            'total_order_value' => (string) $row['total_order_value'],

            'cancelled_usages' => (int) $row['cancelled_usages'],
        ];
    }

    /**
     * Ghi nhan mot luot su dung coupon.
     *
     * Bat buoc CheckoutService mo Transaction.
     *
     * Thu tu khoa:
     * 1. Coupon.
     * 2. Order.
     * 3. CouponUsage cua Order.
     *
     * Khong tu commit hoac rollback.
     */
    public function create(
        int $couponId,
        int $orderId,
        int $userId
    ): int {
        $this->validateId($couponId);

        $this->validateId($orderId);

        $this->validateId($userId);

        $this->requireTransaction();

        // Khoa coupon va doc quota hien tai.
        $coupon = $this->couponModel
            ->lockForUpdate($couponId);

        if ($coupon === null) {
            throw new DomainException(
                'Ma giam gia khong ton tai.'
            );
        }

        // Khoa order de kiem tra du lieu snapshot.
        $order = $this->lockOrderForUpdate(
            $orderId
        );

        if ($order === null) {
            throw new DomainException(
                'Don hang khong ton tai.'
            );
        }

        $this->validateOrder(
            $order,
            $couponId,
            $userId
        );

        // Dung locking read thay vi snapshot cu.
        if ($this->existsForOrderForUpdate($orderId)) {
            throw new DomainException(
                'Don hang da ghi nhan su dung ma giam gia.'
            );
        }

        // Kiem tra lai hieu luc va so tien giam.
        $this->validateCouponForOrder(
            $coupon,
            $order
        );

        $sql = '
            INSERT INTO coupon_usages (
                coupon_id,
                order_id,
                user_id
            ) VALUES (
                :coupon_id,
                :order_id,
                :user_id
            )
        ';

        try {
            $this->execute(
                $sql,
                [
                    'coupon_id' => $couponId,
                    'order_id' => $orderId,
                    'user_id' => $userId,
                ]
            );
        } catch (PDOException $exception) {
            $this->handleWriteException(
                $exception
            );
        }

        $id = (int) $this->pdo->lastInsertId();

        if ($id <= 0) {
            throw new RuntimeException(
                'Cannot determine coupon usage ID.'
            );
        }

        return $id;
    }

    /**
     * Khoa order trong Transaction.
     */
    private function lockOrderForUpdate(
        int $orderId
    ): ?array {
        $this->requireTransaction();

        $sql = '
            SELECT
                id,
                user_id,
                coupon_id,
                subtotal,
                discount,
                total,
                status
            FROM orders
            WHERE id = :id
            LIMIT 1
            FOR UPDATE
        ';

        $row = $this->execute(
            $sql,
            ['id' => $orderId]
        )->fetch(PDO::FETCH_ASSOC);

        if ($row === false) {
            return null;
        }

        return [
            'id' => (int) $row['id'],

            'user_id' => (int) $row['user_id'],

            'coupon_id' => $row['coupon_id'] === null
                ? null
                : (int) $row['coupon_id'],

            'subtotal' => (int) $row['subtotal'],

            'discount' => (int) $row['discount'],

            'total' => (int) $row['total'],

            'status' => (string) $row['status'],
        ];
    }

    /**
     * Kiem tra tinh toan ven cua order.
     */
    private function validateOrder(
        array $order,
        int $couponId,
        int $userId
    ): void {
        if ($order['user_id'] !== $userId) {
            throw new DomainException(
                'Don hang khong thuoc ve khach hang nay.'
            );
        }

        if ($order['coupon_id'] !== $couponId) {
            throw new DomainException(
                'Ma giam gia khong khop voi don hang.'
            );
        }

        if ($order['status'] !== 'pending') {
            throw new DomainException(
                'Trang thai don hang khong cho phep ghi nhan coupon.'
            );
        }

        if (
            $order['subtotal'] <= 0
            || $order['discount'] < 0
            || $order['discount'] > $order['subtotal']
            || $order['total'] < 0
        ) {
            throw new DomainException(
                'Gia tri don hang khong hop le.'
            );
        }

        if (
            $order['total']
            !== $order['subtotal'] - $order['discount']
        ) {
            throw new DomainException(
                'Tong thanh toan cua don hang khong hop le.'
            );
        }
    }

    /**
     * Kiem tra coupon va so tien giam.
     *
     * Coupon phai duoc khoa truoc khi goi.
     */
    private function validateCouponForOrder(
        array $coupon,
        array $order
    ): void {
        if (!$coupon['is_active']) {
            throw new DomainException(
                'Ma giam gia da bi vo hieu hoa.'
            );
        }

        // Tinh lai thoi gian sau khi da khoa order.
        $expiresAt = new DateTimeImmutable(
            $coupon['expires_at'],
            $this->timezone
        );

        $now = new DateTimeImmutable(
            'now',
            $this->timezone
        );

        if ($expiresAt <= $now) {
            throw new DomainException(
                'Ma giam gia da het han.'
            );
        }

        if ($coupon['remaining_count'] <= 0) {
            throw new DomainException(
                'Ma giam gia da het luot su dung.'
            );
        }

        $expectedDiscount = min(
            $coupon['discount'],
            $order['subtotal']
        );

        if ($order['discount'] !== $expectedDiscount) {
            throw new DomainException(
                'So tien giam gia khong khop voi coupon.'
            );
        }
    }

    /**
     * Kiem tra order da ghi usage bang current read.
     */
    private function existsForOrderForUpdate(
        int $orderId
    ): bool {
        $this->requireTransaction();

        $sql = '
            SELECT id
            FROM coupon_usages
            WHERE order_id = :order_id
            LIMIT 1
            FOR UPDATE
        ';

        return $this->execute(
            $sql,
            ['order_id' => $orderId]
        )->fetchColumn() !== false;
    }

    /**
     * Xay dung dieu kien loc.
     */
    private function buildFilters(
        ?int $couponId,
        ?int $userId
    ): array {
        $conditions = [];

        $params = [];

        if ($couponId !== null) {
            $this->validateId($couponId);

            $conditions[] = 'cu.coupon_id = :coupon_id';

            $params['coupon_id'] = $couponId;
        }

        if ($userId !== null) {
            $this->validateId($userId);

            $conditions[] = 'cu.user_id = :user_id';

            $params['user_id'] = $userId;
        }

        $where = $conditions === []
            ? ''
            : ' WHERE ' . implode(' AND ', $conditions);

        return [$where, $params];
    }

    /**
     * Chuan hoa du lieu Database.
     */
    private function hydrate(array $row): array
    {
        return [
            'id' => (int) $row['id'],

            'coupon_id' => (int) $row['coupon_id'],

            'order_id' => (int) $row['order_id'],

            'user_id' => (int) $row['user_id'],

            'coupon_code' => (string) $row['coupon_code'],

            'current_coupon_discount' => (int)
                $row['current_coupon_discount'],

            'subtotal' => (int) $row['subtotal'],

            'applied_discount' => (int)
                $row['applied_discount'],

            'order_total' => (int) $row['order_total'],

            'order_status' => (string) $row['order_status'],

            'user_name' => (string) $row['user_name'],

            'user_email' => (string) $row['user_email'],

            'created_at' => (string) $row['created_at'],
        ];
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
     * Lay mot ban ghi.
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
     * Lay nhieu ban ghi.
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
                'Don hang da ghi nhan su dung ma giam gia.',
                0,
                $exception
            );
        }

        if ($errorCode === 1452) {
            throw new DomainException(
                'Du lieu coupon, order hoac user khong ton tai.',
                0,
                $exception
            );
        }

        throw $exception;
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
     * Bat buoc co Transaction.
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
