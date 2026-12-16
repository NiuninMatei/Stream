<?php

declare(strict_types=1);

namespace App\Support;

use DateTimeImmutable;

/**
 * Regula rambursării: în 14 zile de la cumpărare și numai dacă jocul nu a fost descărcat.
 * Momentul „acum” se primește ca parametru, ca regula să poată fi testată exact.
 */
final class RefundPolicy
{
    public const REFUND_WINDOW_DAYS = 14;

    public function isRefundable(
        DateTimeImmutable $acquiredAt,
        ?DateTimeImmutable $firstDownloadedAt,
        DateTimeImmutable $now,
    ): bool {
        return $firstDownloadedAt === null && $now < $this->deadline($acquiredAt);
    }

    public function deadline(DateTimeImmutable $acquiredAt): DateTimeImmutable
    {
        return $acquiredAt->modify('+' . self::REFUND_WINDOW_DAYS . ' days');
    }
}
