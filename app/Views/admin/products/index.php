<?php

declare(strict_types=1);

use App\Core\View;
use App\Models\Product;
use App\Models\ProductImage;

/*
|--------------------------------------------------------------------------
| 01. View Data
|--------------------------------------------------------------------------
*/

/** @var array $products */
/** @var array $pagination */

$products = $products ?? [];
$pagination = $pagination ?? [];

$currentPage = (int) ($pagination['current_page'] ?? 1);
$totalPages = (int) ($pagination['total_pages'] ?? 1);
$perPage = (int) ($pagination['per_page'] ?? 20);
$total = (int) ($pagination['total'] ?? 0);

$hasPrevious = $pagination['has_previous'] ?? false;
$hasNext = $pagination['has_next'] ?? false;

$baseUrl = '/admin/products';

$activeCount = 0;

foreach ($products as $item) {
    if ((int) $item['active'] === Product::STATUS_ACTIVE) {
        $activeCount++;
    }
}

$inactiveCount = count($products) - $activeCount;

$from = $products === []
    ? 0
    : ($currentPage - 1) * $perPage + 1;

$to = $products === []
    ? 0
    : $from + count($products) - 1;

/*
|--------------------------------------------------------------------------
| 02. View Helpers
|--------------------------------------------------------------------------
*/

$e = static fn (mixed $value): string =>
    View::escape($value);

$money = static fn (int $value): string =>
    number_format($value, 0, ',', '.') . ' ₫';

$pageUrl = static fn (int $page): string =>
    '/admin/products?page=' . $page;

$imageUrl = static function (mixed $path): ?string {
    if (
        !is_string($path)
        || !ProductImage::isValidPath($path)
    ) {
        return null;
    }

    $publicPath = dirname(__DIR__, 4) . '/public/';

    if (!is_file($publicPath . $path)) {
        return null;
    }

    return '/' . $path;
};

$formatPrice = static function (
    mixed $min,
    mixed $max
) use ($money): string {
    if ($min === null || $max === null) {
        return 'Chưa có giá';
    }

    if ((int) $min === (int) $max) {
        return $money((int) $min);
    }

    return $money((int) $min)
        . ' – '
        . $money((int) $max);
};

/*
|--------------------------------------------------------------------------
| 03. Pagination Numbers
|--------------------------------------------------------------------------
*/

$pageNumbers = [1, $totalPages];

for (
    $page = max(1, $currentPage - 2);
    $page <= min($totalPages, $currentPage + 2);
    $page++
) {
    $pageNumbers[] = $page;
}

$pageNumbers = array_unique($pageNumbers);

sort($pageNumbers);

?>

<div class="space-y-6">

    <!-- Page heading -->
    <header class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">

        <div>
            <h1
                id="admin-products-title"
                class="text-2xl font-bold text-slate-900 sm:text-3xl"
            >
                Quản lý sản phẩm
            </h1>

            <p class="mt-2 text-sm text-slate-500">
                Quản lý thông tin, biến thể và trạng thái sản phẩm.
            </p>
        </div>

        <a
            href="/admin/products/create"
            class="inline-flex items-center justify-center gap-2 rounded-xl bg-blue-600 px-5 py-3 text-sm font-semibold text-white shadow-sm hover:bg-blue-700"
        >
            <svg
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="2"
                class="h-5 w-5"
                aria-hidden="true"
            >
                <path d="M12 5v14M5 12h14"/>
            </svg>

            Thêm sản phẩm
        </a>

    </header>

    <!-- Statistics -->
    <section class="grid grid-cols-1 gap-4 sm:grid-cols-3">

        <!-- Total products -->
        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">

            <div class="flex items-center gap-4">

                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-600">

                    <svg
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.8"
                        class="h-6 w-6"
                        aria-hidden="true"
                    >
                        <rect x="6" y="2" width="12" height="20" rx="2"/>
                        <path d="M10 18h4"/>
                    </svg>

                </div>

                <div>
                    <p class="text-sm text-slate-500">
                        Tổng sản phẩm
                    </p>

                    <p class="mt-1 text-2xl font-bold text-slate-900">
                        <?= $e(number_format($total, 0, ',', '.')) ?>
                    </p>
                </div>

            </div>

        </article>

        <!-- Active products -->
        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">

            <div class="flex items-center gap-4">

                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">

                    <svg
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.8"
                        class="h-6 w-6"
                        aria-hidden="true"
                    >
                        <circle cx="12" cy="12" r="9"/>
                        <path d="m8 12 3 3 5-6"/>
                    </svg>

                </div>

                <div>
                    <p class="text-sm text-slate-500">
                        Đang hoạt động
                    </p>

                    <p class="mt-1 text-2xl font-bold text-emerald-600">
                        <?= $e($activeCount) ?>
                    </p>

                    <p class="text-xs text-slate-400">
                        Trong trang hiện tại
                    </p>
                </div>

            </div>

        </article>

        <!-- Inactive products -->
        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">

            <div class="flex items-center gap-4">

                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-600">

                    <svg
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.8"
                        class="h-6 w-6"
                        aria-hidden="true"
                    >
                        <circle cx="12" cy="12" r="9"/>
                        <path d="M10 8v8M14 8v8"/>
                    </svg>

                </div>

                <div>
                    <p class="text-sm text-slate-500">
                        Chưa hoạt động
                    </p>

                    <p class="mt-1 text-2xl font-bold text-amber-600">
                        <?= $e($inactiveCount) ?>
                    </p>

                    <p class="text-xs text-slate-400">
                        Trong trang hiện tại
                    </p>
                </div>

            </div>

        </article>

    </section>

    <!-- Product list -->
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 p-5">

            <div>
                <h2 class="font-bold text-slate-900">
                    Danh sách sản phẩm
                </h2>

                <p class="mt-1 text-xs text-slate-500">
                    Sắp xếp theo sản phẩm mới nhất.
                </p>
            </div>

            <span class="rounded-lg bg-slate-100 px-3 py-2 text-xs font-medium text-slate-600">
                <?= $e(count($products)) ?> sản phẩm trong trang
            </span>

        </div>

        <?php if ($products === []): ?>

            <!-- Empty state -->
            <div
                id="admin-products-empty"
                class="flex flex-col items-center px-6 py-16 text-center"
            >

                <div class="flex h-20 w-20 items-center justify-center rounded-full bg-slate-100 text-slate-400">

                    <svg
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.5"
                        class="h-10 w-10"
                        aria-hidden="true"
                    >
                        <rect x="6" y="2" width="12" height="20" rx="2"/>
                        <path d="M10 18h4"/>
                    </svg>

                </div>

                <h3 class="mt-5 text-lg font-bold text-slate-900">
                    Chưa có sản phẩm
                </h3>

                <p class="mt-2 max-w-sm text-sm text-slate-500">
                    Hãy tạo sản phẩm đầu tiên và bổ sung
                    biến thể, giá bán, hình ảnh.
                </p>

                <a
                    href="/admin/products/create"
                    class="mt-6 rounded-xl bg-blue-600 px-5 py-3 text-sm font-semibold text-white hover:bg-blue-700"
                >
                    Thêm sản phẩm
                </a>

            </div>

        <?php else: ?>

            <!-- Responsive table -->
            <div
                class="overflow-x-auto"
                tabindex="0"
                aria-label="Bảng danh sách sản phẩm"
            >

                <table
                    id="admin-products-table"
                    class="w-full min-w-[1050px] text-left text-sm"
                >

                    <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">

                        <tr>
                            <th scope="col" class="px-5 py-4">
                                ID
                            </th>

                            <th scope="col" class="px-5 py-4">
                                Sản phẩm
                            </th>

                            <th scope="col" class="px-5 py-4">
                                Danh mục
                            </th>

                            <th scope="col" class="px-5 py-4">
                                Giá bán
                            </th>

                            <th scope="col" class="px-5 py-4">
                                Tồn kho hoạt động
                            </th>

                            <th scope="col" class="px-5 py-4">
                                Trạng thái
                            </th>

                            <th scope="col" class="px-5 py-4 text-right">
                                Thao tác
                            </th>
                        </tr>

                    </thead>

                    <tbody class="divide-y divide-slate-100">

                        <?php foreach ($products as $product): ?>

                            <?php

                            $productId = (int) $product['id'];

                            $isActive =
                                (int) $product['active']
                                === Product::STATUS_ACTIVE;

                            $thumbnail = $imageUrl(
                                $product['thumbnail'] ?? null
                            );

                            $minPrice = $product['min_price'] ?? null;

                            $maxPrice = $product['max_price'] ?? null;

                            $stock = (int) ($product['total_stock'] ?? 0);

                            $ram = $product['specs']['ram'] ?? null;

                            $editUrl = $baseUrl
                                . '/' . $productId . '/edit';

                            $publicUrl = '/products/'
                                . rawurlencode($product['slug']);

                            ?>

                            <tr class="transition hover:bg-slate-50">

                                <!-- ID -->
                                <td class="px-5 py-4 font-medium text-slate-500">
                                    #<?= $e($productId) ?>
                                </td>

                                <!-- Product information -->
                                <td class="px-5 py-4">

                                    <div class="flex min-w-[240px] items-center gap-3">

                                        <div class="relative flex h-16 w-16 shrink-0 items-center justify-center overflow-hidden rounded-xl border border-slate-200 bg-slate-50">

                                            <!-- Image fallback -->
                                            <svg
                                                viewBox="0 0 24 24"
                                                fill="none"
                                                stroke="currentColor"
                                                stroke-width="1.5"
                                                class="h-7 w-7 text-slate-400"
                                                aria-hidden="true"
                                            >
                                                <rect x="6" y="2" width="12" height="20" rx="2"/>
                                                <path d="M10 18h4"/>
                                            </svg>

                                            <?php if ($thumbnail !== null): ?>

                                                <img
                                                    src="<?= $e($thumbnail) ?>"
                                                    alt="<?= $e($product['name']) ?>"
                                                    loading="lazy"
                                                    width="64"
                                                    height="64"
                                                    data-product-thumbnail
                                                    class="absolute inset-0 h-full w-full bg-white object-contain p-1"
                                                >

                                            <?php endif; ?>

                                        </div>

                                        <div class="min-w-0">

                                            <a
                                                href="<?= $e($editUrl) ?>"
                                                class="block max-w-[280px] break-words font-semibold text-slate-900 hover:text-blue-600"
                                            >
                                                <?= $e($product['name']) ?>
                                            </a>

                                            <p class="mt-1 text-xs text-slate-500">
                                                <?= $e($product['brand_name']) ?>

                                                <?php if (is_string($ram) && $ram !== ''): ?>

                                                    · RAM <?= $e($ram) ?>

                                                <?php endif; ?>
                                            </p>

                                            <p class="mt-1 break-all text-xs text-slate-400">
                                                <?= $e($product['slug']) ?>
                                            </p>

                                        </div>

                                    </div>

                                </td>

                                <!-- Category -->
                                <td class="px-5 py-4">

                                    <span class="rounded-lg bg-slate-100 px-3 py-1.5 text-xs font-medium text-slate-700">
                                        <?= $e($product['category_name']) ?>
                                    </span>

                                </td>

                                <!-- Price -->
                                <td class="px-5 py-4">

                                    <p class="<?= $minPrice === null
                                        ? 'text-slate-400'
                                        : 'font-semibold text-blue-600' ?>">

                                        <?= $e($formatPrice($minPrice, $maxPrice)) ?>

                                    </p>

                                    <?php if ($minPrice === null): ?>

                                        <p class="mt-1 text-xs text-slate-400">
                                            Chưa có biến thể hoạt động
                                        </p>

                                    <?php endif; ?>

                                </td>

                                <!-- Stock -->
                                <td class="px-5 py-4">

                                    <p class="font-semibold text-slate-900">
                                        <?= $e(number_format($stock, 0, ',', '.')) ?>
                                    </p>

                                    <?php if ($stock === 0): ?>

                                        <p class="mt-1 text-xs text-red-600">
                                            Không có tồn khả dụng
                                        </p>

                                    <?php elseif ($stock <= 5): ?>

                                        <p class="mt-1 text-xs text-amber-600">
                                            Tồn kho thấp
                                        </p>

                                    <?php else: ?>

                                        <p class="mt-1 text-xs text-emerald-600">
                                            Còn hàng
                                        </p>

                                    <?php endif; ?>

                                </td>

                                <!-- Status -->
                                <td class="px-5 py-4">

                                    <?php if ($isActive): ?>

                                        <span class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-700">

                                            <span class="h-2 w-2 rounded-full bg-emerald-500"></span>

                                            Đang hoạt động

                                        </span>

                                    <?php else: ?>

                                        <span class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-600">

                                            <span class="h-2 w-2 rounded-full bg-slate-400"></span>

                                            Chưa hoạt động

                                        </span>

                                    <?php endif; ?>

                                    <p class="mt-2 whitespace-nowrap text-xs text-slate-400">
                                        <?= $e($product['created_at'] ?? '') ?>
                                    </p>

                                </td>

                                <!-- Actions -->
                                <td class="px-5 py-4">

                                    <div class="flex items-center justify-end gap-2">

                                        <?php if ($isActive && $minPrice !== null): ?>

                                            <a
                                                href="<?= $e($publicUrl) ?>"
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                title="Xem trang sản phẩm"
                                                aria-label="Xem sản phẩm <?= $e($product['name']) ?>"
                                                class="flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 text-slate-500 hover:bg-slate-100"
                                            >

                                                <svg
                                                    viewBox="0 0 24 24"
                                                    fill="none"
                                                    stroke="currentColor"
                                                    stroke-width="1.8"
                                                    class="h-4 w-4"
                                                    aria-hidden="true"
                                                >
                                                    <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/>
                                                    <circle cx="12" cy="12" r="3"/>
                                                </svg>

                                            </a>

                                        <?php endif; ?>

                                        <a
                                            href="<?= $e($editUrl) ?>"
                                            title="Chỉnh sửa sản phẩm"
                                            aria-label="Chỉnh sửa <?= $e($product['name']) ?>"
                                            class="inline-flex items-center gap-2 whitespace-nowrap rounded-lg border border-blue-200 px-3 py-2 text-xs font-semibold text-blue-600 hover:bg-blue-50"
                                        >

                                            <svg
                                                viewBox="0 0 24 24"
                                                fill="none"
                                                stroke="currentColor"
                                                stroke-width="1.8"
                                                class="h-4 w-4"
                                                aria-hidden="true"
                                            >
                                                <path d="m14 5 5 5M4 20l5-1 12-12-5-5L4 14v6Z"/>
                                            </svg>

                                            Chỉnh sửa

                                        </a>

                                    </div>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php endif; ?>

        <!-- Pagination -->
        <footer class="flex flex-col gap-4 border-t border-slate-200 p-5 lg:flex-row lg:items-center lg:justify-between">

            <p class="text-sm text-slate-500">

                Hiển thị

                <span class="font-semibold text-slate-900">
                    <?= $e($from) ?>–<?= $e($to) ?>
                </span>

                /

                <span class="font-semibold text-slate-900">
                    <?= $e($total) ?>
                </span>

                sản phẩm

            </p>

            <?php if ($totalPages > 1): ?>

                <nav
                    aria-label="Phân trang sản phẩm"
                    class="flex flex-wrap items-center gap-1.5"
                >

                    <?php if ($hasPrevious): ?>

                        <a
                            href="<?= $e($pageUrl($currentPage - 1)) ?>"
                            aria-label="Trang trước"
                            class="flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-100"
                        >
                            <svg
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="2"
                                class="h-4 w-4"
                                aria-hidden="true"
                            >
                                <path d="m15 18-6-6 6-6"/>
                            </svg>
                        </a>

                    <?php endif; ?>

                    <?php $previousNumber = 0; ?>

                    <?php foreach ($pageNumbers as $number): ?>

                        <?php if ($number - $previousNumber > 1): ?>

                            <span class="px-2 text-slate-400">
                                …
                            </span>

                        <?php endif; ?>

                        <?php if ($number === $currentPage): ?>

                            <span
                                aria-current="page"
                                class="flex h-9 min-w-9 items-center justify-center rounded-lg bg-blue-600 px-3 text-sm font-semibold text-white"
                            >
                                <?= $e($number) ?>
                            </span>

                        <?php else: ?>

                            <a
                                href="<?= $e($pageUrl($number)) ?>"
                                class="flex h-9 min-w-9 items-center justify-center rounded-lg border border-slate-200 px-3 text-sm text-slate-600 hover:bg-slate-100"
                            >
                                <?= $e($number) ?>
                            </a>

                        <?php endif; ?>

                        <?php $previousNumber = $number; ?>

                    <?php endforeach; ?>

                    <?php if ($hasNext): ?>

                        <a
                            href="<?= $e($pageUrl($currentPage + 1)) ?>"
                            aria-label="Trang tiếp theo"
                            class="flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-100"
                        >
                            <svg
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="2"
                                class="h-4 w-4"
                                aria-hidden="true"
                            >
                                <path d="m9 18 6-6-6-6"/>
                            </svg>
                        </a>

                    <?php endif; ?>

                </nav>

            <?php endif; ?>

        </footer>

    </section>

    <!-- Business rules -->
    <aside class="rounded-xl border border-blue-100 bg-blue-50 p-4">

        <div class="flex items-start gap-3">

            <svg
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="1.8"
                class="mt-0.5 h-5 w-5 shrink-0 text-blue-600"
                aria-hidden="true"
            >
                <circle cx="12" cy="12" r="9"/>
                <path d="M12 11v5M12 7h.01"/>
            </svg>

            <div class="text-sm leading-relaxed text-blue-800">

                <p class="font-semibold">
                    Lưu ý quản lý sản phẩm
                </p>

                <p class="mt-1">
                    Giá và tồn kho trên danh sách chỉ tính
                    các biến thể đang hoạt động.
                    Sản phẩm mới được lưu ở trạng thái
                    chưa hoạt động. Hãy bổ sung biến thể,
                    hình ảnh và nhập kho trước khi mở bán.
                </p>

                <a
                    href="/admin/inventory"
                    class="mt-2 inline-block font-semibold underline"
                >
                    Đi đến quản lý kho
                </a>

            </div>

        </div>

    </aside>

</div>

<script>
(() => {
    'use strict';

    document
        .querySelectorAll('[data-product-thumbnail]')
        .forEach((image) => {

            const showFallback = () => {
                image.hidden = true;
            };

            image.addEventListener('error', showFallback);

            if (image.complete && image.naturalWidth === 0) {
                showFallback();
            }
        });
})();
</script>
