<?php

declare(strict_types=1);

use App\Core\Database;
use App\Core\View;
use App\Models\Dashboard;
use Dotenv\Dotenv;

/*
|--------------------------------------------------------------------------
| 01. CLI Protection
|--------------------------------------------------------------------------
*/

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only.');
}

require dirname(__DIR__) . '/vendor/autoload.php';

/*
|--------------------------------------------------------------------------
| 02. Test Configuration
|--------------------------------------------------------------------------
*/

$passed = 0;
$failed = 0;
$pdo = null;

echo PHP_EOL;
echo "========================================" . PHP_EOL;
echo " PHONE STORE - DASHBOARD TEST" . PHP_EOL;
echo "========================================" . PHP_EOL;
echo PHP_EOL;

/*
|--------------------------------------------------------------------------
| 03. Assertion Helpers
|--------------------------------------------------------------------------
*/

$assert = static function (
    string $name,
    bool $condition
) use (&$passed, &$failed): void {
    if ($condition) {
        $passed++;

        echo "[PASS] {$name}" . PHP_EOL;

        return;
    }

    $failed++;

    echo "[FAIL] {$name}" . PHP_EOL;
};

$equal = static function (
    string $name,
    mixed $expected,
    mixed $actual
) use ($assert): void {
    $assert($name, $expected === $actual);

    if ($expected !== $actual) {
        echo '       Expected: '
            . json_encode(
                $expected,
                JSON_UNESCAPED_UNICODE
            )
            . PHP_EOL;

        echo '       Actual:   '
            . json_encode(
                $actual,
                JSON_UNESCAPED_UNICODE
            )
            . PHP_EOL;
    }
};

/*
|--------------------------------------------------------------------------
| 04. Database and Test Execution
|--------------------------------------------------------------------------
*/

try {
    Dotenv::createImmutable(
        dirname(__DIR__)
    )->load();

    date_default_timezone_set(
        $_ENV['APP_TIMEZONE'] ?? 'Asia/Ho_Chi_Minh'
    );

    if (($_ENV['APP_ENV'] ?? '') !== 'local') {
        throw new RuntimeException(
            'Dashboard test requires APP_ENV=local.'
        );
    }

    $pdo = Database::getConnection();

    /*
    |--------------------------------------------------------------------------
    | Read-only Transaction
    |--------------------------------------------------------------------------
    */

    $pdo->exec(
        'SET TRANSACTION ISOLATION LEVEL REPEATABLE READ'
    );

    $pdo->exec(
        'SET TRANSACTION READ ONLY'
    );

    $pdo->beginTransaction();

    echo "Database mode: READ ONLY" . PHP_EOL;
    echo PHP_EOL;

    /*
    |--------------------------------------------------------------------------
    | Query Helpers
    |--------------------------------------------------------------------------
    */

    $query = static function (
        string $sql,
        array $params = []
    ) use ($pdo): array {
        $statement = $pdo->prepare($sql);

        $statement->execute($params);

        return $statement->fetchAll(
            PDO::FETCH_ASSOC
        );
    };

    $scalar = static function (
        string $sql,
        array $params = []
    ) use ($pdo): mixed {
        $statement = $pdo->prepare($sql);

        $statement->execute($params);

        return $statement->fetchColumn();
    };

    /*
    |--------------------------------------------------------------------------
    | 05. Model Initialization
    |--------------------------------------------------------------------------
    */

    echo "--- MODEL INITIALIZATION ---" . PHP_EOL;

    $assert(
        'Dashboard PSR-4 autoload',
        class_exists(Dashboard::class)
    );

    $dashboard = new Dashboard($pdo);

    $assert(
        'Dashboard model initialization',
        $dashboard instanceof Dashboard
    );

    $data = $dashboard->getData();

    $requiredKeys = [
        'overview',
        'orders',
        'payments',
        'products',
        'customers',
        'inventory',
        'revenue_chart',
        'order_chart',
        'recent_orders',
        'low_stock_variants',
        'out_of_stock_variants',
        'low_stock_threshold',
        'generated_at',
    ];

    foreach ($requiredKeys as $key) {
        $assert(
            "Dashboard contains {$key}",
            array_key_exists($key, $data)
        );
    }

    /*
    |--------------------------------------------------------------------------
    | 06. Revenue Statistics
    |--------------------------------------------------------------------------
    */

    echo PHP_EOL;
    echo "--- REVENUE STATISTICS ---" . PHP_EOL;

    $expectedRevenue = (string) $scalar("
        SELECT COALESCE(SUM(o.total), 0)

        FROM orders o

        INNER JOIN payments p
            ON p.order_id = o.id

        WHERE o.status = 'completed'

            AND p.status = 'paid'
    ");

    $equal(
        'Completed and paid revenue',
        $expectedRevenue,
        $data['overview']['revenue']
    );

    $equal(
        'Payment summary revenue',
        $expectedRevenue,
        $data['payments']['revenue']
    );

    $expectedPaidAmount = (string) $scalar("
        SELECT COALESCE(SUM(o.total), 0)

        FROM payments p

        INNER JOIN orders o
            ON o.id = p.order_id

        WHERE p.status = 'paid'
    ");

    $equal(
        'Total paid amount',
        $expectedPaidAmount,
        (string) $data['overview']['paid_amount']
    );

    $equal(
        'Overview and payment summary consistency',
        (string) $data['payments']['paid_amount'],
        (string) $data['overview']['paid_amount']
    );

    /*
    |--------------------------------------------------------------------------
    | 07. Order Statistics
    |--------------------------------------------------------------------------
    */

    echo PHP_EOL;
    echo "--- ORDER STATISTICS ---" . PHP_EOL;

    $expectedOrders = (int) $scalar("
        SELECT COUNT(*)
        FROM orders
    ");

    $equal(
        'Total orders',
        $expectedOrders,
        (int) $data['overview']['total_orders']
    );

    $equal(
        'Order summary total',
        $expectedOrders,
        (int) $data['orders']['total_orders']
    );

    $statuses = [
        'pending',
        'confirmed',
        'shipping',
        'completed',
        'cancelled',
    ];

    $statusTotal = 0;

    foreach ($statuses as $status) {
        $expected = (int) $scalar(
            'SELECT COUNT(*)
             FROM orders
             WHERE status = ?',
            [$status]
        );

        $actual = (int) (
            $data['orders'][$status . '_orders']
        );

        $equal(
            "Order status: {$status}",
            $expected,
            $actual
        );

        $statusTotal += $actual;
    }

    $equal(
        'Sum of order statuses',
        $expectedOrders,
        $statusTotal
    );

    /*
    |--------------------------------------------------------------------------
    | 08. Product Statistics
    |--------------------------------------------------------------------------
    */

    echo PHP_EOL;
    echo "--- PRODUCT STATISTICS ---" . PHP_EOL;

    $productQueries = [
        'total_products' =>
            'SELECT COUNT(*) FROM products',

        'active_products' =>
            'SELECT COUNT(*) FROM products
             WHERE active = 1',

        'inactive_products' =>
            'SELECT COUNT(*) FROM products
             WHERE active = 0',

        'total_variants' =>
            'SELECT COUNT(*) FROM product_variants',
    ];

    foreach ($productQueries as $key => $sql) {
        $equal(
            "Product statistics: {$key}",
            (int) $scalar($sql),
            (int) $data['products'][$key]
        );
    }

    $equal(
        'Overview product count',
        (int) $data['products']['total_products'],
        (int) $data['overview']['total_products']
    );

    /*
    |--------------------------------------------------------------------------
    | 09. Customer Statistics
    |--------------------------------------------------------------------------
    */

    echo PHP_EOL;
    echo "--- CUSTOMER STATISTICS ---" . PHP_EOL;

    $customerQueries = [
        'total_customers' =>
            'SELECT COUNT(*) FROM users
             WHERE role_id = 2',

        'active_customers' =>
            "SELECT COUNT(*) FROM users
             WHERE role_id = 2
             AND status = 'active'",

        'locked_customers' =>
            "SELECT COUNT(*) FROM users
             WHERE role_id = 2
             AND status = 'locked'",
    ];

    foreach ($customerQueries as $key => $sql) {
        $equal(
            "Customer statistics: {$key}",
            (int) $scalar($sql),
            (int) $data['customers'][$key]
        );
    }

    $equal(
        'Overview customer count',
        (int) $data['customers']['total_customers'],
        (int) $data['overview']['total_customers']
    );

    /*
    |--------------------------------------------------------------------------
    | 10. Inventory Statistics
    |--------------------------------------------------------------------------
    */

    echo PHP_EOL;
    echo "--- INVENTORY STATISTICS ---" . PHP_EOL;

    $inventoryBase = "
        FROM product_variants v

        INNER JOIN products p
            ON p.id = v.product_id

        WHERE v.active = 1

            AND p.active = 1
    ";

    $threshold = Dashboard::LOW_STOCK_THRESHOLD;

    $equal(
        'Low stock threshold',
        5,
        $threshold
    );

    $equal(
        'Dashboard threshold consistency',
        $threshold,
        (int) $data['low_stock_threshold']
    );

    $equal(
        'Active variants',
        (int) $scalar(
            'SELECT COUNT(*) ' . $inventoryBase
        ),
        (int) $data['inventory']['active_variants']
    );

    $equal(
        'Total active stock',
        (string) $scalar(
            'SELECT COALESCE(SUM(v.stock), 0) '
            . $inventoryBase
        ),
        (string) $data['inventory']['total_stock']
    );

    $expectedLowStock = (int) $scalar(
        'SELECT COUNT(*) '
        . $inventoryBase
        . ' AND v.stock BETWEEN 1 AND ?',
        [$threshold]
    );

    $expectedOutOfStock = (int) $scalar(
        'SELECT COUNT(*) '
        . $inventoryBase
        . ' AND v.stock = 0'
    );

    $equal(
        'Low stock count',
        $expectedLowStock,
        (int) $data['inventory']['low_stock_count']
    );

    $equal(
        'Out of stock count',
        $expectedOutOfStock,
        (int) $data['inventory']['out_of_stock_count']
    );

    /*
    |--------------------------------------------------------------------------
    | 11. Revenue and Order Charts
    |--------------------------------------------------------------------------
    */

    echo PHP_EOL;
    echo "--- CHART STATISTICS ---" . PHP_EOL;

    $revenueChart = $data['revenue_chart'];
    $orderChart = $data['order_chart'];

    $equal(
        'Revenue chart contains 7 days',
        7,
        count($revenueChart)
    );

    $equal(
        'Order chart contains 7 days',
        7,
        count($orderChart)
    );

    $databaseDate = (string) $scalar(
        'SELECT CURRENT_DATE()'
    );

    $today = new DateTimeImmutable(
        $databaseDate . ' 00:00:00'
    );

    $start = $today->modify('-6 days');

    for ($i = 0; $i < 7; $i++) {
        $day = $start->modify("+{$i} days");

        $date = $day->format('Y-m-d');

        $label = $day->format('d/m');

        $dayStart = $day->format(
            'Y-m-d H:i:s'
        );

        $dayEnd = $day
            ->modify('+1 day')
            ->format('Y-m-d H:i:s');

        $revenuePoint = $revenueChart[$i] ?? [];

        $orderPoint = $orderChart[$i] ?? [];

        $equal(
            "Revenue chart date: {$date}",
            $date,
            $revenuePoint['date'] ?? null
        );

        $equal(
            "Order chart date: {$date}",
            $date,
            $orderPoint['date'] ?? null
        );

        $equal(
            "Revenue chart label: {$date}",
            $label,
            $revenuePoint['label'] ?? null
        );

        $equal(
            "Order chart label: {$date}",
            $label,
            $orderPoint['label'] ?? null
        );

        /*
         * Revenue is based on the first
         * completed status history.
         */

        $revenueRows = $query("
            SELECT
                COALESCE(SUM(o.total), 0)
                    AS revenue,

                COUNT(*) AS order_count

            FROM orders o

            INNER JOIN payments p
                ON p.order_id = o.id

            WHERE o.status = 'completed'

                AND p.status = 'paid'

                AND (
                    SELECT MIN(h.created_at)

                    FROM order_status_histories h

                    WHERE h.order_id = o.id

                        AND h.status = 'completed'

                ) >= ?

                AND (
                    SELECT MIN(h.created_at)

                    FROM order_status_histories h

                    WHERE h.order_id = o.id

                        AND h.status = 'completed'

                ) < ?
        ", [
            $dayStart,
            $dayEnd,
        ]);

        $expectedPoint = $revenueRows[0];

        $equal(
            "Daily revenue: {$date}",
            (string) $expectedPoint['revenue'],
            (string) ($revenuePoint['revenue'] ?? '')
        );

        $equal(
            "Daily completed paid orders: {$date}",
            (int) $expectedPoint['order_count'],
            $revenuePoint['order_count'] ?? null
        );

        $expectedOrderCount = (int) $scalar("
            SELECT COUNT(*)

            FROM orders

            WHERE created_at >= ?

                AND created_at < ?
        ", [
            $dayStart,
            $dayEnd,
        ]);

        $equal(
            "Daily new orders: {$date}",
            $expectedOrderCount,
            $orderPoint['order_count'] ?? null
        );
    }

    /*
    |--------------------------------------------------------------------------
    | 12. Chart Boundary Tests
    |--------------------------------------------------------------------------
    */

    echo PHP_EOL;
    echo "--- CHART BOUNDARIES ---" . PHP_EOL;

    $equal(
        'Revenue chart minimum range',
        1,
        count($dashboard->getRevenueChart(0))
    );

    $equal(
        'Revenue chart maximum range',
        90,
        count($dashboard->getRevenueChart(100))
    );

    $equal(
        'Order chart minimum range',
        1,
        count($dashboard->getOrderChart(0))
    );

    $equal(
        'Order chart maximum range',
        90,
        count($dashboard->getOrderChart(100))
    );

    /*
    |--------------------------------------------------------------------------
    | 13. Recent Orders
    |--------------------------------------------------------------------------
    */

    echo PHP_EOL;
    echo "--- RECENT ORDERS ---" . PHP_EOL;

    $expectedRecentOrders = $query("
        SELECT
            o.id,
            o.user_id,
            o.total,
            o.status,
            o.created_at,
            u.name AS user_name,
            p.method AS payment_method,
            p.status AS payment_status

        FROM orders o

        INNER JOIN users u
            ON u.id = o.user_id

        LEFT JOIN payments p
            ON p.order_id = o.id

        ORDER BY o.id DESC

        LIMIT 5
    ");

    $recentOrders = $data['recent_orders'];

    $equal(
        'Recent order count',
        count($expectedRecentOrders),
        count($recentOrders)
    );

    $equal(
        'Recent order IDs and sorting',
        array_map(
            'intval',
            array_column(
                $expectedRecentOrders,
                'id'
            )
        ),
        array_column($recentOrders, 'id')
    );

    $assert(
        'Recent orders maximum 5',
        count($recentOrders) <= 5
    );

    $recentFields = [
        'id',
        'user_id',
        'total',
        'status',
        'created_at',
        'user_name',
        'payment_method',
        'payment_status',
    ];

    foreach ($recentOrders as $i => $order) {
        $expected = $expectedRecentOrders[$i] ?? [];

        $matches = true;

        foreach ($recentFields as $field) {
            if (
                !array_key_exists($field, $order)
                || !array_key_exists($field, $expected)
                || (string) $order[$field]
                    !== (string) $expected[$field]
            ) {
                $matches = false;
            }
        }

        $assert(
            'Recent order data #' . $order['id'],
            $matches
        );

        $assert(
            'Recent order status label #' . $order['id'],
            is_string($order['status_label'] ?? null)
            && $order['status_label'] !== ''
        );
    }

    $assert(
        'Recent order minimum limit',
        count($dashboard->getRecentOrders(0)) <= 1
    );

    $assert(
        'Recent order maximum limit',
        count($dashboard->getRecentOrders(100)) <= 20
    );

    /*
    |--------------------------------------------------------------------------
    | 14. Inventory Alert Lists
    |--------------------------------------------------------------------------
    */

    echo PHP_EOL;
    echo "--- INVENTORY ALERT LISTS ---" . PHP_EOL;

    $stockGroups = [
        'low_stock_variants' => [
            'expected_count' => min(
                5,
                $expectedLowStock
            ),
            'min' => 1,
            'max' => $threshold,
        ],

        'out_of_stock_variants' => [
            'expected_count' => min(
                5,
                $expectedOutOfStock
            ),
            'min' => 0,
            'max' => 0,
        ],
    ];

    foreach ($stockGroups as $key => $config) {
        $variants = $data[$key];

        $equal(
            "{$key}: list count",
            $config['expected_count'],
            count($variants)
        );

        $ids = [];

        foreach ($variants as $variant) {
            $id = (int) ($variant['id'] ?? 0);

            $stock = (int) ($variant['stock'] ?? -1);

            $ids[] = $id;

            $assert(
                "{$key}: valid ID {$id}",
                $id > 0
            );

            $assert(
                "{$key}: stock range {$id}",
                $stock >= $config['min']
                && $stock <= $config['max']
            );

            $expected = $query("
                SELECT
                    v.stock,

                    v.active AS variant_active,

                    p.active AS product_active

                FROM product_variants v

                INNER JOIN products p
                    ON p.id = v.product_id

                WHERE v.id = ?
            ", [$id]);

            $row = $expected[0] ?? [];

            $assert(
                "{$key}: active product and variant {$id}",
                (int) ($row['variant_active'] ?? 0) === 1
                && (int) ($row['product_active'] ?? 0) === 1
            );

            $equal(
                "{$key}: actual stock {$id}",
                (int) ($row['stock'] ?? -1),
                $stock
            );
        }

        $equal(
            "{$key}: unique variant IDs",
            count($ids),
            count(array_unique($ids))
        );
    }

    /*
    |--------------------------------------------------------------------------
    | 15. Prepare Dashboard View Data
    |--------------------------------------------------------------------------
    */

    echo PHP_EOL;
    echo "--- DASHBOARD VIEW ---" . PHP_EOL;

    $viewData = [
        'overview' => $data['overview'],

        'orders' => $data['orders'],

        'payments' => $data['payments'],

        'products' => $data['products'],

        'customers' => $data['customers'],

        'inventory' => $data['inventory'],

        'revenueChart' => $data['revenue_chart'],

        'orderChart' => $data['order_chart'],

        'recentOrders' => $data['recent_orders'],

        'lowStockVariants' => $data['low_stock_variants'],

        'outOfStockVariants' => $data['out_of_stock_variants'],

        'lowStockThreshold' => $data['low_stock_threshold'],

        'generatedAt' => $data['generated_at'],
    ];

    $render = static function (
        array $payload
    ): string {
        $bufferLevel = ob_get_level();

        ob_start();

        try {
            View::render(
                'admin/dashboard/index',
                $payload,
                null
            );

            return (string) ob_get_clean();

        } catch (Throwable $exception) {
            while (ob_get_level() > $bufferLevel) {
                ob_end_clean();
            }

            throw $exception;
        }
    };

    /*
    |--------------------------------------------------------------------------
    | 16. Render Real Dashboard
    |--------------------------------------------------------------------------
    */

    $html = $render($viewData);

    $assert(
        'Render dashboard with real data',
        trim($html) !== ''
    );

    $requiredIds = [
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

    foreach ($requiredIds as $id) {
        $assert(
            "Dashboard HTML section: {$id}",
            str_contains(
                $html,
                'id="' . $id . '"'
            )
        );
    }

    $assert(
        'Dashboard contains SVG icons',
        str_contains($html, '<svg')
    );

    $assert(
        'Dashboard contains order management link',
        str_contains(
            $html,
            'href="/admin/orders"'
        )
    );

    $assert(
        'Dashboard contains inventory link',
        str_contains(
            $html,
            'href="/admin/inventory"'
        )
    );

    $assert(
        'Dashboard contains product creation link',
        str_contains(
            $html,
            'href="/admin/products/create"'
        )
    );

    /*
    |--------------------------------------------------------------------------
    | 17. Empty Dashboard
    |--------------------------------------------------------------------------
    */

    $emptyHtml = $render([]);

    $assert(
        'Render empty dashboard',
        trim($emptyHtml) !== ''
    );

    $assert(
        'Empty order state',
        str_contains(
            $emptyHtml,
            'Chưa có đơn hàng'
        )
    );

    $assert(
        'Empty low stock state',
        str_contains(
            $emptyHtml,
            'Không có biến thể sắp hết hàng.'
        )
    );

    $assert(
        'Empty out of stock state',
        str_contains(
            $emptyHtml,
            'Không có biến thể hết hàng.'
        )
    );

    $assert(
        'Empty dashboard displays zero revenue',
        str_contains($emptyHtml, '0 ₫')
    );

    /*
    |--------------------------------------------------------------------------
    | 18. Currency Formatting
    |--------------------------------------------------------------------------
    */

    $moneyData = $viewData;

    $moneyData['overview']['revenue'] =
        '12345678901234567890';

    $moneyHtml = $render($moneyData);

    $assert(
        'Large currency value formatting',
        str_contains(
            $moneyHtml,
            '12.345.678.901.234.567.890 ₫'
        )
    );

    /*
    |--------------------------------------------------------------------------
    | 19. XSS Protection
    |--------------------------------------------------------------------------
    |
    | Test fixtures are in-memory only.
    | No database INSERT or UPDATE.
    |
    */

    echo PHP_EOL;
    echo "--- XSS PROTECTION ---" . PHP_EOL;

    $payload = '<script>alert("dashboard-xss")</script>';

    $xssData = $viewData;

    $xssData['recentOrders'] = [
        [
            'id' => 999999,

            'user_id' => 999999,

            'user_name' => $payload,

            'total' => '1000000',

            'status' => 'pending',

            'payment_method' => 'cod',

            'payment_status' => 'pending',

            'created_at' => '2026-01-01 10:00:00',
        ],
    ];

    $xssData['lowStockVariants'] = [
        [
            'id' => 999999,

            'product_name' => $payload,

            'sku' => 'TEST-XSS',

            'color' => $payload,

            'storage' => '128GB',

            'stock' => 2,
        ],
    ];

    $xssHtml = $render($xssData);

    $assert(
        'Raw XSS payload is not rendered',
        !str_contains($xssHtml, $payload)
    );

    $assert(
        'XSS payload is HTML escaped',
        str_contains(
            $xssHtml,
            View::escape($payload)
        )
    );

    /*
    |--------------------------------------------------------------------------
    | 20. Generated Timestamp
    |--------------------------------------------------------------------------
    */

    echo PHP_EOL;
    echo "--- GENERATED TIMESTAMP ---" . PHP_EOL;

    $generatedAt = strtotime(
        (string) $data['generated_at']
    );

    $assert(
        'Dashboard generated timestamp is valid',
        $generatedAt !== false
    );

    $assert(
        'Dashboard generated timestamp is recent',
        $generatedAt !== false
        && abs(time() - $generatedAt) <= 300
    );

    /*
    |--------------------------------------------------------------------------
    | 21. Close Read-only Transaction
    |--------------------------------------------------------------------------
    */

    $pdo->rollBack();

    $assert(
        'Read-only transaction closed',
        !$pdo->inTransaction()
    );

} catch (Throwable $exception) {
    $failed++;

    if (
        $pdo instanceof PDO
        && $pdo->inTransaction()
    ) {
        $pdo->rollBack();
    }

    echo PHP_EOL;
    echo '[ERROR] '
        . get_class($exception)
        . PHP_EOL;

    echo 'File: '
        . basename($exception->getFile())
        . PHP_EOL;

    echo 'Line: '
        . $exception->getLine()
        . PHP_EOL;
}

/*
|--------------------------------------------------------------------------
| 22. Final Test Report
|--------------------------------------------------------------------------
*/

echo PHP_EOL;
echo "========================================" . PHP_EOL;
echo " DASHBOARD TEST RESULT" . PHP_EOL;
echo "========================================" . PHP_EOL;

echo "Passed: {$passed}" . PHP_EOL;
echo "Failed: {$failed}" . PHP_EOL;
echo "Total:  " . ($passed + $failed) . PHP_EOL;

echo PHP_EOL;

if ($failed > 0) {
    echo "DASHBOARD TEST FAILED" . PHP_EOL;

    exit(1);
}

echo "ALL DASHBOARD TESTS PASSED" . PHP_EOL;
echo "Database mode: READ ONLY" . PHP_EOL;
echo "No database records were modified." . PHP_EOL;

exit(0);
