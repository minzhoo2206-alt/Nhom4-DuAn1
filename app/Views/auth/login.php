<?php

declare(strict_types=1);

use App\Core\View;

$title = $title ?? 'Đăng nhập';
$csrfToken = $csrfToken ?? '';
$errors = $errors ?? [];
$old = $old ?? [];
$success = $success ?? null;
$error = $error ?? null;

$emailErrors = $errors['email'] ?? [];
$passwordErrors = $errors['password'] ?? [];
$generalErrors = $errors['general'] ?? [];

?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>
        <?= View::escape($title) ?> | PhoneStore
    </title>

    <!-- Tailwind CSS - Development only -->
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
</head>

<body class="min-h-screen bg-slate-100 text-slate-900 antialiased">

    <!-- Header -->
    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-7xl items-center justify-between px-4 py-4 sm:px-6 lg:px-8">

            <a
                href="/"
                class="flex items-center gap-2"
                aria-label="PhoneStore - Trang chủ"
            >
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-blue-600 text-white">

                    <svg
                        xmlns="http://www.w3.org/2000/svg"
                        class="h-6 w-6"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        aria-hidden="true"
                    >
                        <rect
                            x="5"
                            y="2"
                            width="14"
                            height="20"
                            rx="2"
                        />
                        <path d="M12 18h.01"/>
                    </svg>

                </span>

                <span class="text-xl font-bold tracking-tight">
                    Phone<span class="text-blue-600">Store</span>
                </span>
            </a>

            <a
                href="/"
                class="flex items-center gap-2 text-sm font-medium text-slate-600 transition hover:text-blue-600"
            >
                <svg
                    xmlns="http://www.w3.org/2000/svg"
                    class="h-4 w-4"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    aria-hidden="true"
                >
                    <path d="m12 19-7-7 7-7"/>
                    <path d="M19 12H5"/>
                </svg>

                Trang chủ
            </a>

        </div>
    </header>

    <!-- Main content -->
    <main class="flex min-h-[calc(100vh-73px)] flex-col items-center justify-center px-4 py-10">

        <section
            class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8"
            aria-labelledby="login-heading"
        >

            <!-- Login heading -->
            <div class="mb-8 text-center">

                <div class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-2xl bg-blue-50 text-blue-600">

                    <svg
                        xmlns="http://www.w3.org/2000/svg"
                        class="h-8 w-8"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.8"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        aria-hidden="true"
                    >
                        <circle cx="12" cy="8" r="5"/>
                        <path d="M20 21v-2a7 7 0 0 0-7-7h-2a7 7 0 0 0-7 7v2"/>
                    </svg>

                </div>

                <h1
                    id="login-heading"
                    class="text-3xl font-bold tracking-tight"
                >
                    Đăng nhập
                </h1>

                <p class="mt-2 text-sm text-slate-500">
                    Chào mừng bạn trở lại PhoneStore!
                </p>

            </div>

            <!-- Success flash message -->
            <?php if (is_string($success) && $success !== ''): ?>

                <div
                    role="status"
                    class="mb-5 rounded-lg border border-green-200 bg-green-50 p-3 text-sm text-green-700"
                >
                    <?= View::escape($success) ?>
                </div>

            <?php endif; ?>

            <!-- Error flash message -->
            <?php if (is_string($error) && $error !== ''): ?>

                <div
                    role="alert"
                    class="mb-5 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700"
                >
                    <?= View::escape($error) ?>
                </div>

            <?php endif; ?>

            <!-- General validation errors -->
            <?php if ($generalErrors !== []): ?>

                <div
                    role="alert"
                    class="mb-5 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700"
                >
                    <?php foreach ($generalErrors as $message): ?>

                        <p><?= View::escape($message) ?></p>

                    <?php endforeach; ?>
                </div>

            <?php endif; ?>

            <!-- Login form -->
            <form
                action="/login"
                method="POST"
                class="space-y-5"
            >

                <!-- CSRF protection -->
                <input
                    type="hidden"
                    name="_token"
                    value="<?= View::escape($csrfToken) ?>"
                >

                <!-- Email -->
                <div>
                    <label
                        for="email"
                        class="mb-2 block text-sm font-semibold text-slate-700"
                    >
                        Địa chỉ email
                    </label>

                    <div class="relative">

                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">

                            <svg
                                xmlns="http://www.w3.org/2000/svg"
                                class="h-5 w-5"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="2"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                aria-hidden="true"
                            >
                                <rect
                                    x="2"
                                    y="4"
                                    width="20"
                                    height="16"
                                    rx="2"
                                />
                                <path d="m22 6-10 7L2 6"/>
                            </svg>

                        </span>

                        <input
                            type="email"
                            id="email"
                            name="email"
                            value="<?= View::escape($old['email'] ?? '') ?>"
                            placeholder="example@gmail.com"
                            autocomplete="email"
                            maxlength="190"
                            required
                            aria-invalid="<?= $emailErrors !== [] ? 'true' : 'false' ?>"
                            <?= $emailErrors !== [] ? 'aria-describedby="email-errors"' : '' ?>
                            class="w-full rounded-lg border bg-white py-3 pl-11 pr-4 text-sm outline-none transition focus:ring-2 <?= $emailErrors !== [] ? 'border-red-500 focus:ring-red-200' : 'border-slate-300 focus:border-blue-500 focus:ring-blue-100' ?>"
                        >

                    </div>

                    <?php if ($emailErrors !== []): ?>

                        <div
                            id="email-errors"
                            class="mt-2 space-y-1 text-sm text-red-600"
                        >
                            <?php foreach ($emailErrors as $message): ?>

                                <p><?= View::escape($message) ?></p>

                            <?php endforeach; ?>
                        </div>

                    <?php endif; ?>

                </div>

                <!-- Password -->
                <div>
                    <label
                        for="password"
                        class="mb-2 block text-sm font-semibold text-slate-700"
                    >
                        Mật khẩu
                    </label>

                    <div class="relative">

                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">

                            <svg
                                xmlns="http://www.w3.org/2000/svg"
                                class="h-5 w-5"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="2"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                aria-hidden="true"
                            >
                                <rect
                                    x="3"
                                    y="11"
                                    width="18"
                                    height="11"
                                    rx="2"
                                />
                                <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                            </svg>

                        </span>

                        <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder="Nhập mật khẩu"
                            autocomplete="current-password"
                            required
                            aria-invalid="<?= $passwordErrors !== [] ? 'true' : 'false' ?>"
                            <?= $passwordErrors !== [] ? 'aria-describedby="password-errors"' : '' ?>
                            class="w-full rounded-lg border bg-white py-3 pl-11 pr-12 text-sm outline-none transition focus:ring-2 <?= $passwordErrors !== [] ? 'border-red-500 focus:ring-red-200' : 'border-slate-300 focus:border-blue-500 focus:ring-blue-100' ?>"
                        >

                        <!-- Toggle password visibility -->
                        <button
                            type="button"
                            id="toggle-password"
                            aria-label="Hiện mật khẩu"
                            aria-controls="password"
                            aria-pressed="false"
                            class="absolute inset-y-0 right-0 flex items-center rounded-r-lg px-3 text-slate-400 transition hover:text-blue-600 focus-visible:outline-2 focus-visible:outline-blue-600"
                        >

                            <svg
                                id="eye-icon"
                                xmlns="http://www.w3.org/2000/svg"
                                class="h-5 w-5"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="2"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                aria-hidden="true"
                            >
                                <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>

                            <svg
                                id="eye-off-icon"
                                xmlns="http://www.w3.org/2000/svg"
                                class="hidden h-5 w-5"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="2"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                aria-hidden="true"
                            >
                                <path d="m3 3 18 18"/>
                                <path d="M10.6 10.6a2 2 0 0 0 2.8 2.8"/>
                                <path d="M9.9 5.2A10.9 10.9 0 0 1 12 5c6.4 0 10 7 10 7a16 16 0 0 1-2.1 2.9"/>
                                <path d="M6.6 6.6C3.7 8.6 2 12 2 12s3.6 7 10 7a10 10 0 0 0 5.4-1.6"/>
                            </svg>

                        </button>

                    </div>

                    <?php if ($passwordErrors !== []): ?>

                        <div
                            id="password-errors"
                            class="mt-2 space-y-1 text-sm text-red-600"
                        >
                            <?php foreach ($passwordErrors as $message): ?>

                                <p><?= View::escape($message) ?></p>

                            <?php endforeach; ?>
                        </div>

                    <?php endif; ?>

                </div>

                <!-- Submit button -->
                <button
                    type="submit"
                    class="flex w-full items-center justify-center gap-2 rounded-lg bg-blue-600 px-4 py-3 text-sm font-semibold text-white transition hover:bg-blue-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600 active:bg-blue-800"
                >
                    Đăng nhập

                    <svg
                        xmlns="http://www.w3.org/2000/svg"
                        class="h-5 w-5"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        aria-hidden="true"
                    >
                        <path d="M5 12h14"/>
                        <path d="m12 5 7 7-7 7"/>
                    </svg>

                </button>

            </form>

            <!-- Register link -->
            <div class="mt-7 border-t border-slate-200 pt-6 text-center">

                <p class="text-sm text-slate-500">
                    Chưa có tài khoản?

                    <a
                        href="/register"
                        class="font-semibold text-blue-600 hover:text-blue-700 hover:underline"
                    >
                        Đăng ký ngay
                    </a>
                </p>

            </div>

        </section>

        <!-- Footer -->
        <footer class="mt-6 text-center text-xs text-slate-500">

            <div class="mb-2 flex items-center justify-center gap-1.5">

                <svg
                    xmlns="http://www.w3.org/2000/svg"
                    class="h-4 w-4"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    aria-hidden="true"
                >
                    <path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11Z"/>
                    <path d="m9 12 2 2 4-4"/>
                </svg>

                Bảo mật thông tin tài khoản

            </div>

            <p>
                &copy; <?= date('Y') ?> PhoneStore.
                All rights reserved.
            </p>

        </footer>

    </main>

    <!-- Password visibility script -->
    <script>
        (() => {
            'use strict';

            const password = document.getElementById('password');
            const toggle = document.getElementById('toggle-password');
            const eyeIcon = document.getElementById('eye-icon');
            const eyeOffIcon = document.getElementById('eye-off-icon');

            toggle.addEventListener('click', () => {
                const visible = password.type === 'password';

                password.type = visible
                    ? 'text'
                    : 'password';

                eyeIcon.classList.toggle('hidden', visible);
                eyeOffIcon.classList.toggle('hidden', !visible);

                toggle.setAttribute(
                    'aria-pressed',
                    String(visible)
                );

                toggle.setAttribute(
                    'aria-label',
                    visible
                        ? 'Ẩn mật khẩu'
                        : 'Hiện mật khẩu'
                );
            });
        })();
    </script>

</body>
</html>
