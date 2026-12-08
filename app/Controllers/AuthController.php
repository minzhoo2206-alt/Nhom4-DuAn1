<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Session;
use App\Core\Validator;
use App\Models\User;
use DomainException;
use InvalidArgumentException;

final class AuthController extends Controller
{
    private const LOGIN_ATTEMPTS_KEY = 'login_attempts';

    private const MAX_LOGIN_ATTEMPTS = 5;

    private const LOGIN_LOCK_SECONDS = 300;

    /**
     * Display the login form.
     */
    public function showLogin(): void
    {
        Auth::requireGuest();

        $this->view('auth/login', [
            'title' => 'Đăng nhập',
            'csrfToken' => Csrf::token(),
            'errors' => Session::getFlash('errors', []),
            'old' => Session::getFlash('old', []),
            'success' => Session::getFlash('success'),
            'error' => Session::getFlash('error'),
        ], null);
    }

    /**
     * Handle a login request.
     */
    public function login(): void
    {
        $this->verifyPostRequest();

        Auth::requireGuest();

        $email = strtolower(
            trim($this->postString('email'))
        );

        $password = $this->postString('password');

        $old = [
            'email' => $email,
        ];

        if ($this->isLoginLimited()) {
            $this->redirectWithErrors(
                '/login',
                [
                    'email' => [
                        'Bạn đã thử đăng nhập quá nhiều lần. '
                            . 'Vui lòng thử lại sau 5 phút.',
                    ],
                ],
                $old
            );
        }

        $errors = [];

        if (
            strlen($email) > 190
            || filter_var(
                $email,
                FILTER_VALIDATE_EMAIL
            ) === false
        ) {
            $errors['email'][] =
                'Email không hợp lệ.';
        }

        if (
            $password === ''
            || strlen($password) > 72
            || str_contains($password, "\0")
        ) {
            $errors['password'][] =
                'Mật khẩu không hợp lệ.';
        }

        if ($errors !== []) {
            $this->redirectWithErrors(
                '/login',
                $errors,
                $old
            );
        }

        if (!Auth::attempt($email, $password)) {
            $this->recordLoginFailure();

            $this->redirectWithErrors(
                '/login',
                [
                    'email' => [
                        'Email hoặc mật khẩu không chính xác.',
                    ],
                ],
                $old
            );
        }

        Session::remove(
            self::LOGIN_ATTEMPTS_KEY
        );

        Session::flash(
            'success',
            'Đăng nhập thành công.'
        );

        if (Auth::isAdmin()) {
            $this->redirect('/admin', 303);
        }

        $this->redirect('/', 303);
    }

    /**
     * Display the registration form.
     */
    public function showRegister(): void
    {
        Auth::requireGuest();

        $this->view('auth/register', [
            'title' => 'Đăng ký tài khoản',
            'csrfToken' => Csrf::token(),
            'errors' => Session::getFlash('errors', []),
            'old' => Session::getFlash('old', []),
            'success' => Session::getFlash('success'),
            'error' => Session::getFlash('error'),
        ], null);
    }

    /**
     * Handle a registration request.
     */
    public function register(): void
    {
        $this->verifyPostRequest();

        Auth::requireGuest();

        $data = [
            'name' => trim(
                $this->postString('name')
            ),
            'email' => strtolower(
                trim($this->postString('email'))
            ),
            'phone' => trim(
                $this->postString('phone')
            ),
            'password' => $this->postString(
                'password'
            ),
            'password_confirmation' => $this->postString(
                'password_confirmation'
            ),
        ];

        $old = [
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'],
        ];

        $errors = $this->validateRegistration($data);

        if ($errors !== []) {
            $this->redirectWithErrors(
                '/register',
                $errors,
                $old
            );
        }

        $userModel = new User();

        if ($userModel->emailExists($data['email'])) {
            $this->redirectWithErrors(
                '/register',
                [
                    'email' => [
                        'Email này không thể sử dụng để đăng ký.',
                    ],
                ],
                $old
            );
        }

        try {
            $userModel->create(
                $data['name'],
                $data['email'],
                $data['password'],
                $data['phone'] === ''
                    ? null
                    : $data['phone']
            );
        } catch (DomainException $exception) {
            $this->redirectWithErrors(
                '/register',
                [
                    'email' => [
                        'Email này không thể sử dụng để đăng ký.',
                    ],
                ],
                $old
            );
        } catch (InvalidArgumentException $exception) {
            $this->redirectWithErrors(
                '/register',
                [
                    'general' => [
                        'Thông tin đăng ký không hợp lệ.',
                    ],
                ],
                $old
            );
        }

        Csrf::regenerate();

        Session::flash(
            'success',
            'Đăng ký thành công. Vui lòng đăng nhập.'
        );

        $this->redirect('/login', 303);
    }

    /**
     * Handle a logout request.
     */
    public function logout(): void
    {
        $this->verifyPostRequest();

        Auth::logout();

        Session::flash(
            'success',
            'Đăng xuất thành công.'
        );

        $this->redirect('/login', 303);
    }

    /**
     * Validate registration data.
     */

    /**
     * Validate registration data.
     */
    private function validateRegistration(
        array $data
    ): array {
        $validator = Validator::make(
            $data,
            [
                'name' => 'required|string|max:120',
                'email' => 'required|string|email|max:190',
                'phone' => 'nullable|string|phone|max:20',
                'password' => 'required|string|min:8',
                'password_confirmation' =>
                'required|string|same:password',
            ],
            [
                'password_confirmation.same' =>
                'Mật khẩu xác nhận không khớp.',
            ],
            [
                'name' => 'Họ và tên',
                'email' => 'Email',
                'phone' => 'Số điện thoại',
                'password' => 'Mật khẩu',
                'password_confirmation' =>
                'Mật khẩu xác nhận',
            ]
        );

        $errors = $validator->errors();

        // Validate UTF-8 encoding for the user's name.
        if (!mb_check_encoding($data['name'], 'UTF-8')) {
            $errors['name'][] =
                'Họ và tên chứa ký tự không hợp lệ.';
        }

        // Enforce the database email length limit.
        if (strlen($data['email']) > 190) {
            $errors['email'][] =
                'Email không được vượt quá 190 byte.';
        }

        // Enforce bcrypt password restrictions.
        if (
            !mb_check_encoding(
                $data['password'],
                'UTF-8'
            )
            || strlen($data['password']) > 72
            || str_contains($data['password'], "\0")
        ) {
            $errors['password'][] =
                'Mật khẩu không hợp lệ hoặc vượt quá 72 byte.';
        }

        return $errors;
    }


    /**
     * Read a string from POST data only.
     */
    private function postString(string $key): string
    {
        $value = $_POST[$key] ?? '';

        return is_string($value)
            ? $value
            : '';
    }

    /**
     * Verify HTTP method and CSRF token.
     */
    private function verifyPostRequest(): void
    {
        if (!$this->isPost()) {
            header('Allow: POST');

            $this->abort(
                405,
                'Method Not Allowed'
            );
        }

        $token = $this->postString('_token');

        if (!Csrf::verify($token)) {
            $this->abort(
                403,
                'Invalid CSRF Token'
            );
        }
    }

    /**
     * Store validation errors and redirect.
     */
    private function redirectWithErrors(
        string $url,
        array $errors,
        array $old = []
    ): never {
        Session::flash('errors', $errors);

        Session::flash('old', $old);

        $this->redirect($url, 303);
    }

    /**
     * Check the current session login limit.
     */
    private function isLoginLimited(): bool
    {
        $attempts = Session::get(
            self::LOGIN_ATTEMPTS_KEY,
            []
        );

        $expiresAt = (int) (
            $attempts['expires_at'] ?? 0
        );

        if ($expiresAt <= time()) {
            Session::remove(
                self::LOGIN_ATTEMPTS_KEY
            );

            return false;
        }

        return (int) ($attempts['count'] ?? 0)
            >= self::MAX_LOGIN_ATTEMPTS;
    }

    /**
     * Record a failed login attempt.
     */
    private function recordLoginFailure(): void
    {
        $attempts = Session::get(
            self::LOGIN_ATTEMPTS_KEY,
            []
        );

        if (
            (int) ($attempts['expires_at'] ?? 0)
            <= time()
        ) {
            $attempts = [
                'count' => 0,
                'expires_at' => time()
                    + self::LOGIN_LOCK_SECONDS,
            ];
        }

        $attempts['count'] =
            (int) ($attempts['count'] ?? 0) + 1;

        if (
            $attempts['count']
            >= self::MAX_LOGIN_ATTEMPTS
        ) {
            $attempts['expires_at'] = time()
                + self::LOGIN_LOCK_SECONDS;
        }

        Session::set(
            self::LOGIN_ATTEMPTS_KEY,
            $attempts
        );
    }
}
