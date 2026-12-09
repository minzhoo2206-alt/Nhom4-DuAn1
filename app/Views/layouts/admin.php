<?php

declare(strict_types=1);

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Session;
use App\Core\View;

/*
|--------------------------------------------------------------------------
| Admin authorization
|--------------------------------------------------------------------------
*/

Auth::requireAdmin();

$adminUser = Auth::user();

/*
|--------------------------------------------------------------------------
| Layout configuration
|--------------------------------------------------------------------------
*/

$adminTitle = $title ?? 'Quản trị cửa hàng';

if (!is_string($adminTitle)) {
    $adminTitle = 'Quản trị cửa hàng';
}

$adminAppName = $_ENV['APP_NAME'] ?? 'PhoneStore';

if (!is_string($adminAppName) || trim($adminAppName) === '') {
    $adminAppName = 'PhoneStore';
}

/*
|--------------------------------------------------------------------------
| Current route
|--------------------------------------------------------------------------
*/

$adminPath = parse_url(
    $_SERVER['REQUEST_URI'] ?? '/admin',
    PHP_URL_PATH
);

$adminPath = is_string($adminPath)
    ? rtrim($adminPath, '/')
    : '/admin';

$adminIsActive = static function (
    string $url
) use ($adminPath): bool {
    if (
        $url === '/admin'
        || $url === '/admin/inventory/history'
    ) {
        return $adminPath === $url;
    }

    if (
        $url === '/admin/inventory'
        && $adminPath === '/admin/inventory/history'
    ) {
        return false;
    }

    return $adminPath === $url
        || str_starts_with(
            $adminPath,
            $url . '/'
        );
};

/*
|--------------------------------------------------------------------------
| Navigation groups
|--------------------------------------------------------------------------
*/

$adminNavigation = [
    [
        'label' => 'TỔNG QUAN',
        'items' => [
            [
                'label' => 'Dashboard',
                'url' => '/admin',
                'icon' => 'dashboard',
            ],
        ],
    ],
    [
        'label' => 'QUẢN LÝ SẢN PHẨM',
        'items' => [
            [
                'label' => 'Danh mục',
                'url' => '/admin/categories',
                'icon' => 'category',
            ],
            [
                'label' => 'Thương hiệu',
                'url' => '/admin/brands',
                'icon' => 'tag',
            ],
            [
                'label' => 'Sản phẩm',
                'url' => '/admin/products',
                'icon' => 'phone',
            ],
            [
                'label' => 'Tồn kho',
                'url' => '/admin/inventory',
                'icon' => 'box',
            ],
            [
                'label' => 'Lịch sử kho',
                'url' => '/admin/inventory/history',
                'icon' => 'history',
            ],
        ],
    ],
    [
        'label' => 'QUẢN LÝ BÁN HÀNG',
        'items' => [
            [
                'label' => 'Đơn hàng',
                'url' => '/admin/orders',
                'icon' => 'cart',
            ],
            [
                'label' => 'Mã giảm giá',
                'url' => '/admin/coupons',
                'icon' => 'ticket',
            ],
        ],
    ],
];

/*
|--------------------------------------------------------------------------
| Flash messages
|--------------------------------------------------------------------------
*/

$adminMessages = [];

$adminFlashTypes = [
    'success' => [
        'value' => $success ?? null,
        'label' => 'Thành công',
        'class' => 'border-green-200 bg-green-50 text-green-800',
        'role' => 'status',
    ],
    'error' => [
        'value' => $error ?? null,
        'label' => 'Thông báo lỗi',
        'class' => 'border-red-200 bg-red-50 text-red-800',
        'role' => 'alert',
    ],
    'warning' => [
        'value' => $warning ?? null,
        'label' => 'Lưu ý',
        'class' => 'border-amber-200 bg-amber-50 text-amber-800',
        'role' => 'alert',
    ],
];

foreach ($adminFlashTypes as $adminType => $adminFlash) {
    $adminMessage = $adminFlash['value'];

    if ($adminMessage === null) {
        $adminMessage = Session::getFlash($adminType);
    }

    if (
        !is_string($adminMessage)
        || trim($adminMessage) === ''
    ) {
        continue;
    }

    $adminMessages[] = [
        'message' => $adminMessage,
        'label' => $adminFlash['label'],
        'class' => $adminFlash['class'],
        'role' => $adminFlash['role'],
    ];
}

/*
|--------------------------------------------------------------------------
| SVG icons
|--------------------------------------------------------------------------
*/

$adminIcons = [
    'dashboard' => '<rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/>',

    'category' => '<path d="m12 2 10 5-10 5L2 7l10-5Z"/><path d="m2 12 10 5 10-5M2 17l10 5 10-5"/>',

    'tag' => '<path d="M20 13.5 13.5 20a2 2 0 0 1-2.8 0L3 12.3V3h9.3l7.7 7.7a2 2 0 0 1 0 2.8Z"/><circle cx="7.5" cy="7.5" r="1"/>',

    'phone' => '<rect x="5" y="2" width="14" height="20" rx="3"/><path d="M12 18h.01"/>',

    'box' => '<path d="m12 2 9 5v10l-9 5-9-5V7l9-5Z"/><path d="m3 7 9 5 9-5M12 12v10"/>',

    'history' => '<path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5M12 7v5l3 2"/>',

    'cart' => '<circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l3 14h12l3-9H6"/>',

    'ticket' => '<path d="M3 5h18v4a3 3 0 0 0 0 6v4H3v-4a3 3 0 0 0 0-6V5Z"/><path d="M13 5v3m0 3v2m0 3v3"/>',

    'menu' => '<path d="M4 6h16M4 12h16M4 18h16"/>',

    'close' => '<path d="m18 6-12 12M6 6l12 12"/>',

    'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21v-2a8 8 0 0 1 16 0v2"/>',

    'logout' => '<path d="M10 17l5-5-5-5M15 12H3M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/>',

    'home' => '<path d="m3 10 9-8 9 8v10a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1Z"/><path d="M9 21v-8h6v8"/>',

    'chevron' => '<path d="m9 18 6-6-6-6"/>',

    'shield' => '<path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11Z"/><path d="m9 12 2 2 4-4"/>',

    'check' => '<path d="m5 12 4 4L19 6"/>',

    'info' => '<circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/>',
];

$adminIcon = static function (
    string $name,
    string $class = 'h-5 w-5'
) use ($adminIcons): string {
    if (!isset($adminIcons[$name])) {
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
        . $adminIcons[$name]
        . '</svg>';
};

?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <meta name="robots" content="noindex, nofollow">

    <meta name="theme-color" content="#0f172a">

    <title><?= View::escape($adminTitle) ?> | Admin - <?= View::escape($adminAppName) ?></title>

    <!-- Tailwind CSS - Development only -->
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>

    <style>
        [hidden] {
            display: none !important;
        }

        @media (prefers-reduced-motion: reduce) {
            #admin-sidebar {
                transition: none !important;
            }
        }
    </style>
</head>

<body class="min-h-screen bg-slate-100 text-slate-900 antialiased">

    <!-- Skip navigation -->
    <a
        href="#admin-main-content"
        class="sr-only focus:not-sr-only focus:fixed focus:z-[70] focus:bg-white focus:p-4"
    >
        Chuyển đến nội dung chính
    </a>

    <!-- Mobile overlay -->
    <div
        id="admin-overlay"
        class="fixed inset-0 z-40 bg-slate-950/60 lg:hidden"
        aria-hidden="true"
        hidden
    ></div>

    <!-- Sidebar -->
    <aside
        id="admin-sidebar"
        aria-label="Menu quản trị"
        class="fixed inset-y-0 left-0 z-50 flex w-64 -translate-x-full flex-col bg-slate-900 text-slate-300 transition-transform duration-200 lg:translate-x-0"
    >

        <!-- Sidebar logo -->
        <div class="flex min-h-20 shrink-0 items-center justify-between gap-2 border-b border-slate-800 px-5">

            <a
                href="/admin"
                class="flex min-w-0 items-center gap-3"
            >

                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-blue-600 text-white">

                    <?= $adminIcon('phone', 'h-6 w-6') ?>

                </span>

                <div class="min-w-0">

                    <p class="truncate text-lg font-bold text-white">

                        <?= View::escape($adminAppName) ?>

                    </p>

                    <p class="text-xs text-slate-400">
                        Admin Panel
                    </p>

                </div>

            </a>

            <button
                type="button"
                id="admin-sidebar-close"
                aria-label="Đóng menu quản trị"
                class="rounded-lg p-2 hover:bg-slate-800 lg:hidden"
            >

                <?= $adminIcon('close') ?>

            </button>

        </div>

        <!-- Navigation -->
        <nav
            aria-label="Điều hướng quản trị"
            class="flex-1 space-y-7 overflow-y-auto px-3 py-6"
        >

            <?php foreach ($adminNavigation as $adminGroup): ?>

                <section>

                    <h2 class="mb-3 px-3 text-[10px] font-bold tracking-widest text-slate-400">

                        <?= View::escape($adminGroup['label']) ?>

                    </h2>

                    <div class="space-y-1">

                        <?php foreach ($adminGroup['items'] as $adminLink): ?>

                            <?php
                            $adminActive = $adminIsActive(
                                $adminLink['url']
                            );
                            ?>

                            <a
                                href="<?= View::escape($adminLink['url']) ?>"
                                <?= $adminActive ? 'aria-current="page"' : '' ?>
                                class="flex items-center gap-3 rounded-lg px-3 py-3 text-sm font-medium transition <?= $adminActive
                                    ? 'bg-blue-600 text-white shadow-sm'
                                    : 'text-slate-300 hover:bg-slate-800 hover:text-white' ?>"
                            >

                                <?= $adminIcon(
                                    $adminLink['icon'],
                                    'h-5 w-5 shrink-0'
                                ) ?>

                                <span class="flex-1">

                                    <?= View::escape($adminLink['label']) ?>

                                </span>

                                <?php if ($adminActive): ?>

                                    <?= $adminIcon(
                                        'chevron',
                                        'h-4 w-4'
                                    ) ?>

                                <?php endif; ?>

                            </a>

                        <?php endforeach; ?>

                    </div>

                </section>

            <?php endforeach; ?>

        </nav>

        <!-- Sidebar footer -->
        <div class="shrink-0 space-y-2 border-t border-slate-800 p-3">

            <a
                href="/"
                class="flex items-center gap-3 rounded-lg px-3 py-3 text-sm hover:bg-slate-800 hover:text-white"
            >

                <?= $adminIcon('home') ?>

                Về trang cửa hàng

            </a>

            <form
                action="/logout"
                method="POST"
            >

                <?= Csrf::field() ?>

                <button
                    type="submit"
                    class="flex w-full items-center gap-3 rounded-lg px-3 py-3 text-sm font-medium text-red-300 transition hover:bg-red-500/10 hover:text-red-200"
                >

                    <?= $adminIcon('logout') ?>

                    Đăng xuất

                </button>

            </form>

        </div>

    </aside>

    <!-- Main wrapper -->
    <div
        id="admin-page"
        class="flex min-h-screen min-w-0 flex-col lg:pl-64"
    >

        <!-- Header -->
        <header class="sticky top-0 z-30 border-b border-slate-200 bg-white">

            <div class="flex min-h-20 items-center justify-between gap-3 px-4 sm:px-6 lg:px-8">

                <div class="flex min-w-0 items-center gap-3">

                    <button
                        type="button"
                        id="admin-sidebar-toggle"
                        aria-label="Mở menu quản trị"
                        aria-controls="admin-sidebar"
                        aria-expanded="false"
                        class="rounded-lg border border-slate-200 p-2 text-slate-600 hover:bg-slate-100 lg:hidden"
                    >

                        <?= $adminIcon('menu', 'h-6 w-6') ?>

                    </button>

                    <div class="min-w-0">

                        <p class="truncate text-sm font-semibold text-slate-900 sm:text-base">
                            Quản trị cửa hàng
                        </p>

                        <p class="hidden text-xs text-slate-500 sm:block">

                            Hệ thống quản lý
                            <?= View::escape($adminAppName) ?>

                        </p>

                    </div>

                </div>

                <!-- Administrator information -->
                <div class="flex shrink-0 items-center gap-3">

                    <span class="hidden items-center gap-1.5 rounded-full bg-green-50 px-3 py-1.5 text-xs font-semibold text-green-700 xl:flex">

                        <?= $adminIcon('shield', 'h-4 w-4') ?>

                        Administrator

                    </span>

                    <div class="flex h-10 w-10 items-center justify-center rounded-full bg-blue-100 text-blue-600">

                        <?= $adminIcon('user', 'h-6 w-6') ?>

                    </div>

                    <div class="hidden max-w-40 sm:block">

                        <p class="truncate text-sm font-semibold">

                            <?= View::escape(
                                $adminUser['name'] ?? 'Admin'
                            ) ?>

                        </p>

                        <p class="truncate text-xs text-slate-500">
                            Quản trị viên
                        </p>

                    </div>

                </div>

            </div>

        </header>

        <!-- Main content -->
        <main
            id="admin-main-content"
            tabindex="-1"
            class="mx-auto w-full max-w-[1600px] min-w-0 flex-1 p-4 sm:p-6 lg:p-8"
        >

            <!-- Breadcrumb -->
            <nav
                aria-label="Breadcrumb"
                class="mb-5 flex flex-wrap items-center gap-2 text-sm text-slate-500"
            >

                <a
                    href="/admin"
                    class="flex items-center gap-1.5 hover:text-blue-600"
                >

                    <?= $adminIcon('dashboard', 'h-4 w-4') ?>

                    Quản trị

                </a>

                <?= $adminIcon('chevron', 'h-4 w-4') ?>

                <span
                    aria-current="page"
                    class="font-medium text-slate-800"
                >

                    <?= View::escape($adminTitle) ?>

                </span>

            </nav>

            <!-- Flash messages -->
            <?php if ($adminMessages !== []): ?>

                <div class="mb-6 space-y-3">

                    <?php foreach ($adminMessages as $adminNotice): ?>

                        <div
                            role="<?= View::escape($adminNotice['role']) ?>"
                            data-admin-flash
                            class="flex items-start gap-3 rounded-xl border p-4 <?= View::escape($adminNotice['class']) ?>"
                        >

                            <span class="mt-0.5 shrink-0">

                                <?= $adminIcon(
                                    $adminNotice['role'] === 'status'
                                        ? 'check'
                                        : 'info'
                                ) ?>

                            </span>

                            <div class="min-w-0 flex-1">

                                <p class="text-sm font-semibold">

                                    <?= View::escape(
                                        $adminNotice['label']
                                    ) ?>

                                </p>

                                <p class="mt-1 break-words text-sm">

                                    <?= View::escape(
                                        $adminNotice['message']
                                    ) ?>

                                </p>

                            </div>

                            <button
                                type="button"
                                data-admin-dismiss
                                aria-label="Đóng thông báo"
                                class="rounded-md p-1 hover:bg-black/5"
                            >

                                <?= $adminIcon('close') ?>

                            </button>

                        </div>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>

            <!-- Trusted HTML from child view -->
            <?= $content ?? '' ?>

        </main>

        <!-- Footer -->
        <footer class="border-t border-slate-200 bg-white px-4 py-5 sm:px-6 lg:px-8">

            <div class="flex flex-col items-center justify-between gap-2 text-center text-xs text-slate-500 sm:flex-row sm:text-left">

                <p>

                    &copy; <?= date('Y') ?>
                    <?= View::escape($adminAppName) ?>.

                    Admin Panel.

                </p>

                <p class="flex items-center gap-1.5">

                    <?= $adminIcon(
                        'shield',
                        'h-4 w-4 text-green-600'
                    ) ?>

                    Khu vực quản trị

                </p>

            </div>

        </footer>

    </div>

    <!-- Admin interactions -->
    <script>
        (() => {
            'use strict';

            const sidebar = document.getElementById(
                'admin-sidebar'
            );

            const overlay = document.getElementById(
                'admin-overlay'
            );

            const page = document.getElementById(
                'admin-page'
            );

            const toggle = document.getElementById(
                'admin-sidebar-toggle'
            );

            const close = document.getElementById(
                'admin-sidebar-close'
            );

            const desktop = window.matchMedia(
                '(min-width: 1024px)'
            );

            let opened = false;

            /*
            |--------------------------------------------------------------------------
            | Sidebar state
            |--------------------------------------------------------------------------
            */

            const setSidebar = (
                open,
                restoreFocus = true
            ) => {
                opened = open && !desktop.matches;

                const visible = desktop.matches || opened;

                sidebar.classList.toggle(
                    '-translate-x-full',
                    !visible
                );

                sidebar.inert = !visible;

                sidebar.setAttribute(
                    'aria-hidden',
                    String(!visible)
                );

                overlay.hidden = !opened;

                page.inert = opened;

                toggle.setAttribute(
                    'aria-expanded',
                    String(opened)
                );

                document.body.classList.toggle(
                    'overflow-hidden',
                    opened
                );

                if (opened) {
                    close.focus();
                } else if (
                    restoreFocus
                    && !desktop.matches
                ) {
                    toggle.focus();
                }
            };

            toggle.addEventListener('click', () => {
                setSidebar(true);
            });

            close.addEventListener('click', () => {
                setSidebar(false);
            });

            overlay.addEventListener('click', () => {
                setSidebar(false);
            });

            /*
            |--------------------------------------------------------------------------
            | Keyboard accessibility
            |--------------------------------------------------------------------------
            */

            document.addEventListener('keydown', (event) => {
                if (!opened) {
                    return;
                }

                if (event.key === 'Escape') {
                    event.preventDefault();
                    setSidebar(false);
                    return;
                }

                if (event.key !== 'Tab') {
                    return;
                }

                const focusable = Array.from(
                    sidebar.querySelectorAll(
                        'a[href], button:not([disabled])'
                    )
                ).filter(
                    (element) => element.getClientRects().length > 0
                );

                if (focusable.length === 0) {
                    return;
                }

                const first = focusable[0];

                const last = focusable[
                    focusable.length - 1
                ];

                if (
                    event.shiftKey
                    && document.activeElement === first
                ) {
                    event.preventDefault();
                    last.focus();
                } else if (
                    !event.shiftKey
                    && document.activeElement === last
                ) {
                    event.preventDefault();
                    first.focus();
                }
            });

            /*
            |--------------------------------------------------------------------------
            | Responsive behavior
            |--------------------------------------------------------------------------
            */

            desktop.addEventListener('change', () => {
                setSidebar(false, false);
            });

            /*
            |--------------------------------------------------------------------------
            | Flash message dismissal
            |--------------------------------------------------------------------------
            */

            document.querySelectorAll(
                '[data-admin-dismiss]'
            ).forEach((button) => {
                button.addEventListener('click', () => {
                    const message = button.closest(
                        '[data-admin-flash]'
                    );

                    if (message) {
                        message.remove();
                    }
                });
            });

            setSidebar(false, false);

        })();
    </script>

</body>

</html>
