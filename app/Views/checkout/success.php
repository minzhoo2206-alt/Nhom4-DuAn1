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

/*
|--------------------------------------------------------------------------
| 02. VNPay Payment Eligibility
|--------------------------------------------------------------------------
*/

$showPaymentButton = $canPayOnline
    && !$isPaid
    && !$isCancelled
    && $orderId > 0
    && $paymentMethod === 'vnpay'
    && $paymentStatus === 'pending'
    && $total > 0
    && $paymentAction === '/payment/vnpay/create';

/*
|--------------------------------------------------------------------------
| 03. Display Labels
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

$orderClass = match ($orderStatus) {
    'pending' => 'bg-amber-100 text-amber-700',
    'confirmed' => 'bg-blue-100 text-blue-700',
    'shipping' => 'bg-indigo-100 text-indigo-700',
    'completed' => 'bg-emerald-100 text-emerald-700',
    'cancelled' => 'bg-red-100 text-red-700',
    default => 'bg-slate-100 text-slate-700',
};

/*
|--------------------------------------------------------------------------
| 04. Result Heading
|--------------------------------------------------------------------------
*/

$heading = 'Thông tin đơn hàng';

$message = 'Vui lòng kiểm tra trạng thái đơn hàng.';

$resultType = 'info';

if ($isCancelled) {

    $heading = 'Đơn hàng đã bị hủy';

    $message = 'Đơn hàng này không còn được xử lý.';

    $resultType = 'error';

} elseif ($isPaid) {

    $heading = 'Đơn hàng đã thanh toán';

    $message = 'Hệ thống đã ghi nhận thanh toán của bạn.';

    $resultType = 'success';

} elseif ($paymentStatus === 'failed') {

    $heading = 'Thanh toán chưa thành công';

    $message = 'Vui lòng kiểm tra đơn hàng trước khi thực hiện thao tác tiếp theo.';

    $resultType = 'error';

} elseif ($paymentStatus === 'cancelled') {

    $heading = 'Thanh toán đã bị hủy';

    $message = 'Vui lòng kiểm tra lại trạng thái đơn hàng.';

    $resultType = 'error';

} elseif ($showPaymentButton) {

    $heading = 'Đặt hàng thành công!';

    $message = 'Đơn hàng đã được tạo. Vui lòng tiếp tục thanh toán qua VNPay nếu bạn chưa thực hiện giao dịch.';

    $resultType = 'success';

} elseif (
    $paymentMethod === 'cod'
    && $paymentStatus === 'pending'
) {

    $heading = 'Đặt hàng thành công!';

    $message = 'Bạn sẽ thanh toán khi nhận được hàng.';

    $resultType = 'success';

}

$resultClass = match ($resultType) {
    'success' => 'bg-emerald-100 text-emerald-600',
    'error' => 'bg-red-100 text-red-600',
    default => 'bg-blue-100 text-blue-600',
};

$resultIcon = match ($resultType) {
    'success' => 'check-circle',
    'error' => 'x-circle',
    default => 'info',
};

/*
|--------------------------------------------------------------------------
| 05. View Helpers
|--------------------------------------------------------------------------
*/

$e = static fn (mixed $value): string =>
    View::escape($value);

$money = static function (int $amount): string {
    return preg_replace(
        '/\B(?=(\d{3})+(?!\d))/',
        '.',
        (string) $amount
    ) . ' ₫';
};

/*
|--------------------------------------------------------------------------
| 06. SVG Icons
|--------------------------------------------------------------------------
*/

$icon = static function (
    string $name,
    string $size = 'h-5 w-5'
): string {

    $paths = [

        'check-circle' =>
            '<circle cx="12" cy="12" r="9"/>'
            . '<path d="m8 12 3 3 5-6"/>',

        'x-circle' =>
            '<circle cx="12" cy="12" r="9"/>'
            . '<path d="m9 9 6 6m0-6-6 6"/>',

        'info' =>
            '<circle cx="12" cy="12" r="9"/>'
            . '<path d="M12 11v5m0-8h.01"/>',

        'box' =>
            '<path d="m12 2 10 5v10l-10 5-10-5V7Z"/>'
            . '<path d="m2 7 10 5 10-5M12 12v10"/>',

        'location' =>
            '<path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z"/>'
            . '<circle cx="12" cy="10" r="3"/>',

        'phone' =>
            '<rect x="6" y="2" width="12" height="20" rx="2"/>'
            . '<path d="M11 18h2"/>',

        'card' =>
            '<rect x="2" y="4" width="20" height="16" rx="3"/>'
            . '<path d="M2 9h20M6 15h4"/>',

        'clock' =>
            '<circle cx="12" cy="12" r="9"/>'
            . '<path d="M12 7v5l3 2"/>',

        'list' =>
            '<path d="M9 6h12M9 12h12M9 18h12"/>'
            . '<path d="M3 6h.01M3 12h.01M3 18h.01"/>',

        'arrow-right' =>
            '<path d="m12 5 7 7-7 7M5 12h14"/>',

        'shopping-bag' =>
            '<path d="M4 7h16l1 14H3Z"/>'
            . '<path d="M8 9V6a4 4 0 0 1 8 0v3"/>',

        'shield' =>
            '<path d="m12 22 7-4V5l-7-3-7 3v13Z"/>'
            . '<path d="m9 12 2 2 4-4"/>',

        'alert' =>
            '<path d="M10.3 3.9 2.5 18a2 2 0 0 0 1.7 3h15.6a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/>'
            . '<path d="M12 9v4m0 4h.01"/>',

        'loader' =>
            '<path d="M12 2a10 10 0 1 1-10 10"/>',

    ];

    return '<svg xmlns="http://www.w3.org/2000/svg"'
        . ' viewBox="0 0 24 24"'
        . ' fill="none"'
        . ' stroke="currentColor"'
        . ' stroke-width="1.8"'
        . ' stroke-linecap="round"'
        . ' stroke-linejoin="round"'
        . ' class="'
        . View::escape($size)
        . ' shrink-0"'
        . ' aria-hidden="true">'
        . ($paths[$name] ?? '')
        . '</svg>';
};

?>

<style>
    #checkout-success-page {
        min-width: 0;
    }

    #checkout-success-page .success-wrap {
        min-width: 0;
        overflow-wrap: anywhere;
    }

    #checkout-success-page .success-money {
        min-width: 0;
        overflow-wrap: anywhere;
        font-variant-numeric: tabular-nums;
    }

    #checkout-success-page :is(a, button):focus-visible {
        outline: 2px solid #2563eb;
        outline-offset: 3px;
    }

    #vnpay-payment-spinner {
        display: none;
    }

    #vnpay-payment-button[data-submitting="true"]
    #vnpay-payment-spinner {
        display: inline-flex;
        animation: success-spin 0.8s linear infinite;
    }

    #vnpay-payment-button[data-submitting="true"]
    #vnpay-payment-icon {
        display: none;
    }

    @keyframes success-spin {
        to {
            transform: rotate(360deg);
        }
    }

    @media (min-width: 1280px) and (min-height: 850px) {
        #checkout-success-summary-column[data-sticky="true"] {
            position: sticky;
            top: 9rem;
        }
    }

    @media (prefers-reduced-motion: reduce) {
        #checkout-success-page *,
        #checkout-success-page *::before,
        #checkout-success-page *::after {
            animation-duration: 0.01ms !important;
            transition-duration: 0.01ms !important;
        }
    }
</style>

<div
    id="checkout-success-page"
    class="mx-auto w-full max-w-6xl space-y-5 px-3 py-5 sm:space-y-6 sm:px-6 sm:py-8 lg:px-8 lg:py-10"
>

    <!-- Breadcrumb -->

    <nav
        aria-label="Đường dẫn"
        class="flex min-w-0 flex-wrap items-center gap-x-2 text-sm text-slate-500"
    >

        <a
            href="/"
            class="inline-flex min-h-11 items-center hover:text-blue-600"
        >
            Trang chủ
        </a>

        <span aria-hidden="true">/</span>

        <a
            href="/orders"
            class="inline-flex min-h-11 items-center hover:text-blue-600"
        >
            Đơn hàng
        </a>

        <span aria-hidden="true">/</span>

        <span
            aria-current="page"
            class="success-wrap font-medium text-slate-900"
        >
            Kết quả đặt hàng
        </span>

    </nav>

    <!-- Result Heading -->

    <section
        aria-labelledby="checkout-success-title"
        class="min-w-0 rounded-2xl border border-slate-200 bg-white px-3 py-6 text-center shadow-sm sm:px-8 sm:py-10"
    >

        <div class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-full sm:mb-5 sm:h-24 sm:w-24 <?= $e($resultClass) ?>">

            <?= $icon(
                $resultIcon,
                'h-9 w-9 sm:h-12 sm:w-12'
            ) ?>

        </div>

        <h1
            id="checkout-success-title"
            class="success-wrap text-xl font-bold tracking-tight text-slate-900 sm:text-3xl"
        >

            <?= $e($heading) ?>

        </h1>

        <p class="success-wrap mx-auto mt-3 max-w-xl text-sm leading-relaxed text-slate-500 sm:text-base">

            <?= $e($message) ?>

        </p>

        <?php if ($orderId > 0): ?>

            <div class="success-wrap mt-5 inline-flex max-w-full flex-wrap items-center justify-center gap-x-2 gap-y-1 rounded-xl bg-slate-100 px-3 py-3 text-sm text-slate-700 sm:px-5">

                <?= $icon('box') ?>

                <span>Mã đơn hàng:</span>

                <strong class="success-wrap">

                    #<?= $e($orderId) ?>

                </strong>

            </div>

        <?php endif; ?>

    </section>

    <!-- Main Content -->

    <div class="grid min-w-0 items-start gap-5 lg:grid-cols-[minmax(0,1fr)_340px] xl:grid-cols-[minmax(0,1fr)_380px] xl:gap-6">

        <!-- Left Column -->

        <div class="min-w-0 space-y-5 sm:space-y-6">

            <!-- Order Information -->

            <section
                aria-labelledby="success-order-heading"
                class="min-w-0 rounded-2xl border border-slate-200 bg-white p-3 shadow-sm sm:p-6"
            >

                <div class="mb-5 flex min-w-0 items-center gap-3">

                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-600 sm:h-12 sm:w-12">

                        <?= $icon('box') ?>

                    </span>

                    <h2
                        id="success-order-heading"
                        class="success-wrap text-base font-bold text-slate-900 sm:text-lg"
                    >
                        Thông tin đơn hàng
                    </h2>

                </div>

                <dl class="min-w-0 divide-y divide-slate-100 text-sm">

                    <div class="grid min-w-0 gap-1 py-3 first:pt-0 sm:grid-cols-[minmax(0,1fr)_minmax(0,1.4fr)] sm:gap-3">

                        <dt class="text-slate-500">
                            Mã đơn hàng
                        </dt>

                        <dd class="success-wrap font-semibold text-slate-900 sm:text-right">

                            <?= $orderId > 0
                                ? '#' . $e($orderId)
                                : 'Chưa xác định' ?>

                        </dd>

                    </div>

                    <div class="grid min-w-0 gap-1 py-3 sm:grid-cols-[minmax(0,1fr)_minmax(0,1.4fr)] sm:gap-3">

                        <dt class="text-slate-500">
                            Ngày đặt hàng
                        </dt>

                        <dd class="success-wrap font-medium text-slate-900 sm:text-right">

                            <?= $e($order['created_at'] ?? '') ?>

                        </dd>

                    </div>

                    <div class="grid min-w-0 gap-2 pt-3 sm:grid-cols-[minmax(0,1fr)_minmax(0,1.4fr)] sm:items-center sm:gap-3">

                        <dt class="text-slate-500">
                            Trạng thái đơn hàng
                        </dt>

                        <dd class="min-w-0 sm:text-right">

                            <span class="success-wrap inline-block max-w-full rounded-full px-3 py-1.5 text-xs font-semibold <?= $e($orderClass) ?>">

                                <?= $e($statusLabel) ?>

                            </span>

                        </dd>

                    </div>

                </dl>

            </section>

            <!-- Shipping Address -->

            <section
                aria-labelledby="success-address-heading"
                class="min-w-0 rounded-2xl border border-slate-200 bg-white p-3 shadow-sm sm:p-6"
            >

                <div class="mb-4 flex min-w-0 items-center gap-3">

                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-600 sm:h-12 sm:w-12">

                        <?= $icon('location') ?>

                    </span>

                    <h2
                        id="success-address-heading"
                        class="success-wrap text-base font-bold text-slate-900 sm:text-lg"
                    >
                        Địa chỉ nhận hàng
                    </h2>

                </div>

                <p class="success-wrap whitespace-pre-line rounded-xl bg-slate-50 p-3 text-sm leading-relaxed text-slate-700 sm:p-4">

                    <?= $e($order['shipping_address'] ?? '') ?>

                </p>

            </section>

            <!-- Ordered Products -->

            <section
                id="checkout-success-items"
                aria-labelledby="success-items-heading"
                class="min-w-0 rounded-2xl border border-slate-200 bg-white p-3 shadow-sm sm:p-6"
            >

                <div class="mb-3 flex min-w-0 items-center gap-3">

                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-600 sm:h-12 sm:w-12">

                        <?= $icon('shopping-bag') ?>

                    </span>

                    <div class="min-w-0">

                        <h2
                            id="success-items-heading"
                            class="success-wrap text-base font-bold text-slate-900 sm:text-lg"
                        >
                            Sản phẩm đã đặt
                        </h2>

                        <p class="mt-1 text-xs text-slate-500 sm:text-sm">

                            <?= $e(count($items)) ?>

                            dòng sản phẩm

                        </p>

                    </div>

                </div>

                <?php if ($items === []): ?>

                    <div class="rounded-xl bg-slate-50 p-4 text-center text-sm text-slate-500">

                        Không có thông tin sản phẩm.

                    </div>

                <?php else: ?>

                    <div class="min-w-0 divide-y divide-slate-100">

                        <?php foreach ($items as $item): ?>

                            <article class="flex min-w-0 items-start gap-3 py-4 sm:gap-4">

                                <!-- Product Placeholder -->

                                <div class="flex h-16 w-12 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-400 sm:h-24 sm:w-20">

                                    <?= $icon(
                                        'phone',
                                        'h-7 w-7 sm:h-10 sm:w-10'
                                    ) ?>

                                </div>

                                <!-- Product Information -->

                                <div class="min-w-0 flex-1">

                                    <h3 class="success-wrap text-sm font-bold leading-relaxed text-slate-900 sm:text-base">

                                        <?= $e($item['name_snapshot'] ?? '') ?>

                                    </h3>

                                    <dl class="mt-2 grid min-w-0 gap-2 text-sm">

                                        <div class="flex min-w-0 flex-wrap items-baseline gap-x-2 gap-y-1">

                                            <dt class="text-slate-500">
                                                Đơn giá:
                                            </dt>

                                            <dd class="success-money font-medium text-slate-700">

                                                <?= $e($money(
                                                    (int) ($item['price'] ?? 0)
                                                )) ?>

                                            </dd>

                                        </div>

                                        <div class="flex min-w-0 flex-wrap items-baseline gap-2">

                                            <dt class="text-slate-500">
                                                Số lượng:
                                            </dt>

                                            <dd class="success-wrap font-semibold text-slate-700">

                                                <?= $e($item['quantity'] ?? 0) ?>

                                            </dd>

                                        </div>

                                        <div class="min-w-0 rounded-lg bg-slate-50 px-2 py-2 sm:px-3">

                                            <dt class="text-xs text-slate-500">
                                                Thành tiền
                                            </dt>

                                            <dd class="success-money mt-1 font-bold text-red-600 sm:text-base">

                                                <?= $e($money(
                                                    (int) ($item['line_total'] ?? 0)
                                                )) ?>

                                            </dd>

                                        </div>

                                    </dl>

                                </div>

                            </article>

                        <?php endforeach; ?>

                    </div>

                <?php endif; ?>

            </section>

        </div>

        <!-- Right Column -->

        <aside
            id="checkout-success-summary-column"
            aria-label="Tóm tắt thanh toán"
            class="min-w-0 space-y-4"
        >

            <section
                id="checkout-success-summary"
                aria-labelledby="success-payment-heading"
                class="min-w-0 rounded-2xl border border-slate-200 bg-white p-3 shadow-sm sm:p-6 lg:p-4 xl:p-6"
            >

                <!-- Payment Heading -->

                <div class="flex min-w-0 items-center gap-3">

                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-600">

                        <?= $icon('card') ?>

                    </span>

                    <h2
                        id="success-payment-heading"
                        class="success-wrap text-base font-bold text-slate-900 sm:text-lg"
                    >
                        Thông tin thanh toán
                    </h2>

                </div>

                <!-- Payment Method and Status -->

                <div class="mt-4 min-w-0 rounded-xl bg-slate-50 p-3 sm:p-4">

                    <p class="text-xs text-slate-500">
                        Phương thức thanh toán
                    </p>

                    <p class="success-wrap mt-2 text-sm font-semibold text-slate-900">

                        <?= $e($methodLabel) ?>

                    </p>

                    <span
                        id="checkout-payment-status"
                        class="success-wrap mt-3 inline-block max-w-full rounded-full px-3 py-1.5 text-xs font-semibold <?= $e($paymentClass) ?>"
                    >

                        <?= $e($paymentLabel) ?>

                    </span>

                </div>

                <!-- Pricing Summary -->

                <dl class="min-w-0 space-y-4 py-5 text-sm">

                    <div class="grid min-w-0 grid-cols-[minmax(0,1fr)_minmax(0,1.4fr)] gap-3">

                        <dt class="text-slate-500">
                            Tạm tính
                        </dt>

                        <dd class="success-money text-right font-semibold text-slate-900">

                            <?= $e($money($subtotal)) ?>

                        </dd>

                    </div>

                    <div class="grid min-w-0 grid-cols-[minmax(0,1fr)_minmax(0,1.4fr)] gap-3">

                        <dt class="text-slate-500">
                            Giảm giá
                        </dt>

                        <dd class="success-money text-right font-semibold text-emerald-700">

                            -<?= $e($money($discount)) ?>

                        </dd>

                    </div>

                </dl>

                <!-- Grand Total -->

                <div class="grid min-w-0 gap-2 border-t border-slate-200 pt-5">

                    <span class="font-bold text-slate-900">
                        Tổng đơn hàng
                    </span>

                    <span
                        id="checkout-success-total"
                        class="success-money text-right text-2xl font-bold text-red-600 sm:text-3xl"
                    >

                        <?= $e($money($total)) ?>

                    </span>

                </div>

                <!-- VNPay Payment Form -->

                <?php if ($showPaymentButton): ?>

                    <div class="mt-5 flex min-w-0 items-start gap-2 rounded-xl border border-amber-200 bg-amber-50 p-3 text-sm text-amber-800">

                        <?= $icon('alert') ?>

                        <div class="min-w-0">

                            <p class="font-semibold">
                                Đơn hàng chưa thanh toán
                            </p>

                            <p class="success-wrap mt-1 text-xs leading-relaxed">

                                Nếu đã thực hiện giao dịch,
                                vui lòng kiểm tra trạng thái
                                đơn hàng trước khi thanh toán lại.

                            </p>

                        </div>

                    </div>

                    <form
                        id="vnpay-payment-form"
                        action="/payment/vnpay/create"
                        method="POST"
                        class="mt-4 min-w-0"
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
                            data-submitting="false"
                            class="flex min-h-12 w-full items-center justify-center gap-2 rounded-xl bg-blue-600 px-3 py-3.5 text-center text-base font-semibold text-white transition-colors hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-60"
                        >

                            <span
                                id="vnpay-payment-icon"
                                class="inline-flex shrink-0"
                            >

                                <?= $icon('card') ?>

                            </span>

                            <span
                                id="vnpay-payment-spinner"
                                class="shrink-0"
                                aria-hidden="true"
                            >

                                <?= $icon('loader') ?>

                            </span>

                            <span
                                id="vnpay-payment-text"
                                class="success-wrap"
                            >
                                Thanh toán VNPay
                            </span>

                        </button>

                        <p
                            id="vnpay-submit-status"
                            role="status"
                            aria-live="polite"
                            class="sr-only"
                        ></p>

                    </form>

                    <p class="mt-3 text-center text-xs leading-relaxed text-slate-500">

                        Hệ thống sử dụng môi trường
                        thanh toán VNPay Sandbox.

                    </p>

                <?php elseif ($isPaid && !$isCancelled): ?>

                    <div class="mt-5 flex min-w-0 items-center gap-2 rounded-xl bg-emerald-50 p-3 text-sm font-semibold text-emerald-700">

                        <?= $icon('check-circle') ?>

                        <span class="success-wrap">
                            Đã ghi nhận thanh toán
                        </span>

                    </div>

                <?php elseif (
                    !$isCancelled
                    && $paymentMethod === 'cod'
                    && $paymentStatus === 'pending'
                ): ?>

                    <div class="mt-5 flex min-w-0 items-start gap-2 rounded-xl bg-blue-50 p-3 text-sm text-blue-700">

                        <?= $icon('info') ?>

                        <span class="success-wrap leading-relaxed">

                            Bạn sẽ thanh toán khi nhận hàng.
                            Không cần thanh toán trực tuyến.

                        </span>

                    </div>

                <?php elseif ($isCancelled): ?>

                    <div class="mt-5 flex min-w-0 items-start gap-2 rounded-xl bg-red-50 p-3 text-sm text-red-700">

                        <?= $icon('x-circle') ?>

                        <span class="success-wrap">

                            Đơn hàng đã bị hủy.
                            Không thể tiếp tục thanh toán.

                        </span>

                    </div>

                <?php elseif (
                    in_array(
                        $paymentStatus,
                        ['failed', 'cancelled'],
                        true
                    )
                ): ?>

                    <div class="mt-5 flex min-w-0 items-start gap-2 rounded-xl bg-amber-50 p-3 text-sm text-amber-800">

                        <?= $icon('alert') ?>

                        <span class="success-wrap leading-relaxed">

                            Vui lòng kiểm tra chi tiết đơn hàng
                            trước khi thực hiện thao tác tiếp theo.

                        </span>

                    </div>

                <?php endif; ?>

                <!-- Navigation -->

                <nav
                    aria-label="Thao tác đơn hàng"
                    class="mt-5 min-w-0 space-y-3"
                >

                    <?php if ($orderId > 0): ?>

                        <a
                            href="/orders/<?= $e($orderId) ?>"
                            class="flex min-h-11 w-full items-center justify-center gap-2 rounded-xl border border-blue-200 px-3 py-3 text-center text-sm font-semibold text-blue-600 transition-colors hover:bg-blue-50"
                        >

                            <?= $icon('box') ?>

                            <span class="success-wrap">
                                Xem chi tiết đơn hàng
                            </span>

                        </a>

                    <?php endif; ?>

                    <a
                        href="/orders"
                        class="flex min-h-11 w-full items-center justify-center gap-2 rounded-xl border border-slate-200 px-3 py-3 text-center text-sm font-semibold text-slate-700 transition-colors hover:bg-slate-50"
                    >

                        <?= $icon('list') ?>

                        <span class="success-wrap">
                            Đơn hàng của tôi
                        </span>

                    </a>

                    <a
                        href="/products"
                        class="flex min-h-11 w-full items-center justify-center gap-2 rounded-xl bg-slate-100 px-3 py-3 text-center text-sm font-semibold text-slate-700 transition-colors hover:bg-slate-200"
                    >

                        <span class="success-wrap">
                            Tiếp tục mua sắm
                        </span>

                        <?= $icon('arrow-right') ?>

                    </a>

                </nav>

            </section>

            <!-- Payment Notice -->

            <section class="flex min-w-0 items-start gap-3 rounded-xl border border-slate-200 bg-white p-3 sm:p-4">

                <span class="shrink-0 text-emerald-600">

                    <?= $icon('shield') ?>

                </span>

                <div class="min-w-0">

                    <h3 class="text-sm font-semibold text-slate-900">

                        Trạng thái thanh toán

                    </h3>

                    <p class="success-wrap mt-1 text-xs leading-relaxed text-slate-500">

                        Trạng thái hiển thị dựa trên dữ liệu
                        đã được hệ thống ghi nhận.
                        Đặt hàng thành công không đồng nghĩa
                        với thanh toán thành công.

                    </p>

                </div>

            </section>

        </aside>

    </div>

</div>

<script>
(() => {
    'use strict';

    /*
    |--------------------------------------------------------------------------
    | 01. Responsive Sticky Summary
    |--------------------------------------------------------------------------
    */

    const summaryColumn = document.getElementById(
        'checkout-success-summary-column'
    );

    const updateStickySummary = () => {
        if (!summaryColumn) {
            return;
        }

        const viewportWidth = window.innerWidth;

        const viewportHeight = window.innerHeight;

        const summaryHeight =
            summaryColumn.getBoundingClientRect().height;

        const availableHeight =
            viewportHeight - 168;

        const canStick =
            viewportWidth >= 1280
            && viewportHeight >= 850
            && summaryHeight <= availableHeight;

        summaryColumn.dataset.sticky =
            canStick ? 'true' : 'false';
    };

    window.addEventListener(
        'resize',
        updateStickySummary,
        { passive: true }
    );

    window.addEventListener(
        'load',
        updateStickySummary
    );

    if (
        summaryColumn
        && typeof ResizeObserver !== 'undefined'
    ) {
        const observer = new ResizeObserver(
            updateStickySummary
        );

        observer.observe(summaryColumn);
    }

    updateStickySummary();

    /*
    |--------------------------------------------------------------------------
    | 02. VNPay Form Elements
    |--------------------------------------------------------------------------
    */

    const form = document.getElementById(
        'vnpay-payment-form'
    );

    const button = document.getElementById(
        'vnpay-payment-button'
    );

    const text = document.getElementById(
        'vnpay-payment-text'
    );

    const status = document.getElementById(
        'vnpay-submit-status'
    );

    if (!form || !button || !text) {
        return;
    }

    /*
    |--------------------------------------------------------------------------
    | 03. Submission State
    |--------------------------------------------------------------------------
    */

    const initiallyDisabled = button.disabled;

    let submitting = false;

    const setSubmitting = (value) => {
        submitting = value;

        button.disabled =
            initiallyDisabled || value;

        button.dataset.submitting =
            value ? 'true' : 'false';

        text.textContent = value
            ? 'Đang chuyển hướng...'
            : 'Thanh toán VNPay';

        if (value) {
            form.setAttribute(
                'aria-busy',
                'true'
            );
        } else {
            form.removeAttribute(
                'aria-busy'
            );
        }

        if (status) {
            status.textContent = value
                ? 'Đang khởi tạo thanh toán. Vui lòng chờ.'
                : '';
        }
    };

    /*
    |--------------------------------------------------------------------------
    | 04. Prevent Repeated Submission
    |--------------------------------------------------------------------------
    */

    form.addEventListener('submit', (event) => {
        if (submitting || initiallyDisabled) {
            event.preventDefault();
            return;
        }

        if (!form.checkValidity()) {
            event.preventDefault();

            form.reportValidity();

            return;
        }

        setSubmitting(true);
    });

    /*
    |--------------------------------------------------------------------------
    | 05. Restore Page State
    |--------------------------------------------------------------------------
    */

    window.addEventListener('pageshow', () => {
        setSubmitting(false);

        updateStickySummary();
    });
})();
</script>
