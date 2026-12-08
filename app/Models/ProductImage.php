<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use DomainException;
use InvalidArgumentException;
use PDO;
use PDOException;

final class ProductImage
{
    public const UPLOAD_DIRECTORY = 'uploads/products/';

    private const PATH_MAX_LENGTH = 255;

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
                i.id,
                i.product_id,
                i.path,
                i.created_at,

                p.name AS product_name,
                p.slug AS product_slug,
                p.active AS product_active

            FROM product_images AS i

            INNER JOIN products AS p
                ON p.id = i.product_id
        ';
    }

    /*
    |--------------------------------------------------------------------------
    | Get All Images
    |--------------------------------------------------------------------------
    */

    public function getAll(): array
    {
        $sql = $this->baseSelect() . '
            ORDER BY i.id DESC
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
            ORDER BY i.id DESC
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
    | Find Image By ID
    |--------------------------------------------------------------------------
    */

    public function findById(int $id): ?array
    {
        $sql = $this->baseSelect() . '
            WHERE i.id = :id
            LIMIT 1
        ';

        $statement = $this->db->prepare($sql);

        $statement->execute([
            'id' => $id,
        ]);

        $image = $statement->fetch();

        return $image === false
            ? null
            : $this->hydrate($image);
    }

    /*
    |--------------------------------------------------------------------------
    | Find Images By Product
    |--------------------------------------------------------------------------
    */

    public function findByProductId(
        int $productId
    ): array {
        $sql = $this->baseSelect() . '
            WHERE i.product_id = :product_id
            ORDER BY i.id ASC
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
    | Find Images Of Active Product
    |--------------------------------------------------------------------------
    */

    public function findActiveByProductId(
        int $productId
    ): array {
        $sql = $this->baseSelect() . '
            WHERE i.product_id = :product_id
                AND p.active = 1

            ORDER BY i.id ASC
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
    | Get Primary Image
    |--------------------------------------------------------------------------
    |
    | The image with the smallest ID is the primary image.
    |
    */

    public function getPrimaryImage(
        int $productId,
        bool $activeOnly = false
    ): ?array {
        $sql = $this->baseSelect() . '
            WHERE i.product_id = :product_id
        ';

        if ($activeOnly) {
            $sql .= ' AND p.active = 1';
        }

        $sql .= '
            ORDER BY i.id ASC
            LIMIT 1
        ';

        $statement = $this->db->prepare($sql);

        $statement->execute([
            'product_id' => $productId,
        ]);

        $image = $statement->fetch();

        return $image === false
            ? null
            : $this->hydrate($image);
    }

    public function getPrimaryPath(
        int $productId,
        bool $activeOnly = false
    ): ?string {
        $image = $this->getPrimaryImage(
            $productId,
            $activeOnly
        );

        return $image['path'] ?? null;
    }

    /*
    |--------------------------------------------------------------------------
    | Check Duplicate Path
    |--------------------------------------------------------------------------
    */

    public function pathExists(
        string $path,
        ?int $excludeId = null
    ): bool {
        $this->validatePath($path);

        $sql = '
            SELECT 1
            FROM product_images
            WHERE path = :path
        ';

        $parameters = [
            'path' => $path,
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
    | Check Image Ownership
    |--------------------------------------------------------------------------
    */

    public function belongsToProduct(
        int $id,
        int $productId
    ): bool {
        $statement = $this->db->prepare('
            SELECT 1
            FROM product_images
            WHERE id = :id
                AND product_id = :product_id
            LIMIT 1
        ');

        $statement->execute([
            'id' => $id,
            'product_id' => $productId,
        ]);

        return $statement->fetchColumn() !== false;
    }

    /*
    |--------------------------------------------------------------------------
    | Create Image
    |--------------------------------------------------------------------------
    */

    public function create(
        int $productId,
        string $path
    ): int {
        $this->validatePath($path);

        $this->ensureProductExists($productId);

        if ($this->pathExists($path)) {
            throw new DomainException(
                'Image path already exists.'
            );
        }

        $statement = $this->db->prepare('
            INSERT INTO product_images (
                product_id,
                path
            ) VALUES (
                :product_id,
                :path
            )
        ');

        try {
            $statement->execute([
                'product_id' => $productId,
                'path' => $path,
            ]);

        } catch (PDOException $exception) {
            $this->handleWriteException($exception);
        }

        return (int) $this->db->lastInsertId();
    }

    /*
    |--------------------------------------------------------------------------
    | Update Image Path
    |--------------------------------------------------------------------------
    |
    | The image must belong to the specified product.
    | This method does not delete or move physical files.
    |
    */

    public function update(
        int $id,
        int $productId,
        string $path
    ): bool {
        $this->validatePath($path);

        if (!$this->belongsToProduct($id, $productId)) {
            return false;
        }

        if ($this->pathExists($path, $id)) {
            throw new DomainException(
                'Image path already exists.'
            );
        }

        $statement = $this->db->prepare('
            UPDATE product_images
            SET path = :path

            WHERE id = :id
                AND product_id = :product_id
        ');

        try {
            $statement->execute([
                'id' => $id,
                'product_id' => $productId,
                'path' => $path,
            ]);

        } catch (PDOException $exception) {
            $this->handleWriteException($exception);
        }

        return $statement->rowCount() > 0
            || $this->belongsToProduct(
                $id,
                $productId
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Delete Image Record
    |--------------------------------------------------------------------------
    |
    | Only the database record is deleted.
    |
    */

    public function delete(
        int $id,
        int $productId
    ): bool {
        $statement = $this->db->prepare('
            DELETE FROM product_images

            WHERE id = :id
                AND product_id = :product_id
        ');

        $statement->execute([
            'id' => $id,
            'product_id' => $productId,
        ]);

        return $statement->rowCount() > 0;
    }

    /*
    |--------------------------------------------------------------------------
    | Delete All Image Records Of A Product
    |--------------------------------------------------------------------------
    |
    | Returns the number of deleted database records.
    | Physical files are not deleted.
    |
    */

    public function deleteByProductId(
        int $productId
    ): int {
        $statement = $this->db->prepare('
            DELETE FROM product_images
            WHERE product_id = :product_id
        ');

        $statement->execute([
            'product_id' => $productId,
        ]);

        return $statement->rowCount();
    }

    /*
    |--------------------------------------------------------------------------
    | Count Images
    |--------------------------------------------------------------------------
    */

    public function count(
        ?int $productId = null
    ): int {
        $sql = 'SELECT COUNT(*) FROM product_images';

        $parameters = [];

        if ($productId !== null) {
            $sql .= ' WHERE product_id = :product_id';

            $parameters['product_id'] = $productId;
        }

        $statement = $this->db->prepare($sql);

        $statement->execute($parameters);

        return (int) $statement->fetchColumn();
    }

    /*
    |--------------------------------------------------------------------------
    | Validate Image Path
    |--------------------------------------------------------------------------
    */

    public static function isValidPath(
        string $path
    ): bool {
        if (
            $path === ''
            || strlen($path) > self::PATH_MAX_LENGTH
        ) {
            return false;
        }

        $pattern = '#\A'
            . preg_quote(self::UPLOAD_DIRECTORY, '#')
            . '[a-zA-Z0-9][a-zA-Z0-9_-]*'
            . '\.(?:jpg|jpeg|png|webp)\z#i';

        if (!str_starts_with(
            $path,
            self::UPLOAD_DIRECTORY
        )) {
            return false;
        }

        return preg_match($pattern, $path) === 1;
    }

    private function validatePath(
        string $path
    ): void {
        if (!self::isValidPath($path)) {
            throw new InvalidArgumentException(
                'Invalid product image path.'
            );
        }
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
    | Hydrate Image
    |--------------------------------------------------------------------------
    */

    private function hydrate(array $image): array
    {
        foreach ([
            'id',
            'product_id',
            'product_active',
        ] as $field) {
            if (array_key_exists($field, $image)) {
                $image[$field] = (int) $image[$field];
            }
        }

        return $image;
    }

    private function hydrateMany(
        array $images
    ): array {
        return array_map(
            fn (array $image): array =>
                $this->hydrate($image),
            $images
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
                'Image path or unique key already exists.',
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
