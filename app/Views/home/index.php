<?php

declare(strict_types=1);

use App\Core\View;

/*
|--------------------------------------------------------------------------
| 01. Normalize view data
|--------------------------------------------------------------------------
*/

$homeProducts = $latestProducts ?? [];

$homeBrands = $brands ?? [];

$homeCategories = $categories ?? [];

$homeTotal = (int) ($totalProducts ?? 0);

$homeCatalogUrl = '/products';

/*
|--------------------------------------------------------------------------
| 02. Format product price
|--------------------------------------------------------------------------
*/

$homeFormatPrice = static function (
    int $price
): string {
    return number_format(
        $price,
        0,
        ',',
        '.'
    ) . ' đ';
};

/*
|--------------------------------------------------------------------------
| 03. Build catalog filter URL
|--------------------------------------------------------------------------
*/

$homeFilterUrl = static function (
    string $key,
    string $slug
) use ($homeCatalogUrl): string {
    return $homeCatalogUrl . '?' . http_build_query(
        [$key => $slug],
        '',
        '&',
        PHP_QUERY_RFC3986
    );
};

/*
|--------------------------------------------------------------------------
| 04. Validate product image path
|--------------------------------------------------------------------------
*/

$homeImageUrl = static function (
    mixed $path
): ?string {
    if (
        !is_string($path)
        || preg_match(
            '#\Auploads/products/[a-f0-9]{32}\.(jpg|png|webp)\z#',
            $path
        ) !== 1
    ) {
        return null;
    }

    return '/' . $path;
};

/*
|--------------------------------------------------------------------------
| 05. Store features
|--------------------------------------------------------------------------
*/

$homeFeatures = [
    [
        'title' => 'Đa dạng lựa chọn',
        'description' => 'Nhiều thương hiệu và cấu hình',
        'icon' => '<rect x="5" y="2" width="14" height="20" rx="3"/><path d="M12 18h.01"/>',
    ],
    [
        'title' => 'Mua sắm an toàn',
        'description' => 'Bảo vệ thông tin tài khoản',
        'icon' => '<path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11Z"/><path d="m9 12 2 2 4-4"/>',
    ],
    [
        'title' => 'Đặt hàng tiện lợi',
        'description' => 'Thanh toán COD và VNPay',
        'icon' => '<path d="M3 3h18v18H3zM3 8h18M8 15h3M14 15h3"/>',
    ],
];

?>

<div class="w-full min-w-0 space-y-7 sm:space-y-10 lg:space-y-14">

    <!-- ==================================================
         HERO BANNER
    =================================================== -->

    <section
        aria-labelledby="home-hero-title"
        class="relative isolate overflow-hidden rounded-2xl bg-linear-to-br from-slate-950 via-blue-950 to-blue-800 sm:rounded-3xl"
    >

        <div class="grid min-w-0 items-center gap-5 px-4 py-7 sm:gap-8 sm:px-8 sm:py-10 lg:grid-cols-2 lg:px-12 lg:py-14 xl:px-14 xl:py-16">

            <!-- Hero content -->

            <div class="relative z-10 min-w-0">

                <span class="inline-flex max-w-full rounded-full border border-blue-400/30 bg-blue-400/10 px-3 py-2 text-[10px] font-semibold tracking-wide text-blue-200 sm:px-4 sm:text-xs">

                    KHÁM PHÁ CÔNG NGHỆ

                </span>

                <h1
                    id="home-hero-title"
                    class="mt-4 text-3xl leading-tight font-extrabold tracking-tight text-white [overflow-wrap:anywhere] sm:mt-6 sm:text-5xl lg:text-5xl xl:text-6xl"
                >

                    Công nghệ

                    <span class="block text-blue-300">

                        trong tầm tay

                    </span>

                </h1>

                <p class="mt-4 max-w-lg text-sm leading-relaxed text-slate-300 sm:mt-5 sm:text-base lg:text-lg">

                    Khám phá các dòng điện thoại với nhiều thương hiệu,
                    cấu hình và mức giá phù hợp với nhu cầu của bạn.

                </p>

                <!-- Hero actions -->

                <div class="mt-6 grid grid-cols-1 gap-3 min-[480px]:flex min-[480px]:flex-wrap sm:mt-8">

                    <a
                        href="<?= View::escape($homeCatalogUrl) ?>"
                        class="inline-flex min-h-11 min-w-0 items-center justify-center gap-2 rounded-xl bg-blue-600 px-4 py-3 text-center text-sm font-semibold text-white transition hover:bg-blue-500 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white sm:px-6"
                    >

                        Khám phá ngay

                        <svg
                            class="h-5 w-5 shrink-0"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                            aria-hidden="true"
                        >
                            <path d="M5 12h14m-7-7 7 7-7 7"/>
                        </svg>

                    </a>

                    <a
                        href="#home-latest-products"
                        class="inline-flex min-h-11 min-w-0 items-center justify-center rounded-xl border border-white/30 px-4 py-3 text-center text-sm font-semibold text-white transition hover:bg-white/10 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white sm:px-6"
                    >

                        Sản phẩm mới

                    </a>

                </div>

                <p class="mt-5 text-xs text-blue-200 sm:mt-6 sm:text-sm">

                    <?= number_format($homeTotal, 0, ',', '.') ?>
                    sản phẩm trong danh mục

                </p>

            </div>

            <!-- Hero smartphone SVG -->

            <div class="relative mx-auto w-full min-w-0 max-w-56 sm:max-w-xs lg:max-w-md">

                <svg
                    viewBox="0 0 440 340"
                    class="block h-auto w-full"
                    xmlns="http://www.w3.org/2000/svg"
                    aria-hidden="true"
                    focusable="false"
                >

                    <defs>

                        <linearGradient
                            id="home-phone-screen"
                            x1="0"
                            y1="0"
                            x2="1"
                            y2="1"
                        >
                            <stop offset="0%" stop-color="#93c5fd"/>
                            <stop offset="50%" stop-color="#2563eb"/>
                            <stop offset="100%" stop-color="#172554"/>
                        </linearGradient>

                        <linearGradient
                            id="home-phone-body"
                            x1="0"
                            y1="0"
                            x2="1"
                            y2="1"
                        >
                            <stop offset="0%" stop-color="#e2e8f0"/>
                            <stop offset="100%" stop-color="#64748b"/>
                        </linearGradient>

                    </defs>

                    <circle
                        cx="220"
                        cy="170"
                        r="145"
                        fill="#60a5fa"
                        opacity=".12"
                    />

                    <circle
                        cx="220"
                        cy="170"
                        r="115"
                        fill="none"
                        stroke="#93c5fd"
                        opacity=".2"
                    />

                    <!-- Rear phone -->

                    <g transform="rotate(15 285 165)">

                        <rect
                            x="215"
                            y="30"
                            width="145"
                            height="280"
                            rx="24"
                            fill="url(#home-phone-body)"
                            stroke="#cbd5e1"
                            stroke-width="2"
                        />

                        <rect
                            x="228"
                            y="43"
                            width="76"
                            height="79"
                            rx="17"
                            fill="#475569"
                        />

                        <g
                            fill="#0f172a"
                            stroke="#94a3b8"
                            stroke-width="3"
                        >
                            <circle cx="249" cy="64" r="15"/>
                            <circle cx="283" cy="82" r="15"/>
                            <circle cx="249" cy="100" r="15"/>
                        </g>

                        <circle
                            cx="283"
                            cy="108"
                            r="5"
                            fill="#f8fafc"
                        />

                    </g>

                    <!-- Front phone -->

                    <g transform="rotate(-12 160 170)">

                        <rect
                            x="85"
                            y="30"
                            width="150"
                            height="285"
                            rx="25"
                            fill="#020617"
                            stroke="#94a3b8"
                            stroke-width="3"
                        />

                        <rect
                            x="92"
                            y="37"
                            width="136"
                            height="271"
                            rx="20"
                            fill="url(#home-phone-screen)"
                        />

                        <path
                            d="M92 180 Q160 65 228 140 V285 Q170 330 92 250Z"
                            fill="#60a5fa"
                            opacity=".5"
                        />

                        <path
                            d="M92 120 Q160 270 228 170 V285 Q150 325 92 240Z"
                            fill="#1e40af"
                            opacity=".7"
                        />

                        <rect
                            x="133"
                            y="45"
                            width="54"
                            height="13"
                            rx="7"
                            fill="#020617"
                        />

                        <rect
                            x="133"
                            y="294"
                            width="54"
                            height="4"
                            rx="2"
                            fill="#ffffff"
                            opacity=".8"
                        />

                    </g>

                </svg>

            </div>

        </div>

    </section>

    <!-- ==================================================
         STORE FEATURES
    =================================================== -->

    <section
        aria-label="Tiện ích mua sắm"
        class="grid min-w-0 grid-cols-1 gap-3 md:grid-cols-3 lg:gap-4"
    >

        <?php foreach ($homeFeatures as $homeFeature): ?>

            <article class="flex min-w-0 items-center gap-3 rounded-xl border border-slate-200 bg-white p-3 sm:rounded-2xl sm:p-4 md:items-start xl:items-center xl:gap-4 xl:p-5">

                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-600 xl:h-12 xl:w-12">

                    <svg
                        class="h-6 w-6"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.8"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        aria-hidden="true"
                    >
                        <?= $homeFeature['icon'] ?>
                    </svg>

                </span>

                <div class="min-w-0 flex-1">

                    <h2 class="text-sm font-semibold text-slate-900 [overflow-wrap:anywhere] lg:text-base">

                        <?= View::escape($homeFeature['title']) ?>

                    </h2>

                    <p class="mt-1 text-xs leading-relaxed text-slate-500 [overflow-wrap:anywhere] lg:text-sm">

                        <?= View::escape($homeFeature['description']) ?>

                    </p>

                </div>

            </article>

        <?php endforeach; ?>

    </section>

    <!-- ==================================================
         PRODUCT CATEGORIES
    =================================================== -->

    <?php if ($homeCategories !== []): ?>

        <section
            aria-labelledby="home-category-title"
            class="min-w-0"
        >

            <h2
                id="home-category-title"
                class="mb-3 text-xl font-bold text-slate-900 sm:mb-5 sm:text-2xl"
            >

                Danh mục sản phẩm

            </h2>

            <div class="grid grid-cols-2 gap-2 sm:grid-cols-3 sm:gap-3 lg:grid-cols-4 xl:grid-cols-6">

                <?php foreach ($homeCategories as $homeCategory): ?>

                    <a
                        href="<?= View::escape(
                            $homeFilterUrl(
                                'category',
                                $homeCategory['slug']
                            )
                        ) ?>"
                        class="flex min-h-12 min-w-0 items-center gap-2 rounded-xl border border-slate-200 bg-white px-3 py-3 text-xs font-medium text-slate-700 transition hover:border-blue-500 hover:bg-blue-50 hover:text-blue-600 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600 sm:text-sm"
                    >

                        <svg
                            class="h-5 w-5 shrink-0 text-blue-600"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.8"
                            aria-hidden="true"
                        >
                            <rect x="5" y="2" width="14" height="20" rx="3"/>
                            <path d="M12 18h.01"/>
                        </svg>

                        <span class="min-w-0 [overflow-wrap:anywhere]">

                            <?= View::escape($homeCategory['name']) ?>

                        </span>

                    </a>

                <?php endforeach; ?>

            </div>

        </section>

    <?php endif; ?>

    <!-- ==================================================
         PRODUCT BRANDS
    =================================================== -->

    <?php if ($homeBrands !== []): ?>

        <section
            aria-labelledby="home-brand-title"
            class="min-w-0"
        >

            <h2
                id="home-brand-title"
                class="mb-3 text-xl font-bold text-slate-900 sm:mb-5 sm:text-2xl"
            >

                Thương hiệu điện thoại

            </h2>

            <div class="grid grid-cols-2 gap-2 sm:grid-cols-3 sm:gap-3 md:grid-cols-4 lg:grid-cols-6">

                <?php foreach ($homeBrands as $homeBrand): ?>

                    <a
                        href="<?= View::escape(
                            $homeFilterUrl(
                                'brand',
                                $homeBrand['slug']
                            )
                        ) ?>"
                        class="flex min-h-16 min-w-0 items-center justify-center rounded-xl border border-slate-200 bg-white p-3 text-center text-sm font-bold text-slate-700 transition hover:border-blue-500 hover:text-blue-600 hover:shadow-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600 sm:min-h-20 sm:p-4 sm:text-base"
                    >

                        <span class="min-w-0 [overflow-wrap:anywhere]">

                            <?= View::escape($homeBrand['name']) ?>

                        </span>

                    </a>

                <?php endforeach; ?>

            </div>

        </section>

    <?php endif; ?>

    <!-- ==================================================
         LATEST PRODUCTS
    =================================================== -->

    <section
        id="home-latest-products"
        aria-labelledby="home-products-title"
        class="min-w-0 scroll-mt-36 lg:scroll-mt-40"
    >

        <!-- Section heading -->

        <div class="mb-4 flex min-w-0 flex-col items-start justify-between gap-2 sm:mb-6 sm:flex-row sm:items-center sm:gap-4">

            <div class="min-w-0">

                <h2
                    id="home-products-title"
                    class="text-xl font-bold text-slate-900 sm:text-2xl lg:text-3xl"
                >

                    Sản phẩm mới nhất

                </h2>

                <p class="mt-1.5 text-xs leading-relaxed text-slate-500 sm:mt-2 sm:text-sm">

                    Khám phá những sản phẩm vừa được cập nhật.

                </p>

            </div>

            <a
                href="<?= View::escape($homeCatalogUrl) ?>"
                class="inline-flex min-h-11 shrink-0 items-center gap-2 rounded-lg text-sm font-semibold text-blue-600 hover:text-blue-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600"
            >

                Xem tất cả

                <svg
                    class="h-5 w-5 shrink-0"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                    aria-hidden="true"
                >
                    <path d="M5 12h14m-7-7 7 7-7 7"/>
                </svg>

            </a>

        </div>

        <?php if ($homeProducts === []): ?>

            <!-- Empty state -->

            <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-4 py-10 text-center sm:px-6 sm:py-16">

                <svg
                    class="mx-auto h-12 w-12 text-slate-300 sm:h-16 sm:w-16"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.5"
                    aria-hidden="true"
                >
                    <rect x="5" y="2" width="14" height="20" rx="3"/>
                    <path d="M12 18h.01"/>
                </svg>

                <h3 class="mt-4 text-base font-semibold text-slate-900 sm:text-lg">

                    Chưa có sản phẩm

                </h3>

                <p class="mt-2 text-sm leading-relaxed text-slate-500">

                    Sản phẩm mới sẽ được cập nhật tại đây.

                </p>

            </div>

        <?php else: ?>

            <!-- Responsive product grid -->

            <div class="grid min-w-0 grid-cols-1 gap-3 min-[360px]:grid-cols-2 sm:grid-cols-3 sm:gap-4 lg:grid-cols-4 lg:gap-5">

                <?php foreach ($homeProducts as $homeProduct): ?>

                    <?php

                    $homeProductUrl = '/products/'
                        . rawurlencode($homeProduct['slug']);

                    $homeThumbnail = $homeImageUrl(
                        $homeProduct['thumbnail'] ?? null
                    );

                    $homeInStock =
                        (int) ($homeProduct['total_stock'] ?? 0) > 0;

                    $homeMinPrice =
                        $homeProduct['min_price'] ?? null;

                    $homeMaxPrice =
                        $homeProduct['max_price'] ?? null;

                    $homeRam =
                        $homeProduct['specs']['ram'] ?? null;

                    ?>

                    <article class="group flex min-w-0 flex-col overflow-hidden rounded-xl border border-slate-200 bg-white transition hover:border-blue-300 hover:shadow-lg sm:rounded-2xl">

                        <!-- Product image -->

                        <a
                            href="<?= View::escape($homeProductUrl) ?>"
                            class="relative block aspect-square min-w-0 overflow-hidden bg-slate-50 p-3 focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-blue-600 sm:p-4"
                        >

                            <?php if ($homeThumbnail !== null): ?>

                                <img
                                    src="<?= View::escape($homeThumbnail) ?>"
                                    alt="<?= View::escape($homeProduct['name']) ?>"
                                    loading="lazy"
                                    decoding="async"
                                    data-home-product-image
                                    class="h-full w-full object-contain transition duration-300 motion-safe:group-hover:scale-105"
                                >

                            <?php endif; ?>

                            <!-- Image fallback -->

                            <div
                                data-home-image-fallback
                                class="<?= $homeThumbnail !== null ? 'hidden ' : '' ?>h-full w-full items-center justify-center text-slate-300 <?= $homeThumbnail === null ? 'flex' : '' ?>"
                            >

                                <svg
                                    class="h-16 w-16 sm:h-20 sm:w-20"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="1.2"
                                    aria-hidden="true"
                                >
                                    <rect x="5" y="2" width="14" height="20" rx="3"/>
                                    <path d="M12 18h.01"/>
                                </svg>

                                <span class="sr-only">

                                    <?= View::escape($homeProduct['name']) ?>

                                </span>

                            </div>

                            <?php if (!$homeInStock): ?>

                                <span class="absolute top-2 left-2 max-w-[calc(100%-1rem)] rounded-md bg-slate-700 px-2 py-1 text-[10px] font-medium text-white sm:top-3 sm:left-3 sm:text-xs">

                                    Hết hàng

                                </span>

                            <?php endif; ?>

                        </a>

                        <!-- Product information -->

                        <div class="flex min-w-0 flex-1 flex-col p-3 sm:p-4">

                            <!-- Brand -->

                            <p class="min-w-0 truncate text-xs font-medium text-slate-500">

                                <?= View::escape(
                                    $homeProduct['brand_name'] ?? ''
                                ) ?>

                            </p>

                            <!-- Product name -->

                            <h3 class="mt-2 line-clamp-2 min-h-10 text-sm leading-5 font-semibold text-slate-900 [overflow-wrap:anywhere] sm:min-h-12 sm:text-base sm:leading-6">

                                <a
                                    href="<?= View::escape($homeProductUrl) ?>"
                                    class="hover:text-blue-600 focus-visible:outline-2 focus-visible:outline-blue-600"
                                >

                                    <?= View::escape($homeProduct['name']) ?>

                                </a>

                            </h3>

                            <!-- Specifications -->

                            <div class="mt-2 flex min-h-7 min-w-0 flex-wrap gap-1.5 sm:mt-3">

                                <?php if (is_string($homeRam) && $homeRam !== ''): ?>

                                    <span class="max-w-full rounded-md bg-slate-100 px-2 py-1 text-xs text-slate-600 [overflow-wrap:anywhere]">

                                        RAM <?= View::escape($homeRam) ?>

                                    </span>

                                <?php endif; ?>

                            </div>

                            <!-- Product price -->

                            <div class="mt-3 min-w-0 sm:mt-4">

                                <?php if (is_int($homeMinPrice)): ?>

                                    <p class="text-xs text-slate-500">

                                        <?= $homeMinPrice !== $homeMaxPrice
                                            ? 'Giá từ'
                                            : 'Giá bán' ?>

                                    </p>

                                    <p class="mt-1 text-base leading-tight font-bold text-red-600 [overflow-wrap:anywhere] sm:text-lg xl:text-xl">

                                        <?= View::escape(
                                            $homeFormatPrice($homeMinPrice)
                                        ) ?>

                                    </p>

                                <?php else: ?>

                                    <p class="text-sm font-semibold text-slate-600">

                                        Chưa có giá

                                    </p>

                                <?php endif; ?>

                            </div>

                            <!-- Stock status -->

                            <div class="mt-3 mb-3 flex min-w-0 items-center gap-1.5 text-xs sm:mb-4">

                                <span class="h-2 w-2 shrink-0 rounded-full <?= $homeInStock
                                    ? 'bg-green-500'
                                    : 'bg-slate-400' ?>">
                                </span>

                                <span class="min-w-0 [overflow-wrap:anywhere] <?= $homeInStock
                                    ? 'text-green-700'
                                    : 'text-slate-500' ?>">

                                    <?= $homeInStock
                                        ? 'Còn hàng'
                                        : 'Tạm hết hàng' ?>

                                </span>

                            </div>

                            <!-- Product action -->

                            <a
                                href="<?= View::escape($homeProductUrl) ?>"
                                class="mt-auto flex min-h-11 w-full min-w-0 items-center justify-center rounded-lg border border-blue-200 bg-blue-50 px-2 py-2.5 text-center text-xs font-semibold text-blue-600 transition hover:border-blue-600 hover:bg-blue-600 hover:text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600 sm:rounded-xl sm:px-3 sm:text-sm"
                            >

                                Xem chi tiết

                            </a>

                        </div>

                    </article>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>

    </section>

    <!-- ==================================================
         BOTTOM CALL TO ACTION
    =================================================== -->

    <section class="flex min-w-0 flex-col items-start justify-between gap-4 rounded-2xl bg-blue-50 p-4 sm:gap-6 sm:p-6 lg:flex-row lg:items-center lg:p-8">

        <div class="min-w-0 flex-1">

            <h2 class="text-lg font-bold text-slate-900 [overflow-wrap:anywhere] sm:text-xl">

                Tìm chiếc điện thoại phù hợp với bạn

            </h2>

            <p class="mt-2 text-sm leading-relaxed text-slate-600">

                Lọc sản phẩm theo thương hiệu, RAM, dung lượng và mức giá.

            </p>

        </div>

        <a
            href="<?= View::escape($homeCatalogUrl) ?>"
            class="inline-flex min-h-11 w-full min-w-0 items-center justify-center rounded-xl bg-blue-600 px-4 py-3 text-center text-sm font-semibold text-white transition hover:bg-blue-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600 sm:w-auto sm:px-6 lg:shrink-0"
        >

            Xem danh sách điện thoại

        </a>

    </section>

</div>

<!-- ==================================================
     PRODUCT IMAGE FALLBACK
=================================================== -->

<script>
    (() => {

        'use strict';

        const images = document.querySelectorAll(
            '[data-home-product-image]'
        );

        images.forEach((image) => {

            const showFallback = () => {

                const parent = image.parentElement;

                if (!parent) {
                    return;
                }

                const fallback = parent.querySelector(
                    '[data-home-image-fallback]'
                );

                if (!fallback) {
                    return;
                }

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

    })();
</script>
