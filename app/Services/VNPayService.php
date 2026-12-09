<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Database;
use App\Models\Order;
use App\Models\Payment;
use DateTimeImmutable;
use DateTimeZone;
use DomainException;
use InvalidArgumentException;
use PDO;
use RuntimeException;
use Throwable;

final class VNPayService
{
    private const VERSION = '2.1.0';

    private const CURRENCY = 'VND';

    private const LOCALE = 'vn';

    private const TIMEZONE = 'Asia/Ho_Chi_Minh';

    private const EXPIRE_MINUTES = 15;

    private const SANDBOX_URL =
        'https://sandbox.vnpayment.vn/paymentv2/vpcpay.html';

    private PDO $pdo;

    private Order $orderModel;

    private Payment $paymentModel;

    private string $tmnCode;

    private string $hashSecret;

    private string $paymentUrl;

    private string $returnUrl;

    /*
    |--------------------------------------------------------------------------
    | Constructor
    |--------------------------------------------------------------------------
    */

    public function __construct(?PDO $pdo = null)
    {
        $this->tmnCode = trim(
            (string) ($_ENV['VNPAY_TMN_CODE'] ?? '')
        );

        $this->hashSecret = (string) (
            $_ENV['VNPAY_HASH_SECRET'] ?? ''
        );

        $this->paymentUrl = trim(
            (string) ($_ENV['VNPAY_URL'] ?? '')
        );

        $this->returnUrl = trim(
            (string) ($_ENV['VNPAY_RETURN_URL'] ?? '')
        );

        $this->validateConfiguration();

        $this->pdo = $pdo ?? Database::getConnection();

        $this->orderModel = new Order($this->pdo);

        $this->paymentModel = new Payment($this->pdo);
    }

    /*
    |--------------------------------------------------------------------------
    | Create Payment URL
    |--------------------------------------------------------------------------
    */

    public function createPaymentUrl(
        int $orderId,
        string $ipAddress
    ): string {
        if ($orderId <= 0) {
            throw new InvalidArgumentException(
                'ID đơn hàng không hợp lệ.'
            );
        }

        if (!filter_var(
            $ipAddress,
            FILTER_VALIDATE_IP
        )) {
            throw new InvalidArgumentException(
                'Địa chỉ IP không hợp lệ.'
            );
        }

        $userId = $this->requireCustomerId();

        $payment = $this->paymentModel
            ->findByOrderIdAndUserId(
                $orderId,
                $userId
            );

        if ($payment === null) {
            throw new DomainException(
                'Không tìm thấy thông tin thanh toán.'
            );
        }

        if (
            $payment['method']
            !== Payment::METHOD_VNPAY
        ) {
            throw new DomainException(
                'Đơn hàng không sử dụng VNPay.'
            );
        }

        if (
            $payment['order_status']
            !== Order::STATUS_PENDING
        ) {
            throw new DomainException(
                'Trạng thái đơn hàng không hợp lệ.'
            );
        }

        if (
            $payment['status']
            !== Payment::STATUS_PENDING
        ) {
            throw new DomainException(
                'Thanh toán không còn ở trạng thái chờ.'
            );
        }

        $timezone = new DateTimeZone(
            self::TIMEZONE
        );

        $now = new DateTimeImmutable(
            'now',
            $timezone
        );

        $createdAt = new DateTimeImmutable(
            $payment['created_at'],
            $timezone
        );

        $expireAt = $createdAt->modify(
            '+' . self::EXPIRE_MINUTES . ' minutes'
        );

        if ($now >= $expireAt) {
            throw new DomainException(
                'Đơn hàng đã hết thời gian thanh toán.'
            );
        }

        $amount = Payment::toVnpayAmount(
            $payment['amount']
        );

        // VNPay Amount: toi da 12 chu so.

        if (strlen((string) $amount) > 12) {
            throw new DomainException(
                'Số tiền vượt giới hạn thanh toán VNPay.'
            );
        }

        $params = [
            'vnp_Version' => self::VERSION,

            'vnp_Command' => 'pay',

            'vnp_TmnCode' => $this->tmnCode,

            'vnp_Amount' => (string) $amount,

            'vnp_CurrCode' => self::CURRENCY,

            'vnp_TxnRef' => (string) $orderId,

            'vnp_OrderInfo' =>
                'Thanh toan don hang ' . $orderId,

            'vnp_OrderType' => 'other',

            'vnp_Locale' => self::LOCALE,

            'vnp_ReturnUrl' => $this->returnUrl,

            'vnp_IpAddr' => $ipAddress,

            'vnp_CreateDate' =>
                $now->format('YmdHis'),

            'vnp_ExpireDate' =>
                $expireAt->format('YmdHis'),
        ];

        $query = $this->buildQuery($params);

        $signature = $this->generateSignature(
            $params
        );

        return $this->paymentUrl
            . '?'
            . $query
            . '&vnp_SecureHash='
            . $signature;
    }

    /*
    |--------------------------------------------------------------------------
    | Signature
    |--------------------------------------------------------------------------
    */

    public function generateSignature(
        array $params
    ): string {
        $params = $this->normalizeParams(
            $params
        );

        unset(
            $params['vnp_SecureHash'],
            $params['vnp_SecureHashType']
        );

        return hash_hmac(
            'sha512',
            $this->buildQuery($params),
            $this->hashSecret
        );
    }

    public function verifySignature(
        array $params
    ): bool {
        try {
            $params = $this->normalizeParams(
                $params
            );

            $received = $params['vnp_SecureHash']
                ?? '';

            if (!preg_match(
                '/\A[a-fA-F0-9]{128}\z/',
                $received
            )) {
                return false;
            }

            $expected = $this->generateSignature(
                $params
            );

            return hash_equals(
                $expected,
                strtolower($received)
            );

        } catch (InvalidArgumentException) {
            return false;
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Return URL
    |--------------------------------------------------------------------------
    */

    public function handleReturn(
        array $params
    ): array {
        $callback = $this->validateCallback(
            $params
        );

        $userId = $this->requireCustomerId();

        $payment = $this->paymentModel
            ->findByOrderIdAndUserId(
                $callback['order_id'],
                $userId
            );

        if (
            $payment === null
            || $payment['method']
                !== Payment::METHOD_VNPAY
        ) {
            throw new DomainException(
                'Không tìm thấy giao dịch.'
            );
        }

        if (!Payment::matchesVnpayAmount(
            $payment['amount'],
            $callback['amount']
        )) {
            throw new DomainException(
                'Số tiền giao dịch không hợp lệ.'
            );
        }

        $isPaid =
            $payment['status']
                === Payment::STATUS_PAID
            && $callback['gateway_success']
            && $payment['provider_ref']
                === $callback['provider_ref'];

        $requiresReview =
            $callback['gateway_success']
            && (
                in_array(
                    $payment['status'],
                    [
                        Payment::STATUS_CANCELLED,
                        Payment::STATUS_FAILED,
                    ],
                    true
                )
                || (
                    $payment['status']
                        === Payment::STATUS_PAID
                    && !$isPaid
                )
                || $payment['order_status']
                    === Order::STATUS_CANCELLED
            );

        // Return URL chi doc du lieu.
        // Tuyet doi khong goi markPaid().

        return [
            'signature_valid' => true,

            'order_id' => $callback['order_id'],

            'amount' => $payment['amount'],

            'order_status' =>
                $payment['order_status'],

            'payment_status' =>
                $payment['status'],

            'response_code' =>
                $callback['response_code'],

            'transaction_status' =>
                $callback['transaction_status'],

            'gateway_success' =>
                $callback['gateway_success'],

            'is_paid' => $isPaid,

            'awaiting_ipn' =>
                $callback['gateway_success']
                && $payment['status']
                    === Payment::STATUS_PENDING
                && !$requiresReview,

            'requires_review' => $requiresReview,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | IPN - Instant Payment Notification
    |--------------------------------------------------------------------------
    */

    public function handleIpn(
        array $params
    ): array {
        if (!$this->verifySignature($params)) {
            return $this->ipnResponse(
                '97',
                'Invalid Signature'
            );
        }

        try {
            $callback = $this->validateCallback(
                $params
            );

        } catch (
            InvalidArgumentException
            | DomainException
        ) {
            return $this->ipnResponse(
                '99',
                'Invalid Request'
            );
        }

        if ($this->pdo->inTransaction()) {
            return $this->ipnResponse(
                '99',
                'Transaction Error'
            );
        }

        try {
            return $this->runAtomic(
                function () use ($callback): array {
                    $orderId = $callback['order_id'];

                    // 1. Lock Order.

                    $order = $this->orderModel
                        ->lockForUpdate($orderId);

                    if ($order === null) {
                        return $this->ipnResponse(
                            '01',
                            'Order not found'
                        );
                    }

                    // 2. Lock Payment.

                    $payment = $this->paymentModel
                        ->lockByOrderIdForUpdate(
                            $orderId
                        );

                    if (
                        $payment === null
                        || $payment['method']
                            !== Payment::METHOD_VNPAY
                    ) {
                        return $this->ipnResponse(
                            '01',
                            'Order not found'
                        );
                    }

                    // 3. Verify amount.

                    if (!Payment::matchesVnpayAmount(
                        $order['total'],
                        $callback['amount']
                    )) {
                        return $this->ipnResponse(
                            '04',
                            'Invalid Amount'
                        );
                    }

                    // 4. Handle duplicate notification.

                    if (
                        $payment['status']
                        === Payment::STATUS_PAID
                    ) {
                        if (
                            $callback['gateway_success']
                            && $payment['provider_ref']
                                === $callback['provider_ref']
                            && $order['status']
                                !== Order::STATUS_CANCELLED
                        ) {
                            return $this->ipnResponse(
                                '02',
                                'Order already confirmed'
                            );
                        }

                        $this->logReview(
                            $orderId,
                            'conflicting_paid_notification'
                        );

                        return $this->ipnResponse(
                            '99',
                            'Payment Conflict'
                        );
                    }

                    if (
                        $payment['status']
                            === Payment::STATUS_FAILED
                        && !$callback['gateway_success']
                    ) {
                        return $this->ipnResponse(
                            '02',
                            'Order already confirmed'
                        );
                    }

                    // 5. Reject late/conflicting payment.

                    if (
                        $order['status']
                            !== Order::STATUS_PENDING
                        || $payment['status']
                            !== Payment::STATUS_PENDING
                    ) {
                        if ($callback['gateway_success']) {
                            $this->logReview(
                                $orderId,
                                'late_successful_payment'
                            );
                        }

                        return $this->ipnResponse(
                            '99',
                            'Payment State Conflict'
                        );
                    }

                    // 6. Persist verified payment.

                    if ($callback['gateway_success']) {
                        $changed = $this->paymentModel
                            ->markPaid(
                                $orderId,
                                $order['total'],
                                $callback['provider_ref']
                            );

                    } else {
                        $changed = $this->paymentModel
                            ->markFailed($orderId);
                    }

                    if (!$changed) {
                        throw new RuntimeException(
                            'Payment update failed.'
                        );
                    }

                    // 7. Return acknowledgement.
                    // Transaction commits before response.

                    return $this->ipnResponse(
                        '00',
                        'Confirm Success'
                    );
                }
            );

        } catch (Throwable $exception) {
            error_log(
                '[VNPayService] IPN processing failed: '
                . get_class($exception)
            );

            return $this->ipnResponse(
                '99',
                'Unknown Error'
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Callback Validation
    |--------------------------------------------------------------------------
    */

    private function validateCallback(
        array $params
    ): array {
        $params = $this->normalizeParams(
            $params
        );

        if (!$this->verifySignature($params)) {
            throw new DomainException(
                'Chữ ký VNPay không hợp lệ.'
            );
        }

        $required = [
            'vnp_TmnCode',
            'vnp_TxnRef',
            'vnp_Amount',
            'vnp_ResponseCode',
            'vnp_TransactionStatus',
            'vnp_TransactionNo',
        ];

        foreach ($required as $field) {
            if (
                !isset($params[$field])
                || $params[$field] === ''
            ) {
                throw new InvalidArgumentException(
                    'Missing callback field: ' . $field
                );
            }
        }

        if (!hash_equals(
            $this->tmnCode,
            $params['vnp_TmnCode']
        )) {
            throw new DomainException(
                'Mã website VNPay không hợp lệ.'
            );
        }

        $reference = $params['vnp_TxnRef'];

        if (!preg_match(
            '/\A[1-9][0-9]{0,18}\z/',
            $reference
        )) {
            throw new InvalidArgumentException(
                'Mã đơn hàng không hợp lệ.'
            );
        }

        $orderId = filter_var(
            $reference,
            FILTER_VALIDATE_INT,
            [
                'options' => [
                    'min_range' => 1,
                ],
            ]
        );

        if ($orderId === false) {
            throw new InvalidArgumentException(
                'ID đơn hàng vượt giới hạn.'
            );
        }

        $amount = $params['vnp_Amount'];

        if (
            !preg_match(
                '/\A[0-9]{1,12}\z/',
                $amount
            )
            || ltrim($amount, '0') === ''
        ) {
            throw new InvalidArgumentException(
                'Số tiền VNPay không hợp lệ.'
            );
        }

        $responseCode =
            $params['vnp_ResponseCode'];

        $transactionStatus =
            $params['vnp_TransactionStatus'];

        if (
            !preg_match(
                '/\A[0-9]{2}\z/',
                $responseCode
            )
            || !preg_match(
                '/\A[0-9]{2}\z/',
                $transactionStatus
            )
        ) {
            throw new InvalidArgumentException(
                'Mã trạng thái giao dịch không hợp lệ.'
            );
        }

        $gatewaySuccess =
            $responseCode === '00'
            && $transactionStatus === '00';

        // Do not treat inconsistent success codes
        // or non-final transaction states as failure.

        if (
            ($responseCode === '00')
                !== ($transactionStatus === '00')
            || (
                !$gatewaySuccess
                && $transactionStatus !== '02'
            )
        ) {
            throw new DomainException(
                'Trạng thái giao dịch cần đối soát.'
            );
        }

        $providerRef =
            $params['vnp_TransactionNo'];

        if (
            !preg_match(
                '/\A[0-9]{1,15}\z/',
                $providerRef
            )
            || (
                $gatewaySuccess
                && ltrim($providerRef, '0') === ''
            )
        ) {
            throw new InvalidArgumentException(
                'Mã giao dịch VNPay không hợp lệ.'
            );
        }

        return [
            'order_id' => $orderId,

            'amount' => $amount,

            'response_code' => $responseCode,

            'transaction_status' =>
                $transactionStatus,

            'provider_ref' => $providerRef,

            'gateway_success' => $gatewaySuccess,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Normalize Parameters
    |--------------------------------------------------------------------------
    */

    private function normalizeParams(
        array $params
    ): array {
        if (count($params) > 64) {
            throw new InvalidArgumentException(
                'Too many callback parameters.'
            );
        }

        $result = [];

        foreach ($params as $key => $value) {
            if (
                !is_string($key)
                || !str_starts_with($key, 'vnp_')
            ) {
                continue;
            }

            if (
                !preg_match(
                    '/\Avnp_[A-Za-z0-9_]{1,60}\z/',
                    $key
                )
                || !is_string($value)
                || strlen($value) > 2048
                || preg_match(
                    '/[\x00-\x1F\x7F]/',
                    $value
                )
            ) {
                throw new InvalidArgumentException(
                    'Invalid VNPay parameter.'
                );
            }

            $result[$key] = $value;
        }

        return $result;
    }

    private function buildQuery(
        array $params
    ): string {
        ksort($params, SORT_STRING);

        return http_build_query(
            $params,
            '',
            '&',
            PHP_QUERY_RFC1738
        );
    }

    /*
    |--------------------------------------------------------------------------
    | IPN Response
    |--------------------------------------------------------------------------
    */

    private function ipnResponse(
        string $code,
        string $message
    ): array {
        return [
            'RspCode' => $code,
            'Message' => $message,
        ];
    }

    private function logReview(
        int $orderId,
        string $reason
    ): void {
        error_log(
            '[VNPayService] Reconciliation required'
            . ' order_id=' . $orderId
            . ' reason=' . $reason
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Transaction
    |--------------------------------------------------------------------------
    */

    private function runAtomic(
        callable $callback
    ): array {
        if ($this->pdo->inTransaction()) {
            throw new RuntimeException(
                'VNPayService requires its own transaction.'
            );
        }

        if (!$this->pdo->beginTransaction()) {
            throw new RuntimeException(
                'Cannot start payment transaction.'
            );
        }

        try {
            $result = $callback();

            if (!$this->pdo->commit()) {
                throw new RuntimeException(
                    'Cannot commit payment transaction.'
                );
            }

            return $result;

        } catch (Throwable $exception) {
            try {
                if ($this->pdo->inTransaction()) {
                    if (!$this->pdo->rollBack()) {
                        throw new RuntimeException(
                            'Payment rollback failed.'
                        );
                    }
                }

            } catch (Throwable) {
                error_log(
                    '[VNPayService] Rollback failed.'
                );

                throw new RuntimeException(
                    'Payment transaction rollback failed.',
                    0,
                    $exception
                );
            }

            throw $exception;
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Authorization
    |--------------------------------------------------------------------------
    */

    private function requireCustomerId(): int
    {
        if (!Auth::isCustomer()) {
            throw new DomainException(
                'Vui lòng đăng nhập tài khoản khách hàng.'
            );
        }

        $userId = Auth::id();

        if ($userId === null || $userId <= 0) {
            throw new DomainException(
                'Phiên đăng nhập không hợp lệ.'
            );
        }

        return $userId;
    }

    /*
    |--------------------------------------------------------------------------
    | Configuration
    |--------------------------------------------------------------------------
    */

    private function validateConfiguration(): void
    {
        if (!preg_match(
            '/\A[A-Za-z0-9]{8}\z/',
            $this->tmnCode
        )) {
            throw new RuntimeException(
                'Invalid VNPAY_TMN_CODE.'
            );
        }

        if (
            strlen($this->hashSecret) < 16
            || strlen($this->hashSecret) > 256
            || preg_match(
                '/[\x00-\x20\x7F]/',
                $this->hashSecret
            )
        ) {
            throw new RuntimeException(
                'Invalid VNPAY_HASH_SECRET.'
            );
        }

        // Sandbox only during development.

        if (
            $this->paymentUrl
            !== self::SANDBOX_URL
        ) {
            throw new RuntimeException(
                'Only VNPay Sandbox is supported.'
            );
        }

        if (!filter_var(
            $this->returnUrl,
            FILTER_VALIDATE_URL
        )) {
            throw new RuntimeException(
                'Invalid VNPAY_RETURN_URL.'
            );
        }

        $parts = parse_url($this->returnUrl);

        if (
            !is_array($parts)
            || !isset(
                $parts['scheme'],
                $parts['host']
            )
            || isset($parts['user'])
            || isset($parts['pass'])
            || isset($parts['fragment'])
            || isset($parts['query'])
        ) {
            throw new RuntimeException(
                'Invalid VNPay return URL format.'
            );
        }

        $scheme = strtolower($parts['scheme']);

        $host = strtolower($parts['host']);

        $isLocal = in_array(
            $host,
            [
                'localhost',
                '127.0.0.1',
                '[::1]',
            ],
            true
        );

        if (
            $scheme !== 'https'
            && !(
                $scheme === 'http'
                && $isLocal
                && ($_ENV['APP_ENV'] ?? '') === 'local'
            )
        ) {
            throw new RuntimeException(
                'VNPay Return URL requires HTTPS.'
            );
        }
    }
}
