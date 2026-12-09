<?php

declare(strict_types=1);

use App\Core\View;
use App\Core\Csrf;

/*
|--------------------------------------------------------------------------
| 01. View Data
|--------------------------------------------------------------------------
*/

/** @var array $address */
/** @var array $old */
/** @var string $formAction */
/** @var string $deleteAction */
/** @var string $returnTo */
/** @var string $cancelUrl */
/** @var int $maxRecipientLength */
/** @var int $maxPhoneLength */
/** @var int $maxAddressLength */

$address = $address ?? [];
$old = $old ?? [];

$addressId = (int) ($address['id'] ?? 0);

$returnTo = ($returnTo ?? '') === 'checkout'
    ? 'checkout'
    : 'addresses';

$cancelUrl = $cancelUrl ?? (
    $returnTo === 'checkout'
        ? '/checkout'
        : '/addresses'
);

$formAction = $formAction
    ?? '/addresses/' . $addressId . '/update';

$deleteAction = $deleteAction
    ?? '/addresses/' . $addressId . '/delete';

$maxRecipientLength = $maxRecipientLength ?? 120;
$maxPhoneLength = $maxPhoneLength ?? 20;
$maxAddressLength = $maxAddressLength ?? 500;

/*
|--------------------------------------------------------------------------
| 02. View Helpers
|--------------------------------------------------------------------------
*/

$e = static fn (mixed $value): string =>
    View::escape($value);

$recipient = $old['recipient']
    ?? $address['recipient']
    ?? '';

$phone = $old['phone']
    ?? $address['phone']
    ?? '';

$addressValue = $old['address']
    ?? $address['address']
    ?? '';

$inputClass = 'w-full rounded-xl border border-slate-300
    bg-white px-4 py-3 text-sm text-slate-900
    outline-none transition placeholder:text-slate-400
    focus:border-blue-500 focus:ring-2 focus:ring-blue-100';

?>

<div class="mx-auto max-w-2xl space-y-6">

    <!-- Breadcrumb -->
    <nav
        aria-label="Đường dẫn"
        class="flex flex-wrap items-center gap-2 text-sm text-slate-500"
    >
        <a href="/" class="hover:text-blue-600">
            Trang chủ
        </a>

        <span>/</span>

        <a
            href="<?= $e($cancelUrl) ?>"
            class="hover:text-blue-600"
        >
            <?= $returnTo === 'checkout'
                ? 'Thanh toán'
                : 'Địa chỉ nhận hàng' ?>
        </a>

        <span>/</span>

        <span aria-current="page" class="font-medium text-slate-900">
            Chỉnh sửa địa chỉ
        </span>
    </nav>

    <!-- Heading -->
    <header class="flex items-start gap-4">

        <a
            href="<?= $e($cancelUrl) ?>"
            aria-label="Quay lại"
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
                id="address-edit-title"
                class="text-2xl font-bold text-slate-900 sm:text-3xl"
            >
                Chỉnh sửa địa chỉ
            </h1>

            <p class="mt-2 text-sm text-slate-500">
                Cập nhật thông tin nhận hàng của bạn.
            </p>
        </div>

    </header>

    <?php if ($returnTo === 'checkout'): ?>

        <div class="rounded-xl border border-blue-200 bg-blue-50 p-4 text-sm text-blue-800">
            Sau khi cập nhật, bạn sẽ được chuyển
            về trang thanh toán để tiếp tục đặt hàng.
        </div>

    <?php endif; ?>

    <!-- Update form -->
    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-8">

        <form
            id="address-edit-form"
            method="POST"
            action="<?= $e($formAction) ?>"
            class="space-y-6"
        >

            <?= Csrf::field() ?>

            <input
                type="hidden"
                name="return_to"
                value="<?= $e($returnTo) ?>"
            >

            <!-- Recipient -->
            <div>

                <label
                    for="recipient"
                    class="mb-2 block text-sm font-semibold text-slate-900"
                >
                    Tên người nhận
                    <span class="text-red-500">*</span>
                </label>

                <input
                    type="text"
                    id="recipient"
                    name="recipient"
                    value="<?= $e($recipient) ?>"
                    maxlength="<?= $e($maxRecipientLength) ?>"
                    autocomplete="shipping name"
                    class="<?= $e($inputClass) ?>"
                    required
                >

                <p class="mt-2 text-xs text-slate-500">
                    Tối đa <?= $e($maxRecipientLength) ?> ký tự.
                </p>

            </div>

            <!-- Phone -->
            <div>

                <label
                    for="phone"
                    class="mb-2 block text-sm font-semibold text-slate-900"
                >
                    Số điện thoại
                    <span class="text-red-500">*</span>
                </label>

                <input
                    type="tel"
                    id="phone"
                    name="phone"
                    value="<?= $e($phone) ?>"
                    maxlength="<?= $e($maxPhoneLength) ?>"
                    pattern="(?:0|\+84)[35789][0-9]{8}"
                    autocomplete="shipping tel"
                    inputmode="tel"
                    aria-describedby="phone-help"
                    class="<?= $e($inputClass) ?>"
                    required
                >

                <p
                    id="phone-help"
                    class="mt-2 text-xs text-slate-500"
                >
                    Ví dụ: 0901234567 hoặc +84901234567.
                </p>

            </div>

            <!-- Address -->
            <div>

                <label
                    for="address"
                    class="mb-2 block text-sm font-semibold text-slate-900"
                >
                    Địa chỉ nhận hàng
                    <span class="text-red-500">*</span>
                </label>

                <textarea
                    id="address"
                    name="address"
                    rows="4"
                    maxlength="<?= $e($maxAddressLength) ?>"
                    autocomplete="shipping street-address"
                    aria-describedby="address-help"
                    class="<?= $e($inputClass) ?> resize-y"
                    required
                ><?= $e($addressValue) ?></textarea>

                <div class="mt-2 flex flex-wrap justify-between gap-2">

                    <p
                        id="address-help"
                        class="text-xs text-slate-500"
                    >
                        Nhập địa chỉ đầy đủ trên một dòng.
                    </p>

                    <span
                        id="address-counter"
                        class="text-xs text-slate-500"
                    >
                        Tối đa <?= $e($maxAddressLength) ?> ký tự
                    </span>

                </div>

            </div>

            <!-- Update actions -->
            <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row">

                <a
                    href="<?= $e($cancelUrl) ?>"
                    class="flex-1 rounded-xl border border-slate-300 px-5 py-3 text-center text-sm font-semibold text-slate-700 hover:bg-slate-50"
                >
                    Quay lại
                </a>

                <button
                    id="update-address-button"
                    type="submit"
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
                        <path d="m5 12 4 4L19 6"/>
                    </svg>

                    <span id="update-address-label">
                        Cập nhật địa chỉ
                    </span>

                </button>

            </div>

        </form>

    </section>

    <!-- Delete address -->
    <section class="rounded-2xl border border-red-200 bg-white p-5 shadow-sm sm:p-6">

        <div class="flex flex-wrap items-center justify-between gap-4">

            <div class="min-w-0 flex-1">

                <h2 class="font-bold text-red-600">
                    Xóa địa chỉ
                </h2>

                <p class="mt-2 text-sm leading-relaxed text-slate-500">
                    Địa chỉ đã xóa không thể khôi phục.
                    Thao tác này không ảnh hưởng đến
                    những đơn hàng đã đặt trước đó.
                </p>

            </div>

            <form
                id="address-delete-form"
                method="POST"
                action="<?= $e($deleteAction) ?>"
                class="w-full sm:w-auto"
            >

                <?= Csrf::field() ?>

                <input
                    type="hidden"
                    name="return_to"
                    value="<?= $e($returnTo) ?>"
                >

                <button
                    id="delete-address-button"
                    type="submit"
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

                    <span id="delete-address-label">
                        Xóa địa chỉ
                    </span>

                </button>

            </form>

        </div>

    </section>

</div>

<script>
(() => {
    'use strict';

    const editForm = document.getElementById(
        'address-edit-form'
    );

    const deleteForm = document.getElementById(
        'address-delete-form'
    );

    const recipient = document.getElementById('recipient');
    const phone = document.getElementById('phone');
    const address = document.getElementById('address');

    const counter = document.getElementById(
        'address-counter'
    );

    const updateButton = document.getElementById(
        'update-address-button'
    );

    const updateLabel = document.getElementById(
        'update-address-label'
    );

    const deleteButton = document.getElementById(
        'delete-address-button'
    );

    const deleteLabel = document.getElementById(
        'delete-address-label'
    );

    if (!editForm || !recipient || !phone || !address) {
        return;
    }

    let submitting = false;

    const updateCounter = () => {
        if (counter) {
            counter.textContent =
                Array.from(address.value).length
                + ' / '
                + address.maxLength
                + ' ký tự';
        }
    };

    const normalizeAddress = () => {
        address.value = address.value
            .replace(/[\r\n\t]+/g, ' ');
    };

    const lockActions = (action) => {
        submitting = true;

        if (updateButton) {
            updateButton.disabled = true;
        }

        if (deleteButton) {
            deleteButton.disabled = true;
        }

        if (action === 'update' && updateLabel) {
            updateLabel.textContent = 'Đang cập nhật...';
        }

        if (action === 'delete' && deleteLabel) {
            deleteLabel.textContent = 'Đang xóa...';
        }
    };

    address.addEventListener('input', () => {
        normalizeAddress();
        updateCounter();
    });

    [recipient, phone, address].forEach((field) => {
        field.addEventListener('input', () => {
            field.setCustomValidity('');
        });
    });

    updateCounter();

    // Update address
    editForm.addEventListener('submit', (event) => {

        if (submitting) {
            event.preventDefault();
            return;
        }

        recipient.value = recipient.value.trim();
        phone.value = phone.value.trim();

        normalizeAddress();
        address.value = address.value.trim();

        updateCounter();

        if (recipient.value === '') {
            recipient.setCustomValidity(
                'Vui lòng nhập tên người nhận.'
            );
        }

        if (address.value === '') {
            address.setCustomValidity(
                'Vui lòng nhập địa chỉ nhận hàng.'
            );
        }

        if (!editForm.checkValidity()) {
            event.preventDefault();
            editForm.reportValidity();
            return;
        }

        lockActions('update');
    });

    // Delete address
    if (deleteForm) {
        deleteForm.addEventListener('submit', (event) => {

            if (submitting) {
                event.preventDefault();
                return;
            }

            const confirmed = window.confirm(
                'Bạn có chắc chắn muốn xóa địa chỉ này không?'
            );

            if (!confirmed) {
                event.preventDefault();
                return;
            }

            lockActions('delete');
        });
    }

    // Reset when returning through browser history
    window.addEventListener('pageshow', () => {

        submitting = false;

        if (updateButton) {
            updateButton.disabled = false;
        }

        if (deleteButton) {
            deleteButton.disabled = false;
        }

        if (updateLabel) {
            updateLabel.textContent = 'Cập nhật địa chỉ';
        }

        if (deleteLabel) {
            deleteLabel.textContent = 'Xóa địa chỉ';
        }
    });
})();
</script>
