<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use DomainException;
use InvalidArgumentException;
use PDO;
use RuntimeException;
use Throwable;

final class CartItem
{
    public const MAX_QUANTITY = 4294967295;

    private PDO $pdo;

    private Cart $cartModel;

    private ProductVariant $variantModel;

    /**
     * Khoi tao Model va dung chung PDO.
     */
    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::getConnection();

        $this->cartModel = new Cart($this->pdo);

        $this->variantModel = new ProductVariant(
            $this->pdo
        );
    }

    /**
     * Cau truy van co so.
     *
     * Gia ban va ton kho duoc lay truc tiep
     * tu product_variants.
     */
    private function baseSelect(): string
    {
        return '
            SELECT
                ci.id,
                ci.cart_id,
                ci.variant_id,
                ci.quantity,
                ci.created_at,

                v.product_id,
                v.sku,
                v.color,
                v.storage,
                v.price,
                v.stock,
                v.active AS variant_active,

                p.name AS product_name,
                p.slug AS product_slug,
                p.active AS product_active,

                (
                    SELECT pi.path
                    FROM product_images AS pi
                    WHERE pi.product_id = p.id
                    ORDER BY pi.id ASC
                    LIMIT 1
                ) AS thumbnail

            FROM cart_items AS ci

            INNER JOIN product_variants AS v
                ON v.id = ci.variant_id

            INNER JOIN products AS p
                ON p.id = v.product_id
        ';
    }

    /**
     * Tim chi tiet gio hang theo ID.
     *
     * Chi dung noi bo.
     */
    public function findById(int $id): ?array
    {
        $this->validateId($id);

        $sql = $this->baseSelect() . '
            WHERE ci.id = :id
            LIMIT 1
        ';

        return $this->fetchOne(
            $sql,
            ['id' => $id]
        );
    }

    /**
     * Lay tat ca san pham trong gio hang.
     *
     * Bao gom ca san pham het hang hoac
     * da ngung kinh doanh.
     */
    public function findByCartId(
        int $cartId
    ): array {
        $this->validateId($cartId);

        $sql = $this->baseSelect() . '
            WHERE ci.cart_id = :cart_id
            ORDER BY ci.id ASC
        ';

        return $this->fetchMany(
            $sql,
            ['cart_id' => $cartId]
        );
    }

    /**
     * Tim bien the trong mot gio hang.
     */
    public function findByCartAndVariant(
        int $cartId,
        int $variantId
    ): ?array {
        $this->validateId($cartId);

        $this->validateId($variantId);

        $sql = $this->baseSelect() . '
            WHERE ci.cart_id = :cart_id
              AND ci.variant_id = :variant_id
            LIMIT 1
        ';

        return $this->fetchOne(
            $sql,
            [
                'cart_id' => $cartId,
                'variant_id' => $variantId,
            ]
        );
    }

    /**
     * Tim chi tiet gio hang thuoc ve user.
     */
    public function findOwnedById(
        int $id,
        int $userId
    ): ?array {
        $this->validateId($id);

        $this->validateId($userId);

        $sql = $this->baseSelect() . '
            INNER JOIN carts AS c
                ON c.id = ci.cart_id

            WHERE ci.id = :id
              AND c.user_id = :user_id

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
     * Them bien the vao gio hang.
     *
     * Neu da ton tai thi cong don so luong.
     *
     * Tra ve ID cua cart item.
     */
    public function add(
        int $cartId,
        int $variantId,
        int $quantity = 1
    ): int {
        $this->validateId($cartId);

        $this->validateId($variantId);

        $this->validateQuantity($quantity);

        return $this->runAtomic(
            function () use (
                $cartId,
                $variantId,
                $quantity
            ): int {
                $this->requireCartLock($cartId);

                $existing = $this->lockItemByVariant(
                    $cartId,
                    $variantId
                );

                $currentQuantity = $existing === null
                    ? 0
                    : (int) $existing['quantity'];

                $newQuantity = $currentQuantity
                    + $quantity;

                $this->validateQuantity(
                    $newQuantity
                );

                $this->requirePurchasableVariant(
                    $variantId,
                    $newQuantity
                );

                if ($existing !== null) {
                    $this->writeQuantity(
                        (int) $existing['id'],
                        $cartId,
                        $newQuantity
                    );

                    return (int) $existing['id'];
                }

                $sql = '
                    INSERT INTO cart_items (
                        cart_id,
                        variant_id,
                        quantity
                    ) VALUES (
                        :cart_id,
                        :variant_id,
                        :quantity
                    )
                ';

                $this->execute(
                    $sql,
                    [
                        'cart_id' => $cartId,
                        'variant_id' => $variantId,
                        'quantity' => $quantity,
                    ]
                );

                $id = (int) $this->pdo
                    ->lastInsertId();

                if ($id <= 0) {
                    throw new RuntimeException(
                        'Cannot determine cart item ID.'
                    );
                }

                return $id;
            }
        );
    }

    /**
     * Cap nhat so luong cua mot cart item.
     *
     * So luong moi thay the so luong cu.
     * Khong chap nhan quantity = 0.
     */
    public function updateQuantity(
        int $id,
        int $cartId,
        int $quantity
    ): bool {
        $this->validateId($id);

        $this->validateId($cartId);

        $this->validateQuantity($quantity);

        return $this->runAtomic(
            function () use (
                $id,
                $cartId,
                $quantity
            ): bool {
                $this->requireCartLock($cartId);

                $item = $this->lockItemById(
                    $id,
                    $cartId
                );

                if ($item === null) {
                    return false;
                }

                $currentQuantity = (int) (
                    $item['quantity']
                );

                /*
                 * Cho phep giam so luong ngay ca
                 * khi san pham da het hang.
                 *
                 * Chi kiem tra kha nang mua
                 * khi tang so luong.
                 */
                if ($quantity > $currentQuantity) {
                    $this->requirePurchasableVariant(
                        (int) $item['variant_id'],
                        $quantity
                    );
                }

                if ($quantity === $currentQuantity) {
                    return true;
                }

                $this->writeQuantity(
                    $id,
                    $cartId,
                    $quantity
                );

                return true;
            }
        );
    }

    /**
     * Xoa mot san pham khoi gio hang.
     */
    public function delete(
        int $id,
        int $cartId
    ): bool {
        $this->validateId($id);

        $this->validateId($cartId);

        return $this->runAtomic(
            function () use (
                $id,
                $cartId
            ): bool {
                $this->requireCartLock($cartId);

                $sql = '
                    DELETE FROM cart_items
                    WHERE id = :id
                      AND cart_id = :cart_id
                ';

                $statement = $this->execute(
                    $sql,
                    [
                        'id' => $id,
                        'cart_id' => $cartId,
                    ]
                );

                return $statement->rowCount() === 1;
            }
        );
    }

    /**
     * Xoa tat ca san pham trong gio hang.
     *
     * Khong xoa ban ghi carts.
     *
     * Tra ve so dong da xoa.
     */
    public function clear(int $cartId): int
    {
        $this->validateId($cartId);

        return $this->runAtomic(
            function () use ($cartId): int {
                $this->requireCartLock($cartId);

                $sql = '
                    DELETE FROM cart_items
                    WHERE cart_id = :cart_id
                ';

                $statement = $this->execute(
                    $sql,
                    ['cart_id' => $cartId]
                );

                return $statement->rowCount();
            }
        );
    }

    /**
     * Dem so dong san pham trong gio hang.
     */
    public function countItems(int $cartId): int
    {
        $this->validateId($cartId);

        $sql = '
            SELECT COUNT(*)
            FROM cart_items
            WHERE cart_id = :cart_id
        ';

        return (int) $this->execute(
            $sql,
            ['cart_id' => $cartId]
        )->fetchColumn();
    }

    /**
     * Tinh tong so luong san pham.
     */
    public function getTotalQuantity(
        int $cartId
    ): int {
        return $this->getSummary(
            $cartId
        )['total_quantity'];
    }

    /**
     * Tinh tong tien cua cac dong trong gio.
     *
     * Bao gom ca dong khong con kha dung.
     * Checkout phai kiem tra can_checkout.
     */
    public function getSubtotal(int $cartId): int
    {
        return $this->getSummary(
            $cartId
        )['subtotal'];
    }

    /**
     * Tong hop thong tin gio hang.
     *
     * Khong ap dung coupon hay phi van chuyen.
     */
    public function getSummary(int $cartId): array
    {
        $this->validateId($cartId);

        $items = $this->findByCartId($cartId);

        $totalQuantity = 0;

        $subtotal = 0;

        $availableSubtotal = 0;

        $unavailableCount = 0;

        foreach ($items as $item) {
            $totalQuantity = $this->safeAdd(
                $totalQuantity,
                $item['quantity']
            );

            $subtotal = $this->safeAdd(
                $subtotal,
                $item['line_total']
            );

            if ($item['is_available']) {
                $availableSubtotal = $this->safeAdd(
                    $availableSubtotal,
                    $item['line_total']
                );
            } else {
                $unavailableCount++;
            }
        }

        return [
            'cart_id' => $cartId,
            'items' => $items,
            'item_count' => count($items),
            'total_quantity' => $totalQuantity,
            'subtotal' => $subtotal,
            'available_subtotal' => $availableSubtotal,
            'unavailable_count' => $unavailableCount,
            'is_empty' => $items === [],
            'can_checkout' => $items !== []
                && $unavailableCount === 0,
        ];
    }

    /**
     * Khoa cac dong chi tiet gio hang.
     *
     * Bat buoc co Transaction.
     * Khoa carts truoc cart_items.
     *
     * Chi tra ve cac cot goc cua cart_items.
     */
    public function lockByCartIdForUpdate(
        int $cartId
    ): array {
        $this->validateId($cartId);

        $this->requireTransaction();

        $this->requireCartLock($cartId);

        $sql = '
            SELECT
                id,
                cart_id,
                variant_id,
                quantity,
                created_at
            FROM cart_items
            WHERE cart_id = :cart_id
            ORDER BY id ASC
            FOR UPDATE
        ';

        $rows = $this->execute(
            $sql,
            ['cart_id' => $cartId]
        )->fetchAll(PDO::FETCH_ASSOC);

        return array_map(
            fn (array $row): array => [
                'id' => (int) $row['id'],
                'cart_id' => (int) $row['cart_id'],
                'variant_id' => (int) $row['variant_id'],
                'quantity' => (int) $row['quantity'],
                'created_at' => (string) $row['created_at'],
            ],
            $rows
        );
    }

    /**
     * Khoa gio hang va kiem tra ton tai.
     */
    private function requireCartLock(
        int $cartId
    ): void {
        $this->requireTransaction();

        if (
            $this->cartModel->lockForUpdate(
                $cartId
            ) === null
        ) {
            throw new DomainException(
                'Gio hang khong ton tai.'
            );
        }
    }

    /**
     * Khoa cart item theo ID va cart ID.
     */
    private function lockItemById(
        int $id,
        int $cartId
    ): ?array {
        $this->requireTransaction();

        $sql = '
            SELECT
                id,
                cart_id,
                variant_id,
                quantity
            FROM cart_items
            WHERE id = :id
              AND cart_id = :cart_id
            LIMIT 1
            FOR UPDATE
        ';

        $row = $this->execute(
            $sql,
            [
                'id' => $id,
                'cart_id' => $cartId,
            ]
        )->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : $row;
    }

    /**
     * Khoa cart item theo bien the.
     */
    private function lockItemByVariant(
        int $cartId,
        int $variantId
    ): ?array {
        $this->requireTransaction();

        $sql = '
            SELECT
                id,
                cart_id,
                variant_id,
                quantity
            FROM cart_items
            WHERE cart_id = :cart_id
              AND variant_id = :variant_id
            LIMIT 1
            FOR UPDATE
        ';

        $row = $this->execute(
            $sql,
            [
                'cart_id' => $cartId,
                'variant_id' => $variantId,
            ]
        )->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : $row;
    }

    /**
     * Kiem tra bien the co the mua hay khong.
     *
     * Khoa variant truoc, sau do khoa product.
     */
    private function requirePurchasableVariant(
        int $variantId,
        int $quantity
    ): void {
        $this->requireTransaction();

        $variant = $this->variantModel
            ->lockForUpdate($variantId);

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

        $sql = '
            SELECT active
            FROM products
            WHERE id = :id
            LIMIT 1
            FOR UPDATE
        ';

        $productActive = $this->execute(
            $sql,
            ['id' => (int) $variant['product_id']]
        )->fetchColumn();

        if (
            $productActive === false
            || (int) $productActive !== 1
        ) {
            throw new DomainException(
                'San pham da ngung kinh doanh.'
            );
        }

        if ((int) $variant['stock'] < $quantity) {
            throw new DomainException(
                'So luong vuot qua ton kho.'
            );
        }
    }

    /**
     * Ghi so luong moi vao Database.
     */
    private function writeQuantity(
        int $id,
        int $cartId,
        int $quantity
    ): void {
        $sql = '
            UPDATE cart_items
            SET quantity = :quantity
            WHERE id = :id
              AND cart_id = :cart_id
        ';

        $statement = $this->execute(
            $sql,
            [
                'quantity' => $quantity,
                'id' => $id,
                'cart_id' => $cartId,
            ]
        );

        if ($statement->rowCount() !== 1) {
            throw new RuntimeException(
                'Cannot update cart item quantity.'
            );
        }
    }

    /**
     * Thuc hien nghiep vu trong Transaction.
     *
     * Neu Service da mo Transaction thi
     * su dung SAVEPOINT.
     */
    private function runAtomic(
        callable $callback
    ): mixed {
        $ownsTransaction = !$this->pdo
            ->inTransaction();

        $savepoint = null;

        if ($ownsTransaction) {
            $this->pdo->beginTransaction();
        } else {
            $savepoint = 'cart_item_'
                . bin2hex(random_bytes(8));

            $this->pdo->exec(
                'SAVEPOINT ' . $savepoint
            );
        }

        try {
            $result = $callback();

            if ($ownsTransaction) {
                $this->pdo->commit();
            } else {
                $this->pdo->exec(
                    'RELEASE SAVEPOINT ' . $savepoint
                );
            }

            return $result;
        } catch (Throwable $exception) {
            try {
                if ($ownsTransaction) {
                    if ($this->pdo->inTransaction()) {
                        $this->pdo->rollBack();
                    }
                } elseif ($this->pdo->inTransaction()) {
                    $this->pdo->exec(
                        'ROLLBACK TO SAVEPOINT '
                        . $savepoint
                    );

                    $this->pdo->exec(
                        'RELEASE SAVEPOINT '
                        . $savepoint
                    );
                }
            } catch (Throwable $rollbackException) {
                error_log(
                    'CartItem rollback failed: '
                    . get_class($rollbackException)
                );

                throw new RuntimeException(
                    'Cart transaction recovery failed. '
                    . 'Abort the enclosing transaction.',
                    0,
                    $exception
                );
            }

            throw $exception;
        }
    }

    /**
     * Thuc thi Prepared Statement.
     */
    private function execute(
        string $sql,
        array $params = []
    ): \PDOStatement {
        $statement = $this->pdo->prepare($sql);

        foreach ($params as $key => $value) {
            $statement->bindValue(
                ':' . $key,
                $value,
                PDO::PARAM_INT
            );
        }

        $statement->execute();

        return $statement;
    }

    /**
     * Lay mot dong du lieu.
     */
    private function fetchOne(
        string $sql,
        array $params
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
     * Lay nhieu dong du lieu.
     */
    private function fetchMany(
        string $sql,
        array $params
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
     * Chuan hoa du lieu va tinh thanh tien.
     */
    private function hydrate(array $row): array
    {
        $quantity = (int) $row['quantity'];

        $price = (int) $row['price'];

        $stock = (int) $row['stock'];

        $productActive = (int) (
            $row['product_active']
        );

        $variantActive = (int) (
            $row['variant_active']
        );

        $isActive = $productActive === 1
            && $variantActive === 1;

        $hasEnoughStock = $stock >= $quantity;

        return [
            'id' => (int) $row['id'],
            'cart_id' => (int) $row['cart_id'],
            'variant_id' => (int) $row['variant_id'],
            'product_id' => (int) $row['product_id'],

            'product_name' => (string) $row['product_name'],
            'product_slug' => (string) $row['product_slug'],

            'sku' => (string) $row['sku'],
            'color' => (string) $row['color'],
            'storage' => (string) $row['storage'],

            'quantity' => $quantity,
            'price' => $price,
            'stock' => $stock,

            'line_total' => $this->safeMultiply(
                $price,
                $quantity
            ),

            'product_active' => $productActive,
            'variant_active' => $variantActive,

            'is_active' => $isActive,
            'has_enough_stock' => $hasEnoughStock,

            'is_available' => $isActive
                && $hasEnoughStock,

            'thumbnail' => $row['thumbnail'] === null
                ? null
                : (string) $row['thumbnail'],

            'created_at' => (string) $row['created_at'],
        ];
    }

    /**
     * Nhan so nguyen an toan.
     *
     * Khong cho phep PHP chuyen sang float
     * khi vuot qua PHP_INT_MAX.
     */
    private function safeMultiply(
        int $price,
        int $quantity
    ): int {
        if ($price < 0 || $quantity <= 0) {
            throw new DomainException(
                'Invalid cart monetary data.'
            );
        }

        if (
            $price > intdiv(
                PHP_INT_MAX,
                $quantity
            )
        ) {
            throw new DomainException(
                'Cart line total exceeds integer limit.'
            );
        }

        return $price * $quantity;
    }

    /**
     * Cong so nguyen an toan.
     */
    private function safeAdd(
        int $left,
        int $right
    ): int {
        if (
            $left < 0
            || $right < 0
            || $left > PHP_INT_MAX - $right
        ) {
            throw new DomainException(
                'Cart total exceeds integer limit.'
            );
        }

        return $left + $right;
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
     * Kiem tra so luong.
     */
    private function validateQuantity(
        int $quantity
    ): void {
        if (
            $quantity <= 0
            || $quantity > self::MAX_QUANTITY
        ) {
            throw new InvalidArgumentException(
                'So luong khong hop le.'
            );
        }
    }

    /**
     * Kiem tra Transaction.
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
