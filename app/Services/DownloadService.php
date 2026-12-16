<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\LibraryRepositoryInterface;
use App\Exceptions\NotFoundException;
use App\Models\Game;
use App\Models\User;
use DateTimeImmutable;
use RuntimeException;
use ZipArchive;

/**
 * Pachetul de descărcare al unui joc deținut: o arhivă ZIP temporară cu fișierul de prezentare
 * și licența personală. Prima descărcare anulează dreptul de rambursare.
 */
final class DownloadService
{
    private const LICENSE_KEY_LENGTH = 20;
    private const LICENSE_GROUP_LENGTH = 5;
    private const RANDOM_NAME_BYTES = 8;
    private const ISSUE_DATE_FORMAT = 'd.m.Y H:i';

    public function __construct(
        private readonly LibraryRepositoryInterface $library,
        private readonly string $appKey,
    ) {
    }

    /**
     * @return string calea absolută a arhivei temporare
     * @throws NotFoundException utilizatorul nu deține jocul
     * @throws RuntimeException arhiva nu a putut fi scrisă
     */
    public function createPackage(User $user, Game $game): string
    {
        // Pentru un joc nedeținut răspunsul este „pagină inexistentă”: nu dezvăluim că jocul există.
        if (!$this->library->owns($user->id, $game->id)) {
            throw new NotFoundException();
        }

        // Marcarea vine înaintea arhivei: de acum rambursarea nu mai este posibilă. O rambursare trimisă
        // în paralel fie găsește jocul marcat și este refuzată, fie l-a scos deja din bibliotecă,
        // iar a doua verificare oprește pachetul.
        $this->library->markDownloaded($user->id, $game->id);
        if (!$this->library->owns($user->id, $game->id)) {
            throw new NotFoundException();
        }

        // Numele aleatoriu împiedică ghicirea fișierului și suprapunerea a două descărcări simultane.
        $path = sys_get_temp_dir() . '/stream_' . bin2hex(random_bytes(self::RANDOM_NAME_BYTES)) . '.zip';
        $this->writeArchive($path, $user, $game);

        return $path;
    }

    /**
     * Cheia este deterministă (aceeași la fiecare descărcare) și nu poate fi ghicită fără cheia aplicației.
     */
    public function licenseKey(int $userId, int $gameId): string
    {
        $hash = strtoupper(hash_hmac('sha256', $userId . ':' . $gameId, $this->appKey));
        $key = substr($hash, 0, self::LICENSE_KEY_LENGTH);

        return implode('-', str_split($key, self::LICENSE_GROUP_LENGTH));
    }

    public function packageName(Game $game): string
    {
        return $game->slug . '-stream.zip';
    }

    /**
     * @throws RuntimeException
     */
    private function writeArchive(string $path, User $user, Game $game): void
    {
        $archive = new ZipArchive();

        // Fiecare pas întoarce false la eșec, iar lanțul se oprește la primul pas nereușit.
        // EXCL refuză deschiderea dacă fișierul există deja.
        $isWritten = $archive->open($path, ZipArchive::CREATE | ZipArchive::EXCL) === true
            && $archive->addFromString('README.txt', $this->readmeText($game))
            && $archive->addFromString('licenta.txt', $this->licenseText($user, $game))
            && $archive->close();

        if (!$isWritten) {
            throw new RuntimeException('Pachetul nu a putut fi creat.');
        }
    }

    private function readmeText(Game $game): string
    {
        return implode("\n", [
            $game->title,
            '',
            'Dezvoltator: ' . $game->developer,
            'Editor: ' . $game->publisher,
            '',
            'Stream este un proiect de facultate: jocul este fictiv, iar pachetul conține doar acest fișier și licența.',
            '',
        ]);
    }

    private function licenseText(User $user, Game $game): string
    {
        return implode("\n", [
            'Licență personală',
            '',
            'Joc: ' . $game->title,
            'Utilizator: ' . $user->username,
            'Cheie de licență: ' . $this->licenseKey($user->id, $game->id),
            'Emisă la: ' . (new DateTimeImmutable())->format(self::ISSUE_DATE_FORMAT),
            '',
        ]);
    }
}
