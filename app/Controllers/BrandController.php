<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Session;
use App\Core\Validator;
use App\Models\Brand;
use DomainException;
use InvalidArgumentException;

final class BrandController extends Controller
{
    private const BASE_URL = '/admin/brands';

    private const PER_PAGE = 20;

    private const NAME_MAX_LENGTH = 120;

    private const SLUG_MAX_LENGTH = 160;

    private Brand $brandModel;

    /*
    |--------------------------------------------------------------------------
    | Constructor
    |--------------------------------------------------------------------------
    */

    public function __construct(
        ?Brand $brandModel = null
    ) {
        $this->brandModel = $brandModel
            ?? new Brand();
    }

    /*
    |--------------------------------------------------------------------------
    | Brand List
    |--------------------------------------------------------------------------
    */

    public function index(): void
    {
        Auth::requireAdmin();

        $total = $this->brandModel->count();

        $totalPages = max(
            1,
            (int) ceil($total / self::PER_PAGE)
        );

        $page = $this->resolvePage(
            $_GET['page'] ?? 1,
            $totalPages
        );

        $offset = ($page - 1) * self::PER_PAGE;

        $brands = $this->brandModel->getPaginated(
            self::PER_PAGE,
            $offset
        );

        $this->view(
            'admin/brands/index',
            array_merge(
                [
                    'title' => 'Quản lý thương hiệu',

                    'brands' => $brands,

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
            'admin/brands/create',
            array_merge(
                [
                    'title' => 'Thêm thương hiệu',

                    'brand' => [
                        'name' => '',
                        'slug' => '',
                    ],
                ],
                $this->getViewData()
            ),
            'layouts/admin'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Store Brand
    |--------------------------------------------------------------------------
    */

    public function store(): void
    {
        $this->requireAdminPost();

        $data = $this->getFormData();

        $errors = $this->validateBrand($data);

        if ($errors !== []) {
            $this->redirectWithErrors(
                self::BASE_URL . '/create',
                $errors,
                $data
            );
        }

        $slug = $data['slug'] === ''
            ? Brand::generateSlug($data['name'])
            : $data['slug'];

        if ($slug === '') {
            $this->redirectWithErrors(
                self::BASE_URL . '/create',
                [
                    'slug' => [
                        'Không thể tự tạo slug. '
                        . 'Vui lòng nhập slug hợp lệ.',
                    ],
                ],
                $data
            );
        }

        if ($this->brandModel->slugExists($slug)) {
            $this->redirectWithErrors(
                self::BASE_URL . '/create',
                [
                    'slug' => [
                        'Slug này đã được sử dụng.',
                    ],
                ],
                $data
            );
        }

        try {
            $this->brandModel->create(
                $data['name'],
                $slug
            );

        } catch (DomainException $exception) {
            $this->redirectWithErrors(
                self::BASE_URL . '/create',
                [
                    'slug' => [
                        'Không thể tạo thương hiệu. '
                        . 'Slug có thể đã tồn tại.',
                    ],
                ],
                $data
            );

        } catch (InvalidArgumentException $exception) {
            $this->redirectWithErrors(
                self::BASE_URL . '/create',
                [
                    'name' => [
                        'Thông tin thương hiệu không hợp lệ.',
                    ],
                ],
                $data
            );
        }

        Session::flash(
            'success',
            'Thêm thương hiệu thành công.'
        );

        $this->redirect(
            self::BASE_URL,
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

        $brandId = $this->parseId($id);

        $brand = $this->findBrandOrFail($brandId);

        $this->view(
            'admin/brands/edit',
            array_merge(
                [
                    'title' => 'Chỉnh sửa thương hiệu',

                    'brand' => $brand,
                ],
                $this->getViewData()
            ),
            'layouts/admin'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Update Brand
    |--------------------------------------------------------------------------
    */

    public function update(string $id): void
    {
        $this->requireAdminPost();

        $brandId = $this->parseId($id);

        $brand = $this->findBrandOrFail($brandId);

        $redirectUrl = self::BASE_URL
            . '/'
            . $brandId
            . '/edit';

        $data = $this->getFormData();

        $errors = $this->validateBrand($data);

        if ($errors !== []) {
            $this->redirectWithErrors(
                $redirectUrl,
                $errors,
                $data
            );
        }

        /*
         * Preserve the existing slug when
         * the submitted slug is empty.
         */

        $slug = $data['slug'] === ''
            ? $brand['slug']
            : $data['slug'];

        if (
            $this->brandModel->slugExists(
                $slug,
                $brandId
            )
        ) {
            $this->redirectWithErrors(
                $redirectUrl,
                [
                    'slug' => [
                        'Slug này đã được thương hiệu khác sử dụng.',
                    ],
                ],
                $data
            );
        }

        try {
            $updated = $this->brandModel->update(
                $brandId,
                $data['name'],
                $slug
            );

        } catch (DomainException $exception) {
            $this->redirectWithErrors(
                $redirectUrl,
                [
                    'slug' => [
                        'Không thể cập nhật thương hiệu. '
                        . 'Slug có thể đã tồn tại.',
                    ],
                ],
                $data
            );

        } catch (InvalidArgumentException $exception) {
            $this->redirectWithErrors(
                $redirectUrl,
                [
                    'name' => [
                        'Thông tin thương hiệu không hợp lệ.',
                    ],
                ],
                $data
            );
        }

        if (!$updated) {
            $this->abort(
                404,
                'Brand Not Found'
            );
        }

        Session::flash(
            'success',
            'Cập nhật thương hiệu thành công.'
        );

        $this->redirect(
            self::BASE_URL,
            303
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Delete Brand
    |--------------------------------------------------------------------------
    */

    public function destroy(string $id): void
    {
        $this->requireAdminPost();

        $brandId = $this->parseId($id);

        $this->findBrandOrFail($brandId);

        try {
            $deleted = $this->brandModel->delete(
                $brandId
            );

        } catch (DomainException $exception) {
            Session::flash(
                'error',
                'Không thể xóa thương hiệu đang chứa sản phẩm.'
            );

            $this->redirect(
                self::BASE_URL,
                303
            );
        }

        if (!$deleted) {
            $this->abort(
                404,
                'Brand Not Found'
            );
        }

        Session::flash(
            'success',
            'Xóa thương hiệu thành công.'
        );

        $this->redirect(
            self::BASE_URL,
            303
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Admin Authorization + POST + CSRF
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
    | Read Form Data
    |--------------------------------------------------------------------------
    */

    private function getFormData(): array
    {
        $name = $_POST['name'] ?? '';

        $slug = $_POST['slug'] ?? '';

        if (
            !is_string($name)
            || !is_string($slug)
        ) {
            $this->abort(
                400,
                'Invalid Form Data'
            );
        }

        if (
            strlen($name) > 4096
            || strlen($slug) > 4096
        ) {
            $this->abort(
                400,
                'Form Data Too Large'
            );
        }

        return [
            'name' => trim($name),
            'slug' => strtolower(trim($slug)),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Validate Brand Data
    |--------------------------------------------------------------------------
    */

    private function validateBrand(
        array $data
    ): array {
        $validator = Validator::make(
            $data,
            [
                'name' => 'required|string|max:'
                    . self::NAME_MAX_LENGTH,

                'slug' => [
                    'nullable',
                    'string',
                    'max:' . self::SLUG_MAX_LENGTH,
                    'regex:/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/',
                ],
            ],
            [
                'name.required' =>
                    'Vui lòng nhập tên thương hiệu.',

                'name.string' =>
                    'Tên thương hiệu phải là chuỗi.',

                'name.max' =>
                    'Tên thương hiệu không được vượt quá 120 ký tự.',

                'slug.string' =>
                    'Slug phải là chuỗi.',

                'slug.max' =>
                    'Slug không được vượt quá 160 ký tự.',

                'slug.regex' =>
                    'Slug chỉ được chứa chữ thường, '
                    . 'chữ số và dấu gạch ngang hợp lệ.',
            ]
        );

        $errors = $validator->errors();

        if (
            !isset($errors['name'])
            && (
                !mb_check_encoding(
                    $data['name'],
                    'UTF-8'
                )
                || preg_match(
                    '/[\x00-\x1F\x7F]/',
                    $data['name']
                ) === 1
            )
        ) {
            $errors['name'] = [
                'Tên thương hiệu chứa ký tự không hợp lệ.',
            ];
        }

        return $errors;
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
            $this->abort(
                404,
                'Brand Not Found'
            );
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
            $this->abort(
                404,
                'Brand Not Found'
            );
        }

        return $value;
    }

    /*
    |--------------------------------------------------------------------------
    | Find Brand Or Return 404
    |--------------------------------------------------------------------------
    */

    private function findBrandOrFail(
        int $id
    ): array {
        $brand = $this->brandModel->findById($id);

        if ($brand === null) {
            $this->abort(
                404,
                'Brand Not Found'
            );
        }

        return $brand;
    }

    /*
    |--------------------------------------------------------------------------
    | Resolve Pagination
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
    | Common View Data
    |--------------------------------------------------------------------------
    */

    private function getViewData(): array
    {
        return [
            'csrfToken' => Csrf::token(),

            'errors' => Session::getFlash(
                'errors',
                []
            ),

            'old' => Session::getFlash(
                'old',
                []
            ),

            'success' => Session::getFlash(
                'success'
            ),

            'error' => Session::getFlash(
                'error'
            ),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Redirect With Validation Errors
    |--------------------------------------------------------------------------
    */

    private function redirectWithErrors(
        string $url,
        array $errors,
        array $old
    ): never {
        Session::flash(
            'errors',
            $errors
        );

        Session::flash(
            'old',
            $old
        );

        $this->redirect(
            $url,
            303
        );
    }
}
