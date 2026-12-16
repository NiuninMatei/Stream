<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Models\Game;
use App\Models\LibraryItem;
use App\Models\Review;
use App\Models\User;

/**
 * Modele gata construite pentru teste; fiecare valoare implicită se poate înlocui
 * prin cheile coloanelor (snake_case), exact ca într-un rând citit din bază.
 */
final class Fixtures
{
    private const PASSWORD = 'parola1234';
    // Costul minim bcrypt, ca testele să ruleze repede.
    private const TEST_BCRYPT_COST = 4;

    private static ?string $passwordHash = null;

    /** @param array<string, mixed> $overrides chei = nume de coloane (snake_case) */
    public static function game(array $overrides = []): Game
    {
        return Game::fromRow(array_merge(self::gameRow(), $overrides));
    }

    /** @param array<string, mixed> $overrides */
    public static function user(array $overrides = []): User
    {
        return User::fromRow(array_merge([
            'id' => 1,
            'username' => 'jucator',
            'email' => 'jucator@stream.test',
            'password_hash' => self::passwordHash(),
            'role' => 'user',
            'wallet_balance_cents' => 10000,
            'is_active' => 1,
            'created_at' => '2026-01-01 00:00:00',
        ], $overrides));
    }

    /** @param array<string, mixed> $overrides coloanele jocului + order_item_id, acquired_at, first_downloaded_at, paid_cents */
    public static function libraryItem(array $overrides = []): LibraryItem
    {
        return LibraryItem::fromRow(array_merge(self::gameRow(), [
            'order_item_id' => 1,
            'acquired_at' => '2026-12-01 10:00:00',
            'first_downloaded_at' => null,
            'paid_cents' => 5999,
        ], $overrides));
    }

    /** @param array<string, mixed> $overrides */
    public static function review(array $overrides = []): Review
    {
        return Review::fromRow(array_merge([
            'id' => 1,
            'user_id' => 1,
            'game_id' => 1,
            'username' => 'jucator',
            'game_slug' => 'ecouri-din-adanc',
            'is_recommended' => 1,
            'body' => 'Un joc foarte reușit',
            'created_at' => '2026-01-01 00:00:00',
            'updated_at' => '2026-01-01 00:00:00',
        ], $overrides));
    }

    /** @return array<string, mixed> */
    private static function gameRow(): array
    {
        return [
            'id' => 1,
            'title' => 'Ecouri din Adânc',
            'slug' => 'ecouri-din-adanc',
            'short_description' => 'O explorare subterană plină de mistere.',
            'description' => "Primul paragraf.\n\nAl doilea paragraf.",
            'price_cents' => 5999,
            'discount_percent' => 0,
            'developer' => 'Studioul Adânc',
            'publisher' => 'Editura Ecou',
            'release_date' => '2026-01-15',
            'cover_image' => 'assets/img/games/ecouri-din-adanc/cover.jpg',
            'banner_image' => null,
            'soundtrack_file' => null,
            'is_featured' => 0,
            'is_published' => 1,
            'min_os' => 'Windows 10 (64 de biți)',
            'min_processor' => 'Procesor cu 4 nuclee la 2,5 GHz',
            'min_memory' => '8 GB RAM',
            'min_graphics' => 'Placă video cu 2 GB',
            'min_storage' => '20 GB',
            'created_at' => '2026-01-01 00:00:00',
            'updated_at' => '2026-01-01 00:00:00',
        ];
    }

    // Hash-ul bcrypt se calculează o singură dată pe rulare, nu la fiecare utilizator.
    private static function passwordHash(): string
    {
        return self::$passwordHash ??= password_hash(self::PASSWORD, PASSWORD_BCRYPT, ['cost' => self::TEST_BCRYPT_COST]);
    }
}
