<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Session;
use App\Models\CartItem;
use App\Services\CartService;
use DomainException;
use InvalidArgumentException;
use Throwable;

final class CartController extends Controller
{
    private const CART_URL = '/cart';

    private const MAX_COUPON_LENGTH = 50;

    private ?CartService $cartService = null;

    /*
    |--------------------------------------------------------------------------
    | 01. Display Cart
    |--------------------------------------------------------------------------
    */

    public function index(): void
    {
        $this->verifyGetRequest();

        $this->requireCartAccess();

        try {
            $service = $this->service();

            $cart = $service->getCart();

            $pendingItems = $cart['pending_merge']
                ? $service->getPendingGuestItems()
                : [];

        } catch (Throwable $exception) {
            $this->logException(
                'index',
                $exception
            );

            $this->abort(
                500,
                'Không thể tải giỏ hàng.'
            );
        }

        $this->view('cart/index', [
            'title' => 'Giỏ hàng',

            'cart' => $cart,

            'pendingItems' => $pendingItems,

            'csrfToken' => Csrf::token(),

            'success' => Session::getFlash(
                'success'
            ),

            'error' => Session::getFlash(
                'error'
            ),

            'warning' => Session::getFlash(
                'warning'
            ),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | 02. Add Item
    |--------------------------------------------------------------------------
    */

    public function add(): void
    {
        $this->handleMutation(
            'add',
            function (): void {
                $variantId = $this->readVariantId();

                $quantity = $this->readQuantity(1);

                $this->service()->addItem(
                    $variantId,
                    $quantity
                );

                Session::flash(
                    'success',
                    'Đã thêm sản phẩm vào giỏ hàng.'
                );
            }
        );
    }

    /*
    |--------------------------------------------------------------------------
    | 03. Update Quantity
    |--------------------------------------------------------------------------
    */

    public function update(): void
    {
        $this->handleMutation(
            'update',
            function (): void {
                $variantId = $this->readVariantId();

                $quantity = $this->readQuantity();

                $updated = $this->service()
                    ->updateQuantity(
                        $variantId,
                        $quantity
                    );

                if (!$updated) {
                    throw new DomainException(
                        'Sản phẩm không tồn tại trong giỏ hàng.'
                    );
                }

                Session::flash(
                    'success',
                    'Đã cập nhật số lượng sản phẩm.'
                );
            }
        );
    }

    /*
    |--------------------------------------------------------------------------
    | 04. Remove Item
    |--------------------------------------------------------------------------
    */

    public function remove(): void
    {
        $this->handleMutation(
            'remove',
            function (): void {
                $variantId = $this->readVariantId();

                $removed = $this->service()
                    ->removeItem($variantId);

                if (!$removed) {
                    throw new DomainException(
                        'Sản phẩm không tồn tại trong giỏ hàng.'
                    );
                }

                Session::flash(
                    'success',
                    'Đã xóa sản phẩm khỏi giỏ hàng.'
                );
            }
        );
    }

    /*
    |--------------------------------------------------------------------------
    | 05. Clear Cart
    |--------------------------------------------------------------------------
    */

    public function clear(): void
    {
        $this->handleMutation(
            'clear',
            function (): void {
                $this->service()->clearCart();

                Session::flash(
                    'success',
                    'Đã xóa toàn bộ giỏ hàng.'
                );
            }
        );
    }

    /*
    |--------------------------------------------------------------------------
    | 06. Apply Coupon
    |--------------------------------------------------------------------------
    */

    public function applyCoupon(): void
    {
        $this->handleMutation(
            'applyCoupon',
            function (): void {
                $code = $this->readCouponCode();

                $this->service()->applyCoupon(
                    $code
                );

                Session::flash(
                    'success',
                    'Đã áp dụng mã giảm giá.'
                );
            }
        );
    }

    /*
    |--------------------------------------------------------------------------
    | 07. Remove Coupon
    |--------------------------------------------------------------------------
    */

    public function removeCoupon(): void
    {
        $this->handleMutation(
            'removeCoupon',
            function (): void {
                $this->service()->removeCoupon();

                Session::flash(
                    'success',
                    'Đã gỡ mã giảm giá.'
                );
            }
        );
    }

    /*
    |--------------------------------------------------------------------------
    | 08. Merge Guest Cart
    |--------------------------------------------------------------------------
    */

    public function merge(): void
    {
        $this->handleMutation(
            'merge',
            function (): void {
                $result = $this->service()
                    ->mergeGuestCart();

                $mergedQuantity =
                    $result['merged_quantity'];

                if (!$result['complete']) {
                    Session::flash(
                        'warning',
                        sprintf(
                            'Đã gộp %d sản phẩm. '
                            . 'Một số sản phẩm chưa thể gộp '
                            . 'do không đủ tồn kho hoặc '
                            . 'không còn khả dụng.',
                            $mergedQuantity
                        )
                    );

                    return;
                }

                if ($mergedQuantity === 0) {
                    Session::flash(
                        'success',
                        'Không có sản phẩm cần gộp.'
                    );

                    return;
                }

                Session::flash(
                    'success',
                    sprintf(
                        'Đã gộp thành công %d sản phẩm.',
                        $mergedQuantity
                    )
                );
            },
            true
        );
    }

    /*
    |--------------------------------------------------------------------------
    | 09. Discard Pending Guest Items
    |--------------------------------------------------------------------------
    */

    public function discardPending(): void
    {
        $this->handleMutation(
            'discardPending',
            function (): void {
                $this->service()
                    ->discardPendingGuestItems();

                Session::flash(
                    'success',
                    'Đã bỏ các sản phẩm chưa được gộp.'
                );
            },
            true
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Private: Lazy Service Initialization
    |--------------------------------------------------------------------------
    */

    private function service(): CartService
    {
        if ($this->cartService === null) {
            $this->cartService = new CartService();
        }

        return $this->cartService;
    }

    /*
    |--------------------------------------------------------------------------
    | Private: Handle Mutation
    |--------------------------------------------------------------------------
    */

    private function handleMutation(
        string $action,
        callable $callback,
        bool $customerOnly = false
    ): never {
        $this->verifyPostRequest();

        $this->requireCartAccess(
            $customerOnly
        );

        try {
            $callback();

        } catch (InvalidArgumentException $exception) {
            Session::flash(
                'error',
                'Thông tin giỏ hàng không hợp lệ. '
                . 'Vui lòng kiểm tra lại.'
            );

        } catch (DomainException $exception) {
            Session::flash(
                'error',
                $this->businessErrorMessage(
                    $action
                )
            );

        } catch (Throwable $exception) {
            $this->logException(
                $action,
                $exception
            );

            Session::flash(
                'error',
                'Không thể xác nhận kết quả thao tác. '
                . 'Vui lòng kiểm tra lại giỏ hàng.'
            );
        }

        $this->redirect(
            self::CART_URL,
            303
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Private: HTTP Method Validation
    |--------------------------------------------------------------------------
    */

    private function verifyGetRequest(): void
    {
        $method = strtoupper(
            $_SERVER['REQUEST_METHOD'] ?? 'GET'
        );

        if ($method !== 'GET') {
            header('Allow: GET');

            $this->abort(
                405,
                'Method Not Allowed'
            );
        }
    }

    private function verifyPostRequest(): void
    {
        if (!$this->isPost()) {
            header('Allow: POST');

            $this->abort(
                405,
                'Method Not Allowed'
            );
        }

        if (!Csrf::validateRequest()) {
            $this->abort(
                403,
                'Invalid CSRF Token'
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Private: Authorization
    |--------------------------------------------------------------------------
    */

    private function requireCartAccess(
        bool $customerOnly = false
    ): void {
        $user = Auth::user();

        if ($user === null) {
            if ($customerOnly) {
                Session::flash(
                    'error',
                    'Vui lòng đăng nhập để tiếp tục.'
                );

                $this->redirect(
                    '/login',
                    303
                );
            }

            return;
        }

        if ((int) $user['role_id'] !== 2) {
            $this->abort(
                403,
                'Chỉ khách hàng mới được sử dụng giỏ hàng.'
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Private: Read Variant ID
    |--------------------------------------------------------------------------
    */

    private function readVariantId(): int
    {
        return $this->readPositiveInteger(
            'variant_id',
            PHP_INT_MAX
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Private: Read Quantity
    |--------------------------------------------------------------------------
    */

    private function readQuantity(
        ?int $default = null
    ): int {
        return $this->readPositiveInteger(
            'quantity',
            CartItem::MAX_QUANTITY,
            $default
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Private: Read Positive Integer
    |--------------------------------------------------------------------------
    */

    private function readPositiveInteger(
        string $key,
        int $maximum,
        ?int $default = null
    ): int {
        if (!array_key_exists($key, $_POST)) {
            if ($default !== null) {
                return $default;
            }

            throw new InvalidArgumentException(
                'Missing required field: ' . $key
            );
        }

        $value = $_POST[$key];

        if (
            !is_string($value)
            || strlen($value) > 19
            || !preg_match(
                '/\A[1-9][0-9]*\z/',
                $value
            )
        ) {
            throw new InvalidArgumentException(
                'Invalid integer field: ' . $key
            );
        }

        $number = filter_var(
            $value,
            FILTER_VALIDATE_INT,
            [
                'options' => [
                    'min_range' => 1,

                    'max_range' => $maximum,
                ],
            ]
        );

        if ($number === false) {
            throw new InvalidArgumentException(
                'Integer out of range: ' . $key
            );
        }

        return $number;
    }

    /*
    |--------------------------------------------------------------------------
    | Private: Read Coupon Code
    |--------------------------------------------------------------------------
    */

    private function readCouponCode(): string
    {
        $value = $_POST['coupon_code'] ?? null;

        if (
            !is_string($value)
            || strlen($value) > 256
        ) {
            throw new InvalidArgumentException(
                'Invalid coupon code.'
            );
        }

        $code = trim($value);

        if (
            $code === ''
            || strlen($code)
                > self::MAX_COUPON_LENGTH
            || !mb_check_encoding(
                $code,
                'UTF-8'
            )
            || preg_match(
                '/[\x00-\x1F\x7F]/',
                $code
            )
        ) {
            throw new InvalidArgumentException(
                'Invalid coupon code.'
            );
        }

        return $code;
    }

    /*
    |--------------------------------------------------------------------------
    | Private: Safe Business Error Messages
    |--------------------------------------------------------------------------
    */

    private function businessErrorMessage(
        string $action
    ): string {
        return match ($action) {
            'add' =>
                'Không thể thêm sản phẩm. '
                . 'Vui lòng kiểm tra tồn kho '
                . 'và trạng thái sản phẩm.',

            'update' =>
                'Không thể cập nhật số lượng. '
                . 'Vui lòng kiểm tra sản phẩm '
                . 'và tồn kho.',

            'remove' =>
                'Không thể xóa sản phẩm '
                . 'hoặc sản phẩm không tồn tại '
                . 'trong giỏ hàng.',

            'applyCoupon' =>
                'Mã giảm giá không hợp lệ '
                . 'hoặc giỏ hàng chưa đủ điều kiện '
                . 'áp dụng.',

            'merge' =>
                'Không thể gộp giỏ hàng. '
                . 'Vui lòng kiểm tra lại.',

            default =>
                'Không thể thực hiện thao tác '
                . 'trên giỏ hàng.',
        };
    }

    /*
    |--------------------------------------------------------------------------
    | Private: Error Logging
    |--------------------------------------------------------------------------
    */

    private function logException(
        string $action,
        Throwable $exception
    ): void {
        error_log(
            '[CartController]'
            . ' action=' . $action
            . ' exception=' . get_class($exception)
            . ' file=' . basename(
                $exception->getFile()
            )
            . ' line=' . $exception->getLine()
        );
    }
}
