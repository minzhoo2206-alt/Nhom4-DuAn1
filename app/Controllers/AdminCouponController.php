<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\Session;
use App\Models\Coupon;
use App\Models\CouponUsage;
use App\Models\User;
use DateTimeImmutable;
use DateTimeZone;
use DomainException;
use InvalidArgumentException;
use RuntimeException;
use PDO;
use Throwable;

final class AdminCouponController extends Controller
{
    private const BASE_URL = '/admin/coupons';

    private const PER_PAGE = 20;

    private const OLD_KEY = 'admin_coupon_old';

    private ?PDO $pdo = null;

    private ?Coupon $couponModel = null;

    private ?CouponUsage $usageModel = null;

    /*
    |--------------------------------------------------------------------------
    | 01. Coupon List
    |--------------------------------------------------------------------------
    */

    public function index(): void
    {
        $this->guard('GET');

        $page = $this->readPage();

        try {
            $model = $this->coupons();

            $total = $model->count();

            $pagination = $this->buildPagination(
                $page,
                $total
            );

            $coupons = $model->getPaginated(
                self::PER_PAGE,
                $pagination['offset']
            );

            $summary = [
                'total_coupons' => $total,

                'active_coupons' => $model->count(
                    Coupon::STATUS_ACTIVE
                ),

                'inactive_coupons' => $model->count(
                    Coupon::STATUS_INACTIVE
                ),

                'usage_summary' => $this
                    ->usageModel()
                    ->getSummary(),
            ];

        } catch (Throwable $exception) {
            $this->readFailure('index', $exception);
        }

        $this->renderAdmin('index', [
            'title' => 'Quản lý mã giảm giá',
            'coupons' => $coupons,
            'pagination' => $pagination,
            'summary' => $summary,
            'isEmpty' => $coupons === [],
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | 02. Create Form
    |--------------------------------------------------------------------------
    */

    public function create(): void
    {
        $this->guard('GET');

        $this->renderAdmin('create', [
            'title' => 'Tạo mã giảm giá',

            'coupon' => [
                'code' => '',
                'discount' => '',
                'expires_at' => '',
                'limit_count' => '',
                'active' => Coupon::STATUS_INACTIVE,
            ],

            'formAction' => self::BASE_URL . '/store',

            'old' => $this->readOldInput('create'),

            'timezone' => $this->timezone()->getName(),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | 03. Store Coupon
    |--------------------------------------------------------------------------
    */

    public function store(): void
    {
        $this->guard('POST');

        $formUrl = self::BASE_URL . '/create';

        try {
            $data = $this->readCouponInput();

            $this->requireFutureExpiry(
                $data['expires_at']
            );

            $id = $this->coupons()->create(
                $data['code'],
                $data['discount'],
                $data['expires_at'],
                $data['limit_count'],
                Coupon::STATUS_INACTIVE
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
                'Mã giảm giá đã tồn tại hoặc không hợp lệ.'
            );

        } catch (Throwable $exception) {
            $this->writeFailure(
                'store',
                $exception,
                self::BASE_URL
            );
        }

        $this->finishMutation(
            'Tạo mã giảm giá thành công. '
            . 'Mã đang ở trạng thái chưa kích hoạt.',
            $this->editUrl($id)
        );
    }

    /*
    |--------------------------------------------------------------------------
    | 04. Edit Form
    |--------------------------------------------------------------------------
    */

    public function edit(string $id): void
    {
        $this->guard('GET');

        $couponId = $this->routeId($id);

        $coupon = $this->findCoupon($couponId);

        $this->renderAdmin('edit', [
            'title' => 'Cập nhật mã giảm giá',

            'coupon' => $coupon,

            'formAction' => self::BASE_URL
                . '/' . $couponId . '/update',

            'old' => $this->readOldInput(
                'edit:' . $couponId
            ),

            'timezone' => $this->timezone()->getName(),

            'canActivate' => !$coupon['is_active']
                && !$coupon['is_expired']
                && $coupon['remaining_count'] > 0
                && $coupon['discount'] > 0,

            'canDeactivate' => $coupon['is_active'],

            'canChangeCode' => $coupon['used_count'] === 0,

            'activateAction' => self::BASE_URL
                . '/' . $couponId . '/activate',

            'deactivateAction' => self::BASE_URL
                . '/' . $couponId . '/deactivate',

            'usagesUrl' => self::BASE_URL
                . '/' . $couponId . '/usages',
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | 05. Update Coupon
    |--------------------------------------------------------------------------
    */

    public function update(string $id): void
    {
        $this->guard('POST');

        $couponId = $this->routeId($id);

        $this->findCoupon($couponId);

        $formUrl = $this->editUrl($couponId);

        try {
            $data = $this->readCouponInput();

            $this->runAtomic(
                function () use ($couponId, $data): void {
                    $model = $this->coupons();

                    $current = $model->lockForUpdate(
                        $couponId
                    );

                    if ($current === null) {
                        throw new DomainException(
                            'Coupon not found.'
                        );
                    }

                    $this->validateUpdate(
                        $current,
                        $data
                    );

                    $updated = $model->update(
                        $couponId,
                        $data['code'],
                        $data['discount'],
                        $data['expires_at'],
                        $data['limit_count']
                    );

                    if (!$updated) {
                        throw new RuntimeException(
                            'Cannot update coupon.'
                        );
                    }
                }
            );

        } catch (InvalidArgumentException $exception) {
            $this->formFailure(
                'edit:' . $couponId,
                $formUrl,
                $exception->getMessage()
            );

        } catch (DomainException) {
            $this->formFailure(
                'edit:' . $couponId,
                $formUrl,
                'Không thể cập nhật. '
                . 'Vui lòng kiểm tra mã giảm giá.'
            );

        } catch (Throwable $exception) {
            $this->writeFailure(
                'update',
                $exception,
                $formUrl
            );
        }

        $this->finishMutation(
            'Cập nhật mã giảm giá thành công.',
            $formUrl
        );
    }

    /*
    |--------------------------------------------------------------------------
    | 06. Activate Coupon
    |--------------------------------------------------------------------------
    */

    public function activate(string $id): void
    {
        $this->changeStatus(
            $id,
            Coupon::STATUS_ACTIVE
        );
    }

    /*
    |--------------------------------------------------------------------------
    | 07. Deactivate Coupon
    |--------------------------------------------------------------------------
    */

    public function deactivate(string $id): void
    {
        $this->changeStatus(
            $id,
            Coupon::STATUS_INACTIVE
        );
    }

    /*
    |--------------------------------------------------------------------------
    | 08. Coupon Usage History
    |--------------------------------------------------------------------------
    */

    public function usages(string $id): void
    {
        $this->guard('GET');

        $couponId = $this->routeId($id);

        $page = $this->readPage();

        $coupon = $this->findCoupon($couponId);

        try {
            $model = $this->usageModel();

            $total = $model->countByCouponId(
                $couponId
            );

            $pagination = $this->buildPagination(
                $page,
                $total
            );

            $usages = $model->getPaginated(
                self::PER_PAGE,
                $pagination['offset'],
                $couponId
            );

            $summary = $model->getSummary(
                $couponId
            );

        } catch (Throwable $exception) {
            $this->readFailure(
                'usages',
                $exception
            );
        }

        $this->renderAdmin('usages', [
            'title' => 'Lịch sử sử dụng mã giảm giá',
            'coupon' => $coupon,
            'usages' => $usages,
            'pagination' => $pagination,
            'summary' => $summary,
            'isEmpty' => $usages === [],
            'editUrl' => $this->editUrl($couponId),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Private: Change Status
    |--------------------------------------------------------------------------
    */

    private function changeStatus(
        string $id,
        int $status
    ): never {
        $this->guard('POST');

        $couponId = $this->routeId($id);

        $this->findCoupon($couponId);

        $url = $this->editUrl($couponId);

        try {
            $changed = $this->runAtomic(
                function () use (
                    $couponId,
                    $status
                ): bool {
                    $model = $this->coupons();

                    $coupon = $model->lockForUpdate(
                        $couponId
                    );

                    if ($coupon === null) {
                        throw new DomainException(
                            'Coupon not found.'
                        );
                    }

                    if ($coupon['active'] === $status) {
                        return false;
                    }

                    if ($status === Coupon::STATUS_ACTIVE) {
                        $this->validateActivation(
                            $coupon
                        );

                        $updated = $model->activate(
                            $couponId
                        );
                    } else {
                        $updated = $model->deactivate(
                            $couponId
                        );
                    }

                    if (!$updated) {
                        throw new RuntimeException(
                            'Cannot change coupon status.'
                        );
                    }

                    return true;
                }
            );

        } catch (InvalidArgumentException $exception) {
            Session::flash(
                'error',
                $exception->getMessage()
            );

            $this->redirect($url, 303);

        } catch (DomainException) {
            Session::flash(
                'error',
                'Không thể thay đổi trạng thái mã giảm giá.'
            );

            $this->redirect($url, 303);

        } catch (Throwable $exception) {
            $this->writeFailure(
                'changeStatus',
                $exception,
                $url
            );
        }

        $message = !$changed
            ? 'Mã giảm giá đã ở trạng thái yêu cầu.'
            : (
                $status === Coupon::STATUS_ACTIVE
                    ? 'Kích hoạt mã giảm giá thành công.'
                    : 'Vô hiệu hóa mã giảm giá thành công.'
            );

        $this->finishMutation($message, $url);
    }

    /*
    |--------------------------------------------------------------------------
    | Private: Input Validation
    |--------------------------------------------------------------------------
    */

    private function readCouponInput(): array
    {
        $rawCode = $this->readPostString(
            'code',
            100
        );

        try {
            $code = Coupon::normalizeCode(
                $rawCode
            );
        } catch (InvalidArgumentException) {
            throw new InvalidArgumentException(
                'Mã giảm giá không hợp lệ.'
            );
        }

        $discount = $this->parseInteger(
            $_POST['discount'] ?? null,
            1,
            Coupon::MAX_DISCOUNT
        );

        $limitCount = $this->parseInteger(
            $_POST['limit_count'] ?? null,
            1,
            Coupon::MAX_LIMIT_COUNT
        );

        $expiresAt = $this->normalizeExpiry(
            $this->readPostString(
                'expires_at',
                19
            )
        );

        return [
            'code' => $code,
            'discount' => $discount,
            'expires_at' => $expiresAt,
            'limit_count' => $limitCount,
        ];
    }

    private function readPostString(
        string $key,
        int $maxLength
    ): string {
        $value = $_POST[$key] ?? null;

        if (
            !is_string($value)
            || strlen($value) > $maxLength
            || !mb_check_encoding($value, 'UTF-8')
            || preg_match('/[\x00-\x1F\x7F]/', $value)
            || trim($value) === ''
        ) {
            throw new InvalidArgumentException(
                'Dữ liệu biểu mẫu không hợp lệ.'
            );
        }

        return trim($value);
    }

    private function parseInteger(
        mixed $value,
        int $min,
        int $max
    ): int {
        if (
            !is_string($value)
            || strlen($value) > 19
            || !preg_match(
                '/\A(?:0|[1-9][0-9]*)\z/',
                $value
            )
        ) {
            throw new InvalidArgumentException(
                'Giá trị số không hợp lệ.'
            );
        }

        $number = filter_var(
            $value,
            FILTER_VALIDATE_INT,
            [
                'options' => [
                    'min_range' => $min,
                    'max_range' => $max,
                ],
            ]
        );

        if ($number === false) {
            throw new InvalidArgumentException(
                'Giá trị số nằm ngoài giới hạn cho phép.'
            );
        }

        return $number;
    }

    /*
    |--------------------------------------------------------------------------
    | Private: Expiry Validation
    |--------------------------------------------------------------------------
    */

    private function timezone(): DateTimeZone
    {
        return new DateTimeZone(
            $_ENV['APP_TIMEZONE']
                ?? 'Asia/Ho_Chi_Minh'
        );
    }

    private function normalizeExpiry(
        string $value
    ): string {
        if (preg_match(
            '/\A\d{4}-\d{2}-\d{2}T\d{2}:\d{2}\z/',
            $value
        )) {
            $value = str_replace(
                'T',
                ' ',
                $value
            ) . ':00';
        }

        if (!preg_match(
            '/\A[1-9][0-9]{3}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}\z/',
            $value
        )) {
            throw new InvalidArgumentException(
                'Thời gian hết hạn không hợp lệ.'
            );
        }

        $date = DateTimeImmutable::createFromFormat(
            '!Y-m-d H:i:s',
            $value,
            $this->timezone()
        );

        $errors = DateTimeImmutable::getLastErrors();

        if (
            $date === false
            || (
                $errors !== false
                && (
                    $errors['warning_count'] > 0
                    || $errors['error_count'] > 0
                )
            )
            || $date->format('Y-m-d H:i:s') !== $value
        ) {
            throw new InvalidArgumentException(
                'Ngày giờ hết hạn không tồn tại.'
            );
        }

        return $value;
    }

    private function requireFutureExpiry(
        string $expiresAt
    ): void {
        $date = new DateTimeImmutable(
            $expiresAt,
            $this->timezone()
        );

        $now = new DateTimeImmutable(
            'now',
            $this->timezone()
        );

        if ($date <= $now) {
            throw new InvalidArgumentException(
                'Thời gian hết hạn phải ở tương lai.'
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Private: Business Validation
    |--------------------------------------------------------------------------
    */

    private function validateUpdate(
        array $current,
        array $data
    ): void {
        if (
            $current['used_count'] > 0
            && $data['code'] !== $current['code']
        ) {
            throw new InvalidArgumentException(
                'Không thể đổi tên mã đã được sử dụng.'
            );
        }

        if (
            $data['limit_count']
            < $current['used_count']
        ) {
            throw new InvalidArgumentException(
                'Giới hạn không được nhỏ hơn '
                . 'số lượt đã sử dụng.'
            );
        }

        if (
            $data['expires_at']
            !== $current['expires_at']
        ) {
            $this->requireFutureExpiry(
                $data['expires_at']
            );
        }
    }

    private function validateActivation(
        array $coupon
    ): void {
        $this->requireFutureExpiry(
            $coupon['expires_at']
        );

        if ($coupon['remaining_count'] <= 0) {
            throw new InvalidArgumentException(
                'Mã giảm giá đã hết lượt sử dụng.'
            );
        }

        if ($coupon['discount'] <= 0) {
            throw new InvalidArgumentException(
                'Giá trị giảm phải lớn hơn 0.'
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Private: Pagination and Route ID
    |--------------------------------------------------------------------------
    */

    private function readPage(): int
    {
        if (!array_key_exists('page', $_GET)) {
            return 1;
        }

        try {
            return $this->parseInteger(
                $_GET['page'],
                1,
                PHP_INT_MAX
            );
        } catch (InvalidArgumentException) {
            $this->abort(
                400,
                'Số trang không hợp lệ.'
            );
        }
    }

    private function routeId(string $id): int
    {
        try {
            return $this->parseInteger(
                $id,
                1,
                PHP_INT_MAX
            );
        } catch (InvalidArgumentException) {
            $this->abort(
                404,
                'Không tìm thấy mã giảm giá.'
            );
        }
    }

    private function buildPagination(
        int $page,
        int $total
    ): array {
        $totalPages = max(
            1,
            intdiv($total, self::PER_PAGE)
                + (
                    $total % self::PER_PAGE === 0
                        ? 0
                        : 1
                )
        );

        $page = max(
            1,
            min($page, $totalPages)
        );

        return [
            'page' => $page,
            'per_page' => self::PER_PAGE,
            'total' => $total,
            'total_pages' => $totalPages,
            'offset' => ($page - 1) * self::PER_PAGE,
            'has_previous' => $page > 1,
            'has_next' => $page < $totalPages,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Private: Authorization and CSRF
    |--------------------------------------------------------------------------
    */

    private function guard(string $method): void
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

        $user = Auth::user();

        if ($user === null) {
            Session::flash(
                'error',
                'Vui lòng đăng nhập tài khoản quản trị.'
            );

            $this->redirect('/login', 303);
        }

        if (
            (int) $user['role_id']
            !== User::ROLE_ADMIN
        ) {
            $this->abort(
                403,
                'Bạn không có quyền quản lý mã giảm giá.'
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
    }

    /*
    |--------------------------------------------------------------------------
    | Private: Database and Transaction
    |--------------------------------------------------------------------------
    */

    private function connection(): PDO
    {
        return $this->pdo
            ??= Database::getConnection();
    }

    private function coupons(): Coupon
    {
        return $this->couponModel
            ??= new Coupon(
                $this->connection()
            );
    }

    private function usageModel(): CouponUsage
    {
        return $this->usageModel
            ??= new CouponUsage(
                $this->connection()
            );
    }

    private function runAtomic(
        callable $callback
    ): mixed {
        $pdo = $this->connection();

        if ($pdo->inTransaction()) {
            throw new RuntimeException(
                'Unexpected active transaction.'
            );
        }

        if (!$pdo->beginTransaction()) {
            throw new RuntimeException(
                'Cannot begin transaction.'
            );
        }

        try {
            $result = $callback();

            if (!$pdo->commit()) {
                throw new RuntimeException(
                    'Cannot commit transaction.'
                );
            }

            return $result;

        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                if (!$pdo->rollBack()) {
                    throw new RuntimeException(
                        'Cannot roll back transaction.',
                        0,
                        $exception
                    );
                }
            }

            throw $exception;
        }
    }

    private function findCoupon(int $id): array
    {
        try {
            $coupon = $this->coupons()
                ->findById($id);

        } catch (Throwable $exception) {
            $this->readFailure(
                'findCoupon',
                $exception
            );
        }

        if ($coupon === null) {
            $this->abort(
                404,
                'Không tìm thấy mã giảm giá.'
            );
        }

        return $coupon;
    }

    /*
    |--------------------------------------------------------------------------
    | Private: View and Form State
    |--------------------------------------------------------------------------
    */

    private function renderAdmin(
        string $view,
        array $data
    ): void {
        $this->view(
            'admin/coupons/' . $view,
            array_merge($data, [
                'couponsUrl' => self::BASE_URL,
                'csrfToken' => Csrf::token(),
                'success' => Session::getFlash('success'),
                'error' => Session::getFlash('error'),
                'warning' => Session::getFlash('warning'),
            ]),
            'layouts/admin'
        );
    }

    private function editUrl(int $id): string
    {
        return self::BASE_URL
            . '/' . $id . '/edit';
    }

    private function collectOldInput(): array
    {
        $old = [];

        foreach ([
            'code',
            'discount',
            'expires_at',
            'limit_count',
        ] as $key) {
            $value = $_POST[$key] ?? null;

            if (
                is_string($value)
                && strlen($value) <= 100
                && mb_check_encoding($value, 'UTF-8')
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
            'Không thể tải dữ liệu mã giảm giá.'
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
            . 'Vui lòng kiểm tra dữ liệu trước khi thử lại.'
        );

        $this->redirect($url, 303);
    }

    private function logException(
        string $action,
        Throwable $exception
    ): void {
        error_log(
            '[AdminCouponController]'
            . ' action=' . $action
            . ' exception=' . get_class($exception)
            . ' file=' . basename(
                $exception->getFile()
            )
            . ' line=' . $exception->getLine()
        );
    }
}
