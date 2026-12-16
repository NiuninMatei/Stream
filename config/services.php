<?php

declare(strict_types=1);

use App\Contracts\CartRepositoryInterface;
use App\Contracts\GameRepositoryInterface;
use App\Contracts\GenreRepositoryInterface;
use App\Contracts\LibraryRepositoryInterface;
use App\Contracts\LoginAttemptRepositoryInterface;
use App\Contracts\OrderRepositoryInterface;
use App\Contracts\ReviewRepositoryInterface;
use App\Contracts\TransactionManagerInterface;
use App\Contracts\UserRepositoryInterface;
use App\Contracts\WalletTransactionRepositoryInterface;
use App\Contracts\WishlistRepositoryInterface;
use App\Core\Config;
use App\Core\Container;
use App\Core\View;
use App\Repositories\PdoCartRepository;
use App\Repositories\PdoGameRepository;
use App\Repositories\PdoGenreRepository;
use App\Repositories\PdoLibraryRepository;
use App\Repositories\PdoLoginAttemptRepository;
use App\Repositories\PdoOrderRepository;
use App\Repositories\PdoReviewRepository;
use App\Repositories\PdoTransactionManager;
use App\Repositories\PdoUserRepository;
use App\Repositories\PdoWalletTransactionRepository;
use App\Repositories\PdoWishlistRepository;
use App\Services\DownloadService;
use App\Services\FileUploader;

// Legăturile interfață → implementare și fabricile pentru clasele care primesc valori de configurare.
return static function (Container $container): void {
    $container->bind(UserRepositoryInterface::class, PdoUserRepository::class);
    $container->bind(GameRepositoryInterface::class, PdoGameRepository::class);
    $container->bind(GenreRepositoryInterface::class, PdoGenreRepository::class);
    $container->bind(CartRepositoryInterface::class, PdoCartRepository::class);
    $container->bind(WishlistRepositoryInterface::class, PdoWishlistRepository::class);
    $container->bind(LibraryRepositoryInterface::class, PdoLibraryRepository::class);
    $container->bind(OrderRepositoryInterface::class, PdoOrderRepository::class);
    $container->bind(ReviewRepositoryInterface::class, PdoReviewRepository::class);
    $container->bind(WalletTransactionRepositoryInterface::class, PdoWalletTransactionRepository::class);
    $container->bind(LoginAttemptRepositoryInterface::class, PdoLoginAttemptRepository::class);
    $container->bind(TransactionManagerInterface::class, PdoTransactionManager::class);

    $container->bind(View::class, static fn (Container $c): View => new View(
        $c->get(Config::class)->rootPath() . '/app/Views',
    ));
    $container->bind(FileUploader::class, static fn (Container $c): FileUploader => new FileUploader(
        $c->get(Config::class)->publicPath(),
    ));
    $container->bind(DownloadService::class, static fn (Container $c): DownloadService => new DownloadService(
        $c->get(LibraryRepositoryInterface::class),
        $c->get(Config::class)->appKey(),
    ));
};
