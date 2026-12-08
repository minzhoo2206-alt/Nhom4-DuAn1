<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use DomainException;
use InvalidArgumentException;
use PDO;
use PDOStatement;
use RuntimeException;

final class OrderStatusHistory
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_CONFIRMED = 'confirmed';

    public const STATUS_SHIPPING = 'shipping';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_CANCELLED = 'cancelled';

    private const STATUS_LABELS = [
        self::STATUS_PENDING => 'Chờ xác nhận',
        self::STATUS_CONFIRMED => 'Đã xác nhận',
        self::STATUS_SHIPPING => 'Đang giao hàng',
        self::STATUS_COMPLETED => 'Hoàn thành',
        self::STATUS_CANCELLED => 'Đã hủy',
    ];

    private PDO $pdo;

    /**
     * Khoi tao Model.
     *
     * Cho phep dung chung PDO voi OrderService.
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
                h.id,
                h.order_id,
                h.status,
                h.created_at,

                o.user_id,
                o.status AS order_status

            FROM order_status_histories AS h

            INNER JOIN orders AS o
                ON o.id = h.order_id
        ';
    }

    /**
     * Lay toan bo lich su.
     *
     * Chi nen dung cho du lieu nho.
     */
    public function getAll(): array
    {
        $sql = $this->baseSelect() . '
            ORDER BY h.id DESC
        ';

        return $this->fetchMany($sql);
    }

    /**
     * Lay lich su co phan trang va bo loc.
     */
    public function getPaginated(
        int $limit = 20,
        int $offset = 0,
        ?int $orderId = null,
        ?string $status = null,
        ?int $userId = null
    ): array {
        $limit = max(1, min(100, $limit));

        $offset = max(0, $offset);

        [$where, $params] = $this->buildFilters(
            $orderId,
            $status,
            $userId
        );

        $sql = $this->baseSelect()
            . $where
            . '
                ORDER BY h.id DESC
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
     * Tim ban ghi lich su theo ID.
     */
    public function findById(int $id): ?array
    {
        $this->validateId($id);

        $sql = $this->baseSelect() . '
            WHERE h.id = :id
            LIMIT 1
        ';

        return $this->fetchOne(
            $sql,
            ['id' => $id]
        );
    }

    /**
     * Lay lich su cua mot don hang.
     *
     * Sap xep tu cu nhat den moi nhat.
     */
    public function findByOrderId(
        int $orderId
    ): array {
        $this->validateId($orderId);

        $sql = $this->baseSelect() . '
            WHERE h.order_id = :order_id

            ORDER BY h.id ASC
        ';

        return $this->fetchMany(
            $sql,
            ['order_id' => $orderId]
        );
    }

    /**
     * Lay lich su theo quyen so huu.
     *
     * Khong tra ve du lieu cua khach hang khac.
     */
    public function findByOrderIdAndUserId(
        int $orderId,
        int $userId
    ): array {
        $this->validateId($orderId);

        $this->validateId($userId);

        $sql = $this->baseSelect() . '
            WHERE h.order_id = :order_id
                AND o.user_id = :user_id

            ORDER BY h.id ASC
        ';

        return $this->fetchMany(
            $sql,
            [
                'order_id' => $orderId,
                'user_id' => $userId,
            ]
        );
    }

    /**
     * Lay ban ghi moi nhat.
     */
    public function getLatestByOrderId(
        int $orderId
    ): ?array {
        $this->validateId($orderId);

        $sql = $this->baseSelect() . '
            WHERE h.order_id = :order_id

            ORDER BY h.id DESC

            LIMIT 1
        ';

        return $this->fetchOne(
            $sql,
            ['order_id' => $orderId]
        );
    }

    /**
     * Lay ban ghi dau tien.
     */
    public function getFirstByOrderId(
        int $orderId
    ): ?array {
        $this->validateId($orderId);

        $sql = $this->baseSelect() . '
            WHERE h.order_id = :order_id

            ORDER BY h.id ASC

            LIMIT 1
        ';

        return $this->fetchOne(
            $sql,
            ['order_id' => $orderId]
        );
    }

    /**
     * Kiem tra don hang da co lich su.
     */
    public function hasHistory(
        int $orderId
    ): bool {
        return $this->count($orderId) > 0;
    }

    /**
     * Kiem tra don hang tung trai qua trang thai.
     */
    public function hasStatus(
        int $orderId,
        string $status
    ): bool {
        return $this->count(
            $orderId,
            $status
        ) > 0;
    }

    /**
     * Dem lich su theo bo loc.
     */
    public function count(
        ?int $orderId = null,
        ?string $status = null,
        ?int $userId = null
    ): int {
        [$where, $params] = $this->buildFilters(
            $orderId,
            $status,
            $userId
        );

        $sql = '
            SELECT COUNT(*)

            FROM order_status_histories AS h

            INNER JOIN orders AS o
                ON o.id = h.order_id
        ' . $where;

        return (int) $this->execute(
            $sql,
            $params
        )->fetchColumn();
    }

    /**
     * Chuan bi du lieu Timeline.
     *
     * Neu co userId, chi tra ve lich su
     * thuoc quyen so huu cua user do.
     *
     * userId null chi dung cho Admin
     * hoac Service noi bo da phan quyen.
     */
    public function getTimeline(
        int $orderId,
        ?int $userId = null
    ): array {
        $histories = $userId === null
            ? $this->findByOrderId($orderId)
            : $this->findByOrderIdAndUserId(
                $orderId,
                $userId
            );

        $timeline = [];

        $previousStatus = null;

        $lastIndex = count($histories) - 1;

        foreach ($histories as $index => $history) {
            $timeline[] = [
                'id' => $history['id'],

                'order_id' => $history['order_id'],

                'status' => $history['status'],

                'status_label' =>
                    $history['status_label'],

                'previous_status' =>
                    $previousStatus,

                'created_at' =>
                    $history['created_at'],

                'is_first' =>
                    $index === 0,

                'is_latest' =>
                    $index === $lastIndex,

                'is_current' =>
                    $index === $lastIndex
                    && $history['status']
                        === $history['order_status'],
            ];

            $previousStatus = $history['status'];
        }

        return $timeline;
    }

    /**
     * Khoa ban ghi lich su moi nhat.
     *
     * Phai khoa Order truoc khi goi.
     */
    public function lockLatestForUpdate(
        int $orderId
    ): ?array {
        $this->validateId($orderId);

        $this->requireTransaction();

        $sql = '
            SELECT
                id,
                order_id,
                status,
                created_at

            FROM order_status_histories

            WHERE order_id = :order_id

            ORDER BY id DESC

            LIMIT 1

            FOR UPDATE
        ';

        return $this->fetchOne(
            $sql,
            ['order_id' => $orderId]
        );
    }

    /**
     * Ghi nhan lich su trang thai.
     *
     * Phai nam trong Transaction cua Service.
     *
     * Tra ve ID ban ghi moi.
     *
     * Neu trang thai da duoc ghi nhan,
     * tra ve ID ban ghi hien tai.
     */
    public function create(
        int $orderId,
        string $status
    ): int {
        $this->validateId($orderId);

        $this->validateStatus($status);

        $this->requireTransaction();

        // Luon khoa Order truoc History.
        $order = $this->lockOrder($orderId);

        if ($order['status'] !== $status) {
            throw new DomainException(
                'Trang thai lich su khong khop don hang.'
            );
        }

        $latest = $this->lockLatestForUpdate(
            $orderId
        );

        if ($latest === null) {
            if ($status !== self::STATUS_PENDING) {
                throw new DomainException(
                    'Lich su dau tien phai la pending.'
                );
            }
        } else {
            $previousStatus = $latest['status'];

            $this->validateStatus($previousStatus);

            // Idempotency:
            // Khong tao ban ghi trung lien tiep.
            if ($previousStatus === $status) {
                return $latest['id'];
            }

            // Dung chung quy tac cua Order Model.
            if (!Order::canTransition(
                $previousStatus,
                $status
            )) {
                throw new DomainException(
                    'Chuyen trang thai lich su khong hop le.'
                );
            }
        }

        $sql = '
            INSERT INTO order_status_histories (
                order_id,
                status
            ) VALUES (
                :order_id,
                :status
            )
        ';

        $this->execute(
            $sql,
            [
                'order_id' => $orderId,
                'status' => $status,
            ]
        );

        $id = (int) $this->pdo->lastInsertId();

        if ($id <= 0) {
            throw new RuntimeException(
                'Cannot determine history ID.'
            );
        }

        return $id;
    }

    /**
     * Kiem tra trang thai hop le.
     */
    public static function isValidStatus(
        string $status
    ): bool {
        return array_key_exists(
            $status,
            self::STATUS_LABELS
        );
    }

    /**
     * Chuyen trang thai sang tieng Viet.
     *
     * Trang thai khong hop le se duoc hien thi
     * ro rang, khong tu dong coi la pending.
     */
    public static function getStatusLabel(
        string $status
    ): string {
        return self::STATUS_LABELS[$status]
            ?? 'Không xác định';
    }

    /**
     * Khoa Order va kiem tra ton tai.
     */
    private function lockOrder(
        int $orderId
    ): array {
        $sql = '
            SELECT
                id,
                user_id,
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
            throw new DomainException(
                'Don hang khong ton tai.'
            );
        }

        return $row;
    }

    /**
     * Xay dung bo loc.
     */
    private function buildFilters(
        ?int $orderId,
        ?string $status,
        ?int $userId
    ): array {
        $conditions = [];

        $params = [];

        if ($orderId !== null) {
            $this->validateId($orderId);

            $conditions[] =
                'h.order_id = :order_id';

            $params['order_id'] = $orderId;
        }

        if ($status !== null) {
            $this->validateStatus($status);

            $conditions[] =
                'h.status = :status';

            $params['status'] = $status;
        }

        if ($userId !== null) {
            $this->validateId($userId);

            $conditions[] =
                'o.user_id = :user_id';

            $params['user_id'] = $userId;
        }

        $where = $conditions === []
            ? ''
            : ' WHERE ' . implode(
                ' AND ',
                $conditions
            );

        return [$where, $params];
    }

    /**
     * Chuan hoa du lieu.
     */
    private function hydrate(
        array $row
    ): array {
        $row['id'] = (int) $row['id'];

        $row['order_id'] =
            (int) $row['order_id'];

        if (array_key_exists('user_id', $row)) {
            $row['user_id'] =
                (int) $row['user_id'];
        }

        $row['status_label'] =
            self::getStatusLabel($row['status']);

        $row['is_valid_status'] =
            self::isValidStatus($row['status']);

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
            fn (array $row): array =>
                $this->hydrate($row),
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
     * Kiem tra trang thai.
     */
    private function validateStatus(
        string $status
    ): void {
        if (!self::isValidStatus($status)) {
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
