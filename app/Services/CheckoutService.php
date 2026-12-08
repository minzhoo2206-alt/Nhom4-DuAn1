<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Session;
use App\Models\Address;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\ProductVariant;
use App\Models\Coupon;
use App\Models\CouponUsage;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\InventoryTransaction;
use App\Models\Payment;
use App\Models\OrderStatusHistory;
use DomainException;
use InvalidArgumentException;
use PDO;
use RuntimeException;
use Throwable;

final class CheckoutService
{
    public const MAX_AMOUNT = Order::MAX_AMOUNT;

    private const COUPON_KEY = 'commerce_cart_coupon';

    private PDO $pdo;

    private Address $addressModel;

    private Cart $cartModel;

    private CartItem $cartItemModel;

    private ProductVariant $variantModel;

    private Coupon $couponModel;

    private CouponUsage $couponUsageModel;

    private Order $orderModel;

    private OrderItem $orderItemModel;

    private InventoryTransaction $inventoryModel;

    private Payment $paymentModel;

    private OrderStatusHistory $historyModel;

    private CartService $cartService;

    /**
     * Khoi tao cac Model dung chung PDO.
     */
    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo
            ?? Database::getConnection();

        $this->addressModel =
            new Address($this->pdo);

        $this->cartModel =
            new Cart($this->pdo);

        $this->cartItemModel =
            new CartItem($this->pdo);

        $this->variantModel =
            new ProductVariant($this->pdo);

        $this->couponModel =
            new Coupon($this->pdo);

        $this->couponUsageModel =
            new CouponUsage($this->pdo);

        $this->orderModel =
            new Order($this->pdo);

        $this->orderItemModel =
            new OrderItem($this->pdo);

        $this->inventoryModel =
            new InventoryTransaction($this->pdo);

        $this->paymentModel =
            new Payment($this->pdo);

        $this->historyModel =
            new OrderStatusHistory($this->pdo);

        $this->cartService =
            new CartService($this->pdo);
    }

    /**
     * Chuan bi du lieu hien thi trang Checkout.
     *
     * Du lieu nay chi dung de hien thi.
     * Khong dung lam gia tri thanh toan cuoi cung.
     */
    public function getCheckoutData(): array
    {
        $userId = $this->requireCustomerId();

        $cart = $this->cartService->getCart();

        $addresses =
            $this->addressModel->findByUserId(
                $userId
            );

        $pendingGuestItems =
            $this->cartService->getPendingGuestItems();

        return [
            'user_id' => $userId,

            'cart' => $cart,

            'addresses' => $addresses,

            'has_address' => $addresses !== [],

            'pending_guest_items' =>
            $pendingGuestItems,

            'has_pending_guest_items' =>
            $pendingGuestItems !== [],

            'payment_methods' => [
                [
                    'value' => Payment::METHOD_COD,
                    'label' => 'Thanh toán khi nhận hàng',
                ],
                [
                    'value' => Payment::METHOD_VNPAY,
                    'label' => 'Thanh toán qua VNPay',
                ],
            ],
        ];
    }

    /**
     * Thuc hien dat hang.
     *
     * Service tu quan ly Transaction.
     *
     * Khong nhan gia tien hoac user_id tu client.
     */
    public function placeOrder(
        int $addressId,
        string $method
    ): array {
        $this->validateAddressId($addressId);

        $this->validatePaymentMethod($method);

        if ($this->pdo->inTransaction()) {
            throw new RuntimeException(
                'CheckoutService must own its transaction.'
            );
        }

        $userId = $this->requireCustomerId();

        $this->ensureNoPendingGuestItems();

        $couponCode = $this->getCouponCode();

        if (!$this->pdo->beginTransaction()) {
            throw new RuntimeException(
                'Cannot start checkout transaction.'
            );
        }

        try {
            // 1. Khoa gio hang cua Customer.
            $cart =
                $this->cartModel
                ->lockByUserIdForUpdate(
                    $userId
                );

            if ($cart === null) {
                throw new DomainException(
                    'Giỏ hàng không tồn tại.'
                );
            }

            $cartId = (int) $cart['id'];

            // 2. Khoa danh sach san pham.
            $cartItems =
                $this->cartItemModel
                ->lockByCartIdForUpdate(
                    $cartId
                );

            if ($cartItems === []) {
                throw new DomainException(
                    'Giỏ hàng đang trống.'
                );
            }

            // 3. Tao snapshot dia chi giao hang.
            $shippingAddress =
                $this->addressModel
                ->buildShippingAddress(
                    $addressId,
                    $userId
                );

            if ($shippingAddress === null) {
                throw new DomainException(
                    'Địa chỉ giao hàng không hợp lệ.'
                );
            }

            // 4. Khoa bien the va tinh lai gia.
            $preparedCart =
                $this->prepareCartItems(
                    $cartItems
                );

            $items = $preparedCart['items'];

            $subtotal = $preparedCart['subtotal'];

            // 5. Kiem tra coupon trong Transaction.
            $pricing = $this->calculatePricing(
                $subtotal,
                $couponCode
            );

            $couponId = $pricing['coupon_id'];

            $discount = $pricing['discount'];

            $total = $pricing['total'];

            // VNPay khong chap nhan don 0 dong.
            if (
                $method === Payment::METHOD_VNPAY
                && $total === 0
            ) {
                throw new DomainException(
                    'Đơn hàng 0 đồng không hỗ trợ VNPay.'
                );
            }

            // 6. Tao Order.
            $orderId = $this->orderModel->create(
                $userId,
                $shippingAddress,
                $subtotal,
                $discount,
                $couponId
            );

            // 7. Tao toan bo OrderItems truoc.
            foreach ($items as $item) {
                $this->orderItemModel->create(
                    $orderId,
                    $item['variant_id'],
                    $item['price'],
                    $item['quantity']
                );
            }

            // Kiem tra tong tien chi tiet don.
            if (
                $this->orderItemModel
                ->getSubtotal($orderId)
                !== $subtotal
            ) {
                throw new RuntimeException(
                    'Order items subtotal mismatch.'
                );
            }

            // 8. Tru ton kho va ghi lich su kho.
            foreach ($items as $item) {
                $this->inventoryModel
                    ->deductForOrder(
                        $item['variant_id'],
                        $item['quantity'],
                        $orderId
                    );
            }

            // 9. Ghi nhan luot su dung coupon.
            if ($couponId !== null) {
                $this->couponUsageModel->create(
                    $couponId,
                    $orderId,
                    $userId
                );
            }

            // 10. Tao Payment pending.
            $paymentId =
                $this->paymentModel->create(
                    $orderId,
                    $method
                );

            // 11. Ghi lich su trang thai dau tien.
            $historyId =
                $this->historyModel->create(
                    $orderId,
                    Order::STATUS_PENDING
                );

            // 12. Xoa san pham trong gio hang.
            $deletedItems =
                $this->cartItemModel->clear(
                    $cartId
                );

            if ($deletedItems !== count($items)) {
                throw new RuntimeException(
                    'Cannot clear checkout cart.'
                );
            }

            // Chuan bi ket qua truoc khi commit.
            $result = [
                'success' => true,

                'order_id' => $orderId,

                'user_id' => $userId,

                'payment_id' => $paymentId,

                'history_id' => $historyId,

                'coupon_id' => $couponId,

                'subtotal' => $subtotal,

                'discount' => $discount,

                'total' => $total,

                'item_count' => count($items),

                'order_status' =>
                Order::STATUS_PENDING,

                'payment_method' => $method,

                'payment_status' =>
                Payment::STATUS_PENDING,

                'requires_online_payment' =>
                $method === Payment::METHOD_VNPAY,
            ];

            // 13. Commit toan bo nghiep vu.
            if (!$this->pdo->commit()) {
                throw new RuntimeException(
                    'Cannot commit checkout transaction.'
                );
            }
        } catch (Throwable $exception) {
            // Chi rollback neu Transaction con ton tai.
            if ($this->pdo->inTransaction()) {
                try {
                    $this->pdo->rollBack();
                } catch (Throwable $rollbackError) {
                    error_log(
                        '[CheckoutService] Rollback failed.'
                    );

                    throw new RuntimeException(
                        'Checkout rollback failed.',
                        0,
                        $rollbackError
                    );
                }
            }

            throw $exception;
        }

        // 14. Chi thay doi Session sau khi commit.
        $result['session_cleanup_pending'] = false;

        try {
            $this->cartService->removeCoupon();
        } catch (Throwable $exception) {
            // Don hang da commit.
            // Khong bao dat hang that bai.
            $result['session_cleanup_pending'] = true;

            error_log(
                '[CheckoutService] Coupon cleanup failed.'
            );
        }

        return $result;
    }

    /**
     * Xac thuc Customer hien tai.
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
                'Tài khoản khách hàng không hợp lệ.'
            );
        }

        return $userId;
    }

    /**
     * Khong checkout neu con Guest Items
     * chua duoc xu ly.
     */
    private function ensureNoPendingGuestItems(): void
    {
        if (
            $this->cartService
            ->getPendingGuestItems() !== []
        ) {
            throw new DomainException(
                'Vui lòng xử lý sản phẩm chưa hợp nhất '
                    . 'trong giỏ hàng trước khi đặt hàng.'
            );
        }
    }


    /**
     * Lay ma coupon tu Session.
     * Khong su dung gia tri discount tu Session.
     */
    private function getCouponCode(): ?string
    {
        $coupon = Session::get(self::COUPON_KEY);

        if ($coupon === null) {
            return null;
        }

        if (is_array($coupon)) {
            $coupon = $coupon['code'] ?? null;
        }

        if (!is_string($coupon)) {
            throw new DomainException(
                'Dữ liệu mã giảm giá không hợp lệ.'
            );
        }

        if (trim($coupon) === '') {
            return null;
        }

        return Coupon::normalizeCode($coupon);
    }


    /**
     * Khoa va kiem tra cac bien the.
     *
     * Sap xep variant_id tang dan
     * de giam nguy co deadlock.
     */
    private function prepareCartItems(
        array $cartItems
    ): array {
        usort(
            $cartItems,
            static fn(
                array $a,
                array $b
            ): int =>
            (int) $a['variant_id']
                <=> (int) $b['variant_id']
        );

        $items = [];

        $seenVariants = [];

        $subtotal = 0;

        foreach ($cartItems as $cartItem) {
            $variantId =
                (int) $cartItem['variant_id'];

            $quantity =
                (int) $cartItem['quantity'];

            if (
                $variantId <= 0
                || $quantity <= 0
                || $quantity
                > InventoryTransaction::MAX_DELTA
            ) {
                throw new DomainException(
                    'Số lượng sản phẩm không hợp lệ.'
                );
            }

            if (isset($seenVariants[$variantId])) {
                throw new RuntimeException(
                    'Duplicate variant in cart.'
                );
            }

            $seenVariants[$variantId] = true;

            $variant =
                $this->variantModel->lockForUpdate(
                    $variantId
                );

            if ($variant === null) {
                throw new DomainException(
                    'Phiên bản sản phẩm không tồn tại.'
                );
            }

            if (
                (int) $variant['active']
                !== ProductVariant::STATUS_ACTIVE
            ) {
                throw new DomainException(
                    'Phiên bản sản phẩm đã ngừng bán.'
                );
            }

            // Kiem tra Product bang locking read.
            $this->ensureProductActive(
                (int) $variant['product_id']
            );

            if ((int) $variant['stock'] < $quantity) {
                throw new DomainException(
                    'Sản phẩm không đủ tồn kho.'
                );
            }

            $price = (int) $variant['price'];

            if (
                $price < 0
                || $price > self::MAX_AMOUNT
            ) {
                throw new DomainException(
                    'Giá sản phẩm không hợp lệ.'
                );
            }

            $lineTotal =
                OrderItem::calculateLineTotal(
                    $price,
                    $quantity
                );

            $subtotal = $this->safeAdd(
                $subtotal,
                $lineTotal
            );

            $items[] = [
                'variant_id' => $variantId,
                'quantity' => $quantity,
                'price' => $price,
                'line_total' => $lineTotal,
            ];
        }

        if ($subtotal <= 0) {
            throw new DomainException(
                'Tổng giá trị giỏ hàng không hợp lệ.'
            );
        }

        return [
            'items' => $items,
            'subtotal' => $subtotal,
        ];
    }

    /**
     * Khoa Product va kiem tra trang thai.
     *
     * Product Model chua co API locking read
     * duoc xac nhan cho nghiep vu nay.
     */
    private function ensureProductActive(
        int $productId
    ): void {
        $statement = $this->pdo->prepare(
            'SELECT active
             FROM products
             WHERE id = :id
             FOR UPDATE'
        );

        $statement->bindValue(
            ':id',
            $productId,
            PDO::PARAM_INT
        );

        $statement->execute();

        $active = $statement->fetchColumn();

        if ($active === false || (int) $active !== 1) {
            throw new DomainException(
                'Sản phẩm đã ngừng kinh doanh.'
            );
        }
    }

    /**
     * Tinh lai coupon va tong tien.
     */
    private function calculatePricing(
        int $subtotal,
        ?string $couponCode
    ): array {
        if ($couponCode === null) {
            return [
                'coupon_id' => null,
                'discount' => 0,
                'total' => $subtotal,
            ];
        }

        $validation =
            $this->couponModel->validateForCheckout(
                $couponCode,
                $subtotal
            );

        if (($validation['valid'] ?? false) !== true) {
            throw new DomainException(
                'Mã giảm giá không còn hợp lệ.'
            );
        }

        $couponId = (int) (
            $validation['coupon_id'] ?? 0
        );

        $discount = (int) (
            $validation['discount'] ?? -1
        );

        if (
            $couponId <= 0
            || $discount < 0
            || $discount > $subtotal
        ) {
            throw new RuntimeException(
                'Invalid coupon pricing result.'
            );
        }

        $total = $subtotal - $discount;

        if (
            !array_key_exists('total', $validation)
            || (int) $validation['total'] !== $total
        ) {
            throw new RuntimeException(
                'Coupon total mismatch.'
            );
        }

        return [
            'coupon_id' => $couponId,
            'discount' => $discount,
            'total' => $total,
        ];
    }

    /**
     * Cong tien an toan.
     *
     * Khong vuot gioi han DECIMAL(14,0).
     */
    private function safeAdd(
        int $left,
        int $right
    ): int {
        if (
            $left < 0
            || $right < 0
            || $right > self::MAX_AMOUNT
            || $left > self::MAX_AMOUNT - $right
        ) {
            throw new DomainException(
                'Tổng giá trị đơn hàng vượt giới hạn.'
            );
        }

        return $left + $right;
    }

    /**
     * Kiem tra Address ID.
     */
    private function validateAddressId(
        int $addressId
    ): void {
        if ($addressId <= 0) {
            throw new InvalidArgumentException(
                'Địa chỉ giao hàng không hợp lệ.'
            );
        }
    }

    /**
     * Chi chap nhan COD va VNPay.
     */
    private function validatePaymentMethod(
        string $method
    ): void {
        if (!in_array(
            $method,
            [
                Payment::METHOD_COD,
                Payment::METHOD_VNPAY,
            ],
            true
        )) {
            throw new InvalidArgumentException(
                'Phương thức thanh toán không hợp lệ.'
            );
        }
    }
}
