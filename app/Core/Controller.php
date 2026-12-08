<?php

declare(strict_types=1);

namespace App\Core;

use InvalidArgumentException;

abstract class Controller
{
    protected function view(
        string $view,
        array $data = [],
        ?string $layout = 'layouts/main'
    ): void {
        View::render($view, $data, $layout);
    }

    protected function redirect(
        string $url,
        int $statusCode = 302
    ): never {
        if (
            !str_starts_with($url, '/')
            || str_starts_with($url, '//')
            || str_contains($url, '\\')
            || preg_match('/[\x00-\x20\x7F]/', $url)
        ) {
            throw new InvalidArgumentException(
                'Invalid redirect URL.'
            );
        }

        header('Location: ' . $url, true, $statusCode);

        exit;
    }

    protected function json(
        array $data,
        int $statusCode = 200
    ): never {
        $body = json_encode(
            $data,
            JSON_UNESCAPED_UNICODE
                | JSON_UNESCAPED_SLASHES
                | JSON_THROW_ON_ERROR
        );

        http_response_code($statusCode);

        header('Content-Type: application/json; charset=utf-8');

        echo $body;

        exit;
    }

    protected function input(
        string $key,
        mixed $default = null
    ): mixed {
        return $_POST[$key]
            ?? $_GET[$key]
            ?? $default;
    }

    protected function isPost(): bool
    {
        return strtoupper(
            $_SERVER['REQUEST_METHOD'] ?? 'GET'
        ) === 'POST';
    }

    protected function abort(
        int $statusCode = 404,
        string $message = 'Page Not Found'
    ): never {
        http_response_code($statusCode);

        header('Content-Type: text/plain; charset=utf-8');

        echo $statusCode . ' - ' . $message;

        exit;
    }
}
