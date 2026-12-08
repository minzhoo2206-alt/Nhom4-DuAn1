<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use DomainException;
use InvalidArgumentException;
use JsonException;
use PDO;
use PDOException;

final class Product
{
    private const NAME_MAX_LENGTH = 200;

    private const SLUG_MAX_LENGTH = 220;

    private const DESCRIPTION_MAX_BYTES = 65535;

    private const SPECS_MAX_BYTES = 65535;

    public const STATUS_ACTIVE = 1;

    public const STATUS_INACTIVE = 0;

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
                p.id,
                p.category_id,
                p.brand_id,
                p.name,
                p.slug,
                p.description,
                p.specs,
                p.active,
                p.created_at,

                c.name AS category_name,
                c.slug AS category_slug,

                b.name AS brand_name,
                b.slug AS brand_slug,

                (
                    SELECT MIN(v.price)
                    FROM product_variants AS v
                    WHERE v.product_id = p.id
                        AND v.active = 1
                ) AS min_price,

                (
                    SELECT MAX(v.price)
                    FROM product_variants AS v
                    WHERE v.product_id = p.id
                        AND v.active = 1
                ) AS max_price,

                (
                    SELECT COALESCE(SUM(v.stock), 0)
                    FROM product_variants AS v
                    WHERE v.product_id = p.id
                        AND v.active = 1
                ) AS total_stock,

                (
                    SELECT i.path
                    FROM product_images AS i
                    WHERE i.product_id = p.id
                    ORDER BY i.id ASC
                    LIMIT 1
                ) AS thumbnail

            FROM products AS p

            INNER JOIN categories AS c
                ON c.id = p.category_id

            INNER JOIN brands AS b
                ON b.id = p.brand_id
        ';
    }

    /*
    |--------------------------------------------------------------------------
    | Get All Products
    |--------------------------------------------------------------------------
    */

    public function getAll(): array
    {
        $sql = $this->baseSelect() . '
            ORDER BY p.id DESC
        ';

        return $this->hydrateMany(
            $this->db->query($sql)->fetchAll()
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Get Paginated Products
    |--------------------------------------------------------------------------
    */

    public function getPaginated(
        int $limit = 20,
        int $offset = 0
    ): array {
        $limit = max(1, min($limit, 100));

        $offset = max(0, $offset);

        $sql = $this->baseSelect() . '
            ORDER BY p.id DESC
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
    | Find Product By ID
    |--------------------------------------------------------------------------
    */

    public function findById(int $id): ?array
    {
        $sql = $this->baseSelect() . '
            WHERE p.id = :id
            LIMIT 1
        ';

        $statement = $this->db->prepare($sql);

        $statement->execute([
            'id' => $id,
        ]);

        $product = $statement->fetch();

        return $product === false
            ? null
            : $this->hydrate($product);
    }

    /*
    |--------------------------------------------------------------------------
    | Find Product By Slug
    |--------------------------------------------------------------------------
    */

    public function findBySlug(string $slug): ?array
    {
        $slug = strtolower(trim($slug));

        $sql = $this->baseSelect() . '
            WHERE p.slug = :slug
            LIMIT 1
        ';

        $statement = $this->db->prepare($sql);

        $statement->execute([
            'slug' => $slug,
        ]);

        $product = $statement->fetch();

        return $product === false
            ? null
            : $this->hydrate($product);
    }

    /*
    |--------------------------------------------------------------------------
    | Find Active Product By Slug
    |--------------------------------------------------------------------------
    */

    public function findActiveBySlug(
        string $slug
    ): ?array {
        $product = $this->findBySlug($slug);

        if (
            $product === null
            || $product['active'] !== self::STATUS_ACTIVE
        ) {
            return null;
        }

        return $product;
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
            FROM products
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
    | Create Product
    |--------------------------------------------------------------------------
    */

    public function create(
        int $categoryId,
        int $brandId,
        string $name,
        ?string $description = null,
        array $specs = [],
        ?string $slug = null,
        int $active = self::STATUS_INACTIVE
    ): int {
        $name = trim($name);

        $slug = $slug === null
            ? self::generateSlug($name)
            : strtolower(trim($slug));

        $description = $this->normalizeDescription(
            $description
        );

        $this->validateData(
            $categoryId,
            $brandId,
            $name,
            $slug,
            $active
        );

        $jsonSpecs = self::encodeSpecs($specs);

        if ($this->slugExists($slug)) {
            throw new DomainException(
                'Product slug already exists.'
            );
        }

        $sql = '
            INSERT INTO products (
                category_id,
                brand_id,
                name,
                slug,
                description,
                specs,
                active
            ) VALUES (
                :category_id,
                :brand_id,
                :name,
                :slug,
                :description,
                :specs,
                :active
            )
        ';

        $statement = $this->db->prepare($sql);

        try {
            $statement->execute([
                'category_id' => $categoryId,
                'brand_id' => $brandId,
                'name' => $name,
                'slug' => $slug,
                'description' => $description,
                'specs' => $jsonSpecs,
                'active' => $active,
            ]);

        } catch (PDOException $exception) {
            $this->handleWriteException($exception);
        }

        return (int) $this->db->lastInsertId();
    }

    /*
    |--------------------------------------------------------------------------
    | Update Product
    |--------------------------------------------------------------------------
    */

    public function update(
        int $id,
        int $categoryId,
        int $brandId,
        string $name,
        ?string $description,
        array $specs,
        ?string $slug = null,
        ?int $active = null
    ): bool {
        $product = $this->findById($id);

        if ($product === null) {
            return false;
        }

        $name = trim($name);

        $slug = $slug === null
            ? $product['slug']
            : strtolower(trim($slug));

        $active = $active ?? $product['active'];

        $description = $this->normalizeDescription(
            $description
        );

        $this->validateData(
            $categoryId,
            $brandId,
            $name,
            $slug,
            $active
        );

        $jsonSpecs = self::encodeSpecs($specs);

        if ($this->slugExists($slug, $id)) {
            throw new DomainException(
                'Product slug already exists.'
            );
        }

        $sql = '
            UPDATE products
            SET
                category_id = :category_id,
                brand_id = :brand_id,
                name = :name,
                slug = :slug,
                description = :description,
                specs = :specs,
                active = :active
            WHERE id = :id
        ';

        $statement = $this->db->prepare($sql);

        try {
            $statement->execute([
                'id' => $id,
                'category_id' => $categoryId,
                'brand_id' => $brandId,
                'name' => $name,
                'slug' => $slug,
                'description' => $description,
                'specs' => $jsonSpecs,
                'active' => $active,
            ]);

        } catch (PDOException $exception) {
            $this->handleWriteException($exception);
        }

        return $statement->rowCount() > 0
            || $this->findById($id) !== null;
    }

    /*
    |--------------------------------------------------------------------------
    | Update Product Status
    |--------------------------------------------------------------------------
    */

    public function updateStatus(
        int $id,
        int $active
    ): bool {
        $this->validateStatus($active);

        $sql = '
            UPDATE products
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
    | Count Products
    |--------------------------------------------------------------------------
    */

    public function count(
        ?int $active = null
    ): int {
        $sql = 'SELECT COUNT(*) FROM products';

        $parameters = [];

        if ($active !== null) {
            $this->validateStatus($active);

            $sql .= ' WHERE active = :active';

            $parameters['active'] = $active;
        }

        $statement = $this->db->prepare($sql);

        $statement->execute($parameters);

        return (int) $statement->fetchColumn();
    }

    /*
    |--------------------------------------------------------------------------
    | Search Products
    |--------------------------------------------------------------------------
    */

    public function search(
        string $keyword,
        int $limit = 20,
        int $offset = 0
    ): array {
        return $this->getCatalog(
            ['keyword' => $keyword],
            $limit,
            $offset
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Customer Catalog
    |--------------------------------------------------------------------------
    */

    public function getCatalog(
        array $filters = [],
        int $limit = 20,
        int $offset = 0
    ): array {
        $limit = max(1, min($limit, 100));

        $offset = max(0, $offset);

        [$where, $parameters] =
            $this->buildCatalogWhere($filters);

        $sort = $filters['sort'] ?? 'newest';

        $orderBy = match ($sort) {
            'price_asc' => 'min_price ASC, p.id DESC',
            'price_desc' => 'min_price DESC, p.id DESC',
            'name_asc' => 'p.name ASC, p.id DESC',
            'name_desc' => 'p.name DESC, p.id DESC',
            'newest' => 'p.id DESC',

            default => throw new InvalidArgumentException(
                'Invalid catalog sort.'
            ),
        };

        $sql = $this->baseSelect()
            . $where
            . ' ORDER BY ' . $orderBy
            . ' LIMIT :limit OFFSET :offset';

        $statement = $this->db->prepare($sql);

        foreach ($parameters as $key => $value) {
            $statement->bindValue(
                ':' . $key,
                $value,
                is_int($value)
                    ? PDO::PARAM_INT
                    : PDO::PARAM_STR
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
    | Count Catalog Results
    |--------------------------------------------------------------------------
    */

    public function countCatalog(
        array $filters = []
    ): int {
        [$where, $parameters] =
            $this->buildCatalogWhere($filters);

        $sql = '
            SELECT COUNT(*)
            FROM products AS p

            INNER JOIN categories AS c
                ON c.id = p.category_id

            INNER JOIN brands AS b
                ON b.id = p.brand_id
        ' . $where;

        $statement = $this->db->prepare($sql);

        $statement->execute($parameters);

        return (int) $statement->fetchColumn();
    }

    /*
    |--------------------------------------------------------------------------
    | Build Catalog Filters
    |--------------------------------------------------------------------------
    */

    private function buildCatalogWhere(
        array $filters
    ): array {
        $conditions = [
            'p.active = 1',
        ];

        $parameters = [];

        /*
         * Search by product name or brand name.
         */

        if (isset($filters['keyword'])) {
            if (!is_string($filters['keyword'])) {
                throw new InvalidArgumentException(
                    'Invalid search keyword.'
                );
            }

            $keyword = trim($filters['keyword']);

            if (
                !mb_check_encoding($keyword, 'UTF-8')
                || mb_strlen($keyword, 'UTF-8') > 200
            ) {
                throw new InvalidArgumentException(
                    'Invalid search keyword.'
                );
            }

            if ($keyword !== '') {
                $keyword = strtr($keyword, [
                    '!' => '!!',
                    '%' => '!%',
                    '_' => '!_',
                ]);

                $conditions[] = "
                    (
                        p.name LIKE :keyword_name ESCAPE '!'
                        OR b.name LIKE :keyword_brand ESCAPE '!'
                    )
                ";

                $parameters['keyword_name'] =
                    '%' . $keyword . '%';

                $parameters['keyword_brand'] =
                    '%' . $keyword . '%';
            }
        }

        /*
         * Filter by category ID or brand ID.
         */

        foreach (['category_id', 'brand_id'] as $field) {
            if (
                isset($filters[$field])
                && $filters[$field] !== ''
            ) {
                $id = filter_var(
                    $filters[$field],
                    FILTER_VALIDATE_INT,
                    ['options' => ['min_range' => 1]]
                );

                if ($id === false) {
                    throw new InvalidArgumentException(
                        'Invalid catalog filter: ' . $field
                    );
                }

                $conditions[] =
                    'p.' . $field . ' = :' . $field;

                $parameters[$field] = $id;
            }
        }

        /*
         * Filter by category slug or brand slug.
         */

        foreach ([
            'category_slug' => 'c.slug',
            'brand_slug' => 'b.slug',
        ] as $field => $column) {
            if (
                isset($filters[$field])
                && $filters[$field] !== ''
            ) {
                if (
                    !is_string($filters[$field])
                    || strlen($filters[$field]) > 160
                    || preg_match(
                        '/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/',
                        $filters[$field]
                    ) !== 1
                ) {
                    throw new InvalidArgumentException(
                        'Invalid catalog slug.'
                    );
                }

                $conditions[] =
                    $column . ' = :' . $field;

                $parameters[$field] = $filters[$field];
            }
        }

        /*
         * Filter by RAM stored in JSON.
         */

        if (
            isset($filters['ram'])
            && $filters['ram'] !== ''
        ) {
            if (!is_string($filters['ram'])) {
                throw new InvalidArgumentException(
                    'Invalid RAM filter.'
                );
            }

            $ram = self::normalizeRam($filters['ram']);

            $conditions[] = "
                UPPER(
                    REPLACE(
                        JSON_UNQUOTE(
                            JSON_EXTRACT(p.specs, '$.ram')
                        ),
                        ' ',
                        ''
                    )
                ) = :ram
            ";

            $parameters['ram'] = $ram;
        }

        /*
         * All variant filters must match
         * the same active variant.
         */

        $variantConditions = [
            'v.product_id = p.id',
            'v.active = 1',
        ];

        $minPrice = null;

        $maxPrice = null;

        if (
            isset($filters['min_price'])
            && $filters['min_price'] !== ''
        ) {
            $minPrice = $this->validatePrice(
                $filters['min_price']
            );

            $variantConditions[] =
                'v.price >= :min_price';

            $parameters['min_price'] = $minPrice;
        }

        if (
            isset($filters['max_price'])
            && $filters['max_price'] !== ''
        ) {
            $maxPrice = $this->validatePrice(
                $filters['max_price']
            );

            $variantConditions[] =
                'v.price <= :max_price';

            $parameters['max_price'] = $maxPrice;
        }

        if (
            $minPrice !== null
            && $maxPrice !== null
            && $minPrice > $maxPrice
        ) {
            throw new InvalidArgumentException(
                'Minimum price exceeds maximum price.'
            );
        }

        /*
         * Filter by storage and color.
         */

        foreach ([
            'storage' => 40,
            'color' => 80,
        ] as $field => $maxLength) {
            if (
                isset($filters[$field])
                && $filters[$field] !== ''
            ) {
                $value = $filters[$field];

                if (
                    !is_string($value)
                    || !mb_check_encoding($value, 'UTF-8')
                    || trim($value) === ''
                    || mb_strlen($value, 'UTF-8') > $maxLength
                ) {
                    throw new InvalidArgumentException(
                        'Invalid variant filter: ' . $field
                    );
                }

                $variantConditions[] =
                    'v.' . $field . ' = :' . $field;

                $parameters[$field] = trim($value);
            }
        }

        /*
         * Filter products that are in stock.
         */

        if (isset($filters['in_stock'])) {
            $inStock = filter_var(
                $filters['in_stock'],
                FILTER_VALIDATE_BOOLEAN,
                FILTER_NULL_ON_FAILURE
            );

            if ($inStock === null) {
                throw new InvalidArgumentException(
                    'Invalid stock filter.'
                );
            }

            if ($inStock) {
                $variantConditions[] = 'v.stock > 0';
            }
        }

        $conditions[] = '
            EXISTS (
                SELECT 1
                FROM product_variants AS v
                WHERE ' . implode(
                    ' AND ',
                    $variantConditions
                ) . '
            )
        ';

        return [
            ' WHERE ' . implode(' AND ', $conditions),
            $parameters,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Related Products
    |--------------------------------------------------------------------------
    */

    public function getRelated(
        int $productId,
        int $limit = 8
    ): array {
        $product = $this->findById($productId);

        if (
            $product === null
            || $product['active'] !== self::STATUS_ACTIVE
        ) {
            return [];
        }

        $limit = max(1, min($limit, 20));

        $sql = $this->baseSelect() . '
            WHERE p.active = 1
                AND p.id != :product_id
                AND p.category_id = :category_id
                AND EXISTS (
                    SELECT 1
                    FROM product_variants AS v
                    WHERE v.product_id = p.id
                        AND v.active = 1
                )

            ORDER BY
                CASE
                    WHEN p.brand_id = :brand_id THEN 0
                    ELSE 1
                END,
                p.id DESC

            LIMIT :limit
        ';

        $statement = $this->db->prepare($sql);

        $statement->bindValue(
            ':product_id',
            $productId,
            PDO::PARAM_INT
        );

        $statement->bindValue(
            ':category_id',
            $product['category_id'],
            PDO::PARAM_INT
        );

        $statement->bindValue(
            ':brand_id',
            $product['brand_id'],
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
    | Generate Vietnamese Slug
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
    | Encode Product Specifications
    |--------------------------------------------------------------------------
    */

    public static function encodeSpecs(
        array $specs
    ): string {
        foreach ($specs as $key => $value) {
            if (
                !is_string($key)
                || preg_match(
                    '/\A[a-z][a-z0-9_]{0,63}\z/',
                    $key
                ) !== 1
            ) {
                throw new InvalidArgumentException(
                    'Invalid specification key.'
                );
            }

            if (
                !is_scalar($value)
                && $value !== null
            ) {
                throw new InvalidArgumentException(
                    'Specification values must be scalar or null.'
                );
            }
        }

        if (array_key_exists('ram', $specs)) {
            if (!is_string($specs['ram'])) {
                throw new InvalidArgumentException(
                    'RAM must be a string.'
                );
            }

            $specs['ram'] = self::normalizeRam(
                $specs['ram']
            );
        }

        try {
            $json = json_encode(
                (object) $specs,
                JSON_UNESCAPED_UNICODE
                    | JSON_UNESCAPED_SLASHES
                    | JSON_THROW_ON_ERROR
            );

        } catch (JsonException $exception) {
            throw new InvalidArgumentException(
                'Invalid product specifications.',
                0,
                $exception
            );
        }

        if (strlen($json) > self::SPECS_MAX_BYTES) {
            throw new InvalidArgumentException(
                'Product specifications are too large.'
            );
        }

        return $json;
    }

    /*
    |--------------------------------------------------------------------------
    | Decode Product Specifications
    |--------------------------------------------------------------------------
    */

    public static function decodeSpecs(
        string $json
    ): array {
        $decoded = json_decode(
            $json,
            false,
            512,
            JSON_THROW_ON_ERROR
        );

        if (!$decoded instanceof \stdClass) {
            throw new DomainException(
                'Product specifications must be a JSON object.'
            );
        }

        return json_decode(
            $json,
            true,
            512,
            JSON_THROW_ON_ERROR
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Normalize RAM
    |--------------------------------------------------------------------------
    */

    private static function normalizeRam(
        string $ram
    ): string {
        $ram = strtoupper(
            str_replace(' ', '', trim($ram))
        );

        if (
            preg_match(
                '/\A[1-9][0-9]{0,2}GB\z/',
                $ram
            ) !== 1
        ) {
            throw new InvalidArgumentException(
                'RAM must use a format such as 8GB or 12GB.'
            );
        }

        return $ram;
    }

    /*
    |--------------------------------------------------------------------------
    | Normalize Product Result
    |--------------------------------------------------------------------------
    */

    private function hydrate(array $product): array
    {
        $product['id'] = (int) $product['id'];

        $product['category_id'] =
            (int) $product['category_id'];

        $product['brand_id'] =
            (int) $product['brand_id'];

        $product['active'] =
            (int) $product['active'];

        $product['specs'] = self::decodeSpecs(
            $product['specs']
        );

        $product['min_price'] =
            $product['min_price'] === null
                ? null
                : (int) $product['min_price'];

        $product['max_price'] =
            $product['max_price'] === null
                ? null
                : (int) $product['max_price'];

        $product['total_stock'] =
            (int) $product['total_stock'];

        return $product;
    }

    private function hydrateMany(
        array $products
    ): array {
        return array_map(
            fn (array $product): array =>
                $this->hydrate($product),
            $products
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Validate Product Data
    |--------------------------------------------------------------------------
    */

    private function validateData(
        int $categoryId,
        int $brandId,
        string $name,
        string $slug,
        int $active
    ): void {
        if (
            !mb_check_encoding($name, 'UTF-8')
            || trim($name) === ''
            || mb_strlen($name, 'UTF-8')
                > self::NAME_MAX_LENGTH
            || preg_match(
                '/[\x00-\x1F\x7F]/',
                $name
            ) === 1
        ) {
            throw new InvalidArgumentException(
                'Product name must contain between 1 and 200 valid characters.'
            );
        }

        if (
            $slug === ''
            || strlen($slug) > self::SLUG_MAX_LENGTH
            || preg_match(
                '/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/',
                $slug
            ) !== 1
        ) {
            throw new InvalidArgumentException(
                'Invalid product slug.'
            );
        }

        $this->validateStatus($active);

        $categoryModel = new Category($this->db);

        $brandModel = new Brand($this->db);

        if (
            $categoryId <= 0
            || $categoryModel->findById($categoryId) === null
        ) {
            throw new DomainException(
                'Category does not exist.'
            );
        }

        if (
            $brandId <= 0
            || $brandModel->findById($brandId) === null
        ) {
            throw new DomainException(
                'Brand does not exist.'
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
                'Invalid product status.'
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Validate Price Filter
    |--------------------------------------------------------------------------
    */

    private function validatePrice(
        mixed $price
    ): int {
        if (
            !is_int($price)
            && !is_string($price)
        ) {
            throw new InvalidArgumentException(
                'Invalid product price.'
            );
        }

        $price = filter_var(
            $price,
            FILTER_VALIDATE_INT,
            [
                'options' => [
                    'min_range' => 0,
                    'max_range' => 99999999999999,
                ],
            ]
        );

        if ($price === false) {
            throw new InvalidArgumentException(
                'Invalid product price.'
            );
        }

        return $price;
    }

    /*
    |--------------------------------------------------------------------------
    | Normalize Description
    |--------------------------------------------------------------------------
    */

    private function normalizeDescription(
        ?string $description
    ): ?string {
        if ($description === null) {
            return null;
        }

        $description = trim($description);

        if ($description === '') {
            return null;
        }

        if (
            !mb_check_encoding($description, 'UTF-8')
            || strlen($description)
                > self::DESCRIPTION_MAX_BYTES
        ) {
            throw new InvalidArgumentException(
                'Invalid product description.'
            );
        }

        return $description;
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
                'Product slug already exists.',
                0,
                $exception
            );
        }

        if ($errorCode === 1452) {
            throw new DomainException(
                'Category or brand does not exist.',
                0,
                $exception
            );
        }

        throw $exception;
    }
}
