<?php

declare(strict_types=1);

namespace App\Support;

use DateTimeImmutable;

/**
 * Regula rambursării: numai un joc plătit (nu unul primit gratuit), în 14 zile de la cumpărare și numai dacă nu a fost descărcat.
 * Momentul „acum” se primește ca parametru, ca regula să poată fi testată exact.
 */
final class RefundPolicy
{
    public const REFUND_WINDOW_DAYS = 14;

    public function isRefundable(
        int $paidCents,
        DateTimeImmutable $acquiredAt,
        ?DateTimeImmutable $firstDownloadedAt,
        DateTimeImmutable $now,
    ): bool {
        return $paidCents > 0 && $firstDownloadedAt === null && $now < $this->deadline($acquiredAt);
    }

    public function deadline(DateTimeImmutable $acquiredAt): DateTimeImmutable
    {
        return $acquiredAt->modify('+' . self::REFUND_WINDOW_DAYS . ' days');
    }
}
