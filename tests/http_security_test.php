<?php

declare(strict_types=1);

use App\Core\Database;
use App\Core\View;
use App\Models\User;
use App\Models\Address;
use App\Models\Category;
use App\Models\Brand;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\InventoryTransaction;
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

$startedAt = microtime(true);

$passed = 0;
$failed = 0;
$skipped = 0;

$fatal = false;
$cleanupPassed = false;
$databaseVerified = false;

$pdo = null;

$baseUrl = 'http://localhost:8000';

$tag = 'M0424-' . strtoupper(
    bin2hex(random_bytes(8))
);

$fixtures = [
    'users' => [],
    'categories' => [],
    'brands' => [],
    'products' => [],
    'product_variants' => [],
];

$clients = [];

/*
|--------------------------------------------------------------------------
| Assertion Helpers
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
    global $passed, $failed;

    if ($condition) {
        $passed++;
        echo '[PASS] ' . $name . PHP_EOL;
        return;
    }

    $failed++;

    echo '[FAIL] ' . $name . PHP_EOL;
}

function skipTest(string $name, string $reason): void
{
    global $skipped;

    $skipped++;

    echo '[SKIP] ' . $name;
    echo ' - ' . $reason . PHP_EOL;
}

function requireCondition(
    bool $condition,
    string $message
): void {
    if (!$condition) {
        throw new RuntimeException($message);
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

function remember(string $table, int $id): int
{
    global $fixtures;

    requireCondition(
        isset($fixtures[$table]) && $id > 0,
        'Invalid fixture.'
    );

    $fixtures[$table][] = $id;

    return $id;
}

/*
|--------------------------------------------------------------------------
| HTTP Client
|--------------------------------------------------------------------------
*/

final class TestHttpClient
{
    private CurlHandle $handle;

    private string $baseUrl;

    private array $headers = [];

    public function __construct(string $baseUrl)
    {
        $this->baseUrl = $baseUrl;

        $handle = curl_init();

        if ($handle === false) {
            throw new RuntimeException(
                'Unable to initialize cURL.'
            );
        }

        $this->handle = $handle;

        curl_setopt_array($this->handle, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 60,
            CURLOPT_COOKIEFILE => '',
            CURLOPT_PROXY => '',
            CURLOPT_PROTOCOLS => CURLPROTO_HTTP,
            CURLOPT_USERAGENT =>
                'PhoneStore-HTTP-Security-Test/1.0',
        ]);

        curl_setopt(
            $this->handle,
            CURLOPT_HEADERFUNCTION,
            function (
                CurlHandle $handle,
                string $line
            ): int {
                $length = strlen($line);

                if (str_starts_with($line, 'HTTP/')) {
                    $this->headers = [];

                    return $length;
                }

                if (str_contains($line, ':')) {
                    [$name, $value] = explode(
                        ':',
                        $line,
                        2
                    );

                    $name = strtolower(trim($name));

                    $this->headers[$name][] =
                        trim($value);
                }

                return $length;
            }
        );
    }

    public function request(
        string $method,
        string $path,
        array $data = [],
        array $headers = []
    ): array {
        if (
            !str_starts_with($path, '/')
            || str_starts_with($path, '//')
            || str_contains($path, "\\")
            || preg_match('/[\x00-\x20\x7f]/', $path)
        ) {
            throw new InvalidArgumentException(
                'Only local request paths are allowed.'
            );
        }

        $method = strtoupper($method);

        $this->headers = [];

        curl_setopt(
            $this->handle,
            CURLOPT_URL,
            $this->baseUrl . $path
        );

        curl_setopt(
            $this->handle,
            CURLOPT_POSTFIELDS,
            null
        );

        curl_setopt(
            $this->handle,
            CURLOPT_HTTPGET,
            true
        );

        if ($method === 'POST') {
            curl_setopt(
                $this->handle,
                CURLOPT_POST,
                true
            );

            curl_setopt(
                $this->handle,
                CURLOPT_POSTFIELDS,
                http_build_query($data)
            );

            $headers[] =
                'Content-Type: application/x-www-form-urlencoded';
        }

        curl_setopt(
            $this->handle,
            CURLOPT_CUSTOMREQUEST,
            $method
        );

        curl_setopt(
            $this->handle,
            CURLOPT_HTTPHEADER,
            $headers
        );

        $body = curl_exec($this->handle);

        if ($body === false) {
            throw new RuntimeException(
                'HTTP connection failed: '
                . curl_error($this->handle)
            );
        }

        $status = (int) curl_getinfo(
            $this->handle,
            CURLINFO_HTTP_CODE
        );

        return [
            'status' => $status,
            'headers' => $this->headers,
            'body' => (string) $body,
            'location' =>
                $this->headers['location'][0] ?? null,
        ];
    }

    public function get(string $path): array
    {
        return $this->request('GET', $path);
    }

    public function post(
        string $path,
        array $data = []
    ): array {
        return $this->request(
            'POST',
            $path,
            $data
        );
    }

    public function cookies(): array
    {
        $cookies = curl_getinfo(
            $this->handle,
            CURLINFO_COOKIELIST
        );

        return is_array($cookies)
            ? $cookies
            : [];
    }

    public function sessionId(string $name): ?string
    {
        foreach ($this->cookies() as $cookie) {
            $parts = explode("\t", $cookie);

            if (
                count($parts) >= 7
                && $parts[5] === $name
            ) {
                return $parts[6];
            }
        }

        return null;
    }

    public function close(): void
    {
        curl_close($this->handle);
    }
}

/*
|--------------------------------------------------------------------------
| HTTP Test Helpers
|--------------------------------------------------------------------------
*/

function client(): TestHttpClient
{
    global $baseUrl, $clients;

    $client = new TestHttpClient($baseUrl);

    $clients[] = $client;

    return $client;
}

function expectStatus(
    string $name,
    array $response,
    int $expected
): void {
    check(
        $name
        . ' [expected '
        . $expected
        . ', actual '
        . $response['status']
        . ']',
        $response['status'] === $expected
    );
}

function expectRedirect(
    string $name,
    array $response,
    string $location,
    array $statuses = [302, 303]
): void {
    check(
        $name,
        in_array(
            $response['status'],
            $statuses,
            true
        )
        && $response['location'] === $location
    );
}

function extractCsrf(array $response): string
{
    requireCondition(
        $response['status'] === 200,
        'Cannot extract CSRF from non-200 response.'
    );

    preg_match_all(
        '/<input\b[^>]*>/i',
        $response['body'],
        $matches
    );

    foreach ($matches[0] as $input) {
        if (
            !preg_match(
                '/\bname\s*=\s*["\']_token["\']/i',
                $input
            )
        ) {
            continue;
        }

        if (
            preg_match(
                '/\bvalue\s*=\s*["\']([a-f0-9]{64})["\']/i',
                $input,
                $token
            )
        ) {
            return $token[1];
        }
    }

    throw new RuntimeException(
        'CSRF token not found in HTML.'
    );
}

function login(
    TestHttpClient $client,
    string $email,
    string $password
): array {
    $token = extractCsrf(
        $client->get('/login')
    );

    return $client->post('/login', [
        '_token' => $token,
        'email' => $email,
        'password' => $password,
    ]);
}

function cartQuantity(
    PDO $pdo,
    int $userId,
    int $variantId
): int {
    return scalar(
        $pdo,
        'SELECT COALESCE(SUM(ci.quantity), 0)
         FROM cart_items ci
         INNER JOIN carts c
             ON c.id = ci.cart_id
         WHERE c.user_id = ?
         AND ci.variant_id = ?',
        [$userId, $variantId]
    );
}

/*
|--------------------------------------------------------------------------
| Dashboard Test Helpers
|--------------------------------------------------------------------------
*/

function expectNoDashboard(
    string $name,
    array $response
): void {
    check(
        $name,
        !str_contains(
            $response['body'],
            'id="admin-dashboard"'
        )
        && !str_contains(
            $response['body'],
            'id="dashboard-revenue"'
        )
    );
}

function expectDashboardContent(
    array $response
): void {
    $dashboardSections = [
        'admin-dashboard',
        'dashboard-title',
        'dashboard-overview',
        'dashboard-revenue',
        'dashboard-order-status',
        'dashboard-order-chart',
        'dashboard-recent-orders',
        'dashboard-inventory',
        'dashboard-quick-actions',
    ];

    foreach ($dashboardSections as $sectionId) {
        check(
            'Admin dashboard section: ' . $sectionId,
            str_contains(
                $response['body'],
                'id="' . $sectionId . '"'
            )
        );
    }

    $dashboardLinks = [
        '/admin/products',
        '/admin/products/create',
        '/admin/orders',
        '/admin/inventory',
    ];

    foreach ($dashboardLinks as $path) {
        check(
            'Admin dashboard navigation: ' . $path,
            str_contains(
                $response['body'],
                'href="' . $path . '"'
            )
        );
    }

    $cacheControl = strtolower(
        implode(
            ',',
            $response['headers']['cache-control'] ?? []
        )
    );

    check(
        'Admin dashboard cache-control no-store',
        str_contains($cacheControl, 'no-store')
    );

    check(
        'Admin dashboard cache-control private',
        str_contains($cacheControl, 'private')
    );

    check(
        'Admin dashboard content type is HTML',
        str_contains(
            strtolower(
                $response['headers']['content-type'][0]
                ?? ''
            ),
            'text/html'
        )
    );

    check(
        'Legacy admin placeholder removed',
        !str_contains(
            $response['body'],
            'Admin access granted.'
        )
    );
}

/*
|--------------------------------------------------------------------------
| Scoped Database Cleanup
|--------------------------------------------------------------------------
*/

function cleanupFixtures(PDO $pdo): void
{
    global $fixtures;

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    requireCondition(
        $pdo->beginTransaction(),
        'Cannot start cleanup transaction.'
    );

    try {
        foreach ($fixtures['users'] as $userId) {
            $orderIds = query(
                $pdo,
                'SELECT id FROM orders
                 WHERE user_id = ?',
                [$userId]
            )->fetchAll(PDO::FETCH_COLUMN);

            foreach ($orderIds as $orderId) {
                foreach (
                    [
                        'coupon_usages',
                        'order_status_histories',
                        'payments',
                        'order_items',
                    ] as $table
                ) {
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
            }

            query(
                $pdo,
                'DELETE ci FROM cart_items ci
                 INNER JOIN carts c
                     ON c.id = ci.cart_id
                 WHERE c.user_id = ?',
                [$userId]
            );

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
        }

        foreach (
            [
                'product_variants',
                'products',
                'categories',
                'brands',
                'users',
            ] as $table
        ) {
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
                requireCondition(
                    scalar(
                        $pdo,
                        "SELECT COUNT(*)
                         FROM {$table}
                         WHERE id = ?",
                        [$id]
                    ) === 0,
                    'Fixture cleanup verification failed.'
                );
            }
        }

        requireCondition(
            $pdo->commit(),
            'Cleanup commit failed.'
        );

        foreach ($fixtures as $table => $ids) {
            foreach ($ids as $id) {
                requireCondition(
                    scalar(
                        $pdo,
                        "SELECT COUNT(*)
                         FROM {$table}
                         WHERE id = ?",
                        [$id]
                    ) === 0,
                    'Post-commit cleanup failed.'
                );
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
| Main Test
|--------------------------------------------------------------------------
*/

try {
    require dirname(__DIR__)
        . '/vendor/autoload.php';

    Dotenv::createImmutable(
        dirname(__DIR__)
    )->load();

    requireCondition(
        ($_ENV['APP_ENV'] ?? '') === 'local',
        'APP_ENV must be local.'
    );

    date_default_timezone_set(
        $_ENV['APP_TIMEZONE']
        ?? 'Asia/Ho_Chi_Minh'
    );

    $sessionName =
        $_ENV['SESSION_NAME']
        ?? 'PHONE_STORE_SESSION';

    echo str_repeat('=', 65) . PHP_EOL;
    echo 'PHONE STORE - HTTP SECURITY TEST' . PHP_EOL;
    echo 'Target: ' . $baseUrl . PHP_EOL;
    echo 'Fixture: ' . $tag . PHP_EOL;
    echo str_repeat('=', 65) . PHP_EOL;

    /*
    |--------------------------------------------------------------------------
    | A. Environment
    |--------------------------------------------------------------------------
    */

    section('A. ENVIRONMENT');

    requireCondition(
        PHP_VERSION_ID >= 80200,
        'PHP 8.2 or newer required.'
    );

    requireCondition(
        extension_loaded('curl'),
        'cURL extension required.'
    );

    requireCondition(
        extension_loaded('openssl'),
        'OpenSSL extension required.'
    );

    check('PHP version supported', true);
    check('cURL extension available', true);
    check('OpenSSL extension available', true);

    $guest = client();

    $home = $guest->get('/');

    requireCondition(
        $home['status'] === 200
        && str_contains(
            $home['body'],
            'id="home-hero-title"'
        )
        && str_contains(
            $home['body'],
            'id="home-latest-products"'
        ),
        'Expected local PhoneStore homepage not found.'
    );

    check('Local application available', true);

    check(
        'Homepage hero section rendered',
        str_contains(
            $home['body'],
            'id="home-hero-title"'
        )
    );

    check(
        'Homepage latest products section rendered',
        str_contains(
            $home['body'],
            'id="home-latest-products"'
        )
    );

    $response = $guest->get('/test/database');

    requireCondition(
        $response['status'] === 200
        && str_contains(
            $response['body'],
            'Database connection successful!'
        ),
        'Local database test route failed.'
    );

    check('Local database route available', true);

    $pdo = Database::getConnection();

    requireCondition(
        $pdo->query('SELECT DATABASE()')
            ->fetchColumn()
            === 'djsxenrahosting_Nhom4_Duan1',
        'Unexpected database.'
    );

    check('Expected database selected', true);

    foreach (
        [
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
            'orders',
            'order_items',
            'payments',
            'coupon_usages',
            'order_status_histories',
        ] as $table
    ) {
        $engine = query(
            $pdo,
            'SELECT ENGINE
             FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = DATABASE()
             AND TABLE_NAME = ?',
            [$table]
        )->fetchColumn();

        requireCondition(
            strcasecmp(
                (string) $engine,
                'InnoDB'
            ) === 0,
            'Missing InnoDB table: ' . $table
        );
    }

    check('Required tables use InnoDB', true);

    $databaseVerified = true;

    /*
    |--------------------------------------------------------------------------
    | B. Router and HTTP Methods
    |--------------------------------------------------------------------------
    */

    section('B. ROUTER AND HTTP METHODS');

    // Dashboard accepts GET only.

    $response = $guest->post('/admin');

    expectStatus(
        'POST admin dashboard rejected',
        $response,
        405
    );

    check(
        'Admin dashboard Allow header includes GET',
        in_array(
            'GET',
            array_map(
                'trim',
                explode(
                    ',',
                    $response['headers']['allow'][0]
                    ?? ''
                )
            ),
            true
        )
    );

    expectStatus(
        'Unknown route returns 404',
        $guest->get('/not-found-' . $tag),
        404
    );

    $response = $guest->get('/logout');

    expectStatus(
        'GET logout rejected',
        $response,
        405
    );

    check(
        'Allow header includes POST',
        in_array(
            'POST',
            array_map(
                'trim',
                explode(
                    ',',
                    $response['headers']['allow'][0]
                    ?? ''
                )
            ),
            true
        )
    );

    expectStatus(
        'GET cart mutation rejected',
        $guest->get('/cart/add'),
        405
    );

    expectStatus(
        'GET checkout mutation rejected',
        $guest->get('/checkout/place-order'),
        405
    );

    expectStatus(
        'POST VNPay IPN rejected by router',
        $guest->post('/payment/vnpay/ipn'),
        405
    );

    expectStatus(
        'Invalid order ID rejected by router',
        $guest->get('/orders/abc'),
        404
    );

    expectStatus(
        'Zero order ID rejected by router',
        $guest->get('/orders/0'),
        404
    );

    expectStatus(
        'Negative address ID rejected',
        $guest->get('/addresses/-1/edit'),
        404
    );

    $response = $guest->get(
        '/test/router/123?source=test'
    );

    check(
        'Router parameter and query string handled',
        $response['status'] === 200
        && $response['body']
            === 'Router parameter: 123'
    );

    /*
    |--------------------------------------------------------------------------
    | C. Security Headers and Cookies
    |--------------------------------------------------------------------------
    */

    section('C. SECURITY HEADERS');

    $response = $guest->get('/');

    $headers = $response['headers'];

    check(
        'X-Content-Type-Options nosniff',
        strtolower(
            $headers['x-content-type-options'][0]
            ?? ''
        ) === 'nosniff'
    );

    check(
        'X-Frame-Options SAMEORIGIN',
        strtoupper(
            $headers['x-frame-options'][0]
            ?? ''
        ) === 'SAMEORIGIN'
    );

    check(
        'Referrer-Policy configured',
        ($headers['referrer-policy'][0] ?? '')
            === 'strict-origin-when-cross-origin'
    );

    $cacheControl = strtolower(
        implode(
            ',',
            $headers['cache-control'] ?? []
        )
    );

    check(
        'Cache-Control no-store',
        str_contains($cacheControl, 'no-store')
    );

    check(
        'Cache-Control private',
        str_contains($cacheControl, 'private')
    );

    $cookieClient = client();

    $response = $cookieClient->get('/login');

    $cookieHeaders = implode(
        '; ',
        $response['headers']['set-cookie'] ?? []
    );

    check(
        'Session cookie HttpOnly',
        stripos($cookieHeaders, 'httponly') !== false
    );

    check(
        'Session cookie SameSite Lax',
        stripos(
            $cookieHeaders,
            'samesite=lax'
        ) !== false
    );

    check(
        'Session cookie path is root',
        stripos($cookieHeaders, 'path=/') !== false
    );

    skipTest(
        'Production Secure cookie and HSTS',
        'Requires HTTPS deployment.'
    );

    /*
    |--------------------------------------------------------------------------
    | D. Guest Authorization
    |--------------------------------------------------------------------------
    */

    section('D. GUEST AUTHORIZATION');

    foreach (
        [
            '/admin',
            '/admin/orders',
            '/admin/coupons',
            '/checkout',
            '/orders',
            '/addresses',
        ] as $path
    ) {
        $response = $guest->get($path);

        expectRedirect(
            'Guest denied access to ' . $path,
            $response,
            '/login'
        );

        if ($path === '/admin') {
            expectNoDashboard(
                'Guest cannot read dashboard content',
                $response
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | E. CSRF Protection
    |--------------------------------------------------------------------------
    */

    section('E. CSRF PROTECTION');

    $guestToken = extractCsrf(
        $guest->get('/login')
    );

    check(
        'CSRF token has 64 hex characters',
        strlen($guestToken) === 64
        && ctype_xdigit($guestToken)
    );

    foreach (
        [
            '/login',
            '/register',
            '/logout',
            '/cart/add',
            '/cart/update',
            '/cart/remove',
            '/cart/clear',
            '/cart/coupon/apply',
            '/cart/coupon/remove',
        ] as $path
    ) {
        expectStatus(
            'Missing CSRF rejected: ' . $path,
            $guest->post($path),
            403
        );
    }

    expectStatus(
        'Incorrect CSRF rejected',
        $guest->post('/login', [
            '_token' => str_repeat('0', 64),
        ]),
        403
    );

    expectStatus(
        'Array CSRF rejected',
        $guest->post('/login', [
            '_token' => ['invalid'],
        ]),
        403
    );

    $otherToken = extractCsrf(
        $cookieClient->get('/login')
    );

    check(
        'Different sessions have different CSRF tokens',
        $guestToken !== $otherToken
    );

    expectStatus(
        'Cross-session CSRF rejected',
        $guest->post('/login', [
            '_token' => $otherToken,
        ]),
        403
    );

    /*
    |--------------------------------------------------------------------------
    | F. Create Isolated Fixtures
    |--------------------------------------------------------------------------
    */

    section('F. CREATE FIXTURES');

    $users = new User($pdo);
    $addresses = new Address($pdo);
    $categories = new Category($pdo);
    $brands = new Brand($pdo);
    $products = new Product($pdo);
    $variants = new ProductVariant($pdo);
    $inventory = new InventoryTransaction($pdo);

    $password = 'Test@'
        . bin2hex(random_bytes(24));

    $customerEmail = strtolower($tag)
        . '.customer@example.com';

    $otherEmail = strtolower($tag)
        . '.other@example.com';

    $adminEmail = strtolower($tag)
        . '.admin@example.com';

    $customerId = remember(
        'users',
        $users->create(
            $tag . ' Customer',
            $customerEmail,
            $password
        )
    );

    $otherCustomerId = remember(
        'users',
        $users->create(
            $tag . ' Other',
            $otherEmail,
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
            $adminEmail,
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

    $addressId = $addresses->create(
        $customerId,
        $tag . ' Recipient',
        '0901234567',
        'HTTP test address'
    );

    $otherAddressId = $addresses->create(
        $otherCustomerId,
        $tag . ' Other Recipient',
        '0901234567',
        'Other HTTP test address'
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
            'HTTP security fixture',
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

    $inventory->importStock($variantId, 10);

    $products->activate($productId);
    $variants->activate($variantId);

    check('Three test accounts created', true);
    check('Two test addresses created', true);

    check(
        'Test inventory initialized',
        (int) $variants->findById($variantId)['stock']
            === 10
    );

    /*
    |--------------------------------------------------------------------------
    | G. Login Validation
    |--------------------------------------------------------------------------
    */

    section('G. LOGIN VALIDATION');

    $invalidClient = client();

    $invalidToken = extractCsrf(
        $invalidClient->get('/login')
    );

    expectRedirect(
        'Invalid email rejected',
        $invalidClient->post('/login', [
            '_token' => $invalidToken,
            'email' => 'invalid-email',
            'password' => $password,
        ]),
        '/login',
        [303]
    );

    expectRedirect(
        'Incorrect password rejected',
        $invalidClient->post('/login', [
            '_token' => $invalidToken,
            'email' => $customerEmail,
            'password' => 'IncorrectPassword123',
        ]),
        '/login',
        [303]
    );

    expectRedirect(
        'Array email rejected',
        $invalidClient->post('/login', [
            '_token' => $invalidToken,
            'email' => [$customerEmail],
            'password' => $password,
        ]),
        '/login',
        [303]
    );

    expectRedirect(
        'Unauthenticated session remains protected',
        $invalidClient->get('/orders'),
        '/login'
    );

    /*
    |--------------------------------------------------------------------------
    | H. Guest Cart and HTTP Login Merge
    |--------------------------------------------------------------------------
    */

    section('H. GUEST CART AND LOGIN MERGE');

    $customer = client();

    $guestLoginPage = $customer->get('/login');

    $beforeLoginToken = extractCsrf(
        $guestLoginPage
    );

    $beforeLoginSession = $customer->sessionId(
        $sessionName
    );

    requireCondition(
        $beforeLoginSession !== null,
        'Guest session cookie not found.'
    );

    $response = $customer->post('/cart/add', [
        '_token' => $beforeLoginToken,
        'variant_id' => $variantId,
        'quantity' => 2,
    ]);

    expectRedirect(
        'Guest adds product through HTTP',
        $response,
        '/cart',
        [303]
    );

    check(
        'Guest cart not yet persisted for customer',
        cartQuantity(
            $pdo,
            $customerId,
            $variantId
        ) === 0
    );

    $response = $customer->post('/login', [
        '_token' => $beforeLoginToken,
        'email' => $customerEmail,
        'password' => $password,
    ]);

    expectRedirect(
        'Login with guest cart redirects to cart',
        $response,
        '/cart',
        [303]
    );

    $customerHome = $customer->get('/');

    requireCondition(
        $customerHome['status'] === 200
        && str_contains(
            $customerHome['body'],
            'id="home-hero-title"'
        )
        && str_contains(
            $customerHome['body'],
            'id="home-latest-products"'
        ),
        'Authenticated homepage failed to render.'
    );

    $authenticatedLogin = $customer->get('/login');

    requireCondition(
        $authenticatedLogin['status'] === 302
        && $authenticatedLogin['location'] === '/',
        'Customer login failed.'
    );

    check('Customer authenticated through HTTP', true);

    check(
        'Authenticated homepage rendered',
        $customerHome['status'] === 200
    );

    check(
        'Authenticated homepage displays customer name',
        str_contains(
            $customerHome['body'],
            View::escape($tag . ' Customer')
        )
    );

    check(
        'Guest cart merged into database',
        cartQuantity(
            $pdo,
            $customerId,
            $variantId
        ) === 2
    );

    check(
        'Cart merge does not deduct inventory',
        (int) $variants->findById($variantId)['stock']
            === 10
    );

    $afterLoginSession = $customer->sessionId(
        $sessionName
    );

    $customerToken = extractCsrf($customerHome);

    check(
        'Session ID regenerated after login',
        $afterLoginSession !== null
        && $afterLoginSession !== $beforeLoginSession
    );

    check(
        'CSRF token regenerated after login',
        $customerToken !== $beforeLoginToken
    );

    expectStatus(
        'Pre-login CSRF token cannot log out customer',
        $customer->post('/logout', [
            '_token' => $beforeLoginToken,
        ]),
        403
    );

    $oldSessionClient = client();

    $response = $oldSessionClient->request(
        'GET',
        '/orders',
        [],
        [
            'Cookie: '
            . $sessionName
            . '='
            . $beforeLoginSession,
        ]
    );

    expectRedirect(
        'Old guest session cannot access customer orders',
        $response,
        '/login'
    );

    /*
    |--------------------------------------------------------------------------
    | I. Customer Role and Input Validation
    |--------------------------------------------------------------------------
    */

    section('I. CUSTOMER ROLE AND VALIDATION');

    foreach (
        [
            '/admin',
            '/admin/orders',
            '/admin/coupons',
            '/admin/products',
        ] as $path
    ) {
        $response = $customer->get($path);

        expectStatus(
            'Customer denied admin page: ' . $path,
            $response,
            403
        );

        if ($path === '/admin') {
            expectNoDashboard(
                'Customer cannot read dashboard content',
                $response
            );
        }
    }

    expectRedirect(
        'Authenticated customer cannot open login form',
        $customer->get('/login'),
        '/',
        [302]
    );

    expectRedirect(
        'Authenticated customer cannot register again',
        $customer->get('/register'),
        '/',
        [302]
    );

    foreach (
        [
            '0',
            '-1',
            'abc',
            '1.5',
            '999999999999999999999999',
        ] as $quantity
    ) {
        $response = $customer->post('/cart/update', [
            '_token' => $customerToken,
            'variant_id' => $variantId,
            'quantity' => $quantity,
        ]);

        expectRedirect(
            'Invalid quantity handled: ' . $quantity,
            $response,
            '/cart',
            [303]
        );

        check(
            'Invalid quantity preserves cart: '
            . $quantity,
            cartQuantity(
                $pdo,
                $customerId,
                $variantId
            ) === 2
        );
    }

    $response = $customer->post('/cart/add', [
        '_token' => $customerToken,
        'variant_id' => [$variantId],
        'quantity' => 1,
    ]);

    expectRedirect(
        'Array variant ID handled safely',
        $response,
        '/cart',
        [303]
    );

    check(
        'Malformed variant ID preserves cart',
        cartQuantity(
            $pdo,
            $customerId,
            $variantId
        ) === 2
    );

    /*
    |--------------------------------------------------------------------------
    | J. Address Ownership and Open Redirect
    |--------------------------------------------------------------------------
    */

    section('J. ADDRESS OWNERSHIP');

    $other = client();

    expectRedirect(
        'Second customer logs in',
        login(
            $other,
            $otherEmail,
            $password
        ),
        '/',
        [303]
    );

    $otherHome = $other->get('/');

    $otherCustomerToken = extractCsrf(
        $otherHome
    );

    check(
        'Second customer has isolated cart',
        cartQuantity(
            $pdo,
            $otherCustomerId,
            $variantId
        ) === 0
    );

    $response = $other->get(
        '/addresses/' . $addressId . '/edit'
    );

    expectStatus(
        'Foreign address edit page denied',
        $response,
        404
    );

    $beforeAddress = $addresses->findById(
        $addressId
    );

    $response = $other->post(
        '/addresses/' . $addressId . '/update',
        [
            '_token' => $otherCustomerToken,
            'recipient' => 'Unauthorized change',
            'phone' => '0901234567',
            'address' => 'Unauthorized address',
        ]
    );

    check(
        'Foreign address update rejected',
        in_array(
            $response['status'],
            [303, 403, 404],
            true
        )
    );

    check(
        'Foreign address unchanged',
        $addresses->findById($addressId)
            === $beforeAddress
    );

    $response = $other->post(
        '/addresses/' . $addressId . '/delete',
        [
            '_token' => $otherCustomerToken,
        ]
    );

    check(
        'Foreign address delete rejected',
        in_array(
            $response['status'],
            [303, 403, 404],
            true
        )
    );

    check(
        'Foreign address still exists',
        $addresses->findById($addressId)
            !== null
    );

    $response = $customer->post(
        '/addresses/' . $addressId . '/update',
        [
            '_token' => $customerToken,
            'recipient' => $tag . ' Updated',
            'phone' => '0901234567',
            'address' => 'Updated HTTP test address',
            'return_to' => 'https://example.invalid',
        ]
    );

    expectRedirect(
        'External return_to cannot redirect off-site',
        $response,
        '/addresses',
        [303]
    );

    check(
        'Owned address updated successfully',
        $addresses->findById($addressId)['recipient']
            === $tag . ' Updated'
    );

    /*
    |--------------------------------------------------------------------------
    | K. Checkout Authorization
    |--------------------------------------------------------------------------
    */

    section('K. CHECKOUT AUTHORIZATION');

    expectStatus(
        'Checkout without CSRF rejected',
        $customer->post('/checkout/place-order', [
            'address_id' => $addressId,
            'payment_method' => 'cod',
        ]),
        403
    );

    $response = $customer->post(
        '/checkout/place-order',
        [
            '_token' => $customerToken,
            'address_id' => $otherAddressId,
            'payment_method' => 'cod',
        ]
    );

    check(
        'Checkout with foreign address rejected',
        in_array(
            $response['status'],
            [303, 403, 404],
            true
        )
    );

    check(
        'Foreign address creates no order',
        scalar(
            $pdo,
            'SELECT COUNT(*) FROM orders
             WHERE user_id = ?',
            [$customerId]
        ) === 0
    );

    $response = $customer->post(
        '/checkout/place-order',
        [
            '_token' => $customerToken,
            'address_id' => $addressId,
            'payment_method' => 'invalid',
        ]
    );

    check(
        'Unsupported payment method rejected',
        in_array(
            $response['status'],
            [303, 400, 422],
            true
        )
    );

    check(
        'Invalid checkout preserves inventory',
        (int) $variants->findById($variantId)['stock']
            === 10
    );

    check(
        'Invalid checkout preserves cart',
        cartQuantity(
            $pdo,
            $customerId,
            $variantId
        ) === 2
    );

    /*
    |--------------------------------------------------------------------------
    | L. Create COD Order Through HTTP
    |--------------------------------------------------------------------------
    */

    section('L. HTTP COD CHECKOUT');

    $response = $customer->post(
        '/checkout/place-order',
        [
            '_token' => $customerToken,
            'address_id' => $addressId,
            'payment_method' => 'cod',
        ]
    );

    $orderId = scalar(
        $pdo,
        'SELECT COALESCE(MAX(id), 0)
         FROM orders
         WHERE user_id = ?',
        [$customerId]
    );

    requireCondition(
        $orderId > 0,
        'HTTP checkout did not create an order.'
    );

    expectRedirect(
        'Checkout redirects to success page',
        $response,
        '/checkout/success/' . $orderId,
        [303]
    );

    check(
        'Exactly one customer order exists',
        scalar(
            $pdo,
            'SELECT COUNT(*) FROM orders
             WHERE user_id = ?',
            [$customerId]
        ) === 1
    );

    check(
        'HTTP checkout deducted correct stock',
        (int) $variants->findById($variantId)['stock']
            === 8
    );

    check(
        'HTTP checkout cleared customer cart',
        cartQuantity(
            $pdo,
            $customerId,
            $variantId
        ) === 0
    );

    /*
    |--------------------------------------------------------------------------
    | M. Order IDOR
    |--------------------------------------------------------------------------
    */

    section('M. ORDER IDOR');

    expectStatus(
        'Other customer cannot view order',
        $other->get('/orders/' . $orderId),
        404
    );

    expectStatus(
        'Other customer cannot view checkout success',
        $other->get(
            '/checkout/success/' . $orderId
        ),
        404
    );

    $response = $other->post(
        '/orders/' . $orderId . '/cancel',
        [
            '_token' => $otherCustomerToken,
        ]
    );

    check(
        'Other customer cancellation denied',
        in_array(
            $response['status'],
            [303, 403, 404],
            true
        )
    );

    check(
        'Foreign cancellation preserves pending order',
        scalar(
            $pdo,
            'SELECT COUNT(*) FROM orders
             WHERE id = ?
             AND status = ?',
            [$orderId, 'pending']
        ) === 1
    );

    check(
        'Foreign cancellation preserves inventory',
        (int) $variants->findById($variantId)['stock']
            === 8
    );

    expectStatus(
        'Customer cannot confirm order as admin',
        $customer->post(
            '/admin/orders/' . $orderId . '/confirm',
            [
                '_token' => $customerToken,
            ]
        ),
        403
    );

    /*
    |--------------------------------------------------------------------------
    | N. Admin Authorization and Dashboard
    |--------------------------------------------------------------------------
    */

    section('N. ADMIN AUTHORIZATION');

    $admin = client();

    expectRedirect(
        'Admin login redirects to dashboard',
        login(
            $admin,
            $adminEmail,
            $password
        ),
        '/admin',
        [303]
    );

    $adminHome = $admin->get('/admin');

    expectStatus(
        'Admin dashboard accessible',
        $adminHome,
        200
    );

    // DASH.05.02: Validate the new dashboard.

    expectDashboardContent($adminHome);

    $adminToken = extractCsrf($adminHome);

    foreach (
        [
            '/checkout',
            '/orders',
            '/addresses',
            '/cart',
        ] as $path
    ) {
        expectStatus(
            'Admin denied customer route: ' . $path,
            $admin->get($path),
            403
        );
    }

    expectStatus(
        'Admin mutation without CSRF rejected',
        $admin->post(
            '/admin/orders/' . $orderId . '/confirm'
        ),
        403
    );

    check(
        'Rejected admin request preserves order',
        scalar(
            $pdo,
            'SELECT COUNT(*) FROM orders
             WHERE id = ?
             AND status = ?',
            [$orderId, 'pending']
        ) === 1
    );

    $response = $admin->post(
        '/admin/orders/' . $orderId . '/confirm',
        [
            '_token' => $adminToken,
        ]
    );

    check(
        'Authorized admin confirm redirects',
        $response['status'] === 303
        && is_string($response['location'])
        && str_starts_with(
            $response['location'],
            '/admin/orders'
        )
    );

    check(
        'Authorized admin confirms order',
        scalar(
            $pdo,
            'SELECT COUNT(*) FROM orders
             WHERE id = ?
             AND status = ?',
            [$orderId, 'confirmed']
        ) === 1
    );

    /*
    |--------------------------------------------------------------------------
    | O. VNPay IPN HTTP Boundary
    |--------------------------------------------------------------------------
    */

    section('O. VNPAY IPN HTTP BOUNDARY');

    $ipnClient = client();

    $response = $ipnClient->get(
        '/payment/vnpay/ipn'
    );

    expectStatus(
        'IPN responds without authentication',
        $response,
        200
    );

    check(
        'IPN response is JSON',
        str_contains(
            strtolower(
                $response['headers']['content-type'][0]
                ?? ''
            ),
            'application/json'
        )
    );

    $ipnBody = json_decode(
        $response['body'],
        true
    );

    check(
        'Malformed IPN rejected with gateway error',
        is_array($ipnBody)
        && in_array(
            $ipnBody['RspCode'] ?? '',
            ['97', '99'],
            true
        )
    );

    $response = $ipnClient->get(
        '/payment/vnpay/ipn'
        . '?vnp_TxnRef=1&vnp_TxnRef=2'
    );

    $ipnBody = json_decode(
        $response['body'],
        true
    );

    check(
        'Duplicate IPN parameters rejected',
        $response['status'] === 200
        && is_array($ipnBody)
        && ($ipnBody['RspCode'] ?? '') === '99'
    );

    expectRedirect(
        'Guest cannot access VNPay browser return',
        $ipnClient->get('/payment/vnpay/return'),
        '/login'
    );

    check(
        'Invalid IPN does not change COD payment',
        scalar(
            $pdo,
            'SELECT COUNT(*) FROM payments
             WHERE order_id = ?
             AND status = ?',
            [$orderId, 'pending']
        ) === 1
    );

    /*
    |--------------------------------------------------------------------------
    | P. View Availability
    |--------------------------------------------------------------------------
    */

    section('P. VIEW AVAILABILITY');

    $viewRoutes = [
        [
            $customer,
            '/cart',
            'cart/index',
            'layouts/main',
        ],
        [
            $customer,
            '/orders',
            'orders/index',
            'layouts/main',
        ],
        [
            $customer,
            '/orders/' . $orderId,
            'orders/show',
            'layouts/main',
        ],
        [
            $customer,
            '/addresses',
            'addresses/index',
            'layouts/main',
        ],
        [
            $admin,
            '/admin/orders',
            'admin/orders/index',
            'layouts/admin',
        ],
        [
            $admin,
            '/admin/coupons',
            'admin/coupons/index',
            'layouts/admin',
        ],
    ];

    foreach (
        $viewRoutes
        as [$httpClient, $path, $view, $layout]
    ) {
        $viewPath = dirname(__DIR__)
            . '/app/Views/'
            . $view
            . '.php';

        $layoutPath = dirname(__DIR__)
            . '/app/Views/'
            . $layout
            . '.php';

        if (
            !is_file($viewPath)
            || !is_file($layoutPath)
        ) {
            skipTest(
                'Render ' . $path,
                'Required view or layout missing.'
            );

            continue;
        }

        expectStatus(
            'Render ' . $path,
            $httpClient->get($path),
            200
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Q. Logout and Session Invalidation
    |--------------------------------------------------------------------------
    */

    section('Q. LOGOUT AND SESSION INVALIDATION');

    $authenticatedSession = $customer->sessionId(
        $sessionName
    );

    expectStatus(
        'Logout with invalid CSRF rejected',
        $customer->post('/logout', [
            '_token' => str_repeat('0', 64),
        ]),
        403
    );

    expectRedirect(
        'Valid logout succeeds',
        $customer->post('/logout', [
            '_token' => $customerToken,
        ]),
        '/login',
        [303]
    );

    expectRedirect(
        'Logged-out customer cannot access orders',
        $customer->get('/orders'),
        '/login'
    );

    $logoutSession = $customer->sessionId(
        $sessionName
    );

    check(
        'Logout regenerates session ID',
        $logoutSession !== null
        && $logoutSession !== $authenticatedSession
    );

    $logoutToken = extractCsrf(
        $customer->get('/login')
    );

    check(
        'Logout regenerates CSRF token',
        $logoutToken !== $customerToken
    );

    $replayClient = client();

    $response = $replayClient->request(
        'GET',
        '/orders',
        [],
        [
            'Cookie: '
            . $sessionName
            . '='
            . $authenticatedSession,
        ]
    );

    expectRedirect(
        'Old authenticated session cannot be reused',
        $response,
        '/login'
    );

    expectRedirect(
        'Second customer logs out',
        $other->post('/logout', [
            '_token' => $otherCustomerToken,
        ]),
        '/login',
        [303]
    );

    /*
    |--------------------------------------------------------------------------
    | Admin Logout and Dashboard Session Replay
    |--------------------------------------------------------------------------
    */

    $adminSessionBeforeLogout = $admin->sessionId(
        $sessionName
    );

    check(
        'Admin authenticated session exists',
        $adminSessionBeforeLogout !== null
    );

    expectRedirect(
        'Admin logs out',
        $admin->post('/logout', [
            '_token' => $adminToken,
        ]),
        '/login',
        [303]
    );

    $loggedOutDashboard = $admin->get('/admin');

    expectRedirect(
        'Logged-out admin loses dashboard access',
        $loggedOutDashboard,
        '/login'
    );

    expectNoDashboard(
        'Logged-out admin cannot read dashboard content',
        $loggedOutDashboard
    );

    $adminSessionAfterLogout = $admin->sessionId(
        $sessionName
    );

    check(
        'Admin session regenerated after logout',
        $adminSessionBeforeLogout !== null
        && $adminSessionAfterLogout !== null
        && $adminSessionAfterLogout
            !== $adminSessionBeforeLogout
    );

    if ($adminSessionBeforeLogout !== null) {
        $adminReplayClient = client();

        $adminReplayResponse = $adminReplayClient->request(
            'GET',
            '/admin',
            [],
            [
                'Cookie: '
                . $sessionName
                . '='
                . $adminSessionBeforeLogout,
            ]
        );

        expectRedirect(
            'Old admin session cannot access dashboard',
            $adminReplayResponse,
            '/login'
        );

        expectNoDashboard(
            'Replayed admin session cannot read dashboard',
            $adminReplayResponse
        );
    }

    /*
    |--------------------------------------------------------------------------
    | R. Final Database Integrity
    |--------------------------------------------------------------------------
    */

    section('R. FINAL DATABASE INTEGRITY');

    check(
        'Exactly one fixture order remains',
        scalar(
            $pdo,
            'SELECT COUNT(*) FROM orders
             WHERE user_id = ?',
            [$customerId]
        ) === 1
    );

    check(
        'Other customer has no order',
        scalar(
            $pdo,
            'SELECT COUNT(*) FROM orders
             WHERE user_id = ?',
            [$otherCustomerId]
        ) === 0
    );

    check(
        'Final fixture stock is correct',
        (int) $variants->findById($variantId)['stock']
            === 8
    );

    check(
        'No database transaction left open',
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

    if ($exception instanceof RuntimeException) {
        echo $exception->getMessage()
            . PHP_EOL;
    }

} finally {
    section('CLEANUP');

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

        $cleanupPassed = true;

    } catch (Throwable $exception) {
        $fatal = true;

        echo '[ERROR] Database cleanup failed.';
        echo PHP_EOL;

        echo 'Fixture tag: ' . $tag . PHP_EOL;

        echo json_encode(
            $fixtures,
            JSON_PRETTY_PRINT
        );

        echo PHP_EOL;
    }

    foreach ($clients as $httpClient) {
        $httpClient->close();
    }

    echo '[OK] HTTP clients closed.' . PHP_EOL;
}

/*
|--------------------------------------------------------------------------
| Summary
|--------------------------------------------------------------------------
*/

$executed = $passed + $failed;

$success = !$fatal
    && $failed === 0
    && $executed > 0
    && $cleanupPassed;

echo PHP_EOL;
echo str_repeat('=', 65) . PHP_EOL;
echo 'HTTP SECURITY TEST SUMMARY' . PHP_EOL;
echo str_repeat('=', 65) . PHP_EOL;

echo 'Total checks : '
    . ($executed + $skipped)
    . PHP_EOL;

echo 'Executed     : '
    . $executed
    . PHP_EOL;

echo 'Passed       : '
    . $passed
    . PHP_EOL;

echo 'Failed       : '
    . $failed
    . PHP_EOL;

echo 'Skipped      : '
    . $skipped
    . PHP_EOL;

echo 'Fatal error  : '
    . ($fatal ? 'YES' : 'NO')
    . PHP_EOL;

echo 'Cleanup      : '
    . ($cleanupPassed ? 'PASS' : 'FAIL')
    . PHP_EOL;

printf(
    "Duration     : %.2f seconds\n",
    microtime(true) - $startedAt
);

if (!$success) {
    echo 'HTTP SECURITY TEST FAILED!';
} elseif ($skipped > 0) {
    echo 'EXECUTED HTTP SECURITY CHECKS PASSED';
    echo ' - SKIPPED CHECKS REMAIN.';
} else {
    echo 'HTTP SECURITY TEST PASSED!';
}

echo PHP_EOL;

ob_end_flush();

exit($success ? 0 : 1);
