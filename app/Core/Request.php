<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Cererea HTTP curentă: metoda, calea fără calea de bază și datele trimise, citite în siguranță.
 */
final class Request
{
    private const PUBLIC_SUFFIX = '/public';
    private const FRONT_CONTROLLER = '/index.php';
    private const HTTPS_PORT = '443';

    /**
     * @param array<string, mixed> $query
     * @param array<string, mixed> $post
     * @param array<string, mixed> $files
     * @param array<string, mixed> $server
     */
    public function __construct(
        private readonly string $method,
        private readonly string $path,
        private readonly string $basePath,
        private readonly array $query,
        private readonly array $post,
        private readonly array $files,
        private readonly array $server,
    ) {
    }

    public static function fromGlobals(?string $basePathOverride): self
    {
        $requestUri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
        $basePath = $basePathOverride
            ?? self::detectBasePath((string) ($_SERVER['SCRIPT_NAME'] ?? ''), $requestUri);

        return new self(
            (string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'),
            self::stripBasePath($requestUri, $basePath),
            $basePath,
            $_GET,
            $_POST,
            $_FILES,
            $_SERVER,
        );
    }

    /**
     * Calea de bază este folderul din care rulează index.php, scris ca în adresa tastată
     * (de ex. "/stream"), ca aplicația să meargă sub joncțiune, copiată în htdocs sau cu php -S.
     */
    public static function detectBasePath(string $scriptName, string $requestUri): string
    {
        $dir = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');
        if ($dir === '.') {
            $dir = '';
        }

        $uriPath = parse_url($requestUri, PHP_URL_PATH);
        if (!is_string($uriPath)) {
            $uriPath = '/';
        }

        if (self::startsWithSegment($uriPath, $dir)) {
            return substr($uriPath, 0, strlen($dir));
        }

        // Proiectul copiat întreg în htdocs: .htaccess din rădăcină rescrie cererea spre public/.
        if (str_ends_with($dir, self::PUBLIC_SUFFIX)) {
            $parent = substr($dir, 0, -strlen(self::PUBLIC_SUFFIX));
            if (self::startsWithSegment($uriPath, $parent)) {
                return substr($uriPath, 0, strlen($parent));
            }
        }

        return '';
    }

    public static function stripBasePath(string $requestUri, string $basePath): string
    {
        $path = rawurldecode(parse_url($requestUri, PHP_URL_PATH) ?: '/');

        if ($basePath !== '' && self::startsWithSegment($path, $basePath)) {
            $path = substr($path, strlen($basePath));
        }

        if (str_starts_with($path, self::FRONT_CONTROLLER . '/')) {
            $path = substr($path, strlen(self::FRONT_CONTROLLER));
        } elseif ($path === self::FRONT_CONTROLLER) {
            $path = '/';
        }

        $path = '/' . ltrim($path, '/');

        return $path === '/' ? '/' : rtrim($path, '/');
    }

    public function method(): string
    {
        $method = strtoupper($this->method);

        return $method === 'HEAD' ? 'GET' : $method;
    }

    public function isPost(): bool
    {
        return $this->method() === 'POST';
    }

    public function path(): string
    {
        return $this->path;
    }

    public function basePath(): string
    {
        return $this->basePath;
    }

    public function pathWithQuery(): string
    {
        $queryString = (string) ($this->server['QUERY_STRING'] ?? '');

        return $queryString === '' ? $this->path() : $this->path() . '?' . $queryString;
    }

    public function query(string $key, string $default = ''): string
    {
        return self::scalarValue($this->query, $key) ?? $default;
    }

    /**
     * @return array<string, string>
     */
    public function queryAll(): array
    {
        $values = [];
        foreach ($this->query as $key => $value) {
            if (is_scalar($value)) {
                $values[(string) $key] = trim((string) $value);
            }
        }

        return $values;
    }

    public function input(string $key, string $default = ''): string
    {
        return self::scalarValue($this->post, $key) ?? $default;
    }

    public function rawInput(string $key): string
    {
        // Parolele se citesc exact cum au fost tastate, fără trim.
        $value = $this->post[$key] ?? '';

        return is_scalar($value) ? (string) $value : '';
    }

    /**
     * @return list<string>
     */
    public function inputArray(string $key): array
    {
        $values = $this->post[$key] ?? [];
        if (!is_array($values)) {
            return [];
        }

        $result = [];
        foreach ($values as $value) {
            if (is_scalar($value)) {
                $result[] = trim((string) $value);
            }
        }

        return $result;
    }

    /**
     * @return array<string, mixed>
     */
    public function postAll(): array
    {
        return $this->post;
    }

    public function file(string $key): ?UploadedFile
    {
        $entry = $this->files[$key] ?? null;
        if (!is_array($entry) || is_array($entry['error'] ?? null)) {
            return null;
        }

        $file = self::uploadedFile($key, $entry);

        return $file->error === UPLOAD_ERR_NO_FILE ? null : $file;
    }

    /**
     * @return list<UploadedFile>
     */
    public function files(string $key): array
    {
        $entry = $this->files[$key] ?? null;
        if (!is_array($entry) || !is_array($entry['error'] ?? null)) {
            return [];
        }

        // PHP grupează câmpurile multiple pe proprietăți: name[i], tmp_name[i], size[i], error[i].
        $files = [];
        foreach (array_keys($entry['error']) as $index) {
            $file = self::uploadedFile($key, [
                'name' => $entry['name'][$index] ?? '',
                'tmp_name' => $entry['tmp_name'][$index] ?? '',
                'size' => $entry['size'][$index] ?? 0,
                'error' => $entry['error'][$index],
            ]);

            if ($file->error !== UPLOAD_ERR_NO_FILE) {
                $files[] = $file;
            }
        }

        return $files;
    }

    public function ip(): string
    {
        // X-Forwarded-For nu se citește: îl poate trimite oricine.
        return (string) ($this->server['REMOTE_ADDR'] ?? '0.0.0.0');
    }

    public function isHttps(): bool
    {
        $https = (string) ($this->server['HTTPS'] ?? '');

        return ($https !== '' && strtolower($https) !== 'off')
            || (string) ($this->server['SERVER_PORT'] ?? '') === self::HTTPS_PORT;
    }

    public function refererPath(): ?string
    {
        $parts = parse_url((string) ($this->server['HTTP_REFERER'] ?? ''));
        if (!is_array($parts) || !isset($parts['host'])) {
            return null;
        }

        $host = $parts['host'] . (isset($parts['port']) ? ':' . $parts['port'] : '');
        if (strtolower($host) !== strtolower((string) ($this->server['HTTP_HOST'] ?? ''))) {
            return null;
        }

        $path = self::stripBasePath($parts['path'] ?? '/', $this->basePath);

        return isset($parts['query']) ? $path . '?' . $parts['query'] : $path;
    }

    private static function startsWithSegment(string $uriPath, string $prefix): bool
    {
        if ($prefix === '') {
            return false;
        }

        $uriPath = strtolower($uriPath);
        $prefix = strtolower($prefix);

        return $uriPath === $prefix || str_starts_with($uriPath, $prefix . '/');
    }

    /**
     * @param array<string, mixed> $source
     */
    private static function scalarValue(array $source, string $key): ?string
    {
        $value = $source[$key] ?? null;

        return is_scalar($value) ? trim((string) $value) : null;
    }

    /**
     * @param array<string, mixed> $entry
     */
    private static function uploadedFile(string $field, array $entry): UploadedFile
    {
        return new UploadedFile(
            $field,
            (string) ($entry['name'] ?? ''),
            (string) ($entry['tmp_name'] ?? ''),
            (int) ($entry['size'] ?? 0),
            (int) ($entry['error'] ?? UPLOAD_ERR_NO_FILE),
        );
    }
}
