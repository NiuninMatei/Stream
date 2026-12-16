<?php

declare(strict_types=1);

namespace App\Support;

use App\Core\UploadedFile;

/**
 * Fișierele trimise prin formularul de joc; null = câmpul a rămas gol.
 */
final readonly class GameUploads
{
    // 6 × 4 MB + copertă + banner + MP3 = 38 MB, sub post_max_size (40M în XAMPP).
    public const MAX_SCREENSHOTS = 6;

    /** @param list<UploadedFile> $screenshots */
    public function __construct(
        public ?UploadedFile $cover,
        public ?UploadedFile $banner,
        public ?UploadedFile $soundtrack,
        public array $screenshots,
    ) {
    }
}
