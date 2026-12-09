<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Session;
use App\Services\VNPayService;
use DomainException;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

final class PaymentController extends Controller
{
    private const SANDBOX_URL =
        'https://sandbox.vnpayment.vn/paymentv2/vpcpay.html';

    private const ORDERS_URL = '/orders';

    private const MAX_QUERY_LENGTH = 16384;

    private const MAX_CALLBACK_PARAMS = 64;

    private const MAX_PARAM_LENGTH = 2048;

    private ?VNPayService $vnpayService = null;

    /*
    |--------------------------------------------------------------------------
    | 01. Create VNPay Payment URL
    |--------------------------------------------------------------------------
    */

    public function create(): void
    {
        $this->verifyPostRequest();

        $this->requireCustomer();

        try {
            $orderId = $this->readOrderId();

        } catch (InvalidArgumentException) {
            Session::flash(
                'error',
                'Thông tin đơn hàng không hợp lệ.'
            );

            $this->redirect(
                self::ORDERS_URL,
                303
            );
        }

        try {
            $ipAddress = $this->readClientIp();

            $paymentUrl = $this->service()
                ->createPaymentUrl(
                    $orderId,
                    $ipAddress
                );

            $this->redirectToVNPay(
                $paymentUrl
            );

        } catch (
            DomainException
            | InvalidArgumentException $exception
        ) {
            Session::flash(
                'error',
                'Đơn hàng không đủ điều kiện thanh toán '
                . 'hoặc đã hết thời hạn thanh toán.'
            );

        } catch (Throwable $exception) {
            $this->logException(
                'create',
                $exception
            );

            Session::flash(
                'error',
                'Không thể khởi tạo thanh toán VNPay. '
                . 'Vui lòng kiểm tra lại đơn hàng.'
            );
        }

        // Do not create another order.

        $this->redirect(
            '/checkout/success/' . $orderId,
            303
        );
    }

    /*
    |--------------------------------------------------------------------------
    | 02. VNPay Return URL
    |--------------------------------------------------------------------------
    */

    public function vnpayReturn(): void
    {
        $this->verifyGetRequest();

        $this->requireCustomer();

        try {
            $params = $this->readCallbackParams();

            $result = $this->service()
                ->handleReturn($params);

        } catch (
            InvalidArgumentException
            | DomainException $exception
        ) {
            $this->abort(
                400,
                'Không thể xác minh kết quả giao dịch.'
            );

        } catch (Throwable $exception) {
            $this->logException(
                'vnpayReturn',
                $exception
            );

            $this->abort(
                500,
                'Không thể tải kết quả thanh toán.'
            );
        }

        $displayStatus = $this->resolveReturnStatus(
            $result
        );

        $message = $this->getReturnMessage(
            $displayStatus
        );

        header('Cache-Control: no-store, private');

        header('Referrer-Policy: no-referrer');

        $this->view('payment/result', [
            'title' => 'Kết quả thanh toán VNPay',

            'result' => $result,

            'orderId' => $result['order_id'],

            'amount' => $result['amount'],

            'orderStatus' =>
                $result['order_status'],

            'paymentStatus' =>
                $result['payment_status'],

            'displayStatus' => $displayStatus,

            'message' => $message,

            'isPaid' =>
                $displayStatus === 'paid',

            'awaitingIpn' =>
                $displayStatus === 'pending',

            'requiresReview' =>
                $displayStatus === 'review',

            'orderUrl' =>
                '/checkout/success/'
                . $result['order_id'],

            'ordersUrl' => self::ORDERS_URL,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | 03. VNPay IPN
    |--------------------------------------------------------------------------
    */

    public function vnpayIpn(): void
    {
        $method = strtoupper(
            $_SERVER['REQUEST_METHOD'] ?? ''
        );

        if ($method !== 'GET') {
            header('Allow: GET');

            $this->json(
                [
                    'RspCode' => '99',
                    'Message' => 'Method Not Allowed',
                ],
                405
            );
        }

        /*
         * IPN does not depend on the customer session.
         * Release the session lock before database work.
         */

        if (
            session_status()
            === PHP_SESSION_ACTIVE
        ) {
            session_write_close();
        }

        try {
            $params = $this->readCallbackParams();

        } catch (InvalidArgumentException) {
            $this->json([
                'RspCode' => '99',
                'Message' => 'Invalid Request',
            ]);
        }

        try {
            $response = $this->service()
                ->handleIpn($params);

        } catch (Throwable $exception) {
            $this->logException(
                'vnpayIpn',
                $exception
            );

            $response = [
                'RspCode' => '99',
                'Message' => 'Unknown Error',
            ];
        }

        header('Cache-Control: no-store');

        $this->json($response);
    }

    /*
    |--------------------------------------------------------------------------
    | Private: Lazy Service Initialization
    |--------------------------------------------------------------------------
    */

    private function service(): VNPayService
    {
        if ($this->vnpayService === null) {
            $this->vnpayService =
                new VNPayService();
        }

        return $this->vnpayService;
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
                'Vui lòng đăng nhập để xem '
                . 'thông tin thanh toán.'
            );

            $this->redirect(
                '/login',
                303
            );
        }

        if ((int) $user['role_id'] !== 2) {
            $this->abort(
                403,
                'Chỉ khách hàng mới được thanh toán.'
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
    | Private: Order ID Validation
    |--------------------------------------------------------------------------
    */

    private function readOrderId(): int
    {
        $value = $_POST['order_id'] ?? null;

        if (
            !is_string($value)
            || strlen($value) > 19
            || !preg_match(
                '/\A[1-9][0-9]*\z/',
                $value
            )
        ) {
            throw new InvalidArgumentException(
                'Invalid order ID.'
            );
        }

        $orderId = filter_var(
            $value,
            FILTER_VALIDATE_INT,
            [
                'options' => [
                    'min_range' => 1,
                    'max_range' => PHP_INT_MAX,
                ],
            ]
        );

        if ($orderId === false) {
            throw new InvalidArgumentException(
                'Order ID out of range.'
            );
        }

        return $orderId;
    }

    /*
    |--------------------------------------------------------------------------
    | Private: Client IP
    |--------------------------------------------------------------------------
    */

    private function readClientIp(): string
    {
        $ipAddress =
            $_SERVER['REMOTE_ADDR'] ?? null;

        if (
            !is_string($ipAddress)
            || filter_var(
                $ipAddress,
                FILTER_VALIDATE_IP
            ) === false
        ) {
            throw new InvalidArgumentException(
                'Invalid client IP address.'
            );
        }

        return $ipAddress;
    }

    /*
    |--------------------------------------------------------------------------
    | Private: Raw Callback Query Parser
    |--------------------------------------------------------------------------
    */

    private function readCallbackParams(): array
    {
        $queryString =
            $_SERVER['QUERY_STRING'] ?? null;

        if (!is_string($queryString)) {
            throw new InvalidArgumentException(
                'Missing callback query.'
            );
        }

        return $this->parseCallbackQuery(
            $queryString
        );
    }

    private function parseCallbackQuery(
        string $queryString
    ): array {
        if (
            $queryString === ''
            || strlen($queryString)
                > self::MAX_QUERY_LENGTH
            || preg_match(
                '/[\x00-\x20\x7F]/',
                $queryString
            )
        ) {
            throw new InvalidArgumentException(
                'Invalid callback query.'
            );
        }

        $pairs = explode('&', $queryString);

        if (
            count($pairs)
            > self::MAX_CALLBACK_PARAMS
        ) {
            throw new InvalidArgumentException(
                'Too many callback parameters.'
            );
        }

        $params = [];

        foreach ($pairs as $pair) {
            if (
                $pair === ''
                || !str_contains($pair, '=')
                || preg_match(
                    '/%(?![a-fA-F0-9]{2})/',
                    $pair
                )
            ) {
                throw new InvalidArgumentException(
                    'Malformed callback parameter.'
                );
            }

            [$rawKey, $rawValue] = explode(
                '=',
                $pair,
                2
            );

            $key = urldecode($rawKey);

            $value = urldecode($rawValue);

            if (!preg_match(
                '/\Avnp_[A-Za-z0-9_]{1,60}\z/',
                $key
            )) {
                throw new InvalidArgumentException(
                    'Invalid callback parameter name.'
                );
            }

            if (array_key_exists($key, $params)) {
                throw new InvalidArgumentException(
                    'Duplicate callback parameter.'
                );
            }

            if (
                strlen($value)
                    > self::MAX_PARAM_LENGTH
                || preg_match(
                    '/[\x00-\x1F\x7F]/',
                    $value
                )
            ) {
                throw new InvalidArgumentException(
                    'Invalid callback parameter value.'
                );
            }

            $params[$key] = $value;
        }

        return $params;
    }

    /*
    |--------------------------------------------------------------------------
    | Private: Safe External Redirect
    |--------------------------------------------------------------------------
    */

    private function validatePaymentUrl(
        string $url
    ): void {
        if (
            strlen($url) > self::MAX_QUERY_LENGTH
            || !str_starts_with(
                $url,
                self::SANDBOX_URL . '?'
            )
            || filter_var(
                $url,
                FILTER_VALIDATE_URL
            ) === false
            || str_contains($url, '\\')
            || preg_match(
                '/[\x00-\x20\x7F]/',
                $url
            )
        ) {
            throw new RuntimeException(
                'Invalid VNPay payment URL.'
            );
        }

        $parts = parse_url($url);

        if (
            !is_array($parts)
            || ($parts['scheme'] ?? '') !== 'https'
            || ($parts['host'] ?? '')
                !== 'sandbox.vnpayment.vn'
            || ($parts['path'] ?? '')
                !== '/paymentv2/vpcpay.html'
            || isset($parts['user'])
            || isset($parts['pass'])
            || isset($parts['port'])
            || isset($parts['fragment'])
            || empty($parts['query'])
        ) {
            throw new RuntimeException(
                'VNPay redirect destination rejected.'
            );
        }
    }

    private function redirectToVNPay(
        string $url
    ): never {
        $this->validatePaymentUrl($url);

        header('Cache-Control: no-store, private');

        header('Referrer-Policy: no-referrer');

        header(
            'Location: ' . $url,
            true,
            303
        );

        exit;
    }

    /*
    |--------------------------------------------------------------------------
    | Private: Return Display Status
    |--------------------------------------------------------------------------
    */

    private function resolveReturnStatus(
        array $result
    ): string {
        if (
            ($result['signature_valid'] ?? false)
            !== true
        ) {
            return 'unknown';
        }

        // Reconciliation takes priority over success.

        if (
            ($result['requires_review'] ?? false)
            === true
        ) {
            return 'review';
        }

        if (
            ($result['is_paid'] ?? false)
            === true
        ) {
            return 'paid';
        }

        if (
            ($result['awaiting_ipn'] ?? false)
            === true
        ) {
            return 'pending';
        }

        if (
            ($result['gateway_success'] ?? null)
            === false
        ) {
            return 'failed';
        }

        return 'unknown';
    }

    /*
    |--------------------------------------------------------------------------
    | Private: Safe Display Messages
    |--------------------------------------------------------------------------
    */

    private function getReturnMessage(
        string $status
    ): string {
        return match ($status) {
            'paid' =>
                'Thanh toán thành công. '
                . 'Đơn hàng đã được ghi nhận thanh toán.',

            'pending' =>
                'VNPay đã báo giao dịch thành công. '
                . 'Hệ thống đang chờ xác nhận thanh toán. '
                . 'Vui lòng không thanh toán lại.',

            'review' =>
                'Giao dịch cần được đối soát. '
                . 'Vui lòng không thanh toán lại '
                . 'và liên hệ bộ phận hỗ trợ.',

            'failed' =>
                'Giao dịch này không thành công. '
                . 'Vui lòng kiểm tra trạng thái đơn hàng '
                . 'trước khi thực hiện thao tác tiếp theo.',

            default =>
                'Chưa thể xác nhận kết quả thanh toán. '
                . 'Vui lòng kiểm tra đơn hàng.',
        };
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
            '[PaymentController]'
            . ' action=' . $action
            . ' exception=' . get_class($exception)
            . ' file=' . basename(
                $exception->getFile()
            )
            . ' line=' . $exception->getLine()
        );
    }
}
