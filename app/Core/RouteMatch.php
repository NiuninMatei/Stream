<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Rezultatul rutării: ruta găsită și parametrii extrași din cale.
 */
final readonly class RouteMatch
{
    /**
     * @param array<string, int|string> $params
     */
    public function __construct(public Route $route, public array $params)
    {
    }
}
