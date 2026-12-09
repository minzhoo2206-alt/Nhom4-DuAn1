<?php

declare(strict_types=1);

use App\Core\View;

/*
|--------------------------------------------------------------------------
| 01. View Data
|--------------------------------------------------------------------------
*/

/** @var array $orders */
/** @var array $pagination */
/** @var array $statuses */
/** @var string|null $selectedStatus */

$orders = $orders ?? [];
$pagination = $pagination ?? [];
$statuses = $statuses ?? [];
$selectedStatus = $selectedStatus ?? null;

$currentPage = max(1, (int) (
    $pagination['current_page']
    ?? $pagination['page']
    ?? 1
));

$totalPages = max(1, (int) (
    $pagination['total_pages'] ?? 1
));

$totalOrders = (int) (
    $pagination['total'] ?? count($orders)
);

/*
|--------------------------------------------------------------------------
| 02. View Helpers
|--------------------------------------------------------------------------
*/

$e = static fn (mixed $value): string =>
    View::escape($value);

$money = static fn (int $amount): string =>
    number_format($amount, 0, ',', '.') . ' ₫';

$orderUrl = static function (
    ?string $status = null,
    int $page = 1
): string {
    $params = [];

    if ($status !== null && $status !== '') {
        $params['status'] = $status;
    }

    if ($page > 1) {
        $params['page'] = $page;
    }

    return '/orders' . (
        $params === []
            ? ''
            : '?' . http_build_query($params)
    );
};

$statusClasses = [
    'pending' => 'bg-amber-100 text-amber-700',
    'confirmed' => 'bg-blue-100 text-blue-700',
    'shipping' => 'bg-indigo-100 text-indigo-700',
    'completed' => 'bg-emerald-100 text-emerald-700',
    'cancelled' => 'bg-red-100 text-red-700',
];

$tabs = ['' => 'Tất cả'] + $statuses;

?>

<div class="mx-auto max-w-5xl space-y-6">

    <!-- Breadcrumb -->
    <nav
        aria-label="Đường dẫn"
        class="flex items-center gap-2 text-sm text-slate-500"
    >
        <a href="/" class="hover:text-blue-600">
            Trang chủ
        </a>

        <span>/</span>

        <span aria-current="page" class="font-medium text-slate-900">
            Đơn hàng của tôi
        </span>
    </nav>

    <!-- Page heading -->
    <div>
        <h1
            id="orders-title"
            class="text-2xl font-bold text-slate-900 sm:text-3xl"
        >
            Đơn hàng của tôi
        </h1>

        <p class="mt-2 text-sm text-slate-500">
            Quản lý và theo dõi trạng thái đơn hàng của bạn.
        </p>
    </div>

    <!-- Status filters -->
    <nav
        id="order-filters"
        aria-label="Lọc trạng thái đơn hàng"
        class="flex flex-wrap gap-2 rounded-xl border border-slate-200 bg-white p-3"
    >
        <?php foreach ($tabs as $value => $label): ?>

            <?php
            $active = ($selectedStatus ?? '') === $value;

            $tabClass = $active
                ? 'bg-blue-600 text-white'
                : 'text-slate-600 hover:bg-blue-50 hover:text-blue-600';
            ?>

            <a
                href="<?= $e($orderUrl($value)) ?>"
                class="rounded-lg px-4 py-2.5 text-sm font-semibold transition <?= $e($tabClass) ?>"
                <?= $active ? 'aria-current="page"' : '' ?>
            >
                <?= $e($label) ?>
            </a>

        <?php endforeach; ?>
    </nav>

    <!-- Order count -->
    <div class="flex items-center justify-between gap-3">
        <p class="text-sm text-slate-500">
            Tìm thấy
            <strong class="text-slate-900">
                <?= $e($totalOrders) ?>
            </strong>
            đơn hàng
        </p>

        <a
            href="/products"
            class="text-sm font-semibold text-blue-600 hover:underline"
        >
            Tiếp tục mua sắm
        </a>
    </div>

    <?php if ($orders === []): ?>

        <!-- Empty state -->
        <section
            id="orders-empty-state"
            class="rounded-2xl border border-slate-200 bg-white p-8 text-center sm:p-12"
        >
            <div class="mx-auto mb-5 flex h-20 w-20 items-center justify-center rounded-full bg-blue-50 text-blue-600">

                <svg
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.5"
                    class="h-10 w-10"
                    aria-hidden="true"
                >
                    <rect x="5" y="3" width="14" height="18" rx="2"/>
                    <path d="M9 8h6M9 12h6M9 16h4"/>
                </svg>

            </div>

            <h2 class="text-xl font-bold text-slate-900">
                Không có đơn hàng
            </h2>

            <p class="mt-2 text-sm text-slate-500">
                <?= $selectedStatus !== null
                    ? 'Không tìm thấy đơn hàng theo trạng thái đã chọn.'
                    : 'Bạn chưa có đơn hàng nào.' ?>
            </p>

            <a
                href="<?= $selectedStatus !== null ? '/orders' : '/products' ?>"
                class="mt-6 inline-block rounded-xl bg-blue-600 px-6 py-3 text-sm font-semibold text-white hover:bg-blue-700"
            >
                <?= $selectedStatus !== null
                    ? 'Xem tất cả đơn hàng'
                    : 'Mua sắm ngay' ?>
            </a>

        </section>

    <?php else: ?>

        <!-- Order list -->
        <section id="orders-list" class="space-y-4">

            <?php foreach ($orders as $order): ?>

                <?php

                $id = (int) ($order['id'] ?? 0);

                $status = (string) ($order['status'] ?? '');

                $statusLabel = $statuses[$status]
                    ?? 'Chưa xác định';

                $statusClass = $statusClasses[$status]
                    ?? 'bg-slate-100 text-slate-700';

                $subtotal = (int) ($order['subtotal'] ?? 0);
                $discount = (int) ($order['discount'] ?? 0);
                $total = (int) ($order['total'] ?? 0);

                $couponCode = $order['coupon_code'] ?? null;

                ?>

                <article class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

                    <!-- Order header -->
                    <header class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 p-4 sm:p-5">

                        <div class="flex items-center gap-3">

                            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-600">

                                <svg
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="1.7"
                                    class="h-6 w-6"
                                    aria-hidden="true"
                                >
                                    <path d="m3 7 9-4 9 4-9 4-9-4Z"/>
                                    <path d="M3 7v10l9 4 9-4V7M12 11v10"/>
                                </svg>

                            </div>

                            <div>
                                <h2 class="font-bold text-slate-900">
                                    Đơn hàng #<?= $e($id) ?>
                                </h2>

                                <p class="mt-1 text-xs text-slate-500">
                                    <?= $e($order['created_at'] ?? '') ?>
                                </p>
                            </div>

                        </div>

                        <span class="rounded-full px-3 py-1.5 text-xs font-semibold <?= $e($statusClass) ?>">
                            <?= $e($statusLabel) ?>
                        </span>

                    </header>

                    <!-- Order body -->
                    <div class="grid gap-5 p-4 sm:grid-cols-2 sm:p-5">

                        <div class="min-w-0">

                            <h3 class="mb-2 text-sm font-semibold text-slate-900">
                                Địa chỉ nhận hàng
                            </h3>

                            <p class="break-words text-sm leading-relaxed text-slate-500">
                                <?= $e($order['shipping_address'] ?? '') ?>
                            </p>

                            <?php if (is_string($couponCode) && $couponCode !== ''): ?>

                                <p class="mt-3 break-all text-xs font-medium text-emerald-600">
                                    Mã giảm giá: <?= $e($couponCode) ?>
                                </p>

                            <?php endif; ?>

                        </div>

                        <dl class="space-y-3 text-sm">

                            <div class="flex justify-between gap-3">
                                <dt class="text-slate-500">
                                    Tạm tính
                                </dt>

                                <dd class="text-right font-medium">
                                    <?= $e($money($subtotal)) ?>
                                </dd>
                            </div>

                            <div class="flex justify-between gap-3">
                                <dt class="text-slate-500">
                                    Giảm giá
                                </dt>

                                <dd class="text-right font-medium text-emerald-600">
                                    -<?= $e($money($discount)) ?>
                                </dd>
                            </div>

                            <div class="flex justify-between gap-3 border-t border-slate-100 pt-3">
                                <dt class="font-semibold text-slate-900">
                                    Tổng đơn hàng
                                </dt>

                                <dd class="break-all text-right text-lg font-bold text-red-600">
                                    <?= $e($money($total)) ?>
                                </dd>
                            </div>

                        </dl>

                    </div>

                    <!-- Order footer -->
                    <footer class="flex justify-end border-t border-slate-100 bg-slate-50 p-4 sm:p-5">

                        <a
                            href="/orders/<?= $e($id) ?>"
                            class="inline-flex w-full items-center justify-center gap-2 rounded-lg border border-blue-200 bg-white px-5 py-2.5 text-sm font-semibold text-blue-600 hover:bg-blue-50 sm:w-auto"
                        >
                            Xem chi tiết

                            <svg
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="2"
                                class="h-4 w-4"
                                aria-hidden="true"
                            >
                                <path d="M5 12h14m-7-7 7 7-7 7"/>
                            </svg>

                        </a>

                    </footer>

                </article>

            <?php endforeach; ?>

        </section>

        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>

            <nav
                id="orders-pagination"
                aria-label="Phân trang đơn hàng"
                class="flex flex-wrap items-center justify-center gap-2 py-4"
            >

                <?php if ($currentPage > 1): ?>

                    <a
                        href="<?= $e($orderUrl(
                            $selectedStatus,
                            $currentPage - 1
                        )) ?>"
                        class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm hover:border-blue-500 hover:text-blue-600"
                    >
                        Trước
                    </a>

                <?php endif; ?>

                <?php

                $startPage = max(1, $currentPage - 2);

                $endPage = min(
                    $totalPages,
                    $currentPage + 2
                );

                ?>

                <?php for ($page = $startPage; $page <= $endPage; $page++): ?>

                    <?php $activePage = $page === $currentPage; ?>

                    <a
                        href="<?= $e($orderUrl(
                            $selectedStatus,
                            $page
                        )) ?>"
                        class="flex h-10 min-w-10 items-center justify-center rounded-lg px-3 text-sm font-semibold <?= $activePage
                            ? 'bg-blue-600 text-white'
                            : 'border border-slate-200 bg-white text-slate-600 hover:border-blue-500 hover:text-blue-600' ?>"
                        <?= $activePage ? 'aria-current="page"' : '' ?>
                    >
                        <?= $e($page) ?>
                    </a>

                <?php endfor; ?>

                <?php if ($currentPage < $totalPages): ?>

                    <a
                        href="<?= $e($orderUrl(
                            $selectedStatus,
                            $currentPage + 1
                        )) ?>"
                        class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm hover:border-blue-500 hover:text-blue-600"
                    >
                        Sau
                    </a>

                <?php endif; ?>

            </nav>

            <p class="text-center text-xs text-slate-500">
                Trang <?= $e($currentPage) ?>
                / <?= $e($totalPages) ?>
            </p>

        <?php endif; ?>

    <?php endif; ?>

</div>
