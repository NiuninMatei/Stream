<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Nivelul de acces al unei rute: cine are voie să o deschidă.
 */
enum AccessLevel: string
{
    case Public = 'public';
    case Guest = 'guest';
    case User = 'user';
    case Admin = 'admin';
}
