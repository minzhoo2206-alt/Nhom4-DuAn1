<?php

declare(strict_types=1);

use App\Core\View;

/*
|--------------------------------------------------------------------------
| Catalog Data
|--------------------------------------------------------------------------
*/

$catalogProducts = $products ?? [];
$catalogCategories = $categories ?? [];
$catalogBrands = $brands ?? [];
$catalogFilters = $filters ?? [];
$catalogPagination = $pagination ?? [];
$catalogQuery = $queryParams ?? [];
$catalogTotal = (int) ($totalProducts ?? 0);

$catalogTitle = $title ?? 'Tất cả điện thoại';

$catalogSortOptions = $sortOptions ?? [
    'newest' => 'Mới nhất',
    'price_asc' => 'Giá thấp đến cao',
    'price_desc' => 'Giá cao đến thấp',
    'name_asc' => 'Tên A - Z',
    'name_desc' => 'Tên Z - A',
];

$catalogCurrentSort = $catalogFilters['sort'] ?? 'newest';

/*
|--------------------------------------------------------------------------
| View Helpers
|--------------------------------------------------------------------------
*/

$catalogEscape = static fn (mixed $value): string =>
    View::escape($value);

$catalogPrice = static fn (int $price): string =>
    number_format($price, 0, ',', '.') . ' ₫';

$catalogImage = static function (mixed $path): ?string {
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

$catalogInputClass =
    'w-full rounded-lg border border-slate-300 '
    . 'bg-white px-3 py-2.5 text-sm '
    . 'outline-none focus:border-blue-500 '
    . 'focus:ring-2 focus:ring-blue-100';

/*
|--------------------------------------------------------------------------
| SVG Icons
|--------------------------------------------------------------------------
*/

$catalogIcons = [
    'search' => '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/>',

    'filter' => '<path d="M4 7h16M7 12h10M10 17h4"/>',

    'phone' => '<rect x="5" y="2" width="14" height="20" rx="3"/><path d="M12 18h.01"/>',

    'left' => '<path d="m15 18-6-6 6-6"/>',

    'right' => '<path d="m9 18 6-6-6-6"/>',

    'close' => '<path d="m18 6-12 12M6 6l12 12"/>',

    'check' => '<path d="m5 12 4 4L19 6"/>',

    'box' => '<path d="M3 7l9-5 9 5v10l-9 5-9-5zM3 7l9 5 9-5M12 12v10"/>',
];

$catalogIcon = static function (
    string $name,
    string $class = 'h-5 w-5'
) use ($catalogIcons): string {
    if (!isset($catalogIcons[$name])) {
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
        . $catalogIcons[$name]
        . '</svg>';
};

/*
|--------------------------------------------------------------------------
| Active Filter Labels
|--------------------------------------------------------------------------
*/

$catalogFilterLabels = [
    'keyword' => 'Từ khóa',
    'category' => 'Danh mục',
    'brand' => 'Thương hiệu',
    'ram' => 'RAM',
    'storage' => 'Dung lượng',
    'color' => 'Màu sắc',
    'min_price' => 'Giá từ',
    'max_price' => 'Giá đến',
    'in_stock' => 'Tồn kho',
];

$catalogChips = [];

foreach ($catalogFilterLabels as $key => $label) {
    if (!isset($catalogQuery[$key])) {
        continue;
    }

    $value = $catalogQuery[$key];

    if ($key === 'category') {
        $value = $selectedCategory['name'] ?? $value;
    }

    if ($key === 'brand') {
        $value = $selectedBrand['name'] ?? $value;
    }

    if (in_array($key, ['min_price', 'max_price'], true)) {
        $value = $catalogPrice((int) $value);
    }

    if ($key === 'in_stock') {
        $value = 'Còn hàng';
    }

    $remaining = $catalogQuery;

    unset($remaining[$key], $remaining['page']);

    $queryString = http_build_query(
        $remaining,
        '',
        '&',
        PHP_QUERY_RFC3986
    );

    $catalogChips[] = [
        'label' => $label . ': ' . $value,
        'url' => '/products'
            . ($queryString !== '' ? '?' . $queryString : ''),
    ];
}

?>

<!-- Breadcrumb -->
<nav
    aria-label="Đường dẫn"
    class="mb-5 flex flex-wrap items-center gap-2 text-sm text-slate-500">

    <a href="/" class="hover:text-blue-600">
        Trang chủ
    </a>

    <?= $catalogIcon('right', 'h-4 w-4') ?>

    <span aria-current="page" class="font-medium text-slate-800">
        Điện thoại
    </span>

</nav>

<!-- Page heading -->
<section class="mb-6">

    <h1
        id="catalog-title"
        class="break-words text-2xl font-bold tracking-tight sm:text-3xl">

        <?= $catalogEscape($catalogTitle) ?>

    </h1>

    <p class="mt-2 text-sm text-slate-500">
        Khám phá và lựa chọn điện thoại phù hợp với bạn.
    </p>

</section>

<div class="grid items-start gap-6 lg:grid-cols-[260px_minmax(0,1fr)]">

    <!-- Filter sidebar -->
    <aside class="min-w-0">

        <details
            id="catalog-filter-panel"
            open
            class="rounded-xl border border-slate-200 bg-white shadow-sm">

            <summary class="flex cursor-pointer list-none items-center justify-between gap-2 p-4">

                <span class="flex items-center gap-2 font-bold">

                    <?= $catalogIcon('filter', 'h-5 w-5 text-blue-600') ?>

                    Bộ lọc sản phẩm

                </span>

                <?= $catalogIcon('right', 'h-4 w-4 text-slate-400') ?>

            </summary>

            <form
                id="catalog-filter-form"
                action="/products"
                method="GET"
                class="space-y-5 border-t border-slate-100 p-4">

                <input
                    type="hidden"
                    name="sort"
                    value="<?= $catalogEscape($catalogCurrentSort) ?>">

                <!-- Keyword -->
                <div>

                    <label for="catalog-keyword"
                        class="mb-2 block text-sm font-semibold">
                        Tìm kiếm
                    </label>

                    <input
                        type="search"
                        id="catalog-keyword"
                        name="keyword"
                        maxlength="200"
                        value="<?= $catalogEscape($catalogFilters['keyword'] ?? '') ?>"
                        placeholder="Tên điện thoại..."
                        class="<?= $catalogInputClass ?>">

                </div>

                <!-- Category -->
                <div>

                    <label for="catalog-category"
                        class="mb-2 block text-sm font-semibold">
                        Danh mục
                    </label>

                    <select
                        id="catalog-category"
                        name="category"
                        class="<?= $catalogInputClass ?>">

                        <option value="">Tất cả danh mục</option>

                        <?php foreach ($catalogCategories as $category): ?>

                            <option
                                value="<?= $catalogEscape($category['slug']) ?>"
                                <?= ($catalogFilters['category_slug'] ?? '') === $category['slug'] ? 'selected' : '' ?>>

                                <?= $catalogEscape($category['name']) ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <!-- Brand -->
                <div>

                    <label for="catalog-brand"
                        class="mb-2 block text-sm font-semibold">
                        Thương hiệu
                    </label>

                    <select
                        id="catalog-brand"
                        name="brand"
                        class="<?= $catalogInputClass ?>">

                        <option value="">Tất cả thương hiệu</option>

                        <?php foreach ($catalogBrands as $brand): ?>

                            <option
                                value="<?= $catalogEscape($brand['slug']) ?>"
                                <?= ($catalogFilters['brand_slug'] ?? '') === $brand['slug'] ? 'selected' : '' ?>>

                                <?= $catalogEscape($brand['name']) ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <!-- RAM -->
                <div>

                    <label for="catalog-ram"
                        class="mb-2 block text-sm font-semibold">
                        RAM
                    </label>

                    <input
                        type="text"
                        id="catalog-ram"
                        name="ram"
                        maxlength="16"
                        pattern="[1-9][0-9]{0,2} *[Gg][Bb]"
                        value="<?= $catalogEscape($catalogFilters['ram'] ?? '') ?>"
                        placeholder="Ví dụ: 8GB"
                        class="<?= $catalogInputClass ?>">

                </div>

                <!-- Storage -->
                <div>

                    <label for="catalog-storage"
                        class="mb-2 block text-sm font-semibold">
                        Dung lượng
                    </label>

                    <input
                        type="text"
                        id="catalog-storage"
                        name="storage"
                        maxlength="40"
                        value="<?= $catalogEscape($catalogFilters['storage'] ?? '') ?>"
                        placeholder="Ví dụ: 128GB"
                        class="<?= $catalogInputClass ?>">

                </div>

                <!-- Color -->
                <div>

                    <label for="catalog-color"
                        class="mb-2 block text-sm font-semibold">
                        Màu sắc
                    </label>

                    <input
                        type="text"
                        id="catalog-color"
                        name="color"
                        maxlength="80"
                        value="<?= $catalogEscape($catalogFilters['color'] ?? '') ?>"
                        placeholder="Ví dụ: Black"
                        class="<?= $catalogInputClass ?>">

                </div>

                <!-- Price range -->
                <fieldset class="space-y-3">

                    <legend class="mb-2 text-sm font-semibold">
                        Khoảng giá (VNĐ)
                    </legend>

                    <div>

                        <label for="catalog-min-price"
                            class="mb-1 block text-xs text-slate-500">
                            Giá tối thiểu
                        </label>

                        <input
                            type="text"
                            inputmode="numeric"
                            pattern="0|[1-9][0-9]{0,13}"
                            maxlength="14"
                            id="catalog-min-price"
                            name="min_price"
                            value="<?= $catalogEscape($catalogFilters['min_price'] ?? '') ?>"
                            placeholder="0"
                            class="<?= $catalogInputClass ?>">

                    </div>

                    <div>

                        <label for="catalog-max-price"
                            class="mb-1 block text-xs text-slate-500">
                            Giá tối đa
                        </label>

                        <input
                            type="text"
                            inputmode="numeric"
                            pattern="0|[1-9][0-9]{0,13}"
                            maxlength="14"
                            id="catalog-max-price"
                            name="max_price"
                            value="<?= $catalogEscape($catalogFilters['max_price'] ?? '') ?>"
                            placeholder="Không giới hạn"
                            class="<?= $catalogInputClass ?>">

                    </div>

                </fieldset>

                <!-- Stock -->
                <label class="flex cursor-pointer items-center gap-3 text-sm">

                    <input
                        type="checkbox"
                        name="in_stock"
                        value="1"
                        <?= ($catalogFilters['in_stock'] ?? false) === true ? 'checked' : '' ?>
                        class="h-4 w-4 accent-blue-600">

                    Chỉ hiện sản phẩm còn hàng

                </label>

                <!-- Filter actions -->
                <div class="space-y-2 border-t border-slate-100 pt-4">

                    <button
                        type="submit"
                        class="flex w-full items-center justify-center gap-2 rounded-lg bg-blue-600 px-4 py-3 text-sm font-semibold text-white hover:bg-blue-700">

                        <?= $catalogIcon('filter') ?>

                        Áp dụng bộ lọc

                    </button>

                    <a
                        href="/products"
                        class="block rounded-lg border border-slate-200 px-4 py-2.5 text-center text-sm font-medium text-slate-600 hover:bg-slate-50">

                        Xóa bộ lọc

                    </a>

                </div>

            </form>

        </details>

    </aside>

    <!-- Catalog results -->
    <section id="catalog-results" class="min-w-0">

        <!-- Result toolbar -->
        <div class="mb-4 flex flex-wrap items-center justify-between gap-4 rounded-xl border border-slate-200 bg-white p-4">

            <div>

                <p class="text-sm text-slate-600">

                    Tìm thấy

                    <strong class="text-blue-600">
                        <?= number_format($catalogTotal, 0, ',', '.') ?>
                    </strong>

                    sản phẩm

                </p>

                <?php if ($catalogTotal > 0): ?>

                    <p class="mt-1 text-xs text-slate-500">

                        Hiển thị
                        <?= (int) ($catalogPagination['from'] ?? 0) ?>
                        -
                        <?= (int) ($catalogPagination['to'] ?? 0) ?>

                    </p>

                <?php endif; ?>

            </div>

            <!-- Sort form -->
            <form
                action="/products"
                method="GET"
                class="flex flex-wrap items-center gap-2">

                <?php foreach ($catalogQuery as $key => $value): ?>

                    <?php if (in_array($key, ['sort', 'page'], true)): ?>
                        <?php continue; ?>
                    <?php endif; ?>

                    <input
                        type="hidden"
                        name="<?= $catalogEscape($key) ?>"
                        value="<?= $catalogEscape($value) ?>">

                <?php endforeach; ?>

                <label for="catalog-sort"
                    class="text-sm font-medium text-slate-600">
                    Sắp xếp:
                </label>

                <select
                    id="catalog-sort"
                    name="sort"
                    class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">

                    <?php foreach ($catalogSortOptions as $value => $label): ?>

                        <option
                            value="<?= $catalogEscape($value) ?>"
                            <?= $catalogCurrentSort === $value ? 'selected' : '' ?>>

                            <?= $catalogEscape($label) ?>

                        </option>

                    <?php endforeach; ?>

                </select>

                <button
                    type="submit"
                    class="rounded-lg bg-slate-100 px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-200">

                    Áp dụng

                </button>

            </form>

        </div>

        <!-- Active filters -->
        <?php if ($catalogChips !== []): ?>

            <div class="mb-5 flex flex-wrap items-center gap-2">

                <?php foreach ($catalogChips as $chip): ?>

                    <a
                        href="<?= $catalogEscape($chip['url']) ?>"
                        aria-label="<?= $catalogEscape('Bỏ bộ lọc ' . $chip['label']) ?>"
                        class="inline-flex max-w-full items-center gap-2 rounded-full bg-blue-50 px-3 py-2 text-xs font-medium text-blue-700 hover:bg-blue-100">

                        <span class="break-all">
                            <?= $catalogEscape($chip['label']) ?>
                        </span>

                        <?= $catalogIcon('close', 'h-4 w-4 shrink-0') ?>

                    </a>

                <?php endforeach; ?>

                <a
                    href="/products"
                    class="text-xs font-semibold text-red-600 hover:underline">

                    Xóa tất cả

                </a>

            </div>

        <?php endif; ?>

        <!-- Product grid -->
        <?php if ($catalogProducts !== []): ?>

            <div
                id="catalog-product-grid"
                class="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-3">

                <?php foreach ($catalogProducts as $product): ?>

                    <?php

                    $productName = $product['name'] ?? '';

                    $productUrl = '/products/'
                        . rawurlencode((string) $product['slug']);

                    $productImage = $catalogImage(
                        $product['thumbnail'] ?? null
                    );

                    $productMinPrice = $product['min_price'] ?? null;
                    $productMaxPrice = $product['max_price'] ?? null;

                    $productStock = (int) ($product['total_stock'] ?? 0);

                    $productRam = $product['specs']['ram'] ?? null;

                    ?>

                    <article
                        data-catalog-product
                        class="group flex min-w-0 flex-col overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm transition hover:border-blue-300 hover:shadow-md">

                        <!-- Product image -->
                        <a
                            href="<?= $catalogEscape($productUrl) ?>"
                            aria-label="<?= $catalogEscape($productName) ?>"
                            class="relative block overflow-hidden bg-slate-50 p-4">

                            <?php if ($productImage !== null): ?>

                                <img
                                    src="<?= $catalogEscape($productImage) ?>"
                                    alt="<?= $catalogEscape($productName) ?>"
                                    loading="lazy"
                                    decoding="async"
                                    width="320"
                                    height="320"
                                    class="aspect-square w-full object-contain transition duration-300 group-hover:scale-105">

                            <?php else: ?>

                                <div class="flex aspect-square items-center justify-center text-slate-300">

                                    <?= $catalogIcon('phone', 'h-20 w-20 sm:h-28 sm:w-28') ?>

                                </div>

                            <?php endif; ?>

                        </a>

                        <!-- Product information -->
                        <div class="flex flex-1 flex-col p-3 sm:p-4">

                            <p class="mb-1 truncate text-xs font-medium uppercase tracking-wide text-slate-500">

                                <?= $catalogEscape($product['brand_name'] ?? '') ?>

                            </p>

                            <h2 class="mb-3 break-words text-sm font-bold leading-snug text-slate-900 sm:text-base">

                                <a
                                    href="<?= $catalogEscape($productUrl) ?>"
                                    class="hover:text-blue-600">

                                    <?= $catalogEscape($productName) ?>

                                </a>

                            </h2>

                            <!-- Specifications -->
                            <?php if (is_string($productRam) && $productRam !== ''): ?>

                                <div class="mb-3">

                                    <span class="inline-block rounded-md bg-slate-100 px-2 py-1 text-xs font-medium text-slate-600">

                                        RAM <?= $catalogEscape($productRam) ?>

                                    </span>

                                </div>

                            <?php endif; ?>

                            <!-- Product price -->
                            <div class="mt-auto">

                                <?php if ($productMinPrice !== null): ?>

                                    <?php if ($productMaxPrice !== null && $productMinPrice !== $productMaxPrice): ?>

                                        <p class="text-xs text-slate-500">
                                            Giá từ
                                        </p>

                                    <?php endif; ?>

                                    <p class="break-words text-base font-bold text-red-600 sm:text-lg">

                                        <?= $catalogEscape(
                                            $catalogPrice((int) $productMinPrice)
                                        ) ?>

                                    </p>

                                <?php else: ?>

                                    <p class="text-sm font-semibold text-slate-500">
                                        Chưa có giá
                                    </p>

                                <?php endif; ?>

                            </div>

                            <!-- Stock status -->
                            <div class="mt-3 flex items-center gap-1.5 text-xs font-medium">

                                <?php if ($productStock > 0): ?>

                                    <?= $catalogIcon('check', 'h-4 w-4 shrink-0 text-green-600') ?>

                                    <span class="text-green-700">
                                        Còn hàng
                                    </span>

                                <?php else: ?>

                                    <?= $catalogIcon('box', 'h-4 w-4 shrink-0 text-slate-400') ?>

                                    <span class="text-slate-500">
                                        Hết hàng
                                    </span>

                                <?php endif; ?>

                            </div>

                            <!-- Detail button -->
                            <a
                                href="<?= $catalogEscape($productUrl) ?>"
                                class="mt-4 flex items-center justify-center gap-1 rounded-lg border border-blue-200 bg-blue-50 px-2 py-2.5 text-center text-xs font-semibold text-blue-700 hover:bg-blue-600 hover:text-white sm:text-sm">

                                Xem chi tiết

                                <?= $catalogIcon('right', 'h-4 w-4 shrink-0') ?>

                            </a>

                        </div>

                    </article>

                <?php endforeach; ?>

            </div>

        <?php else: ?>

            <!-- Empty state -->
            <div
                id="catalog-empty-state"
                class="rounded-xl border border-slate-200 bg-white px-5 py-16 text-center">

                <div class="mx-auto mb-5 flex h-20 w-20 items-center justify-center rounded-full bg-blue-50 text-blue-500">

                    <?= $catalogIcon('search', 'h-10 w-10') ?>

                </div>

                <h2 class="text-xl font-bold">
                    Không tìm thấy sản phẩm
                </h2>

                <p class="mx-auto mt-3 max-w-md text-sm leading-relaxed text-slate-500">

                    Hãy thử từ khóa khác hoặc thay đổi bộ lọc
                    để tìm điện thoại phù hợp.

                </p>

                <a
                    href="/products"
                    class="mt-6 inline-flex rounded-lg bg-blue-600 px-5 py-3 text-sm font-semibold text-white hover:bg-blue-700">

                    Xem tất cả điện thoại

                </a>

            </div>

        <?php endif; ?>

        <!-- Pagination -->
        <?php if (($catalogPagination['total_pages'] ?? 1) > 1): ?>

            <nav
                id="catalog-pagination"
                aria-label="Phân trang sản phẩm"
                class="mt-8 flex flex-wrap items-center justify-center gap-2">

                <?php if (!empty($catalogPagination['previous_url'])): ?>

                    <a
                        href="<?= $catalogEscape($catalogPagination['previous_url']) ?>"
                        aria-label="Trang trước"
                        class="flex h-10 w-10 items-center justify-center rounded-lg border border-slate-200 bg-white hover:border-blue-500 hover:text-blue-600">

                        <?= $catalogIcon('left') ?>

                    </a>

                <?php endif; ?>

                <?php foreach ($catalogPagination['links'] ?? [] as $link): ?>

                    <?php if ($link['is_current']): ?>

                        <span
                            aria-current="page"
                            class="flex h-10 min-w-10 items-center justify-center rounded-lg bg-blue-600 px-3 text-sm font-semibold text-white">

                            <?= (int) $link['page'] ?>

                        </span>

                    <?php else: ?>

                        <a
                            href="<?= $catalogEscape($link['url']) ?>"
                            class="flex h-10 min-w-10 items-center justify-center rounded-lg border border-slate-200 bg-white px-3 text-sm font-medium hover:border-blue-500 hover:text-blue-600">

                            <?= (int) $link['page'] ?>

                        </a>

                    <?php endif; ?>

                <?php endforeach; ?>

                <?php if (!empty($catalogPagination['next_url'])): ?>

                    <a
                        href="<?= $catalogEscape($catalogPagination['next_url']) ?>"
                        aria-label="Trang tiếp theo"
                        class="flex h-10 w-10 items-center justify-center rounded-lg border border-slate-200 bg-white hover:border-blue-500 hover:text-blue-600">

                        <?= $catalogIcon('right') ?>

                    </a>

                <?php endif; ?>

            </nav>

        <?php endif; ?>

    </section>

</div>

<!-- Catalog interactions -->
<script>
    (() => {
        'use strict';

        const form = document.getElementById(
            'catalog-filter-form'
        );

        const panel = document.getElementById(
            'catalog-filter-panel'
        );

        const minPrice = document.getElementById(
            'catalog-min-price'
        );

        const maxPrice = document.getElementById(
            'catalog-max-price'
        );

        const desktop = window.matchMedia(
            '(min-width: 1024px)'
        );

        const updatePanel = () => {
            panel.open = desktop.matches;
        };

        updatePanel();

        desktop.addEventListener('change', updatePanel);

        const validatePrice = () => {
            maxPrice.setCustomValidity('');

            if (
                minPrice.value !== '' &&
                maxPrice.value !== '' &&
                Number(minPrice.value) > Number(maxPrice.value)
            ) {
                maxPrice.setCustomValidity(
                    'Giá tối đa phải lớn hơn hoặc bằng giá tối thiểu.'
                );

                return false;
            }

            return true;
        };

        minPrice.addEventListener('input', validatePrice);
        maxPrice.addEventListener('input', validatePrice);

        form.addEventListener('submit', (event) => {
            if (!validatePrice()) {
                event.preventDefault();
                maxPrice.reportValidity();
                return;
            }

            event.preventDefault();

            const params = new URLSearchParams();

            for (const [key, value] of new FormData(form)) {
                const normalized = String(value).trim();

                if (normalized === '') {
                    continue;
                }

                if (key === 'sort' && normalized === 'newest') {
                    continue;
                }

                params.set(key, normalized);
            }

            const query = params.toString();

            window.location.assign(
                '/products' + (query ? '?' + query : '')
            );
        });
    })();
</script>
