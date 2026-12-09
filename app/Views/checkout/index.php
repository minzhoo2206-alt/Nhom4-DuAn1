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

$addressIds = array_map(
    static fn (array $address): int =>
        (int) $address['id'],
    $addresses
);

$selectedAddress = (int) ($old['address_id'] ?? 0);

if (!in_array($selectedAddress, $addressIds, true)) {
    $selectedAddress = $addressIds[0] ?? 0;
}

$selectedMethod = $old['payment_method'] ?? 'cod';

if (
    !in_array($selectedMethod, ['cod', 'vnpay'], true)
    || ($selectedMethod === 'vnpay' && $total <= 0)
) {
    $selectedMethod = 'cod';
}

$canSubmit = $canPlaceOrder
    && $hasAddress
    && $selectedAddress > 0
    && $items !== []
    && $total >= 0;

/*
|--------------------------------------------------------------------------
| 02. View Helpers
|--------------------------------------------------------------------------
*/

$e = static fn (mixed $value): string =>
    View::escape($value);

$money = static fn (int $amount): string =>
    number_format($amount, 0, ',', '.') . ' ₫';

?>

<div class="space-y-6">

    <!-- Breadcrumb -->
    <nav
        aria-label="Đường dẫn"
        class="flex flex-wrap items-center gap-2 text-sm text-slate-500"
    >
        <a href="/" class="hover:text-blue-600">
            Trang chủ
        </a>

        <span>/</span>

        <a href="/cart" class="hover:text-blue-600">
            Giỏ hàng
        </a>

        <span>/</span>

        <span
            aria-current="page"
            class="font-medium text-slate-900"
        >
            Thanh toán
        </span>
    </nav>

    <!-- Checkout progress -->
    <div class="grid grid-cols-3 rounded-xl border border-slate-200 bg-white p-4 text-center text-xs font-semibold sm:text-sm">

        <a
            href="/cart"
            class="text-emerald-600"
        >
            1. Giỏ hàng
        </a>

        <span
            aria-current="step"
            class="text-blue-600"
        >
            2. Thanh toán
        </span>

        <span class="text-slate-400">
            3. Hoàn tất
        </span>

    </div>

    <!-- Heading -->
    <div>
        <h1
            id="checkout-title"
            class="text-2xl font-bold text-slate-900 sm:text-3xl"
        >
            Thanh toán
        </h1>

        <p class="mt-2 text-sm text-slate-500">
            Kiểm tra thông tin trước khi đặt hàng.
        </p>
    </div>

    <!-- Checkout form -->
    <form
        id="checkout-form"
        action="/checkout/place-order"
        method="POST"
    >

        <?= Csrf::field() ?>

        <div class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_380px]">

            <div class="min-w-0 space-y-6">

                <!-- Shipping address -->
                <section
                    id="checkout-addresses"
                    class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"
                >

                    <div class="mb-5 flex items-center gap-3">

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

                    <?php if (!$hasAddress || $addresses === []): ?>

                        <div
                            id="checkout-no-address"
                            class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800"
                        >
                            Bạn chưa có địa chỉ nhận hàng.
                            Vui lòng thêm địa chỉ trước khi đặt hàng.
                        </div>

                    <?php else: ?>

                        <fieldset class="space-y-3">

                            <legend class="sr-only">
                                Chọn địa chỉ nhận hàng
                            </legend>

                            <?php foreach ($addresses as $address): ?>

                                <?php $addressId = (int) $address['id']; ?>

                                <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 p-4 transition hover:border-blue-400 has-checked:border-blue-600 has-checked:bg-blue-50">

                                    <input
                                        type="radio"
                                        name="address_id"
                                        value="<?= $e($addressId) ?>"
                                        class="mt-1 h-4 w-4 shrink-0 accent-blue-600"
                                        required
                                        <?= $selectedAddress === $addressId ? 'checked' : '' ?>
                                    >

                                    <span class="min-w-0 flex-1">

                                        <span class="block break-words font-bold text-slate-900">
                                            <?= $e($address['recipient'] ?? '') ?>
                                        </span>

                                        <span class="mt-1 block text-sm text-slate-600">
                                            <?= $e($address['phone'] ?? '') ?>
                                        </span>

                                        <span class="mt-2 block break-words text-sm leading-relaxed text-slate-600">
                                            <?= $e($address['address'] ?? '') ?>
                                        </span>

                                    </span>

                                </label>

                            <?php endforeach; ?>

                        </fieldset>

                    <?php endif; ?>

                    <a
                        href="/addresses/create?return_to=checkout"
                        class="mt-4 inline-flex items-center gap-2 rounded-lg border border-blue-200 px-4 py-2.5 text-sm font-semibold text-blue-600 hover:bg-blue-50"
                    >

                        <svg
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                            class="h-4 w-4"
                            aria-hidden="true"
                        >
                            <path d="M12 5v14M5 12h14"/>
                        </svg>

                        Thêm địa chỉ mới

                    </a>

                </section>

                <!-- Payment methods -->
                <section
                    id="checkout-payment-methods"
                    class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"
                >

                    <div class="mb-5 flex items-center gap-3">

                        <svg
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.8"
                            class="h-6 w-6 text-blue-600"
                            aria-hidden="true"
                        >
                            <rect x="2" y="4" width="20" height="16" rx="3"/>
                            <path d="M2 9h20M6 15h4"/>
                        </svg>

                        <h2 class="text-lg font-bold text-slate-900">
                            Phương thức thanh toán
                        </h2>

                    </div>

                    <fieldset class="space-y-3">

                        <legend class="sr-only">
                            Chọn phương thức thanh toán
                        </legend>

                        <?php foreach ($paymentMethods as $method): ?>

                            <?php

                            $methodValue = (string) $method['value'];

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

                            <label class="flex items-start gap-3 rounded-xl border border-slate-200 p-4 has-checked:border-blue-600 has-checked:bg-blue-50 has-disabled:bg-slate-100 has-disabled:opacity-60">

                                <input
                                    type="radio"
                                    name="payment_method"
                                    value="<?= $e($methodValue) ?>"
                                    class="mt-1 h-4 w-4 shrink-0 accent-blue-600"
                                    required
                                    <?= $selectedMethod === $methodValue ? 'checked' : '' ?>
                                    <?= $methodDisabled ? 'disabled' : '' ?>
                                >

                                <span class="min-w-0 flex-1">

                                    <span class="block font-semibold text-slate-900">
                                        <?= $e($method['label']) ?>
                                    </span>

                                    <span class="mt-1 block text-sm leading-relaxed text-slate-500">

                                        <?php if ($methodDisabled): ?>

                                            VNPay không hỗ trợ đơn hàng 0 đồng.

                                        <?php elseif ($isVnpay): ?>

                                            Thanh toán trực tuyến qua VNPay Sandbox.

                                        <?php else: ?>

                                            Thanh toán khi nhận được hàng.

                                        <?php endif; ?>

                                    </span>

                                </span>

                                <span class="shrink-0 rounded-lg border border-blue-200 bg-white px-3 py-2 text-xs font-bold text-blue-700">

                                    <?= $isVnpay ? 'VNPay' : 'COD' ?>

                                </span>

                            </label>

                        <?php endforeach; ?>

                    </fieldset>

                </section>

                <!-- Checkout notice -->
                <div class="rounded-xl border border-blue-200 bg-blue-50 p-4 text-sm leading-relaxed text-blue-800">

                    Giá bán, tồn kho và mã giảm giá
                    sẽ được hệ thống kiểm tra lại
                    trước khi tạo đơn hàng.

                </div>

                <a
                    href="/cart"
                    class="inline-flex items-center gap-2 text-sm font-semibold text-blue-600 hover:underline"
                >

                    <svg
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        class="h-4 w-4"
                        aria-hidden="true"
                    >
                        <path d="m12 19-7-7 7-7M5 12h14"/>
                    </svg>

                    Quay lại giỏ hàng

                </a>

            </div>

            <!-- Order summary -->
            <aside class="min-w-0 lg:sticky lg:top-36">

                <section
                    id="checkout-summary"
                    class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"
                >

                    <h2 class="text-lg font-bold text-slate-900">
                        Đơn hàng của bạn
                    </h2>

                    <p class="mt-1 text-sm text-slate-500">
                        <?= $e($cart['total_quantity'] ?? 0) ?>
                        sản phẩm
                    </p>

                    <!-- Products -->
                    <div class="mt-4 divide-y divide-slate-100">

                        <?php foreach ($items as $item): ?>

                            <article class="flex items-start gap-3 py-4">

                                <div class="flex h-16 w-14 shrink-0 items-center justify-center rounded-lg bg-slate-100">

                                    <svg
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="1.5"
                                        class="h-8 w-8 text-slate-400"
                                        aria-hidden="true"
                                    >
                                        <rect x="6" y="2" width="12" height="20" rx="2"/>
                                        <path d="M11 18h2"/>
                                    </svg>

                                </div>

                                <div class="min-w-0 flex-1">

                                    <h3 class="break-words text-sm font-semibold text-slate-900">

                                        <?= $e($item['product_name'] ?? '') ?>

                                    </h3>

                                    <p class="mt-1 break-words text-xs text-slate-500">

                                        <?= $e($item['storage'] ?? '') ?>
                                        ·
                                        <?= $e($item['color'] ?? '') ?>

                                    </p>

                                    <p class="mt-1 text-xs text-slate-500">

                                        SL:
                                        <?= $e($item['quantity'] ?? 0) ?>

                                    </p>

                                    <p class="mt-2 break-all text-sm font-bold text-red-600">

                                        <?= $e($money(
                                            (int) ($item['line_total'] ?? 0)
                                        )) ?>

                                    </p>

                                </div>

                            </article>

                        <?php endforeach; ?>

                    </div>

                    <!-- Coupon -->
                    <?php if (is_string($couponCode) && $couponCode !== ''): ?>

                        <div class="my-4 rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-700">

                            Mã giảm giá:

                            <strong class="break-all">
                                <?= $e($couponCode) ?>
                            </strong>

                        </div>

                    <?php endif; ?>

                    <!-- Pricing -->
                    <dl class="space-y-4 border-t border-slate-200 py-5 text-sm">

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
                            Tổng thanh toán
                        </span>

                        <span
                            id="checkout-total"
                            class="break-all text-right text-xl font-bold text-red-600"
                        >
                            <?= $e($money($total)) ?>
                        </span>

                    </div>

                    <!-- Submit -->
                    <button
                        id="checkout-submit"
                        type="submit"
                        class="mt-6 flex w-full items-center justify-center gap-2 rounded-xl bg-blue-600 px-4 py-3.5 font-bold text-white transition hover:bg-blue-700 disabled:cursor-not-allowed disabled:bg-slate-300 disabled:text-slate-500"
                        <?= !$canSubmit ? 'disabled' : '' ?>
                    >

                        <svg
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.8"
                            class="h-5 w-5"
                            aria-hidden="true"
                        >
                            <rect x="4" y="10" width="16" height="12" rx="2"/>
                            <path d="M8 10V6a4 4 0 0 1 8 0v4"/>
                        </svg>

                        <span id="checkout-submit-text">
                            Đặt hàng ngay
                        </span>

                    </button>

                    <?php if (!$canSubmit): ?>

                        <p class="mt-3 text-center text-sm text-red-600">

                            <?php if (!$hasAddress): ?>

                                Vui lòng thêm địa chỉ nhận hàng.

                            <?php else: ?>

                                Đơn hàng chưa đủ điều kiện thanh toán.

                            <?php endif; ?>

                        </p>

                    <?php endif; ?>

                    <p class="mt-4 text-center text-xs leading-relaxed text-slate-500">

                        Vui lòng kiểm tra kỹ thông tin
                        trước khi xác nhận đặt hàng.

                    </p>

                </section>

            </aside>

        </div>

    </form>

</div>

<script>
(() => {
    'use strict';

    const form = document.getElementById('checkout-form');

    const button = document.getElementById('checkout-submit');

    const buttonText = document.getElementById(
        'checkout-submit-text'
    );

    if (!form || !button || !buttonText) {
        return;
    }

    const initiallyDisabled = button.disabled;

    let submitting = false;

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

        submitting = true;

        button.disabled = true;

        buttonText.textContent = 'Đang xử lý...';

        form.setAttribute('aria-busy', 'true');
    });

    window.addEventListener('pageshow', () => {
        submitting = false;

        button.disabled = initiallyDisabled;

        buttonText.textContent = 'Đặt hàng ngay';

        form.removeAttribute('aria-busy');
    });
})();
</script>
