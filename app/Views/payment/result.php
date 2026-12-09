<?php

declare(strict_types=1);

use App\Core\View;

/*
|--------------------------------------------------------------------------
| 01. View Data
|--------------------------------------------------------------------------
*/

/** @var int $orderId */
/** @var int $amount */
/** @var string $orderStatus */
/** @var string $paymentStatus */
/** @var string $displayStatus */
/** @var string $message */

$orderId = (int) ($orderId ?? 0);
$amount = (int) ($amount ?? 0);

$orderStatus = $orderStatus ?? '';
$paymentStatus = $paymentStatus ?? '';
$displayStatus = $displayStatus ?? 'unknown';

$message = $message
    ?? 'Chưa thể xác nhận kết quả thanh toán.';

/*
|--------------------------------------------------------------------------
| 02. Normalize Display Status
|--------------------------------------------------------------------------
*/

if (!in_array(
    $displayStatus,
    ['paid', 'pending', 'review', 'failed', 'unknown'],
    true
)) {
    $displayStatus = 'unknown';
}

/*
|--------------------------------------------------------------------------
| 03. Display Configuration
|--------------------------------------------------------------------------
*/

$config = match ($displayStatus) {

    'paid' => [
        'title' => 'Thanh toán thành công!',
        'iconClass' => 'bg-emerald-100 text-emerald-700',
        'label' => 'Đã xác nhận',
        'icon' => 'check-circle',
    ],

    'pending' => [
        'title' => 'Đang xác nhận thanh toán',
        'iconClass' => 'bg-amber-100 text-amber-700',
        'label' => 'Đang chờ xác nhận',
        'icon' => 'clock',
    ],

    'review' => [
        'title' => 'Giao dịch cần đối soát',
        'iconClass' => 'bg-orange-100 text-orange-700',
        'label' => 'Cần kiểm tra',
        'icon' => 'alert-circle',
    ],

    'failed' => [
        'title' => 'Giao dịch không thành công',
        'iconClass' => 'bg-red-100 text-red-700',
        'label' => 'Thất bại',
        'icon' => 'x-circle',
    ],

    default => [
        'title' => 'Chưa xác định kết quả',
        'iconClass' => 'bg-slate-100 text-slate-700',
        'label' => 'Chưa xác định',
        'icon' => 'info',
    ],
};

/*
|--------------------------------------------------------------------------
| 04. Order Status
|--------------------------------------------------------------------------
*/

$orderLabel = match ($orderStatus) {
    'pending' => 'Chờ xác nhận',
    'confirmed' => 'Đã xác nhận',
    'shipping' => 'Đang giao hàng',
    'completed' => 'Hoàn thành',
    'cancelled' => 'Đã hủy',
    default => 'Chưa xác định',
};

$orderClass = match ($orderStatus) {
    'pending' => 'bg-amber-100 text-amber-700',
    'confirmed' => 'bg-blue-100 text-blue-700',
    'shipping' => 'bg-indigo-100 text-indigo-700',
    'completed' => 'bg-emerald-100 text-emerald-700',
    'cancelled' => 'bg-red-100 text-red-700',
    default => 'bg-slate-100 text-slate-700',
};

/*
|--------------------------------------------------------------------------
| 05. Payment Status
|--------------------------------------------------------------------------
*/

$paymentLabel = match ($paymentStatus) {
    'pending' => 'Chưa ghi nhận thanh toán',
    'paid' => 'Đã thanh toán',
    'failed' => 'Thanh toán thất bại',
    'cancelled' => 'Đã hủy thanh toán',
    default => 'Chưa xác định',
};

$paymentClass = match ($paymentStatus) {
    'pending' => 'bg-amber-100 text-amber-700',
    'paid' => 'bg-emerald-100 text-emerald-700',
    'failed', 'cancelled' => 'bg-red-100 text-red-700',
    default => 'bg-slate-100 text-slate-700',
};

/*
|--------------------------------------------------------------------------
| 06. Transaction Notice
|--------------------------------------------------------------------------
*/

$notice = match ($displayStatus) {

    'pending' => [
        'title' => 'Không thanh toán lại lúc này.',
        'message' =>
            'Hệ thống đang chờ xác nhận từ VNPay. '
            . 'Vui lòng kiểm tra trạng thái đơn hàng '
            . 'trước khi thực hiện giao dịch khác.',
        'class' =>
            'border-amber-200 bg-amber-50 text-amber-800',
        'icon' => 'clock',
    ],

    'review' => [
        'title' => 'Giao dịch cần được đối soát.',
        'message' =>
            'Vui lòng không thanh toán lại. '
            . 'Hãy kiểm tra đơn hàng và liên hệ '
            . 'bộ phận hỗ trợ để được xử lý.',
        'class' =>
            'border-orange-200 bg-orange-50 text-orange-800',
        'icon' => 'alert-circle',
    ],

    'failed' => [
        'title' => 'Kiểm tra trạng thái đơn hàng.',
        'message' =>
            'Kết quả của giao dịch này không thành công. '
            . 'Vui lòng kiểm tra trạng thái thanh toán '
            . 'trước khi thực hiện thao tác tiếp theo.',
        'class' =>
            'border-red-200 bg-red-50 text-red-800',
        'icon' => 'alert-circle',
    ],

    'unknown' => [
        'title' => 'Chưa thể xác nhận giao dịch.',
        'message' =>
            'Không thanh toán lại khi chưa xác định '
            . 'được trạng thái đơn hàng hiện tại.',
        'class' =>
            'border-amber-200 bg-amber-50 text-amber-800',
        'icon' => 'info',
    ],

    default => null,
};

/*
|--------------------------------------------------------------------------
| 07. Navigation
|--------------------------------------------------------------------------
*/

$detailUrl = null;

$detailLabel = 'Kiểm tra trạng thái đơn hàng';

if ($orderId > 0) {

    if ($displayStatus === 'paid') {

        $detailUrl = '/checkout/success/' . $orderId;

        $detailLabel = 'Xem thông tin đơn hàng';

    } else {

        $detailUrl = '/orders/' . $orderId;

    }
}

/*
|--------------------------------------------------------------------------
| 08. View Helpers
|--------------------------------------------------------------------------
*/

$e = static fn (mixed $value): string =>
    View::escape($value);

$money = static function (int $value): string {

    return preg_replace(
        '/\B(?=(\d{3})+(?!\d))/',
        '.',
        (string) $value
    ) . ' ₫';

};

/*
|--------------------------------------------------------------------------
| 09. SVG Icons
|--------------------------------------------------------------------------
*/

$icon = static function (
    string $name,
    string $size = 'h-5 w-5'
): string {

    $paths = [

        'check-circle' =>
            '<circle cx="12" cy="12" r="9"/>'
            . '<path d="m8 12 3 3 5-6"/>',

        'x-circle' =>
            '<circle cx="12" cy="12" r="9"/>'
            . '<path d="m9 9 6 6m0-6-6 6"/>',

        'clock' =>
            '<circle cx="12" cy="12" r="9"/>'
            . '<path d="M12 7v5l3 2"/>',

        'alert-circle' =>
            '<circle cx="12" cy="12" r="9"/>'
            . '<path d="M12 7v6m0 3h.01"/>',

        'info' =>
            '<circle cx="12" cy="12" r="9"/>'
            . '<path d="M12 11v5m0-8h.01"/>',

        'card' =>
            '<rect x="2" y="4" width="20" height="16" rx="3"/>'
            . '<path d="M2 9h20M6 15h4"/>',

        'box' =>
            '<path d="m12 2 10 5v10l-10 5-10-5V7Z"/>'
            . '<path d="m2 7 10 5 10-5M12 12v10"/>',

        'list' =>
            '<path d="M9 6h12M9 12h12M9 18h12"/>'
            . '<path d="M3 6h.01M3 12h.01M3 18h.01"/>',

        'arrow-right' =>
            '<path d="m12 5 7 7-7 7M5 12h14"/>',

        'chevron-right' =>
            '<path d="m9 18 6-6-6-6"/>',

        'shield' =>
            '<path d="m12 22 7-4V5l-7-3-7 3v13Z"/>'
            . '<path d="m9 12 2 2 4-4"/>',

        'receipt' =>
            '<path d="M5 3h14v18l-3-2-4 2-4-2-3 2Z"/>'
            . '<path d="M9 8h6M9 12h6M9 16h3"/>',

    ];

    return '<svg xmlns="http://www.w3.org/2000/svg"'
        . ' viewBox="0 0 24 24"'
        . ' fill="none"'
        . ' stroke="currentColor"'
        . ' stroke-width="1.8"'
        . ' stroke-linecap="round"'
        . ' stroke-linejoin="round"'
        . ' class="'
        . View::escape($size)
        . ' shrink-0"'
        . ' aria-hidden="true">'
        . ($paths[$name] ?? '')
        . '</svg>';

};

?>

<style>
    #payment-result-page {
        min-width: 0;
    }

    #payment-result-page .payment-wrap {
        min-width: 0;
        overflow-wrap: anywhere;
    }

    #payment-result-page .payment-money {
        min-width: 0;
        overflow-wrap: anywhere;
        font-variant-numeric: tabular-nums;
    }

    #payment-result-page a:focus-visible {
        outline: 2px solid #2563eb;
        outline-offset: 3px;
    }

    @media (prefers-reduced-motion: reduce) {
        #payment-result-page *,
        #payment-result-page *::before,
        #payment-result-page *::after {
            animation-duration: 0.01ms !important;
            transition-duration: 0.01ms !important;
        }
    }
</style>

<div
    id="payment-result-page"
    class="mx-auto w-full max-w-3xl space-y-4 px-3 py-4 sm:space-y-6 sm:px-6 sm:py-8 lg:px-8 lg:py-10"
>

    <!-- Breadcrumb -->

    <nav
        aria-label="Đường dẫn"
        class="flex min-w-0 flex-wrap items-center gap-x-1 text-sm text-slate-500 sm:gap-x-2"
    >

        <a
            href="/"
            class="inline-flex min-h-11 items-center hover:text-blue-600"
        >
            Trang chủ
        </a>

        <?= $icon(
            'chevron-right',
            'h-4 w-4 text-slate-400'
        ) ?>

        <a
            href="/orders"
            class="inline-flex min-h-11 items-center hover:text-blue-600"
        >
            Đơn hàng
        </a>

        <?= $icon(
            'chevron-right',
            'h-4 w-4 text-slate-400'
        ) ?>

        <span
            aria-current="page"
            class="payment-wrap font-medium text-slate-900"
        >
            Kết quả thanh toán
        </span>

    </nav>

    <!-- Payment Result Card -->

    <section
        aria-labelledby="payment-result-title"
        class="min-w-0 rounded-2xl border border-slate-200 bg-white shadow-sm"
    >

        <!-- Result Header -->

        <div class="min-w-0 px-3 py-6 text-center sm:px-8 sm:py-10">

            <div class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-full sm:mb-5 sm:h-24 sm:w-24 <?= $e($config['iconClass']) ?>">

                <?= $icon(
                    $config['icon'],
                    'h-9 w-9 sm:h-12 sm:w-12'
                ) ?>

            </div>

            <h1
                id="payment-result-title"
                class="payment-wrap text-xl font-bold tracking-tight text-slate-900 sm:text-3xl"
            >

                <?= $e($config['title']) ?>

            </h1>

            <p class="payment-wrap mx-auto mt-3 max-w-lg text-sm leading-relaxed text-slate-500 sm:text-base">

                <?= $e($message) ?>

            </p>

            <div class="mt-5 flex min-w-0 flex-wrap items-center justify-center gap-2">

                <span class="inline-flex max-w-full items-center gap-2 rounded-full bg-blue-50 px-3 py-2 text-xs font-bold text-blue-700 sm:px-4">

                    <?= $icon(
                        'card',
                        'h-4 w-4'
                    ) ?>

                    <span class="payment-wrap">
                        VNPay Sandbox
                    </span>

                </span>

                <?php if ($orderId > 0): ?>

                    <span class="payment-wrap inline-block max-w-full rounded-full bg-slate-100 px-3 py-2 text-xs font-semibold text-slate-700 sm:px-4">

                        Đơn hàng #<?= $e($orderId) ?>

                    </span>

                <?php endif; ?>

            </div>

        </div>

        <!-- Transaction Details -->

        <div
            id="payment-result-details"
            class="min-w-0 border-t border-slate-200 p-3 sm:p-8"
        >

            <div class="mb-5 flex min-w-0 items-center gap-3">

                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-600 sm:h-12 sm:w-12">

                    <?= $icon('receipt') ?>

                </span>

                <h2 class="payment-wrap text-base font-bold text-slate-900 sm:text-lg">

                    Thông tin giao dịch

                </h2>

            </div>

            <dl class="min-w-0 divide-y divide-slate-100 text-sm">

                <!-- Order ID -->

                <div class="grid min-w-0 gap-1 py-3 first:pt-0 sm:grid-cols-[minmax(0,1fr)_minmax(0,1.3fr)] sm:items-center sm:gap-4">

                    <dt class="text-slate-500">
                        Mã đơn hàng
                    </dt>

                    <dd class="payment-wrap font-semibold text-slate-900 sm:text-right">

                        <?= $orderId > 0
                            ? '#' . $e($orderId)
                            : 'Chưa xác định' ?>

                    </dd>

                </div>

                <!-- Payment Method -->

                <div class="grid min-w-0 gap-1 py-3 sm:grid-cols-[minmax(0,1fr)_minmax(0,1.3fr)] sm:items-center sm:gap-4">

                    <dt class="text-slate-500">
                        Phương thức thanh toán
                    </dt>

                    <dd class="payment-wrap font-semibold text-slate-900 sm:text-right">

                        VNPay

                    </dd>

                </div>

                <!-- Gateway Display Status -->

                <div class="grid min-w-0 gap-2 py-3 sm:grid-cols-[minmax(0,1fr)_minmax(0,1.3fr)] sm:items-center sm:gap-4">

                    <dt class="text-slate-500">
                        Kết quả giao dịch
                    </dt>

                    <dd class="min-w-0 sm:text-right">

                        <span
                            id="payment-display-status"
                            class="payment-wrap inline-block max-w-full rounded-full px-3 py-1.5 text-xs font-semibold <?= $e($config['iconClass']) ?>"
                        >

                            <?= $e($config['label']) ?>

                        </span>

                    </dd>

                </div>

                <!-- Payment Status -->

                <div class="grid min-w-0 gap-2 py-3 sm:grid-cols-[minmax(0,1fr)_minmax(0,1.3fr)] sm:items-center sm:gap-4">

                    <dt class="text-slate-500">
                        Trạng thái thanh toán
                    </dt>

                    <dd class="min-w-0 sm:text-right">

                        <span
                            id="payment-result-payment-status"
                            class="payment-wrap inline-block max-w-full rounded-full px-3 py-1.5 text-xs font-semibold <?= $e($paymentClass) ?>"
                        >

                            <?= $e($paymentLabel) ?>

                        </span>

                    </dd>

                </div>

                <!-- Order Status -->

                <div class="grid min-w-0 gap-2 py-3 sm:grid-cols-[minmax(0,1fr)_minmax(0,1.3fr)] sm:items-center sm:gap-4">

                    <dt class="text-slate-500">
                        Trạng thái đơn hàng
                    </dt>

                    <dd class="min-w-0 sm:text-right">

                        <span
                            id="payment-result-order-status"
                            class="payment-wrap inline-block max-w-full rounded-full px-3 py-1.5 text-xs font-semibold <?= $e($orderClass) ?>"
                        >

                            <?= $e($orderLabel) ?>

                        </span>

                    </dd>

                </div>

            </dl>

            <!-- Transaction Amount -->

            <div class="mt-4 grid min-w-0 gap-2 rounded-xl border border-blue-100 bg-blue-50 p-3 sm:grid-cols-[minmax(0,1fr)_minmax(0,1.4fr)] sm:items-center sm:gap-4 sm:p-5">

                <span class="payment-wrap text-sm font-semibold text-slate-700 sm:text-base">

                    Giá trị giao dịch

                </span>

                <span
                    id="payment-result-amount"
                    class="payment-money text-right text-2xl font-bold text-blue-700 sm:text-3xl"
                >

                    <?= $e($money($amount)) ?>

                </span>

            </div>

        </div>

        <!-- Transaction Notice -->

        <?php if ($notice !== null): ?>

            <div
                id="payment-result-notice"
                class="mx-3 mb-5 min-w-0 rounded-xl border p-3 sm:mx-8 sm:mb-6 sm:p-4 <?= $e($notice['class']) ?>"
            >

                <div class="flex min-w-0 items-start gap-3">

                    <?= $icon($notice['icon']) ?>

                    <div class="min-w-0 text-sm leading-relaxed">

                        <p class="payment-wrap font-bold">

                            <?= $e($notice['title']) ?>

                        </p>

                        <p class="payment-wrap mt-1">

                            <?= $e($notice['message']) ?>

                        </p>

                    </div>

                </div>

            </div>

        <?php endif; ?>

        <!-- Navigation -->

        <nav
            aria-label="Thao tác sau thanh toán"
            class="min-w-0 space-y-3 rounded-b-2xl border-t border-slate-200 bg-slate-50 p-3 sm:p-8"
        >

            <?php if ($detailUrl !== null): ?>

                <a
                    id="payment-result-order-link"
                    href="<?= $e($detailUrl) ?>"
                    class="flex min-h-12 w-full items-center justify-center gap-2 rounded-xl bg-blue-600 px-3 py-3.5 text-center text-sm font-semibold text-white transition-colors hover:bg-blue-700 sm:text-base"
                >

                    <?= $icon('box') ?>

                    <span class="payment-wrap">

                        <?= $e($detailLabel) ?>

                    </span>

                </a>

            <?php endif; ?>

            <div class="grid min-w-0 gap-3 sm:grid-cols-2">

                <a
                    href="/orders"
                    class="flex min-h-11 w-full items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-3 py-3 text-center text-sm font-semibold text-slate-700 transition-colors hover:bg-slate-100"
                >

                    <?= $icon('list') ?>

                    <span class="payment-wrap">
                        Đơn hàng của tôi
                    </span>

                </a>

                <a
                    href="/products"
                    class="flex min-h-11 w-full items-center justify-center gap-2 rounded-xl border border-blue-200 bg-white px-3 py-3 text-center text-sm font-semibold text-blue-600 transition-colors hover:bg-blue-50"
                >

                    <span class="payment-wrap">
                        Tiếp tục mua sắm
                    </span>

                    <?= $icon('arrow-right') ?>

                </a>

            </div>

        </nav>

    </section>

    <!-- Sandbox Information -->

    <section class="flex min-w-0 items-start gap-3 rounded-xl border border-slate-200 bg-white p-3 sm:p-4">

        <span class="shrink-0 text-blue-600">

            <?= $icon('shield') ?>

        </span>

        <div class="min-w-0">

            <h2 class="payment-wrap text-sm font-semibold text-slate-900">

                Thông tin thanh toán

            </h2>

            <p class="payment-wrap mt-1 text-xs leading-relaxed text-slate-500">

                Đây là môi trường thanh toán thử nghiệm
                VNPay Sandbox. Trạng thái thanh toán được
                hiển thị dựa trên kết quả đã được hệ thống
                xử lý và xác minh.

            </p>

        </div>

    </section>

</div>
