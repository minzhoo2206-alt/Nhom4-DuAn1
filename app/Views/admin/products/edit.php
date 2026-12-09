<?php

declare(strict_types=1);

use App\Core\View;
use App\Core\Csrf;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ProductImage;

/*
|--------------------------------------------------------------------------
| 01. View Data
|--------------------------------------------------------------------------
*/

/** @var array $product */
/** @var array $categories */
/** @var array $brands */
/** @var array $variants */
/** @var array $images */
/** @var array $errors */
/** @var array $old */
/** @var string $formContext */
/** @var int|null $editingVariantId */

$categories = $categories ?? [];
$brands = $brands ?? [];
$variants = $variants ?? [];
$images = $images ?? [];
$errors = $errors ?? [];
$old = $old ?? [];

$formContext = $formContext ?? 'product';
$editingVariantId = $editingVariantId ?? null;

$productId = (int) $product['id'];

$baseUrl = '/admin/products/' . $productId;

$isActive = (int) $product['active']
    === Product::STATUS_ACTIVE;

$productOld = $formContext === 'product'
    ? $old
    : [];

$productErrors = $formContext === 'product'
    ? $errors
    : [];

$variantCreateOld = $formContext === 'variant_create'
    ? $old
    : [];

$variantCreateErrors = $formContext === 'variant_create'
    ? $errors
    : [];

$productData = array_replace(
    $product,
    $productOld
);

$specs = $productData['specs'] ?? [];

$activeVariants = 0;
$totalStock = 0;
$activeStock = 0;

foreach ($variants as $variant) {
    $stock = (int) $variant['stock'];

    $totalStock += $stock;

    if (
        (int) $variant['active']
        === ProductVariant::STATUS_ACTIVE
    ) {
        $activeVariants++;
        $activeStock += $stock;
    }
}

$canActivate = $activeVariants > 0;

$canUpdate = $categories !== []
    && $brands !== [];

/*
|--------------------------------------------------------------------------
| 02. View Helpers
|--------------------------------------------------------------------------
*/

$e = static fn (mixed $value): string =>
    View::escape($value);

$money = static fn (int $value): string =>
    number_format($value, 0, ',', '.') . ' ₫';

$inputClass = 'w-full rounded-xl border border-slate-300
    bg-white px-4 py-3 text-sm text-slate-900 outline-none
    focus:border-blue-500 focus:ring-2 focus:ring-blue-100';

$primaryButton = 'inline-flex items-center justify-center
    gap-2 rounded-xl bg-blue-600 px-5 py-3 text-sm
    font-semibold text-white hover:bg-blue-700
    disabled:cursor-not-allowed disabled:opacity-50';

$secondaryButton = 'inline-flex items-center justify-center
    gap-2 rounded-xl border border-slate-300 bg-white
    px-4 py-2.5 text-sm font-semibold text-slate-700
    hover:bg-slate-50 disabled:opacity-50';

$dangerButton = 'inline-flex items-center justify-center
    gap-2 rounded-xl border border-red-200 bg-red-50
    px-4 py-2.5 text-sm font-semibold text-red-700
    hover:bg-red-100 disabled:opacity-50';

$successButton = 'inline-flex items-center justify-center
    gap-2 rounded-xl bg-emerald-600 px-5 py-3
    text-sm font-semibold text-white hover:bg-emerald-700
    disabled:cursor-not-allowed disabled:opacity-50';

$panelClass = 'rounded-2xl border border-slate-200
    bg-white shadow-sm';

$renderErrors = static function (
    array $formErrors,
    string $field
) use ($e): void {
    foreach ($formErrors[$field] ?? [] as $message) {
        echo '<p class="mt-2 text-sm text-red-600">'
            . $e($message)
            . '</p>';
    }
};

$renderErrorSummary = static function (
    array $formErrors
) use ($e): void {
    if ($formErrors === []) {
        return;
    }

    echo '<div role="alert" class="mb-5 rounded-xl
        border border-red-200 bg-red-50 p-4
        text-sm text-red-700">';

    echo '<p class="font-semibold">
        Vui lòng kiểm tra thông tin đã nhập.
        </p>';

    echo '<ul class="mt-2 list-disc space-y-1 pl-5">';

    foreach ($formErrors as $messages) {
        foreach ($messages as $message) {
            echo '<li>' . $e($message) . '</li>';
        }
    }

    echo '</ul></div>';
};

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

/*
|--------------------------------------------------------------------------
| 03. SVG Icons
|--------------------------------------------------------------------------
*/

$icon = static function (string $name): void {
    $paths = [
        'back' => '<path d="M19 12H5m7-7-7 7 7 7"/>',

        'plus' => '<path d="M12 5v14M5 12h14"/>',

        'save' => '<path d="M3 3h14l4 4v14H3V3ZM7 3v7h10V3M7 21v-7h10v7"/>',

        'trash' => '<path d="M3 6h18M9 6V3h6v3M5 6l1 15h12l1-15M10 10v7M14 10v7"/>',

        'phone' => '<rect x="6" y="2" width="12" height="20" rx="2"/><path d="M10 18h4"/>',

        'upload' => '<path d="M12 16V3m-5 5 5-5 5 5M4 16v5h16v-5"/>',

        'check' => '<circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/>',

        'pause' => '<circle cx="12" cy="12" r="9"/><path d="M10 8v8M14 8v8"/>',

        'external' => '<path d="M13 5h6v6m0-6-9 9M19 13v6H5V5h6"/>',

        'package' => '<path d="m3 7 9-5 9 5v10l-9 5-9-5V7Zm0 0 9 5 9-5M12 12v10"/>',

        'image' => '<rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8" cy="8" r="2"/><path d="m3 17 5-5 4 4 4-6 5 7"/>',
    ];

    if (!isset($paths[$name])) {
        return;
    }

    echo '<svg viewBox="0 0 24 24" fill="none"
        stroke="currentColor" stroke-width="1.8"
        stroke-linecap="round" stroke-linejoin="round"
        class="h-5 w-5 shrink-0" aria-hidden="true">'
        . $paths[$name]
        . '</svg>';
};

/*
|--------------------------------------------------------------------------
| 04. Variant Form Renderer
|--------------------------------------------------------------------------
*/

$renderVariantFields = static function (
    array $data,
    array $formErrors,
    string $prefix
) use (
    $e,
    $inputClass,
    $renderErrors
): void {
    $fields = [
        'sku' => [
            'label' => 'SKU',
            'maxlength' => 80,
            'placeholder' => 'PHONE-BLACK-128',
            'pattern' => '[A-Z0-9]+(?:[-_][A-Z0-9]+)*',
        ],
        'color' => [
            'label' => 'Màu sắc',
            'maxlength' => 80,
            'placeholder' => 'Đen',
            'pattern' => null,
        ],
        'storage' => [
            'label' => 'Dung lượng',
            'maxlength' => 40,
            'placeholder' => '128GB',
            'pattern' => '[1-9][0-9]{0,5}(?:GB|TB)',
        ],
        'price' => [
            'label' => 'Giá bán (VNĐ)',
            'maxlength' => 14,
            'placeholder' => '5000000',
            'pattern' => '(?:0|[1-9][0-9]{0,13})',
        ],
    ];

    ?>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">

        <?php foreach ($fields as $field => $config): ?>

            <?php $fieldId = $prefix . '-' . $field; ?>

            <div>

                <label
                    for="<?= $e($fieldId) ?>"
                    class="mb-2 block text-sm font-semibold text-slate-700"
                >
                    <?= $e($config['label']) ?>
                    <span class="text-red-500">*</span>
                </label>

                <input
                    type="text"
                    id="<?= $e($fieldId) ?>"
                    name="<?= $e($field) ?>"
                    value="<?= $e($data[$field] ?? '') ?>"
                    maxlength="<?= $e($config['maxlength']) ?>"
                    placeholder="<?= $e($config['placeholder']) ?>"
                    <?= $field === 'price'
                        ? 'inputmode="numeric"'
                        : '' ?>
                    <?php if ($config['pattern'] !== null): ?>
                        pattern="<?= $e($config['pattern']) ?>"
                    <?php endif; ?>
                    class="<?= $e($inputClass) ?>
                        <?= isset($formErrors[$field])
                            ? 'border-red-400'
                            : '' ?>"
                    required
                >

                <?php $renderErrors($formErrors, $field); ?>

            </div>

        <?php endforeach; ?>

    </div>

    <?php
};

/*
|--------------------------------------------------------------------------
| 05. Specifications
|--------------------------------------------------------------------------
*/

$defaultSpecs = [
    'ram' => 'RAM',
    'screen' => 'Màn hình',
    'chipset' => 'Chip xử lý',
    'battery' => 'Dung lượng pin',
    'rear_camera' => 'Camera sau',
    'front_camera' => 'Camera trước',
    'os' => 'Hệ điều hành',
    'charging' => 'Công suất sạc',
];

$customSpecs = array_diff_key(
    $specs,
    $defaultSpecs
);

?>

<div class="mx-auto max-w-7xl space-y-6">

    <!-- Page header -->
    <header class="flex flex-wrap items-start gap-4">

        <a
            href="/admin/products"
            aria-label="Quay lại danh sách"
            class="flex h-11 w-11 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-600 hover:text-blue-600"
        >
            <?php $icon('back'); ?>
        </a>

        <div class="min-w-0 flex-1">

            <h1
                id="product-edit-title"
                class="text-2xl font-bold text-slate-900 sm:text-3xl"
            >
                Chỉnh sửa sản phẩm
            </h1>

            <p class="mt-2 break-words text-sm text-slate-500">
                #<?= $e($productId) ?>
                · <?= $e($product['name']) ?>
            </p>

            <p class="mt-1 text-xs text-slate-400">
                Ngày tạo:
                <?= $e($product['created_at'] ?? '') ?>
            </p>

        </div>

        <span class="rounded-full px-4 py-2 text-xs font-semibold
            <?= $isActive
                ? 'bg-emerald-50 text-emerald-700'
                : 'bg-amber-50 text-amber-700' ?>"
        >
            <?= $isActive
                ? 'Đang kinh doanh'
                : 'Chưa hoạt động' ?>
        </span>

        <?php if ($isActive && $canActivate): ?>

            <a
                href="/products/<?= $e(rawurlencode($product['slug'])) ?>"
                target="_blank"
                rel="noopener noreferrer"
                class="<?= $e($secondaryButton) ?>"
            >
                <?php $icon('external'); ?>
                Xem sản phẩm
            </a>

        <?php endif; ?>

    </header>

    <!-- Quick statistics -->
    <section class="grid grid-cols-2 gap-4 xl:grid-cols-4">

        <?php

        $statistics = [
            [
                'label' => 'Biến thể',
                'value' => count($variants),
                'detail' => $activeVariants . ' đang hoạt động',
            ],
            [
                'label' => 'Hình ảnh',
                'value' => count($images),
                'detail' => 'Ảnh sản phẩm',
            ],
            [
                'label' => 'Tổng tồn kho',
                'value' => $totalStock,
                'detail' => 'Tất cả biến thể',
            ],
            [
                'label' => 'Tồn kho hoạt động',
                'value' => $activeStock,
                'detail' => 'Biến thể active = 1',
            ],
        ];

        ?>

        <?php foreach ($statistics as $stat): ?>

            <article class="<?= $e($panelClass) ?> p-5">

                <p class="text-sm text-slate-500">
                    <?= $e($stat['label']) ?>
                </p>

                <p class="mt-2 text-2xl font-bold text-slate-900">
                    <?= $e(number_format(
                        $stat['value'],
                        0,
                        ',',
                        '.'
                    )) ?>
                </p>

                <p class="mt-1 text-xs text-slate-400">
                    <?= $e($stat['detail']) ?>
                </p>

            </article>

        <?php endforeach; ?>

    </section>

    <!-- Section navigation -->
    <nav
        aria-label="Các nhóm chỉnh sửa"
        class="flex flex-wrap gap-2 rounded-xl border border-slate-200 bg-white p-3"
    >

        <?php

        $sections = [
            'product-information' => 'Thông tin',
            'product-variants' => 'Biến thể',
            'product-images' => 'Hình ảnh',
            'product-status' => 'Trạng thái',
        ];

        ?>

        <?php foreach ($sections as $anchor => $label): ?>

            <a
                href="#<?= $e($anchor) ?>"
                class="rounded-lg px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-blue-50 hover:text-blue-600"
            >
                <?= $e($label) ?>
            </a>

        <?php endforeach; ?>

    </nav>

    <!-- ========================================================= -->
    <!-- 01. PRODUCT INFORMATION                                   -->
    <!-- ========================================================= -->

    <section
        id="product-information"
        class="<?= $e($panelClass) ?> scroll-mt-24"
    >

        <div class="border-b border-slate-200 p-5">

            <h2 class="text-lg font-bold text-slate-900">
                01. Thông tin sản phẩm
            </h2>

            <p class="mt-1 text-sm text-slate-500">
                Cập nhật thông tin cơ bản và thông số kỹ thuật.
            </p>

        </div>

        <form
            id="product-update-form"
            method="POST"
            action="<?= $e($baseUrl . '/update') ?>"
            data-managed-form
            class="space-y-6 p-5 sm:p-6"
        >

            <?= Csrf::field() ?>

            <?php $renderErrorSummary($productErrors); ?>

            <?php if (!$canUpdate): ?>

                <p class="rounded-xl bg-amber-50 p-4 text-sm text-amber-800">
                    Chưa đủ danh mục hoặc thương hiệu.
                    Vui lòng bổ sung dữ liệu trước khi cập nhật.
                </p>

            <?php endif; ?>

            <!-- Product name -->
            <div>

                <label
                    for="product-name"
                    class="mb-2 block text-sm font-semibold text-slate-700"
                >
                    Tên sản phẩm
                    <span class="text-red-500">*</span>
                </label>

                <input
                    type="text"
                    id="product-name"
                    name="name"
                    value="<?= $e($productData['name'] ?? '') ?>"
                    maxlength="200"
                    class="<?= $e($inputClass) ?>"
                    required
                >

                <?php $renderErrors($productErrors, 'name'); ?>

            </div>

            <!-- Category and brand -->
            <div class="grid gap-5 sm:grid-cols-2">

                <div>

                    <label
                        for="product-category"
                        class="mb-2 block text-sm font-semibold text-slate-700"
                    >
                        Danh mục
                    </label>

                    <select
                        id="product-category"
                        name="category_id"
                        class="<?= $e($inputClass) ?>"
                        required
                    >

                        <option value="">
                            -- Chọn danh mục --
                        </option>

                        <?php foreach ($categories as $category): ?>

                            <option
                                value="<?= $e($category['id']) ?>"
                                <?= (string) $category['id']
                                    === (string) ($productData['category_id'] ?? '')
                                    ? 'selected'
                                    : '' ?>
                            >
                                <?= $e($category['name']) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                    <?php $renderErrors(
                        $productErrors,
                        'category_id'
                    ); ?>

                </div>

                <div>

                    <label
                        for="product-brand"
                        class="mb-2 block text-sm font-semibold text-slate-700"
                    >
                        Thương hiệu
                    </label>

                    <select
                        id="product-brand"
                        name="brand_id"
                        class="<?= $e($inputClass) ?>"
                        required
                    >

                        <option value="">
                            -- Chọn thương hiệu --
                        </option>

                        <?php foreach ($brands as $brand): ?>

                            <option
                                value="<?= $e($brand['id']) ?>"
                                <?= (string) $brand['id']
                                    === (string) ($productData['brand_id'] ?? '')
                                    ? 'selected'
                                    : '' ?>
                            >
                                <?= $e($brand['name']) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                    <?php $renderErrors(
                        $productErrors,
                        'brand_id'
                    ); ?>

                </div>

            </div>

            <!-- Slug -->
            <div>

                <label
                    for="product-slug"
                    class="mb-2 block text-sm font-semibold text-slate-700"
                >
                    Slug
                </label>

                <input
                    type="text"
                    id="product-slug"
                    name="slug"
                    value="<?= $e($productData['slug'] ?? '') ?>"
                    data-original-slug="<?= $e($product['slug']) ?>"
                    maxlength="220"
                    pattern="[a-z0-9]+(?:-[a-z0-9]+)*"
                    autocomplete="off"
                    spellcheck="false"
                    class="<?= $e($inputClass) ?>"
                >

                <div class="mt-3 flex flex-wrap gap-3">

                    <button
                        type="button"
                        id="generate-slug"
                        class="text-sm font-semibold text-blue-600 hover:underline"
                    >
                        Tạo slug từ tên
                    </button>

                    <button
                        type="button"
                        id="restore-slug"
                        class="text-sm font-semibold text-slate-600 hover:underline"
                    >
                        Khôi phục slug hiện tại
                    </button>

                </div>

                <p class="mt-2 text-xs text-slate-500">
                    Để trống sẽ giữ nguyên slug hiện tại.
                </p>

                <?php $renderErrors($productErrors, 'slug'); ?>

                <div class="mt-4 rounded-xl bg-blue-50 p-4">

                    <p class="text-xs font-semibold text-blue-800">
                        Đường dẫn dự kiến
                    </p>

                    <p
                        id="slug-preview"
                        class="mt-2 break-all font-mono text-sm text-blue-700"
                    >
                        /products/<?= $e(rawurlencode(
                            $productData['slug'] ?: $product['slug']
                        )) ?>
                    </p>

                    <p
                        id="slug-warning"
                        class="mt-2 text-xs text-amber-700"
                        hidden
                    >
                        Thay đổi slug có thể khiến đường dẫn cũ
                        không còn truy cập được.
                    </p>

                </div>

            </div>

            <!-- Description -->
            <div>

                <label
                    for="product-description"
                    class="mb-2 block text-sm font-semibold text-slate-700"
                >
                    Mô tả sản phẩm
                </label>

                <textarea
                    id="product-description"
                    name="description"
                    rows="7"
                    maxlength="65535"
                    class="<?= $e($inputClass) ?> resize-y"
                ><?= $e($productData['description'] ?? '') ?></textarea>

                <p
                    id="description-counter"
                    class="mt-2 text-right text-xs text-slate-500"
                >
                    Tối đa 65.535 byte
                </p>

                <?php $renderErrors(
                    $productErrors,
                    'description'
                ); ?>

            </div>

            <!-- Specifications -->
            <div class="space-y-5 border-t border-slate-200 pt-6">

                <h3 class="font-bold text-slate-900">
                    Thông số kỹ thuật
                </h3>

                <?php $renderErrors($productErrors, 'specs'); ?>

                <div class="grid gap-4 sm:grid-cols-2">

                    <?php foreach ($defaultSpecs as $key => $label): ?>

                        <div>

                            <label
                                for="spec-<?= $e($key) ?>"
                                class="mb-2 block text-sm font-semibold text-slate-700"
                            >
                                <?= $e($label) ?>
                            </label>

                            <input
                                type="text"
                                id="spec-<?= $e($key) ?>"
                                name="specs[<?= $e($key) ?>]"
                                value="<?= $e($specs[$key] ?? '') ?>"
                                maxlength="<?= $key === 'ram'
                                    ? '16'
                                    : '1000' ?>"
                                data-spec-value
                                class="<?= $e($inputClass) ?>"
                            >

                        </div>

                    <?php endforeach; ?>

                </div>

                <h4 class="text-sm font-semibold text-slate-800">
                    Thông số bổ sung
                </h4>

                <div id="custom-specs" class="space-y-3">

                    <?php foreach ($customSpecs as $key => $value): ?>

                        <div
                            data-spec-row
                            class="grid gap-3 rounded-xl border border-slate-200 bg-slate-50 p-3 sm:grid-cols-[1fr_2fr_auto]"
                        >

                            <input
                                type="text"
                                data-spec-key
                                value="<?= $e($key) ?>"
                                maxlength="64"
                                aria-label="Key thông số"
                                class="<?= $e($inputClass) ?>"
                                required
                            >

                            <input
                                type="text"
                                name="specs[<?= $e($key) ?>]"
                                data-spec-value
                                data-custom-value
                                value="<?= $e($value) ?>"
                                maxlength="1000"
                                aria-label="Giá trị thông số"
                                class="<?= $e($inputClass) ?>"
                            >

                            <button
                                type="button"
                                data-remove-spec
                                aria-label="Xóa thông số"
                                class="<?= $e($dangerButton) ?>"
                            >
                                <?php $icon('trash'); ?>
                            </button>

                        </div>

                    <?php endforeach; ?>

                </div>

                <button
                    type="button"
                    id="add-spec"
                    class="<?= $e($secondaryButton) ?>"
                >
                    <?php $icon('plus'); ?>
                    Thêm thông số
                </button>

                <p
                    id="spec-counter"
                    class="text-xs text-slate-500"
                ></p>

                <p
                    id="spec-error"
                    role="alert"
                    class="text-sm text-red-600"
                    hidden
                ></p>

            </div>

            <!-- Save product -->
            <div class="flex justify-end border-t border-slate-200 pt-5">

                <button
                    type="submit"
                    class="<?= $e($primaryButton) ?>"
                    <?= !$canUpdate ? 'disabled' : '' ?>
                >
                    <?php $icon('save'); ?>
                    Lưu thông tin sản phẩm
                </button>

            </div>

        </form>

    </section>

    <!-- ========================================================= -->
    <!-- 02. PRODUCT VARIANTS                                      -->
    <!-- ========================================================= -->

    <section
        id="product-variants"
        class="<?= $e($panelClass) ?> scroll-mt-24"
    >

        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 p-5">

            <div>

                <h2 class="text-lg font-bold text-slate-900">
                    02. Quản lý biến thể
                </h2>

                <p class="mt-1 text-sm text-slate-500">
                    SKU, màu sắc, dung lượng và giá bán.
                </p>

            </div>

            <a
                href="/admin/inventory"
                class="<?= $e($secondaryButton) ?>"
            >
                <?php $icon('package'); ?>
                Quản lý kho
            </a>

        </div>

        <div class="space-y-5 p-5 sm:p-6">

            <!-- Create variant -->
            <div
                id="variant-create"
                class="rounded-xl border border-blue-200 bg-blue-50 p-5"
            >

                <h3 class="mb-4 font-bold text-blue-900">
                    Thêm biến thể mới
                </h3>

                <form
                    method="POST"
                    action="<?= $e($baseUrl . '/variants/store') ?>"
                    data-managed-form
                    data-variant-form
                    class="space-y-4"
                >

                    <?= Csrf::field() ?>

                    <?php $renderErrorSummary(
                        $variantCreateErrors
                    ); ?>

                    <?php $renderVariantFields(
                        $variantCreateOld,
                        $variantCreateErrors,
                        'new-variant'
                    ); ?>

                    <p class="text-xs text-blue-700">
                        Biến thể mới có tồn kho bằng 0
                        và chưa được kích hoạt.
                    </p>

                    <button
                        type="submit"
                        class="<?= $e($primaryButton) ?>"
                    >
                        <?php $icon('plus'); ?>
                        Thêm biến thể
                    </button>

                </form>

            </div>

            <!-- Empty variants -->
            <?php if ($variants === []): ?>

                <div class="rounded-xl border border-dashed border-slate-300 p-10 text-center">

                    <p class="font-semibold text-slate-700">
                        Chưa có biến thể
                    </p>

                    <p class="mt-2 text-sm text-slate-500">
                        Hãy tạo biến thể đầu tiên ở form phía trên.
                    </p>

                </div>

            <?php endif; ?>

            <!-- Existing variants -->
            <?php foreach ($variants as $variant): ?>

                <?php

                $variantId = (int) $variant['id'];

                $variantUrl = $baseUrl
                    . '/variants/'
                    . $variantId;

                $variantActive = (int) $variant['active']
                    === ProductVariant::STATUS_ACTIVE;

                $hasVariantErrors =
                    $formContext === 'variant_update'
                    && (int) $editingVariantId === $variantId;

                $variantErrors = $hasVariantErrors
                    ? $errors
                    : [];

                $variantData = $hasVariantErrors
                    ? array_replace($variant, $old)
                    : $variant;

                ?>

                <article
                    id="variant-<?= $e($variantId) ?>"
                    class="scroll-mt-24 overflow-hidden rounded-xl border
                    <?= $hasVariantErrors
                        ? 'border-red-300'
                        : 'border-slate-200' ?>"
                >

                    <div class="flex flex-wrap items-center justify-between gap-3 bg-slate-50 p-4">

                        <div>

                            <h3 class="break-all font-bold text-slate-900">
                                <?= $e($variant['sku']) ?>
                            </h3>

                            <p class="mt-1 text-xs text-slate-500">
                                #<?= $e($variantId) ?>
                                · <?= $e($variant['color']) ?>
                                · <?= $e($variant['storage']) ?>
                            </p>

                        </div>

                        <span class="rounded-full px-3 py-1.5 text-xs font-semibold
                            <?= $variantActive
                                ? 'bg-emerald-100 text-emerald-700'
                                : 'bg-slate-200 text-slate-600' ?>"
                        >
                            <?= $variantActive
                                ? 'Đang hoạt động'
                                : 'Chưa hoạt động' ?>
                        </span>

                    </div>

                    <div class="space-y-5 p-4 sm:p-5">

                        <!-- Variant summary -->
                        <div class="grid grid-cols-2 gap-3">

                            <div class="rounded-xl bg-slate-50 p-4">

                                <p class="text-xs text-slate-500">
                                    Giá hiện tại
                                </p>

                                <p class="mt-1 font-bold text-blue-600">
                                    <?= $e($money(
                                        (int) $variant['price']
                                    )) ?>
                                </p>

                            </div>

                            <div class="rounded-xl bg-slate-50 p-4">

                                <p class="text-xs text-slate-500">
                                    Tồn kho hiện tại
                                </p>

                                <p class="mt-1 font-bold text-slate-900">
                                    <?= $e($variant['stock']) ?>
                                </p>

                            </div>

                        </div>

                        <!-- Update variant form -->
                        <form
                            method="POST"
                            action="<?= $e($variantUrl . '/update') ?>"
                            data-managed-form
                            data-variant-form
                            class="space-y-4"
                        >

                            <?= Csrf::field() ?>

                            <?php $renderErrorSummary(
                                $variantErrors
                            ); ?>

                            <?php $renderVariantFields(
                                $variantData,
                                $variantErrors,
                                'variant-' . $variantId
                            ); ?>

                            <button
                                type="submit"
                                class="<?= $e($primaryButton) ?>"
                            >
                                <?php $icon('save'); ?>
                                Lưu biến thể
                            </button>

                        </form>

                        <!-- Separate variant status form -->
                        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 pt-4">

                            <p class="text-xs text-slate-500">
                                Tồn kho được cập nhật tại module kho.
                            </p>

                            <form
                                method="POST"
                                action="<?= $e(
                                    $variantUrl
                                    . ($variantActive
                                        ? '/deactivate'
                                        : '/activate')
                                ) ?>"
                                data-managed-form
                                data-confirm="<?= $e(
                                    $variantActive
                                        ? 'Ngừng kinh doanh biến thể này?'
                                        : 'Kích hoạt biến thể này?'
                                ) ?>"
                            >

                                <?= Csrf::field() ?>

                                <button
                                    type="submit"
                                    class="<?= $e(
                                        $variantActive
                                            ? $dangerButton
                                            : $successButton
                                    ) ?>"
                                >
                                    <?php $icon(
                                        $variantActive
                                            ? 'pause'
                                            : 'check'
                                    ); ?>

                                    <?= $variantActive
                                        ? 'Ngừng hoạt động'
                                        : 'Kích hoạt biến thể' ?>

                                </button>

                            </form>

                        </div>

                    </div>

                </article>

            <?php endforeach; ?>

        </div>

    </section>

    <!-- ========================================================= -->
    <!-- 03. PRODUCT IMAGES                                        -->
    <!-- ========================================================= -->

    <section
        id="product-images"
        class="<?= $e($panelClass) ?> scroll-mt-24"
    >

        <div class="border-b border-slate-200 p-5">

            <h2 class="text-lg font-bold text-slate-900">
                03. Quản lý hình ảnh
            </h2>

            <p class="mt-1 text-sm text-slate-500">
                Thêm hoặc xóa hình ảnh của sản phẩm.
            </p>

        </div>

        <div class="space-y-6 p-5 sm:p-6">

            <?php if ($images === []): ?>

                <div class="rounded-xl border border-dashed border-slate-300 p-10 text-center">

                    <div class="mb-3 flex justify-center text-slate-400">
                        <?php $icon('image'); ?>
                    </div>

                    <p class="font-semibold text-slate-700">
                        Chưa có hình ảnh
                    </p>

                </div>

            <?php else: ?>

                <?php

                $primaryImageId = min(
                    array_map(
                        static fn (array $image): int =>
                            (int) $image['id'],
                        $images
                    )
                );

                ?>

                <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">

                    <?php foreach ($images as $image): ?>

                        <?php

                        $imageId = (int) $image['id'];

                        $src = $imageUrl(
                            $image['path'] ?? null
                        );

                        ?>

                        <article class="overflow-hidden rounded-xl border border-slate-200">

                            <div class="relative flex aspect-square items-center justify-center bg-slate-50 text-slate-400">

                                <?php $icon('phone'); ?>

                                <?php if ($src !== null): ?>

                                    <img
                                        src="<?= $e($src) ?>"
                                        alt="<?= $e($product['name']) ?>"
                                        loading="lazy"
                                        data-product-image
                                        class="absolute inset-0 h-full w-full bg-white object-contain p-2"
                                    >

                                <?php endif; ?>

                                <?php if ($imageId === $primaryImageId): ?>

                                    <span class="absolute left-2 top-2 rounded-lg bg-blue-600 px-2 py-1 text-xs font-semibold text-white">
                                        Ảnh đại diện
                                    </span>

                                <?php endif; ?>

                            </div>

                            <div class="space-y-3 border-t border-slate-200 p-3">

                                <p class="text-xs text-slate-500">
                                    Ảnh #<?= $e($imageId) ?>
                                </p>

                                <?php if ($src === null): ?>

                                    <p class="text-xs text-amber-700">
                                        Không tìm thấy file ảnh hợp lệ.
                                    </p>

                                <?php endif; ?>

                                <form
                                    method="POST"
                                    action="<?= $e(
                                        $baseUrl
                                        . '/images/'
                                        . $imageId
                                        . '/delete'
                                    ) ?>"
                                    data-managed-form
                                    data-confirm="Xóa hình ảnh này? Thao tác không thể hoàn tác."
                                >

                                    <?= Csrf::field() ?>

                                    <button
                                        type="submit"
                                        class="<?= $e($dangerButton) ?> w-full"
                                    >
                                        <?php $icon('trash'); ?>
                                        Xóa ảnh
                                    </button>

                                </form>

                            </div>

                        </article>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>

            <!-- Upload form -->
            <form
                id="image-upload-form"
                method="POST"
                action="<?= $e($baseUrl . '/images/store') ?>"
                enctype="multipart/form-data"
                data-managed-form
                class="space-y-4 rounded-xl border border-dashed border-blue-300 bg-blue-50 p-5"
            >

                <?= Csrf::field() ?>

                <label
                    for="product-image-input"
                    class="flex items-center gap-2 font-bold text-blue-900"
                >
                    <?php $icon('upload'); ?>
                    Upload hình ảnh
                </label>

                <input
                    type="file"
                    id="product-image-input"
                    name="images[]"
                    accept="image/jpeg,image/png,image/webp"
                    multiple
                    required
                    class="block w-full rounded-xl border border-blue-200 bg-white p-3 text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-blue-100 file:px-4 file:py-2 file:font-semibold file:text-blue-700"
                >

                <p class="text-xs leading-relaxed text-blue-800">
                    JPG, PNG hoặc WebP.
                    Tối đa 10 ảnh mỗi lần upload.
                    Giới hạn giao diện: 5 MB mỗi ảnh.
                </p>

                <div
                    id="image-preview"
                    class="grid grid-cols-2 gap-3 sm:grid-cols-4"
                ></div>

                <p
                    id="image-error"
                    role="alert"
                    class="text-sm text-red-600"
                    hidden
                ></p>

                <button
                    type="submit"
                    class="<?= $e($primaryButton) ?>"
                >
                    <?php $icon('upload'); ?>
                    Upload hình ảnh
                </button>

            </form>

        </div>

    </section>

    <!-- ========================================================= -->
    <!-- 04. PRODUCT STATUS                                        -->
    <!-- ========================================================= -->

    <section
        id="product-status"
        class="<?= $e($panelClass) ?> scroll-mt-24"
    >

        <div class="border-b border-slate-200 p-5">

            <h2 class="text-lg font-bold text-slate-900">
                04. Trạng thái kinh doanh
            </h2>

        </div>

        <div class="space-y-5 p-5 sm:p-6">

            <div class="rounded-xl bg-slate-50 p-4">

                <p class="font-semibold text-slate-900">
                    <?= $isActive
                        ? 'Sản phẩm đang được kích hoạt.'
                        : 'Sản phẩm chưa được kích hoạt.' ?>
                </p>

                <p class="mt-2 text-sm text-slate-600">
                    Biến thể đang hoạt động:
                    <?= $e($activeVariants) ?>
                    / <?= $e(count($variants)) ?>
                </p>

            </div>

            <?php if (!$canActivate): ?>

                <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">

                    Sản phẩm cần ít nhất một biến thể
                    đang hoạt động để có thể kích hoạt
                    và xuất hiện trong danh mục bán hàng.

                </div>

            <?php endif; ?>

            <?php if ($activeStock === 0): ?>

                <p class="rounded-xl bg-amber-50 p-4 text-sm text-amber-800">
                    Chưa có tồn kho ở các biến thể đang hoạt động.
                    Hãy nhập kho trước khi mở bán.
                </p>

            <?php endif; ?>

            <?php if ($images === []): ?>

                <p class="rounded-xl bg-slate-100 p-4 text-sm text-slate-600">
                    Nên bổ sung hình ảnh trước khi mở bán.
                </p>

            <?php endif; ?>

            <form
                method="POST"
                action="<?= $e(
                    $baseUrl
                    . ($isActive
                        ? '/deactivate'
                        : '/activate')
                ) ?>"
                data-managed-form
                data-confirm="<?= $e(
                    $isActive
                        ? 'Ngừng kinh doanh sản phẩm này?'
                        : 'Kích hoạt sản phẩm này?'
                ) ?>"
            >

                <?= Csrf::field() ?>

                <button
                    type="submit"
                    class="<?= $e(
                        $isActive
                            ? $dangerButton
                            : $successButton
                    ) ?>"
                    <?= !$isActive && !$canActivate
                        ? 'disabled'
                        : '' ?>
                >

                    <?php $icon(
                        $isActive ? 'pause' : 'check'
                    ); ?>

                    <?= $isActive
                        ? 'Ngừng kinh doanh'
                        : 'Kích hoạt sản phẩm' ?>

                </button>

            </form>

            <p class="text-xs leading-relaxed text-slate-500">
                Ngừng kinh doanh không xóa sản phẩm,
                biến thể, tồn kho hoặc lịch sử đơn hàng.
            </p>

        </div>

    </section>

    <div class="flex justify-end">

        <a
            href="/admin/products"
            class="<?= $e($secondaryButton) ?>"
        >
            <?php $icon('back'); ?>
            Quay lại danh sách
        </a>

    </div>

</div>

<!-- Custom specification template -->
<template id="custom-spec-template">

    <div
        data-spec-row
        class="grid gap-3 rounded-xl border border-slate-200 bg-slate-50 p-3 sm:grid-cols-[1fr_2fr_auto]"
    >

        <input
            type="text"
            data-spec-key
            maxlength="64"
            placeholder="refresh_rate"
            aria-label="Key thông số"
            class="<?= $e($inputClass) ?>"
            required
        >

        <input
            type="text"
            data-spec-value
            data-custom-value
            maxlength="1000"
            placeholder="120Hz"
            aria-label="Giá trị thông số"
            class="<?= $e($inputClass) ?>"
        >

        <button
            type="button"
            data-remove-spec
            aria-label="Xóa thông số"
            class="<?= $e($dangerButton) ?>"
        >
            <?php $icon('trash'); ?>
        </button>

    </div>

</template>

<!-- Error context -->
<div
    id="product-edit-context"
    data-context="<?= $e($formContext) ?>"
    data-variant-id="<?= $e($editingVariantId ?? '') ?>"
    data-has-errors="<?= $errors !== [] ? '1' : '0' ?>"
    hidden
></div>

<script>
(() => {
    'use strict';

    /*
    |--------------------------------------------------------------------------
    | 01. DOM Helpers
    |--------------------------------------------------------------------------
    */

    const byId = (id) => document.getElementById(id);

    const encoder = new TextEncoder();

    const productForm = byId('product-update-form');

    const name = byId('product-name');
    const slug = byId('product-slug');
    const description = byId('product-description');

    const originalSlug = slug.dataset.originalSlug;

    const customSpecs = byId('custom-specs');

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

    /*
    |--------------------------------------------------------------------------
    | 02. Slug
    |--------------------------------------------------------------------------
    */

    const generateSlug = (value) => value
        .trim()
        .toLowerCase()
        .normalize('NFD')
        .replace(/\p{M}+/gu, '')
        .replace(/đ/g, 'd')
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-+|-+$/g, '')
        .slice(0, 220)
        .replace(/-+$/g, '');

    const updateSlugPreview = () => {
        const effectiveSlug = slug.value.trim()
            || originalSlug;

        byId('slug-preview').textContent =
            '/products/'
            + encodeURIComponent(effectiveSlug);

        byId('slug-warning').hidden =
            effectiveSlug === originalSlug;
    };

    slug.addEventListener('input', updateSlugPreview);

    byId('generate-slug').addEventListener('click', () => {
        slug.value = generateSlug(name.value);

        updateSlugPreview();
    });

    byId('restore-slug').addEventListener('click', () => {
        slug.value = originalSlug;

        updateSlugPreview();
    });

    /*
    |--------------------------------------------------------------------------
    | 03. Description
    |--------------------------------------------------------------------------
    */

    const updateDescription = () => {
        const normalized = description.value.replace(
            /\r\n|\r|\n/g,
            '\r\n'
        );

        const bytes = encoder.encode(normalized).length;

        byId('description-counter').textContent =
            bytes.toLocaleString('vi-VN')
            + ' / 65.535 byte';

        description.setCustomValidity(
            bytes > 65535
                ? 'Mô tả vượt quá 65.535 byte.'
                : ''
        );
    };

    description.addEventListener(
        'input',
        updateDescription
    );

    /*
    |--------------------------------------------------------------------------
    | 04. Dynamic Specifications
    |--------------------------------------------------------------------------
    */

    const specCount = () =>
        fixedKeys.size
        + customSpecs.querySelectorAll(
            '[data-spec-row]'
        ).length;

    const updateSpecCounter = () => {
        byId('spec-counter').textContent =
            specCount() + ' / 30 trường thông số';

        byId('add-spec').disabled = specCount() >= 30;
    };

    const showSpecError = (message) => {
        const element = byId('spec-error');

        element.textContent = message;
        element.hidden = message === '';
    };

    byId('add-spec').addEventListener('click', () => {
        if (specCount() >= 30) {
            return;
        }

        const fragment = byId(
            'custom-spec-template'
        ).content.cloneNode(true);

        const input = fragment.querySelector(
            '[data-spec-key]'
        );

        customSpecs.appendChild(fragment);

        input.focus();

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

    const validateSpecs = () => {
        showSpecError('');

        if (specCount() > 30) {
            showSpecError(
                'Tối đa 30 trường thông số.'
            );

            return false;
        }

        const usedKeys = new Set(fixedKeys);

        for (const row of customSpecs.querySelectorAll(
            '[data-spec-row]'
        )) {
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

        const ram = byId('spec-ram');

        ram.value = ram.value
            .trim()
            .toUpperCase()
            .replace(/ /g, '');

        if (
            ram.value !== ''
            && !/^[1-9][0-9]{0,2}GB$/.test(ram.value)
        ) {
            showSpecError(
                'RAM không hợp lệ. Ví dụ: 8GB, 12GB.'
            );

            ram.focus();

            return false;
        }

        for (const input of productForm.querySelectorAll(
            '[data-spec-value]'
        )) {
            input.value = input.value.trim();

            if (
                encoder.encode(input.value).length > 1000
                || /[\x00-\x1F\x7F]/.test(input.value)
            ) {
                showSpecError(
                    'Thông số không hợp lệ hoặc vượt quá 1000 byte.'
                );

                input.focus();

                return false;
            }
        }

        return true;
    };

    /*
    |--------------------------------------------------------------------------
    | 05. Variant Input Normalization
    |--------------------------------------------------------------------------
    */

    document.querySelectorAll(
        '[data-variant-form]'
    ).forEach((form) => {
        const sku = form.elements.namedItem('sku');

        const storage = form.elements.namedItem(
            'storage'
        );

        sku.addEventListener('input', () => {
            sku.value = sku.value.toUpperCase();
        });

        storage.addEventListener('input', () => {
            storage.value = storage.value
                .toUpperCase()
                .replace(/ /g, '');
        });
    });

    /*
    |--------------------------------------------------------------------------
    | 06. Image Preview And Validation
    |--------------------------------------------------------------------------
    */

    const imageInput = byId('product-image-input');

    const imagePreview = byId('image-preview');

    const maxFiles = 10;
    const maxFileSize = 5 * 1024 * 1024;

    const allowedTypes = new Set([
        'image/jpeg',
        'image/png',
        'image/webp'
    ]);

    let previewUrls = [];

    const clearImagePreview = () => {
        previewUrls.forEach((url) => {
            URL.revokeObjectURL(url);
        });

        previewUrls = [];

        imagePreview.replaceChildren();
    };

    const showImageError = (message) => {
        const element = byId('image-error');

        element.textContent = message;
        element.hidden = message === '';

        imageInput.setCustomValidity(message);
    };

    const validateImages = () => {
        showImageError('');

        const files = Array.from(imageInput.files);

        if (files.length === 0) {
            showImageError('Vui lòng chọn hình ảnh.');

            return false;
        }

        if (files.length > maxFiles) {
            showImageError(
                'Chỉ được chọn tối đa 10 ảnh mỗi lần.'
            );

            return false;
        }

        for (const file of files) {
            if (!allowedTypes.has(file.type)) {
                showImageError(
                    'Chỉ chấp nhận JPG, PNG và WebP.'
                );

                return false;
            }

            if (
                file.size === 0
                || file.size > maxFileSize
            ) {
                showImageError(
                    'Ảnh không hợp lệ hoặc vượt quá 5 MB: '
                    + file.name
                );

                return false;
            }
        }

        return true;
    };

    imageInput.addEventListener('change', () => {
        clearImagePreview();

        if (!validateImages()) {
            return;
        }

        for (const file of imageInput.files) {
            const url = URL.createObjectURL(file);

            previewUrls.push(url);

            const card = document.createElement('div');

            card.className =
                'overflow-hidden rounded-xl border '
                + 'border-blue-200 bg-white';

            const image = document.createElement('img');

            image.src = url;
            image.alt = file.name;

            image.className =
                'aspect-square w-full object-contain p-2';

            const caption = document.createElement('p');

            caption.className =
                'break-all border-t border-slate-100 '
                + 'p-2 text-xs text-slate-600';

            caption.textContent = file.name;

            card.append(image, caption);

            imagePreview.appendChild(card);
        }
    });

    /*
    |--------------------------------------------------------------------------
    | 07. Existing Image Fallback
    |--------------------------------------------------------------------------
    */

    document.querySelectorAll(
        '[data-product-image]'
    ).forEach((image) => {
        const fallback = () => {
            image.style.display = 'none';
        };

        image.addEventListener('error', fallback);

        if (
            image.complete
            && image.naturalWidth === 0
        ) {
            fallback();
        }
    });

    /*
    |--------------------------------------------------------------------------
    | 08. Product Form Validation
    |--------------------------------------------------------------------------
    */

    name.addEventListener('input', () => {
        name.setCustomValidity('');
    });

    productForm.addEventListener('submit', (event) => {
        name.value = name.value.trim();

        slug.value = slug.value.trim().toLowerCase();

        name.setCustomValidity(
            name.value === ''
                ? 'Vui lòng nhập tên sản phẩm.'
                : ''
        );

        updateDescription();

        if (!productForm.checkValidity()) {
            event.preventDefault();

            productForm.reportValidity();

            return;
        }

        if (!validateSpecs()) {
            event.preventDefault();
        }
    });

    byId('image-upload-form').addEventListener(
        'submit',
        (event) => {
            if (!validateImages()) {
                event.preventDefault();
            }
        }
    );

    /*
    |--------------------------------------------------------------------------
    | 09. Confirmation And Double Submit Protection
    |--------------------------------------------------------------------------
    */

    let submitting = false;

    const managedForms = document.querySelectorAll(
        '[data-managed-form]'
    );

    const submitButtons = document.querySelectorAll(
        '[data-managed-form] button[type="submit"]'
    );

    submitButtons.forEach((button) => {
        button.dataset.initialDisabled =
            button.disabled ? '1' : '0';

        button.dataset.initialHtml = button.innerHTML;
    });

    managedForms.forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (event.defaultPrevented) {
                return;
            }

            if (submitting) {
                event.preventDefault();

                return;
            }

            const message = form.dataset.confirm;

            if (message && !window.confirm(message)) {
                event.preventDefault();

                return;
            }

            submitting = true;

            submitButtons.forEach((button) => {
                button.disabled = true;
            });

            const submitter = event.submitter;

            if (submitter) {
                submitter.textContent = 'Đang xử lý...';
            }
        });
    });

    window.addEventListener('pageshow', () => {
        submitting = false;

        submitButtons.forEach((button) => {
            button.disabled =
                button.dataset.initialDisabled === '1';

            button.innerHTML =
                button.dataset.initialHtml;
        });

        name.setCustomValidity('');

        updateDescription();
        updateSlugPreview();
        updateSpecCounter();
    });

    /*
    |--------------------------------------------------------------------------
    | 10. Scroll To Invalid Form
    |--------------------------------------------------------------------------
    */

    const context = byId('product-edit-context');

    if (context.dataset.hasErrors === '1') {
        let target = 'product-information';

        if (context.dataset.context === 'variant_create') {
            target = 'variant-create';
        }

        if (context.dataset.context === 'variant_update') {
            target = 'variant-' + context.dataset.variantId;
        }

        byId(target)?.scrollIntoView({
            block: 'start'
        });
    }

    updateDescription();
    updateSlugPreview();
    updateSpecCounter();

})();
</script>
