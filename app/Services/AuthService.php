<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\LoginAttemptRepositoryInterface;
use App\Contracts\UserRepositoryInterface;
use App\Exceptions\AccountDisabledException;
use App\Exceptions\NotFoundException;
use App\Exceptions\TooManyLoginAttemptsException;
use App\Exceptions\ValidationException;
use App\Models\User;
use DateTimeImmutable;

/**
 * Regulile conturilor: înregistrarea, autentificarea cu limitarea încercărilor și schimbarea parolei.
 */
final class AuthService
{
    public const MAX_FAILED_ATTEMPTS = 5;
    public const LOCKOUT_MINUTES = 15;

    public function __construct(
        private readonly UserRepositoryInterface $users,
        private readonly LoginAttemptRepositoryInterface $attempts,
        private readonly PasswordHasher $hasher,
    ) {
    }

    public static function normalizeEmail(string $email): string
    {
        return mb_strtolower(trim($email));
    }

    /**
     * @throws ValidationException numele de utilizator sau e-mailul sunt deja folosite
     */
    public function register(string $username, string $email, string $password): User
    {
        $email = self::normalizeEmail($email);

        $errors = [];
        if ($this->users->usernameExists($username)) {
            $errors['username'] = 'Numele de utilizator este deja folosit.';
        }
        if ($this->users->emailExists($email)) {
            $errors['email'] = 'Există deja un cont cu această adresă de e-mail.';
        }
        if ($errors !== []) {
            throw new ValidationException($errors);
        }

        // În bază ajunge doar hash-ul, niciodată parola.
        $id = $this->users->create($username, $email, $this->hasher->hash($password));

        return $this->users->findById($id) ?? throw new NotFoundException();
    }

    /**
     * Întoarce utilizatorul sau null pentru e-mail ori parolă greșită (același răspuns pentru ambele).
     *
     * @throws TooManyLoginAttemptsException prea multe eșecuri recente pentru perechea e-mail + IP
     * @throws AccountDisabledException parola este corectă, dar contul a fost dezactivat
     */
    public function attempt(string $email, string $password, string $ipAddress, ?DateTimeImmutable $now = null): ?User
    {
        $email = self::normalizeEmail($email);
        $now ??= new DateTimeImmutable();

        // Blocarea se verifică înaintea parolei: nici parola corectă nu trece în timpul ei.
        $since = $now->modify('-' . self::LOCKOUT_MINUTES . ' minutes');
        if ($this->attempts->countFailuresSince($email, $ipAddress, $since) >= self::MAX_FAILED_ATTEMPTS) {
            throw new TooManyLoginAttemptsException();
        }

        $user = $this->users->findByEmail($email);
        if ($user === null || !$this->hasher->verify($password, $user->passwordHash)) {
            $this->attempts->recordFailure($email, $ipAddress);

            return null;
        }

        // Se ajunge aici numai cu parola corectă, deci mesajul nu dezvăluie conturi.
        if (!$user->isActive) {
            throw new AccountDisabledException();
        }

        $this->attempts->clear($email, $ipAddress);

        if ($this->hasher->needsRehash($user->passwordHash)) {
            $this->users->updatePasswordHash($user->id, $this->hasher->hash($password));
        }

        return $user;
    }

    /**
     * @throws ValidationException parola actuală nu este corectă
     */
    public function changePassword(User $user, string $currentPassword, string $newPassword): void
    {
        if (!$this->hasher->verify($currentPassword, $user->passwordHash)) {
            throw new ValidationException(['current_password' => 'Parola actuală nu este corectă.']);
        }

        $this->users->updatePasswordHash($user->id, $this->hasher->hash($newPassword));
    }
}
