<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

/**
 * Configurarea aplicației, citită din fișierul .env de la rădăcina proiectului.
 */
final class Config
{
    private const TRUE_VALUES = ['true', '1', 'yes', 'on'];

    private readonly string $rootPath;

    /**
     * @param array<string, string> $values
     */
    public function __construct(string $rootPath, private readonly array $values)
    {
        $this->rootPath = rtrim(str_replace('\\', '/', $rootPath), '/');
    }

    public static function load(string $rootPath): self
    {
        $envFile = $rootPath . '/.env';
        $values = is_file($envFile) ? self::parse((string) file_get_contents($envFile)) : [];

        return new self($rootPath, $values);
    }

    /**
     * @return array<string, string>
     */
    public static function parse(string $contents): array
    {
        $values = [];

        foreach (preg_split('/\R/', $contents) ?: [] as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
                continue;
            }

            [$key, $value] = explode('=', $line, 2);
            $key = trim($key);
            if (preg_match('/^[A-Z][A-Z0-9_]*$/', $key) !== 1) {
                continue;
            }

            $values[$key] = self::unquote(trim($value));
        }

        return $values;
    }

    public function get(string $key, string $default = ''): string
    {
        // Numai valorile din .env (nu getenv), ca rezultatul să nu depindă de mașină.
        return $this->values[$key] ?? $default;
    }

    public function bool(string $key, bool $default = false): bool
    {
        if (!array_key_exists($key, $this->values)) {
            return $default;
        }

        return in_array(strtolower($this->values[$key]), self::TRUE_VALUES, true);
    }

    public function int(string $key, int $default): int
    {
        $value = filter_var($this->values[$key] ?? '', FILTER_VALIDATE_INT);

        return $value === false ? $default : $value;
    }

    public function rootPath(): string
    {
        return $this->rootPath;
    }

    public function publicPath(): string
    {
        return $this->rootPath . '/public';
    }

    public function storagePath(): string
    {
        return $this->rootPath . '/storage';
    }

    public function isDebug(): bool
    {
        return $this->bool('APP_DEBUG', false);
    }

    public function basePathOverride(): ?string
    {
        $value = $this->get('APP_BASE_PATH');

        if ($value === '') {
            return null;
        }

        if ($value === '/') {
            return '';
        }

        return '/' . trim($value, '/');
    }

    public function appKey(): string
    {
        $key = $this->get('APP_KEY');

        if ($key === '') {
            throw new RuntimeException('APP_KEY lipsește din .env. Rulează: php bin/install.php');
        }

        return $key;
    }

    private static function unquote(string $value): string
    {
        $length = strlen($value);
        if ($length < 2) {
            return $value;
        }

        $first = $value[0];
        if (($first === '"' || $first === "'") && $value[$length - 1] === $first) {
            return substr($value, 1, -1);
        }

        return $value;
    }
}
