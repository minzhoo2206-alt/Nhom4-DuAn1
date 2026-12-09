<?php

use App\Core\View;

/*
|--------------------------------------------------------------------------
| 01. Prepare view data
|--------------------------------------------------------------------------
*/

/** @var array $coupon */
$coupon = $coupon ?? [];

/** @var array $usages */
$usages = $usages ?? [];

/** @var array $pagination */
$pagination = $pagination ?? [];

/** @var array $summary */
$summary = $summary ?? [];

$e = static fn ($value): string => View::escape($value);

$couponId = (int) ($coupon['id'] ?? 0);
$couponCode = (string) ($coupon['code'] ?? '');
$couponDiscount = (int) ($coupon['discount'] ?? 0);

$limitCount = (int) ($coupon['limit_count'] ?? 0);
$usedCount = (int) ($coupon['used_count'] ?? 0);
$remainingCount = max(0, $limitCount - $usedCount);

$isActive = (bool) ($coupon['is_active'] ?? false);
$isExpired = (bool) ($coupon['is_expired'] ?? false);

$baseUrl = $couponsUrl ?? '/admin/coupons';

$editUrl = $editUrl
    ?? $baseUrl . '/' . $couponId . '/edit';

$historyUrl = $baseUrl
    . '/' . $couponId . '/usages';

/*
|--------------------------------------------------------------------------
| 02. Usage summary
|--------------------------------------------------------------------------
*/

$totalUsages = (int) ($summary['total_usages'] ?? 0);
$uniqueUsers = (int) ($summary['unique_users'] ?? 0);
$cancelledUsages = (int) ($summary['cancelled_usages'] ?? 0);

$totalDiscount = (string) ($summary['total_discount'] ?? '0');
$totalOrderValue = (string) ($summary['total_order_value'] ?? '0');

$usagePercent = $limitCount > 0
    ? min(100, (int) round($usedCount / $limitCount * 100))
    : 0;

/*
|--------------------------------------------------------------------------
| 03. Pagination
|--------------------------------------------------------------------------
*/

$page = max(1, (int) ($pagination['page'] ?? 1));

$totalPages = max(
    1,
    (int) ($pagination['total_pages'] ?? 1)
);

$offset = max(
    0,
    (int) ($pagination['offset'] ?? 0)
);

$total = (int) ($pagination['total'] ?? 0);

$hasPrevious = (bool) ($pagination['has_previous'] ?? false);
$hasNext = (bool) ($pagination['has_next'] ?? false);

$firstItem = $usages === []
    ? 0
    : $offset + 1;

$lastItem = $usages === []
    ? 0
    : $offset + count($usages);

$firstPage = max(1, $page - 2);
$lastPage = min($totalPages, $page + 2);

$pageUrl = static fn (int $number): string =>
    $historyUrl . '?page=' . $number;

/*
|--------------------------------------------------------------------------
| 04. Formatting
|--------------------------------------------------------------------------
*/

// Format integer strings without converting to float.
$number = static function ($value): string {
    $value = (string) $value;

    return preg_replace(
        '/\B(?=(\d{3})+(?!\d))/',
        '.',
        $value
    ) ?? $value;
};

$money = static fn ($value): string =>
    $number($value) . ' đ';

$statusLabels = [
    'pending' => 'Chờ xác nhận',
    'confirmed' => 'Đã xác nhận',
    'shipping' => 'Đang giao hàng',
    'completed' => 'Hoàn thành',
    'cancelled' => 'Đã hủy',
];

$statusClasses = [
    'pending' => 'bg-amber-50 text-amber-700',
    'confirmed' => 'bg-blue-50 text-blue-700',
    'shipping' => 'bg-violet-50 text-violet-700',
    'completed' => 'bg-emerald-50 text-emerald-700',
    'cancelled' => 'bg-red-50 text-red-700',
];

$cardClass = 'min-w-0 rounded-2xl border '
    . 'border-slate-200 bg-white p-5 shadow-sm';

$summaryCards = [
    [
        'label' => 'Tổng lượt sử dụng',
        'value' => $number($totalUsages),
        'class' => 'text-blue-600',
    ],
    [
        'label' => 'Khách hàng đã sử dụng',
        'value' => $number($uniqueUsers),
        'class' => 'text-violet-600',
    ],
    [
        'label' => 'Tổng tiền giảm',
        'value' => $money($totalDiscount),
        'class' => 'text-emerald-600',
    ],
    [
        'label' => 'Tổng giá trị đơn hàng',
        'value' => $money($totalOrderValue),
        'class' => 'text-slate-900',
    ],
    [
        'label' => 'Lượt dùng thuộc đơn đã hủy',
        'value' => $number($cancelledUsages),
        'class' => 'text-red-600',
    ],
];

?>

<section class="min-w-0 space-y-6">

    <!-- Breadcrumb -->

    <nav aria-label="Breadcrumb"
         class="flex flex-wrap items-center gap-2 text-sm text-slate-500">

        <a href="/admin"
           class="hover:text-blue-600">
            Quản trị
        </a>

        <span>/</span>

        <a href="<?= $e($baseUrl) ?>"
           class="hover:text-blue-600">
            Mã giảm giá
        </a>

        <span>/</span>

        <span class="font-medium text-slate-900">
            Lịch sử sử dụng
        </span>

    </nav>

    <!-- Page header -->

    <header class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">

        <div>

            <h1 class="text-2xl font-bold text-slate-900">
                Lịch sử sử dụng mã giảm giá
            </h1>

            <p class="mt-2 text-sm text-slate-500">
                Theo dõi các đơn hàng đã áp dụng mã
                <?= $e($couponCode) ?>.
            </p>

        </div>

        <div class="flex flex-wrap gap-3">

            <a href="<?= $e($baseUrl) ?>"
               class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm font-semibold text-slate-700 hover:bg-slate-50">

                <svg class="h-5 w-5"
                     viewBox="0 0 24 24"
                     fill="none"
                     stroke="currentColor"
                     stroke-width="2"
                     aria-hidden="true">

                    <path d="M19 12H5m7-7-7 7 7 7"
                          stroke-linecap="round"
                          stroke-linejoin="round"/>

                </svg>

                Quay lại

            </a>

            <a href="<?= $e($editUrl) ?>"
               class="inline-flex items-center justify-center gap-2 rounded-xl bg-blue-600 px-4 py-3 text-sm font-semibold text-white hover:bg-blue-700">

                <svg class="h-5 w-5"
                     viewBox="0 0 24 24"
                     fill="none"
                     stroke="currentColor"
                     stroke-width="2"
                     aria-hidden="true">

                    <path d="m16 3 5 5M4 20l4-1L21 6l-3-3L5 16l-1 4Z"
                          stroke-linecap="round"
                          stroke-linejoin="round"/>

                </svg>

                Chỉnh sửa mã

            </a>

        </div>

    </header>

    <!-- Coupon information -->

    <div class="<?= $e($cardClass) ?>">

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">

            <!-- Coupon preview -->

            <div class="min-w-0 rounded-xl bg-blue-600 p-5 text-white">

                <div class="flex items-center gap-2">

                    <svg class="h-6 w-6"
                         viewBox="0 0 24 24"
                         fill="none"
                         stroke="currentColor"
                         stroke-width="2"
                         aria-hidden="true">

                        <path d="M4 4h16v5a3 3 0 0 0 0 6v5H4v-5a3 3 0 0 0 0-6V4Z"
                              stroke-linejoin="round"/>

                        <path d="M13 7v2m0 2v2m0 2v2"
                              stroke-linecap="round"/>

                    </svg>

                    <span class="text-xs font-semibold">
                        MÃ GIẢM GIÁ #<?= $e($couponId) ?>
                    </span>

                </div>

                <p class="mt-4 break-all font-mono text-xl font-bold">
                    <?= $e($couponCode) ?>
                </p>

                <p class="mt-2 break-all text-2xl font-bold">
                    -<?= $e($money($couponDiscount)) ?>
                </p>

                <p class="mt-2 text-xs text-blue-100">
                    Giá trị giảm hiện tại
                </p>

            </div>

            <!-- Current status -->

            <div class="space-y-4">

                <h2 class="font-bold text-slate-900">
                    Thông tin hiện tại
                </h2>

                <div>

                    <p class="text-sm text-slate-500">
                        Trạng thái kích hoạt
                    </p>

                    <div class="mt-2">

                        <?php if ($isActive): ?>

                            <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700">
                                Đang kích hoạt
                            </span>

                        <?php else: ?>

                            <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600">
                                Chưa kích hoạt
                            </span>

                        <?php endif; ?>

                    </div>

                </div>

                <div>

                    <p class="text-sm text-slate-500">
                        Ngày giờ hết hạn
                    </p>

                    <p class="mt-1 break-words text-sm font-semibold text-slate-800">
                        <?= $e($coupon['expires_at'] ?? '') ?>
                    </p>

                </div>

                <div>

                    <p class="text-sm text-slate-500">
                        Khả dụng
                    </p>

                    <div class="mt-1 text-sm font-semibold">

                        <?php if ($isExpired): ?>

                            <span class="text-red-600">
                                Đã hết hạn
                            </span>

                        <?php elseif ($remainingCount <= 0): ?>

                            <span class="text-amber-600">
                                Đã hết lượt
                            </span>

                        <?php elseif (!$isActive || $couponDiscount <= 0): ?>

                            <span class="text-slate-500">
                                Không khả dụng
                            </span>

                        <?php else: ?>

                            <span class="text-emerald-600">
                                Có thể sử dụng
                            </span>

                        <?php endif; ?>

                    </div>

                </div>

            </div>

            <!-- Usage progress -->

            <div class="space-y-4">

                <h2 class="font-bold text-slate-900">
                    Giới hạn sử dụng
                </h2>

                <div class="flex justify-between gap-3 text-sm">

                    <span class="text-slate-500">
                        Giới hạn
                    </span>

                    <strong class="text-slate-900">
                        <?= $e($number($limitCount)) ?>
                    </strong>

                </div>

                <div class="flex justify-between gap-3 text-sm">

                    <span class="text-slate-500">
                        Đã sử dụng
                    </span>

                    <strong class="text-blue-600">
                        <?= $e($number($usedCount)) ?>
                    </strong>

                </div>

                <div class="flex justify-between gap-3 text-sm">

                    <span class="text-slate-500">
                        Còn lại
                    </span>

                    <strong class="text-emerald-600">
                        <?= $e($number($remainingCount)) ?>
                    </strong>

                </div>

                <progress
                    value="<?= $e($usagePercent) ?>"
                    max="100"
                    aria-label="Tỷ lệ sử dụng mã giảm giá"
                    class="h-3 w-full accent-blue-600">
                </progress>

                <p class="text-right text-xs font-semibold text-blue-600">
                    <?= $e($usagePercent) ?>% đã sử dụng
                </p>

            </div>

        </div>

    </div>

    <!-- Summary cards -->

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-5">

        <?php foreach ($summaryCards as $card): ?>

            <div class="<?= $e($cardClass) ?>">

                <p class="text-sm text-slate-500">
                    <?= $e($card['label']) ?>
                </p>

                <p class="mt-3 break-all text-xl font-bold <?= $e($card['class']) ?>">
                    <?= $e($card['value']) ?>
                </p>

            </div>

        <?php endforeach; ?>

    </div>

    <!-- Business rule notice -->

    <div class="flex items-start gap-3 rounded-xl border border-blue-100 bg-blue-50 p-4">

        <svg class="mt-0.5 h-5 w-5 shrink-0 text-blue-600"
             viewBox="0 0 24 24"
             fill="none"
             stroke="currentColor"
             stroke-width="2"
             aria-hidden="true">

            <circle cx="12" cy="12" r="9"/>

            <path d="M12 11v5m0-8h.01"
                  stroke-linecap="round"/>

        </svg>

        <div class="space-y-1 text-sm text-blue-800">

            <p class="font-semibold">
                Lưu ý về thống kê
            </p>

            <p>
                Đơn hàng đã hủy vẫn được tính vào lượt sử dụng
                và các tổng giá trị thống kê.
            </p>

            <p>
                Số tiền giảm trong lịch sử là số tiền thực tế
                đã áp dụng cho từng đơn hàng, không phải
                giá trị hiện tại của mã giảm giá.
            </p>

        </div>

    </div>

    <!-- Usage history -->

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 p-5">

            <div>

                <h2 class="text-lg font-bold text-slate-900">
                    Danh sách lượt sử dụng
                </h2>

                <p class="mt-1 text-sm text-slate-500">
                    Sắp xếp theo lượt sử dụng mới nhất.
                </p>

            </div>

            <span class="rounded-full bg-slate-100 px-3 py-1 text-sm font-medium text-slate-600">

                <?= $e($number($total)) ?> bản ghi

            </span>

        </div>

        <?php if ($usages === []): ?>

            <!-- Empty state -->

            <div class="px-6 py-16 text-center">

                <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-slate-100">

                    <svg class="h-8 w-8 text-slate-400"
                         viewBox="0 0 24 24"
                         fill="none"
                         stroke="currentColor"
                         stroke-width="1.5"
                         aria-hidden="true">

                        <rect x="4" y="3" width="16" height="18" rx="2"/>

                        <path d="M8 8h8M8 12h8M8 16h4"
                              stroke-linecap="round"/>

                    </svg>

                </div>

                <h3 class="mt-4 font-bold text-slate-900">
                    Chưa có lượt sử dụng
                </h3>

                <p class="mt-2 text-sm text-slate-500">
                    Mã giảm giá này chưa có bản ghi sử dụng.
                </p>

                <a href="<?= $e($editUrl) ?>"
                   class="mt-5 inline-flex rounded-xl bg-blue-600 px-4 py-3 text-sm font-semibold text-white hover:bg-blue-700">

                    Xem thông tin mã

                </a>

            </div>

        <?php else: ?>

            <!-- Desktop table -->

            <div class="hidden overflow-x-auto lg:block">

                <table class="w-full whitespace-nowrap text-left text-sm">

                    <thead class="bg-slate-50 text-xs font-semibold uppercase text-slate-500">

                        <tr>

                            <th scope="col" class="px-5 py-4">
                                ID
                            </th>

                            <th scope="col" class="px-5 py-4">
                                Đơn hàng
                            </th>

                            <th scope="col" class="px-5 py-4">
                                Khách hàng
                            </th>

                            <th scope="col" class="px-5 py-4 text-right">
                                Tạm tính
                            </th>

                            <th scope="col" class="px-5 py-4 text-right">
                                Tiền giảm
                            </th>

                            <th scope="col" class="px-5 py-4 text-right">
                                Tổng đơn hàng
                            </th>

                            <th scope="col" class="px-5 py-4">
                                Trạng thái
                            </th>

                            <th scope="col" class="px-5 py-4">
                                Ngày sử dụng
                            </th>

                        </tr>

                    </thead>

                    <tbody class="divide-y divide-slate-100">

                        <?php foreach ($usages as $usage): ?>

                            <?php

                            $usageId = (int) ($usage['id'] ?? 0);
                            $orderId = (int) ($usage['order_id'] ?? 0);

                            $status = (string) (
                                $usage['order_status'] ?? ''
                            );

                            $statusLabel = $statusLabels[$status]
                                ?? 'Không xác định';

                            $statusClass = $statusClasses[$status]
                                ?? 'bg-slate-100 text-slate-600';

                            $orderUrl = '/admin/orders/' . $orderId;

                            ?>

                            <tr class="hover:bg-slate-50">

                                <td class="px-5 py-4 text-slate-500">
                                    #<?= $e($usageId) ?>
                                </td>

                                <td class="px-5 py-4">

                                    <a href="<?= $e($orderUrl) ?>"
                                       class="font-semibold text-blue-600 hover:underline">

                                        #<?= $e($orderId) ?>

                                    </a>

                                </td>

                                <td class="px-5 py-4">

                                    <p class="font-semibold text-slate-900">
                                        <?= $e($usage['user_name'] ?? '') ?>
                                    </p>

                                    <p class="mt-1 text-xs text-slate-500">
                                        <?= $e($usage['user_email'] ?? '') ?>
                                    </p>

                                    <p class="mt-1 text-xs text-slate-400">
                                        ID: <?= $e($usage['user_id'] ?? '') ?>
                                    </p>

                                </td>

                                <td class="px-5 py-4 text-right text-slate-700">
                                    <?= $e($money($usage['subtotal'] ?? 0)) ?>
                                </td>

                                <td class="px-5 py-4 text-right font-semibold text-emerald-600">
                                    -<?= $e($money($usage['applied_discount'] ?? 0)) ?>
                                </td>

                                <td class="px-5 py-4 text-right font-bold text-slate-900">
                                    <?= $e($money($usage['order_total'] ?? 0)) ?>
                                </td>

                                <td class="px-5 py-4">

                                    <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold <?= $e($statusClass) ?>">

                                        <?= $e($statusLabel) ?>

                                    </span>

                                </td>

                                <td class="px-5 py-4 text-xs text-slate-500">
                                    <?= $e($usage['created_at'] ?? '') ?>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

            <!-- Mobile cards -->

            <div class="divide-y divide-slate-200 lg:hidden">

                <?php foreach ($usages as $usage): ?>

                    <?php

                    $usageId = (int) ($usage['id'] ?? 0);
                    $orderId = (int) ($usage['order_id'] ?? 0);

                    $status = (string) (
                        $usage['order_status'] ?? ''
                    );

                    $statusLabel = $statusLabels[$status]
                        ?? 'Không xác định';

                    $statusClass = $statusClasses[$status]
                        ?? 'bg-slate-100 text-slate-600';

                    $orderUrl = '/admin/orders/' . $orderId;

                    ?>

                    <article class="space-y-4 p-5">

                        <div class="flex flex-wrap items-start justify-between gap-3">

                            <div>

                                <a href="<?= $e($orderUrl) ?>"
                                   class="font-bold text-blue-600 hover:underline">

                                    Đơn hàng #<?= $e($orderId) ?>

                                </a>

                                <p class="mt-1 text-xs text-slate-400">
                                    Lượt sử dụng #<?= $e($usageId) ?>
                                </p>

                            </div>

                            <span class="rounded-full px-3 py-1 text-xs font-semibold <?= $e($statusClass) ?>">

                                <?= $e($statusLabel) ?>

                            </span>

                        </div>

                        <div class="min-w-0">

                            <p class="break-words text-sm font-semibold text-slate-900">
                                <?= $e($usage['user_name'] ?? '') ?>
                            </p>

                            <p class="mt-1 break-all text-xs text-slate-500">
                                <?= $e($usage['user_email'] ?? '') ?>
                            </p>

                            <p class="mt-1 text-xs text-slate-400">
                                ID: <?= $e($usage['user_id'] ?? '') ?>
                            </p>

                        </div>

                        <dl class="space-y-3 rounded-xl bg-slate-50 p-4 text-sm">

                            <div class="flex justify-between gap-3">

                                <dt class="text-slate-500">
                                    Tạm tính
                                </dt>

                                <dd class="text-right font-medium text-slate-700">
                                    <?= $e($money($usage['subtotal'] ?? 0)) ?>
                                </dd>

                            </div>

                            <div class="flex justify-between gap-3">

                                <dt class="text-slate-500">
                                    Tiền giảm
                                </dt>

                                <dd class="text-right font-semibold text-emerald-600">
                                    -<?= $e($money($usage['applied_discount'] ?? 0)) ?>
                                </dd>

                            </div>

                            <div class="flex justify-between gap-3 border-t border-slate-200 pt-3">

                                <dt class="font-semibold text-slate-700">
                                    Tổng đơn hàng
                                </dt>

                                <dd class="text-right font-bold text-slate-900">
                                    <?= $e($money($usage['order_total'] ?? 0)) ?>
                                </dd>

                            </div>

                        </dl>

                        <div class="flex flex-wrap items-center justify-between gap-3">

                            <p class="text-xs text-slate-500">
                                <?= $e($usage['created_at'] ?? '') ?>
                            </p>

                            <a href="<?= $e($orderUrl) ?>"
                               class="text-sm font-semibold text-blue-600 hover:underline">

                                Xem đơn hàng

                            </a>

                        </div>

                    </article>

                <?php endforeach; ?>

            </div>

            <!-- Pagination -->

            <div class="flex flex-col gap-4 border-t border-slate-200 p-5 xl:flex-row xl:items-center xl:justify-between">

                <p class="text-sm text-slate-500">

                    Hiển thị

                    <strong class="text-slate-900">
                        <?= $e($number($firstItem)) ?>
                        -
                        <?= $e($number($lastItem)) ?>
                    </strong>

                    trên

                    <strong class="text-slate-900">
                        <?= $e($number($total)) ?>
                    </strong>

                    bản ghi.

                </p>

                <?php if ($totalPages > 1): ?>

                    <nav aria-label="Phân trang lịch sử"
                         class="flex flex-wrap items-center gap-2">

                        <?php if ($hasPrevious): ?>

                            <a href="<?= $e($pageUrl($page - 1)) ?>"
                               class="rounded-lg border border-slate-200 px-3 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50">

                                Trước

                            </a>

                        <?php endif; ?>

                        <?php if ($firstPage > 1): ?>

                            <a href="<?= $e($pageUrl(1)) ?>"
                               class="rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-600 hover:bg-slate-50">

                                1

                            </a>

                            <?php if ($firstPage > 2): ?>

                                <span class="text-slate-400">
                                    ...
                                </span>

                            <?php endif; ?>

                        <?php endif; ?>

                        <?php for ($i = $firstPage; $i <= $lastPage; $i++): ?>

                            <?php if ($i === $page): ?>

                                <span aria-current="page"
                                      class="rounded-lg bg-blue-600 px-3 py-2 text-sm font-semibold text-white">

                                    <?= $e($i) ?>

                                </span>

                            <?php else: ?>

                                <a href="<?= $e($pageUrl($i)) ?>"
                                   class="rounded-lg border border-slate-200 px-3 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50">

                                    <?= $e($i) ?>

                                </a>

                            <?php endif; ?>

                        <?php endfor; ?>

                        <?php if ($lastPage < $totalPages): ?>

                            <?php if ($lastPage < $totalPages - 1): ?>

                                <span class="text-slate-400">
                                    ...
                                </span>

                            <?php endif; ?>

                            <a href="<?= $e($pageUrl($totalPages)) ?>"
                               class="rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-600 hover:bg-slate-50">

                                <?= $e($totalPages) ?>

                            </a>

                        <?php endif; ?>

                        <?php if ($hasNext): ?>

                            <a href="<?= $e($pageUrl($page + 1)) ?>"
                               class="rounded-lg border border-slate-200 px-3 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50">

                                Sau

                            </a>

                        <?php endif; ?>

                    </nav>

                <?php endif; ?>

            </div>

        <?php endif; ?>

    </div>

</section>
