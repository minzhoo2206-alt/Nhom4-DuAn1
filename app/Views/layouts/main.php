<?php

declare(strict_types=1);

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Session;
use App\Core\View;
use App\Models\User;

/*
|--------------------------------------------------------------------------
| Layout Configuration
|--------------------------------------------------------------------------
*/

$layoutTitle = $title ?? 'Trang chủ';

if (!is_string($layoutTitle)) {
    $layoutTitle = 'Trang chủ';
}

$layoutAppName = $_ENV['APP_NAME'] ?? 'PhoneStore';

if (!is_string($layoutAppName) || trim($layoutAppName) === '') {
    $layoutAppName = 'PhoneStore';
}

/*
|--------------------------------------------------------------------------
| Authentication
|--------------------------------------------------------------------------
*/

$layoutUser = Session::isStarted()
    ? Auth::user()
    : null;

$layoutIsGuest = $layoutUser === null;

$layoutIsAdmin = $layoutUser !== null
    && (int) ($layoutUser['role_id'] ?? 0) === User::ROLE_ADMIN;

$layoutIsCustomer = $layoutUser !== null
    && (int) ($layoutUser['role_id'] ?? 0) === User::ROLE_CUSTOMER;

/*
|--------------------------------------------------------------------------
| Current Route
|--------------------------------------------------------------------------
*/

$layoutPath = parse_url(
    $_SERVER['REQUEST_URI'] ?? '/',
    PHP_URL_PATH
);

$layoutPath = is_string($layoutPath)
    ? rtrim($layoutPath, '/')
    : '/';

$layoutPath = $layoutPath === ''
    ? '/'
    : $layoutPath;

$layoutIsActive = static function (
    string $path
) use ($layoutPath): bool {
    if ($path === '/') {
        return $layoutPath === '/';
    }

    return $layoutPath === $path
        || str_starts_with(
            $layoutPath,
            $path . '/'
        );
};

/*
|--------------------------------------------------------------------------
| Search Keyword
|--------------------------------------------------------------------------
*/

$layoutKeyword = $_GET['keyword'] ?? '';

if (!is_string($layoutKeyword)) {
    $layoutKeyword = '';
}

$layoutKeyword = mb_substr(
    trim($layoutKeyword),
    0,
    200,
    'UTF-8'
);

/*
|--------------------------------------------------------------------------
| Navigation
|--------------------------------------------------------------------------
*/

$layoutNavigation = [
    [
        'label' => 'Trang chủ',
        'url' => '/',
    ],
    [
        'label' => 'Điện thoại',
        'url' => '/products',
    ],
];

if ($layoutIsGuest || $layoutIsCustomer) {
    $layoutNavigation[] = [
        'label' => 'Giỏ hàng',
        'url' => '/cart',
    ];
}

if ($layoutIsCustomer) {
    $layoutNavigation[] = [
        'label' => 'Đơn hàng của tôi',
        'url' => '/orders',
    ];

    $layoutNavigation[] = [
        'label' => 'Địa chỉ nhận hàng',
        'url' => '/addresses',
    ];
}

if ($layoutIsAdmin) {
    $layoutNavigation[] = [
        'label' => 'Quản trị',
        'url' => '/admin',
    ];
}

/*
|--------------------------------------------------------------------------
| Flash Messages
|--------------------------------------------------------------------------
|
| Prefer messages supplied by the controller.
| Read session flash only when the controller has not supplied a message.
|
*/

$layoutMessages = [];

$layoutFlashTypes = [
    'success' => [
        'value' => $success ?? null,
        'class' => 'border-green-200 bg-green-50 text-green-800',
        'label' => 'Thành công',
        'role' => 'status',
    ],
    'error' => [
        'value' => $error ?? null,
        'class' => 'border-red-200 bg-red-50 text-red-800',
        'label' => 'Thông báo lỗi',
        'role' => 'alert',
    ],
    'warning' => [
        'value' => $warning ?? null,
        'class' => 'border-amber-200 bg-amber-50 text-amber-800',
        'label' => 'Lưu ý',
        'role' => 'alert',
    ],
];

foreach ($layoutFlashTypes as $layoutType => $layoutFlash) {
    $layoutMessage = $layoutFlash['value'];

    if (
        $layoutMessage === null
        && Session::isStarted()
    ) {
        $layoutMessage = Session::getFlash(
            $layoutType
        );
    }

    if (
        !is_string($layoutMessage)
        || trim($layoutMessage) === ''
    ) {
        continue;
    }

    $layoutMessages[] = [
        'message' => $layoutMessage,
        'class' => $layoutFlash['class'],
        'label' => $layoutFlash['label'],
        'role' => $layoutFlash['role'],
    ];
}

/*
|--------------------------------------------------------------------------
| SVG Icons
|--------------------------------------------------------------------------
|
| All SVG paths are predefined.
| Never insert user-supplied SVG markup.
|
*/

$layoutIcons = [
    'phone' => '<rect x="5" y="2" width="14" height="20" rx="3"/><path d="M12 18h.01"/>',

    'search' => '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/>',

    'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21v-2a8 8 0 0 1 16 0v2"/>',

    'cart' => '<circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.7 13.4a2 2 0 0 0 2 1.6h9.7a2 2 0 0 0 2-1.6L23 6H6"/>',

    'menu' => '<path d="M4 6h16M4 12h16M4 18h16"/>',

    'close' => '<path d="m18 6-12 12M6 6l12 12"/>',

    'logout' => '<path d="M10 17l5-5-5-5M15 12H3M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/>',

    'shield' => '<path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11Z"/><path d="m9 12 2 2 4-4"/>',

    'box' => '<path d="M21 8v8a2 2 0 0 1-1 1.73l-7 4a2 2 0 0 1-2 0l-7-4A2 2 0 0 1 3 16V8a2 2 0 0 1 1-1.73l7-4a2 2 0 0 1 2 0l7 4A2 2 0 0 1 21 8Z"/><path d="m3.3 7 8.7 5 8.7-5M12 22V12"/>',

    'arrow-up' => '<path d="m6 12 6-6 6 6M12 6v14"/>',

    'check' => '<path d="m5 12 4 4L19 6"/>',

    'info' => '<circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/>',
];

$layoutIcon = static function (
    string $name,
    string $class = 'h-5 w-5'
) use ($layoutIcons): string {
    if (!isset($layoutIcons[$name])) {
        return '';
    }

    return '<svg'
        . ' xmlns="http://www.w3.org/2000/svg"'
        . ' class="' . View::escape($class) . '"'
        . ' viewBox="0 0 24 24"'
        . ' fill="none"'
        . ' stroke="currentColor"'
        . ' stroke-width="1.8"'
        . ' stroke-linecap="round"'
        . ' stroke-linejoin="round"'
        . ' aria-hidden="true"'
        . ' focusable="false">'
        . $layoutIcons[$name]
        . '</svg>';
};

?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0">

    <meta
        name="theme-color"
        content="#2563eb">

    <title><?= View::escape($layoutTitle) ?> | <?= View::escape($layoutAppName) ?></title>

    <!-- Tailwind CSS - Development only -->
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>

    <style>
        [hidden] {
            display: none !important;
        }
    </style>
</head>

<body class="flex min-h-screen flex-col bg-slate-100 text-slate-900 antialiased">

    <!-- Accessibility: Skip navigation -->
    <a
        href="#main-content"
        class="sr-only focus:not-sr-only focus:absolute focus:z-50 focus:bg-white focus:p-4">
        Chuyển đến nội dung chính
    </a>

    <!-- Top bar -->
    <div class="bg-blue-800 text-white">

        <div class="mx-auto flex max-w-7xl items-center justify-center gap-2 px-4 py-2 text-center text-xs sm:text-sm">

            <?= $layoutIcon('phone', 'h-4 w-4 shrink-0') ?>

            <span>
                Chào mừng bạn đến với
                <?= View::escape($layoutAppName) ?>
            </span>

        </div>

    </div>

    <!-- Header -->
    <header class="sticky top-0 z-40 shadow-sm">

        <div class="bg-blue-600 text-white">

            <div class="mx-auto grid max-w-7xl grid-cols-[1fr_auto] items-center gap-4 px-4 py-4 sm:px-6 lg:grid-cols-[auto_1fr_auto] lg:px-8">

                <!-- Logo -->
                <a
                    href="/"
                    class="flex min-w-0 items-center gap-2 rounded-lg focus-visible:outline-2 focus-visible:outline-white"
                    aria-label="Về trang chủ">

                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-white text-blue-600">

                        <?= $layoutIcon('phone', 'h-7 w-7') ?>

                    </span>

                    <span class="truncate text-xl font-bold tracking-tight sm:text-2xl">

                        <?= View::escape($layoutAppName) ?>

                    </span>

                </a>

                <!-- Search -->
                <form
                    action="/products"
                    method="GET"
                    role="search"
                    class="order-3 col-span-2 min-w-0 lg:order-none lg:col-span-1">

                    <label
                        for="layout-search"
                        class="sr-only">
                        Tìm kiếm điện thoại
                    </label>

                    <div class="flex overflow-hidden rounded-xl bg-white text-slate-900 shadow-sm focus-within:ring-2 focus-within:ring-blue-200">

                        <input
                            type="search"
                            id="layout-search"
                            name="keyword"
                            value="<?= View::escape($layoutKeyword) ?>"
                            placeholder="Bạn muốn tìm điện thoại gì?"
                            maxlength="200"
                            class="min-w-0 flex-1 px-4 py-3 text-sm outline-none">

                        <button
                            type="submit"
                            aria-label="Tìm kiếm"
                            class="flex shrink-0 items-center justify-center px-4 text-blue-600 transition hover:bg-blue-50 focus-visible:outline-2 focus-visible:outline-blue-600">

                            <?= $layoutIcon('search') ?>

                        </button>

                    </div>

                </form>

                <!-- Header actions -->
                <div class="flex items-center gap-2 sm:gap-3">

                    <?php if ($layoutIsGuest): ?>

                        <a
                            href="/login"
                            aria-label="Đăng nhập"
                            class="hidden items-center gap-2 rounded-lg px-3 py-2 text-sm font-medium transition hover:bg-blue-700 sm:flex">

                            <?= $layoutIcon('user') ?>

                            Đăng nhập

                        </a>

                    <?php else: ?>

                        <span class="hidden max-w-36 truncate text-sm font-medium xl:block">

                            <?= View::escape($layoutUser['name'] ?? '') ?>

                        </span>

                    <?php endif; ?>

                    <?php if ($layoutIsGuest || $layoutIsCustomer): ?>

                        <a
                            href="/cart"
                            aria-label="Giỏ hàng"
                            class="flex items-center gap-2 rounded-lg bg-blue-700 px-3 py-2.5 text-sm font-semibold transition hover:bg-blue-800">

                            <?= $layoutIcon('cart', 'h-6 w-6') ?>

                            <span class="hidden sm:inline">
                                Giỏ hàng
                            </span>

                        </a>

                    <?php endif; ?>

                    <?php if ($layoutIsAdmin): ?>

                        <a
                            href="/admin"
                            class="hidden rounded-lg bg-blue-700 px-3 py-2.5 text-sm font-semibold hover:bg-blue-800 sm:block">
                            Quản trị
                        </a>

                    <?php endif; ?>

                    <!-- Mobile menu toggle -->
                    <button
                        type="button"
                        id="layout-menu-toggle"
                        aria-controls="layout-mobile-menu"
                        aria-expanded="false"
                        aria-label="Mở menu"
                        class="rounded-lg p-2 hover:bg-blue-700 focus-visible:outline-2 focus-visible:outline-white lg:hidden">

                        <?= $layoutIcon('menu', 'h-7 w-7') ?>

                    </button>

                </div>

            </div>

        </div>

        <!-- Desktop navigation -->
        <nav
            aria-label="Điều hướng chính"
            class="hidden border-b border-slate-200 bg-white lg:block">

            <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-8">

                <div class="flex flex-wrap items-center gap-1">

                    <?php foreach ($layoutNavigation as $layoutLink): ?>

                        <?php
                        $layoutActive = $layoutIsActive(
                            $layoutLink['url']
                        );
                        ?>

                        <a
                            href="<?= View::escape($layoutLink['url']) ?>"
                            <?= $layoutActive ? 'aria-current="page"' : '' ?>
                            class="border-b-2 px-4 py-4 text-sm font-semibold transition <?= $layoutActive
                                                                                                ? 'border-blue-600 text-blue-600'
                                                                                                : 'border-transparent text-slate-600 hover:border-blue-300 hover:text-blue-600' ?>">

                            <?= View::escape($layoutLink['label']) ?>

                        </a>

                    <?php endforeach; ?>

                </div>

                <!-- Desktop authentication actions -->
                <div class="flex shrink-0 items-center gap-3">

                    <?php if ($layoutIsGuest): ?>

                        <a
                            href="/register"
                            class="rounded-lg border border-blue-200 px-4 py-2 text-sm font-semibold text-blue-600 transition hover:bg-blue-50">
                            Đăng ký
                        </a>

                    <?php else: ?>

                        <form
                            action="/logout"
                            method="POST">

                            <?= Csrf::field() ?>

                            <button
                                type="submit"
                                class="flex items-center gap-2 rounded-lg px-3 py-2 text-sm font-medium text-slate-600 transition hover:bg-red-50 hover:text-red-600">

                                <?= $layoutIcon('logout') ?>

                                Đăng xuất

                            </button>

                        </form>

                    <?php endif; ?>

                </div>

            </div>

        </nav>

        <!-- Mobile navigation -->
        <nav
            id="layout-mobile-menu"
            aria-label="Điều hướng điện thoại"
            class="max-h-[65vh] overflow-y-auto border-b border-slate-200 bg-white p-4 lg:hidden"
            hidden>

            <?php if (!$layoutIsGuest): ?>

                <div class="mb-3 flex items-center gap-3 rounded-xl bg-slate-100 p-3">

                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-blue-100 text-blue-600">

                        <?= $layoutIcon('user') ?>

                    </span>

                    <div class="min-w-0">

                        <p class="text-xs text-slate-500">
                            Xin chào
                        </p>

                        <p class="truncate font-semibold">

                            <?= View::escape($layoutUser['name'] ?? '') ?>

                        </p>

                    </div>

                </div>

            <?php endif; ?>

            <div class="space-y-1">

                <?php foreach ($layoutNavigation as $layoutLink): ?>

                    <?php
                    $layoutActive = $layoutIsActive(
                        $layoutLink['url']
                    );
                    ?>

                    <a
                        href="<?= View::escape($layoutLink['url']) ?>"
                        <?= $layoutActive ? 'aria-current="page"' : '' ?>
                        class="block rounded-lg px-4 py-3 text-sm font-medium <?= $layoutActive
                                                                                    ? 'bg-blue-50 text-blue-700'
                                                                                    : 'text-slate-700 hover:bg-slate-100' ?>">

                        <?= View::escape($layoutLink['label']) ?>

                    </a>

                <?php endforeach; ?>

            </div>

            <div class="mt-3 border-t border-slate-200 pt-3">

                <?php if ($layoutIsGuest): ?>

                    <div class="grid grid-cols-2 gap-3">

                        <a
                            href="/login"
                            class="rounded-lg bg-blue-600 px-4 py-3 text-center text-sm font-semibold text-white hover:bg-blue-700">
                            Đăng nhập
                        </a>

                        <a
                            href="/register"
                            class="rounded-lg border border-blue-200 px-4 py-3 text-center text-sm font-semibold text-blue-600 hover:bg-blue-50">
                            Đăng ký
                        </a>

                    </div>

                <?php else: ?>

                    <form
                        action="/logout"
                        method="POST">

                        <?= Csrf::field() ?>

                        <button
                            type="submit"
                            class="flex w-full items-center gap-2 rounded-lg bg-red-50 px-4 py-3 text-sm font-semibold text-red-600 hover:bg-red-100">

                            <?= $layoutIcon('logout') ?>

                            Đăng xuất

                        </button>

                    </form>

                <?php endif; ?>

            </div>

        </nav>

    </header>

    <!-- Main content -->
    <main
        id="main-content"
        tabindex="-1"
        class="mx-auto w-full max-w-7xl flex-1 px-4 py-6 sm:px-6 lg:px-8 lg:py-8">

        <!-- Flash messages -->
        <?php if ($layoutMessages !== []): ?>

            <div class="mb-6 space-y-3">

                <?php foreach ($layoutMessages as $layoutNotice): ?>

                    <div
                        role="<?= View::escape($layoutNotice['role']) ?>"
                        data-layout-flash
                        class="flex items-start gap-3 rounded-xl border p-4 <?= View::escape($layoutNotice['class']) ?>">

                        <span class="mt-0.5 shrink-0">

                            <?= $layoutIcon(
                                $layoutNotice['role'] === 'status'
                                    ? 'check'
                                    : 'info'
                            ) ?>

                        </span>

                        <div class="min-w-0 flex-1">

                            <p class="text-sm font-semibold">

                                <?= View::escape($layoutNotice['label']) ?>

                            </p>

                            <p class="mt-1 break-words text-sm">

                                <?= View::escape($layoutNotice['message']) ?>

                            </p>

                        </div>

                        <button
                            type="button"
                            data-layout-dismiss
                            aria-label="Đóng thông báo"
                            class="shrink-0 rounded-md p-1 hover:bg-black/5">

                            <?= $layoutIcon('close') ?>

                        </button>

                    </div>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>

        <!--
            Trusted HTML generated by View::render().
            Individual views must escape untrusted data.
        -->
        <?= $content ?? '' ?>

    </main>

    <!-- Footer -->
    <footer class="border-t border-slate-800 bg-slate-900 text-slate-300">

        <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">

            <div class="grid gap-8 sm:grid-cols-2 lg:grid-cols-4">

                <!-- Brand -->
                <section>

                    <a
                        href="/"
                        class="inline-flex items-center gap-2 text-xl font-bold text-white">

                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-blue-600">

                            <?= $layoutIcon('phone', 'h-6 w-6') ?>

                        </span>

                        <?= View::escape($layoutAppName) ?>

                    </a>

                    <p class="mt-4 text-sm leading-relaxed text-slate-400">

                        Website mua sắm điện thoại,
                        tìm kiếm sản phẩm và đặt hàng trực tuyến.

                    </p>

                </section>

                <!-- Shopping -->
                <section>

                    <h2 class="mb-4 font-semibold text-white">
                        Mua sắm
                    </h2>

                    <div class="space-y-3 text-sm">

                        <a
                            href="/"
                            class="block hover:text-white">
                            Trang chủ
                        </a>

                        <a
                            href="/products"
                            class="block hover:text-white">
                            Danh sách điện thoại
                        </a>

                        <?php if ($layoutIsGuest || $layoutIsCustomer): ?>

                            <a
                                href="/cart"
                                class="block hover:text-white">
                                Giỏ hàng
                            </a>

                        <?php endif; ?>

                    </div>

                </section>

                <!-- Account -->
                <section>

                    <h2 class="mb-4 font-semibold text-white">
                        Tài khoản
                    </h2>

                    <div class="space-y-3 text-sm">

                        <?php if ($layoutIsGuest): ?>

                            <a
                                href="/login"
                                class="block hover:text-white">
                                Đăng nhập
                            </a>

                            <a
                                href="/register"
                                class="block hover:text-white">
                                Đăng ký
                            </a>

                        <?php elseif ($layoutIsCustomer): ?>

                            <a
                                href="/orders"
                                class="block hover:text-white">
                                Đơn hàng của tôi
                            </a>

                            <a
                                href="/addresses"
                                class="block hover:text-white">
                                Địa chỉ nhận hàng
                            </a>

                        <?php elseif ($layoutIsAdmin): ?>

                            <a
                                href="/admin"
                                class="block hover:text-white">
                                Trang quản trị
                            </a>

                        <?php endif; ?>

                    </div>

                </section>

                <!-- Payment information -->
                <section>

                    <h2 class="mb-4 font-semibold text-white">
                        Phương thức thanh toán
                    </h2>

                    <div class="flex flex-wrap gap-2">

                        <span class="rounded-lg border border-slate-600 bg-slate-800 px-3 py-2 text-xs font-semibold text-white">
                            COD
                        </span>

                        <span class="rounded-lg border border-slate-600 bg-slate-800 px-3 py-2 text-xs font-semibold text-white">
                            VNPay Sandbox
                        </span>

                    </div>

                    <div class="mt-4 flex items-start gap-2 text-sm text-slate-400">

                        <?= $layoutIcon('shield', 'h-5 w-5 shrink-0 text-blue-400') ?>

                        <span>
                            Biểu mẫu được bảo vệ bằng CSRF Token.
                        </span>

                    </div>

                </section>

            </div>

            <!-- Copyright -->
            <div class="mt-8 flex flex-col items-center justify-between gap-3 border-t border-slate-700 pt-6 text-center text-xs text-slate-400 sm:flex-row sm:text-left">

                <p>

                    &copy; <?= date('Y') ?>
                    <?= View::escape($layoutAppName) ?>.

                    All rights reserved.

                </p>

                <p>
                    Website bán điện thoại
                </p>

            </div>

        </div>

    </footer>

    <!-- Back to top -->
    <button
        type="button"
        id="layout-back-to-top"
        aria-label="Quay về đầu trang"
        class="fixed bottom-5 right-5 z-30 flex h-11 w-11 items-center justify-center rounded-full bg-blue-600 text-white shadow-lg transition hover:bg-blue-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600"
        hidden>

        <?= $layoutIcon('arrow-up') ?>

    </button>

    <!-- Layout interactions -->
    <script>
        (() => {
            'use strict';

            const menuToggle = document.getElementById(
                'layout-menu-toggle'
            );

            const mobileMenu = document.getElementById(
                'layout-mobile-menu'
            );

            const backToTop = document.getElementById(
                'layout-back-to-top'
            );

            const desktopMedia = window.matchMedia(
                '(min-width: 1024px)'
            );

            /*
            |--------------------------------------------------------------------------
            | Mobile menu
            |--------------------------------------------------------------------------
            */

            const setMenu = (open) => {
                mobileMenu.hidden = !open;

                menuToggle.setAttribute(
                    'aria-expanded',
                    String(open)
                );

                menuToggle.setAttribute(
                    'aria-label',
                    open ? 'Đóng menu' : 'Mở menu'
                );
            };

            menuToggle.addEventListener('click', () => {
                setMenu(mobileMenu.hidden);
            });

            document.addEventListener('keydown', (event) => {
                if (
                    event.key === 'Escape' &&
                    !mobileMenu.hidden
                ) {
                    setMenu(false);
                    menuToggle.focus();
                }
            });

            document.addEventListener('click', (event) => {
                if (
                    !mobileMenu.hidden &&
                    !mobileMenu.contains(event.target) &&
                    !menuToggle.contains(event.target)
                ) {
                    setMenu(false);
                }
            });

            mobileMenu.querySelectorAll('a').forEach((link) => {
                link.addEventListener('click', () => {
                    setMenu(false);
                });
            });

            desktopMedia.addEventListener('change', (event) => {
                if (event.matches) {
                    setMenu(false);
                }
            });

            /*
            |--------------------------------------------------------------------------
            | Dismiss flash messages
            |--------------------------------------------------------------------------
            */

            document.querySelectorAll(
                '[data-layout-dismiss]'
            ).forEach((button) => {
                button.addEventListener('click', () => {
                    const message = button.closest(
                        '[data-layout-flash]'
                    );

                    if (message) {
                        message.remove();
                    }
                });
            });

            /*
            |--------------------------------------------------------------------------
            | Back to top
            |--------------------------------------------------------------------------
            */

            const updateBackToTop = () => {
                backToTop.hidden = window.scrollY < 400;
            };

            window.addEventListener(
                'scroll',
                updateBackToTop, {
                    passive: true
                }
            );

            backToTop.addEventListener('click', () => {
                const reducedMotion = window.matchMedia(
                    '(prefers-reduced-motion: reduce)'
                ).matches;

                window.scrollTo({
                    top: 0,
                    behavior: reducedMotion ?
                        'auto' : 'smooth'
                });
            });

            updateBackToTop();

        })();
    </script>

</body>

</html>