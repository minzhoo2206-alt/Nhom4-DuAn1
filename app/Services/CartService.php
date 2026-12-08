<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Session;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Coupon;
use App\Models\ProductVariant;
use DomainException;
use InvalidArgumentException;
use PDO;
use RuntimeException;
use Throwable;

final class CartService
{
    private const GUEST_CART_KEY = 'commerce_guest_cart';

    private const COUPON_KEY = 'commerce_cart_coupon';

    private const MERGE_OWNER_KEY = 'commerce_merge_owner';

    private const MAX_AMOUNT = 99999999999999;

    private PDO $pdo;

    private Cart $cartModel;

    private CartItem $cartItemModel;

    private ProductVariant $variantModel;

    private Coupon $couponModel;

    /*
    |--------------------------------------------------------------------------
    | 01. Constructor
    |--------------------------------------------------------------------------
    */

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::getConnection();

        $this->cartModel = new Cart($this->pdo);

        $this->cartItemModel = new CartItem($this->pdo);

        $this->variantModel = new ProductVariant($this->pdo);

        $this->couponModel = new Coupon($this->pdo);
    }

    /*
    |--------------------------------------------------------------------------
    | 02. Get Cart
    |--------------------------------------------------------------------------
    */

    public function getCart(): array
    {
        $userId = $this->getCustomerId();

        if ($userId === null) {
            $summary = $this->getGuestSummary();
        } else {
            $cart = $this->cartModel->findByUserId($userId);

            $summary = $cart === null
                ? $this->buildSummary(null, [])
                : $this->cartItemModel->getSummary($cart['id']);
        }

        $summary['user_id'] = $userId;

        $summary['is_guest'] = $userId === null;

        $summary['requires_login'] = $userId === null;

        $summary['coupon_code'] = null;

        $summary['coupon_id'] = null;

        $summary['coupon_validation'] = null;

        $summary['discount'] = 0;

        $summary['total'] = $summary['subtotal'];

        $summary['amount_valid'] =
            $summary['subtotal'] > 0
            && $summary['subtotal'] <= self::MAX_AMOUNT;

        $summary['pending_merge'] = $userId !== null
            && $this->getGuestItems() !== [];

        $couponCode = Session::get(self::COUPON_KEY);

        $couponValid = true;

        if (is_string($couponCode) && $couponCode !== '') {
            $validation = $this->couponModel->validateForCart(
                $couponCode,
                $summary['subtotal']
            );

            $summary['coupon_code'] = $couponCode;

            $summary['coupon_validation'] = $validation;

            $couponValid = $validation['valid'];

            if (
                $couponValid
                && $summary['unavailable_count'] === 0
            ) {
                $summary['coupon_id'] = $validation['coupon_id'];

                $summary['discount'] = $validation['discount'];

                $summary['total'] = $validation['total'];
            }
        }

        $summary['can_checkout'] =
            $summary['can_checkout']
            && $userId !== null
            && $summary['amount_valid']
            && !$summary['pending_merge']
            && $couponValid;

        return $summary;
    }

    /*
    |--------------------------------------------------------------------------
    | 03. Add Item
    |--------------------------------------------------------------------------
    */

    public function addItem(
        int $variantId,
        int $quantity = 1
    ): void {
        $this->validateId($variantId);

        $this->validateQuantity($quantity);

        $this->requireNoTransaction();

        $userId = $this->getCustomerId();

        if ($userId === null) {
            $items = $this->getGuestItems();

            $currentQuantity = $items[$variantId] ?? 0;

            $newQuantity = $currentQuantity + $quantity;

            $this->validateQuantity($newQuantity);

            $this->requirePurchasableVariant(
                $variantId,
                $newQuantity
            );

            $items[$variantId] = $newQuantity;

            $this->saveGuestItems($items);

            return;
        }

        $this->runAtomic(
            function () use (
                $userId,
                $variantId,
                $quantity
            ): void {
                $cart = $this->cartModel->getOrCreate($userId);

                $this->cartItemModel->add(
                    $cart['id'],
                    $variantId,
                    $quantity
                );
            }
        );
    }

    /*
    |--------------------------------------------------------------------------
    | 04. Update Quantity
    |--------------------------------------------------------------------------
    */

    public function updateQuantity(
        int $variantId,
        int $quantity
    ): bool {
        $this->validateId($variantId);

        $this->validateQuantity($quantity);

        $this->requireNoTransaction();

        $userId = $this->getCustomerId();

        if ($userId === null) {
            $items = $this->getGuestItems();

            if (!isset($items[$variantId])) {
                return false;
            }

            if ($quantity > $items[$variantId]) {
                $this->requirePurchasableVariant(
                    $variantId,
                    $quantity
                );
            }

            $items[$variantId] = $quantity;

            $this->saveGuestItems($items);

            return true;
        }

        return $this->runAtomic(
            function () use (
                $userId,
                $variantId,
                $quantity
            ): bool {
                $cart = $this->cartModel
                    ->lockByUserIdForUpdate($userId);

                if ($cart === null) {
                    return false;
                }

                $item = $this->findLockedItem(
                    $cart['id'],
                    $variantId
                );

                if ($item === null) {
                    return false;
                }

                return $this->cartItemModel->updateQuantity(
                    $item['id'],
                    $cart['id'],
                    $quantity
                );
            }
        );
    }

    /*
    |--------------------------------------------------------------------------
    | 05. Remove Item
    |--------------------------------------------------------------------------
    */

    public function removeItem(int $variantId): bool
    {
        $this->validateId($variantId);

        $this->requireNoTransaction();

        $userId = $this->getCustomerId();

        if ($userId === null) {
            $items = $this->getGuestItems();

            if (!isset($items[$variantId])) {
                return false;
            }

            unset($items[$variantId]);

            $this->saveGuestItems($items);

            if ($items === []) {
                Session::remove(self::COUPON_KEY);
            }

            return true;
        }

        $removed = $this->runAtomic(
            function () use (
                $userId,
                $variantId
            ): bool {
                $cart = $this->cartModel
                    ->lockByUserIdForUpdate($userId);

                if ($cart === null) {
                    return false;
                }

                $item = $this->findLockedItem(
                    $cart['id'],
                    $variantId
                );

                if ($item === null) {
                    return false;
                }

                return $this->cartItemModel->delete(
                    $item['id'],
                    $cart['id']
                );
            }
        );

        return $removed;
    }

    /*
    |--------------------------------------------------------------------------
    | 06. Clear Cart
    |--------------------------------------------------------------------------
    */

    public function clearCart(): void
    {
        $this->requireNoTransaction();

        $userId = $this->getCustomerId();

        if ($userId !== null) {
            $this->runAtomic(
                function () use ($userId): void {
                    $cart = $this->cartModel
                        ->lockByUserIdForUpdate($userId);

                    if ($cart !== null) {
                        $this->cartItemModel->clear($cart['id']);
                    }
                }
            );
        }

        Session::remove(self::GUEST_CART_KEY);

        Session::remove(self::MERGE_OWNER_KEY);

        Session::remove(self::COUPON_KEY);
    }

    /*
    |--------------------------------------------------------------------------
    | 07. Total Quantity
    |--------------------------------------------------------------------------
    */

    public function getTotalQuantity(): int
    {
        return $this->getCart()['total_quantity'];
    }

    /*
    |--------------------------------------------------------------------------
    | 08. Apply Coupon
    |--------------------------------------------------------------------------
    */

    public function applyCoupon(string $code): array
    {
        $this->requireNoTransaction();

        $code = Coupon::normalizeCode($code);

        $summary = $this->getCart();

        if ($summary['is_empty']) {
            throw new DomainException(
                'Gio hang dang trong.'
            );
        }

        if ($summary['unavailable_count'] > 0) {
            throw new DomainException(
                'Gio hang co san pham khong kha dung.'
            );
        }

        if (!$summary['amount_valid']) {
            throw new DomainException(
                'Gia tri gio hang khong hop le.'
            );
        }

        $validation = $this->couponModel->validateForCart(
            $code,
            $summary['subtotal']
        );

        if (!$validation['valid']) {
            throw new DomainException(
                $validation['message']
            );
        }

        Session::set(
            self::COUPON_KEY,
            $validation['code']
        );

        return $validation;
    }

    /*
    |--------------------------------------------------------------------------
    | 09. Remove Coupon
    |--------------------------------------------------------------------------
    */

    public function removeCoupon(): void
    {
        $this->requireNoTransaction();

        $this->getCustomerId();

        Session::remove(self::COUPON_KEY);
    }

    /*
    |--------------------------------------------------------------------------
    | 10. Merge Guest Cart
    |--------------------------------------------------------------------------
    */

    public function mergeGuestCart(): array
    {
        $this->requireNoTransaction();

        $userId = $this->getCustomerId();

        if ($userId === null) {
            throw new DomainException(
                'Vui long dang nhap de hop nhat gio hang.'
            );
        }

        $guestItems = $this->getGuestItems();

        if ($guestItems === []) {
            return [
                'merged_quantity' => 0,
                'merged_items' => [],
                'remaining_items' => [],
                'complete' => true,
            ];
        }

        /*
         * Gan phan gio hang chua hop nhat
         * voi tai khoan hien tai.
         */
        Session::set(
            self::MERGE_OWNER_KEY,
            $userId
        );

        /*
         * Sap xep variant ID de giam nguy co deadlock.
         */
        ksort($guestItems, SORT_NUMERIC);

        $result = $this->runAtomic(
            function () use (
                $userId,
                $guestItems
            ): array {
                $cart = $this->cartModel->getOrCreate($userId);

                $cartId = $cart['id'];

                $lockedItems = $this->cartItemModel
                    ->lockByCartIdForUpdate($cartId);

                $currentItems = [];

                foreach ($lockedItems as $item) {
                    $currentItems[$item['variant_id']] =
                        $item['quantity'];
                }

                $mergedItems = [];

                $remainingItems = [];

                $mergedQuantity = 0;

                foreach ($guestItems as $variantId => $quantity) {
                    $variant = $this->variantModel
                        ->lockForUpdate($variantId);

                    if (
                        $variant === null
                        || $variant['active'] !== 1
                        || !$this->lockActiveProduct(
                            $variant['product_id']
                        )
                    ) {
                        $remainingItems[$variantId] = $quantity;

                        continue;
                    }

                    $currentQuantity =
                        $currentItems[$variantId] ?? 0;

                    $capacity = max(
                        0,
                        $variant['stock'] - $currentQuantity
                    );

                    $quantityToMerge = min(
                        $quantity,
                        $capacity
                    );

                    if ($quantityToMerge > 0) {
                        $this->cartItemModel->add(
                            $cartId,
                            $variantId,
                            $quantityToMerge
                        );

                        $mergedItems[$variantId] =
                            $quantityToMerge;

                        $mergedQuantity = $this->safeAdd(
                            $mergedQuantity,
                            $quantityToMerge
                        );
                    }

                    $remaining = $quantity - $quantityToMerge;

                    if ($remaining > 0) {
                        $remainingItems[$variantId] = $remaining;
                    }
                }

                return [
                    'merged_quantity' => $mergedQuantity,
                    'merged_items' => $mergedItems,
                    'remaining_items' => $remainingItems,
                    'complete' => $remainingItems === [],
                ];
            }
        );

        /*
         * Chi cap nhat Session sau khi Database commit.
         */
        $this->saveGuestItems(
            $result['remaining_items']
        );

        return $result;
    }

    /*
    |--------------------------------------------------------------------------
    | 11. Validate For Checkout
    |--------------------------------------------------------------------------
    */

    public function validateForCheckout(): array
    {
        $summary = $this->getCart();

        if ($summary['is_guest']) {
            throw new DomainException(
                'Vui long dang nhap de dat hang.'
            );
        }

        if ($summary['pending_merge']) {
            throw new DomainException(
                'Can xu ly san pham chua hop nhat.'
            );
        }

        if ($summary['is_empty']) {
            throw new DomainException(
                'Gio hang dang trong.'
            );
        }

        if ($summary['unavailable_count'] > 0) {
            throw new DomainException(
                'Gio hang co san pham khong kha dung.'
            );
        }

        if (!$summary['amount_valid']) {
            throw new DomainException(
                'Gia tri gio hang khong hop le.'
            );
        }

        if (
            $summary['coupon_validation'] !== null
            && !$summary['coupon_validation']['valid']
        ) {
            throw new DomainException(
                $summary['coupon_validation']['message']
            );
        }

        return $summary;
    }

    /*
    |--------------------------------------------------------------------------
    | 12. Get Pending Guest Items
    |--------------------------------------------------------------------------
    */

    public function getPendingGuestItems(): array
    {
        $this->getCustomerId();

        return $this->getGuestItems();
    }

    /*
    |--------------------------------------------------------------------------
    | 13. Discard Pending Guest Items
    |--------------------------------------------------------------------------
    */

    public function discardPendingGuestItems(): void
    {
        $this->requireNoTransaction();

        if ($this->getCustomerId() === null) {
            throw new DomainException(
                'Vui long dang nhap.'
            );
        }

        Session::remove(self::GUEST_CART_KEY);

        Session::remove(self::MERGE_OWNER_KEY);
    }

    /*
    |--------------------------------------------------------------------------
    | Private: Authentication
    |--------------------------------------------------------------------------
    */

    private function getCustomerId(): ?int
    {
        if (!Session::isStarted()) {
            throw new RuntimeException(
                'Session has not been started.'
            );
        }

        $user = Auth::user();

        $owner = Session::get(self::MERGE_OWNER_KEY);

        if ($user === null) {
            if ($owner !== null) {
                Session::remove(self::GUEST_CART_KEY);

                Session::remove(self::MERGE_OWNER_KEY);

                Session::remove(self::COUPON_KEY);
            }

            return null;
        }

        if ((int) $user['role_id'] !== 2) {
            throw new DomainException(
                'Chi khach hang moi duoc su dung gio hang.'
            );
        }

        $userId = (int) $user['id'];

        if ($owner !== null && $owner !== $userId) {
            Session::remove(self::GUEST_CART_KEY);

            Session::remove(self::MERGE_OWNER_KEY);

            Session::remove(self::COUPON_KEY);
        }

        return $userId;
    }

    /*
    |--------------------------------------------------------------------------
    | Private: Guest Session
    |--------------------------------------------------------------------------
    */

    private function getGuestItems(): array
    {
        $items = Session::get(
            self::GUEST_CART_KEY,
            []
        );

        if (!is_array($items)) {
            throw new RuntimeException(
                'Invalid guest cart data.'
            );
        }

        foreach ($items as $variantId => $quantity) {
            if (
                !is_int($variantId)
                || $variantId <= 0
                || !is_int($quantity)
                || $quantity <= 0
                || $quantity > CartItem::MAX_QUANTITY
            ) {
                throw new RuntimeException(
                    'Invalid guest cart item.'
                );
            }
        }

        return $items;
    }

    private function saveGuestItems(array $items): void
    {
        if ($items === []) {
            Session::remove(self::GUEST_CART_KEY);

            Session::remove(self::MERGE_OWNER_KEY);

            return;
        }

        Session::set(
            self::GUEST_CART_KEY,
            $items
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Private: Guest Summary
    |--------------------------------------------------------------------------
    */

    private function getGuestSummary(): array
    {
        $items = [];

        foreach (
            $this->getGuestItems()
            as $variantId => $quantity
        ) {
            $variant = $this->variantModel
                ->findById($variantId);

            $price = $variant['price'] ?? 0;

            $stock = $variant['stock'] ?? 0;

            $productActive = $variant['product_active'] ?? 0;

            $variantActive = $variant['active'] ?? 0;

            $isActive = $productActive === 1
                && $variantActive === 1;

            $hasEnoughStock = $stock >= $quantity;

            $items[] = [
                'id' => null,
                'cart_id' => null,
                'variant_id' => $variantId,

                'product_id' =>
                    $variant['product_id'] ?? null,

                'product_name' =>
                    $variant['product_name']
                    ?? 'San pham khong ton tai',

                'product_slug' =>
                    $variant['product_slug'] ?? null,

                'sku' => $variant['sku'] ?? null,

                'color' => $variant['color'] ?? null,

                'storage' => $variant['storage'] ?? null,

                'quantity' => $quantity,

                'price' => $price,

                'stock' => $stock,

                'line_total' => $this->safeMultiply(
                    $price,
                    $quantity
                ),

                'product_active' => $productActive,

                'variant_active' => $variantActive,

                'is_active' => $isActive,

                'has_enough_stock' => $hasEnoughStock,

                'is_available' =>
                    $isActive && $hasEnoughStock,

                'thumbnail' => null,

                'created_at' => null,
            ];
        }

        return $this->buildSummary(null, $items);
    }

    /*
    |--------------------------------------------------------------------------
    | Private: Build Summary
    |--------------------------------------------------------------------------
    */

    private function buildSummary(
        ?int $cartId,
        array $items
    ): array {
        $totalQuantity = 0;

        $subtotal = 0;

        $availableSubtotal = 0;

        $unavailableCount = 0;

        foreach ($items as $item) {
            $totalQuantity = $this->safeAdd(
                $totalQuantity,
                $item['quantity']
            );

            $subtotal = $this->safeAdd(
                $subtotal,
                $item['line_total']
            );

            if ($item['is_available']) {
                $availableSubtotal = $this->safeAdd(
                    $availableSubtotal,
                    $item['line_total']
                );
            } else {
                $unavailableCount++;
            }
        }

        return [
            'cart_id' => $cartId,

            'items' => $items,

            'item_count' => count($items),

            'total_quantity' => $totalQuantity,

            'subtotal' => $subtotal,

            'available_subtotal' => $availableSubtotal,

            'unavailable_count' => $unavailableCount,

            'is_empty' => $items === [],

            'can_checkout' => $items !== []
                && $unavailableCount === 0,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Private: Find Locked Cart Item
    |--------------------------------------------------------------------------
    */

    private function findLockedItem(
        int $cartId,
        int $variantId
    ): ?array {
        $items = $this->cartItemModel
            ->lockByCartIdForUpdate($cartId);

        foreach ($items as $item) {
            if ($item['variant_id'] === $variantId) {
                return $item;
            }
        }

        return null;
    }

    /*
    |--------------------------------------------------------------------------
    | Private: Product Availability
    |--------------------------------------------------------------------------
    */

    private function requirePurchasableVariant(
        int $variantId,
        int $quantity
    ): void {
        $variant = $this->variantModel
            ->findPurchasableById(
                $variantId,
                $quantity
            );

        if ($variant === null) {
            throw new DomainException(
                'San pham khong kha dung hoac khong du ton kho.'
            );
        }
    }

    private function lockActiveProduct(int $productId): bool
    {
        $statement = $this->pdo->prepare('
            SELECT active
            FROM products
            WHERE id = :id
            LIMIT 1
            FOR UPDATE
        ');

        $statement->bindValue(
            ':id',
            $productId,
            PDO::PARAM_INT
        );

        $statement->execute();

        $active = $statement->fetchColumn();

        return $active !== false
            && (int) $active === 1;
    }

    /*
    |--------------------------------------------------------------------------
    | Private: Transaction
    |--------------------------------------------------------------------------
    */

    private function runAtomic(callable $callback): mixed
    {
        $this->requireNoTransaction();

        $this->pdo->beginTransaction();

        try {
            $result = $callback();

            $this->pdo->commit();

            return $result;
        } catch (Throwable $exception) {
            try {
                if ($this->pdo->inTransaction()) {
                    $this->pdo->rollBack();
                }
            } catch (Throwable $rollbackException) {
                error_log(
                    'CartService rollback failed: '
                    . get_class($rollbackException)
                );

                throw new RuntimeException(
                    'Cart transaction recovery failed.',
                    0,
                    $exception
                );
            }

            throw $exception;
        }
    }

    private function requireNoTransaction(): void
    {
        if ($this->pdo->inTransaction()) {
            throw new RuntimeException(
                'CartService mutation requires its own transaction.'
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Private: Validation
    |--------------------------------------------------------------------------
    */

    private function validateId(int $id): void
    {
        if ($id <= 0) {
            throw new InvalidArgumentException(
                'ID phai la so nguyen duong.'
            );
        }
    }

    private function validateQuantity(int $quantity): void
    {
        if (
            $quantity <= 0
            || $quantity > CartItem::MAX_QUANTITY
        ) {
            throw new InvalidArgumentException(
                'So luong khong hop le.'
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Private: Safe Integer Arithmetic
    |--------------------------------------------------------------------------
    */

    private function safeAdd(
        int $left,
        int $right
    ): int {
        if (
            $left < 0
            || $right < 0
            || $left > PHP_INT_MAX - $right
        ) {
            throw new DomainException(
                'Cart total exceeds integer limit.'
            );
        }

        return $left + $right;
    }

    private function safeMultiply(
        int $price,
        int $quantity
    ): int {
        $this->validateQuantity($quantity);

        if (
            $price < 0
            || $price > intdiv(PHP_INT_MAX, $quantity)
        ) {
            throw new DomainException(
                'Cart line total exceeds integer limit.'
            );
        }

        return $price * $quantity;
    }
}
