<?php

declare(strict_types=1);

use App\Core\View;

/**
 * @var array $transactions
 * @var array $pagination
 * @var int|null $variantId
 * @var array|null $variant
 * @var array $summary
 */

// 1. Prepare view data.

$transactions = $transactions ?? [];
$pagination = $pagination ?? [];
$summary = $summary ?? [];
$variantId = $variantId ?? null;
$variant = $variant ?? null;

$baseUrl = '/admin/inventory';
$historyUrl = $baseUrl . '/history';

$isFiltered = $variantId !== null;

$currentPage = max(
    1,
    (int) ($pagination['current_page'] ?? 1)
);

$totalPages = max(
    1,
    (int) ($pagination['total_pages'] ?? 1)
);

$total = (int) ($pagination['total'] ?? 0);
$offset = (int) ($pagination['offset'] ?? 0);

$e = static fn (mixed $value): string =>
    View::escape($value);

$number = static fn (int $value): string =>
    number_format($value, 0, ',', '.');

$signedNumber = static fn (int $value): string =>
    ($value > 0 ? '+' : '')
    . number_format($value, 0, ',', '.');

// 2. Generate URLs and preserve filters.

$pageUrl = static function (
    int $page
) use ($historyUrl, $variantId): string {
    $query = [];

    if ($variantId !== null) {
        $query['variant_id'] = $variantId;
    }

    $query['page'] = max(1, $page);

    return $historyUrl . '?' . http_build_query($query);
};

$detailUrl = static fn (int $id): string =>
    '/admin/inventory/' . $id;

$filterUrl = static fn (int $id): string =>
    '/admin/inventory/history?variant_id=' . $id;

// 3. Resolve transaction type.

$resolveType = static function (
    int $delta,
    string $reason
): array {
    if (
        preg_match(
            '/\AORDER:([1-9][0-9]*)\z/',
            $reason,
            $matches
        ) === 1
    ) {
        return [
            'label' => 'Trừ kho đơn hàng',
            'class' => 'bg-orange-50 text-orange-700',
            'order_id' => $matches[1],
        ];
    }

    if (
        preg_match(
            '/\ARETURN:([1-9][0-9]*)\z/',
            $reason,
            $matches
        ) === 1
    ) {
        return [
            'label' => 'Hoàn kho đơn hàng',
            'class' => 'bg-blue-50 text-blue-700',
            'order_id' => $matches[1],
        ];
    }

    if ($delta > 0) {
        return [
            'label' => 'Tăng kho',
            'class' => 'bg-emerald-50 text-emerald-700',
            'order_id' => null,
        ];
    }

    if ($delta < 0) {
        return [
            'label' => 'Giảm kho',
            'class' => 'bg-red-50 text-red-700',
            'order_id' => null,
        ];
    }

    return [
        'label' => 'Không thay đổi',
        'class' => 'bg-slate-100 text-slate-600',
        'order_id' => null,
    ];
};

// 4. SVG icons.

$icons = [
    'back' => '<path d="m12 19-7-7 7-7M5 12h14"/>',

    'history' => '<path d="M3 12a9 9 0 1 0 3-6.7L3 8"/>
        <path d="M3 3v5h5m4-1v5l3 2"/>',

    'up' => '<path d="M12 19V5m-6 6 6-6 6 6"/>',

    'down' => '<path d="M12 5v14m-6-6 6 6 6-6"/>',

    'activity' => '<path d="M3 12h4l3-8 4 16 3-8h4"/>',

    'filter' => '<path d="M4 4h16l-6 7v7l-4 2v-9L4 4Z"/>',

    'package' => '<path d="m12 3 9 5-9 5-9-5 9-5Z"/>
        <path d="M3 8v8l9 5 9-5V8M12 13v8"/>',

    'right' => '<path d="m9 18 6-6-6-6"/>',

    'left' => '<path d="m15 18-6-6 6-6"/>',

    'close' => '<path d="m6 6 12 12M18 6 6 18"/>',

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

// 5. Prepare summary cards.

$statistics = [
    [
        'label' => 'Tổng giao dịch',
        'value' => $number(
            (int) ($summary['transaction_count'] ?? 0)
        ),
        'icon' => 'history',
        'color' => 'text-slate-700 bg-slate-100',
    ],
    [
        'label' => 'Tổng tăng kho',
        'value' => '+' . $number(
            (int) ($summary['total_in'] ?? 0)
        ),
        'icon' => 'up',
        'color' => 'text-emerald-700 bg-emerald-50',
    ],
    [
        'label' => 'Tổng giảm kho',
        'value' => $signedNumber(
            -(int) ($summary['total_out'] ?? 0)
        ),
        'icon' => 'down',
        'color' => 'text-red-700 bg-red-50',
    ],
    [
        'label' => 'Biến động ròng',
        'value' => $signedNumber(
            (int) ($summary['net_change'] ?? 0)
        ),
        'icon' => 'activity',
        'color' => 'text-blue-700 bg-blue-50',
    ],
];

?>

<div id="inventory-history" class="space-y-6">

    <!-- Page heading -->

    <section class="flex flex-col gap-4 sm:flex-row
                    sm:items-center sm:justify-between">

        <div>

            <a href="/admin/inventory"
               class="inline-flex items-center gap-2 text-sm
                      font-medium text-slate-500 hover:text-blue-600">

                <?= $icon('back', 'h-4 w-4') ?>
                Quay lại quản lý kho

            </a>

            <h1 class="mt-3 text-2xl font-bold tracking-tight
                       text-slate-900 sm:text-3xl">

                Lịch sử giao dịch kho

            </h1>

            <p class="mt-2 text-sm text-slate-500">
                Theo dõi và đối chiếu các biến động tồn kho
                của hệ thống.
            </p>

        </div>

        <a href="<?= $e($pageUrl($currentPage)) ?>"
           class="inline-flex items-center justify-center gap-2
                  rounded-xl border border-slate-200 bg-white
                  px-4 py-2.5 text-sm font-semibold text-slate-700
                  hover:bg-slate-50">

            <?= $icon('history') ?>
            Làm mới dữ liệu

        </a>

    </section>

    <!-- Variant filter -->

    <section id="inventory-history-filter"
             class="rounded-2xl border border-slate-200
                    bg-white p-5 shadow-sm">

        <div class="flex items-center gap-2">

            <span class="text-blue-600">
                <?= $icon('filter') ?>
            </span>

            <h2 class="font-semibold text-slate-900">
                Bộ lọc giao dịch
            </h2>

        </div>

        <form method="GET"
              action="<?= $e($historyUrl) ?>"
              class="mt-4 flex flex-col gap-3
                     sm:flex-row sm:items-end">

            <div class="w-full sm:max-w-xs">

                <label for="history-variant-id"
                       class="mb-2 block text-sm
                              font-medium text-slate-700">

                    ID biến thể

                </label>

                <input
                    id="history-variant-id"
                    type="text"
                    name="variant_id"
                    inputmode="numeric"
                    pattern="[1-9][0-9]*"
                    maxlength="19"
                    value="<?= $e($variantId ?? '') ?>"
                    placeholder="Ví dụ: 1"
                    aria-describedby="variant-filter-help"
                    class="w-full rounded-xl border
                           border-slate-300 px-3.5 py-3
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
                Áp dụng

            </button>

            <?php if ($isFiltered): ?>

                <a href="<?= $e($historyUrl) ?>"
                   class="inline-flex items-center
                          justify-center gap-2 rounded-xl
                          border border-slate-200 px-5 py-3
                          text-sm font-medium text-slate-600
                          hover:bg-slate-50">

                    <?= $icon('close', 'h-4 w-4') ?>
                    Xóa bộ lọc

                </a>

            <?php endif; ?>

        </form>

        <p id="variant-filter-help"
           class="mt-3 text-xs text-slate-500">

            Nhập ID biến thể có trong trang quản lý kho.
            Để trống để xem toàn bộ giao dịch.

        </p>

    </section>

    <!-- Selected variant -->

    <?php if ($isFiltered && $variant !== null): ?>

        <section class="flex flex-col gap-4 rounded-2xl
                        border border-blue-200 bg-blue-50
                        p-5 sm:flex-row sm:items-center">

            <span class="w-fit shrink-0 rounded-xl
                         bg-white p-3 text-blue-600">

                <?= $icon('package', 'h-7 w-7') ?>

            </span>

            <div class="min-w-0 flex-1">

                <p class="text-xs font-semibold uppercase
                          tracking-wide text-blue-600">

                    Đang lọc theo biến thể #<?= (int) $variantId ?>

                </p>

                <h2 class="mt-1 break-words text-lg
                           font-bold text-slate-900">

                    <?= $e($variant['product_name']) ?>

                </h2>

                <p class="mt-1 break-words text-sm text-slate-600">

                    <?= $e($variant['sku']) ?>
                    · <?= $e($variant['color']) ?>
                    · <?= $e($variant['storage']) ?>

                </p>

            </div>

            <div class="sm:text-right">

                <p class="text-xs text-slate-500">
                    Tồn kho hiện tại
                </p>

                <p class="mt-1 text-2xl font-bold
                          tabular-nums text-blue-700">

                    <?= $number((int) $variant['stock']) ?>

                </p>

                <a href="<?= $e($detailUrl((int) $variantId)) ?>"
                   class="mt-2 inline-flex items-center gap-1
                          text-sm font-semibold text-blue-700
                          hover:underline">

                    Quản lý kho
                    <?= $icon('right', 'h-4 w-4') ?>

                </a>

            </div>

        </section>

    <?php endif; ?>

    <!-- Summary statistics -->

    <section id="inventory-history-summary"
             class="space-y-3">

        <div>

            <h2 class="text-lg font-semibold text-slate-900">
                Thống kê giao dịch
            </h2>

            <p class="mt-1 text-sm text-slate-500">

                <?= $isFiltered
                    ? 'Thống kê toàn bộ lịch sử của biến thể đang lọc.'
                    : 'Thống kê toàn bộ lịch sử kho của hệ thống.' ?>

            </p>

        </div>

        <div class="grid grid-cols-1 gap-4
                    sm:grid-cols-2 xl:grid-cols-4">

            <?php foreach ($statistics as $stat): ?>

                <article class="rounded-2xl border
                                border-slate-200 bg-white
                                p-5 shadow-sm">

                    <div class="flex items-start
                                justify-between gap-3">

                        <div class="min-w-0">

                            <p class="text-sm font-medium
                                      text-slate-500">

                                <?= $e($stat['label']) ?>

                            </p>

                            <p class="mt-3 break-words
                                      text-2xl font-bold
                                      tabular-nums text-slate-900">

                                <?= $e($stat['value']) ?>

                            </p>

                        </div>

                        <span class="shrink-0 rounded-xl p-3
                                     <?= $e($stat['color']) ?>">

                            <?= $icon($stat['icon'], 'h-6 w-6') ?>

                        </span>

                    </div>

                </article>

            <?php endforeach; ?>

        </div>

    </section>

    <!-- Transaction list -->

    <section id="inventory-history-table"
             class="overflow-hidden rounded-2xl
                    border border-slate-200 bg-white shadow-sm">

        <div class="flex flex-wrap items-center
                    justify-between gap-3 p-5">

            <div>

                <h2 class="text-lg font-semibold text-slate-900">
                    Danh sách giao dịch
                </h2>

                <p class="mt-1 text-sm text-slate-500">
                    Lịch sử ghi nhận các thay đổi số lượng hàng hóa.
                </p>

            </div>

            <span class="rounded-full bg-slate-100 px-3 py-1.5
                         text-xs font-semibold text-slate-600">

                <?= $number($total) ?> giao dịch

            </span>

        </div>

        <?php if ($transactions === []): ?>

            <div id="inventory-history-empty"
                 class="flex flex-col items-center border-t
                        border-slate-100 px-6 py-16 text-center">

                <span class="rounded-2xl bg-slate-100
                             p-5 text-slate-400">

                    <?= $icon('history', 'h-10 w-10') ?>

                </span>

                <h3 class="mt-4 font-semibold text-slate-900">
                    Chưa có giao dịch kho
                </h3>

                <p class="mt-2 max-w-sm text-sm text-slate-500">

                    <?= $isFiltered
                        ? 'Biến thể này chưa có lịch sử biến động kho.'
                        : 'Các giao dịch sẽ xuất hiện khi tồn kho thay đổi.' ?>

                </p>

                <a href="<?= $e(
                    $isFiltered
                        ? $detailUrl((int) $variantId)
                        : $baseUrl
                ) ?>"
                   class="mt-5 rounded-xl bg-blue-600
                          px-4 py-2.5 text-sm font-semibold
                          text-white hover:bg-blue-700">

                    Quản lý tồn kho

                </a>

            </div>

        <?php else: ?>

            <div class="overflow-x-auto border-t border-slate-100"
                 tabindex="0"
                 role="region"
                 aria-label="Bảng lịch sử giao dịch kho">

                <table class="w-full min-w-[1050px]
                              text-left text-sm">

                    <thead class="bg-slate-50 text-xs
                                  font-semibold uppercase
                                  tracking-wide text-slate-500">

                        <tr>
                            <th scope="col" class="px-5 py-4">
                                Mã GD
                            </th>

                            <th scope="col" class="px-5 py-4">
                                Sản phẩm / SKU
                            </th>

                            <th scope="col" class="px-5 py-4 text-right">
                                Biến động
                            </th>

                            <th scope="col" class="px-5 py-4">
                                Phân loại
                            </th>

                            <th scope="col" class="px-5 py-4">
                                Lý do
                            </th>

                            <th scope="col" class="px-5 py-4">
                                Thời gian
                            </th>

                            <th scope="col" class="px-5 py-4 text-right">
                                Thao tác
                            </th>
                        </tr>

                    </thead>

                    <tbody class="divide-y divide-slate-100">

                        <?php foreach ($transactions as $transaction): ?>

                            <?php
                            $transactionId =
                                (int) $transaction['id'];

                            $transactionVariantId =
                                (int) $transaction['variant_id'];

                            $delta = (int) $transaction['delta'];

                            $reason =
                                (string) $transaction['reason'];

                            $type = $resolveType($delta, $reason);

                            $productName =
                                $transaction['product_name']
                                ?? ($variant['product_name'] ?? null)
                                ?? 'Biến thể #' . $transactionVariantId;

                            $sku =
                                $transaction['sku']
                                ?? ($variant['sku'] ?? '');

                            $deltaClass = match (true) {
                                $delta > 0 => 'text-emerald-700',
                                $delta < 0 => 'text-red-700',
                                default => 'text-slate-500',
                            };
                            ?>

                            <tr class="transition-colors hover:bg-slate-50">

                                <td class="whitespace-nowrap px-5 py-4
                                           font-medium text-slate-500">

                                    #<?= $transactionId ?>

                                </td>

                                <td class="px-5 py-4">

                                    <a href="<?= $e(
                                        $detailUrl($transactionVariantId)
                                    ) ?>"
                                       class="block max-w-xs break-words
                                              font-semibold text-slate-900
                                              hover:text-blue-600">

                                        <?= $e($productName) ?>

                                    </a>

                                    <?php if ($sku !== ''): ?>

                                        <p class="mt-1 break-words
                                                  font-mono text-xs
                                                  text-slate-500">

                                            <?= $e($sku) ?>

                                        </p>

                                    <?php endif; ?>

                                    <a href="<?= $e(
                                        $filterUrl($transactionVariantId)
                                    ) ?>"
                                       class="mt-1 inline-block text-xs
                                              text-blue-600 hover:underline">

                                        Biến thể #<?= $transactionVariantId ?>

                                    </a>

                                </td>

                                <td class="whitespace-nowrap px-5 py-4
                                           text-right text-lg font-bold
                                           tabular-nums
                                           <?= $e($deltaClass) ?>">

                                    <?= $signedNumber($delta) ?>

                                </td>

                                <td class="whitespace-nowrap px-5 py-4">

                                    <span class="inline-flex rounded-full
                                                 px-2.5 py-1 text-xs
                                                 font-medium
                                                 <?= $e($type['class']) ?>">

                                        <?= $e($type['label']) ?>

                                    </span>

                                </td>

                                <td class="px-5 py-4">

                                    <p class="max-w-xs break-words
                                              text-sm text-slate-700">

                                        <?= $e($reason) ?>

                                    </p>

                                    <?php if ($type['order_id'] !== null): ?>

                                        <a href="/admin/orders/<?= $e(
                                            $type['order_id']
                                        ) ?>"
                                           class="mt-1 inline-flex
                                                  items-center gap-1
                                                  text-xs font-medium
                                                  text-blue-600
                                                  hover:underline">

                                            Đơn hàng #<?= $e(
                                                $type['order_id']
                                            ) ?>

                                            <?= $icon('right', 'h-3 w-3') ?>

                                        </a>

                                    <?php endif; ?>

                                </td>

                                <td class="whitespace-nowrap px-5 py-4
                                           text-xs text-slate-500">

                                    <?= $e($transaction['created_at']) ?>

                                </td>

                                <td class="whitespace-nowrap px-5 py-4
                                           text-right">

                                    <a href="<?= $e(
                                        $detailUrl($transactionVariantId)
                                    ) ?>"
                                       class="inline-flex items-center
                                              gap-1 rounded-lg border
                                              border-blue-200 bg-blue-50
                                              px-3 py-2 text-xs
                                              font-semibold text-blue-700
                                              hover:bg-blue-100">

                                        Chi tiết kho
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
                        <?= $number($offset + count($transactions)) ?>

                    </strong>
                    / <?= $number($total) ?> giao dịch

                </p>

                <?php if ($totalPages > 1): ?>

                    <nav aria-label="Phân trang lịch sử giao dịch"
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

    <!-- Transaction legend -->

    <section class="rounded-2xl border border-slate-200
                    bg-white p-5 shadow-sm">

        <h2 class="font-semibold text-slate-900">
            Giải thích giao dịch
        </h2>

        <div class="mt-4 grid grid-cols-1 gap-4
                    sm:grid-cols-2">

            <div class="rounded-xl bg-emerald-50 p-4">

                <p class="text-sm font-semibold text-emerald-700">
                    Tăng kho (+)
                </p>

                <p class="mt-1 text-xs leading-relaxed
                          text-emerald-800">

                    Nhập hàng, điều chỉnh tăng hoặc hoàn kho
                    từ đơn hàng.

                </p>

            </div>

            <div class="rounded-xl bg-red-50 p-4">

                <p class="text-sm font-semibold text-red-700">
                    Giảm kho (-)
                </p>

                <p class="mt-1 text-xs leading-relaxed
                          text-red-800">

                    Xuất hàng, điều chỉnh giảm hoặc trừ kho
                    khi khách đặt hàng.

                </p>

            </div>

            <div class="rounded-xl bg-orange-50 p-4">

                <p class="font-mono text-sm font-semibold
                          text-orange-700">

                    ORDER:id

                </p>

                <p class="mt-1 text-xs leading-relaxed
                          text-orange-800">

                    Giao dịch trừ kho tự động của hệ thống
                    đơn hàng.

                </p>

            </div>

            <div class="rounded-xl bg-blue-50 p-4">

                <p class="font-mono text-sm font-semibold
                          text-blue-700">

                    RETURN:id

                </p>

                <p class="mt-1 text-xs leading-relaxed
                          text-blue-800">

                    Giao dịch hoàn kho tự động của hệ thống
                    đơn hàng.

                </p>

            </div>

        </div>

    </section>

    <!-- Audit policy -->

    <section class="flex items-start gap-3 rounded-xl
                    border border-blue-100 bg-blue-50 p-4">

        <span class="shrink-0 text-blue-600">
            <?= $icon('info', 'h-6 w-6') ?>
        </span>

        <div>

            <h2 class="text-sm font-semibold text-blue-900">
                Quy định lịch sử kho
            </h2>

            <p class="mt-1 text-sm leading-relaxed text-blue-800">
                Lịch sử giao dịch chỉ được sử dụng để theo dõi
                và đối chiếu. Không chỉnh sửa hoặc xóa giao dịch
                đã ghi nhận. Nếu số lượng tồn kho không chính xác,
                hãy thực hiện một giao dịch điều chỉnh mới.
                Biến động ròng không phải tồn kho hiện tại.
            </p>

        </div>

    </section>

</div>
