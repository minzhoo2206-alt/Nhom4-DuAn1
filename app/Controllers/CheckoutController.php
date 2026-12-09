<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Session;
use App\Models\Order;
use App\Models\Payment;
use App\Services\CheckoutService;
use App\Services\OrderService;
use DomainException;
use InvalidArgumentException;
use Throwable;

final class CheckoutController extends Controller
{
    private const CHECKOUT_URL = '/checkout';

    private const CART_URL = '/cart';

    private const ORDERS_URL = '/orders';

    private ?CheckoutService $checkoutService = null;

    private ?OrderService $orderService = null;

    /*
    |--------------------------------------------------------------------------
    | 01. Display Checkout
    |--------------------------------------------------------------------------
    */

    public function index(): void
    {
        $this->verifyGetRequest();

        $this->requireCustomer();

        try {
            $data = $this->checkoutService()
                ->getCheckoutData();

        } catch (DomainException $exception) {
            Session::flash(
                'error',
                'Không thể tiếp tục thanh toán. '
                . 'Vui lòng kiểm tra giỏ hàng.'
            );

            $this->redirect(
                self::CART_URL,
                303
            );

        } catch (Throwable $exception) {
            $this->logException(
                'index',
                $exception
            );

            $this->abort(
                500,
                'Không thể tải trang thanh toán.'
            );
        }

        if (
            ($data['has_pending_guest_items'] ?? false)
            || !($data['cart']['can_checkout'] ?? false)
        ) {
            Session::flash(
                'error',
                'Giỏ hàng chưa đủ điều kiện đặt hàng. '
                . 'Vui lòng kiểm tra lại.'
            );

            $this->redirect(
                self::CART_URL,
                303
            );
        }

        $this->view('checkout/index', [
            'title' => 'Thanh toán',

            'checkout' => $data,

            'cart' => $data['cart'],

            'addresses' => $data['addresses'],

            'hasAddress' => $data['has_address'],

            'paymentMethods' => $data['payment_methods'],

            'canPlaceOrder' =>
                $data['has_address']
                && $data['cart']['can_checkout'],

            'csrfToken' => Csrf::token(),

            'old' => Session::getFlash('checkout_old')
                ?? [],

            'success' => Session::getFlash('success'),

            'error' => Session::getFlash('error'),

            'warning' => Session::getFlash('warning'),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | 02. Place Order
    |--------------------------------------------------------------------------
    */

    public function placeOrder(): void
    {
        $this->verifyPostRequest();

        $this->requireCustomer();

        // Validate input before creating an order.

        try {
            $addressId = $this->readAddressId();

            $method = $this->readPaymentMethod();

        } catch (InvalidArgumentException $exception) {
            Session::flash(
                'error',
                'Vui lòng chọn địa chỉ giao hàng '
                . 'và phương thức thanh toán hợp lệ.'
            );

            $this->redirect(
                self::CHECKOUT_URL,
                303
            );
        }

        // Execute checkout transaction.

        try {
            $result = $this->checkoutService()
                ->placeOrder(
                    $addressId,
                    $method
                );

        } catch (
            DomainException
            | InvalidArgumentException $exception
        ) {
            Session::flash(
                'checkout_old',
                [
                    'address_id' => $addressId,
                    'payment_method' => $method,
                ]
            );

            Session::flash(
                'error',
                'Không thể đặt hàng. '
                . 'Vui lòng kiểm tra địa chỉ, tồn kho '
                . 'và mã giảm giá.'
            );

            $this->redirect(
                self::CHECKOUT_URL,
                303
            );

        } catch (Throwable $exception) {
            $this->logException(
                'placeOrder',
                $exception
            );

            Session::flash(
                'error',
                'Chưa thể xác nhận kết quả đặt hàng. '
                . 'Vui lòng kiểm tra danh sách đơn hàng '
                . 'trước khi thử lại.'
            );

            $this->redirect(
                self::ORDERS_URL,
                303
            );
        }

        /*
         * CheckoutService has returned after commit.
         *
         * Do not create another order if payment
         * initialization or session cleanup fails.
         */

        $orderId = $result['order_id'] ?? null;

        if (
            ($result['success'] ?? false) !== true
            || !is_int($orderId)
            || $orderId <= 0
        ) {
            error_log(
                '[CheckoutController] '
                . 'Unexpected checkout result.'
            );

            Session::flash(
                'error',
                'Vui lòng kiểm tra danh sách đơn hàng '
                . 'để xác nhận kết quả đặt hàng.'
            );

            $this->redirect(
                self::ORDERS_URL,
                303
            );
        }

        try {
            if ($method === Payment::METHOD_VNPAY) {
                Session::flash(
                    'success',
                    'Đã tạo đơn hàng. '
                    . 'Vui lòng tiếp tục thanh toán VNPay.'
                );

            } else {
                Session::flash(
                    'success',
                    'Đặt hàng thành công. '
                    . 'Bạn sẽ thanh toán khi nhận hàng.'
                );
            }

            if (
                ($result['session_cleanup_pending'] ?? false)
                === true
            ) {
                Session::flash(
                    'warning',
                    'Đơn hàng đã được tạo. '
                    . 'Vui lòng kiểm tra mã giảm giá '
                    . 'trước lần mua hàng tiếp theo.'
                );
            }

        } catch (Throwable $exception) {
            // Order is already committed.

            $this->logException(
                'postCheckoutSession',
                $exception
            );
        }

        $this->redirect(
            self::CHECKOUT_URL
                . '/success/'
                . $orderId,
            303
        );
    }

    /*
    |--------------------------------------------------------------------------
    | 03. Order Success
    |--------------------------------------------------------------------------
    */

    public function success(string $id): void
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
            $detail = $this->orderService()
                ->getCustomerOrder($orderId);

        } catch (DomainException $exception) {
            $this->abort(
                404,
                'Không tìm thấy đơn hàng.'
            );

        } catch (Throwable $exception) {
            $this->logException(
                'success',
                $exception
            );

            $this->abort(
                500,
                'Không thể tải thông tin đơn hàng.'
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

        $this->view('checkout/success', [
            'title' => 'Kết quả đặt hàng',

            'order' => $order,

            'items' => $detail['items'],

            'payment' => $payment,

            'timeline' => $detail['timeline'],

            'statusLabel' => $detail['status_label'],

            'canCancel' => $detail['can_cancel'],

            'canPayOnline' => $canPayOnline,

            'isPaid' => $isPaid,

            'paymentAction' => $canPayOnline
                ? '/payment/vnpay/create'
                : null,

            'csrfToken' => Csrf::token(),

            'success' => Session::getFlash('success'),

            'error' => Session::getFlash('error'),

            'warning' => Session::getFlash('warning'),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Private: Lazy Service Initialization
    |--------------------------------------------------------------------------
    */

    private function checkoutService(): CheckoutService
    {
        if ($this->checkoutService === null) {
            $this->checkoutService =
                new CheckoutService();
        }

        return $this->checkoutService;
    }

    private function orderService(): OrderService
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
                'Vui lòng đăng nhập để đặt hàng.'
            );

            $this->redirect(
                '/login',
                303
            );
        }

        if ((int) $user['role_id'] !== 2) {
            $this->abort(
                403,
                'Chỉ khách hàng mới được đặt hàng.'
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
            $_SERVER['REQUEST_METHOD'] ?? 'GET'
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
    | Private: Input Validation
    |--------------------------------------------------------------------------
    */

    private function readAddressId(): int
    {
        return $this->parsePositiveId(
            $_POST['address_id'] ?? null
        );
    }

    private function readPaymentMethod(): string
    {
        $method = $_POST['payment_method'] ?? null;

        if (
            !is_string($method)
            || !in_array(
                $method,
                [
                    Payment::METHOD_COD,
                    Payment::METHOD_VNPAY,
                ],
                true
            )
        ) {
            throw new InvalidArgumentException(
                'Invalid payment method.'
            );
        }

        return $method;
    }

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
                'Invalid ID.'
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
                'ID out of range.'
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
            '[CheckoutController]'
            . ' action=' . $action
            . ' exception=' . get_class($exception)
            . ' file=' . basename(
                $exception->getFile()
            )
            . ' line=' . $exception->getLine()
        );
    }
}
