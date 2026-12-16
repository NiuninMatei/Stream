<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Core\UploadedFile;
use App\Exceptions\InvalidUploadException;
use App\Services\FileUploader;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class FileUploaderTest extends TestCase
{
    // O imagine PNG validă de 1×1 pixeli.
    private const PNG_1X1_BASE64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';

    /** @var list<string> fișierele temporare create de test */
    private array $temporaryFiles = [];

    protected function tearDown(): void
    {
        foreach ($this->temporaryFiles as $path) {
            if (is_file($path)) {
                unlink($path);
            }
        }
    }

    #[TestDox('Respinge o imagine mai mare de 4 MB')]
    public function testRejectsImageLargerThanFourMegabytes(): void
    {
        // Arrange: conținutul este o imagine validă, dar dimensiunea raportată depășește limita
        $path = $this->temporaryFile(base64_decode(self::PNG_1X1_BASE64));
        $file = new UploadedFile('cover', 'coperta.png', $path, FileUploader::MAX_IMAGE_BYTES + 1, UPLOAD_ERR_OK);
        $uploader = new FileUploader(sys_get_temp_dir());

        // Assert: excepția așteptată se declară înaintea acțiunii
        $this->expectException(InvalidUploadException::class);
        $this->expectExceptionMessage('Imaginea „coperta.png” depășește 4 MB.');

        // Act
        $uploader->validateImage($file);
    }

    #[TestDox('Respinge un fișier text deghizat ca imagine')]
    public function testRejectsTextFileDisguisedAsImage(): void
    {
        // Arrange: extensia .jpg nu contează, tipul se citește din conținut
        $path = $this->temporaryFile('Acesta este un fișier text, nu o imagine.');
        $file = new UploadedFile('cover', 'poza.jpg', $path, (int) filesize($path), UPLOAD_ERR_OK);
        $uploader = new FileUploader(sys_get_temp_dir());

        // Assert: excepția așteptată se declară înaintea acțiunii
        $this->expectException(InvalidUploadException::class);
        $this->expectExceptionMessage('Fișierul „poza.jpg” nu este o imagine JPEG, PNG sau WebP.');

        // Act
        $uploader->validateImage($file);
    }

    #[TestDox('Acceptă o imagine PNG validă și întoarce extensia png')]
    public function testAcceptsValidPngAndReturnsPngExtension(): void
    {
        // Arrange: numele trimis de browser are altă extensie, dar contează conținutul
        $path = $this->temporaryFile(base64_decode(self::PNG_1X1_BASE64));
        $file = new UploadedFile('cover', 'coperta.jpg', $path, (int) filesize($path), UPLOAD_ERR_OK);
        $uploader = new FileUploader(sys_get_temp_dir());

        // Act
        $extension = $uploader->validateImage($file);

        // Assert
        $this->assertSame('png', $extension);
    }

    private function temporaryFile(string $contents): string
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'stream_test_');
        file_put_contents($path, $contents);
        $this->temporaryFiles[] = $path;

        return $path;
    }
}
