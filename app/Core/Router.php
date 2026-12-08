<?php

declare(strict_types=1);

namespace App\Core;

use FastRoute\Dispatcher;
use FastRoute\RouteCollector;
use RuntimeException;

use function FastRoute\simpleDispatcher;

final class Router
{
    private array $routes = [];

    public function get(string $uri, array|callable $handler): void
    {
        $this->addRoute('GET', $uri, $handler);
    }

    public function post(string $uri, array|callable $handler): void
    {
        $this->addRoute('POST', $uri, $handler);
    }

    public function addRoute(
        string $method,
        string $uri,
        array|callable $handler
    ): void {
        $this->routes[] = [
            strtoupper($method),
            $uri,
            $handler,
        ];
    }

    public function dispatch(
        string $method,
        string $uri
    ): void {
        $dispatcher = simpleDispatcher(
            function (RouteCollector $collector): void {
                foreach ($this->routes as $route) {
                    $collector->addRoute(
                        $route[0],
                        $route[1],
                        $route[2]
                    );
                }
            }
        );

        $path = parse_url($uri, PHP_URL_PATH);

        if (!is_string($path)) {
            http_response_code(400);
            echo '400 - Bad Request';
            return;
        }

        $path = rawurldecode($path);
        $path = rtrim($path, '/') ?: '/';

        $routeInfo = $dispatcher->dispatch(
            strtoupper($method),
            $path
        );

        switch ($routeInfo[0]) {
            case Dispatcher::NOT_FOUND:
                http_response_code(404);
                echo '404 - Page Not Found';
                break;

            case Dispatcher::METHOD_NOT_ALLOWED:
                http_response_code(405);

                header(
                    'Allow: ' . implode(', ', $routeInfo[1])
                );

                echo '405 - Method Not Allowed';
                break;

            case Dispatcher::FOUND:
                $this->executeHandler(
                    $routeInfo[1],
                    $routeInfo[2]
                );
                break;
        }
    }

    private function executeHandler(
        array|callable $handler,
        array $params
    ): void {
        if (
            is_array($handler)
            && isset($handler[0], $handler[1])
            && is_string($handler[0])
        ) {
            [$controller, $action] = $handler;

            if (!class_exists($controller)) {
                throw new RuntimeException(
                    'Controller not found.'
                );
            }

            $instance = new $controller();

            if (!is_callable([$instance, $action])) {
                throw new RuntimeException(
                    'Controller action not found.'
                );
            }

            $handler = [$instance, $action];
        }

        if (!is_callable($handler)) {
            throw new RuntimeException(
                'Invalid route handler.'
            );
        }

        $result = call_user_func_array(
            $handler,
            array_values($params)
        );

        if (is_string($result)) {
            echo $result;
        }
    }
}
