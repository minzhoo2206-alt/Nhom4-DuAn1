<?php

declare(strict_types=1);

use App\Core\View;
use App\Core\Csrf;

/**
 * @var array $variant
 * @var array $transactions
 * @var array $pagination
 * @var array $summary
 * @var array $errors
 * @var array $old
 * @var string|null $formContext
 * @var string $stockStatus
 * @var int $maxMovement
 * @var int $maxStock
 */

// 1. Prepare view data.

$transactions = $transactions ?? [];
$pagination = $pagination ?? [];
$summary = $summary ?? [];
$errors = $errors ?? [];
$old = $old ?? [];
$formContext = $formContext ?? null;

$variantId = (int) $variant['id'];
$productId = (int) $variant['product_id'];
$stock = (int) $variant['stock'];

$maxMovement = (int) $maxMovement;
$maxStock = (int) $maxStock;

$saleActive =
    (int) $variant['active'] === 1
    && (int) $variant['product_active'] === 1;

$baseUrl = '/admin/inventory';
$detailUrl = $baseUrl . '/' . $variantId;
$historyUrl = $baseUrl . '/history?variant_id=' . $variantId;

$currentPage = max(
    1,
    (int) ($pagination['current_page'] ?? 1)
);

$totalPages = max(
    1,
    (int) ($pagination['total_pages'] ?? 1)
);

$totalTransactions = (int) ($pagination['total'] ?? 0);

$e = static fn (mixed $value): string =>
    View::escape($value);

$number = static fn (int $value): string =>
    number_format($value, 0, ',', '.');

$signedNumber = static fn (int $value): string =>
    ($value > 0 ? '+' : '')
    . number_format($value, 0, ',', '.');

$pageUrl = static fn (int $page): string =>
    $detailUrl . '?page=' . max(1, $page)
    . '#inventory-transactions';

// 2. Resolve stock status.

$status = match ($stockStatus) {
    'out_of_stock' => [
        'label' => 'Hết hàng',
        'class' => 'bg-red-50 text-red-700',
    ],

    'low_stock' => [
        'label' => 'Sắp hết hàng',
        'class' => 'bg-amber-50 text-amber-700',
    ],

    default => [
        'label' => 'Còn hàng',
        'class' => 'bg-emerald-50 text-emerald-700',
    ],
};

// 3. SVG icons.

$icons = [
    'back' => '<path d="m12 19-7-7 7-7M5 12h14"/>',

    'package' => '<path d="m12 3 9 5-9 5-9-5 9-5Z"/>
        <path d="M3 8v8l9 5 9-5V8M12 13v8"/>',

    'phone' => '<rect x="6" y="2" width="12"
        height="20" rx="2"/><path d="M11 18h2"/>',

    'history' => '<path d="M3 12a9 9 0 1 0 3-6.7L3 8"/>
        <path d="M3 3v5h5m4-1v5l3 2"/>',

    'up' => '<path d="M12 19V5m-6 6 6-6 6 6"/>',

    'down' => '<path d="M12 5v14m-6-6 6 6 6-6"/>',

    'adjust' => '<path d="M4 6h16M4 12h16M4 18h16"/>
        <circle cx="8" cy="6" r="2" fill="white"/>
        <circle cx="15" cy="12" r="2" fill="white"/>
        <circle cx="10" cy="18" r="2" fill="white"/>',

    'warning' => '<path d="M10.3 3.9 2.6 17.2A2 2 0 0 0
        4.3 20h15.4a2 2 0 0 0 1.7-2.8L13.7
        3.9a2 2 0 0 0-3.4 0Z"/>
        <path d="M12 9v4m0 3h.01"/>',

    'right' => '<path d="m9 18 6-6-6-6"/>',

    'left' => '<path d="m15 18-6-6 6-6"/>',

    'check' => '<path d="m5 12 4 4L19 6"/>',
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

// 4. Configure movement forms.

$forms = [
    'import' => [
        'title' => 'Nhập kho',
        'description' => 'Bổ sung hàng hóa vào kho.',
        'field' => 'quantity',
        'label' => 'Số lượng nhập',
        'min' => 1,
        'max' => min($maxMovement, $maxStock - $stock),
        'placeholder' => 'Ví dụ: 10',
        'reason_placeholder' => 'Nhập hàng từ nhà cung cấp',
        'button' => 'Xác nhận nhập kho',
        'icon' => 'up',
        'color' => 'text-emerald-700 bg-emerald-50',
        'button_class' => 'bg-emerald-600 hover:bg-emerald-700',
    ],

    'export' => [
        'title' => 'Xuất kho',
        'description' => 'Giảm số lượng hàng hóa trong kho.',
        'field' => 'quantity',
        'label' => 'Số lượng xuất',
        'min' => 1,
        'max' => min($maxMovement, $stock),
        'placeholder' => 'Ví dụ: 5',
        'reason_placeholder' => 'Xuất hàng lỗi về nhà cung cấp',
        'button' => 'Xác nhận xuất kho',
        'icon' => 'down',
        'color' => 'text-red-700 bg-red-50',
        'button_class' => 'bg-red-600 hover:bg-red-700',
    ],

    'adjust' => [
        'title' => 'Điều chỉnh tồn kho',
        'description' => 'Cập nhật theo số lượng kiểm kê thực tế.',
        'field' => 'target_stock',
        'label' => 'Tồn kho thực tế',
        'min' => max(0, $stock - 2147483648),
        'max' => min($maxStock, $stock + $maxMovement),
        'placeholder' => 'Ví dụ: 25',
        'reason_placeholder' => 'Điều chỉnh sau kiểm kê',
        'button' => 'Xác nhận điều chỉnh',
        'icon' => 'adjust',
        'color' => 'text-blue-700 bg-blue-50',
        'button_class' => 'bg-blue-600 hover:bg-blue-700',
    ],
];

$activeForm = isset($forms[$formContext ?? ''])
    ? $formContext
    : 'import';

$inputClass = 'w-full rounded-xl border border-slate-300
    bg-white px-3.5 py-3 text-sm text-slate-900
    outline-none transition focus:border-blue-500
    focus:ring-2 focus:ring-blue-100
    disabled:cursor-not-allowed disabled:bg-slate-100';

$summaryCards = [
    [
        'label' => 'Tổng giao dịch',
        'value' => $number(
            (int) ($summary['transaction_count'] ?? 0)
        ),
        'class' => 'text-slate-900',
    ],
    [
        'label' => 'Tổng tăng kho',
        'value' => '+' . $number(
            (int) ($summary['total_in'] ?? 0)
        ),
        'class' => 'text-emerald-700',
    ],
    [
        'label' => 'Tổng giảm kho',
        'value' => $signedNumber(
            -(int) ($summary['total_out'] ?? 0)
        ),
        'class' => 'text-red-700',
    ],
    [
        'label' => 'Biến động ròng',
        'value' => $signedNumber(
            (int) ($summary['net_change'] ?? 0)
        ),
        'class' => 'text-blue-700',
    ],
];

?>

<div id="inventory-detail" class="space-y-6">

    <!-- 5. Page heading -->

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

                Chi tiết tồn kho

            </h1>

            <p class="mt-2 text-sm text-slate-500">
                Quản lý số lượng hàng hóa của biến thể
                #<?= $variantId ?>.
            </p>

        </div>

        <a href="<?= $e($historyUrl) ?>"
           class="inline-flex items-center justify-center gap-2
                  rounded-xl border border-slate-200 bg-white
                  px-4 py-2.5 text-sm font-semibold text-slate-700
                  hover:bg-slate-50">

            <?= $icon('history') ?>
            Lịch sử giao dịch

        </a>

    </section>

    <!-- 6. Product and stock information -->

    <section class="grid grid-cols-1 gap-4 lg:grid-cols-3">

        <article class="rounded-2xl border border-slate-200
                        bg-white p-5 shadow-sm lg:col-span-2">

            <div class="flex items-start gap-4">

                <div class="shrink-0 rounded-2xl bg-blue-50
                            p-4 text-blue-600">

                    <?= $icon('phone', 'h-9 w-9') ?>

                </div>

                <div class="min-w-0 flex-1">

                    <p class="text-xs font-medium uppercase
                              tracking-wide text-slate-500">
                        Thông tin biến thể
                    </p>

                    <h2 class="mt-1 break-words text-xl
                               font-bold text-slate-900">

                        <?= $e($variant['product_name']) ?>

                    </h2>

                    <p class="mt-2 break-words font-mono
                              text-sm text-slate-500">

                        SKU: <?= $e($variant['sku']) ?>

                    </p>

                </div>

            </div>

            <dl class="mt-6 grid grid-cols-2 gap-4
                       border-t border-slate-100 pt-5">

                <div>
                    <dt class="text-xs text-slate-500">Màu sắc</dt>
                    <dd class="mt-1 break-words text-sm
                               font-semibold text-slate-800">
                        <?= $e($variant['color']) ?>
                    </dd>
                </div>

                <div>
                    <dt class="text-xs text-slate-500">Dung lượng</dt>
                    <dd class="mt-1 break-words text-sm
                               font-semibold text-slate-800">
                        <?= $e($variant['storage']) ?>
                    </dd>
                </div>

                <div>
                    <dt class="text-xs text-slate-500">Giá bán</dt>
                    <dd class="mt-1 break-words text-sm
                               font-semibold text-slate-800">
                        <?= $number((int) $variant['price']) ?> đ
                    </dd>
                </div>

                <div>
                    <dt class="text-xs text-slate-500">Kinh doanh</dt>
                    <dd class="mt-1 text-sm font-semibold
                               <?= $saleActive
                                   ? 'text-emerald-700'
                                   : 'text-slate-500' ?>">

                        <?= $saleActive
                            ? 'Đã kích hoạt'
                            : 'Chưa kinh doanh' ?>

                    </dd>
                </div>

            </dl>

            <a href="/admin/products/<?= $productId ?>/edit"
               class="mt-5 inline-flex items-center gap-1
                      text-sm font-semibold text-blue-600
                      hover:text-blue-800">

                Chỉnh sửa sản phẩm
                <?= $icon('right', 'h-4 w-4') ?>

            </a>

        </article>

        <article class="flex flex-col justify-between rounded-2xl
                        border border-slate-200 bg-white
                        p-5 shadow-sm">

            <div class="flex items-center justify-between">

                <p class="text-sm font-medium text-slate-500">
                    Tồn kho hiện tại
                </p>

                <span class="rounded-xl bg-slate-100
                             p-3 text-slate-600">

                    <?= $icon('package', 'h-6 w-6') ?>

                </span>

            </div>

            <div class="my-5">

                <p class="break-words text-4xl font-bold
                          tabular-nums text-slate-900">

                    <?= $number($stock) ?>

                </p>

                <p class="mt-1 text-sm text-slate-500">
                    máy trong kho
                </p>

            </div>

            <div>

                <span class="inline-flex rounded-full px-3
                             py-1.5 text-xs font-semibold
                             <?= $e($status['class']) ?>">

                    <?= $e($status['label']) ?>

                </span>

                <p class="mt-3 text-xs leading-relaxed
                          text-slate-500">

                    Số lượng tại thời điểm tải trang.
                    Có thể thay đổi khi phát sinh đơn hàng.

                </p>

            </div>

        </article>

    </section>

    <?php if (!$saleActive): ?>

        <div class="flex items-start gap-3 rounded-xl
                    border border-amber-200 bg-amber-50 p-4
                    text-amber-800">

            <span class="shrink-0">
                <?= $icon('warning') ?>
            </span>

            <p class="text-sm leading-relaxed">
                Sản phẩm hoặc biến thể chưa được kích hoạt.
                Admin vẫn có thể thực hiện nghiệp vụ kho,
                nhưng khách hàng chưa thể mua biến thể này.
            </p>

        </div>

    <?php endif; ?>

    <!-- 7. Movement forms -->

    <section id="inventory-movements"
             class="overflow-hidden rounded-2xl border
                    border-slate-200 bg-white shadow-sm">

        <div class="border-b border-slate-100 p-5 sm:p-6">

            <h2 class="text-lg font-semibold text-slate-900">
                Thực hiện giao dịch kho
            </h2>

            <p class="mt-1 text-sm text-slate-500">
                Chọn nghiệp vụ và nhập lý do thay đổi tồn kho.
            </p>

        </div>

        <div class="p-4 sm:p-6">

            <!-- Tab buttons are enabled by JavaScript. -->

            <div id="inventory-tabs"
                 hidden
                 class="mb-6 grid grid-cols-1 gap-2
                        rounded-xl bg-slate-100 p-2
                        sm:grid-cols-3">

                <?php foreach ($forms as $operation => $config): ?>

                    <button type="button"
                            data-inventory-tab="<?= $e($operation) ?>"
                            aria-controls="inventory-form-<?= $e($operation) ?>"
                            aria-pressed="false"
                            class="flex items-center justify-center
                                   gap-2 rounded-lg px-3 py-3
                                   text-sm font-semibold
                                   text-slate-600 transition">

                        <?= $icon($config['icon']) ?>
                        <?= $e($config['title']) ?>

                    </button>

                <?php endforeach; ?>

            </div>

            <?php foreach ($forms as $operation => $config): ?>

                <?php
                $hasContext = $formContext === $operation;

                $quantityValue = $hasContext
                    ? ($old['quantity'] ?? '')
                    : '';

                $reasonValue = $hasContext
                    ? ($old['reason'] ?? '')
                    : '';

                $quantityErrors = $hasContext
                    ? ($errors['quantity'] ?? [])
                    : [];

                $reasonErrors = $hasContext
                    ? ($errors['reason'] ?? [])
                    : [];

                $unavailable = $config['max'] < $config['min'];
                ?>

                <form
                    id="inventory-form-<?= $e($operation) ?>"
                    method="POST"
                    action="<?= $e($detailUrl . '/' . $operation) ?>"
                    data-inventory-form="<?= $e($operation) ?>"
                    data-stock="<?= $stock ?>"
                    data-min="<?= (int) $config['min'] ?>"
                    data-max="<?= (int) $config['max'] ?>"
                    data-unavailable="<?= $unavailable ? '1' : '0' ?>"
                    class="mb-5 space-y-5 rounded-xl border
                           border-slate-200 p-4 last:mb-0 sm:p-5">

                    <?= Csrf::field() ?>

                    <div class="flex items-start gap-3">

                        <span class="shrink-0 rounded-xl p-3
                                     <?= $e($config['color']) ?>">

                            <?= $icon($config['icon'], 'h-6 w-6') ?>

                        </span>

                        <div>
                            <h3 class="font-semibold text-slate-900">
                                <?= $e($config['title']) ?>
                            </h3>

                            <p class="mt-1 text-sm text-slate-500">
                                <?= $e($config['description']) ?>
                            </p>
                        </div>

                    </div>

                    <?php if ($unavailable): ?>

                        <div class="rounded-xl bg-amber-50
                                    p-3 text-sm text-amber-800">

                            <?= $operation === 'export'
                                ? 'Kho không còn hàng để xuất.'
                                : 'Tồn kho đã đạt giới hạn cho phép.' ?>

                        </div>

                    <?php endif; ?>

                    <div class="grid grid-cols-1 gap-5
                                lg:grid-cols-2">

                        <!-- Quantity -->

                        <div>

                            <label
                                for="<?= $e($operation) ?>-quantity"
                                class="mb-2 block text-sm
                                       font-semibold text-slate-700">

                                <?= $e($config['label']) ?>

                                <span class="text-red-500">*</span>

                            </label>

                            <input
                                id="<?= $e($operation) ?>-quantity"
                                type="text"
                                inputmode="numeric"
                                name="<?= $e($config['field']) ?>"
                                value="<?= $e($quantityValue) ?>"
                                placeholder="<?= $e($config['placeholder']) ?>"
                                pattern="0|[1-9][0-9]*"
                                maxlength="10"
                                autocomplete="off"
                                required
                                data-quantity
                                aria-invalid="<?= $quantityErrors !== []
                                    ? 'true' : 'false' ?>"
                                aria-describedby="<?= $e($operation) ?>-quantity-help
                                    <?= $e($operation) ?>-quantity-errors"
                                <?= $unavailable ? 'disabled' : '' ?>
                                class="<?= $e($inputClass) ?>
                                    <?= $quantityErrors !== []
                                        ? 'border-red-500' : '' ?>">

                            <p id="<?= $e($operation) ?>-quantity-help"
                               class="mt-2 text-xs text-slate-500">

                                <?php if (!$unavailable): ?>

                                    Giới hạn:
                                    <?= $number((int) $config['min']) ?>
                                    -
                                    <?= $number((int) $config['max']) ?>
                                    máy.

                                <?php else: ?>

                                    Không thể thực hiện lúc này.

                                <?php endif; ?>

                            </p>

                            <div id="<?= $e($operation) ?>-quantity-errors"
                                 class="space-y-1">

                                <?php foreach ($quantityErrors as $message): ?>

                                    <p class="mt-1 text-xs text-red-600"
                                       role="alert">

                                        <?= $e($message) ?>

                                    </p>

                                <?php endforeach; ?>

                            </div>

                        </div>

                        <!-- Reason -->

                        <div>

                            <label
                                for="<?= $e($operation) ?>-reason"
                                class="mb-2 block text-sm
                                       font-semibold text-slate-700">

                                Lý do giao dịch

                                <span class="text-red-500">*</span>

                            </label>

                            <input
                                id="<?= $e($operation) ?>-reason"
                                type="text"
                                name="reason"
                                value="<?= $e($reasonValue) ?>"
                                placeholder="<?= $e($config['reason_placeholder']) ?>"
                                maxlength="120"
                                autocomplete="off"
                                required
                                data-reason
                                aria-invalid="<?= $reasonErrors !== []
                                    ? 'true' : 'false' ?>"
                                aria-describedby="<?= $e($operation) ?>-reason-help
                                    <?= $e($operation) ?>-reason-errors"
                                <?= $unavailable ? 'disabled' : '' ?>
                                class="<?= $e($inputClass) ?>
                                    <?= $reasonErrors !== []
                                        ? 'border-red-500' : '' ?>">

                            <p id="<?= $e($operation) ?>-reason-help"
                               class="mt-2 text-xs text-slate-500">

                                Tối đa 120 ký tự.
                                Không sử dụng ORDER: hoặc RETURN:.

                            </p>

                            <div id="<?= $e($operation) ?>-reason-errors"
                                 class="space-y-1">

                                <?php foreach ($reasonErrors as $message): ?>

                                    <p class="mt-1 text-xs text-red-600"
                                       role="alert">

                                        <?= $e($message) ?>

                                    </p>

                                <?php endforeach; ?>

                            </div>

                        </div>

                    </div>

                    <!-- Stock preview -->

                    <div data-preview
                         hidden
                         class="rounded-xl border border-slate-200
                                bg-slate-50 p-4">

                        <p class="text-xs font-semibold uppercase
                                  tracking-wide text-slate-500">

                            Dự kiến sau giao dịch

                        </p>

                        <div class="mt-4 grid grid-cols-3
                                    gap-2 text-center">

                            <div>
                                <p class="text-xs text-slate-500">
                                    Trước
                                </p>

                                <p class="mt-1 break-words text-xl
                                          font-bold text-slate-900">

                                    <?= $number($stock) ?>

                                </p>
                            </div>

                            <div class="border-x border-slate-200">

                                <p class="text-xs text-slate-500">
                                    Biến động
                                </p>

                                <p data-delta
                                   class="mt-1 break-words
                                          text-xl font-bold">
                                    —
                                </p>

                            </div>

                            <div>

                                <p class="text-xs text-slate-500">
                                    Sau
                                </p>

                                <p data-after
                                   class="mt-1 break-words text-xl
                                          font-bold text-slate-900">
                                    —
                                </p>

                            </div>

                        </div>

                        <p data-feedback
                           aria-live="polite"
                           class="mt-3 text-center text-xs
                                  text-slate-500"></p>

                    </div>

                    <div class="flex flex-col gap-3 border-t
                                border-slate-100 pt-4 sm:flex-row
                                sm:items-center sm:justify-between">

                        <p class="max-w-sm text-xs leading-relaxed
                                  text-slate-500">

                            Giao dịch sẽ được kiểm tra lại
                            và ghi nhận vào lịch sử kho.

                        </p>

                        <button
                            type="submit"
                            data-submit
                            <?= $unavailable ? 'disabled' : '' ?>
                            class="inline-flex items-center
                                   justify-center gap-2 rounded-xl
                                   px-5 py-3 text-sm font-semibold
                                   text-white transition
                                   disabled:cursor-not-allowed
                                   disabled:opacity-50
                                   <?= $e($config['button_class']) ?>">

                            <?= $icon('check', 'h-4 w-4') ?>

                            <span data-submit-label>
                                <?= $e($config['button']) ?>
                            </span>

                        </button>

                    </div>

                </form>

            <?php endforeach; ?>

            <noscript>
                <p class="mt-3 text-xs text-slate-500">
                    JavaScript đang tắt. Các form vẫn hoạt động,
                    nhưng không có xem trước biến động kho.
                </p>
            </noscript>

        </div>

    </section>

    <!-- 8. Movement summary -->

    <section class="grid grid-cols-2 gap-4 xl:grid-cols-4">

        <?php foreach ($summaryCards as $card): ?>

            <article class="rounded-2xl border border-slate-200
                            bg-white p-4 shadow-sm sm:p-5">

                <p class="text-sm text-slate-500">
                    <?= $e($card['label']) ?>
                </p>

                <p class="mt-3 break-words text-2xl font-bold
                          tabular-nums <?= $e($card['class']) ?>">

                    <?= $e($card['value']) ?>

                </p>

            </article>

        <?php endforeach; ?>

    </section>

    <!-- 9. Transaction history -->

    <section id="inventory-transactions"
             class="scroll-mt-6 overflow-hidden rounded-2xl
                    border border-slate-200 bg-white shadow-sm">

        <div class="flex flex-wrap items-center
                    justify-between gap-3 p-5">

            <div>

                <h2 class="text-lg font-semibold text-slate-900">
                    Lịch sử biến động
                </h2>

                <p class="mt-1 text-sm text-slate-500">
                    <?= $number($totalTransactions) ?> giao dịch
                    của biến thể này.
                </p>

            </div>

            <a href="<?= $e($historyUrl) ?>"
               class="inline-flex items-center gap-1
                      text-sm font-semibold text-blue-600
                      hover:text-blue-800">

                Xem lịch sử
                <?= $icon('right', 'h-4 w-4') ?>

            </a>

        </div>

        <?php if ($transactions === []): ?>

            <div class="flex flex-col items-center border-t
                        border-slate-100 px-6 py-12 text-center">

                <span class="rounded-2xl bg-slate-100
                             p-4 text-slate-400">

                    <?= $icon('history', 'h-9 w-9') ?>

                </span>

                <h3 class="mt-4 font-semibold text-slate-900">
                    Chưa có giao dịch kho
                </h3>

                <p class="mt-2 text-sm text-slate-500">
                    Các biến động tồn kho sẽ xuất hiện tại đây.
                </p>

            </div>

        <?php else: ?>

            <div class="overflow-x-auto border-t border-slate-100"
                 tabindex="0"
                 role="region"
                 aria-label="Lịch sử giao dịch kho">

                <table class="w-full min-w-[650px]
                              text-left text-sm">

                    <thead class="bg-slate-50 text-xs font-semibold
                                  uppercase tracking-wide text-slate-500">

                        <tr>
                            <th scope="col" class="px-5 py-4">Mã GD</th>
                            <th scope="col" class="px-5 py-4">Biến động</th>
                            <th scope="col" class="px-5 py-4">Loại</th>
                            <th scope="col" class="px-5 py-4">Lý do</th>
                            <th scope="col" class="px-5 py-4">Thời gian</th>
                        </tr>

                    </thead>

                    <tbody class="divide-y divide-slate-100">

                        <?php foreach ($transactions as $transaction): ?>

                            <?php
                            $delta = (int) $transaction['delta'];
                            $reason = (string) $transaction['reason'];

                            $type = match (true) {
                                preg_match(
                                    '/\AORDER:[1-9][0-9]*\z/',
                                    $reason
                                ) === 1 => 'Trừ kho đơn hàng',

                                preg_match(
                                    '/\ARETURN:[1-9][0-9]*\z/',
                                    $reason
                                ) === 1 => 'Hoàn kho đơn hàng',

                                $delta > 0 => 'Tăng kho',

                                $delta < 0 => 'Giảm kho',

                                default => 'Không thay đổi',
                            };
                            ?>

                            <tr class="hover:bg-slate-50">

                                <td class="whitespace-nowrap px-5 py-4
                                           font-medium text-slate-500">

                                    #<?= (int) $transaction['id'] ?>

                                </td>

                                <td class="whitespace-nowrap px-5 py-4
                                           font-bold tabular-nums
                                           <?= $delta > 0
                                               ? 'text-emerald-700'
                                               : ($delta < 0
                                                   ? 'text-red-700'
                                                   : 'text-slate-500') ?>">

                                    <?= $signedNumber($delta) ?>

                                </td>

                                <td class="whitespace-nowrap px-5 py-4">

                                    <span class="inline-flex rounded-full
                                                 bg-slate-100 px-2.5 py-1
                                                 text-xs font-medium
                                                 text-slate-700">

                                        <?= $e($type) ?>

                                    </span>

                                </td>

                                <td class="max-w-xs break-words
                                           px-5 py-4 text-slate-700">

                                    <?= $e($reason) ?>

                                </td>

                                <td class="whitespace-nowrap px-5 py-4
                                           text-xs text-slate-500">

                                    <?= $e($transaction['created_at']) ?>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

            <!-- Pagination -->

            <div class="flex flex-wrap items-center justify-between
                        gap-4 border-t border-slate-200 p-5">

                <p class="text-sm text-slate-500">
                    Trang <?= $currentPage ?> / <?= $totalPages ?>
                </p>

                <?php if ($totalPages > 1): ?>

                    <nav aria-label="Phân trang lịch sử kho"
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
                                <span class="px-1 text-slate-400">…</span>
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

    <!-- 10. Inventory policy -->

    <section class="flex items-start gap-3 rounded-xl
                    border border-blue-100 bg-blue-50 p-4">

        <span class="shrink-0 text-blue-600">
            <?= $icon('warning', 'h-6 w-6') ?>
        </span>

        <div>

            <h2 class="text-sm font-semibold text-blue-900">
                Lưu ý nghiệp vụ
            </h2>

            <p class="mt-1 text-sm leading-relaxed text-blue-800">
                Không sử dụng xuất kho thủ công để xử lý đơn hàng.
                Hệ thống đơn hàng tự động trừ kho và hoàn kho
                theo nghiệp vụ tương ứng. Biến động ròng
                không phải số lượng tồn kho hiện tại.
            </p>

        </div>

    </section>

</div>

<!-- 11. Movement preview and form interaction -->

<script>
(() => {
    'use strict';

    const root = document.getElementById('inventory-detail');

    if (!root) {
        return;
    }

    const tabs = Array.from(
        root.querySelectorAll('[data-inventory-tab]')
    );

    const forms = Array.from(
        root.querySelectorAll('[data-inventory-form]')
    );

    const tabContainer = document.getElementById('inventory-tabs');

    const initialForm = <?= json_encode(
        $activeForm,
        JSON_HEX_TAG | JSON_HEX_AMP
        | JSON_HEX_APOS | JSON_HEX_QUOT
        | JSON_THROW_ON_ERROR
    ) ?>;

    const maxStock = <?= $maxStock ?>;
    const maxMovement = <?= $maxMovement ?>;
    const minDelta = -2147483648;

    const formatter = new Intl.NumberFormat('vi-VN');

    let submitting = false;

    // Activate one movement form.

    function activateForm(operation) {
        tabs.forEach(tab => {
            const active =
                tab.dataset.inventoryTab === operation;

            tab.setAttribute(
                'aria-pressed',
                active ? 'true' : 'false'
            );

            tab.classList.toggle('bg-white', active);
            tab.classList.toggle('shadow-sm', active);
            tab.classList.toggle('text-blue-700', active);
            tab.classList.toggle('text-slate-600', !active);
        });

        forms.forEach(form => {
            form.hidden =
                form.dataset.inventoryForm !== operation;
        });
    }

    tabs.forEach(tab => {
        tab.addEventListener('click', () => {
            if (!submitting) {
                activateForm(tab.dataset.inventoryTab);
            }
        });
    });

    // Validate and calculate preview.

    function updatePreview(form) {
        const operation = form.dataset.inventoryForm;
        const stock = Number(form.dataset.stock);
        const min = Number(form.dataset.min);
        const max = Number(form.dataset.max);

        const quantityInput =
            form.querySelector('[data-quantity]');

        const reasonInput =
            form.querySelector('[data-reason]');

        const deltaElement =
            form.querySelector('[data-delta]');

        const afterElement =
            form.querySelector('[data-after]');

        const feedback =
            form.querySelector('[data-feedback]');

        const submitButton =
            form.querySelector('[data-submit]');

        const rawQuantity = quantityInput.value.trim();
        const reason = reasonInput.value.trim();
        const quantity = Number(rawQuantity);

        const unavailable =
            form.dataset.unavailable === '1';

        let message = '';
        let delta = 0;
        let after = stock;

        if (unavailable) {
            message = 'Không thể thực hiện nghiệp vụ này.';
        } else if (rawQuantity === '') {
            message = 'Nhập số lượng để xem trước.';
        } else if (
            !/^(0|[1-9][0-9]*)$/.test(rawQuantity)
            || !Number.isSafeInteger(quantity)
        ) {
            message = 'Số lượng phải là số nguyên hợp lệ.';
        } else if (quantity < min || quantity > max) {
            message = 'Số lượng vượt giới hạn cho phép.';
        } else {
            if (operation === 'import') {
                delta = quantity;
            } else if (operation === 'export') {
                delta = -quantity;
            } else {
                delta = quantity - stock;
            }

            after = stock + delta;

            if (
                after < 0
                || after > maxStock
                || delta < minDelta
                || delta > maxMovement
            ) {
                message = 'Biến động tồn kho không hợp lệ.';
            }
        }

        const quantityValid = message === '';

        const reasonValid =
            reason.length > 0
            && Array.from(reason).length <= 120
            && !/[\x00-\x1F\x7F]/.test(reason)
            && !/^(ORDER|RETURN)\s*:/i.test(reason);

        quantityInput.setCustomValidity(
            quantityValid || rawQuantity === ''
                ? ''
                : message
        );

        reasonInput.setCustomValidity(
            reasonValid || reason === ''
                ? ''
                : 'Lý do không hợp lệ hoặc sử dụng từ khóa dành riêng.'
        );

        deltaElement.classList.remove(
            'text-emerald-700',
            'text-red-700',
            'text-slate-500'
        );

        if (quantityValid) {
            deltaElement.textContent =
                (delta > 0 ? '+' : '')
                + formatter.format(delta);

            deltaElement.classList.add(
                delta > 0
                    ? 'text-emerald-700'
                    : delta < 0
                        ? 'text-red-700'
                        : 'text-slate-500'
            );

            afterElement.textContent = formatter.format(after);

            if (!reasonValid && reason !== '') {
                message = 'Vui lòng kiểm tra lý do giao dịch.';
            } else if (delta === 0) {
                message = 'Không thay đổi tồn kho, không tạo giao dịch.';
            } else {
                message = 'Số lượng dự kiến, sẽ được kiểm tra lại trên server.';
            }
        } else {
            deltaElement.textContent = '—';
            afterElement.textContent = '—';
            deltaElement.classList.add('text-slate-500');
        }

        feedback.textContent = message;

        feedback.classList.toggle(
            'text-red-600',
            (!quantityValid && rawQuantity !== '')
            || (!reasonValid && reason !== '')
        );

        submitButton.disabled =
            submitting
            || unavailable
            || !quantityValid
            || !reasonValid;

        return {
            valid: quantityValid && reasonValid && !unavailable,
            stock,
            delta,
            after,
            reason
        };
    }

    // Initialize forms.

    forms.forEach(form => {
        const preview = form.querySelector('[data-preview]');
        const quantity = form.querySelector('[data-quantity]');
        const reason = form.querySelector('[data-reason]');

        const label = form.querySelector('[data-submit-label]');

        label.dataset.originalText = label.textContent.trim();

        preview.hidden = false;

        quantity.addEventListener('input', () => {
            updatePreview(form);
        });

        reason.addEventListener('input', () => {
            updatePreview(form);
        });

        form.addEventListener('submit', event => {
            if (submitting) {
                event.preventDefault();
                return;
            }

            const result = updatePreview(form);

            if (!result.valid) {
                event.preventDefault();
                form.reportValidity();
                return;
            }

            const confirmation = [
                'Xác nhận giao dịch kho?',
                '',
                'Tồn kho hiện tại: ' + formatter.format(result.stock),
                'Biến động: '
                    + (result.delta > 0 ? '+' : '')
                    + formatter.format(result.delta),
                'Tồn kho dự kiến: ' + formatter.format(result.after),
                'Lý do: ' + result.reason,
                '',
                'Số lượng thực tế sẽ được kiểm tra lại trên server.'
            ].join('\n');

            if (!window.confirm(confirmation)) {
                event.preventDefault();
                return;
            }

            submitting = true;

            forms.forEach(item => {
                item.querySelector('[data-submit]').disabled = true;
            });

            tabs.forEach(tab => {
                tab.disabled = true;
            });

            label.textContent = 'Đang xử lý...';

            // Do not disable input fields here.
            // Disabled inputs are not included in POST data.
        });

        updatePreview(form);
    });

    tabContainer.hidden = false;

    activateForm(initialForm);

    // Restore controls when navigating back.

    window.addEventListener('pageshow', () => {
        submitting = false;

        tabs.forEach(tab => {
            tab.disabled = false;
        });

        forms.forEach(form => {
            const label = form.querySelector('[data-submit-label]');

            label.textContent = label.dataset.originalText;

            updatePreview(form);
        });
    });

})();
</script>
