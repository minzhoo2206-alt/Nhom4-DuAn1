<?php

declare(strict_types=1);

use App\Core\View;

/**
 * @var array $variants
 * @var array $pagination
 * @var array $lowStock
 * @var array $outOfStock
 * @var array $summary
 * @var int $lowStockThreshold
 * @var int $alertLimit
 * @var int $totalVariants
 * @var int $activeVariants
 */

// 1. Prepare view data.

$variants = $variants ?? [];
$pagination = $pagination ?? [];
$lowStock = $lowStock ?? [];
$outOfStock = $outOfStock ?? [];
$summary = $summary ?? [];

$lowStockThreshold = (int) ($lowStockThreshold ?? 5);
$alertLimit = (int) ($alertLimit ?? 50);
$totalVariants = (int) ($totalVariants ?? 0);
$activeVariants = (int) ($activeVariants ?? 0);

$transactionCount = (int) ($summary['transaction_count'] ?? 0);
$totalIn = (int) ($summary['total_in'] ?? 0);
$totalOut = (int) ($summary['total_out'] ?? 0);
$netChange = (int) ($summary['net_change'] ?? 0);

$currentPage = max(1, (int) ($pagination['current_page'] ?? 1));
$totalPages = max(1, (int) ($pagination['total_pages'] ?? 1));
$offset = max(0, (int) ($pagination['offset'] ?? 0));

$baseUrl = '/admin/inventory';
$historyUrl = $baseUrl . '/history';

$e = static fn (mixed $value): string =>
    View::escape($value);

$number = static fn (int $value): string =>
    number_format($value, 0, ',', '.');

$pageUrl = static fn (int $page): string =>
    '/admin/inventory?page=' . max(1, $page);

$detailUrl = static fn (int $id): string =>
    '/admin/inventory/' . $id;

// 2. Resolve physical stock status.

$stockStatus = static function (int $stock) use (
    $lowStockThreshold
): array {
    if ($stock === 0) {
        return [
            'label' => 'Hết hàng',
            'class' => 'bg-red-50 text-red-700 ring-red-600/20',
            'text' => 'text-red-600',
        ];
    }

    if ($stock <= $lowStockThreshold) {
        return [
            'label' => 'Sắp hết hàng',
            'class' => 'bg-amber-50 text-amber-700 ring-amber-600/20',
            'text' => 'text-amber-600',
        ];
    }

    return [
        'label' => 'Còn hàng',
        'class' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
        'text' => 'text-emerald-600',
    ];
};

// 3. Fixed SVG icons.

$icons = [
    'package' => '<path d="m12 3 9 5-9 5-9-5 9-5Z"/>
        <path d="M3 8v8l9 5 9-5V8M12 13v8"/>',

    'layers' => '<path d="m12 2 10 5-10 5L2 7l10-5Z"/>
        <path d="m2 12 10 5 10-5M2 17l10 5 10-5"/>',

    'check' => '<circle cx="12" cy="12" r="9"/>
        <path d="m8 12 3 3 5-6"/>',

    'warning' => '<path d="M10.3 3.9 2.6 17.2A2 2 0 0 0 4.3 20h15.4a2 2 0 0 0 1.7-2.8L13.7 3.9a2 2 0 0 0-3.4 0Z"/>
        <path d="M12 9v4m0 3h.01"/>',

    'empty' => '<circle cx="12" cy="12" r="9"/>
        <path d="m9 9 6 6m0-6-6 6"/>',

    'history' => '<path d="M3 12a9 9 0 1 0 3-6.7L3 8"/>
        <path d="M3 3v5h5m4-1v5l3 2"/>',

    'up' => '<path d="M12 19V5m-6 6 6-6 6 6"/>',

    'down' => '<path d="M12 5v14m-6-6 6 6 6-6"/>',

    'activity' => '<path d="M3 12h4l3-8 4 16 3-8h4"/>',

    'right' => '<path d="m9 18 6-6-6-6"/>',

    'left' => '<path d="m15 18-6-6 6-6"/>',

    'refresh' => '<path d="M20 11a8 8 0 0 0-14-5L3 9m0-6v6h6"/>
        <path d="M4 13a8 8 0 0 0 14 5l3-3m0 6v-6h-6"/>',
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

// 4. Dashboard statistics.

$statistics = [
    [
        'label' => 'Tổng biến thể',
        'value' => $number($totalVariants),
        'description' => 'Bao gồm mọi trạng thái',
        'icon' => 'layers',
        'color' => 'bg-blue-50 text-blue-600',
    ],
    [
        'label' => 'Biến thể kích hoạt',
        'value' => $number($activeVariants),
        'description' => 'Theo trạng thái biến thể',
        'icon' => 'check',
        'color' => 'bg-emerald-50 text-emerald-600',
    ],
    [
        'label' => 'Cảnh báo sắp hết',
        'value' => count($lowStock) >= $alertLimit
            ? $number($alertLimit) . '+'
            : $number(count($lowStock)),
        'description' => 'Tồn kho từ 1 đến ' . $lowStockThreshold,
        'icon' => 'warning',
        'color' => 'bg-amber-50 text-amber-600',
    ],
    [
        'label' => 'Cảnh báo hết hàng',
        'value' => count($outOfStock) >= $alertLimit
            ? $number($alertLimit) . '+'
            : $number(count($outOfStock)),
        'description' => 'Tồn kho bằng 0',
        'icon' => 'empty',
        'color' => 'bg-red-50 text-red-600',
    ],
];

$alertGroups = [
    [
        'title' => 'Sắp hết hàng',
        'items' => $lowStock,
        'icon' => 'warning',
        'color' => 'text-amber-700',
        'background' => 'bg-amber-50',
        'empty' => 'Không có cảnh báo tồn kho thấp.',
    ],
    [
        'title' => 'Đã hết hàng',
        'items' => $outOfStock,
        'icon' => 'empty',
        'color' => 'text-red-700',
        'background' => 'bg-red-50',
        'empty' => 'Không có cảnh báo hết hàng.',
    ],
];

?>

<div id="inventory-dashboard" class="space-y-6">

    <!-- Page heading -->
    <section class="flex flex-col gap-4 sm:flex-row
                    sm:items-center sm:justify-between">

        <div>
            <p class="mb-1 text-sm font-medium text-blue-600">
                Quản lý sản phẩm
            </p>

            <h1 class="text-2xl font-bold tracking-tight
                       text-slate-900 sm:text-3xl">
                Quản lý tồn kho
            </h1>

            <p class="mt-2 text-sm text-slate-500">
                Theo dõi số lượng hàng hóa, cảnh báo tồn kho
                và lịch sử biến động.
            </p>
        </div>

        <div class="flex flex-wrap gap-2">

            <a href="<?= $e($pageUrl($currentPage)) ?>"
               class="inline-flex items-center justify-center gap-2
                      rounded-xl border border-slate-200 bg-white
                      px-4 py-2.5 text-sm font-medium text-slate-700
                      hover:bg-slate-50">

                <?= $icon('refresh') ?>
                Làm mới
            </a>

            <a href="<?= $e($historyUrl) ?>"
               class="inline-flex items-center justify-center gap-2
                      rounded-xl bg-blue-600 px-4 py-2.5 text-sm
                      font-semibold text-white hover:bg-blue-700">

                <?= $icon('history') ?>
                Lịch sử kho
            </a>

        </div>
    </section>

    <!-- Statistics -->
    <section id="inventory-statistics"
             aria-label="Thống kê biến thể"
             class="grid grid-cols-1 gap-4 sm:grid-cols-2
                    xl:grid-cols-4">

        <?php foreach ($statistics as $stat): ?>

            <article class="rounded-2xl border border-slate-200
                            bg-white p-5 shadow-sm">

                <div class="flex items-start justify-between gap-3">

                    <div class="min-w-0">

                        <p class="text-sm font-medium text-slate-500">
                            <?= $e($stat['label']) ?>
                        </p>

                        <p class="mt-3 break-words text-3xl
                                  font-bold tabular-nums text-slate-900">
                            <?= $e($stat['value']) ?>
                        </p>

                    </div>

                    <div class="shrink-0 rounded-xl p-3
                                <?= $e($stat['color']) ?>">

                        <?= $icon($stat['icon'], 'h-6 w-6') ?>

                    </div>
                </div>

                <p class="mt-3 text-xs text-slate-500">
                    <?= $e($stat['description']) ?>
                </p>

            </article>

        <?php endforeach; ?>

    </section>

    <!-- Movement summary -->
    <section id="inventory-movement-summary"
             class="rounded-2xl border border-slate-200
                    bg-white p-5 shadow-sm sm:p-6">

        <div class="flex flex-wrap items-center
                    justify-between gap-3">

            <div>
                <h2 class="font-semibold text-slate-900">
                    Thống kê biến động kho
                </h2>

                <p class="mt-1 text-sm text-slate-500">
                    Tổng hợp toàn bộ lịch sử giao dịch.
                </p>
            </div>

            <span class="rounded-full bg-slate-100 px-3 py-1
                         text-xs font-medium text-slate-600">

                <?= $number($transactionCount) ?> giao dịch

            </span>

        </div>

        <div class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-3">

            <div class="rounded-xl bg-emerald-50 p-4">

                <div class="flex items-center gap-2 text-emerald-700">
                    <?= $icon('up') ?>
                    <span class="text-sm font-medium">Tăng kho</span>
                </div>

                <p class="mt-3 break-words text-2xl font-bold
                          tabular-nums text-emerald-700">
                    +<?= $number($totalIn) ?>
                </p>

            </div>

            <div class="rounded-xl bg-red-50 p-4">

                <div class="flex items-center gap-2 text-red-700">
                    <?= $icon('down') ?>
                    <span class="text-sm font-medium">Giảm kho</span>
                </div>

                <p class="mt-3 break-words text-2xl font-bold
                          tabular-nums text-red-700">
                    <?= $totalOut > 0 ? '-' : '' ?><?= $number($totalOut) ?>
                </p>

            </div>

            <div class="rounded-xl bg-blue-50 p-4">

                <div class="flex items-center gap-2 text-blue-700">
                    <?= $icon('activity') ?>
                    <span class="text-sm font-medium">
                        Biến động ròng
                    </span>
                </div>

                <p class="mt-3 break-words text-2xl font-bold
                          tabular-nums text-blue-700">
                    <?= $netChange > 0 ? '+' : '' ?><?= $number($netChange) ?>
                </p>

            </div>

        </div>

        <p class="mt-4 text-xs leading-relaxed text-slate-500">
            Số liệu bao gồm nhập kho, xuất kho, điều chỉnh,
            trừ kho và hoàn kho đơn hàng.
            Biến động ròng không phải tồn kho hiện tại.
        </p>

    </section>

    <!-- Stock alerts -->
    <section id="inventory-alerts" class="space-y-3">

        <div>
            <h2 class="text-lg font-semibold text-slate-900">
                Cảnh báo tồn kho
            </h2>

            <p class="mt-1 text-sm text-slate-500">
                Chỉ áp dụng cho sản phẩm và biến thể
                đều được kích hoạt. Tối đa
                <?= $number($alertLimit) ?> kết quả mỗi nhóm.
            </p>
        </div>

        <div class="grid grid-cols-1 gap-4 xl:grid-cols-2">

            <?php foreach ($alertGroups as $group): ?>

                <article class="overflow-hidden rounded-2xl
                                border border-slate-200
                                bg-white shadow-sm">

                    <div class="flex items-center gap-3 border-b
                                border-slate-100 p-4
                                <?= $e($group['background']) ?>">

                        <span class="<?= $e($group['color']) ?>">
                            <?= $icon($group['icon'], 'h-6 w-6') ?>
                        </span>

                        <h3 class="flex-1 font-semibold
                                   <?= $e($group['color']) ?>">

                            <?= $e($group['title']) ?>

                        </h3>

                        <span class="rounded-full bg-white px-3
                                     py-1 text-xs font-semibold
                                     <?= $e($group['color']) ?>">

                            <?= $number(count($group['items'])) ?>

                        </span>

                    </div>

                    <?php if ($group['items'] === []): ?>

                        <div class="flex min-h-36 flex-col
                                    items-center justify-center
                                    gap-2 p-6 text-center">

                            <span class="text-emerald-500">
                                <?= $icon('check', 'h-8 w-8') ?>
                            </span>

                            <p class="text-sm text-slate-500">
                                <?= $e($group['empty']) ?>
                            </p>

                        </div>

                    <?php else: ?>

                        <div class="max-h-80 divide-y
                                    divide-slate-100 overflow-y-auto">

                            <?php foreach ($group['items'] as $item): ?>

                                <?php
                                $itemId = (int) $item['id'];
                                $itemStock = (int) $item['stock'];
                                ?>

                                <a href="<?= $e($detailUrl($itemId)) ?>"
                                   class="flex items-center gap-3
                                          p-4 hover:bg-slate-50
                                          focus-visible:outline-2
                                          focus-visible:outline-blue-600">

                                    <div class="hidden shrink-0
                                                rounded-xl bg-slate-100
                                                p-3 text-slate-500 sm:block">

                                        <?= $icon('package') ?>

                                    </div>

                                    <div class="min-w-0 flex-1">

                                        <p class="break-words text-sm
                                                  font-semibold
                                                  text-slate-900">

                                            <?= $e($item['product_name']) ?>

                                        </p>

                                        <p class="mt-1 break-words
                                                  text-xs text-slate-500">

                                            <?= $e($item['sku']) ?>
                                            · <?= $e($item['color']) ?>
                                            · <?= $e($item['storage']) ?>

                                        </p>

                                    </div>

                                    <div class="shrink-0 text-right">

                                        <p class="font-bold tabular-nums
                                                  <?= $e($group['color']) ?>">

                                            <?= $number($itemStock) ?>

                                        </p>

                                        <p class="text-xs text-slate-500">
                                            máy
                                        </p>

                                    </div>

                                    <span class="shrink-0 text-slate-400">
                                        <?= $icon('right') ?>
                                    </span>

                                </a>

                            <?php endforeach; ?>

                        </div>

                        <?php if (count($group['items']) >= $alertLimit): ?>

                            <p class="border-t border-slate-100
                                      px-4 py-3 text-xs text-slate-500">

                                Đã đạt giới hạn hiển thị.
                                Có thể còn biến thể cần kiểm tra.

                            </p>

                        <?php endif; ?>

                    <?php endif; ?>

                </article>

            <?php endforeach; ?>

        </div>

    </section>

    <!-- Inventory table -->
    <section id="inventory-variant-list"
             class="overflow-hidden rounded-2xl border
                    border-slate-200 bg-white shadow-sm">

        <div class="flex flex-wrap items-center
                    justify-between gap-3 p-5">

            <div>
                <h2 class="text-lg font-semibold text-slate-900">
                    Danh sách tồn kho
                </h2>

                <p class="mt-1 text-sm text-slate-500">
                    Quản lý tồn kho theo từng biến thể sản phẩm.
                </p>
            </div>

            <span class="rounded-full bg-slate-100 px-3 py-1.5
                         text-xs font-medium text-slate-600">

                <?= $number($totalVariants) ?> biến thể

            </span>

        </div>

        <?php if ($variants === []): ?>

            <div id="inventory-empty-state"
                 class="flex flex-col items-center border-t
                        border-slate-100 px-6 py-16 text-center">

                <div class="rounded-2xl bg-slate-100
                            p-5 text-slate-400">

                    <?= $icon('package', 'h-10 w-10') ?>

                </div>

                <h3 class="mt-4 font-semibold text-slate-900">
                    Chưa có biến thể sản phẩm
                </h3>

                <p class="mt-2 max-w-sm text-sm text-slate-500">
                    Hãy tạo sản phẩm và biến thể trước khi
                    thực hiện nhập kho.
                </p>

                <a href="/admin/products"
                   class="mt-5 rounded-xl bg-blue-600 px-4 py-2.5
                          text-sm font-semibold text-white
                          hover:bg-blue-700">

                    Quản lý sản phẩm

                </a>

            </div>

        <?php else: ?>

            <div class="overflow-x-auto border-t border-slate-100"
                 tabindex="0"
                 role="region"
                 aria-label="Bảng danh sách tồn kho">

                <table class="w-full min-w-[950px] text-left text-sm">

                    <thead class="bg-slate-50 text-xs font-semibold
                                  uppercase tracking-wide text-slate-500">

                        <tr>
                            <th scope="col" class="px-5 py-4">ID</th>
                            <th scope="col" class="px-5 py-4">Sản phẩm / SKU</th>
                            <th scope="col" class="px-5 py-4">Biến thể</th>
                            <th scope="col" class="px-5 py-4 text-right">Tồn kho</th>
                            <th scope="col" class="px-5 py-4">Trạng thái kho</th>
                            <th scope="col" class="px-5 py-4">Kinh doanh</th>
                            <th scope="col" class="px-5 py-4 text-right">Thao tác</th>
                        </tr>

                    </thead>

                    <tbody class="divide-y divide-slate-100">

                        <?php foreach ($variants as $variant): ?>

                            <?php
                            $variantId = (int) $variant['id'];
                            $stock = (int) $variant['stock'];

                            $status = $stockStatus($stock);

                            $variantActive =
                                (int) $variant['active'] === 1;

                            $productActive =
                                (int) $variant['product_active'] === 1;

                            $saleActive =
                                $variantActive && $productActive;
                            ?>

                            <tr class="transition-colors hover:bg-slate-50">

                                <td class="whitespace-nowrap px-5 py-4
                                           font-medium text-slate-500">

                                    #<?= $variantId ?>

                                </td>

                                <td class="px-5 py-4">

                                    <p class="max-w-xs break-words
                                              font-semibold text-slate-900">

                                        <?= $e($variant['product_name']) ?>

                                    </p>

                                    <p class="mt-1 break-words font-mono
                                              text-xs text-slate-500">

                                        <?= $e($variant['sku']) ?>

                                    </p>

                                </td>

                                <td class="whitespace-nowrap px-5 py-4">

                                    <p class="font-medium text-slate-700">
                                        <?= $e($variant['color']) ?>
                                    </p>

                                    <p class="mt-1 text-xs text-slate-500">
                                        <?= $e($variant['storage']) ?>
                                    </p>

                                </td>

                                <td class="whitespace-nowrap px-5 py-4
                                           text-right">

                                    <span class="text-lg font-bold
                                                 tabular-nums
                                                 <?= $e($status['text']) ?>">

                                        <?= $number($stock) ?>

                                    </span>

                                </td>

                                <td class="whitespace-nowrap px-5 py-4">

                                    <span class="inline-flex rounded-full
                                                 px-2.5 py-1 text-xs
                                                 font-medium ring-1
                                                 ring-inset
                                                 <?= $e($status['class']) ?>">

                                        <?= $e($status['label']) ?>

                                    </span>

                                </td>

                                <td class="px-5 py-4">

                                    <?php if ($saleActive): ?>

                                        <span class="text-xs font-medium
                                                     text-emerald-700">

                                            Đã kích hoạt

                                        </span>

                                    <?php else: ?>

                                        <span class="text-xs font-medium
                                                     text-slate-500">

                                            Chưa kinh doanh

                                        </span>

                                        <p class="mt-1 text-xs text-slate-400">

                                            <?= !$productActive
                                                ? 'Sản phẩm chưa kích hoạt'
                                                : 'Biến thể chưa kích hoạt' ?>

                                        </p>

                                    <?php endif; ?>

                                </td>

                                <td class="whitespace-nowrap px-5 py-4
                                           text-right">

                                    <a href="<?= $e($detailUrl($variantId)) ?>"
                                       class="inline-flex items-center
                                              gap-1.5 rounded-lg
                                              border border-blue-200
                                              bg-blue-50 px-3 py-2
                                              text-xs font-semibold
                                              text-blue-700
                                              hover:bg-blue-100">

                                        Quản lý kho
                                        <?= $icon('right', 'h-4 w-4') ?>

                                    </a>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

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
                        <?= $number($offset + count($variants)) ?>
                    </strong>
                    / <?= $number($totalVariants) ?> biến thể

                </p>

                <?php if ($totalPages > 1): ?>

                    <nav aria-label="Phân trang tồn kho"
                         class="flex flex-wrap items-center gap-1.5">

                        <?php if ($currentPage > 1): ?>

                            <a href="<?= $e($pageUrl($currentPage - 1)) ?>"
                               aria-label="Trang trước"
                               class="inline-flex h-9 w-9 items-center
                                      justify-center rounded-lg border
                                      border-slate-200 text-slate-600
                                      hover:bg-slate-100">

                                <?= $icon('left', 'h-4 w-4') ?>

                            </a>

                        <?php endif; ?>

                        <?php
                        $startPage = max(1, $currentPage - 2);
                        $endPage = min($totalPages, $currentPage + 2);
                        ?>

                        <?php if ($startPage > 1): ?>

                            <a href="<?= $e($pageUrl(1)) ?>"
                               class="inline-flex h-9 min-w-9
                                      items-center justify-center
                                      rounded-lg border border-slate-200
                                      px-2 text-sm text-slate-600">

                                1

                            </a>

                            <?php if ($startPage > 2): ?>
                                <span class="px-1 text-slate-400">…</span>
                            <?php endif; ?>

                        <?php endif; ?>

                        <?php for ($page = $startPage; $page <= $endPage; $page++): ?>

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

                        <?php endfor; ?>

                        <?php if ($endPage < $totalPages): ?>

                            <?php if ($endPage < $totalPages - 1): ?>
                                <span class="px-1 text-slate-400">…</span>
                            <?php endif; ?>

                            <a href="<?= $e($pageUrl($totalPages)) ?>"
                               class="inline-flex h-9 min-w-9
                                      items-center justify-center
                                      rounded-lg border border-slate-200
                                      px-2 text-sm text-slate-600">

                                <?= $totalPages ?>

                            </a>

                        <?php endif; ?>

                        <?php if ($currentPage < $totalPages): ?>

                            <a href="<?= $e($pageUrl($currentPage + 1)) ?>"
                               aria-label="Trang tiếp theo"
                               class="inline-flex h-9 w-9 items-center
                                      justify-center rounded-lg border
                                      border-slate-200 text-slate-600
                                      hover:bg-slate-100">

                                <?= $icon('right', 'h-4 w-4') ?>

                            </a>

                        <?php endif; ?>

                    </nav>

                <?php endif; ?>

            </div>

        <?php endif; ?>

    </section>

    <!-- Inventory policy -->
    <section class="flex items-start gap-3 rounded-xl
                    border border-blue-100 bg-blue-50 p-4">

        <span class="shrink-0 text-blue-600">
            <?= $icon('package', 'h-6 w-6') ?>
        </span>

        <div>

            <h2 class="text-sm font-semibold text-blue-900">
                Quy định quản lý tồn kho
            </h2>

            <p class="mt-1 text-sm leading-relaxed text-blue-800">
                Chọn Quản lý kho tại từng biến thể để thực hiện
                nhập kho, xuất kho hoặc điều chỉnh số lượng.
                Mọi thay đổi tồn kho đều phải được ghi nhận
                trong lịch sử giao dịch.
            </p>

        </div>

    </section>

</div>
