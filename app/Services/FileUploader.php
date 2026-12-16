<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\UploadedFile;
use App\Exceptions\InvalidUploadException;
use finfo;

/**
 * Verifică fișierele încărcate după conținutul lor real și le salvează în public/uploads
 * cu nume aleatoare; șterge doar fișierele pe care le-a salvat el.
 */
final class FileUploader
{
    public const MAX_IMAGE_BYTES = 4 * 1024 * 1024;
    public const MAX_AUDIO_BYTES = 6 * 1024 * 1024;
    public const UPLOAD_DIRECTORY = 'uploads';

    private const BYTES_PER_MB = 1024 * 1024;
    private const IMAGE_TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    private const AUDIO_TYPES = ['audio/mpeg' => 'mp3', 'audio/mp3' => 'mp3'];
    private const RANDOM_NAME_BYTES = 16;
    // Numai căile create de storeImage / storeAudio: imaginile demo din assets/ și căile cu ../ sunt refuzate.
    private const STORED_PATH_PATTERN = '#^uploads/[a-f0-9]{32}\.(jpg|png|webp|mp3)$#';

    public function __construct(private readonly string $publicPath)
    {
    }

    /**
     * @return string extensia dedusă din conținut (jpg, png sau webp)
     * @throws InvalidUploadException
     */
    public function validateImage(UploadedFile $file): string
    {
        $this->ensureUploaded($file);

        if ($file->size > self::MAX_IMAGE_BYTES) {
            throw new InvalidUploadException($file->field, sprintf(
                'Imaginea „%s” depășește %d MB.',
                $file->clientName,
                intdiv(self::MAX_IMAGE_BYTES, self::BYTES_PER_MB),
            ));
        }

        $notImage = sprintf('Fișierul „%s” nu este o imagine JPEG, PNG sau WebP.', $file->clientName);
        $extension = self::IMAGE_TYPES[$this->mimeType($file)] ?? throw new InvalidUploadException($file->field, $notImage);

        // Un fișier corupt poate emite avertismente, care altfel ar deveni excepții; contează doar rezultatul.
        if (@getimagesize($file->tmpPath) === false) {
            throw new InvalidUploadException($file->field, $notImage);
        }

        return $extension;
    }

    /**
     * @return string extensia mp3
     * @throws InvalidUploadException
     */
    public function validateAudio(UploadedFile $file): string
    {
        $this->ensureUploaded($file);

        if ($file->size > self::MAX_AUDIO_BYTES) {
            throw new InvalidUploadException($file->field, sprintf(
                'Fișierul audio „%s” depășește %d MB.',
                $file->clientName,
                intdiv(self::MAX_AUDIO_BYTES, self::BYTES_PER_MB),
            ));
        }

        return self::AUDIO_TYPES[$this->mimeType($file)]
            ?? throw new InvalidUploadException($file->field, sprintf('Fișierul „%s” nu este un MP3.', $file->clientName));
    }

    /**
     * @return string calea relativă la public/, de forma uploads/<32 hex>.<ext>
     * @throws InvalidUploadException
     */
    public function storeImage(UploadedFile $file): string
    {
        return $this->store($file, $this->validateImage($file));
    }

    /**
     * @return string calea relativă la public/, de forma uploads/<32 hex>.mp3
     * @throws InvalidUploadException
     */
    public function storeAudio(UploadedFile $file): string
    {
        return $this->store($file, $this->validateAudio($file));
    }

    public function delete(string $relativePath): void
    {
        if (preg_match(self::STORED_PATH_PATTERN, $relativePath) !== 1) {
            return;
        }

        $absolutePath = $this->publicPath . '/' . $relativePath;
        if (is_file($absolutePath)) {
            unlink($absolutePath);
        }
    }

    /**
     * @throws InvalidUploadException
     */
    private function ensureUploaded(UploadedFile $file): void
    {
        if ($file->isOk()) {
            return;
        }

        $isTooLarge = in_array($file->error, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true);
        $message = $isTooLarge ? 'Fișierul „%s” este prea mare.' : 'Fișierul „%s” nu a putut fi încărcat.';

        throw new InvalidUploadException($file->field, sprintf($message, $file->clientName));
    }

    /** Tipul real se citește din conținut, nu din extensia sau din Content-Type trimise de browser. */
    private function mimeType(UploadedFile $file): string
    {
        return (string) (new finfo(FILEINFO_MIME_TYPE))->file($file->tmpPath);
    }

    /**
     * @throws InvalidUploadException
     */
    private function store(UploadedFile $file, string $extension): string
    {
        // Numele clientului nu se folosește niciodată la salvare.
        $name = bin2hex(random_bytes(self::RANDOM_NAME_BYTES)) . '.' . $extension;
        $target = $this->publicPath . '/' . self::UPLOAD_DIRECTORY . '/' . $name;

        if (!move_uploaded_file($file->tmpPath, $target)) {
            throw new InvalidUploadException($file->field, sprintf('Fișierul „%s” nu a putut fi salvat.', $file->clientName));
        }

        return self::UPLOAD_DIRECTORY . '/' . $name;
    }
}
