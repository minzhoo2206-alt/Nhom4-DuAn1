<?php

declare(strict_types=1);

use App\Core\View;
use App\Core\Csrf;

/*
|--------------------------------------------------------------------------
| 01. View Data
|--------------------------------------------------------------------------
*/

/** @var array $cart */
/** @var array $addresses */
/** @var bool $hasAddress */
/** @var array $paymentMethods */
/** @var bool $canPlaceOrder */
/** @var array $old */

$cart = $cart ?? [];
$addresses = $addresses ?? [];
$hasAddress = $hasAddress ?? false;
$paymentMethods = $paymentMethods ?? [];
$canPlaceOrder = $canPlaceOrder ?? false;
$old = $old ?? [];

$items = $cart['items'] ?? [];

$subtotal = (int) ($cart['subtotal'] ?? 0);
$discount = (int) ($cart['discount'] ?? 0);
$total = (int) ($cart['total'] ?? 0);

$couponCode = $cart['coupon_code'] ?? null;

/*
|--------------------------------------------------------------------------
| 02. Selected Address
|--------------------------------------------------------------------------
*/

$addressIds = array_map(
    static fn (array $address): int =>
        (int) $address['id'],
    $addresses
);

$selectedAddress = (int) ($old['address_id'] ?? 0);

if (!in_array($selectedAddress, $addressIds, true)) {
    $selectedAddress = $addressIds[0] ?? 0;
}

/*
|--------------------------------------------------------------------------
| 03. Selected Payment Method
|--------------------------------------------------------------------------
*/

$availableMethods = [];

foreach ($paymentMethods as $method) {
    $value = $method['value'] ?? null;

    if (!in_array($value, ['cod', 'vnpay'], true)) {
        continue;
    }

    if ($value === 'vnpay' && $total <= 0) {
        continue;
    }

    $availableMethods[] = $value;
}

$selectedMethod = $old['payment_method'] ?? 'cod';

if (!in_array($selectedMethod, $availableMethods, true)) {
    $selectedMethod = $availableMethods[0] ?? '';
}

/*
|--------------------------------------------------------------------------
| 04. Checkout Eligibility
|--------------------------------------------------------------------------
*/

$canSubmit = $canPlaceOrder
    && $hasAddress
    && $selectedAddress > 0
    && $items !== []
    && $total >= 0
    && $selectedMethod !== '';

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

$icon = static function (string $name): string {
    $paths = [
        'location' =>
            '<path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z"/>'
            . '<circle cx="12" cy="10" r="3"/>',

        'card' =>
            '<rect x="2" y="4" width="20" height="16" rx="3"/>'
            . '<path d="M2 9h20M6 15h4"/>',

        'plus' =>
            '<path d="M12 5v14M5 12h14"/>',

        'phone' =>
            '<rect x="6" y="2" width="12" height="20" rx="2"/>'
            . '<path d="M11 18h2"/>',

        'arrow-left' =>
            '<path d="m12 19-7-7 7-7M5 12h14"/>',

        'arrow-right' =>
            '<path d="m12 5 7 7-7 7M5 12h14"/>',

        'lock' =>
            '<rect x="4" y="10" width="16" height="12" rx="2"/>'
            . '<path d="M8 10V6a4 4 0 0 1 8 0v4"/>',

        'check' =>
            '<path d="m5 12 4 4L19 6"/>',

        'cart' =>
            '<circle cx="9" cy="21" r="1"/>'
            . '<circle cx="20" cy="21" r="1"/>'
            . '<path d="M1 1h4l2.7 13.4a2 2 0 0 0 2 1.6h9.7a2 2 0 0 0 2-1.6L23 6H6"/>',

        'box' =>
            '<path d="m12 2 10 5v10l-10 5-10-5V7Z"/>'
            . '<path d="m2 7 10 5 10-5M12 12v10"/>',

        'ticket' =>
            '<path d="M3 8V4h18v4a4 4 0 0 0 0 8v4H3v-4a4 4 0 0 0 0-8Z"/>'
            . '<path d="M13 5v2m0 3v2m0 3v2"/>',

        'alert' =>
            '<path d="M10.3 3.9 2.5 18a2 2 0 0 0 1.7 3h15.6a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/>'
            . '<path d="M12 9v4m0 4h.01"/>',

        'shield' =>
            '<path d="m12 22 7-4V5l-7-3-7 3v13Z"/>'
            . '<path d="m9 12 2 2 4-4"/>',

        'info' =>
            '<circle cx="12" cy="12" r="10"/>'
            . '<path d="M12 11v5m0-8h.01"/>',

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
        . ' class="h-5 w-5 shrink-0"'
        . ' aria-hidden="true">'
        . ($paths[$name] ?? '')
        . '</svg>';
};

?>

<style>
    #checkout-page {
        min-width: 0;
    }

    #checkout-page .checkout-wrap {
        min-width: 0;
        overflow-wrap: anywhere;
    }

    #checkout-page .checkout-money {
        min-width: 0;
        overflow-wrap: anywhere;
        font-variant-numeric: tabular-nums;
    }

    #checkout-page fieldset {
        min-width: 0;
    }

    #checkout-page .checkout-choice {
        min-width: 0;
        min-height: 44px;
    }

    #checkout-page .checkout-choice:has(input:checked) {
        border-color: #2563eb;
        background-color: #eff6ff;
    }

    #checkout-page .checkout-choice:has(input:focus-visible) {
        outline: 2px solid #2563eb;
        outline-offset: 3px;
    }

    #checkout-page .checkout-choice:has(input:disabled) {
        cursor: not-allowed;
        background-color: #f1f5f9;
    }

    #checkout-page :is(a, button):focus-visible {
        outline: 2px solid #2563eb;
        outline-offset: 3px;
    }

    #checkout-submit-spinner {
        display: none;
    }

    #checkout-submit[data-submitting="true"]
    #checkout-submit-spinner {
        display: inline-flex;
        animation: checkout-spin 0.8s linear infinite;
    }

    #checkout-submit[data-submitting="true"]
    #checkout-submit-icon {
        display: none;
    }

    @keyframes checkout-spin {
        to {
            transform: rotate(360deg);
        }
    }

    @media (min-width: 1280px) and (min-height: 850px) {
        #checkout-summary-column[data-sticky="true"] {
            position: sticky;
            top: 9rem;
        }
    }

    @media (prefers-reduced-motion: reduce) {
        #checkout-page *,
        #checkout-page *::before,
        #checkout-page *::after {
            animation-duration: 0.01ms !important;
            transition-duration: 0.01ms !important;
        }
    }
</style>

<div
    id="checkout-page"
    class="mx-auto w-full max-w-7xl space-y-5 px-3 py-5 sm:space-y-6 sm:px-6 sm:py-8 lg:px-8 lg:py-10"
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
            href="/cart"
            class="inline-flex min-h-11 items-center hover:text-blue-600"
        >
            Giỏ hàng
        </a>

        <span aria-hidden="true">/</span>

        <span
            aria-current="page"
            class="font-medium text-slate-900"
        >
            Thanh toán
        </span>

    </nav>

    <!-- Checkout Progress -->

    <nav
        aria-label="Tiến trình đặt hàng"
        class="min-w-0 rounded-2xl border border-slate-200 bg-white p-3 shadow-sm sm:p-5"
    >

        <ol class="grid grid-cols-3 gap-1 text-center sm:gap-4">

            <!-- Step 1 -->

            <li class="min-w-0">

                <a
                    href="/cart"
                    class="flex min-h-11 flex-col items-center justify-center gap-2 rounded-lg p-1 text-emerald-700 hover:bg-emerald-50"
                >

                    <span class="flex h-9 w-9 items-center justify-center rounded-full bg-emerald-100 sm:h-11 sm:w-11">
                        <?= $icon('check') ?>
                    </span>

                    <span class="checkout-wrap text-xs font-semibold sm:text-sm">
                        Giỏ hàng
                    </span>

                    <span class="hidden text-xs text-emerald-600 sm:block">
                        Đã hoàn thành
                    </span>

                </a>

            </li>

            <!-- Step 2 -->

            <li
                aria-current="step"
                class="min-w-0 rounded-lg bg-blue-50 p-1"
            >

                <div class="flex flex-col items-center gap-2 text-blue-700">

                    <span class="flex h-9 w-9 items-center justify-center rounded-full bg-blue-600 text-white sm:h-11 sm:w-11">
                        <?= $icon('card') ?>
                    </span>

                    <span class="checkout-wrap text-xs font-bold sm:text-sm">
                        Thanh toán
                    </span>

                    <span class="hidden text-xs text-blue-600 sm:block">
                        Đang thực hiện
                    </span>

                </div>

            </li>

            <!-- Step 3 -->

            <li class="min-w-0 p-1">

                <div class="flex flex-col items-center gap-2 text-slate-500">

                    <span class="flex h-9 w-9 items-center justify-center rounded-full bg-slate-100 sm:h-11 sm:w-11">
                        <?= $icon('box') ?>
                    </span>

                    <span class="checkout-wrap text-xs font-semibold sm:text-sm">
                        Hoàn tất
                    </span>

                    <span class="hidden text-xs text-slate-500 sm:block">
                        Chờ xử lý
                    </span>

                </div>

            </li>

        </ol>

    </nav>

    <!-- Page Heading -->

    <header class="min-w-0">

        <h1
            id="checkout-title"
            class="checkout-wrap text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl"
        >
            Thanh toán
        </h1>

        <p class="mt-2 text-sm leading-relaxed text-slate-500">
            Kiểm tra địa chỉ nhận hàng, phương thức
            thanh toán và thông tin đơn hàng trước
            khi xác nhận.
        </p>

    </header>

    <!-- Checkout Form -->

    <form
        id="checkout-form"
        action="/checkout/place-order"
        method="POST"
        class="min-w-0"
    >

        <?= Csrf::field() ?>

        <div class="grid min-w-0 items-start gap-5 lg:grid-cols-[minmax(0,1fr)_340px] xl:grid-cols-[minmax(0,1fr)_400px] xl:gap-6">

            <!-- Left Column -->

            <div class="min-w-0 space-y-5 sm:space-y-6">

                <!-- Shipping Address -->

                <section
                    id="checkout-addresses"
                    aria-labelledby="checkout-address-heading"
                    class="min-w-0 rounded-2xl border border-slate-200 bg-white p-3 shadow-sm sm:p-6"
                >

                    <div class="mb-4 flex min-w-0 items-start gap-3 sm:mb-5">

                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-600 sm:h-12 sm:w-12">

                            <?= $icon('location') ?>

                        </span>

                        <div class="min-w-0">

                            <h2
                                id="checkout-address-heading"
                                class="checkout-wrap text-base font-bold text-slate-900 sm:text-lg"
                            >
                                Địa chỉ nhận hàng
                            </h2>

                            <p class="mt-1 text-xs leading-relaxed text-slate-500 sm:text-sm">
                                Chọn địa chỉ giao hàng của bạn.
                            </p>

                        </div>

                    </div>

                    <?php if (!$hasAddress || $addresses === []): ?>

                        <div
                            id="checkout-no-address"
                            role="alert"
                            class="flex min-w-0 items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 p-3 text-sm text-amber-800 sm:p-4"
                        >

                            <?= $icon('alert') ?>

                            <div class="min-w-0">

                                <p class="font-semibold">
                                    Chưa có địa chỉ nhận hàng
                                </p>

                                <p class="mt-1 leading-relaxed">
                                    Vui lòng thêm địa chỉ
                                    trước khi đặt hàng.
                                </p>

                            </div>

                        </div>

                    <?php else: ?>

                        <fieldset class="min-w-0 space-y-3">

                            <legend class="sr-only">
                                Chọn địa chỉ nhận hàng
                            </legend>

                            <?php foreach ($addresses as $address): ?>

                                <?php

                                $addressId = (int) $address['id'];

                                ?>

                                <label
                                    for="checkout-address-<?= $e($addressId) ?>"
                                    class="checkout-choice flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 p-3 transition-colors hover:border-blue-400 sm:p-4"
                                >

                                    <input
                                        id="checkout-address-<?= $e($addressId) ?>"
                                        type="radio"
                                        name="address_id"
                                        value="<?= $e($addressId) ?>"
                                        class="mt-1 h-5 w-5 shrink-0 accent-blue-600"
                                        required
                                        <?= $selectedAddress === $addressId ? 'checked' : '' ?>
                                    >

                                    <span class="min-w-0 flex-1">

                                        <span class="checkout-wrap block text-sm font-bold text-slate-900 sm:text-base">

                                            <?= $e($address['recipient'] ?? '') ?>

                                        </span>

                                        <span class="checkout-wrap mt-1 block text-sm text-slate-600">

                                            <?= $e($address['phone'] ?? '') ?>

                                        </span>

                                        <span class="checkout-wrap mt-2 block text-sm leading-relaxed text-slate-600">

                                            <?= $e($address['address'] ?? '') ?>

                                        </span>

                                    </span>

                                </label>

                            <?php endforeach; ?>

                        </fieldset>

                    <?php endif; ?>

                    <a
                        href="/addresses/create?return_to=checkout"
                        class="mt-4 inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-xl border border-blue-200 px-3 py-2.5 text-center text-sm font-semibold text-blue-600 transition-colors hover:bg-blue-50 sm:w-auto sm:px-4"
                    >

                        <?= $icon('plus') ?>

                        <span class="min-w-0">
                            Thêm địa chỉ mới
                        </span>

                    </a>

                </section>

                <!-- Payment Methods -->

                <section
                    id="checkout-payment-methods"
                    aria-labelledby="checkout-payment-heading"
                    class="min-w-0 rounded-2xl border border-slate-200 bg-white p-3 shadow-sm sm:p-6"
                >

                    <div class="mb-4 flex min-w-0 items-start gap-3 sm:mb-5">

                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-600 sm:h-12 sm:w-12">

                            <?= $icon('card') ?>

                        </span>

                        <div class="min-w-0">

                            <h2
                                id="checkout-payment-heading"
                                class="checkout-wrap text-base font-bold text-slate-900 sm:text-lg"
                            >
                                Phương thức thanh toán
                            </h2>

                            <p class="mt-1 text-xs leading-relaxed text-slate-500 sm:text-sm">
                                Chọn phương thức phù hợp với bạn.
                            </p>

                        </div>

                    </div>

                    <fieldset class="min-w-0 space-y-3">

                        <legend class="sr-only">
                            Chọn phương thức thanh toán
                        </legend>

                        <?php foreach ($paymentMethods as $method): ?>

                            <?php

                            $methodValue = (string) (
                                $method['value'] ?? ''
                            );

                            if (!in_array(
                                $methodValue,
                                ['cod', 'vnpay'],
                                true
                            )) {
                                continue;
                            }

                            $isVnpay = $methodValue === 'vnpay';

                            $methodDisabled = $isVnpay
                                && $total <= 0;

                            ?>

                            <label
                                for="checkout-method-<?= $e($methodValue) ?>"
                                class="checkout-choice flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 p-3 transition-colors hover:border-blue-400 sm:p-4"
                            >

                                <input
                                    id="checkout-method-<?= $e($methodValue) ?>"
                                    type="radio"
                                    name="payment_method"
                                    value="<?= $e($methodValue) ?>"
                                    class="mt-1 h-5 w-5 shrink-0 accent-blue-600"
                                    required
                                    <?= $selectedMethod === $methodValue ? 'checked' : '' ?>
                                    <?= $methodDisabled ? 'disabled' : '' ?>
                                >

                                <span class="min-w-0 flex-1">

                                    <span class="flex min-w-0 flex-wrap items-center gap-2">

                                        <span class="checkout-wrap text-sm font-semibold text-slate-900 sm:text-base">

                                            <?= $e($method['label'] ?? '') ?>

                                        </span>

                                        <span class="shrink-0 rounded-md border border-blue-200 bg-white px-2 py-1 text-xs font-bold text-blue-700">

                                            <?= $isVnpay ? 'VNPay' : 'COD' ?>

                                        </span>

                                    </span>

                                    <span class="checkout-wrap mt-2 block text-sm leading-relaxed text-slate-600">

                                        <?php if ($methodDisabled): ?>

                                            VNPay không hỗ trợ
                                            đơn hàng 0 đồng.

                                        <?php elseif ($isVnpay): ?>

                                            Thanh toán trực tuyến
                                            qua VNPay Sandbox.

                                        <?php else: ?>

                                            Thanh toán khi nhận
                                            được hàng.

                                        <?php endif; ?>

                                    </span>

                                </span>

                            </label>

                        <?php endforeach; ?>

                    </fieldset>

                    <?php if ($availableMethods === []): ?>

                        <p
                            role="alert"
                            class="mt-4 text-sm text-red-600"
                        >
                            Không có phương thức thanh toán
                            khả dụng.
                        </p>

                    <?php endif; ?>

                </section>

                <!-- Checkout Notice -->

                <div class="flex min-w-0 items-start gap-3 rounded-xl border border-blue-200 bg-blue-50 p-3 text-sm text-blue-800 sm:p-4">

                    <?= $icon('info') ?>

                    <div class="min-w-0">

                        <p class="font-semibold">
                            Lưu ý khi đặt hàng
                        </p>

                        <p class="mt-1 leading-relaxed">
                            Giá bán, tồn kho và mã giảm giá
                            sẽ được hệ thống kiểm tra lại
                            trước khi tạo đơn hàng.
                        </p>

                    </div>

                </div>

                <!-- Back To Cart -->

                <a
                    href="/cart"
                    class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2 text-center text-sm font-semibold text-blue-600 hover:bg-blue-50 sm:w-auto"
                >

                    <?= $icon('arrow-left') ?>

                    Quay lại giỏ hàng

                </a>

            </div>

            <!-- Right Column -->

            <aside
                id="checkout-summary-column"
                aria-label="Tóm tắt đơn hàng"
                class="min-w-0"
            >

                <section
                    id="checkout-summary"
                    aria-labelledby="checkout-summary-heading"
                    class="min-w-0 rounded-2xl border border-slate-200 bg-white p-3 shadow-sm sm:p-6 lg:p-4 xl:p-6"
                >

                    <div class="flex min-w-0 items-start gap-3">

                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-600">

                            <?= $icon('cart') ?>

                        </span>

                        <div class="min-w-0">

                            <h2
                                id="checkout-summary-heading"
                                class="checkout-wrap text-base font-bold text-slate-900 sm:text-lg"
                            >
                                Đơn hàng của bạn
                            </h2>

                            <p class="mt-1 text-sm text-slate-500">

                                <?= $e($cart['total_quantity'] ?? 0) ?>

                                sản phẩm

                            </p>

                        </div>

                    </div>

                    <!-- Product List -->

                    <?php if ($items === []): ?>

                        <div class="mt-4 rounded-xl bg-slate-50 p-4 text-center text-sm text-slate-500">

                            Không có sản phẩm trong đơn hàng.

                        </div>

                    <?php else: ?>

                        <div
                            id="checkout-product-list"
                            class="mt-4 min-w-0 divide-y divide-slate-100"
                        >

                            <?php foreach ($items as $item): ?>

                                <article class="flex min-w-0 items-start gap-3 py-4">

                                    <!-- Product Placeholder -->

                                    <div class="flex h-16 w-12 shrink-0 items-center justify-center rounded-lg border border-slate-100 bg-slate-50 text-slate-400 sm:h-20 sm:w-16">

                                        <?= $icon('phone') ?>

                                    </div>

                                    <!-- Product Information -->

                                    <div class="min-w-0 flex-1">

                                        <h3 class="checkout-wrap text-sm font-semibold leading-snug text-slate-900">

                                            <?= $e($item['product_name'] ?? '') ?>

                                        </h3>

                                        <div class="mt-2 flex min-w-0 flex-wrap gap-1.5">

                                            <?php if (!empty($item['storage'])): ?>

                                                <span class="checkout-wrap max-w-full rounded-md bg-slate-100 px-2 py-1 text-xs text-slate-600">

                                                    <?= $e($item['storage']) ?>

                                                </span>

                                            <?php endif; ?>

                                            <?php if (!empty($item['color'])): ?>

                                                <span class="checkout-wrap max-w-full rounded-md bg-slate-100 px-2 py-1 text-xs text-slate-600">

                                                    <?= $e($item['color']) ?>

                                                </span>

                                            <?php endif; ?>

                                        </div>

                                        <p class="mt-2 text-xs text-slate-500">

                                            Số lượng:
                                            <?= $e($item['quantity'] ?? 0) ?>

                                        </p>

                                        <p class="checkout-money mt-2 text-sm font-bold text-red-600">

                                            <?= $e($money(
                                                (int) ($item['line_total'] ?? 0)
                                            )) ?>

                                        </p>

                                    </div>

                                </article>

                            <?php endforeach; ?>

                        </div>

                    <?php endif; ?>

                    <!-- Applied Coupon -->

                    <?php if (is_string($couponCode) && $couponCode !== ''): ?>

                        <div class="my-4 flex min-w-0 items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-emerald-700">

                            <?= $icon('ticket') ?>

                            <div class="min-w-0">

                                <p class="text-xs font-medium">
                                    Mã giảm giá đã áp dụng
                                </p>

                                <p class="checkout-wrap mt-1 text-sm font-bold">

                                    <?= $e($couponCode) ?>

                                </p>

                            </div>

                        </div>

                    <?php endif; ?>

                    <!-- Pricing Summary -->

                    <dl class="space-y-4 border-t border-slate-200 py-5 text-sm">

                        <div class="grid min-w-0 grid-cols-[minmax(0,1fr)_minmax(0,1.4fr)] gap-3">

                            <dt class="text-slate-500">
                                Tạm tính
                            </dt>

                            <dd class="checkout-money text-right font-semibold text-slate-900">

                                <?= $e($money($subtotal)) ?>

                            </dd>

                        </div>

                        <div class="grid min-w-0 grid-cols-[minmax(0,1fr)_minmax(0,1.4fr)] gap-3">

                            <dt class="text-slate-500">
                                Giảm giá
                            </dt>

                            <dd class="checkout-money text-right font-semibold text-emerald-700">

                                -<?= $e($money($discount)) ?>

                            </dd>

                        </div>

                    </dl>

                    <!-- Grand Total -->

                    <div class="grid min-w-0 gap-2 border-t border-slate-200 pt-5">

                        <span class="font-bold text-slate-900">
                            Tổng thanh toán
                        </span>

                        <span
                            id="checkout-total"
                            class="checkout-money text-right text-2xl font-bold text-red-600 sm:text-3xl"
                        >

                            <?= $e($money($total)) ?>

                        </span>

                    </div>

                    <!-- Submit Button -->

                    <button
                        id="checkout-submit"
                        type="submit"
                        data-submitting="false"
                        class="mt-6 flex min-h-12 w-full items-center justify-center gap-2 rounded-xl bg-blue-600 px-3 py-3.5 text-center text-base font-bold text-white transition-colors hover:bg-blue-700 disabled:cursor-not-allowed disabled:bg-slate-300 disabled:text-slate-600"
                        <?= !$canSubmit ? 'disabled' : '' ?>
                    >

                        <span
                            id="checkout-submit-icon"
                            class="inline-flex shrink-0"
                        >

                            <?= $icon('lock') ?>

                        </span>

                        <span
                            id="checkout-submit-spinner"
                            class="shrink-0"
                            aria-hidden="true"
                        >

                            <?= $icon('loader') ?>

                        </span>

                        <span
                            id="checkout-submit-text"
                            class="checkout-wrap"
                        >
                            Đặt hàng ngay
                        </span>

                    </button>

                    <p
                        id="checkout-submit-status"
                        role="status"
                        aria-live="polite"
                        class="sr-only"
                    ></p>

                    <!-- Disabled Checkout Notice -->

                    <?php if (!$canSubmit): ?>

                        <div
                            role="alert"
                            class="mt-3 rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm leading-relaxed text-amber-800"
                        >

                            <?php if (!$hasAddress || $selectedAddress <= 0): ?>

                                Vui lòng thêm địa chỉ
                                nhận hàng trước khi đặt hàng.

                            <?php elseif ($availableMethods === []): ?>

                                Không có phương thức
                                thanh toán khả dụng.

                            <?php else: ?>

                                Đơn hàng chưa đủ điều kiện
                                thanh toán. Vui lòng kiểm tra
                                lại giỏ hàng.

                            <?php endif; ?>

                        </div>

                    <?php endif; ?>

                    <p class="mt-4 text-center text-xs leading-relaxed text-slate-500">

                        Vui lòng kiểm tra kỹ thông tin
                        trước khi xác nhận đặt hàng.

                    </p>

                </section>

                <!-- Security Notice -->

                <section class="mt-4 flex min-w-0 items-start gap-3 rounded-xl border border-slate-200 bg-white p-3 sm:p-4">

                    <span class="shrink-0 text-emerald-600">

                        <?= $icon('shield') ?>

                    </span>

                    <div class="min-w-0">

                        <h3 class="text-sm font-semibold text-slate-900">
                            Xác nhận đơn hàng
                        </h3>

                        <p class="mt-1 text-xs leading-relaxed text-slate-500">
                            Hệ thống kiểm tra lại thông tin
                            đơn hàng trước khi lưu dữ liệu
                            và cập nhật tồn kho.
                        </p>

                    </div>

                </section>

            </aside>

        </div>

    </form>

</div>

<script>
(() => {
    'use strict';

    const page = document.getElementById(
        'checkout-page'
    );

    const form = document.getElementById(
        'checkout-form'
    );

    const button = document.getElementById(
        'checkout-submit'
    );

    const buttonText = document.getElementById(
        'checkout-submit-text'
    );

    const status = document.getElementById(
        'checkout-submit-status'
    );

    const summaryColumn = document.getElementById(
        'checkout-summary-column'
    );

    if (
        !page
        || !form
        || !button
        || !buttonText
    ) {
        return;
    }

    /*
    |--------------------------------------------------------------------------
    | 01. Sticky Summary
    |--------------------------------------------------------------------------
    */

    const updateStickySummary = () => {
        if (!summaryColumn) {
            return;
        }

        const viewportHeight = window.innerHeight;

        const viewportWidth = window.innerWidth;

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
    | 02. Checkout Submission State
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

        buttonText.textContent = value
            ? 'Đang xử lý...'
            : 'Đặt hàng ngay';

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
                ? 'Đang gửi yêu cầu đặt hàng. Vui lòng chờ.'
                : '';
        }
    };

    /*
    |--------------------------------------------------------------------------
    | 03. Prevent Repeated Submission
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

        const address = form.querySelector(
            'input[name="address_id"]:checked'
        );

        const method = form.querySelector(
            'input[name="payment_method"]:checked'
        );

        if (
            !address
            || address.disabled
            || !method
            || method.disabled
        ) {
            event.preventDefault();

            if (status) {
                status.textContent =
                    'Vui lòng chọn địa chỉ và phương thức thanh toán hợp lệ.';
            }

            return;
        }

        if (
            !['cod', 'vnpay'].includes(
                method.value
            )
        ) {
            event.preventDefault();
            return;
        }

        setSubmitting(true);
    });

    /*
    |--------------------------------------------------------------------------
    | 04. Restore Page State
    |--------------------------------------------------------------------------
    */

    window.addEventListener('pageshow', () => {
        setSubmitting(false);

        updateStickySummary();
    });
})();
</script>
