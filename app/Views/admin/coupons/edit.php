<?php

use App\Core\View;
use App\Models\Coupon;

// 1. Prepare data

$e = static fn($value) => View::escape($value);

$old = isset($old) && is_array($old) ? $old : [];
/** @var array $coupon */
$coupon = $coupon ?? [];

$couponId = (int) ($coupon['id'] ?? 0);
$currentCode = (string) ($coupon['code'] ?? '');

$usedCount = (int) ($coupon['used_count'] ?? 0);
$limitCount = (int) ($coupon['limit_count'] ?? 0);

$remainingCount = max(0, $limitCount - $usedCount);

$isActive = (bool) ($coupon['is_active'] ?? false);
$isExpired = (bool) ($coupon['is_expired'] ?? false);

$canChangeCode = (bool) ($canChangeCode ?? false);
$canActivate = (bool) ($canActivate ?? false);
$canDeactivate = (bool) ($canDeactivate ?? false);

$csrfToken = $csrfToken ?? '';
$timezone = $timezone ?? 'Asia/Ho_Chi_Minh';

$baseUrl = $couponsUrl ?? '/admin/coupons';

$updateUrl = $formAction
    ?? $baseUrl . '/' . $couponId . '/update';

$historyUrl = $usagesUrl
    ?? $baseUrl . '/' . $couponId . '/usages';

$activateUrl = $activateAction
    ?? $baseUrl . '/' . $couponId . '/activate';

$deactivateUrl = $deactivateAction
    ?? $baseUrl . '/' . $couponId . '/deactivate';

// 2. Restore old input

$getValue = static function ($key) use ($old, $coupon) {
    $value = $old[$key] ?? $coupon[$key] ?? '';

    return is_scalar($value) ? (string) $value : '';
};

$codeValue = $canChangeCode
    ? $getValue('code')
    : $currentCode;

$discountValue = $getValue('discount');
$limitValue = $getValue('limit_count');

$expiryValue = $getValue('expires_at');

if (preg_match(
    '/\A\d{4}-\d{2}-\d{2}T\d{2}:\d{2}\z/',
    $expiryValue
)) {
    $expiryValue = str_replace(
        'T',
        ' ',
        $expiryValue
    ) . ':00';
}

// 3. Validation limits

$maxCodeLength = Coupon::MAX_CODE_LENGTH;
$maxDiscount = Coupon::MAX_DISCOUNT;
$maxLimitCount = Coupon::MAX_LIMIT_COUNT;

$minLimitCount = max(1, $usedCount);

// 4. Formatting

$number = static fn($value) =>
number_format((int) $value, 0, ',', '.');

$percent = $limitCount > 0
    ? min(100, (int) round($usedCount / $limitCount * 100))
    : 0;

$inputClass = 'mt-2 w-full rounded-xl border '
    . 'border-slate-300 bg-white px-4 py-3 '
    . 'text-sm text-slate-900 outline-none '
    . 'focus:border-blue-500 focus:ring-2 '
    . 'focus:ring-blue-100';

$cardClass = 'rounded-2xl border border-slate-200 '
    . 'bg-white p-5 shadow-sm';

?>

<section id="coupon-edit-page" class="min-w-0 space-y-6">

    <!-- Breadcrumb -->

    <nav class="flex flex-wrap items-center gap-2 text-sm text-slate-500">

        <a href="/admin" class="hover:text-blue-600">
            Quản trị
        </a>

        <span>/</span>

        <a href="<?= $e($baseUrl) ?>"
            class="hover:text-blue-600">
            Mã giảm giá
        </a>

        <span>/</span>

        <span class="font-medium text-slate-900">
            Chỉnh sửa
        </span>

    </nav>

    <!-- Header -->

    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">

        <div>

            <h1 class="text-2xl font-bold text-slate-900">
                Chỉnh sửa mã giảm giá
            </h1>

            <p class="mt-2 text-sm text-slate-500">
                Mã #<?= $e($couponId) ?> -
                <?= $e($currentCode) ?>
            </p>

        </div>

        <a href="<?= $e($baseUrl) ?>"
            class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm font-semibold text-slate-700 hover:bg-slate-50">

            <svg class="h-5 w-5"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="2"
                aria-hidden="true">
                <path d="M19 12H5m7-7-7 7 7 7"
                    stroke-linecap="round"
                    stroke-linejoin="round" />
            </svg>

            Quay lại danh sách

        </a>

    </div>

    <!-- Statistics -->

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">

        <div class="<?= $e($cardClass) ?>">

            <p class="text-sm text-slate-500">
                Giới hạn sử dụng
            </p>

            <p class="mt-2 text-2xl font-bold text-blue-600">
                <?= $e($number($limitCount)) ?>
            </p>

        </div>

        <div class="<?= $e($cardClass) ?>">

            <p class="text-sm text-slate-500">
                Đã sử dụng
            </p>

            <p class="mt-2 text-2xl font-bold text-violet-600">
                <?= $e($number($usedCount)) ?>
            </p>

        </div>

        <div class="<?= $e($cardClass) ?>">

            <p class="text-sm text-slate-500">
                Lượt còn lại
            </p>

            <p class="mt-2 text-2xl font-bold text-emerald-600">
                <?= $e($number($remainingCount)) ?>
            </p>

        </div>

    </div>

    <!-- Progress -->

    <div class="<?= $e($cardClass) ?>">

        <div class="flex items-center justify-between">

            <h2 class="text-sm font-semibold text-slate-700">
                Tiến độ sử dụng
            </h2>

            <span class="text-sm font-bold text-blue-600">
                <?= $e($percent) ?>%
            </span>

        </div>

        <progress
            value="<?= $e($percent) ?>"
            max="100"
            aria-label="Tiến độ sử dụng"
            class="mt-3 h-3 w-full accent-blue-600">
        </progress>

        <p class="mt-2 text-xs text-slate-500">
            Đơn hàng đã hủy vẫn được tính vào lượt sử dụng.
        </p>

    </div>

    <!-- Missing CSRF token -->

    <?php if ($csrfToken === ''): ?>

        <div role="alert"
            class="rounded-xl bg-red-50 p-4 text-sm text-red-700">

            Không tìm thấy CSRF Token.
            Vui lòng tải lại trang.

        </div>

    <?php endif; ?>

    <!-- Main content -->

    <div class="grid grid-cols-1 items-start gap-6 xl:grid-cols-3">

        <!-- Update form -->

        <div class="min-w-0 xl:col-span-2">

            <form id="coupon-edit-form"
                method="POST"
                action="<?= $e($updateUrl) ?>"
                class="<?= $e($cardClass) ?> space-y-6">

                <input type="hidden"
                    name="_token"
                    value="<?= $e($csrfToken) ?>">

                <h2 class="border-b border-slate-200 pb-4 text-lg font-bold text-slate-900">
                    Thông tin mã giảm giá
                </h2>

                <!-- Code -->

                <div>

                    <label for="coupon-code"
                        class="text-sm font-semibold text-slate-700">

                        Mã giảm giá
                        <span class="text-red-500">*</span>

                    </label>

                    <input type="text"
                        id="coupon-code"
                        name="code"
                        value="<?= $e($codeValue) ?>"
                        maxlength="<?= $e($maxCodeLength) ?>"
                        autocomplete="off"
                        class="<?= $e($inputClass) ?> font-mono uppercase read-only:bg-slate-100"
                        <?= $canChangeCode ? '' : 'readonly' ?>
                        required>

                    <?php if (!$canChangeCode): ?>

                        <p class="mt-2 rounded-lg bg-amber-50 p-3 text-xs text-amber-700">
                            Không thể đổi mã vì đã phát sinh lượt sử dụng.
                        </p>

                    <?php else: ?>

                        <p class="mt-2 text-xs text-slate-500">
                            Tối đa <?= $e($maxCodeLength) ?> ký tự.
                            Sử dụng chữ cái, chữ số, dấu gạch ngang
                            hoặc gạch dưới theo quy định của hệ thống.
                        </p>

                    <?php endif; ?>

                </div>

                <!-- Discount -->

                <div>

                    <label for="coupon-discount"
                        class="text-sm font-semibold text-slate-700">

                        Số tiền giảm (VNĐ)
                        <span class="text-red-500">*</span>

                    </label>

                    <input type="number"
                        id="coupon-discount"
                        name="discount"
                        value="<?= $e($discountValue) ?>"
                        min="1"
                        max="<?= $e($maxDiscount) ?>"
                        step="1"
                        class="<?= $e($inputClass) ?>"
                        required>

                    <p class="mt-2 text-xs text-slate-500">
                        Từ 1 đến
                        <?= $e($number($maxDiscount)) ?> đ.
                    </p>

                </div>

                <!-- Usage limit -->

                <div>

                    <label for="coupon-limit"
                        class="text-sm font-semibold text-slate-700">

                        Giới hạn lượt sử dụng
                        <span class="text-red-500">*</span>

                    </label>

                    <input type="number"
                        id="coupon-limit"
                        name="limit_count"
                        value="<?= $e($limitValue) ?>"
                        min="<?= $e($minLimitCount) ?>"
                        max="<?= $e($maxLimitCount) ?>"
                        step="1"
                        data-used-count="<?= $e($usedCount) ?>"
                        class="<?= $e($inputClass) ?>"
                        required>

                    <p class="mt-2 text-xs text-slate-500">
                        Giới hạn tối thiểu:
                        <?= $e($number($minLimitCount)) ?> lượt.
                        Không được thấp hơn số lượt đã sử dụng.
                    </p>

                    <div class="mt-3 rounded-lg bg-blue-50 p-3 text-sm text-blue-700">

                        Lượt còn lại dự kiến:

                        <strong id="remaining-preview">
                            <?= $e($number($remainingCount)) ?>
                        </strong>

                    </div>

                </div>

                <!-- Expiry -->

                <div>

                    <label for="coupon-expiry"
                        class="text-sm font-semibold text-slate-700">

                        Ngày giờ hết hạn
                        <span class="text-red-500">*</span>

                    </label>

                    <input type="text"
                        id="coupon-expiry"
                        name="expires_at"
                        value="<?= $e($expiryValue) ?>"
                        placeholder="YYYY-MM-DD HH:MM:SS"
                        maxlength="19"
                        autocomplete="off"
                        class="<?= $e($inputClass) ?>"
                        required>

                    <p class="mt-2 text-xs text-slate-500">
                        Định dạng: YYYY-MM-DD HH:MM:SS.
                        Ví dụ: 2027-12-31 23:59:59.
                    </p>

                    <p class="mt-2 text-xs text-slate-500">
                        Múi giờ: <?= $e($timezone) ?>.
                        Nếu thay đổi thời hạn, ngày mới phải
                        nằm trong tương lai.
                    </p>

                    <?php if ($isExpired): ?>

                        <p class="mt-2 rounded-lg bg-amber-50 p-3 text-xs text-amber-700">
                            Mã hiện tại đã hết hạn.
                        </p>

                    <?php endif; ?>

                </div>

                <!-- Form actions -->

                <div class="flex flex-col-reverse gap-3 border-t border-slate-200 pt-5 sm:flex-row sm:justify-end">

                    <a href="<?= $e($baseUrl) ?>"
                        class="rounded-xl border border-slate-300 px-5 py-3 text-center text-sm font-semibold text-slate-700 hover:bg-slate-50">

                        Hủy bỏ

                    </a>

                    <button type="submit"
                        <?= $csrfToken === '' ? 'disabled' : '' ?>
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-blue-600 px-5 py-3 text-sm font-semibold text-white hover:bg-blue-700 disabled:opacity-50">

                        <svg class="h-5 w-5"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                            aria-hidden="true">

                            <path d="M5 3h12l4 4v14H3V3h2Z M7 3v6h10V3 M7 21v-8h10v8"
                                stroke-linejoin="round" />

                        </svg>

                        Lưu thay đổi

                    </button>

                </div>

            </form>

        </div>

        <!-- Sidebar -->

        <aside class="min-w-0 space-y-5">

            <!-- Coupon information -->

            <div class="<?= $e($cardClass) ?>">

                <h2 class="font-bold text-slate-900">
                    Thông tin hiện tại
                </h2>

                <div class="mt-4 rounded-xl bg-blue-600 p-5 text-white">

                    <p class="text-xs text-blue-100">
                        PHIẾU GIẢM GIÁ
                    </p>

                    <p class="mt-3 break-all font-mono text-lg font-bold">
                        <?= $e($currentCode) ?>
                    </p>

                    <p class="mt-2 break-all text-2xl font-bold">
                        -<?= $e($number($coupon['discount'])) ?> đ
                    </p>

                </div>

                <dl class="mt-5 space-y-4 text-sm">

                    <div>

                        <dt class="text-slate-500">
                            Trạng thái
                        </dt>

                        <dd class="mt-1">

                            <?php if ($isActive): ?>

                                <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700">
                                    Đang kích hoạt
                                </span>

                            <?php else: ?>

                                <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600">
                                    Chưa kích hoạt
                                </span>

                            <?php endif; ?>

                        </dd>

                    </div>

                    <div>

                        <dt class="text-slate-500">
                            Thời hạn hiện tại
                        </dt>

                        <dd class="mt-1 font-medium text-slate-800">
                            <?= $e($coupon['expires_at']) ?>
                        </dd>

                    </div>

                    <div>

                        <dt class="text-slate-500">
                            Khả dụng
                        </dt>

                        <dd class="mt-1 font-medium">

                            <?php if ($isExpired): ?>

                                <span class="text-red-600">
                                    Đã hết hạn
                                </span>

                            <?php elseif ($remainingCount <= 0): ?>

                                <span class="text-amber-600">
                                    Đã hết lượt
                                </span>

                            <?php elseif (!$isActive || $coupon['discount'] <= 0): ?>

                                <span class="text-slate-500">
                                    Không khả dụng
                                </span>

                            <?php else: ?>

                                <span class="text-emerald-600">
                                    Có thể sử dụng
                                </span>

                            <?php endif; ?>

                        </dd>

                    </div>

                </dl>

            </div>

            <!-- Status management -->

            <div class="<?= $e($cardClass) ?>">

                <h2 class="font-bold text-slate-900">
                    Quản lý trạng thái
                </h2>

                <p class="mt-2 text-xs leading-relaxed text-slate-500">
                    Hãy lưu thông tin chỉnh sửa trước khi
                    thay đổi trạng thái.
                </p>

                <?php if ($canDeactivate): ?>

                    <form method="POST"
                        action="<?= $e($deactivateUrl) ?>"
                        data-confirm="Bạn có muốn vô hiệu hóa mã giảm giá này?"
                        class="mt-4">

                        <input type="hidden"
                            name="_token"
                            value="<?= $e($csrfToken) ?>">

                        <button type="submit"
                            <?= $csrfToken === '' ? 'disabled' : '' ?>
                            class="w-full rounded-xl bg-red-50 px-4 py-3 text-sm font-semibold text-red-700 hover:bg-red-100 disabled:opacity-50">

                            Vô hiệu hóa

                        </button>

                    </form>

                <?php elseif ($canActivate): ?>

                    <form method="POST"
                        action="<?= $e($activateUrl) ?>"
                        data-confirm="Bạn có muốn kích hoạt mã giảm giá này?"
                        class="mt-4">

                        <input type="hidden"
                            name="_token"
                            value="<?= $e($csrfToken) ?>">

                        <button type="submit"
                            <?= $csrfToken === '' ? 'disabled' : '' ?>
                            class="w-full rounded-xl bg-emerald-600 px-4 py-3 text-sm font-semibold text-white hover:bg-emerald-700 disabled:opacity-50">

                            Kích hoạt

                        </button>

                    </form>

                <?php else: ?>

                    <div class="mt-4 rounded-xl bg-amber-50 p-3 text-sm text-amber-700">

                        Chưa thể kích hoạt mã.
                        Hãy kiểm tra thời hạn, số tiền giảm
                        và lượt sử dụng còn lại.

                    </div>

                <?php endif; ?>

            </div>

            <!-- Usage history -->

            <div class="<?= $e($cardClass) ?>">

                <h2 class="font-bold text-slate-900">
                    Lịch sử sử dụng
                </h2>

                <p class="mt-2 text-sm text-slate-500">
                    Xem các đơn hàng đã áp dụng mã giảm giá.
                </p>

                <a href="<?= $e($historyUrl) ?>"
                    class="mt-4 inline-flex w-full items-center justify-center gap-2 rounded-xl border border-blue-200 px-4 py-3 text-sm font-semibold text-blue-700 hover:bg-blue-50">

                    <svg class="h-5 w-5"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        aria-hidden="true">

                        <path d="M3 12a9 9 0 1 1 3 6.7M3 4v8h8M12 7v5l3 2"
                            stroke-linecap="round"
                            stroke-linejoin="round" />

                    </svg>

                    Xem lịch sử

                </a>

            </div>

        </aside>

    </div>

</section>

<script>
    (function() {
        'use strict';

        const root = document.getElementById('coupon-edit-page');

        if (!root) {
            return;
        }

        const editForm = document.getElementById('coupon-edit-form');
        const codeInput = document.getElementById('coupon-code');
        const limitInput = document.getElementById('coupon-limit');
        const preview = document.getElementById('remaining-preview');

        const initialState = new URLSearchParams(
            new FormData(editForm)
        ).toString();

        let submitting = false;

        // Normalize coupon code.

        if (codeInput && !codeInput.readOnly) {
            codeInput.addEventListener('input', function() {
                codeInput.value = codeInput.value.toUpperCase();
            });
        }

        // Preview remaining usage.

        function updatePreview() {
            if (!limitInput || !preview) {
                return;
            }

            const used = Number(limitInput.dataset.usedCount);
            const limit = Number(limitInput.value);

            if (
                limitInput.value === '' ||
                !Number.isSafeInteger(limit) ||
                !limitInput.validity.valid
            ) {
                preview.textContent = '---';
                return;
            }

            preview.textContent = Math.max(0, limit - used)
                .toLocaleString('vi-VN') + ' lượt';
        }

        if (limitInput) {
            limitInput.addEventListener('input', updatePreview);
        }

        updatePreview();

        // Confirm status changes and prevent duplicate submissions.

        root.querySelectorAll('form').forEach(function(form) {

            form.addEventListener('submit', function(event) {

                if (submitting) {
                    event.preventDefault();
                    return;
                }

                const message = form.dataset.confirm;

                if (message) {
                    const currentState = new URLSearchParams(
                        new FormData(editForm)
                    ).toString();

                    if (
                        currentState !== initialState &&
                        !window.confirm(
                            'Có thay đổi chưa lưu. Bạn vẫn muốn tiếp tục?'
                        )
                    ) {
                        event.preventDefault();
                        return;
                    }

                    if (!window.confirm(message)) {
                        event.preventDefault();
                        return;
                    }
                }

                submitting = true;

                root.querySelectorAll('button[type="submit"]')
                    .forEach(function(button) {
                        button.disabled = true;
                    });
            });

        });

        window.addEventListener('pageshow', function(event) {
            if (event.persisted) {
                window.location.reload();
            }
        });

    })();
</script>