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

$brand = $brand ?? [];
$old = $old ?? [];
$errors = $errors ?? [];

$name = $old['name'] ?? $brand['name'] ?? '';
$slug = $old['slug'] ?? $brand['slug'] ?? '';

$nameErrors = $errors['name'] ?? [];
$slugErrors = $errors['slug'] ?? [];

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
                id="brand-create-title"
                class="text-2xl font-bold text-slate-900 sm:text-3xl"
            >
                Thêm thương hiệu
            </h1>

            <p class="mt-2 text-sm text-slate-500">
                Tạo thương hiệu mới cho sản phẩm trong cửa hàng.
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

    <!-- Create brand form -->
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

        <div class="flex items-center gap-3 border-b border-slate-200 p-5 sm:p-6">

            <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-blue-50 text-blue-600">

                <svg
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.8"
                    class="h-6 w-6"
                    aria-hidden="true"
                >
                    <path d="M20 13.5 13.5 20a2 2 0 0 1-2.8 0L3 12.3V3h9.3l7.7 7.7a2 2 0 0 1 0 2.8Z"/>
                    <circle cx="7.5" cy="7.5" r="1"/>
                </svg>

            </div>

            <div>

                <h2 class="font-bold text-slate-900">
                    Thông tin thương hiệu
                </h2>

                <p class="mt-1 text-xs text-slate-500">
                    Các trường có dấu * là bắt buộc.
                </p>

            </div>

        </div>

        <form
            id="brand-create-form"
            method="POST"
            action="/admin/brands/store"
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
                    placeholder="Ví dụ: Samsung"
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
                    placeholder="vi-du-samsung"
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
                    gạch ngang. Nếu để trống, hệ thống sẽ
                    tự động tạo slug từ tên thương hiệu.
                </p>

                <div id="slug-errors">

                    <?php foreach ($slugErrors as $message): ?>

                        <p class="mt-2 text-sm text-red-600">
                            <?= $e($message) ?>
                        </p>

                    <?php endforeach; ?>

                </div>

                <!-- Auto slug option -->
                <label class="mt-4 flex cursor-pointer items-center gap-3">

                    <input
                        type="checkbox"
                        id="auto-slug"
                        class="h-4 w-4 rounded border-slate-300 accent-blue-600"
                        <?= $slug === '' ? 'checked' : '' ?>
                    >

                    <span class="text-sm text-slate-700">
                        Tự động tạo slug từ tên thương hiệu
                    </span>

                </label>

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
                    /products?brand=<?= $e(rawurlencode($slug)) ?>
                </p>

            </div>

            <!-- Form actions -->
            <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-6 sm:flex-row">

                <a
                    href="/admin/brands"
                    class="flex-1 rounded-xl border border-slate-300 px-5 py-3 text-center text-sm font-semibold text-slate-700 hover:bg-slate-50"
                >
                    Quay lại
                </a>

                <button
                    type="submit"
                    id="create-button"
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

                    <span id="create-label">
                        Thêm thương hiệu
                    </span>

                </button>

            </div>

        </form>

    </section>

    <!-- Information -->
    <div class="rounded-xl border border-slate-200 bg-white p-5">

        <h3 class="text-sm font-semibold text-slate-900">
            Lưu ý khi thêm thương hiệu
        </h3>

        <ul class="mt-3 list-disc space-y-2 pl-5 text-sm leading-relaxed text-slate-500">

            <li>
                Tên thương hiệu nên ngắn gọn và dễ nhận biết.
            </li>

            <li>
                Slug không được trùng với thương hiệu khác.
            </li>

            <li>
                Thương hiệu mới sẽ được sử dụng khi phân loại sản phẩm.
            </li>

        </ul>

    </div>

</div>

<script>
(() => {
    'use strict';

    const form = document.getElementById('brand-create-form');

    const name = document.getElementById('brand-name');
    const slug = document.getElementById('brand-slug');

    const autoSlug = document.getElementById('auto-slug');
    const counter = document.getElementById('name-counter');
    const preview = document.getElementById('brand-url-preview');

    const button = document.getElementById('create-button');
    const label = document.getElementById('create-label');

    let submitting = false;

    /*
    |--------------------------------------------------------------------------
    | Generate Vietnamese Slug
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
            .toLowerCase()
            || generateSlug(name.value);

        preview.textContent =
            '/products?brand='
            + encodeURIComponent(effectiveSlug);
    };

    const syncSlug = () => {

        if (autoSlug.checked) {
            slug.value = generateSlug(name.value);
        }

        updatePreview();
    };

    /*
    |--------------------------------------------------------------------------
    | Input Events
    |--------------------------------------------------------------------------
    */

    name.addEventListener('input', () => {

        name.setCustomValidity('');

        updateCounter();
        syncSlug();
    });

    slug.addEventListener('input', () => {

        autoSlug.checked = false;

        updatePreview();
    });

    autoSlug.addEventListener('change', syncSlug);

    /*
    |--------------------------------------------------------------------------
    | Submit Form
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
                'Vui lòng nhập tên thương hiệu.'
            );
        }

        if (!form.checkValidity()) {

            event.preventDefault();

            form.reportValidity();

            return;
        }

        submitting = true;

        button.disabled = true;

        label.textContent = 'Đang thêm thương hiệu...';
    });

    /*
    |--------------------------------------------------------------------------
    | Restore Browser State
    |--------------------------------------------------------------------------
    */

    window.addEventListener('pageshow', () => {

        submitting = false;

        button.disabled = false;

        label.textContent = 'Thêm thương hiệu';

        updateCounter();
        updatePreview();
    });

    updateCounter();
    syncSlug();

})();
</script>
