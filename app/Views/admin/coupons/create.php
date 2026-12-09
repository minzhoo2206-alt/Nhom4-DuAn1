<?php

declare(strict_types=1);

use App\Core\View;
use App\Models\Coupon;

/*
|--------------------------------------------------------------------------
| Admin Coupon Create
|--------------------------------------------------------------------------
| Create a fixed-discount coupon.
| New coupons are always inactive.
|--------------------------------------------------------------------------
*/

// ==================================================
// 1. Prepare view data
// ==================================================

$e = static fn (mixed $value): string =>
    View::escape($value);

$coupon = isset($coupon) && is_array($coupon)
    ? $coupon
    : [];

$old = isset($old) && is_array($old)
    ? $old
    : [];

$baseUrl = $couponsUrl ?? '/admin/coupons';

$formAction = $formAction ?? '/admin/coupons/store';

$csrfToken = $csrfToken ?? '';

$timezone = $timezone ?? 'Asia/Ho_Chi_Minh';

// ==================================================
// 2. Restore old input
// ==================================================

$oldValue = static function (
    string $key
) use ($old, $coupon): string {
    $value = $old[$key] ?? $coupon[$key] ?? '';

    return is_string($value) || is_int($value)
        ? (string) $value
        : '';
};

$codeValue = $oldValue('code');

$discountValue = $oldValue('discount');

$limitValue = $oldValue('limit_count');

$expiryValue = $oldValue('expires_at');

// Convert SQL datetime to datetime-local format.

if (preg_match(
    '/\A\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}\z/',
    $expiryValue
)) {
    $expiryValue = str_replace(
        ' ',
        'T',
        substr($expiryValue, 0, 16)
    );
}

// ==================================================
// 3. Validation limits
// ==================================================

$maxCodeLength = Coupon::MAX_CODE_LENGTH;

$maxDiscount = Coupon::MAX_DISCOUNT;

$maxLimitCount = Coupon::MAX_LIMIT_COUNT;

$now = new DateTimeImmutable(
    'now',
    new DateTimeZone($timezone)
);

$minimumExpiry = $now
    ->modify('+1 minute')
    ->format('Y-m-d\TH:i');

$formatNumber = static fn (int $value): string =>
    number_format($value, 0, ',', '.');

// ==================================================
// 4. Shared Tailwind classes
// ==================================================

$inputClass = 'mt-2 block w-full rounded-xl border '
    . 'border-slate-300 bg-white px-4 py-3 '
    . 'text-sm text-slate-900 shadow-sm '
    . 'outline-none transition '
    . 'placeholder:text-slate-400 '
    . 'focus:border-blue-500 focus:ring-2 '
    . 'focus:ring-blue-100';

$labelClass = 'block text-sm font-semibold text-slate-700';

$helpClass = 'mt-2 text-xs leading-relaxed text-slate-500';

// ==================================================
// 5. SVG icons
// ==================================================

$icons = [
    'chevron' => 'm9 18 6-6-6-6',

    'back' => 'M19 12H5m7-7-7 7 7 7',

    'ticket' => 'M4 7h16v3a2 2 0 0 0 0 4v3H4v-3a2 2 0 0 0 0-4V7Z M12 7v2m0 2v2m0 2v2',

    'save' => 'M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h12l4 4v12a2 2 0 0 1-2 2Z M7 3v6h10V3 M7 21v-8h10v8',

    'info' => 'M12 22a10 10 0 1 0 0-20 10 10 0 0 0 0 20Z M12 11v5M12 7h.01',

    'shield' => 'M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11Z M9 12l2 2 4-4',

    'clock' => 'M12 22a10 10 0 1 0 0-20 10 10 0 0 0 0 20Z M12 6v6l4 2',
];

$icon = static function (
    string $name,
    string $class = 'h-5 w-5'
) use ($icons, $e): string {
    return '<svg xmlns="http://www.w3.org/2000/svg"'
        . ' class="' . $e($class) . '"'
        . ' viewBox="0 0 24 24"'
        . ' fill="none"'
        . ' stroke="currentColor"'
        . ' stroke-width="1.8"'
        . ' stroke-linecap="round"'
        . ' stroke-linejoin="round"'
        . ' aria-hidden="true">'
        . '<path d="' . $e($icons[$name] ?? '') . '"/>'
        . '</svg>';
};

?>

<section id="admin-coupon-create" class="min-w-0 space-y-6">

    <!-- ==========================================
         6. Breadcrumb
         ========================================== -->

    <nav
        aria-label="Đường dẫn"
        class="flex flex-wrap items-center gap-2
               text-sm text-slate-500"
    >

        <a href="/admin" class="hover:text-blue-600">
            Quản trị
        </a>

        <?= $icon('chevron', 'h-4 w-4') ?>

        <a
            href="<?= $e($baseUrl) ?>"
            class="hover:text-blue-600"
        >
            Mã giảm giá
        </a>

        <?= $icon('chevron', 'h-4 w-4') ?>

        <span
            aria-current="page"
            class="font-medium text-slate-900"
        >
            Tạo mới
        </span>

    </nav>

    <!-- ==========================================
         7. Page heading
         ========================================== -->

    <div class="flex flex-col gap-4 sm:flex-row
                sm:items-center sm:justify-between">

        <div>

            <h1 class="text-2xl font-bold tracking-tight
                       text-slate-900 sm:text-3xl">

                Tạo mã giảm giá

            </h1>

            <p class="mt-2 text-sm text-slate-500">

                Thiết lập chương trình ưu đãi mới
                dành cho khách hàng.

            </p>

        </div>

        <a
            href="<?= $e($baseUrl) ?>"
            class="inline-flex items-center justify-center
                   gap-2 rounded-xl border border-slate-300
                   bg-white px-4 py-3 text-sm font-semibold
                   text-slate-700 transition
                   hover:bg-slate-50"
        >

            <?= $icon('back') ?>

            Quay lại danh sách

        </a>

    </div>

    <!-- ==========================================
         8. Form and preview layout
         ========================================== -->

    <div class="grid grid-cols-1 items-start gap-6
                xl:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">

        <!-- Main form -->

        <div class="min-w-0 overflow-hidden rounded-2xl
                    border border-slate-200
                    bg-white shadow-sm">

            <div class="flex items-center gap-3
                        border-b border-slate-200
                        px-5 py-5 sm:px-6">

                <div class="flex h-11 w-11 shrink-0
                            items-center justify-center
                            rounded-xl bg-blue-50
                            text-blue-600">

                    <?= $icon('ticket', 'h-6 w-6') ?>

                </div>

                <div>

                    <h2 class="text-lg font-semibold
                               text-slate-900">

                        Thông tin mã giảm giá

                    </h2>

                    <p class="mt-1 text-xs text-slate-500">

                        Các trường có dấu * là bắt buộc.

                    </p>

                </div>

            </div>

            <form
                id="coupon-create-form"
                method="POST"
                action="<?= $e($formAction) ?>"
            >

                <!-- CSRF Token -->

                <input
                    type="hidden"
                    name="_token"
                    value="<?= $e($csrfToken) ?>"
                >

                <div class="space-y-6 p-5 sm:p-6">

                    <!-- Coupon code -->

                    <div>

                        <label
                            for="coupon-code"
                            class="<?= $e($labelClass) ?>"
                        >

                            Mã giảm giá

                            <span class="text-red-500">*</span>

                        </label>

                        <input
                            type="text"
                            id="coupon-code"
                            name="code"
                            value="<?= $e($codeValue) ?>"
                            maxlength="<?= $e($maxCodeLength) ?>"
                            pattern="[A-Za-z0-9]+(?:[\-_][A-Za-z0-9]+)*"
                            placeholder="VD: WELCOME100"
                            title="Chỉ sử dụng chữ cái, số, dấu gạch ngang hoặc gạch dưới giữa các nhóm ký tự."
                            autocomplete="off"
                            autocapitalize="characters"
                            spellcheck="false"
                            aria-describedby="coupon-code-help"
                            class="<?= $e($inputClass) ?> font-mono uppercase"
                            required
                        >

                        <p
                            id="coupon-code-help"
                            class="<?= $e($helpClass) ?>"
                        >

                            Tối đa <?= $e($maxCodeLength) ?> ký tự.
                            Không chứa khoảng trắng.
                            Không bắt đầu hoặc kết thúc bằng
                            dấu gạch ngang hay gạch dưới.

                        </p>

                    </div>

                    <!-- Discount -->

                    <div>

                        <label
                            for="coupon-discount"
                            class="<?= $e($labelClass) ?>"
                        >

                            Số tiền giảm

                            <span class="text-red-500">*</span>

                        </label>

                        <div class="relative">

                            <input
                                type="text"
                                id="coupon-discount"
                                name="discount"
                                value="<?= $e($discountValue) ?>"
                                inputmode="numeric"
                                pattern="[1-9][0-9]*"
                                maxlength="<?= $e(strlen((string) $maxDiscount)) ?>"
                                placeholder="100000"
                                autocomplete="off"
                                aria-describedby="coupon-discount-help"
                                class="<?= $e($inputClass) ?> pr-16"
                                required
                            >

                            <span class="pointer-events-none
                                         absolute inset-y-0
                                         right-4 flex items-center
                                         text-sm font-semibold
                                         text-slate-500">

                                VNĐ

                            </span>

                        </div>

                        <p
                            id="coupon-discount-help"
                            class="<?= $e($helpClass) ?>"
                        >

                            Từ 1 đến
                            <?= $e($formatNumber($maxDiscount)) ?> đ.

                            Nhập số nguyên, không nhập dấu chấm,
                            dấu phẩy hoặc ký hiệu tiền tệ.

                        </p>

                    </div>

                    <!-- Usage limit -->

                    <div>

                        <label
                            for="coupon-limit"
                            class="<?= $e($labelClass) ?>"
                        >

                            Giới hạn lượt sử dụng

                            <span class="text-red-500">*</span>

                        </label>

                        <div class="relative">

                            <input
                                type="text"
                                id="coupon-limit"
                                name="limit_count"
                                value="<?= $e($limitValue) ?>"
                                inputmode="numeric"
                                pattern="[1-9][0-9]*"
                                maxlength="<?= $e(strlen((string) $maxLimitCount)) ?>"
                                placeholder="100"
                                autocomplete="off"
                                aria-describedby="coupon-limit-help"
                                class="<?= $e($inputClass) ?> pr-16"
                                required
                            >

                            <span class="pointer-events-none
                                         absolute inset-y-0
                                         right-4 flex items-center
                                         text-sm text-slate-500">

                                lượt

                            </span>

                        </div>

                        <p
                            id="coupon-limit-help"
                            class="<?= $e($helpClass) ?>"
                        >

                            Từ 1 đến
                            <?= $e($formatNumber($maxLimitCount)) ?>
                            lượt sử dụng trên toàn hệ thống.

                        </p>

                    </div>

                    <!-- Expiry -->

                    <div>

                        <label
                            for="coupon-expiry"
                            class="<?= $e($labelClass) ?>"
                        >

                            Ngày giờ hết hạn

                            <span class="text-red-500">*</span>

                        </label>

                        <input
                            type="datetime-local"
                            id="coupon-expiry"
                            name="expires_at"
                            value="<?= $e($expiryValue) ?>"
                            min="<?= $e($minimumExpiry) ?>"
                            max="9999-12-31T23:59"
                            step="60"
                            aria-describedby="coupon-expiry-help"
                            class="<?= $e($inputClass) ?>"
                            required
                        >

                        <p
                            id="coupon-expiry-help"
                            class="<?= $e($helpClass) ?>"
                        >

                            Thời gian hết hạn phải ở tương lai.

                        </p>

                        <div class="mt-3 flex items-center
                                    gap-2 rounded-lg
                                    bg-slate-50 px-3 py-2
                                    text-xs text-slate-600">

                            <?= $icon('clock', 'h-4 w-4 shrink-0') ?>

                            Múi giờ hệ thống:
                            <?= $e($timezone) ?>

                        </div>

                    </div>

                    <!-- Default status -->

                    <div class="rounded-xl border
                                border-slate-200
                                bg-slate-50 p-4">

                        <div class="flex flex-wrap
                                    items-center justify-between
                                    gap-2">

                            <p class="text-sm font-semibold
                                      text-slate-700">

                                Trạng thái ban đầu

                            </p>

                            <span class="rounded-full
                                         bg-slate-200 px-3 py-1
                                         text-xs font-semibold
                                         text-slate-700">

                                Chưa kích hoạt

                            </span>

                        </div>

                        <p class="mt-2 text-xs leading-relaxed
                                  text-slate-500">

                            Sau khi tạo thành công, bạn có thể
                            kích hoạt mã tại trang chỉnh sửa.

                        </p>

                    </div>

                    <?php if ($csrfToken === ''): ?>

                        <div
                            role="alert"
                            class="rounded-xl border border-red-200
                                   bg-red-50 p-4 text-sm
                                   text-red-700"
                        >

                            Không tìm thấy token bảo mật.
                            Vui lòng tải lại trang trước khi tiếp tục.

                        </div>

                    <?php endif; ?>

                </div>

                <!-- Form actions -->

                <div class="flex flex-col-reverse gap-3
                            border-t border-slate-200
                            bg-slate-50 px-5 py-4
                            sm:flex-row sm:justify-end sm:px-6">

                    <a
                        href="<?= $e($baseUrl) ?>"
                        class="inline-flex items-center
                               justify-center rounded-xl
                               border border-slate-300
                               bg-white px-5 py-3
                               text-sm font-semibold
                               text-slate-700
                               hover:bg-slate-100"
                    >

                        Hủy bỏ

                    </a>

                    <button
                        type="submit"
                        id="coupon-submit"
                        <?= $csrfToken === '' ? 'disabled' : '' ?>
                        class="inline-flex items-center
                               justify-center gap-2
                               rounded-xl bg-blue-600
                               px-5 py-3 text-sm font-semibold
                               text-white transition
                               hover:bg-blue-700
                               disabled:cursor-not-allowed
                               disabled:opacity-50"
                    >

                        <?= $icon('save') ?>

                        <span id="coupon-submit-label">
                            Tạo mã giảm giá
                        </span>

                    </button>

                </div>

            </form>

        </div>

        <!-- ======================================
             9. Preview sidebar
             ====================================== -->

        <aside class="min-w-0 space-y-5">

            <!-- Coupon preview -->

            <section class="overflow-hidden rounded-2xl
                            border border-slate-200
                            bg-white shadow-sm">

                <div class="border-b border-slate-200
                            px-5 py-4">

                    <h2 class="font-semibold text-slate-900">

                        Xem trước mã giảm giá

                    </h2>

                    <p class="mt-1 text-xs text-slate-500">

                        Nội dung thay đổi theo dữ liệu nhập.

                    </p>

                </div>

                <div class="p-5">

                    <div class="relative overflow-hidden
                                rounded-2xl bg-blue-600
                                p-5 text-white">

                        <div class="flex items-center gap-2
                                    text-xs font-medium
                                    text-blue-100">

                            <?= $icon('ticket') ?>

                            PHIẾU GIẢM GIÁ

                        </div>

                        <p
                            id="preview-code"
                            class="mt-4 break-all font-mono
                                   text-lg font-bold"
                        >

                            COUPON

                        </p>

                        <p
                            id="preview-discount"
                            class="mt-2 break-all text-3xl
                                   font-bold tabular-nums"
                        >

                            -0 đ

                        </p>

                        <p class="mt-1 text-xs text-blue-100">

                            Giảm giá cố định

                        </p>

                        <div class="my-4 border-t
                                    border-dashed
                                    border-blue-300"></div>

                        <div class="space-y-3 text-xs">

                            <div class="flex flex-wrap
                                        items-center
                                        justify-between gap-2">

                                <span class="text-blue-100">

                                    Lượt sử dụng

                                </span>

                                <strong id="preview-limit">

                                    0 lượt

                                </strong>

                            </div>

                            <div class="flex flex-wrap
                                        items-center
                                        justify-between gap-2">

                                <span class="text-blue-100">

                                    Hết hạn

                                </span>

                                <strong id="preview-expiry">

                                    Chưa thiết lập

                                </strong>

                            </div>

                        </div>

                    </div>

                    <div class="mt-4 flex items-center
                                justify-between gap-3">

                        <span class="text-xs text-slate-500">

                            Trạng thái

                        </span>

                        <span class="rounded-full
                                     bg-slate-100 px-3 py-1
                                     text-xs font-semibold
                                     text-slate-600">

                            Chưa kích hoạt

                        </span>

                    </div>

                </div>

            </section>

            <!-- Business rules -->

            <section class="rounded-2xl border
                            border-slate-200 bg-white
                            p-5 shadow-sm">

                <div class="flex items-center gap-2
                            text-slate-900">

                    <?= $icon('info', 'h-5 w-5 text-blue-600') ?>

                    <h2 class="font-semibold">

                        Quy tắc sử dụng

                    </h2>

                </div>

                <ul class="mt-4 space-y-3 text-sm
                           leading-relaxed text-slate-600">

                    <li class="flex items-start gap-2">

                        <span class="mt-2 h-1.5 w-1.5
                                     shrink-0 rounded-full
                                     bg-blue-500"></span>

                        Mã giảm giá không được trùng lặp.

                    </li>

                    <li class="flex items-start gap-2">

                        <span class="mt-2 h-1.5 w-1.5
                                     shrink-0 rounded-full
                                     bg-blue-500"></span>

                        Chỉ hỗ trợ giảm số tiền cố định,
                        không hỗ trợ giảm theo phần trăm.

                    </li>

                    <li class="flex items-start gap-2">

                        <span class="mt-2 h-1.5 w-1.5
                                     shrink-0 rounded-full
                                     bg-blue-500"></span>

                        Mã phải được kích hoạt và còn
                        thời hạn, lượt sử dụng.

                    </li>

                    <li class="flex items-start gap-2">

                        <span class="mt-2 h-1.5 w-1.5
                                     shrink-0 rounded-full
                                     bg-blue-500"></span>

                        Đơn hàng đã hủy vẫn được tính
                        vào lượt sử dụng mã.

                    </li>

                </ul>

            </section>

            <!-- Security notice -->

            <div class="flex items-start gap-3 rounded-xl
                        border border-blue-200 bg-blue-50
                        p-4 text-sm text-blue-800">

                <?= $icon(
                    'shield',
                    'mt-0.5 h-5 w-5 shrink-0'
                ) ?>

                <div>

                    <p class="font-semibold">

                        Bảo mật dữ liệu

                    </p>

                    <p class="mt-1 text-xs leading-relaxed">

                        Dữ liệu được kiểm tra lại tại
                        máy chủ trước khi lưu vào Database.

                    </p>

                </div>

            </div>

        </aside>

    </div>

</section>

<!-- ==============================================
     10. Client-side validation and live preview
     ============================================== -->

<script>
(() => {
    'use strict';

    const form = document.getElementById(
        'coupon-create-form'
    );

    const codeInput = document.getElementById(
        'coupon-code'
    );

    const discountInput = document.getElementById(
        'coupon-discount'
    );

    const limitInput = document.getElementById(
        'coupon-limit'
    );

    const expiryInput = document.getElementById(
        'coupon-expiry'
    );

    const submitButton = document.getElementById(
        'coupon-submit'
    );

    const submitLabel = document.getElementById(
        'coupon-submit-label'
    );

    const previewCode = document.getElementById(
        'preview-code'
    );

    const previewDiscount = document.getElementById(
        'preview-discount'
    );

    const previewLimit = document.getElementById(
        'preview-limit'
    );

    const previewExpiry = document.getElementById(
        'preview-expiry'
    );

    const maxDiscount = <?= $maxDiscount ?>;

    const maxLimitCount = <?= $maxLimitCount ?>;

    const initiallyDisabled = submitButton.disabled;

    let submitting = false;

    const formatter = new Intl.NumberFormat('vi-VN');

    // Validate positive integer values.

    function validateInteger(input, max) {
        const value = input.value;

        input.setCustomValidity('');

        if (value === '') {
            return false;
        }

        if (!/^[1-9][0-9]*$/.test(value)) {
            input.setCustomValidity(
                'Vui lòng nhập số nguyên dương hợp lệ.'
            );

            return false;
        }

        const number = Number(value);

        if (
            !Number.isSafeInteger(number)
            || number < 1
            || number > max
        ) {
            input.setCustomValidity(
                'Giá trị phải từ 1 đến '
                + formatter.format(max)
                + '.'
            );

            return false;
        }

        return true;
    }

    // Format expiry without converting timezone.

    function formatExpiry(value) {
        const match = value.match(
            /^(\d{4})-(\d{2})-(\d{2})T(\d{2}):(\d{2})$/
        );

        if (!match) {
            return 'Chưa thiết lập';
        }

        return match[3]
            + '/' + match[2]
            + '/' + match[1]
            + ' ' + match[4]
            + ':' + match[5];
    }

    // Update coupon preview.

    function updatePreview() {
        previewCode.textContent =
            codeInput.value.trim().toUpperCase()
            || 'COUPON';

        const validDiscount = validateInteger(
            discountInput,
            maxDiscount
        );

        const validLimit = validateInteger(
            limitInput,
            maxLimitCount
        );

        previewDiscount.textContent = validDiscount
            ? '-' + formatter.format(
                Number(discountInput.value)
            ) + ' đ'
            : '-0 đ';

        previewLimit.textContent = validLimit
            ? formatter.format(
                Number(limitInput.value)
            ) + ' lượt'
            : '0 lượt';

        previewExpiry.textContent = formatExpiry(
            expiryInput.value
        );
    }

    // Normalize coupon code.

    codeInput.addEventListener('input', () => {
        codeInput.value =
            codeInput.value.toUpperCase();

        updatePreview();
    });

    discountInput.addEventListener(
        'input',
        updatePreview
    );

    limitInput.addEventListener(
        'input',
        updatePreview
    );

    expiryInput.addEventListener(
        'input',
        updatePreview
    );

    expiryInput.addEventListener(
        'change',
        updatePreview
    );

    // Prevent duplicate form submissions.

    form.addEventListener('submit', (event) => {
        if (submitting || initiallyDisabled) {
            event.preventDefault();
            return;
        }

        updatePreview();

        if (!form.checkValidity()) {
            event.preventDefault();
            form.reportValidity();
            return;
        }

        submitting = true;

        submitButton.disabled = true;

        submitLabel.textContent = 'Đang tạo mã...';
    });

    // Restore button after browser back navigation.

    window.addEventListener('pageshow', () => {
        submitting = false;

        submitButton.disabled = initiallyDisabled;

        submitLabel.textContent = 'Tạo mã giảm giá';

        updatePreview();
    });

    updatePreview();
})();
</script>
