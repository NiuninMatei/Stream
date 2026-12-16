<?php

declare(strict_types=1);

namespace App\Core;

use App\Exceptions\NotFoundException;

/**
 * Tabelul rutelor: le înregistrează și găsește ruta potrivită pentru o cerere.
 */
final class Router
{
    /** @var list<Route> */
    private array $routes = [];

    /**
     * @param array{0: class-string, 1: string} $handler
     */
    public function get(string $path, array $handler, AccessLevel $access): void
    {
        $this->add('GET', $path, $handler, $access);
    }

    /**
     * @param array{0: class-string, 1: string} $handler
     */
    public function post(string $path, array $handler, AccessLevel $access): void
    {
        $this->add('POST', $path, $handler, $access);
    }

    /**
     * @throws NotFoundException nicio rută nu se potrivește
     */
    public function match(string $method, string $path): RouteMatch
    {
        // Prima rută potrivită câștigă, în ordinea din config/routes.php.
        foreach ($this->routes as $route) {
            $params = $route->match($method, $path);
            if ($params !== null) {
                return new RouteMatch($route, $params);
            }
        }

        throw new NotFoundException();
    }

    /**
     * @param array{0: class-string, 1: string} $handler
     */
    private function add(string $method, string $path, array $handler, AccessLevel $access): void
    {
        $this->routes[] = new Route($method, $path, $handler[0], $handler[1], $access);
    }
}
