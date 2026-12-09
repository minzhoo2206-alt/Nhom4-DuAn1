<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Session;
use App\Models\Order;
use App\Models\User;
use App\Services\OrderService;
use DomainException;
use InvalidArgumentException;
use Throwable;

final class AdminOrderController extends Controller
{
    private const ORDERS_URL = '/admin/orders';

    private const PER_PAGE = 20;

    private const STATUSES = [
        Order::STATUS_PENDING => 'Chờ xác nhận',
        Order::STATUS_CONFIRMED => 'Đã xác nhận',
        Order::STATUS_SHIPPING => 'Đang giao hàng',
        Order::STATUS_COMPLETED => 'Hoàn thành',
        Order::STATUS_CANCELLED => 'Đã hủy',
    ];

    private const ACTIONS = [
        Order::STATUS_CONFIRMED => 'confirm',
        Order::STATUS_SHIPPING => 'ship',
        Order::STATUS_COMPLETED => 'complete',
        Order::STATUS_CANCELLED => 'cancel',
    ];

    private ?OrderService $orderService = null;

    /*
    |--------------------------------------------------------------------------
    | 01. Admin Order List
    |--------------------------------------------------------------------------
    */

    public function index(): void
    {
        $this->verifyGetRequest();

        $this->requireAdmin();

        try {
            $page = $this->readPage();

            $status = $this->readStatus();

            $userId = $this->readUserId();

        } catch (InvalidArgumentException) {
            $this->abort(
                400,
                'Bộ lọc đơn hàng không hợp lệ.'
            );
        }

        try {
            $data = $this->service()->getAdminOrders(
                $page,
                self::PER_PAGE,
                $status,
                $userId
            );

            $summary = $this->service()
                ->getAdminSummary();

        } catch (DomainException) {
            $this->abort(
                403,
                'Bạn không có quyền quản lý đơn hàng.'
            );

        } catch (Throwable $exception) {
            $this->logException(
                'index',
                $exception
            );

            $this->abort(
                500,
                'Không thể tải danh sách đơn hàng.'
            );
        }

        $this->view('admin/orders/index', [
            'title' => 'Quản lý đơn hàng',

            'orders' => $data['orders'],

            'pagination' => $data['pagination'],

            'filters' => $data['filters'],

            'summary' => $summary,

            'statuses' => self::STATUSES,

            'selectedStatus' =>
                $data['filters']['status'],

            'selectedUserId' =>
                $data['filters']['user_id'],

            'isEmpty' => $data['orders'] === [],

            'ordersUrl' => self::ORDERS_URL,

            'csrfToken' => Csrf::token(),

            'success' => Session::getFlash('success'),

            'error' => Session::getFlash('error'),

            'warning' => Session::getFlash('warning'),

        ], 'layouts/admin');
    }

    /*
    |--------------------------------------------------------------------------
    | 02. Admin Order Detail
    |--------------------------------------------------------------------------
    */

    public function show(string $id): void
    {
        $this->verifyGetRequest();

        $this->requireAdmin();

        try {
            $orderId = $this->parsePositiveId($id);

        } catch (InvalidArgumentException) {
            $this->abort(
                404,
                'Không tìm thấy đơn hàng.'
            );
        }

        $detail = $this->loadOrderDetail($orderId);

        $actions = $this->buildActionUrls(
            $orderId,
            $detail['allowed_transitions']
        );

        $this->view('admin/orders/show', [
            'title' => 'Chi tiết đơn hàng #' . $orderId,

            'order' => $detail['order'],

            'items' => $detail['items'],

            'payment' => $detail['payment'],

            'timeline' => $detail['timeline'],

            'statusLabel' => $detail['status_label'],

            'statuses' => self::STATUSES,

            'allowedTransitions' =>
                $detail['allowed_transitions'],

            'canConfirm' => isset($actions['confirm']),

            'canShip' => isset($actions['ship']),

            'canComplete' => isset($actions['complete']),

            'canCancel' => isset($actions['cancel']),

            'actions' => $actions,

            'ordersUrl' => self::ORDERS_URL,

            'csrfToken' => Csrf::token(),

            'success' => Session::getFlash('success'),

            'error' => Session::getFlash('error'),

            'warning' => Session::getFlash('warning'),

        ], 'layouts/admin');
    }

    /*
    |--------------------------------------------------------------------------
    | 03. Confirm Order
    |--------------------------------------------------------------------------
    */

    public function confirm(string $id): void
    {
        $this->handleTransition(
            $id,
            Order::STATUS_CONFIRMED
        );
    }

    /*
    |--------------------------------------------------------------------------
    | 04. Ship Order
    |--------------------------------------------------------------------------
    */

    public function ship(string $id): void
    {
        $this->handleTransition(
            $id,
            Order::STATUS_SHIPPING
        );
    }

    /*
    |--------------------------------------------------------------------------
    | 05. Complete Order
    |--------------------------------------------------------------------------
    */

    public function complete(string $id): void
    {
        $this->handleTransition(
            $id,
            Order::STATUS_COMPLETED
        );
    }

    /*
    |--------------------------------------------------------------------------
    | 06. Cancel Order
    |--------------------------------------------------------------------------
    */

    public function cancel(string $id): void
    {
        $this->handleTransition(
            $id,
            Order::STATUS_CANCELLED
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Private: Handle Order Transition
    |--------------------------------------------------------------------------
    */

    private function handleTransition(
        string $id,
        string $targetStatus
    ): never {
        $this->verifyPostRequest();

        $this->requireAdmin();

        try {
            $orderId = $this->parsePositiveId($id);

        } catch (InvalidArgumentException) {
            $this->abort(
                404,
                'Không tìm thấy đơn hàng.'
            );
        }

        // Return 404 if the order does not exist.

        $this->loadOrderDetail($orderId);

        $orderUrl = self::ORDERS_URL
            . '/'
            . $orderId;

        /*
         * OrderService rechecks permissions,
         * order status and payment status
         * inside its transaction.
         */

        try {
            $result = match ($targetStatus) {
                Order::STATUS_CONFIRMED =>
                    $this->service()
                        ->confirmOrder($orderId),

                Order::STATUS_SHIPPING =>
                    $this->service()
                        ->shipOrder($orderId),

                Order::STATUS_COMPLETED =>
                    $this->service()
                        ->completeOrder($orderId),

                Order::STATUS_CANCELLED =>
                    $this->service()
                        ->cancelOrder($orderId),

                default => throw new InvalidArgumentException(
                    'Unsupported order transition.'
                ),
            };

        } catch (
            DomainException
            | InvalidArgumentException
        ) {
            Session::flash(
                'error',
                $this->getBusinessErrorMessage(
                    $targetStatus
                )
            );

            $this->redirect(
                $orderUrl,
                303
            );

        } catch (Throwable $exception) {
            $this->logException(
                'transition:' . $targetStatus,
                $exception
            );

            Session::flash(
                'error',
                'Chưa thể xác nhận kết quả cập nhật. '
                . 'Vui lòng kiểm tra trạng thái đơn hàng '
                . 'trước khi thử lại.'
            );

            $this->redirect(
                $orderUrl,
                303
            );
        }

        /*
         * OrderService has returned after commit.
         * Never repeat database mutations here.
         */

        try {
            if (!$this->isValidTransitionResult(
                $result,
                $orderId,
                $targetStatus
            )) {
                error_log(
                    '[AdminOrderController] '
                    . 'Unexpected transition result.'
                );

                Session::flash(
                    'warning',
                    'Vui lòng kiểm tra lại trạng thái đơn hàng.'
                );

            } else {
                Session::flash(
                    'success',
                    $this->getSuccessMessage(
                        $targetStatus,
                        $result['changed']
                    )
                );
            }

        } catch (Throwable $exception) {
            $this->logException(
                'postTransitionSession',
                $exception
            );
        }

        $this->redirect(
            $orderUrl,
            303
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Private: Load Order Detail
    |--------------------------------------------------------------------------
    */

    private function loadOrderDetail(
        int $orderId
    ): array {
        try {
            return $this->service()
                ->getAdminOrder($orderId);

        } catch (DomainException) {
            // Distinguish lost authorization
            // from an unavailable order.

            $this->requireAdmin();

            $this->abort(
                404,
                'Không tìm thấy đơn hàng.'
            );

        } catch (Throwable $exception) {
            $this->logException(
                'loadOrderDetail',
                $exception
            );

            $this->abort(
                500,
                'Không thể tải chi tiết đơn hàng.'
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Private: Available Action URLs
    |--------------------------------------------------------------------------
    */

    private function buildActionUrls(
        int $orderId,
        array $allowedTransitions
    ): array {
        $actions = [];

        foreach (
            self::ACTIONS as $status => $action
        ) {
            if (!in_array(
                $status,
                $allowedTransitions,
                true
            )) {
                continue;
            }

            $actions[$action] = self::ORDERS_URL
                . '/'
                . $orderId
                . '/'
                . $action;
        }

        return $actions;
    }

    /*
    |--------------------------------------------------------------------------
    | Private: Validate Transition Result
    |--------------------------------------------------------------------------
    */

    private function isValidTransitionResult(
        array $result,
        int $orderId,
        string $targetStatus
    ): bool {
        return ($result['success'] ?? null) === true

            && ($result['order_id'] ?? null)
                === $orderId

            && ($result['status'] ?? null)
                === $targetStatus

            && is_bool(
                $result['changed'] ?? null
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Private: Success Messages
    |--------------------------------------------------------------------------
    */

    private function getSuccessMessage(
        string $targetStatus,
        bool $changed
    ): string {
        if (!$changed) {
            return 'Đơn hàng đã ở trạng thái yêu cầu. '
                . 'Không phát sinh thay đổi mới.';
        }

        return match ($targetStatus) {
            Order::STATUS_CONFIRMED =>
                'Xác nhận đơn hàng thành công.',

            Order::STATUS_SHIPPING =>
                'Đã chuyển đơn hàng sang giao hàng.',

            Order::STATUS_COMPLETED =>
                'Hoàn thành đơn hàng thành công.',

            Order::STATUS_CANCELLED =>
                'Hủy đơn hàng thành công.',

            default =>
                'Đã cập nhật trạng thái đơn hàng.',
        };
    }

    /*
    |--------------------------------------------------------------------------
    | Private: Business Error Messages
    |--------------------------------------------------------------------------
    */

    private function getBusinessErrorMessage(
        string $targetStatus
    ): string {
        return match ($targetStatus) {
            Order::STATUS_CONFIRMED =>
                'Đơn hàng chưa đủ điều kiện xác nhận. '
                . 'Vui lòng kiểm tra trạng thái thanh toán.',

            Order::STATUS_SHIPPING =>
                'Đơn hàng chưa đủ điều kiện giao hàng.',

            Order::STATUS_COMPLETED =>
                'Đơn hàng chưa đủ điều kiện hoàn thành.',

            Order::STATUS_CANCELLED =>
                'Không thể hủy đơn hàng hiện tại. '
                . 'Vui lòng kiểm tra trạng thái đơn hàng '
                . 'và thanh toán.',

            default =>
                'Không thể cập nhật trạng thái đơn hàng.',
        };
    }

    /*
    |--------------------------------------------------------------------------
    | Private: Lazy Service Initialization
    |--------------------------------------------------------------------------
    */

    private function service(): OrderService
    {
        if ($this->orderService === null) {
            $this->orderService = new OrderService();
        }

        return $this->orderService;
    }

    /*
    |--------------------------------------------------------------------------
    | Private: Admin Authorization
    |--------------------------------------------------------------------------
    */

    private function requireAdmin(): void
    {
        $user = Auth::user();

        if ($user === null) {
            Session::flash(
                'error',
                'Vui lòng đăng nhập tài khoản quản trị.'
            );

            $this->redirect(
                '/login',
                303
            );
        }

        if (
            (int) $user['role_id']
            !== User::ROLE_ADMIN
        ) {
            $this->abort(
                403,
                'Bạn không có quyền quản lý đơn hàng.'
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Private: HTTP Method and CSRF
    |--------------------------------------------------------------------------
    */

    private function verifyGetRequest(): void
    {
        $method = strtoupper(
            $_SERVER['REQUEST_METHOD'] ?? ''
        );

        if ($method !== 'GET') {
            header('Allow: GET');

            $this->abort(
                405,
                'Method Not Allowed'
            );
        }
    }

    private function verifyPostRequest(): void
    {
        if (!$this->isPost()) {
            header('Allow: POST');

            $this->abort(
                405,
                'Method Not Allowed'
            );
        }

        if (!Csrf::validateRequest()) {
            $this->abort(
                403,
                'Invalid CSRF Token'
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Private: Pagination Validation
    |--------------------------------------------------------------------------
    */

    private function readPage(): int
    {
        if (!array_key_exists('page', $_GET)) {
            return 1;
        }

        return $this->parsePositiveId(
            $_GET['page']
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Private: Status Filter Validation
    |--------------------------------------------------------------------------
    */

    private function readStatus(): ?string
    {
        if (!array_key_exists('status', $_GET)) {
            return null;
        }

        $status = $_GET['status'];

        if ($status === '') {
            return null;
        }

        if (
            !is_string($status)
            || !array_key_exists(
                $status,
                self::STATUSES
            )
        ) {
            throw new InvalidArgumentException(
                'Invalid order status filter.'
            );
        }

        return $status;
    }

    /*
    |--------------------------------------------------------------------------
    | Private: Customer Filter Validation
    |--------------------------------------------------------------------------
    */

    private function readUserId(): ?int
    {
        if (!array_key_exists('user_id', $_GET)) {
            return null;
        }

        $userId = $_GET['user_id'];

        if ($userId === '') {
            return null;
        }

        return $this->parsePositiveId($userId);
    }

    /*
    |--------------------------------------------------------------------------
    | Private: Positive Integer Validation
    |--------------------------------------------------------------------------
    */

    private function parsePositiveId(
        mixed $value
    ): int {
        if (
            !is_string($value)
            || strlen($value) > 19
            || !preg_match(
                '/\A[1-9][0-9]*\z/',
                $value
            )
        ) {
            throw new InvalidArgumentException(
                'Invalid positive integer.'
            );
        }

        $id = filter_var(
            $value,
            FILTER_VALIDATE_INT,
            [
                'options' => [
                    'min_range' => 1,
                    'max_range' => PHP_INT_MAX,
                ],
            ]
        );

        if ($id === false) {
            throw new InvalidArgumentException(
                'Integer out of range.'
            );
        }

        return $id;
    }

    /*
    |--------------------------------------------------------------------------
    | Private: Error Logging
    |--------------------------------------------------------------------------
    */

    private function logException(
        string $action,
        Throwable $exception
    ): void {
        error_log(
            '[AdminOrderController]'
            . ' action=' . $action
            . ' exception=' . get_class($exception)
            . ' file=' . basename(
                $exception->getFile()
            )
            . ' line=' . $exception->getLine()
        );
    }
}
