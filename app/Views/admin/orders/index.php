<?php

declare(strict_types=1);

use App\Core\View;

/**
 * Admin Orders Index
 *
 * @var array $orders
 * @var array $pagination
 * @var array $filters
 * @var array $summary
 * @var array $statuses
 * @var string|null $selectedStatus
 * @var int|null $selectedUserId
 * @var string $ordersUrl
 */

// 1. Prepare view data.

$orders = $orders ?? [];
$pagination = $pagination ?? [];
$filters = $filters ?? [];
$orderSummary = $summary['orders'] ?? [];

$ordersUrl = $ordersUrl ?? '/admin/orders';

$selectedStatus = $selectedStatus
    ?? $filters['status']
    ?? null;

$selectedUserId = $selectedUserId
    ?? $filters['user_id']
    ?? null;

$hasFilters = $selectedStatus !== null
    || $selectedUserId !== null;

$currentPage = max(
    1,
    (int) ($pagination['page'] ?? 1)
);

$perPage = max(
    1,
    (int) ($pagination['per_page'] ?? 20)
);

$totalPages = max(
    1,
    (int) ($pagination['total_pages'] ?? 1)
);

$total = (int) ($pagination['total'] ?? 0);

$offset = ($currentPage - 1) * $perPage;

// 2. Formatting helpers.

$e = static fn (mixed $value): string =>
    View::escape($value);

$number = static fn (int $value): string =>
    number_format($value, 0, ',', '.');

// Format integer money without converting to float.

$money = static function (int|string $value): string {
    $formatted = preg_replace(
        '/\B(?=(?:[0-9]{3})+(?![0-9]))/',
        '.',
        (string) $value
    );

    return $formatted . ' đ';
};

// 3. URL helpers.

$buildUrl = static function (
    ?string $status = null,
    ?int $userId = null,
    int $page = 1
) use ($ordersUrl): string {
    $query = [];

    if ($status !== null && $status !== '') {
        $query['status'] = $status;
    }

    if ($userId !== null) {
        $query['user_id'] = $userId;
    }

    if ($page > 1) {
        $query['page'] = $page;
    }

    return $ordersUrl
        . ($query === []
            ? ''
            : '?' . http_build_query($query));
};

$pageUrl = static fn (int $page): string =>
    $buildUrl(
        $selectedStatus,
        $selectedUserId,
        $page
    );

$detailUrl = static fn (int $id): string =>
    $ordersUrl . '/' . $id;

// 4. Status presentation.

$statusStyles = [
    'pending' => 'bg-amber-50 text-amber-700 ring-amber-200',
    'confirmed' => 'bg-blue-50 text-blue-700 ring-blue-200',
    'shipping' => 'bg-indigo-50 text-indigo-700 ring-indigo-200',
    'completed' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
    'cancelled' => 'bg-red-50 text-red-700 ring-red-200',
];

// 5. SVG icons.

$icons = [
    'bag' => '<rect x="4" y="7" width="16" height="14" rx="2"/>
        <path d="M8 7V6a4 4 0 0 1 8 0v1"/>',

    'clock' => '<circle cx="12" cy="12" r="9"/>
        <path d="M12 7v5l3 2"/>',

    'check' => '<circle cx="12" cy="12" r="9"/>
        <path d="m8 12 3 3 5-6"/>',

    'truck' => '<path d="M3 5h12v12H3zM15 9h4l3 4v4h-7"/>
        <circle cx="7" cy="18" r="2"/>
        <circle cx="18" cy="18" r="2"/>',

    'cancel' => '<circle cx="12" cy="12" r="9"/>
        <path d="m9 9 6 6m0-6-6 6"/>',

    'wallet' => '<rect x="3" y="5" width="18" height="14" rx="2"/>
        <path d="M16 10h5v5h-5a2.5 2.5 0 0 1 0-5Z"/>',

    'filter' => '<path d="M4 4h16l-6 7v7l-4 2v-9L4 4Z"/>',

    'refresh' => '<path d="M20 7v5h-5M4 17v-5h5"/>
        <path d="M6 7a7 7 0 0 1 12-1l2 6M4 12l2 6a7 7 0 0 0 12-1"/>',

    'right' => '<path d="m9 18 6-6-6-6"/>',

    'left' => '<path d="m15 18-6-6 6-6"/>',

    'eye' => '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/>
        <circle cx="12" cy="12" r="3"/>',

    'info' => '<circle cx="12" cy="12" r="9"/>
        <path d="M12 11v5m0-8h.01"/>',
];

$icon = static function (
    string $name,
    string $class = 'h-5 w-5'
) use ($icons, $e): string {
    return '<svg xmlns="http://www.w3.org/2000/svg"'
        . ' viewBox="0 0 24 24" fill="none"'
        . ' stroke="currentColor" stroke-width="1.8"'
        . ' stroke-linecap="round" stroke-linejoin="round"'
        . ' aria-hidden="true" class="' . $e($class) . '">'
        . ($icons[$name] ?? '')
        . '</svg>';
};

// 6. Global order statistics.

$statistics = [
    [
        'label' => 'Tổng đơn hàng',
        'value' => $orderSummary['total_orders'] ?? 0,
        'status' => null,
        'icon' => 'bag',
        'color' => 'bg-slate-100 text-slate-700',
    ],
    [
        'label' => 'Chờ xác nhận',
        'value' => $orderSummary['pending_orders'] ?? 0,
        'status' => 'pending',
        'icon' => 'clock',
        'color' => 'bg-amber-50 text-amber-700',
    ],
    [
        'label' => 'Đã xác nhận',
        'value' => $orderSummary['confirmed_orders'] ?? 0,
        'status' => 'confirmed',
        'icon' => 'check',
        'color' => 'bg-blue-50 text-blue-700',
    ],
    [
        'label' => 'Đang giao hàng',
        'value' => $orderSummary['shipping_orders'] ?? 0,
        'status' => 'shipping',
        'icon' => 'truck',
        'color' => 'bg-indigo-50 text-indigo-700',
    ],
    [
        'label' => 'Hoàn thành',
        'value' => $orderSummary['completed_orders'] ?? 0,
        'status' => 'completed',
        'icon' => 'check',
        'color' => 'bg-emerald-50 text-emerald-700',
    ],
    [
        'label' => 'Đã hủy',
        'value' => $orderSummary['cancelled_orders'] ?? 0,
        'status' => 'cancelled',
        'icon' => 'cancel',
        'color' => 'bg-red-50 text-red-700',
    ],
];

$values = [
    [
        'label' => 'Giá trị đơn đang xử lý',
        'value' => $orderSummary['open_order_value'] ?? '0',
        'color' => 'text-blue-700',
    ],
    [
        'label' => 'Giá trị đơn hoàn thành',
        'value' => $orderSummary['completed_order_value'] ?? '0',
        'color' => 'text-emerald-700',
    ],
    [
        'label' => 'Giá trị đơn đã hủy',
        'value' => $orderSummary['cancelled_order_value'] ?? '0',
        'color' => 'text-red-700',
    ],
];

?>

<div id="admin-orders" class="space-y-6">

    <!-- Page heading -->

    <section class="flex flex-col gap-4 sm:flex-row
                    sm:items-center sm:justify-between">

        <div>
            <h1 class="text-2xl font-bold tracking-tight
                       text-slate-900 sm:text-3xl">
                Quản lý đơn hàng
            </h1>

            <p class="mt-2 text-sm text-slate-500">
                Theo dõi và xử lý đơn hàng của khách hàng.
            </p>
        </div>

        <a href="<?= $e($pageUrl($currentPage)) ?>"
           class="inline-flex items-center justify-center gap-2
                  rounded-xl border border-slate-200 bg-white
                  px-4 py-2.5 text-sm font-semibold
                  text-slate-700 hover:bg-slate-50">

            <?= $icon('refresh', 'h-4 w-4') ?>
            Làm mới dữ liệu

        </a>

    </section>

    <!-- Global order statistics -->

    <section id="order-statistics" class="space-y-3">

        <div>
            <h2 class="text-lg font-semibold text-slate-900">
                Tổng quan đơn hàng
            </h2>

            <p class="mt-1 text-sm text-slate-500">
                Thống kê toàn hệ thống, không phụ thuộc bộ lọc.
            </p>
        </div>

        <div class="grid grid-cols-2 gap-3
                    lg:grid-cols-3 2xl:grid-cols-6">

            <?php foreach ($statistics as $stat): ?>

                <?php
                $isSelected = $selectedStatus === $stat['status']
                    && $selectedUserId === null;
                ?>

                <a href="<?= $e($buildUrl($stat['status'])) ?>"
                   <?= $isSelected ? 'aria-current="true"' : '' ?>
                   class="min-w-0 rounded-2xl border bg-white
                          p-4 shadow-sm transition
                          hover:border-blue-300 hover:shadow-md
                          <?= $isSelected
                              ? 'border-blue-500 ring-1 ring-blue-500'
                              : 'border-slate-200' ?>">

                    <span class="inline-flex rounded-xl p-2.5
                                 <?= $e($stat['color']) ?>">

                        <?= $icon($stat['icon']) ?>

                    </span>

                    <p class="mt-3 text-xs font-medium
                              text-slate-500 sm:text-sm">

                        <?= $e($stat['label']) ?>

                    </p>

                    <p class="mt-1 break-words text-2xl
                              font-bold tabular-nums
                              text-slate-900">

                        <?= $number((int) $stat['value']) ?>

                    </p>

                </a>

            <?php endforeach; ?>

        </div>

    </section>

    <!-- Order value statistics -->

    <section id="order-values" class="space-y-3">

        <div class="grid grid-cols-1 gap-3 md:grid-cols-3">

            <?php foreach ($values as $value): ?>

                <article class="rounded-2xl border
                                border-slate-200 bg-white
                                p-5 shadow-sm">

                    <div class="flex items-center gap-2
                                text-slate-500">

                        <?= $icon('wallet', 'h-4 w-4') ?>

                        <h2 class="text-sm font-medium">
                            <?= $e($value['label']) ?>
                        </h2>

                    </div>

                    <p class="mt-3 break-words text-xl
                              font-bold tabular-nums
                              <?= $e($value['color']) ?>">

                        <?= $e($money($value['value'])) ?>

                    </p>

                </article>

            <?php endforeach; ?>

        </div>

        <p class="flex items-start gap-2 text-xs
                  leading-relaxed text-slate-500">

            <?= $icon('info', 'h-4 w-4 shrink-0') ?>

            Giá trị đơn hàng được thống kê theo trạng thái,
            không đồng nghĩa với doanh thu thực thu.

        </p>

    </section>

    <!-- Order filters -->

    <section id="order-filters"
             class="rounded-2xl border border-slate-200
                    bg-white p-5 shadow-sm">

        <div class="flex items-center gap-2">

            <span class="text-blue-600">
                <?= $icon('filter') ?>
            </span>

            <h2 class="font-semibold text-slate-900">
                Bộ lọc đơn hàng
            </h2>

        </div>

        <form method="GET"
              action="<?= $e($ordersUrl) ?>"
              class="mt-4 grid grid-cols-1 gap-4
                     md:grid-cols-2 xl:grid-cols-4
                     xl:items-end">

            <!-- Status filter -->

            <div>

                <label for="order-status"
                       class="mb-2 block text-sm
                              font-medium text-slate-700">
                    Trạng thái đơn hàng
                </label>

                <select id="order-status"
                        name="status"
                        class="w-full rounded-xl border
                               border-slate-300 bg-white
                               px-3 py-3 text-sm outline-none
                               focus:border-blue-500
                               focus:ring-2 focus:ring-blue-100">

                    <option value="">
                        Tất cả trạng thái
                    </option>

                    <?php foreach ($statuses as $key => $label): ?>

                        <option value="<?= $e($key) ?>"
                            <?= $selectedStatus === $key
                                ? 'selected'
                                : '' ?>>

                            <?= $e($label) ?>

                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <!-- Customer filter -->

            <div>

                <label for="order-user-id"
                       class="mb-2 block text-sm
                              font-medium text-slate-700">
                    ID khách hàng
                </label>

                <input id="order-user-id"
                       type="text"
                       name="user_id"
                       inputmode="numeric"
                       pattern="[1-9][0-9]*"
                       maxlength="19"
                       value="<?= $e($selectedUserId ?? '') ?>"
                       placeholder="Ví dụ: 2"
                       class="w-full rounded-xl border
                              border-slate-300 px-3 py-3
                              text-sm outline-none
                              focus:border-blue-500
                              focus:ring-2 focus:ring-blue-100">

            </div>

            <button type="submit"
                    class="inline-flex items-center
                           justify-center gap-2 rounded-xl
                           bg-blue-600 px-5 py-3 text-sm
                           font-semibold text-white
                           hover:bg-blue-700">

                <?= $icon('filter', 'h-4 w-4') ?>
                Áp dụng bộ lọc

            </button>

            <a href="<?= $e($ordersUrl) ?>"
               class="inline-flex items-center
                      justify-center rounded-xl border
                      border-slate-200 px-5 py-3 text-sm
                      font-semibold text-slate-600
                      hover:bg-slate-50">

                Xóa bộ lọc

            </a>

        </form>

        <?php if ($hasFilters): ?>

            <div class="mt-4 flex flex-wrap items-center
                        gap-2 border-t border-slate-100 pt-4">

                <span class="text-xs text-slate-500">
                    Đang lọc:
                </span>

                <?php if ($selectedStatus !== null): ?>

                    <span class="rounded-lg bg-blue-50
                                 px-3 py-1.5 text-xs
                                 font-medium text-blue-700">

                        <?= $e(
                            $statuses[$selectedStatus]
                            ?? $selectedStatus
                        ) ?>

                    </span>

                <?php endif; ?>

                <?php if ($selectedUserId !== null): ?>

                    <span class="rounded-lg bg-blue-50
                                 px-3 py-1.5 text-xs
                                 font-medium text-blue-700">

                        Khách hàng #<?= (int) $selectedUserId ?>

                    </span>

                <?php endif; ?>

            </div>

        <?php endif; ?>

    </section>

    <!-- Order list -->

    <section id="order-list"
             class="overflow-hidden rounded-2xl border
                    border-slate-200 bg-white shadow-sm">

        <div class="flex flex-wrap items-center
                    justify-between gap-3 p-5">

            <div>

                <h2 class="text-lg font-semibold text-slate-900">
                    Danh sách đơn hàng
                </h2>

                <p class="mt-1 text-sm text-slate-500">
                    Đơn hàng mới nhất được hiển thị trước.
                </p>

            </div>

            <span class="rounded-full bg-slate-100
                         px-3 py-1.5 text-xs
                         font-semibold text-slate-600">

                <?= $number($total) ?> đơn hàng

            </span>

        </div>

        <?php if ($orders === []): ?>

            <!-- Empty state -->

            <div id="orders-empty"
                 class="flex flex-col items-center border-t
                        border-slate-100 px-6 py-16 text-center">

                <span class="rounded-2xl bg-slate-100
                             p-5 text-slate-400">

                    <?= $icon('bag', 'h-10 w-10') ?>

                </span>

                <h3 class="mt-4 font-semibold text-slate-900">

                    <?= $hasFilters
                        ? 'Không tìm thấy đơn hàng phù hợp'
                        : 'Chưa có đơn hàng' ?>

                </h3>

                <p class="mt-2 max-w-sm text-sm text-slate-500">

                    <?= $hasFilters
                        ? 'Hãy thay đổi hoặc xóa bộ lọc để xem kết quả khác.'
                        : 'Đơn hàng sẽ xuất hiện khi khách hàng đặt mua sản phẩm.' ?>

                </p>

                <?php if ($hasFilters): ?>

                    <a href="<?= $e($ordersUrl) ?>"
                       class="mt-5 rounded-xl bg-blue-600
                              px-4 py-2.5 text-sm font-semibold
                              text-white hover:bg-blue-700">

                        Xem tất cả đơn hàng

                    </a>

                <?php endif; ?>

            </div>

        <?php else: ?>

            <!-- Desktop table -->

            <div class="hidden overflow-x-auto
                        border-t border-slate-100 lg:block"
                 role="region"
                 tabindex="0"
                 aria-label="Bảng danh sách đơn hàng">

                <table class="w-full min-w-[1000px]
                              text-left text-sm">

                    <thead class="bg-slate-50 text-xs
                                  font-semibold uppercase
                                  tracking-wide text-slate-500">

                        <tr>
                            <th scope="col" class="px-5 py-4">
                                Mã đơn hàng
                            </th>

                            <th scope="col" class="px-5 py-4">
                                Khách hàng
                            </th>

                            <th scope="col" class="px-5 py-4 text-right">
                                Tổng tiền
                            </th>

                            <th scope="col" class="px-5 py-4">
                                Trạng thái
                            </th>

                            <th scope="col" class="px-5 py-4">
                                Ngày đặt
                            </th>

                            <th scope="col" class="px-5 py-4 text-right">
                                Thao tác
                            </th>
                        </tr>

                    </thead>

                    <tbody class="divide-y divide-slate-100">

                        <?php foreach ($orders as $order): ?>

                            <?php
                            $id = (int) $order['id'];
                            $userId = (int) $order['user_id'];
                            $status = (string) $order['status'];

                            $statusLabel = $order['status_label']
                                ?? $statuses[$status]
                                ?? $status;

                            $statusClass = $statusStyles[$status]
                                ?? 'bg-slate-100 text-slate-600 ring-slate-200';
                            ?>

                            <tr class="hover:bg-slate-50">

                                <td class="whitespace-nowrap px-5 py-4">

                                    <a href="<?= $e($detailUrl($id)) ?>"
                                       class="font-bold text-blue-600
                                              hover:underline">

                                        #<?= $id ?>

                                    </a>

                                </td>

                                <td class="px-5 py-4">

                                    <p class="max-w-xs break-words
                                              font-semibold text-slate-900">

                                        <?= $e($order['user_name']) ?>

                                    </p>

                                    <p class="mt-1 max-w-xs break-all
                                              text-xs text-slate-500">

                                        <?= $e($order['user_email']) ?>

                                    </p>

                                    <a href="<?= $e(
                                        $buildUrl($selectedStatus, $userId)
                                    ) ?>"
                                       class="mt-1 inline-block text-xs
                                              text-blue-600 hover:underline">

                                        Khách hàng #<?= $userId ?>

                                    </a>

                                </td>

                                <td class="whitespace-nowrap
                                           px-5 py-4 text-right">

                                    <p class="font-bold tabular-nums
                                              text-slate-900">

                                        <?= $e($money($order['total'])) ?>

                                    </p>

                                    <?php if ((int) $order['discount'] > 0): ?>

                                        <p class="mt-1 text-xs text-emerald-700">

                                            Giảm
                                            <?= $e($money($order['discount'])) ?>

                                        </p>

                                    <?php endif; ?>

                                </td>

                                <td class="whitespace-nowrap px-5 py-4">

                                    <span class="inline-flex rounded-full
                                                 px-2.5 py-1 text-xs
                                                 font-semibold ring-1
                                                 ring-inset
                                                 <?= $e($statusClass) ?>">

                                        <?= $e($statusLabel) ?>

                                    </span>

                                </td>

                                <td class="whitespace-nowrap px-5 py-4
                                           text-xs text-slate-500">

                                    <?= $e($order['created_at']) ?>

                                </td>

                                <td class="whitespace-nowrap
                                           px-5 py-4 text-right">

                                    <a href="<?= $e($detailUrl($id)) ?>"
                                       class="inline-flex items-center
                                              gap-2 rounded-lg border
                                              border-blue-200 bg-blue-50
                                              px-3 py-2 text-xs
                                              font-semibold text-blue-700
                                              hover:bg-blue-100">

                                        <?= $icon('eye', 'h-4 w-4') ?>
                                        Chi tiết

                                    </a>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

            <!-- Mobile order cards -->

            <div class="divide-y divide-slate-100
                        border-t border-slate-100 lg:hidden">

                <?php foreach ($orders as $order): ?>

                    <?php
                    $id = (int) $order['id'];
                    $userId = (int) $order['user_id'];
                    $status = (string) $order['status'];

                    $statusLabel = $order['status_label']
                        ?? $statuses[$status]
                        ?? $status;

                    $statusClass = $statusStyles[$status]
                        ?? 'bg-slate-100 text-slate-600 ring-slate-200';
                    ?>

                    <article class="space-y-4 p-4 sm:p-5">

                        <div class="flex flex-wrap items-center
                                    justify-between gap-2">

                            <a href="<?= $e($detailUrl($id)) ?>"
                               class="font-bold text-blue-600
                                      hover:underline">

                                Đơn hàng #<?= $id ?>

                            </a>

                            <span class="rounded-full px-2.5 py-1
                                         text-xs font-semibold
                                         ring-1 ring-inset
                                         <?= $e($statusClass) ?>">

                                <?= $e($statusLabel) ?>

                            </span>

                        </div>

                        <div class="grid grid-cols-1 gap-3
                                    sm:grid-cols-2">

                            <div class="min-w-0">

                                <p class="text-xs text-slate-500">
                                    Khách hàng
                                </p>

                                <p class="mt-1 break-words
                                          text-sm font-semibold
                                          text-slate-900">

                                    <?= $e($order['user_name']) ?>

                                </p>

                                <p class="mt-1 break-all
                                          text-xs text-slate-500">

                                    <?= $e($order['user_email']) ?>

                                </p>

                                <a href="<?= $e(
                                    $buildUrl($selectedStatus, $userId)
                                ) ?>"
                                   class="mt-1 inline-block text-xs
                                          text-blue-600 hover:underline">

                                    Khách hàng #<?= $userId ?>

                                </a>

                            </div>

                            <div>

                                <p class="text-xs text-slate-500">
                                    Ngày đặt
                                </p>

                                <p class="mt-1 text-sm text-slate-700">
                                    <?= $e($order['created_at']) ?>
                                </p>

                            </div>

                        </div>

                        <div class="flex flex-wrap items-end
                                    justify-between gap-3">

                            <div>

                                <p class="text-xs text-slate-500">
                                    Tổng tiền
                                </p>

                                <p class="mt-1 text-lg font-bold
                                          tabular-nums text-slate-900">

                                    <?= $e($money($order['total'])) ?>

                                </p>

                                <?php if ((int) $order['discount'] > 0): ?>

                                    <p class="mt-1 text-xs text-emerald-700">

                                        Giảm
                                        <?= $e($money($order['discount'])) ?>

                                    </p>

                                <?php endif; ?>

                            </div>

                            <a href="<?= $e($detailUrl($id)) ?>"
                               class="inline-flex items-center
                                      gap-2 rounded-lg bg-blue-50
                                      px-3 py-2 text-sm font-semibold
                                      text-blue-700 hover:bg-blue-100">

                                <?= $icon('eye', 'h-4 w-4') ?>
                                Chi tiết

                            </a>

                        </div>

                    </article>

                <?php endforeach; ?>

            </div>

            <!-- Pagination -->

            <div class="flex flex-col gap-4 border-t
                        border-slate-200 p-5 sm:flex-row
                        sm:items-center sm:justify-between">

                <p class="text-sm text-slate-500">

                    Hiển thị

                    <strong class="text-slate-700">

                        <?= $number($offset + 1) ?>
                        -
                        <?= $number($offset + count($orders)) ?>

                    </strong>

                    / <?= $number($total) ?> đơn hàng

                </p>

                <?php if ($totalPages > 1): ?>

                    <nav aria-label="Phân trang đơn hàng"
                         class="flex flex-wrap items-center gap-1.5">

                        <?php if ($currentPage > 1): ?>

                            <a href="<?= $e($pageUrl($currentPage - 1)) ?>"
                               aria-label="Trang trước"
                               class="inline-flex h-9 w-9
                                      items-center justify-center
                                      rounded-lg border border-slate-200
                                      text-slate-600 hover:bg-slate-100">

                                <?= $icon('left', 'h-4 w-4') ?>

                            </a>

                        <?php endif; ?>

                        <?php
                        $pages = array_unique(array_merge(
                            [1],
                            range(
                                max(1, $currentPage - 2),
                                min($totalPages, $currentPage + 2)
                            ),
                            [$totalPages]
                        ));

                        sort($pages);

                        $previousPage = 0;
                        ?>

                        <?php foreach ($pages as $page): ?>

                            <?php if ($page - $previousPage > 1): ?>

                                <span class="px-1 text-slate-400">
                                    …
                                </span>

                            <?php endif; ?>

                            <?php if ($page === $currentPage): ?>

                                <span aria-current="page"
                                      class="inline-flex h-9 min-w-9
                                             items-center justify-center
                                             rounded-lg bg-blue-600
                                             px-2 text-sm font-semibold
                                             text-white">

                                    <?= $page ?>

                                </span>

                            <?php else: ?>

                                <a href="<?= $e($pageUrl($page)) ?>"
                                   class="inline-flex h-9 min-w-9
                                          items-center justify-center
                                          rounded-lg border
                                          border-slate-200 px-2
                                          text-sm text-slate-600
                                          hover:bg-slate-100">

                                    <?= $page ?>

                                </a>

                            <?php endif; ?>

                            <?php $previousPage = $page; ?>

                        <?php endforeach; ?>

                        <?php if ($currentPage < $totalPages): ?>

                            <a href="<?= $e($pageUrl($currentPage + 1)) ?>"
                               aria-label="Trang tiếp theo"
                               class="inline-flex h-9 w-9
                                      items-center justify-center
                                      rounded-lg border border-slate-200
                                      text-slate-600 hover:bg-slate-100">

                                <?= $icon('right', 'h-4 w-4') ?>

                            </a>

                        <?php endif; ?>

                    </nav>

                <?php endif; ?>

            </div>

        <?php endif; ?>

    </section>

    <!-- Business policy -->

    <section class="flex items-start gap-3 rounded-xl
                    border border-blue-100 bg-blue-50 p-4">

        <span class="shrink-0 text-blue-600">
            <?= $icon('info', 'h-6 w-6') ?>
        </span>

        <div>

            <h2 class="text-sm font-semibold text-blue-900">
                Quy định xử lý đơn hàng
            </h2>

            <p class="mt-1 text-sm leading-relaxed text-blue-800">
                Truy cập chi tiết đơn hàng để kiểm tra thông tin
                thanh toán và thực hiện các thao tác được phép.
                Không thay đổi trực tiếp trạng thái, thanh toán
                hoặc tồn kho từ danh sách đơn hàng.
            </p>

        </div>

    </section>

</div>
