<?php

declare(strict_types=1);

use App\Core\View;

$title = $title ?? 'Đăng ký tài khoản';
$csrfToken = $csrfToken ?? '';
$errors = $errors ?? [];
$old = $old ?? [];
$success = $success ?? null;
$error = $error ?? null;

$generalErrors = $errors['general'] ?? [];

// Form field configuration.
$fields = [
    'name' => [
        'label' => 'Họ và tên',
        'type' => 'text',
        'placeholder' => 'Nguyễn Văn Minh',
        'autocomplete' => 'name',
        'maxlength' => 120,
        'required' => true,
        'icon' => 'user',
    ],
    'email' => [
        'label' => 'Địa chỉ email',
        'type' => 'email',
        'placeholder' => 'example@gmail.com',
        'autocomplete' => 'email',
        'maxlength' => 190,
        'required' => true,
        'icon' => 'mail',
    ],
    'phone' => [
        'label' => 'Số điện thoại',
        'type' => 'tel',
        'placeholder' => '0901234567',
        'autocomplete' => 'tel',
        'maxlength' => 20,
        'required' => false,
        'icon' => 'phone',
    ],
    'password' => [
        'label' => 'Mật khẩu',
        'type' => 'password',
        'placeholder' => 'Nhập mật khẩu',
        'autocomplete' => 'new-password',
        'required' => true,
        'icon' => 'lock',
    ],
    'password_confirmation' => [
        'label' => 'Xác nhận mật khẩu',
        'type' => 'password',
        'placeholder' => 'Nhập lại mật khẩu',
        'autocomplete' => 'new-password',
        'required' => true,
        'icon' => 'lock',
    ],
];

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

    <!-- Reusable SVG icons -->
    <svg
        xmlns="http://www.w3.org/2000/svg"
        class="absolute h-0 w-0 overflow-hidden"
        aria-hidden="true"
        focusable="false"
    >
        <symbol id="icon-smartphone" viewBox="0 0 24 24">
            <rect x="5" y="2" width="14" height="20" rx="2"/>
            <path d="M12 18h.01"/>
        </symbol>

        <symbol id="icon-user" viewBox="0 0 24 24">
            <circle cx="12" cy="8" r="5"/>
            <path d="M20 21v-2a7 7 0 0 0-7-7h-2a7 7 0 0 0-7 7v2"/>
        </symbol>

        <symbol id="icon-user-plus" viewBox="0 0 24 24">
            <circle cx="9" cy="7" r="4"/>
            <path d="M2 21v-2a7 7 0 0 1 14 0v2"/>
            <path d="M19 8v6M16 11h6"/>
        </symbol>

        <symbol id="icon-mail" viewBox="0 0 24 24">
            <rect x="2" y="4" width="20" height="16" rx="2"/>
            <path d="m22 6-10 7L2 6"/>
        </symbol>

        <symbol id="icon-phone" viewBox="0 0 24 24">
            <path d="M22 16.9v3a2 2 0 0 1-2.2 2
                19.8 19.8 0 0 1-8.6-3.1
                19.5 19.5 0 0 1-6-6
                19.8 19.8 0 0 1-3.1-8.7
                A2 2 0 0 1 4.1 2h3
                a2 2 0 0 1 2 1.7
                c.1 1 .4 2 .7 2.9
                a2 2 0 0 1-.5 2.1L8 10
                a16 16 0 0 0 6 6l1.3-1.3
                a2 2 0 0 1 2.1-.5
                c.9.3 1.9.6 2.9.7
                a2 2 0 0 1 1.7 2z"/>
        </symbol>

        <symbol id="icon-lock" viewBox="0 0 24 24">
            <rect x="3" y="11" width="18" height="11" rx="2"/>
            <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
        </symbol>

        <symbol id="icon-eye" viewBox="0 0 24 24">
            <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/>
            <circle cx="12" cy="12" r="3"/>
        </symbol>

        <symbol id="icon-eye-off" viewBox="0 0 24 24">
            <path d="m3 3 18 18"/>
            <path d="M10.6 10.6a2 2 0 0 0 2.8 2.8"/>
            <path d="M9.9 5.2A10.9 10.9 0 0 1 12 5c6.4 0 10 7 10 7a16 16 0 0 1-2.1 2.9"/>
            <path d="M6.6 6.6C3.7 8.6 2 12 2 12s3.6 7 10 7a10 10 0 0 0 5.4-1.6"/>
        </symbol>

        <symbol id="icon-arrow-left" viewBox="0 0 24 24">
            <path d="m12 19-7-7 7-7M19 12H5"/>
        </symbol>

        <symbol id="icon-arrow-right" viewBox="0 0 24 24">
            <path d="M5 12h14m-7-7 7 7-7 7"/>
        </symbol>

        <symbol id="icon-shield" viewBox="0 0 24 24">
            <path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11Z"/>
            <path d="m9 12 2 2 4-4"/>
        </symbol>
    </svg>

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
                        class="h-6 w-6"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        aria-hidden="true"
                    >
                        <use href="#icon-smartphone"/>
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
                    class="h-4 w-4"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    aria-hidden="true"
                >
                    <use href="#icon-arrow-left"/>
                </svg>

                Trang chủ
            </a>

        </div>
    </header>

    <!-- Main content -->
    <main class="flex min-h-[calc(100vh-73px)] flex-col items-center justify-center px-4 py-10">

        <section
            class="w-full max-w-lg rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8"
            aria-labelledby="register-heading"
        >

            <!-- Register heading -->
            <div class="mb-8 text-center">

                <div class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-2xl bg-blue-50 text-blue-600">
                    <svg
                        class="h-8 w-8"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.8"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        aria-hidden="true"
                    >
                        <use href="#icon-user-plus"/>
                    </svg>
                </div>

                <h1
                    id="register-heading"
                    class="text-2xl font-bold tracking-tight sm:text-3xl"
                >
                    Đăng ký tài khoản
                </h1>

                <p class="mt-2 text-sm text-slate-500">
                    Trở thành thành viên của PhoneStore!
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

            <!-- Register form -->
            <form
                id="register-form"
                action="/register"
                method="POST"
                class="space-y-5"
            >

                <!-- CSRF protection -->
                <input
                    type="hidden"
                    name="_token"
                    value="<?= View::escape($csrfToken) ?>"
                >

                <?php foreach ($fields as $fieldName => $field): ?>

                    <?php

                    $fieldErrors = $errors[$fieldName] ?? [];
                    $hasError = $fieldErrors !== [];
                    $isPassword = $field['type'] === 'password';

                    $describedBy = [];

                    if ($hasError) {
                        $describedBy[] = $fieldName . '-errors';
                    }

                    if ($fieldName === 'password') {
                        $describedBy[] = 'password-hint';
                    }

                    if ($fieldName === 'password_confirmation') {
                        $describedBy[] = 'password-match';
                    }

                    ?>

                    <div>

                        <label
                            for="<?= View::escape($fieldName) ?>"
                            class="mb-2 block text-sm font-semibold text-slate-700"
                        >
                            <?= View::escape($field['label']) ?>

                            <?php if ($field['required']): ?>

                                <span
                                    class="text-red-500"
                                    aria-hidden="true"
                                >*</span>

                            <?php else: ?>

                                <span class="font-normal text-slate-500">
                                    (Không bắt buộc)
                                </span>

                            <?php endif; ?>
                        </label>

                        <div class="relative">

                            <!-- Field icon -->
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">

                                <svg
                                    class="h-5 w-5"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="2"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    aria-hidden="true"
                                >
                                    <use href="#icon-<?= View::escape($field['icon']) ?>"/>
                                </svg>

                            </span>

                            <!-- Input field -->
                            <input
                                type="<?= View::escape($field['type']) ?>"
                                id="<?= View::escape($fieldName) ?>"
                                name="<?= View::escape($fieldName) ?>"
                                placeholder="<?= View::escape($field['placeholder']) ?>"
                                autocomplete="<?= View::escape($field['autocomplete']) ?>"

                                <?php if (!$isPassword): ?>

                                    value="<?= View::escape($old[$fieldName] ?? '') ?>"

                                <?php endif; ?>

                                <?php if (isset($field['maxlength'])): ?>

                                    maxlength="<?= (int) $field['maxlength'] ?>"

                                <?php endif; ?>

                                <?php if ($field['required']): ?>

                                    required

                                <?php endif; ?>

                                aria-invalid="<?= $hasError ? 'true' : 'false' ?>"

                                <?php if ($describedBy !== []): ?>

                                    aria-describedby="<?= View::escape(implode(' ', $describedBy)) ?>"

                                <?php endif; ?>

                                class="w-full rounded-lg border bg-white py-3 pl-11 text-sm outline-none transition focus:ring-2 <?= $isPassword ? 'pr-12' : 'pr-4' ?> <?= $hasError ? 'border-red-500 focus:ring-red-200' : 'border-slate-300 focus:border-blue-500 focus:ring-blue-100' ?>"
                            >

                            <!-- Toggle password visibility -->
                            <?php if ($isPassword): ?>

                                <button
                                    type="button"
                                    data-toggle-password="<?= View::escape($fieldName) ?>"
                                    aria-controls="<?= View::escape($fieldName) ?>"
                                    aria-label="Hiện mật khẩu"
                                    aria-pressed="false"
                                    class="absolute inset-y-0 right-0 flex items-center rounded-r-lg px-3 text-slate-400 transition hover:text-blue-600 focus-visible:outline-2 focus-visible:outline-blue-600"
                                >

                                    <svg
                                        data-icon-eye
                                        class="h-5 w-5"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="2"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        aria-hidden="true"
                                    >
                                        <use href="#icon-eye"/>
                                    </svg>

                                    <svg
                                        data-icon-eye-off
                                        class="hidden h-5 w-5"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="2"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        aria-hidden="true"
                                    >
                                        <use href="#icon-eye-off"/>
                                    </svg>

                                </button>

                            <?php endif; ?>

                        </div>

                        <!-- Server-side validation errors -->
                        <?php if ($hasError): ?>

                            <div
                                id="<?= View::escape($fieldName) ?>-errors"
                                class="mt-2 space-y-1 text-sm text-red-600"
                            >
                                <?php foreach ($fieldErrors as $message): ?>

                                    <p><?= View::escape($message) ?></p>

                                <?php endforeach; ?>
                            </div>

                        <?php endif; ?>

                        <!-- Password requirements -->
                        <?php if ($fieldName === 'password'): ?>

                            <p
                                id="password-hint"
                                class="mt-2 text-xs text-slate-500"
                            >
                                Tối thiểu 8 ký tự và không quá 72 byte.
                            </p>

                        <?php endif; ?>

                        <!-- Password confirmation feedback -->
                        <?php if ($fieldName === 'password_confirmation'): ?>

                            <p
                                id="password-match"
                                class="mt-2 text-xs"
                                aria-live="polite"
                            ></p>

                        <?php endif; ?>

                    </div>

                <?php endforeach; ?>

                <!-- Submit button -->
                <button
                    type="submit"
                    class="flex w-full items-center justify-center gap-2 rounded-lg bg-blue-600 px-4 py-3 text-sm font-semibold text-white transition hover:bg-blue-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600 active:bg-blue-800"
                >
                    Đăng ký

                    <svg
                        class="h-5 w-5"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        aria-hidden="true"
                    >
                        <use href="#icon-arrow-right"/>
                    </svg>

                </button>

            </form>

            <!-- Login link -->
            <div class="mt-7 border-t border-slate-200 pt-6 text-center">

                <p class="text-sm text-slate-500">
                    Đã có tài khoản?

                    <a
                        href="/login"
                        class="font-semibold text-blue-600 hover:text-blue-700 hover:underline"
                    >
                        Đăng nhập ngay
                    </a>
                </p>

            </div>

        </section>

        <!-- Footer -->
        <footer class="mt-6 text-center text-xs text-slate-500">

            <div class="mb-2 flex items-center justify-center gap-1.5">

                <svg
                    class="h-4 w-4"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    aria-hidden="true"
                >
                    <use href="#icon-shield"/>
                </svg>

                Bảo mật thông tin tài khoản

            </div>

            <p>
                &copy; <?= date('Y') ?> PhoneStore.
                All rights reserved.
            </p>

        </footer>

    </main>

    <script>
        (() => {
            'use strict';

            const password = document.getElementById('password');

            const confirmation = document.getElementById(
                'password_confirmation'
            );

            const matchMessage = document.getElementById(
                'password-match'
            );

            // Toggle password visibility independently.
            document.querySelectorAll(
                '[data-toggle-password]'
            ).forEach((button) => {
                const input = document.getElementById(
                    button.dataset.togglePassword
                );

                const eyeIcon = button.querySelector(
                    '[data-icon-eye]'
                );

                const eyeOffIcon = button.querySelector(
                    '[data-icon-eye-off]'
                );

                button.addEventListener('click', () => {
                    const visible = input.type === 'password';

                    input.type = visible
                        ? 'text'
                        : 'password';

                    eyeIcon.classList.toggle(
                        'hidden',
                        visible
                    );

                    eyeOffIcon.classList.toggle(
                        'hidden',
                        !visible
                    );

                    button.setAttribute(
                        'aria-pressed',
                        String(visible)
                    );

                    button.setAttribute(
                        'aria-label',
                        visible
                            ? 'Ẩn mật khẩu'
                            : 'Hiện mật khẩu'
                    );
                });
            });

            // Check password length and byte restrictions.
            const validatePassword = () => {
                const value = password.value;

                let message = '';

                if (value !== '') {
                    const characterCount = Array.from(
                        value
                    ).length;

                    const byteCount = new TextEncoder()
                        .encode(value).length;

                    if (value.trim() === '') {
                        message =
                            'Mật khẩu không được để trống.';
                    } else if (characterCount < 8) {
                        message =
                            'Mật khẩu phải có ít nhất 8 ký tự.';
                    } else if (byteCount > 72) {
                        message =
                            'Mật khẩu không được vượt quá 72 byte.';
                    }
                }

                password.setCustomValidity(message);
            };

            // Compare password confirmation.
            const validateConfirmation = () => {
                matchMessage.classList.remove(
                    'text-green-600',
                    'text-red-600'
                );

                if (confirmation.value === '') {
                    matchMessage.textContent = '';

                    confirmation.setCustomValidity('');

                    return;
                }

                const matches =
                    password.value === confirmation.value;

                matchMessage.textContent = matches
                    ? 'Mật khẩu xác nhận khớp.'
                    : 'Mật khẩu xác nhận không khớp.';

                matchMessage.classList.add(
                    matches
                        ? 'text-green-600'
                        : 'text-red-600'
                );

                confirmation.setCustomValidity(
                    matches
                        ? ''
                        : 'Mật khẩu xác nhận không khớp.'
                );
            };

            password.addEventListener('input', () => {
                validatePassword();
                validateConfirmation();
            });

            confirmation.addEventListener(
                'input',
                validateConfirmation
            );

            // Recheck autofilled values.
            password.addEventListener(
                'change',
                validatePassword
            );

            confirmation.addEventListener(
                'change',
                validateConfirmation
            );

            document.getElementById(
                'register-form'
            ).addEventListener('submit', (event) => {
                validatePassword();
                validateConfirmation();

                if (!event.currentTarget.checkValidity()) {
                    event.preventDefault();

                    event.currentTarget.reportValidity();
                }
            });

            validatePassword();
            validateConfirmation();
        })();
    </script>

</body>
</html>
