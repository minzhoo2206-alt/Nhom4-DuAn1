<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Database;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\OrderStatusHistory;
use App\Models\InventoryTransaction;
use DomainException;
use InvalidArgumentException;
use PDO;
use RuntimeException;
use Throwable;

final class OrderService
{
    private PDO $pdo;

    private Order $orderModel;

    private OrderItem $orderItemModel;

    private Payment $paymentModel;

    private OrderStatusHistory $historyModel;

    private InventoryTransaction $inventoryModel;

    /*
    |--------------------------------------------------------------------------
    | Constructor
    |--------------------------------------------------------------------------
    */

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::getConnection();

        $this->orderModel = new Order($this->pdo);

        $this->orderItemModel = new OrderItem($this->pdo);

        $this->paymentModel = new Payment($this->pdo);

        $this->historyModel = new OrderStatusHistory(
            $this->pdo
        );

        $this->inventoryModel = new InventoryTransaction(
            $this->pdo
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Customer Orders
    |--------------------------------------------------------------------------
    */

    public function getCustomerOrders(
        int $page = 1,
        int $perPage = 20,
        ?string $status = null
    ): array {
        $userId = $this->requireCustomerId();

        return $this->paginateOrders(
            $page,
            $perPage,
            $userId,
            $status
        );
    }

    public function getCustomerOrder(
        int $orderId
    ): array {
        $this->validateId($orderId);

        $userId = $this->requireCustomerId();

        $order = $this->orderModel->findByIdAndUserId(
            $orderId,
            $userId
        );

        if ($order === null) {
            throw new DomainException(
                'Đơn hàng không tồn tại.'
            );
        }

        return $this->buildOrderDetail(
            $order,
            $userId
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Admin Orders
    |--------------------------------------------------------------------------
    */

    public function getAdminOrders(
        int $page = 1,
        int $perPage = 20,
        ?string $status = null,
        ?int $userId = null
    ): array {
        $this->requireAdmin();

        return $this->paginateOrders(
            $page,
            $perPage,
            $userId,
            $status
        );
    }

    public function getAdminOrder(
        int $orderId
    ): array {
        $this->requireAdmin();

        $this->validateId($orderId);

        $order = $this->orderModel->findById(
            $orderId
        );

        if ($order === null) {
            throw new DomainException(
                'Đơn hàng không tồn tại.'
            );
        }

        return $this->buildOrderDetail($order);
    }

    public function getAdminSummary(): array
    {
        $this->requireAdmin();

        return [
            'orders' => $this->orderModel->getSummary(),

            'payments' => $this->paymentModel->getSummary(),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Admin Order Actions
    |--------------------------------------------------------------------------
    */

    public function confirmOrder(
        int $orderId
    ): array {
        $this->requireAdmin();

        return $this->transition(
            $orderId,
            Order::STATUS_CONFIRMED
        );
    }

    public function shipOrder(
        int $orderId
    ): array {
        $this->requireAdmin();

        return $this->transition(
            $orderId,
            Order::STATUS_SHIPPING
        );
    }

    public function completeOrder(
        int $orderId
    ): array {
        $this->requireAdmin();

        return $this->transition(
            $orderId,
            Order::STATUS_COMPLETED
        );
    }

    public function cancelOrder(
        int $orderId
    ): array {
        $this->requireAdmin();

        return $this->transition(
            $orderId,
            Order::STATUS_CANCELLED
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Customer Cancel Order
    |--------------------------------------------------------------------------
    */

    public function cancelCustomerOrder(
        int $orderId
    ): array {
        $userId = $this->requireCustomerId();

        return $this->transition(
            $orderId,
            Order::STATUS_CANCELLED,
            $userId
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Order Status Transaction
    |--------------------------------------------------------------------------
    */

    private function transition(
        int $orderId,
        string $newStatus,
        ?int $customerId = null
    ): array {
        $this->validateId($orderId);

        if (!OrderStatusHistory::isValidStatus($newStatus)) {
            throw new InvalidArgumentException(
                'Trạng thái đơn hàng không hợp lệ.'
            );
        }

        return $this->runAtomic(
            function () use (
                $orderId,
                $newStatus,
                $customerId
            ): array {
                // 1. Lock Order.

                $order = $this->orderModel->lockForUpdate(
                    $orderId
                );

                if (
                    $order === null
                    || (
                        $customerId !== null
                        && $order['user_id'] !== $customerId
                    )
                ) {
                    throw new DomainException(
                        'Đơn hàng không tồn tại.'
                    );
                }

                $currentStatus = $order['status'];

                if (
                    !is_string($currentStatus)
                    || !OrderStatusHistory::isValidStatus(
                        $currentStatus
                    )
                ) {
                    throw new RuntimeException(
                        'Invalid current order status.'
                    );
                }

                // 2. Lock Payment.

                $payment = $this->paymentModel
                    ->lockByOrderIdForUpdate($orderId);

                if ($payment === null) {
                    throw new DomainException(
                        'Không tìm thấy thông tin thanh toán.'
                    );
                }

                $this->validatePayment($payment);

                // 3. Check latest history.

                $latestHistory = $this->historyModel
                    ->lockLatestForUpdate($orderId);

                if (
                    $latestHistory === null
                    || $latestHistory['status'] !== $currentStatus
                ) {
                    throw new RuntimeException(
                        'Order status history is inconsistent.'
                    );
                }

                // 4. Idempotency.

                if ($currentStatus === $newStatus) {
                    return $this->buildResult(
                        $orderId,
                        $currentStatus,
                        $newStatus,
                        $payment['status'],
                        $latestHistory['id'],
                        false
                    );
                }

                // 5. Customer cancellation policy.

                if (
                    $customerId !== null
                    && (
                        $currentStatus !== Order::STATUS_PENDING
                        || $newStatus !== Order::STATUS_CANCELLED
                    )
                ) {
                    throw new DomainException(
                        'Khách hàng chỉ được hủy đơn đang chờ xác nhận.'
                    );
                }

                // 6. Validate transition.

                if (!Order::canTransition(
                    $currentStatus,
                    $newStatus
                )) {
                    throw new DomainException(
                        'Không thể chuyển trạng thái đơn hàng.'
                    );
                }

                // 7. Validate payment rules.

                $this->validateTransitionPayment(
                    $payment,
                    $newStatus
                );

                $restoredItems = [];

                // 8. Restore stock when cancelling.

                if ($newStatus === Order::STATUS_CANCELLED) {
                    $restoredItems = $this->restoreStock(
                        $orderId
                    );
                }

                // 9. Record COD payment when completing.

                if (
                    $newStatus === Order::STATUS_COMPLETED
                    && $payment['method'] === Payment::METHOD_COD
                    && $payment['status'] === Payment::STATUS_PENDING
                ) {
                    $this->paymentModel->markPaid(
                        $orderId,
                        $order['total']
                    );
                }

                // 10. Update Order status.

                if (!$this->orderModel->updateStatus(
                    $orderId,
                    $newStatus
                )) {
                    throw new RuntimeException(
                        'Unable to update order status.'
                    );
                }

                // 11. Cancel unpaid Payment.

                if ($newStatus === Order::STATUS_CANCELLED) {
                    $this->paymentModel->cancel($orderId);
                }

                // 12. Record history.

                $historyId = $this->historyModel->create(
                    $orderId,
                    $newStatus
                );

                // 13. Read final Payment status.

                $finalPayment = $this->paymentModel
                    ->lockByOrderIdForUpdate($orderId);

                if ($finalPayment === null) {
                    throw new RuntimeException(
                        'Unable to load final payment.'
                    );
                }

                return $this->buildResult(
                    $orderId,
                    $currentStatus,
                    $newStatus,
                    $finalPayment['status'],
                    $historyId,
                    true,
                    $restoredItems
                );
            }
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Payment Validation
    |--------------------------------------------------------------------------
    */

    private function validatePayment(
        array $payment
    ): void {
        if (!in_array(
            $payment['method'],
            [
                Payment::METHOD_COD,
                Payment::METHOD_VNPAY,
            ],
            true
        )) {
            throw new RuntimeException(
                'Invalid payment method.'
            );
        }

        if (!in_array(
            $payment['status'],
            [
                Payment::STATUS_PENDING,
                Payment::STATUS_PAID,
                Payment::STATUS_FAILED,
                Payment::STATUS_CANCELLED,
            ],
            true
        )) {
            throw new RuntimeException(
                'Invalid payment status.'
            );
        }
    }

    private function validateTransitionPayment(
        array $payment,
        string $newStatus
    ): void {
        $method = $payment['method'];

        $status = $payment['status'];

        if ($newStatus === Order::STATUS_CANCELLED) {
            if ($status === Payment::STATUS_PAID) {
                throw new DomainException(
                    'Đơn đã thanh toán cần xử lý hoàn tiền trước.'
                );
            }

            if (!in_array(
                $status,
                [
                    Payment::STATUS_PENDING,
                    Payment::STATUS_FAILED,
                ],
                true
            )) {
                throw new DomainException(
                    'Không thể hủy thanh toán hiện tại.'
                );
            }

            return;
        }

        if (
            $method === Payment::METHOD_VNPAY
            && $status !== Payment::STATUS_PAID
        ) {
            throw new DomainException(
                'Đơn VNPay chưa thanh toán thành công.'
            );
        }

        if (
            $method === Payment::METHOD_COD
            && !in_array(
                $status,
                [
                    Payment::STATUS_PENDING,
                    Payment::STATUS_PAID,
                ],
                true
            )
        ) {
            throw new DomainException(
                'Trạng thái thanh toán COD không hợp lệ.'
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Restore Inventory
    |--------------------------------------------------------------------------
    */

    private function restoreStock(
        int $orderId
    ): array {
        $items = $this->orderItemModel->findByOrderId(
            $orderId
        );

        if ($items === []) {
            throw new RuntimeException(
                'Cannot restore an empty order.'
            );
        }

        // Lock variants in a consistent order.

        usort(
            $items,
            static fn (array $a, array $b): int =>
                $a['variant_id'] <=> $b['variant_id']
        );

        $restored = [];

        foreach ($items as $item) {
            $variantId = (int) $item['variant_id'];

            $quantity = (int) $item['quantity'];

            $this->validateId($variantId);

            if (
                $quantity <= 0
                || $quantity > InventoryTransaction::MAX_DELTA
            ) {
                throw new RuntimeException(
                    'Invalid order item quantity.'
                );
            }

            $restored[] = $this->inventoryModel
                ->restoreForOrder(
                    $variantId,
                    $quantity,
                    $orderId
                );
        }

        return $restored;
    }

    /*
    |--------------------------------------------------------------------------
    | Order Detail
    |--------------------------------------------------------------------------
    */

    private function buildOrderDetail(
        array $order,
        ?int $userId = null
    ): array {
        $orderId = $order['id'];

        if ($userId === null) {
            $items = $this->orderItemModel
                ->findByOrderId($orderId);

            $payment = $this->paymentModel
                ->findByOrderId($orderId);
        } else {
            $items = $this->orderItemModel
                ->findByOrderIdAndUserId(
                    $orderId,
                    $userId
                );

            $payment = $this->paymentModel
                ->findByOrderIdAndUserId(
                    $orderId,
                    $userId
                );
        }

        $status = (string) $order['status'];

        $allowedTransitions = Order::getAllowedTransitions(
            $status
        );

        $canCancel = $payment !== null
            && in_array(
                $payment['status'],
                [
                    Payment::STATUS_PENDING,
                    Payment::STATUS_FAILED,
                ],
                true
            )
            && in_array(
                Order::STATUS_CANCELLED,
                $allowedTransitions,
                true
            );

        if ($userId !== null) {
            $canCancel = $canCancel
                && $status === Order::STATUS_PENDING;
        }

        $availableActions = [];

        if ($canCancel) {
            $availableActions[] = Order::STATUS_CANCELLED;
        }

        if ($userId === null && $payment !== null) {
            foreach ($allowedTransitions as $target) {
                if ($target === Order::STATUS_CANCELLED) {
                    continue;
                }

                try {
                    $this->validatePayment($payment);

                    $this->validateTransitionPayment(
                        $payment,
                        $target
                    );

                    $availableActions[] = $target;
                } catch (DomainException | RuntimeException) {
                    // Action is unavailable.
                }
            }
        }

        return [
            'order' => $order,

            'items' => $items,

            'payment' => $payment,

            'timeline' => $this->historyModel->getTimeline(
                $orderId,
                $userId
            ),

            'status_label' => OrderStatusHistory::getStatusLabel(
                $status
            ),

            'allowed_transitions' => $availableActions,

            'can_cancel' => $canCancel,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Pagination
    |--------------------------------------------------------------------------
    */

    private function paginateOrders(
        int $page,
        int $perPage,
        ?int $userId,
        ?string $status
    ): array {
        $page = max(1, $page);

        $perPage = max(1, min(100, $perPage));

        if ($userId !== null) {
            $this->validateId($userId);
        }

        if (
            $status !== null
            && !OrderStatusHistory::isValidStatus($status)
        ) {
            throw new InvalidArgumentException(
                'Bộ lọc trạng thái không hợp lệ.'
            );
        }

        $total = $this->orderModel->count(
            $userId,
            $status
        );

        $totalPages = max(
            1,
            (int) ceil($total / $perPage)
        );

        $page = min($page, $totalPages);

        $offset = ($page - 1) * $perPage;

        $orders = $this->orderModel->getPaginated(
            $perPage,
            $offset,
            $userId,
            $status
        );

        foreach ($orders as &$order) {
            $order['status_label'] =
                OrderStatusHistory::getStatusLabel(
                    (string) $order['status']
                );
        }

        unset($order);

        return [
            'orders' => $orders,

            'pagination' => [
                'page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'total_pages' => $totalPages,
                'has_previous' => $page > 1,
                'has_next' => $page < $totalPages,
            ],

            'filters' => [
                'status' => $status,
                'user_id' => $userId,
            ],
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Result
    |--------------------------------------------------------------------------
    */

    private function buildResult(
        int $orderId,
        string $previousStatus,
        string $status,
        string $paymentStatus,
        int $historyId,
        bool $changed,
        array $restoredItems = []
    ): array {
        return [
            'success' => true,

            'changed' => $changed,

            'order_id' => $orderId,

            'previous_status' => $previousStatus,

            'status' => $status,

            'status_label' =>
                OrderStatusHistory::getStatusLabel($status),

            'payment_status' => $paymentStatus,

            'history_id' => $historyId,

            'restored_items' => $restoredItems,
        ];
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
                'OrderService requires its own transaction.'
            );
        }

        if (!$this->pdo->beginTransaction()) {
            throw new RuntimeException(
                'Unable to start order transaction.'
            );
        }

        try {
            $result = $callback();

            if (!$this->pdo->commit()) {
                throw new RuntimeException(
                    'Unable to commit order transaction.'
                );
            }

            return $result;
        } catch (Throwable $exception) {
            try {
                if ($this->pdo->inTransaction()) {
                    if (!$this->pdo->rollBack()) {
                        throw new RuntimeException(
                            'Unable to rollback transaction.'
                        );
                    }
                }
            } catch (Throwable $rollbackException) {
                error_log('[OrderService] Rollback failed.');

                throw new RuntimeException(
                    'Order transaction rollback failed.',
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

    private function requireAdmin(): void
    {
        if (!Auth::isAdmin()) {
            throw new DomainException(
                'Bạn không có quyền quản lý đơn hàng.'
            );
        }
    }

    private function validateId(int $id): void
    {
        if ($id <= 0) {
            throw new InvalidArgumentException(
                'ID phải là số nguyên dương.'
            );
        }
    }
}