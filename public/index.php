<?php

declare(strict_types=1);

use App\Controllers\HomeController;
use App\Controllers\AuthController;
use App\Controllers\BrandController;
use App\Controllers\CatalogController;
use App\Controllers\CategoryController;
use App\Controllers\InventoryController;
use App\Controllers\ProductController;
use App\Controllers\ProductDetailController;
use App\Controllers\CartController;
use App\Controllers\CheckoutController;
use App\Controllers\PaymentController;
use App\Controllers\OrderController;
use App\Controllers\AdminOrderController;
use App\Controllers\AdminCouponController;
use App\Controllers\AddressController;
use App\Controllers\Admin\DashboardController;

use App\Core\Database;
use App\Core\Router;

use Dotenv\Dotenv;

define('BASE_PATH', dirname(__DIR__));

error_reporting(E_ALL);

ini_set('display_errors', '0');
ini_set('log_errors', '1');

$debug = false;

try {
    /*
    |--------------------------------------------------------------------------
    | Composer Autoload
    |--------------------------------------------------------------------------
    */

    require BASE_PATH . '/vendor/autoload.php';

    /*
    |--------------------------------------------------------------------------
    | Environment Configuration
    |--------------------------------------------------------------------------
    */

    $dotenv = Dotenv::createImmutable(BASE_PATH);

    $dotenv->load();

    $debug = filter_var(
        $_ENV['APP_DEBUG'] ?? false,
        FILTER_VALIDATE_BOOLEAN
    );

    $environment = $_ENV['APP_ENV'] ?? 'production';

    date_default_timezone_set(
        $_ENV['APP_TIMEZONE'] ?? 'Asia/Ho_Chi_Minh'
    );

    /*
    |--------------------------------------------------------------------------
    | Session Configuration
    |--------------------------------------------------------------------------
    */

    $sessionLifetime = max(
        0,
        (int) ($_ENV['SESSION_LIFETIME'] ?? 7200)
    );

    $sessionSecure = filter_var(
        $_ENV['SESSION_SECURE'] ?? false,
        FILTER_VALIDATE_BOOLEAN
    );

    if (session_status() === PHP_SESSION_NONE) {
        ini_set('session.use_strict_mode', '1');

        ini_set('session.use_only_cookies', '1');

        ini_set(
            'session.gc_maxlifetime',
            (string) $sessionLifetime
        );

        session_name(
            $_ENV['SESSION_NAME'] ?? 'PHONE_STORE_SESSION'
        );

        session_set_cookie_params([
            'lifetime' => $sessionLifetime,
            'path' => '/',
            'secure' => $sessionSecure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        if (!session_start()) {
            throw new RuntimeException(
                'Unable to start session.'
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Security Headers
    |--------------------------------------------------------------------------
    */

    header('Content-Type: text/html; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Cache-Control: no-store, private');

    /*
    |--------------------------------------------------------------------------
    | Router Initialization
    |--------------------------------------------------------------------------
    */

    $router = new Router();

    /*
    |--------------------------------------------------------------------------
    | Public Routes
    |--------------------------------------------------------------------------
    */

    $router->get(
        '/',
        [HomeController::class, 'index']
    );

    /*
    |--------------------------------------------------------------------------
    | Public Product Routes
    |--------------------------------------------------------------------------
    */

    $router->get(
        '/products',
        [CatalogController::class, 'index']
    );

    $router->get(
        '/products/{slug:[a-z0-9-]+}',
        [ProductDetailController::class, 'show']
    );

    /*
    |--------------------------------------------------------------------------
    | Authentication Routes
    |--------------------------------------------------------------------------
    */

    $router->get(
        '/login',
        [AuthController::class, 'showLogin']
    );

    $router->post(
        '/login',
        [AuthController::class, 'login']
    );

    $router->get(
        '/register',
        [AuthController::class, 'showRegister']
    );

    $router->post(
        '/register',
        [AuthController::class, 'register']
    );

    $router->post(
        '/logout',
        [AuthController::class, 'logout']
    );

    /*
    |--------------------------------------------------------------------------
    | Admin Dashboard Routes
    |--------------------------------------------------------------------------
    */

    $router->get(
        '/admin',
        [DashboardController::class, 'index']
    );

    /*
    |--------------------------------------------------------------------------
    | Admin Category Routes
    |--------------------------------------------------------------------------
    */

    $router->get(
        '/admin/categories',
        [CategoryController::class, 'index']
    );

    $router->get(
        '/admin/categories/create',
        [CategoryController::class, 'create']
    );

    $router->post(
        '/admin/categories/store',
        [CategoryController::class, 'store']
    );

    $router->get(
        '/admin/categories/{id:[1-9][0-9]*}/edit',
        [CategoryController::class, 'edit']
    );

    $router->post(
        '/admin/categories/{id:[1-9][0-9]*}/update',
        [CategoryController::class, 'update']
    );

    $router->post(
        '/admin/categories/{id:[1-9][0-9]*}/delete',
        [CategoryController::class, 'destroy']
    );

    /*
    |--------------------------------------------------------------------------
    | Admin Brand Routes
    |--------------------------------------------------------------------------
    */

    $router->get(
        '/admin/brands',
        [BrandController::class, 'index']
    );

    $router->get(
        '/admin/brands/create',
        [BrandController::class, 'create']
    );

    $router->post(
        '/admin/brands/store',
        [BrandController::class, 'store']
    );

    $router->get(
        '/admin/brands/{id:[1-9][0-9]*}/edit',
        [BrandController::class, 'edit']
    );

    $router->post(
        '/admin/brands/{id:[1-9][0-9]*}/update',
        [BrandController::class, 'update']
    );

    $router->post(
        '/admin/brands/{id:[1-9][0-9]*}/delete',
        [BrandController::class, 'destroy']
    );

    /*
    |--------------------------------------------------------------------------
    | Admin Product Routes
    |--------------------------------------------------------------------------
    */

    $router->get(
        '/admin/products',
        [ProductController::class, 'index']
    );

    $router->get(
        '/admin/products/create',
        [ProductController::class, 'create']
    );

    $router->post(
        '/admin/products/store',
        [ProductController::class, 'store']
    );

    $router->get(
        '/admin/products/{id:[1-9][0-9]*}/edit',
        [ProductController::class, 'edit']
    );

    $router->post(
        '/admin/products/{id:[1-9][0-9]*}/update',
        [ProductController::class, 'update']
    );

    $router->post(
        '/admin/products/{id:[1-9][0-9]*}/activate',
        [ProductController::class, 'activate']
    );

    $router->post(
        '/admin/products/{id:[1-9][0-9]*}/deactivate',
        [ProductController::class, 'deactivate']
    );

    /*
    |--------------------------------------------------------------------------
    | Admin Product Variant Routes
    |--------------------------------------------------------------------------
    */

    $router->post(
        '/admin/products/{id:[1-9][0-9]*}/variants/store',
        [ProductController::class, 'storeVariant']
    );

    $router->post(
        '/admin/products/{id:[1-9][0-9]*}/variants/{variantId:[1-9][0-9]*}/update',
        [ProductController::class, 'updateVariant']
    );

    $router->post(
        '/admin/products/{id:[1-9][0-9]*}/variants/{variantId:[1-9][0-9]*}/activate',
        [ProductController::class, 'activateVariant']
    );

    $router->post(
        '/admin/products/{id:[1-9][0-9]*}/variants/{variantId:[1-9][0-9]*}/deactivate',
        [ProductController::class, 'deactivateVariant']
    );

    /*
    |--------------------------------------------------------------------------
    | Admin Product Image Routes
    |--------------------------------------------------------------------------
    */

    $router->post(
        '/admin/products/{id:[1-9][0-9]*}/images/store',
        [ProductController::class, 'storeImages']
    );

    $router->post(
        '/admin/products/{id:[1-9][0-9]*}/images/{imageId:[1-9][0-9]*}/delete',
        [ProductController::class, 'destroyImage']
    );

    /*
    |--------------------------------------------------------------------------
    | Admin Inventory Routes
    |--------------------------------------------------------------------------
    */

    $router->get(
        '/admin/inventory',
        [InventoryController::class, 'index']
    );

    $router->get(
        '/admin/inventory/history',
        [InventoryController::class, 'history']
    );

    $router->get(
        '/admin/inventory/{id:[1-9][0-9]*}',
        [InventoryController::class, 'show']
    );

    $router->post(
        '/admin/inventory/{id:[1-9][0-9]*}/import',
        [InventoryController::class, 'importStock']
    );

    $router->post(
        '/admin/inventory/{id:[1-9][0-9]*}/export',
        [InventoryController::class, 'exportStock']
    );

    $router->post(
        '/admin/inventory/{id:[1-9][0-9]*}/adjust',
        [InventoryController::class, 'adjustStock']
    );

    /*
    |--------------------------------------------------------------------------
    | Commerce Cart Routes
    |--------------------------------------------------------------------------
    */

    $router->get(
        '/cart',
        [CartController::class, 'index']
    );

    $router->post(
        '/cart/add',
        [CartController::class, 'add']
    );

    $router->post(
        '/cart/update',
        [CartController::class, 'update']
    );

    $router->post(
        '/cart/remove',
        [CartController::class, 'remove']
    );

    $router->post(
        '/cart/clear',
        [CartController::class, 'clear']
    );

    $router->post(
        '/cart/coupon/apply',
        [CartController::class, 'applyCoupon']
    );

    $router->post(
        '/cart/coupon/remove',
        [CartController::class, 'removeCoupon']
    );

    $router->post(
        '/cart/merge',
        [CartController::class, 'merge']
    );

    $router->post(
        '/cart/merge/discard',
        [CartController::class, 'discardPending']
    );

    /*
    |--------------------------------------------------------------------------
    | Commerce Checkout Routes
    |--------------------------------------------------------------------------
    */

    $router->get(
        '/checkout',
        [CheckoutController::class, 'index']
    );

    $router->post(
        '/checkout/place-order',
        [CheckoutController::class, 'placeOrder']
    );

    $router->get(
        '/checkout/success/{id:[1-9][0-9]*}',
        [CheckoutController::class, 'success']
    );

    /*
    |--------------------------------------------------------------------------
    | Commerce VNPay Payment Routes
    |--------------------------------------------------------------------------
    */

    $router->post(
        '/payment/vnpay/create',
        [PaymentController::class, 'create']
    );

    $router->get(
        '/payment/vnpay/return',
        [PaymentController::class, 'vnpayReturn']
    );

    $router->get(
        '/payment/vnpay/ipn',
        [PaymentController::class, 'vnpayIpn']
    );

    /*
    |--------------------------------------------------------------------------
    | Commerce Customer Order Routes
    |--------------------------------------------------------------------------
    */

    $router->get(
        '/orders',
        [OrderController::class, 'index']
    );

    $router->get(
        '/orders/{id:[1-9][0-9]*}',
        [OrderController::class, 'show']
    );

    $router->post(
        '/orders/{id:[1-9][0-9]*}/cancel',
        [OrderController::class, 'cancel']
    );

    /*
    |--------------------------------------------------------------------------
    | Commerce Admin Order Routes
    |--------------------------------------------------------------------------
    */

    $router->get(
        '/admin/orders',
        [AdminOrderController::class, 'index']
    );

    $router->get(
        '/admin/orders/{id:[1-9][0-9]*}',
        [AdminOrderController::class, 'show']
    );

    $router->post(
        '/admin/orders/{id:[1-9][0-9]*}/confirm',
        [AdminOrderController::class, 'confirm']
    );

    $router->post(
        '/admin/orders/{id:[1-9][0-9]*}/ship',
        [AdminOrderController::class, 'ship']
    );

    $router->post(
        '/admin/orders/{id:[1-9][0-9]*}/complete',
        [AdminOrderController::class, 'complete']
    );

    $router->post(
        '/admin/orders/{id:[1-9][0-9]*}/cancel',
        [AdminOrderController::class, 'cancel']
    );

    /*
    |--------------------------------------------------------------------------
    | Commerce Admin Coupon Routes
    |--------------------------------------------------------------------------
    */

    $router->get(
        '/admin/coupons',
        [AdminCouponController::class, 'index']
    );

    $router->get(
        '/admin/coupons/create',
        [AdminCouponController::class, 'create']
    );

    $router->post(
        '/admin/coupons/store',
        [AdminCouponController::class, 'store']
    );

    $router->get(
        '/admin/coupons/{id:[1-9][0-9]*}/edit',
        [AdminCouponController::class, 'edit']
    );

    $router->post(
        '/admin/coupons/{id:[1-9][0-9]*}/update',
        [AdminCouponController::class, 'update']
    );

    $router->post(
        '/admin/coupons/{id:[1-9][0-9]*}/activate',
        [AdminCouponController::class, 'activate']
    );

    $router->post(
        '/admin/coupons/{id:[1-9][0-9]*}/deactivate',
        [AdminCouponController::class, 'deactivate']
    );

    $router->get(
        '/admin/coupons/{id:[1-9][0-9]*}/usages',
        [AdminCouponController::class, 'usages']
    );

    /*
    |--------------------------------------------------------------------------
    | Commerce Customer Address Routes
    |--------------------------------------------------------------------------
    */

    $router->get(
        '/addresses',
        [AddressController::class, 'index']
    );

    $router->get(
        '/addresses/create',
        [AddressController::class, 'create']
    );

    $router->post(
        '/addresses/store',
        [AddressController::class, 'store']
    );

    $router->get(
        '/addresses/{id:[1-9][0-9]*}/edit',
        [AddressController::class, 'edit']
    );

    $router->post(
        '/addresses/{id:[1-9][0-9]*}/update',
        [AddressController::class, 'update']
    );

    $router->post(
        '/addresses/{id:[1-9][0-9]*}/delete',
        [AddressController::class, 'delete']
    );

    /*
    |--------------------------------------------------------------------------
    | Development Routes
    |--------------------------------------------------------------------------
    */

    if ($environment === 'local') {
        $router->get(
            '/test/database',
            static function (): string {
                $pdo = Database::getConnection();

                $result = $pdo
                    ->query('SELECT 1')
                    ->fetchColumn();

                if ((int) $result !== 1) {
                    throw new RuntimeException(
                        'Database test failed.'
                    );
                }

                return 'Database connection successful!';
            }
        );

        $router->get(
            '/test/router/{id:\d+}',
            static function (string $id): string {
                return 'Router parameter: ' . $id;
            }
        );

        $router->get(
            '/test/session',
            static function (): string {
                $_SESSION['test_count'] =
                    (int) ($_SESSION['test_count'] ?? 0) + 1;

                return 'Session count: '
                    . $_SESSION['test_count'];
            }
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Dispatch HTTP Request
    |--------------------------------------------------------------------------
    */

    $router->dispatch(
        $_SERVER['REQUEST_METHOD'] ?? 'GET',
        $_SERVER['REQUEST_URI'] ?? '/'
    );
} catch (Throwable $exception) {
    /*
    |--------------------------------------------------------------------------
    | Global Exception Handler
    |--------------------------------------------------------------------------
    */

    error_log(
        '[Application] '
            . get_class($exception)
            . ' at '
            . $exception->getFile()
            . ':'
            . $exception->getLine()
    );

    if (!headers_sent()) {
        http_response_code(500);

        header(
            'Content-Type: text/plain; charset=utf-8'
        );
    }

    echo '500 - Internal Server Error';

    if (
        $debug
        && ($_ENV['APP_ENV'] ?? 'production') === 'local'
    ) {
        echo PHP_EOL;

        echo get_class($exception);

        echo PHP_EOL;

        echo $exception->getFile();

        echo ':';

        echo $exception->getLine();
    }
}
