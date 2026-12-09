<?php

declare(strict_types=1);

use App\Core\View;
use App\Core\Csrf;

/*
|--------------------------------------------------------------------------
| 01. View Data
|--------------------------------------------------------------------------
*/

/** @var array $category */
/** @var array $old */
/** @var array $errors */

$category = $category ?? [];
$old = $old ?? [];
$errors = $errors ?? [];

$name = $old['name']
    ?? $category['name']
    ?? '';

$slug = $old['slug']
    ?? $category['slug']
    ?? '';

/*
|--------------------------------------------------------------------------
| 02. View Helpers
|--------------------------------------------------------------------------
*/

$e = static fn (mixed $value): string =>
    View::escape($value);

$nameErrors = $errors['name'] ?? [];
$slugErrors = $errors['slug'] ?? [];

$inputClass = 'w-full rounded-xl border bg-white
    px-4 py-3 text-sm text-slate-900 outline-none
    transition placeholder:text-slate-400
    focus:ring-2';

$normalClass = 'border-slate-300
    focus:border-blue-500 focus:ring-blue-100';

$errorClass = 'border-red-400
    focus:border-red-500 focus:ring-red-100';

?>

<div class="mx-auto max-w-3xl space-y-6">

    <!-- Page heading -->
    <header class="flex items-start gap-4">

        <a
            href="/admin/categories"
            aria-label="Quay lại danh sách danh mục"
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
                id="category-create-title"
                class="text-2xl font-bold text-slate-900 sm:text-3xl"
            >
                Thêm danh mục
            </h1>

            <p class="mt-2 text-sm text-slate-500">
                Tạo nhóm sản phẩm mới cho cửa hàng.
            </p>
        </div>

    </header>

    <!-- Validation summary -->
    <?php if ($errors !== []): ?>

        <div
            role="alert"
            class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700"
        >
            <p class="font-semibold">
                Thông tin chưa hợp lệ.
            </p>

            <p class="mt-1">
                Vui lòng kiểm tra lại các trường bên dưới.
            </p>
        </div>

    <?php endif; ?>

    <!-- Create category form -->
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

        <div class="border-b border-slate-200 p-5 sm:p-6">

            <h2 class="font-bold text-slate-900">
                Thông tin danh mục
            </h2>

            <p class="mt-1 text-sm text-slate-500">
                Các trường có dấu * là bắt buộc.
            </p>

        </div>

        <form
            id="category-create-form"
            method="POST"
            action="/admin/categories/store"
            class="space-y-6 p-5 sm:p-8"
        >

            <?= Csrf::field() ?>

            <!-- Category name -->
            <div>

                <label
                    for="category-name"
                    class="mb-2 block text-sm font-semibold text-slate-900"
                >
                    Tên danh mục
                    <span class="text-red-500">*</span>
                </label>

                <input
                    type="text"
                    id="category-name"
                    name="name"
                    value="<?= $e($name) ?>"
                    maxlength="120"
                    placeholder="Ví dụ: Điện thoại cao cấp"
                    aria-invalid="<?= $nameErrors !== [] ? 'true' : 'false' ?>"
                    aria-describedby="name-help name-errors"
                    class="<?= $e($inputClass . ' ' . ($nameErrors !== [] ? $errorClass : $normalClass)) ?>"
                    required
                >

                <div class="mt-2 flex flex-wrap justify-between gap-2">

                    <p
                        id="name-help"
                        class="text-xs text-slate-500"
                    >
                        Nhập tên danh mục dễ nhận biết.
                    </p>

                    <span
                        id="name-counter"
                        class="text-xs text-slate-500"
                    >
                        Tối đa 120 ký tự
                    </span>

                </div>

                <div id="name-errors">

                    <?php foreach ($nameErrors as $message): ?>

                        <p class="mt-2 text-sm text-red-600">
                            <?= $e($message) ?>
                        </p>

                    <?php endforeach; ?>

                </div>

            </div>

            <!-- Category slug -->
            <div>

                <label
                    for="category-slug"
                    class="mb-2 block text-sm font-semibold text-slate-900"
                >
                    Slug
                </label>

                <input
                    type="text"
                    id="category-slug"
                    name="slug"
                    value="<?= $e($slug) ?>"
                    maxlength="160"
                    pattern="[a-z0-9]+(?:-[a-z0-9]+)*"
                    placeholder="dien-thoai-cao-cap"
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
                    gạch ngang. Có thể để trống để hệ thống
                    tự tạo slug.
                </p>

                <div id="slug-errors">

                    <?php foreach ($slugErrors as $message): ?>

                        <p class="mt-2 text-sm text-red-600">
                            <?= $e($message) ?>
                        </p>

                    <?php endforeach; ?>

                </div>

            </div>

            <!-- Automatic slug -->
            <label class="flex cursor-pointer items-center gap-3">

                <input
                    type="checkbox"
                    id="auto-slug"
                    class="h-4 w-4 rounded border-slate-300 accent-blue-600"
                    <?= $slug === '' ? 'checked' : '' ?>
                >

                <span class="text-sm text-slate-700">
                    Tự động tạo slug từ tên danh mục
                </span>

            </label>

            <!-- URL preview -->
            <div class="rounded-xl border border-blue-100 bg-blue-50 p-4">

                <div class="flex items-start gap-3">

                    <svg
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.8"
                        class="h-5 w-5 shrink-0 text-blue-600"
                        aria-hidden="true"
                    >
                        <path d="M10 13a5 5 0 0 0 7 0l3-3a5 5 0 0 0-7-7l-2 2"/>
                        <path d="M14 11a5 5 0 0 0-7 0l-3 3a5 5 0 0 0 7 7l2-2"/>
                    </svg>

                    <div class="min-w-0">

                        <p class="text-sm font-semibold text-blue-900">
                            Đường dẫn xem trước
                        </p>

                        <p
                            id="category-url-preview"
                            class="mt-2 break-all font-mono text-xs text-blue-700"
                        >
                            /products?category=<?= $e($slug !== '' ? rawurlencode($slug) : 'ten-danh-muc') ?>
                        </p>

                        <p class="mt-2 text-xs text-blue-600">
                            Đường dẫn có hiệu lực sau khi
                            danh mục được tạo thành công.
                        </p>

                    </div>

                </div>

            </div>

            <!-- Form actions -->
            <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-6 sm:flex-row">

                <a
                    href="/admin/categories"
                    class="flex-1 rounded-xl border border-slate-300 px-5 py-3 text-center text-sm font-semibold text-slate-700 hover:bg-slate-50"
                >
                    Quay lại
                </a>

                <button
                    type="submit"
                    id="category-submit-button"
                    class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-blue-600 px-5 py-3 text-sm font-semibold text-white hover:bg-blue-700 disabled:opacity-50"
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

                    <span id="category-submit-label">
                        Thêm danh mục
                    </span>

                </button>

            </div>

        </form>

    </section>

    <!-- Slug information -->
    <section class="rounded-xl border border-slate-200 bg-white p-5">

        <h2 class="text-sm font-bold text-slate-900">
            Slug là gì?
        </h2>

        <p class="mt-2 text-sm leading-relaxed text-slate-500">
            Slug là chuỗi ký tự dùng để nhận diện danh mục
            trên đường dẫn website. Mỗi danh mục phải có
            một slug duy nhất.
        </p>

        <div class="mt-4 space-y-2 text-sm">

            <div class="flex flex-wrap items-center gap-2">
                <span class="text-slate-600">
                    Điện thoại cao cấp
                </span>

                <span class="text-slate-400">&rarr;</span>

                <code class="rounded bg-slate-100 px-2 py-1 text-blue-600">
                    dien-thoai-cao-cap
                </code>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <span class="text-slate-600">
                    Phụ kiện chính hãng
                </span>

                <span class="text-slate-400">&rarr;</span>

                <code class="rounded bg-slate-100 px-2 py-1 text-blue-600">
                    phu-kien-chinh-hang
                </code>
            </div>

        </div>

    </section>

</div>

<script>
(() => {
    'use strict';

    const form = document.getElementById(
        'category-create-form'
    );

    const name = document.getElementById(
        'category-name'
    );

    const slug = document.getElementById(
        'category-slug'
    );

    const autoSlug = document.getElementById(
        'auto-slug'
    );

    const counter = document.getElementById(
        'name-counter'
    );

    const preview = document.getElementById(
        'category-url-preview'
    );

    const button = document.getElementById(
        'category-submit-button'
    );

    const label = document.getElementById(
        'category-submit-label'
    );

    if (!form || !name || !slug || !autoSlug) {
        return;
    }

    let submitting = false;

    /*
    |--------------------------------------------------------------------------
    | Generate Vietnamese slug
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
    | Update character counter
    |--------------------------------------------------------------------------
    */

    const updateCounter = () => {

        if (!counter) {
            return;
        }

        counter.textContent =
            Array.from(name.value).length
            + ' / 120 ký tự';
    };

    /*
    |--------------------------------------------------------------------------
    | Update URL preview
    |--------------------------------------------------------------------------
    */

    const updatePreview = () => {

        if (!preview) {
            return;
        }

        const value = slug.value.trim()
            || generateSlug(name.value)
            || 'ten-danh-muc';

        preview.textContent =
            '/products?category='
            + encodeURIComponent(value);
    };

    /*
    |--------------------------------------------------------------------------
    | Automatic slug generation
    |--------------------------------------------------------------------------
    */

    name.addEventListener('input', () => {

        name.setCustomValidity('');

        if (autoSlug.checked) {
            slug.value = generateSlug(name.value);
        }

        updateCounter();
        updatePreview();
    });

    slug.addEventListener('input', () => {

        autoSlug.checked = false;

        slug.setCustomValidity('');

        updatePreview();
    });

    autoSlug.addEventListener('change', () => {

        if (autoSlug.checked) {
            slug.value = generateSlug(name.value);
        }

        updatePreview();
    });

    /*
    |--------------------------------------------------------------------------
    | Submit validation
    |--------------------------------------------------------------------------
    */

    form.addEventListener('submit', (event) => {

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
                'Vui lòng nhập tên danh mục.'
            );
        }

        if (!form.checkValidity()) {
            event.preventDefault();
            form.reportValidity();
            return;
        }

        submitting = true;

        if (button) {
            button.disabled = true;
        }

        if (label) {
            label.textContent = 'Đang tạo danh mục...';
        }

    });

    /*
    |--------------------------------------------------------------------------
    | Restore form state
    |--------------------------------------------------------------------------
    */

    window.addEventListener('pageshow', () => {

        submitting = false;

        if (button) {
            button.disabled = false;
        }

        if (label) {
            label.textContent = 'Thêm danh mục';
        }
    });

    updateCounter();
    updatePreview();

})();
</script>
