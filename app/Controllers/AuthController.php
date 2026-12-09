<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Session;
use App\Core\Validator;
use App\Models\User;
use App\Services\CartService;
use DomainException;
use InvalidArgumentException;
use Throwable;

final class AuthController extends Controller
{
    private const LOGIN_ATTEMPTS_KEY = 'login_attempts';

    private const MAX_LOGIN_ATTEMPTS = 5;

    private const LOGIN_LOCK_SECONDS = 300;

    private const GUEST_CART_KEY = 'commerce_guest_cart';

    private const COUPON_KEY = 'commerce_cart_coupon';

    private const MERGE_OWNER_KEY = 'commerce_merge_owner';

    /*
    |--------------------------------------------------------------------------
    | 01. Display Login Form
    |--------------------------------------------------------------------------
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

    /*
    |--------------------------------------------------------------------------
    | 02. Handle Login
    |--------------------------------------------------------------------------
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

        /*
         * Administrator must not inherit
         * guest commerce session data.
         */
        if (Auth::isAdmin()) {
            $this->clearGuestCommerceSession();

            $this->redirect('/admin', 303);
        }

        /*
         * Merge guest cart only for customers.
         */
        if (Auth::isCustomer()) {
            $redirectUrl = $this->mergeGuestCartAfterLogin();

            $this->redirect($redirectUrl, 303);
        }

        $this->redirect('/', 303);
    }

    /*
    |--------------------------------------------------------------------------
    | 03. Display Registration Form
    |--------------------------------------------------------------------------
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

    /*
    |--------------------------------------------------------------------------
    | 04. Handle Registration
    |--------------------------------------------------------------------------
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

    /*
    |--------------------------------------------------------------------------
    | 05. Handle Logout
    |--------------------------------------------------------------------------
    */

    public function logout(): void
    {
        $this->verifyPostRequest();

        /*
         * Auth::logout() clears session data,
         * regenerates the session ID and CSRF token.
         *
         * The customer's database cart is preserved.
         */
        Auth::logout();

        Session::flash(
            'success',
            'Đăng xuất thành công.'
        );

        $this->redirect('/login', 303);
    }

    /*
    |--------------------------------------------------------------------------
    | Private: Merge Guest Cart After Login
    |--------------------------------------------------------------------------
    */

    private function mergeGuestCartAfterLogin(): string
    {
        try {
            $guestItems = Session::get(
                self::GUEST_CART_KEY,
                []
            );

            $owner = Session::get(
                self::MERGE_OWNER_KEY
            );

            $userId = Auth::id();

            if ($userId === null) {
                return '/';
            }

            /*
             * Never merge a cart associated
             * with a different customer.
             */
            if (
                $owner !== null
                && $owner !== $userId
            ) {
                $this->clearGuestCommerceSession();

                return '/';
            }

            /*
             * No guest items means no database
             * merge transaction is necessary.
             */
            if ($guestItems === []) {
                Session::remove(
                    self::MERGE_OWNER_KEY
                );

                Session::remove(
                    self::COUPON_KEY
                );

                return '/';
            }

            /*
             * Bind pending guest data to
             * the authenticated customer.
             */
            Session::set(
                self::MERGE_OWNER_KEY,
                $userId
            );

            $cartService = new CartService();

            $result = $cartService->mergeGuestCart();

            $mergedQuantity = $result['merged_quantity'];

            $remainingItems = $result['remaining_items'];

            /*
             * All guest items were merged.
             */
            if ($result['complete'] === true) {
                if ($mergedQuantity > 0) {
                    Session::flash(
                        'success',
                        'Đăng nhập thành công. Đã hợp nhất '
                        . $mergedQuantity
                        . ' sản phẩm vào giỏ hàng.'
                    );
                }

                return '/cart';
            }

            /*
             * Some items could not be merged.
             * CartService preserves them in Session.
             */
            if ($remainingItems !== []) {
                Session::flash(
                    'warning',
                    'Một số sản phẩm chưa thể hợp nhất '
                    . 'do không đủ tồn kho hoặc không còn khả dụng. '
                    . 'Vui lòng kiểm tra giỏ hàng.'
                );
            }

            if ($mergedQuantity > 0) {
                Session::flash(
                    'success',
                    'Đăng nhập thành công. Đã hợp nhất '
                    . $mergedQuantity
                    . ' sản phẩm vào giỏ hàng.'
                );
            }

            return '/cart';

        } catch (Throwable $exception) {
            /*
             * Authentication must not be rolled back
             * because cart merging failed.
             *
             * Do not expose database errors or
             * automatically retry an uncertain merge.
             */
            error_log(
                '[AuthController] Guest cart merge failed: '
                . get_class($exception)
                . ' at '
                . basename($exception->getFile())
                . ':'
                . $exception->getLine()
            );

            Session::flash(
                'warning',
                'Đăng nhập thành công nhưng chưa thể xác nhận '
                . 'kết quả hợp nhất giỏ hàng. '
                . 'Vui lòng kiểm tra giỏ hàng trước khi thử lại.'
            );

            return '/cart';
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Private: Clear Guest Commerce Session
    |--------------------------------------------------------------------------
    */

    private function clearGuestCommerceSession(): void
    {
        Session::remove(
            self::GUEST_CART_KEY
        );

        Session::remove(
            self::COUPON_KEY
        );

        Session::remove(
            self::MERGE_OWNER_KEY
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Private: Registration Validation
    |--------------------------------------------------------------------------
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

        if (!mb_check_encoding($data['name'], 'UTF-8')) {
            $errors['name'][] =
                'Họ và tên chứa ký tự không hợp lệ.';
        }

        if (strlen($data['email']) > 190) {
            $errors['email'][] =
                'Email không được vượt quá 190 byte.';
        }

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

    /*
    |--------------------------------------------------------------------------
    | Private: Read POST String
    |--------------------------------------------------------------------------
    */

    private function postString(string $key): string
    {
        $value = $_POST[$key] ?? '';

        return is_string($value)
            ? $value
            : '';
    }

    /*
    |--------------------------------------------------------------------------
    | Private: HTTP Method and CSRF Protection
    |--------------------------------------------------------------------------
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

    /*
    |--------------------------------------------------------------------------
    | Private: Redirect With Validation Errors
    |--------------------------------------------------------------------------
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

    /*
    |--------------------------------------------------------------------------
    | Private: Login Rate Limit
    |--------------------------------------------------------------------------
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

    /*
    |--------------------------------------------------------------------------
    | Private: Record Login Failure
    |--------------------------------------------------------------------------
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
