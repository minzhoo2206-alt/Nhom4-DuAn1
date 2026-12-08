<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use DomainException;
use InvalidArgumentException;
use PDO;
use PDOException;

final class Brand
{
    private const NAME_MAX_LENGTH = 120;

    private const SLUG_MAX_LENGTH = 160;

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
    | Get All Brands
    |--------------------------------------------------------------------------
    */

    public function getAll(): array
    {
        $sql = '
            SELECT
                id,
                name,
                slug,
                created_at
            FROM brands
            ORDER BY name ASC, id ASC
        ';

        return $this->db
            ->query($sql)
            ->fetchAll();
    }

    /*
    |--------------------------------------------------------------------------
    | Get Paginated Brands
    |--------------------------------------------------------------------------
    */

    public function getPaginated(
        int $limit = 20,
        int $offset = 0
    ): array {
        $limit = max(1, min($limit, 100));

        $offset = max(0, $offset);

        $sql = '
            SELECT
                id,
                name,
                slug,
                created_at
            FROM brands
            ORDER BY id DESC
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

        return $statement->fetchAll();
    }

    /*
    |--------------------------------------------------------------------------
    | Find Brand By ID
    |--------------------------------------------------------------------------
    */

    public function findById(int $id): ?array
    {
        $sql = '
            SELECT
                id,
                name,
                slug,
                created_at
            FROM brands
            WHERE id = :id
            LIMIT 1
        ';

        $statement = $this->db->prepare($sql);

        $statement->execute([
            'id' => $id,
        ]);

        $brand = $statement->fetch();

        return $brand === false
            ? null
            : $brand;
    }

    /*
    |--------------------------------------------------------------------------
    | Find Brand By Slug
    |--------------------------------------------------------------------------
    */

    public function findBySlug(string $slug): ?array
    {
        $slug = strtolower(trim($slug));

        $sql = '
            SELECT
                id,
                name,
                slug,
                created_at
            FROM brands
            WHERE slug = :slug
            LIMIT 1
        ';

        $statement = $this->db->prepare($sql);

        $statement->execute([
            'slug' => $slug,
        ]);

        $brand = $statement->fetch();

        return $brand === false
            ? null
            : $brand;
    }

    /*
    |--------------------------------------------------------------------------
    | Check Duplicate Slug
    |--------------------------------------------------------------------------
    */

    public function slugExists(
        string $slug,
        ?int $excludeId = null
    ): bool {
        $slug = strtolower(trim($slug));

        $sql = '
            SELECT 1
            FROM brands
            WHERE slug = :slug
        ';

        $parameters = [
            'slug' => $slug,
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
    | Create Brand
    |--------------------------------------------------------------------------
    */

    public function create(
        string $name,
        ?string $slug = null
    ): int {
        $name = trim($name);

        $this->validateName($name);

        $slug = $slug === null
            ? self::generateSlug($name)
            : strtolower(trim($slug));

        $this->validateSlug($slug);

        if ($this->slugExists($slug)) {
            throw new DomainException(
                'Brand slug already exists.'
            );
        }

        $sql = '
            INSERT INTO brands (
                name,
                slug
            ) VALUES (
                :name,
                :slug
            )
        ';

        $statement = $this->db->prepare($sql);

        try {
            $statement->execute([
                'name' => $name,
                'slug' => $slug,
            ]);

        } catch (PDOException $exception) {
            if (
                (int) ($exception->errorInfo[1] ?? 0)
                === 1062
            ) {
                throw new DomainException(
                    'Brand slug already exists.',
                    0,
                    $exception
                );
            }

            throw $exception;
        }

        return (int) $this->db->lastInsertId();
    }

    /*
    |--------------------------------------------------------------------------
    | Update Brand
    |--------------------------------------------------------------------------
    */

    public function update(
        int $id,
        string $name,
        ?string $slug = null
    ): bool {
        $brand = $this->findById($id);

        if ($brand === null) {
            return false;
        }

        $name = trim($name);

        $this->validateName($name);

        $slug = $slug === null
            ? $brand['slug']
            : strtolower(trim($slug));

        $this->validateSlug($slug);

        if ($this->slugExists($slug, $id)) {
            throw new DomainException(
                'Brand slug already exists.'
            );
        }

        $sql = '
            UPDATE brands
            SET
                name = :name,
                slug = :slug
            WHERE id = :id
        ';

        $statement = $this->db->prepare($sql);

        try {
            $statement->execute([
                'id' => $id,
                'name' => $name,
                'slug' => $slug,
            ]);

        } catch (PDOException $exception) {
            if (
                (int) ($exception->errorInfo[1] ?? 0)
                === 1062
            ) {
                throw new DomainException(
                    'Brand slug already exists.',
                    0,
                    $exception
                );
            }

            throw $exception;
        }

        return $statement->rowCount() > 0
            || $this->findById($id) !== null;
    }

    /*
    |--------------------------------------------------------------------------
    | Check Related Products
    |--------------------------------------------------------------------------
    */

    public function hasProducts(int $id): bool
    {
        $sql = '
            SELECT 1
            FROM products
            WHERE brand_id = :brand_id
            LIMIT 1
        ';

        $statement = $this->db->prepare($sql);

        $statement->execute([
            'brand_id' => $id,
        ]);

        return $statement->fetchColumn() !== false;
    }

    /*
    |--------------------------------------------------------------------------
    | Delete Brand
    |--------------------------------------------------------------------------
    */

    public function delete(int $id): bool
    {
        if ($this->hasProducts($id)) {
            throw new DomainException(
                'Cannot delete a brand containing products.'
            );
        }

        $sql = '
            DELETE FROM brands
            WHERE id = :id
        ';

        $statement = $this->db->prepare($sql);

        try {
            $statement->execute([
                'id' => $id,
            ]);

        } catch (PDOException $exception) {
            if (
                (int) ($exception->errorInfo[1] ?? 0)
                === 1451
            ) {
                throw new DomainException(
                    'Cannot delete a brand with related records.',
                    0,
                    $exception
                );
            }

            throw $exception;
        }

        return $statement->rowCount() > 0;
    }

    /*
    |--------------------------------------------------------------------------
    | Count Brands
    |--------------------------------------------------------------------------
    */

    public function count(): int
    {
        return (int) $this->db
            ->query('SELECT COUNT(*) FROM brands')
            ->fetchColumn();
    }

    /*
    |--------------------------------------------------------------------------
    | Get Brands With Product Count
    |--------------------------------------------------------------------------
    */

    public function getWithProductCount(): array
    {
        $sql = '
            SELECT
                b.id,
                b.name,
                b.slug,
                b.created_at,
                COUNT(p.id) AS product_count
            FROM brands AS b
            LEFT JOIN products AS p
                ON p.brand_id = b.id
            GROUP BY
                b.id,
                b.name,
                b.slug,
                b.created_at
            ORDER BY
                b.name ASC,
                b.id ASC
        ';

        return $this->db
            ->query($sql)
            ->fetchAll();
    }

    /*
    |--------------------------------------------------------------------------
    | Generate Slug
    |--------------------------------------------------------------------------
    */

    public static function generateSlug(
        string $value
    ): string {
        if (!mb_check_encoding($value, 'UTF-8')) {
            throw new InvalidArgumentException(
                'Invalid UTF-8 input.'
            );
        }

        $value = mb_strtolower(
            trim($value),
            'UTF-8'
        );

        $groups = [
            'a' => 'àáạảãâầấậẩẫăằắặẳẵ',
            'e' => 'èéẹẻẽêềếệểễ',
            'i' => 'ìíịỉĩ',
            'o' => 'òóọỏõôồốộổỗơờớợởỡ',
            'u' => 'ùúụủũưừứựửữ',
            'y' => 'ỳýỵỷỹ',
            'd' => 'đ',
        ];

        foreach ($groups as $replacement => $characters) {
            $value = preg_replace(
                '/[' . $characters . ']/u',
                $replacement,
                $value
            );
        }

        $value = preg_replace(
            '/\p{M}+/u',
            '',
            $value
        );

        $value = preg_replace(
            '/[^a-z0-9]+/',
            '-',
            $value
        );

        $value = trim($value, '-');

        $value = substr(
            $value,
            0,
            self::SLUG_MAX_LENGTH
        );

        return rtrim($value, '-');
    }

    /*
    |--------------------------------------------------------------------------
    | Validate Brand Name
    |--------------------------------------------------------------------------
    */

    private function validateName(
        string $name
    ): void {
        if (
            !mb_check_encoding($name, 'UTF-8')
            || trim($name) === ''
            || mb_strlen($name, 'UTF-8')
                > self::NAME_MAX_LENGTH
            || preg_match('/[\x00-\x1F\x7F]/', $name) === 1
        ) {
            throw new InvalidArgumentException(
                'Brand name must contain between 1 and 120 valid characters.'
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Validate Brand Slug
    |--------------------------------------------------------------------------
    */

    private function validateSlug(
        string $slug
    ): void {
        if (
            $slug === ''
            || strlen($slug) > self::SLUG_MAX_LENGTH
            || preg_match(
                '/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/',
                $slug
            ) !== 1
        ) {
            throw new InvalidArgumentException(
                'Invalid brand slug.'
            );
        }
    }
}
