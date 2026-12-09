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
| 02. Display Configuration
|--------------------------------------------------------------------------
*/

$config = match ($displayStatus) {
    'paid' => [
        'title' => 'Thanh toán thành công!',
        'iconClass' => 'bg-emerald-100 text-emerald-600',
        'label' => 'Đã xác nhận',
    ],

    'pending' => [
        'title' => 'Đang xác nhận thanh toán',
        'iconClass' => 'bg-amber-100 text-amber-600',
        'label' => 'Đang chờ xác nhận',
    ],

    'review' => [
        'title' => 'Giao dịch cần đối soát',
        'iconClass' => 'bg-amber-100 text-amber-600',
        'label' => 'Cần kiểm tra',
    ],

    'failed' => [
        'title' => 'Giao dịch không thành công',
        'iconClass' => 'bg-red-100 text-red-600',
        'label' => 'Thất bại',
    ],

    default => [
        'title' => 'Chưa xác định kết quả',
        'iconClass' => 'bg-slate-100 text-slate-600',
        'label' => 'Chưa xác định',
    ],
};

$orderLabel = match ($orderStatus) {
    'pending' => 'Chờ xác nhận',
    'confirmed' => 'Đã xác nhận',
    'shipping' => 'Đang giao hàng',
    'completed' => 'Hoàn thành',
    'cancelled' => 'Đã hủy',
    default => 'Chưa xác định',
};

$paymentLabel = match ($paymentStatus) {
    'pending' => 'Chưa ghi nhận thanh toán',
    'paid' => 'Đã thanh toán',
    'failed' => 'Thanh toán thất bại',
    'cancelled' => 'Đã hủy thanh toán',
    default => 'Chưa xác định',
};

$e = static fn (mixed $value): string =>
    View::escape($value);

$money = static fn (int $value): string =>
    number_format($value, 0, ',', '.') . ' ₫';

?>

<div class="mx-auto max-w-2xl space-y-6 py-4 sm:py-8">

    <!-- Breadcrumb -->
    <nav
        aria-label="Đường dẫn"
        class="flex flex-wrap items-center gap-2 text-sm text-slate-500"
    >
        <a href="/" class="hover:text-blue-600">
            Trang chủ
        </a>

        <span>/</span>

        <a href="/orders" class="hover:text-blue-600">
            Đơn hàng
        </a>

        <span>/</span>

        <span
            aria-current="page"
            class="font-medium text-slate-900"
        >
            Kết quả thanh toán
        </span>
    </nav>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

        <!-- Result header -->
        <div class="p-6 text-center sm:p-10">

            <div class="mx-auto mb-5 flex h-20 w-20 items-center justify-center rounded-full <?= $e($config['iconClass']) ?>">

                <svg
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.8"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    class="h-11 w-11"
                    aria-hidden="true"
                >

                    <circle cx="12" cy="12" r="9"/>

                    <?php if ($displayStatus === 'paid'): ?>

                        <path d="m8 12 3 3 5-6"/>

                    <?php elseif ($displayStatus === 'failed'): ?>

                        <path d="m9 9 6 6m0-6-6 6"/>

                    <?php elseif ($displayStatus === 'pending'): ?>

                        <path d="M12 7v5l3 2"/>

                    <?php else: ?>

                        <path d="M12 7v6m0 3h.01"/>

                    <?php endif; ?>

                </svg>

            </div>

            <h1
                id="payment-result-title"
                class="text-2xl font-bold text-slate-900 sm:text-3xl"
            >
                <?= $e($config['title']) ?>
            </h1>

            <p class="mx-auto mt-3 max-w-lg break-words text-sm leading-relaxed text-slate-500">

                <?= $e($message) ?>

            </p>

            <span class="mt-5 inline-block rounded-full bg-blue-50 px-4 py-2 text-xs font-bold text-blue-700">
                VNPay Sandbox
            </span>

        </div>

        <!-- Transaction details -->
        <div
            id="payment-result-details"
            class="border-t border-slate-200 p-6 sm:p-8"
        >

            <h2 class="mb-5 text-lg font-bold text-slate-900">
                Thông tin giao dịch
            </h2>

            <dl class="space-y-5 text-sm">

                <div class="flex justify-between gap-4">

                    <dt class="text-slate-500">
                        Mã đơn hàng
                    </dt>

                    <dd class="font-semibold">
                        #<?= $e($orderId) ?>
                    </dd>

                </div>

                <div class="flex justify-between gap-4">

                    <dt class="text-slate-500">
                        Phương thức
                    </dt>

                    <dd class="font-semibold">
                        VNPay
                    </dd>

                </div>

                <div class="flex items-center justify-between gap-4">

                    <dt class="text-slate-500">
                        Kết quả giao dịch
                    </dt>

                    <dd
                        id="payment-display-status"
                        class="rounded-full px-3 py-1.5 text-right text-xs font-semibold <?= $e($config['iconClass']) ?>"
                    >
                        <?= $e($config['label']) ?>
                    </dd>

                </div>

                <div class="flex justify-between gap-4">

                    <dt class="text-slate-500">
                        Trạng thái thanh toán
                    </dt>

                    <dd class="text-right font-medium">
                        <?= $e($paymentLabel) ?>
                    </dd>

                </div>

                <div class="flex justify-between gap-4">

                    <dt class="text-slate-500">
                        Trạng thái đơn hàng
                    </dt>

                    <dd class="text-right font-medium">
                        <?= $e($orderLabel) ?>
                    </dd>

                </div>

            </dl>

            <div class="mt-6 flex items-start justify-between gap-4 border-t border-slate-200 pt-5">

                <span class="font-bold text-slate-900">
                    Giá trị giao dịch
                </span>

                <span
                    id="payment-result-amount"
                    class="break-all text-right text-xl font-bold text-blue-600 sm:text-2xl"
                >
                    <?= $e($money($amount)) ?>
                </span>

            </div>

        </div>

        <!-- Important notices -->
        <?php if (in_array(
            $displayStatus,
            ['pending', 'review', 'unknown'],
            true
        )): ?>

            <div class="mx-6 mb-6 rounded-xl border border-amber-200 bg-amber-50 p-4 sm:mx-8">

                <div class="flex items-start gap-3">

                    <svg
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.8"
                        class="mt-0.5 h-5 w-5 shrink-0 text-amber-600"
                        aria-hidden="true"
                    >
                        <path d="M12 3 2 21h20L12 3Z"/>
                        <path d="M12 9v4m0 3h.01"/>
                    </svg>

                    <div class="text-sm leading-relaxed text-amber-800">

                        <p class="font-bold">
                            Không thanh toán lại lúc này.
                        </p>

                        <p class="mt-1">
                            Vui lòng kiểm tra trạng thái đơn hàng
                            trước khi thực hiện giao dịch khác.
                        </p>

                    </div>

                </div>

            </div>

        <?php endif; ?>

        <!-- Navigation -->
        <div class="space-y-3 border-t border-slate-200 bg-slate-50 p-6 sm:p-8">

            <?php if ($orderId > 0): ?>

                <?php if ($displayStatus === 'paid'): ?>

                    <a
                        href="/checkout/success/<?= $e($orderId) ?>"
                        class="block rounded-xl bg-blue-600 px-4 py-3.5 text-center text-sm font-semibold text-white hover:bg-blue-700"
                    >
                        Xem thông tin đơn hàng
                    </a>

                <?php else: ?>

                    <a
                        href="/orders/<?= $e($orderId) ?>"
                        class="block rounded-xl bg-blue-600 px-4 py-3.5 text-center text-sm font-semibold text-white hover:bg-blue-700"
                    >
                        Kiểm tra trạng thái đơn hàng
                    </a>

                <?php endif; ?>

            <?php endif; ?>

            <a
                href="/orders"
                class="block rounded-xl border border-slate-200 bg-white px-4 py-3 text-center text-sm font-semibold text-slate-700 hover:bg-slate-100"
            >
                Đơn hàng của tôi
            </a>

            <a
                href="/products"
                class="block rounded-xl px-4 py-3 text-center text-sm font-semibold text-blue-600 hover:bg-blue-50"
            >
                Tiếp tục mua sắm
            </a>

        </div>

    </section>

    <p class="text-center text-xs leading-relaxed text-slate-500">
        Đây là môi trường thanh toán thử nghiệm VNPay Sandbox.
    </p>

</div>
