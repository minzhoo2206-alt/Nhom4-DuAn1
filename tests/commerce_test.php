<?php

declare(strict_types=1);

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\Session;
use App\Models\Address;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\InventoryTransaction;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\CartService;
use App\Services\CheckoutService;
use App\Services\OrderService;
use App\Services\VNPayService;
use Dotenv\Dotenv;

/*
|--------------------------------------------------------------------------
| CLI Protection
|--------------------------------------------------------------------------
*/

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('403 - CLI only.');
}

if (!in_array('--allow-db-write', $argv, true)) {
    fwrite(STDERR, "Required: --allow-db-write\n");
    exit(1);
}

ob_start();

error_reporting(E_ALL);
ini_set('display_errors', '1');

/*
|--------------------------------------------------------------------------
| Test State
|--------------------------------------------------------------------------
*/

$startedAt = microtime(true);

$total = 0;
$passed = 0;
$failed = 0;

$fatal = false;
$cleanupPassed = false;
$databaseVerified = false;

$pdo = null;

$tag = 'M0423-' . strtoupper(
    bin2hex(random_bytes(8))
);

$fixtures = [
    'users' => [],
    'categories' => [],
    'brands' => [],
    'products' => [],
    'product_variants' => [],
    'coupons' => [],
];

/*
|--------------------------------------------------------------------------
| Test Helpers
|--------------------------------------------------------------------------
*/

function section(string $title): void
{
    echo PHP_EOL;
    echo str_repeat('-', 65) . PHP_EOL;
    echo $title . PHP_EOL;
    echo str_repeat('-', 65) . PHP_EOL;
}

function check(string $name, bool $condition): void
{
    global $total, $passed, $failed;

    $total++;

    if (!$condition) {
        $failed++;

        printf(
            "[FAIL] %03d - %s\n",
            $total,
            $name
        );

        throw new RuntimeException(
            'Assertion failed: ' . $name
        );
    }

    $passed++;

    printf(
        "[PASS] %03d - %s\n",
        $total,
        $name
    );
}

function rejects(
    callable $callback,
    string $exceptionClass
): bool {
    try {
        $callback();

        return false;

    } catch (Throwable $exception) {
        if (!$exception instanceof $exceptionClass) {
            throw $exception;
        }

        return true;
    }
}

function query(
    PDO $pdo,
    string $sql,
    array $params = []
): PDOStatement {
    $statement = $pdo->prepare($sql);

    $statement->execute($params);

    return $statement;
}

function scalar(
    PDO $pdo,
    string $sql,
    array $params = []
): int {
    return (int) query(
        $pdo,
        $sql,
        $params
    )->fetchColumn();
}

function remember(
    string $table,
    int $id
): int {
    global $fixtures;

    if (
        $id <= 0
        || !isset($fixtures[$table])
    ) {
        throw new RuntimeException(
            'Invalid fixture.'
        );
    }

    $fixtures[$table][] = $id;

    return $id;
}

function loginAs(int $userId): void
{
    Auth::logout();

    Auth::login($userId);

    if (Auth::id() !== $userId) {
        throw new RuntimeException(
            'Fixture authentication failed.'
        );
    }
}

function stock(
    ProductVariant $model,
    int $variantId
): int {
    $variant = $model->findById($variantId);

    if ($variant === null) {
        throw new RuntimeException(
            'Fixture variant missing.'
        );
    }

    return (int) $variant['stock'];
}

function signCallback(
    VNPayService $service,
    array $params
): array {
    unset($params['vnp_SecureHash']);

    $params['vnp_SecureHash'] =
        $service->generateSignature($params);

    return $params;
}

/*
|--------------------------------------------------------------------------
| Fault Injection PDO
|--------------------------------------------------------------------------
|
| Inject a controlled error when CheckoutService
| attempts to insert a payment.
|
| No database triggers or schema changes.
|
*/

final class CommerceFaultPDO extends PDO
{
    public bool $failPaymentInsert = false;

    public bool $faultTriggered = false;

    public function prepare(
        string $query,
        array $options = []
    ): PDOStatement|false {
        if (
            $this->failPaymentInsert
            && preg_match(
                '/\bINSERT\s+INTO\s+`?payments`?\s*\(/i',
                $query
            ) === 1
        ) {
            $this->faultTriggered = true;

            throw new RuntimeException(
                'M0423_INJECTED_PAYMENT_FAILURE'
            );
        }

        return parent::prepare(
            $query,
            $options
        );
    }
}

/*
|--------------------------------------------------------------------------
| Create Fault Injection Connection
|--------------------------------------------------------------------------
*/

function createFaultConnection(): CommerceFaultPDO
{
    $config = require dirname(__DIR__)
        . '/config/database.php';

    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=%s',
        $config['host'],
        $config['port'],
        $config['database'],
        $config['charset']
    );

    $connection = new CommerceFaultPDO(
        $dsn,
        $config['username'],
        $config['password'],
        $config['options']
    );

    if (
        $connection->query('SELECT DATABASE()')
            ->fetchColumn()
        !== 'djsxenrahosting_Nhom4_Duan1'
    ) {
        throw new RuntimeException(
            'Unexpected fault injection database.'
        );
    }

    return $connection;
}

/*
|--------------------------------------------------------------------------
| Database Cleanup
|--------------------------------------------------------------------------
*/

function cleanupFixtures(PDO $pdo): void
{
    global $fixtures;

    if ($pdo->inTransaction()) {
        if (!$pdo->rollBack()) {
            throw new RuntimeException(
                'Unable to rollback before cleanup.'
            );
        }
    }

    if (!$pdo->beginTransaction()) {
        throw new RuntimeException(
            'Cannot start cleanup transaction.'
        );
    }

    try {
        foreach ($fixtures['users'] as $userId) {
            $orderIds = query(
                $pdo,
                'SELECT id FROM orders
                 WHERE user_id = ?',
                [$userId]
            )->fetchAll(PDO::FETCH_COLUMN);

            foreach ($orderIds as $orderId) {
                foreach ([
                    'coupon_usages',
                    'order_status_histories',
                    'payments',
                    'order_items',
                ] as $table) {
                    query(
                        $pdo,
                        "DELETE FROM {$table}
                         WHERE order_id = ?",
                        [$orderId]
                    );
                }

                query(
                    $pdo,
                    'DELETE FROM orders
                     WHERE id = ?
                     AND user_id = ?',
                    [$orderId, $userId]
                );

                foreach ([
                    'coupon_usages',
                    'order_status_histories',
                    'payments',
                    'order_items',
                ] as $table) {
                    if (
                        scalar(
                            $pdo,
                            "SELECT COUNT(*)
                             FROM {$table}
                             WHERE order_id = ?",
                            [$orderId]
                        ) !== 0
                    ) {
                        throw new RuntimeException(
                            'Order child cleanup failed.'
                        );
                    }
                }
            }

            $cartIds = query(
                $pdo,
                'SELECT id FROM carts
                 WHERE user_id = ?',
                [$userId]
            )->fetchAll(PDO::FETCH_COLUMN);

            foreach ($cartIds as $cartId) {
                query(
                    $pdo,
                    'DELETE FROM cart_items
                     WHERE cart_id = ?',
                    [$cartId]
                );

                if (
                    scalar(
                        $pdo,
                        'SELECT COUNT(*)
                         FROM cart_items
                         WHERE cart_id = ?',
                        [$cartId]
                    ) !== 0
                ) {
                    throw new RuntimeException(
                        'Cart item cleanup failed.'
                    );
                }
            }

            query(
                $pdo,
                'DELETE FROM carts
                 WHERE user_id = ?',
                [$userId]
            );

            query(
                $pdo,
                'DELETE FROM addresses
                 WHERE user_id = ?',
                [$userId]
            );

            foreach ([
                'orders',
                'carts',
                'addresses',
            ] as $table) {
                if (
                    scalar(
                        $pdo,
                        "SELECT COUNT(*)
                         FROM {$table}
                         WHERE user_id = ?",
                        [$userId]
                    ) !== 0
                ) {
                    throw new RuntimeException(
                        'User child cleanup failed.'
                    );
                }
            }
        }

        foreach (
            $fixtures['product_variants']
            as $variantId
        ) {
            query(
                $pdo,
                'DELETE FROM inventory_transactions
                 WHERE variant_id = ?',
                [$variantId]
            );

            if (
                scalar(
                    $pdo,
                    'SELECT COUNT(*)
                     FROM inventory_transactions
                     WHERE variant_id = ?',
                    [$variantId]
                ) !== 0
            ) {
                throw new RuntimeException(
                    'Inventory cleanup failed.'
                );
            }
        }

        $deleteOrder = [
            'coupons',
            'product_variants',
            'products',
            'categories',
            'brands',
            'users',
        ];

        foreach ($deleteOrder as $table) {
            foreach ($fixtures[$table] as $id) {
                query(
                    $pdo,
                    "DELETE FROM {$table}
                     WHERE id = ?",
                    [$id]
                );
            }
        }

        foreach ($fixtures as $table => $ids) {
            foreach ($ids as $id) {
                if (
                    scalar(
                        $pdo,
                        "SELECT COUNT(*)
                         FROM {$table}
                         WHERE id = ?",
                        [$id]
                    ) !== 0
                ) {
                    throw new RuntimeException(
                        'Fixture still exists.'
                    );
                }
            }
        }

        if (!$pdo->commit()) {
            throw new RuntimeException(
                'Cleanup commit failed.'
            );
        }

        // Verify again after commit.

        foreach ($fixtures as $table => $ids) {
            foreach ($ids as $id) {
                if (
                    scalar(
                        $pdo,
                        "SELECT COUNT(*)
                         FROM {$table}
                         WHERE id = ?",
                        [$id]
                    ) !== 0
                ) {
                    throw new RuntimeException(
                        'Post-commit cleanup verification failed.'
                    );
                }
            }
        }

    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        throw $exception;
    }
}

/*
|--------------------------------------------------------------------------
| Bootstrap
|--------------------------------------------------------------------------
*/

try {
    require dirname(__DIR__)
        . '/vendor/autoload.php';

    Dotenv::createImmutable(
        dirname(__DIR__)
    )->load();

    if (($_ENV['APP_ENV'] ?? '') !== 'local') {
        throw new RuntimeException(
            'Tests require APP_ENV=local.'
        );
    }

    date_default_timezone_set(
        $_ENV['APP_TIMEZONE']
            ?? 'Asia/Ho_Chi_Minh'
    );

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_cookies', '0');
    ini_set('session.cache_limiter', '');

    session_name('PHONE_STORE_COMMERCE_TEST');

    if (!session_start()) {
        throw new RuntimeException(
            'Cannot start isolated session.'
        );
    }

    Session::clear();

    echo str_repeat('=', 65) . PHP_EOL;
    echo 'PHONE STORE - COMMERCE INTEGRATION TEST';
    echo PHP_EOL;
    echo 'Fixture: ' . $tag . PHP_EOL;
    echo str_repeat('=', 65) . PHP_EOL;

    /*
    |--------------------------------------------------------------------------
    | A. Environment and Database Safety
    |--------------------------------------------------------------------------
    */

    section('A. ENVIRONMENT AND DATABASE');

    check(
        'PHP version >= 8.2',
        PHP_VERSION_ID >= 80200
    );

    check(
        '64-bit PHP',
        PHP_INT_SIZE >= 8
    );

    check(
        'Isolated session active',
        Session::isStarted()
    );

    $pdo = Database::getConnection();

    check(
        'Database connection available',
        (int) $pdo->query('SELECT 1')
            ->fetchColumn() === 1
    );

    check(
        'Expected project database',
        $pdo->query('SELECT DATABASE()')
            ->fetchColumn()
            === 'djsxenrahosting_Nhom4_Duan1'
    );

    check(
        'No existing transaction',
        !$pdo->inTransaction()
    );

    $requiredTables = [
        'users',
        'roles',
        'addresses',
        'categories',
        'brands',
        'products',
        'product_variants',
        'inventory_transactions',
        'carts',
        'cart_items',
        'coupons',
        'coupon_usages',
        'orders',
        'order_items',
        'payments',
        'order_status_histories',
    ];

    foreach ($requiredTables as $table) {
        $engine = query(
            $pdo,
            'SELECT ENGINE
             FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = DATABASE()
             AND TABLE_NAME = ?',
            [$table]
        )->fetchColumn();

        check(
            "{$table} uses InnoDB",
            strcasecmp(
                (string) $engine,
                'InnoDB'
            ) === 0
        );
    }

    check(
        'Required roles exist',
        scalar(
            $pdo,
            'SELECT COUNT(*) FROM roles
             WHERE id IN (1, 2)'
        ) === 2
    );

    $databaseVerified = true;

    /*
    |--------------------------------------------------------------------------
    | B. Create Test Fixtures
    |--------------------------------------------------------------------------
    */

    section('B. CREATE TEST FIXTURES');

    $users = new User($pdo);
    $addresses = new Address($pdo);
    $categories = new Category($pdo);
    $brands = new Brand($pdo);
    $products = new Product($pdo);
    $variants = new ProductVariant($pdo);
    $inventory = new InventoryTransaction($pdo);
    $coupons = new Coupon($pdo);
    $orders = new Order($pdo);
    $items = new OrderItem($pdo);
    $payments = new Payment($pdo);

    $password = 'Test@'
        . bin2hex(random_bytes(24));

    $customerId = remember(
        'users',
        $users->create(
            $tag . ' Customer',
            strtolower($tag)
                . '.customer@example.com',
            $password
        )
    );

    $otherCustomerId = remember(
        'users',
        $users->create(
            $tag . ' Other',
            strtolower($tag)
                . '.other@example.com',
            $password
        )
    );

    query(
        $pdo,
        'INSERT INTO users (
            role_id,
            name,
            email,
            password_hash,
            status
         ) VALUES (?, ?, ?, ?, ?)',
        [
            User::ROLE_ADMIN,
            $tag . ' Admin',
            strtolower($tag)
                . '.admin@example.com',
            password_hash(
                $password,
                PASSWORD_BCRYPT
            ),
            User::STATUS_ACTIVE,
        ]
    );

    $adminId = remember(
        'users',
        (int) $pdo->lastInsertId()
    );

    check(
        'Three isolated accounts created',
        count($fixtures['users']) === 3
    );

    $categoryId = remember(
        'categories',
        $categories->create(
            $tag . ' Category'
        )
    );

    $brandId = remember(
        'brands',
        $brands->create(
            $tag . ' Brand'
        )
    );

    $productId = remember(
        'products',
        $products->create(
            $categoryId,
            $brandId,
            $tag . ' Phone',
            'Commerce test fixture',
            ['ram' => '8GB'],
            null,
            0
        )
    );

    $variantId = remember(
        'product_variants',
        $variants->create(
            $productId,
            $tag . '-128',
            'Black',
            '128GB',
            5000000,
            0
        )
    );

    $inventory->importStock(
        $variantId,
        20
    );

    $products->activate($productId);
    $variants->activate($variantId);

    check(
        'Initial fixture stock is 20',
        stock($variants, $variantId) === 20
    );

    $couponCode = $tag . '-SALE';

    $couponId = remember(
        'coupons',
        $coupons->create(
            $couponCode,
            100000,
            date(
                'Y-m-d H:i:s',
                time() + 86400
            ),
            1,
            1
        )
    );

    check(
        'Coupon fixture available',
        $coupons->findById($couponId)
            ['is_available'] === true
    );

    /*
    |--------------------------------------------------------------------------
    | C. Address Ownership
    |--------------------------------------------------------------------------
    */

    section('C. ADDRESS OWNERSHIP');

    $addressId = $addresses->create(
        $customerId,
        $tag . ' Recipient',
        '+84901234567',
        'Commerce test address'
    );

    $otherAddressId = $addresses->create(
        $otherCustomerId,
        $tag . ' Other Recipient',
        '0901234567',
        'Other test address'
    );

    check(
        'Customer owns address',
        $addresses->belongsToUser(
            $addressId,
            $customerId
        )
    );

    check(
        'Phone normalized',
        $addresses->findById($addressId)
            ['phone'] === '0901234567'
    );

    check(
        'Foreign address cannot be read',
        $addresses->findOwnedById(
            $addressId,
            $otherCustomerId
        ) === null
    );

    check(
        'Foreign address cannot be deleted',
        !$addresses->delete(
            $addressId,
            $otherCustomerId
        )
    );

    check(
        'Foreign address cannot be updated',
        !$addresses->update(
            $addressId,
            $otherCustomerId,
            'Invalid recipient',
            '0901234567',
            'Invalid address'
        )
    );

    /*
    |--------------------------------------------------------------------------
    | D. Guest Cart and Customer Merge
    |--------------------------------------------------------------------------
    */

    section('D. CART AND GUEST MERGE');

    $cart = new CartService($pdo);
    $checkout = new CheckoutService($pdo);
    $orderService = new OrderService($pdo);

    Auth::logout();

    check(
        'Guest cart initially empty',
        $cart->getTotalQuantity() === 0
    );

    $cart->addItem($variantId, 2);

    check(
        'Guest can add items',
        $cart->getTotalQuantity() === 2
    );

    check(
        'Guest subtotal correct',
        $cart->getCart()['subtotal']
            === 10000000
    );

    check(
        'Adding to cart does not deduct stock',
        stock($variants, $variantId) === 20
    );

    check(
        'Guest cannot checkout',
        rejects(
            fn () => $checkout->placeOrder(
                $addressId,
                'cod'
            ),
            DomainException::class
        )
    );

    $oldSessionId = session_id();
    $oldCsrfToken = Csrf::token();

    // Do not logout here.
    // Guest cart must survive authentication.

    Auth::login($customerId);

    check(
        'Customer authenticated',
        Auth::id() === $customerId
    );

    check(
        'Session ID regenerated',
        session_id() !== $oldSessionId
    );

    check(
        'CSRF token regenerated',
        Csrf::token() !== $oldCsrfToken
    );

    $merge = $cart->mergeGuestCart();

    check(
        'Guest merge completed',
        $merge['complete'] === true
    );

    check(
        'Guest cart merged into customer cart',
        $cart->getTotalQuantity() === 2
    );

    check(
        'No pending guest items',
        $cart->getPendingGuestItems() === []
    );

    $cart->mergeGuestCart();

    check(
        'Repeated merge does not duplicate items',
        $cart->getTotalQuantity() === 2
    );

    $cart->updateQuantity(
        $variantId,
        3
    );

    check(
        'Customer can update quantity',
        $cart->getTotalQuantity() === 3
    );

    $cart->updateQuantity(
        $variantId,
        2
    );

    loginAs($otherCustomerId);

    check(
        'Other customer has isolated cart',
        $cart->getTotalQuantity() === 0
    );

    loginAs($customerId);

    check(
        'Database cart survives logout',
        $cart->getTotalQuantity() === 2
    );

    /*
    |--------------------------------------------------------------------------
    | E. Coupon Validation
    |--------------------------------------------------------------------------
    */

    section('E. COUPON VALIDATION');

    $validation = $cart->applyCoupon(
        $couponCode
    );

    check(
        'Coupon accepted',
        $validation['valid'] === true
    );

    check(
        'Discount calculated correctly',
        $cart->getCart()['discount']
            === 100000
    );

    check(
        'Discounted total correct',
        $cart->getCart()['total']
            === 9900000
    );

    check(
        'Applying coupon does not consume quota',
        $coupons->getUsedCount($couponId)
            === 0
    );

    /*
    |--------------------------------------------------------------------------
    | F. COD Checkout
    |--------------------------------------------------------------------------
    */

    section('F. COD CHECKOUT');

    check(
        'Checkout rejects foreign address',
        rejects(
            fn () => $checkout->placeOrder(
                $otherAddressId,
                'cod'
            ),
            DomainException::class
        )
    );

    check(
        'Rejected checkout preserves cart',
        $cart->getTotalQuantity() === 2
    );

    check(
        'Rejected checkout preserves stock',
        stock($variants, $variantId) === 20
    );

    $cod = $checkout->placeOrder(
        $addressId,
        'cod'
    );

    $codId = (int) $cod['order_id'];

    check(
        'COD checkout succeeds',
        $cod['success'] === true
    );

    check(
        'Order subtotal correct',
        $cod['subtotal'] === 10000000
    );

    check(
        'Order discount correct',
        $cod['discount'] === 100000
    );

    check(
        'Order total correct',
        $cod['total'] === 9900000
    );

    check(
        'New order is pending',
        $orders->findById($codId)
            ['status'] === 'pending'
    );

    check(
        'Order item quantity recorded',
        $items->getTotalQuantity($codId)
            === 2
    );

    check(
        'Order item subtotal correct',
        $items->getSubtotal($codId)
            === 10000000
    );

    check(
        'COD payment is pending',
        $payments->findByOrderId($codId)
            ['status'] === 'pending'
    );

    check(
        'COD payment method correct',
        $payments->findByOrderId($codId)
            ['method'] === 'cod'
    );

    check(
        'Stock deducted exactly once',
        stock($variants, $variantId) === 18
    );

    check(
        'Coupon usage recorded',
        $coupons->getUsedCount($couponId)
            === 1
    );

    check(
        'Coupon quota exhausted',
        $coupons->getRemainingCount($couponId)
            === 0
    );

    check(
        'Cart cleared after checkout',
        $cart->getTotalQuantity() === 0
    );

    check(
        'Checkout transaction closed',
        !$pdo->inTransaction()
    );

    check(
        'Initial order history recorded',
        scalar(
            $pdo,
            'SELECT COUNT(*)
             FROM order_status_histories
             WHERE order_id = ?
             AND status = ?',
            [$codId, 'pending']
        ) === 1
    );

    check(
        'Empty cart cannot checkout again',
        rejects(
            fn () => $checkout->placeOrder(
                $addressId,
                'cod'
            ),
            DomainException::class
        )
    );

    /*
    |--------------------------------------------------------------------------
    | G. Order Authorization
    |--------------------------------------------------------------------------
    */

    section('G. ORDER AUTHORIZATION');

    loginAs($otherCustomerId);

    check(
        'Other customer cannot read COD order',
        rejects(
            fn () => $orderService
                ->getCustomerOrder($codId),
            DomainException::class
        )
    );

    check(
        'Other customer cannot cancel COD order',
        rejects(
            fn () => $orderService
                ->cancelCustomerOrder($codId),
            DomainException::class
        )
    );

    check(
        'Customer cannot confirm order as admin',
        rejects(
            fn () => $orderService
                ->confirmOrder($codId),
            DomainException::class
        )
    );

    /*
    |--------------------------------------------------------------------------
    | H. COD Order Lifecycle
    |--------------------------------------------------------------------------
    */

    section('H. COD ORDER LIFECYCLE');

    loginAs($adminId);

    check(
        'Cannot skip pending to shipping',
        rejects(
            fn () => $orderService
                ->shipOrder($codId),
            DomainException::class
        )
    );

    $orderService->confirmOrder($codId);

    check(
        'Admin confirms COD order',
        $orders->findById($codId)
            ['status'] === 'confirmed'
    );

    $orderService->shipOrder($codId);

    check(
        'Admin ships COD order',
        $orders->findById($codId)
            ['status'] === 'shipping'
    );

    $orderService->completeOrder($codId);

    check(
        'Admin completes COD order',
        $orders->findById($codId)
            ['status'] === 'completed'
    );

    check(
        'COD marked paid on completion',
        $payments->isPaid($codId)
    );

    check(
        'Completed order cannot be cancelled',
        rejects(
            fn () => $orderService
                ->cancelOrder($codId),
            DomainException::class
        )
    );

    check(
        'Order completion does not deduct stock again',
        stock($variants, $variantId) === 18
    );

    /*
    |--------------------------------------------------------------------------
    | I. Order Cancellation
    |--------------------------------------------------------------------------
    */

    section('I. ORDER CANCELLATION');

    loginAs($customerId);

    $cart->addItem(
        $variantId,
        1
    );

    $cancelOrder = $checkout->placeOrder(
        $addressId,
        'cod'
    );

    $cancelId = (int) $cancelOrder['order_id'];

    check(
        'Second order deducts one unit',
        stock($variants, $variantId) === 17
    );

    $cancelResult = $orderService
        ->cancelCustomerOrder($cancelId);

    check(
        'Customer cancels pending order',
        $cancelResult['changed'] === true
        && $cancelResult['status'] === 'cancelled'
    );

    check(
        'Cancelled payment updated',
        $payments->findByOrderId($cancelId)
            ['status'] === 'cancelled'
    );

    check(
        'Cancelled order restores stock',
        stock($variants, $variantId) === 18
    );

    $repeatCancel = $orderService
        ->cancelCustomerOrder($cancelId);

    check(
        'Repeated cancellation is idempotent',
        $repeatCancel['changed'] === false
    );

    check(
        'Repeated cancellation does not restore twice',
        stock($variants, $variantId) === 18
    );

    /*
    |--------------------------------------------------------------------------
    | J. VNPay Configuration
    |--------------------------------------------------------------------------
    |
    | Test credentials are used only in memory.
    | No real gateway request is sent.
    |
    */

    section('J. VNPAY CONFIGURATION');

    $_ENV['VNPAY_TMN_CODE'] = 'TEST0423';

    $_ENV['VNPAY_HASH_SECRET'] =
        bin2hex(random_bytes(32));

    $_ENV['VNPAY_URL'] =
        'https://sandbox.vnpayment.vn/paymentv2/vpcpay.html';

    $_ENV['VNPAY_RETURN_URL'] =
        'http://localhost:8000/payment/vnpay/return';

    $vnpay = new VNPayService($pdo);

    $cart->addItem(
        $variantId,
        1
    );

    $online = $checkout->placeOrder(
        $addressId,
        'vnpay'
    );

    $onlineId = (int) $online['order_id'];

    check(
        'VNPay checkout succeeds',
        $online['success'] === true
    );

    check(
        'VNPay payment starts pending',
        $payments->findByOrderId($onlineId)
            ['status'] === 'pending'
    );

    check(
        'VNPay amount converted correctly',
        Payment::toVnpayAmount(
            $online['total']
        ) === 500000000
    );

    check(
        'VNPay checkout deducts one unit',
        stock($variants, $variantId) === 17
    );

    /*
    |--------------------------------------------------------------------------
    | K. VNPay Signature
    |--------------------------------------------------------------------------
    */

    section('K. VNPAY SIGNATURE');

    $signatureParams = signCallback(
        $vnpay,
        [
            'vnp_TmnCode' => 'TEST0423',

            'vnp_TxnRef' =>
                (string) $onlineId,

            'vnp_Amount' =>
                '500000000',

            'vnp_ResponseCode' =>
                '00',

            'vnp_TransactionStatus' =>
                '00',

            'vnp_TransactionNo' =>
                (string) random_int(
                    100000000000000,
                    999999999999999
                ),
        ]
    );

    check(
        'Valid signature accepted',
        $vnpay->verifySignature(
            $signatureParams
        )
    );

    $tampered = $signatureParams;

    $tampered['vnp_Amount'] = '100';

    check(
        'Tampered amount invalidates signature',
        !$vnpay->verifySignature($tampered)
    );

    check(
        'Invalid signature does not mark payment paid',
        !$payments->isPaid($onlineId)
    );

    /*
    |--------------------------------------------------------------------------
    | L. VNPay Return
    |--------------------------------------------------------------------------
    */

    section('L. VNPAY RETURN');

    $returnResult = $vnpay->handleReturn(
        $signatureParams
    );

    check(
        'Return signature is valid',
        $returnResult['signature_valid'] === true
    );

    check(
        'Return identifies correct order',
        $returnResult['order_id'] === $onlineId
    );

    check(
        'Return identifies correct amount',
        $returnResult['amount'] === 5000000
    );

    check(
        'Return reports gateway success',
        $returnResult['gateway_success'] === true
    );

    check(
        'Return waits for IPN confirmation',
        $returnResult['awaiting_ipn'] === true
    );

    check(
        'Return does not mark payment paid',
        $returnResult['is_paid'] === false
        && !$payments->isPaid($onlineId)
    );

    loginAs($otherCustomerId);

    check(
        'Other customer cannot access payment return',
        rejects(
            fn () => $vnpay->handleReturn(
                $signatureParams
            ),
            DomainException::class
        )
    );

    /*
    |--------------------------------------------------------------------------
    | M. VNPay IPN Validation
    |--------------------------------------------------------------------------
    */

    section('M. VNPAY IPN VALIDATION');

    Auth::logout();

    check(
        'IPN runs without authenticated user',
        Auth::id() === null
    );

    $stockBeforeIpn = stock(
        $variants,
        $variantId
    );

    $invalidSignature = $signatureParams;

    $invalidSignature['vnp_SecureHash'] =
        str_repeat('0', 128);

    $ipnResult = $vnpay->handleIpn(
        $invalidSignature
    );

    check(
        'IPN rejects invalid signature with 97',
        $ipnResult['RspCode'] === '97'
    );

    $wrongAmount = $signatureParams;

    $wrongAmount['vnp_Amount'] = '100';

    $wrongAmount = signCallback(
        $vnpay,
        $wrongAmount
    );

    $ipnResult = $vnpay->handleIpn(
        $wrongAmount
    );

    check(
        'IPN rejects incorrect amount with 04',
        $ipnResult['RspCode'] === '04'
    );

    $missingField = $signatureParams;

    unset(
        $missingField['vnp_TransactionNo']
    );

    $missingField = signCallback(
        $vnpay,
        $missingField
    );

    $ipnResult = $vnpay->handleIpn(
        $missingField
    );

    check(
        'IPN rejects missing field with 99',
        $ipnResult['RspCode'] === '99'
    );

    $wrongMerchant = $signatureParams;

    $wrongMerchant['vnp_TmnCode'] =
        'WRONG123';

    $wrongMerchant = signCallback(
        $vnpay,
        $wrongMerchant
    );

    check(
        'IPN rejects incorrect merchant',
        $vnpay->handleIpn(
            $wrongMerchant
        )['RspCode'] === '99'
    );

    check(
        'Invalid callbacks preserve pending payment',
        $payments->findByOrderId($onlineId)
            ['status'] === 'pending'
    );

    /*
    |--------------------------------------------------------------------------
    | N. Successful VNPay IPN
    |--------------------------------------------------------------------------
    */

    section('N. SUCCESSFUL VNPAY IPN');

    $ipnResult = $vnpay->handleIpn(
        $signatureParams
    );

    check(
        'Valid IPN returns 00',
        $ipnResult['RspCode'] === '00'
    );

    check(
        'Valid IPN marks payment paid',
        $payments->isPaid($onlineId)
    );

    check(
        'Provider reference stored correctly',
        $payments->findByOrderId($onlineId)
            ['provider_ref']
            === $signatureParams['vnp_TransactionNo']
    );

    check(
        'IPN preserves pending order status',
        $orders->findById($onlineId)
            ['status'] === 'pending'
    );

    check(
        'IPN does not deduct inventory again',
        stock($variants, $variantId)
            === $stockBeforeIpn
    );

    $duplicateResult = $vnpay->handleIpn(
        $signatureParams
    );

    check(
        'Duplicate IPN returns 02',
        $duplicateResult['RspCode'] === '02'
    );

    check(
        'Duplicate IPN preserves paid status',
        $payments->isPaid($onlineId)
    );

    check(
        'Only one payment exists for order',
        scalar(
            $pdo,
            'SELECT COUNT(*) FROM payments
             WHERE order_id = ?',
            [$onlineId]
        ) === 1
    );

    check(
        'Duplicate IPN does not change stock',
        stock($variants, $variantId)
            === $stockBeforeIpn
    );

    $conflictingIpn = $signatureParams;

    $conflictingIpn['vnp_TransactionNo'] =
        $signatureParams['vnp_TransactionNo']
            === '1'
            ? '2'
            : '1';

    $conflictingIpn = signCallback(
        $vnpay,
        $conflictingIpn
    );

    check(
        'Conflicting paid IPN returns 99',
        $vnpay->handleIpn(
            $conflictingIpn
        )['RspCode'] === '99'
    );

    check(
        'Conflicting IPN preserves provider reference',
        $payments->findByOrderId($onlineId)
            ['provider_ref']
            === $signatureParams['vnp_TransactionNo']
    );

    loginAs($customerId);

    $paidReturn = $vnpay->handleReturn(
        $signatureParams
    );

    check(
        'Return recognizes confirmed payment',
        $paidReturn['is_paid'] === true
    );

    check(
        'Return no longer waits for IPN',
        $paidReturn['awaiting_ipn'] === false
    );

    check(
        'Paid order cannot cancel without refund',
        rejects(
            fn () => $orderService
                ->cancelCustomerOrder($onlineId),
            DomainException::class
        )
    );

    loginAs($adminId);

    $confirmResult = $orderService
        ->confirmOrder($onlineId);

    check(
        'Admin confirms paid VNPay order',
        $confirmResult['changed'] === true
        && $confirmResult['status'] === 'confirmed'
    );

    check(
        'VNPay transaction is closed',
        !$pdo->inTransaction()
    );

    /*
    |--------------------------------------------------------------------------
    | O. Failed VNPay Payment
    |--------------------------------------------------------------------------
    */

    section('O. FAILED VNPAY PAYMENT');

    loginAs($customerId);

    $cart->addItem(
        $variantId,
        1
    );

    $failedOrder = $checkout->placeOrder(
        $addressId,
        'vnpay'
    );

    $failedOrderId =
        (int) $failedOrder['order_id'];

    check(
        'Failed payment fixture order created',
        $failedOrderId > 0
    );

    check(
        'Failed payment fixture deducts stock',
        stock($variants, $variantId) === 16
    );

    $failureParams = signCallback(
        $vnpay,
        [
            'vnp_TmnCode' =>
                'TEST0423',

            'vnp_TxnRef' =>
                (string) $failedOrderId,

            'vnp_Amount' =>
                '500000000',

            'vnp_ResponseCode' =>
                '24',

            'vnp_TransactionStatus' =>
                '02',

            'vnp_TransactionNo' =>
                '0',
        ]
    );

    Auth::logout();

    $failureResult = $vnpay->handleIpn(
        $failureParams
    );

    check(
        'Failed payment IPN acknowledged with 00',
        $failureResult['RspCode'] === '00'
    );

    check(
        'Failed payment status recorded',
        $payments->findByOrderId($failedOrderId)
            ['status'] === 'failed'
    );

    $repeatFailure = $vnpay->handleIpn(
        $failureParams
    );

    check(
        'Duplicate failed IPN returns 02',
        $repeatFailure['RspCode'] === '02'
    );

    loginAs($adminId);

    check(
        'Admin cannot confirm unpaid VNPay order',
        rejects(
            fn () => $orderService
                ->confirmOrder($failedOrderId),
            DomainException::class
        )
    );

    loginAs($customerId);

    $cancelResult = $orderService
        ->cancelCustomerOrder($failedOrderId);

    check(
        'Failed VNPay order can be cancelled',
        $cancelResult['status'] === 'cancelled'
        && $cancelResult['changed'] === true
    );

    check(
        'Cancelled VNPay payment status correct',
        $payments->findByOrderId($failedOrderId)
            ['status'] === 'cancelled'
    );

    check(
        'Cancelled VNPay order restores inventory',
        stock($variants, $variantId) === 17
    );

    $repeatCancel = $orderService
        ->cancelCustomerOrder($failedOrderId);

    check(
        'Repeated cancellation is idempotent',
        $repeatCancel['changed'] === false
    );

    check(
        'Repeated cancellation preserves stock',
        stock($variants, $variantId) === 17
    );

    /*
    |--------------------------------------------------------------------------
    | P. Checkout Rollback Fault Injection
    |--------------------------------------------------------------------------
    */

    section('P. CHECKOUT ROLLBACK');

    $rollbackCouponCode = $tag . '-ROLLBACK';

    $rollbackCouponId = remember(
        'coupons',
        $coupons->create(
            $rollbackCouponCode,
            50000,
            date(
                'Y-m-d H:i:s',
                time() + 86400
            ),
            2,
            1
        )
    );

    $cart->addItem(
        $variantId,
        2
    );

    $cart->applyCoupon(
        $rollbackCouponCode
    );

    $beforeCart = $cart->getCart();

    $beforeStock = stock(
        $variants,
        $variantId
    );

    $beforeOrderCount = scalar(
        $pdo,
        'SELECT COUNT(*)
         FROM orders
         WHERE user_id = ?',
        [$customerId]
    );

    $beforeItemCount = scalar(
        $pdo,
        'SELECT COUNT(*)
         FROM order_items oi
         INNER JOIN orders o
             ON o.id = oi.order_id
         WHERE o.user_id = ?',
        [$customerId]
    );

    $beforePaymentCount = scalar(
        $pdo,
        'SELECT COUNT(*)
         FROM payments p
         INNER JOIN orders o
             ON o.id = p.order_id
         WHERE o.user_id = ?',
        [$customerId]
    );

    $beforeHistoryCount = scalar(
        $pdo,
        'SELECT COUNT(*)
         FROM order_status_histories h
         INNER JOIN orders o
             ON o.id = h.order_id
         WHERE o.user_id = ?',
        [$customerId]
    );

    $beforeLedgerCount = scalar(
        $pdo,
        'SELECT COUNT(*)
         FROM inventory_transactions
         WHERE variant_id = ?',
        [$variantId]
    );

    $beforeCouponUsage =
        $coupons->getUsedCount(
            $rollbackCouponId
        );

    $faultPdo = createFaultConnection();

    try {
        $faultCheckout = new CheckoutService(
            $faultPdo
        );

        $faultPdo->failPaymentInsert = true;

        $injectedFailureCaught = false;

        try {
            $faultCheckout->placeOrder(
                $addressId,
                'cod'
            );

        } catch (RuntimeException $exception) {
            if (
                $exception->getMessage()
                !== 'M0423_INJECTED_PAYMENT_FAILURE'
            ) {
                throw $exception;
            }

            $injectedFailureCaught = true;
        }

        check(
            'Payment insert fault triggered',
            $faultPdo->faultTriggered === true
        );

        check(
            'Injected failure propagated',
            $injectedFailureCaught === true
        );

        check(
            'Failed checkout transaction rolled back',
            !$faultPdo->inTransaction()
        );

        check(
            'Rollback preserves order count',
            scalar(
                $pdo,
                'SELECT COUNT(*)
                 FROM orders
                 WHERE user_id = ?',
                [$customerId]
            ) === $beforeOrderCount
        );

        check(
            'Rollback preserves order item count',
            scalar(
                $pdo,
                'SELECT COUNT(*)
                 FROM order_items oi
                 INNER JOIN orders o
                     ON o.id = oi.order_id
                 WHERE o.user_id = ?',
                [$customerId]
            ) === $beforeItemCount
        );

        check(
            'Rollback preserves payment count',
            scalar(
                $pdo,
                'SELECT COUNT(*)
                 FROM payments p
                 INNER JOIN orders o
                     ON o.id = p.order_id
                 WHERE o.user_id = ?',
                [$customerId]
            ) === $beforePaymentCount
        );

        check(
            'Rollback preserves history count',
            scalar(
                $pdo,
                'SELECT COUNT(*)
                 FROM order_status_histories h
                 INNER JOIN orders o
                     ON o.id = h.order_id
                 WHERE o.user_id = ?',
                [$customerId]
            ) === $beforeHistoryCount
        );

        check(
            'Rollback restores inventory',
            stock($variants, $variantId)
                === $beforeStock
        );

        check(
            'Rollback preserves inventory ledger',
            scalar(
                $pdo,
                'SELECT COUNT(*)
                 FROM inventory_transactions
                 WHERE variant_id = ?',
                [$variantId]
            ) === $beforeLedgerCount
        );

        check(
            'Rollback preserves coupon usage',
            $coupons->getUsedCount(
                $rollbackCouponId
            ) === $beforeCouponUsage
        );

        $afterCart = $cart->getCart();

        check(
            'Rollback preserves cart quantity',
            $afterCart['total_quantity']
                === $beforeCart['total_quantity']
        );

        check(
            'Rollback preserves cart subtotal',
            $afterCart['subtotal']
                === $beforeCart['subtotal']
        );

        check(
            'Rollback preserves cart total',
            $afterCart['total']
                === $beforeCart['total']
        );

        check(
            'Rollback preserves applied coupon',
            $afterCart['coupon_code']
                === $beforeCart['coupon_code']
        );

    } finally {
        $faultPdo->failPaymentInsert = false;

        if ($faultPdo->inTransaction()) {
            $faultPdo->rollBack();
        }

        unset($faultCheckout);

        $faultPdo = null;
    }

    $cart->clearCart();

    check(
        'Rollback test cart cleared',
        $cart->getTotalQuantity() === 0
    );

    /*
    |--------------------------------------------------------------------------
    | Q. Final Integrity
    |--------------------------------------------------------------------------
    */

    section('Q. FINAL INTEGRITY');

    check(
        'Exactly four customer orders created',
        scalar(
            $pdo,
            'SELECT COUNT(*)
             FROM orders
             WHERE user_id = ?',
            [$customerId]
        ) === 4
    );

    check(
        'Final stock matches order movements',
        stock($variants, $variantId) === 17
    );

    check(
        'Original coupon usage remains consistent',
        $coupons->getUsedCount($couponId)
            === 1
    );

    check(
        'Rollback coupon has no usage',
        $coupons->getUsedCount(
            $rollbackCouponId
        ) === 0
    );

    check(
        'No transaction remains open',
        !$pdo->inTransaction()
    );

} catch (Throwable $exception) {
    $fatal = true;

    echo PHP_EOL;
    echo '[FATAL] '
        . get_class($exception)
        . PHP_EOL;

    echo 'Location: '
        . basename($exception->getFile())
        . ':'
        . $exception->getLine()
        . PHP_EOL;

    if (
        $exception instanceof RuntimeException
        && str_starts_with(
            $exception->getMessage(),
            'Assertion failed:'
        )
    ) {
        echo $exception->getMessage()
            . PHP_EOL;
    }

} finally {
    /*
    |--------------------------------------------------------------------------
    | Database Cleanup
    |--------------------------------------------------------------------------
    */

    section('DATABASE AND SESSION CLEANUP');

    $databaseCleanupOk = false;
    $sessionCleanupOk = false;

    try {
        if (
            $pdo instanceof PDO
            && $databaseVerified
        ) {
            cleanupFixtures($pdo);

            echo '[OK] Database fixtures removed.';
            echo PHP_EOL;

        } else {
            echo '[OK] No verified database writes.';
            echo PHP_EOL;
        }

        $databaseCleanupOk = true;

    } catch (Throwable $exception) {
        $fatal = true;

        echo '[ERROR] Database cleanup failed.';
        echo PHP_EOL;

        echo 'Fixture tag: '
            . $tag
            . PHP_EOL;

        echo json_encode(
            $fixtures,
            JSON_PRETTY_PRINT
        );

        echo PHP_EOL;
    }

    /*
    |--------------------------------------------------------------------------
    | Session Cleanup
    |--------------------------------------------------------------------------
    */

    try {
        if (
            session_status()
                === PHP_SESSION_ACTIVE
        ) {
            $_SESSION = [];

            if (!session_destroy()) {
                throw new RuntimeException(
                    'Session cleanup failed.'
                );
            }
        }

        $sessionCleanupOk = true;

        echo '[OK] Session cleanup completed.';
        echo PHP_EOL;

    } catch (Throwable $exception) {
        $fatal = true;

        echo '[ERROR] Session cleanup failed.';
        echo PHP_EOL;
    }

    $cleanupPassed =
        $databaseCleanupOk
        && $sessionCleanupOk;
}

/*
|--------------------------------------------------------------------------
| Summary
|--------------------------------------------------------------------------
*/

$success = !$fatal
    && $failed === 0
    && $total > 0
    && $passed === $total
    && $cleanupPassed;

echo PHP_EOL;
echo str_repeat('=', 65) . PHP_EOL;
echo 'COMMERCE INTEGRATION TEST SUMMARY';
echo PHP_EOL;
echo str_repeat('=', 65) . PHP_EOL;

echo 'Total tests : '
    . $total
    . PHP_EOL;

echo 'Passed      : '
    . $passed
    . PHP_EOL;

echo 'Failed      : '
    . $failed
    . PHP_EOL;

echo 'Fatal error : '
    . ($fatal ? 'YES' : 'NO')
    . PHP_EOL;

echo 'Cleanup     : '
    . ($cleanupPassed ? 'PASS' : 'FAIL')
    . PHP_EOL;

printf(
    "Duration    : %.2f seconds\n",
    microtime(true) - $startedAt
);

echo $success
    ? 'COMMERCE INTEGRATION TEST PASSED!'
    : 'COMMERCE INTEGRATION TEST FAILED!';

echo PHP_EOL;

ob_end_flush();

exit($success ? 0 : 1);
