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

final class OrderItem
{
    public const MAX_PRICE = 99999999999999;

    public const MAX_QUANTITY = 4294967295;

    public const MAX_SNAPSHOT_LENGTH = 255;

    private PDO $pdo;

    /**
     * Khoi tao Model.
     *
     * Cho phep dung chung PDO voi CheckoutService.
     */
    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::getConnection();
    }

    /**
     * Cau truy van co so.
     *
     * Snapshot la du lieu lich su.
     * Cac truong current_* la du lieu hien tai.
     */
    private function baseSelect(): string
    {
        return '
            SELECT
                oi.id,
                oi.order_id,
                oi.variant_id,
                oi.name_snapshot,
                oi.price,
                oi.quantity,
                oi.created_at,

                o.user_id,
                o.status AS order_status,

                v.product_id,
                v.sku AS current_sku,
                v.color AS current_color,
                v.storage AS current_storage,
                v.price AS current_price,
                v.stock AS current_stock,
                v.active AS current_variant_active,

                p.name AS current_product_name,
                p.slug AS current_product_slug,
                p.active AS current_product_active

            FROM order_items AS oi

            INNER JOIN orders AS o
                ON o.id = oi.order_id

            INNER JOIN product_variants AS v
                ON v.id = oi.variant_id

            INNER JOIN products AS p
                ON p.id = v.product_id
        ';
    }

    /**
     * Lay toan bo chi tiet don hang.
     *
     * Chi nen dung cho du lieu nho.
     */
    public function getAll(): array
    {
        $sql = $this->baseSelect() . '
            ORDER BY oi.id DESC
        ';

        return $this->fetchMany($sql);
    }

    /**
     * Lay danh sach co phan trang.
     */
    public function getPaginated(
        int $limit = 20,
        int $offset = 0,
        ?int $orderId = null
    ): array {
        $limit = max(1, min(100, $limit));

        $offset = max(0, $offset);

        $sql = $this->baseSelect();

        $params = [];

        if ($orderId !== null) {
            $this->validateId($orderId);

            $sql .= ' WHERE oi.order_id = :order_id';

            $params['order_id'] = $orderId;
        }

        $sql .= '
            ORDER BY oi.id DESC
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
     * Tim chi tiet don hang theo ID.
     */
    public function findById(int $id): ?array
    {
        $this->validateId($id);

        $sql = $this->baseSelect() . '
            WHERE oi.id = :id
            LIMIT 1
        ';

        return $this->fetchOne(
            $sql,
            ['id' => $id]
        );
    }

    /**
     * Lay tat ca san pham trong mot don hang.
     */
    public function findByOrderId(
        int $orderId
    ): array {
        $this->validateId($orderId);

        $sql = $this->baseSelect() . '
            WHERE oi.order_id = :order_id
            ORDER BY oi.id ASC
        ';

        return $this->fetchMany(
            $sql,
            ['order_id' => $orderId]
        );
    }

    /**
     * Tim bien the trong mot don hang.
     */
    public function findByOrderAndVariant(
        int $orderId,
        int $variantId
    ): ?array {
        $this->validateId($orderId);

        $this->validateId($variantId);

        $sql = $this->baseSelect() . '
            WHERE oi.order_id = :order_id
                AND oi.variant_id = :variant_id
            ORDER BY oi.id ASC
            LIMIT 1
        ';

        return $this->fetchOne(
            $sql,
            [
                'order_id' => $orderId,
                'variant_id' => $variantId,
            ]
        );
    }

    /**
     * Lay chi tiet don hang theo chu so huu.
     *
     * Dung cho Customer Controller.
     */
    public function findByOrderIdAndUserId(
        int $orderId,
        int $userId
    ): array {
        $this->validateId($orderId);

        $this->validateId($userId);

        $sql = $this->baseSelect() . '
            WHERE oi.order_id = :order_id
                AND o.user_id = :user_id
            ORDER BY oi.id ASC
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
     * Kiem tra chi tiet thuoc ve don hang.
     */
    public function belongsToOrder(
        int $id,
        int $orderId
    ): bool {
        $this->validateId($id);

        $this->validateId($orderId);

        $sql = '
            SELECT 1

            FROM order_items

            WHERE id = :id
                AND order_id = :order_id

            LIMIT 1
        ';

        return $this->execute(
            $sql,
            [
                'id' => $id,
                'order_id' => $orderId,
            ]
        )->fetchColumn() !== false;
    }

    /**
     * Dem so dong san pham.
     */
    public function count(
        ?int $orderId = null
    ): int {
        $sql = '
            SELECT COUNT(*)
            FROM order_items
        ';

        $params = [];

        if ($orderId !== null) {
            $this->validateId($orderId);

            $sql .= ' WHERE order_id = :order_id';

            $params['order_id'] = $orderId;
        }

        return (int) $this->execute(
            $sql,
            $params
        )->fetchColumn();
    }

    /**
     * Tong so luong san pham trong don hang.
     */
    public function getTotalQuantity(
        int $orderId
    ): int {
        return $this->getSummary(
            $orderId
        )['total_quantity'];
    }

    /**
     * Tong tien san pham trong don hang.
     *
     * Khong bao gom coupon.
     */
    public function getSubtotal(
        int $orderId
    ): int {
        return $this->getSummary(
            $orderId
        )['subtotal'];
    }

    /**
     * Thong ke chi tiet don hang.
     */
    public function getSummary(
        int $orderId
    ): array {
        $this->validateId($orderId);

        $sql = '
            SELECT
                COUNT(*) AS item_count,

                COALESCE(
                    SUM(quantity),
                    0
                ) AS total_quantity,

                COALESCE(
                    SUM(price * quantity),
                    0
                ) AS subtotal

            FROM order_items

            WHERE order_id = :order_id
        ';

        $row = $this->execute(
            $sql,
            ['order_id' => $orderId]
        )->fetch(PDO::FETCH_ASSOC);

        if ($row === false) {
            throw new RuntimeException(
                'Cannot load order item summary.'
            );
        }

        return [
            'item_count' => $this->parseUnsignedInteger(
                $row['item_count'],
                PHP_INT_MAX
            ),

            'total_quantity' => $this->parseUnsignedInteger(
                $row['total_quantity'],
                PHP_INT_MAX
            ),

            'subtotal' => $this->parseUnsignedInteger(
                $row['subtotal'],
                self::MAX_PRICE
            ),
        ];
    }

    /**
     * Tao chi tiet don hang.
     *
     * Chi goi trong CheckoutService.
     *
     * $price phai la gia da duoc Service
     * doc tu Database va khoa trong Transaction.
     *
     * Model kiem tra lai gia hien tai.
     *
     * Khong tu tru kho hoac commit.
     */
    public function create(
        int $orderId,
        int $variantId,
        int $price,
        int $quantity
    ): int {
        $this->validateId($orderId);

        $this->validateId($variantId);

        $this->requireTransaction();

        $lineTotal = self::calculateLineTotal(
            $price,
            $quantity
        );

        // Khoa don hang truoc.
        $orderModel = new Order($this->pdo);

        $order = $orderModel->lockForUpdate(
            $orderId
        );

        if ($order === null) {
            throw new DomainException(
                'Don hang khong ton tai.'
            );
        }

        if ($order['status'] !== Order::STATUS_PENDING) {
            throw new DomainException(
                'Chi duoc them san pham vao don dang cho.'
            );
        }

        // Kiem tra trung bien the va tong tien
        // bang locking read.
        $existingItems = $this->lockOrderItems(
            $orderId
        );

        $currentSubtotal = 0;

        foreach ($existingItems as $item) {
            if ((int) $item['variant_id'] === $variantId) {
                throw new DomainException(
                    'Bien the da ton tai trong don hang.'
                );
            }

            $existingTotal = self::calculateLineTotal(
                (int) $item['price'],
                (int) $item['quantity']
            );

            if (
                $existingTotal
                > self::MAX_PRICE - $currentSubtotal
            ) {
                throw new RuntimeException(
                    'Existing order subtotal overflow.'
                );
            }

            $currentSubtotal += $existingTotal;
        }

        $orderSubtotal = (int) $order['subtotal'];

        if (
            $orderSubtotal <= 0
            || $orderSubtotal > self::MAX_PRICE
        ) {
            throw new RuntimeException(
                'Invalid order subtotal.'
            );
        }

        if (
            $currentSubtotal > $orderSubtotal
            || $lineTotal > $orderSubtotal - $currentSubtotal
        ) {
            throw new DomainException(
                'Tong tien chi tiet vuot tong tien don hang.'
            );
        }

        // Khoa bien the va doc du lieu hien tai.
        $variant = $this->lockVariant(
            $variantId
        );

        if ($variant === null) {
            throw new DomainException(
                'Bien the khong ton tai.'
            );
        }

        if ((int) $variant['active'] !== 1) {
            throw new DomainException(
                'Bien the da ngung kinh doanh.'
            );
        }

        if ((int) $variant['stock'] < $quantity) {
            throw new DomainException(
                'So luong ton kho khong du.'
            );
        }

        if ((int) $variant['price'] !== $price) {
            throw new DomainException(
                'Gia san pham da thay doi.'
            );
        }

        // Khoa doc san pham cha.
        $product = $this->lockProduct(
            (int) $variant['product_id']
        );

        if (
            $product === null
            || (int) $product['active'] !== 1
        ) {
            throw new DomainException(
                'San pham da ngung kinh doanh.'
            );
        }

        // Tao snapshot tu Database, khong tu frontend.
        $nameSnapshot = self::buildNameSnapshot(
            $product['name'],
            $variant['color'],
            $variant['storage']
        );

        $sql = '
            INSERT INTO order_items (
                order_id,
                variant_id,
                name_snapshot,
                price,
                quantity
            ) VALUES (
                :order_id,
                :variant_id,
                :name_snapshot,
                :price,
                :quantity
            )
        ';

        try {
            $this->execute(
                $sql,
                [
                    'order_id' => $orderId,
                    'variant_id' => $variantId,
                    'name_snapshot' => $nameSnapshot,
                    'price' => $price,
                    'quantity' => $quantity,
                ]
            );
        } catch (PDOException $exception) {
            $errorCode = (int) (
                $exception->errorInfo[1] ?? 0
            );

            if ($errorCode === 1452) {
                throw new DomainException(
                    'Don hang hoac bien the khong ton tai.',
                    0,
                    $exception
                );
            }

            if ($errorCode === 1062) {
                throw new DomainException(
                    'Chi tiet don hang bi trung lap.',
                    0,
                    $exception
                );
            }

            throw $exception;
        }

        $id = (int) $this->pdo->lastInsertId();

        if ($id <= 0) {
            throw new RuntimeException(
                'Cannot determine order item ID.'
            );
        }

        return $id;
    }

    /**
     * Tao snapshot ten san pham va bien the.
     *
     * Giu mau sac va dung luong.
     * Rut gon ten san pham neu vuot VARCHAR(255).
     */
    public static function buildNameSnapshot(
        string $productName,
        string $color,
        string $storage
    ): string {
        $productName = self::normalizeText(
            $productName,
            200
        );

        $color = self::normalizeText(
            $color,
            80
        );

        $storage = self::normalizeText(
            $storage,
            40
        );

        $suffix = ' | ' . $color . ' | ' . $storage;

        $availableLength = self::MAX_SNAPSHOT_LENGTH
            - mb_strlen($suffix, 'UTF-8');

        if ($availableLength <= 0) {
            throw new InvalidArgumentException(
                'Snapshot suffix is too long.'
            );
        }

        if (
            mb_strlen($productName, 'UTF-8')
            > $availableLength
        ) {
            if ($availableLength === 1) {
                $productName = '…';
            } else {
                $productName = mb_substr(
                    $productName,
                    0,
                    $availableLength - 1,
                    'UTF-8'
                ) . '…';
            }
        }

        return $productName . $suffix;
    }

    /**
     * Tinh thanh tien an toan.
     *
     * Kiem tra tran so truoc khi nhan.
     */
    public static function calculateLineTotal(
        int $price,
        int $quantity
    ): int {
        if (
            $price < 0
            || $price > self::MAX_PRICE
        ) {
            throw new InvalidArgumentException(
                'Don gia khong hop le.'
            );
        }

        if (
            $quantity <= 0
            || $quantity > self::MAX_QUANTITY
        ) {
            throw new InvalidArgumentException(
                'So luong khong hop le.'
            );
        }

        if (
            $price > intdiv(
                self::MAX_PRICE,
                $quantity
            )
        ) {
            throw new InvalidArgumentException(
                'Thanh tien vuot gioi han cho phep.'
            );
        }

        return $price * $quantity;
    }

    /**
     * Khoa cac chi tiet cua don hang.
     *
     * Goi sau khi da khoa orders.
     */
    private function lockOrderItems(
        int $orderId
    ): array {
        $sql = '
            SELECT
                id,
                variant_id,
                price,
                quantity

            FROM order_items

            WHERE order_id = :order_id

            ORDER BY id ASC

            FOR UPDATE
        ';

        return $this->execute(
            $sql,
            ['order_id' => $orderId]
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Khoa bien the de kiem tra gia va ton kho.
     */
    private function lockVariant(
        int $variantId
    ): ?array {
        $sql = '
            SELECT
                id,
                product_id,
                color,
                storage,
                price,
                stock,
                active

            FROM product_variants

            WHERE id = :id

            LIMIT 1

            FOR UPDATE
        ';

        $row = $this->execute(
            $sql,
            ['id' => $variantId]
        )->fetch(PDO::FETCH_ASSOC);

        return $row === false
            ? null
            : $row;
    }

    /**
     * Khoa doc san pham cha.
     */
    private function lockProduct(
        int $productId
    ): ?array {
        $sql = '
            SELECT
                id,
                name,
                active

            FROM products

            WHERE id = :id

            LIMIT 1

            LOCK IN SHARE MODE
        ';

        $row = $this->execute(
            $sql,
            ['id' => $productId]
        )->fetch(PDO::FETCH_ASSOC);

        return $row === false
            ? null
            : $row;
    }

    /**
     * Chuan hoa chuoi UTF-8.
     */
    private static function normalizeText(
        string $value,
        int $maxLength
    ): string {
        $value = trim($value);

        if (
            $value === ''
            || !mb_check_encoding($value, 'UTF-8')
            || mb_strlen($value, 'UTF-8') > $maxLength
            || preg_match('/[\x00-\x1F\x7F]/', $value)
        ) {
            throw new InvalidArgumentException(
                'Invalid snapshot text.'
            );
        }

        return $value;
    }

    /**
     * Doc so nguyen khong am tu Database.
     *
     * Tranh ep kieu lam mat gia tri khi tran so.
     */
    private function parseUnsignedInteger(
        mixed $value,
        int $maximum
    ): int {
        if (
            !is_int($value)
            && !is_string($value)
        ) {
            throw new RuntimeException(
                'Invalid database integer.'
            );
        }

        $value = (string) $value;

        if (!preg_match('/\A[0-9]+\z/', $value)) {
            throw new RuntimeException(
                'Invalid unsigned integer.'
            );
        }

        $value = ltrim($value, '0');

        if ($value === '') {
            return 0;
        }

        $max = (string) $maximum;

        if (
            strlen($value) > strlen($max)
            || (
                strlen($value) === strlen($max)
                && strcmp($value, $max) > 0
            )
        ) {
            throw new RuntimeException(
                'Database integer overflow.'
            );
        }

        return (int) $value;
    }

    /**
     * Chuan hoa du lieu tra ve.
     */
    private function hydrate(array $row): array
    {
        $integerFields = [
            'id',
            'order_id',
            'variant_id',
            'user_id',
            'product_id',
            'price',
            'quantity',
            'current_price',
            'current_stock',
            'current_variant_active',
            'current_product_active',
        ];

        foreach ($integerFields as $field) {
            if (array_key_exists($field, $row)) {
                $row[$field] = $this->parseUnsignedInteger(
                    $row[$field],
                    PHP_INT_MAX
                );
            }
        }

        $row['line_total'] = self::calculateLineTotal(
            $row['price'],
            $row['quantity']
        );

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
