<?php

declare(strict_types=1);

use App\Core\Auth;
use App\Core\View;

/*
|--------------------------------------------------------------------------
| Product Detail Data
|--------------------------------------------------------------------------
*/

$detailProduct = $product ?? [];
$detailVariants = $variants ?? [];
$detailSelected = $selectedVariant ?? [];
$detailImages = $images ?? [];
$detailColors = $colors ?? [];
$detailStorages = $storages ?? [];
$detailSpecs = $specifications ?? [];
$detailRelated = $relatedProducts ?? [];

$detailName = (string) ($detailProduct['name'] ?? '');
$detailId = (int) ($detailSelected['id'] ?? 0);
$detailColor = (string) ($detailSelected['color'] ?? '');
$detailStorage = (string) ($detailSelected['storage'] ?? '');
$detailPrice = (int) ($detailSelected['price'] ?? 0);
$detailStock = (int) ($detailSelected['stock'] ?? 0);

$detailUrl = '/products/'
    . rawurlencode((string) ($detailProduct['slug'] ?? ''));

$detailIsAdmin = Auth::isAdmin();

$detailCanBuy = ($canAddToCart ?? false)
    && $detailId > 0
    && $detailStock > 0
    && !$detailIsAdmin;

/*
|--------------------------------------------------------------------------
| View Helpers
|--------------------------------------------------------------------------
*/

$detailEscape = static fn (mixed $value): string =>
    View::escape($value);

$detailMoney = static fn (int $amount): string =>
    number_format($amount, 0, ',', '.') . ' ₫';

$detailVariantUrl = static fn (int $id): string =>
    $detailUrl . '?variant=' . $id;

$detailImageUrl = static function (mixed $path): ?string {
    if (
        !is_string($path)
        || preg_match(
            '#\Auploads/products/[a-f0-9]{32}\.(jpg|png|webp)\z#',
            $path
        ) !== 1
    ) {
        return null;
    }

    $publicPath = dirname(__DIR__, 3) . '/public/';

    if (!is_file($publicPath . $path)) {
        return null;
    }

    return '/' . $path;
};

/*
|--------------------------------------------------------------------------
| SVG Icons
|--------------------------------------------------------------------------
*/

$detailIcons = [
    'phone' => '<rect x="5" y="2" width="14" height="20" rx="3"/><path d="M12 18h.01"/>',

    'right' => '<path d="m9 18 6-6-6-6"/>',

    'cart' => '<path d="M3 3h2l3 12h11l3-9H6"/><circle cx="9" cy="20" r="1"/><circle cx="19" cy="20" r="1"/>',

    'check' => '<path d="m5 12 4 4L19 6"/>',

    'minus' => '<path d="M5 12h14"/>',

    'plus' => '<path d="M12 5v14M5 12h14"/>',

    'box' => '<path d="m3 7 9-5 9 5v10l-9 5-9-5zM3 7l9 5 9-5M12 12v10"/>',

    'shield' => '<path d="m12 2 9 4v6c0 5-9 10-9 10S3 17 3 12V6z"/><path d="m8 12 3 3 5-6"/>',

    'info' => '<circle cx="12" cy="12" r="10"/><path d="M12 11v5M12 7h.01"/>',

    'truck' => '<path d="M3 4h12v13H3zM15 9h4l3 4v4h-7"/><circle cx="7" cy="19" r="2"/><circle cx="18" cy="19" r="2"/>',
];

$detailIcon = static function (
    string $name,
    string $class = 'h-5 w-5'
) use ($detailIcons): string {
    if (!isset($detailIcons[$name])) {
        return '';
    }

    return '<svg xmlns="http://www.w3.org/2000/svg"'
        . ' class="' . View::escape($class) . '"'
        . ' viewBox="0 0 24 24"'
        . ' fill="none" stroke="currentColor"'
        . ' stroke-width="1.8"'
        . ' stroke-linecap="round"'
        . ' stroke-linejoin="round"'
        . ' aria-hidden="true" focusable="false">'
        . $detailIcons[$name]
        . '</svg>';
};

/*
|--------------------------------------------------------------------------
| Prepare Product Gallery
|--------------------------------------------------------------------------
*/

$detailGallery = [];

foreach ($detailImages as $image) {
    $url = $detailImageUrl($image['path'] ?? null);

    if ($url !== null) {
        $detailGallery[] = $url;
    }
}

$detailGallery = array_values(
    array_unique($detailGallery)
);

$detailPrimaryImage = $detailGallery[0] ?? null;

/*
|--------------------------------------------------------------------------
| Resolve Variant Options
|--------------------------------------------------------------------------
|
| Prefer the current combination.
| Otherwise select an available combination.
| Fall back to an out-of-stock combination.
|
*/

$detailFindOption = static function (
    string $field,
    string $value,
    string $otherField,
    string $otherValue
) use ($detailVariants): ?array {
    $available = null;
    $fallback = null;

    foreach ($detailVariants as $variant) {
        if (($variant[$field] ?? null) !== $value) {
            continue;
        }

        if (($variant[$otherField] ?? null) === $otherValue) {
            return $variant;
        }

        if ($fallback === null) {
            $fallback = $variant;
        }

        if (
            $available === null
            && (int) $variant['stock'] > 0
        ) {
            $available = $variant;
        }
    }

    return $available ?? $fallback;
};

$detailOptionClass = static function (
    bool $selected,
    bool $inStock
): string {
    $class = 'inline-flex min-w-20 flex-col items-center '
        . 'justify-center rounded-lg border px-4 py-2.5 '
        . 'text-sm font-semibold transition ';

    if ($selected) {
        return $class
            . 'border-blue-600 bg-blue-50 text-blue-700 '
            . 'ring-1 ring-blue-600';
    }

    if (!$inStock) {
        return $class
            . 'border-slate-200 bg-slate-50 text-slate-500 '
            . 'hover:border-slate-400';
    }

    return $class
        . 'border-slate-300 bg-white text-slate-700 '
        . 'hover:border-blue-500 hover:text-blue-600';
};

?>

<!-- Breadcrumb -->
<nav
    aria-label="Đường dẫn"
    class="mb-5 flex flex-wrap items-center gap-2 text-sm text-slate-500">

    <a href="/" class="hover:text-blue-600">
        Trang chủ
    </a>

    <?= $detailIcon('right', 'h-4 w-4') ?>

    <a href="/products" class="hover:text-blue-600">
        Điện thoại
    </a>

    <?= $detailIcon('right', 'h-4 w-4') ?>

    <span
        aria-current="page"
        class="break-words font-medium text-slate-800">

        <?= $detailEscape($detailName) ?>

    </span>

</nav>

<!-- Product overview -->
<section
    id="product-detail"
    class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-6">

    <div class="grid items-start gap-8 lg:grid-cols-2">

        <!-- Product gallery -->
        <div class="min-w-0">

            <div class="flex aspect-square items-center justify-center overflow-hidden rounded-xl bg-slate-50 p-5">

                <?php if ($detailPrimaryImage !== null): ?>

                    <img
                        id="detail-main-image"
                        src="<?= $detailEscape($detailPrimaryImage) ?>"
                        alt="<?= $detailEscape($detailName) ?>"
                        width="600"
                        height="600"
                        class="h-full w-full object-contain">

                <?php else: ?>

                    <div class="text-center text-slate-400">

                        <?= $detailIcon(
                            'phone',
                            'mx-auto h-32 w-32 sm:h-44 sm:w-44'
                        ) ?>

                        <p class="mt-3 text-sm">
                            Chưa có hình ảnh
                        </p>

                    </div>

                <?php endif; ?>

            </div>

            <?php if ($detailGallery !== []): ?>

                <div
                    id="detail-gallery"
                    class="mt-4 flex gap-3 overflow-x-auto pb-2">

                    <?php foreach ($detailGallery as $index => $url): ?>

                        <a
                            href="<?= $detailEscape($url) ?>"
                            data-gallery-image="<?= $detailEscape($url) ?>"
                            aria-label="Xem ảnh <?= $index + 1 ?>"
                            <?= $index === 0 ? 'aria-current="true"' : '' ?>
                            class="shrink-0 rounded-lg border-2 p-1.5 transition <?= $index === 0 ? 'border-blue-600' : 'border-slate-200' ?>">

                            <img
                                src="<?= $detailEscape($url) ?>"
                                alt="<?= $detailEscape($detailName . ' - ảnh ' . ($index + 1)) ?>"
                                loading="lazy"
                                width="80"
                                height="80"
                                class="h-16 w-16 rounded-md object-contain sm:h-20 sm:w-20">

                        </a>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>

        </div>

        <!-- Product information -->
        <div class="min-w-0">

            <p class="mb-2 text-sm font-semibold uppercase tracking-wide text-blue-600">

                <?= $detailEscape($detailProduct['brand_name'] ?? '') ?>

            </p>

            <h1
                id="detail-product-title"
                class="break-words text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">

                <?= $detailEscape($detailName) ?>

            </h1>

            <div class="mt-3 flex flex-wrap items-center gap-3 text-sm">

                <span class="text-slate-500">

                    SKU:
                    <?= $detailEscape($detailSelected['sku'] ?? '') ?>

                </span>

                <?php if ($detailStock > 0): ?>

                    <span
                        id="detail-stock-status"
                        class="inline-flex items-center gap-1 rounded-full bg-green-50 px-3 py-1 font-medium text-green-700">

                        <?= $detailIcon('check', 'h-4 w-4') ?>

                        Còn hàng

                    </span>

                <?php else: ?>

                    <span
                        id="detail-stock-status"
                        class="rounded-full bg-slate-100 px-3 py-1 font-medium text-slate-600">

                        Hết hàng

                    </span>

                <?php endif; ?>

            </div>

            <!-- Variant price -->
            <div class="my-6 rounded-xl bg-slate-50 p-4">

                <p class="mb-1 text-sm text-slate-500">
                    Giá bán
                </p>

                <p
                    id="detail-price"
                    class="break-words text-3xl font-bold text-red-600 sm:text-4xl">

                    <?= $detailEscape($detailMoney($detailPrice)) ?>

                </p>

                <p class="mt-2 text-xs text-slate-500">

                    Giá áp dụng cho phiên bản
                    <?= $detailEscape($detailStorage) ?>
                    -
                    <?= $detailEscape($detailColor) ?>

                </p>

            </div>

            <!-- Storage options -->
            <section class="mb-5">

                <h2 class="mb-3 text-sm font-semibold text-slate-800">

                    Dung lượng:

                    <span class="text-blue-600">
                        <?= $detailEscape($detailStorage) ?>
                    </span>

                </h2>

                <div
                    id="detail-storage-options"
                    class="flex flex-wrap gap-2">

                    <?php foreach ($detailStorages as $storage): ?>

                        <?php
                        $option = $detailFindOption(
                            'storage',
                            $storage,
                            'color',
                            $detailColor
                        );

                        if ($option === null) {
                            continue;
                        }

                        $isSelected = $storage === $detailStorage;
                        $inStock = (int) $option['stock'] > 0;
                        ?>

                        <a
                            href="<?= $detailEscape(
                                $detailVariantUrl((int) $option['id'])
                            ) ?>"
                            <?= $isSelected ? 'aria-current="true"' : '' ?>
                            class="<?= $detailOptionClass($isSelected, $inStock) ?>">

                            <?= $detailEscape($storage) ?>

                            <?php if (!$inStock): ?>

                                <span class="text-xs font-normal">
                                    Hết hàng
                                </span>

                            <?php endif; ?>

                        </a>

                    <?php endforeach; ?>

                </div>

            </section>

            <!-- Color options -->
            <section class="mb-6">

                <h2 class="mb-3 text-sm font-semibold text-slate-800">

                    Màu sắc:

                    <span class="text-blue-600">
                        <?= $detailEscape($detailColor) ?>
                    </span>

                </h2>

                <div
                    id="detail-color-options"
                    class="flex flex-wrap gap-2">

                    <?php foreach ($detailColors as $color): ?>

                        <?php
                        $option = $detailFindOption(
                            'color',
                            $color,
                            'storage',
                            $detailStorage
                        );

                        if ($option === null) {
                            continue;
                        }

                        $isSelected = $color === $detailColor;
                        $inStock = (int) $option['stock'] > 0;
                        ?>

                        <a
                            href="<?= $detailEscape(
                                $detailVariantUrl((int) $option['id'])
                            ) ?>"
                            <?= $isSelected ? 'aria-current="true"' : '' ?>
                            class="<?= $detailOptionClass($isSelected, $inStock) ?>">

                            <?= $detailEscape($color) ?>

                            <?php if (!$inStock): ?>

                                <span class="text-xs font-normal">
                                    Hết hàng
                                </span>

                            <?php endif; ?>

                        </a>

                    <?php endforeach; ?>

                </div>

            </section>

            <!-- Add to cart -->
            <?php if ($detailCanBuy): ?>

                <form
                    id="detail-cart-form"
                    action="/cart/add"
                    method="POST"
                    class="space-y-4 border-t border-slate-100 pt-5">

                    <input
                        type="hidden"
                        name="_token"
                        value="<?= $detailEscape($csrfToken ?? '') ?>">

                    <input
                        type="hidden"
                        name="variant_id"
                        value="<?= $detailId ?>">

                    <div>

                        <label
                            for="detail-quantity"
                            class="mb-3 block text-sm font-semibold">

                            Số lượng mua

                        </label>

                        <div class="flex flex-wrap items-center gap-3">

                            <div class="inline-flex overflow-hidden rounded-lg border border-slate-300">

                                <button
                                    type="button"
                                    id="detail-quantity-minus"
                                    aria-label="Giảm số lượng"
                                    class="flex h-11 w-11 items-center justify-center bg-slate-50 hover:bg-slate-100 disabled:opacity-40">

                                    <?= $detailIcon('minus') ?>

                                </button>

                                <input
                                    id="detail-quantity"
                                    name="quantity"
                                    type="number"
                                    inputmode="numeric"
                                    min="1"
                                    max="<?= $detailStock ?>"
                                    step="1"
                                    value="1"
                                    required
                                    class="h-11 w-20 border-x border-slate-300 text-center text-sm font-semibold outline-none focus:bg-blue-50">

                                <button
                                    type="button"
                                    id="detail-quantity-plus"
                                    aria-label="Tăng số lượng"
                                    class="flex h-11 w-11 items-center justify-center bg-slate-50 hover:bg-slate-100 disabled:opacity-40">

                                    <?= $detailIcon('plus') ?>

                                </button>

                            </div>

                            <span class="text-sm text-slate-500">

                                <?= number_format($detailStock, 0, ',', '.') ?>
                                sản phẩm có sẵn

                            </span>

                        </div>

                    </div>

                    <button
                        type="submit"
                        class="flex w-full items-center justify-center gap-3 rounded-xl bg-blue-600 px-5 py-4 font-bold text-white transition hover:bg-blue-700 focus:ring-4 focus:ring-blue-200">

                        <?= $detailIcon('cart', 'h-6 w-6') ?>

                        Thêm vào giỏ hàng

                    </button>

                    <a
                        href="/cart"
                        class="block rounded-xl border border-blue-200 px-5 py-3 text-center text-sm font-semibold text-blue-700 hover:bg-blue-50">

                        Xem giỏ hàng

                    </a>

                </form>

            <?php else: ?>

                <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">

                    <button
                        id="detail-buy-disabled"
                        type="button"
                        disabled
                        class="w-full cursor-not-allowed rounded-lg bg-slate-200 px-5 py-4 font-bold text-slate-500">

                        <?= $detailIsAdmin
                            ? 'Tài khoản quản trị không thể mua hàng'
                            : 'Phiên bản hiện không có hàng' ?>

                    </button>

                    <p class="mt-3 text-center text-sm text-slate-500">

                        <?= $detailIsAdmin
                            ? 'Vui lòng sử dụng tài khoản khách hàng.'
                            : 'Bạn có thể lựa chọn phiên bản khác.' ?>

                    </p>

                </div>

            <?php endif; ?>

            <!-- Purchase information -->
            <div class="mt-6 grid gap-3 sm:grid-cols-2">

                <div class="flex items-center gap-3 rounded-lg border border-slate-200 p-3">

                    <?= $detailIcon(
                        'truck',
                        'h-7 w-7 shrink-0 text-blue-600'
                    ) ?>

                    <div>

                        <p class="text-sm font-semibold">
                            Giao hàng
                        </p>

                        <p class="text-xs text-slate-500">
                            Theo địa chỉ nhận hàng
                        </p>

                    </div>

                </div>

                <div class="flex items-center gap-3 rounded-lg border border-slate-200 p-3">

                    <?= $detailIcon(
                        'shield',
                        'h-7 w-7 shrink-0 text-blue-600'
                    ) ?>

                    <div>

                        <p class="text-sm font-semibold">
                            Thanh toán
                        </p>

                        <p class="text-xs text-slate-500">
                            COD và VNPay Sandbox
                        </p>

                    </div>

                </div>

            </div>

        </div>

    </div>

</section>

<!-- Product specifications and description -->
<div class="mt-6 grid items-start gap-6 lg:grid-cols-2">

    <!-- Specifications -->
    <section
        id="detail-specifications"
        class="min-w-0 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">

        <h2 class="mb-5 flex items-center gap-2 text-xl font-bold">

            <?= $detailIcon('phone', 'h-6 w-6 text-blue-600') ?>

            Thông số kỹ thuật

        </h2>

        <?php if ($detailSpecs !== []): ?>

            <dl class="overflow-hidden rounded-lg border border-slate-200">

                <?php foreach ($detailSpecs as $index => $spec): ?>

                    <div class="grid grid-cols-[minmax(0,2fr)_minmax(0,3fr)] gap-3 px-3 py-3 text-sm <?= $index % 2 === 0 ? 'bg-slate-50' : 'bg-white' ?>">

                        <dt class="break-words font-medium text-slate-600">

                            <?= $detailEscape($spec['label'] ?? '') ?>

                        </dt>

                        <dd class="break-words font-medium text-slate-900">

                            <?= $detailEscape($spec['value'] ?? '') ?>

                        </dd>

                    </div>

                <?php endforeach; ?>

            </dl>

        <?php else: ?>

            <p class="text-sm text-slate-500">
                Thông số kỹ thuật đang được cập nhật.
            </p>

        <?php endif; ?>

    </section>

    <!-- Description -->
    <section
        id="detail-description"
        class="min-w-0 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">

        <h2 class="mb-5 flex items-center gap-2 text-xl font-bold">

            <?= $detailIcon('info', 'h-6 w-6 text-blue-600') ?>

            Mô tả sản phẩm

        </h2>

        <?php if (!empty($detailProduct['description'])): ?>

            <div class="whitespace-pre-line break-words text-sm leading-relaxed text-slate-700"><?= $detailEscape($detailProduct['description']) ?></div>

        <?php else: ?>

            <p class="text-sm text-slate-500">
                Mô tả sản phẩm đang được cập nhật.
            </p>

        <?php endif; ?>

    </section>

</div>

<!-- Related products -->
<?php if ($detailRelated !== []): ?>

    <section id="detail-related-products" class="mt-8">

        <div class="mb-5 flex flex-wrap items-center justify-between gap-3">

            <h2 class="text-xl font-bold sm:text-2xl">
                Sản phẩm liên quan
            </h2>

            <a
                href="/products"
                class="flex items-center gap-1 text-sm font-semibold text-blue-600 hover:underline">

                Xem tất cả

                <?= $detailIcon('right', 'h-4 w-4') ?>

            </a>

        </div>

        <div class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">

            <?php foreach ($detailRelated as $related): ?>

                <?php
                $relatedName = (string) ($related['name'] ?? '');

                $relatedUrl = '/products/'
                    . rawurlencode((string) ($related['slug'] ?? ''));

                $relatedImage = $detailImageUrl(
                    $related['thumbnail'] ?? null
                );

                $relatedMin = $related['min_price'] ?? null;
                $relatedMax = $related['max_price'] ?? null;
                ?>

                <article class="group flex min-w-0 flex-col overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm transition hover:border-blue-300 hover:shadow-md">

                    <a
                        href="<?= $detailEscape($relatedUrl) ?>"
                        aria-label="<?= $detailEscape($relatedName) ?>"
                        class="block bg-slate-50 p-4">

                        <?php if ($relatedImage !== null): ?>

                            <img
                                src="<?= $detailEscape($relatedImage) ?>"
                                alt="<?= $detailEscape($relatedName) ?>"
                                loading="lazy"
                                decoding="async"
                                width="300"
                                height="300"
                                class="aspect-square w-full object-contain">

                        <?php else: ?>

                            <div class="flex aspect-square items-center justify-center text-slate-300">

                                <?= $detailIcon(
                                    'phone',
                                    'h-20 w-20'
                                ) ?>

                            </div>

                        <?php endif; ?>

                    </a>

                    <div class="flex flex-1 flex-col p-3 sm:p-4">

                        <p class="mb-1 text-xs uppercase text-slate-500">

                            <?= $detailEscape($related['brand_name'] ?? '') ?>

                        </p>

                        <h3 class="mb-3 break-words text-sm font-bold sm:text-base">

                            <a
                                href="<?= $detailEscape($relatedUrl) ?>"
                                class="hover:text-blue-600">

                                <?= $detailEscape($relatedName) ?>

                            </a>

                        </h3>

                        <div class="mt-auto">

                            <?php if ($relatedMin !== null): ?>

                                <?php if ($relatedMax !== null && $relatedMin !== $relatedMax): ?>

                                    <p class="text-xs text-slate-500">
                                        Giá từ
                                    </p>

                                <?php endif; ?>

                                <p class="break-words font-bold text-red-600">

                                    <?= $detailEscape(
                                        $detailMoney((int) $relatedMin)
                                    ) ?>

                                </p>

                            <?php else: ?>

                                <p class="text-sm text-slate-500">
                                    Chưa có giá
                                </p>

                            <?php endif; ?>

                        </div>

                        <a
                            href="<?= $detailEscape($relatedUrl) ?>"
                            class="mt-4 rounded-lg border border-blue-200 bg-blue-50 px-3 py-2.5 text-center text-xs font-semibold text-blue-700 hover:bg-blue-600 hover:text-white sm:text-sm">

                            Xem chi tiết

                        </a>

                    </div>

                </article>

            <?php endforeach; ?>

        </div>

    </section>

<?php endif; ?>

<!-- Product detail interactions -->
<script>
    (() => {
        'use strict';

        /*
        |--------------------------------------------------------------------------
        | Image Gallery
        |--------------------------------------------------------------------------
        */

        const mainImage = document.getElementById(
            'detail-main-image'
        );

        const thumbnails = document.querySelectorAll(
            '[data-gallery-image]'
        );

        if (mainImage) {
            thumbnails.forEach((thumbnail) => {
                thumbnail.addEventListener('click', (event) => {
                    event.preventDefault();

                    mainImage.src = thumbnail.dataset.galleryImage;

                    const image = thumbnail.querySelector('img');

                    if (image) {
                        mainImage.alt = image.alt;
                    }

                    thumbnails.forEach((item) => {
                        item.classList.remove('border-blue-600');
                        item.classList.add('border-slate-200');
                        item.removeAttribute('aria-current');
                    });

                    thumbnail.classList.remove('border-slate-200');
                    thumbnail.classList.add('border-blue-600');
                    thumbnail.setAttribute('aria-current', 'true');
                });
            });
        }

        /*
        |--------------------------------------------------------------------------
        | Quantity Controls
        |--------------------------------------------------------------------------
        */

        const quantity = document.getElementById(
            'detail-quantity'
        );

        const minus = document.getElementById(
            'detail-quantity-minus'
        );

        const plus = document.getElementById(
            'detail-quantity-plus'
        );

        const cartForm = document.getElementById(
            'detail-cart-form'
        );

        if (!quantity || !minus || !plus || !cartForm) {
            return;
        }

        const min = Number(quantity.min);
        const max = Number(quantity.max);

        const normalizeQuantity = () => {
            const parsed = Number(quantity.value);

            const value = Number.isFinite(parsed)
                ? Math.trunc(parsed)
                : min;

            return Math.min(max, Math.max(min, value));
        };

        const updateButtons = () => {
            const value = normalizeQuantity();

            minus.disabled = value <= min;
            plus.disabled = value >= max;
        };

        minus.addEventListener('click', () => {
            quantity.value = Math.max(
                min,
                normalizeQuantity() - 1
            );

            updateButtons();
        });

        plus.addEventListener('click', () => {
            quantity.value = Math.min(
                max,
                normalizeQuantity() + 1
            );

            updateButtons();
        });

        quantity.addEventListener('input', updateButtons);

        quantity.addEventListener('change', () => {
            quantity.value = normalizeQuantity();
            updateButtons();
        });

        cartForm.addEventListener('submit', (event) => {
            if (!/^[1-9][0-9]*$/.test(quantity.value)) {
                event.preventDefault();
                quantity.value = normalizeQuantity();
                updateButtons();
                quantity.focus();
                return;
            }

            if (!quantity.checkValidity()) {
                event.preventDefault();
                quantity.reportValidity();
            }
        });

        updateButtons();
    })();
</script>
