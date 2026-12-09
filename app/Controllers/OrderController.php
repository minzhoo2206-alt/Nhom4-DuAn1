<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Session;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Services\OrderService;
use DomainException;
use InvalidArgumentException;
use Throwable;

final class OrderController extends Controller
{
    private const ORDERS_URL = '/orders';

    private const PER_PAGE = 10;

    private const STATUSES = [
        Order::STATUS_PENDING => 'Chờ xác nhận',
        Order::STATUS_CONFIRMED => 'Đã xác nhận',
        Order::STATUS_SHIPPING => 'Đang giao hàng',
        Order::STATUS_COMPLETED => 'Hoàn thành',
        Order::STATUS_CANCELLED => 'Đã hủy',
    ];

    private ?OrderService $orderService = null;

    /*
    |--------------------------------------------------------------------------
    | 01. Customer Order List
    |--------------------------------------------------------------------------
    */

    public function index(): void
    {
        $this->verifyGetRequest();

        $this->requireCustomer();

        try {
            $page = $this->readPage();

            $status = $this->readStatus();

        } catch (InvalidArgumentException) {
            $this->abort(
                400,
                'Bộ lọc đơn hàng không hợp lệ.'
            );
        }

        try {
            $data = $this->service()
                ->getCustomerOrders(
                    $page,
                    self::PER_PAGE,
                    $status
                );

        } catch (DomainException) {
            $this->abort(
                403,
                'Không thể truy cập danh sách đơn hàng.'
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

        $this->view('orders/index', [
            'title' => 'Đơn hàng của tôi',

            'orders' => $data['orders'],

            'pagination' => $data['pagination'],

            'filters' => $data['filters'],

            'statuses' => self::STATUSES,

            'selectedStatus' =>
                $data['filters']['status'],

            'isEmpty' => $data['orders'] === [],

            'csrfToken' => Csrf::token(),

            'success' => Session::getFlash('success'),

            'error' => Session::getFlash('error'),

            'warning' => Session::getFlash('warning'),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | 02. Customer Order Detail
    |--------------------------------------------------------------------------
    */

    public function show(string $id): void
    {
        $this->verifyGetRequest();

        $this->requireCustomer();

        try {
            $orderId = $this->parsePositiveId($id);

        } catch (InvalidArgumentException) {
            $this->abort(
                404,
                'Không tìm thấy đơn hàng.'
            );
        }

        try {
            $detail = $this->service()
                ->getCustomerOrder($orderId);

        } catch (DomainException) {
            $this->abort(
                404,
                'Không tìm thấy đơn hàng.'
            );

        } catch (Throwable $exception) {
            $this->logException(
                'show',
                $exception
            );

            $this->abort(
                500,
                'Không thể tải chi tiết đơn hàng.'
            );
        }

        $order = $detail['order'];

        $payment = $detail['payment'];

        $canPayOnline = $this->canPayOnline(
            $order,
            $payment
        );

        $isPaid = $payment !== null
            && $payment['status']
                === Payment::STATUS_PAID;

        $this->view('orders/show', [
            'title' => 'Chi tiết đơn hàng #' . $orderId,

            'order' => $order,

            'items' => $detail['items'],

            'payment' => $payment,

            'timeline' => $detail['timeline'],

            'statusLabel' => $detail['status_label'],

            'allowedTransitions' =>
                $detail['allowed_transitions'],

            'canCancel' => $detail['can_cancel'],

            'canPayOnline' => $canPayOnline,

            'isPaid' => $isPaid,

            'cancelAction' => $detail['can_cancel']
                ? self::ORDERS_URL
                    . '/'
                    . $orderId
                    . '/cancel'
                : null,

            'paymentAction' => $canPayOnline
                ? '/payment/vnpay/create'
                : null,

            'ordersUrl' => self::ORDERS_URL,

            'csrfToken' => Csrf::token(),

            'success' => Session::getFlash('success'),

            'error' => Session::getFlash('error'),

            'warning' => Session::getFlash('warning'),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | 03. Cancel Customer Order
    |--------------------------------------------------------------------------
    */

    public function cancel(string $id): void
    {
        $this->verifyPostRequest();

        $this->requireCustomer();

        try {
            $orderId = $this->parsePositiveId($id);

        } catch (InvalidArgumentException) {
            $this->abort(
                404,
                'Không tìm thấy đơn hàng.'
            );
        }

        // Check ownership before attempting cancellation.

        try {
            $this->service()
                ->getCustomerOrder($orderId);

        } catch (DomainException) {
            $this->abort(
                404,
                'Không tìm thấy đơn hàng.'
            );

        } catch (Throwable $exception) {
            $this->logException(
                'cancelOwnership',
                $exception
            );

            $this->abort(
                500,
                'Không thể kiểm tra đơn hàng.'
            );
        }

        $orderUrl = self::ORDERS_URL
            . '/'
            . $orderId;

        // OrderService rechecks ownership and status
        // inside its own database transaction.

        try {
            $result = $this->service()
                ->cancelCustomerOrder($orderId);

        } catch (
            DomainException
            | InvalidArgumentException
        ) {
            Session::flash(
                'error',
                'Đơn hàng hiện không đủ điều kiện hủy. '
                . 'Vui lòng kiểm tra trạng thái đơn hàng.'
            );

            $this->redirect(
                $orderUrl,
                303
            );

        } catch (Throwable $exception) {
            $this->logException(
                'cancel',
                $exception
            );

            Session::flash(
                'error',
                'Chưa thể xác nhận kết quả hủy đơn. '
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
         *
         * Never restore stock or cancel payment again
         * from this controller.
         */

        try {
            if (
                ($result['success'] ?? false) !== true
                || ($result['order_id'] ?? null)
                    !== $orderId
                || ($result['status'] ?? null)
                    !== Order::STATUS_CANCELLED
            ) {
                error_log(
                    '[OrderController] '
                    . 'Unexpected cancellation result.'
                );

                Session::flash(
                    'warning',
                    'Vui lòng kiểm tra lại '
                    . 'trạng thái đơn hàng.'
                );

            } elseif (
                ($result['changed'] ?? null) === true
            ) {
                Session::flash(
                    'success',
                    'Hủy đơn hàng thành công.'
                );

            } elseif (
                ($result['changed'] ?? null) === false
            ) {
                Session::flash(
                    'success',
                    'Đơn hàng này đã được hủy trước đó.'
                );

            } else {
                Session::flash(
                    'warning',
                    'Vui lòng kiểm tra lại '
                    . 'trạng thái đơn hàng.'
                );
            }

        } catch (Throwable $exception) {
            // The transaction has already completed.

            $this->logException(
                'postCancelSession',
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
    | Private: Lazy Service Initialization
    |--------------------------------------------------------------------------
    */

    private function service(): OrderService
    {
        if ($this->orderService === null) {
            $this->orderService =
                new OrderService();
        }

        return $this->orderService;
    }

    /*
    |--------------------------------------------------------------------------
    | Private: Authorization
    |--------------------------------------------------------------------------
    */

    private function requireCustomer(): void
    {
        $user = Auth::user();

        if ($user === null) {
            Session::flash(
                'error',
                'Vui lòng đăng nhập để xem đơn hàng.'
            );

            $this->redirect(
                '/login',
                303
            );
        }

        if (
            (int) $user['role_id']
            !== User::ROLE_CUSTOMER
        ) {
            $this->abort(
                403,
                'Bạn không có quyền truy cập trang này.'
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
    | Private: Online Payment Eligibility
    |--------------------------------------------------------------------------
    */

    private function canPayOnline(
        array $order,
        ?array $payment
    ): bool {
        return $payment !== null
            && $order['status']
                === Order::STATUS_PENDING
            && $payment['method']
                === Payment::METHOD_VNPAY
            && $payment['status']
                === Payment::STATUS_PENDING
            && (int) $order['total'] > 0;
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
            '[OrderController]'
            . ' action=' . $action
            . ' exception=' . get_class($exception)
            . ' file=' . basename(
                $exception->getFile()
            )
            . ' line=' . $exception->getLine()
        );
    }
}
