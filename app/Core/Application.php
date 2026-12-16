<?php

declare(strict_types=1);

namespace App\Core;

use App\Contracts\CartRepositoryInterface;
use App\Exceptions\ForbiddenException;
use ErrorException;
use Throwable;

/**
 * Punctul central al aplicației: pregătește mediul, apoi trece fiecare cerere prin același traseu
 * (sesiune, rutare, CSRF, acces, controller) și adaugă antetele de securitate pe răspuns.
 */
final class Application
{
    public const TIMEZONE = 'Europe/Bucharest';

    private const SECURITY_HEADERS = [
        'Content-Security-Policy' => "default-src 'self'; img-src 'self' blob:; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'",
        'X-Content-Type-Options' => 'nosniff',
        'Referrer-Policy' => 'same-origin',
        'X-Frame-Options' => 'DENY',
    ];

    public function __construct(private readonly Container $container)
    {
    }

    public static function boot(string $rootPath): self
    {
        date_default_timezone_set(self::TIMEZONE);
        mb_internal_encoding('UTF-8');

        $config = Config::load($rootPath);
        error_reporting(E_ALL);
        ini_set('display_errors', $config->isDebug() ? '1' : '0');
        // Urmele de apel nu rețin valorile argumentelor, deci o parolă nu ajunge în jurnal.
        ini_set('zend.exception_ignore_args', '1');
        self::configureErrorReporting($config);

        $container = new Container();
        $container->instance(Config::class, $config);
        (require $rootPath . '/config/services.php')($container);

        $router = new Router();
        (require $rootPath . '/config/routes.php')($router);
        $container->instance(Router::class, $router);

        return new self($container);
    }

    public function run(): void
    {
        $config = $this->container->get(Config::class);
        $request = Request::fromGlobals($config->basePathOverride());

        $this->handle($request)->send();
    }

    public function handle(Request $request): Response
    {
        $this->container->instance(Request::class, $request);
        $session = $this->container->get(Session::class);
        $csrf = $this->container->get(Csrf::class);
        ViewState::init($request->basePath(), $request->path(), $session, $csrf);

        try {
            $session->start($request->basePath() === '' ? '/' : $request->basePath(), $request->isHttps());
            $response = $this->dispatch($request, $session, $csrf);
        } catch (Throwable $exception) {
            $response = $this->container->get(ErrorHandler::class)->handle($exception, $request);
        }

        foreach (self::SECURITY_HEADERS as $name => $value) {
            $response->setHeader($name, $value);
        }

        return $response;
    }

    private static function configureErrorReporting(Config $config): void
    {
        if ($config->isDebug()) {
            // În dezvoltare orice avertisment oprește pagina, ca greșeala să fie corectată imediat.
            set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
                if ((error_reporting() & $severity) === 0) {
                    return false;
                }

                throw new ErrorException($message, 0, $severity, $file, $line);
            });

            return;
        }

        // Cu APP_DEBUG=false avertismentul se scrie în jurnal, iar pagina continuă.
        ini_set('log_errors', '1');
        ini_set('error_log', $config->storagePath() . ErrorHandler::LOG_FILE);
    }

    private function dispatch(Request $request, Session $session, Csrf $csrf): Response
    {
        $auth = $this->container->get(Auth::class);
        $this->shareViewData($request, $auth);

        $match = $this->container->get(Router::class)->match($request->method(), $request->path());

        // Tokenul se verifică pentru orice POST, înaintea accesului și a controllerului.
        if ($request->isPost()) {
            $csrf->validate($request->input(Csrf::FIELD));
        }

        $redirect = $this->authorize($match->route->access, $request, $auth, $session);
        if ($redirect !== null) {
            return $redirect;
        }

        $controller = $this->container->get($match->route->controller);

        return $controller->{$match->route->action}(...$match->params);
    }

    private function shareViewData(Request $request, Auth $auth): void
    {
        $view = $this->container->get(View::class);
        $user = $auth->user();

        $view->share('currentUser', $user);
        $view->share(
            'cartCount',
            $user === null ? 0 : $this->container->get(CartRepositoryInterface::class)->count($user->id),
        );
        $view->share('currentPath', $request->path());
    }

    /**
     * @throws ForbiddenException utilizatorul autentificat nu are rolul cerut
     */
    private function authorize(AccessLevel $access, Request $request, Auth $auth, Session $session): ?Response
    {
        if ($access === AccessLevel::Public) {
            return null;
        }

        if ($access === AccessLevel::Guest) {
            return $auth->check() ? Response::redirect(url('/')) : null;
        }

        // Identitate necunoscută („401”): aplicația HTML trimite la autentificare.
        $user = $auth->user();
        if ($user === null) {
            $session->flash(Session::FLASH_INFO, 'Autentifică-te pentru a continua.');
            $query = $request->isPost() ? [] : ['next' => $request->pathWithQuery()];

            return Response::redirect(url('/login', $query));
        }

        // Identitate cunoscută, dar rol insuficient: 403.
        if ($access === AccessLevel::Admin && !$user->isAdmin()) {
            throw new ForbiddenException();
        }

        return null;
    }
}
