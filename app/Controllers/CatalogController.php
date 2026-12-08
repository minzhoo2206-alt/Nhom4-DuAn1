<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Models\Product;
use App\Models\Category;
use App\Models\Brand;
use PDO;

final class CatalogController extends Controller
{
    private const BASE_URL = '/products';

    private const PER_PAGE = 12;

    private const MAX_PRICE = 99999999999999;

    private const DEFAULT_SORT = 'newest';

    private const ALLOWED_SORTS = [
        'newest',
        'price_asc',
        'price_desc',
        'name_asc',
        'name_desc',
    ];

    private const SORT_OPTIONS = [
        'newest' => 'Mới nhất',
        'price_asc' => 'Giá thấp đến cao',
        'price_desc' => 'Giá cao đến thấp',
        'name_asc' => 'Tên A - Z',
        'name_desc' => 'Tên Z - A',
    ];

    private PDO $db;

    private Product $productModel;

    private Category $categoryModel;

    private Brand $brandModel;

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

        $this->categoryModel = new Category(
            $this->db
        );

        $this->brandModel = new Brand(
            $this->db
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Public Product Catalog
    |--------------------------------------------------------------------------
    */

    public function index(): void
    {
        $filters = $this->getFilters($_GET);

        $selectedCategory = null;

        $selectedBrand = null;

        if (isset($filters['category_slug'])) {
            $selectedCategory =
                $this->categoryModel->findBySlug(
                    $filters['category_slug']
                );

            if ($selectedCategory === null) {
                $this->abort(
                    404,
                    'Category Not Found'
                );
            }
        }

        if (isset($filters['brand_slug'])) {
            $selectedBrand =
                $this->brandModel->findBySlug(
                    $filters['brand_slug']
                );

            if ($selectedBrand === null) {
                $this->abort(
                    404,
                    'Brand Not Found'
                );
            }
        }

        $total = $this->productModel->countCatalog(
            $filters
        );

        $pagination = $this->getPagination(
            $total,
            $_GET['page'] ?? 1
        );

        $products = $this->productModel->getCatalog(
            $filters,
            self::PER_PAGE,
            $pagination['offset']
        );

        $queryParams = $this->buildQueryParams(
            $filters
        );

        $pagination = $this->buildPaginationUrls(
            $pagination,
            $queryParams
        );

        $title = $this->buildTitle(
            $filters,
            $selectedCategory,
            $selectedBrand
        );

        $this->view(
            'catalog/index',
            [
                'title' => $title,

                'products' => $products,

                'categories' =>
                    $this->categoryModel->getAll(),

                'brands' =>
                    $this->brandModel->getAll(),

                'filters' => $filters,

                'queryParams' => $queryParams,

                'selectedCategory' => $selectedCategory,

                'selectedBrand' => $selectedBrand,

                'sortOptions' => self::SORT_OPTIONS,

                'pagination' => $pagination,

                'totalProducts' => $total,

                'hasProducts' => $products !== [],

                'hasFilters' =>
                    $this->hasActiveFilters($filters),

                'catalogUrl' => self::BASE_URL,

                'resetUrl' => self::BASE_URL,
            ],
            'layouts/main'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Normalize Catalog Filters
    |--------------------------------------------------------------------------
    */

    private function getFilters(array $query): array
    {
        $filters = [];

        $keyword = $this->readString(
            $query,
            'keyword',
            200
        );

        if ($keyword !== null) {
            $filters['keyword'] = $keyword;
        }

        $category = $this->readSlug(
            $query,
            'category'
        );

        if ($category !== null) {
            $filters['category_slug'] = $category;
        }

        $brand = $this->readSlug(
            $query,
            'brand'
        );

        if ($brand !== null) {
            $filters['brand_slug'] = $brand;
        }

        $ram = $this->readRam($query);

        if ($ram !== null) {
            $filters['ram'] = $ram;
        }

        $storage = $this->readString(
            $query,
            'storage',
            40
        );

        if ($storage !== null) {
            $filters['storage'] = $storage;
        }

        $color = $this->readString(
            $query,
            'color',
            80
        );

        if ($color !== null) {
            $filters['color'] = $color;
        }

        $minPrice = $this->readPrice(
            $query,
            'min_price'
        );

        $maxPrice = $this->readPrice(
            $query,
            'max_price'
        );

        if (
            $minPrice !== null
            && $maxPrice !== null
            && $minPrice > $maxPrice
        ) {
            $this->abort(
                400,
                'Invalid Price Range'
            );
        }

        if ($minPrice !== null) {
            $filters['min_price'] = $minPrice;
        }

        if ($maxPrice !== null) {
            $filters['max_price'] = $maxPrice;
        }

        if ($this->readInStock($query)) {
            $filters['in_stock'] = true;
        }

        $filters['sort'] = $this->readSort(
            $query
        );

        return $filters;
    }

    /*
    |--------------------------------------------------------------------------
    | Read Safe Query String
    |--------------------------------------------------------------------------
    */

    private function readString(
        array $query,
        string $key,
        int $maxLength
    ): ?string {
        if (!array_key_exists($key, $query)) {
            return null;
        }

        $value = $query[$key];

        if (!is_string($value)) {
            $this->abort(
                400,
                'Invalid Query Parameter'
            );
        }

        if (
            strlen($value) > $maxLength * 4
            || !mb_check_encoding($value, 'UTF-8')
            || preg_match(
                '/[\x00-\x1F\x7F]/',
                $value
            ) === 1
        ) {
            $this->abort(
                400,
                'Invalid Query Parameter'
            );
        }

        $value = trim($value);

        if ($value === '') {
            return null;
        }

        if (
            mb_strlen($value, 'UTF-8') > $maxLength
        ) {
            $this->abort(
                400,
                'Query Parameter Too Long'
            );
        }

        return $value;
    }

    /*
    |--------------------------------------------------------------------------
    | Read Category / Brand Slug
    |--------------------------------------------------------------------------
    */

    private function readSlug(
        array $query,
        string $key
    ): ?string {
        $value = $this->readString(
            $query,
            $key,
            160
        );

        if ($value === null) {
            return null;
        }

        $value = strtolower($value);

        if (
            preg_match(
                '/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/',
                $value
            ) !== 1
        ) {
            $this->abort(
                400,
                'Invalid Slug'
            );
        }

        return $value;
    }

    /*
    |--------------------------------------------------------------------------
    | Normalize RAM
    |--------------------------------------------------------------------------
    */

    private function readRam(array $query): ?string
    {
        $value = $this->readString(
            $query,
            'ram',
            16
        );

        if ($value === null) {
            return null;
        }

        if (
            preg_match(
                '/\A([1-9][0-9]{0,2}) *GB\z/i',
                $value,
                $matches
            ) !== 1
        ) {
            $this->abort(
                400,
                'Invalid RAM Filter'
            );
        }

        return $matches[1] . 'GB';
    }

    /*
    |--------------------------------------------------------------------------
    | Read Price Filter
    |--------------------------------------------------------------------------
    */

    private function readPrice(
        array $query,
        string $key
    ): ?int {
        $value = $this->readString(
            $query,
            $key,
            32
        );

        if ($value === null) {
            return null;
        }

        if (
            preg_match(
                '/\A(?:0|[1-9][0-9]*)\z/',
                $value
            ) !== 1
        ) {
            $this->abort(
                400,
                'Invalid Price Filter'
            );
        }

        $price = filter_var(
            $value,
            FILTER_VALIDATE_INT,
            [
                'options' => [
                    'min_range' => 0,
                    'max_range' => self::MAX_PRICE,
                ],
            ]
        );

        if ($price === false) {
            $this->abort(
                400,
                'Invalid Price Filter'
            );
        }

        return $price;
    }

    /*
    |--------------------------------------------------------------------------
    | Read In-stock Filter
    |--------------------------------------------------------------------------
    */

    private function readInStock(
        array $query
    ): bool {
        $value = $this->readString(
            $query,
            'in_stock',
            8
        );

        if ($value === null || $value === '0') {
            return false;
        }

        if ($value === '1') {
            return true;
        }

        $this->abort(
            400,
            'Invalid Stock Filter'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Read Sort Option
    |--------------------------------------------------------------------------
    */

    private function readSort(array $query): string
    {
        $value = $this->readString(
            $query,
            'sort',
            32
        );

        if ($value === null) {
            return self::DEFAULT_SORT;
        }

        if (
            !in_array(
                $value,
                self::ALLOWED_SORTS,
                true
            )
        ) {
            $this->abort(
                400,
                'Invalid Sort Option'
            );
        }

        return $value;
    }

    /*
    |--------------------------------------------------------------------------
    | Pagination
    |--------------------------------------------------------------------------
    */

    private function getPagination(
        int $total,
        mixed $value
    ): array {
        $total = max(0, $total);

        $totalPages = max(
            1,
            (int) ceil($total / self::PER_PAGE)
        );

        $page = 1;

        if (
            is_string($value)
            || is_int($value)
        ) {
            $validated = filter_var(
                $value,
                FILTER_VALIDATE_INT,
                [
                    'options' => [
                        'min_range' => 1,
                    ],
                ]
            );

            if ($validated !== false) {
                $page = min(
                    $validated,
                    $totalPages
                );
            }
        }

        $offset = ($page - 1) * self::PER_PAGE;

        return [
            'current_page' => $page,

            'per_page' => self::PER_PAGE,

            'total' => $total,

            'total_pages' => $totalPages,

            'offset' => $offset,

            'from' => $total === 0
                ? 0
                : $offset + 1,

            'to' => min(
                $offset + self::PER_PAGE,
                $total
            ),

            'has_previous' => $page > 1,

            'has_next' => $page < $totalPages,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Convert Model Filters To Public Query Parameters
    |--------------------------------------------------------------------------
    */

    private function buildQueryParams(
        array $filters
    ): array {
        $mapping = [
            'keyword' => 'keyword',
            'category_slug' => 'category',
            'brand_slug' => 'brand',
            'ram' => 'ram',
            'storage' => 'storage',
            'color' => 'color',
            'min_price' => 'min_price',
            'max_price' => 'max_price',
            'in_stock' => 'in_stock',
            'sort' => 'sort',
        ];

        $params = [];

        foreach ($mapping as $modelKey => $urlKey) {
            if (!isset($filters[$modelKey])) {
                continue;
            }

            $value = $filters[$modelKey];

            if ($modelKey === 'sort') {
                if ($value === self::DEFAULT_SORT) {
                    continue;
                }
            }

            if ($modelKey === 'in_stock') {
                if ($value !== true) {
                    continue;
                }

                $value = 1;
            }

            $params[$urlKey] = $value;
        }

        return $params;
    }

    /*
    |--------------------------------------------------------------------------
    | Build Catalog URL
    |--------------------------------------------------------------------------
    */

    private function buildUrl(
        array $params,
        int $page = 1
    ): string {
        unset($params['page']);

        if ($page > 1) {
            $params['page'] = $page;
        }

        $queryString = http_build_query(
            $params,
            '',
            '&',
            PHP_QUERY_RFC3986
        );

        if ($queryString === '') {
            return self::BASE_URL;
        }

        return self::BASE_URL
            . '?'
            . $queryString;
    }

    /*
    |--------------------------------------------------------------------------
    | Build Pagination Links
    |--------------------------------------------------------------------------
    */

    private function buildPaginationUrls(
        array $pagination,
        array $params
    ): array {
        $current = $pagination['current_page'];

        $totalPages = $pagination['total_pages'];

        $pagination['first_url'] =
            $this->buildUrl($params);

        $pagination['last_url'] =
            $this->buildUrl(
                $params,
                $totalPages
            );

        $pagination['previous_url'] =
            $pagination['has_previous']
                ? $this->buildUrl(
                    $params,
                    $current - 1
                )
                : null;

        $pagination['next_url'] =
            $pagination['has_next']
                ? $this->buildUrl(
                    $params,
                    $current + 1
                )
                : null;

        $start = max(1, $current - 2);

        $end = min($totalPages, $current + 2);

        $links = [];

        for ($page = $start; $page <= $end; $page++) {
            $links[] = [
                'page' => $page,

                'url' => $this->buildUrl(
                    $params,
                    $page
                ),

                'is_current' => $page === $current,
            ];
        }

        $pagination['links'] = $links;

        return $pagination;
    }

    /*
    |--------------------------------------------------------------------------
    | Detect Active Filters
    |--------------------------------------------------------------------------
    */

    private function hasActiveFilters(
        array $filters
    ): bool {
        unset($filters['sort']);

        return $filters !== [];
    }

    /*
    |--------------------------------------------------------------------------
    | Build Page Title
    |--------------------------------------------------------------------------
    */

    private function buildTitle(
        array $filters,
        ?array $category,
        ?array $brand
    ): string {
        if (isset($filters['keyword'])) {
            return 'Kết quả tìm kiếm: '
                . $filters['keyword'];
        }

        if ($category !== null && $brand !== null) {
            return $category['name']
                . ' - '
                . $brand['name'];
        }

        if ($category !== null) {
            return $category['name'];
        }

        if ($brand !== null) {
            return 'Điện thoại '
                . $brand['name'];
        }

        return 'Tất cả điện thoại';
    }
}
