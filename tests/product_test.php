<?php

declare(strict_types=1);

use App\Core\Controller;
use App\Core\Database;
use App\Core\Upload;
use App\Models\Category;
use App\Models\Brand;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ProductImage;
use App\Models\InventoryTransaction;
use App\Controllers\CategoryController;
use App\Controllers\BrandController;
use App\Controllers\ProductController;
use App\Controllers\InventoryController;
use App\Controllers\CatalogController;
use App\Controllers\ProductDetailController;
use Dotenv\Dotenv;
use FastRoute\Dispatcher;
use FastRoute\RouteCollector;

use function FastRoute\simpleDispatcher;

/*
|--------------------------------------------------------------------------
| CLI Protection
|--------------------------------------------------------------------------
*/

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('403 - CLI only.');
}

ob_start();

error_reporting(E_ALL);

ini_set('display_errors', '1');

/*
|--------------------------------------------------------------------------
| Test State
|--------------------------------------------------------------------------
*/

$total = 0;
$passed = 0;
$failed = 0;
$fatal = false;

$pdo = null;

$transactionStarted = false;

$fixtures = [];

$startedAt = microtime(true);

/*
|--------------------------------------------------------------------------
| Test Helpers
|--------------------------------------------------------------------------
*/

function section(string $title): void
{
    echo PHP_EOL;
    echo str_repeat('-', 60) . PHP_EOL;
    echo $title . PHP_EOL;
    echo str_repeat('-', 60) . PHP_EOL;
}

function test(string $name, callable $callback): void
{
    global $total, $passed, $failed;

    $total++;

    try {
        if ($callback() !== true) {
            throw new RuntimeException('Expected true.');
        }

        $passed++;

        printf("[PASS] %02d - %s\n", $total, $name);

    } catch (Throwable $exception) {
        $failed++;

        printf("[FAIL] %02d - %s\n", $total, $name);

        echo '       Error type: '
            . get_class($exception)
            . PHP_EOL;

        echo '       Location: '
            . basename($exception->getFile())
            . ':'
            . $exception->getLine()
            . PHP_EOL;
    }
}

function expectException(
    callable $callback,
    string $exceptionClass
): bool {
    try {
        $callback();

        return false;

    } catch (Throwable $exception) {
        return $exception instanceof $exceptionClass;
    }
}

function invokePrivate(
    object $object,
    string $method,
    mixed ...$arguments
): mixed {
    $reflection = new ReflectionMethod(
        $object,
        $method
    );

    return $reflection->invoke(
        $object,
        ...$arguments
    );
}

function requireCondition(
    bool $condition,
    string $message
): void {
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function rememberFixture(
    string $table,
    string $column,
    int|string $value
): void {
    global $fixtures;

    $fixtures[] = [
        'table' => $table,
        'column' => $column,
        'value' => $value,
    ];
}

function containsId(array $rows, int $id): bool
{
    foreach ($rows as $row) {
        if ((int) $row['id'] === $id) {
            return true;
        }
    }

    return false;
}

/*
|--------------------------------------------------------------------------
| Bootstrap
|--------------------------------------------------------------------------
*/

try {
    $basePath = dirname(__DIR__);

    require $basePath . '/vendor/autoload.php';

    Dotenv::createImmutable($basePath)->load();

    requireCondition(
        ($_ENV['APP_ENV'] ?? '') === 'local',
        'Tests require APP_ENV=local.'
    );

    date_default_timezone_set(
        $_ENV['APP_TIMEZONE'] ?? 'Asia/Ho_Chi_Minh'
    );

    echo str_repeat('=', 60) . PHP_EOL;
    echo 'PHONE STORE - PRODUCT AND INVENTORY TEST' . PHP_EOL;
    echo str_repeat('=', 60) . PHP_EOL;

    /*
    |--------------------------------------------------------------------------
    | A. Environment Tests
    |--------------------------------------------------------------------------
    */

    section('A. ENVIRONMENT TESTS');

    test('PHP version >= 8.2', function (): bool {
        return PHP_VERSION_ID >= 80200;
    });

    test('Required PHP extensions', function (): bool {
        foreach ([
            'pdo_mysql',
            'mbstring',
            'fileinfo',
            'gd',
        ] as $extension) {
            if (!extension_loaded($extension)) {
                return false;
            }
        }

        return true;
    });

    test('PSR-4 model and controller autoload', function (): bool {
        foreach ([
            Category::class,
            Brand::class,
            Product::class,
            ProductVariant::class,
            ProductImage::class,
            InventoryTransaction::class,
            CategoryController::class,
            BrandController::class,
            ProductController::class,
            InventoryController::class,
            CatalogController::class,
            ProductDetailController::class,
            Upload::class,
        ] as $class) {
            if (!class_exists($class)) {
                return false;
            }
        }

        return true;
    });

    $pdo = Database::getConnection();

    test('Database connection', function () use ($pdo): bool {
        return (int) $pdo
            ->query('SELECT 1')
            ->fetchColumn() === 1;
    });

    /*
    |--------------------------------------------------------------------------
    | Database Safety Checks
    |--------------------------------------------------------------------------
    */

    requireCondition(
        !$pdo->inTransaction(),
        'Unexpected active transaction.'
    );

    $tables = [
        'categories',
        'brands',
        'products',
        'product_variants',
        'product_images',
        'inventory_transactions',
    ];

    $engineStatement = $pdo->prepare(
        'SELECT ENGINE
         FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE()
         AND TABLE_NAME = :table_name'
    );

    foreach ($tables as $table) {
        $engineStatement->execute([
            'table_name' => $table,
        ]);

        requireCondition(
            strcasecmp(
                (string) $engineStatement->fetchColumn(),
                'InnoDB'
            ) === 0,
            'Required InnoDB table missing.'
        );

        $engineStatement->closeCursor();
    }

    test('All six tables support transactions', function (): bool {
        return true;
    });

    /*
     * APP_ENV=local does not guarantee a separate database.
     * Require explicit permission before writing test fixtures.
     */

    requireCondition(
        in_array('--allow-db-write', $argv, true),
        'Use --allow-db-write to authorize test fixtures.'
    );

    requireCondition(
        $pdo->beginTransaction(),
        'Unable to begin test transaction.'
    );

    $transactionStarted = true;

    echo '[INFO] Database transaction started.' . PHP_EOL;

    $suffix = bin2hex(random_bytes(12));

    $categoryModel = new Category($pdo);
    $brandModel = new Brand($pdo);
    $productModel = new Product($pdo);
    $variantModel = new ProductVariant($pdo);
    $imageModel = new ProductImage($pdo);
    $inventoryModel = new InventoryTransaction($pdo);

    /*
    |--------------------------------------------------------------------------
    | B. Category Tests
    |--------------------------------------------------------------------------
    */

    section('B. CATEGORY MODEL TESTS');

    $categorySlug = 'm03-category-' . $suffix;

    rememberFixture(
        'categories',
        'slug',
        $categorySlug
    );

    $categoryId = $categoryModel->create(
        'M03 Test Smartphones',
        $categorySlug
    );

    requireCondition(
        $categoryId > 0,
        'Unable to create category fixture.'
    );

    test('Create and find category', function () use (
        $categoryModel,
        $categoryId,
        $categorySlug
    ): bool {
        $row = $categoryModel->findById($categoryId);

        return $row !== null
            && $row['slug'] === $categorySlug;
    });

    test('Category slug lookup', function () use (
        $categoryModel,
        $categoryId,
        $categorySlug
    ): bool {
        $row = $categoryModel->findBySlug($categorySlug);

        return $row !== null
            && (int) $row['id'] === $categoryId;
    });

    test('Vietnamese category slug generation', function (): bool {
        return Category::generateSlug(
            'Điện thoại thông minh'
        ) === 'dien-thoai-thong-minh';
    });

    test('Duplicate category slug rejected', function () use (
        $categoryModel,
        $categorySlug
    ): bool {
        return expectException(
            fn () => $categoryModel->create(
                'Duplicate Category',
                $categorySlug
            ),
            DomainException::class
        );
    });

    test('Update category preserves slug', function () use (
        $categoryModel,
        $categoryId,
        $categorySlug
    ): bool {
        $updated = $categoryModel->update(
            $categoryId,
            'M03 Updated Smartphones'
        );

        $row = $categoryModel->findById($categoryId);

        return $updated
            && $row !== null
            && $row['name'] === 'M03 Updated Smartphones'
            && $row['slug'] === $categorySlug;
    });

    test('Delete unused category', function () use (
        $categoryModel,
        $suffix
    ): bool {
        $slug = 'm03-unused-category-' . $suffix;

        rememberFixture('categories', 'slug', $slug);

        $id = $categoryModel->create(
            'M03 Unused Category',
            $slug
        );

        return $categoryModel->delete($id)
            && $categoryModel->findById($id) === null;
    });

    /*
    |--------------------------------------------------------------------------
    | C. Brand Tests
    |--------------------------------------------------------------------------
    */

    section('C. BRAND MODEL TESTS');

    $brandSlug = 'm03-brand-' . $suffix;

    rememberFixture('brands', 'slug', $brandSlug);

    $brandId = $brandModel->create(
        'M03 Test Brand',
        $brandSlug
    );

    requireCondition(
        $brandId > 0,
        'Unable to create brand fixture.'
    );

    test('Create and find brand', function () use (
        $brandModel,
        $brandId,
        $brandSlug
    ): bool {
        $row = $brandModel->findById($brandId);

        return $row !== null
            && $row['slug'] === $brandSlug;
    });

    test('Brand slug lookup', function () use (
        $brandModel,
        $brandId,
        $brandSlug
    ): bool {
        $row = $brandModel->findBySlug($brandSlug);

        return $row !== null
            && (int) $row['id'] === $brandId;
    });

    test('Vietnamese brand slug generation', function (): bool {
        return Brand::generateSlug(
            'Thương hiệu Việt'
        ) === 'thuong-hieu-viet';
    });

    test('Duplicate brand slug rejected', function () use (
        $brandModel,
        $brandSlug
    ): bool {
        return expectException(
            fn () => $brandModel->create(
                'Duplicate Brand',
                $brandSlug
            ),
            DomainException::class
        );
    });

    test('Update brand preserves slug', function () use (
        $brandModel,
        $brandId,
        $brandSlug
    ): bool {
        $updated = $brandModel->update(
            $brandId,
            'M03 Updated Brand'
        );

        $row = $brandModel->findById($brandId);

        return $updated
            && $row !== null
            && $row['name'] === 'M03 Updated Brand'
            && $row['slug'] === $brandSlug;
    });

    test('Delete unused brand', function () use (
        $brandModel,
        $suffix
    ): bool {
        $slug = 'm03-unused-brand-' . $suffix;

        rememberFixture('brands', 'slug', $slug);

        $id = $brandModel->create(
            'M03 Unused Brand',
            $slug
        );

        return $brandModel->delete($id)
            && $brandModel->findById($id) === null;
    });

    /*
    |--------------------------------------------------------------------------
    | D. Product Tests
    |--------------------------------------------------------------------------
    */

    section('D. PRODUCT MODEL TESTS');

    $productSlug = 'm03-phone-' . $suffix;

    rememberFixture('products', 'slug', $productSlug);

    $productId = $productModel->create(
        $categoryId,
        $brandId,
        'M03 Test Phone ' . $suffix,
        'Temporary product test fixture.',
        [
            'ram' => '8GB',
            'battery' => '5000mAh',
        ],
        $productSlug
    );

    requireCondition(
        $productId > 0,
        'Unable to create product fixture.'
    );

    test('New product is inactive', function () use (
        $productModel,
        $productId
    ): bool {
        $row = $productModel->findById($productId);

        return $row !== null
            && (int) $row['active'] === 0;
    });

    test('Product JSON specifications', function () use (
        $productModel,
        $productId
    ): bool {
        $row = $productModel->findById($productId);

        return $row !== null
            && is_array($row['specs'])
            && $row['specs']['ram'] === '8GB'
            && $row['specs']['battery'] === '5000mAh';
    });

    test('JSON specs round trip', function (): bool {
        $json = Product::encodeSpecs([
            'ram' => '8GB',
            'battery' => '5000mAh',
        ]);

        $specs = Product::decodeSpecs($json);

        return $specs['ram'] === '8GB'
            && $specs['battery'] === '5000mAh';
    });

    test('Duplicate product slug rejected', function () use (
        $productModel,
        $categoryId,
        $brandId,
        $productSlug
    ): bool {
        return expectException(
            fn () => $productModel->create(
                $categoryId,
                $brandId,
                'Duplicate Product',
                null,
                [],
                $productSlug
            ),
            DomainException::class
        );
    });

    test('Inactive product hidden from public lookup', function () use (
        $productModel,
        $productSlug
    ): bool {
        return $productModel->findActiveBySlug(
            $productSlug
        ) === null;
    });

    test('Update product specifications', function () use (
        $productModel,
        $productId,
        $categoryId,
        $brandId,
        $productSlug,
        $suffix
    ): bool {
        $updated = $productModel->update(
            $productId,
            $categoryId,
            $brandId,
            'M03 Updated Phone ' . $suffix,
            'Updated temporary fixture.',
            [
                'ram' => '8GB',
                'battery' => '6000mAh',
            ]
        );

        $row = $productModel->findById($productId);

        return $updated
            && $row !== null
            && $row['slug'] === $productSlug
            && $row['specs']['battery'] === '6000mAh'
            && (int) $row['active'] === 0;
    });

    test('Category linked to product cannot be deleted', function () use (
        $categoryModel,
        $categoryId
    ): bool {
        return $categoryModel->hasProducts($categoryId)
            && expectException(
                fn () => $categoryModel->delete($categoryId),
                DomainException::class
            );
    });

    test('Brand linked to product cannot be deleted', function () use (
        $brandModel,
        $brandId
    ): bool {
        return $brandModel->hasProducts($brandId)
            && expectException(
                fn () => $brandModel->delete($brandId),
                DomainException::class
            );
    });

    /*
    |--------------------------------------------------------------------------
    | E. Product Variant Tests
    |--------------------------------------------------------------------------
    */

    section('E. PRODUCT VARIANT TESTS');

    $skuPrefix = 'M03-' . strtoupper($suffix);

    $skuA = $skuPrefix . '-A';
    $skuB = $skuPrefix . '-B';
    $skuC = $skuPrefix . '-C';
    $skuD = $skuPrefix . '-D';

    foreach ([$skuA, $skuB, $skuC, $skuD] as $sku) {
        rememberFixture('product_variants', 'sku', $sku);
    }

    $variantA = $variantModel->create(
        $productId,
        $skuA,
        'Black',
        '128GB',
        5000000
    );

    $variantB = $variantModel->create(
        $productId,
        $skuB,
        'Blue',
        '256GB',
        7000000,
        1
    );

    $variantC = $variantModel->create(
        $productId,
        $skuC,
        'Black',
        '256GB',
        4000000,
        1
    );

    $variantD = $variantModel->create(
        $productId,
        $skuD,
        'White',
        '512GB',
        3000000,
        0
    );

    foreach ([
        $variantA,
        $variantB,
        $variantC,
        $variantD,
    ] as $variantId) {
        requireCondition(
            $variantId > 0,
            'Unable to create variant fixture.'
        );

        rememberFixture(
            'inventory_transactions',
            'variant_id',
            $variantId
        );
    }

    test('New variant starts inactive with zero stock', function () use (
        $variantModel,
        $variantA
    ): bool {
        $row = $variantModel->findById($variantA);

        return $row !== null
            && (int) $row['active'] === 0
            && (int) $row['stock'] === 0;
    });

    test('Variant SKU lookup', function () use (
        $variantModel,
        $variantA,
        $skuA
    ): bool {
        $row = $variantModel->findBySku(strtolower($skuA));

        return $row !== null
            && (int) $row['id'] === $variantA;
    });

    test('Duplicate SKU rejected', function () use (
        $variantModel,
        $productId,
        $skuA
    ): bool {
        return expectException(
            fn () => $variantModel->create(
                $productId,
                $skuA,
                'Red',
                '128GB',
                6000000
            ),
            DomainException::class
        );
    });

    test('Duplicate color and storage rejected', function () use (
        $variantModel,
        $productId,
        $skuPrefix
    ): bool {
        rememberFixture(
            'product_variants',
            'sku',
            $skuPrefix . '-DUP'
        );

        return expectException(
            fn () => $variantModel->create(
                $productId,
                $skuPrefix . '-DUP',
                'Black',
                '128GB',
                6000000
            ),
            DomainException::class
        );
    });

    test('Negative variant price rejected', function () use (
        $variantModel,
        $variantA
    ): bool {
        return expectException(
            fn () => $variantModel->updatePrice(
                $variantA,
                -1
            ),
            InvalidArgumentException::class
        );
    });

    test('Activate product variant', function () use (
        $variantModel,
        $variantA
    ): bool {
        return $variantModel->activate($variantA)
            && (int) $variantModel
                ->findById($variantA)['active'] === 1;
    });

    test('Activate product', function () use (
        $productModel,
        $productId,
        $productSlug
    ): bool {
        return $productModel->activate($productId)
            && $productModel->findActiveBySlug(
                $productSlug
            ) !== null;
    });

    test('Active variants exclude inactive variant', function () use (
        $variantModel,
        $productId,
        $variantD
    ): bool {
        $rows = $variantModel->findActiveByProductId(
            $productId
        );

        return count($rows) === 3
            && !containsId($rows, $variantD);
    });

    /*
    |--------------------------------------------------------------------------
    | F. Inventory Tests
    |--------------------------------------------------------------------------
    */

    section('F. INVENTORY TRANSACTION TESTS');

    test('Import stock', function () use (
        $inventoryModel,
        $variantA
    ): bool {
        $result = $inventoryModel->importStock(
            $variantA,
            20,
            'M03 Test Import'
        );

        return $result['changed'] === true
            && $result['stock_before'] === 0
            && $result['delta'] === 20
            && $result['stock_after'] === 20;
    });

    test('Export stock', function () use (
        $inventoryModel,
        $variantA
    ): bool {
        $result = $inventoryModel->exportStock(
            $variantA,
            5,
            'M03 Test Export'
        );

        return $result['stock_before'] === 20
            && $result['delta'] === -5
            && $result['stock_after'] === 15;
    });

    test('Adjust stock', function () use (
        $inventoryModel,
        $variantA
    ): bool {
        $result = $inventoryModel->adjustStock(
            $variantA,
            10,
            'M03 Test Adjustment'
        );

        return $result['stock_before'] === 15
            && $result['delta'] === -5
            && $result['stock_after'] === 10;
    });

    test('No-op adjustment does not create ledger', function () use (
        $inventoryModel,
        $variantA
    ): bool {
        $before = $inventoryModel->count($variantA);

        $result = $inventoryModel->adjustStock(
            $variantA,
            10,
            'M03 Test No-op'
        );

        return $result['changed'] === false
            && $result['transaction_id'] === null
            && $inventoryModel->count($variantA) === $before;
    });

    test('Negative stock prevented', function () use (
        $inventoryModel,
        $variantA
    ): bool {
        $before = $inventoryModel->count($variantA);

        $rejected = expectException(
            fn () => $inventoryModel->exportStock(
                $variantA,
                11,
                'M03 Invalid Export'
            ),
            DomainException::class
        );

        return $rejected
            && $inventoryModel->getCurrentStock($variantA) === 10
            && $inventoryModel->count($variantA) === $before;
    });

    test('Inventory ledger consistency', function () use (
        $inventoryModel,
        $variantA
    ): bool {
        $summary = $inventoryModel->getSummary($variantA);

        return $summary['transaction_count'] === 3
            && $summary['total_in'] === 20
            && $summary['total_out'] === 10
            && $summary['net_change'] === 10;
    });

    test('Import stock for second variant', function () use (
        $inventoryModel,
        $variantB
    ): bool {
        $result = $inventoryModel->importStock(
            $variantB,
            5,
            'M03 Test Second Variant'
        );

        return $result['stock_after'] === 5;
    });

    test('Purchasable variant stock validation', function () use (
        $variantModel,
        $variantA,
        $variantC,
        $variantD
    ): bool {
        return $variantModel->hasEnoughStock($variantA, 10)
            && !$variantModel->hasEnoughStock($variantA, 11)
            && !$variantModel->hasEnoughStock($variantC, 1)
            && !$variantModel->hasEnoughStock($variantD, 1);
    });

    test('Total product stock is consistent', function () use (
        $variantModel,
        $productId
    ): bool {
        return $variantModel->getTotalStock(
            $productId,
            true
        ) === 15;
    });

    test('Inventory operations preserve outer transaction', function () use (
        $pdo
    ): bool {
        return $pdo->inTransaction();
    });

    requireCondition(
        $pdo->inTransaction(),
        'Outer transaction unexpectedly closed.'
    );

    /*
    |--------------------------------------------------------------------------
    | G. Product Image Tests
    |--------------------------------------------------------------------------
    */

    section('G. PRODUCT IMAGE TESTS');

    $pathA = 'uploads/products/'
        . bin2hex(random_bytes(16))
        . '.jpg';

    $pathB = 'uploads/products/'
        . bin2hex(random_bytes(16))
        . '.webp';

    rememberFixture('product_images', 'path', $pathA);
    rememberFixture('product_images', 'path', $pathB);

    $imageA = $imageModel->create(
        $productId,
        $pathA
    );

    $imageB = $imageModel->create(
        $productId,
        $pathB
    );

    test('Create and find product images', function () use (
        $imageModel,
        $productId
    ): bool {
        return count(
            $imageModel->findByProductId($productId)
        ) === 2;
    });

    test('Primary image is first image', function () use (
        $imageModel,
        $productId,
        $pathA
    ): bool {
        return $imageModel->getPrimaryPath(
            $productId
        ) === $pathA;
    });

    test('Image ownership validation', function () use (
        $imageModel,
        $imageA,
        $productId
    ): bool {
        return $imageModel->belongsToProduct(
            $imageA,
            $productId
        );
    });

    test('Duplicate image path rejected', function () use (
        $imageModel,
        $productId,
        $pathA
    ): bool {
        return expectException(
            fn () => $imageModel->create(
                $productId,
                $pathA
            ),
            DomainException::class
        );
    });

    test('Unsafe image paths rejected', function (): bool {
        return !ProductImage::isValidPath(
            '../config/database.php'
        )
            && !ProductImage::isValidPath(
                'uploads/products/test.php'
            )
            && !ProductImage::isValidPath(
                'https://example.com/image.jpg'
            );
    });

    /*
    |--------------------------------------------------------------------------
    | H. Upload Security Tests
    |--------------------------------------------------------------------------
    */

    section('H. UPLOAD SECURITY TESTS');

    $upload = new Upload();

    test('Upload size configuration is positive', function () use (
        $upload
    ): bool {
        return $upload->getMaxSize() > 0;
    });

    test('Generated upload paths accepted', function () use (
        $upload,
        $pathA,
        $pathB
    ): bool {
        return $upload->isValidPath($pathA)
            && $upload->isValidPath($pathB);
    });

    test('Unsafe upload paths rejected', function () use (
        $upload
    ): bool {
        return !$upload->isValidPath(
            '../.env'
        )
            && !$upload->isValidPath(
                'uploads/products/shell.php'
            )
            && !$upload->isValidPath(
                'uploads/products/../../index.php'
            );
    });

    test('Fake CLI upload rejected', function () use (
        $upload
    ): bool {
        return expectException(
            fn () => $upload->validateImage([
                'name' => 'fake.jpg',
                'type' => 'image/jpeg',
                'tmp_name' => __FILE__,
                'error' => UPLOAD_ERR_OK,
                'size' => filesize(__FILE__),
            ]),
            DomainException::class
        );
    });

    test('No physical fixture images created', function () use (
        $upload,
        $pathA,
        $pathB
    ): bool {
        return !$upload->exists($pathA)
            && !$upload->exists($pathB);
    });

    /*
    |--------------------------------------------------------------------------
    | I. Catalog Model Tests
    |--------------------------------------------------------------------------
    */

    section('I. PRODUCT CATALOG TESTS');

    $filters = [
        'category_id' => $categoryId,
        'brand_id' => $brandId,
    ];

    test('Active product appears in catalog', function () use (
        $productModel,
        $filters,
        $productId
    ): bool {
        return containsId(
            $productModel->getCatalog($filters),
            $productId
        );
    });

    test('Catalog count matches isolated fixture', function () use (
        $productModel,
        $filters
    ): bool {
        return $productModel->countCatalog($filters) === 1;
    });

    test('Catalog RAM filter', function () use (
        $productModel,
        $filters,
        $productId
    ): bool {
        return containsId(
            $productModel->getCatalog(
                $filters + ['ram' => '8GB']
            ),
            $productId
        )
            && $productModel->countCatalog(
                $filters + ['ram' => '16GB']
            ) === 0;
    });

    test('Catalog matching variant filter', function () use (
        $productModel,
        $filters,
        $productId
    ): bool {
        return containsId(
            $productModel->getCatalog(
                $filters + [
                    'color' => 'Blue',
                    'storage' => '256GB',
                ]
            ),
            $productId
        );
    });

    test('Same variant filtering prevents false match', function () use (
        $productModel,
        $filters
    ): bool {
        return $productModel->countCatalog(
            $filters + [
                'color' => 'Blue',
                'storage' => '128GB',
            ]
        ) === 0;
    });

    test('Stock filter applies to matching variant', function () use (
        $productModel,
        $filters
    ): bool {
        return $productModel->countCatalog(
            $filters + [
                'color' => 'Black',
                'storage' => '256GB',
                'in_stock' => true,
            ]
        ) === 0;
    });

    test('Catalog price range filter', function () use (
        $productModel,
        $filters
    ): bool {
        return $productModel->countCatalog(
            $filters + [
                'min_price' => 6000000,
                'max_price' => 8000000,
            ]
        ) === 1
            && $productModel->countCatalog(
                $filters + [
                    'min_price' => 8000000,
                ]
            ) === 0;
    });

    test('Catalog keyword search', function () use (
        $productModel,
        $filters,
        $suffix
    ): bool {
        return $productModel->countCatalog(
            $filters + ['keyword' => $suffix]
        ) === 1;
    });

    test('Inactive product excluded from catalog', function () use (
        $productModel,
        $productId,
        $filters
    ): bool {
        $productModel->deactivate($productId);

        try {
            return $productModel->countCatalog($filters) === 0;

        } finally {
            $productModel->activate($productId);
        }
    });

    /*
    |--------------------------------------------------------------------------
    | J. Controller Tests
    |--------------------------------------------------------------------------
    */

    section('J. ADMIN CONTROLLER TESTS');

    $categoryController = new CategoryController(
        $categoryModel
    );

    $brandController = new BrandController(
        $brandModel
    );

    $productController = new ProductController($pdo);

    $inventoryController = new InventoryController($pdo);

    $catalogController = new CatalogController($pdo);

    $detailController = new ProductDetailController($pdo);

    test('Controllers extend MVC base controller', function () use (
        $categoryController,
        $brandController,
        $productController,
        $inventoryController,
        $catalogController,
        $detailController
    ): bool {
        foreach ([
            $categoryController,
            $brandController,
            $productController,
            $inventoryController,
            $catalogController,
            $detailController,
        ] as $controller) {
            if (!$controller instanceof Controller) {
                return false;
            }
        }

        return true;
    });

    test('Category controller pagination', function () use (
        $categoryController
    ): bool {
        return invokePrivate(
            $categoryController,
            'resolvePage',
            '999',
            3
        ) === 3;
    });

    test('Brand controller invalid page fallback', function () use (
        $brandController
    ): bool {
        return invokePrivate(
            $brandController,
            'resolvePage',
            [],
            3
        ) === 1;
    });

    test('Product controller normalizes RAM', function () use (
        $productController
    ): bool {
        $specs = invokePrivate(
            $productController,
            'normalizeSpecs',
            ['ram' => '8 gb']
        );

        return $specs['ram'] === '8GB';
    });

    test('Inventory controller stock status', function () use (
        $inventoryController
    ): bool {
        return invokePrivate(
            $inventoryController,
            'resolveStockStatus',
            0
        ) === 'out_of_stock'
            && invokePrivate(
                $inventoryController,
                'resolveStockStatus',
                5
            ) === 'low_stock'
            && invokePrivate(
                $inventoryController,
                'resolveStockStatus',
                6
            ) === 'in_stock';
    });

    /*
    |--------------------------------------------------------------------------
    | K. Catalog Controller Tests
    |--------------------------------------------------------------------------
    */

    section('K. CATALOG CONTROLLER TESTS');

    test('Catalog normalizes query filters', function () use (
        $catalogController
    ): bool {
        $filters = invokePrivate(
            $catalogController,
            'getFilters',
            [
                'category' => 'SMARTPHONES',
                'ram' => '8 gb',
                'min_price' => '0',
                'in_stock' => '1',
                'sort' => 'price_asc',
                'unknown' => 'ignored',
            ]
        );

        return $filters['category_slug'] === 'smartphones'
            && $filters['ram'] === '8GB'
            && $filters['min_price'] === 0
            && $filters['in_stock'] === true
            && $filters['sort'] === 'price_asc'
            && !isset($filters['unknown']);
    });

    test('Catalog default sorting', function () use (
        $catalogController
    ): bool {
        return invokePrivate(
            $catalogController,
            'getFilters',
            []
        ) === ['sort' => 'newest'];
    });

    test('Catalog pagination boundaries', function () use (
        $catalogController
    ): bool {
        $pagination = invokePrivate(
            $catalogController,
            'getPagination',
            25,
            '999'
        );

        return $pagination['current_page'] === 3
            && $pagination['offset'] === 24
            && $pagination['from'] === 25
            && $pagination['to'] === 25
            && $pagination['has_next'] === false;
    });

    test('Catalog empty pagination', function () use (
        $catalogController
    ): bool {
        $pagination = invokePrivate(
            $catalogController,
            'getPagination',
            0,
            []
        );

        return $pagination['current_page'] === 1
            && $pagination['total_pages'] === 1
            && $pagination['from'] === 0
            && $pagination['to'] === 0;
    });

    test('Catalog query parameters preserve zero price', function () use (
        $catalogController
    ): bool {
        $params = invokePrivate(
            $catalogController,
            'buildQueryParams',
            [
                'category_slug' => 'demo',
                'min_price' => 0,
                'in_stock' => true,
                'sort' => 'newest',
            ]
        );

        return $params === [
            'category' => 'demo',
            'min_price' => 0,
            'in_stock' => 1,
        ];
    });

    test('Catalog URL encoding', function () use (
        $catalogController
    ): bool {
        return invokePrivate(
            $catalogController,
            'buildUrl',
            ['keyword' => 'Test Phone'],
            2
        ) === '/products?keyword=Test%20Phone&page=2';
    });

    /*
    |--------------------------------------------------------------------------
    | L. Product Detail Controller Tests
    |--------------------------------------------------------------------------
    */

    section('L. PRODUCT DETAIL CONTROLLER TESTS');

    $activeVariants = invokePrivate(
        $detailController,
        'getActiveVariants',
        $productId
    );

    test('Detail excludes inactive variants', function () use (
        $activeVariants,
        $variantD
    ): bool {
        return count($activeVariants) === 3
            && !containsId($activeVariants, $variantD);
    });

    test('Detail selects cheapest in-stock variant', function () use (
        $detailController,
        $activeVariants,
        $variantA
    ): bool {
        $selected = invokePrivate(
            $detailController,
            'selectVariant',
            $activeVariants
        );

        return $selected !== null
            && $selected['id'] === $variantA;
    });

    test('Detail supports explicit out-of-stock variant', function () use (
        $detailController,
        $activeVariants,
        $variantC
    ): bool {
        $selected = invokePrivate(
            $detailController,
            'selectVariant',
            $activeVariants,
            $variantC
        );

        return $selected !== null
            && $selected['id'] === $variantC
            && $selected['stock'] === 0;
    });

    test('Detail rejects inactive variant selection', function () use (
        $detailController,
        $activeVariants,
        $variantD
    ): bool {
        return invokePrivate(
            $detailController,
            'selectVariant',
            $activeVariants,
            $variantD
        ) === null;
    });

    test('Detail stock and price summary', function () use (
        $detailController,
        $activeVariants
    ): bool {
        $summary = invokePrivate(
            $detailController,
            'buildStockSummary',
            $activeVariants
        );

        return $summary['total_variants'] === 3
            && $summary['available_variants'] === 2
            && $summary['total_stock'] === 15
            && $summary['min_price'] === 4000000
            && $summary['max_price'] === 7000000
            && $summary['in_stock'] === true;
    });

    test('Detail variant options', function () use (
        $detailController,
        $activeVariants
    ): bool {
        $options = invokePrivate(
            $detailController,
            'buildOptions',
            $activeVariants
        );

        return $options['colors'] === ['Black', 'Blue']
            && $options['storages'] === ['128GB', '256GB']
            && count($options['combinations']) === 3;
    });

    test('Detail image gallery ordering', function () use (
        $detailController,
        $productId,
        $imageA,
        $imageB,
        $pathA
    ): bool {
        $images = invokePrivate(
            $detailController,
            'getImages',
            $productId
        );

        return count($images) === 2
            && $images[0]['id'] === $imageA
            && $images[1]['id'] === $imageB
            && $images[0]['url'] === '/' . $pathA;
    });

    test('Detail specifications use selected variant', function () use (
        $detailController
    ): bool {
        $rows = invokePrivate(
            $detailController,
            'buildSpecifications',
            [
                'ram' => '8GB',
                'storage' => '64GB',
            ],
            [
                'storage' => '128GB',
                'color' => 'Black',
            ]
        );

        $specs = array_column(
            $rows,
            'value',
            'key'
        );

        return $specs['ram'] === '8GB'
            && $specs['storage'] === '128GB'
            && $specs['color'] === 'Black';
    });

    test('Detail variant URL', function () use (
        $detailController,
        $productSlug,
        $variantA
    ): bool {
        return invokePrivate(
            $detailController,
            'buildProductUrl',
            $productSlug,
            $variantA
        ) === '/products/'
            . $productSlug
            . '?variant='
            . $variantA;
    });

    /*
    |--------------------------------------------------------------------------
    | M. Router Contract Tests
    |--------------------------------------------------------------------------
    */

    section('M. ROUTER CONTRACT TESTS');

    $routes = [];

    foreach ([
        'categories' => CategoryController::class,
        'brands' => BrandController::class,
    ] as $resource => $controller) {
        $base = '/admin/' . $resource;

        $routes[] = ['GET', $base, $controller, 'index'];
        $routes[] = ['GET', $base . '/create', $controller, 'create'];
        $routes[] = ['POST', $base . '/store', $controller, 'store'];
        $routes[] = ['GET', $base . '/{id:\d+}/edit', $controller, 'edit'];
        $routes[] = ['POST', $base . '/{id:\d+}/update', $controller, 'update'];
        $routes[] = ['POST', $base . '/{id:\d+}/delete', $controller, 'destroy'];
    }

    $base = '/admin/products';

    $routes = array_merge($routes, [
        ['GET', $base, ProductController::class, 'index'],
        ['GET', $base . '/create', ProductController::class, 'create'],
        ['POST', $base . '/store', ProductController::class, 'store'],
        ['GET', $base . '/{id:\d+}/edit', ProductController::class, 'edit'],
        ['POST', $base . '/{id:\d+}/update', ProductController::class, 'update'],
        ['POST', $base . '/{id:\d+}/activate', ProductController::class, 'activate'],
        ['POST', $base . '/{id:\d+}/deactivate', ProductController::class, 'deactivate'],
        ['POST', $base . '/{id:\d+}/variants/store', ProductController::class, 'storeVariant'],
        ['POST', $base . '/{id:\d+}/variants/{variantId:\d+}/update', ProductController::class, 'updateVariant'],
        ['POST', $base . '/{id:\d+}/variants/{variantId:\d+}/activate', ProductController::class, 'activateVariant'],
        ['POST', $base . '/{id:\d+}/variants/{variantId:\d+}/deactivate', ProductController::class, 'deactivateVariant'],
        ['POST', $base . '/{id:\d+}/images/store', ProductController::class, 'storeImages'],
        ['POST', $base . '/{id:\d+}/images/{imageId:\d+}/delete', ProductController::class, 'destroyImage'],
    ]);

    $base = '/admin/inventory';

    $routes = array_merge($routes, [
        ['GET', $base, InventoryController::class, 'index'],
        ['GET', $base . '/history', InventoryController::class, 'history'],
        ['GET', $base . '/{id:\d+}', InventoryController::class, 'show'],
        ['POST', $base . '/{id:\d+}/import', InventoryController::class, 'importStock'],
        ['POST', $base . '/{id:\d+}/export', InventoryController::class, 'exportStock'],
        ['POST', $base . '/{id:\d+}/adjust', InventoryController::class, 'adjustStock'],
        ['GET', '/products', CatalogController::class, 'index'],
        ['GET', '/products/{slug}', ProductDetailController::class, 'show'],
    ]);

    test('Expected M03 route count is 33', function () use (
        $routes
    ): bool {
        return count($routes) === 33;
    });

    test('All route actions are public and match parameters', function () use (
        $routes
    ): bool {
        foreach ($routes as [$httpMethod, $uri, $class, $action]) {
            if (!method_exists($class, $action)) {
                return false;
            }

            $method = new ReflectionMethod(
                $class,
                $action
            );

            if (!$method->isPublic()) {
                return false;
            }

            $parameterCount = preg_match_all(
                '/\{[a-zA-Z_][a-zA-Z0-9_]*(?::[^}]+)?\}/',
                $uri
            );

            if (
                $method->getNumberOfRequiredParameters()
                    !== $parameterCount
            ) {
                return false;
            }
        }

        return true;
    });

    $dispatcher = simpleDispatcher(
        static function (RouteCollector $collector) use (
            $routes
        ): void {
            foreach ($routes as [$method, $uri, $class, $action]) {
                $collector->addRoute(
                    $method,
                    $uri,
                    [$class, $action]
                );
            }
        }
    );

    test('All 33 expected routes dispatch correctly', function () use (
        $routes,
        $dispatcher
    ): bool {
        foreach ($routes as [$method, $uri, $class, $action]) {
            $sampleUri = preg_replace_callback(
                '/\{([a-zA-Z_][a-zA-Z0-9_]*)(?::[^}]+)?\}/',
                static fn (array $match): string =>
                    $match[1] === 'slug' ? 'test-phone' : '123',
                $uri
            );

            $result = $dispatcher->dispatch(
                $method,
                $sampleUri
            );

            if (
                $result[0] !== Dispatcher::FOUND
                || $result[1] !== [$class, $action]
            ) {
                return false;
            }
        }

        return true;
    });

    test('Router rejects unknown URL', function () use (
        $dispatcher
    ): bool {
        $result = $dispatcher->dispatch(
            'GET',
            '/unknown-m03-test-url'
        );

        return $result[0] === Dispatcher::NOT_FOUND;
    });

    test('Router rejects GET for stock mutation', function () use (
        $dispatcher
    ): bool {
        $result = $dispatcher->dispatch(
            'GET',
            '/admin/inventory/123/import'
        );

        return $result[0] === Dispatcher::METHOD_NOT_ALLOWED;
    });

    test('Router extracts nested route parameters', function () use (
        $dispatcher
    ): bool {
        $result = $dispatcher->dispatch(
            'POST',
            '/admin/products/123/variants/456/update'
        );

        return $result[0] === Dispatcher::FOUND
            && $result[2]['id'] === '123'
            && $result[2]['variantId'] === '456';
    });

    /*
    |--------------------------------------------------------------------------
    | Final Database Integrity Check
    |--------------------------------------------------------------------------
    */

    section('N. DATABASE INTEGRITY');

    test('Outer test transaction remains active', function () use (
        $pdo
    ): bool {
        return $pdo->inTransaction();
    });

} catch (Throwable $exception) {
    $fatal = true;

    echo PHP_EOL;
    echo '[FATAL] ' . get_class($exception) . PHP_EOL;

    echo 'Location: '
        . basename($exception->getFile())
        . ':'
        . $exception->getLine()
        . PHP_EOL;

    if (
        $exception instanceof RuntimeException
        && !$exception instanceof PDOException
    ) {
        echo 'Reason: '
            . $exception->getMessage()
            . PHP_EOL;
    }

} finally {
    /*
    |--------------------------------------------------------------------------
    | Database Rollback And Cleanup Verification
    |--------------------------------------------------------------------------
    */

    section('DATABASE CLEANUP');

    try {
        if ($transactionStarted && $pdo instanceof PDO) {
            requireCondition(
                $pdo->inTransaction(),
                'Test transaction unexpectedly closed.'
            );

            requireCondition(
                $pdo->rollBack(),
                'Database rollback failed.'
            );

            echo '[OK] Database transaction rolled back.';
            echo PHP_EOL;

            $allowedColumns = [
                'categories' => ['slug'],
                'brands' => ['slug'],
                'products' => ['slug'],
                'product_variants' => ['sku'],
                'product_images' => ['path'],
                'inventory_transactions' => ['variant_id'],
            ];

            foreach ($fixtures as $fixture) {
                $table = $fixture['table'];
                $column = $fixture['column'];

                requireCondition(
                    isset($allowedColumns[$table])
                    && in_array(
                        $column,
                        $allowedColumns[$table],
                        true
                    ),
                    'Invalid cleanup verification target.'
                );

                $statement = $pdo->prepare(
                    "SELECT COUNT(*)
                     FROM `{$table}`
                     WHERE `{$column}` = :value"
                );

                $statement->execute([
                    'value' => $fixture['value'],
                ]);

                requireCondition(
                    (int) $statement->fetchColumn() === 0,
                    'Test records still exist.'
                );

                $statement->closeCursor();
            }

            echo '[OK] No registered test fixtures remain.';
            echo PHP_EOL;
        }

    } catch (Throwable $exception) {
        $fatal = true;

        echo '[ERROR] Database cleanup verification failed.';
        echo PHP_EOL;

        foreach ($fixtures as $fixture) {
            echo 'Fixture: '
                . $fixture['table']
                . '.'
                . $fixture['column']
                . ' = '
                . $fixture['value']
                . PHP_EOL;
        }
    }
}

/*
|--------------------------------------------------------------------------
| Test Summary
|--------------------------------------------------------------------------
*/

$duration = microtime(true) - $startedAt;

$success = !$fatal
    && $total > 0
    && $failed === 0
    && $passed === $total;

echo PHP_EOL;
echo str_repeat('=', 60) . PHP_EOL;
echo 'PRODUCT AND INVENTORY TEST SUMMARY' . PHP_EOL;
echo str_repeat('=', 60) . PHP_EOL;

echo 'Total tests : ' . $total . PHP_EOL;
echo 'Passed      : ' . $passed . PHP_EOL;
echo 'Failed      : ' . $failed . PHP_EOL;
echo 'Fatal error : ' . ($fatal ? 'YES' : 'NO') . PHP_EOL;

printf("Duration    : %.2f seconds\n", $duration);

echo str_repeat('=', 60) . PHP_EOL;

echo $success
    ? 'PRODUCT AND INVENTORY TEST PASSED!'
    : 'PRODUCT AND INVENTORY TEST FAILED!';

echo PHP_EOL;

ob_end_flush();

exit($success ? 0 : 1);
