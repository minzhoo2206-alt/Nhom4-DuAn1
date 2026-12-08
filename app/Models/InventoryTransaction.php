<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use DomainException;
use InvalidArgumentException;
use PDO;
use RuntimeException;
use Throwable;

final class InventoryTransaction
{
    public const MIN_DELTA = -2147483648;

    public const MAX_DELTA = 2147483647;

    public const MAX_STOCK = ProductVariant::MAX_STOCK;

    public const REASON_IMPORT = 'IMPORT';

    public const REASON_EXPORT = 'EXPORT';

    public const REASON_ADJUSTMENT = 'ADJUSTMENT';

    private const REASON_MAX_LENGTH = 120;

    private PDO $db;

    private ProductVariant $variantModel;

    /*
    |--------------------------------------------------------------------------
    | Constructor
    |--------------------------------------------------------------------------
    */

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getConnection();

        $this->variantModel = new ProductVariant(
            $this->db
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Base Select
    |--------------------------------------------------------------------------
    */

    private function baseSelect(): string
    {
        return '
            SELECT
                t.id,
                t.variant_id,
                t.delta,
                t.reason,
                t.created_at,

                v.sku,
                v.color,
                v.storage,
                v.stock AS current_stock,

                p.id AS product_id,
                p.name AS product_name,
                p.slug AS product_slug

            FROM inventory_transactions AS t

            INNER JOIN product_variants AS v
                ON v.id = t.variant_id

            INNER JOIN products AS p
                ON p.id = v.product_id
        ';
    }

    /*
    |--------------------------------------------------------------------------
    | Get All Transactions
    |--------------------------------------------------------------------------
    */

    public function getAll(): array
    {
        $sql = $this->baseSelect() . '
            ORDER BY t.id DESC
        ';

        return $this->hydrateMany(
            $this->db->query($sql)->fetchAll()
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Pagination
    |--------------------------------------------------------------------------
    */

    public function getPaginated(
        int $limit = 20,
        int $offset = 0,
        ?int $variantId = null
    ): array {
        $limit = max(1, min($limit, 100));

        $offset = max(0, $offset);

        $sql = $this->baseSelect();

        if ($variantId !== null) {
            $sql .= '
                WHERE t.variant_id = :variant_id
            ';
        }

        $sql .= '
            ORDER BY t.id DESC
            LIMIT :limit OFFSET :offset
        ';

        $statement = $this->db->prepare($sql);

        if ($variantId !== null) {
            $statement->bindValue(
                ':variant_id',
                $variantId,
                PDO::PARAM_INT
            );
        }

        $statement->bindValue(
            ':limit',
            $limit,
            PDO::PARAM_INT
        );

        $statement->bindValue(
            ':offset',
            $offset,
            PDO::PARAM_INT
        );

        $statement->execute();

        return $this->hydrateMany(
            $statement->fetchAll()
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Find Transaction By ID
    |--------------------------------------------------------------------------
    */

    public function findById(int $id): ?array
    {
        $sql = $this->baseSelect() . '
            WHERE t.id = :id
            LIMIT 1
        ';

        $statement = $this->db->prepare($sql);

        $statement->execute([
            'id' => $id,
        ]);

        $transaction = $statement->fetch();

        return $transaction === false
            ? null
            : $this->hydrate($transaction);
    }

    /*
    |--------------------------------------------------------------------------
    | Find Transactions By Variant
    |--------------------------------------------------------------------------
    */

    public function findByVariantId(
        int $variantId,
        int $limit = 50,
        int $offset = 0
    ): array {
        return $this->getPaginated(
            $limit,
            $offset,
            $variantId
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Count Transactions
    |--------------------------------------------------------------------------
    */

    public function count(
        ?int $variantId = null
    ): int {
        $sql = '
            SELECT COUNT(*)
            FROM inventory_transactions
        ';

        $parameters = [];

        if ($variantId !== null) {
            $sql .= ' WHERE variant_id = :variant_id';

            $parameters['variant_id'] = $variantId;
        }

        $statement = $this->db->prepare($sql);

        $statement->execute($parameters);

        return (int) $statement->fetchColumn();
    }

    /*
    |--------------------------------------------------------------------------
    | Inventory Movement Summary
    |--------------------------------------------------------------------------
    */

    public function getSummary(
        ?int $variantId = null
    ): array {
        $sql = '
            SELECT
                COUNT(*) AS transaction_count,

                COALESCE(
                    SUM(
                        CASE
                            WHEN delta > 0 THEN delta
                            ELSE 0
                        END
                    ),
                    0
                ) AS total_in,

                COALESCE(
                    SUM(
                        CASE
                            WHEN delta < 0 THEN -delta
                            ELSE 0
                        END
                    ),
                    0
                ) AS total_out,

                COALESCE(
                    SUM(delta),
                    0
                ) AS net_change

            FROM inventory_transactions
        ';

        $parameters = [];

        if ($variantId !== null) {
            $sql .= ' WHERE variant_id = :variant_id';

            $parameters['variant_id'] = $variantId;
        }

        $statement = $this->db->prepare($sql);

        $statement->execute($parameters);

        $summary = $statement->fetch();

        return [
            'transaction_count' =>
                (int) $summary['transaction_count'],

            'total_in' =>
                (int) $summary['total_in'],

            'total_out' =>
                (int) $summary['total_out'],

            'net_change' =>
                (int) $summary['net_change'],
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Get Current Stock
    |--------------------------------------------------------------------------
    */

    public function getCurrentStock(
        int $variantId
    ): ?int {
        $variant = $this->variantModel->findById(
            $variantId
        );

        return $variant === null
            ? null
            : (int) $variant['stock'];
    }

    /*
    |--------------------------------------------------------------------------
    | Change Stock
    |--------------------------------------------------------------------------
    */

    public function changeStock(
        int $variantId,
        int $delta,
        string $reason
    ): array {
        $this->validateVariantId($variantId);

        $this->validateDelta($delta);

        $reason = $this->normalizeReason($reason);

        return $this->runAtomic(
            function () use (
                $variantId,
                $delta,
                $reason
            ): array {
                $variant = $this->getLockedVariant(
                    $variantId
                );

                return $this->applyMovement(
                    $variant,
                    $delta,
                    $reason
                );
            }
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Import Stock
    |--------------------------------------------------------------------------
    */

    public function importStock(
        int $variantId,
        int $quantity,
        string $reason = self::REASON_IMPORT
    ): array {
        $this->validateQuantity($quantity);

        return $this->changeStock(
            $variantId,
            $quantity,
            $reason
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Export Stock
    |--------------------------------------------------------------------------
    */

    public function exportStock(
        int $variantId,
        int $quantity,
        string $reason = self::REASON_EXPORT
    ): array {
        $this->validateQuantity($quantity);

        return $this->changeStock(
            $variantId,
            -$quantity,
            $reason
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Adjust Stock
    |--------------------------------------------------------------------------
    |
    | The target stock is the actual counted quantity.
    | A zero difference does not create a transaction.
    |
    */

    public function adjustStock(
        int $variantId,
        int $targetStock,
        string $reason = self::REASON_ADJUSTMENT
    ): array {
        $this->validateVariantId($variantId);

        if (
            $targetStock < 0
            || $targetStock > self::MAX_STOCK
        ) {
            throw new InvalidArgumentException(
                'Invalid target stock.'
            );
        }

        $reason = $this->normalizeReason($reason);

        return $this->runAtomic(
            function () use (
                $variantId,
                $targetStock,
                $reason
            ): array {
                $variant = $this->getLockedVariant(
                    $variantId
                );

                $currentStock = (int) $variant['stock'];

                $delta = $targetStock - $currentStock;

                if ($delta === 0) {
                    return [
                        'transaction_id' => null,
                        'variant_id' => $variantId,
                        'stock_before' => $currentStock,
                        'delta' => 0,
                        'stock_after' => $currentStock,
                        'reason' => $reason,
                        'changed' => false,
                    ];
                }

                $this->validateDelta($delta);

                return $this->applyMovement(
                    $variant,
                    $delta,
                    $reason
                );
            }
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Deduct Stock For Order
    |--------------------------------------------------------------------------
    |
    | Checkout must validate the order, price, product
    | status and order state inside its own transaction.
    |
    */

    public function deductForOrder(
        int $variantId,
        int $quantity,
        int $orderId
    ): array {
        $this->validateOrderId($orderId);

        $this->validateQuantity($quantity);

        $this->validateVariantId($variantId);

        $reason = 'ORDER:' . $orderId;

        return $this->runAtomic(
            function () use (
                $variantId,
                $quantity,
                $reason
            ): array {
                $variant = $this->getLockedVariant(
                    $variantId
                );

                if (
                    (int) $variant['active']
                    !== ProductVariant::STATUS_ACTIVE
                ) {
                    throw new DomainException(
                        'Variant is not available for sale.'
                    );
                }

                $statement = $this->db->prepare('
                    SELECT active
                    FROM products
                    WHERE id = :id
                    FOR UPDATE
                ');

                $statement->execute([
                    'id' => $variant['product_id'],
                ]);

                $active = $statement->fetchColumn();

                if (
                    $active === false
                    || (int) $active !== 1
                ) {
                    throw new DomainException(
                        'Product is not available for sale.'
                    );
                }

                return $this->applyMovement(
                    $variant,
                    -$quantity,
                    $reason
                );
            }
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Restore Stock For Order
    |--------------------------------------------------------------------------
    |
    | Order cancellation and return validation belong
    | to the order service, not this model.
    |
    */

    public function restoreForOrder(
        int $variantId,
        int $quantity,
        int $orderId
    ): array {
        $this->validateOrderId($orderId);

        return $this->importStock(
            $variantId,
            $quantity,
            'RETURN:' . $orderId
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Get Locked Variant
    |--------------------------------------------------------------------------
    */

    private function getLockedVariant(
        int $variantId
    ): array {
        $variant = $this->variantModel->lockForUpdate(
            $variantId
        );

        if ($variant === null) {
            throw new DomainException(
                'Product variant does not exist.'
            );
        }

        return $variant;
    }

    /*
    |--------------------------------------------------------------------------
    | Apply Inventory Movement
    |--------------------------------------------------------------------------
    |
    | Must be called inside an active transaction,
    | after locking the corresponding variant.
    |
    */

    private function applyMovement(
        array $variant,
        int $delta,
        string $reason
    ): array {
        $this->validateDelta($delta);

        $variantId = (int) $variant['id'];

        $stockBefore = (int) $variant['stock'];

        $stockAfter = $stockBefore + $delta;

        if ($stockAfter < 0) {
            throw new DomainException(
                'Insufficient stock.'
            );
        }

        if ($stockAfter > self::MAX_STOCK) {
            throw new DomainException(
                'Stock exceeds the database limit.'
            );
        }

        /*
         * Step 1: Update current stock.
         */

        $statement = $this->db->prepare('
            UPDATE product_variants
            SET stock = :stock
            WHERE id = :id
        ');

        $statement->execute([
            'id' => $variantId,
            'stock' => $stockAfter,
        ]);

        if ($statement->rowCount() !== 1) {
            throw new RuntimeException(
                'Unable to update variant stock.'
            );
        }

        /*
         * Step 2: Record inventory movement.
         */

        $statement = $this->db->prepare('
            INSERT INTO inventory_transactions (
                variant_id,
                delta,
                reason
            ) VALUES (
                :variant_id,
                :delta,
                :reason
            )
        ');

        $statement->execute([
            'variant_id' => $variantId,
            'delta' => $delta,
            'reason' => $reason,
        ]);

        $transactionId = (int) $this->db->lastInsertId();

        if ($transactionId <= 0) {
            throw new RuntimeException(
                'Unable to record inventory transaction.'
            );
        }

        return [
            'transaction_id' => $transactionId,
            'variant_id' => $variantId,
            'stock_before' => $stockBefore,
            'delta' => $delta,
            'stock_after' => $stockAfter,
            'reason' => $reason,
            'changed' => true,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Atomic Transaction / Savepoint
    |--------------------------------------------------------------------------
    */

    private function runAtomic(
        callable $callback
    ): array {
        $ownsTransaction = !$this->db->inTransaction();

        $savepoint = null;

        if ($ownsTransaction) {
            if (!$this->db->beginTransaction()) {
                throw new RuntimeException(
                    'Unable to start inventory transaction.'
                );
            }
        } else {
            $savepoint = 'inventory_'
                . bin2hex(random_bytes(8));

            $this->db->exec(
                'SAVEPOINT ' . $savepoint
            );
        }

        try {
            $result = $callback();

            if ($ownsTransaction) {
                if (!$this->db->commit()) {
                    throw new RuntimeException(
                        'Unable to commit inventory transaction.'
                    );
                }
            } else {
                $this->db->exec(
                    'RELEASE SAVEPOINT ' . $savepoint
                );
            }

            return $result;

        } catch (Throwable $exception) {
            try {
                if ($this->db->inTransaction()) {
                    if ($ownsTransaction) {
                        $this->db->rollBack();
                    } else {
                        $this->db->exec(
                            'ROLLBACK TO SAVEPOINT '
                            . $savepoint
                        );

                        $this->db->exec(
                            'RELEASE SAVEPOINT '
                            . $savepoint
                        );
                    }
                }
            } catch (Throwable $rollbackException) {
                error_log(
                    '[Inventory] Rollback failed.'
                );

                throw new RuntimeException(
                    'Inventory rollback failed. '
                    . 'Abort the enclosing transaction.',
                    0,
                    $exception
                );
            }

            throw $exception;
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Validation
    |--------------------------------------------------------------------------
    */

    private function validateVariantId(
        int $variantId
    ): void {
        if ($variantId <= 0) {
            throw new InvalidArgumentException(
                'Invalid variant ID.'
            );
        }
    }

    private function validateOrderId(
        int $orderId
    ): void {
        if ($orderId <= 0) {
            throw new InvalidArgumentException(
                'Invalid order ID.'
            );
        }
    }

    private function validateDelta(
        int $delta
    ): void {
        if (
            $delta === 0
            || $delta < self::MIN_DELTA
            || $delta > self::MAX_DELTA
        ) {
            throw new InvalidArgumentException(
                'Invalid inventory delta.'
            );
        }
    }

    private function validateQuantity(
        int $quantity
    ): void {
        if (
            $quantity <= 0
            || $quantity > self::MAX_DELTA
        ) {
            throw new InvalidArgumentException(
                'Invalid inventory quantity.'
            );
        }
    }

    private function normalizeReason(
        string $reason
    ): string {
        $reason = trim($reason);

        if (
            !mb_check_encoding($reason, 'UTF-8')
            || $reason === ''
            || mb_strlen($reason, 'UTF-8')
                > self::REASON_MAX_LENGTH
            || preg_match(
                '/[\x00-\x1F\x7F]/',
                $reason
            ) === 1
        ) {
            throw new InvalidArgumentException(
                'Invalid inventory transaction reason.'
            );
        }

        return $reason;
    }

    /*
    |--------------------------------------------------------------------------
    | Hydrate Transactions
    |--------------------------------------------------------------------------
    */

    private function hydrate(
        array $transaction
    ): array {
        foreach ([
            'id',
            'variant_id',
            'delta',
            'current_stock',
            'product_id',
        ] as $field) {
            if (array_key_exists($field, $transaction)) {
                $transaction[$field] =
                    (int) $transaction[$field];
            }
        }

        return $transaction;
    }

    private function hydrateMany(
        array $transactions
    ): array {
        return array_map(
            fn (array $transaction): array =>
                $this->hydrate($transaction),
            $transactions
        );
    }
}
