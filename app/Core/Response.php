<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Răspunsul HTTP: codul de stare, antetele și corpul (sau fișierul de descărcat).
 */
final class Response
{
    public const OK = 200;
    public const SEE_OTHER = 303;
    public const SERVICE_UNAVAILABLE = 503;

    private ?string $filePath = null;
    private bool $deleteAfterSend = false;

    /**
     * @param array<string, string> $headers
     */
    public function __construct(
        private readonly string $body = '',
        private readonly int $status = self::OK,
        private array $headers = [],
    ) {
    }

    public static function html(string $body, int $status = self::OK): self
    {
        return new self($body, $status, ['Content-Type' => 'text/html; charset=UTF-8']);
    }

    /**
     * 303 See Other: după un POST browserul face GET la adresa nouă (Post/Redirect/Get).
     */
    public static function redirect(string $url, int $status = self::SEE_OTHER): self
    {
        return new self('', $status, ['Location' => $url]);
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function json(array $data, int $status = self::OK): self
    {
        $body = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

        return new self($body, $status, ['Content-Type' => 'application/json; charset=UTF-8']);
    }

    public static function download(
        string $filePath,
        string $downloadName,
        string $contentType = 'application/zip',
        bool $deleteAfterSend = true,
    ): self {
        // Numele din antet se curăță, ca să nu poată strica antetul sau calea.
        $safeName = (string) preg_replace('/[^A-Za-z0-9._-]/', '', $downloadName);

        $response = new self('', 200, [
            'Content-Type' => $contentType,
            'Content-Length' => (string) filesize($filePath),
            'Content-Disposition' => 'attachment; filename="' . $safeName . '"',
        ]);
        $response->filePath = $filePath;
        $response->deleteAfterSend = $deleteAfterSend;

        return $response;
    }

    public function status(): int
    {
        return $this->status;
    }

    public function body(): string
    {
        return $this->body;
    }

    /**
     * @return array<string, string>
     */
    public function headers(): array
    {
        return $this->headers;
    }

    public function header(string $name): ?string
    {
        return $this->headers[$name] ?? null;
    }

    public function setHeader(string $name, string $value): void
    {
        $this->headers[$name] = $value;
    }

    public function send(): void
    {
        // Nu dezvăluim versiunea PHP, ca un atacator să nu afle ce vulnerabilități să încerce; antetul Server ține de configurarea Apache.
        header_remove('X-Powered-By');
        http_response_code($this->status);
        foreach ($this->headers as $name => $value) {
            header($name . ': ' . $value);
        }

        if ($this->filePath === null) {
            echo $this->body;

            return;
        }

        readfile($this->filePath);
        if ($this->deleteAfterSend) {
            unlink($this->filePath);
        }
    }
}
