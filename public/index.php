<?php

declare(strict_types=1);

use App\Controllers\AuthController;
use App\Controllers\BrandController;
use App\Controllers\CatalogController;
use App\Controllers\CategoryController;
use App\Controllers\InventoryController;
use App\Controllers\ProductController;
use App\Controllers\ProductDetailController;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\Router;
use App\Core\Session;
use App\Core\View;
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

    // Temporary homepage for authentication testing.
    $router->get('/', static function (): string {
        $user = Auth::user();

        $success = Session::getFlash('success');

        $html = '<!DOCTYPE html>';
        $html .= '<html lang="vi">';
        $html .= '<head>';
        $html .= '<meta charset="UTF-8">';
        $html .= '<meta name="viewport" ';
        $html .= 'content="width=device-width, initial-scale=1">';
        $html .= '<title>PhoneStore - Trang chủ</title>';
        $html .= '</head>';
        $html .= '<body>';

        $html .= '<h1>PhoneStore</h1>';
        $html .= '<p>Phone Store - MVC Core is running!</p>';
        $html .= '<p>';
        $html .= '<a href="/products">Xem danh sách điện thoại</a>';
        $html .= '</p>';

        if (is_string($success) && $success !== '') {
            $html .= '<p role="status">';
            $html .= View::escape($success);
            $html .= '</p>';
        }

        if ($user === null) {
            $html .= '<p>Bạn chưa đăng nhập.</p>';

            $html .= '<a href="/login">Đăng nhập</a>';
            $html .= ' | ';
            $html .= '<a href="/register">Đăng ký</a>';
        } else {
            $html .= '<p>Xin chào, ';
            $html .= View::escape($user['name']);
            $html .= '!</p>';

            $html .= '<p>Email: ';
            $html .= View::escape($user['email']);
            $html .= '</p>';

            $html .= '<p>Vai trò: ';
            $html .= Auth::isAdmin()
                ? 'Admin'
                : 'Customer';
            $html .= '</p>';

            if (Auth::isAdmin()) {
                $html .= '<p>';
                $html .= '<a href="/admin">Trang quản trị</a>';
                $html .= '</p>';
            }

            $html .= '<form action="/logout" method="POST">';

            $html .= Csrf::field();

            $html .= '<button type="submit">';
            $html .= 'Đăng xuất';
            $html .= '</button>';

            $html .= '</form>';
        }

        $html .= '</body>';
        $html .= '</html>';

        return $html;
    });


    /*
    |--------------------------------------------------------------------------
    | Public Product Routes
    |--------------------------------------------------------------------------
    */

    // Product catalog, search and filters.
    $router->get(
        '/products',
        [CatalogController::class, 'index']
    );

    // Product detail and variant selection.
    $router->get(
        '/products/{slug:[a-z0-9-]+}',
        [ProductDetailController::class, 'show']
    );

    /*
    |--------------------------------------------------------------------------
    | Authentication Routes
    |--------------------------------------------------------------------------
    */

    // Display login form.
    $router->get(
        '/login',
        [AuthController::class, 'showLogin']
    );

    // Handle login request.
    $router->post(
        '/login',
        [AuthController::class, 'login']
    );

    // Display registration form.
    $router->get(
        '/register',
        [AuthController::class, 'showRegister']
    );

    // Handle registration request.
    $router->post(
        '/register',
        [AuthController::class, 'register']
    );

    // Handle logout request.
    $router->post(
        '/logout',
        [AuthController::class, 'logout']
    );

    /*
    |--------------------------------------------------------------------------
    | Admin Routes
    |--------------------------------------------------------------------------
    */

    // Temporary protected admin page.
    $router->get('/admin', static function (): string {
        Auth::requireAdmin();

        $user = Auth::user();

        $success = Session::getFlash('success');

        $html = '<!DOCTYPE html>';
        $html .= '<html lang="vi">';
        $html .= '<head>';
        $html .= '<meta charset="UTF-8">';
        $html .= '<meta name="viewport" ';
        $html .= 'content="width=device-width, initial-scale=1">';
        $html .= '<title>PhoneStore - Admin</title>';
        $html .= '</head>';
        $html .= '<body>';

        $html .= '<h1>Admin Dashboard</h1>';

        if (is_string($success) && $success !== '') {
            $html .= '<p role="status">';
            $html .= View::escape($success);
            $html .= '</p>';
        }

        $html .= '<p>Xin chào quản trị viên, ';
        $html .= View::escape($user['name'] ?? '');
        $html .= '!</p>';

        $html .= '<p>Admin access granted.</p>';

        $html .= '<h2>Quản lý cửa hàng</h2>';

        $html .= '<ul>';

        $html .= '<li>';
        $html .= '<a href="/admin/categories">Quản lý danh mục</a>';
        $html .= '</li>';

        $html .= '<li>';
        $html .= '<a href="/admin/brands">Quản lý thương hiệu</a>';
        $html .= '</li>';

        $html .= '<li>';
        $html .= '<a href="/admin/products">Quản lý sản phẩm</a>';
        $html .= '</li>';

        $html .= '<li>';
        $html .= '<a href="/admin/inventory">Quản lý tồn kho</a>';
        $html .= '</li>';

        $html .= '<li>';
        $html .= '<a href="/admin/inventory/history">Lịch sử kho</a>';
        $html .= '</li>';

        $html .= '</ul>';

        $html .= '<p>';
        $html .= '<a href="/">Về trang chủ</a>';
        $html .= '</p>';

        $html .= '<form action="/logout" method="POST">';

        $html .= Csrf::field();

        $html .= '<button type="submit">';
        $html .= 'Đăng xuất';
        $html .= '</button>';

        $html .= '</form>';

        $html .= '</body>';
        $html .= '</html>';

        return $html;
    });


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

    // Inventory overview.
    $router->get(
        '/admin/inventory',
        [InventoryController::class, 'index']
    );

    // Inventory transaction history.
    $router->get(
        '/admin/inventory/history',
        [InventoryController::class, 'history']
    );

    // Variant inventory detail.
    $router->get(
        '/admin/inventory/{id:[1-9][0-9]*}',
        [InventoryController::class, 'show']
    );

    // Import stock.
    $router->post(
        '/admin/inventory/{id:[1-9][0-9]*}/import',
        [InventoryController::class, 'importStock']
    );

    // Export stock.
    $router->post(
        '/admin/inventory/{id:[1-9][0-9]*}/export',
        [InventoryController::class, 'exportStock']
    );

    // Adjust stock.
    $router->post(
        '/admin/inventory/{id:[1-9][0-9]*}/adjust',
        [InventoryController::class, 'adjustStock']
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
