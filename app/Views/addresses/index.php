<?php

declare(strict_types=1);

use App\Core\View;
use App\Core\Csrf;

/*
|--------------------------------------------------------------------------
| 01. View Data
|--------------------------------------------------------------------------
*/

/** @var array $addresses */
/** @var int $totalAddresses */
/** @var bool $isEmpty */
/** @var string $createUrl */
/** @var string $checkoutUrl */
/** @var string $addressesUrl */

$addresses = $addresses ?? [];

$totalAddresses = $totalAddresses
    ?? count($addresses);

$isEmpty = $isEmpty ?? ($addresses === []);

$createUrl = $createUrl ?? '/addresses/create';

$checkoutUrl = $checkoutUrl ?? '/checkout';

$addressesUrl = $addressesUrl ?? '/addresses';

/*
|--------------------------------------------------------------------------
| 02. View Helpers
|--------------------------------------------------------------------------
*/

$e = static fn (mixed $value): string =>
    View::escape($value);

?>

<div class="mx-auto max-w-5xl space-y-6">

    <!-- Breadcrumb -->
    <nav
        aria-label="Đường dẫn"
        class="flex flex-wrap items-center gap-2 text-sm text-slate-500"
    >
        <a href="/" class="hover:text-blue-600">
            Trang chủ
        </a>

        <span>/</span>

        <span
            aria-current="page"
            class="font-medium text-slate-900"
        >
            Địa chỉ nhận hàng
        </span>
    </nav>

    <!-- Page heading -->
    <header class="flex flex-wrap items-center justify-between gap-4">

        <div>
            <h1
                id="addresses-title"
                class="text-2xl font-bold text-slate-900 sm:text-3xl"
            >
                Địa chỉ của tôi
            </h1>

            <p class="mt-2 text-sm text-slate-500">
                Quản lý thông tin và địa chỉ nhận hàng của bạn.
            </p>
        </div>

        <a
            href="<?= $e($createUrl) ?>"
            class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-blue-600 px-5 py-3 text-sm font-semibold text-white hover:bg-blue-700 sm:w-auto"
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

            Thêm địa chỉ
        </a>

    </header>

    <!-- Address count -->
    <p class="text-sm text-slate-500">
        Bạn có
        <strong class="text-slate-900">
            <?= $e($totalAddresses) ?>
        </strong>
        địa chỉ nhận hàng.
    </p>

    <?php if ($isEmpty): ?>

        <!-- Empty state -->
        <section
            id="addresses-empty-state"
            class="rounded-2xl border border-slate-200 bg-white p-8 text-center shadow-sm sm:p-12"
        >

            <div class="mx-auto mb-5 flex h-20 w-20 items-center justify-center rounded-full bg-blue-50 text-blue-600">

                <svg
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.5"
                    class="h-10 w-10"
                    aria-hidden="true"
                >
                    <path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z"/>
                    <circle cx="12" cy="10" r="3"/>
                </svg>

            </div>

            <h2 class="text-xl font-bold text-slate-900">
                Bạn chưa có địa chỉ nhận hàng
            </h2>

            <p class="mx-auto mt-3 max-w-md text-sm leading-relaxed text-slate-500">
                Hãy thêm địa chỉ nhận hàng để quá trình
                đặt hàng và giao hàng thuận tiện hơn.
            </p>

            <a
                href="<?= $e($createUrl) ?>"
                class="mt-6 inline-block rounded-xl bg-blue-600 px-6 py-3 text-sm font-semibold text-white hover:bg-blue-700"
            >
                Thêm địa chỉ đầu tiên
            </a>

        </section>

    <?php else: ?>

        <!-- Address list -->
        <section
            id="addresses-list"
            class="grid gap-4 md:grid-cols-2"
        >

            <?php foreach ($addresses as $address): ?>

                <?php

                $addressId = (int) ($address['id'] ?? 0);

                $editUrl = $addressesUrl
                    . '/' . $addressId . '/edit';

                $deleteUrl = $addressesUrl
                    . '/' . $addressId . '/delete';

                ?>

                <article class="flex min-w-0 flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

                    <!-- Address information -->
                    <div class="flex flex-1 items-start gap-4 p-5">

                        <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-600">

                            <svg
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.7"
                                class="h-6 w-6"
                                aria-hidden="true"
                            >
                                <path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z"/>
                                <circle cx="12" cy="10" r="3"/>
                            </svg>

                        </div>

                        <div class="min-w-0 flex-1">

                            <h2 class="break-words font-bold text-slate-900">
                                <?= $e($address['recipient'] ?? '') ?>
                            </h2>

                            <p class="mt-2 break-words text-sm text-slate-600">
                                <?= $e($address['phone'] ?? '') ?>
                            </p>

                            <p class="mt-3 break-words text-sm leading-relaxed text-slate-600">
                                <?= $e($address['address'] ?? '') ?>
                            </p>

                            <p class="mt-4 text-xs text-slate-400">
                                Ngày thêm:
                                <?= $e($address['created_at'] ?? '') ?>
                            </p>

                        </div>

                    </div>

                    <!-- Address actions -->
                    <footer class="flex flex-wrap items-center justify-end gap-3 border-t border-slate-100 bg-slate-50 p-4">

                        <a
                            href="<?= $e($editUrl) ?>"
                            class="inline-flex items-center gap-2 rounded-lg border border-blue-200 bg-white px-4 py-2 text-sm font-semibold text-blue-600 hover:bg-blue-50"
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

                            Chỉnh sửa
                        </a>

                        <form
                            method="POST"
                            action="<?= $e($deleteUrl) ?>"
                            data-delete-address
                        >

                            <?= Csrf::field() ?>

                            <input
                                type="hidden"
                                name="return_to"
                                value="addresses"
                            >

                            <button
                                type="submit"
                                class="inline-flex items-center gap-2 rounded-lg border border-red-200 bg-white px-4 py-2 text-sm font-semibold text-red-600 hover:bg-red-50 disabled:opacity-50"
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

                    </footer>

                </article>

            <?php endforeach; ?>

        </section>

    <?php endif; ?>

    <!-- Information -->
    <section class="rounded-xl border border-blue-100 bg-blue-50 p-4">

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
                <path d="M12 11v6m0-10h.01"/>
            </svg>

            <div class="text-sm leading-relaxed text-blue-800">

                <p class="font-semibold">
                    Lưu ý về địa chỉ nhận hàng
                </p>

                <p class="mt-1">
                    Việc chỉnh sửa hoặc xóa địa chỉ đã lưu
                    không làm thay đổi địa chỉ của những
                    đơn hàng đã đặt trước đó.
                </p>

            </div>

        </div>

    </section>

    <!-- Navigation -->
    <div class="flex flex-wrap gap-3">

        <a
            href="/products"
            class="rounded-xl border border-slate-200 bg-white px-5 py-3 text-sm font-semibold text-slate-700 hover:bg-slate-50"
        >
            Tiếp tục mua sắm
        </a>

        <a
            href="<?= $e($checkoutUrl) ?>"
            class="rounded-xl bg-blue-600 px-5 py-3 text-sm font-semibold text-white hover:bg-blue-700"
        >
            Đến trang thanh toán
        </a>

    </div>

</div>

<script>
(() => {
    'use strict';

    const forms = document.querySelectorAll(
        '[data-delete-address]'
    );

    forms.forEach((form) => {
        form.addEventListener('submit', (event) => {

            const confirmed = window.confirm(
                'Bạn có chắc chắn muốn xóa địa chỉ này không?'
            );

            if (!confirmed) {
                event.preventDefault();
                return;
            }

            const button = form.querySelector(
                'button[type="submit"]'
            );

            if (button) {
                button.disabled = true;
                button.textContent = 'Đang xóa...';
            }
        });
    });
})();
</script>
