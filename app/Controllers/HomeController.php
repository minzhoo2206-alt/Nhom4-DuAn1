<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Models\Product;
use App\Models\Brand;
use App\Models\Category;
use PDO;

final class HomeController extends Controller
{
    private const PRODUCT_LIMIT = 8;

    private const CATALOG_URL = '/products';

    private Product $productModel;

    private Brand $brandModel;

    private Category $categoryModel;

    /*
    |--------------------------------------------------------------------------
    | Constructor
    |--------------------------------------------------------------------------
    */

    public function __construct(?PDO $db = null)
    {
        $db = $db ?? Database::getConnection();

        $this->productModel = new Product($db);

        $this->brandModel = new Brand($db);

        $this->categoryModel = new Category($db);
    }

    /*
    |--------------------------------------------------------------------------
    | Homepage
    |--------------------------------------------------------------------------
    */

    public function index(): void
    {
        $this->view(
            'home/index',
            $this->getHomeData(),
            'layouts/main'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Prepare Homepage Data
    |--------------------------------------------------------------------------
    */

    public function getHomeData(): array
    {
        $latestProducts = $this->productModel->getCatalog(
            [
                'sort' => 'newest',
            ],
            self::PRODUCT_LIMIT
        );

        $brands = $this->brandModel->getAll();

        $categories = $this->categoryModel->getAll();

        $totalProducts = $this->productModel->countCatalog();

        return [
            'title' => 'Trang chủ',

            'latestProducts' => $latestProducts,

            'brands' => $brands,

            'categories' => $categories,

            'totalProducts' => $totalProducts,

            'hasProducts' => $latestProducts !== [],

            'hasBrands' => $brands !== [],

            'hasCategories' => $categories !== [],

            'catalogUrl' => self::CATALOG_URL,
        ];
    }
}
