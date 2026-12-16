<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\UserRepositoryInterface;
use App\Enums\UserRole;
use App\Exceptions\DomainRuleException;
use App\Exceptions\NotFoundException;
use App\Models\User;

/**
 * Regulile administrării conturilor: un administrator nu își modifică propriul cont,
 * iar aplicația rămâne mereu cu cel puțin un administrator activ.
 */
final class UserAdminService
{
    private const MIN_ACTIVE_ADMINS = 1;

    public function __construct(private readonly UserRepositoryInterface $users)
    {
    }

    /**
     * @return User utilizatorul vizat, citit înainte de modificare
     * @throws NotFoundException utilizatorul nu există
     * @throws DomainRuleException propriul cont sau ultimul administrator activ
     */
    public function changeRole(User $actor, int $userId, UserRole $role): User
    {
        $target = $this->findTarget($actor, $userId);
        $this->ensureAdminRemains($target, $role === UserRole::User);

        $this->users->updateRole($userId, $role);

        return $target;
    }

    /**
     * @return User utilizatorul vizat, citit înainte de modificare
     * @throws NotFoundException utilizatorul nu există
     * @throws DomainRuleException propriul cont sau ultimul administrator activ
     */
    public function setActive(User $actor, int $userId, bool $isActive): User
    {
        $target = $this->findTarget($actor, $userId);
        $this->ensureAdminRemains($target, !$isActive);

        // Un cont dezactivat este deconectat automat la următoarea cerere (Auth::user()).
        $this->users->setActive($userId, $isActive);

        return $target;
    }

    /**
     * @throws NotFoundException
     * @throws DomainRuleException
     */
    private function findTarget(User $actor, int $userId): User
    {
        $target = $this->users->findById($userId) ?? throw new NotFoundException();

        if ($target->id === $actor->id) {
            throw new DomainRuleException('Nu îți poți modifica propriul cont.');
        }

        return $target;
    }

    /**
     * @param bool $removesAdmin modificarea scoate contul din rândul administratorilor activi
     * @throws DomainRuleException
     */
    private function ensureAdminRemains(User $target, bool $removesAdmin): void
    {
        $isActiveAdmin = $target->isAdmin() && $target->isActive;

        if ($isActiveAdmin && $removesAdmin && $this->users->countActiveAdmins() <= self::MIN_ACTIVE_ADMINS) {
            throw new DomainRuleException('Aplicația trebuie să rămână cu cel puțin un administrator activ.');
        }
    }
}
