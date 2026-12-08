<?php

declare(strict_types=1);

use App\Core\Database;
use App\Core\Router;
use App\Core\Controller;
use App\Core\View;
use Dotenv\Dotenv;

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Forbidden');
}

ob_start();

require dirname(__DIR__) . '/vendor/autoload.php';

Dotenv::createImmutable(dirname(__DIR__))->load();

$passed = 0;
$failed = 0;

function test(
    string $name,
    callable $callback
): void {
    global $passed, $failed;

    try {
        if ($callback() !== true) {
            throw new RuntimeException(
                'Unexpected test result.'
            );
        }

        $passed++;

        echo '[PASS] ' . $name . PHP_EOL;
    } catch (Throwable $exception) {
        $failed++;

        echo '[FAIL] ' . $name . PHP_EOL;
        echo '       Error: '
            . get_class($exception)
            . PHP_EOL;
    }
}

function captureOutput(callable $callback): string
{
    $level = ob_get_level();

    ob_start();

    try {
        $callback();

        return (string) ob_get_clean();
    } finally {
        while (ob_get_level() > $level) {
            ob_end_clean();
        }
    }
}

/*
|--------------------------------------------------------------------------
| Core MVC Tests
|--------------------------------------------------------------------------
*/

echo PHP_EOL;
echo '========================================' . PHP_EOL;
echo '       PHONE STORE - CORE TEST          ' . PHP_EOL;
echo '========================================' . PHP_EOL;
echo PHP_EOL;

test('01. PHP version >= 8.2', function (): bool {
    return PHP_VERSION_ID >= 80200;
});

test('02. PDO MySQL extension', function (): bool {
    return extension_loaded('pdo_mysql');
});

test('03. Composer PSR-4 autoload', function (): bool {
    return class_exists(Database::class)
        && class_exists(Router::class)
        && class_exists(Controller::class)
        && class_exists(View::class);
});

test('04. FastRoute library', function (): bool {
    return function_exists('FastRoute\simpleDispatcher');
});

test('05. Environment configuration', function (): bool {
    foreach (
        [
            'DB_HOST',
            'DB_DATABASE',
            'DB_USERNAME',
        ] as $key
    ) {
        if (empty($_ENV[$key])) {
            return false;
        }
    }

    return true;
});

test('06. Database connection', function (): bool {
    return Database::getConnection() instanceof PDO;
});

test('07. Database SELECT 1', function (): bool {
    $result = Database::getConnection()
        ->query('SELECT 1')
        ->fetchColumn();

    return (int) $result === 1;
});

test('08. Database singleton', function (): bool {
    return Database::getConnection()
        === Database::getConnection();
});

test('09. Database schema - 24 required tables', function (): bool {
    $expected = [
        'roles',
        'users',
        'addresses',
        'password_resets',
        'categories',
        'brands',
        'products',
        'product_variants',
        'product_images',
        'inventory_transactions',
        'carts',
        'cart_items',
        'coupons',
        'orders',
        'order_items',
        'payments',
        'coupon_usages',
        'order_status_histories',
        'banners',
        'wishlists',
        'reviews',
        'contacts',
        'pages',
        'settings',
    ];

    $actual = Database::getConnection()
        ->query('SHOW TABLES')
        ->fetchAll(PDO::FETCH_COLUMN);

    $missing = array_diff($expected, $actual);

    if ($missing !== []) {
        echo '       Missing tables: '
            . implode(', ', $missing)
            . PHP_EOL;

        return false;
    }

    return true;
});

test('10. Router GET request', function (): bool {
    $router = new Router();

    $router->get('/', fn() => 'HOME_OK');

    $output = captureOutput(
        fn() => $router->dispatch('GET', '/')
    );

    return $output === 'HOME_OK';
});

test('11. Router POST request', function (): bool {
    $router = new Router();

    $router->post('/login', fn() => 'POST_OK');

    $output = captureOutput(
        fn() => $router->dispatch('POST', '/login')
    );

    return $output === 'POST_OK';
});

test('12. Router URL parameter', function (): bool {
    $router = new Router();

    $router->get(
        '/products/{id:\d+}',
        fn($id) => 'ID:' . $id
    );

    $output = captureOutput(
        fn() => $router->dispatch('GET', '/products/15')
    );

    return $output === 'ID:15';
});

test('13. Router query string', function (): bool {
    $router = new Router();

    $router->get('/products', fn() => 'PRODUCTS_OK');

    $output = captureOutput(
        fn() => $router->dispatch(
            'GET',
            '/products?page=2'
        )
    );

    return $output === 'PRODUCTS_OK';
});

test('14. Router HTTP 404', function (): bool {
    $router = new Router();

    $router->get('/', fn() => 'HOME');

    $output = captureOutput(
        fn() => $router->dispatch('GET', '/unknown')
    );

    $status = http_response_code();

    http_response_code(200);

    return $status === 404
        && $output === '404 - Page Not Found';
});

test('15. Router HTTP 405', function (): bool {
    $router = new Router();

    $router->post('/login', fn() => 'LOGIN');

    $output = captureOutput(
        fn() => $router->dispatch('GET', '/login')
    );

    $status = http_response_code();

    http_response_code(200);

    return $status === 405
        && $output === '405 - Method Not Allowed';
});

test('16. Controller abstract class', function (): bool {
    $reflection = new ReflectionClass(Controller::class);

    return $reflection->isAbstract();
});



class CoreTestController extends Controller
{
    public function getTestInput(): mixed
    {
        return $this->input('test_name');
    }
}

test('17. Controller input method', function (): bool {
    $_POST['test_name'] = 'Minh';

    try {
        $controller = new CoreTestController();

        return $controller->getTestInput() === 'Minh';
    } finally {
        unset($_POST['test_name']);
    }
});



test('18. View HTML escaping', function (): bool {
    return View::escape('<script>')
        === '&lt;script&gt;';
});

test('19. View null escaping', function (): bool {
    return View::escape(null) === '';
});

test('20. View path traversal protection', function (): bool {
    try {
        View::render('../../.env');
    } catch (InvalidArgumentException $exception) {
        return true;
    }

    return false;
});

test('21. View missing template handling', function (): bool {
    try {
        View::render('__core_test_missing_template__');
    } catch (RuntimeException $exception) {
        return true;
    }

    return false;
});

test('22. Front Controller exists', function (): bool {
    return is_file(
        dirname(__DIR__) . '/public/index.php'
    );
});

test('23. Apache configuration exists', function (): bool {
    return is_file(
        dirname(__DIR__) . '/public/.htaccess'
    );
});

ob_end_flush();

/*
|--------------------------------------------------------------------------
| Test Summary
|--------------------------------------------------------------------------
*/

$total = $passed + $failed;

echo PHP_EOL;
echo '========================================' . PHP_EOL;
echo 'Total tests : ' . $total . PHP_EOL;
echo 'Passed      : ' . $passed . PHP_EOL;
echo 'Failed      : ' . $failed . PHP_EOL;
echo '========================================' . PHP_EOL;

if ($failed === 0) {
    echo 'CORE MVC TEST PASSED!' . PHP_EOL;
    exit(0);
}

echo 'CORE MVC TEST FAILED!' . PHP_EOL;

exit(1);
