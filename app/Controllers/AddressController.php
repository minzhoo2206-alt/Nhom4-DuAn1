<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Session;
use App\Models\Address;
use App\Models\User;
use DomainException;
use InvalidArgumentException;
use Throwable;

final class AddressController extends Controller
{
    private const BASE_URL = '/addresses';

    private const CHECKOUT_URL = '/checkout';

    private const OLD_KEY = 'address_old';

    private ?Address $addressModel = null;

    /*
    |--------------------------------------------------------------------------
    | 01. Address List
    |--------------------------------------------------------------------------
    */

    public function index(): void
    {
        $userId = $this->guard('GET');

        try {
            $addresses = $this->model()
                ->findByUserId($userId);

        } catch (Throwable $exception) {
            $this->readFailure(
                'index',
                $exception
            );
        }

        $this->renderAddress('index', [
            'title' => 'Địa chỉ nhận hàng',

            'addresses' => $addresses,

            'totalAddresses' => count($addresses),

            'isEmpty' => $addresses === [],

            'createUrl' => self::BASE_URL . '/create',

            'checkoutUrl' => self::CHECKOUT_URL,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | 02. Create Address Form
    |--------------------------------------------------------------------------
    */

    public function create(): void
    {
        $this->guard('GET');

        $returnTo = $this->readReturnTo($_GET);

        $this->renderAddress('create', [
            'title' => 'Thêm địa chỉ nhận hàng',

            'address' => [
                'recipient' => '',
                'phone' => '',
                'address' => '',
            ],

            'old' => $this->readOldInput('create'),

            'formAction' => self::BASE_URL . '/store',

            'returnTo' => $returnTo,

            'cancelUrl' => $this->destination($returnTo),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | 03. Store Address
    |--------------------------------------------------------------------------
    */

    public function store(): void
    {
        $userId = $this->guard('POST');

        $returnTo = $this->readReturnTo($_POST);

        $formUrl = $this->appendReturnTo(
            self::BASE_URL . '/create',
            $returnTo
        );

        try {
            $data = $this->readAddressInput();

            $this->model()->create(
                $userId,
                $data['recipient'],
                $data['phone'],
                $data['address']
            );

        } catch (InvalidArgumentException $exception) {
            $this->formFailure(
                'create',
                $formUrl,
                $exception->getMessage()
            );

        } catch (DomainException) {
            $this->formFailure(
                'create',
                $formUrl,
                'Không thể thêm địa chỉ nhận hàng.'
            );

        } catch (Throwable $exception) {
            $this->writeFailure(
                'store',
                $exception,
                self::BASE_URL
            );
        }

        $this->finishMutation(
            'Thêm địa chỉ nhận hàng thành công.',
            $this->destination($returnTo)
        );
    }

    /*
    |--------------------------------------------------------------------------
    | 04. Edit Address Form
    |--------------------------------------------------------------------------
    */

    public function edit(string $id): void
    {
        $userId = $this->guard('GET');

        $addressId = $this->routeId($id);

        $address = $this->findOwnedAddress(
            $addressId,
            $userId
        );

        $returnTo = $this->readReturnTo($_GET);

        $this->renderAddress('edit', [
            'title' => 'Cập nhật địa chỉ nhận hàng',

            'address' => $address,

            'old' => $this->readOldInput(
                'edit:' . $addressId
            ),

            'formAction' => self::BASE_URL
                . '/' . $addressId . '/update',

            'deleteAction' => self::BASE_URL
                . '/' . $addressId . '/delete',

            'returnTo' => $returnTo,

            'cancelUrl' => $this->destination($returnTo),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | 05. Update Address
    |--------------------------------------------------------------------------
    */

    public function update(string $id): void
    {
        $userId = $this->guard('POST');

        $addressId = $this->routeId($id);

        $this->findOwnedAddress(
            $addressId,
            $userId
        );

        $returnTo = $this->readReturnTo($_POST);

        $formUrl = $this->appendReturnTo(
            self::BASE_URL
                . '/' . $addressId . '/edit',
            $returnTo
        );

        try {
            $data = $this->readAddressInput();

            $updated = $this->model()->update(
                $addressId,
                $userId,
                $data['recipient'],
                $data['phone'],
                $data['address']
            );

        } catch (InvalidArgumentException $exception) {
            $this->formFailure(
                'edit:' . $addressId,
                $formUrl,
                $exception->getMessage()
            );

        } catch (DomainException) {
            $this->formFailure(
                'edit:' . $addressId,
                $formUrl,
                'Không thể cập nhật địa chỉ nhận hàng.'
            );

        } catch (Throwable $exception) {
            $this->writeFailure(
                'update',
                $exception,
                self::BASE_URL
            );
        }

        if (!$updated) {
            $this->abort(
                404,
                'Không tìm thấy địa chỉ nhận hàng.'
            );
        }

        $this->finishMutation(
            'Cập nhật địa chỉ nhận hàng thành công.',
            $this->destination($returnTo)
        );
    }

    /*
    |--------------------------------------------------------------------------
    | 06. Delete Address
    |--------------------------------------------------------------------------
    */

    public function delete(string $id): void
    {
        $userId = $this->guard('POST');

        $addressId = $this->routeId($id);

        $returnTo = $this->readReturnTo($_POST);

        try {
            $deleted = $this->model()->delete(
                $addressId,
                $userId
            );

        } catch (Throwable $exception) {
            $this->writeFailure(
                'delete',
                $exception,
                self::BASE_URL
            );
        }

        if (!$deleted) {
            $this->abort(
                404,
                'Không tìm thấy địa chỉ nhận hàng.'
            );
        }

        $this->finishMutation(
            'Xóa địa chỉ nhận hàng thành công.',
            $this->destination($returnTo)
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Private: Lazy Model Initialization
    |--------------------------------------------------------------------------
    */

    private function model(): Address
    {
        return $this->addressModel
            ??= new Address();
    }

    /*
    |--------------------------------------------------------------------------
    | Private: Authorization and CSRF
    |--------------------------------------------------------------------------
    */

    private function guard(string $method): int
    {
        $actual = strtoupper(
            $_SERVER['REQUEST_METHOD'] ?? ''
        );

        if ($actual !== $method) {
            header('Allow: ' . $method);

            $this->abort(
                405,
                'Method Not Allowed'
            );
        }

        if (
            $method === 'POST'
            && !Csrf::validateRequest()
        ) {
            $this->abort(
                403,
                'Invalid CSRF Token'
            );
        }

        $user = Auth::user();

        if ($user === null) {
            Session::flash(
                'error',
                'Vui lòng đăng nhập để quản lý địa chỉ.'
            );

            $this->redirect('/login', 303);
        }

        if (
            (int) $user['role_id']
            !== User::ROLE_CUSTOMER
        ) {
            $this->abort(
                403,
                'Bạn không có quyền truy cập trang này.'
            );
        }

        return (int) $user['id'];
    }

    /*
    |--------------------------------------------------------------------------
    | Private: Ownership Protection
    |--------------------------------------------------------------------------
    */

    private function findOwnedAddress(
        int $addressId,
        int $userId
    ): array {
        try {
            $address = $this->model()
                ->findOwnedById(
                    $addressId,
                    $userId
                );

        } catch (Throwable $exception) {
            $this->readFailure(
                'findOwnedAddress',
                $exception
            );
        }

        if ($address === null) {
            $this->abort(
                404,
                'Không tìm thấy địa chỉ nhận hàng.'
            );
        }

        return $address;
    }

    /*
    |--------------------------------------------------------------------------
    | Private: Input Validation
    |--------------------------------------------------------------------------
    */

    private function readAddressInput(): array
    {
        return [
            'recipient' => $this->readText(
                $_POST['recipient'] ?? null,
                Address::MAX_RECIPIENT_LENGTH,
                'Tên người nhận'
            ),

            'phone' => $this->normalizePhone(
                $_POST['phone'] ?? null
            ),

            'address' => $this->readText(
                $_POST['address'] ?? null,
                Address::MAX_ADDRESS_LENGTH,
                'Địa chỉ nhận hàng'
            ),
        ];
    }

    private function readText(
        mixed $value,
        int $maxLength,
        string $field
    ): string {
        if (
            !is_string($value)
            || strlen($value) > ($maxLength * 4 + 256)
            || !mb_check_encoding($value, 'UTF-8')
            || preg_match('/[\x00-\x1F\x7F]/', $value)
        ) {
            throw new InvalidArgumentException(
                $field . ' không hợp lệ.'
            );
        }

        $value = trim($value);

        if (
            $value === ''
            || preg_match(
                '/\A[\s\p{Z}]+\z/u',
                $value
            )
        ) {
            throw new InvalidArgumentException(
                $field . ' không được để trống.'
            );
        }

        if (
            mb_strlen($value, 'UTF-8')
            > $maxLength
        ) {
            throw new InvalidArgumentException(
                $field
                . ' không được vượt quá '
                . $maxLength
                . ' ký tự.'
            );
        }

        return $value;
    }

    private function normalizePhone(
        mixed $value
    ): string {
        $phone = $this->readText(
            $value,
            Address::MAX_PHONE_LENGTH,
            'Số điện thoại'
        );

        if (!preg_match(
            '/\A(?:0|\+84)[35789][0-9]{8}\z/',
            $phone
        )) {
            throw new InvalidArgumentException(
                'Số điện thoại Việt Nam không hợp lệ.'
            );
        }

        if (str_starts_with($phone, '+84')) {
            $phone = '0' . substr($phone, 3);
        }

        return $phone;
    }

    /*
    |--------------------------------------------------------------------------
    | Private: Route ID Validation
    |--------------------------------------------------------------------------
    */

    private function parsePositiveId(
        mixed $value
    ): int {
        if (
            !is_string($value)
            || strlen($value) > 19
            || !preg_match(
                '/\A[1-9][0-9]*\z/',
                $value
            )
        ) {
            throw new InvalidArgumentException(
                'Invalid address ID.'
            );
        }

        $id = filter_var(
            $value,
            FILTER_VALIDATE_INT,
            [
                'options' => [
                    'min_range' => 1,
                    'max_range' => PHP_INT_MAX,
                ],
            ]
        );

        if ($id === false) {
            throw new InvalidArgumentException(
                'Address ID out of range.'
            );
        }

        return $id;
    }

    private function routeId(string $id): int
    {
        try {
            return $this->parsePositiveId($id);

        } catch (InvalidArgumentException) {
            $this->abort(
                404,
                'Không tìm thấy địa chỉ nhận hàng.'
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Private: Safe Checkout Redirect
    |--------------------------------------------------------------------------
    */

    private function readReturnTo(
        array $source
    ): string {
        $value = $source['return_to'] ?? null;

        return $value === 'checkout'
            ? 'checkout'
            : 'addresses';
    }

    private function destination(
        string $returnTo
    ): string {
        return $returnTo === 'checkout'
            ? self::CHECKOUT_URL
            : self::BASE_URL;
    }

    private function appendReturnTo(
        string $url,
        string $returnTo
    ): string {
        return $returnTo === 'checkout'
            ? $url . '?return_to=checkout'
            : $url;
    }

    /*
    |--------------------------------------------------------------------------
    | Private: View Rendering
    |--------------------------------------------------------------------------
    */

    private function renderAddress(
        string $view,
        array $data
    ): void {
        $this->view(
            'addresses/' . $view,
            array_merge($data, [
                'addressesUrl' => self::BASE_URL,

                'csrfToken' => Csrf::token(),

                'maxRecipientLength' =>
                    Address::MAX_RECIPIENT_LENGTH,

                'maxPhoneLength' =>
                    Address::MAX_PHONE_LENGTH,

                'maxAddressLength' =>
                    Address::MAX_ADDRESS_LENGTH,

                'success' =>
                    Session::getFlash('success'),

                'error' =>
                    Session::getFlash('error'),

                'warning' =>
                    Session::getFlash('warning'),
            ])
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Private: Old Form Input
    |--------------------------------------------------------------------------
    */

    private function collectOldInput(): array
    {
        $old = [];

        $fields = [
            'recipient' =>
                Address::MAX_RECIPIENT_LENGTH,

            'phone' =>
                Address::MAX_PHONE_LENGTH,

            'address' =>
                Address::MAX_ADDRESS_LENGTH,
        ];

        foreach ($fields as $key => $maxLength) {
            $value = $_POST[$key] ?? null;

            if (
                is_string($value)
                && strlen($value) <= $maxLength * 4
                && mb_check_encoding($value, 'UTF-8')
                && mb_strlen($value, 'UTF-8')
                    <= $maxLength
                && !preg_match(
                    '/[\x00-\x1F\x7F]/',
                    $value
                )
            ) {
                $old[$key] = $value;
            }
        }

        return $old;
    }

    private function readOldInput(
        string $context
    ): array {
        $old = Session::getFlash(
            self::OLD_KEY
        );

        if (
            !is_array($old)
            || ($old['context'] ?? null) !== $context
            || !is_array($old['data'] ?? null)
        ) {
            return [];
        }

        return $old['data'];
    }

    private function formFailure(
        string $context,
        string $url,
        string $message
    ): never {
        Session::flash(
            self::OLD_KEY,
            [
                'context' => $context,
                'data' => $this->collectOldInput(),
            ]
        );

        Session::flash('error', $message);

        $this->redirect($url, 303);
    }

    /*
    |--------------------------------------------------------------------------
    | Private: Response and Error Handling
    |--------------------------------------------------------------------------
    */

    private function finishMutation(
        string $message,
        string $url
    ): never {
        try {
            Session::flash(
                'success',
                $message
            );

        } catch (Throwable $exception) {
            $this->logException(
                'postMutationSession',
                $exception
            );
        }

        $this->redirect($url, 303);
    }

    private function readFailure(
        string $action,
        Throwable $exception
    ): never {
        $this->logException(
            $action,
            $exception
        );

        $this->abort(
            500,
            'Không thể tải thông tin địa chỉ.'
        );
    }

    private function writeFailure(
        string $action,
        Throwable $exception,
        string $url
    ): never {
        $this->logException(
            $action,
            $exception
        );

        Session::flash(
            'error',
            'Chưa thể xác nhận kết quả cập nhật. '
            . 'Vui lòng kiểm tra địa chỉ trước khi thử lại.'
        );

        $this->redirect($url, 303);
    }

    private function logException(
        string $action,
        Throwable $exception
    ): void {
        error_log(
            '[AddressController]'
            . ' action=' . $action
            . ' exception=' . get_class($exception)
            . ' file=' . basename(
                $exception->getFile()
            )
            . ' line=' . $exception->getLine()
        );
    }
}
