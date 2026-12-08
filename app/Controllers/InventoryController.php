<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\Session;
use App\Core\Validator;
use App\Models\ProductVariant;
use App\Models\InventoryTransaction;
use DomainException;
use InvalidArgumentException;
use PDO;

final class InventoryController extends Controller
{
    private const BASE_URL = '/admin/inventory';

    private const PER_PAGE = 20;

    private const LOW_STOCK_THRESHOLD = 5;

    private const ALERT_LIMIT = 50;

    private const MAX_MOVEMENT = 2147483647;

    private const MAX_STOCK = ProductVariant::MAX_STOCK;

    private PDO $db;

    private ProductVariant $variantModel;

    private InventoryTransaction $inventoryModel;

    /*
    |--------------------------------------------------------------------------
    | Constructor
    |--------------------------------------------------------------------------
    */

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getConnection();

        $this->variantModel = new ProductVariant(
            $this->db
        );

        $this->inventoryModel = new InventoryTransaction(
            $this->db
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Inventory Dashboard
    |--------------------------------------------------------------------------
    */

    public function index(): void
    {
        Auth::requireAdmin();

        $total = $this->variantModel->count();

        $pagination = $this->getPagination(
            $total,
            $_GET['page'] ?? 1
        );

        $variants = $this->variantModel->getPaginated(
            self::PER_PAGE,
            $pagination['offset']
        );

        $lowStock = $this->variantModel->getLowStock(
            self::LOW_STOCK_THRESHOLD,
            self::ALERT_LIMIT
        );

        $outOfStock = $this->variantModel->getOutOfStock(
            self::ALERT_LIMIT
        );

        $this->view(
            'admin/inventory/index',
            array_merge(
                [
                    'title' => 'Quản lý tồn kho',

                    'variants' => $variants,

                    'pagination' => $pagination,

                    'lowStock' => $lowStock,

                    'outOfStock' => $outOfStock,

                    'lowStockThreshold' =>
                        self::LOW_STOCK_THRESHOLD,

                    'alertLimit' => self::ALERT_LIMIT,

                    'summary' =>
                        $this->inventoryModel->getSummary(),

                    'totalVariants' => $total,

                    'activeVariants' =>
                        $this->variantModel->count(
                            null,
                            ProductVariant::STATUS_ACTIVE
                        ),
                ],
                $this->getViewData()
            ),
            'layouts/admin'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Inventory Transaction History
    |--------------------------------------------------------------------------
    */

    public function history(): void
    {
        Auth::requireAdmin();

        $variantId = $this->resolveVariantFilter(
            $_GET['variant_id'] ?? null
        );

        $variant = null;

        if ($variantId !== null) {
            $variant = $this->findVariantOrFail(
                $variantId
            );
        }

        $total = $this->inventoryModel->count(
            $variantId
        );

        $pagination = $this->getPagination(
            $total,
            $_GET['page'] ?? 1
        );

        $transactions =
            $this->inventoryModel->getPaginated(
                self::PER_PAGE,
                $pagination['offset'],
                $variantId
            );

        $this->view(
            'admin/inventory/history',
            array_merge(
                [
                    'title' => 'Lịch sử giao dịch kho',

                    'transactions' => $transactions,

                    'pagination' => $pagination,

                    'variantId' => $variantId,

                    'variant' => $variant,

                    'summary' =>
                        $this->inventoryModel->getSummary(
                            $variantId
                        ),
                ],
                $this->getViewData()
            ),
            'layouts/admin'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Inventory Detail
    |--------------------------------------------------------------------------
    */

    public function show(string $id): void
    {
        Auth::requireAdmin();

        $variantId = $this->parseId($id);

        $variant = $this->findVariantOrFail(
            $variantId
        );

        $total = $this->inventoryModel->count(
            $variantId
        );

        $pagination = $this->getPagination(
            $total,
            $_GET['page'] ?? 1
        );

        $transactions =
            $this->inventoryModel->getPaginated(
                self::PER_PAGE,
                $pagination['offset'],
                $variantId
            );

        $this->view(
            'admin/inventory/show',
            array_merge(
                [
                    'title' => 'Chi tiết tồn kho',

                    'variant' => $variant,

                    'transactions' => $transactions,

                    'pagination' => $pagination,

                    'summary' =>
                        $this->inventoryModel->getSummary(
                            $variantId
                        ),

                    'stockStatus' =>
                        $this->resolveStockStatus(
                            $variant['stock']
                        ),

                    'maxMovement' => self::MAX_MOVEMENT,

                    'maxStock' => self::MAX_STOCK,
                ],
                $this->getViewData()
            ),
            'layouts/admin'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Import Stock
    |--------------------------------------------------------------------------
    */

    public function importStock(string $id): void
    {
        $this->handleMovement(
            $id,
            'import'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Export Stock
    |--------------------------------------------------------------------------
    */

    public function exportStock(string $id): void
    {
        $this->handleMovement(
            $id,
            'export'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Adjust Stock
    |--------------------------------------------------------------------------
    */

    public function adjustStock(string $id): void
    {
        $this->handleMovement(
            $id,
            'adjust'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Handle Inventory Movement
    |--------------------------------------------------------------------------
    */

    private function handleMovement(
        string $id,
        string $operation
    ): void {
        $this->requireAdminPost();

        $variantId = $this->parseId($id);

        $this->findVariantOrFail(
            $variantId
        );

        $url = $this->detailUrl($variantId);

        $data = $this->getMovementFormData(
            $operation
        );

        $errors = $this->validateMovement(
            $data,
            $operation
        );

        if ($errors !== []) {
            $this->redirectWithErrors(
                $url,
                $errors,
                $data,
                $operation
            );
        }

        $quantity = (int) $data['quantity'];

        $reason = $data['reason'];

        try {
            $result = $this->executeMovement(
                $variantId,
                $quantity,
                $reason,
                $operation
            );

        } catch (DomainException | InvalidArgumentException $e) {
            $this->redirectWithErrors(
                $url,
                [
                    'quantity' => [
                        'Không thể thực hiện giao dịch kho. '
                        . 'Vui lòng kiểm tra số lượng, '
                        . 'tồn kho hiện tại và giới hạn cho phép.',
                    ],
                ],
                $data,
                $operation
            );
        }

        if ($result['changed'] === false) {
            Session::flash(
                'success',
                'Tồn kho không thay đổi. '
                . 'Không phát sinh giao dịch mới.'
            );

            $this->redirect($url, 303);
        }

        $message = match ($operation) {
            'import' => 'Nhập kho thành công.',

            'export' => 'Xuất kho thành công.',

            'adjust' => 'Điều chỉnh tồn kho thành công.',
        };

        $message .= ' Tồn kho: '
            . number_format($result['stock_before'], 0, ',', '.')
            . ' → '
            . number_format($result['stock_after'], 0, ',', '.')
            . '.';

        Session::flash(
            'success',
            $message
        );

        $this->redirect(
            $url,
            303
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Execute Inventory Movement
    |--------------------------------------------------------------------------
    |
    | All stock writes must go through InventoryTransaction.
    |
    */

    private function executeMovement(
        int $variantId,
        int $quantity,
        string $reason,
        string $operation
    ): array {
        $this->validateOperation($operation);

        return match ($operation) {
            'import' =>
                $this->inventoryModel->importStock(
                    $variantId,
                    $quantity,
                    $reason
                ),

            'export' =>
                $this->inventoryModel->exportStock(
                    $variantId,
                    $quantity,
                    $reason
                ),

            'adjust' =>
                $this->inventoryModel->adjustStock(
                    $variantId,
                    $quantity,
                    $reason
                ),
        };
    }

    /*
    |--------------------------------------------------------------------------
    | Read Movement Form
    |--------------------------------------------------------------------------
    */

    private function getMovementFormData(
        string $operation
    ): array {
        $this->validateOperation($operation);

        $field = $operation === 'adjust'
            ? 'target_stock'
            : 'quantity';

        return [
            'quantity' => $this->postString(
                $field,
                32
            ),

            'reason' => $this->postString(
                'reason',
                2048
            ),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Validate Movement
    |--------------------------------------------------------------------------
    */

    private function validateMovement(
        array $data,
        string $operation
    ): array {
        $this->validateOperation($operation);

        $isAdjustment = $operation === 'adjust';

        $minimum = $isAdjustment ? 0 : 1;

        $maximum = $isAdjustment
            ? self::MAX_STOCK
            : self::MAX_MOVEMENT;

        $validator = Validator::make(
            $data,
            [
                'quantity' => [
                    'required',
                    'integer',
                    'gte:' . $minimum,
                    'lte:' . $maximum,
                ],

                'reason' => [
                    'required',
                    'string',
                    'max:120',
                ],
            ],
            [],
            [
                'quantity' => $isAdjustment
                    ? 'Tồn kho thực tế'
                    : 'Số lượng',

                'reason' => 'Lý do',
            ]
        );

        $errors = $validator->errors();

        if (
            !is_string($data['quantity'])
            || preg_match(
                '/\A(?:0|[1-9][0-9]*)\z/',
                $data['quantity']
            ) !== 1
        ) {
            $errors['quantity'][] =
                'Số lượng phải là số nguyên hợp lệ.';
        }

        if (
            !is_string($data['reason'])
            || !mb_check_encoding(
                $data['reason'],
                'UTF-8'
            )
            || preg_match(
                '/[\x00-\x1F\x7F]/',
                $data['reason']
            ) === 1
        ) {
            $errors['reason'][] =
                'Lý do chứa ký tự không hợp lệ.';
        }

        /*
         * Reserve order-related reasons for
         * the commerce module.
         */

        if (
            is_string($data['reason'])
            && preg_match(
                '/\A(?:ORDER|RETURN)\s*:/i',
                trim($data['reason'])
            ) === 1
        ) {
            $errors['reason'][] =
                'Lý do ORDER và RETURN được dành '
                . 'riêng cho hệ thống đơn hàng.';
        }

        return $errors;
    }

    /*
    |--------------------------------------------------------------------------
    | Validate Operation
    |--------------------------------------------------------------------------
    */

    private function validateOperation(
        string $operation
    ): void {
        if (
            !in_array(
                $operation,
                [
                    'import',
                    'export',
                    'adjust',
                ],
                true
            )
        ) {
            throw new InvalidArgumentException(
                'Invalid inventory operation.'
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Resolve Stock Status
    |--------------------------------------------------------------------------
    */

    private function resolveStockStatus(
        int $stock
    ): string {
        if ($stock < 0) {
            throw new InvalidArgumentException(
                'Stock cannot be negative.'
            );
        }

        if ($stock === 0) {
            return 'out_of_stock';
        }

        if ($stock <= self::LOW_STOCK_THRESHOLD) {
            return 'low_stock';
        }

        return 'in_stock';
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
            $this->abort(
                404,
                'Variant Not Found'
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
                'Variant Not Found'
            );
        }

        return $value;
    }

    /*
    |--------------------------------------------------------------------------
    | Resolve Variant Filter
    |--------------------------------------------------------------------------
    */

    private function resolveVariantFilter(
        mixed $value
    ): ?int {
        if ($value === null || $value === '') {
            return null;
        }

        if (
            !is_string($value)
            && !is_int($value)
        ) {
            $this->abort(
                400,
                'Invalid Variant Filter'
            );
        }

        $value = (string) $value;

        if (
            preg_match(
                '/\A[1-9][0-9]*\z/',
                $value
            ) !== 1
        ) {
            $this->abort(
                400,
                'Invalid Variant Filter'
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
                'Invalid Variant Filter'
            );
        }

        return $id;
    }

    /*
    |--------------------------------------------------------------------------
    | Find Variant
    |--------------------------------------------------------------------------
    */

    private function findVariantOrFail(
        int $variantId
    ): array {
        $variant = $this->variantModel->findById(
            $variantId
        );

        if ($variant === null) {
            $this->abort(
                404,
                'Variant Not Found'
            );
        }

        return $variant;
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

        return [
            'current_page' => $page,

            'per_page' => self::PER_PAGE,

            'total' => $total,

            'total_pages' => $totalPages,

            'offset' => ($page - 1) * self::PER_PAGE,

            'has_previous' => $page > 1,

            'has_next' => $page < $totalPages,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Inventory Detail URL
    |--------------------------------------------------------------------------
    */

    private function detailUrl(
        int $variantId
    ): string {
        return self::BASE_URL . '/' . $variantId;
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
                    'inventory_form_context',
                    null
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
        string $operation
    ): never {
        Session::flash(
            'errors',
            $errors
        );

        Session::flash(
            'old',
            $old
        );

        Session::flash(
            'inventory_form_context',
            $operation
        );

        $this->redirect(
            $url,
            303
        );
    }
}
