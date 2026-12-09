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
/** @var string $statusLabel */
/** @var bool $canPayOnline */
/** @var bool $isPaid */
/** @var string|null $paymentAction */

$order = $order ?? [];
$items = $items ?? [];
$payment = $payment ?? null;
$statusLabel = $statusLabel ?? 'Chưa xác định';
$canPayOnline = $canPayOnline ?? false;
$isPaid = $isPaid ?? false;
$paymentAction = $paymentAction ?? null;

$orderId = (int) ($order['id'] ?? 0);

$orderStatus = (string) ($order['status'] ?? '');

$subtotal = (int) ($order['subtotal'] ?? 0);
$discount = (int) ($order['discount'] ?? 0);
$total = (int) ($order['total'] ?? 0);

$paymentMethod = $payment['method'] ?? '';
$paymentStatus = $payment['status'] ?? '';

$isCancelled = $orderStatus === 'cancelled';

$showPaymentButton = $canPayOnline
    && !$isPaid
    && !$isCancelled
    && $orderId > 0
    && $paymentAction === '/payment/vnpay/create';

/*
|--------------------------------------------------------------------------
| 02. Display Labels
|--------------------------------------------------------------------------
*/

$methodLabel = match ($paymentMethod) {
    'cod' => 'Thanh toán khi nhận hàng (COD)',
    'vnpay' => 'VNPay Sandbox',
    default => 'Chưa xác định',
};

$paymentLabel = match ($paymentStatus) {
    'pending' => 'Chưa thanh toán',
    'paid' => 'Đã thanh toán',
    'failed' => 'Thanh toán thất bại',
    'cancelled' => 'Đã hủy thanh toán',
    default => 'Chưa xác định',
};

$paymentClass = match ($paymentStatus) {
    'paid' => 'bg-emerald-100 text-emerald-700',
    'pending' => 'bg-amber-100 text-amber-700',
    'failed', 'cancelled' => 'bg-red-100 text-red-700',
    default => 'bg-slate-100 text-slate-700',
};

$heading = 'Thông tin đơn hàng';

$message = 'Vui lòng kiểm tra trạng thái đơn hàng.';

if ($isCancelled) {
    $heading = 'Đơn hàng đã bị hủy';
    $message = 'Đơn hàng này không còn được xử lý.';
} elseif ($isPaid) {
    $heading = 'Đơn hàng đã thanh toán';
    $message = 'Hệ thống đã ghi nhận thanh toán của bạn.';
} elseif ($paymentStatus === 'failed') {
    $heading = 'Thanh toán chưa thành công';
    $message = 'Vui lòng kiểm tra đơn hàng trước khi thanh toán lại.';
} elseif ($showPaymentButton) {
    $heading = 'Đặt hàng thành công!';
    $message = 'Vui lòng tiếp tục thanh toán qua VNPay.';
} elseif (
    $paymentMethod === 'cod'
    && $paymentStatus === 'pending'
) {
    $heading = 'Đặt hàng thành công!';
    $message = 'Bạn sẽ thanh toán khi nhận được hàng.';
}

/*
|--------------------------------------------------------------------------
| 03. View Helpers
|--------------------------------------------------------------------------
*/

$e = static fn (mixed $value): string =>
    View::escape($value);

$money = static fn (int $amount): string =>
    number_format($amount, 0, ',', '.') . ' ₫';

?>

<div class="mx-auto max-w-5xl space-y-6">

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

        <span class="font-medium text-slate-900">
            Kết quả đặt hàng
        </span>
    </nav>

    <!-- Result heading -->
    <section class="rounded-2xl border border-slate-200 bg-white p-6 text-center shadow-sm sm:p-10">

        <?php if ($isCancelled || $paymentStatus === 'failed'): ?>

            <div class="mx-auto mb-5 flex h-20 w-20 items-center justify-center rounded-full bg-red-100 text-red-600">

                <svg
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.8"
                    class="h-10 w-10"
                    aria-hidden="true"
                >
                    <circle cx="12" cy="12" r="9"/>
                    <path d="m9 9 6 6m0-6-6 6"/>
                </svg>

            </div>

        <?php elseif ($isPaid || $heading === 'Đặt hàng thành công!'): ?>

            <div class="mx-auto mb-5 flex h-20 w-20 items-center justify-center rounded-full bg-emerald-100 text-emerald-600">

                <svg
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    class="h-10 w-10"
                    aria-hidden="true"
                >
                    <circle cx="12" cy="12" r="9"/>
                    <path d="m8 12 3 3 5-6"/>
                </svg>

            </div>

        <?php else: ?>

            <div class="mx-auto mb-5 flex h-20 w-20 items-center justify-center rounded-full bg-blue-100 text-blue-600">

                <svg
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.8"
                    class="h-10 w-10"
                    aria-hidden="true"
                >
                    <circle cx="12" cy="12" r="9"/>
                    <path d="M12 7v6m0 3h.01"/>
                </svg>

            </div>

        <?php endif; ?>

        <h1
            id="checkout-success-title"
            class="text-2xl font-bold text-slate-900 sm:text-3xl"
        >
            <?= $e($heading) ?>
        </h1>

        <p class="mt-3 text-sm leading-relaxed text-slate-500 sm:text-base">
            <?= $e($message) ?>
        </p>

        <div class="mt-5 inline-block rounded-lg bg-slate-100 px-4 py-2 text-sm font-semibold text-slate-700">

            Mã đơn hàng:
            #<?= $e($orderId) ?>

        </div>

    </section>

    <div class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_340px]">

        <div class="min-w-0 space-y-6">

            <!-- Order information -->
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">

                <h2 class="mb-5 text-lg font-bold text-slate-900">
                    Thông tin đơn hàng
                </h2>

                <dl class="space-y-4 text-sm">

                    <div class="flex justify-between gap-3">

                        <dt class="text-slate-500">
                            Mã đơn hàng
                        </dt>

                        <dd class="font-semibold">
                            #<?= $e($orderId) ?>
                        </dd>

                    </div>

                    <div class="flex justify-between gap-3">

                        <dt class="text-slate-500">
                            Ngày đặt hàng
                        </dt>

                        <dd class="text-right font-medium">
                            <?= $e($order['created_at'] ?? '') ?>
                        </dd>

                    </div>

                    <div class="flex items-center justify-between gap-3">

                        <dt class="text-slate-500">
                            Trạng thái đơn hàng
                        </dt>

                        <dd class="rounded-full bg-blue-50 px-3 py-1.5 text-right text-xs font-semibold text-blue-700">

                            <?= $e($statusLabel) ?>

                        </dd>

                    </div>

                </dl>

            </section>

            <!-- Shipping address -->
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">

                <div class="mb-4 flex items-center gap-2">

                    <svg
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.8"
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

                <p class="break-words rounded-xl bg-slate-50 p-4 text-sm leading-relaxed text-slate-700">

                    <?= $e($order['shipping_address'] ?? '') ?>

                </p>

            </section>

            <!-- Ordered products -->
            <section
                id="checkout-success-items"
                class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"
            >

                <h2 class="mb-3 text-lg font-bold text-slate-900">
                    Sản phẩm đã đặt
                </h2>

                <?php if ($items === []): ?>

                    <p class="py-4 text-sm text-slate-500">
                        Không có thông tin sản phẩm.
                    </p>

                <?php else: ?>

                    <div class="divide-y divide-slate-100">

                        <?php foreach ($items as $item): ?>

                            <article class="flex items-start gap-4 py-4">

                                <div class="flex h-20 w-16 shrink-0 items-center justify-center rounded-xl bg-slate-100">

                                    <svg
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="1.5"
                                        class="h-9 w-9 text-slate-400"
                                        aria-hidden="true"
                                    >
                                        <rect x="6" y="2" width="12" height="20" rx="2"/>
                                        <path d="M11 18h2"/>
                                    </svg>

                                </div>

                                <div class="min-w-0 flex-1">

                                    <h3 class="break-words text-sm font-bold text-slate-900">

                                        <?= $e($item['name_snapshot'] ?? '') ?>

                                    </h3>

                                    <p class="mt-2 text-sm text-slate-500">

                                        Đơn giá:

                                        <?= $e($money(
                                            (int) ($item['price'] ?? 0)
                                        )) ?>

                                    </p>

                                    <p class="mt-1 text-sm text-slate-500">

                                        Số lượng:

                                        <?= $e($item['quantity'] ?? 0) ?>

                                    </p>

                                    <p class="mt-2 break-all font-bold text-red-600">

                                        <?= $e($money(
                                            (int) ($item['line_total'] ?? 0)
                                        )) ?>

                                    </p>

                                </div>

                            </article>

                        <?php endforeach; ?>

                    </div>

                <?php endif; ?>

            </section>

        </div>

        <!-- Payment summary -->
        <aside class="min-w-0 lg:sticky lg:top-36">

            <section
                id="checkout-success-summary"
                class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"
            >

                <h2 class="text-lg font-bold text-slate-900">
                    Thông tin thanh toán
                </h2>

                <div class="mt-4 rounded-xl bg-slate-50 p-4">

                    <p class="text-xs text-slate-500">
                        Phương thức thanh toán
                    </p>

                    <p class="mt-2 text-sm font-semibold text-slate-900">

                        <?= $e($methodLabel) ?>

                    </p>

                    <span
                        id="checkout-payment-status"
                        class="mt-3 inline-block rounded-full px-3 py-1.5 text-xs font-semibold <?= $e($paymentClass) ?>"
                    >

                        <?= $e($paymentLabel) ?>

                    </span>

                </div>

                <dl class="space-y-4 py-5 text-sm">

                    <div class="flex justify-between gap-3">

                        <dt class="text-slate-500">
                            Tạm tính
                        </dt>

                        <dd class="break-all text-right font-semibold">
                            <?= $e($money($subtotal)) ?>
                        </dd>

                    </div>

                    <div class="flex justify-between gap-3">

                        <dt class="text-slate-500">
                            Giảm giá
                        </dt>

                        <dd class="break-all text-right font-semibold text-emerald-600">
                            -<?= $e($money($discount)) ?>
                        </dd>

                    </div>

                </dl>

                <div class="flex items-start justify-between gap-3 border-t border-slate-200 pt-5">

                    <span class="font-bold text-slate-900">
                        Tổng đơn hàng
                    </span>

                    <span
                        id="checkout-success-total"
                        class="break-all text-right text-xl font-bold text-red-600"
                    >
                        <?= $e($money($total)) ?>
                    </span>

                </div>

                <!-- VNPay payment form -->
                <?php if ($showPaymentButton): ?>

                    <form
                        id="vnpay-payment-form"
                        action="/payment/vnpay/create"
                        method="POST"
                        class="mt-6"
                    >

                        <?= Csrf::field() ?>

                        <input
                            type="hidden"
                            name="order_id"
                            value="<?= $e($orderId) ?>"
                        >

                        <button
                            id="vnpay-payment-button"
                            type="submit"
                            class="flex w-full items-center justify-center gap-2 rounded-xl bg-blue-600 px-4 py-3.5 font-semibold text-white hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-60"
                        >

                            <svg
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.8"
                                class="h-5 w-5"
                                aria-hidden="true"
                            >
                                <rect x="2" y="4" width="20" height="16" rx="3"/>
                                <path d="M2 9h20M6 15h4"/>
                            </svg>

                            <span id="vnpay-payment-text">
                                Thanh toán VNPay
                            </span>

                        </button>

                    </form>

                    <p class="mt-3 text-center text-xs leading-relaxed text-slate-500">
                        Chỉ thanh toán nếu bạn chưa thực hiện giao dịch
                        cho đơn hàng này. Hệ thống sử dụng VNPay Sandbox.
                    </p>

                <?php elseif ($isPaid): ?>

                    <div class="mt-6 rounded-xl bg-emerald-50 p-3 text-center text-sm font-semibold text-emerald-700">

                        Đã ghi nhận thanh toán

                    </div>

                <?php endif; ?>

                <!-- Navigation -->
                <div class="mt-4 space-y-3">

                    <?php if ($orderId > 0): ?>

                        <a
                            href="/orders/<?= $e($orderId) ?>"
                            class="block rounded-xl border border-blue-200 px-4 py-3 text-center text-sm font-semibold text-blue-600 hover:bg-blue-50"
                        >
                            Xem chi tiết đơn hàng
                        </a>

                    <?php endif; ?>

                    <a
                        href="/orders"
                        class="block rounded-xl border border-slate-200 px-4 py-3 text-center text-sm font-semibold text-slate-700 hover:bg-slate-50"
                    >
                        Đơn hàng của tôi
                    </a>

                    <a
                        href="/products"
                        class="block rounded-xl bg-slate-100 px-4 py-3 text-center text-sm font-semibold text-slate-700 hover:bg-slate-200"
                    >
                        Tiếp tục mua sắm
                    </a>

                </div>

            </section>

        </aside>

    </div>

</div>

<script>
(() => {
    'use strict';

    const form = document.getElementById(
        'vnpay-payment-form'
    );

    const button = document.getElementById(
        'vnpay-payment-button'
    );

    const text = document.getElementById(
        'vnpay-payment-text'
    );

    if (!form || !button || !text) {
        return;
    }

    let submitting = false;

    form.addEventListener('submit', (event) => {
        if (submitting) {
            event.preventDefault();
            return;
        }

        submitting = true;

        button.disabled = true;

        text.textContent = 'Đang chuyển hướng...';

        form.setAttribute('aria-busy', 'true');
    });

    window.addEventListener('pageshow', () => {
        submitting = false;

        button.disabled = false;

        text.textContent = 'Thanh toán VNPay';

        form.removeAttribute('aria-busy');
    });
})();
</script>
