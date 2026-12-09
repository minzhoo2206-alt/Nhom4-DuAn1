<?php

declare(strict_types=1);

use App\Core\View;
use App\Core\Csrf;

/*
|--------------------------------------------------------------------------
| 01. View Data
|--------------------------------------------------------------------------
*/

/** @var array $product */
/** @var array $categories */
/** @var array $brands */
/** @var array $old */
/** @var array $errors */

$product = $product ?? [];
$categories = $categories ?? [];
$brands = $brands ?? [];
$old = $old ?? [];
$errors = $errors ?? [];

$name = $old['name'] ?? $product['name'] ?? '';

$slug = $old['slug'] ?? $product['slug'] ?? '';

$categoryId = $old['category_id']
    ?? $product['category_id']
    ?? '';

$brandId = $old['brand_id']
    ?? $product['brand_id']
    ?? '';

$description = $old['description']
    ?? $product['description']
    ?? '';

$specs = $old['specs']
    ?? $product['specs']
    ?? [];

/*
|--------------------------------------------------------------------------
| 02. Default Specifications
|--------------------------------------------------------------------------
*/

$defaultSpecs = [
    'ram' => [
        'label' => 'RAM',
        'placeholder' => '8GB',
    ],
    'screen' => [
        'label' => 'Màn hình',
        'placeholder' => '6.7 inch OLED',
    ],
    'chipset' => [
        'label' => 'Chip xử lý',
        'placeholder' => 'Snapdragon 8 Elite',
    ],
    'battery' => [
        'label' => 'Dung lượng pin',
        'placeholder' => '5000 mAh',
    ],
    'rear_camera' => [
        'label' => 'Camera sau',
        'placeholder' => '50MP + 12MP',
    ],
    'front_camera' => [
        'label' => 'Camera trước',
        'placeholder' => '32MP',
    ],
    'os' => [
        'label' => 'Hệ điều hành',
        'placeholder' => 'Android 15',
    ],
    'charging' => [
        'label' => 'Công suất sạc',
        'placeholder' => '45W',
    ],
];

$customSpecs = array_diff_key(
    $specs,
    $defaultSpecs
);

$canCreate = $categories !== []
    && $brands !== [];

/*
|--------------------------------------------------------------------------
| 03. View Helpers
|--------------------------------------------------------------------------
*/

$e = static fn (mixed $value): string =>
    View::escape($value);

$inputClass = 'w-full rounded-xl border bg-white
    px-4 py-3 text-sm text-slate-900 outline-none
    transition focus:ring-2';

$fieldClass = static function (
    string $field
) use ($errors, $inputClass): string {
    return $inputClass . (
        !empty($errors[$field])
            ? ' border-red-400 focus:ring-red-100'
            : ' border-slate-300 focus:border-blue-500 focus:ring-blue-100'
    );
};

$renderErrors = static function (
    string $field
) use ($errors, $e): void {
    foreach ($errors[$field] ?? [] as $message) {
        echo '<p class="mt-2 text-sm text-red-600">'
            . $e($message)
            . '</p>';
    }
};

?>

<div class="mx-auto max-w-5xl space-y-6">

    <!-- Page heading -->
    <header class="flex items-start gap-4">

        <a
            href="/admin/products"
            aria-label="Quay lại danh sách sản phẩm"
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

        <div class="flex-1">

            <h1
                id="product-create-title"
                class="text-2xl font-bold text-slate-900 sm:text-3xl"
            >
                Thêm sản phẩm
            </h1>

            <p class="mt-2 text-sm text-slate-500">
                Khởi tạo thông tin sản phẩm mới.
            </p>

        </div>

        <span class="rounded-full bg-amber-50 px-3 py-2 text-xs font-semibold text-amber-700">
            Bản nháp
        </span>

    </header>

    <!-- Validation summary -->
    <?php if ($errors !== []): ?>

        <div
            role="alert"
            class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700"
        >
            <p class="font-semibold">
                Không thể tạo sản phẩm.
            </p>

            <p class="mt-1">
                Vui lòng kiểm tra thông tin bên dưới.
            </p>

            <?php $renderErrors('product'); ?>
        </div>

    <?php endif; ?>

    <!-- Missing categories or brands -->
    <?php if (!$canCreate): ?>

        <div
            role="alert"
            class="space-y-3 rounded-xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-800"
        >

            <p class="font-semibold">
                Chưa đủ dữ liệu để tạo sản phẩm.
            </p>

            <?php if ($categories === []): ?>

                <p>
                    Bạn cần
                    <a
                        href="/admin/categories/create"
                        class="font-semibold underline"
                    >
                        thêm danh mục
                    </a>
                    trước.
                </p>

            <?php endif; ?>

            <?php if ($brands === []): ?>

                <p>
                    Bạn cần
                    <a
                        href="/admin/brands/create"
                        class="font-semibold underline"
                    >
                        thêm thương hiệu
                    </a>
                    trước.
                </p>

            <?php endif; ?>

        </div>

    <?php endif; ?>

    <!-- Product create form -->
    <form
        id="product-create-form"
        method="POST"
        action="/admin/products/store"
        class="space-y-6"
    >

        <?= Csrf::field() ?>

        <!-- Basic information -->
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

            <div class="border-b border-slate-200 p-5">

                <h2 class="font-bold text-slate-900">
                    Thông tin cơ bản
                </h2>

                <p class="mt-1 text-sm text-slate-500">
                    Tên, danh mục và thương hiệu sản phẩm.
                </p>

            </div>

            <div class="space-y-6 p-5 sm:p-6">

                <!-- Product name -->
                <div>

                    <label
                        for="product-name"
                        class="mb-2 block text-sm font-semibold text-slate-900"
                    >
                        Tên sản phẩm
                        <span class="text-red-500">*</span>
                    </label>

                    <input
                        type="text"
                        id="product-name"
                        name="name"
                        value="<?= $e($name) ?>"
                        maxlength="200"
                        placeholder="Ví dụ: iPhone 16 Pro Max"
                        class="<?= $e($fieldClass('name')) ?>"
                        required
                    >

                    <p
                        id="name-counter"
                        class="mt-2 text-right text-xs text-slate-500"
                    >
                        Tối đa 200 ký tự
                    </p>

                    <?php $renderErrors('name'); ?>

                </div>

                <!-- Category and brand -->
                <div class="grid gap-5 sm:grid-cols-2">

                    <div>

                        <label
                            for="product-category"
                            class="mb-2 block text-sm font-semibold text-slate-900"
                        >
                            Danh mục
                            <span class="text-red-500">*</span>
                        </label>

                        <select
                            id="product-category"
                            name="category_id"
                            class="<?= $e($fieldClass('category_id')) ?>"
                            required
                        >

                            <option value="">
                                -- Chọn danh mục --
                            </option>

                            <?php foreach ($categories as $category): ?>

                                <option
                                    value="<?= $e($category['id']) ?>"
                                    <?= (string) $categoryId === (string) $category['id']
                                        ? 'selected'
                                        : '' ?>
                                >
                                    <?= $e($category['name']) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                        <?php $renderErrors('category_id'); ?>

                    </div>

                    <div>

                        <label
                            for="product-brand"
                            class="mb-2 block text-sm font-semibold text-slate-900"
                        >
                            Thương hiệu
                            <span class="text-red-500">*</span>
                        </label>

                        <select
                            id="product-brand"
                            name="brand_id"
                            class="<?= $e($fieldClass('brand_id')) ?>"
                            required
                        >

                            <option value="">
                                -- Chọn thương hiệu --
                            </option>

                            <?php foreach ($brands as $brand): ?>

                                <option
                                    value="<?= $e($brand['id']) ?>"
                                    <?= (string) $brandId === (string) $brand['id']
                                        ? 'selected'
                                        : '' ?>
                                >
                                    <?= $e($brand['name']) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                        <?php $renderErrors('brand_id'); ?>

                    </div>

                </div>

                <!-- Slug -->
                <div>

                    <label
                        for="product-slug"
                        class="mb-2 block text-sm font-semibold text-slate-900"
                    >
                        Slug
                    </label>

                    <input
                        type="text"
                        id="product-slug"
                        name="slug"
                        value="<?= $e($slug) ?>"
                        maxlength="220"
                        pattern="[a-z0-9]+(?:-[a-z0-9]+)*"
                        placeholder="iphone-16-pro-max"
                        autocomplete="off"
                        spellcheck="false"
                        class="<?= $e($fieldClass('slug')) ?>"
                    >

                    <div class="mt-3 flex flex-wrap items-center justify-between gap-3">

                        <label class="inline-flex cursor-pointer items-center gap-2 text-sm text-slate-600">

                            <input
                                type="checkbox"
                                id="auto-slug"
                                class="h-4 w-4 accent-blue-600"
                                <?= $slug === '' ? 'checked' : '' ?>
                            >

                            Tự động tạo slug từ tên

                        </label>

                        <button
                            type="button"
                            id="generate-slug"
                            class="text-sm font-semibold text-blue-600 hover:underline"
                        >
                            Tạo lại slug
                        </button>

                    </div>

                    <p class="mt-2 text-xs text-slate-500">
                        Để trống nếu muốn Backend tự tạo slug.
                    </p>

                    <?php $renderErrors('slug'); ?>

                    <div class="mt-4 rounded-xl border border-blue-100 bg-blue-50 p-4">

                        <p class="text-xs font-semibold text-blue-900">
                            Đường dẫn dự kiến
                        </p>

                        <p
                            id="slug-preview"
                            aria-live="polite"
                            class="mt-2 break-all font-mono text-sm text-blue-700"
                        >
                            /products/<?= $e(rawurlencode($slug)) ?>
                        </p>

                    </div>

                </div>

                <!-- Description -->
                <div>

                    <label
                        for="product-description"
                        class="mb-2 block text-sm font-semibold text-slate-900"
                    >
                        Mô tả sản phẩm
                    </label>

                    <textarea
                        id="product-description"
                        name="description"
                        rows="7"
                        maxlength="65535"
                        placeholder="Nhập mô tả, tính năng và ưu điểm nổi bật..."
                        class="<?= $e($fieldClass('description')) ?> resize-y"
                    ><?= $e($description) ?></textarea>

                    <p
                        id="description-counter"
                        class="mt-2 text-right text-xs text-slate-500"
                    >
                        Tối đa 65.535 byte
                    </p>

                    <?php $renderErrors('description'); ?>

                </div>

            </div>

        </section>

        <!-- Technical specifications -->
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

            <div class="border-b border-slate-200 p-5">

                <h2 class="font-bold text-slate-900">
                    Thông số kỹ thuật
                </h2>

                <p class="mt-1 text-sm text-slate-500">
                    Các thông số được lưu dưới dạng JSON.
                    Có thể bỏ trống những thông số chưa biết.
                </p>

            </div>

            <div class="space-y-6 p-5 sm:p-6">

                <?php $renderErrors('specs'); ?>

                <!-- Default specification fields -->
                <div class="grid gap-5 sm:grid-cols-2">

                    <?php foreach ($defaultSpecs as $key => $config): ?>

                        <div>

                            <label
                                for="spec-<?= $e($key) ?>"
                                class="mb-2 block text-sm font-semibold text-slate-700"
                            >
                                <?= $e($config['label']) ?>
                            </label>

                            <input
                                type="text"
                                id="spec-<?= $e($key) ?>"
                                name="specs[<?= $e($key) ?>]"
                                value="<?= $e($specs[$key] ?? '') ?>"
                                placeholder="<?= $e($config['placeholder']) ?>"
                                maxlength="<?= $key === 'ram' ? '16' : '1000' ?>"
                                data-spec-value
                                class="<?= $e($fieldClass('specs')) ?>"
                            >

                            <?php if ($key === 'ram'): ?>

                                <p class="mt-2 text-xs text-slate-500">
                                    Ví dụ: 8GB, 12GB, 16GB.
                                </p>

                            <?php endif; ?>

                        </div>

                    <?php endforeach; ?>

                </div>

                <!-- Custom specifications -->
                <div class="space-y-4 border-t border-slate-100 pt-6">

                    <div>

                        <h3 class="text-sm font-bold text-slate-900">
                            Thông số bổ sung
                        </h3>

                        <p class="mt-1 text-xs text-slate-500">
                            Key sử dụng chữ thường, số và dấu
                            gạch dưới. Ví dụ: refresh_rate.
                        </p>

                    </div>

                    <div
                        id="custom-specs"
                        class="space-y-3"
                    >

                        <?php foreach ($customSpecs as $key => $value): ?>

                            <div
                                data-spec-row
                                class="grid gap-2 rounded-xl border border-slate-200 bg-slate-50 p-3 sm:grid-cols-[1fr_2fr_auto]"
                            >

                                <input
                                    type="text"
                                    data-spec-key
                                    aria-label="Tên key thông số"
                                    value="<?= $e($key) ?>"
                                    maxlength="64"
                                    placeholder="refresh_rate"
                                    class="<?= $e($inputClass) ?> border-slate-300"
                                    required
                                >

                                <input
                                    type="text"
                                    data-spec-value
                                    data-custom-value
                                    name="specs[<?= $e($key) ?>]"
                                    aria-label="Giá trị thông số"
                                    value="<?= $e($value) ?>"
                                    maxlength="1000"
                                    placeholder="120Hz"
                                    class="<?= $e($inputClass) ?> border-slate-300"
                                >

                                <button
                                    type="button"
                                    data-remove-spec
                                    aria-label="Xóa thông số"
                                    class="flex items-center justify-center rounded-xl border border-red-200 px-3 py-2 text-red-600 hover:bg-red-50"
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
                                </button>

                            </div>

                        <?php endforeach; ?>

                    </div>

                    <p
                        id="spec-error"
                        role="alert"
                        class="text-sm text-red-600"
                        hidden
                    ></p>

                    <button
                        type="button"
                        id="add-spec"
                        class="inline-flex items-center gap-2 rounded-xl border border-dashed border-blue-300 px-4 py-3 text-sm font-semibold text-blue-600 hover:bg-blue-50 disabled:opacity-50"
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

                        Thêm thông số

                    </button>

                    <p
                        id="spec-counter"
                        class="text-xs text-slate-500"
                    >
                        Tối đa 30 trường thông số.
                    </p>

                </div>

            </div>

        </section>

        <!-- Draft information -->
        <aside class="rounded-xl border border-blue-100 bg-blue-50 p-5">

            <div class="flex items-start gap-3">

                <svg
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.8"
                    class="h-6 w-6 shrink-0 text-blue-600"
                    aria-hidden="true"
                >
                    <circle cx="12" cy="12" r="9"/>
                    <path d="M12 11v5M12 7h.01"/>
                </svg>

                <div class="text-sm leading-relaxed text-blue-800">

                    <p class="font-semibold">
                        Sản phẩm sẽ được lưu dưới dạng bản nháp.
                    </p>

                    <p class="mt-2">
                        Sau khi tạo thành công, bạn có thể
                        bổ sung biến thể, giá bán, màu sắc,
                        dung lượng và hình ảnh tại trang chỉnh sửa.
                        Tồn kho được quản lý riêng trong module kho.
                    </p>

                </div>

            </div>

        </aside>

        <!-- Submit actions -->
        <div class="flex flex-col-reverse gap-3 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:flex-row sm:justify-end">

            <a
                href="/admin/products"
                class="rounded-xl border border-slate-300 px-6 py-3 text-center text-sm font-semibold text-slate-700 hover:bg-slate-50"
            >
                Quay lại
            </a>

            <button
                type="submit"
                id="create-button"
                data-can-create="<?= $canCreate ? '1' : '0' ?>"
                class="inline-flex items-center justify-center gap-2 rounded-xl bg-blue-600 px-6 py-3 text-sm font-semibold text-white hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-50"
                <?= !$canCreate ? 'disabled' : '' ?>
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

                <span id="create-label">
                    Tạo sản phẩm
                </span>

            </button>

        </div>

    </form>

</div>

<!-- Template for additional specification -->
<template id="custom-spec-template">

    <div
        data-spec-row
        class="grid gap-2 rounded-xl border border-slate-200 bg-slate-50 p-3 sm:grid-cols-[1fr_2fr_auto]"
    >

        <input
            type="text"
            data-spec-key
            aria-label="Tên key thông số"
            maxlength="64"
            placeholder="refresh_rate"
            class="<?= $e($inputClass) ?> border-slate-300"
            required
        >

        <input
            type="text"
            data-spec-value
            data-custom-value
            aria-label="Giá trị thông số"
            maxlength="1000"
            placeholder="120Hz"
            class="<?= $e($inputClass) ?> border-slate-300"
        >

        <button
            type="button"
            data-remove-spec
            aria-label="Xóa thông số"
            class="flex items-center justify-center rounded-xl border border-red-200 px-3 py-2 text-red-600 hover:bg-red-50"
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
        </button>

    </div>

</template>

<script>
(() => {
    'use strict';

    /*
    |--------------------------------------------------------------------------
    | 01. DOM Elements
    |--------------------------------------------------------------------------
    */

    const form = document.getElementById(
        'product-create-form'
    );

    const name = document.getElementById('product-name');
    const slug = document.getElementById('product-slug');

    const description = document.getElementById(
        'product-description'
    );

    const autoSlug = document.getElementById('auto-slug');

    const generateButton = document.getElementById(
        'generate-slug'
    );

    const preview = document.getElementById('slug-preview');

    const nameCounter = document.getElementById(
        'name-counter'
    );

    const descriptionCounter = document.getElementById(
        'description-counter'
    );

    const customSpecs = document.getElementById(
        'custom-specs'
    );

    const specTemplate = document.getElementById(
        'custom-spec-template'
    );

    const addSpecButton = document.getElementById('add-spec');

    const specCounter = document.getElementById(
        'spec-counter'
    );

    const specError = document.getElementById('spec-error');

    const createButton = document.getElementById(
        'create-button'
    );

    const createLabel = document.getElementById(
        'create-label'
    );

    const ram = document.getElementById('spec-ram');

    const canCreate = createButton.dataset.canCreate === '1';

    const maxSpecs = 30;

    const fixedKeys = new Set([
        'ram',
        'screen',
        'chipset',
        'battery',
        'rear_camera',
        'front_camera',
        'os',
        'charging'
    ]);

    const encoder = new TextEncoder();

    let submitting = false;

    /*
    |--------------------------------------------------------------------------
    | 02. Slug Helpers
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
            .slice(0, 220)
            .replace(/-+$/g, '');
    };

    const updatePreview = () => {

        const effectiveSlug = slug.value.trim()
            || generateSlug(name.value);

        preview.textContent = '/products/'
            + encodeURIComponent(effectiveSlug);
    };

    const updateSlug = () => {

        if (autoSlug.checked) {
            slug.value = generateSlug(name.value);
        }

        updatePreview();
    };

    /*
    |--------------------------------------------------------------------------
    | 03. Counters
    |--------------------------------------------------------------------------
    */

    const updateNameCounter = () => {

        nameCounter.textContent =
            Array.from(name.value).length
            + ' / 200 ký tự';
    };

    const updateDescriptionCounter = () => {

        const bytes = encoder.encode(
            description.value
        ).length;

        descriptionCounter.textContent =
            bytes.toLocaleString('vi-VN')
            + ' / 65.535 byte';

        descriptionCounter.classList.toggle(
            'text-red-600',
            bytes > 65535
        );

        description.setCustomValidity(
            bytes > 65535
                ? 'Mô tả vượt quá 65.535 byte.'
                : ''
        );
    };

    const updateSpecCounter = () => {

        const count = fixedKeys.size
            + customSpecs.querySelectorAll(
                '[data-spec-row]'
            ).length;

        specCounter.textContent =
            count + ' / ' + maxSpecs + ' trường';

        addSpecButton.disabled = count >= maxSpecs;
    };

    /*
    |--------------------------------------------------------------------------
    | 04. Specification Validation
    |--------------------------------------------------------------------------
    */

    const showSpecError = (message) => {

        specError.textContent = message;

        specError.hidden = message === '';
    };

    const validateSpecs = () => {

        showSpecError('');

        const usedKeys = new Set(fixedKeys);

        const rows = customSpecs.querySelectorAll(
            '[data-spec-row]'
        );

        if (rows.length + fixedKeys.size > maxSpecs) {

            showSpecError(
                'Chỉ được nhập tối đa 30 trường thông số.'
            );

            return false;
        }

        for (const row of rows) {

            const keyInput = row.querySelector(
                '[data-spec-key]'
            );

            const valueInput = row.querySelector(
                '[data-custom-value]'
            );

            const key = keyInput.value.trim();

            if (!/^[a-z][a-z0-9_]{0,63}$/.test(key)) {

                showSpecError(
                    'Key không hợp lệ. Ví dụ: refresh_rate.'
                );

                keyInput.focus();

                return false;
            }

            if (usedKeys.has(key)) {

                showSpecError(
                    'Key thông số bị trùng: ' + key
                );

                keyInput.focus();

                return false;
            }

            usedKeys.add(key);

            keyInput.value = key;

            valueInput.name = 'specs[' + key + ']';
        }

        ram.value = ram.value
            .trim()
            .toUpperCase()
            .replace(/ /g, '');

        if (
            ram.value !== ''
            && !/^[1-9][0-9]{0,2}GB$/.test(ram.value)
        ) {

            showSpecError(
                'RAM không hợp lệ. Ví dụ: 8GB hoặc 12GB.'
            );

            ram.focus();

            return false;
        }

        const values = form.querySelectorAll(
            '[data-spec-value]'
        );

        for (const input of values) {

            input.value = input.value.trim();

            if (
                encoder.encode(input.value).length > 1000
                || /[\x00-\x1F\x7F]/.test(input.value)
            ) {

                showSpecError(
                    'Giá trị thông số không hợp lệ hoặc '
                    + 'vượt quá 1000 byte.'
                );

                input.focus();

                return false;
            }
        }

        return true;
    };

    /*
    |--------------------------------------------------------------------------
    | 05. Input Events
    |--------------------------------------------------------------------------
    */

    name.addEventListener('input', () => {

        name.setCustomValidity('');

        updateNameCounter();

        updateSlug();
    });

    slug.addEventListener('input', () => {

        autoSlug.checked = false;

        updatePreview();
    });

    autoSlug.addEventListener('change', updateSlug);

    generateButton.addEventListener('click', () => {

        slug.value = generateSlug(name.value);

        autoSlug.checked = true;

        updatePreview();
    });

    description.addEventListener(
        'input',
        updateDescriptionCounter
    );

    /*
    |--------------------------------------------------------------------------
    | 06. Add / Remove Specifications
    |--------------------------------------------------------------------------
    */

    addSpecButton.addEventListener('click', () => {

        const count = fixedKeys.size
            + customSpecs.querySelectorAll(
                '[data-spec-row]'
            ).length;

        if (count >= maxSpecs) {
            return;
        }

        const fragment = specTemplate.content.cloneNode(
            true
        );

        const keyInput = fragment.querySelector(
            '[data-spec-key]'
        );

        customSpecs.appendChild(fragment);

        keyInput.focus();

        showSpecError('');

        updateSpecCounter();
    });

    customSpecs.addEventListener('click', (event) => {

        const button = event.target.closest(
            '[data-remove-spec]'
        );

        if (!button) {
            return;
        }

        button.closest('[data-spec-row]').remove();

        showSpecError('');

        updateSpecCounter();
    });

    customSpecs.addEventListener('input', () => {

        showSpecError('');
    });

    /*
    |--------------------------------------------------------------------------
    | 07. Form Submit
    |--------------------------------------------------------------------------
    */

    form.addEventListener('submit', (event) => {

        if (submitting || !canCreate) {

            event.preventDefault();

            return;
        }

        name.value = name.value.trim();

        slug.value = slug.value
            .trim()
            .toLowerCase();

        if (name.value === '') {

            name.setCustomValidity(
                'Vui lòng nhập tên sản phẩm.'
            );
        }

        updateDescriptionCounter();

        if (!form.checkValidity()) {

            event.preventDefault();

            form.reportValidity();

            return;
        }

        if (!validateSpecs()) {

            event.preventDefault();

            return;
        }

        submitting = true;

        createButton.disabled = true;

        createLabel.textContent = 'Đang tạo sản phẩm...';
    });

    /*
    |--------------------------------------------------------------------------
    | 08. Browser State
    |--------------------------------------------------------------------------
    */

    window.addEventListener('pageshow', () => {

        submitting = false;

        createButton.disabled = !canCreate;

        createLabel.textContent = 'Tạo sản phẩm';

        name.setCustomValidity('');

        updateNameCounter();

        updateDescriptionCounter();

        updateSpecCounter();

        updatePreview();
    });

    updateNameCounter();

    updateDescriptionCounter();

    updateSpecCounter();

    updateSlug();

})();
</script>
