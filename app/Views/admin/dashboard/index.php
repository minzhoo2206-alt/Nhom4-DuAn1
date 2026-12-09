<?php

declare(strict_types=1);

use App\Core\View;

/*
|--------------------------------------------------------------------------
| 01. Dashboard Data
|--------------------------------------------------------------------------
*/

/** @var array $overview */
/** @var array $orders */
/** @var array $payments */
/** @var array $products */
/** @var array $customers */
/** @var array $inventory */
/** @var array $revenueChart */
/** @var array $orderChart */
/** @var array $recentOrders */
/** @var array $lowStockVariants */
/** @var array $outOfStockVariants */
/** @var int $lowStockThreshold */
/** @var string $generatedAt */

$overview = $overview ?? [];
$orders = $orders ?? [];
$payments = $payments ?? [];
$products = $products ?? [];
$customers = $customers ?? [];
$inventory = $inventory ?? [];

$revenueChart = $revenueChart ?? [];
$orderChart = $orderChart ?? [];

$recentOrders = $recentOrders ?? [];
$lowStockVariants = $lowStockVariants ?? [];
$outOfStockVariants = $outOfStockVariants ?? [];

$lowStockThreshold = (int) ($lowStockThreshold ?? 5);
$generatedAt = $generatedAt ?? '';

/*
|--------------------------------------------------------------------------
| 02. View Helpers
|--------------------------------------------------------------------------
*/

$e = static fn (mixed $value): string =>
    View::escape($value);

$number = static function (mixed $value): string {
    $value = (string) $value;

    if (!preg_match('/\A-?[0-9]+\z/', $value)) {
        return '—';
    }

    return preg_replace(
        '/\B(?=(\d{3})+(?!\d))/',
        '.',
        $value
    ) ?? $value;
};

$money = static fn (mixed $value): string =>
    $number($value) . ' ₫';

$formatDate = static function (mixed $value): string {
    if (!is_string($value) || $value === '') {
        return '—';
    }

    $timestamp = strtotime($value);

    return $timestamp !== false
        ? date('d/m/Y H:i', $timestamp)
        : '—';
};

/*
|--------------------------------------------------------------------------
| 03. SVG Icons
|--------------------------------------------------------------------------
*/

$icon = static function (
    string $name,
    string $size = 'h-5 w-5'
): string {
    $paths = [

        'dashboard' =>
            '<rect x="3" y="3" width="7" height="7" rx="1"/>'
            . '<rect x="14" y="3" width="7" height="7" rx="1"/>'
            . '<rect x="3" y="14" width="7" height="7" rx="1"/>'
            . '<rect x="14" y="14" width="7" height="7" rx="1"/>',

        'wallet' =>
            '<rect x="3" y="5" width="18" height="15" rx="3"/>'
            . '<path d="M3 9h18"/>'
            . '<path d="M16 15h2"/>',

        'cart' =>
            '<path d="M3 3h2l3 12h11l3-9H6"/>'
            . '<circle cx="9" cy="20" r="1"/>'
            . '<circle cx="18" cy="20" r="1"/>',

        'phone' =>
            '<rect x="6" y="2" width="12" height="20" rx="3"/>'
            . '<path d="M10 18h4"/>',

        'users' =>
            '<circle cx="9" cy="8" r="3"/>'
            . '<path d="M3 20v-2a6 6 0 0 1 12 0v2"/>'
            . '<path d="M16 5a3 3 0 0 1 0 6"/>'
            . '<path d="M21 20v-2a6 6 0 0 0-4-5"/>',

        'chart' =>
            '<path d="M3 3v18h18"/>'
            . '<path d="M8 16v-4M13 16V7M18 16V4"/>',

        'trend' =>
            '<path d="m3 17 6-6 4 4 8-9"/>'
            . '<path d="M15 6h6v6"/>',

        'clock' =>
            '<circle cx="12" cy="12" r="9"/>'
            . '<path d="M12 7v5l3 2"/>',

        'check' =>
            '<circle cx="12" cy="12" r="9"/>'
            . '<path d="m8 12 3 3 5-6"/>',

        'package' =>
            '<path d="m12 2 10 5v10l-10 5-10-5V7Z"/>'
            . '<path d="m2 7 10 5 10-5M12 12v10"/>',

        'alert' =>
            '<path d="M10.3 3.9 2.2 18a2 2 0 0 0 1.7 3h16.2a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/>'
            . '<path d="M12 9v4m0 4h.01"/>',

        'arrow-right' =>
            '<path d="M5 12h14m-7-7 7 7-7 7"/>',

        'refresh' =>
            '<path d="M20 11a8 8 0 1 0-2 6"/>'
            . '<path d="M20 4v7h-7"/>',

        'plus' =>
            '<path d="M12 5v14M5 12h14"/>',

        'tag' =>
            '<path d="M3 3h8l10 10-8 8L3 11Z"/>'
            . '<circle cx="7.5" cy="7.5" r="1"/>',

        'list' =>
            '<path d="M9 6h12M9 12h12M9 18h12"/>'
            . '<path d="M3 6h.01M3 12h.01M3 18h.01"/>',

        'inbox' =>
            '<path d="M4 4h16l2 11v5H2v-5Z"/>'
            . '<path d="M2 15h6l2 3h4l2-3h6"/>',

        'external' =>
            '<path d="M13 5h6v6M19 5l-9 9"/>'
            . '<path d="M19 13v6H5V5h6"/>',

    ];

    return '<svg xmlns="http://www.w3.org/2000/svg"'
        . ' viewBox="0 0 24 24"'
        . ' fill="none"'
        . ' stroke="currentColor"'
        . ' stroke-width="1.8"'
        . ' stroke-linecap="round"'
        . ' stroke-linejoin="round"'
        . ' class="' . View::escape($size) . ' shrink-0"'
        . ' aria-hidden="true">'
        . ($paths[$name] ?? '')
        . '</svg>';
};

/*
|--------------------------------------------------------------------------
| 04. Order Status Configuration
|--------------------------------------------------------------------------
*/

$orderStatuses = [
    'pending' => [
        'label' => 'Chờ xác nhận',
        'key' => 'pending_orders',
        'badge' => 'bg-amber-100 text-amber-800',
        'bar' => 'bg-amber-500',
        'dot' => 'bg-amber-500',
    ],

    'confirmed' => [
        'label' => 'Đã xác nhận',
        'key' => 'confirmed_orders',
        'badge' => 'bg-blue-100 text-blue-800',
        'bar' => 'bg-blue-500',
        'dot' => 'bg-blue-500',
    ],

    'shipping' => [
        'label' => 'Đang giao hàng',
        'key' => 'shipping_orders',
        'badge' => 'bg-violet-100 text-violet-800',
        'bar' => 'bg-violet-500',
        'dot' => 'bg-violet-500',
    ],

    'completed' => [
        'label' => 'Hoàn thành',
        'key' => 'completed_orders',
        'badge' => 'bg-emerald-100 text-emerald-800',
        'bar' => 'bg-emerald-500',
        'dot' => 'bg-emerald-500',
    ],

    'cancelled' => [
        'label' => 'Đã hủy',
        'key' => 'cancelled_orders',
        'badge' => 'bg-red-100 text-red-800',
        'bar' => 'bg-red-500',
        'dot' => 'bg-red-500',
    ],
];

$unknownStatus = [
    'label' => 'Chưa xác định',
    'badge' => 'bg-slate-100 text-slate-700',
];

$paymentStatuses = [
    'pending' => [
        'label' => 'Chưa thanh toán',
        'class' => 'text-amber-700',
    ],

    'paid' => [
        'label' => 'Đã thanh toán',
        'class' => 'text-emerald-700',
    ],

    'failed' => [
        'label' => 'Thất bại',
        'class' => 'text-red-700',
    ],

    'cancelled' => [
        'label' => 'Đã hủy',
        'class' => 'text-red-700',
    ],
];

/*
|--------------------------------------------------------------------------
| 05. Overview Cards
|--------------------------------------------------------------------------
*/

$cards = [
    [
        'label' => 'Doanh thu',
        'value' => $money($overview['revenue'] ?? 0),
        'description' => 'Đơn hoàn thành và đã thanh toán',
        'icon' => 'wallet',
        'color' => 'bg-emerald-50 text-emerald-600',
        'href' => '/admin/orders?status=completed',
    ],

    [
        'label' => 'Tổng đơn hàng',
        'value' => $number($overview['total_orders'] ?? 0),
        'description' => $number(
            $orders['pending_orders'] ?? 0
        ) . ' đơn chờ xác nhận',
        'icon' => 'cart',
        'color' => 'bg-blue-50 text-blue-600',
        'href' => '/admin/orders',
    ],

    [
        'label' => 'Tổng sản phẩm',
        'value' => $number($overview['total_products'] ?? 0),
        'description' => $number(
            $products['active_products'] ?? 0
        ) . ' sản phẩm đang hoạt động',
        'icon' => 'phone',
        'color' => 'bg-violet-50 text-violet-600',
        'href' => '/admin/products',
    ],

    [
        'label' => 'Khách hàng',
        'value' => $number($overview['total_customers'] ?? 0),
        'description' => $number(
            $customers['active_customers'] ?? 0
        ) . ' tài khoản hoạt động',
        'icon' => 'users',
        'color' => 'bg-orange-50 text-orange-600',
        'href' => null,
    ],
];

/*
|--------------------------------------------------------------------------
| 06. Chart Calculations
|--------------------------------------------------------------------------
*/

$totalOrders = max(
    0,
    (int) ($overview['total_orders'] ?? 0)
);

$maxRevenue = 1.0;

foreach ($revenueChart as $point) {
    $maxRevenue = max(
        $maxRevenue,
        (float) ($point['revenue'] ?? 0)
    );
}

$maxOrderCount = 1;

foreach ($orderChart as $point) {
    $maxOrderCount = max(
        $maxOrderCount,
        (int) ($point['order_count'] ?? 0)
    );
}

$percentage = static function (
    float $value,
    float $maximum
): string {
    if ($maximum <= 0) {
        return '0';
    }

    return number_format(
        min(100, max(0, $value / $maximum * 100)),
        2,
        '.',
        ''
    );
};

/*
|--------------------------------------------------------------------------
| 07. Quick Actions
|--------------------------------------------------------------------------
*/

$quickActions = [
    [
        'label' => 'Thêm sản phẩm',
        'description' => 'Tạo sản phẩm mới',
        'href' => '/admin/products/create',
        'icon' => 'plus',
        'color' => 'bg-blue-50 text-blue-600',
    ],

    [
        'label' => 'Quản lý đơn hàng',
        'description' => 'Xử lý đơn hàng của khách',
        'href' => '/admin/orders',
        'icon' => 'cart',
        'color' => 'bg-emerald-50 text-emerald-600',
    ],

    [
        'label' => 'Quản lý tồn kho',
        'description' => 'Theo dõi nhập xuất kho',
        'href' => '/admin/inventory',
        'icon' => 'package',
        'color' => 'bg-violet-50 text-violet-600',
    ],

    [
        'label' => 'Tạo mã giảm giá',
        'description' => 'Thiết lập khuyến mãi',
        'href' => '/admin/coupons/create',
        'icon' => 'tag',
        'color' => 'bg-orange-50 text-orange-600',
    ],
];

$stockGroups = [
    [
        'title' => 'Sản phẩm sắp hết hàng',
        'description' => 'Tồn kho từ 1 đến '
            . $lowStockThreshold,
        'items' => $lowStockVariants,
        'count' => $inventory['low_stock_count'] ?? 0,
        'color' => 'bg-amber-50 text-amber-700',
        'badge' => 'bg-amber-100 text-amber-800',
        'empty' => 'Không có biến thể sắp hết hàng.',
    ],

    [
        'title' => 'Sản phẩm hết hàng',
        'description' => 'Biến thể có tồn kho bằng 0',
        'items' => $outOfStockVariants,
        'count' => $inventory['out_of_stock_count'] ?? 0,
        'color' => 'bg-red-50 text-red-700',
        'badge' => 'bg-red-100 text-red-800',
        'empty' => 'Không có biến thể hết hàng.',
    ],
];

?>

<style>
    #admin-dashboard {
        min-width: 0;
    }

    #admin-dashboard .dashboard-wrap {
        min-width: 0;
        overflow-wrap: anywhere;
    }

    #admin-dashboard .dashboard-number {
        font-variant-numeric: tabular-nums;
        overflow-wrap: anywhere;
    }

    #admin-dashboard a:focus-visible {
        outline: 2px solid #2563eb;
        outline-offset: 3px;
    }

    #admin-dashboard .dashboard-chart-grid {
        background-image: repeating-linear-gradient(
            to top,
            #e2e8f0 0,
            #e2e8f0 1px,
            transparent 1px,
            transparent 25%
        );
    }

    @media (prefers-reduced-motion: reduce) {
        #admin-dashboard *,
        #admin-dashboard *::before,
        #admin-dashboard *::after {
            transition-duration: 0.01ms !important;
            animation-duration: 0.01ms !important;
        }
    }
</style>

<div
    id="admin-dashboard"
    class="mx-auto w-full max-w-[1600px] space-y-5 sm:space-y-6"
>

    <!-- ====================================================== -->
    <!-- 08. Page Header                                       -->
    <!-- ====================================================== -->

    <header class="flex min-w-0 flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">

        <div class="min-w-0">

            <div class="mb-2 flex items-center gap-2 text-sm font-medium text-blue-600">

                <?= $icon('dashboard', 'h-4 w-4') ?>

                Tổng quan quản trị

            </div>

            <h1
                id="dashboard-title"
                class="dashboard-wrap text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl"
            >
                Tổng quan cửa hàng
            </h1>

            <p class="mt-2 text-sm leading-relaxed text-slate-500">
                Theo dõi hoạt động kinh doanh, đơn hàng
                và tình trạng tồn kho của cửa hàng.
            </p>

        </div>

        <div class="flex min-w-0 flex-col gap-2 sm:items-end">

            <a
                href="/admin"
                class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:border-blue-300 hover:text-blue-600"
            >

                <?= $icon('refresh') ?>

                Làm mới dữ liệu

            </a>

            <p class="dashboard-wrap text-xs text-slate-500">
                Cập nhật: <?= $e($formatDate($generatedAt)) ?>
            </p>

        </div>

    </header>

    <!-- ====================================================== -->
    <!-- 09. Overview Cards                                    -->
    <!-- ====================================================== -->

    <section
        id="dashboard-overview"
        aria-label="Thống kê tổng quan"
        class="grid min-w-0 grid-cols-1 gap-3 sm:grid-cols-2 sm:gap-4 2xl:grid-cols-4"
    >

        <?php foreach ($cards as $card): ?>

            <article class="flex min-w-0 flex-col rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">

                <div class="flex min-w-0 items-center justify-between gap-3">

                    <span class="dashboard-wrap text-sm font-medium text-slate-500">

                        <?= $e($card['label']) ?>

                    </span>

                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl <?= $e($card['color']) ?>">

                        <?= $icon($card['icon'], 'h-6 w-6') ?>

                    </span>

                </div>

                <p class="dashboard-number mt-4 text-2xl font-bold tracking-tight text-slate-900">

                    <?= $e($card['value']) ?>

                </p>

                <p class="dashboard-wrap mt-2 flex-1 text-xs leading-relaxed text-slate-500">

                    <?= $e($card['description']) ?>

                </p>

                <?php if ($card['href'] !== null): ?>

                    <a
                        href="<?= $e($card['href']) ?>"
                        class="mt-3 inline-flex min-h-11 items-center gap-2 border-t border-slate-100 pt-2 text-sm font-semibold text-blue-600 hover:text-blue-800"
                    >

                        Xem chi tiết

                        <?= $icon('arrow-right', 'h-4 w-4') ?>

                    </a>

                <?php endif; ?>

            </article>

        <?php endforeach; ?>

    </section>

    <!-- ====================================================== -->
    <!-- 10. Additional Statistics                            -->
    <!-- ====================================================== -->

    <section
        aria-label="Thống kê bổ sung"
        class="grid min-w-0 grid-cols-1 gap-3 sm:grid-cols-3"
    >

        <article class="min-w-0 rounded-xl border border-emerald-100 bg-emerald-50 p-4">

            <div class="flex items-center gap-2 text-sm font-medium text-emerald-800">

                <?= $icon('check') ?>

                Tiền đã thanh toán

            </div>

            <p class="dashboard-number mt-3 text-xl font-bold text-emerald-900">

                <?= $e($money($overview['paid_amount'] ?? 0)) ?>

            </p>

            <p class="mt-1 text-xs text-emerald-700">
                Tổng tiền được hệ thống ghi nhận đã thu.
            </p>

        </article>

        <article class="min-w-0 rounded-xl border border-blue-100 bg-blue-50 p-4">

            <div class="flex items-center gap-2 text-sm font-medium text-blue-800">

                <?= $icon('package') ?>

                Biến thể sản phẩm

            </div>

            <p class="dashboard-number mt-3 text-xl font-bold text-blue-900">

                <?= $e($number($products['total_variants'] ?? 0)) ?>

            </p>

            <p class="mt-1 text-xs text-blue-700">

                <?= $e($number($inventory['active_variants'] ?? 0)) ?>

                biến thể thuộc sản phẩm đang bán.

            </p>

        </article>

        <article class="min-w-0 rounded-xl border border-violet-100 bg-violet-50 p-4">

            <div class="flex items-center gap-2 text-sm font-medium text-violet-800">

                <?= $icon('package') ?>

                Tổng tồn kho đang bán

            </div>

            <p class="dashboard-number mt-3 text-xl font-bold text-violet-900">

                <?= $e($number($inventory['total_stock'] ?? 0)) ?>

            </p>

            <p class="mt-1 text-xs text-violet-700">
                Số lượng của các biến thể đang hoạt động.
            </p>

        </article>

    </section>

    <!-- ====================================================== -->
    <!-- 11. Revenue Chart and Order Status                    -->
    <!-- ====================================================== -->

    <div class="grid min-w-0 grid-cols-1 gap-5 xl:grid-cols-[minmax(0,1.6fr)_minmax(0,1fr)]">

        <!-- Revenue Chart -->

        <section
            id="dashboard-revenue"
            aria-labelledby="dashboard-revenue-title"
            class="min-w-0 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-6"
        >

            <div class="flex min-w-0 items-start justify-between gap-3">

                <div class="min-w-0">

                    <h2
                        id="dashboard-revenue-title"
                        class="dashboard-wrap text-lg font-bold text-slate-900"
                    >
                        Doanh thu 7 ngày gần nhất
                    </h2>

                    <p class="mt-1 text-xs leading-relaxed text-slate-500">
                        Theo ngày hoàn thành đơn hàng đã thanh toán.
                    </p>

                </div>

                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-600">

                    <?= $icon('trend') ?>

                </span>

            </div>

            <?php if ($revenueChart === []): ?>

                <div class="flex min-h-52 flex-col items-center justify-center gap-3 text-center text-slate-400">

                    <?= $icon('chart', 'h-10 w-10') ?>

                    <p class="text-sm">
                        Chưa có dữ liệu biểu đồ.
                    </p>

                </div>

            <?php else: ?>

                <div class="mt-6 min-w-0">

                    <div
                        aria-hidden="true"
                        class="dashboard-chart-grid grid h-44 min-w-0 grid-cols-7 items-end gap-2 border-b border-slate-200 px-1 sm:h-56 sm:gap-4 sm:px-3"
                    >

                        <?php foreach ($revenueChart as $point): ?>

                            <?php
                            $value = (float) (
                                $point['revenue'] ?? 0
                            );

                            $height = $percentage(
                                $value,
                                $maxRevenue
                            );
                            ?>

                            <div class="flex h-full min-w-0 items-end justify-center">

                                <div
                                    title="<?= $e(
                                        ($point['label'] ?? '')
                                        . ': '
                                        . $money(
                                            $point['revenue'] ?? 0
                                        )
                                    ) ?>"
                                    class="w-full max-w-12 rounded-t-md bg-blue-500 transition-colors hover:bg-blue-700"
                                    style="height: <?= $e($height) ?>%;"
                                ></div>

                            </div>

                        <?php endforeach; ?>

                    </div>

                    <div class="mt-3 grid min-w-0 grid-cols-7 gap-1 text-center text-[10px] text-slate-500 sm:text-xs">

                        <?php foreach ($revenueChart as $point): ?>

                            <span class="dashboard-wrap">

                                <?= $e($point['label'] ?? '') ?>

                            </span>

                        <?php endforeach; ?>

                    </div>

                </div>

                <details class="mt-5 rounded-xl border border-slate-200">

                    <summary class="min-h-11 cursor-pointer px-3 py-3 text-sm font-medium text-slate-600">
                        Xem số liệu doanh thu từng ngày
                    </summary>

                    <dl class="divide-y divide-slate-100 border-t border-slate-200 px-3">

                        <?php foreach ($revenueChart as $point): ?>

                            <div class="grid min-w-0 grid-cols-[auto_minmax(0,1fr)] gap-3 py-3 text-sm">

                                <dt class="text-slate-500">

                                    <?= $e($point['label'] ?? '') ?>

                                </dt>

                                <dd class="dashboard-number text-right font-semibold text-slate-800">

                                    <?= $e(
                                        $money(
                                            $point['revenue'] ?? 0
                                        )
                                    ) ?>

                                </dd>

                            </div>

                        <?php endforeach; ?>

                    </dl>

                </details>

            <?php endif; ?>

        </section>

        <!-- Order Status -->

        <section
            id="dashboard-order-status"
            aria-labelledby="dashboard-status-title"
            class="min-w-0 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-6"
        >

            <h2
                id="dashboard-status-title"
                class="text-lg font-bold text-slate-900"
            >
                Trạng thái đơn hàng
            </h2>

            <p class="mt-1 text-xs text-slate-500">
                Phân bố toàn bộ đơn hàng trong hệ thống.
            </p>

            <div class="mt-5 rounded-xl bg-slate-50 p-4">

                <p class="text-xs font-medium text-slate-500">
                    Tổng số đơn hàng
                </p>

                <p class="dashboard-number mt-1 text-3xl font-bold text-slate-900">

                    <?= $e($number($totalOrders)) ?>

                </p>

            </div>

            <div class="mt-5 space-y-5">

                <?php foreach ($orderStatuses as $status => $config): ?>

                    <?php
                    $count = max(
                        0,
                        (int) ($orders[$config['key']] ?? 0)
                    );

                    $percent = $percentage(
                        (float) $count,
                        (float) $totalOrders
                    );
                    ?>

                    <div class="min-w-0">

                        <div class="mb-2 flex min-w-0 items-center justify-between gap-3 text-sm">

                            <a
                                href="/admin/orders?status=<?= $e($status) ?>"
                                class="inline-flex min-h-11 min-w-0 items-center gap-2 text-slate-600 hover:text-blue-600"
                            >

                                <span class="h-2.5 w-2.5 shrink-0 rounded-full <?= $e($config['dot']) ?>"></span>

                                <span class="dashboard-wrap">

                                    <?= $e($config['label']) ?>

                                </span>

                            </a>

                            <span class="shrink-0 font-semibold text-slate-900">

                                <?= $e($number($count)) ?>

                            </span>

                        </div>

                        <div
                            class="h-2 overflow-hidden rounded-full bg-slate-100"
                            role="progressbar"
                            aria-label="<?= $e($config['label']) ?>"
                            aria-valuemin="0"
                            aria-valuemax="100"
                            aria-valuenow="<?= $e($percent) ?>"
                        >

                            <div
                                class="h-full rounded-full <?= $e($config['bar']) ?>"
                                style="width: <?= $e($percent) ?>%;"
                            ></div>

                        </div>

                        <p class="mt-1 text-right text-xs text-slate-500">

                            <?= $e($percent) ?>%

                        </p>

                    </div>

                <?php endforeach; ?>

            </div>

        </section>

    </div>

    <!-- ====================================================== -->
    <!-- 12. Order Chart                                       -->
    <!-- ====================================================== -->

    <section
        id="dashboard-order-chart"
        aria-labelledby="dashboard-order-chart-title"
        class="min-w-0 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-6"
    >

        <div class="flex items-start justify-between gap-3">

            <div class="min-w-0">

                <h2
                    id="dashboard-order-chart-title"
                    class="text-lg font-bold text-slate-900"
                >
                    Đơn hàng 7 ngày gần nhất
                </h2>

                <p class="mt-1 text-xs text-slate-500">
                    Số đơn được tạo theo từng ngày.
                </p>

            </div>

            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">

                <?= $icon('chart') ?>

            </span>

        </div>

        <?php if ($orderChart === []): ?>

            <p class="py-10 text-center text-sm text-slate-500">
                Chưa có dữ liệu đơn hàng.
            </p>

        <?php else: ?>

            <div class="mt-6 grid min-w-0 grid-cols-7 gap-2 sm:gap-5">

                <?php foreach ($orderChart as $point): ?>

                    <?php
                    $count = max(
                        0,
                        (int) ($point['order_count'] ?? 0)
                    );

                    $height = $percentage(
                        (float) $count,
                        (float) $maxOrderCount
                    );
                    ?>

                    <div class="min-w-0 text-center">

                        <div class="dashboard-number mb-2 text-xs font-bold text-slate-700 sm:text-sm">

                            <?= $e($number($count)) ?>

                        </div>

                        <div class="flex h-24 items-end justify-center rounded-lg bg-slate-50 p-1 sm:h-36 sm:p-2">

                            <div
                                aria-hidden="true"
                                class="w-full max-w-16 rounded-t-md bg-emerald-500"
                                style="height: <?= $e($height) ?>%;"
                            ></div>

                        </div>

                        <p class="dashboard-wrap mt-2 text-[10px] text-slate-500 sm:text-xs">

                            <?= $e($point['label'] ?? '') ?>

                        </p>

                    </div>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>

    </section>

    <!-- ====================================================== -->
    <!-- 13. Recent Orders                                     -->
    <!-- ====================================================== -->

    <section
        id="dashboard-recent-orders"
        aria-labelledby="dashboard-recent-orders-title"
        class="min-w-0 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm"
    >

        <div class="flex min-w-0 flex-wrap items-center justify-between gap-3 border-b border-slate-100 p-4 sm:p-6">

            <div class="min-w-0">

                <h2
                    id="dashboard-recent-orders-title"
                    class="text-lg font-bold text-slate-900"
                >
                    Đơn hàng gần đây
                </h2>

                <p class="mt-1 text-xs text-slate-500">
                    5 đơn hàng mới nhất của cửa hàng.
                </p>

            </div>

            <a
                href="/admin/orders"
                class="inline-flex min-h-11 items-center gap-2 text-sm font-semibold text-blue-600 hover:text-blue-800"
            >

                Xem tất cả

                <?= $icon('arrow-right', 'h-4 w-4') ?>

            </a>

        </div>

        <?php if ($recentOrders === []): ?>

            <div class="flex flex-col items-center justify-center gap-3 px-4 py-12 text-center">

                <span class="flex h-16 w-16 items-center justify-center rounded-full bg-slate-100 text-slate-400">

                    <?= $icon('inbox', 'h-8 w-8') ?>

                </span>

                <h3 class="font-semibold text-slate-700">
                    Chưa có đơn hàng
                </h3>

                <p class="text-sm text-slate-500">
                    Đơn hàng mới sẽ được hiển thị tại đây.
                </p>

            </div>

        <?php else: ?>

            <!-- Desktop Table -->

            <div class="hidden overflow-x-auto xl:block">

                <table class="w-full min-w-[760px] text-left text-sm">

                    <thead class="bg-slate-50 text-xs font-semibold uppercase text-slate-500">

                        <tr>
                            <th scope="col" class="px-5 py-4">
                                Mã đơn
                            </th>

                            <th scope="col" class="px-5 py-4">
                                Khách hàng
                            </th>

                            <th scope="col" class="px-5 py-4">
                                Tổng tiền
                            </th>

                            <th scope="col" class="px-5 py-4">
                                Trạng thái
                            </th>

                            <th scope="col" class="px-5 py-4">
                                Thanh toán
                            </th>

                            <th scope="col" class="px-5 py-4">
                                Thao tác
                            </th>
                        </tr>

                    </thead>

                    <tbody class="divide-y divide-slate-100">

                        <?php foreach ($recentOrders as $order): ?>

                            <?php
                            $orderId = (int) ($order['id'] ?? 0);

                            $status = $orderStatuses[
                                $order['status'] ?? ''
                            ] ?? $unknownStatus;

                            $payment = $paymentStatuses[
                                $order['payment_status'] ?? ''
                            ] ?? [
                                'label' => 'Chưa xác định',
                                'class' => 'text-slate-500',
                            ];
                            ?>

                            <tr class="transition-colors hover:bg-slate-50">

                                <td class="px-5 py-4">

                                    <p class="font-bold text-slate-900">

                                        #<?= $e($orderId) ?>

                                    </p>

                                    <p class="mt-1 whitespace-nowrap text-xs text-slate-500">

                                        <?= $e(
                                            $formatDate(
                                                $order['created_at'] ?? ''
                                            )
                                        ) ?>

                                    </p>

                                </td>

                                <td class="dashboard-wrap max-w-48 px-5 py-4 font-medium text-slate-700">

                                    <?= $e(
                                        $order['user_name'] ?? '—'
                                    ) ?>

                                </td>

                                <td class="dashboard-number whitespace-nowrap px-5 py-4 font-semibold text-slate-900">

                                    <?= $e(
                                        $money($order['total'] ?? 0)
                                    ) ?>

                                </td>

                                <td class="px-5 py-4">

                                    <span class="inline-block rounded-full px-3 py-1.5 text-xs font-semibold <?= $e($status['badge']) ?>">

                                        <?= $e($status['label']) ?>

                                    </span>

                                </td>

                                <td class="px-5 py-4">

                                    <span class="text-xs font-medium <?= $e($payment['class']) ?>">

                                        <?= $e($payment['label']) ?>

                                    </span>

                                </td>

                                <td class="px-5 py-4">

                                    <?php if ($orderId > 0): ?>

                                        <a
                                            href="/admin/orders/<?= $e($orderId) ?>"
                                            class="inline-flex min-h-11 items-center gap-1 whitespace-nowrap text-sm font-semibold text-blue-600 hover:text-blue-800"
                                        >

                                            Chi tiết

                                            <?= $icon('arrow-right', 'h-4 w-4') ?>

                                        </a>

                                    <?php endif; ?>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

            <!-- Mobile / Tablet Cards -->

            <div class="divide-y divide-slate-100 xl:hidden">

                <?php foreach ($recentOrders as $order): ?>

                    <?php
                    $orderId = (int) ($order['id'] ?? 0);

                    $status = $orderStatuses[
                        $order['status'] ?? ''
                    ] ?? $unknownStatus;

                    $payment = $paymentStatuses[
                        $order['payment_status'] ?? ''
                    ] ?? [
                        'label' => 'Chưa xác định',
                        'class' => 'text-slate-500',
                    ];
                    ?>

                    <article class="min-w-0 space-y-3 p-4 sm:p-5">

                        <div class="flex min-w-0 flex-wrap items-center justify-between gap-2">

                            <p class="font-bold text-slate-900">

                                Đơn hàng #<?= $e($orderId) ?>

                            </p>

                            <span class="rounded-full px-3 py-1.5 text-xs font-semibold <?= $e($status['badge']) ?>">

                                <?= $e($status['label']) ?>

                            </span>

                        </div>

                        <dl class="grid min-w-0 grid-cols-1 gap-3 text-sm sm:grid-cols-2">

                            <div class="min-w-0">

                                <dt class="text-xs text-slate-500">
                                    Khách hàng
                                </dt>

                                <dd class="dashboard-wrap mt-1 font-medium text-slate-800">

                                    <?= $e(
                                        $order['user_name'] ?? '—'
                                    ) ?>

                                </dd>

                            </div>

                            <div class="min-w-0">

                                <dt class="text-xs text-slate-500">
                                    Tổng tiền
                                </dt>

                                <dd class="dashboard-number mt-1 font-bold text-slate-900">

                                    <?= $e(
                                        $money($order['total'] ?? 0)
                                    ) ?>

                                </dd>

                            </div>

                            <div class="min-w-0">

                                <dt class="text-xs text-slate-500">
                                    Thanh toán
                                </dt>

                                <dd class="mt-1 font-medium <?= $e($payment['class']) ?>">

                                    <?= $e($payment['label']) ?>

                                </dd>

                            </div>

                            <div class="min-w-0">

                                <dt class="text-xs text-slate-500">
                                    Ngày đặt
                                </dt>

                                <dd class="mt-1 text-slate-700">

                                    <?= $e(
                                        $formatDate(
                                            $order['created_at'] ?? ''
                                        )
                                    ) ?>

                                </dd>

                            </div>

                        </dl>

                        <?php if ($orderId > 0): ?>

                            <a
                                href="/admin/orders/<?= $e($orderId) ?>"
                                class="flex min-h-11 items-center justify-center gap-2 rounded-lg border border-blue-200 bg-blue-50 px-3 py-2 text-sm font-semibold text-blue-700 hover:bg-blue-100"
                            >

                                Xem chi tiết đơn hàng

                                <?= $icon('arrow-right', 'h-4 w-4') ?>

                            </a>

                        <?php endif; ?>

                    </article>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>

    </section>

    <!-- ====================================================== -->
    <!-- 14. Inventory Alerts                                  -->
    <!-- ====================================================== -->

    <section
        id="dashboard-inventory"
        aria-label="Cảnh báo tồn kho"
        class="grid min-w-0 grid-cols-1 gap-5 xl:grid-cols-2"
    >

        <?php foreach ($stockGroups as $group): ?>

            <article class="min-w-0 rounded-2xl border border-slate-200 bg-white shadow-sm">

                <div class="flex min-w-0 items-start gap-3 border-b border-slate-100 p-4 sm:p-5">

                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl <?= $e($group['color']) ?>">

                        <?= $icon('alert', 'h-6 w-6') ?>

                    </span>

                    <div class="min-w-0 flex-1">

                        <h2 class="dashboard-wrap font-bold text-slate-900">

                            <?= $e($group['title']) ?>

                        </h2>

                        <p class="mt-1 text-xs text-slate-500">

                            <?= $e($group['description']) ?>

                        </p>

                    </div>

                    <span class="dashboard-number rounded-lg px-3 py-2 text-sm font-bold <?= $e($group['badge']) ?>">

                        <?= $e($number($group['count'])) ?>

                    </span>

                </div>

                <?php if ($group['items'] === []): ?>

                    <div class="flex flex-col items-center gap-3 px-4 py-10 text-center">

                        <span class="text-emerald-600">

                            <?= $icon('check', 'h-9 w-9') ?>

                        </span>

                        <p class="text-sm text-slate-500">

                            <?= $e($group['empty']) ?>

                        </p>

                    </div>

                <?php else: ?>

                    <div class="divide-y divide-slate-100 px-4 sm:px-5">

                        <?php foreach ($group['items'] as $variant): ?>

                            <?php
                            $variantId = (int) (
                                $variant['id'] ?? 0
                            );

                            $stock = max(
                                0,
                                (int) ($variant['stock'] ?? 0)
                            );

                            $variantName = trim(
                                (string) ($variant['color'] ?? '')
                                . ' '
                                . (string) ($variant['storage'] ?? '')
                            );
                            ?>

                            <div class="flex min-w-0 items-start gap-3 py-4">

                                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-500">

                                    <?= $icon('phone') ?>

                                </span>

                                <div class="min-w-0 flex-1">

                                    <?php if ($variantId > 0): ?>

                                        <a
                                            href="/admin/inventory/<?= $e($variantId) ?>"
                                            class="dashboard-wrap inline-flex min-h-11 items-center text-sm font-semibold text-slate-800 hover:text-blue-600"
                                        >

                                            <?= $e(
                                                $variant['product_name']
                                                ?? $variant['sku']
                                                ?? 'Biến thể sản phẩm'
                                            ) ?>

                                        </a>

                                    <?php else: ?>

                                        <p class="dashboard-wrap text-sm font-semibold text-slate-800">

                                            <?= $e(
                                                $variant['sku']
                                                ?? 'Biến thể sản phẩm'
                                            ) ?>

                                        </p>

                                    <?php endif; ?>

                                    <p class="dashboard-wrap text-xs text-slate-500">

                                        SKU:

                                        <?= $e($variant['sku'] ?? '—') ?>

                                    </p>

                                    <?php if ($variantName !== ''): ?>

                                        <p class="dashboard-wrap mt-1 text-xs text-slate-500">

                                            <?= $e($variantName) ?>

                                        </p>

                                    <?php endif; ?>

                                </div>

                                <div class="min-w-0 text-right">

                                    <span class="dashboard-number inline-block rounded-lg px-2.5 py-1.5 text-sm font-bold <?= $e($group['badge']) ?>">

                                        <?= $e($number($stock)) ?>

                                    </span>

                                    <p class="mt-1 text-xs text-slate-500">
                                        Tồn kho
                                    </p>

                                </div>

                            </div>

                        <?php endforeach; ?>

                    </div>

                <?php endif; ?>

                <div class="border-t border-slate-100 p-4">

                    <a
                        href="/admin/inventory"
                        class="flex min-h-11 items-center justify-center gap-2 rounded-lg border border-slate-200 px-3 py-2 text-sm font-semibold text-slate-700 transition hover:border-blue-200 hover:bg-blue-50 hover:text-blue-700"
                    >

                        Quản lý tồn kho

                        <?= $icon('arrow-right', 'h-4 w-4') ?>

                    </a>

                </div>

            </article>

        <?php endforeach; ?>

    </section>

    <!-- ====================================================== -->
    <!-- 15. Quick Actions                                     -->
    <!-- ====================================================== -->

    <section
        id="dashboard-quick-actions"
        aria-labelledby="dashboard-quick-actions-title"
        class="min-w-0 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-6"
    >

        <h2
            id="dashboard-quick-actions-title"
            class="text-lg font-bold text-slate-900"
        >
            Thao tác nhanh
        </h2>

        <p class="mt-1 text-xs text-slate-500">
            Truy cập nhanh các chức năng quản trị thường dùng.
        </p>

        <div class="mt-5 grid min-w-0 grid-cols-1 gap-3 sm:grid-cols-2 2xl:grid-cols-4">

            <?php foreach ($quickActions as $action): ?>

                <a
                    href="<?= $e($action['href']) ?>"
                    class="group flex min-h-24 min-w-0 items-center gap-3 rounded-xl border border-slate-200 p-3 transition hover:border-blue-300 hover:bg-blue-50/40"
                >

                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl <?= $e($action['color']) ?>">

                        <?= $icon($action['icon'], 'h-6 w-6') ?>

                    </span>

                    <div class="min-w-0 flex-1">

                        <p class="dashboard-wrap text-sm font-semibold text-slate-800 group-hover:text-blue-700">

                            <?= $e($action['label']) ?>

                        </p>

                        <p class="dashboard-wrap mt-1 text-xs leading-relaxed text-slate-500">

                            <?= $e($action['description']) ?>

                        </p>

                    </div>

                    <span class="text-slate-400 group-hover:text-blue-600">

                        <?= $icon('arrow-right', 'h-4 w-4') ?>

                    </span>

                </a>

            <?php endforeach; ?>

        </div>

    </section>

    <!-- ====================================================== -->
    <!-- 16. Dashboard Information                             -->
    <!-- ====================================================== -->

    <footer class="flex min-w-0 flex-col gap-3 rounded-xl border border-slate-200 bg-white p-4 text-xs text-slate-500 sm:flex-row sm:items-center sm:justify-between">

        <div class="flex min-w-0 items-start gap-2">

            <?= $icon('clock', 'h-4 w-4') ?>

            <span class="dashboard-wrap">
                Dữ liệu được tổng hợp từ hệ thống
                tại thời điểm tải trang.
            </span>

        </div>

        <a
            href="/"
            target="_blank"
            rel="noopener noreferrer"
            class="inline-flex min-h-11 items-center gap-2 font-semibold text-blue-600 hover:text-blue-800"
        >

            Xem website cửa hàng

            <?= $icon('external', 'h-4 w-4') ?>

        </a>

    </footer>

</div>
