<?php

declare(strict_types=1);

use App\Core\View;

/**
 * Admin Orders Show
 *
 * @var array $order
 * @var array $items
 * @var array|null $payment
 * @var array $timeline
 * @var string $statusLabel
 * @var bool $canConfirm
 * @var bool $canShip
 * @var bool $canComplete
 * @var bool $canCancel
 * @var string $csrfToken
 */

// ==================================================
// 1. Prepare view data
// ==================================================

$items = $items ?? [];
$payment = $payment ?? null;
$timeline = $timeline ?? [];

$orderId = (int) $order['id'];
$userId = (int) $order['user_id'];

$orderStatus = (string) $order['status'];

$paymentMethod = $payment['method'] ?? null;
$paymentStatus = $payment['status'] ?? null;

$ordersUrl = $ordersUrl ?? '/admin/orders';

$detailUrl = $ordersUrl . '/' . $orderId;

// ==================================================
// 2. Formatting helpers
// ==================================================

$e = static fn (mixed $value): string =>
    View::escape($value);

$money = static fn (int|string $value): string =>
    number_format((int) $value, 0, ',', '.') . ' đ';

$number = static fn (int $value): string =>
    number_format($value, 0, ',', '.');

// ==================================================
// 3. Order status presentation
// ==================================================

$orderLabels = [
    'pending' => 'Chờ xác nhận',
    'confirmed' => 'Đã xác nhận',
    'shipping' => 'Đang giao hàng',
    'completed' => 'Hoàn thành',
    'cancelled' => 'Đã hủy',
];

$orderStyles = [
    'pending' => 'bg-amber-50 text-amber-700 ring-amber-200',
    'confirmed' => 'bg-blue-50 text-blue-700 ring-blue-200',
    'shipping' => 'bg-indigo-50 text-indigo-700 ring-indigo-200',
    'completed' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
    'cancelled' => 'bg-red-50 text-red-700 ring-red-200',
];

$defaultStyle = 'bg-slate-100 text-slate-600 ring-slate-200';

$currentOrderLabel = $statusLabel
    ?? $order['status_label']
    ?? $orderLabels[$orderStatus]
    ?? 'Không xác định';

$currentOrderStyle = $orderStyles[$orderStatus]
    ?? $defaultStyle;

// ==================================================
// 4. Payment presentation
// ==================================================

$paymentMethods = [
    'cod' => 'Thanh toán khi nhận hàng (COD)',
    'vnpay' => 'Thanh toán qua VNPay',
];

$paymentLabels = [
    'pending' => 'Chưa thanh toán',
    'paid' => 'Đã thanh toán',
    'failed' => 'Thanh toán thất bại',
    'cancelled' => 'Đã hủy thanh toán',
];

$paymentStyles = [
    'pending' => 'bg-amber-50 text-amber-700 ring-amber-200',
    'paid' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
    'failed' => 'bg-red-50 text-red-700 ring-red-200',
    'cancelled' => 'bg-slate-100 text-slate-600 ring-slate-200',
];

$currentPaymentLabel = $paymentLabels[$paymentStatus ?? '']
    ?? 'Không xác định';

$currentPaymentStyle = $paymentStyles[$paymentStatus ?? '']
    ?? $defaultStyle;

// ==================================================
// 5. SVG icons
// ==================================================

$icons = [
    'back' => '<path d="m12 19-7-7 7-7M5 12h14"/>',

    'refresh' => '<path d="M20 7v5h-5M4 17v-5h5"/>
        <path d="M6 7a7 7 0 0 1 12-1l2 6M4 12l2 6a7 7 0 0 0 12-1"/>',

    'bag' => '<rect x="4" y="7" width="16" height="14" rx="2"/>
        <path d="M8 7V6a4 4 0 0 1 8 0v1"/>',

    'user' => '<circle cx="12" cy="8" r="4"/>
        <path d="M4 21v-2a8 8 0 0 1 16 0v2"/>',

    'pin' => '<path d="M20 10c0 6-8 11-8 11S4 16 4 10a8 8 0 1 1 16 0Z"/>
        <circle cx="12" cy="10" r="2.5"/>',

    'phone' => '<rect x="6" y="2" width="12" height="20" rx="2"/>
        <path d="M10 18h4"/>',

    'wallet' => '<rect x="3" y="5" width="18" height="14" rx="2"/>
        <path d="M16 10h5v5h-5a2.5 2.5 0 0 1 0-5Z"/>',

    'clock' => '<circle cx="12" cy="12" r="9"/>
        <path d="M12 7v5l3 2"/>',

    'check' => '<circle cx="12" cy="12" r="9"/>
        <path d="m8 12 3 3 5-6"/>',

    'truck' => '<path d="M3 5h12v12H3zM15 9h4l3 4v4h-7"/>
        <circle cx="7" cy="18" r="2"/>
        <circle cx="18" cy="18" r="2"/>',

    'cancel' => '<circle cx="12" cy="12" r="9"/>
        <path d="m9 9 6 6m0-6-6 6"/>',

    'shield' => '<path d="m12 3 8 3v6c0 5-8 9-8 9s-8-4-8-9V6l8-3Z"/>
        <path d="m9 12 2 2 4-4"/>',

    'info' => '<circle cx="12" cy="12" r="9"/>
        <path d="M12 11v5m0-8h.01"/>',

    'alert' => '<path d="M10.3 4.5 2.7 18a2 2 0 0 0 1.7 3h15.2a2 2 0 0 0 1.7-3L13.7 4.5a2 2 0 0 0-3.4 0Z"/>
        <path d="M12 9v4m0 4h.01"/>',

    'history' => '<path d="M3 12a9 9 0 1 0 3-6.7L3 8M3 3v5h5"/>
        <path d="M12 7v5l3 2"/>',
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

$statusIcons = [
    'pending' => 'clock',
    'confirmed' => 'check',
    'shipping' => 'truck',
    'completed' => 'check',
    'cancelled' => 'cancel',
];

// ==================================================
// 6. Allowed actions
// ==================================================

// Only use permission flags supplied by the Controller.
// Missing flags default to false.

$actionDefinitions = [
    'confirm' => [
        'allowed' => ($canConfirm ?? false) === true,
        'label' => 'Xác nhận đơn hàng',
        'description' => 'Xác nhận đơn hàng đã được kiểm tra.',
        'confirmation' => 'Bạn có chắc chắn muốn xác nhận đơn hàng này?',
        'icon' => 'check',
        'class' => 'bg-blue-600 text-white hover:bg-blue-700',
    ],

    'ship' => [
        'allowed' => ($canShip ?? false) === true,
        'label' => 'Chuyển sang giao hàng',
        'description' => 'Đơn hàng đã được chuẩn bị và bàn giao vận chuyển.',
        'confirmation' => 'Bạn xác nhận đơn hàng đã được bàn giao vận chuyển?',
        'icon' => 'truck',
        'class' => 'bg-indigo-600 text-white hover:bg-indigo-700',
    ],

    'complete' => [
        'allowed' => ($canComplete ?? false) === true,
        'label' => 'Hoàn thành đơn hàng',
        'description' => $paymentMethod === 'cod'
            ? 'Chỉ hoàn thành sau khi đã giao hàng và xác nhận thu đủ tiền COD.'
            : 'Xác nhận khách hàng đã nhận được sản phẩm.',
        'confirmation' => $paymentMethod === 'cod'
            ? 'Bạn xác nhận đã giao hàng và thu đủ tiền COD? Hệ thống sẽ ghi nhận hoàn thành đơn hàng.'
            : 'Bạn xác nhận khách hàng đã nhận hàng và muốn hoàn thành đơn?',
        'icon' => 'check',
        'class' => 'bg-emerald-600 text-white hover:bg-emerald-700',
    ],

    'cancel' => [
        'allowed' => ($canCancel ?? false) === true,
        'label' => 'Hủy đơn hàng',
        'description' => 'Hủy đơn hợp lệ và hoàn lại số lượng sản phẩm vào kho. Không thực hiện hoàn tiền.',
        'confirmation' => 'Bạn có chắc chắn muốn hủy đơn hàng? Đơn sẽ bị hủy và tồn kho được hoàn lại. Thao tác này không thể đảo ngược.',
        'icon' => 'cancel',
        'class' => 'border border-red-200 bg-red-50 text-red-700 hover:bg-red-100',
    ],
];

$availableActions = array_filter(
    $actionDefinitions,
    static fn (array $action): bool =>
        $action['allowed']
);

// Do not accept action URLs from user input.

$actionUrls = [
    'confirm' => $detailUrl . '/confirm',
    'ship' => $detailUrl . '/ship',
    'complete' => $detailUrl . '/complete',
    'cancel' => $detailUrl . '/cancel',
];

?>

<div id="admin-order-detail" class="space-y-6">

    <!-- ==========================================
         7. Page heading
         ========================================== -->

    <section class="space-y-4">

        <a href="<?= $e($ordersUrl) ?>"
           class="inline-flex items-center gap-2
                  text-sm font-medium text-blue-600
                  hover:text-blue-800">

            <?= $icon('back', 'h-4 w-4') ?>

            Quay lại danh sách đơn hàng

        </a>

        <div class="flex flex-col gap-4 sm:flex-row
                    sm:items-center sm:justify-between">

            <div>

                <div class="flex flex-wrap items-center gap-3">

                    <h1 class="text-2xl font-bold tracking-tight
                               text-slate-900 sm:text-3xl">

                        Đơn hàng #<?= $orderId ?>

                    </h1>

                    <span class="inline-flex items-center gap-1.5
                                 rounded-full px-3 py-1.5
                                 text-xs font-semibold
                                 ring-1 ring-inset
                                 <?= $e($currentOrderStyle) ?>">

                        <?= $icon(
                            $statusIcons[$orderStatus] ?? 'info',
                            'h-4 w-4'
                        ) ?>

                        <?= $e($currentOrderLabel) ?>

                    </span>

                </div>

                <p class="mt-2 text-sm text-slate-500">

                    Ngày đặt:
                    <?= $e($order['created_at']) ?>

                </p>

            </div>

            <a href="<?= $e($detailUrl) ?>"
               class="inline-flex items-center justify-center
                      gap-2 rounded-xl border border-slate-200
                      bg-white px-4 py-2.5 text-sm font-semibold
                      text-slate-700 hover:bg-slate-50">

                <?= $icon('refresh', 'h-4 w-4') ?>

                Làm mới dữ liệu

            </a>

        </div>

    </section>

    <!-- ==========================================
         8. Order overview
         ========================================== -->

    <section class="grid grid-cols-1 gap-4 sm:grid-cols-3">

        <article class="rounded-2xl border border-slate-200
                        bg-white p-5 shadow-sm">

            <span class="inline-flex rounded-xl
                         bg-blue-50 p-2.5 text-blue-600">

                <?= $icon('wallet') ?>

            </span>

            <p class="mt-3 text-sm text-slate-500">
                Tổng giá trị đơn hàng
            </p>

            <p class="mt-1 break-words text-2xl font-bold
                      tabular-nums text-blue-700">

                <?= $e($money($order['total'])) ?>

            </p>

        </article>

        <article class="rounded-2xl border border-slate-200
                        bg-white p-5 shadow-sm">

            <span class="inline-flex rounded-xl
                         bg-slate-100 p-2.5 text-slate-600">

                <?= $icon('bag') ?>

            </span>

            <p class="mt-3 text-sm text-slate-500">
                Số dòng sản phẩm
            </p>

            <p class="mt-1 text-2xl font-bold
                      tabular-nums text-slate-900">

                <?= $number(count($items)) ?>

            </p>

        </article>

        <article class="rounded-2xl border border-slate-200
                        bg-white p-5 shadow-sm">

            <span class="inline-flex rounded-xl
                         bg-emerald-50 p-2.5 text-emerald-600">

                <?= $icon('wallet') ?>

            </span>

            <p class="mt-3 text-sm text-slate-500">
                Trạng thái thanh toán
            </p>

            <span class="mt-2 inline-flex rounded-full
                         px-3 py-1.5 text-sm font-semibold
                         ring-1 ring-inset
                         <?= $e($currentPaymentStyle) ?>">

                <?= $e(
                    $payment === null
                        ? 'Thiếu bản ghi thanh toán'
                        : $currentPaymentLabel
                ) ?>

            </span>

        </article>

    </section>

    <!-- ==========================================
         9. Main content
         ========================================== -->

    <div class="grid grid-cols-1 gap-6
                xl:grid-cols-3 xl:items-start">

        <!-- Left column -->

        <div class="min-w-0 space-y-6 xl:col-span-2">

            <!-- Customer information -->

            <section id="customer-information"
                     class="rounded-2xl border border-slate-200
                            bg-white p-5 shadow-sm">

                <div class="flex items-center gap-3">

                    <span class="rounded-xl bg-blue-50
                                 p-2.5 text-blue-600">

                        <?= $icon('user') ?>

                    </span>

                    <h2 class="text-lg font-semibold text-slate-900">
                        Thông tin khách hàng
                    </h2>

                </div>

                <dl class="mt-5 grid grid-cols-1 gap-5
                           sm:grid-cols-2">

                    <div>

                        <dt class="text-sm text-slate-500">
                            Họ và tên
                        </dt>

                        <dd class="mt-1 break-words font-semibold
                                   text-slate-900">

                            <?= $e($order['user_name'] ?? 'Không xác định') ?>

                        </dd>

                    </div>

                    <div>

                        <dt class="text-sm text-slate-500">
                            ID khách hàng
                        </dt>

                        <dd class="mt-1">

                            <a href="<?= $e(
                                $ordersUrl . '?user_id=' . $userId
                            ) ?>"
                               class="font-semibold text-blue-600
                                      hover:underline">

                                #<?= $userId ?>

                            </a>

                        </dd>

                    </div>

                    <div>

                        <dt class="text-sm text-slate-500">
                            Email
                        </dt>

                        <dd class="mt-1 break-all text-sm
                                   text-slate-900">

                            <?= $e($order['user_email'] ?? 'Không có') ?>

                        </dd>

                    </div>

                    <div>

                        <dt class="text-sm text-slate-500">
                            Ngày đặt hàng
                        </dt>

                        <dd class="mt-1 text-sm text-slate-900">

                            <?= $e($order['created_at']) ?>

                        </dd>

                    </div>

                </dl>

            </section>

            <!-- Shipping address snapshot -->

            <section id="shipping-information"
                     class="rounded-2xl border border-slate-200
                            bg-white p-5 shadow-sm">

                <div class="flex items-center gap-3">

                    <span class="rounded-xl bg-indigo-50
                                 p-2.5 text-indigo-600">

                        <?= $icon('pin') ?>

                    </span>

                    <h2 class="text-lg font-semibold text-slate-900">
                        Thông tin giao hàng
                    </h2>

                </div>

                <div class="mt-5 rounded-xl border
                            border-slate-200 bg-slate-50 p-4">

                    <p class="text-xs font-medium text-slate-500">
                        Người nhận · Số điện thoại · Địa chỉ
                    </p>

                    <p class="mt-2 whitespace-pre-wrap break-words
                              text-sm leading-7 text-slate-900"><?= $e(
                        $order['shipping_address']
                        ?? 'Không có thông tin giao hàng'
                    ) ?></p>

                </div>

                <p class="mt-3 flex items-start gap-2
                          text-xs leading-relaxed text-slate-500">

                    <?= $icon('info', 'h-4 w-4 shrink-0') ?>

                    Đây là thông tin giao hàng được lưu tại thời điểm
                    khách hàng đặt đơn, không phải địa chỉ hiện tại
                    trong tài khoản.

                </p>

            </section>

            <!-- Ordered products -->

            <section id="order-items"
                     class="overflow-hidden rounded-2xl border
                            border-slate-200 bg-white shadow-sm">

                <div class="flex items-center gap-3 p-5">

                    <span class="rounded-xl bg-blue-50
                                 p-2.5 text-blue-600">

                        <?= $icon('bag') ?>

                    </span>

                    <div>

                        <h2 class="text-lg font-semibold text-slate-900">
                            Sản phẩm đã đặt
                        </h2>

                        <p class="mt-1 text-xs text-slate-500">

                            <?= $number(count($items)) ?> dòng sản phẩm

                        </p>

                    </div>

                </div>

                <?php if ($items === []): ?>

                    <div class="border-t border-slate-100
                                p-8 text-center">

                        <p class="font-medium text-red-700">
                            Không tìm thấy chi tiết sản phẩm.
                        </p>

                        <p class="mt-2 text-sm text-slate-500">
                            Cần kiểm tra tính toàn vẹn dữ liệu đơn hàng.
                        </p>

                    </div>

                <?php else: ?>

                    <!-- Desktop table -->

                    <div class="hidden overflow-x-auto
                                border-t border-slate-100 md:block"
                         role="region"
                         tabindex="0"
                         aria-label="Chi tiết sản phẩm đã đặt">

                        <table class="w-full min-w-[600px]
                                      text-left text-sm">

                            <thead class="bg-slate-50
                                          text-xs font-semibold
                                          uppercase text-slate-500">

                                <tr>

                                    <th scope="col" class="px-5 py-4">
                                        Sản phẩm
                                    </th>

                                    <th scope="col" class="px-4 py-4 text-right">
                                        Đơn giá
                                    </th>

                                    <th scope="col" class="px-4 py-4 text-center">
                                        SL
                                    </th>

                                    <th scope="col" class="px-5 py-4 text-right">
                                        Thành tiền
                                    </th>

                                </tr>

                            </thead>

                            <tbody class="divide-y divide-slate-100">

                                <?php foreach ($items as $item): ?>

                                    <tr class="hover:bg-slate-50">

                                        <td class="px-5 py-4">

                                            <div class="flex items-start gap-3">

                                                <span class="shrink-0 rounded-xl
                                                             bg-slate-100 p-3
                                                             text-slate-400">

                                                    <?= $icon('phone', 'h-7 w-7') ?>

                                                </span>

                                                <div class="min-w-0">

                                                    <p class="break-words
                                                              font-semibold
                                                              text-slate-900">

                                                        <?= $e($item['name_snapshot']) ?>

                                                    </p>

                                                    <p class="mt-1 text-xs
                                                              text-slate-500">

                                                        Biến thể #<?= (int) $item['variant_id'] ?>

                                                    </p>

                                                    <p class="mt-1 break-all
                                                              text-xs text-slate-500">

                                                        SKU hiện tại:
                                                        <?= $e($item['current_sku'] ?? '—') ?>

                                                    </p>

                                                </div>

                                            </div>

                                        </td>

                                        <td class="whitespace-nowrap
                                                   px-4 py-4 text-right
                                                   tabular-nums text-slate-700">

                                            <?= $e($money($item['price'])) ?>

                                        </td>

                                        <td class="px-4 py-4 text-center
                                                   tabular-nums text-slate-700">

                                            <?= $number((int) $item['quantity']) ?>

                                        </td>

                                        <td class="whitespace-nowrap
                                                   px-5 py-4 text-right
                                                   font-bold tabular-nums
                                                   text-slate-900">

                                            <?= $e($money($item['line_total'])) ?>

                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            </tbody>

                        </table>

                    </div>

                    <!-- Mobile product cards -->

                    <div class="divide-y divide-slate-100
                                border-t border-slate-100 md:hidden">

                        <?php foreach ($items as $item): ?>

                            <article class="space-y-4 p-4">

                                <div class="flex items-start gap-3">

                                    <span class="shrink-0 rounded-xl
                                                 bg-slate-100 p-3
                                                 text-slate-400">

                                        <?= $icon('phone', 'h-8 w-8') ?>

                                    </span>

                                    <div class="min-w-0 flex-1">

                                        <p class="break-words text-sm
                                                  font-semibold text-slate-900">

                                            <?= $e($item['name_snapshot']) ?>

                                        </p>

                                        <p class="mt-1 text-xs text-slate-500">

                                            Biến thể #<?= (int) $item['variant_id'] ?>

                                        </p>

                                        <p class="mt-1 break-all
                                                  text-xs text-slate-500">

                                            SKU hiện tại:
                                            <?= $e($item['current_sku'] ?? '—') ?>

                                        </p>

                                    </div>

                                </div>

                                <div class="grid grid-cols-2 gap-3
                                            rounded-xl bg-slate-50 p-3">

                                    <div>

                                        <p class="text-xs text-slate-500">
                                            Đơn giá
                                        </p>

                                        <p class="mt-1 text-sm font-medium">

                                            <?= $e($money($item['price'])) ?>

                                        </p>

                                    </div>

                                    <div class="text-right">

                                        <p class="text-xs text-slate-500">
                                            Số lượng
                                        </p>

                                        <p class="mt-1 text-sm font-medium">

                                            <?= $number((int) $item['quantity']) ?>

                                        </p>

                                    </div>

                                    <div class="col-span-2 flex flex-wrap
                                                items-center justify-between
                                                gap-2 border-t
                                                border-slate-200 pt-3">

                                        <span class="text-xs text-slate-500">
                                            Thành tiền
                                        </span>

                                        <strong class="text-sm text-slate-900">

                                            <?= $e($money($item['line_total'])) ?>

                                        </strong>

                                    </div>

                                </div>

                            </article>

                        <?php endforeach; ?>

                    </div>

                <?php endif; ?>

                <!-- Historical data notice -->

                <div class="border-t border-slate-100
                            bg-slate-50 px-5 py-3">

                    <p class="flex items-start gap-2 text-xs
                              leading-relaxed text-slate-500">

                        <?= $icon('info', 'h-4 w-4 shrink-0') ?>

                        Tên, màu sắc, dung lượng và đơn giá được lấy
                        từ dữ liệu lúc đặt hàng. SKU được ghi rõ
                        là thông tin hiện tại.

                    </p>

                </div>

                <!-- Order totals -->

                <div class="border-t border-slate-200 p-5">

                    <dl class="ml-auto max-w-sm space-y-4">

                        <div class="flex flex-wrap items-center
                                    justify-between gap-2">

                            <dt class="text-sm text-slate-500">
                                Tạm tính
                            </dt>

                            <dd class="font-semibold tabular-nums
                                       text-slate-900">

                                <?= $e($money($order['subtotal'])) ?>

                            </dd>

                        </div>

                        <div class="flex flex-wrap items-center
                                    justify-between gap-2">

                            <dt class="text-sm text-slate-500">
                                Giảm giá
                            </dt>

                            <dd class="font-semibold tabular-nums
                                       text-emerald-700">

                                -<?= $e($money($order['discount'])) ?>

                            </dd>

                        </div>

                        <?php if (!empty($order['coupon_id'])): ?>

                            <div class="flex flex-wrap items-center
                                        justify-between gap-2">

                                <dt class="text-sm text-slate-500">
                                    Coupon
                                </dt>

                                <dd class="break-all rounded-lg
                                           bg-emerald-50 px-3 py-1
                                           text-xs font-semibold
                                           text-emerald-700">

                                    <?= $e(
                                        $order['coupon_code']
                                        ?? ('#' . $order['coupon_id'])
                                    ) ?>

                                </dd>

                            </div>

                        <?php endif; ?>

                        <div class="flex flex-wrap items-center
                                    justify-between gap-3
                                    border-t border-slate-200 pt-4">

                            <dt class="font-semibold text-slate-900">
                                Tổng thanh toán
                            </dt>

                            <dd class="break-words text-2xl font-bold
                                       tabular-nums text-blue-700">

                                <?= $e($money($order['total'])) ?>

                            </dd>

                        </div>

                    </dl>

                </div>

            </section>

            <!-- Order status history -->

            <section id="order-timeline"
                     class="rounded-2xl border border-slate-200
                            bg-white p-5 shadow-sm">

                <div class="flex items-center gap-3">

                    <span class="rounded-xl bg-indigo-50
                                 p-2.5 text-indigo-600">

                        <?= $icon('history') ?>

                    </span>

                    <h2 class="text-lg font-semibold text-slate-900">
                        Lịch sử trạng thái
                    </h2>

                </div>

                <?php if ($timeline === []): ?>

                    <p class="mt-5 rounded-xl bg-slate-50 p-4
                              text-sm text-slate-500">

                        Chưa có lịch sử trạng thái.

                    </p>

                <?php else: ?>

                    <ol class="mt-6">

                        <?php foreach ($timeline as $event): ?>

                            <?php
                            $eventStatus = (string) $event['status'];

                            $eventLabel = $event['status_label']
                                ?? $orderLabels[$eventStatus]
                                ?? 'Không xác định';

                            $eventStyle = $orderStyles[$eventStatus]
                                ?? $defaultStyle;

                            $isLatest = ($event['is_latest'] ?? false) === true;

                            $isCurrent = ($event['is_current'] ?? false) === true;
                            ?>

                            <li class="relative flex gap-4
                                       <?= $isLatest ? '' : 'pb-7' ?>">

                                <?php if (!$isLatest): ?>

                                    <span aria-hidden="true"
                                          class="absolute bottom-0 left-5
                                                 top-10 w-px bg-slate-200">
                                    </span>

                                <?php endif; ?>

                                <span class="relative z-10 inline-flex
                                             h-10 w-10 shrink-0 items-center
                                             justify-center rounded-full
                                             ring-1 ring-inset
                                             <?= $e($eventStyle) ?>">

                                    <?= $icon(
                                        $statusIcons[$eventStatus] ?? 'info'
                                    ) ?>

                                </span>

                                <div class="min-w-0 flex-1 pt-1">

                                    <div class="flex flex-wrap
                                                items-center gap-2">

                                        <h3 class="font-semibold
                                                   text-slate-900">

                                            <?= $e($eventLabel) ?>

                                        </h3>

                                        <?php if ($isCurrent): ?>

                                            <span class="rounded-full
                                                         bg-blue-50 px-2.5 py-1
                                                         text-xs font-medium
                                                         text-blue-700">

                                                Hiện tại

                                            </span>

                                        <?php endif; ?>

                                    </div>

                                    <?php if (!empty($event['previous_status'])): ?>

                                        <p class="mt-1 text-xs text-slate-500">

                                            Từ
                                            <?= $e(
                                                $orderLabels[$event['previous_status']]
                                                ?? 'Không xác định'
                                            ) ?>

                                            →

                                            <?= $e($eventLabel) ?>

                                        </p>

                                    <?php else: ?>

                                        <p class="mt-1 text-xs text-slate-500">
                                            Trạng thái đầu tiên được ghi nhận.
                                        </p>

                                    <?php endif; ?>

                                    <p class="mt-2 text-xs text-slate-500">

                                        <?= $e($event['created_at']) ?>

                                    </p>

                                </div>

                            </li>

                        <?php endforeach; ?>

                    </ol>

                <?php endif; ?>

            </section>

        </div>

        <!-- ======================================
             10. Right column
             ====================================== -->

        <aside class="min-w-0 space-y-6">

            <!-- Payment information -->

            <section id="payment-information"
                     class="rounded-2xl border border-slate-200
                            bg-white p-5 shadow-sm">

                <div class="flex items-center gap-3">

                    <span class="rounded-xl bg-emerald-50
                                 p-2.5 text-emerald-600">

                        <?= $icon('wallet') ?>

                    </span>

                    <h2 class="text-lg font-semibold text-slate-900">
                        Thanh toán
                    </h2>

                </div>

                <?php if ($payment === null): ?>

                    <div class="mt-5 rounded-xl border
                                border-red-200 bg-red-50 p-4">

                        <p class="font-semibold text-red-700">
                            Thiếu bản ghi thanh toán
                        </p>

                        <p class="mt-2 text-sm text-red-600">
                            Cần kiểm tra dữ liệu trước khi xử lý đơn.
                        </p>

                    </div>

                <?php else: ?>

                    <dl class="mt-5 space-y-4">

                        <div>

                            <dt class="text-xs text-slate-500">
                                Mã thanh toán
                            </dt>

                            <dd class="mt-1 font-semibold text-slate-900">

                                #<?= (int) $payment['id'] ?>

                            </dd>

                        </div>

                        <div>

                            <dt class="text-xs text-slate-500">
                                Phương thức
                            </dt>

                            <dd class="mt-1 text-sm font-semibold
                                       text-slate-900">

                                <?= $e(
                                    $paymentMethods[$paymentMethod ?? '']
                                    ?? 'Không xác định'
                                ) ?>

                            </dd>

                        </div>

                        <div>

                            <dt class="text-xs text-slate-500">
                                Trạng thái
                            </dt>

                            <dd class="mt-2">

                                <span class="inline-flex rounded-full
                                             px-3 py-1.5 text-xs
                                             font-semibold ring-1 ring-inset
                                             <?= $e($currentPaymentStyle) ?>">

                                    <?= $e($currentPaymentLabel) ?>

                                </span>

                            </dd>

                        </div>

                        <div>

                            <dt class="text-xs text-slate-500">
                                Số tiền phải thanh toán
                            </dt>

                            <dd class="mt-1 break-words text-xl
                                       font-bold tabular-nums
                                       text-slate-900">

                                <?= $e($money($payment['amount'])) ?>

                            </dd>

                        </div>

                        <div>

                            <dt class="text-xs text-slate-500">
                                Mã giao dịch nhà cung cấp
                            </dt>

                            <dd class="mt-1 break-all text-sm
                                       font-medium text-slate-700">

                                <?= $e(
                                    $payment['provider_ref']
                                    ?? 'Chưa có'
                                ) ?>

                            </dd>

                        </div>

                        <div>

                            <dt class="text-xs text-slate-500">
                                Thời điểm tạo bản ghi
                            </dt>

                            <dd class="mt-1 text-sm text-slate-700">

                                <?= $e($payment['created_at']) ?>

                            </dd>

                        </div>

                    </dl>

                    <?php if ($paymentMethod === 'vnpay'): ?>

                        <div class="mt-5 rounded-xl border
                                    border-blue-100 bg-blue-50 p-4">

                            <p class="text-xs leading-relaxed text-blue-800">

                                Trạng thái VNPay được cập nhật bởi
                                Backend sau khi xác minh giao dịch.
                                Admin không được tự đánh dấu đã thanh toán.

                            </p>

                        </div>

                    <?php elseif ($paymentMethod === 'cod'): ?>

                        <div class="mt-5 rounded-xl border
                                    border-amber-100 bg-amber-50 p-4">

                            <p class="text-xs leading-relaxed text-amber-800">

                                Chỉ hoàn thành đơn COD khi khách hàng
                                đã nhận hàng và việc thu tiền được xác nhận.

                            </p>

                        </div>

                    <?php endif; ?>

                <?php endif; ?>

            </section>

            <!-- Allowed order actions -->

            <section id="order-actions"
                     class="rounded-2xl border border-slate-200
                            bg-white p-5 shadow-sm">

                <div class="flex items-center gap-3">

                    <span class="rounded-xl bg-blue-50
                                 p-2.5 text-blue-600">

                        <?= $icon('shield') ?>

                    </span>

                    <h2 class="text-lg font-semibold text-slate-900">
                        Xử lý đơn hàng
                    </h2>

                </div>

                <p class="mt-3 text-sm leading-relaxed text-slate-500">

                    Chỉ hiển thị những thao tác được Backend cho phép.

                </p>

                <?php if (
                    $availableActions === []
                    || $payment === null
                    || $items === []
                    || empty($csrfToken)
                ): ?>

                    <div class="mt-5 rounded-xl bg-slate-50 p-4">

                        <div class="flex items-start gap-2">

                            <span class="shrink-0 text-slate-500">

                                <?= $icon('info') ?>

                            </span>

                            <div>

                                <p class="text-sm font-semibold
                                          text-slate-700">

                                    Không có thao tác khả dụng

                                </p>

                                <p class="mt-2 text-xs leading-relaxed
                                          text-slate-500">

                                    <?php if (
                                        $payment === null
                                        || $items === []
                                        || empty($csrfToken)
                                    ): ?>

                                        Dữ liệu cần thiết chưa đầy đủ.
                                        Hãy tải lại trang hoặc kiểm tra hệ thống.

                                    <?php elseif ($orderStatus === 'completed'): ?>

                                        Đơn hàng đã hoàn thành.

                                    <?php elseif ($orderStatus === 'cancelled'): ?>

                                        Đơn hàng đã bị hủy.

                                    <?php elseif (
                                        $paymentMethod === 'vnpay'
                                        && $paymentStatus === 'pending'
                                    ): ?>

                                        Đơn hàng đang chờ kết quả
                                        thanh toán VNPay.

                                    <?php else: ?>

                                        Trạng thái hiện tại không cho phép
                                        thực hiện thêm thao tác.

                                    <?php endif; ?>

                                </p>

                            </div>

                        </div>

                    </div>

                <?php else: ?>

                    <div class="mt-5 space-y-5">

                        <?php foreach ($availableActions as $key => $action): ?>

                            <form method="POST"
                                  action="<?= $e($actionUrls[$key]) ?>"
                                  data-order-action
                                  data-confirm="<?= $e($action['confirmation']) ?>">

                                <input type="hidden"
                                       name="_token"
                                       value="<?= $e($csrfToken) ?>">

                                <p class="mb-3 text-xs leading-relaxed
                                          text-slate-500">

                                    <?= $e($action['description']) ?>

                                </p>

                                <button type="submit"
                                        class="inline-flex w-full
                                               items-center justify-center
                                               gap-2 rounded-xl px-4 py-3
                                               text-sm font-semibold
                                               transition disabled:cursor-not-allowed
                                               disabled:opacity-50
                                               <?= $e($action['class']) ?>">

                                    <?= $icon($action['icon']) ?>

                                    <span data-button-label>

                                        <?= $e($action['label']) ?>

                                    </span>

                                </button>

                            </form>

                        <?php endforeach; ?>

                    </div>

                    <noscript>

                        <p class="mt-4 rounded-xl bg-amber-50 p-3
                                  text-xs text-amber-800">

                            JavaScript đang tắt. Hãy kiểm tra kỹ
                            trước khi gửi thao tác.

                        </p>

                    </noscript>

                <?php endif; ?>

            </section>

            <!-- Business policy -->

            <section class="rounded-2xl border border-amber-200
                            bg-amber-50 p-5">

                <div class="flex items-center gap-2
                            text-amber-800">

                    <?= $icon('alert') ?>

                    <h2 class="text-sm font-semibold">
                        Lưu ý nghiệp vụ
                    </h2>

                </div>

                <ul class="mt-3 list-disc space-y-2 pl-5
                           text-xs leading-relaxed text-amber-800">

                    <li>
                        Không thay đổi trạng thái tùy ý.
                    </li>

                    <li>
                        VNPay phải thanh toán thành công
                        trước khi xác nhận đơn.
                    </li>

                    <li>
                        Đơn COD chỉ hoàn thành khi đã giao hàng
                        và xác nhận thu tiền.
                    </li>

                    <li>
                        Đơn đã thanh toán không được hủy
                        bằng chức năng hiện tại.
                    </li>

                    <li>
                        Hủy đơn hợp lệ sẽ hoàn lại tồn kho
                        thông qua Service.
                    </li>

                    <li>
                        Hệ thống chưa hỗ trợ hoàn tiền VNPay.
                    </li>

                </ul>

            </section>

        </aside>

    </div>

</div>

<!-- ==============================================
     11. Action confirmation and duplicate protection
     ============================================== -->

<script>
(() => {
    'use strict';

    const forms = document.querySelectorAll(
        '#admin-order-detail [data-order-action]'
    );

    let submitting = false;

    const resetForms = () => {
        submitting = false;

        forms.forEach((form) => {
            const button = form.querySelector(
                'button[type="submit"]'
            );

            const label = form.querySelector(
                '[data-button-label]'
            );

            if (button) {
                button.disabled = false;
                button.removeAttribute('aria-busy');
            }

            if (label && label.dataset.originalText) {
                label.textContent = label.dataset.originalText;
            }
        });
    };

    forms.forEach((form) => {
        const label = form.querySelector(
            '[data-button-label]'
        );

        if (label) {
            label.dataset.originalText =
                label.textContent.trim();
        }

        form.addEventListener('submit', (event) => {
            if (submitting) {
                event.preventDefault();
                return;
            }

            const message = form.dataset.confirm
                || 'Bạn có chắc chắn muốn thực hiện thao tác này?';

            if (!window.confirm(message)) {
                event.preventDefault();
                return;
            }

            submitting = true;

            forms.forEach((otherForm) => {
                const button = otherForm.querySelector(
                    'button[type="submit"]'
                );

                if (button) {
                    button.disabled = true;
                }
            });

            const button = form.querySelector(
                'button[type="submit"]'
            );

            if (button) {
                button.setAttribute('aria-busy', 'true');
            }

            if (label) {
                label.textContent = 'Đang xử lý...';
            }
        });
    });

    window.addEventListener('pageshow', resetForms);
})();
</script>
