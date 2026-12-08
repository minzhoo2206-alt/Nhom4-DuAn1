<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use DomainException;
use InvalidArgumentException;
use LogicException;
use PDO;
use PDOException;

final class ProductVariant
{
    public const STATUS_ACTIVE = 1;

    public const STATUS_INACTIVE = 0;

    public const MAX_PRICE = 99999999999999;

    public const MAX_STOCK = 4294967295;

    private const SKU_MAX_LENGTH = 80;

    private const COLOR_MAX_LENGTH = 80;

    private const STORAGE_MAX_LENGTH = 40;

    private PDO $db;

    /*
    |--------------------------------------------------------------------------
    | Constructor
    |--------------------------------------------------------------------------
    */

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getConnection();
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
                v.id,
                v.product_id,
                v.sku,
                v.color,
                v.storage,
                v.price,
                v.stock,
                v.active,
                v.created_at,

                p.name AS product_name,
                p.slug AS product_slug,
                p.active AS product_active

            FROM product_variants AS v

            INNER JOIN products AS p
                ON p.id = v.product_id
        ';
    }

    /*
    |--------------------------------------------------------------------------
    | Get All Variants
    |--------------------------------------------------------------------------
    */

    public function getAll(): array
    {
        $sql = $this->baseSelect() . '
            ORDER BY v.id DESC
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
        int $offset = 0
    ): array {
        $limit = max(1, min($limit, 100));

        $offset = max(0, $offset);

        $sql = $this->baseSelect() . '
            ORDER BY v.id DESC
            LIMIT :limit OFFSET :offset
        ';

        $statement = $this->db->prepare($sql);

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
    | Find By ID
    |--------------------------------------------------------------------------
    */

    public function findById(int $id): ?array
    {
        $sql = $this->baseSelect() . '
            WHERE v.id = :id
            LIMIT 1
        ';

        $statement = $this->db->prepare($sql);

        $statement->execute([
            'id' => $id,
        ]);

        $variant = $statement->fetch();

        return $variant === false
            ? null
            : $this->hydrate($variant);
    }

    /*
    |--------------------------------------------------------------------------
    | Find By SKU
    |--------------------------------------------------------------------------
    */

    public function findBySku(string $sku): ?array
    {
        $sku = $this->normalizeSku($sku);

        $sql = $this->baseSelect() . '
            WHERE v.sku = :sku
            LIMIT 1
        ';

        $statement = $this->db->prepare($sql);

        $statement->execute([
            'sku' => $sku,
        ]);

        $variant = $statement->fetch();

        return $variant === false
            ? null
            : $this->hydrate($variant);
    }

    /*
    |--------------------------------------------------------------------------
    | Find Variants By Product
    |--------------------------------------------------------------------------
    */

    public function findByProductId(
        int $productId
    ): array {
        $sql = $this->baseSelect() . '
            WHERE v.product_id = :product_id
            ORDER BY v.price ASC, v.id ASC
        ';

        $statement = $this->db->prepare($sql);

        $statement->execute([
            'product_id' => $productId,
        ]);

        return $this->hydrateMany(
            $statement->fetchAll()
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Find Active Variants
    |--------------------------------------------------------------------------
    */

    public function findActiveByProductId(
        int $productId
    ): array {
        $sql = $this->baseSelect() . '
            WHERE v.product_id = :product_id
                AND v.active = 1
                AND p.active = 1

            ORDER BY v.price ASC, v.id ASC
        ';

        $statement = $this->db->prepare($sql);

        $statement->execute([
            'product_id' => $productId,
        ]);

        return $this->hydrateMany(
            $statement->fetchAll()
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Find Purchasable Variant
    |--------------------------------------------------------------------------
    */

    public function findPurchasableById(
        int $id,
        int $quantity = 1
    ): ?array {
        $this->validateQuantity($quantity);

        $sql = $this->baseSelect() . '
            WHERE v.id = :id
                AND v.active = 1
                AND p.active = 1
                AND v.stock >= :quantity

            LIMIT 1
        ';

        $statement = $this->db->prepare($sql);

        $statement->execute([
            'id' => $id,
            'quantity' => $quantity,
        ]);

        $variant = $statement->fetch();

        return $variant === false
            ? null
            : $this->hydrate($variant);
    }

    /*
    |--------------------------------------------------------------------------
    | Find Variant By Color And Storage
    |--------------------------------------------------------------------------
    */

    public function findByOptions(
        int $productId,
        string $color,
        string $storage,
        bool $activeOnly = true
    ): ?array {
        $color = $this->normalizeColor($color);

        $storage = $this->normalizeStorage($storage);

        $sql = $this->baseSelect() . '
            WHERE v.product_id = :product_id
                AND v.color = :color
                AND v.storage = :storage
        ';

        if ($activeOnly) {
            $sql .= '
                AND v.active = 1
                AND p.active = 1
            ';
        }

        $sql .= ' ORDER BY v.id ASC LIMIT 1';

        $statement = $this->db->prepare($sql);

        $statement->execute([
            'product_id' => $productId,
            'color' => $color,
            'storage' => $storage,
        ]);

        $variant = $statement->fetch();

        return $variant === false
            ? null
            : $this->hydrate($variant);
    }

    /*
    |--------------------------------------------------------------------------
    | Check Duplicate SKU
    |--------------------------------------------------------------------------
    */

    public function skuExists(
        string $sku,
        ?int $excludeId = null
    ): bool {
        $sku = $this->normalizeSku($sku);

        $sql = '
            SELECT 1
            FROM product_variants
            WHERE sku = :sku
        ';

        $parameters = [
            'sku' => $sku,
        ];

        if ($excludeId !== null) {
            $sql .= ' AND id != :exclude_id';

            $parameters['exclude_id'] = $excludeId;
        }

        $sql .= ' LIMIT 1';

        $statement = $this->db->prepare($sql);

        $statement->execute($parameters);

        return $statement->fetchColumn() !== false;
    }

    /*
    |--------------------------------------------------------------------------
    | Check Duplicate Product Options
    |--------------------------------------------------------------------------
    */

    public function optionsExist(
        int $productId,
        string $color,
        string $storage,
        ?int $excludeId = null
    ): bool {
        $color = $this->normalizeColor($color);

        $storage = $this->normalizeStorage($storage);

        $sql = '
            SELECT 1
            FROM product_variants
            WHERE product_id = :product_id
                AND color = :color
                AND storage = :storage
        ';

        $parameters = [
            'product_id' => $productId,
            'color' => $color,
            'storage' => $storage,
        ];

        if ($excludeId !== null) {
            $sql .= ' AND id != :exclude_id';

            $parameters['exclude_id'] = $excludeId;
        }

        $sql .= ' LIMIT 1';

        $statement = $this->db->prepare($sql);

        $statement->execute($parameters);

        return $statement->fetchColumn() !== false;
    }

    /*
    |--------------------------------------------------------------------------
    | Create Variant
    |--------------------------------------------------------------------------
    */

    public function create(
        int $productId,
        string $sku,
        string $color,
        string $storage,
        int $price,
        int $active = self::STATUS_INACTIVE
    ): int {
        $sku = $this->normalizeSku($sku);

        $color = $this->normalizeColor($color);

        $storage = $this->normalizeStorage($storage);

        $this->validatePrice($price);

        $this->validateStatus($active);

        $this->ensureProductExists($productId);

        if ($this->skuExists($sku)) {
            throw new DomainException(
                'Variant SKU already exists.'
            );
        }

        if (
            $this->optionsExist(
                $productId,
                $color,
                $storage
            )
        ) {
            throw new DomainException(
                'Product color and storage already exist.'
            );
        }

        $sql = '
            INSERT INTO product_variants (
                product_id,
                sku,
                color,
                storage,
                price,
                stock,
                active
            ) VALUES (
                :product_id,
                :sku,
                :color,
                :storage,
                :price,
                0,
                :active
            )
        ';

        $statement = $this->db->prepare($sql);

        try {
            $statement->execute([
                'product_id' => $productId,
                'sku' => $sku,
                'color' => $color,
                'storage' => $storage,
                'price' => $price,
                'active' => $active,
            ]);

        } catch (PDOException $exception) {
            $this->handleWriteException($exception);
        }

        return (int) $this->db->lastInsertId();
    }

    /*
    |--------------------------------------------------------------------------
    | Update Variant Information
    |--------------------------------------------------------------------------
    |
    | Product ID and stock are not editable here.
    |
    */

    public function update(
        int $id,
        string $sku,
        string $color,
        string $storage,
        int $price
    ): bool {
        $variant = $this->findById($id);

        if ($variant === null) {
            return false;
        }

        $sku = $this->normalizeSku($sku);

        $color = $this->normalizeColor($color);

        $storage = $this->normalizeStorage($storage);

        $this->validatePrice($price);

        if ($this->skuExists($sku, $id)) {
            throw new DomainException(
                'Variant SKU already exists.'
            );
        }

        if (
            $this->optionsExist(
                $variant['product_id'],
                $color,
                $storage,
                $id
            )
        ) {
            throw new DomainException(
                'Product color and storage already exist.'
            );
        }

        $sql = '
            UPDATE product_variants
            SET
                sku = :sku,
                color = :color,
                storage = :storage,
                price = :price

            WHERE id = :id
        ';

        $statement = $this->db->prepare($sql);

        try {
            $statement->execute([
                'id' => $id,
                'sku' => $sku,
                'color' => $color,
                'storage' => $storage,
                'price' => $price,
            ]);

        } catch (PDOException $exception) {
            $this->handleWriteException($exception);
        }

        return $statement->rowCount() > 0
            || $this->findById($id) !== null;
    }

    /*
    |--------------------------------------------------------------------------
    | Update Price
    |--------------------------------------------------------------------------
    */

    public function updatePrice(
        int $id,
        int $price
    ): bool {
        $this->validatePrice($price);

        $sql = '
            UPDATE product_variants
            SET price = :price
            WHERE id = :id
        ';

        $statement = $this->db->prepare($sql);

        $statement->execute([
            'id' => $id,
            'price' => $price,
        ]);

        return $statement->rowCount() > 0
            || $this->findById($id) !== null;
    }

    /*
    |--------------------------------------------------------------------------
    | Update Status
    |--------------------------------------------------------------------------
    */

    public function updateStatus(
        int $id,
        int $active
    ): bool {
        $this->validateStatus($active);

        $sql = '
            UPDATE product_variants
            SET active = :active
            WHERE id = :id
        ';

        $statement = $this->db->prepare($sql);

        $statement->execute([
            'id' => $id,
            'active' => $active,
        ]);

        return $statement->rowCount() > 0
            || $this->findById($id) !== null;
    }

    public function activate(int $id): bool
    {
        return $this->updateStatus(
            $id,
            self::STATUS_ACTIVE
        );
    }

    public function deactivate(int $id): bool
    {
        return $this->updateStatus(
            $id,
            self::STATUS_INACTIVE
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Count Variants
    |--------------------------------------------------------------------------
    */

    public function count(
        ?int $productId = null,
        ?int $active = null
    ): int {
        $conditions = [];

        $parameters = [];

        if ($productId !== null) {
            $conditions[] = 'product_id = :product_id';

            $parameters['product_id'] = $productId;
        }

        if ($active !== null) {
            $this->validateStatus($active);

            $conditions[] = 'active = :active';

            $parameters['active'] = $active;
        }

        $sql = 'SELECT COUNT(*) FROM product_variants';

        if ($conditions !== []) {
            $sql .= ' WHERE ' . implode(
                ' AND ',
                $conditions
            );
        }

        $statement = $this->db->prepare($sql);

        $statement->execute($parameters);

        return (int) $statement->fetchColumn();
    }

    /*
    |--------------------------------------------------------------------------
    | Get Total Stock
    |--------------------------------------------------------------------------
    */

    public function getTotalStock(
        int $productId,
        bool $activeOnly = false
    ): int {
        $sql = '
            SELECT COALESCE(SUM(stock), 0)
            FROM product_variants
            WHERE product_id = :product_id
        ';

        if ($activeOnly) {
            $sql .= ' AND active = 1';
        }

        $statement = $this->db->prepare($sql);

        $statement->execute([
            'product_id' => $productId,
        ]);

        return (int) $statement->fetchColumn();
    }

    /*
    |--------------------------------------------------------------------------
    | Get Low Stock Variants
    |--------------------------------------------------------------------------
    */

    public function getLowStock(
        int $threshold = 5,
        int $limit = 50
    ): array {
        $this->validateQuantity($threshold);

        $limit = max(1, min($limit, 100));

        $sql = $this->baseSelect() . '
            WHERE v.active = 1
                AND p.active = 1
                AND v.stock > 0
                AND v.stock <= :threshold

            ORDER BY v.stock ASC, v.id ASC

            LIMIT :limit
        ';

        $statement = $this->db->prepare($sql);

        $statement->bindValue(
            ':threshold',
            $threshold,
            PDO::PARAM_INT
        );

        $statement->bindValue(
            ':limit',
            $limit,
            PDO::PARAM_INT
        );

        $statement->execute();

        return $this->hydrateMany(
            $statement->fetchAll()
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Get Out Of Stock Variants
    |--------------------------------------------------------------------------
    */

    public function getOutOfStock(
        int $limit = 50
    ): array {
        $limit = max(1, min($limit, 100));

        $sql = $this->baseSelect() . '
            WHERE v.active = 1
                AND p.active = 1
                AND v.stock = 0

            ORDER BY v.id DESC

            LIMIT :limit
        ';

        $statement = $this->db->prepare($sql);

        $statement->bindValue(
            ':limit',
            $limit,
            PDO::PARAM_INT
        );

        $statement->execute();

        return $this->hydrateMany(
            $statement->fetchAll()
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Check Available Stock
    |--------------------------------------------------------------------------
    |
    | Read-only check. Does not reserve inventory.
    |
    */

    public function hasEnoughStock(
        int $id,
        int $quantity
    ): bool {
        return $this->findPurchasableById(
            $id,
            $quantity
        ) !== null;
    }

    /*
    |--------------------------------------------------------------------------
    | Lock Variant For Inventory Transaction
    |--------------------------------------------------------------------------
    */

    public function lockForUpdate(
        int $id
    ): ?array {
        if (!$this->db->inTransaction()) {
            throw new LogicException(
                'An active transaction is required.'
            );
        }

        $sql = '
            SELECT
                id,
                product_id,
                sku,
                color,
                storage,
                price,
                stock,
                active,
                created_at

            FROM product_variants

            WHERE id = :id

            FOR UPDATE
        ';

        $statement = $this->db->prepare($sql);

        $statement->execute([
            'id' => $id,
        ]);

        $variant = $statement->fetch();

        return $variant === false
            ? null
            : $this->hydrate($variant);
    }

    /*
    |--------------------------------------------------------------------------
    | Ensure Product Exists
    |--------------------------------------------------------------------------
    */

    private function ensureProductExists(
        int $productId
    ): void {
        if ($productId <= 0) {
            throw new DomainException(
                'Product does not exist.'
            );
        }

        $statement = $this->db->prepare('
            SELECT 1
            FROM products
            WHERE id = :id
            LIMIT 1
        ');

        $statement->execute([
            'id' => $productId,
        ]);

        if ($statement->fetchColumn() === false) {
            throw new DomainException(
                'Product does not exist.'
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Normalize SKU
    |--------------------------------------------------------------------------
    */

    private function normalizeSku(
        string $sku
    ): string {
        $sku = strtoupper(trim($sku));

        if (
            $sku === ''
            || strlen($sku) > self::SKU_MAX_LENGTH
            || preg_match(
                '/\A[A-Z0-9]+(?:[-_][A-Z0-9]+)*\z/',
                $sku
            ) !== 1
        ) {
            throw new InvalidArgumentException(
                'Invalid variant SKU.'
            );
        }

        return $sku;
    }

    /*
    |--------------------------------------------------------------------------
    | Normalize Color
    |--------------------------------------------------------------------------
    */

    private function normalizeColor(
        string $color
    ): string {
        $color = trim($color);

        if (
            !mb_check_encoding($color, 'UTF-8')
            || $color === ''
            || mb_strlen($color, 'UTF-8')
                > self::COLOR_MAX_LENGTH
            || preg_match(
                '/[\x00-\x1F\x7F]/',
                $color
            ) === 1
        ) {
            throw new InvalidArgumentException(
                'Invalid variant color.'
            );
        }

        return $color;
    }

    /*
    |--------------------------------------------------------------------------
    | Normalize Storage
    |--------------------------------------------------------------------------
    */

    private function normalizeStorage(
        string $storage
    ): string {
        $storage = strtoupper(
            str_replace(' ', '', trim($storage))
        );

        if (
            strlen($storage) > self::STORAGE_MAX_LENGTH
            || preg_match(
                '/\A[1-9][0-9]{0,5}(?:GB|TB)\z/',
                $storage
            ) !== 1
        ) {
            throw new InvalidArgumentException(
                'Storage must use a format such as 128GB or 1TB.'
            );
        }

        return $storage;
    }

    /*
    |--------------------------------------------------------------------------
    | Validate Price
    |--------------------------------------------------------------------------
    */

    private function validatePrice(
        int $price
    ): void {
        if (
            $price < 0
            || $price > self::MAX_PRICE
        ) {
            throw new InvalidArgumentException(
                'Invalid variant price.'
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Validate Quantity
    |--------------------------------------------------------------------------
    */

    private function validateQuantity(
        int $quantity
    ): void {
        if (
            $quantity <= 0
            || $quantity > self::MAX_STOCK
        ) {
            throw new InvalidArgumentException(
                'Invalid stock quantity.'
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Validate Status
    |--------------------------------------------------------------------------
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
                'Invalid variant status.'
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Hydrate Variant
    |--------------------------------------------------------------------------
    */

    private function hydrate(
        array $variant
    ): array {
        foreach ([
            'id',
            'product_id',
            'price',
            'stock',
            'active',
            'product_active',
        ] as $field) {
            if (array_key_exists($field, $variant)) {
                $variant[$field] =
                    (int) $variant[$field];
            }
        }

        return $variant;
    }

    private function hydrateMany(
        array $variants
    ): array {
        return array_map(
            fn (array $variant): array =>
                $this->hydrate($variant),
            $variants
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Handle Database Write Errors
    |--------------------------------------------------------------------------
    */

    private function handleWriteException(
        PDOException $exception
    ): never {
        $errorCode = (int) (
            $exception->errorInfo[1] ?? 0
        );

        if ($errorCode === 1062) {
            throw new DomainException(
                'Variant SKU or unique key already exists.',
                0,
                $exception
            );
        }

        if ($errorCode === 1452) {
            throw new DomainException(
                'Product does not exist.',
                0,
                $exception
            );
        }

        throw $exception;
    }
}
