<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use DomainException;
use InvalidArgumentException;
use PDO;
use PDOException;
use PDOStatement;
use RuntimeException;

final class Order
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_CONFIRMED = 'confirmed';

    public const STATUS_SHIPPING = 'shipping';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_CANCELLED = 'cancelled';

    public const MAX_AMOUNT = 99999999999999;

    public const MAX_ADDRESS_LENGTH = 700;

    private const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_CONFIRMED,
        self::STATUS_SHIPPING,
        self::STATUS_COMPLETED,
        self::STATUS_CANCELLED,
    ];

    private const TRANSITIONS = [
        self::STATUS_PENDING => [
            self::STATUS_CONFIRMED,
            self::STATUS_CANCELLED,
        ],

        self::STATUS_CONFIRMED => [
            self::STATUS_SHIPPING,
            self::STATUS_CANCELLED,
        ],

        self::STATUS_SHIPPING => [
            self::STATUS_COMPLETED,
        ],

        self::STATUS_COMPLETED => [],

        self::STATUS_CANCELLED => [],
    ];

    private PDO $pdo;

    /**
     * Khoi tao Model.
     *
     * Cho phep truyen PDO de dung chung Transaction.
     */
    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::getConnection();
    }

    /**
     * Cau truy van co so.
     */
    private function baseSelect(): string
    {
        return '
            SELECT
                o.id,
                o.user_id,
                o.coupon_id,
                o.shipping_address,
                o.subtotal,
                o.discount,
                o.total,
                o.status,
                o.created_at,

                u.name AS user_name,
                u.email AS user_email,

                c.code AS coupon_code

            FROM orders AS o

            INNER JOIN users AS u
                ON u.id = o.user_id

            LEFT JOIN coupons AS c
                ON c.id = o.coupon_id
        ';
    }

    /**
     * Lay toan bo don hang.
     *
     * Chi nen dung cho du lieu nho.
     */
    public function getAll(): array
    {
        $sql = $this->baseSelect() . '
            ORDER BY o.id DESC
        ';

        return $this->fetchMany($sql);
    }

    /**
     * Lay danh sach don hang co phan trang.
     */
    public function getPaginated(
        int $limit = 20,
        int $offset = 0,
        ?int $userId = null,
        ?string $status = null
    ): array {
        $limit = max(1, min(100, $limit));

        $offset = max(0, $offset);

        [$where, $params] = $this->buildFilters(
            $userId,
            $status
        );

        $sql = $this->baseSelect()
            . $where
            . '
                ORDER BY o.id DESC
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
     * Tim don hang theo ID.
     */
    public function findById(int $id): ?array
    {
        $this->validateId($id);

        $sql = $this->baseSelect() . '
            WHERE o.id = :id
            LIMIT 1
        ';

        return $this->fetchOne(
            $sql,
            ['id' => $id]
        );
    }

    /**
     * Lay danh sach don hang cua khach hang.
     */
    public function findByUserId(
        int $userId,
        int $limit = 20,
        int $offset = 0,
        ?string $status = null
    ): array {
        return $this->getPaginated(
            $limit,
            $offset,
            $userId,
            $status
        );
    }

    /**
     * Tim don hang va kiem tra chu so huu.
     *
     * Uu tien dung cho Customer Controller.
     */
    public function findByIdAndUserId(
        int $id,
        int $userId
    ): ?array {
        $this->validateId($id);

        $this->validateId($userId);

        $sql = $this->baseSelect() . '
            WHERE o.id = :id
                AND o.user_id = :user_id
            LIMIT 1
        ';

        return $this->fetchOne(
            $sql,
            [
                'id' => $id,
                'user_id' => $userId,
            ]
        );
    }

    /**
     * Lay don hang theo trang thai.
     */
    public function findByStatus(
        string $status,
        int $limit = 20,
        int $offset = 0
    ): array {
        return $this->getPaginated(
            $limit,
            $offset,
            null,
            $status
        );
    }

    /**
     * Kiem tra don hang thuoc ve user.
     */
    public function belongsToUser(
        int $id,
        int $userId
    ): bool {
        $this->validateId($id);

        $this->validateId($userId);

        $sql = '
            SELECT 1
            FROM orders
            WHERE id = :id
                AND user_id = :user_id
            LIMIT 1
        ';

        return $this->execute(
            $sql,
            [
                'id' => $id,
                'user_id' => $userId,
            ]
        )->fetchColumn() !== false;
    }

    /**
     * Dem don hang theo bo loc.
     */
    public function count(
        ?int $userId = null,
        ?string $status = null
    ): int {
        [$where, $params] = $this->buildFilters(
            $userId,
            $status
        );

        $sql = '
            SELECT COUNT(*)
            FROM orders AS o
        ' . $where;

        return (int) $this->execute(
            $sql,
            $params
        )->fetchColumn();
    }

    /**
     * Dem don hang cua mot user.
     */
    public function countByUserId(
        int $userId,
        ?string $status = null
    ): int {
        return $this->count(
            $userId,
            $status
        );
    }

    /**
     * Dem don hang theo trang thai.
     */
    public function countByStatus(
        string $status
    ): int {
        return $this->count(
            null,
            $status
        );
    }

    /**
     * Thong ke don hang.
     *
     * completed_order_value khong dong nghia
     * voi doanh thu da thu tien.
     */
    public function getSummary(
        ?int $userId = null
    ): array {
        [$where, $params] = $this->buildFilters(
            $userId,
            null
        );

        $sql = '
            SELECT
                COUNT(*) AS total_orders,

                COALESCE(SUM(
                    CASE WHEN o.status = \'pending\'
                    THEN 1 ELSE 0 END
                ), 0) AS pending_orders,

                COALESCE(SUM(
                    CASE WHEN o.status = \'confirmed\'
                    THEN 1 ELSE 0 END
                ), 0) AS confirmed_orders,

                COALESCE(SUM(
                    CASE WHEN o.status = \'shipping\'
                    THEN 1 ELSE 0 END
                ), 0) AS shipping_orders,

                COALESCE(SUM(
                    CASE WHEN o.status = \'completed\'
                    THEN 1 ELSE 0 END
                ), 0) AS completed_orders,

                COALESCE(SUM(
                    CASE WHEN o.status = \'cancelled\'
                    THEN 1 ELSE 0 END
                ), 0) AS cancelled_orders,

                COALESCE(SUM(
                    CASE WHEN o.status IN (
                        \'pending\',
                        \'confirmed\',
                        \'shipping\'
                    )
                    THEN o.total ELSE 0 END
                ), 0) AS open_order_value,

                COALESCE(SUM(
                    CASE WHEN o.status = \'completed\'
                    THEN o.total ELSE 0 END
                ), 0) AS completed_order_value,

                COALESCE(SUM(
                    CASE WHEN o.status = \'cancelled\'
                    THEN o.total ELSE 0 END
                ), 0) AS cancelled_order_value

            FROM orders AS o
        ' . $where;

        $row = $this->execute(
            $sql,
            $params
        )->fetch(PDO::FETCH_ASSOC);

        if ($row === false) {
            throw new RuntimeException(
                'Cannot load order summary.'
            );
        }

        return [
            'total_orders' => (int) $row['total_orders'],

            'pending_orders' => (int) $row['pending_orders'],

            'confirmed_orders' => (int) $row['confirmed_orders'],

            'shipping_orders' => (int) $row['shipping_orders'],

            'completed_orders' => (int) $row['completed_orders'],

            'cancelled_orders' => (int) $row['cancelled_orders'],

            'open_order_value' => (string)
                $row['open_order_value'],

            'completed_order_value' => (string)
                $row['completed_order_value'],

            'cancelled_order_value' => (string)
                $row['cancelled_order_value'],
        ];
    }

    /**
     * Tao don hang moi.
     *
     * Bat buoc nam trong Checkout Transaction.
     *
     * Khong nhan total hoac status tu ben ngoai.
     */
    public function create(
        int $userId,
        string $shippingAddress,
        int $subtotal,
        int $discount = 0,
        ?int $couponId = null
    ): int {
        $this->validateId($userId);

        if ($couponId !== null) {
            $this->validateId($couponId);
        }

        $this->requireTransaction();

        $shippingAddress = $this->normalizeShippingAddress(
            $shippingAddress
        );

        $this->validateAmounts(
            $subtotal,
            $discount,
            $couponId
        );

        $this->validateCustomer($userId);

        if ($couponId !== null) {
            $this->validateCouponExists($couponId);
        }

        // Luon tinh total tai Backend.
        $total = $subtotal - $discount;

        $sql = '
            INSERT INTO orders (
                user_id,
                coupon_id,
                shipping_address,
                subtotal,
                discount,
                total,
                status
            ) VALUES (
                :user_id,
                :coupon_id,
                :shipping_address,
                :subtotal,
                :discount,
                :total,
                :status
            )
        ';

        try {
            $this->execute(
                $sql,
                [
                    'user_id' => $userId,
                    'coupon_id' => $couponId,
                    'shipping_address' => $shippingAddress,
                    'subtotal' => $subtotal,
                    'discount' => $discount,
                    'total' => $total,
                    'status' => self::STATUS_PENDING,
                ]
            );
        } catch (PDOException $exception) {
            $errorCode = (int) (
                $exception->errorInfo[1] ?? 0
            );

            if ($errorCode === 1452) {
                throw new DomainException(
                    'Khach hang hoac coupon khong ton tai.',
                    0,
                    $exception
                );
            }

            throw $exception;
        }

        $id = (int) $this->pdo->lastInsertId();

        if ($id <= 0) {
            throw new RuntimeException(
                'Cannot determine order ID.'
            );
        }

        return $id;
    }

    /**
     * Khoa ban ghi Order.
     *
     * Khong JOIN de tranh khoa cac bang khong can thiet.
     */
    public function lockForUpdate(
        int $id
    ): ?array {
        $this->validateId($id);

        $this->requireTransaction();

        $sql = '
            SELECT
                id,
                user_id,
                coupon_id,
                shipping_address,
                subtotal,
                discount,
                total,
                status,
                created_at

            FROM orders

            WHERE id = :id

            LIMIT 1

            FOR UPDATE
        ';

        $row = $this->execute(
            $sql,
            ['id' => $id]
        )->fetch(PDO::FETCH_ASSOC);

        return $row === false
            ? null
            : $this->hydrate($row);
    }

    /**
     * Kiem tra co the chuyen trang thai hay khong.
     */
    public static function canTransition(
        string $from,
        string $to
    ): bool {
        return in_array(
            $to,
            self::getAllowedTransitions($from),
            true
        );
    }

    /**
     * Lay danh sach trang thai tiep theo.
     */
    public static function getAllowedTransitions(
        string $status
    ): array {
        return self::TRANSITIONS[$status] ?? [];
    }

    /**
     * Cap nhat trang thai don hang.
     *
     * Chi goi tu Service da kiem tra quyen,
     * thanh toan, ton kho va cac nghiep vu lien quan.
     *
     * Khong tu ghi lich su, hoan kho hoac commit.
     */
    public function updateStatus(
        int $id,
        string $newStatus
    ): bool {
        $this->validateId($id);

        $this->validateStatus($newStatus);

        $this->requireTransaction();

        $order = $this->lockForUpdate($id);

        if ($order === null) {
            return false;
        }

        $currentStatus = $order['status'];

        if ($currentStatus === $newStatus) {
            return false;
        }

        if (
            $currentStatus === null
            || !self::canTransition(
                $currentStatus,
                $newStatus
            )
        ) {
            throw new DomainException(
                'Khong the chuyen trang thai don hang.'
            );
        }

        $sql = '
            UPDATE orders

            SET status = :new_status

            WHERE id = :id
                AND status = :current_status
        ';

        $statement = $this->execute(
            $sql,
            [
                'new_status' => $newStatus,
                'id' => $id,
                'current_status' => $currentStatus,
            ]
        );

        if ($statement->rowCount() !== 1) {
            throw new RuntimeException(
                'Cannot update order status.'
            );
        }

        return true;
    }

    /**
     * Tao snapshot thong tin giao hang.
     *
     * Khong luu address_id vi schema khong co cot nay.
     */
    public static function buildShippingAddress(
        string $recipient,
        string $phone,
        string $address
    ): string {
        $recipient = self::normalizeText(
            $recipient,
            120,
            'Nguoi nhan'
        );

        $phone = trim($phone);

        if (
            !preg_match(
                '/\A(?:0|\+84)[35789][0-9]{8}\z/',
                $phone
            )
        ) {
            throw new InvalidArgumentException(
                'So dien thoai khong hop le.'
            );
        }

        $address = self::normalizeText(
            $address,
            500,
            'Dia chi'
        );

        $snapshot = sprintf(
            'Nguoi nhan: %s | SDT: %s | Dia chi: %s',
            $recipient,
            $phone,
            $address
        );

        return self::normalizeText(
            $snapshot,
            self::MAX_ADDRESS_LENGTH,
            'Thong tin giao hang'
        );
    }

    /**
     * Kiem tra gia tri tien cua don hang.
     */
    private function validateAmounts(
        int $subtotal,
        int $discount,
        ?int $couponId
    ): void {
        if (
            $subtotal <= 0
            || $subtotal > self::MAX_AMOUNT
        ) {
            throw new InvalidArgumentException(
                'Tong tien san pham khong hop le.'
            );
        }

        if (
            $discount < 0
            || $discount > $subtotal
        ) {
            throw new InvalidArgumentException(
                'So tien giam gia khong hop le.'
            );
        }

        if (
            $couponId === null
            && $discount !== 0
        ) {
            throw new DomainException(
                'Don hang khong co coupon khong duoc giam gia.'
            );
        }
    }

    /**
     * Kiem tra user la customer dang hoat dong.
     *
     * Locking read de doc trang thai hien tai.
     */
    private function validateCustomer(
        int $userId
    ): void {
        $sql = '
            SELECT
                id,
                role_id,
                status

            FROM users

            WHERE id = :id

            LIMIT 1

            LOCK IN SHARE MODE
        ';

        $row = $this->execute(
            $sql,
            ['id' => $userId]
        )->fetch(PDO::FETCH_ASSOC);

        if (
            $row === false
            || (int) $row['role_id'] !== User::ROLE_CUSTOMER
            || $row['status'] !== User::STATUS_ACTIVE
        ) {
            throw new DomainException(
                'Khach hang khong hop le hoac da bi khoa.'
            );
        }
    }

    /**
     * Kiem tra Coupon ton tai.
     *
     * Khong thay the CouponUsage::create().
     *
     * CheckoutService phai khoa Coupon va
     * kiem tra quota truoc khi tao Order.
     */
    private function validateCouponExists(
        int $couponId
    ): void {
        $sql = '
            SELECT 1

            FROM coupons

            WHERE id = :id

            LIMIT 1

            LOCK IN SHARE MODE
        ';

        $exists = $this->execute(
            $sql,
            ['id' => $couponId]
        )->fetchColumn() !== false;

        if (!$exists) {
            throw new DomainException(
                'Ma giam gia khong ton tai.'
            );
        }
    }

    /**
     * Chuan hoa snapshot giao hang.
     */
    private function normalizeShippingAddress(
        string $address
    ): string {
        return self::normalizeText(
            $address,
            self::MAX_ADDRESS_LENGTH,
            'Thong tin giao hang'
        );
    }

    /**
     * Kiem tra chuoi UTF-8.
     */
    private static function normalizeText(
        string $value,
        int $maxLength,
        string $field
    ): string {
        $value = trim($value);

        if (
            $value === ''
            || !mb_check_encoding($value, 'UTF-8')
            || mb_strlen($value, 'UTF-8') > $maxLength
            || preg_match('/[\x00-\x1F\x7F]/', $value)
        ) {
            throw new InvalidArgumentException(
                $field . ' khong hop le.'
            );
        }

        return $value;
    }

    /**
     * Xay dung bo loc truy van.
     */
    private function buildFilters(
        ?int $userId,
        ?string $status
    ): array {
        $conditions = [];

        $params = [];

        if ($userId !== null) {
            $this->validateId($userId);

            $conditions[] = 'o.user_id = :user_id';

            $params['user_id'] = $userId;
        }

        if ($status !== null) {
            $this->validateStatus($status);

            $conditions[] = 'o.status = :status';

            $params['status'] = $status;
        }

        $where = $conditions === []
            ? ''
            : ' WHERE ' . implode(' AND ', $conditions);

        return [$where, $params];
    }

    /**
     * Chuan hoa du lieu tra ve tu Database.
     */
    private function hydrate(array $row): array
    {
        $row['id'] = (int) $row['id'];

        $row['user_id'] = (int) $row['user_id'];

        $row['coupon_id'] = $row['coupon_id'] === null
            ? null
            : (int) $row['coupon_id'];

        $row['subtotal'] = (int) $row['subtotal'];

        $row['discount'] = (int) $row['discount'];

        $row['total'] = (int) $row['total'];

        return $row;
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
            $type = match (true) {
                $value === null => PDO::PARAM_NULL,
                is_int($value) => PDO::PARAM_INT,
                default => PDO::PARAM_STR,
            };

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
     * Kiem tra trang thai hop le.
     */
    private function validateStatus(
        string $status
    ): void {
        if (!in_array($status, self::STATUSES, true)) {
            throw new InvalidArgumentException(
                'Trang thai don hang khong hop le.'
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
