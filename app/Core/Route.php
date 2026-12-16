<?php

declare(strict_types=1);

namespace App\Core;

/**
 * O rută din tabelul aplicației: metodă, șablon de cale, acțiunea care o tratează și nivelul de acces.
 */
final readonly class Route
{
    public function __construct(
        public string $method,        // 'GET' | 'POST'
        public string $pattern,       // de ex. '/games/{slug}'
        public string $controller,    // class-string
        public string $action,
        public AccessLevel $access,
    ) {
    }

    /**
     * @return array<string, int|string>|null parametrii numiți, sau null dacă nu se potrivește
     */
    public function match(string $method, string $path): ?array
    {
        // Cererea HEAD primește aceleași antete ca GET, deci folosește aceeași rută.
        $method = $method === 'HEAD' ? 'GET' : $method;

        if ($method !== $this->method || preg_match($this->regex(), $path, $matches) !== 1) {
            return null;
        }

        $params = [];
        foreach ($matches as $name => $value) {
            if (is_string($name)) {
                $params[$name] = $name === 'id' ? (int) $value : $value;
            }
        }

        return $params;
    }

    private function regex(): string
    {
        // Părțile cu indice par sunt text fix, cele cu indice impar sunt numele parametrilor.
        $parts = preg_split('/\{([a-z]+)\}/', $this->pattern, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [];
        $regex = '';

        foreach ($parts as $index => $part) {
            if ($index % 2 === 0) {
                $regex .= preg_quote($part, '#');
                continue;
            }

            $regex .= $part === 'id' ? '(?P<id>[1-9][0-9]*)' : '(?P<' . $part . '>[a-z0-9-]+)';
        }

        return '#^' . $regex . '$#';
    }
}
