<?php

declare(strict_types=1);

use App\Controllers\AuthController;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\Session;
use App\Core\Validator;
use App\Core\View;
use App\Models\User;
use Dotenv\Dotenv;

/*
|--------------------------------------------------------------------------
| CLI Protection
|--------------------------------------------------------------------------
*/

if (PHP_SAPI !== 'cli') {
    http_response_code(403);

    exit('403 - CLI only.');
}

/*
|--------------------------------------------------------------------------
| Output Buffer
|--------------------------------------------------------------------------
*/

ob_start();

error_reporting(E_ALL);

ini_set('display_errors', '1');

/*
|--------------------------------------------------------------------------
| Test State
|--------------------------------------------------------------------------
*/

$total = 0;
$passed = 0;
$failed = 0;
$fatal = false;

$pdo = null;

$transactionStarted = false;

$cleanupEmails = [];

$startedAt = microtime(true);

/*
|--------------------------------------------------------------------------
| Test Helpers
|--------------------------------------------------------------------------
*/

function section(string $title): void
{
    echo PHP_EOL;
    echo str_repeat('-', 60) . PHP_EOL;
    echo $title . PHP_EOL;
    echo str_repeat('-', 60) . PHP_EOL;
}

function test(
    string $name,
    callable $callback
): void {
    global $total, $passed, $failed;

    $total++;

    try {
        $result = $callback();

        if ($result !== true) {
            throw new RuntimeException(
                'Expected true.'
            );
        }

        $passed++;

        printf(
            "[PASS] %02d - %s\n",
            $total,
            $name
        );

    } catch (Throwable $exception) {
        $failed++;

        printf(
            "[FAIL] %02d - %s\n",
            $total,
            $name
        );

        echo '       Error type: '
            . get_class($exception)
            . PHP_EOL;
    }
}

function expectException(
    callable $callback,
    string $exceptionClass
): bool {
    try {
        $callback();

        return false;

    } catch (Throwable $exception) {
        return $exception instanceof $exceptionClass;
    }
}

function renderView(
    string $view,
    array $data = []
): string {
    $bufferLevel = ob_get_level();

    ob_start();

    try {
        View::render(
            $view,
            $data,
            null
        );

        return (string) ob_get_clean();

    } catch (Throwable $exception) {
        while (ob_get_level() > $bufferLevel) {
            ob_end_clean();
        }

        throw $exception;
    }
}

/*
|--------------------------------------------------------------------------
| Bootstrap
|--------------------------------------------------------------------------
*/

try {
    $basePath = dirname(__DIR__);

    require $basePath . '/vendor/autoload.php';

    $dotenv = Dotenv::createImmutable($basePath);

    $dotenv->load();

    if (($_ENV['APP_ENV'] ?? '') !== 'local') {
        throw new RuntimeException(
            'Tests require APP_ENV=local.'
        );
    }

    date_default_timezone_set(
        $_ENV['APP_TIMEZONE'] ?? 'Asia/Ho_Chi_Minh'
    );

    /*
    |--------------------------------------------------------------------------
    | Isolated CLI Session
    |--------------------------------------------------------------------------
    */

    ini_set('session.use_strict_mode', '1');

    ini_set('session.use_only_cookies', '1');

    ini_set('session.use_cookies', '0');

    ini_set('session.cache_limiter', '');

    session_name('PHONE_STORE_AUTH_TEST');

    if (!session_start()) {
        throw new RuntimeException(
            'Unable to start test session.'
        );
    }

    Session::clear();

    echo str_repeat('=', 60) . PHP_EOL;
    echo 'PHONE STORE - AUTHENTICATION TEST' . PHP_EOL;
    echo str_repeat('=', 60) . PHP_EOL;

    /*
    |--------------------------------------------------------------------------
    | A. Session Tests (8)
    |--------------------------------------------------------------------------
    */

    section('A. SESSION TESTS');

    test('Session is active', function (): bool {
        return Session::isStarted();
    });

    test('Session set and get', function (): bool {
        Session::set('test_value', 'hello');

        return Session::get('test_value') === 'hello';
    });

    test('Session default value', function (): bool {
        return Session::get(
            'missing_key',
            'default'
        ) === 'default';
    });

    test('Session preserves null values', function (): bool {
        Session::set('nullable_key', null);

        return Session::has('nullable_key')
            && Session::get('nullable_key') === null;
    });

    test('Session remove', function (): bool {
        Session::set('remove_key', 'value');

        Session::remove('remove_key');

        return !Session::has('remove_key');
    });

    test('Session pull consumes value', function (): bool {
        Session::set('pull_key', 'value');

        return Session::pull('pull_key') === 'value'
            && !Session::has('pull_key');
    });

    test('Flash message is consumed once', function (): bool {
        Session::flash('notice', 'Test message');

        return Session::hasFlash('notice')
            && Session::getFlash('notice') === 'Test message'
            && !Session::hasFlash('notice');
    });

    test('Session ID regeneration', function (): bool {
        $oldId = session_id();

        Session::regenerate();

        return session_id() !== ''
            && session_id() !== $oldId;
    });

    /*
    |--------------------------------------------------------------------------
    | B. CSRF Tests (7)
    |--------------------------------------------------------------------------
    */

    section('B. CSRF PROTECTION TESTS');

    test('CSRF token format', function (): bool {
        $token = Csrf::token();

        return strlen($token) === 64
            && ctype_xdigit($token);
    });

    test('CSRF token remains stable', function (): bool {
        return Csrf::token() === Csrf::token();
    });

    test('Valid CSRF token accepted', function (): bool {
        return Csrf::verify(Csrf::token());
    });

    test('Invalid CSRF token rejected', function (): bool {
        $token = Csrf::token();

        $invalid = (
            $token[0] === 'a' ? 'b' : 'a'
        ) . substr($token, 1);

        return !Csrf::verify($invalid);
    });

    test('Malformed CSRF values rejected', function (): bool {
        return !Csrf::verify(null)
            && !Csrf::verify([])
            && !Csrf::verify('')
            && !Csrf::verify('invalid');
    });

    test('CSRF hidden field generated', function (): bool {
        $field = Csrf::field();

        return str_contains($field, 'type="hidden"')
            && str_contains($field, 'name="_token"')
            && str_contains($field, Csrf::token());
    });

    test('CSRF regeneration invalidates old token', function (): bool {
        $oldToken = Csrf::token();

        $newToken = Csrf::regenerate();

        return $newToken !== $oldToken
            && !Csrf::verify($oldToken)
            && Csrf::verify($newToken);
    });

    /*
    |--------------------------------------------------------------------------
    | C. Validator Tests (10)
    |--------------------------------------------------------------------------
    */

    section('C. VALIDATOR TESTS');

    test('Required field validation', function (): bool {
        $validator = Validator::make(
            ['name' => ''],
            ['name' => 'required']
        );

        return $validator->fails()
            && $validator->hasError('name');
    });

    test('Valid email accepted', function (): bool {
        return Validator::make(
            ['email' => 'test@example.com'],
            ['email' => 'required|email']
        )->passes();
    });

    test('Invalid email rejected', function (): bool {
        return Validator::make(
            ['email' => 'invalid-email'],
            ['email' => 'required|email']
        )->fails();
    });

    test('Minimum password length', function (): bool {
        return Validator::make(
            ['password' => '1234567'],
            ['password' => 'required|min:8']
        )->fails();
    });

    test('Maximum field length', function (): bool {
        return Validator::make(
            ['name' => str_repeat('a', 121)],
            ['name' => 'required|max:120']
        )->fails();
    });

    test('Nullable phone accepted', function (): bool {
        return Validator::make(
            ['phone' => ''],
            ['phone' => 'nullable|phone']
        )->passes();
    });

    test('Vietnamese mobile number accepted', function (): bool {
        return Validator::make(
            ['phone' => '0901234567'],
            ['phone' => 'required|phone']
        )->passes()
            && Validator::make(
                ['phone' => '+84901234567'],
                ['phone' => 'required|phone']
            )->passes();
    });

    test('Invalid phone rejected', function (): bool {
        return Validator::make(
            ['phone' => '123'],
            ['phone' => 'required|phone']
        )->fails();
    });

    test('Password confirmation validation', function (): bool {
        $rules = [
            'password_confirmation' =>
                'required|same:password',
        ];

        $valid = Validator::make(
            [
                'password' => 'Test123456',
                'password_confirmation' => 'Test123456',
            ],
            $rules
        );

        $invalid = Validator::make(
            [
                'password' => 'Test123456',
                'password_confirmation' => 'Wrong123456',
            ],
            $rules
        );

        return $valid->passes()
            && $invalid->fails();
    });

    test('Validated data excludes unknown fields', function (): bool {
        $validator = Validator::make(
            [
                'name' => 'Test User',
                'role_id' => 1,
                'status' => 'active',
            ],
            [
                'name' => 'required|string',
            ]
        );

        return $validator->validated() === [
            'name' => 'Test User',
        ];
    });

    /*
    |--------------------------------------------------------------------------
    | Database Safety Checks
    |--------------------------------------------------------------------------
    */

    $pdo = Database::getConnection();

    if ($pdo->inTransaction()) {
        throw new RuntimeException(
            'Unexpected active transaction.'
        );
    }

    $engineStatement = $pdo->prepare(
        'SELECT ENGINE
         FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE()
         AND TABLE_NAME = :table_name'
    );

    $engineStatement->execute([
        'table_name' => 'users',
    ]);

    $engine = $engineStatement->fetchColumn();

    if (strcasecmp((string) $engine, 'InnoDB') !== 0) {
        throw new RuntimeException(
            'The users table must use InnoDB.'
        );
    }

    $roleStatement = $pdo->query(
        'SELECT COUNT(*)
         FROM roles
         WHERE id IN (1, 2)'
    );

    if ((int) $roleStatement->fetchColumn() !== 2) {
        throw new RuntimeException(
            'Required roles are missing.'
        );
    }

    if (!$pdo->beginTransaction()) {
        throw new RuntimeException(
            'Unable to begin test transaction.'
        );
    }

    $transactionStarted = true;

    echo PHP_EOL;
    echo '[INFO] Database transaction started.';
    echo PHP_EOL;

    /*
    |--------------------------------------------------------------------------
    | Test Fixtures
    |--------------------------------------------------------------------------
    */

    $suffix = bin2hex(random_bytes(12));

    $customerEmail =
        'auth.customer.' . $suffix . '@example.com';

    $adminEmail =
        'auth.admin.' . $suffix . '@example.com';

    $cleanupEmails = [
        $customerEmail,
        $adminEmail,
    ];

    $customerPassword = 'AuthTest@123456';

    $newPassword = 'UpdatedTest@123456';

    $adminPassword = 'AdminTest@123456';

    $userModel = new User($pdo);

    $customerId = 0;

    /*
    |--------------------------------------------------------------------------
    | D. User Model Tests (10)
    |--------------------------------------------------------------------------
    */

    section('D. USER MODEL TESTS');

    test(
        'Create customer account',
        function () use (
            $userModel,
            $customerEmail,
            $customerPassword,
            &$customerId
        ): bool {
            $customerId = $userModel->create(
                'Authentication Test Customer',
                $customerEmail,
                $customerPassword
            );

            return $customerId > 0;
        }
    );

    if ($customerId <= 0) {
        throw new RuntimeException(
            'Unable to create customer fixture.'
        );
    }

    test(
        'New account has customer role',
        function () use (
            $userModel,
            $customerId
        ): bool {
            $user = $userModel->findById(
                $customerId
            );

            return $user !== null
                && (int) $user['role_id']
                    === User::ROLE_CUSTOMER
                && $user['status']
                    === User::STATUS_ACTIVE;
        }
    );

    test(
        'Password is hashed correctly',
        function () use (
            $userModel,
            $customerEmail,
            $customerPassword
        ): bool {
            $user = $userModel->findForAuth(
                $customerEmail
            );

            return $user !== null
                && $user['password_hash']
                    !== $customerPassword
                && password_verify(
                    $customerPassword,
                    $user['password_hash']
                );
        }
    );

    test(
        'Public user data excludes password hash',
        function () use (
            $userModel,
            $customerId,
            $customerEmail
        ): bool {
            $byId = $userModel->findById(
                $customerId
            );

            $byEmail = $userModel->findByEmail(
                $customerEmail
            );

            return $byId !== null
                && $byEmail !== null
                && !array_key_exists(
                    'password_hash',
                    $byId
                )
                && !array_key_exists(
                    'password_hash',
                    $byEmail
                );
        }
    );

    test(
        'Email lookup and normalization',
        function () use (
            $userModel,
            $customerEmail
        ): bool {
            return $userModel->emailExists(
                strtoupper($customerEmail)
            );
        }
    );

    test(
        'Duplicate email rejected',
        function () use (
            $userModel,
            $customerEmail,
            $customerPassword
        ): bool {
            return expectException(
                function () use (
                    $userModel,
                    $customerEmail,
                    $customerPassword
                ): void {
                    $userModel->create(
                        'Duplicate User',
                        $customerEmail,
                        $customerPassword
                    );
                },
                DomainException::class
            );
        }
    );

    test(
        'Update customer profile',
        function () use (
            $userModel,
            $customerId
        ): bool {
            $updated = $userModel->updateProfile(
                $customerId,
                'Updated Test Customer',
                '0901234567'
            );

            $user = $userModel->findById(
                $customerId
            );

            return $updated
                && $user !== null
                && $user['name']
                    === 'Updated Test Customer'
                && $user['phone']
                    === '0901234567';
        }
    );

    test(
        'Update password securely',
        function () use (
            $userModel,
            $customerId,
            $customerEmail,
            $customerPassword,
            $newPassword
        ): bool {
            $updated = $userModel->updatePassword(
                $customerId,
                $newPassword
            );

            $user = $userModel->findForAuth(
                $customerEmail
            );

            return $updated
                && $user !== null
                && password_verify(
                    $newPassword,
                    $user['password_hash']
                )
                && !password_verify(
                    $customerPassword,
                    $user['password_hash']
                );
        }
    );

    test(
        'Reject password exceeding 72 bytes',
        function () use (
            $userModel,
            $customerId
        ): bool {
            return expectException(
                function () use (
                    $userModel,
                    $customerId
                ): void {
                    $userModel->updatePassword(
                        $customerId,
                        str_repeat('a', 73)
                    );
                },
                InvalidArgumentException::class
            );
        }
    );

    test(
        'Lock and unlock customer account',
        function () use (
            $userModel,
            $customerId
        ): bool {
            $locked = $userModel->lock(
                $customerId
            );

            $inactive = !$userModel->isActive(
                $customerId
            );

            $unlocked = $userModel->unlock(
                $customerId
            );

            return $locked
                && $inactive
                && $unlocked
                && $userModel->isActive(
                    $customerId
                );
        }
    );

    /*
    |--------------------------------------------------------------------------
    | Create Temporary Admin Fixture
    |--------------------------------------------------------------------------
    |
    | Direct SQL is used only for this test fixture.
    | Public registration must always create customers.
    |
    */

    $adminStatement = $pdo->prepare(
        'INSERT INTO users (
            role_id,
            name,
            email,
            password_hash,
            phone,
            status,
            created_at
        ) VALUES (
            :role_id,
            :name,
            :email,
            :password_hash,
            NULL,
            :status,
            NOW()
        )'
    );

    $adminStatement->execute([
        'role_id' => User::ROLE_ADMIN,
        'name' => 'Authentication Test Admin',
        'email' => $adminEmail,
        'password_hash' => password_hash(
            $adminPassword,
            PASSWORD_BCRYPT
        ),
        'status' => User::STATUS_ACTIVE,
    ]);

    $adminId = (int) $pdo->lastInsertId();

    if ($adminId <= 0) {
        throw new RuntimeException(
            'Unable to create admin fixture.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | E. Authentication Tests (10)
    |--------------------------------------------------------------------------
    */

    section('E. AUTHENTICATION AND AUTHORIZATION TESTS');

    Auth::logout();

    test('Guest authentication state', function (): bool {
        return Auth::guest()
            && !Auth::check()
            && Auth::id() === null
            && Auth::user() === null;
    });

    test(
        'Wrong password rejected',
        function () use ($customerEmail): bool {
            return !Auth::attempt(
                $customerEmail,
                'WrongPassword123'
            ) && Auth::guest();
        }
    );

    test(
        'Unknown account rejected',
        function () use ($suffix): bool {
            return !Auth::attempt(
                'unknown.' . $suffix . '@example.com',
                'UnknownPassword123'
            ) && Auth::guest();
        }
    );

    test(
        'Customer login succeeds',
        function () use (
            $customerEmail,
            $newPassword,
            $customerId
        ): bool {
            return Auth::attempt(
                $customerEmail,
                $newPassword
            )
                && Auth::check()
                && Auth::id() === $customerId;
        }
    );

    test('Customer role authorization', function (): bool {
        return Auth::isCustomer()
            && !Auth::isAdmin()
            && Auth::hasRole(
                User::ROLE_CUSTOMER
            );
    });

    test(
        'Login rotates session and CSRF token',
        function () use (
            $customerEmail,
            $newPassword
        ): bool {
            Auth::logout();

            $oldSessionId = session_id();

            $oldToken = Csrf::token();

            $authenticated = Auth::attempt(
                $customerEmail,
                $newPassword
            );

            return $authenticated
                && session_id() !== $oldSessionId
                && Csrf::token() !== $oldToken
                && !Csrf::verify($oldToken);
        }
    );

    test(
        'Locked account loses authenticated session',
        function () use (
            $userModel,
            $customerId
        ): bool {
            $locked = $userModel->lock(
                $customerId
            );

            return $locked
                && Auth::user() === null
                && Auth::guest();
        }
    );

    test(
        'Locked account cannot login',
        function () use (
            $userModel,
            $customerId,
            $customerEmail,
            $newPassword
        ): bool {
            try {
                return !Auth::attempt(
                    $customerEmail,
                    $newPassword
                ) && Auth::guest();

            } finally {
                $userModel->unlock(
                    $customerId
                );
            }
        }
    );

    test(
        'Admin login and role authorization',
        function () use (
            $adminEmail,
            $adminPassword,
            $adminId
        ): bool {
            Auth::logout();

            return Auth::attempt(
                $adminEmail,
                $adminPassword
            )
                && Auth::id() === $adminId
                && Auth::isAdmin()
                && !Auth::isCustomer();
        }
    );

    test('Logout clears authentication', function (): bool {
        $oldSessionId = session_id();

        $oldToken = Csrf::token();

        Auth::logout();

        return Auth::guest()
            && Auth::id() === null
            && session_id() !== $oldSessionId
            && !Csrf::verify($oldToken);
    });

    /*
    |--------------------------------------------------------------------------
    | F. Controller and View Tests (5)
    |--------------------------------------------------------------------------
    */

    section('F. CONTROLLER AND VIEW TESTS');

    test(
        'AuthController exposes required actions',
        function (): bool {
            $controller = new AuthController();

            if (!$controller instanceof Controller) {
                return false;
            }

            $actions = [
                'showLogin',
                'login',
                'showRegister',
                'register',
                'logout',
            ];

            foreach ($actions as $action) {
                if (!is_callable([
                    $controller,
                    $action,
                ])) {
                    return false;
                }
            }

            return true;
        }
    );

    test(
        'Registration controller validation',
        function (): bool {
            $controller = new AuthController();

            $method = new ReflectionMethod(
                $controller,
                'validateRegistration'
            );

            $validData = [
                'name' => 'Test User',
                'email' => 'test@example.com',
                'phone' => '',
                'password' => 'Test123456',
                'password_confirmation' => 'Test123456',
            ];

            $invalidData = [
                'name' => '',
                'email' => 'invalid',
                'phone' => '123',
                'password' => '123',
                'password_confirmation' => '456',
            ];

            $validErrors = $method->invoke(
                $controller,
                $validData
            );

            $invalidErrors = $method->invoke(
                $controller,
                $invalidData
            );

            return $validErrors === []
                && isset(
                    $invalidErrors['name'],
                    $invalidErrors['email'],
                    $invalidErrors['phone'],
                    $invalidErrors['password'],
                    $invalidErrors['password_confirmation']
                );
        }
    );

    test('Login view renders securely', function (): bool {
        $token = Csrf::token();

        $html = renderView(
            'auth/login',
            [
                'csrfToken' => $token,
                'old' => [
                    'email' => 'test@example.com',
                    'password' => 'HiddenSecret123',
                ],
            ]
        );

        return str_contains(
            $html,
            'action="/login"'
        )
            && str_contains($html, $token)
            && str_contains(
                $html,
                'test@example.com'
            )
            && !str_contains(
                $html,
                'HiddenSecret123'
            );
    });

    test('Register view renders required fields', function (): bool {
        $html = renderView(
            'auth/register',
            [
                'csrfToken' => Csrf::token(),
            ]
        );

        $fields = [
            '_token',
            'name',
            'email',
            'phone',
            'password',
            'password_confirmation',
        ];

        foreach ($fields as $field) {
            if (!str_contains(
                $html,
                'name="' . $field . '"'
            )) {
                return false;
            }
        }

        return str_contains(
            $html,
            'action="/register"'
        );
    });

    test('Authentication views escape XSS payloads', function (): bool {
        $payload = '<script>alert(1)</script>';

        $escaped = View::escape($payload);

        foreach ([
            'auth/login',
            'auth/register',
        ] as $view) {
            $html = renderView(
                $view,
                [
                    'old' => [
                        'email' => $payload,
                    ],
                    'errors' => [
                        'email' => [$payload],
                    ],
                ]
            );

            if (
                str_contains($html, $payload)
                || !str_contains($html, $escaped)
            ) {
                return false;
            }
        }

        return true;
    });

} catch (Throwable $exception) {
    $fatal = true;

    echo PHP_EOL;

    echo '[FATAL] '
        . get_class($exception)
        . PHP_EOL;

    echo 'Location: '
        . basename($exception->getFile())
        . ':'
        . $exception->getLine()
        . PHP_EOL;

} finally {
    /*
    |--------------------------------------------------------------------------
    | Database Cleanup
    |--------------------------------------------------------------------------
    */

    section('DATABASE AND SESSION CLEANUP');

    try {
        if (
            $transactionStarted
            && $pdo instanceof PDO
        ) {
            if (!$pdo->inTransaction()) {
                throw new RuntimeException(
                    'Test transaction was unexpectedly closed.'
                );
            }

            if (!$pdo->rollBack()) {
                throw new RuntimeException(
                    'Database rollback failed.'
                );
            }

            echo '[OK] Database transaction rolled back.';
            echo PHP_EOL;

            if ($cleanupEmails !== []) {
                $statement = $pdo->prepare(
                    'SELECT COUNT(*)
                     FROM users
                     WHERE email IN (?, ?)'
                );

                $statement->execute(
                    $cleanupEmails
                );

                if (
                    (int) $statement->fetchColumn()
                    !== 0
                ) {
                    throw new RuntimeException(
                        'Test records still exist.'
                    );
                }

                echo '[OK] No test accounts remain.';
                echo PHP_EOL;
            }
        }

    } catch (Throwable $exception) {
        $fatal = true;

        echo '[ERROR] Database cleanup verification failed.';
        echo PHP_EOL;

        foreach ($cleanupEmails as $email) {
            echo 'Test fixture: '
                . $email
                . PHP_EOL;
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Session Cleanup
    |--------------------------------------------------------------------------
    */

    try {
        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION = [];

            if (!session_destroy()) {
                throw new RuntimeException(
                    'Unable to destroy test session.'
                );
            }

            echo '[OK] CLI test session destroyed.';
            echo PHP_EOL;
        }

    } catch (Throwable $exception) {
        $fatal = true;

        echo '[ERROR] Session cleanup failed.';
        echo PHP_EOL;
    }
}

/*
|--------------------------------------------------------------------------
| Test Summary
|--------------------------------------------------------------------------
*/

$duration = microtime(true) - $startedAt;

$success = !$fatal
    && $total === 50
    && $passed === 50
    && $failed === 0;

echo PHP_EOL;
echo str_repeat('=', 60) . PHP_EOL;
echo 'AUTHENTICATION TEST SUMMARY' . PHP_EOL;
echo str_repeat('=', 60) . PHP_EOL;

echo 'Total tests : ' . $total . PHP_EOL;
echo 'Passed      : ' . $passed . PHP_EOL;
echo 'Failed      : ' . $failed . PHP_EOL;
echo 'Fatal error : ' . ($fatal ? 'YES' : 'NO') . PHP_EOL;

printf(
    "Duration    : %.2f seconds\n",
    $duration
);

echo str_repeat('=', 60) . PHP_EOL;

echo $success
    ? 'AUTHENTICATION TEST PASSED!'
    : 'AUTHENTICATION TEST FAILED!';

echo PHP_EOL;

ob_end_flush();

exit($success ? 0 : 1);
