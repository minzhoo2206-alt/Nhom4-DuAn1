<?php

declare(strict_types=1);

use App\Core\View;

/*
|--------------------------------------------------------------------------
| Normalize view data
|--------------------------------------------------------------------------
*/

$homeProducts = $latestProducts ?? [];

$homeBrands = $brands ?? [];

$homeCategories = $categories ?? [];

$homeTotal = (int) ($totalProducts ?? 0);

$homeCatalogUrl = '/products';

/*
|--------------------------------------------------------------------------
| Format product price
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
| Build catalog filter URL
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
| Validate product image path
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
| Store features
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

<div class="mx-auto w-full max-w-7xl space-y-10 px-4 py-6 sm:px-6 lg:space-y-14 lg:px-8 lg:py-8">

    <!-- Hero Banner -->
    <section
        aria-labelledby="home-hero-title"
        class="relative isolate overflow-hidden rounded-3xl bg-linear-to-br from-slate-950 via-blue-950 to-blue-800"
    >

        <div class="grid items-center gap-8 px-6 py-12 sm:px-10 lg:grid-cols-2 lg:px-14 lg:py-16">

            <!-- Hero content -->
            <div class="relative z-10">

                <span class="inline-flex rounded-full border border-blue-400/30 bg-blue-400/10 px-4 py-2 text-xs font-semibold tracking-wide text-blue-200">

                    KHÁM PHÁ CÔNG NGHỆ

                </span>

                <h1
                    id="home-hero-title"
                    class="mt-6 text-4xl leading-tight font-extrabold tracking-tight text-white sm:text-5xl lg:text-6xl"
                >

                    Công nghệ

                    <span class="block text-blue-300">
                        trong tầm tay
                    </span>

                </h1>

                <p class="mt-5 max-w-lg text-base leading-relaxed text-slate-300 sm:text-lg">

                    Khám phá các dòng điện thoại với nhiều thương hiệu,
                    cấu hình và mức giá phù hợp với nhu cầu của bạn.

                </p>

                <div class="mt-8 flex flex-wrap gap-3">

                    <a
                        href="<?= View::escape($homeCatalogUrl) ?>"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-blue-600 px-6 py-3.5 text-sm font-semibold text-white transition hover:bg-blue-500"
                    >

                        Khám phá ngay

                        <svg
                            class="h-5 w-5"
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
                        class="inline-flex items-center justify-center rounded-xl border border-white/30 px-6 py-3.5 text-sm font-semibold text-white transition hover:bg-white/10"
                    >

                        Sản phẩm mới

                    </a>

                </div>

                <p class="mt-6 text-sm text-blue-200">

                    <?= number_format($homeTotal, 0, ',', '.') ?>
                    sản phẩm trong danh mục

                </p>

            </div>

            <!-- Hero smartphone SVG -->
            <div class="relative mx-auto w-full max-w-sm lg:max-w-md">

                <svg
                    viewBox="0 0 440 340"
                    class="h-auto w-full"
                    xmlns="http://www.w3.org/2000/svg"
                    aria-hidden="true"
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

    <!-- Store features -->
    <section
        aria-label="Tiện ích mua sắm"
        class="grid gap-4 sm:grid-cols-3"
    >

        <?php foreach ($homeFeatures as $homeFeature): ?>

            <article class="flex items-center gap-4 rounded-2xl border border-slate-200 bg-white p-5">

                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-600">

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

                <div class="min-w-0">

                    <h2 class="font-semibold text-slate-900">

                        <?= View::escape($homeFeature['title']) ?>

                    </h2>

                    <p class="mt-1 text-sm text-slate-500">

                        <?= View::escape($homeFeature['description']) ?>

                    </p>

                </div>

            </article>

        <?php endforeach; ?>

    </section>

    <!-- Product categories -->
    <?php if ($homeCategories !== []): ?>

        <section aria-labelledby="home-category-title">

            <h2
                id="home-category-title"
                class="mb-5 text-2xl font-bold text-slate-900"
            >
                Danh mục sản phẩm
            </h2>

            <div class="flex flex-wrap gap-3">

                <?php foreach ($homeCategories as $homeCategory): ?>

                    <a
                        href="<?= View::escape(
                            $homeFilterUrl(
                                'category',
                                $homeCategory['slug']
                            )
                        ) ?>"
                        class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-5 py-3 text-sm font-medium text-slate-700 transition hover:border-blue-500 hover:bg-blue-50 hover:text-blue-600"
                    >

                        <svg
                            class="h-5 w-5 text-blue-600"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.8"
                            aria-hidden="true"
                        >
                            <rect x="5" y="2" width="14" height="20" rx="3"/>
                            <path d="M12 18h.01"/>
                        </svg>

                        <?= View::escape($homeCategory['name']) ?>

                    </a>

                <?php endforeach; ?>

            </div>

        </section>

    <?php endif; ?>

    <!-- Product brands -->
    <?php if ($homeBrands !== []): ?>

        <section aria-labelledby="home-brand-title">

            <h2
                id="home-brand-title"
                class="mb-5 text-2xl font-bold text-slate-900"
            >
                Thương hiệu điện thoại
            </h2>

            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6">

                <?php foreach ($homeBrands as $homeBrand): ?>

                    <a
                        href="<?= View::escape(
                            $homeFilterUrl(
                                'brand',
                                $homeBrand['slug']
                            )
                        ) ?>"
                        class="flex min-h-20 items-center justify-center rounded-xl border border-slate-200 bg-white p-4 text-center font-bold break-words text-slate-700 transition hover:border-blue-500 hover:text-blue-600 hover:shadow-sm"
                    >

                        <?= View::escape($homeBrand['name']) ?>

                    </a>

                <?php endforeach; ?>

            </div>

        </section>

    <?php endif; ?>

    <!-- Latest products -->
    <section
        id="home-latest-products"
        aria-labelledby="home-products-title"
        class="scroll-mt-28"
    >

        <!-- Section heading -->
        <div class="mb-6 flex flex-wrap items-center justify-between gap-3">

            <div>

                <h2
                    id="home-products-title"
                    class="text-2xl font-bold text-slate-900 sm:text-3xl"
                >
                    Sản phẩm mới nhất
                </h2>

                <p class="mt-2 text-sm text-slate-500">

                    Khám phá những sản phẩm vừa được cập nhật.

                </p>

            </div>

            <a
                href="<?= View::escape($homeCatalogUrl) ?>"
                class="inline-flex items-center gap-2 text-sm font-semibold text-blue-600 hover:text-blue-800"
            >

                Xem tất cả

                <svg
                    class="h-5 w-5"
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
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-16 text-center">

                <svg
                    class="mx-auto h-16 w-16 text-slate-300"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.5"
                    aria-hidden="true"
                >
                    <rect x="5" y="2" width="14" height="20" rx="3"/>
                    <path d="M12 18h.01"/>
                </svg>

                <h3 class="mt-4 text-lg font-semibold text-slate-900">

                    Chưa có sản phẩm

                </h3>

                <p class="mt-2 text-sm text-slate-500">

                    Sản phẩm mới sẽ được cập nhật tại đây.

                </p>

            </div>

        <?php else: ?>

            <!-- Product grid -->
            <div class="grid grid-cols-2 gap-3 md:grid-cols-3 lg:grid-cols-4 lg:gap-5">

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

                    <article class="group flex min-w-0 flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white transition hover:border-blue-300 hover:shadow-lg">

                        <!-- Product image -->
                        <a
                            href="<?= View::escape($homeProductUrl) ?>"
                            class="relative block aspect-square overflow-hidden bg-slate-50 p-4"
                        >

                            <?php if ($homeThumbnail !== null): ?>

                                <img
                                    src="<?= View::escape($homeThumbnail) ?>"
                                    alt="<?= View::escape($homeProduct['name']) ?>"
                                    loading="lazy"
                                    decoding="async"
                                    class="h-full w-full object-contain transition duration-300 group-hover:scale-105"
                                >

                            <?php else: ?>

                                <div class="flex h-full w-full items-center justify-center text-slate-300">

                                    <svg
                                        class="h-20 w-20"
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

                            <?php endif; ?>

                            <?php if (!$homeInStock): ?>

                                <span class="absolute top-3 left-3 rounded-lg bg-slate-700 px-2.5 py-1 text-xs font-medium text-white">

                                    Hết hàng

                                </span>

                            <?php endif; ?>

                        </a>

                        <!-- Product information -->
                        <div class="flex flex-1 flex-col p-3 sm:p-4">

                            <p class="truncate text-xs font-medium text-slate-500">

                                <?= View::escape(
                                    $homeProduct['brand_name'] ?? ''
                                ) ?>

                            </p>

                            <h3 class="mt-2 line-clamp-2 min-h-10 text-sm font-semibold text-slate-900 sm:text-base">

                                <a
                                    href="<?= View::escape($homeProductUrl) ?>"
                                    class="hover:text-blue-600"
                                >

                                    <?= View::escape($homeProduct['name']) ?>

                                </a>

                            </h3>

                            <!-- Specifications -->
                            <div class="mt-3 flex min-h-7 flex-wrap gap-1.5">

                                <?php if (is_string($homeRam) && $homeRam !== ''): ?>

                                    <span class="rounded-md bg-slate-100 px-2 py-1 text-xs text-slate-600">

                                        RAM <?= View::escape($homeRam) ?>

                                    </span>

                                <?php endif; ?>

                            </div>

                            <!-- Price -->
                            <div class="mt-4">

                                <?php if (is_int($homeMinPrice)): ?>

                                    <p class="text-xs text-slate-500">

                                        <?= $homeMinPrice !== $homeMaxPrice
                                            ? 'Giá từ'
                                            : 'Giá bán' ?>

                                    </p>

                                    <p class="mt-1 text-base font-bold text-red-600 sm:text-xl">

                                        <?= View::escape(
                                            $homeFormatPrice($homeMinPrice)
                                        ) ?>

                                    </p>

                                <?php else: ?>

                                    <p class="font-semibold text-slate-600">

                                        Chưa có giá

                                    </p>

                                <?php endif; ?>

                            </div>

                            <!-- Stock status -->
                            <div class="mt-3 mb-4 flex items-center gap-1.5 text-xs">

                                <span class="h-2 w-2 shrink-0 rounded-full <?= $homeInStock
                                    ? 'bg-green-500'
                                    : 'bg-slate-400' ?>">
                                </span>

                                <span class="<?= $homeInStock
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
                                class="mt-auto flex items-center justify-center rounded-xl border border-blue-200 bg-blue-50 px-3 py-2.5 text-center text-xs font-semibold text-blue-600 transition hover:border-blue-600 hover:bg-blue-600 hover:text-white sm:text-sm"
                            >

                                Xem chi tiết

                            </a>

                        </div>

                    </article>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>

    </section>

    <!-- Bottom call to action -->
    <section class="flex flex-col items-start justify-between gap-6 rounded-2xl bg-blue-50 p-6 sm:flex-row sm:items-center lg:p-8">

        <div>

            <h2 class="text-xl font-bold text-slate-900">

                Tìm chiếc điện thoại phù hợp với bạn

            </h2>

            <p class="mt-2 text-sm text-slate-600">

                Lọc sản phẩm theo thương hiệu, RAM, dung lượng và mức giá.

            </p>

        </div>

        <a
            href="<?= View::escape($homeCatalogUrl) ?>"
            class="shrink-0 rounded-xl bg-blue-600 px-6 py-3 text-sm font-semibold text-white transition hover:bg-blue-700"
        >

            Xem danh sách điện thoại

        </a>

    </section>

</div>
