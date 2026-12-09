<?php

declare(strict_types=1);

use App\Core\Database;
use Dotenv\Dotenv;

/*
|--------------------------------------------------------------------------
| 01. CLI and Database Safety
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

error_reporting(E_ALL);

$startedAt = microtime(true);
$root = dirname(__DIR__);

$results = [];

$preflightPassed = 0;
$preflightFailed = 0;

$fatal = false;

$expectedDatabase = 'djsxenrahosting_Nhom4_Duan1';

/*
|--------------------------------------------------------------------------
| 02. Test Suite Configuration
|--------------------------------------------------------------------------
*/

$suites = [
    [
        'name' => 'Core',
        'file' => 'core_test.php',
        'arguments' => [],
        'marker' => 'CORE MVC TEST PASSED!',
        'minimum' => 23,
    ],

    [
        'name' => 'Authentication',
        'file' => 'auth_test.php',
        'arguments' => [],
        'marker' => 'AUTHENTICATION TEST PASSED!',
        'minimum' => 50,
    ],

    [
        'name' => 'Product & Inventory',
        'file' => 'product_test.php',
        'arguments' => ['--allow-db-write'],
        'marker' => 'PRODUCT AND INVENTORY TEST PASSED!',
        'minimum' => 89,
    ],

    [
        'name' => 'Commerce',
        'file' => 'commerce_test.php',
        'arguments' => ['--allow-db-write'],
        'marker' => 'COMMERCE INTEGRATION TEST PASSED!',
        'minimum' => 152,
    ],

    /*
    |--------------------------------------------------------------------------
    | DASH.05.03 - Dashboard Test Suite
    |--------------------------------------------------------------------------
    |
    | Dashboard tests use a read-only transaction.
    | No --allow-db-write argument is required.
    |
    | The number of assertions may increase depending
    | on recent orders and inventory alert records.
    |
    */

    [
        'name' => 'Admin Dashboard',
        'file' => 'dashboard_test.php',
        'arguments' => [],
        'marker' => 'ALL DASHBOARD TESTS PASSED',
        'minimum' => 131,
        'required_markers' => [
            'Database mode: READ ONLY',
            'No database records were modified.',
        ],
        'allow_skips' => false,
    ],

    [
        'name' => 'HTTP & Security',
        'file' => 'http_security_test.php',
        'arguments' => ['--allow-db-write'],
        'marker' => [
            'HTTP SECURITY TEST PASSED!',
            'EXECUTED HTTP SECURITY CHECKS PASSED',
        ],
        'minimum' => 135,
    ],
];

/*
|--------------------------------------------------------------------------
| 03. Output Helpers
|--------------------------------------------------------------------------
*/

function section(string $title): void
{
    echo PHP_EOL;
    echo str_repeat('=', 75) . PHP_EOL;
    echo $title . PHP_EOL;
    echo str_repeat('=', 75) . PHP_EOL;
}

function preflight(
    string $name,
    bool $condition
): void {
    global $preflightPassed, $preflightFailed;

    if ($condition) {
        $preflightPassed++;

        echo '[PASS] ' . $name . PHP_EOL;

        return;
    }

    $preflightFailed++;

    echo '[FAIL] ' . $name . PHP_EOL;

    throw new RuntimeException(
        'Preflight failed: ' . $name
    );
}

/*
|--------------------------------------------------------------------------
| 04. Independent PHP Process Runner
|--------------------------------------------------------------------------
*/

final class ProcessRunner
{
    public function __construct(
        private readonly string $workingDirectory
    ) {}

    public function run(array $arguments): array
    {
        $startedAt = microtime(true);

        /*
         * Temporary files prevent stdout/stderr
         * pipe deadlocks on Windows.
         */

        $stdout = tmpfile();
        $stderr = tmpfile();

        if ($stdout === false || $stderr === false) {
            if (is_resource($stdout)) {
                fclose($stdout);
            }

            if (is_resource($stderr)) {
                fclose($stderr);
            }

            throw new RuntimeException(
                'Cannot create temporary output files.'
            );
        }

        $process = null;

        try {
            $command = array_merge(
                [PHP_BINARY],
                $arguments
            );

            $descriptors = [
                0 => ['pipe', 'r'],
                1 => $stdout,
                2 => $stderr,
            ];

            $process = proc_open(
                $command,
                $descriptors,
                $pipes,
                $this->workingDirectory,
                null,
                [
                    'bypass_shell' => true,
                ]
            );

            if (!is_resource($process)) {
                throw new RuntimeException(
                    'Unable to start PHP process.'
                );
            }

            /*
             * Child processes do not require input.
             */

            fclose($pipes[0]);

            $exitCode = proc_close($process);

            $process = null;

            rewind($stdout);
            rewind($stderr);

            $output = stream_get_contents($stdout);
            $errors = stream_get_contents($stderr);

            if ($output === false || $errors === false) {
                throw new RuntimeException(
                    'Cannot read process output.'
                );
            }

            return [
                'exit_code' => $exitCode,
                'stdout' => $output,
                'stderr' => $errors,
                'duration' =>
                microtime(true) - $startedAt,
            ];
        } finally {
            if (is_resource($process)) {
                proc_close($process);
            }

            fclose($stdout);
            fclose($stderr);
        }
    }
}

/*
|--------------------------------------------------------------------------
| 05. Test Summary Parser
|--------------------------------------------------------------------------
*/

final class TestSummary
{
    private static function readNumber(
        string $output,
        string $label
    ): ?int {
        $pattern = '/^'
            . preg_quote($label, '/')
            . '\s*:\s*(\d+)\s*$/mi';

        if (
            preg_match_all(
                $pattern,
                $output,
                $matches
            ) < 1
        ) {
            return null;
        }

        return (int) end($matches[1]);
    }

    private static function hasMarker(
        string $output,
        string|array $markers
    ): bool {
        foreach ((array) $markers as $marker) {
            if (str_contains($output, $marker)) {
                return true;
            }
        }

        return false;
    }

    /*
    |--------------------------------------------------------------------------
    | Required Markers
    |--------------------------------------------------------------------------
    |
    | Unlike the success marker, every required
    | marker must appear in the output.
    |
    */

    private static function hasRequiredMarkers(
        string $output,
        array $markers
    ): bool {
        foreach ($markers as $marker) {
            if (!str_contains($output, $marker)) {
                return false;
            }
        }

        return true;
    }

    public static function parse(
        array $suite,
        array $process
    ): array {
        $output = $process['stdout'];

        $passed = self::readNumber(
            $output,
            'Passed'
        );

        $failed = self::readNumber(
            $output,
            'Failed'
        );

        $skipped = self::readNumber(
            $output,
            'Skipped'
        ) ?? 0;

        $hasSuccessMarker = self::hasMarker(
            $output,
            $suite['marker']
        );

        $hasRequiredMarkers =
            self::hasRequiredMarkers(
                $output,
                $suite['required_markers'] ?? []
            );

        $hasFatalError = preg_match(
            '/^Fatal error\s*:\s*YES\s*$/mi',
            $output
        ) === 1;

        $hasCleanupError = preg_match(
            '/^[^\r\n]*Cleanup[^\r\n]*:\s*FAIL\s*$/mi',
            $output
        ) === 1;

        $hasErrorLine = preg_match(
            '/^\[(?:FATAL|ERROR|FAIL)\]/mi',
            $output
        ) === 1;

        $validSummary =
            $passed !== null
            && $failed !== null;

        $allowSkips = $suite['allow_skips'] ?? true;

        $validSkips =
            $allowSkips || $skipped === 0;

        /*
         * Dashboard test reports Total instead of
         * Executed or Total checks.
         */

        if ($suite['file'] === 'dashboard_test.php') {
            $total = self::readNumber(
                $output,
                'Total'
            );

            $validSummary =
                $validSummary
                && $total !== null
                && $total === ($passed + $failed);
        }

        $success =
            $process['exit_code'] === 0
            && $validSummary
            && $hasSuccessMarker
            && $hasRequiredMarkers
            && $validSkips
            && $passed >= $suite['minimum']
            && $failed === 0
            && !$hasFatalError
            && !$hasCleanupError
            && !$hasErrorLine;

        return [
            'name' => $suite['name'],
            'file' => $suite['file'],
            'status' => $success ? 'PASS' : 'FAIL',
            'passed' => $passed,
            'failed' => $failed,
            'skipped' => $skipped,
            'exit_code' => $process['exit_code'],
            'duration' => $process['duration'],
            'summary_valid' => $validSummary,
            'success_marker' => $hasSuccessMarker,
            'required_markers' => $hasRequiredMarkers,
            'valid_skips' => $validSkips,
            'cleanup_error' => $hasCleanupError,
        ];
    }
}

/*
|--------------------------------------------------------------------------
| 06. Local HTTP Server Check
|--------------------------------------------------------------------------
*/

function verifyLocalServer(): bool
{
    $handle = curl_init(
        'http://localhost:8000/'
    );

    if ($handle === false) {
        return false;
    }

    try {
        curl_setopt_array($handle, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_PROXY => '',
            CURLOPT_PROTOCOLS => CURLPROTO_HTTP,
        ]);

        $body = curl_exec($handle);

        $status = (int) curl_getinfo(
            $handle,
            CURLINFO_HTTP_CODE
        );

        return is_string($body)
            && $status === 200
            && str_contains(
                $body,
                'id="home-hero-title"'
            )
            && str_contains(
                $body,
                'id="home-latest-products"'
            );
    } finally {
        curl_close($handle);
    }
}

/*
|--------------------------------------------------------------------------
| 07. Fresh Database Connection
|--------------------------------------------------------------------------
|
| Create an independent PDO connection instead of
| reusing the Database singleton after long-running
| test suites.
|
*/

function createFreshDatabaseConnection(
    string $root
): PDO {
    $config = require $root . '/config/database.php';

    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=%s',
        $config['host'],
        $config['port'],
        $config['database'],
        $config['charset']
    );

    $options = $config['options'];

    $options[PDO::ATTR_PERSISTENT] = false;

    return new PDO(
        $dsn,
        $config['username'],
        $config['password'],
        $options
    );
}

/*
|--------------------------------------------------------------------------
| 08. Main Acceptance Test
|--------------------------------------------------------------------------
*/

try {
    section(
        'PHONE STORE - SYSTEM ACCEPTANCE TEST'
    );

    echo 'Scope: M01 - M04 and M05 Dashboard';
    echo PHP_EOL;

    echo 'PHP: ' . PHP_VERSION . PHP_EOL;

    echo 'Started: ' . date('Y-m-d H:i:s');
    echo PHP_EOL;

    /*
    |--------------------------------------------------------------------------
    | A. Runtime Environment
    |--------------------------------------------------------------------------
    */

    section('A. RUNTIME ENVIRONMENT');

    preflight(
        'PHP version >= 8.2',
        PHP_VERSION_ID >= 80200
    );

    preflight(
        'PDO MySQL available',
        extension_loaded('pdo_mysql')
    );

    preflight(
        'cURL available',
        extension_loaded('curl')
    );

    preflight(
        'OpenSSL available',
        extension_loaded('openssl')
    );

    preflight(
        'mbstring available',
        extension_loaded('mbstring')
    );

    preflight(
        'Fileinfo available',
        extension_loaded('fileinfo')
    );

    preflight(
        'GD available',
        extension_loaded('gd')
    );

    preflight(
        'proc_open available',
        function_exists('proc_open')
    );

    /*
    |--------------------------------------------------------------------------
    | B. Project Structure
    |--------------------------------------------------------------------------
    */

    section('B. PROJECT STRUCTURE');

    foreach (
        [
            'app/Core',
            'app/Controllers',
            'app/Models',
            'app/Services',
            'app/Views',
            'config',
            'public',
            'tests',
            'vendor',
        ] as $directory
    ) {
        preflight(
            'Directory exists: ' . $directory,
            is_dir($root . '/' . $directory)
        );
    }

    foreach (
        [
            'composer.json',
            'composer.lock',
            'vendor/autoload.php',
            '.env',
            '.env.example',
            '.gitignore',
            'config/database.php',
            'public/index.php',
            'public/.htaccess',

            'app/Core/Database.php',
            'app/Core/Router.php',
            'app/Core/Controller.php',
            'app/Core/View.php',
            'app/Core/Auth.php',
            'app/Core/Session.php',
            'app/Core/Csrf.php',
            'app/Core/Validator.php',

            'app/Controllers/HomeController.php',

            'app/Models/Dashboard.php',

            'app/Views/layouts/main.php',
            'app/Views/layouts/admin.php',
            'app/Views/home/index.php',
            'app/Views/admin/dashboard/index.php',

            'app/Services/CartService.php',
            'app/Services/CheckoutService.php',
            'app/Services/OrderService.php',
            'app/Services/VNPayService.php',

        ] as $file
    ) {
        preflight(
            'File exists: ' . $file,
            is_file($root . '/' . $file)
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Dashboard Controller Structure
    |--------------------------------------------------------------------------
    */

    $dashboardControllers = [
        'app/Controllers/AdminDashboardController.php'
        => 'App\\Controllers\\AdminDashboardController',

        'app/Controllers/Admin/DashboardController.php'
        => 'App\\Controllers\\Admin\\DashboardController',
    ];

    $dashboardControllerClass = null;

    foreach (
        $dashboardControllers as $file => $class
    ) {
        if (is_file($root . '/' . $file)) {
            $dashboardControllerClass = $class;

            break;
        }
    }

    preflight(
        'Dashboard controller file exists',
        $dashboardControllerClass !== null
    );

    /*
    |--------------------------------------------------------------------------
    | Verify All Test Suite Files
    |--------------------------------------------------------------------------
    */

    foreach ($suites as $suite) {
        preflight(
            'Test suite exists: ' . $suite['file'],
            is_file(
                $root
                    . '/tests/'
                    . $suite['file']
            )
        );
    }

    /*
    |--------------------------------------------------------------------------
    | C. Composer and PSR-4
    |--------------------------------------------------------------------------
    */

    section('C. COMPOSER AND PSR-4');

    $composerContent = file_get_contents(
        $root . '/composer.json'
    );

    preflight(
        'composer.json readable',
        is_string($composerContent)
    );

    $composer = json_decode(
        $composerContent,
        true,
        512,
        JSON_THROW_ON_ERROR
    );

    $psr4 =
        $composer['autoload']['psr-4']['App\\']
        ?? null;

    preflight(
        'PSR-4 App namespace maps to app/',
        $psr4 === 'app/'
            || $psr4 === ['app/']
    );

    preflight(
        'FastRoute dependency declared',
        isset(
            $composer['require']['nikic/fast-route']
        )
    );

    preflight(
        'PHP Dotenv dependency declared',
        isset(
            $composer['require']['vlucas/phpdotenv']
        )
    );

    require $root . '/vendor/autoload.php';

    preflight(
        'Composer autoload available',
        class_exists(
            \Composer\Autoload\ClassLoader::class
        )
    );

    preflight(
        'FastRoute function available',
        function_exists(
            'FastRoute\\simpleDispatcher'
        )
    );

    foreach (
        [
            \App\Core\Database::class,
            \App\Core\Router::class,
            \App\Core\Controller::class,
            \App\Core\View::class,
            \App\Core\Auth::class,
            \App\Core\Session::class,
            \App\Core\Csrf::class,
            \App\Core\Validator::class,
            \App\Core\Upload::class,

            \App\Controllers\HomeController::class,

            \App\Models\User::class,
            \App\Models\Product::class,
            \App\Models\ProductVariant::class,
            \App\Models\InventoryTransaction::class,
            \App\Models\Address::class,
            \App\Models\Cart::class,
            \App\Models\CartItem::class,
            \App\Models\Coupon::class,
            \App\Models\CouponUsage::class,
            \App\Models\Order::class,
            \App\Models\OrderItem::class,
            \App\Models\Payment::class,
            \App\Models\OrderStatusHistory::class,

            \App\Models\Dashboard::class,

            \App\Services\CartService::class,
            \App\Services\CheckoutService::class,
            \App\Services\OrderService::class,
            \App\Services\VNPayService::class,

        ] as $class
    ) {
        preflight(
            'Autoload: ' . $class,
            class_exists($class)
        );
    }

    preflight(
        'Autoload: ' . $dashboardControllerClass,
        is_string($dashboardControllerClass)
            && class_exists($dashboardControllerClass)
    );

    preflight(
        'Dashboard controller extends MVC Controller',
        is_subclass_of(
            $dashboardControllerClass,
            \App\Core\Controller::class
        )
    );

    preflight(
        'Dashboard controller index action exists',
        method_exists(
            $dashboardControllerClass,
            'index'
        )
    );

    preflight(
        'Dashboard model getData method exists',
        method_exists(
            \App\Models\Dashboard::class,
            'getData'
        )
    );

    /*
    |--------------------------------------------------------------------------
    | D. Database Safety
    |--------------------------------------------------------------------------
    */

    section('D. DATABASE SAFETY');

    Dotenv::createImmutable($root)->load();

    preflight(
        'APP_ENV is local',
        ($_ENV['APP_ENV'] ?? '') === 'local'
    );

    date_default_timezone_set(
        $_ENV['APP_TIMEZONE']
            ?? 'Asia/Ho_Chi_Minh'
    );

    preflight(
        'Database name explicitly configured',
        ($_ENV['DB_DATABASE'] ?? '')
            === $expectedDatabase
    );

    $pdo = Database::getConnection();

    preflight(
        'Database connection successful',
        $pdo instanceof PDO
    );

    preflight(
        'Expected database selected',
        $pdo->query('SELECT DATABASE()')
            ->fetchColumn()
            === $expectedDatabase
    );

    preflight(
        'Database SELECT 1 successful',
        (int) $pdo->query('SELECT 1')
            ->fetchColumn() === 1
    );

    $requiredTables = [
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

    $statement = $pdo->prepare(
        'SELECT ENGINE
         FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE()
         AND TABLE_NAME = ?'
    );

    foreach ($requiredTables as $table) {
        $statement->execute([$table]);

        $engine = $statement->fetchColumn();

        $statement->closeCursor();

        preflight(
            'InnoDB table: ' . $table,
            is_string($engine)
                && strcasecmp($engine, 'InnoDB') === 0
        );
    }

    preflight(
        'No parent database transaction',
        !$pdo->inTransaction()
    );

    /*
     * Release local references.
     *
     * The final database check will use
     * an independent PDO connection.
     */

    $statement = null;
    $pdo = null;

    /*
    |--------------------------------------------------------------------------
    | E. Local HTTP Server
    |--------------------------------------------------------------------------
    */

    section('E. LOCAL HTTP SERVER');

    preflight(
        'PhoneStore running on localhost:8000',
        verifyLocalServer()
    );

    /*
    |--------------------------------------------------------------------------
    | F. PHP Syntax Validation
    |--------------------------------------------------------------------------
    */

    section('F. PHP SYNTAX VALIDATION');

    $runner = new ProcessRunner($root);

    $phpFiles = [];

    foreach (
        [
            'app',
            'config',
            'public',
            'tests',
        ] as $directory
    ) {
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator(
                $root . '/' . $directory,
                FilesystemIterator::SKIP_DOTS
            )
        );

        foreach ($iterator as $file) {
            if (
                !$file->isFile()
                || $file->isLink()
                || strtolower(
                    $file->getExtension()
                ) !== 'php'
            ) {
                continue;
            }

            $phpFiles[] = $file->getPathname();
        }
    }

    sort($phpFiles);

    preflight(
        'PHP source files discovered',
        count($phpFiles) > 0
    );

    foreach ($phpFiles as $file) {
        $lint = $runner->run([
            '-l',
            $file,
        ]);

        $relativePath = str_replace(
            '\\',
            '/',
            substr($file, strlen($root) + 1)
        );

        if ($lint['exit_code'] !== 0) {
            echo $lint['stdout'];
            echo $lint['stderr'];
        }

        preflight(
            'Syntax: ' . $relativePath,
            $lint['exit_code'] === 0
        );
    }

    /*
    |--------------------------------------------------------------------------
    | G. Execute All Test Suites
    |--------------------------------------------------------------------------
    */

    section('G. EXECUTE TEST SUITES');

    foreach ($suites as $index => $suite) {
        section(
            'SUITE '
                . ($index + 1)
                . '/'
                . count($suites)
                . ': '
                . strtoupper($suite['name'])
        );

        $arguments = array_merge(
            [
                $root
                    . '/tests/'
                    . $suite['file'],
            ],
            $suite['arguments']
        );

        $process = $runner->run($arguments);

        echo $process['stdout'];

        if (trim($process['stderr']) !== '') {
            echo PHP_EOL;
            echo '[STDERR]' . PHP_EOL;
            echo $process['stderr'];
        }

        $result = TestSummary::parse(
            $suite,
            $process
        );

        $results[] = $result;

        echo PHP_EOL;

        echo '[SUITE RESULT] '
            . $result['name']
            . ': '
            . $result['status']
            . PHP_EOL;

        echo 'Exit code: '
            . $result['exit_code']
            . PHP_EOL;

        printf(
            "Duration: %.2f seconds\n",
            $result['duration']
        );

        /*
        |--------------------------------------------------------------------------
        | Suite Failure Diagnostics
        |--------------------------------------------------------------------------
        */

        if ($result['status'] !== 'PASS') {
            echo PHP_EOL;
            echo '[SUITE DIAGNOSTICS]' . PHP_EOL;

            echo 'Valid summary: '
                . ($result['summary_valid']
                    ? 'YES'
                    : 'NO')
                . PHP_EOL;

            echo 'Success marker: '
                . ($result['success_marker']
                    ? 'YES'
                    : 'NO')
                . PHP_EOL;

            echo 'Required markers: '
                . ($result['required_markers']
                    ? 'YES'
                    : 'NO')
                . PHP_EOL;

            echo 'Skip policy valid: '
                . ($result['valid_skips']
                    ? 'YES'
                    : 'NO')
                . PHP_EOL;

            echo 'Cleanup error: '
                . ($result['cleanup_error']
                    ? 'YES'
                    : 'NO')
                . PHP_EOL;

            echo 'Minimum passed checks: '
                . $suite['minimum']
                . PHP_EOL;

            echo 'Actual passed checks: '
                . ($result['passed'] ?? 'N/A')
                . PHP_EOL;

            /*
             * Stop immediately on failure.
             * Do not create additional fixtures.
             */

            throw new RuntimeException(
                'Test suite failed: '
                    . $suite['name']
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | H. Final Database Check
    |--------------------------------------------------------------------------
    |
    | Open a fresh non-persistent PDO connection.
    |
    */

    section('H. FINAL DATABASE CHECK');

    $finalPdo = createFreshDatabaseConnection(
        $root
    );

    try {
        preflight(
            'Final database connection successful',
            $finalPdo instanceof PDO
        );

        preflight(
            'Final database matches expected database',
            $finalPdo->query('SELECT DATABASE()')
                ->fetchColumn()
                === $expectedDatabase
        );

        preflight(
            'Database remains reachable',
            (int) $finalPdo->query('SELECT 1')
                ->fetchColumn() === 1
        );

        preflight(
            'Final connection has no active transaction',
            !$finalPdo->inTransaction()
        );

        preflight(
            'All ' . count($suites) . ' suites executed',
            count($results) === count($suites)
        );

        preflight(
            'All ' . count($suites) . ' suites passed',
            count(
                array_filter(
                    $results,
                    static fn(array $result): bool =>
                    $result['status'] === 'PASS'
                )
            ) === count($suites)
        );
    } finally {
        $finalPdo = null;
    }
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

    /*
     * Safe database diagnostics.
     *
     * Do not print credentials, DSN or
     * the full database exception message.
     */

    if ($exception instanceof PDOException) {
        echo 'SQLSTATE: '
            . $exception->getCode()
            . PHP_EOL;

        echo 'Database driver error code: '
            . ($exception->errorInfo[1] ?? 'Unknown')
            . PHP_EOL;
    }

    if (
        get_class($exception)
        === RuntimeException::class
    ) {
        echo $exception->getMessage();
        echo PHP_EOL;
    }
}

/*
|--------------------------------------------------------------------------
| 09. Aggregate Test Results
|--------------------------------------------------------------------------
*/

section('FINAL ACCEPTANCE REPORT');

$totalPassed = 0;
$totalFailed = 0;
$totalSkipped = 0;

$suitePassed = 0;
$suiteFailed = 0;

printf(
    "%-23s %8s %8s %8s %10s\n",
    'TEST SUITE',
    'PASS',
    'FAIL',
    'SKIP',
    'STATUS'
);

echo str_repeat('-', 75) . PHP_EOL;

foreach ($suites as $index => $suite) {
    $result = $results[$index] ?? null;

    if ($result === null) {
        printf(
            "%-23s %8s %8s %8s %10s\n",
            $suite['name'],
            '-',
            '-',
            '-',
            'NOT RUN'
        );

        continue;
    }

    $totalPassed += $result['passed'] ?? 0;
    $totalFailed += $result['failed'] ?? 0;
    $totalSkipped += $result['skipped'];

    if ($result['status'] === 'PASS') {
        $suitePassed++;
    } else {
        $suiteFailed++;
    }

    printf(
        "%-23s %8s %8s %8d %10s\n",
        $result['name'],
        $result['passed'] ?? 'N/A',
        $result['failed'] ?? 'N/A',
        $result['skipped'],
        $result['status']
    );
}

echo str_repeat('-', 75) . PHP_EOL;

printf(
    "%-23s %8d %8d %8d\n",
    'TOTAL SUITE CHECKS',
    $totalPassed,
    $totalFailed,
    $totalSkipped
);

printf(
    "%-23s %8d %8d %8d\n",
    'PREFLIGHT CHECKS',
    $preflightPassed,
    $preflightFailed,
    0
);

echo str_repeat('-', 75) . PHP_EOL;

$grandPassed =
    $totalPassed + $preflightPassed;

$grandFailed =
    $totalFailed + $preflightFailed;

$executed = $grandPassed + $grandFailed;

$passRate = $executed > 0
    ? ($grandPassed / $executed) * 100
    : 0.0;

$notRun = count($suites) - count($results);

echo 'Suites passed     : '
    . $suitePassed
    . '/'
    . count($suites)
    . PHP_EOL;

echo 'Suites failed     : '
    . $suiteFailed
    . PHP_EOL;

echo 'Suites not run    : '
    . $notRun
    . PHP_EOL;

echo 'Total passed      : '
    . $grandPassed
    . PHP_EOL;

echo 'Total failed      : '
    . $grandFailed
    . PHP_EOL;

echo 'Total skipped     : '
    . $totalSkipped
    . PHP_EOL;

printf(
    "Executed pass rate: %.2f%%\n",
    $passRate
);

printf(
    "Total duration    : %.2f seconds\n",
    microtime(true) - $startedAt
);

echo 'Fatal error       : '
    . ($fatal ? 'YES' : 'NO')
    . PHP_EOL;

/*
|--------------------------------------------------------------------------
| 10. Acceptance Decision
|--------------------------------------------------------------------------
*/

$success =
    !$fatal
    && $preflightFailed === 0
    && $suiteFailed === 0
    && $notRun === 0
    && $suitePassed === count($suites)
    && $grandFailed === 0;

section('ACCEPTANCE DECISION');

if (!$success) {
    echo 'BACKEND ACCEPTANCE FAILED!';
    echo PHP_EOL;

    echo 'Review the failed suite or final check.';
    echo PHP_EOL;

    echo 'Verify database cleanup before another run.';
    echo PHP_EOL;

    exit(1);
}

if ($totalSkipped > 0) {
    echo 'BACKEND ACCEPTANCE PASSED WITH PENDING CHECKS';
    echo PHP_EOL;
} else {
    echo 'BACKEND ACCEPTANCE PASSED!';
    echo PHP_EOL;
}

echo PHP_EOL;

echo 'Scope: M01 - M04 backend and M05 Admin Dashboard.';
echo PHP_EOL;

echo 'Admin Dashboard acceptance: PASSED.';
echo PHP_EOL;

echo 'Production readiness: NOT CERTIFIED.';
echo PHP_EOL;

/*
|--------------------------------------------------------------------------
| 11. Handover Limitations
|--------------------------------------------------------------------------
*/

section('HANDOVER LIMITATIONS');

$limitations = [
    'Complete any remaining frontend views and layouts.',
    'Repeat skipped HTTP rendering checks.',
    'Verify HTTPS, Secure cookies and HSTS.',
    'Verify Apache and iNET deployment.',
    'Perform real VNPay sandbox end-to-end testing.',
    'Test concurrent checkout and inventory updates.',
    'Review payment expiry and stock restoration.',
    'Perform final frontend/backend integration.',
    'Review production security configuration.',
    'Verify dashboard responsiveness in real browsers.',
    'Review dashboard query performance with large datasets.',
];

foreach ($limitations as $index => $limitation) {
    echo ($index + 1)
        . '. '
        . $limitation
        . PHP_EOL;
}

echo PHP_EOL;

echo str_repeat('=', 75) . PHP_EOL;

echo 'M01 - M04 AND M05 DASHBOARD ACCEPTANCE COMPLETE';
echo PHP_EOL;

echo str_repeat('=', 75) . PHP_EOL;

exit(0);
