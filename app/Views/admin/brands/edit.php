<?php

declare(strict_types=1);

use App\Core\View;
use App\Core\Csrf;

/*
|--------------------------------------------------------------------------
| 01. View Data
|--------------------------------------------------------------------------
*/

/** @var array $brand */
/** @var array $old */
/** @var array $errors */

$old = $old ?? [];
$errors = $errors ?? [];

$brandId = (int) $brand['id'];

$originalSlug = (string) $brand['slug'];

$name = $old['name'] ?? $brand['name'];
$slug = $old['slug'] ?? $originalSlug;

$nameErrors = $errors['name'] ?? [];
$slugErrors = $errors['slug'] ?? [];

$baseUrl = '/admin/brands';

$updateUrl = $baseUrl . '/' . $brandId . '/update';
$deleteUrl = $baseUrl . '/' . $brandId . '/delete';

/*
|--------------------------------------------------------------------------
| 02. View Helpers
|--------------------------------------------------------------------------
*/

$e = static fn (mixed $value): string =>
    View::escape($value);

$inputClass = 'w-full rounded-xl border bg-white
    px-4 py-3 text-sm text-slate-900 outline-none
    transition focus:ring-2';

$normalClass = 'border-slate-300
    focus:border-blue-500 focus:ring-blue-100';

$errorClass = 'border-red-400
    focus:border-red-500 focus:ring-red-100';

?>

<div class="mx-auto max-w-3xl space-y-6">

    <!-- Page heading -->
    <header class="flex items-start gap-4">

        <a
            href="/admin/brands"
            aria-label="Quay lại danh sách thương hiệu"
            class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-600 hover:text-blue-600"
        >
            <svg
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="2"
                class="h-5 w-5"
                aria-hidden="true"
            >
                <path d="M19 12H5m7-7-7 7 7 7"/>
            </svg>
        </a>

        <div>
            <h1
                id="brand-edit-title"
                class="text-2xl font-bold text-slate-900 sm:text-3xl"
            >
                Chỉnh sửa thương hiệu
            </h1>

            <p class="mt-2 text-sm text-slate-500">
                Cập nhật thông tin thương hiệu sản phẩm.
            </p>
        </div>

    </header>

    <!-- Validation summary -->
    <?php if ($errors !== []): ?>

        <div
            role="alert"
            class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700"
        >
            Thông tin chưa hợp lệ.
            Vui lòng kiểm tra các trường bên dưới.
        </div>

    <?php endif; ?>

    <!-- Current brand information -->
    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">

        <div class="flex flex-wrap items-center justify-between gap-4">

            <div class="flex min-w-0 items-center gap-4">

                <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-600">

                    <svg
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.8"
                        class="h-7 w-7"
                        aria-hidden="true"
                    >
                        <path d="M20 13.5 13.5 20a2 2 0 0 1-2.8 0L3 12.3V3h9.3l7.7 7.7a2 2 0 0 1 0 2.8Z"/>
                        <circle cx="7.5" cy="7.5" r="1"/>
                    </svg>

                </div>

                <div class="min-w-0">

                    <p class="text-xs text-slate-500">
                        Thương hiệu #<?= $e($brandId) ?>
                    </p>

                    <h2 class="mt-1 break-all text-lg font-bold text-slate-900">
                        <?= $e($brand['name']) ?>
                    </h2>

                </div>

            </div>

            <span class="rounded-lg bg-slate-100 px-3 py-2 text-xs text-slate-600">
                Ngày tạo:
                <?= $e($brand['created_at'] ?? '') ?>
            </span>

        </div>

    </section>

    <!-- Update form -->
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

        <div class="border-b border-slate-200 p-5 sm:p-6">

            <h2 class="font-bold text-slate-900">
                Thông tin thương hiệu
            </h2>

        </div>

        <form
            id="brand-edit-form"
            method="POST"
            action="<?= $e($updateUrl) ?>"
            class="space-y-6 p-5 sm:p-8"
        >

            <?= Csrf::field() ?>

            <!-- Brand name -->
            <div>

                <label
                    for="brand-name"
                    class="mb-2 block text-sm font-semibold text-slate-900"
                >
                    Tên thương hiệu
                    <span class="text-red-500">*</span>
                </label>

                <input
                    type="text"
                    id="brand-name"
                    name="name"
                    value="<?= $e($name) ?>"
                    maxlength="120"
                    aria-invalid="<?= $nameErrors !== [] ? 'true' : 'false' ?>"
                    aria-describedby="name-counter name-errors"
                    class="<?= $e($inputClass . ' ' . ($nameErrors !== [] ? $errorClass : $normalClass)) ?>"
                    required
                >

                <p
                    id="name-counter"
                    class="mt-2 text-right text-xs text-slate-500"
                >
                    Tối đa 120 ký tự
                </p>

                <div id="name-errors">

                    <?php foreach ($nameErrors as $message): ?>

                        <p class="mt-2 text-sm text-red-600">
                            <?= $e($message) ?>
                        </p>

                    <?php endforeach; ?>

                </div>

            </div>

            <!-- Brand slug -->
            <div>

                <label
                    for="brand-slug"
                    class="mb-2 block text-sm font-semibold text-slate-900"
                >
                    Slug
                </label>

                <input
                    type="text"
                    id="brand-slug"
                    name="slug"
                    value="<?= $e($slug) ?>"
                    data-original-slug="<?= $e($originalSlug) ?>"
                    maxlength="160"
                    pattern="[a-z0-9]+(?:-[a-z0-9]+)*"
                    autocomplete="off"
                    spellcheck="false"
                    aria-invalid="<?= $slugErrors !== [] ? 'true' : 'false' ?>"
                    aria-describedby="slug-help slug-errors"
                    class="<?= $e($inputClass . ' ' . ($slugErrors !== [] ? $errorClass : $normalClass)) ?>"
                >

                <p
                    id="slug-help"
                    class="mt-2 text-xs leading-relaxed text-slate-500"
                >
                    Chỉ sử dụng chữ thường, chữ số và dấu
                    gạch ngang. Để trống nếu muốn giữ nguyên
                    slug hiện tại.
                </p>

                <div id="slug-errors">

                    <?php foreach ($slugErrors as $message): ?>

                        <p class="mt-2 text-sm text-red-600">
                            <?= $e($message) ?>
                        </p>

                    <?php endforeach; ?>

                </div>

                <!-- Slug actions -->
                <div class="mt-3 flex flex-wrap gap-2">

                    <button
                        type="button"
                        id="generate-slug"
                        class="inline-flex items-center gap-2 rounded-lg border border-blue-200 px-3 py-2 text-xs font-semibold text-blue-600 hover:bg-blue-50"
                    >

                        <svg
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.8"
                            class="h-4 w-4"
                            aria-hidden="true"
                        >
                            <path d="M20 11a8 8 0 1 0-2 6M20 4v7h-7"/>
                        </svg>

                        Tạo slug từ tên

                    </button>

                    <button
                        type="button"
                        id="restore-slug"
                        class="rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-50"
                    >
                        Khôi phục slug cũ
                    </button>

                </div>

            </div>

            <!-- URL preview -->
            <div class="rounded-xl border border-blue-100 bg-blue-50 p-4">

                <p class="text-sm font-semibold text-blue-900">
                    Đường dẫn thương hiệu
                </p>

                <p
                    id="brand-url-preview"
                    class="mt-2 break-all font-mono text-xs text-blue-700"
                    aria-live="polite"
                >
                    /products?brand=<?= $e(rawurlencode($slug !== '' ? $slug : $originalSlug)) ?>
                </p>

            </div>

            <!-- Slug warning -->
            <div
                id="slug-warning"
                class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800"
                <?= $slug === '' || $slug === $originalSlug ? 'hidden' : '' ?>
            >

                <p class="font-semibold">
                    Lưu ý khi thay đổi slug
                </p>

                <p class="mt-1">
                    Đường dẫn thương hiệu cũ có thể không
                    còn hoạt động sau khi lưu thay đổi.
                </p>

            </div>

            <!-- Update actions -->
            <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-6 sm:flex-row">

                <a
                    href="/admin/brands"
                    class="flex-1 rounded-xl border border-slate-300 px-5 py-3 text-center text-sm font-semibold text-slate-700 hover:bg-slate-50"
                >
                    Quay lại
                </a>

                <button
                    type="submit"
                    id="update-button"
                    class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-blue-600 px-5 py-3 text-sm font-semibold text-white hover:bg-blue-700 disabled:opacity-50"
                >

                    <svg
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.8"
                        class="h-5 w-5"
                        aria-hidden="true"
                    >
                        <path d="M5 3h12l4 4v14H3V3h2ZM7 3v7h10V3M7 21v-7h10v7"/>
                    </svg>

                    <span id="update-label">
                        Lưu thay đổi
                    </span>

                </button>

            </div>

        </form>

    </section>

    <!-- Delete brand -->
    <section class="rounded-2xl border border-red-200 bg-white p-5 shadow-sm sm:p-6">

        <div class="flex flex-wrap items-center justify-between gap-4">

            <div class="min-w-0 flex-1">

                <h2 class="font-bold text-red-600">
                    Xóa thương hiệu
                </h2>

                <p class="mt-2 text-sm leading-relaxed text-slate-500">
                    Chỉ có thể xóa thương hiệu không chứa
                    sản phẩm. Thao tác xóa không thể hoàn tác.
                </p>

            </div>

            <form
                id="brand-delete-form"
                method="POST"
                action="<?= $e($deleteUrl) ?>"
                data-brand-name="<?= $e($brand['name']) ?>"
                class="w-full sm:w-auto"
            >

                <?= Csrf::field() ?>

                <button
                    type="submit"
                    id="delete-button"
                    class="inline-flex w-full items-center justify-center gap-2 rounded-xl border border-red-200 px-5 py-3 text-sm font-semibold text-red-600 hover:bg-red-50 disabled:opacity-50"
                >

                    <svg
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.8"
                        class="h-5 w-5"
                        aria-hidden="true"
                    >
                        <path d="M3 6h18M9 6V3h6v3M5 6l1 15h12l1-15M10 10v7M14 10v7"/>
                    </svg>

                    <span id="delete-label">
                        Xóa thương hiệu
                    </span>

                </button>

            </form>

        </div>

    </section>

</div>

<script>
(() => {
    'use strict';

    const editForm = document.getElementById('brand-edit-form');
    const deleteForm = document.getElementById('brand-delete-form');

    const name = document.getElementById('brand-name');
    const slug = document.getElementById('brand-slug');

    const counter = document.getElementById('name-counter');
    const preview = document.getElementById('brand-url-preview');
    const warning = document.getElementById('slug-warning');

    const generateButton = document.getElementById('generate-slug');
    const restoreButton = document.getElementById('restore-slug');

    const updateButton = document.getElementById('update-button');
    const deleteButton = document.getElementById('delete-button');

    const updateLabel = document.getElementById('update-label');
    const deleteLabel = document.getElementById('delete-label');

    const originalSlug = slug.dataset.originalSlug;

    let submitting = false;

    /*
    |--------------------------------------------------------------------------
    | Generate Slug
    |--------------------------------------------------------------------------
    */

    const generateSlug = (value) => {
        return value
            .trim()
            .toLowerCase()
            .normalize('NFD')
            .replace(/\p{M}+/gu, '')
            .replace(/đ/g, 'd')
            .replace(/[^a-z0-9]+/g, '-')
            .replace(/^-+|-+$/g, '')
            .slice(0, 160)
            .replace(/-+$/g, '');
    };

    /*
    |--------------------------------------------------------------------------
    | Update UI
    |--------------------------------------------------------------------------
    */

    const updateCounter = () => {
        counter.textContent =
            Array.from(name.value).length
            + ' / 120 ký tự';
    };

    const updatePreview = () => {

        const effectiveSlug = slug.value
            .trim()
            .toLowerCase() || originalSlug;

        preview.textContent =
            '/products?brand='
            + encodeURIComponent(effectiveSlug);

        warning.hidden = effectiveSlug === originalSlug;
    };

    const lockActions = (action) => {

        submitting = true;

        updateButton.disabled = true;
        deleteButton.disabled = true;

        if (action === 'update') {
            updateLabel.textContent = 'Đang cập nhật...';
        }

        if (action === 'delete') {
            deleteLabel.textContent = 'Đang xóa...';
        }
    };

    /*
    |--------------------------------------------------------------------------
    | Input Events
    |--------------------------------------------------------------------------
    */

    name.addEventListener('input', () => {

        name.setCustomValidity('');

        updateCounter();
    });

    slug.addEventListener('input', updatePreview);

    generateButton.addEventListener('click', () => {

        slug.value = generateSlug(name.value);

        updatePreview();
    });

    restoreButton.addEventListener('click', () => {

        slug.value = originalSlug;

        updatePreview();
    });

    /*
    |--------------------------------------------------------------------------
    | Update Brand
    |--------------------------------------------------------------------------
    */

    editForm.addEventListener('submit', (event) => {

        if (submitting) {
            event.preventDefault();
            return;
        }

        name.value = name.value.trim();

        slug.value = slug.value
            .trim()
            .toLowerCase();

        if (name.value === '') {
            name.setCustomValidity(
                'Vui lòng nhập tên thương hiệu.'
            );
        }

        if (!editForm.checkValidity()) {

            event.preventDefault();

            editForm.reportValidity();

            return;
        }

        const effectiveSlug = slug.value || originalSlug;

        if (effectiveSlug !== originalSlug) {

            const confirmed = window.confirm(
                'Thay đổi slug có thể làm đường dẫn cũ '
                + 'không còn hoạt động. Bạn có muốn tiếp tục?'
            );

            if (!confirmed) {
                event.preventDefault();
                return;
            }
        }

        lockActions('update');
    });

    /*
    |--------------------------------------------------------------------------
    | Delete Brand
    |--------------------------------------------------------------------------
    */

    deleteForm.addEventListener('submit', (event) => {

        if (submitting) {
            event.preventDefault();
            return;
        }

        const confirmed = window.confirm(
            'Bạn có chắc chắn muốn xóa thương hiệu "'
            + deleteForm.dataset.brandName
            + '" không?'
        );

        if (!confirmed) {
            event.preventDefault();
            return;
        }

        lockActions('delete');
    });

    /*
    |--------------------------------------------------------------------------
    | Restore Browser State
    |--------------------------------------------------------------------------
    */

    window.addEventListener('pageshow', () => {

        submitting = false;

        updateButton.disabled = false;
        deleteButton.disabled = false;

        updateLabel.textContent = 'Lưu thay đổi';
        deleteLabel.textContent = 'Xóa thương hiệu';

        name.setCustomValidity('');

        updateCounter();
        updatePreview();
    });

    updateCounter();
    updatePreview();

})();
</script>
