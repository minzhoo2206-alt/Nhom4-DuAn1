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

final class Payment
{
    public const METHOD_COD = 'cod';

    public const METHOD_VNPAY = 'vnpay';

    public const STATUS_PENDING = 'pending';

    public const STATUS_PAID = 'paid';

    public const STATUS_FAILED = 'failed';

    public const STATUS_CANCELLED = 'cancelled';

    public const MAX_AMOUNT = 99999999999999;

    public const MAX_PROVIDER_REF_LENGTH = 120;

    private const METHODS = [
        self::METHOD_COD,
        self::METHOD_VNPAY,
    ];

    private const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_PAID,
        self::STATUS_FAILED,
        self::STATUS_CANCELLED,
    ];

    private const TRANSITIONS = [
        self::STATUS_PENDING => [
            self::STATUS_PAID,
            self::STATUS_FAILED,
            self::STATUS_CANCELLED,
        ],

        self::STATUS_FAILED => [
            self::STATUS_CANCELLED,
        ],

        self::STATUS_PAID => [],

        self::STATUS_CANCELLED => [],
    ];

    private PDO $pdo;

    /**
     * Khoi tao Payment Model.
     *
     * Cho phep dung chung PDO voi Service.
     */
    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::getConnection();
    }

    /**
     * Cau truy van co so.
     *
     * amount la alias cua orders.total,
     * khong phai cot trong payments.
     */
    private function baseSelect(): string
    {
        return '
            SELECT
                p.id,
                p.order_id,
                p.method,
                p.status,
                p.provider_ref,
                p.created_at,

                o.user_id,
                o.subtotal,
                o.discount,
                o.total AS amount,
                o.status AS order_status,

                u.name AS user_name,
                u.email AS user_email

            FROM payments AS p

            INNER JOIN orders AS o
                ON o.id = p.order_id

            INNER JOIN users AS u
                ON u.id = o.user_id
        ';
    }

    /**
     * Lay toan bo thanh toan.
     *
     * Chi nen dung cho du lieu nho.
     */
    public function getAll(): array
    {
        $sql = $this->baseSelect() . '
            ORDER BY p.id DESC
        ';

        return $this->fetchMany($sql);
    }

    /**
     * Lay thanh toan co phan trang va bo loc.
     */
    public function getPaginated(
        int $limit = 20,
        int $offset = 0,
        ?string $method = null,
        ?string $status = null,
        ?int $userId = null
    ): array {
        $limit = max(1, min(100, $limit));

        $offset = max(0, $offset);

        [$where, $params] = $this->buildFilters(
            $method,
            $status,
            $userId
        );

        $sql = $this->baseSelect()
            . $where
            . '
                ORDER BY p.id DESC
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
     * Tim thanh toan theo ID.
     */
    public function findById(int $id): ?array
    {
        $this->validateId($id);

        $sql = $this->baseSelect() . '
            WHERE p.id = :id
            LIMIT 1
        ';

        return $this->fetchOne(
            $sql,
            ['id' => $id]
        );
    }

    /**
     * Tim thanh toan theo Order ID.
     */
    public function findByOrderId(
        int $orderId
    ): ?array {
        $this->validateId($orderId);

        $sql = $this->baseSelect() . '
            WHERE p.order_id = :order_id
            LIMIT 1
        ';

        return $this->fetchOne(
            $sql,
            ['order_id' => $orderId]
        );
    }

    /**
     * Tim theo ma giao dich nha cung cap.
     */
    public function findByProviderRef(
        string $providerRef
    ): ?array {
        $providerRef = $this->normalizeProviderRef(
            $providerRef
        );

        $sql = $this->baseSelect() . '
            WHERE p.provider_ref = :provider_ref
            LIMIT 1
        ';

        return $this->fetchOne(
            $sql,
            ['provider_ref' => $providerRef]
        );
    }

    /**
     * Tim thanh toan theo don hang va chu so huu.
     */
    public function findByOrderIdAndUserId(
        int $orderId,
        int $userId
    ): ?array {
        $this->validateId($orderId);

        $this->validateId($userId);

        $sql = $this->baseSelect() . '
            WHERE p.order_id = :order_id
                AND o.user_id = :user_id
            LIMIT 1
        ';

        return $this->fetchOne(
            $sql,
            [
                'order_id' => $orderId,
                'user_id' => $userId,
            ]
        );
    }

    /**
     * Kiem tra don hang da co Payment hay chua.
     */
    public function existsForOrder(
        int $orderId
    ): bool {
        $this->validateId($orderId);

        $sql = '
            SELECT 1

            FROM payments

            WHERE order_id = :order_id

            LIMIT 1
        ';

        return $this->execute(
            $sql,
            ['order_id' => $orderId]
        )->fetchColumn() !== false;
    }

    /**
     * Kiem tra ma giao dich da duoc su dung.
     */
    public function providerRefExists(
        string $providerRef,
        ?int $excludeId = null
    ): bool {
        $providerRef = $this->normalizeProviderRef(
            $providerRef
        );

        $sql = '
            SELECT 1

            FROM payments

            WHERE provider_ref = :provider_ref
        ';

        $params = [
            'provider_ref' => $providerRef,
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
     * Dem thanh toan theo bo loc.
     */
    public function count(
        ?string $method = null,
        ?string $status = null,
        ?int $userId = null
    ): int {
        [$where, $params] = $this->buildFilters(
            $method,
            $status,
            $userId
        );

        $sql = '
            SELECT COUNT(*)

            FROM payments AS p

            INNER JOIN orders AS o
                ON o.id = p.order_id
        ' . $where;

        return (int) $this->execute(
            $sql,
            $params
        )->fetchColumn();
    }

    /**
     * Thong ke thanh toan.
     *
     * Tong tien duoc tra ve dang string
     * de tranh tran so khi SUM nhieu don.
     */
    public function getSummary(
        ?string $method = null,
        ?int $userId = null
    ): array {
        [$where, $params] = $this->buildFilters(
            $method,
            null,
            $userId
        );

        $sql = '
            SELECT
                COUNT(*) AS total_payments,

                COALESCE(SUM(
                    CASE WHEN p.status = \'pending\'
                    THEN 1 ELSE 0 END
                ), 0) AS pending_payments,

                COALESCE(SUM(
                    CASE WHEN p.status = \'paid\'
                    THEN 1 ELSE 0 END
                ), 0) AS paid_payments,

                COALESCE(SUM(
                    CASE WHEN p.status = \'failed\'
                    THEN 1 ELSE 0 END
                ), 0) AS failed_payments,

                COALESCE(SUM(
                    CASE WHEN p.status = \'cancelled\'
                    THEN 1 ELSE 0 END
                ), 0) AS cancelled_payments,

                COALESCE(SUM(
                    CASE WHEN p.status IS NULL
                    THEN 1 ELSE 0 END
                ), 0) AS unknown_payments,

                COALESCE(SUM(
                    CASE WHEN p.status = \'paid\'
                    THEN o.total ELSE 0 END
                ), 0) AS paid_amount,

                COALESCE(SUM(
                    CASE WHEN p.status = \'pending\'
                    THEN o.total ELSE 0 END
                ), 0) AS pending_amount

            FROM payments AS p

            INNER JOIN orders AS o
                ON o.id = p.order_id
        ' . $where;

        $row = $this->execute(
            $sql,
            $params
        )->fetch(PDO::FETCH_ASSOC);

        if ($row === false) {
            throw new RuntimeException(
                'Cannot load payment summary.'
            );
        }

        return [
            'total_payments' =>
                (int) $row['total_payments'],

            'pending_payments' =>
                (int) $row['pending_payments'],

            'paid_payments' =>
                (int) $row['paid_payments'],

            'failed_payments' =>
                (int) $row['failed_payments'],

            'cancelled_payments' =>
                (int) $row['cancelled_payments'],

            'unknown_payments' =>
                (int) $row['unknown_payments'],

            'paid_amount' =>
                (string) $row['paid_amount'],

            'pending_amount' =>
                (string) $row['pending_amount'],
        ];
    }

    /**
     * Tao Payment moi trong Checkout Transaction.
     *
     * Moi Order chi co mot Payment.
     *
     * Payment moi luon pending.
     */
    public function create(
        int $orderId,
        string $method
    ): int {
        $this->validateId($orderId);

        $this->validateMethod($method);

        $this->requireTransaction();

        // Luon khoa Order truoc Payment.
        $order = $this->lockOrder($orderId);

        if ($order['status'] !== Order::STATUS_PENDING) {
            throw new DomainException(
                'Chi duoc tao thanh toan cho don dang cho.'
            );
        }

        $amount = (int) $order['total'];

        $this->validateAmount($amount);

        if (
            $method === self::METHOD_VNPAY
            && $amount === 0
        ) {
            throw new DomainException(
                'Khong tao giao dich VNPay co gia tri bang 0.'
            );
        }

        if (
            $this->lockByOrderIdForUpdate($orderId)
            !== null
        ) {
            throw new DomainException(
                'Don hang da co ban ghi thanh toan.'
            );
        }

        $sql = '
            INSERT INTO payments (
                order_id,
                method,
                status,
                provider_ref
            ) VALUES (
                :order_id,
                :method,
                :status,
                NULL
            )
        ';

        try {
            $this->execute(
                $sql,
                [
                    'order_id' => $orderId,
                    'method' => $method,
                    'status' => self::STATUS_PENDING,
                ]
            );
        } catch (PDOException $exception) {
            $errorCode = (int) (
                $exception->errorInfo[1] ?? 0
            );

            if ($errorCode === 1062) {
                throw new DomainException(
                    'Don hang da co ban ghi thanh toan.',
                    0,
                    $exception
                );
            }

            if ($errorCode === 1452) {
                throw new DomainException(
                    'Don hang khong ton tai.',
                    0,
                    $exception
                );
            }

            throw $exception;
        }

        $id = (int) $this->pdo->lastInsertId();

        if ($id <= 0) {
            throw new RuntimeException(
                'Cannot determine payment ID.'
            );
        }

        return $id;
    }

    /**
     * Khoa Payment theo ID.
     *
     * Service phai khoa Order truoc khi goi
     * neu Transaction can thao tac ca hai bang.
     */
    public function lockForUpdate(
        int $id
    ): ?array {
        $this->validateId($id);

        $this->requireTransaction();

        $sql = '
            SELECT
                id,
                order_id,
                method,
                status,
                provider_ref,
                created_at

            FROM payments

            WHERE id = :id

            LIMIT 1

            FOR UPDATE
        ';

        return $this->fetchOne(
            $sql,
            ['id' => $id]
        );
    }

    /**
     * Khoa Payment theo Order ID.
     */
    public function lockByOrderIdForUpdate(
        int $orderId
    ): ?array {
        $this->validateId($orderId);

        $this->requireTransaction();

        $sql = '
            SELECT
                id,
                order_id,
                method,
                status,
                provider_ref,
                created_at

            FROM payments

            WHERE order_id = :order_id

            LIMIT 1

            FOR UPDATE
        ';

        return $this->fetchOne(
            $sql,
            ['order_id' => $orderId]
        );
    }

    /**
     * Kiem tra chuyen trang thai.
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
     * Lay cac trang thai tiep theo hop le.
     */
    public static function getAllowedTransitions(
        string $status
    ): array {
        return self::TRANSITIONS[$status] ?? [];
    }

    /**
     * Ghi nhan thanh toan thanh cong.
     *
     * Chi goi tu Service da xac minh giao dich.
     *
     * amount la VND, khong phai vnp_Amount.
     *
     * true: vua cap nhat thanh cong.
     * false: giao dich da duoc ghi nhan truoc do.
     */
    public function markPaid(
        int $orderId,
        int $amount,
        ?string $providerRef = null
    ): bool {
        $this->validateId($orderId);

        $this->validateAmount($amount);

        $this->requireTransaction();

        $order = $this->lockOrder($orderId);

        $payment = $this->requirePaymentForUpdate(
            $orderId
        );

        $expectedAmount = (int) $order['total'];

        $this->validateAmount($expectedAmount);

        if ($amount !== $expectedAmount) {
            throw new DomainException(
                'So tien thanh toan khong khop don hang.'
            );
        }

        if ($payment['method'] === self::METHOD_VNPAY) {
            if ($providerRef === null || $amount === 0) {
                throw new DomainException(
                    'Giao dich VNPay khong hop le.'
                );
            }

            $providerRef = $this->normalizeProviderRef(
                $providerRef
            );
        } elseif (
            $payment['method'] === self::METHOD_COD
        ) {
            if ($providerRef !== null) {
                throw new DomainException(
                    'Thanh toan COD khong co provider_ref.'
                );
            }
        } else {
            throw new DomainException(
                'Phuong thuc thanh toan khong hop le.'
            );
        }

        // Idempotency: khong ghi nhan lai giao dich.
        if ($payment['status'] === self::STATUS_PAID) {
            if (
                $payment['provider_ref'] !== $providerRef
            ) {
                throw new DomainException(
                    'Ma giao dich khong khop thanh toan da ghi nhan.'
                );
            }

            return false;
        }

        if ($order['status'] === Order::STATUS_CANCELLED) {
            throw new DomainException(
                'Khong ghi nhan thanh toan cho don da huy.'
            );
        }

        if (
            !in_array(
                $order['status'],
                [
                    Order::STATUS_PENDING,
                    Order::STATUS_CONFIRMED,
                    Order::STATUS_SHIPPING,
                    Order::STATUS_COMPLETED,
                ],
                true
            )
        ) {
            throw new DomainException(
                'Trang thai don hang khong hop le.'
            );
        }

        // COD chi duoc ghi nhan sau khi giao
        // hoac trong quy trinh hoan thanh don.
        if (
            $payment['method'] === self::METHOD_COD
            && !in_array(
                $order['status'],
                [
                    Order::STATUS_SHIPPING,
                    Order::STATUS_COMPLETED,
                ],
                true
            )
        ) {
            throw new DomainException(
                'Don COD chua den giai doan thu tien.'
            );
        }

        if (
            $payment['provider_ref'] !== null
            && $payment['provider_ref'] !== $providerRef
        ) {
            throw new DomainException(
                'Ma giao dich hien tai khong khop.'
            );
        }

        $this->assertTransition(
            $payment['status'],
            self::STATUS_PAID
        );

        return $this->persistStatus(
            $payment,
            self::STATUS_PAID,
            $providerRef
        );
    }

    /**
     * Ghi nhan thanh toan that bai.
     *
     * Chi danh cho VNPay va ket qua that bai
     * da duoc Service xac minh.
     */
    public function markFailed(
        int $orderId
    ): bool {
        $this->validateId($orderId);

        $this->requireTransaction();

        $this->lockOrder($orderId);

        $payment = $this->requirePaymentForUpdate(
            $orderId
        );

        if ($payment['method'] !== self::METHOD_VNPAY) {
            throw new DomainException(
                'Chi ghi nhan that bai cho VNPay.'
            );
        }

        if ($payment['status'] === self::STATUS_FAILED) {
            return false;
        }

        $this->assertTransition(
            $payment['status'],
            self::STATUS_FAILED
        );

        return $this->persistStatus(
            $payment,
            self::STATUS_FAILED,
            $payment['provider_ref']
        );
    }

    /**
     * Huy thanh toan chua thanh cong.
     *
     * Khong hoan tien va khong tu huy Order.
     */
    public function cancel(
        int $orderId
    ): bool {
        $this->validateId($orderId);

        $this->requireTransaction();

        $order = $this->lockOrder($orderId);

        $payment = $this->requirePaymentForUpdate(
            $orderId
        );

        if (
            $payment['status']
            === self::STATUS_CANCELLED
        ) {
            return false;
        }

        if ($order['status'] !== Order::STATUS_CANCELLED) {
            throw new DomainException(
                'Don hang phai duoc huy trong cung nghiep vu.'
            );
        }

        $this->assertTransition(
            $payment['status'],
            self::STATUS_CANCELLED
        );

        return $this->persistStatus(
            $payment,
            self::STATUS_CANCELLED,
            $payment['provider_ref']
        );
    }

    /**
     * Kiem tra don hang da thanh toan.
     *
     * Chi dung de doc hien trang.
     */
    public function isPaid(
        int $orderId
    ): bool {
        $payment = $this->findByOrderId(
            $orderId
        );

        return $payment !== null
            && $payment['status'] === self::STATUS_PAID;
    }

    /**
     * Chuyen VND sang vnp_Amount.
     *
     * Khong su dung float.
     */
    public static function toVnpayAmount(
        int $amount
    ): int {
        if (
            $amount <= 0
            || $amount > self::MAX_AMOUNT
            || $amount > intdiv(PHP_INT_MAX, 100)
        ) {
            throw new InvalidArgumentException(
                'So tien VNPay khong hop le.'
            );
        }

        return $amount * 100;
    }

    /**
     * Doi chieu vnp_Amount voi orders.total.
     *
     * Chap nhan int hoac chuoi so nguyen.
     */
    public static function matchesVnpayAmount(
        int $orderTotal,
        mixed $receivedAmount
    ): bool {
        if (
            $orderTotal <= 0
            || $orderTotal > self::MAX_AMOUNT
            || $orderTotal > intdiv(PHP_INT_MAX, 100)
        ) {
            return false;
        }

        if (
            !is_int($receivedAmount)
            && !is_string($receivedAmount)
        ) {
            return false;
        }

        $received = (string) $receivedAmount;

        if (
            strlen($received) > 32
            || !preg_match('/\A[0-9]+\z/', $received)
        ) {
            return false;
        }

        $received = ltrim($received, '0');

        return $received === (string)
            self::toVnpayAmount($orderTotal);
    }

    /**
     * Khoa Order va kiem tra ton tai.
     */
    private function lockOrder(
        int $orderId
    ): array {
        $orderModel = new Order($this->pdo);

        $order = $orderModel->lockForUpdate(
            $orderId
        );

        if ($order === null) {
            throw new DomainException(
                'Don hang khong ton tai.'
            );
        }

        return $order;
    }

    /**
     * Khoa Payment va bat buoc ton tai.
     */
    private function requirePaymentForUpdate(
        int $orderId
    ): array {
        $payment = $this->lockByOrderIdForUpdate(
            $orderId
        );

        if ($payment === null) {
            throw new DomainException(
                'Ban ghi thanh toan khong ton tai.'
            );
        }

        return $payment;
    }

    /**
     * Kiem tra quy tac chuyen trang thai.
     */
    private function assertTransition(
        ?string $currentStatus,
        string $newStatus
    ): void {
        if (
            $currentStatus === null
            || !self::canTransition(
                $currentStatus,
                $newStatus
            )
        ) {
            throw new DomainException(
                'Khong the chuyen trang thai thanh toan.'
            );
        }
    }

    /**
     * Cap nhat trang thai va ma giao dich.
     *
     * Chi goi sau khi da khoa Payment.
     */
    private function persistStatus(
        array $payment,
        string $newStatus,
        ?string $providerRef
    ): bool {
        $sql = '
            UPDATE payments

            SET
                status = :new_status,
                provider_ref = :provider_ref

            WHERE id = :id
                AND status = :current_status
        ';

        try {
            $statement = $this->execute(
                $sql,
                [
                    'new_status' => $newStatus,
                    'provider_ref' => $providerRef,
                    'id' => $payment['id'],
                    'current_status' => $payment['status'],
                ]
            );
        } catch (PDOException $exception) {
            $errorCode = (int) (
                $exception->errorInfo[1] ?? 0
            );

            if ($errorCode === 1062) {
                throw new DomainException(
                    'Ma giao dich da duoc su dung.',
                    0,
                    $exception
                );
            }

            throw $exception;
        }

        if ($statement->rowCount() !== 1) {
            throw new RuntimeException(
                'Cannot update payment status.'
            );
        }

        return true;
    }

    /**
     * Chuan hoa ma giao dich.
     *
     * Khong tu dong doi hoa/thuong.
     */
    private function normalizeProviderRef(
        string $providerRef
    ): string {
        $providerRef = trim($providerRef);

        if (
            strlen($providerRef)
                > self::MAX_PROVIDER_REF_LENGTH
            || !preg_match(
                '/\A[A-Za-z0-9][A-Za-z0-9._-]*\z/',
                $providerRef
            )
        ) {
            throw new InvalidArgumentException(
                'Ma giao dich khong hop le.'
            );
        }

        return $providerRef;
    }

    /**
     * Xay dung bo loc.
     */
    private function buildFilters(
        ?string $method,
        ?string $status,
        ?int $userId
    ): array {
        $conditions = [];

        $params = [];

        if ($method !== null) {
            $this->validateMethod($method);

            $conditions[] = 'p.method = :method';

            $params['method'] = $method;
        }

        if ($status !== null) {
            $this->validateStatus($status);

            $conditions[] = 'p.status = :status';

            $params['status'] = $status;
        }

        if ($userId !== null) {
            $this->validateId($userId);

            $conditions[] = 'o.user_id = :user_id';

            $params['user_id'] = $userId;
        }

        $where = $conditions === []
            ? ''
            : ' WHERE ' . implode(' AND ', $conditions);

        return [$where, $params];
    }

    /**
     * Chuan hoa du lieu tra ve.
     */
    private function hydrate(array $row): array
    {
        $integerFields = [
            'id',
            'order_id',
            'user_id',
            'subtotal',
            'discount',
            'amount',
        ];

        foreach ($integerFields as $field) {
            if (array_key_exists($field, $row)) {
                $row[$field] = (int) $row[$field];
            }
        }

        $row['is_paid'] =
            $row['status'] === self::STATUS_PAID;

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
     * Kiem tra phuong thuc thanh toan.
     */
    private function validateMethod(
        string $method
    ): void {
        if (!in_array($method, self::METHODS, true)) {
            throw new InvalidArgumentException(
                'Phuong thuc thanh toan khong hop le.'
            );
        }
    }

    /**
     * Kiem tra trang thai thanh toan.
     */
    private function validateStatus(
        string $status
    ): void {
        if (!in_array($status, self::STATUSES, true)) {
            throw new InvalidArgumentException(
                'Trang thai thanh toan khong hop le.'
            );
        }
    }

    /**
     * Kiem tra so tien VND.
     */
    private function validateAmount(
        int $amount
    ): void {
        if (
            $amount < 0
            || $amount > self::MAX_AMOUNT
        ) {
            throw new InvalidArgumentException(
                'So tien thanh toan khong hop le.'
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
