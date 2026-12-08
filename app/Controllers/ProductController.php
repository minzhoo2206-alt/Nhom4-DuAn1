<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\Session;
use App\Core\Upload;
use App\Core\Validator;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ProductImage;
use DomainException;
use InvalidArgumentException;
use PDO;
use RuntimeException;
use Throwable;

final class ProductController extends Controller
{
    private const BASE_URL = '/admin/products';

    private const PER_PAGE = 20;

    private const MAX_IMAGES_PER_REQUEST = 10;

    private PDO $db;

    private Product $productModel;

    private Category $categoryModel;

    private Brand $brandModel;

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

        $this->productModel = new Product($this->db);

        $this->categoryModel = new Category($this->db);

        $this->brandModel = new Brand($this->db);

        $this->variantModel = new ProductVariant($this->db);

        $this->imageModel = new ProductImage($this->db);
    }

    /*
    |--------------------------------------------------------------------------
    | Product List
    |--------------------------------------------------------------------------
    */

    public function index(): void
    {
        Auth::requireAdmin();

        $total = $this->productModel->count();

        $totalPages = max(
            1,
            (int) ceil($total / self::PER_PAGE)
        );

        $page = $this->resolvePage(
            $_GET['page'] ?? 1,
            $totalPages
        );

        $products = $this->productModel->getPaginated(
            self::PER_PAGE,
            ($page - 1) * self::PER_PAGE
        );

        $this->view(
            'admin/products/index',
            array_merge(
                [
                    'title' => 'Quản lý sản phẩm',

                    'products' => $products,

                    'pagination' => [
                        'current_page' => $page,
                        'per_page' => self::PER_PAGE,
                        'total' => $total,
                        'total_pages' => $totalPages,
                        'has_previous' => $page > 1,
                        'has_next' => $page < $totalPages,
                    ],
                ],
                $this->getViewData()
            ),
            'layouts/admin'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Show Create Form
    |--------------------------------------------------------------------------
    */

    public function create(): void
    {
        Auth::requireAdmin();

        $this->view(
            'admin/products/create',
            array_merge(
                [
                    'title' => 'Thêm sản phẩm',

                    'product' => [
                        'category_id' => '',
                        'brand_id' => '',
                        'name' => '',
                        'slug' => '',
                        'description' => '',
                        'specs' => [],
                        'active' => 0,
                    ],

                    'categories' =>
                        $this->categoryModel->getAll(),

                    'brands' =>
                        $this->brandModel->getAll(),
                ],
                $this->getViewData()
            ),
            'layouts/admin'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Store Product
    |--------------------------------------------------------------------------
    */

    public function store(): void
    {
        $this->requireAdminPost();

        $url = self::BASE_URL . '/create';

        $data = $this->getProductFormData();

        $errors = $this->validateProduct($data);

        if ($errors !== []) {
            $this->redirectWithErrors(
                $url,
                $errors,
                $data
            );
        }

        try {
            $slug = $data['slug'] === ''
                ? Product::generateSlug($data['name'])
                : $data['slug'];

            $this->validateProductSlug($slug);

            $id = $this->productModel->create(
                (int) $data['category_id'],
                (int) $data['brand_id'],
                $data['name'],
                $data['description'] === ''
                    ? null
                    : $data['description'],
                $this->normalizeSpecs($data['specs']),
                $slug,
                Product::STATUS_INACTIVE
            );

        } catch (DomainException | InvalidArgumentException $e) {
            $this->redirectWithErrors(
                $url,
                [
                    'product' => [
                        'Không thể tạo sản phẩm. '
                        . 'Vui lòng kiểm tra thông tin, '
                        . 'danh mục, thương hiệu và slug.',
                    ],
                ],
                $data
            );
        }

        Session::flash(
            'success',
            'Đã tạo sản phẩm bản nháp. '
            . 'Hãy bổ sung biến thể và hình ảnh.'
        );

        $this->redirect(
            $this->editUrl($id),
            303
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Show Edit Form
    |--------------------------------------------------------------------------
    */

    public function edit(string $id): void
    {
        Auth::requireAdmin();

        $productId = $this->parseId($id);

        $product = $this->findProductOrFail(
            $productId
        );

        $this->view(
            'admin/products/edit',
            array_merge(
                [
                    'title' => 'Chỉnh sửa sản phẩm',

                    'product' => $product,

                    'categories' =>
                        $this->categoryModel->getAll(),

                    'brands' =>
                        $this->brandModel->getAll(),

                    'variants' =>
                        $this->variantModel->findByProductId(
                            $productId
                        ),

                    'images' =>
                        $this->imageModel->findByProductId(
                            $productId
                        ),
                ],
                $this->getViewData()
            ),
            'layouts/admin'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Update Product
    |--------------------------------------------------------------------------
    */

    public function update(string $id): void
    {
        $this->requireAdminPost();

        $productId = $this->parseId($id);

        $product = $this->findProductOrFail(
            $productId
        );

        $url = $this->editUrl($productId);

        $data = $this->getProductFormData();

        $errors = $this->validateProduct(
            $data,
            $productId
        );

        if ($errors !== []) {
            $this->redirectWithErrors(
                $url,
                $errors,
                $data
            );
        }

        try {
            $slug = $data['slug'] === ''
                ? $product['slug']
                : $data['slug'];

            $this->validateProductSlug(
                $slug,
                $productId
            );

            $updated = $this->productModel->update(
                $productId,
                (int) $data['category_id'],
                (int) $data['brand_id'],
                $data['name'],
                $data['description'] === ''
                    ? null
                    : $data['description'],
                $this->normalizeSpecs($data['specs']),
                $slug,
                null
            );

        } catch (DomainException | InvalidArgumentException $e) {
            $this->redirectWithErrors(
                $url,
                [
                    'product' => [
                        'Không thể cập nhật sản phẩm. '
                        . 'Vui lòng kiểm tra dữ liệu.',
                    ],
                ],
                $data
            );
        }

        if (!$updated) {
            $this->abort(404, 'Product Not Found');
        }

        Session::flash(
            'success',
            'Cập nhật sản phẩm thành công.'
        );

        $this->redirect($url, 303);
    }

    /*
    |--------------------------------------------------------------------------
    | Activate Product
    |--------------------------------------------------------------------------
    */

    public function activate(string $id): void
    {
        $this->requireAdminPost();

        $productId = $this->parseId($id);

        $this->findProductOrFail($productId);

        $activeVariants = $this->variantModel->count(
            $productId,
            ProductVariant::STATUS_ACTIVE
        );

        if ($activeVariants === 0) {
            Session::flash(
                'error',
                'Sản phẩm cần ít nhất một biến thể '
                . 'đang hoạt động trước khi kích hoạt.'
            );

            $this->redirect(
                $this->editUrl($productId),
                303
            );
        }

        if (!$this->productModel->activate($productId)) {
            $this->abort(404, 'Product Not Found');
        }

        Session::flash(
            'success',
            'Kích hoạt sản phẩm thành công.'
        );

        $this->redirect(
            $this->editUrl($productId),
            303
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Deactivate Product
    |--------------------------------------------------------------------------
    */

    public function deactivate(string $id): void
    {
        $this->requireAdminPost();

        $productId = $this->parseId($id);

        $this->findProductOrFail($productId);

        if (!$this->productModel->deactivate($productId)) {
            $this->abort(404, 'Product Not Found');
        }

        Session::flash(
            'success',
            'Đã ngừng kinh doanh sản phẩm.'
        );

        $this->redirect(
            $this->editUrl($productId),
            303
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Store Variant
    |--------------------------------------------------------------------------
    */

    public function storeVariant(string $id): void
    {
        $this->requireAdminPost();

        $productId = $this->parseId($id);

        $this->findProductOrFail($productId);

        $url = $this->editUrl($productId);

        $data = $this->getVariantFormData();

        $errors = $this->validateVariant(
            $data,
            $productId
        );

        if ($errors !== []) {
            $this->redirectWithErrors(
                $url,
                $errors,
                $data,
                'variant_create'
            );
        }

        try {
            $this->variantModel->create(
                $productId,
                $data['sku'],
                $data['color'],
                $data['storage'],
                (int) $data['price'],
                ProductVariant::STATUS_INACTIVE
            );

        } catch (DomainException | InvalidArgumentException $e) {
            $this->redirectWithErrors(
                $url,
                [
                    'variant' => [
                        'Không thể tạo biến thể. '
                        . 'Vui lòng kiểm tra SKU, màu sắc, '
                        . 'dung lượng và giá.',
                    ],
                ],
                $data,
                'variant_create'
            );
        }

        Session::flash(
            'success',
            'Đã thêm biến thể bản nháp. '
            . 'Tồn kho ban đầu bằng 0.'
        );

        $this->redirect($url, 303);
    }

    /*
    |--------------------------------------------------------------------------
    | Update Variant
    |--------------------------------------------------------------------------
    */

    public function updateVariant(
        string $id,
        string $variantId
    ): void {
        $this->requireAdminPost();

        $productId = $this->parseId($id);

        $variantId = $this->parseId($variantId);

        $this->findProductOrFail($productId);

        $this->findVariantOrFail(
            $productId,
            $variantId
        );

        $url = $this->editUrl($productId);

        $data = $this->getVariantFormData();

        $errors = $this->validateVariant(
            $data,
            $productId,
            $variantId
        );

        if ($errors !== []) {
            $this->redirectWithErrors(
                $url,
                $errors,
                $data,
                'variant_update',
                $variantId
            );
        }

        try {
            $updated = $this->variantModel->update(
                $variantId,
                $data['sku'],
                $data['color'],
                $data['storage'],
                (int) $data['price']
            );

        } catch (DomainException | InvalidArgumentException $e) {
            $this->redirectWithErrors(
                $url,
                [
                    'variant' => [
                        'Không thể cập nhật biến thể. '
                        . 'Vui lòng kiểm tra dữ liệu.',
                    ],
                ],
                $data,
                'variant_update',
                $variantId
            );
        }

        if (!$updated) {
            $this->abort(404, 'Variant Not Found');
        }

        Session::flash(
            'success',
            'Cập nhật biến thể thành công.'
        );

        $this->redirect($url, 303);
    }

    /*
    |--------------------------------------------------------------------------
    | Activate Variant
    |--------------------------------------------------------------------------
    */

    public function activateVariant(
        string $id,
        string $variantId
    ): void {
        $this->requireAdminPost();

        $productId = $this->parseId($id);

        $variantId = $this->parseId($variantId);

        $this->findProductOrFail($productId);

        $this->findVariantOrFail(
            $productId,
            $variantId
        );

        if (!$this->variantModel->activate($variantId)) {
            $this->abort(404, 'Variant Not Found');
        }

        Session::flash(
            'success',
            'Kích hoạt biến thể thành công.'
        );

        $this->redirect(
            $this->editUrl($productId),
            303
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Deactivate Variant
    |--------------------------------------------------------------------------
    */

    public function deactivateVariant(
        string $id,
        string $variantId
    ): void {
        $this->requireAdminPost();

        $productId = $this->parseId($id);

        $variantId = $this->parseId($variantId);

        $this->findProductOrFail($productId);

        $this->findVariantOrFail(
            $productId,
            $variantId
        );

        if (!$this->variantModel->deactivate($variantId)) {
            $this->abort(404, 'Variant Not Found');
        }

        Session::flash(
            'success',
            'Đã ngừng kinh doanh biến thể.'
        );

        $this->redirect(
            $this->editUrl($productId),
            303
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Upload Product Images
    |--------------------------------------------------------------------------
    */

    public function storeImages(string $id): void
    {
        $this->requireAdminPost();

        $productId = $this->parseId($id);

        $this->findProductOrFail($productId);

        $url = $this->editUrl($productId);

        $files = $_FILES['images'] ?? null;

        if (!is_array($files)) {
            Session::flash(
                'error',
                'Vui lòng chọn hình ảnh.'
            );

            $this->redirect($url, 303);
        }

        $upload = new Upload();

        $paths = [];

        $transactionStarted = false;

        $commitAttempted = false;

        try {
            if ($this->db->inTransaction()) {
                throw new RuntimeException(
                    'Unexpected active transaction.'
                );
            }

            /*
             * Upload physical files before opening
             * the database transaction.
             */

            $paths = $upload->uploadMultiple(
                $files,
                'products',
                self::MAX_IMAGES_PER_REQUEST
            );

            if ($paths === []) {
                throw new DomainException(
                    'No images selected.'
                );
            }

            $this->db->beginTransaction();

            $transactionStarted = true;

            foreach ($paths as $path) {
                $this->imageModel->create(
                    $productId,
                    $path
                );
            }

            $commitAttempted = true;

            $this->db->commit();

            $transactionStarted = false;

        } catch (Throwable $e) {
            $safeToCleanup = !$commitAttempted;

            if ($transactionStarted) {
                try {
                    if ($this->db->inTransaction()) {
                        $this->db->rollBack();
                    }
                } catch (Throwable $rollbackError) {
                    $safeToCleanup = false;

                    error_log(
                        'Product image rollback failed.'
                    );
                }
            }

            /*
             * Never delete uploaded files when
             * the commit outcome is uncertain.
             */

            if ($safeToCleanup) {
                $this->cleanupFiles(
                    $upload,
                    $paths
                );
            } else {
                error_log(
                    'Product image upload requires reconciliation.'
                );
            }

            if (
                $safeToCleanup
                && (
                    $e instanceof DomainException
                    || $e instanceof InvalidArgumentException
                )
            ) {
                Session::flash(
                    'error',
                    'Không thể lưu hình ảnh. '
                    . 'Hãy kiểm tra định dạng, kích thước '
                    . 'và số lượng ảnh.'
                );

                $this->redirect($url, 303);
            }

            throw $e;
        }

        Session::flash(
            'success',
            'Đã thêm ' . count($paths) . ' hình ảnh.'
        );

        $this->redirect($url, 303);
    }

    /*
    |--------------------------------------------------------------------------
    | Delete Product Image
    |--------------------------------------------------------------------------
    */

    public function destroyImage(
        string $id,
        string $imageId
    ): void {
        $this->requireAdminPost();

        $productId = $this->parseId($id);

        $imageId = $this->parseId($imageId);

        $this->findProductOrFail($productId);

        $image = $this->findImageOrFail(
            $productId,
            $imageId
        );

        $url = $this->editUrl($productId);

        $path = $image['path'];

        $upload = new Upload();

        if ($this->db->inTransaction()) {
            throw new RuntimeException(
                'Unexpected active transaction.'
            );
        }

        /*
         * Delete the database record first.
         * Do not delete a file if its record
         * could not be deleted.
         */

        if (
            !$this->imageModel->delete(
                $imageId,
                $productId
            )
        ) {
            $this->abort(404, 'Image Not Found');
        }

        try {
            /*
             * Keep legacy or shared files for
             * manual reconciliation.
             */

            if (
                !$upload->isValidPath($path)
                || !str_starts_with(
                    $path,
                    ProductImage::UPLOAD_DIRECTORY
                )
                || $this->imageModel->pathExists($path)
            ) {
                throw new RuntimeException(
                    'Physical file cleanup skipped.'
                );
            }

            $upload->deleteImage($path);

        } catch (Throwable $e) {
            error_log(
                'Product image file cleanup failed. Image ID: '
                . $imageId
            );

            Session::flash(
                'error',
                'Đã xóa bản ghi ảnh nhưng file vật lý '
                . 'cần được kiểm tra và dọn dẹp.'
            );

            $this->redirect($url, 303);
        }

        Session::flash(
            'success',
            'Xóa hình ảnh thành công.'
        );

        $this->redirect($url, 303);
    }

    /*
    |--------------------------------------------------------------------------
    | Authorization + POST + CSRF
    |--------------------------------------------------------------------------
    */

    private function requireAdminPost(): void
    {
        Auth::requireAdmin();

        if (!$this->isPost()) {
            header('Allow: POST');

            $this->abort(
                405,
                'Method Not Allowed'
            );
        }

        Csrf::protect();
    }

    /*
    |--------------------------------------------------------------------------
    | Read Product Form
    |--------------------------------------------------------------------------
    */

    private function getProductFormData(): array
    {
        $specs = $_POST['specs'] ?? [];

        if (!is_array($specs) || count($specs) > 30) {
            $this->abort(
                400,
                'Invalid Product Specifications'
            );
        }

        foreach ($specs as $key => $value) {
            if (
                !is_string($key)
                || strlen($key) > 80
                || !is_string($value)
                || strlen($value) > 1000
            ) {
                $this->abort(
                    400,
                    'Invalid Product Specifications'
                );
            }
        }

        return [
            'category_id' =>
                $this->postString('category_id', 32),

            'brand_id' =>
                $this->postString('brand_id', 32),

            'name' =>
                $this->postString('name', 4096),

            'slug' =>
                strtolower(
                    $this->postString('slug', 4096)
                ),

            'description' =>
                $this->postString(
                    'description',
                    65535
                ),

            'specs' => $specs,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Validate Product Form
    |--------------------------------------------------------------------------
    */

    private function validateProduct(
        array $data,
        ?int $excludeId = null
    ): array {
        $validator = Validator::make(
            $data,
            [
                'category_id' => 'required|integer|gte:1',

                'brand_id' => 'required|integer|gte:1',

                'name' => 'required|string|max:200',

                'slug' => [
                    'nullable',
                    'string',
                    'max:220',
                    'regex:/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/',
                ],

                'description' => 'nullable|string',
            ],
            [],
            [
                'category_id' => 'Danh mục',
                'brand_id' => 'Thương hiệu',
                'name' => 'Tên sản phẩm',
                'slug' => 'Slug',
                'description' => 'Mô tả',
            ]
        );

        $errors = $validator->errors();

        if (
            !mb_check_encoding($data['name'], 'UTF-8')
            || preg_match(
                '/[\x00-\x1F\x7F]/',
                $data['name']
            ) === 1
        ) {
            $errors['name'][] =
                'Tên sản phẩm chứa ký tự không hợp lệ.';
        }

        if (
            !mb_check_encoding(
                $data['description'],
                'UTF-8'
            )
            || strlen($data['description']) > 65535
            || str_contains(
                $data['description'],
                "\0"
            )
        ) {
            $errors['description'][] =
                'Mô tả sản phẩm không hợp lệ.';
        }

        if (
            !isset($errors['category_id'])
            && $this->categoryModel->findById(
                (int) $data['category_id']
            ) === null
        ) {
            $errors['category_id'][] =
                'Danh mục không tồn tại.';
        }

        if (
            !isset($errors['brand_id'])
            && $this->brandModel->findById(
                (int) $data['brand_id']
            ) === null
        ) {
            $errors['brand_id'][] =
                'Thương hiệu không tồn tại.';
        }

        if (
            !isset($errors['slug'])
            && $data['slug'] !== ''
            && $this->productModel->slugExists(
                $data['slug'],
                $excludeId
            )
        ) {
            $errors['slug'][] =
                'Slug sản phẩm đã được sử dụng.';
        }

        try {
            $specs = $this->normalizeSpecs(
                $data['specs']
            );

            Product::encodeSpecs($specs);

        } catch (InvalidArgumentException | DomainException $e) {
            $errors['specs'][] =
                'Thông số kỹ thuật không hợp lệ.';
        }

        return $errors;
    }

    /*
    |--------------------------------------------------------------------------
    | Validate Product Slug
    |--------------------------------------------------------------------------
    */

    private function validateProductSlug(
        string $slug,
        ?int $excludeId = null
    ): void {
        if (
            $slug === ''
            || strlen($slug) > 220
            || preg_match(
                '/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/',
                $slug
            ) !== 1
        ) {
            throw new InvalidArgumentException(
                'Invalid product slug.'
            );
        }

        if (
            $this->productModel->slugExists(
                $slug,
                $excludeId
            )
        ) {
            throw new DomainException(
                'Product slug already exists.'
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Normalize Product Specifications
    |--------------------------------------------------------------------------
    */

    private function normalizeSpecs(array $specs): array
    {
        if (count($specs) > 30) {
            throw new InvalidArgumentException(
                'Too many specifications.'
            );
        }

        $normalized = [];

        foreach ($specs as $key => $value) {
            if (
                !is_string($key)
                || !is_string($value)
                || preg_match(
                    '/\A[a-z][a-z0-9_]{0,79}\z/',
                    $key
                ) !== 1
                || strlen($value) > 1000
                || !mb_check_encoding(
                    $value,
                    'UTF-8'
                )
                || preg_match(
                    '/[\x00-\x1F\x7F]/',
                    $value
                ) === 1
            ) {
                throw new InvalidArgumentException(
                    'Invalid specification.'
                );
            }

            $value = trim($value);

            if ($value === '') {
                continue;
            }

            if ($key === 'ram') {
                $value = strtoupper(
                    str_replace(' ', '', $value)
                );

                if (
                    preg_match(
                        '/\A[1-9][0-9]{0,2}GB\z/',
                        $value
                    ) !== 1
                ) {
                    throw new InvalidArgumentException(
                        'Invalid RAM format.'
                    );
                }
            }

            $normalized[$key] = $value;
        }

        return $normalized;
    }

    /*
    |--------------------------------------------------------------------------
    | Read Variant Form
    |--------------------------------------------------------------------------
    */

    private function getVariantFormData(): array
    {
        return [
            'sku' => strtoupper(
                $this->postString('sku', 4096)
            ),

            'color' =>
                $this->postString('color', 4096),

            'storage' => strtoupper(
                str_replace(
                    ' ',
                    '',
                    $this->postString('storage', 4096)
                )
            ),

            'price' =>
                $this->postString('price', 32),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Validate Variant
    |--------------------------------------------------------------------------
    */

    private function validateVariant(
        array $data,
        int $productId,
        ?int $excludeId = null
    ): array {
        $validator = Validator::make(
            $data,
            [
                'sku' => [
                    'required',
                    'string',
                    'max:80',
                    'regex:/\A[A-Z0-9]+(?:[-_][A-Z0-9]+)*\z/',
                ],

                'color' => 'required|string|max:80',

                'storage' => [
                    'required',
                    'string',
                    'max:40',
                    'regex:/\A[1-9][0-9]{0,5}(?:GB|TB)\z/',
                ],

                'price' => [
                    'required',
                    'integer',
                    'gte:0',
                    'lte:' . ProductVariant::MAX_PRICE,
                ],
            ],
            [],
            [
                'sku' => 'SKU',
                'color' => 'Màu sắc',
                'storage' => 'Dung lượng',
                'price' => 'Giá bán',
            ]
        );

        $errors = $validator->errors();

        if (
            !mb_check_encoding(
                $data['color'],
                'UTF-8'
            )
            || preg_match(
                '/[\x00-\x1F\x7F]/',
                $data['color']
            ) === 1
        ) {
            $errors['color'][] =
                'Màu sắc chứa ký tự không hợp lệ.';
        }

        if (
            preg_match(
                '/\A(?:0|[1-9][0-9]*)\z/',
                $data['price']
            ) !== 1
        ) {
            $errors['price'][] =
                'Giá bán phải là số nguyên VNĐ.';
        }

        if (
            !isset($errors['sku'])
            && $this->variantModel->skuExists(
                $data['sku'],
                $excludeId
            )
        ) {
            $errors['sku'][] =
                'SKU đã được sử dụng.';
        }

        if (
            !isset($errors['color'])
            && !isset($errors['storage'])
            && $this->variantModel->optionsExist(
                $productId,
                $data['color'],
                $data['storage'],
                $excludeId
            )
        ) {
            $errors['storage'][] =
                'Biến thể màu sắc và dung lượng '
                . 'này đã tồn tại.';
        }

        return $errors;
    }

    /*
    |--------------------------------------------------------------------------
    | Read Safe POST String
    |--------------------------------------------------------------------------
    */

    private function postString(
        string $key,
        int $maxBytes
    ): string {
        $value = $_POST[$key] ?? '';

        if (!is_string($value)) {
            $this->abort(
                400,
                'Invalid Form Data'
            );
        }

        if (strlen($value) > $maxBytes) {
            $this->abort(
                400,
                'Form Data Too Large'
            );
        }

        if (str_contains($value, "\0")) {
            $this->abort(
                400,
                'Invalid Form Data'
            );
        }

        return trim($value);
    }

    /*
    |--------------------------------------------------------------------------
    | Parse Route ID
    |--------------------------------------------------------------------------
    */

    private function parseId(string $id): int
    {
        if (
            preg_match(
                '/\A[1-9][0-9]*\z/',
                $id
            ) !== 1
        ) {
            $this->abort(404, 'Resource Not Found');
        }

        $value = filter_var(
            $id,
            FILTER_VALIDATE_INT,
            [
                'options' => [
                    'min_range' => 1,
                ],
            ]
        );

        if ($value === false) {
            $this->abort(404, 'Resource Not Found');
        }

        return $value;
    }

    /*
    |--------------------------------------------------------------------------
    | Find Product
    |--------------------------------------------------------------------------
    */

    private function findProductOrFail(
        int $id
    ): array {
        $product = $this->productModel->findById($id);

        if ($product === null) {
            $this->abort(404, 'Product Not Found');
        }

        return $product;
    }

    /*
    |--------------------------------------------------------------------------
    | Find Variant And Verify Ownership
    |--------------------------------------------------------------------------
    */

    private function findVariantOrFail(
        int $productId,
        int $variantId
    ): array {
        $variant = $this->variantModel->findById(
            $variantId
        );

        if (
            $variant === null
            || (int) $variant['product_id'] !== $productId
        ) {
            $this->abort(404, 'Variant Not Found');
        }

        return $variant;
    }

    /*
    |--------------------------------------------------------------------------
    | Find Image And Verify Ownership
    |--------------------------------------------------------------------------
    */

    private function findImageOrFail(
        int $productId,
        int $imageId
    ): array {
        $image = $this->imageModel->findById(
            $imageId
        );

        if (
            $image === null
            || (int) $image['product_id'] !== $productId
        ) {
            $this->abort(404, 'Image Not Found');
        }

        return $image;
    }

    /*
    |--------------------------------------------------------------------------
    | Cleanup Uploaded Files
    |--------------------------------------------------------------------------
    */

    private function cleanupFiles(
        Upload $upload,
        array $paths
    ): void {
        foreach ($paths as $path) {
            try {
                if (
                    $upload->isValidPath($path)
                    && str_starts_with(
                        $path,
                        ProductImage::UPLOAD_DIRECTORY
                    )
                    && !$this->imageModel->pathExists($path)
                ) {
                    $upload->deleteImage($path);
                }

            } catch (Throwable $e) {
                error_log(
                    'Uploaded product image cleanup failed.'
                );
            }
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Pagination
    |--------------------------------------------------------------------------
    */

    private function resolvePage(
        mixed $value,
        int $totalPages
    ): int {
        if (
            !is_string($value)
            && !is_int($value)
        ) {
            return 1;
        }

        $page = filter_var(
            $value,
            FILTER_VALIDATE_INT,
            [
                'options' => [
                    'min_range' => 1,
                ],
            ]
        );

        if ($page === false) {
            return 1;
        }

        return min(
            $page,
            max(1, $totalPages)
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Edit URL
    |--------------------------------------------------------------------------
    */

    private function editUrl(int $id): string
    {
        return self::BASE_URL . '/' . $id . '/edit';
    }

    /*
    |--------------------------------------------------------------------------
    | Common View Data
    |--------------------------------------------------------------------------
    */

    private function getViewData(): array
    {
        return [
            'csrfToken' => Csrf::token(),

            'errors' =>
                Session::getFlash('errors', []),

            'old' =>
                Session::getFlash('old', []),

            'success' =>
                Session::getFlash('success'),

            'error' =>
                Session::getFlash('error'),

            'formContext' =>
                Session::getFlash(
                    'product_form_context',
                    'product'
                ),

            'editingVariantId' =>
                Session::getFlash(
                    'editing_variant_id'
                ),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Redirect With Errors
    |--------------------------------------------------------------------------
    */

    private function redirectWithErrors(
        string $url,
        array $errors,
        array $old,
        string $context = 'product',
        ?int $variantId = null
    ): never {
        Session::flash('errors', $errors);

        Session::flash('old', $old);

        Session::flash(
            'product_form_context',
            $context
        );

        Session::flash(
            'editing_variant_id',
            $variantId
        );

        $this->redirect($url, 303);
    }
}
