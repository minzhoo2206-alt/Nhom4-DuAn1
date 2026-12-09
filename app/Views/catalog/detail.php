<?php

declare(strict_types=1);

use App\Core\Auth;
use App\Core\View;

/*
|--------------------------------------------------------------------------
| 01. Product Detail Data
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

$detailToken = (string) ($csrfToken ?? '');

$detailIsAdmin = Auth::isAdmin();

$detailCanBuy = ($canAddToCart ?? false)
    && $detailId > 0
    && $detailStock > 0
    && $detailToken !== ''
    && !$detailIsAdmin;

/*
|--------------------------------------------------------------------------
| 02. View Helpers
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
| 03. SVG Icons
|--------------------------------------------------------------------------
*/

$detailIcons = [
    'phone' => '<rect x="5" y="2" width="14" height="20" rx="3"/><path d="M12 18h.01"/>',

    'right' => '<path d="m9 18 6-6-6-6"/>',

    'cart' => '<path d="M3 3h2l3 12h11l3-9H6"/><circle cx="9" cy="20" r="1"/><circle cx="19" cy="20" r="1"/>',

    'check' => '<path d="m5 12 4 4L19 6"/>',

    'minus' => '<path d="M5 12h14"/>',

    'plus' => '<path d="M12 5v14M5 12h14"/>',

    'box' => '<path d="M3 7l9-5 9 5v10l-9 5-9-5zM3 7l9 5 9-5M12 12v10"/>',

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
| 04. Prepare Product Gallery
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
| 05. Resolve Variant Options
|--------------------------------------------------------------------------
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

/*
|--------------------------------------------------------------------------
| 06. Responsive Variant Classes
|--------------------------------------------------------------------------
*/

$detailOptionClass = static function (
    bool $selected,
    bool $inStock
): string {
    $class = 'inline-flex min-h-11 min-w-0 max-w-full '
        . 'flex-col items-center justify-center '
        . 'rounded-lg border px-3 py-2.5 '
        . 'text-center text-sm font-semibold '
        . '[overflow-wrap:anywhere] transition '
        . 'focus-visible:outline-2 '
        . 'focus-visible:outline-offset-2 '
        . 'focus-visible:outline-blue-600 sm:px-4 ';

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

<!-- ==================================================
     BREADCRUMB
=================================================== -->

<nav
    aria-label="Đường dẫn"
    class="mb-3 flex min-w-0 flex-wrap items-center gap-x-2 gap-y-0 text-xs text-slate-500 sm:mb-5 sm:text-sm"
>

    <a
        href="/"
        class="inline-flex min-h-11 items-center hover:text-blue-600 focus-visible:outline-2 focus-visible:outline-blue-600"
    >
        Trang chủ
    </a>

    <?= $detailIcon('right', 'h-4 w-4 shrink-0') ?>

    <a
        href="/products"
        class="inline-flex min-h-11 items-center hover:text-blue-600 focus-visible:outline-2 focus-visible:outline-blue-600"
    >
        Điện thoại
    </a>

    <?= $detailIcon('right', 'h-4 w-4 shrink-0') ?>

    <span
        aria-current="page"
        class="min-w-0 max-w-full font-medium text-slate-800 [overflow-wrap:anywhere]"
    >

        <?= $detailEscape($detailName) ?>

    </span>

</nav>

<!-- ==================================================
     PRODUCT OVERVIEW
=================================================== -->

<section
    id="product-detail"
    aria-labelledby="detail-product-title"
    class="min-w-0 rounded-xl border border-slate-200 bg-white p-3 shadow-sm sm:rounded-2xl sm:p-5 lg:p-6"
>

    <div class="grid min-w-0 grid-cols-1 items-start gap-5 sm:gap-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,1fr)] lg:gap-8">

        <!-- ==================================================
             PRODUCT GALLERY
        =================================================== -->

        <div class="min-w-0">

            <!-- Main image -->

            <div
                id="detail-main-image-container"
                class="relative mx-auto flex aspect-square max-h-[480px] w-full min-w-0 items-center justify-center overflow-hidden rounded-xl bg-slate-50 p-3 sm:p-5"
            >

                <?php if ($detailPrimaryImage !== null): ?>

                    <img
                        id="detail-main-image"
                        src="<?= $detailEscape($detailPrimaryImage) ?>"
                        alt="<?= $detailEscape($detailName) ?>"
                        width="600"
                        height="600"
                        fetchpriority="high"
                        decoding="async"
                        class="h-full w-full object-contain"
                    >

                <?php endif; ?>

                <!-- Main image fallback -->

                <div
                    id="detail-main-fallback"
                    class="<?= $detailPrimaryImage !== null
                        ? 'hidden'
                        : 'flex' ?> h-full w-full min-w-0 flex-col items-center justify-center text-center text-slate-400"
                >

                    <?= $detailIcon(
                        'phone',
                        'h-20 w-20 shrink-0 sm:h-32 sm:w-32 lg:h-40 lg:w-40'
                    ) ?>

                    <p class="mt-3 px-2 text-xs sm:text-sm">

                        Chưa có hình ảnh

                    </p>

                </div>

            </div>

            <!-- Thumbnail gallery -->

            <?php if ($detailGallery !== []): ?>

                <div
                    id="detail-gallery"
                    aria-label="Thư viện ảnh sản phẩm"
                    class="mt-3 flex w-full min-w-0 max-w-full snap-x snap-proximity gap-2 overflow-x-auto overscroll-x-contain p-1 pb-3 sm:mt-4 sm:gap-3"
                >

                    <?php foreach ($detailGallery as $index => $url): ?>

                        <a
                            href="<?= $detailEscape($url) ?>"
                            data-gallery-image="<?= $detailEscape($url) ?>"
                            aria-label="Xem ảnh <?= $index + 1 ?>"
                            <?= $index === 0
                                ? 'aria-current="true"'
                                : '' ?>
                            class="flex h-16 w-16 shrink-0 snap-start items-center justify-center overflow-hidden rounded-lg border-2 bg-white p-1 transition focus-visible:outline-2 focus-visible:outline-blue-600 sm:h-20 sm:w-20 <?= $index === 0
                                ? 'border-blue-600'
                                : 'border-slate-200' ?>"
                        >

                            <img
                                src="<?= $detailEscape($url) ?>"
                                alt="<?= $detailEscape(
                                    $detailName . ' - ảnh ' . ($index + 1)
                                ) ?>"
                                loading="lazy"
                                decoding="async"
                                width="80"
                                height="80"
                                data-detail-image
                                class="h-full w-full object-contain"
                            >

                            <span
                                data-detail-image-fallback
                                class="hidden h-full w-full items-center justify-center text-slate-300"
                            >

                                <?= $detailIcon(
                                    'phone',
                                    'h-7 w-7'
                                ) ?>

                            </span>

                        </a>

                    <?php endforeach; ?>

                </div>

                <p class="mt-1 text-center text-xs text-slate-400">

                    Chọn ảnh nhỏ để xem ảnh sản phẩm

                </p>

            <?php endif; ?>

        </div>

        <!-- ==================================================
             PRODUCT INFORMATION
        =================================================== -->

        <div class="min-w-0">

            <!-- Brand -->

            <p class="mb-2 min-w-0 text-xs font-semibold uppercase tracking-wide text-blue-600 [overflow-wrap:anywhere] sm:text-sm">

                <?= $detailEscape(
                    $detailProduct['brand_name'] ?? ''
                ) ?>

            </p>

            <!-- Product name -->

            <h1
                id="detail-product-title"
                class="min-w-0 text-2xl leading-tight font-bold tracking-tight text-slate-900 [overflow-wrap:anywhere] sm:text-3xl"
            >

                <?= $detailEscape($detailName) ?>

            </h1>

            <!-- SKU and stock -->

            <div class="mt-3 flex min-w-0 flex-wrap items-center gap-2 text-xs sm:gap-3 sm:text-sm">

                <span class="min-w-0 max-w-full text-slate-500 [overflow-wrap:anywhere]">

                    SKU:
                    <?= $detailEscape(
                        $detailSelected['sku'] ?? ''
                    ) ?>

                </span>

                <?php if ($detailStock > 0): ?>

                    <span
                        id="detail-stock-status"
                        class="inline-flex shrink-0 items-center gap-1 rounded-full bg-green-50 px-3 py-1.5 font-medium text-green-700"
                    >

                        <?= $detailIcon(
                            'check',
                            'h-4 w-4 shrink-0'
                        ) ?>

                        Còn hàng

                    </span>

                <?php else: ?>

                    <span
                        id="detail-stock-status"
                        class="rounded-full bg-slate-100 px-3 py-1.5 font-medium text-slate-600"
                    >

                        Hết hàng

                    </span>

                <?php endif; ?>

            </div>

            <!-- ==================================================
                 VARIANT PRICE
            =================================================== -->

            <div class="my-4 min-w-0 rounded-xl bg-slate-50 p-3 sm:my-6 sm:p-4">

                <p class="mb-1 text-sm text-slate-500">

                    Giá bán

                </p>

                <p
                    id="detail-price"
                    class="min-w-0 text-2xl leading-tight font-bold text-red-600 [overflow-wrap:anywhere] sm:text-3xl xl:text-4xl"
                >

                    <?= $detailEscape(
                        $detailMoney($detailPrice)
                    ) ?>

                </p>

                <p class="mt-2 min-w-0 text-xs leading-relaxed text-slate-500 [overflow-wrap:anywhere]">

                    Giá áp dụng cho phiên bản

                    <?= $detailEscape($detailStorage) ?>

                    -

                    <?= $detailEscape($detailColor) ?>

                </p>

            </div>

            <!-- ==================================================
                 STORAGE OPTIONS
            =================================================== -->

            <section class="mb-5 min-w-0">

                <h2 class="mb-3 min-w-0 text-sm font-semibold text-slate-800 [overflow-wrap:anywhere]">

                    Dung lượng:

                    <span class="text-blue-600">

                        <?= $detailEscape($detailStorage) ?>

                    </span>

                </h2>

                <div
                    id="detail-storage-options"
                    class="flex min-w-0 flex-wrap gap-2"
                >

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

                        $isSelected =
                            $storage === $detailStorage;

                        $inStock =
                            (int) $option['stock'] > 0;

                        ?>

                        <a
                            href="<?= $detailEscape(
                                $detailVariantUrl(
                                    (int) $option['id']
                                )
                            ) ?>"
                            <?= $isSelected
                                ? 'aria-current="true"'
                                : '' ?>
                            class="<?= $detailOptionClass(
                                $isSelected,
                                $inStock
                            ) ?>"
                        >

                            <span class="min-w-0 max-w-full [overflow-wrap:anywhere]">

                                <?= $detailEscape($storage) ?>

                            </span>

                            <?php if (!$inStock): ?>

                                <span class="mt-0.5 text-xs font-normal">

                                    Hết hàng

                                </span>

                            <?php endif; ?>

                        </a>

                    <?php endforeach; ?>

                </div>

            </section>

            <!-- ==================================================
                 COLOR OPTIONS
            =================================================== -->

            <section class="mb-5 min-w-0 sm:mb-6">

                <h2 class="mb-3 min-w-0 text-sm font-semibold text-slate-800 [overflow-wrap:anywhere]">

                    Màu sắc:

                    <span class="text-blue-600">

                        <?= $detailEscape($detailColor) ?>

                    </span>

                </h2>

                <div
                    id="detail-color-options"
                    class="flex min-w-0 flex-wrap gap-2"
                >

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

                        $isSelected =
                            $color === $detailColor;

                        $inStock =
                            (int) $option['stock'] > 0;

                        ?>

                        <a
                            href="<?= $detailEscape(
                                $detailVariantUrl(
                                    (int) $option['id']
                                )
                            ) ?>"
                            <?= $isSelected
                                ? 'aria-current="true"'
                                : '' ?>
                            class="<?= $detailOptionClass(
                                $isSelected,
                                $inStock
                            ) ?>"
                        >

                            <span class="min-w-0 max-w-full [overflow-wrap:anywhere]">

                                <?= $detailEscape($color) ?>

                            </span>

                            <?php if (!$inStock): ?>

                                <span class="mt-0.5 text-xs font-normal">

                                    Hết hàng

                                </span>

                            <?php endif; ?>

                        </a>

                    <?php endforeach; ?>

                </div>

            </section>

            <!-- ==================================================
                 ADD TO CART
            =================================================== -->

            <?php if ($detailCanBuy): ?>

                <form
                    id="detail-cart-form"
                    action="/cart/add"
                    method="POST"
                    class="min-w-0 space-y-4 border-t border-slate-100 pt-5"
                >

                    <!-- CSRF Token -->

                    <input
                        type="hidden"
                        name="_token"
                        value="<?= $detailEscape($detailToken) ?>"
                    >

                    <!-- Selected variant -->

                    <input
                        type="hidden"
                        name="variant_id"
                        value="<?= $detailId ?>"
                    >

                    <!-- Quantity -->

                    <div class="min-w-0">

                        <label
                            for="detail-quantity"
                            class="mb-3 block text-sm font-semibold"
                        >

                            Số lượng mua

                        </label>

                        <div class="flex min-w-0 flex-col items-start gap-3 min-[430px]:flex-row min-[430px]:flex-wrap min-[430px]:items-center">

                            <div class="inline-flex w-full max-w-[220px] min-w-0 items-stretch overflow-hidden rounded-lg border border-slate-300 sm:w-auto">

                                <!-- Minus button -->

                                <button
                                    type="button"
                                    id="detail-quantity-minus"
                                    aria-label="Giảm số lượng"
                                    class="flex h-11 w-11 shrink-0 items-center justify-center bg-slate-50 transition hover:bg-slate-100 focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-blue-600 disabled:cursor-not-allowed disabled:opacity-40"
                                >

                                    <?= $detailIcon('minus') ?>

                                </button>

                                <!-- Quantity input -->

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
                                    class="h-11 w-20 min-w-0 flex-1 appearance-none border-x border-slate-300 bg-white px-1 text-center text-base font-semibold outline-none focus:bg-blue-50 focus:ring-2 focus:ring-inset focus:ring-blue-500 sm:text-sm [&::-webkit-inner-spin-button]:appearance-none [&::-webkit-outer-spin-button]:appearance-none"
                                >

                                <!-- Plus button -->

                                <button
                                    type="button"
                                    id="detail-quantity-plus"
                                    aria-label="Tăng số lượng"
                                    class="flex h-11 w-11 shrink-0 items-center justify-center bg-slate-50 transition hover:bg-slate-100 focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-blue-600 disabled:cursor-not-allowed disabled:opacity-40"
                                >

                                    <?= $detailIcon('plus') ?>

                                </button>

                            </div>

                            <span class="min-w-0 max-w-full text-xs text-slate-500 [overflow-wrap:anywhere] sm:text-sm">

                                <?= number_format(
                                    $detailStock,
                                    0,
                                    ',',
                                    '.'
                                ) ?>

                                sản phẩm có sẵn

                            </span>

                        </div>

                    </div>

                    <!-- Cart submit -->

                    <button
                        id="detail-add-to-cart"
                        type="submit"
                        class="flex min-h-12 w-full min-w-0 items-center justify-center gap-2 rounded-xl bg-blue-600 px-3 py-3 text-center text-sm font-bold text-white transition hover:bg-blue-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600 disabled:cursor-not-allowed disabled:opacity-60 sm:min-h-14 sm:gap-3 sm:px-5 sm:text-base"
                    >

                        <?= $detailIcon(
                            'cart',
                            'h-5 w-5 shrink-0 sm:h-6 sm:w-6'
                        ) ?>

                        <span class="min-w-0 [overflow-wrap:anywhere]">

                            Thêm vào giỏ hàng

                        </span>

                    </button>

                    <!-- View cart -->

                    <a
                        href="/cart"
                        class="flex min-h-11 w-full items-center justify-center rounded-xl border border-blue-200 px-3 py-3 text-center text-sm font-semibold text-blue-700 transition hover:bg-blue-50 focus-visible:outline-2 focus-visible:outline-blue-600"
                    >

                        Xem giỏ hàng

                    </a>

                </form>

            <?php else: ?>

                <!-- Unavailable purchase -->

                <div class="min-w-0 rounded-xl border border-slate-200 bg-slate-50 p-3 sm:p-4">

                    <button
                        id="detail-buy-disabled"
                        type="button"
                        disabled
                        class="min-h-12 w-full cursor-not-allowed rounded-lg bg-slate-200 px-3 py-3 text-center text-sm font-bold text-slate-500 [overflow-wrap:anywhere] sm:text-base"
                    >

                        <?php if ($detailIsAdmin): ?>

                            Tài khoản quản trị không thể mua hàng

                        <?php elseif ($detailStock <= 0): ?>

                            Phiên bản hiện không có hàng

                        <?php else: ?>

                            Chưa thể thêm vào giỏ hàng

                        <?php endif; ?>

                    </button>

                    <p class="mt-3 text-center text-xs leading-relaxed text-slate-500 sm:text-sm">

                        <?php if ($detailIsAdmin): ?>

                            Vui lòng sử dụng tài khoản khách hàng.

                        <?php elseif ($detailStock <= 0): ?>

                            Bạn có thể lựa chọn phiên bản khác.

                        <?php else: ?>

                            Vui lòng tải lại trang và thử lại.

                        <?php endif; ?>

                    </p>

                </div>

            <?php endif; ?>

            <!-- ==================================================
                 PURCHASE INFORMATION
            =================================================== -->

            <div class="mt-5 grid min-w-0 grid-cols-1 gap-3 sm:mt-6 sm:grid-cols-2">

                <!-- Delivery -->

                <div class="flex min-w-0 items-center gap-3 rounded-lg border border-slate-200 p-3">

                    <?= $detailIcon(
                        'truck',
                        'h-6 w-6 shrink-0 text-blue-600 sm:h-7 sm:w-7'
                    ) ?>

                    <div class="min-w-0">

                        <p class="text-sm font-semibold [overflow-wrap:anywhere]">

                            Giao hàng

                        </p>

                        <p class="mt-1 text-xs leading-relaxed text-slate-500 [overflow-wrap:anywhere]">

                            Theo địa chỉ nhận hàng

                        </p>

                    </div>

                </div>

                <!-- Payment -->

                <div class="flex min-w-0 items-center gap-3 rounded-lg border border-slate-200 p-3">

                    <?= $detailIcon(
                        'shield',
                        'h-6 w-6 shrink-0 text-blue-600 sm:h-7 sm:w-7'
                    ) ?>

                    <div class="min-w-0">

                        <p class="text-sm font-semibold [overflow-wrap:anywhere]">

                            Thanh toán

                        </p>

                        <p class="mt-1 text-xs leading-relaxed text-slate-500 [overflow-wrap:anywhere]">

                            COD và VNPay Sandbox

                        </p>

                    </div>

                </div>

            </div>

        </div>

    </div>

</section>

<!-- ==================================================
     SPECIFICATIONS AND DESCRIPTION
=================================================== -->

<div class="mt-5 grid min-w-0 grid-cols-1 items-start gap-4 sm:mt-6 sm:gap-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,1fr)]">

    <!-- ==================================================
         SPECIFICATIONS
    =================================================== -->

    <section
        id="detail-specifications"
        class="min-w-0 rounded-xl border border-slate-200 bg-white p-3 shadow-sm sm:p-5"
    >

        <h2 class="mb-4 flex min-w-0 items-center gap-2 text-lg font-bold text-slate-900 sm:mb-5 sm:text-xl">

            <?= $detailIcon(
                'phone',
                'h-5 w-5 shrink-0 text-blue-600 sm:h-6 sm:w-6'
            ) ?>

            <span class="min-w-0 [overflow-wrap:anywhere]">

                Thông số kỹ thuật

            </span>

        </h2>

        <?php if ($detailSpecs !== []): ?>

            <dl class="min-w-0 overflow-hidden rounded-lg border border-slate-200">

                <?php foreach ($detailSpecs as $index => $spec): ?>

                    <div class="grid min-w-0 grid-cols-1 gap-1 px-3 py-3 text-sm min-[375px]:grid-cols-[minmax(0,2fr)_minmax(0,3fr)] min-[375px]:gap-3 <?= $index % 2 === 0
                        ? 'bg-slate-50'
                        : 'bg-white' ?>">

                        <dt class="min-w-0 font-medium text-slate-600 [overflow-wrap:anywhere]">

                            <?= $detailEscape(
                                $spec['label'] ?? ''
                            ) ?>

                        </dt>

                        <dd class="min-w-0 font-medium text-slate-900 [overflow-wrap:anywhere]">

                            <?= $detailEscape(
                                $spec['value'] ?? ''
                            ) ?>

                        </dd>

                    </div>

                <?php endforeach; ?>

            </dl>

        <?php else: ?>

            <p class="text-sm leading-relaxed text-slate-500">

                Thông số kỹ thuật đang được cập nhật.

            </p>

        <?php endif; ?>

    </section>

    <!-- ==================================================
         DESCRIPTION
    =================================================== -->

    <section
        id="detail-description"
        class="min-w-0 rounded-xl border border-slate-200 bg-white p-3 shadow-sm sm:p-5"
    >

        <h2 class="mb-4 flex min-w-0 items-center gap-2 text-lg font-bold text-slate-900 sm:mb-5 sm:text-xl">

            <?= $detailIcon(
                'info',
                'h-5 w-5 shrink-0 text-blue-600 sm:h-6 sm:w-6'
            ) ?>

            <span class="min-w-0 [overflow-wrap:anywhere]">

                Mô tả sản phẩm

            </span>

        </h2>

        <?php if (!empty($detailProduct['description'])): ?>

            <div class="min-w-0 whitespace-pre-line text-sm leading-relaxed text-slate-700 [overflow-wrap:anywhere]"><?= $detailEscape(
                $detailProduct['description']
            ) ?></div>

        <?php else: ?>

            <p class="text-sm leading-relaxed text-slate-500">

                Mô tả sản phẩm đang được cập nhật.

            </p>

        <?php endif; ?>

    </section>

</div>

<!-- ==================================================
     RELATED PRODUCTS
=================================================== -->

<?php if ($detailRelated !== []): ?>

    <section
        id="detail-related-products"
        aria-labelledby="detail-related-title"
        class="mt-6 min-w-0 sm:mt-8"
    >

        <!-- Related heading -->

        <div class="mb-3 flex min-w-0 flex-wrap items-center justify-between gap-x-3 gap-y-1 sm:mb-5">

            <h2
                id="detail-related-title"
                class="min-w-0 text-xl font-bold text-slate-900 [overflow-wrap:anywhere] sm:text-2xl"
            >

                Sản phẩm liên quan

            </h2>

            <a
                href="/products"
                class="inline-flex min-h-11 items-center gap-1 text-sm font-semibold text-blue-600 hover:underline focus-visible:outline-2 focus-visible:outline-blue-600"
            >

                Xem tất cả

                <?= $detailIcon(
                    'right',
                    'h-4 w-4 shrink-0'
                ) ?>

            </a>

        </div>

        <!-- Related grid -->

        <div class="grid min-w-0 grid-cols-1 gap-3 min-[360px]:grid-cols-2 sm:grid-cols-3 sm:gap-4 lg:grid-cols-4">

            <?php foreach ($detailRelated as $related): ?>

                <?php

                $relatedName =
                    (string) ($related['name'] ?? '');

                $relatedUrl = '/products/'
                    . rawurlencode(
                        (string) ($related['slug'] ?? '')
                    );

                $relatedImage = $detailImageUrl(
                    $related['thumbnail'] ?? null
                );

                $relatedMin =
                    $related['min_price'] ?? null;

                $relatedMax =
                    $related['max_price'] ?? null;

                $relatedStock =
                    (int) ($related['total_stock'] ?? 0);

                ?>

                <article class="group flex min-w-0 flex-col overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm transition hover:border-blue-300 hover:shadow-md sm:rounded-2xl">

                    <!-- Related image -->

                    <a
                        href="<?= $detailEscape($relatedUrl) ?>"
                        aria-label="<?= $detailEscape($relatedName) ?>"
                        class="relative block aspect-square min-w-0 overflow-hidden bg-slate-50 p-3 focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-blue-600 sm:p-4"
                    >

                        <?php if ($relatedImage !== null): ?>

                            <img
                                src="<?= $detailEscape($relatedImage) ?>"
                                alt="<?= $detailEscape($relatedName) ?>"
                                loading="lazy"
                                decoding="async"
                                width="300"
                                height="300"
                                data-detail-image
                                class="h-full w-full object-contain transition duration-300 motion-safe:group-hover:scale-105"
                            >

                        <?php endif; ?>

                        <div
                            data-detail-image-fallback
                            class="<?= $relatedImage !== null
                                ? 'hidden'
                                : 'flex' ?> h-full w-full items-center justify-center text-slate-300"
                        >

                            <?= $detailIcon(
                                'phone',
                                'h-16 w-16 sm:h-20 sm:w-20'
                            ) ?>

                        </div>

                        <?php if ($relatedStock <= 0): ?>

                            <span class="absolute top-2 left-2 rounded-md bg-slate-700 px-2 py-1 text-[10px] font-semibold text-white sm:text-xs">

                                Hết hàng

                            </span>

                        <?php endif; ?>

                    </a>

                    <!-- Related information -->

                    <div class="flex min-w-0 flex-1 flex-col p-3 sm:p-4">

                        <p class="mb-1 min-w-0 truncate text-xs font-medium uppercase text-slate-500">

                            <?= $detailEscape(
                                $related['brand_name'] ?? ''
                            ) ?>

                        </p>

                        <h3 class="mb-3 line-clamp-2 min-h-10 text-sm leading-5 font-bold text-slate-900 [overflow-wrap:anywhere] sm:min-h-12 sm:text-base sm:leading-6">

                            <a
                                href="<?= $detailEscape($relatedUrl) ?>"
                                class="hover:text-blue-600 focus-visible:outline-2 focus-visible:outline-blue-600"
                            >

                                <?= $detailEscape($relatedName) ?>

                            </a>

                        </h3>

                        <!-- Related price -->

                        <div class="mt-auto min-w-0">

                            <?php if ($relatedMin !== null): ?>

                                <p class="text-xs text-slate-500">

                                    <?= $relatedMax !== null
                                        && $relatedMin !== $relatedMax
                                        ? 'Giá từ'
                                        : 'Giá bán' ?>

                                </p>

                                <p class="mt-1 text-base leading-tight font-bold text-red-600 [overflow-wrap:anywhere] sm:text-lg">

                                    <?= $detailEscape(
                                        $detailMoney(
                                            (int) $relatedMin
                                        )
                                    ) ?>

                                </p>

                            <?php else: ?>

                                <p class="text-sm text-slate-500">

                                    Chưa có giá

                                </p>

                            <?php endif; ?>

                        </div>

                        <!-- Related stock -->

                        <div class="mt-3 flex min-w-0 items-center gap-1.5 text-xs font-medium">

                            <?php if ($relatedStock > 0): ?>

                                <?= $detailIcon(
                                    'check',
                                    'h-4 w-4 shrink-0 text-green-600'
                                ) ?>

                                <span class="text-green-700">

                                    Còn hàng

                                </span>

                            <?php else: ?>

                                <?= $detailIcon(
                                    'box',
                                    'h-4 w-4 shrink-0 text-slate-400'
                                ) ?>

                                <span class="text-slate-500">

                                    Hết hàng

                                </span>

                            <?php endif; ?>

                        </div>

                        <!-- Related detail button -->

                        <a
                            href="<?= $detailEscape($relatedUrl) ?>"
                            class="mt-4 flex min-h-11 w-full min-w-0 items-center justify-center gap-1 rounded-lg border border-blue-200 bg-blue-50 px-2 py-2.5 text-center text-xs font-semibold text-blue-700 transition hover:border-blue-600 hover:bg-blue-600 hover:text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600 sm:text-sm"
                        >

                            Xem chi tiết

                            <?= $detailIcon(
                                'right',
                                'h-4 w-4 shrink-0'
                            ) ?>

                        </a>

                    </div>

                </article>

            <?php endforeach; ?>

        </div>

    </section>

<?php endif; ?>

<!-- ==================================================
     PRODUCT DETAIL INTERACTIONS
=================================================== -->

<script>
    (() => {

        'use strict';

        /*
        |--------------------------------------------------------------------------
        | 01. Thumbnail And Related Image Fallback
        |--------------------------------------------------------------------------
        */

        const detailImages = document.querySelectorAll(
            '[data-detail-image]'
        );

        detailImages.forEach((image) => {

            const parent = image.parentElement;

            if (!parent) {
                return;
            }

            const fallback = parent.querySelector(
                '[data-detail-image-fallback]'
            );

            if (!fallback) {
                return;
            }

            const showFallback = () => {

                image.classList.add('hidden');

                fallback.classList.remove('hidden');

                fallback.classList.add('flex');

            };

            image.addEventListener(
                'error',
                showFallback,
                { once: true }
            );

            if (
                image.complete
                && image.naturalWidth === 0
            ) {
                showFallback();
            }

        });

        /*
        |--------------------------------------------------------------------------
        | 02. Main Product Image Gallery
        |--------------------------------------------------------------------------
        */

        const mainImage = document.getElementById(
            'detail-main-image'
        );

        const mainFallback = document.getElementById(
            'detail-main-fallback'
        );

        const thumbnails = document.querySelectorAll(
            '[data-gallery-image]'
        );

        if (mainImage && mainFallback) {

            const showMainFallback = () => {

                mainImage.classList.add('hidden');

                mainFallback.classList.remove('hidden');

                mainFallback.classList.add('flex');

            };

            const showMainImage = () => {

                mainImage.classList.remove('hidden');

                mainFallback.classList.add('hidden');

                mainFallback.classList.remove('flex');

            };

            mainImage.addEventListener(
                'error',
                showMainFallback
            );

            mainImage.addEventListener(
                'load',
                showMainImage
            );

            if (
                mainImage.complete
                && mainImage.naturalWidth === 0
            ) {
                showMainFallback();
            }

            thumbnails.forEach((thumbnail) => {

                thumbnail.addEventListener(
                    'click',
                    (event) => {

                        // Preserve opening links in a new tab.

                        if (
                            event.ctrlKey
                            || event.metaKey
                            || event.shiftKey
                            || event.altKey
                        ) {
                            return;
                        }

                        event.preventDefault();

                        const source =
                            thumbnail.dataset.galleryImage;

                        if (!source) {
                            return;
                        }

                        const image =
                            thumbnail.querySelector('img');

                        if (image) {
                            mainImage.alt = image.alt;
                        }

                        if (
                            mainImage.getAttribute('src')
                            !== source
                        ) {
                            showMainFallback();

                            mainImage.src = source;
                        }

                        if (mainImage.complete) {

                            if (mainImage.naturalWidth > 0) {
                                showMainImage();
                            } else {
                                showMainFallback();
                            }

                        }

                        thumbnails.forEach((item) => {

                            item.classList.remove(
                                'border-blue-600'
                            );

                            item.classList.add(
                                'border-slate-200'
                            );

                            item.removeAttribute(
                                'aria-current'
                            );

                        });

                        thumbnail.classList.remove(
                            'border-slate-200'
                        );

                        thumbnail.classList.add(
                            'border-blue-600'
                        );

                        thumbnail.setAttribute(
                            'aria-current',
                            'true'
                        );

                    }
                );

            });

        }

        /*
        |--------------------------------------------------------------------------
        | 03. Quantity Controls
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

        if (
            !quantity
            || !minus
            || !plus
            || !cartForm
        ) {
            return;
        }

        const min = Number(quantity.min);

        const max = Number(quantity.max);

        if (
            !Number.isSafeInteger(min)
            || !Number.isSafeInteger(max)
            || min < 1
            || max < min
        ) {
            return;
        }

        /*
        |--------------------------------------------------------------------------
        | 04. Normalize Quantity
        |--------------------------------------------------------------------------
        */

        const normalizeQuantity = () => {

            const parsed = Number(quantity.value);

            const value = Number.isFinite(parsed)
                ? Math.trunc(parsed)
                : min;

            return Math.min(
                max,
                Math.max(min, value)
            );

        };

        const updateButtons = () => {

            const value = normalizeQuantity();

            minus.disabled = value <= min;

            plus.disabled = value >= max;

        };

        /*
        |--------------------------------------------------------------------------
        | 05. Minus And Plus Events
        |--------------------------------------------------------------------------
        */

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

        quantity.addEventListener(
            'input',
            updateButtons
        );

        quantity.addEventListener('change', () => {

            quantity.value = normalizeQuantity();

            updateButtons();

        });

        /*
        |--------------------------------------------------------------------------
        | 06. Validate Cart Submission
        |--------------------------------------------------------------------------
        */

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
