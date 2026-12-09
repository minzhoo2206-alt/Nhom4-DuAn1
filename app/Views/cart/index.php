<?php

declare(strict_types=1);

use App\Core\View;
use App\Models\CartItem;

/** @var array $cart */
/** @var array<int, int> $pendingItems */

$pendingItems = $pendingItems ?? [];

/*
|--------------------------------------------------------------------------
| 01. View Helpers
|--------------------------------------------------------------------------
*/

$e = static fn (mixed $value): string =>
    View::escape($value);

$money = static fn (int $amount): string =>
    number_format($amount, 0, ',', '.') . ' ₫';

$csrfField = static fn (): string =>
    '<input type="hidden" name="_token" value="'
    . \App\Core\Csrf::field()
    . '">';

$imageUrl = static function (?string $path): ?string {
    if (
        $path === null
        || !preg_match(
            '#\Auploads/products/[a-f0-9]{32}\.(jpg|png|webp)\z#',
            $path
        )
    ) {
        return null;
    }

    $file = dirname(__DIR__, 3)
        . '/public/'
        . $path;

    return is_file($file)
        ? '/' . $path
        : null;
};

/*
|--------------------------------------------------------------------------
| 02. SVG Icons
|--------------------------------------------------------------------------
*/

$icon = static function (string $name): string {
    $paths = [
        'cart' =>
            '<circle cx="9" cy="21" r="1"/>'
            . '<circle cx="20" cy="21" r="1"/>'
            . '<path d="M1 1h4l2.7 13.4a2 2 0 0 0 2 1.6h9.7a2 2 0 0 0 2-1.6L23 6H6"/>',

        'phone' =>
            '<rect x="6" y="2" width="12" height="20" rx="2"/>'
            . '<path d="M11 18h2"/>',

        'trash' =>
            '<path d="M3 6h18M8 6V3h8v3M5 6l1 15h12l1-15M10 10v7M14 10v7"/>',

        'minus' =>
            '<path d="M5 12h14"/>',

        'plus' =>
            '<path d="M12 5v14M5 12h14"/>',

        'arrow-left' =>
            '<path d="m12 19-7-7 7-7M5 12h14"/>',

        'arrow-right' =>
            '<path d="m12 5 7 7-7 7M5 12h14"/>',

        'ticket' =>
            '<path d="M3 8V4h18v4a4 4 0 0 0 0 8v4H3v-4a4 4 0 0 0 0-8Z"/>'
            . '<path d="M13 5v2m0 3v2m0 3v2"/>',

        'shield' =>
            '<path d="m12 22 7-4V5l-7-3-7 3v13Z"/>'
            . '<path d="m9 12 2 2 4-4"/>',

        'alert' =>
            '<path d="M10.3 3.9 2.5 18a2 2 0 0 0 1.7 3h15.6a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/>'
            . '<path d="M12 9v4m0 4h.01"/>',

        'check' =>
            '<path d="m5 12 4 4L19 6"/>',

        'refresh' =>
            '<path d="M20 7v5h-5M4 17v-5h5"/>'
            . '<path d="M5 8a8 8 0 0 1 13-3l2 7M4 12l2 7a8 8 0 0 0 13-3"/>',

        'user' =>
            '<circle cx="12" cy="8" r="4"/>'
            . '<path d="M4 22v-2a8 8 0 0 1 16 0v2"/>',
    ];

    return '<svg xmlns="http://www.w3.org/2000/svg"'
        . ' viewBox="0 0 24 24"'
        . ' fill="none" stroke="currentColor"'
        . ' stroke-width="1.8"'
        . ' stroke-linecap="round"'
        . ' stroke-linejoin="round"'
        . ' class="h-5 w-5 shrink-0"'
        . ' aria-hidden="true">'
        . ($paths[$name] ?? '')
        . '</svg>';
};

/*
|--------------------------------------------------------------------------
| 03. Cart Presentation State
|--------------------------------------------------------------------------
*/

/** @var array<string, mixed> $cart */
$items = $cart['items'];

$isGuest = $cart['is_guest'];

$isEmpty = $cart['is_empty'];

$canCheckout = $cart['can_checkout'];

$pendingMerge = $cart['pending_merge'];

$amountValid = $cart['amount_valid'];

$unavailableCount = $cart['unavailable_count'];

$couponCode = $cart['coupon_code'];

$couponValidation = $cart['coupon_validation'];

$couponInvalid = $couponValidation !== null
    && !$couponValidation['valid'];

$canApplyCoupon = !$isEmpty
    && $amountValid
    && $unavailableCount === 0;

?>

<div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8 lg:py-10">

    <!-- Breadcrumb -->
    <nav
        aria-label="Đường dẫn"
        class="mb-6 flex flex-wrap items-center gap-2 text-sm text-slate-500"
    >
        <a href="/" class="hover:text-blue-600">
            Trang chủ
        </a>

        <span aria-hidden="true">/</span>

        <span class="font-medium text-slate-900" aria-current="page">
            Giỏ hàng
        </span>
    </nav>

    <!-- Page heading -->
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">

        <div>
            <h1
                id="cart-title"
                class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl"
            >
                Giỏ hàng của bạn
            </h1>

            <p class="mt-2 text-sm text-slate-500">
                <?= $e($cart['item_count']) ?> dòng sản phẩm
                ·
                <?= $e($cart['total_quantity']) ?> sản phẩm
            </p>
        </div>

        <a
            href="/products"
            class="inline-flex items-center gap-2 text-sm font-semibold text-blue-600 hover:text-blue-800"
        >
            <?= $icon('arrow-left') ?>
            Tiếp tục mua sắm
        </a>

    </div>

    <!-- Guest notification -->
    <?php if ($isGuest): ?>

        <div class="mb-6 flex items-start gap-3 rounded-xl border border-blue-200 bg-blue-50 p-4 text-blue-800">

            <?= $icon('user') ?>

            <div class="flex-1">
                <p class="font-semibold">
                    Bạn đang mua sắm với tư cách khách
                </p>

                <p class="mt-1 text-sm">
                    Hãy đăng nhập để đồng bộ giỏ hàng
                    vào tài khoản và tiến hành thanh toán.
                </p>

                <a
                    href="/login"
                    class="mt-3 inline-block text-sm font-semibold underline"
                >
                    Đăng nhập ngay
                </a>
            </div>

        </div>

    <?php endif; ?>

    <!-- Pending guest cart -->
    <?php if ($pendingMerge): ?>

        <section
            id="cart-pending-merge"
            class="mb-6 rounded-xl border border-amber-200 bg-amber-50 p-5"
        >

            <div class="flex items-start gap-3 text-amber-900">

                <?= $icon('alert') ?>

                <div>
                    <h2 class="font-bold">
                        Còn sản phẩm chưa được gộp
                    </h2>

                    <p class="mt-1 text-sm">
                        Một số sản phẩm từ giỏ hàng trước
                        khi đăng nhập chưa thể được thêm
                        vào giỏ hàng hiện tại.
                    </p>
                </div>

            </div>

            <ul class="my-4 space-y-2">

                <?php foreach ($pendingItems as $variantId => $quantity): ?>

                    <li class="flex justify-between gap-3 rounded-lg bg-white/80 px-4 py-3 text-sm">

                        <span class="text-slate-700">
                            Mã biến thể #<?= $e($variantId) ?>
                        </span>

                        <span class="font-semibold text-slate-900">
                            SL: <?= $e($quantity) ?>
                        </span>

                    </li>

                <?php endforeach; ?>

            </ul>

            <div class="flex flex-wrap gap-3">

                <form action="/cart/merge" method="POST">

                    <?= $csrfField() ?>

                    <button
                        type="submit"
                        class="inline-flex items-center gap-2 rounded-lg bg-amber-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-amber-700"
                    >
                        <?= $icon('refresh') ?>
                        Thử gộp lại
                    </button>

                </form>

                <form
                    action="/cart/merge/discard"
                    method="POST"
                    data-confirm="Bạn có muốn bỏ toàn bộ sản phẩm chưa được gộp?"
                >

                    <?= $csrfField() ?>

                    <button
                        type="submit"
                        class="rounded-lg border border-amber-300 bg-white px-4 py-2.5 text-sm font-semibold text-amber-900 hover:bg-amber-100"
                    >
                        Bỏ sản phẩm chưa gộp
                    </button>

                </form>

            </div>

        </section>

    <?php endif; ?>

    <!-- Unavailable products -->
    <?php if ($unavailableCount > 0): ?>

        <div
            id="cart-unavailable-warning"
            role="alert"
            class="mb-6 flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 p-4 text-red-800"
        >

            <?= $icon('alert') ?>

            <div>
                <p class="font-semibold">
                    Có <?= $e($unavailableCount) ?>
                    dòng sản phẩm không khả dụng.
                </p>

                <p class="mt-1 text-sm">
                    Vui lòng điều chỉnh số lượng hoặc xóa
                    sản phẩm không còn khả dụng trước
                    khi thanh toán.
                </p>
            </div>

        </div>

    <?php endif; ?>

    <div class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_360px]">

        <!-- Product list -->
        <section class="min-w-0">

            <?php if ($isEmpty): ?>

                <div
                    id="cart-empty-state"
                    class="rounded-2xl border border-slate-200 bg-white px-6 py-16 text-center shadow-sm"
                >

                    <div class="mx-auto mb-5 flex h-20 w-20 items-center justify-center rounded-full bg-blue-50 text-blue-600">

                        <svg
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.5"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            class="h-10 w-10"
                            aria-hidden="true"
                        >
                            <circle cx="9" cy="21" r="1"/>
                            <circle cx="20" cy="21" r="1"/>
                            <path d="M1 1h4l2.7 13.4a2 2 0 0 0 2 1.6h9.7a2 2 0 0 0 2-1.6L23 6H6"/>
                        </svg>

                    </div>

                    <h2 class="text-xl font-bold text-slate-900">
                        Giỏ hàng đang trống
                    </h2>

                    <p class="mx-auto mt-3 max-w-sm text-sm leading-relaxed text-slate-500">
                        Khám phá những mẫu điện thoại
                        phù hợp với nhu cầu của bạn
                        và thêm vào giỏ hàng.
                    </p>

                    <a
                        href="/products"
                        class="mt-6 inline-flex items-center justify-center gap-2 rounded-xl bg-blue-600 px-6 py-3 font-semibold text-white hover:bg-blue-700"
                    >
                        Khám phá sản phẩm
                        <?= $icon('arrow-right') ?>
                    </a>

                </div>

            <?php else: ?>

                <div
                    id="cart-product-list"
                    class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm"
                >

                    <div class="flex items-center justify-between border-b border-slate-200 bg-slate-50 px-5 py-4">

                        <h2 class="font-bold text-slate-900">
                            Sản phẩm trong giỏ
                        </h2>

                        <span class="rounded-full bg-blue-100 px-3 py-1 text-xs font-semibold text-blue-700">
                            <?= $e($cart['item_count']) ?> dòng
                        </span>

                    </div>

                    <div class="divide-y divide-slate-100">

                        <?php foreach ($items as $item): ?>

                            <?php

                            $variantId = $item['variant_id'];

                            $quantity = $item['quantity'];

                            $stock = $item['stock'];

                            $isActive = $item['is_active'];

                            $isAvailable = $item['is_available'];

                            $thumbnail = $imageUrl(
                                $item['thumbnail']
                            );

                            /*
                             * Allow reductions even if the
                             * current quantity exceeds stock.
                             */
                            $maxQuantity = min(
                                CartItem::MAX_QUANTITY,
                                $isActive
                                    ? max($quantity, $stock)
                                    : $quantity
                            );

                            $productUrl = null;

                            if (
                                $item['product_active'] === 1
                                && is_string($item['product_slug'])
                                && $item['product_slug'] !== ''
                            ) {
                                $productUrl = '/products/'
                                    . rawurlencode(
                                        $item['product_slug']
                                    );
                            }

                            ?>

                            <article
                                data-cart-item="<?= $e($variantId) ?>"
                                class="p-4 sm:p-5"
                            >

                                <div class="flex items-start gap-4">

                                    <!-- Thumbnail -->
                                    <div class="flex h-24 w-20 shrink-0 items-center justify-center overflow-hidden rounded-xl border border-slate-100 bg-slate-50 sm:h-28 sm:w-28">

                                        <?php if ($thumbnail !== null): ?>

                                            <img
                                                src="<?= $e($thumbnail) ?>"
                                                alt="<?= $e($item['product_name']) ?>"
                                                class="h-full w-full object-contain p-2"
                                                loading="lazy"
                                                decoding="async"
                                            >

                                        <?php else: ?>

                                            <svg
                                                viewBox="0 0 24 24"
                                                fill="none"
                                                stroke="currentColor"
                                                stroke-width="1.2"
                                                class="h-12 w-12 text-slate-300"
                                                aria-hidden="true"
                                            >
                                                <rect x="6" y="2" width="12" height="20" rx="2"/>
                                                <path d="M11 18h2"/>
                                            </svg>

                                        <?php endif; ?>

                                    </div>

                                    <!-- Product information -->
                                    <div class="min-w-0 flex-1">

                                        <h3 class="break-words font-bold text-slate-900 sm:text-lg">

                                            <?php if ($productUrl !== null): ?>

                                                <a
                                                    href="<?= $e($productUrl) ?>"
                                                    class="hover:text-blue-600"
                                                >
                                                    <?= $e($item['product_name']) ?>
                                                </a>

                                            <?php else: ?>

                                                <?= $e($item['product_name']) ?>

                                            <?php endif; ?>

                                        </h3>

                                        <div class="mt-2 flex flex-wrap gap-2 text-xs text-slate-600">

                                            <?php if ($item['storage'] !== null): ?>

                                                <span class="rounded-md bg-slate-100 px-2 py-1">
                                                    <?= $e($item['storage']) ?>
                                                </span>

                                            <?php endif; ?>

                                            <?php if ($item['color'] !== null): ?>

                                                <span class="rounded-md bg-slate-100 px-2 py-1">
                                                    <?= $e($item['color']) ?>
                                                </span>

                                            <?php endif; ?>

                                        </div>

                                        <?php if ($item['sku'] !== null): ?>

                                            <p class="mt-2 break-all text-xs text-slate-400">
                                                SKU: <?= $e($item['sku']) ?>
                                            </p>

                                        <?php endif; ?>

                                        <p class="mt-2 font-semibold text-red-600">
                                            <?= $e($money($item['price'])) ?>
                                        </p>

                                        <!-- Availability status -->
                                        <div class="mt-2 text-xs font-medium">

                                            <?php if (!$isActive): ?>

                                                <span class="text-red-600">
                                                    Không còn kinh doanh
                                                </span>

                                            <?php elseif ($stock === 0): ?>

                                                <span class="text-red-600">
                                                    Hết hàng
                                                </span>

                                            <?php elseif (!$isAvailable): ?>

                                                <span class="text-amber-700">
                                                    Chỉ còn <?= $e($stock) ?> sản phẩm
                                                </span>

                                            <?php else: ?>

                                                <span class="inline-flex items-center gap-1 text-emerald-600">
                                                    <?= $icon('check') ?>
                                                    Còn hàng: <?= $e($stock) ?>
                                                </span>

                                            <?php endif; ?>

                                        </div>

                                    </div>

                                </div>

                                <!-- Item actions -->
                                <div class="mt-5 flex flex-wrap items-end justify-between gap-4">

                                    <form
                                        action="/cart/update"
                                        method="POST"
                                        data-quantity-form
                                        class="flex flex-wrap items-end gap-2"
                                    >

                                        <?= $csrfField() ?>

                                        <input
                                            type="hidden"
                                            name="variant_id"
                                            value="<?= $e($variantId) ?>"
                                        >

                                        <div>

                                            <label
                                                for="quantity-<?= $e($variantId) ?>"
                                                class="mb-1 block text-xs font-medium text-slate-500"
                                            >
                                                Số lượng
                                            </label>

                                            <div class="inline-flex overflow-hidden rounded-lg border border-slate-300">

                                                <button
                                                    type="button"
                                                    data-quantity-minus
                                                    aria-label="Giảm số lượng"
                                                    class="flex h-10 w-9 items-center justify-center text-slate-600 hover:bg-slate-100 disabled:opacity-40"
                                                    <?= $quantity <= 1 ? 'disabled' : '' ?>
                                                >
                                                    <?= $icon('minus') ?>
                                                </button>

                                                <input
                                                    id="quantity-<?= $e($variantId) ?>"
                                                    name="quantity"
                                                    type="number"
                                                    min="1"
                                                    max="<?= $e($maxQuantity) ?>"
                                                    step="1"
                                                    value="<?= $e($quantity) ?>"
                                                    required
                                                    inputmode="numeric"
                                                    class="h-10 w-24 border-x border-slate-200 bg-white text-center text-sm font-semibold outline-none focus:ring-2 focus:ring-inset focus:ring-blue-500"
                                                >

                                                <button
                                                    type="button"
                                                    data-quantity-plus
                                                    aria-label="Tăng số lượng"
                                                    class="flex h-10 w-9 items-center justify-center text-slate-600 hover:bg-slate-100 disabled:opacity-40"
                                                    <?= $quantity >= $maxQuantity ? 'disabled' : '' ?>
                                                >
                                                    <?= $icon('plus') ?>
                                                </button>

                                            </div>

                                        </div>

                                        <button
                                            type="submit"
                                            class="h-10 rounded-lg border border-blue-200 bg-blue-50 px-3 text-xs font-semibold text-blue-700 hover:bg-blue-100"
                                        >
                                            Cập nhật
                                        </button>

                                    </form>

                                    <div class="ml-auto text-right">

                                        <p class="text-xs text-slate-500">
                                            Thành tiền
                                        </p>

                                        <p class="mt-1 break-all text-lg font-bold text-red-600">
                                            <?= $e($money($item['line_total'])) ?>
                                        </p>

                                    </div>

                                </div>

                                <!-- Remove product -->
                                <div class="mt-4 flex justify-end">

                                    <form
                                        action="/cart/remove"
                                        method="POST"
                                        data-confirm="Bạn có muốn xóa sản phẩm này khỏi giỏ hàng?"
                                    >

                                        <?= $csrfField() ?>

                                        <input
                                            type="hidden"
                                            name="variant_id"
                                            value="<?= $e($variantId) ?>"
                                        >

                                        <button
                                            type="submit"
                                            class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 hover:text-red-600"
                                        >
                                            <?= $icon('trash') ?>
                                            Xóa sản phẩm
                                        </button>

                                    </form>

                                </div>

                            </article>

                        <?php endforeach; ?>

                    </div>

                    <!-- Clear cart -->
                    <div class="flex justify-end border-t border-slate-200 px-5 py-4">

                        <form
                            action="/cart/clear"
                            method="POST"
                            data-confirm="Bạn có chắc muốn xóa toàn bộ giỏ hàng, mã giảm giá và các sản phẩm chưa gộp?"
                        >

                            <?= $csrfField() ?>

                            <button
                                type="submit"
                                class="inline-flex items-center gap-2 text-sm font-semibold text-red-600 hover:text-red-800"
                            >
                                <?= $icon('trash') ?>
                                Xóa toàn bộ giỏ hàng
                            </button>

                        </form>

                    </div>

                </div>

            <?php endif; ?>

        </section>

        <!-- Order summary -->
        <aside class="min-w-0 lg:sticky lg:top-28">

            <section
                id="cart-summary"
                class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6"
            >

                <h2 class="text-lg font-bold text-slate-900">
                    Tóm tắt đơn hàng
                </h2>

                <!-- Coupon -->
                <div class="mt-5 border-b border-slate-200 pb-5">

                    <div class="mb-3 flex items-center gap-2 font-semibold text-slate-700">
                        <?= $icon('ticket') ?>
                        Mã giảm giá
                    </div>

                    <?php if ($couponCode !== null): ?>

                        <div class="mb-3 rounded-lg border p-3 <?= $couponInvalid
                            ? 'border-red-200 bg-red-50'
                            : 'border-emerald-200 bg-emerald-50' ?>">

                            <div class="flex flex-wrap items-center justify-between gap-2">

                                <span class="break-all text-sm font-bold <?= $couponInvalid
                                    ? 'text-red-700'
                                    : 'text-emerald-700' ?>">
                                    <?= $e($couponCode) ?>
                                </span>

                                <form
                                    action="/cart/coupon/remove"
                                    method="POST"
                                >

                                    <?= $csrfField() ?>

                                    <button
                                        type="submit"
                                        class="text-xs font-semibold text-red-600 hover:underline"
                                    >
                                        Gỡ mã
                                    </button>

                                </form>

                            </div>

                            <p class="mt-2 text-xs <?= $couponInvalid
                                ? 'text-red-700'
                                : 'text-emerald-700' ?>">

                                <?php if ($couponInvalid): ?>

                                    Mã giảm giá không còn hợp lệ.
                                    Vui lòng gỡ hoặc thay mã khác.

                                <?php elseif ($unavailableCount > 0): ?>

                                    Mã đã lưu nhưng chưa được tính
                                    do có sản phẩm không khả dụng.

                                <?php else: ?>

                                    Mã giảm giá hợp lệ.

                                <?php endif; ?>

                            </p>

                        </div>

                    <?php endif; ?>

                    <form
                        action="/cart/coupon/apply"
                        method="POST"
                        class="flex gap-2"
                    >

                        <?= $csrfField() ?>

                        <label for="coupon-code" class="sr-only">
                            Nhập mã giảm giá
                        </label>

                        <input
                            id="coupon-code"
                            type="text"
                            name="coupon_code"
                            maxlength="50"
                            placeholder="Nhập mã giảm giá"
                            autocomplete="off"
                            required
                            class="min-w-0 flex-1 rounded-lg border border-slate-300 px-3 py-2.5 text-sm uppercase outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100 disabled:bg-slate-100"
                            <?= !$canApplyCoupon ? 'disabled' : '' ?>
                        >

                        <button
                            type="submit"
                            class="shrink-0 rounded-lg bg-blue-50 px-3 py-2.5 text-sm font-semibold text-blue-700 hover:bg-blue-100 disabled:cursor-not-allowed disabled:opacity-50"
                            <?= !$canApplyCoupon ? 'disabled' : '' ?>
                        >
                            Áp dụng
                        </button>

                    </form>

                    <?php if (!$canApplyCoupon): ?>

                        <p class="mt-2 text-xs text-slate-500">
                            Giỏ hàng cần có sản phẩm khả dụng
                            và giá trị hợp lệ để áp dụng mã.
                        </p>

                    <?php endif; ?>

                </div>

                <!-- Monetary summary -->
                <dl class="space-y-4 py-5 text-sm">

                    <div class="flex justify-between gap-3">
                        <dt class="text-slate-500">
                            Tổng số lượng
                        </dt>

                        <dd class="font-medium text-slate-900">
                            <?= $e($cart['total_quantity']) ?>
                        </dd>
                    </div>

                    <div class="flex justify-between gap-3">
                        <dt class="text-slate-500">
                            Tạm tính
                        </dt>

                        <dd class="break-all text-right font-semibold text-slate-900">
                            <?= $e($money($cart['subtotal'])) ?>
                        </dd>
                    </div>

                    <div class="flex justify-between gap-3">
                        <dt class="text-slate-500">
                            Giảm giá
                        </dt>

                        <dd class="break-all text-right font-semibold text-emerald-600">
                            -<?= $e($money($cart['discount'])) ?>
                        </dd>
                    </div>

                    <div class="flex justify-between gap-3">
                        <dt class="text-slate-500">
                            Phí vận chuyển
                        </dt>

                        <dd class="text-right text-slate-500">
                            Chưa tính
                        </dd>
                    </div>

                </dl>

                <div class="flex items-start justify-between gap-3 border-t border-slate-200 pt-5">

                    <span class="font-bold text-slate-900">
                        Tổng cộng
                    </span>

                    <span
                        id="cart-total"
                        class="break-all text-right text-xl font-bold text-red-600"
                    >
                        <?= $e($money($cart['total'])) ?>
                    </span>

                </div>

                <!-- Checkout -->
                <div class="mt-6">

                    <?php if ($isEmpty): ?>

                        <button
                            type="button"
                            disabled
                            class="w-full cursor-not-allowed rounded-xl bg-slate-200 px-4 py-3.5 font-semibold text-slate-500"
                        >
                            Giỏ hàng đang trống
                        </button>

                    <?php elseif ($isGuest): ?>

                        <a
                            href="/login"
                            class="flex w-full items-center justify-center gap-2 rounded-xl bg-blue-600 px-4 py-3.5 text-center font-semibold text-white hover:bg-blue-700"
                        >
                            Đăng nhập để thanh toán
                            <?= $icon('arrow-right') ?>
                        </a>

                    <?php elseif ($canCheckout): ?>

                        <a
                            id="cart-checkout-link"
                            href="/checkout"
                            class="flex w-full items-center justify-center gap-2 rounded-xl bg-blue-600 px-4 py-3.5 text-center font-semibold text-white hover:bg-blue-700"
                        >
                            Tiến hành thanh toán
                            <?= $icon('arrow-right') ?>
                        </a>

                    <?php else: ?>

                        <button
                            id="cart-checkout-disabled"
                            type="button"
                            disabled
                            class="w-full cursor-not-allowed rounded-xl bg-slate-200 px-4 py-3.5 font-semibold text-slate-500"
                        >
                            Chưa thể thanh toán
                        </button>

                        <p class="mt-3 text-center text-xs leading-relaxed text-red-600">

                            <?php if ($pendingMerge): ?>

                                Vui lòng xử lý sản phẩm chưa gộp.

                            <?php elseif ($unavailableCount > 0): ?>

                                Vui lòng kiểm tra tồn kho
                                và trạng thái sản phẩm.

                            <?php elseif (!$amountValid): ?>

                                Giá trị giỏ hàng không hợp lệ.

                            <?php elseif ($couponInvalid): ?>

                                Vui lòng kiểm tra mã giảm giá.

                            <?php else: ?>

                                Giỏ hàng chưa đủ điều kiện
                                thanh toán.

                            <?php endif; ?>

                        </p>

                    <?php endif; ?>

                </div>

                <p class="mt-4 text-center text-xs leading-relaxed text-slate-500">
                    Giá bán, tồn kho và mã giảm giá
                    sẽ được kiểm tra lại khi đặt hàng.
                </p>

            </section>

            <!-- Payment information -->
            <section class="mt-4 rounded-xl border border-slate-200 bg-white p-4">

                <div class="flex items-start gap-3">

                    <span class="text-emerald-600">
                        <?= $icon('shield') ?>
                    </span>

                    <div>

                        <h3 class="text-sm font-semibold text-slate-900">
                            Phương thức thanh toán
                        </h3>

                        <p class="mt-1 text-xs leading-relaxed text-slate-500">
                            Thanh toán khi nhận hàng (COD)
                            hoặc VNPay Sandbox.
                        </p>

                        <div class="mt-3 flex flex-wrap gap-2">

                            <span class="rounded-md border border-slate-200 px-3 py-1.5 text-xs font-bold text-slate-700">
                                COD
                            </span>

                            <span class="rounded-md border border-blue-200 bg-blue-50 px-3 py-1.5 text-xs font-bold text-blue-700">
                                VNPay
                            </span>

                        </div>

                    </div>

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
    | Quantity Controls
    |--------------------------------------------------------------------------
    */

    document.querySelectorAll('[data-quantity-form]')
        .forEach((form) => {
            const input = form.querySelector(
                'input[name="quantity"]'
            );

            const minus = form.querySelector(
                '[data-quantity-minus]'
            );

            const plus = form.querySelector(
                '[data-quantity-plus]'
            );

            if (!input || !minus || !plus) {
                return;
            }

            const min = Number(input.min);
            const max = Number(input.max);

            const readQuantity = () => {
                const value = Number(input.value);

                if (!Number.isSafeInteger(value)) {
                    return min;
                }

                return Math.min(
                    max,
                    Math.max(min, value)
                );
            };

            const syncButtons = () => {
                const value = readQuantity();

                minus.disabled = value <= min;
                plus.disabled = value >= max;
            };

            minus.addEventListener('click', () => {
                input.value = String(
                    Math.max(
                        min,
                        readQuantity() - 1
                    )
                );

                syncButtons();
            });

            plus.addEventListener('click', () => {
                input.value = String(
                    Math.min(
                        max,
                        readQuantity() + 1
                    )
                );

                syncButtons();
            });

            input.addEventListener(
                'input',
                syncButtons
            );

            input.addEventListener('change', () => {
                input.value = String(readQuantity());

                syncButtons();
            });

            form.addEventListener('submit', (event) => {
                if (
                    !/^[1-9][0-9]*$/.test(input.value)
                    || !Number.isSafeInteger(Number(input.value))
                    || Number(input.value) < min
                    || Number(input.value) > max
                ) {
                    event.preventDefault();

                    input.focus();

                    alert('Số lượng sản phẩm không hợp lệ.');
                }
            });

            syncButtons();
        });

    /*
    |--------------------------------------------------------------------------
    | Destructive Action Confirmation
    |--------------------------------------------------------------------------
    */

    document.querySelectorAll('form[data-confirm]')
        .forEach((form) => {
            form.addEventListener('submit', (event) => {
                const message = form.dataset.confirm;

                if (message && !window.confirm(message)) {
                    event.preventDefault();
                }
            });
        });
})();
</script>
