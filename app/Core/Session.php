<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Sesiunea utilizatorului: date păstrate între cereri, mesaje flash și erorile formularului anterior.
 * Fără start() lucrează doar în memorie (în teste).
 */
final class Session
{
    public const NAME = 'STREAMSESSID';
    public const FLASH_SUCCESS = 'success';
    public const FLASH_ERROR = 'error';
    public const FLASH_INFO = 'info';

    private const FLASHES_KEY = '_flashes';
    private const ERRORS_KEY = '_errors';
    private const OLD_KEY = '_old';

    /** @var array<string, mixed> */
    private array $data = [];

    /** @var array<string, string> */
    private array $errors = [];

    /** @var array<string, mixed> */
    private array $old = [];

    public function start(string $cookiePath, bool $secure): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        // Modul strict respinge identificatorii de sesiune inventați de client.
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        session_name(self::NAME);
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => $cookiePath,
            'httponly' => true,
            'samesite' => 'Lax',
            'secure' => $secure,
        ]);
        session_start();

        $this->data = &$_SESSION;

        // Erorile și valorile vechi trăiesc exact o cerere: cea de după redirect.
        $this->errors = $this->data[self::ERRORS_KEY] ?? [];
        $this->old = $this->data[self::OLD_KEY] ?? [];
        unset($this->data[self::ERRORS_KEY], $this->data[self::OLD_KEY]);
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->data[$key] ?? $default;
    }

    public function set(string $key, mixed $value): void
    {
        $this->data[$key] = $value;
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->data);
    }

    public function remove(string $key): void
    {
        unset($this->data[$key]);
    }

    public function clear(): void
    {
        $this->data = [];
    }

    public function regenerate(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }

    public function flash(string $type, string $message): void
    {
        $this->data[self::FLASHES_KEY][] = ['type' => $type, 'message' => $message];
    }

    /**
     * @return list<array{type: string, message: string}>
     */
    public function pullFlashes(): array
    {
        $flashes = $this->data[self::FLASHES_KEY] ?? [];
        unset($this->data[self::FLASHES_KEY]);

        return $flashes;
    }

    /**
     * @param array<string, string> $errors
     */
    public function flashErrors(array $errors): void
    {
        $this->data[self::ERRORS_KEY] = $errors;
    }

    /**
     * @param array<string, mixed> $old
     */
    public function flashOld(array $old): void
    {
        $this->data[self::OLD_KEY] = $old;
    }

    /**
     * @return array<string, string>
     */
    public function errors(): array
    {
        return $this->errors;
    }

    /**
     * @return array<string, mixed>
     */
    public function old(): array
    {
        return $this->old;
    }
}
