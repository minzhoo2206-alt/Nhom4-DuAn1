<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Controller;
use App\Models\Dashboard;

final class DashboardController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Dashboard Model
    |--------------------------------------------------------------------------
    */

    private ?Dashboard $dashboardModel = null;

    /*
    |--------------------------------------------------------------------------
    | Dashboard Page
    |--------------------------------------------------------------------------
    |
    | GET /admin
    |
    | Only administrators can access dashboard statistics.
    |
    */

    public function index(): void
    {
        // Only allow GET requests.
        $method = strtoupper(
            $_SERVER['REQUEST_METHOD'] ?? 'GET'
        );

        if ($method !== 'GET') {
            header('Allow: GET');

            $this->abort(
                405,
                'Method Not Allowed'
            );
        }

        // Verify administrator permissions before querying.
        Auth::requireAdmin();

        // Load dashboard statistics from the database.
        $dashboard = $this->getDashboardModel()->getData();

        // Prevent caching of sensitive administrator data.
        header('Cache-Control: no-store, private');

        // Render dashboard using the existing admin layout.
        $this->view(
            'admin/dashboard/index',
            [
                'title' => 'Tổng quan quản trị',

                'dashboard' => $dashboard,

                'overview' => $dashboard['overview'],

                'orders' => $dashboard['orders'],

                'payments' => $dashboard['payments'],

                'products' => $dashboard['products'],

                'customers' => $dashboard['customers'],

                'inventory' => $dashboard['inventory'],

                'revenueChart' => $dashboard['revenue_chart'],

                'orderChart' => $dashboard['order_chart'],

                'recentOrders' => $dashboard['recent_orders'],

                'lowStockVariants' =>
                    $dashboard['low_stock_variants'],

                'outOfStockVariants' =>
                    $dashboard['out_of_stock_variants'],

                'lowStockThreshold' =>
                    $dashboard['low_stock_threshold'],

                'generatedAt' => $dashboard['generated_at'],
            ],
            'layouts/admin'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Lazy Model Initialization
    |--------------------------------------------------------------------------
    */

    private function getDashboardModel(): Dashboard
    {
        if ($this->dashboardModel === null) {
            $this->dashboardModel = new Dashboard();
        }

        return $this->dashboardModel;
    }
}
