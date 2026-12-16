<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Sortările permise în catalog: lista albă din care depozitul alege clauza ORDER BY.
 */
enum GameSort: string
{
    case Newest = 'newest';
    case PriceAsc = 'price_asc';
    case PriceDesc = 'price_desc';
    case Title = 'title';
    case Discount = 'discount';

    public function label(): string
    {
        return match ($this) {
            self::Newest => 'Cele mai noi',
            self::PriceAsc => 'Preț crescător',
            self::PriceDesc => 'Preț descrescător',
            self::Title => 'Titlu (A–Z)',
            self::Discount => 'Reducere maximă',
        };
    }

    /** Valoarea din URL; orice valoare necunoscută înseamnă sortarea implicită. */
    public static function fromQuery(string $value): self
    {
        return self::tryFrom($value) ?? self::Newest;
    }
}
