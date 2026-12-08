<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Csrf;
use App\Core\Upload;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ProductImage;
use PDO;

final class ProductDetailController extends Controller
{
    private const BASE_URL = '/products';

    private const RELATED_LIMIT = 8;

    private const MAX_SLUG_LENGTH = 220;

    private PDO $db;

    private Product $productModel;

    private ProductVariant $variantModel;

    private ProductImage $imageModel;

    /*
    |--------------------------------------------------------------------------
    | Constructor
    |--------------------------------------------------------------------------
    */

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getConnection();

        $this->productModel = new Product(
            $this->db
        );

        $this->variantModel = new ProductVariant(
            $this->db
        );

        $this->imageModel = new ProductImage(
            $this->db
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Public Product Detail
    |--------------------------------------------------------------------------
    */

    public function show(string $slug): void
    {
        $slug = $this->normalizeSlug($slug);

        $product = $this->productModel
            ->findActiveBySlug($slug);

        if ($product === null) {
            $this->abort(
                404,
                'Product Not Found'
            );
        }

        $productId = (int) $product['id'];

        $variants = $this->getActiveVariants(
            $productId
        );

        if ($variants === []) {
            $this->abort(
                404,
                'Product Not Available'
            );
        }

        $requestedVariantId =
            $this->readVariantId($_GET);

        $selectedVariant = $this->selectVariant(
            $variants,
            $requestedVariantId
        );

        if ($selectedVariant === null) {
            $this->abort(
                404,
                'Variant Not Found'
            );
        }

        $images = $this->getImages(
            $productId
        );

        $options = $this->buildOptions(
            $variants
        );

        $summary = $this->buildStockSummary(
            $variants
        );

        $specifications = $this->buildSpecifications(
            $product['specs'] ?? [],
            $selectedVariant
        );

        $relatedProducts = $this->productModel
            ->getRelated(
                $productId,
                self::RELATED_LIMIT
            );

        $productUrl = $this->buildProductUrl(
            $slug
        );

        $this->view(
            'catalog/detail',
            [
                'title' => $product['name'],

                'product' => $product,

                'variants' => $variants,

                'selectedVariant' =>
                    $selectedVariant,

                'selectedVariantId' =>
                    $selectedVariant['id'],

                'images' => $images,

                'primaryImage' =>
                    $images[0] ?? null,

                'colors' => $options['colors'],

                'storages' => $options['storages'],

                'variantOptions' => $options,

                'specifications' => $specifications,

                'relatedProducts' => $relatedProducts,

                'stockSummary' => $summary,

                'price' => $selectedVariant['price'],

                'minPrice' => $summary['min_price'],

                'maxPrice' => $summary['max_price'],

                'isInStock' =>
                    $selectedVariant['stock'] > 0,

                'hasAvailableStock' =>
                    $summary['in_stock'],

                'canAddToCart' =>
                    $selectedVariant['stock'] > 0,

                'maxQuantity' =>
                    $selectedVariant['stock'],

                'csrfToken' => Csrf::token(),

                'catalogUrl' => self::BASE_URL,

                'productUrl' => $productUrl,

                'selectedVariantUrl' =>
                    $this->buildProductUrl(
                        $slug,
                        $selectedVariant['id']
                    ),
            ],
            'layouts/main'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Validate Product Slug
    |--------------------------------------------------------------------------
    */

    private function normalizeSlug(
        string $slug
    ): string {
        if (
            $slug === ''
            || strlen($slug) > self::MAX_SLUG_LENGTH
            || preg_match(
                '/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/',
                $slug
            ) !== 1
        ) {
            $this->abort(
                404,
                'Product Not Found'
            );
        }

        return $slug;
    }

    /*
    |--------------------------------------------------------------------------
    | Read Requested Variant ID
    |--------------------------------------------------------------------------
    */

    private function readVariantId(
        array $query
    ): ?int {
        if (!array_key_exists('variant', $query)) {
            return null;
        }

        $value = $query['variant'];

        if (
            !is_string($value)
            || strlen($value) > 19
            || preg_match(
                '/\A[1-9][0-9]*\z/',
                $value
            ) !== 1
        ) {
            $this->abort(
                400,
                'Invalid Variant ID'
            );
        }

        $id = filter_var(
            $value,
            FILTER_VALIDATE_INT,
            [
                'options' => [
                    'min_range' => 1,
                ],
            ]
        );

        if ($id === false) {
            $this->abort(
                400,
                'Invalid Variant ID'
            );
        }

        return $id;
    }

    /*
    |--------------------------------------------------------------------------
    | Get Public Product Variants
    |--------------------------------------------------------------------------
    */

    private function getActiveVariants(
        int $productId
    ): array {
        $rows = $this->variantModel
            ->findByProductId($productId);

        return $this->normalizeVariants(
            $rows,
            $productId
        );
    }

    private function normalizeVariants(
        array $rows,
        int $productId
    ): array {
        $variants = [];

        foreach ($rows as $row) {
            if (
                (int) $row['product_id'] !== $productId
                || (int) $row['active'] !== 1
            ) {
                continue;
            }

            $stock = (int) $row['stock'];

            $variants[] = [
                'id' => (int) $row['id'],

                'product_id' => $productId,

                'sku' => (string) $row['sku'],

                'color' => (string) $row['color'],

                'storage' => (string) $row['storage'],

                'price' => (int) $row['price'],

                'stock' => $stock,

                'active' => 1,

                'in_stock' => $stock > 0,
            ];
        }

        usort(
            $variants,
            static function (
                array $a,
                array $b
            ): int {
                return ($a['price'] <=> $b['price'])
                    ?: ($a['id'] <=> $b['id']);
            }
        );

        return $variants;
    }

    /*
    |--------------------------------------------------------------------------
    | Select Product Variant
    |--------------------------------------------------------------------------
    */

    private function selectVariant(
        array $variants,
        ?int $requestedId = null
    ): ?array {
        if ($variants === []) {
            return null;
        }

        if ($requestedId !== null) {
            foreach ($variants as $variant) {
                if ($variant['id'] === $requestedId) {
                    return $variant;
                }
            }

            return null;
        }

        $selected = null;

        foreach ($variants as $variant) {
            if ($variant['stock'] <= 0) {
                continue;
            }

            if (
                $selected === null
                || $variant['price'] < $selected['price']
                || (
                    $variant['price'] === $selected['price']
                    && $variant['id'] < $selected['id']
                )
            ) {
                $selected = $variant;
            }
        }

        if ($selected !== null) {
            return $selected;
        }

        foreach ($variants as $variant) {
            if (
                $selected === null
                || $variant['price'] < $selected['price']
                || (
                    $variant['price'] === $selected['price']
                    && $variant['id'] < $selected['id']
                )
            ) {
                $selected = $variant;
            }
        }

        return $selected;
    }

    /*
    |--------------------------------------------------------------------------
    | Build Variant Options
    |--------------------------------------------------------------------------
    */

    private function buildOptions(
        array $variants
    ): array {
        $colors = [];

        $storages = [];

        $combinations = [];

        foreach ($variants as $variant) {
            $color = $variant['color'];

            $storage = $variant['storage'];

            if (!in_array($color, $colors, true)) {
                $colors[] = $color;
            }

            if (!in_array($storage, $storages, true)) {
                $storages[] = $storage;
            }

            $combinations[] = [
                'variant_id' => $variant['id'],

                'sku' => $variant['sku'],

                'color' => $color,

                'storage' => $storage,

                'price' => $variant['price'],

                'stock' => $variant['stock'],

                'in_stock' => $variant['stock'] > 0,
            ];
        }

        natcasesort($colors);

        natcasesort($storages);

        return [
            'colors' => array_values($colors),

            'storages' => array_values($storages),

            'combinations' => $combinations,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Build Stock And Price Summary
    |--------------------------------------------------------------------------
    */

    private function buildStockSummary(
        array $variants
    ): array {
        $totalStock = 0;

        $availableVariants = 0;

        $minPrice = null;

        $maxPrice = null;

        foreach ($variants as $variant) {
            $price = $variant['price'];

            $stock = $variant['stock'];

            $totalStock += $stock;

            if ($stock > 0) {
                $availableVariants++;
            }

            $minPrice = $minPrice === null
                ? $price
                : min($minPrice, $price);

            $maxPrice = $maxPrice === null
                ? $price
                : max($maxPrice, $price);
        }

        return [
            'total_variants' => count($variants),

            'available_variants' => $availableVariants,

            'total_stock' => $totalStock,

            'min_price' => $minPrice,

            'max_price' => $maxPrice,

            'in_stock' => $availableVariants > 0,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Product Image Gallery
    |--------------------------------------------------------------------------
    */

    private function getImages(
        int $productId
    ): array {
        $rows = $this->imageModel
            ->findByProductId($productId);

        return $this->normalizeImages(
            $rows,
            $productId
        );
    }

    private function normalizeImages(
        array $rows,
        int $productId
    ): array {
        $upload = new Upload();

        $images = [];

        foreach ($rows as $row) {
            if ((int) $row['product_id'] !== $productId) {
                continue;
            }

            $path = $row['path'] ?? null;

            if (
                !is_string($path)
                || !str_starts_with(
                    $path,
                    'uploads/products/'
                )
                || !$upload->isValidPath($path)
            ) {
                continue;
            }

            $images[] = [
                'id' => (int) $row['id'],

                'path' => $path,

                'url' => '/' . $path,
            ];
        }

        usort(
            $images,
            static fn (
                array $a,
                array $b
            ): int => $a['id'] <=> $b['id']
        );

        return $images;
    }

    /*
    |--------------------------------------------------------------------------
    | Product Specifications
    |--------------------------------------------------------------------------
    */

    private function buildSpecifications(
        array $specs,
        array $variant
    ): array {
        $specs['storage'] = $variant['storage'];

        $specs['color'] = $variant['color'];

        $labels = [
            'screen' => 'Màn hình',

            'display' => 'Màn hình',

            'chip' => 'Vi xử lý',

            'cpu' => 'CPU',

            'ram' => 'RAM',

            'storage' => 'Dung lượng',

            'color' => 'Màu sắc',

            'battery' => 'Pin',

            'charging' => 'Sạc',

            'camera' => 'Camera',

            'rear_camera' => 'Camera sau',

            'front_camera' => 'Camera trước',

            'os' => 'Hệ điều hành',

            'sim' => 'SIM',

            'network' => 'Kết nối mạng',

            'weight' => 'Trọng lượng',

            'dimensions' => 'Kích thước',

            'warranty' => 'Bảo hành',
        ];

        $result = [];

        foreach ($specs as $key => $value) {
            if (
                !is_string($key)
                || $value === null
                || $value === ''
                || !is_scalar($value)
            ) {
                continue;
            }

            $label = $labels[$key]
                ?? ucfirst(
                    str_replace('_', ' ', $key)
                );

            if (is_bool($value)) {
                $value = $value ? 'Có' : 'Không';
            }

            $result[] = [
                'key' => $key,

                'label' => $label,

                'value' => (string) $value,
            ];
        }

        return $result;
    }

    /*
    |--------------------------------------------------------------------------
    | Build Product Detail URL
    |--------------------------------------------------------------------------
    */

    private function buildProductUrl(
        string $slug,
        ?int $variantId = null
    ): string {
        $url = self::BASE_URL
            . '/'
            . rawurlencode($slug);

        if ($variantId !== null) {
            $url .= '?'
                . http_build_query(
                    ['variant' => $variantId],
                    '',
                    '&',
                    PHP_QUERY_RFC3986
                );
        }

        return $url;
    }
}
