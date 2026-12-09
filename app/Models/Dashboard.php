<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use DateTimeImmutable;
use PDO;
use PDOStatement;
use RuntimeException;

final class Dashboard
{
    public const LOW_STOCK_THRESHOLD = 5;

    private PDO $pdo;

    private Order $orderModel;

    private ProductVariant $variantModel;

    /*
    |--------------------------------------------------------------------------
    | Constructor
    |--------------------------------------------------------------------------
    */

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::getConnection();

        $this->orderModel = new Order($this->pdo);

        $this->variantModel = new ProductVariant($this->pdo);
    }

    /*
    |--------------------------------------------------------------------------
    | Dashboard Data
    |--------------------------------------------------------------------------
    */

    public function getData(): array
    {
        $orderSummary = $this->orderModel->getSummary();

        $paymentSummary = $this->getPaymentSummary();

        $productSummary = $this->getProductSummary();

        $customerSummary = $this->getCustomerSummary();

        $inventorySummary = $this->getInventorySummary();

        return [
            'overview' => [
                'revenue' => $paymentSummary['revenue'],

                'paid_amount' => $paymentSummary['paid_amount'],

                'total_orders' => $orderSummary['total_orders'],

                'total_products' => $productSummary['total_products'],

                'total_customers' => $customerSummary['total_customers'],
            ],

            'orders' => $orderSummary,

            'payments' => $paymentSummary,

            'products' => $productSummary,

            'customers' => $customerSummary,

            'inventory' => $inventorySummary,

            'revenue_chart' => $this->getRevenueChart(7),

            'order_chart' => $this->getOrderChart(7),

            'recent_orders' => $this->getRecentOrders(5),

            'low_stock_variants' => $this->variantModel
                ->getLowStock(
                    self::LOW_STOCK_THRESHOLD,
                    5
                ),

            'out_of_stock_variants' => $this->variantModel
                ->getOutOfStock(5),

            'low_stock_threshold' => self::LOW_STOCK_THRESHOLD,

            'generated_at' => date('Y-m-d H:i:s'),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Payment Summary
    |--------------------------------------------------------------------------
    */

    public function getPaymentSummary(): array
    {
        $paymentModel = new Payment($this->pdo);

        $summary = $paymentModel->getSummary();

        $sql = "
            SELECT
                COALESCE(SUM(o.total), 0) AS revenue

            FROM orders AS o

            WHERE o.status = :order_status

                AND EXISTS (
                    SELECT 1

                    FROM payments AS p

                    WHERE p.order_id = o.id

                        AND p.status = :payment_status
                )
        ";

        $row = $this->fetchOne(
            $sql,
            [
                'order_status' => Order::STATUS_COMPLETED,

                'payment_status' => Payment::STATUS_PAID,
            ]
        );

        $summary['revenue'] = (string) $row['revenue'];

        return $summary;
    }

    /*
    |--------------------------------------------------------------------------
    | Product Summary
    |--------------------------------------------------------------------------
    */

    public function getProductSummary(): array
    {
        $sql = "
            SELECT
                COUNT(*) AS total_products,

                COALESCE(SUM(
                    CASE WHEN active = 1
                    THEN 1 ELSE 0 END
                ), 0) AS active_products,

                COALESCE(SUM(
                    CASE WHEN active = 0
                    THEN 1 ELSE 0 END
                ), 0) AS inactive_products

            FROM products
        ";

        $row = $this->fetchOne($sql);

        return [
            'total_products' => (int) $row['total_products'],

            'active_products' => (int) $row['active_products'],

            'inactive_products' => (int) $row['inactive_products'],

            'total_variants' => $this->variantModel->count(),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Customer Summary
    |--------------------------------------------------------------------------
    */

    public function getCustomerSummary(): array
    {
        $sql = "
            SELECT
                COUNT(*) AS total_customers,

                COALESCE(SUM(
                    CASE WHEN status = 'active'
                    THEN 1 ELSE 0 END
                ), 0) AS active_customers,

                COALESCE(SUM(
                    CASE WHEN status = 'locked'
                    THEN 1 ELSE 0 END
                ), 0) AS locked_customers

            FROM users

            WHERE role_id = :role_id
        ";

        $row = $this->fetchOne(
            $sql,
            [
                'role_id' => User::ROLE_CUSTOMER,
            ]
        );

        return [
            'total_customers' => (int) $row['total_customers'],

            'active_customers' => (int) $row['active_customers'],

            'locked_customers' => (int) $row['locked_customers'],
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Inventory Summary
    |--------------------------------------------------------------------------
    */

    public function getInventorySummary(): array
    {
        $sql = "
            SELECT
                COUNT(*) AS active_variants,

                COALESCE(SUM(v.stock), 0) AS total_stock,

                COALESCE(SUM(
                    CASE WHEN v.stock > 0
                        AND v.stock <= :threshold
                    THEN 1 ELSE 0 END
                ), 0) AS low_stock_count,

                COALESCE(SUM(
                    CASE WHEN v.stock = 0
                    THEN 1 ELSE 0 END
                ), 0) AS out_of_stock_count

            FROM product_variants AS v

            INNER JOIN products AS p
                ON p.id = v.product_id

            WHERE v.active = 1

                AND p.active = 1
        ";

        $row = $this->fetchOne(
            $sql,
            [
                'threshold' => self::LOW_STOCK_THRESHOLD,
            ]
        );

        return [
            'active_variants' => (int) $row['active_variants'],

            'total_stock' => (string) $row['total_stock'],

            'low_stock_count' => (int) $row['low_stock_count'],

            'out_of_stock_count' => (int) $row['out_of_stock_count'],
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Revenue Chart
    |--------------------------------------------------------------------------
    |
    | Revenue is grouped by order completion date.
    | Only completed and paid orders are included.
    |
    */

    public function getRevenueChart(int $days = 7): array
    {
        $range = $this->getDateRange($days);

        $sql = "
            SELECT
                DATE(h.completed_at) AS chart_date,

                COALESCE(SUM(o.total), 0) AS revenue,

                COUNT(*) AS order_count

            FROM orders AS o

            INNER JOIN (
                SELECT
                    order_id,

                    MIN(created_at) AS completed_at

                FROM order_status_histories

                WHERE status = :history_status

                GROUP BY order_id
            ) AS h
                ON h.order_id = o.id

            WHERE o.status = :order_status

                AND h.completed_at >= :start_date

                AND h.completed_at < :end_date

                AND EXISTS (
                    SELECT 1

                    FROM payments AS p

                    WHERE p.order_id = o.id

                        AND p.status = :payment_status
                )

            GROUP BY DATE(h.completed_at)

            ORDER BY chart_date ASC
        ";

        $rows = $this->execute(
            $sql,
            [
                'history_status' => Order::STATUS_COMPLETED,

                'order_status' => Order::STATUS_COMPLETED,

                'payment_status' => Payment::STATUS_PAID,

                'start_date' => $range['start']->format(
                    'Y-m-d H:i:s'
                ),

                'end_date' => $range['end']->format(
                    'Y-m-d H:i:s'
                ),
            ]
        )->fetchAll(PDO::FETCH_ASSOC);

        $indexedRows = [];

        foreach ($rows as $row) {
            $indexedRows[$row['chart_date']] = $row;
        }

        $result = [];

        $date = $range['start'];

        while ($date < $range['end']) {
            $key = $date->format('Y-m-d');

            $row = $indexedRows[$key] ?? [];

            $result[] = [
                'date' => $key,

                'label' => $date->format('d/m'),

                'revenue' => (string) ($row['revenue'] ?? '0'),

                'order_count' => (int) ($row['order_count'] ?? 0),
            ];

            $date = $date->modify('+1 day');
        }

        return $result;
    }

    /*
    |--------------------------------------------------------------------------
    | Order Chart
    |--------------------------------------------------------------------------
    */

    public function getOrderChart(int $days = 7): array
    {
        $range = $this->getDateRange($days);

        $sql = "
            SELECT
                DATE(created_at) AS chart_date,

                COUNT(*) AS order_count

            FROM orders

            WHERE created_at >= :start_date

                AND created_at < :end_date

            GROUP BY DATE(created_at)

            ORDER BY chart_date ASC
        ";

        $rows = $this->execute(
            $sql,
            [
                'start_date' => $range['start']->format(
                    'Y-m-d H:i:s'
                ),

                'end_date' => $range['end']->format(
                    'Y-m-d H:i:s'
                ),
            ]
        )->fetchAll(PDO::FETCH_ASSOC);

        $indexedRows = [];

        foreach ($rows as $row) {
            $indexedRows[$row['chart_date']] =
                (int) $row['order_count'];
        }

        $result = [];

        $date = $range['start'];

        while ($date < $range['end']) {
            $key = $date->format('Y-m-d');

            $result[] = [
                'date' => $key,

                'label' => $date->format('d/m'),

                'order_count' => $indexedRows[$key] ?? 0,
            ];

            $date = $date->modify('+1 day');
        }

        return $result;
    }

    /*
    |--------------------------------------------------------------------------
    | Recent Orders
    |--------------------------------------------------------------------------
    */

    public function getRecentOrders(int $limit = 5): array
    {
        $limit = max(1, min($limit, 20));

        $sql = "
            SELECT
                o.id,

                o.user_id,

                o.total,

                o.status,

                o.created_at,

                u.name AS user_name,

                p.method AS payment_method,

                p.status AS payment_status

            FROM orders AS o

            INNER JOIN users AS u
                ON u.id = o.user_id

            LEFT JOIN payments AS p
                ON p.order_id = o.id

            ORDER BY o.id DESC

            LIMIT :limit
        ";

        $rows = $this->execute(
            $sql,
            [
                'limit' => $limit,
            ]
        )->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as &$row) {
            $row['id'] = (int) $row['id'];

            $row['user_id'] = (int) $row['user_id'];

            $row['total'] = (string) $row['total'];

            $row['status_label'] =
                OrderStatusHistory::getStatusLabel(
                    (string) $row['status']
                );
        }

        unset($row);

        return $rows;
    }

    /*
    |--------------------------------------------------------------------------
    | Date Range
    |--------------------------------------------------------------------------
    */

    private function getDateRange(int $days): array
    {
        $days = max(1, min($days, 90));

        // Use the database calendar for TIMESTAMP grouping.
        $databaseDate = $this->pdo
            ->query('SELECT CURRENT_DATE()')
            ->fetchColumn();

        if (!is_string($databaseDate)) {
            throw new RuntimeException(
                'Cannot determine database date.'
            );
        }

        $today = new DateTimeImmutable(
            $databaseDate . ' 00:00:00'
        );

        $start = $today->modify(
            '-' . ($days - 1) . ' days'
        );

        $end = $today->modify('+1 day');

        return [
            'start' => $start,

            'end' => $end,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Prepared Statement
    |--------------------------------------------------------------------------
    */

    private function execute(
        string $sql,
        array $params = []
    ): PDOStatement {
        $statement = $this->pdo->prepare($sql);

        foreach ($params as $key => $value) {
            $type = match (true) {
                $value === null => PDO::PARAM_NULL,

                is_int($value) => PDO::PARAM_INT,

                default => PDO::PARAM_STR,
            };

            $statement->bindValue(
                ':' . $key,
                $value,
                $type
            );
        }

        $statement->execute();

        return $statement;
    }

    /*
    |--------------------------------------------------------------------------
    | Fetch Single Row
    |--------------------------------------------------------------------------
    */

    private function fetchOne(
        string $sql,
        array $params = []
    ): array {
        $row = $this->execute(
            $sql,
            $params
        )->fetch(PDO::FETCH_ASSOC);

        if ($row === false) {
            throw new RuntimeException(
                'Cannot load dashboard statistics.'
            );
        }

        return $row;
    }
}