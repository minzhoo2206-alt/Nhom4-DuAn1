<?php

declare(strict_types=1);

use App\Core\View;
use App\Core\Csrf;

/*
|--------------------------------------------------------------------------
| 01. View Data
|--------------------------------------------------------------------------
*/

/** @var array $categories */
/** @var array $pagination */

$categories = $categories ?? [];
$pagination = $pagination ?? [];

$currentPage = max(
    1,
    (int) ($pagination['current_page'] ?? 1)
);

$perPage = max(
    1,
    (int) ($pagination['per_page'] ?? 20)
);

$total = (int) ($pagination['total'] ?? 0);

$totalPages = max(
    1,
    (int) ($pagination['total_pages'] ?? 1)
);

$hasPrevious = (bool) (
    $pagination['has_previous'] ?? false
);

$hasNext = (bool) (
    $pagination['has_next'] ?? false
);

$from = $categories === []
    ? 0
    : ($currentPage - 1) * $perPage + 1;

$to = $categories === []
    ? 0
    : $from + count($categories) - 1;

/*
|--------------------------------------------------------------------------
| 02. View Helpers
|--------------------------------------------------------------------------
*/

$baseUrl = '/admin/categories';

$e = static fn (mixed $value): string =>
    View::escape($value);

$pageUrl = static fn (int $page): string =>
    '/admin/categories?page=' . $page;

$startPage = max(1, $currentPage - 2);

$endPage = min($totalPages, $currentPage + 2);

?>

<div class="min-w-0 space-y-6">

    <!-- Page heading -->
    <header class="flex flex-wrap items-center justify-between gap-4">

        <div>
            <h1
                id="admin-categories-title"
                class="text-2xl font-bold text-slate-900 sm:text-3xl"
            >
                Quản lý danh mục
            </h1>

            <p class="mt-2 text-sm text-slate-500">
                Quản lý các nhóm sản phẩm trong cửa hàng.
            </p>
        </div>

        <a
            href="<?= $e($baseUrl . '/create') ?>"
            class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-blue-600 px-5 py-3 text-sm font-semibold text-white transition hover:bg-blue-700 sm:w-auto"
        >
            <svg
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="2"
                stroke-linecap="round"
                class="h-5 w-5"
                aria-hidden="true"
            >
                <path d="M12 5v14M5 12h14"/>
            </svg>

            Thêm danh mục
        </a>

    </header>

    <!-- Category statistics -->
    <section class="max-w-sm rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">

        <div class="flex items-center gap-4">

            <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-600">

                <svg
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.8"
                    stroke-linejoin="round"
                    class="h-7 w-7"
                    aria-hidden="true"
                >
                    <path d="m12 2 10 5-10 5L2 7l10-5Z"/>
                    <path d="m2 12 10 5 10-5M2 17l10 5 10-5"/>
                </svg>

            </div>

            <div>
                <p class="text-sm text-slate-500">
                    Tổng danh mục
                </p>

                <p class="mt-1 text-3xl font-bold text-slate-900">
                    <?= $e(number_format($total, 0, ',', '.')) ?>
                </p>
            </div>

        </div>

    </section>

    <!-- Category list -->
    <section class="min-w-0 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 p-5">

            <h2 class="font-bold text-slate-900">
                Danh sách danh mục
            </h2>

            <span class="rounded-lg bg-slate-100 px-3 py-1.5 text-xs font-medium text-slate-600">
                Trang <?= $e($currentPage) ?>
                / <?= $e($totalPages) ?>
            </span>

        </div>

        <?php if ($categories === []): ?>

            <!-- Empty state -->
            <div
                id="categories-empty-state"
                class="p-10 text-center sm:p-16"
            >

                <div class="mx-auto mb-5 flex h-20 w-20 items-center justify-center rounded-full bg-slate-100 text-slate-400">

                    <svg
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.5"
                        class="h-10 w-10"
                        aria-hidden="true"
                    >
                        <path d="M3 7V5a2 2 0 0 1 2-2h5l2 3h7a2 2 0 0 1 2 2v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7Z"/>
                    </svg>

                </div>

                <h3 class="text-lg font-bold text-slate-900">
                    Chưa có danh mục
                </h3>

                <p class="mt-2 text-sm text-slate-500">
                    Hãy tạo danh mục để bắt đầu phân loại sản phẩm.
                </p>

                <a
                    href="<?= $e($baseUrl . '/create') ?>"
                    class="mt-6 inline-block rounded-xl bg-blue-600 px-5 py-3 text-sm font-semibold text-white hover:bg-blue-700"
                >
                    Thêm danh mục đầu tiên
                </a>

            </div>

        <?php else: ?>

            <!-- Responsive table -->
            <div
                class="overflow-x-auto"
                tabindex="0"
                role="region"
                aria-label="Bảng danh sách danh mục"
            >

                <table
                    id="categories-table"
                    class="w-full min-w-[720px] text-left text-sm"
                >

                    <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">

                        <tr>
                            <th scope="col" class="px-5 py-4">
                                ID
                            </th>

                            <th scope="col" class="px-5 py-4">
                                Tên danh mục
                            </th>

                            <th scope="col" class="px-5 py-4">
                                Slug
                            </th>

                            <th scope="col" class="px-5 py-4">
                                Ngày tạo
                            </th>

                            <th scope="col" class="px-5 py-4 text-right">
                                Thao tác
                            </th>
                        </tr>

                    </thead>

                    <tbody class="divide-y divide-slate-100">

                        <?php foreach ($categories as $category): ?>

                            <?php

                            $categoryId = (int) $category['id'];

                            $editUrl = $baseUrl
                                . '/' . $categoryId . '/edit';

                            $deleteUrl = $baseUrl
                                . '/' . $categoryId . '/delete';

                            ?>

                            <tr class="transition hover:bg-slate-50">

                                <!-- ID -->
                                <td class="whitespace-nowrap px-5 py-4 font-medium text-slate-500">
                                    #<?= $e($categoryId) ?>
                                </td>

                                <!-- Category name -->
                                <td class="px-5 py-4">

                                    <div class="flex items-center gap-3">

                                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-blue-50 text-blue-600">

                                            <svg
                                                viewBox="0 0 24 24"
                                                fill="none"
                                                stroke="currentColor"
                                                stroke-width="1.8"
                                                class="h-5 w-5"
                                                aria-hidden="true"
                                            >
                                                <path d="m12 2 10 5-10 5L2 7l10-5Z"/>
                                                <path d="m2 12 10 5 10-5M2 17l10 5 10-5"/>
                                            </svg>

                                        </div>

                                        <span class="max-w-60 break-all font-semibold text-slate-900">
                                            <?= $e($category['name']) ?>
                                        </span>

                                    </div>

                                </td>

                                <!-- Slug -->
                                <td class="px-5 py-4">

                                    <code class="inline-block max-w-48 break-all rounded-md bg-slate-100 px-2 py-1 text-xs text-slate-600">
                                        <?= $e($category['slug']) ?>
                                    </code>

                                </td>

                                <!-- Created at -->
                                <td class="whitespace-nowrap px-5 py-4 text-slate-500">
                                    <?= $e($category['created_at']) ?>
                                </td>

                                <!-- Actions -->
                                <td class="px-5 py-4">

                                    <div class="flex items-center justify-end gap-2">

                                        <a
                                            href="<?= $e($editUrl) ?>"
                                            aria-label="<?= $e('Chỉnh sửa ' . $category['name']) ?>"
                                            class="inline-flex items-center gap-1.5 rounded-lg border border-blue-200 px-3 py-2 text-xs font-semibold text-blue-600 hover:bg-blue-50"
                                        >

                                            <svg
                                                viewBox="0 0 24 24"
                                                fill="none"
                                                stroke="currentColor"
                                                stroke-width="1.8"
                                                class="h-4 w-4"
                                                aria-hidden="true"
                                            >
                                                <path d="m16 3 5 5L8 21H3v-5L16 3ZM13 6l5 5"/>
                                            </svg>

                                            Sửa

                                        </a>

                                        <form
                                            method="POST"
                                            action="<?= $e($deleteUrl) ?>"
                                            data-delete-category
                                            data-category-name="<?= $e($category['name']) ?>"
                                        >

                                            <?= Csrf::field() ?>

                                            <button
                                                type="submit"
                                                aria-label="<?= $e('Xóa ' . $category['name']) ?>"
                                                class="inline-flex items-center gap-1.5 rounded-lg border border-red-200 px-3 py-2 text-xs font-semibold text-red-600 hover:bg-red-50 disabled:opacity-50"
                                            >

                                                <svg
                                                    viewBox="0 0 24 24"
                                                    fill="none"
                                                    stroke="currentColor"
                                                    stroke-width="1.8"
                                                    class="h-4 w-4"
                                                    aria-hidden="true"
                                                >
                                                    <path d="M3 6h18M9 6V3h6v3M5 6l1 15h12l1-15M10 10v7M14 10v7"/>
                                                </svg>

                                                Xóa

                                            </button>

                                        </form>

                                    </div>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php endif; ?>

        <!-- Pagination -->
        <footer class="flex flex-wrap items-center justify-between gap-4 border-t border-slate-200 p-5">

            <p class="text-sm text-slate-500">
                Hiển thị
                <strong class="text-slate-900">
                    <?= $e($from) ?>–<?= $e($to) ?>
                </strong>
                / <?= $e($total) ?> danh mục
            </p>

            <?php if ($totalPages > 1): ?>

                <nav
                    aria-label="Phân trang danh mục"
                    class="flex flex-wrap items-center gap-1.5"
                >

                    <?php if ($hasPrevious): ?>

                        <a
                            href="<?= $e($pageUrl($currentPage - 1)) ?>"
                            aria-label="Trang trước"
                            class="rounded-lg border border-slate-200 px-3 py-2 text-sm hover:bg-slate-50"
                        >
                            &lsaquo;
                        </a>

                    <?php else: ?>

                        <span
                            aria-disabled="true"
                            class="rounded-lg border border-slate-100 px-3 py-2 text-slate-300"
                        >
                            &lsaquo;
                        </span>

                    <?php endif; ?>

                    <?php if ($startPage > 1): ?>

                        <a
                            href="<?= $e($pageUrl(1)) ?>"
                            class="rounded-lg border border-slate-200 px-3 py-2 text-sm hover:bg-slate-50"
                        >
                            1
                        </a>

                        <?php if ($startPage > 2): ?>
                            <span class="px-1 text-slate-400">
                                ...
                            </span>
                        <?php endif; ?>

                    <?php endif; ?>

                    <?php for ($page = $startPage; $page <= $endPage; $page++): ?>

                        <?php if ($page === $currentPage): ?>

                            <span
                                aria-current="page"
                                class="rounded-lg bg-blue-600 px-3 py-2 text-sm font-semibold text-white"
                            >
                                <?= $e($page) ?>
                            </span>

                        <?php else: ?>

                            <a
                                href="<?= $e($pageUrl($page)) ?>"
                                class="rounded-lg border border-slate-200 px-3 py-2 text-sm hover:bg-slate-50"
                            >
                                <?= $e($page) ?>
                            </a>

                        <?php endif; ?>

                    <?php endfor; ?>

                    <?php if ($endPage < $totalPages): ?>

                        <?php if ($endPage < $totalPages - 1): ?>
                            <span class="px-1 text-slate-400">
                                ...
                            </span>
                        <?php endif; ?>

                        <a
                            href="<?= $e($pageUrl($totalPages)) ?>"
                            class="rounded-lg border border-slate-200 px-3 py-2 text-sm hover:bg-slate-50"
                        >
                            <?= $e($totalPages) ?>
                        </a>

                    <?php endif; ?>

                    <?php if ($hasNext): ?>

                        <a
                            href="<?= $e($pageUrl($currentPage + 1)) ?>"
                            aria-label="Trang tiếp theo"
                            class="rounded-lg border border-slate-200 px-3 py-2 text-sm hover:bg-slate-50"
                        >
                            &rsaquo;
                        </a>

                    <?php else: ?>

                        <span
                            aria-disabled="true"
                            class="rounded-lg border border-slate-100 px-3 py-2 text-slate-300"
                        >
                            &rsaquo;
                        </span>

                    <?php endif; ?>

                </nav>

            <?php endif; ?>

        </footer>

    </section>

    <!-- Delete policy -->
    <div class="flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 p-4">

        <svg
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            stroke-width="1.8"
            class="h-5 w-5 shrink-0 text-amber-600"
            aria-hidden="true"
        >
            <circle cx="12" cy="12" r="9"/>
            <path d="M12 11v6m0-10h.01"/>
        </svg>

        <div class="text-sm leading-relaxed text-amber-800">

            <p class="font-semibold">
                Quy tắc xóa danh mục
            </p>

            <p class="mt-1">
                Không thể xóa danh mục đang chứa sản phẩm.
                Hãy chuyển các sản phẩm sang danh mục khác
                trước khi thực hiện xóa.
            </p>

        </div>

    </div>

</div>

<script>
(() => {
    'use strict';

    const forms = document.querySelectorAll(
        '[data-delete-category]'
    );

    forms.forEach((form) => {

        form.addEventListener('submit', (event) => {

            if (form.dataset.submitting === 'true') {
                event.preventDefault();
                return;
            }

            const name = form.dataset.categoryName || '';

            const confirmed = window.confirm(
                'Bạn có chắc chắn muốn xóa danh mục "'
                + name
                + '" không?'
            );

            if (!confirmed) {
                event.preventDefault();
                return;
            }

            form.dataset.submitting = 'true';

            const button = form.querySelector(
                'button[type="submit"]'
            );

            if (button) {
                button.disabled = true;
            }
        });

    });

    window.addEventListener('pageshow', () => {

        forms.forEach((form) => {

            delete form.dataset.submitting;

            const button = form.querySelector(
                'button[type="submit"]'
            );

            if (button) {
                button.disabled = false;
            }

        });

    });
})();
</script>
