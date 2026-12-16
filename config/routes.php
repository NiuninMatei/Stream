<?php

declare(strict_types=1);

use App\Controllers\AccountController;
use App\Controllers\Admin\DashboardController;
use App\Controllers\Admin\GameAdminController;
use App\Controllers\Admin\GenreAdminController;
use App\Controllers\Admin\OrderAdminController;
use App\Controllers\Admin\UserAdminController;
use App\Controllers\AuthController;
use App\Controllers\CartController;
use App\Controllers\GameController;
use App\Controllers\HomeController;
use App\Controllers\LibraryController;
use App\Controllers\OrderController;
use App\Controllers\PageController;
use App\Controllers\ReviewController;
use App\Controllers\StoreController;
use App\Controllers\WalletController;
use App\Controllers\WishlistController;
use App\Core\AccessLevel;
use App\Core\Router;

// Tabelul complet al rutelor: metodă, cale, [controller, acțiune], nivel de acces.
return static function (Router $router): void {
    $router->get('/', [HomeController::class, 'index'], AccessLevel::Public);
    $router->get('/store', [StoreController::class, 'index'], AccessLevel::Public);
    $router->get('/games/{slug}', [GameController::class, 'show'], AccessLevel::Public);
    $router->get('/about', [PageController::class, 'about'], AccessLevel::Public);
    $router->get('/health', [PageController::class, 'health'], AccessLevel::Public);

    $router->get('/register', [AuthController::class, 'showRegister'], AccessLevel::Guest);
    $router->post('/register', [AuthController::class, 'register'], AccessLevel::Guest);
    $router->get('/login', [AuthController::class, 'showLogin'], AccessLevel::Guest);
    $router->post('/login', [AuthController::class, 'login'], AccessLevel::Guest);

    $router->post('/logout', [AuthController::class, 'logout'], AccessLevel::User);
    $router->get('/account', [AccountController::class, 'show'], AccessLevel::User);
    $router->post('/account/password', [AccountController::class, 'changePassword'], AccessLevel::User);
    $router->get('/wallet', [WalletController::class, 'index'], AccessLevel::User);
    $router->post('/wallet/deposit', [WalletController::class, 'deposit'], AccessLevel::User);
    $router->get('/cart', [CartController::class, 'index'], AccessLevel::User);
    $router->post('/cart/add', [CartController::class, 'add'], AccessLevel::User);
    $router->post('/cart/remove', [CartController::class, 'remove'], AccessLevel::User);
    $router->post('/cart/checkout', [CartController::class, 'checkout'], AccessLevel::User);
    $router->get('/library', [LibraryController::class, 'index'], AccessLevel::User);
    $router->post('/library/{slug}/download', [LibraryController::class, 'download'], AccessLevel::User);
    $router->post('/library/{slug}/refund', [LibraryController::class, 'refund'], AccessLevel::User);
    $router->get('/wishlist', [WishlistController::class, 'index'], AccessLevel::User);
    $router->post('/wishlist/add', [WishlistController::class, 'add'], AccessLevel::User);
    $router->post('/wishlist/remove', [WishlistController::class, 'remove'], AccessLevel::User);
    $router->get('/orders', [OrderController::class, 'index'], AccessLevel::User);
    $router->get('/orders/{id}', [OrderController::class, 'show'], AccessLevel::User);
    $router->post('/games/{slug}/reviews', [ReviewController::class, 'save'], AccessLevel::User);
    $router->post('/reviews/{id}/delete', [ReviewController::class, 'delete'], AccessLevel::User);

    $router->get('/admin', [DashboardController::class, 'index'], AccessLevel::Admin);
    $router->get('/admin/games', [GameAdminController::class, 'index'], AccessLevel::Admin);
    $router->get('/admin/games/create', [GameAdminController::class, 'create'], AccessLevel::Admin);
    $router->post('/admin/games', [GameAdminController::class, 'store'], AccessLevel::Admin);
    $router->get('/admin/games/{id}/edit', [GameAdminController::class, 'edit'], AccessLevel::Admin);
    $router->post('/admin/games/{id}', [GameAdminController::class, 'update'], AccessLevel::Admin);
    $router->post('/admin/games/{id}/delete', [GameAdminController::class, 'delete'], AccessLevel::Admin);
    $router->post('/admin/games/{id}/publish', [GameAdminController::class, 'publish'], AccessLevel::Admin);
    $router->post('/admin/screenshots/{id}/delete', [GameAdminController::class, 'deleteScreenshot'], AccessLevel::Admin);
    $router->get('/admin/genres', [GenreAdminController::class, 'index'], AccessLevel::Admin);
    $router->post('/admin/genres', [GenreAdminController::class, 'store'], AccessLevel::Admin);
    $router->post('/admin/genres/{id}', [GenreAdminController::class, 'update'], AccessLevel::Admin);
    $router->post('/admin/genres/{id}/delete', [GenreAdminController::class, 'delete'], AccessLevel::Admin);
    $router->get('/admin/users', [UserAdminController::class, 'index'], AccessLevel::Admin);
    $router->post('/admin/users/{id}/role', [UserAdminController::class, 'changeRole'], AccessLevel::Admin);
    $router->post('/admin/users/{id}/status', [UserAdminController::class, 'changeStatus'], AccessLevel::Admin);
    $router->get('/admin/orders', [OrderAdminController::class, 'index'], AccessLevel::Admin);
};
