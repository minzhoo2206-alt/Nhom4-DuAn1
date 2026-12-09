<?php

declare(strict_types=1);

use App\Core\View;

/*
|--------------------------------------------------------------------------
| Admin Coupon Index
|--------------------------------------------------------------------------
| Display coupon summary, listing, usage quota and pagination.
|--------------------------------------------------------------------------
*/

// ==================================================
// 1. Prepare view data
// ==================================================

$e = static fn (mixed $value): string =>
    View::escape($value);

$coupons = isset($coupons) && is_array($coupons)
    ? $coupons
    : [];

$pagination = isset($pagination) && is_array($pagination)
    ? $pagination
    : [];

$summary = isset($summary) && is_array($summary)
    ? $summary
    : [];

$usageSummary = isset($summary['usage_summary'])
    && is_array($summary['usage_summary'])
    ? $summary['usage_summary']
    : [];

$baseUrl = $couponsUrl ?? '/admin/coupons';

$csrfToken = $csrfToken ?? '';

// ==================================================
// 2. Formatting helpers
// ==================================================

$formatNumber = static function (int|string $value): string {
    $value = (string) $value;

    if (!preg_match('/\A[0-9]+\z/', $value)) {
        return '0';
    }

    return preg_replace(
        '/\B(?=(?:[0-9]{3})+(?![0-9]))/',
        '.',
        $value
    ) ?? $value;
};

$money = static fn (int|string $value): string =>
    $formatNumber($value) . ' đ';

$formatDate = static function (?string $value): string {
    if ($value === null || $value === '') {
        return '—';
    }

    $date = DateTimeImmutable::createFromFormat(
        '!Y-m-d H:i:s',
        $value
    );

    return $date === false
        ? $value
        : $date->format('d/m/Y H:i');
};

// ==================================================
// 3. Pagination
// ==================================================

$page = max(
    1,
    (int) ($pagination['page'] ?? 1)
);

$totalPages = max(
    1,
    (int) ($pagination['total_pages'] ?? 1)
);

$perPage = max(
    1,
    (int) ($pagination['per_page'] ?? 20)
);

$total = max(
    0,
    (int) ($pagination['total'] ?? 0)
);

$offset = max(
    0,
    (int) ($pagination['offset'] ?? (($page - 1) * $perPage))
);

// Ensure count() always receives an array.

$itemCount = count($coupons);

$firstItem = $itemCount > 0
    ? $offset + 1
    : 0;

$lastItem = $itemCount > 0
    ? $offset + $itemCount
    : 0;

$pageUrl = static fn (int $number): string =>
    $baseUrl . '?' . http_build_query([
        'page' => $number,
    ]);

$startPage = max(1, $page - 2);

$endPage = min($totalPages, $page + 2);

// ==================================================
// 4. Summary cards
// ==================================================

$stats = [
    [
        'label' => 'Tổng mã giảm giá',
        'value' => $formatNumber(
            $summary['total_coupons'] ?? 0
        ),
        'class' => 'text-blue-700 bg-blue-50',
        'icon' => 'ticket',
    ],
    [
        'label' => 'Đang kích hoạt',
        'value' => $formatNumber(
            $summary['active_coupons'] ?? 0
        ),
        'class' => 'text-emerald-700 bg-emerald-50',
        'icon' => 'check',
    ],
    [
        'label' => 'Chưa kích hoạt / Đã tắt',
        'value' => $formatNumber(
            $summary['inactive_coupons'] ?? 0
        ),
        'class' => 'text-slate-700 bg-slate-100',
        'icon' => 'ban',
    ],
    [
        'label' => 'Tổng lượt sử dụng',
        'value' => $formatNumber(
            $usageSummary['total_usages'] ?? 0
        ),
        'class' => 'text-violet-700 bg-violet-50',
        'icon' => 'users',
    ],
    [
        'label' => 'Tổng tiền giảm ghi nhận',
        'value' => $money(
            $usageSummary['total_discount'] ?? '0'
        ),
        'class' => 'text-emerald-700 bg-emerald-50',
        'icon' => 'wallet',
    ],
    [
        'label' => 'Lượt dùng từ đơn đã hủy',
        'value' => $formatNumber(
            $usageSummary['cancelled_usages'] ?? 0
        ),
        'class' => 'text-amber-700 bg-amber-50',
        'icon' => 'cancel',
    ],
];

// ==================================================
// 5. SVG icons
// ==================================================

$icons = [
    'ticket' => 'M4 7h16v3a2 2 0 0 0 0 4v3H4v-3a2 2 0 0 0 0-4V7Z M12 7v2m0 2v2m0 2v2',

    'check' => 'M9 12l2 2 4-4 M12 22a10 10 0 1 0 0-20 10 10 0 0 0 0 20Z',

    'ban' => 'M5 5l14 14 M12 22a10 10 0 1 0 0-20 10 10 0 0 0 0 20Z',

    'users' => 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2 M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Z M22 21v-2a4 4 0 0 0-3-4 M16 3a4 4 0 0 1 0 8',

    'wallet' => 'M20 8V5H4a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h16v-5 M2 7a2 2 0 0 0 2 2h18v7h-6a3 3 0 0 1 0-6h6 M17 13h.01',

    'cancel' => 'M6 6l12 12 M18 6 6 18',

    'plus' => 'M12 5v14M5 12h14',

    'chevron' => 'm9 18 6-6-6-6',

    'edit' => 'm16 3 5 5M4 20l5-1L21 7l-5-5L4 14l-1 7Z',

    'history' => 'M3 12a9 9 0 1 1 3 6.7M3 4v8h8M12 7v5l3 2',

    'info' => 'M12 22a10 10 0 1 0 0-20 10 10 0 0 0 0 20Z M12 11v5M12 7h.01',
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

<section id="admin-coupon-index" class="min-w-0 space-y-6">

    <!-- ==========================================
         6. Breadcrumb
         ========================================== -->

    <nav
        aria-label="Đường dẫn"
        class="flex flex-wrap items-center gap-2 text-sm text-slate-500"
    >

        <a href="/admin" class="hover:text-blue-600">
            Quản trị
        </a>

        <?= $icon('chevron', 'h-4 w-4') ?>

        <span
            class="font-medium text-slate-900"
            aria-current="page"
        >
            Mã giảm giá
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

                Quản lý mã giảm giá

            </h1>

            <p class="mt-2 text-sm text-slate-500">

                Quản lý ưu đãi, thời hạn và lượt sử dụng
                của khách hàng.

            </p>

        </div>

        <a
            href="<?= $e($baseUrl . '/create') ?>"
            class="inline-flex items-center justify-center
                   gap-2 rounded-xl bg-blue-600 px-4 py-3
                   text-sm font-semibold text-white
                   transition hover:bg-blue-700
                   focus-visible:outline-2
                   focus-visible:outline-offset-2
                   focus-visible:outline-blue-600"
        >

            <?= $icon('plus') ?>

            Tạo mã giảm giá

        </a>

    </div>

    <!-- ==========================================
         8. Global statistics
         ========================================== -->

    <div class="grid grid-cols-1 gap-4
                sm:grid-cols-2 xl:grid-cols-3">

        <?php foreach ($stats as $stat): ?>

            <article class="min-w-0 rounded-2xl border
                            border-slate-200 bg-white
                            p-5 shadow-sm">

                <div class="flex items-start gap-4">

                    <div class="flex h-11 w-11 shrink-0
                                items-center justify-center
                                rounded-xl
                                <?= $e($stat['class']) ?>">

                        <?= $icon($stat['icon'], 'h-6 w-6') ?>

                    </div>

                    <div class="min-w-0 flex-1">

                        <p class="text-sm font-medium
                                  text-slate-500">

                            <?= $e($stat['label']) ?>

                        </p>

                        <p class="mt-1 break-all text-xl
                                  font-bold tabular-nums
                                  text-slate-900">

                            <?= $e($stat['value']) ?>

                        </p>

                    </div>

                </div>

            </article>

        <?php endforeach; ?>

    </div>

    <!-- ==========================================
         9. Business information
         ========================================== -->

    <div class="flex items-start gap-3 rounded-xl
                border border-blue-200 bg-blue-50
                p-4 text-sm text-blue-800">

        <?= $icon('info', 'mt-0.5 h-5 w-5 shrink-0') ?>

        <div class="space-y-1">

            <p class="font-semibold">

                Lưu ý về trạng thái mã giảm giá

            </p>

            <p class="leading-relaxed">

                Mã đang kích hoạt vẫn có thể hết hạn
                hoặc hết lượt sử dụng.

                Lượt dùng và tổng tiền giảm ghi nhận
                bao gồm cả đơn hàng đã hủy.

            </p>

        </div>

    </div>

    <!-- ==========================================
         10. Coupon listing
         ========================================== -->

    <section class="overflow-hidden rounded-2xl
                    border border-slate-200
                    bg-white shadow-sm">

        <div class="flex flex-wrap items-center
                    justify-between gap-3 border-b
                    border-slate-200 px-5 py-4">

            <div>

                <h2 class="text-lg font-semibold
                           text-slate-900">

                    Danh sách mã giảm giá

                </h2>

                <p class="mt-1 text-sm text-slate-500">

                    Tổng cộng
                    <?= $e($formatNumber($total)) ?>
                    mã

                </p>

            </div>

            <span class="rounded-lg bg-slate-100
                         px-3 py-2 text-xs font-medium
                         text-slate-600">

                Mới nhất trước

            </span>

        </div>

        <?php if ($itemCount === 0): ?>

            <!-- Empty state -->

            <div class="px-6 py-16 text-center">

                <div class="mx-auto flex h-16 w-16
                            items-center justify-center
                            rounded-full bg-blue-50
                            text-blue-600">

                    <?= $icon('ticket', 'h-8 w-8') ?>

                </div>

                <h3 class="mt-5 text-lg font-semibold
                           text-slate-900">

                    <?= $total === 0
                        ? 'Chưa có mã giảm giá'
                        : 'Không có mã giảm giá tại trang này' ?>

                </h3>

                <p class="mx-auto mt-2 max-w-sm
                          text-sm text-slate-500">

                    <?= $total === 0
                        ? 'Hãy tạo mã giảm giá đầu tiên để triển khai chương trình ưu đãi.'
                        : 'Hãy quay lại danh sách mã giảm giá.' ?>

                </p>

                <a
                    href="<?= $e(
                        $total === 0
                            ? $baseUrl . '/create'
                            : $baseUrl
                    ) ?>"
                    class="mt-6 inline-flex rounded-xl
                           bg-blue-600 px-5 py-3
                           text-sm font-semibold text-white
                           hover:bg-blue-700"
                >

                    <?= $total === 0
                        ? 'Tạo mã đầu tiên'
                        : 'Quay lại danh sách' ?>

                </a>

            </div>

        <?php else: ?>

            <!-- Coupon table -->

            <div
                class="overflow-x-auto"
                role="region"
                aria-label="Bảng mã giảm giá"
                tabindex="0"
            >

                <table class="w-full min-w-[1050px]
                              text-left text-sm">

                    <caption class="sr-only">

                        Danh sách mã giảm giá và trạng thái sử dụng

                    </caption>

                    <thead class="border-b border-slate-200
                                  bg-slate-50 text-xs uppercase
                                  tracking-wide text-slate-500">

                        <tr>

                            <th scope="col" class="px-5 py-4">
                                Mã giảm giá
                            </th>

                            <th scope="col" class="px-5 py-4">
                                Số tiền giảm
                            </th>

                            <th scope="col" class="px-5 py-4">
                                Lượt sử dụng
                            </th>

                            <th scope="col" class="px-5 py-4">
                                Hết hạn
                            </th>

                            <th scope="col" class="px-5 py-4">
                                Trạng thái
                            </th>

                            <th scope="col" class="px-5 py-4 text-right">
                                Thao tác
                            </th>

                        </tr>

                    </thead>

                    <tbody class="divide-y divide-slate-100">

                        <?php foreach ($coupons as $coupon): ?>

                            <?php

                            $id = (int) $coupon['id'];

                            $code = (string) $coupon['code'];

                            $discount = (int) $coupon['discount'];

                            $used = (int) $coupon['used_count'];

                            $limit = (int) $coupon['limit_count'];

                            $remaining = (int) $coupon['remaining_count'];

                            $active = (bool) $coupon['is_active'];

                            $expired = (bool) $coupon['is_expired'];

                            $available = (bool) $coupon['is_available'];

                            $percent = $limit > 0
                                ? min(
                                    100,
                                    max(
                                        0,
                                        (int) round($used / $limit * 100)
                                    )
                                )
                                : 0;

                            $canActivate = !$active
                                && !$expired
                                && $remaining > 0
                                && $discount > 0;

                            $couponUrl = $baseUrl . '/' . $id;

                            $editUrl = $couponUrl . '/edit';

                            $usagesUrl = $couponUrl . '/usages';

                            $statusAction = $couponUrl
                                . ($active
                                    ? '/deactivate'
                                    : '/activate');

                            $statusLabel = $active
                                ? 'Vô hiệu hóa'
                                : 'Kích hoạt';

                            $confirmMessage = $active
                                ? 'Bạn có chắc muốn vô hiệu hóa mã '
                                    . $code . '?'
                                : 'Bạn có chắc muốn kích hoạt mã '
                                    . $code . '?';

                            ?>

                            <tr class="align-top transition
                                       hover:bg-slate-50/70">

                                <!-- Coupon code -->

                                <td class="px-5 py-5">

                                    <a
                                        href="<?= $e($editUrl) ?>"
                                        class="break-all font-mono
                                               font-bold text-blue-700
                                               hover:underline"
                                    >

                                        <?= $e($code) ?>

                                    </a>

                                    <p class="mt-1 text-xs
                                              text-slate-400">

                                        ID: #<?= $e($id) ?>

                                    </p>

                                    <p class="mt-1 whitespace-nowrap
                                              text-xs text-slate-500">

                                        Tạo:
                                        <?= $e(
                                            $formatDate(
                                                $coupon['created_at']
                                            )
                                        ) ?>

                                    </p>

                                </td>

                                <!-- Discount -->

                                <td class="whitespace-nowrap px-5 py-5">

                                    <span class="font-semibold
                                                 tabular-nums
                                                 text-emerald-700">

                                        -<?= $e($money($discount)) ?>

                                    </span>

                                    <p class="mt-1 text-xs
                                              text-slate-400">

                                        Giảm cố định

                                    </p>

                                </td>

                                <!-- Usage quota -->

                                <td class="px-5 py-5">

                                    <div class="min-w-36 space-y-2">

                                        <div class="flex items-center
                                                    justify-between gap-3">

                                            <span class="font-medium
                                                         tabular-nums
                                                         text-slate-700">

                                                <?= $e(
                                                    $formatNumber($used)
                                                ) ?>

                                                /

                                                <?= $e(
                                                    $formatNumber($limit)
                                                ) ?>

                                            </span>

                                            <span class="text-xs
                                                         text-slate-500">

                                                <?= $e($percent) ?>%

                                            </span>

                                        </div>

                                        <div
                                            role="progressbar"
                                            aria-label="Tỷ lệ lượt sử dụng"
                                            aria-valuemin="0"
                                            aria-valuemax="100"
                                            aria-valuenow="<?= $e($percent) ?>"
                                            class="h-2 overflow-hidden
                                                   rounded-full bg-slate-100"
                                        >

                                            <div
                                                class="h-full rounded-full
                                                    <?= $remaining <= 0
                                                        ? 'bg-amber-500'
                                                        : 'bg-blue-600' ?>"
                                                style="width: <?= $e($percent) ?>%"
                                            ></div>

                                        </div>

                                        <p class="text-xs text-slate-500">

                                            Còn

                                            <?= $e(
                                                $formatNumber(
                                                    max(0, $remaining)
                                                )
                                            ) ?>

                                            lượt

                                        </p>

                                    </div>

                                </td>

                                <!-- Expiry -->

                                <td class="whitespace-nowrap px-5 py-5">

                                    <span class="<?= $expired
                                        ? 'font-medium text-red-600'
                                        : 'text-slate-700' ?>">

                                        <?= $e(
                                            $formatDate(
                                                $coupon['expires_at']
                                            )
                                        ) ?>

                                    </span>

                                    <?php if ($expired): ?>

                                        <p class="mt-1 text-xs
                                                  text-red-600">

                                            Đã hết hạn

                                        </p>

                                    <?php endif; ?>

                                </td>

                                <!-- Status -->

                                <td class="px-5 py-5">

                                    <div class="flex flex-col
                                                items-start gap-2">

                                        <?php if ($active): ?>

                                            <span class="inline-flex
                                                         whitespace-nowrap
                                                         rounded-full
                                                         bg-emerald-50
                                                         px-2.5 py-1
                                                         text-xs font-semibold
                                                         text-emerald-700">

                                                Đang kích hoạt

                                            </span>

                                        <?php else: ?>

                                            <span class="inline-flex
                                                         whitespace-nowrap
                                                         rounded-full
                                                         bg-slate-100
                                                         px-2.5 py-1
                                                         text-xs font-semibold
                                                         text-slate-600">

                                                Chưa bật / Đã tắt

                                            </span>

                                        <?php endif; ?>

                                        <?php if ($expired): ?>

                                            <span class="rounded-full
                                                         bg-red-50
                                                         px-2.5 py-1
                                                         text-xs font-medium
                                                         text-red-700">

                                                Hết hạn

                                            </span>

                                        <?php endif; ?>

                                        <?php if ($remaining <= 0): ?>

                                            <span class="rounded-full
                                                         bg-amber-50
                                                         px-2.5 py-1
                                                         text-xs font-medium
                                                         text-amber-700">

                                                Hết lượt

                                            </span>

                                        <?php endif; ?>

                                        <?php if ($discount <= 0): ?>

                                            <span class="rounded-full
                                                         bg-red-50
                                                         px-2.5 py-1
                                                         text-xs font-medium
                                                         text-red-700">

                                                Giá trị giảm bằng 0

                                            </span>

                                        <?php endif; ?>

                                        <?php if ($available && $discount > 0): ?>

                                            <span class="rounded-full
                                                         bg-blue-50
                                                         px-2.5 py-1
                                                         text-xs font-medium
                                                         text-blue-700">

                                                Khả dụng

                                            </span>

                                        <?php endif; ?>

                                    </div>

                                </td>

                                <!-- Actions -->

                                <td class="px-5 py-5">

                                    <div class="flex flex-wrap
                                                items-center
                                                justify-end gap-2">

                                        <!-- Edit -->

                                        <a
                                            href="<?= $e($editUrl) ?>"
                                            aria-label="Chỉnh sửa mã <?= $e($code) ?>"
                                            class="inline-flex items-center
                                                   gap-1.5 rounded-lg
                                                   border border-blue-200
                                                   px-3 py-2 text-xs
                                                   font-medium text-blue-700
                                                   hover:bg-blue-50"
                                        >

                                            <?= $icon('edit', 'h-4 w-4') ?>

                                            Sửa

                                        </a>

                                        <!-- Usage history -->

                                        <a
                                            href="<?= $e($usagesUrl) ?>"
                                            aria-label="Lịch sử mã <?= $e($code) ?>"
                                            class="inline-flex items-center
                                                   gap-1.5 rounded-lg
                                                   border border-slate-200
                                                   px-3 py-2 text-xs
                                                   font-medium text-slate-700
                                                   hover:bg-slate-100"
                                        >

                                            <?= $icon('history', 'h-4 w-4') ?>

                                            Lịch sử

                                        </a>

                                        <!-- Activate / Deactivate -->

                                        <?php if (
                                            ($active || $canActivate)
                                            && $csrfToken !== ''
                                        ): ?>

                                            <form
                                                method="POST"
                                                action="<?= $e($statusAction) ?>"
                                                data-coupon-confirm="<?= $e($confirmMessage) ?>"
                                            >

                                                <input
                                                    type="hidden"
                                                    name="_token"
                                                    value="<?= $e($csrfToken) ?>"
                                                >

                                                <button
                                                    type="submit"
                                                    class="rounded-lg border
                                                           px-3 py-2 text-xs
                                                           font-medium transition
                                                           disabled:cursor-not-allowed
                                                           disabled:opacity-50
                                                           <?= $active
                                                            ? 'border-red-200 text-red-700 hover:bg-red-50'
                                                            : 'border-emerald-200 text-emerald-700 hover:bg-emerald-50' ?>"
                                                >

                                                    <?= $e($statusLabel) ?>

                                                </button>

                                            </form>

                                        <?php else: ?>

                                            <button
                                                type="button"
                                                disabled
                                                class="cursor-not-allowed
                                                       rounded-lg border
                                                       border-slate-200
                                                       bg-slate-50 px-3 py-2
                                                       text-xs font-medium
                                                       text-slate-400"
                                            >

                                                <?= $csrfToken === ''
                                                    ? 'Thao tác không khả dụng'
                                                    : 'Không thể kích hoạt' ?>

                                            </button>

                                        <?php endif; ?>

                                    </div>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

            <!-- ==================================
                 11. Pagination
                 ================================== -->

            <div class="flex flex-col gap-4 border-t
                        border-slate-200 px-5 py-4
                        sm:flex-row sm:items-center
                        sm:justify-between">

                <p class="text-sm text-slate-500">

                    Hiển thị

                    <strong class="text-slate-700">

                        <?= $e($formatNumber($firstItem)) ?>

                        –

                        <?= $e($formatNumber($lastItem)) ?>

                    </strong>

                    trên

                    <strong class="text-slate-700">

                        <?= $e($formatNumber($total)) ?>

                    </strong>

                    mã giảm giá

                </p>

                <?php if ($totalPages > 1): ?>

                    <nav
                        aria-label="Phân trang mã giảm giá"
                        class="flex flex-wrap items-center gap-1"
                    >

                        <?php if ($pagination['has_previous'] ?? ($page > 1)): ?>

                            <a
                                href="<?= $e($pageUrl($page - 1)) ?>"
                                class="rounded-lg border
                                       border-slate-200 px-3 py-2
                                       text-sm text-slate-600
                                       hover:bg-slate-50"
                            >

                                Trước

                            </a>

                        <?php endif; ?>

                        <?php if ($startPage > 1): ?>

                            <a
                                href="<?= $e($pageUrl(1)) ?>"
                                class="rounded-lg border
                                       border-slate-200 px-3 py-2
                                       text-sm text-slate-600
                                       hover:bg-slate-50"
                            >

                                1

                            </a>

                            <?php if ($startPage > 2): ?>

                                <span class="px-1 text-slate-400">
                                    …
                                </span>

                            <?php endif; ?>

                        <?php endif; ?>

                        <?php for ($i = $startPage; $i <= $endPage; $i++): ?>

                            <?php if ($i === $page): ?>

                                <span
                                    aria-current="page"
                                    class="rounded-lg bg-blue-600
                                           px-3 py-2 text-sm
                                           font-semibold text-white"
                                >

                                    <?= $e($i) ?>

                                </span>

                            <?php else: ?>

                                <a
                                    href="<?= $e($pageUrl($i)) ?>"
                                    class="rounded-lg border
                                           border-slate-200 px-3 py-2
                                           text-sm text-slate-600
                                           hover:bg-slate-50"
                                >

                                    <?= $e($i) ?>

                                </a>

                            <?php endif; ?>

                        <?php endfor; ?>

                        <?php if ($endPage < $totalPages): ?>

                            <?php if ($endPage < $totalPages - 1): ?>

                                <span class="px-1 text-slate-400">
                                    …
                                </span>

                            <?php endif; ?>

                            <a
                                href="<?= $e($pageUrl($totalPages)) ?>"
                                class="rounded-lg border
                                       border-slate-200 px-3 py-2
                                       text-sm text-slate-600
                                       hover:bg-slate-50"
                            >

                                <?= $e($totalPages) ?>

                            </a>

                        <?php endif; ?>

                        <?php if ($pagination['has_next'] ?? ($page < $totalPages)): ?>

                            <a
                                href="<?= $e($pageUrl($page + 1)) ?>"
                                class="rounded-lg border
                                       border-slate-200 px-3 py-2
                                       text-sm text-slate-600
                                       hover:bg-slate-50"
                            >

                                Sau

                            </a>

                        <?php endif; ?>

                    </nav>

                <?php endif; ?>

            </div>

        <?php endif; ?>

    </section>

</section>

<!-- ==============================================
     12. Confirmation and duplicate submission
     ============================================== -->

<script>
(() => {
    'use strict';

    const forms = document.querySelectorAll(
        '#admin-coupon-index form[data-coupon-confirm]'
    );

    let submitting = false;

    forms.forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (submitting) {
                event.preventDefault();
                return;
            }

            const message = form.dataset.couponConfirm;

            if (message && !window.confirm(message)) {
                event.preventDefault();
                return;
            }

            submitting = true;

            forms.forEach((otherForm) => {
                const button = otherForm.querySelector(
                    'button[type="submit"]'
                );

                if (button) {
                    button.disabled = true;
                }
            });
        });
    });

    window.addEventListener('pageshow', () => {
        submitting = false;

        forms.forEach((form) => {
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
