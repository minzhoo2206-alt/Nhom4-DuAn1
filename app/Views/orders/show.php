<?php

declare(strict_types=1);

use App\Core\View;
use App\Core\Csrf;

/*
|--------------------------------------------------------------------------
| 01. View Data
|--------------------------------------------------------------------------
*/

/** @var array $order */
/** @var array $items */
/** @var array|null $payment */
/** @var array $timeline */
/** @var string $statusLabel */
/** @var bool $canCancel */

$order = $order ?? [];
$items = $items ?? [];
$payment = $payment ?? null;
$timeline = $timeline ?? [];
$canCancel = $canCancel ?? false;

$orderId = (int) ($order['id'] ?? 0);
$orderStatus = (string) ($order['status'] ?? '');

$subtotal = (int) ($order['subtotal'] ?? 0);
$discount = (int) ($order['discount'] ?? 0);
$total = (int) ($order['total'] ?? 0);

$paymentMethod = $payment['method'] ?? '';
$paymentStatus = $payment['status'] ?? '';

/*
|--------------------------------------------------------------------------
| 02. View Helpers
|--------------------------------------------------------------------------
*/

$e = static fn (mixed $value): string =>
    View::escape($value);

$money = static fn (int $amount): string =>
    number_format($amount, 0, ',', '.') . ' ₫';

$statusLabels = [
    'pending' => 'Chờ xác nhận',
    'confirmed' => 'Đã xác nhận',
    'shipping' => 'Đang giao hàng',
    'completed' => 'Hoàn thành',
    'cancelled' => 'Đã hủy',
];

$statusClasses = [
    'pending' => 'bg-amber-100 text-amber-700',
    'confirmed' => 'bg-blue-100 text-blue-700',
    'shipping' => 'bg-indigo-100 text-indigo-700',
    'completed' => 'bg-emerald-100 text-emerald-700',
    'cancelled' => 'bg-red-100 text-red-700',
];

$statusLabel = $statusLabel
    ?? $statusLabels[$orderStatus]
    ?? 'Chưa xác định';

$statusClass = $statusClasses[$orderStatus]
    ?? 'bg-slate-100 text-slate-700';

$methodLabel = match ($paymentMethod) {
    'cod' => 'Thanh toán khi nhận hàng (COD)',
    'vnpay' => 'Thanh toán qua VNPay',
    default => 'Chưa xác định',
};

$paymentLabel = match ($paymentStatus) {
    'pending' => 'Chưa xác nhận thanh toán',
    'paid' => 'Đã thanh toán',
    'failed' => 'Thanh toán thất bại',
    'cancelled' => 'Đã hủy thanh toán',
    default => 'Chưa xác định',
};

$paymentClass = match ($paymentStatus) {
    'paid' => 'text-emerald-600',
    'pending' => 'text-amber-600',
    'failed', 'cancelled' => 'text-red-600',
    default => 'text-slate-500',
};

$panel = 'rounded-2xl border border-slate-200 bg-white p-5 shadow-sm';

?>

<div class="mx-auto max-w-6xl space-y-6">

    <!-- Breadcrumb -->
    <nav
        aria-label="Đường dẫn"
        class="flex flex-wrap items-center gap-2 text-sm text-slate-500"
    >
        <a href="/" class="hover:text-blue-600">
            Trang chủ
        </a>

        <span>/</span>

        <a href="/orders" class="hover:text-blue-600">
            Đơn hàng
        </a>

        <span>/</span>

        <span aria-current="page" class="font-medium text-slate-900">
            #<?= $e($orderId) ?>
        </span>
    </nav>

    <!-- Page heading -->
    <header class="flex flex-wrap items-center justify-between gap-4">

        <div>
            <h1
                id="order-detail-title"
                class="text-2xl font-bold text-slate-900 sm:text-3xl"
            >
                Đơn hàng #<?= $e($orderId) ?>
            </h1>

            <p class="mt-2 text-sm text-slate-500">
                Ngày đặt: <?= $e($order['created_at'] ?? '') ?>
            </p>
        </div>

        <span class="rounded-full px-4 py-2 text-sm font-semibold <?= $e($statusClass) ?>">
            <?= $e($statusLabel) ?>
        </span>

    </header>

    <div class="grid items-start gap-6 lg:grid-cols-3">

        <!-- Left column -->
        <div class="min-w-0 space-y-6 lg:col-span-2">

            <!-- Products -->
            <section id="order-items" class="<?= $e($panel) ?>">

                <h2 class="mb-5 text-lg font-bold text-slate-900">
                    Sản phẩm đã đặt
                </h2>

                <?php if ($items === []): ?>

                    <p class="text-sm text-slate-500">
                        Không có thông tin sản phẩm.
                    </p>

                <?php else: ?>

                    <div class="divide-y divide-slate-100">

                        <?php foreach ($items as $item): ?>

                            <article class="flex flex-wrap items-start gap-4 py-4">

                                <div class="flex h-16 w-16 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-400">

                                    <svg
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="1.5"
                                        class="h-9 w-9"
                                        aria-hidden="true"
                                    >
                                        <rect x="6" y="2" width="12" height="20" rx="2"/>
                                        <path d="M10 18h4"/>
                                    </svg>

                                </div>

                                <div class="min-w-0 flex-1">

                                    <h3 class="break-words font-semibold text-slate-900">
                                        <?= $e($item['name_snapshot'] ?? '') ?>
                                    </h3>

                                    <p class="mt-2 text-sm text-slate-500">
                                        Đơn giá:
                                        <?= $e($money((int) ($item['price'] ?? 0))) ?>
                                    </p>

                                    <p class="mt-1 text-sm text-slate-500">
                                        Số lượng:
                                        <?= $e($item['quantity'] ?? 0) ?>
                                    </p>

                                </div>

                                <div class="w-full text-right sm:w-auto">

                                    <p class="text-xs text-slate-500">
                                        Thành tiền
                                    </p>

                                    <p class="mt-1 font-bold text-red-600">
                                        <?= $e($money((int) ($item['line_total'] ?? 0))) ?>
                                    </p>

                                </div>

                            </article>

                        <?php endforeach; ?>

                    </div>

                <?php endif; ?>

            </section>

            <!-- Shipping address -->
            <section class="<?= $e($panel) ?>">

                <div class="mb-4 flex items-center gap-3">

                    <svg
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.7"
                        class="h-6 w-6 text-blue-600"
                        aria-hidden="true"
                    >
                        <path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z"/>
                        <circle cx="12" cy="10" r="3"/>
                    </svg>

                    <h2 class="text-lg font-bold text-slate-900">
                        Địa chỉ nhận hàng
                    </h2>

                </div>

                <p class="whitespace-pre-line break-words text-sm leading-relaxed text-slate-600">
                    <?= $e($order['shipping_address'] ?? '') ?>
                </p>

            </section>

            <!-- Order timeline -->
            <section id="order-timeline" class="<?= $e($panel) ?>">

                <h2 class="mb-6 text-lg font-bold text-slate-900">
                    Lịch sử đơn hàng
                </h2>

                <?php if ($timeline === []): ?>

                    <p class="text-sm text-slate-500">
                        Chưa có lịch sử trạng thái.
                    </p>

                <?php else: ?>

                    <ol class="ml-3 border-l-2 border-slate-200">

                        <?php foreach ($timeline as $event): ?>

                            <?php
                            $eventStatus = $event['status'] ?? '';

                            $isCurrent = ($event['is_current'] ?? false) === true;

                            $dotClass = match (true) {
                                $eventStatus === 'cancelled' => 'bg-red-500',
                                $isCurrent => 'bg-blue-600',
                                default => 'bg-emerald-500',
                            };
                            ?>

                            <li class="relative pb-6 pl-7 last:pb-0">

                                <span class="absolute -left-[9px] top-1 h-4 w-4 rounded-full border-2 border-white <?= $e($dotClass) ?>">
                                </span>

                                <div class="flex flex-wrap items-center gap-2">

                                    <h3 class="font-semibold text-slate-900">
                                        <?= $e($event['status_label'] ?? 'Chưa xác định') ?>
                                    </h3>

                                    <?php if ($isCurrent): ?>

                                        <span class="rounded-full bg-blue-50 px-2 py-1 text-xs font-medium text-blue-600">
                                            Hiện tại
                                        </span>

                                    <?php endif; ?>

                                </div>

                                <p class="mt-1 text-sm text-slate-500">
                                    <?= $e($event['created_at'] ?? '') ?>
                                </p>

                            </li>

                        <?php endforeach; ?>

                    </ol>

                <?php endif; ?>

            </section>

        </div>

        <!-- Right column -->
        <aside class="min-w-0 space-y-6">

            <!-- Payment summary -->
            <section id="order-payment" class="<?= $e($panel) ?>">

                <h2 class="mb-5 text-lg font-bold text-slate-900">
                    Thanh toán
                </h2>

                <?php if ($payment === null): ?>

                    <p class="text-sm text-amber-600">
                        Chưa có thông tin thanh toán.
                    </p>

                <?php else: ?>

                    <dl class="space-y-4 text-sm">

                        <div>
                            <dt class="text-slate-500">
                                Phương thức
                            </dt>

                            <dd class="mt-1 font-semibold text-slate-900">
                                <?= $e($methodLabel) ?>
                            </dd>
                        </div>

                        <div>
                            <dt class="text-slate-500">
                                Trạng thái thanh toán
                            </dt>

                            <dd class="mt-1 font-semibold <?= $e($paymentClass) ?>">
                                <?= $e($paymentLabel) ?>
                            </dd>
                        </div>

                    </dl>

                <?php endif; ?>

                <?php if (
                    $paymentMethod === 'vnpay'
                    && $paymentStatus === 'pending'
                    && $orderStatus === 'pending'
                ): ?>

                    <div class="mt-5 rounded-xl bg-amber-50 p-3 text-sm leading-relaxed text-amber-800">
                        Nếu đã thực hiện giao dịch VNPay,
                        vui lòng kiểm tra trạng thái trước
                        khi thanh toán lại.
                    </div>

                    <a
                        href="/checkout/success/<?= $e($orderId) ?>"
                        class="mt-4 block rounded-xl bg-blue-600 px-4 py-3 text-center text-sm font-semibold text-white hover:bg-blue-700"
                    >
                        Xem thông tin thanh toán
                    </a>

                <?php endif; ?>

            </section>

            <!-- Order summary -->
            <section id="order-summary" class="<?= $e($panel) ?>">

                <h2 class="mb-5 text-lg font-bold text-slate-900">
                    Tổng đơn hàng
                </h2>

                <dl class="space-y-4 text-sm">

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

                    <?php if (!empty($order['coupon_code'])): ?>

                        <div class="flex justify-between gap-3">

                            <dt class="text-slate-500">
                                Mã giảm giá
                            </dt>

                            <dd class="break-all text-right font-semibold text-emerald-600">
                                <?= $e($order['coupon_code']) ?>
                            </dd>

                        </div>

                    <?php endif; ?>

                    <div class="flex items-start justify-between gap-3 border-t border-slate-200 pt-4">

                        <dt class="font-bold text-slate-900">
                            Tổng cộng
                        </dt>

                        <dd class="break-all text-right text-xl font-bold text-red-600">
                            <?= $e($money($total)) ?>
                        </dd>

                    </div>

                </dl>

            </section>

            <!-- Order actions -->
            <section class="<?= $e($panel) ?>">

                <h2 class="mb-4 text-lg font-bold text-slate-900">
                    Thao tác
                </h2>

                <div class="space-y-3">

                    <a
                        href="/orders"
                        class="block rounded-xl border border-slate-200 px-4 py-3 text-center text-sm font-semibold text-slate-700 hover:bg-slate-50"
                    >
                        Quay lại đơn hàng
                    </a>

                    <a
                        href="/products"
                        class="block rounded-xl bg-blue-600 px-4 py-3 text-center text-sm font-semibold text-white hover:bg-blue-700"
                    >
                        Tiếp tục mua sắm
                    </a>

                    <?php if ($canCancel && $orderId > 0): ?>

                        <form
                            id="cancel-order-form"
                            method="POST"
                            action="/orders/<?= $e($orderId) ?>/cancel"
                        >

                            <?= Csrf::field() ?>

                            <button
                                type="submit"
                                class="w-full rounded-xl border border-red-200 px-4 py-3 text-sm font-semibold text-red-600 hover:bg-red-50 disabled:opacity-50"
                            >
                                Hủy đơn hàng
                            </button>

                        </form>

                        <p class="text-xs leading-relaxed text-slate-500">
                            Đơn hàng sau khi hủy không thể khôi phục.
                        </p>

                    <?php endif; ?>

                </div>

            </section>

        </aside>

    </div>

</div>

<script>
(() => {
    const form = document.getElementById('cancel-order-form');

    if (!form) {
        return;
    }

    form.addEventListener('submit', (event) => {
        const confirmed = window.confirm(
            'Bạn có chắc chắn muốn hủy đơn hàng này không?'
        );

        if (!confirmed) {
            event.preventDefault();
            return;
        }

        const button = form.querySelector('button[type="submit"]');

        if (button) {
            button.disabled = true;
            button.textContent = 'Đang xử lý...';
        }
    });
})();
</script>
