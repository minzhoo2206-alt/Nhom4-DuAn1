<?php

declare(strict_types=1);

namespace App\Core;

use InvalidArgumentException;
use RuntimeException;
use Throwable;

final class View
{
    private function __construct()
    {
    }

    public static function render(
        string $view,
        array $data = [],
        ?string $layout = 'layouts/main'
    ): void {
        $content = self::capture($view, $data);

        if ($layout === null) {
            echo $content;
            return;
        }

        $data['content'] = $content;

        echo self::capture($layout, $data);
    }

    public static function partial(
        string $view,
        array $data = []
    ): void {
        echo self::capture($view, $data);
    }

    public static function escape(mixed $value): string
    {
        return htmlspecialchars(
            (string) ($value ?? ''),
            ENT_QUOTES | ENT_SUBSTITUTE,
            'UTF-8'
        );
    }

    private static function capture(
        string $view,
        array $data
    ): string {
        $file = self::resolvePath($view);

        $bufferLevel = ob_get_level();

        ob_start();

        try {
            extract($data, EXTR_SKIP);

            require $file;

            return (string) ob_get_clean();
        } catch (Throwable $exception) {
            while (ob_get_level() > $bufferLevel) {
                ob_end_clean();
            }

            throw $exception;
        }
    }

    private static function resolvePath(
        string $view
    ): string {
        if (
            !preg_match(
                '#\A[a-zA-Z0-9_-]+(?:/[a-zA-Z0-9_-]+)*\z#',
                $view
            )
        ) {
            throw new InvalidArgumentException(
                'Invalid view name.'
            );
        }

        $basePath = dirname(__DIR__) . '/Views';

        $file = $basePath . '/' . $view . '.php';

        if (!is_file($file) || !is_readable($file)) {
            throw new RuntimeException(
                'View not found: ' . $view
            );
        }

        return $file;
    }
}
