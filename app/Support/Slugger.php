<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Transformă un titlu sau un nume într-un slug pentru adrese: litere mici fără diacritice,
 * cifre și cratime („Ținutul Pădurilor: Ediția Specială” → tinutul-padurilor-editia-speciala).
 */
final class Slugger
{
    public const MAX_LENGTH = 100;

    // Ambele forme ale lui ș și ț: cu virgulă (corectă) și cu sedilă (din tastaturi vechi).
    private const ROMANIAN_LETTERS = [
        'ă' => 'a',
        'â' => 'a',
        'î' => 'i',
        'ș' => 's',
        'ş' => 's',
        'ț' => 't',
        'ţ' => 't',
    ];

    /** Poate întoarce '' (de exemplu pentru „!!!”); apelantul decide ce face atunci. */
    public static function slugify(string $text): string
    {
        $slug = strtr(mb_strtolower($text), self::ROMANIAN_LETTERS);
        $slug = trim(preg_replace('/[^a-z0-9]+/', '-', $slug), '-');

        return trim(substr($slug, 0, self::MAX_LENGTH), '-');
    }
}
