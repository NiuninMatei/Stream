<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Un fișier primit printr-un formular (o intrare din $_FILES), într-o formă tipizată.
 */
final readonly class UploadedFile
{
    public function __construct(
        public string $field,        // numele câmpului din formular, de ex. "cover" sau "screenshots"
        public string $clientName,   // numele trimis de browser: doar pentru mesaje, niciodată pentru salvare
        public string $tmpPath,
        public int $size,
        public int $error,           // constantele UPLOAD_ERR_*
    ) {
    }

    public function isOk(): bool
    {
        return $this->error === UPLOAD_ERR_OK;
    }
}
