<?php

declare(strict_types=1);

use App\Core\Database;
use App\Core\Router;
use Dotenv\Dotenv;

/*
|--------------------------------------------------------------------------
| Application Configuration
|--------------------------------------------------------------------------
*/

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
    | Environment Variables
    |--------------------------------------------------------------------------
    */

    $dotenv = Dotenv::createImmutable(BASE_PATH);

    $dotenv->load();

    $debug = filter_var(
        $_ENV['APP_DEBUG'] ?? false,
        FILTER_VALIDATE_BOOLEAN
    );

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

    /*
    |--------------------------------------------------------------------------
    | Router Initialization
    |--------------------------------------------------------------------------
    */

    $router = new Router();

    /*
    |--------------------------------------------------------------------------
    | Temporary Routes
    |--------------------------------------------------------------------------
    */

    $router->get('/', static function (): string {
        return 'Phone Store - MVC Core is running!';
    });

    if (($_ENV['APP_ENV'] ?? 'production') === 'local') {
        $router->get('/test/database', static function (): string {
            $pdo = Database::getConnection();

            $result = $pdo->query('SELECT 1')->fetchColumn();

            if ((int) $result !== 1) {
                throw new RuntimeException(
                    'Database test failed.'
                );
            }

            return 'Database connection successful!';
        });

        $router->get(
            '/test/router/{id:\d+}',
            static function (string $id): string {
                return 'Router parameter: ' . $id;
            }
        );

        $router->get('/test/session', static function (): string {
            $_SESSION['test_count'] =
                (int) ($_SESSION['test_count'] ?? 0) + 1;

            return 'Session count: ' . $_SESSION['test_count'];
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Dispatch Request
    |--------------------------------------------------------------------------
    */

    $router->dispatch(
        $_SERVER['REQUEST_METHOD'] ?? 'GET',
        $_SERVER['REQUEST_URI'] ?? '/'
    );
} catch (Throwable $exception) {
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

        header('Content-Type: text/plain; charset=utf-8');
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
