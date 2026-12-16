<?php

declare(strict_types=1);

namespace App\Core;

use App\Exceptions\AppException;
use App\Exceptions\CsrfTokenException;
use App\Exceptions\DatabaseUnavailableException;
use App\Exceptions\ForbiddenException;
use App\Exceptions\NotFoundException;
use App\Exceptions\UnauthorizedException;
use App\Exceptions\ValidationException;
use Throwable;

/**
 * Tratarea centrală a excepțiilor necapturate: le transformă în redirect sau în pagina de eroare
 * potrivită și le scrie în jurnal pe cele neprevăzute, fără detalii tehnice pentru utilizator.
 */
final class ErrorHandler
{
    /** Jurnalul aplicației, relativ la storage/; îl folosește și Application pentru avertismentele PHP. */
    public const LOG_FILE = '/logs/app.log';

    private const GENERIC_MESSAGE = 'A apărut o eroare neprevăzută. Încearcă din nou.';
    private const VALIDATION_FLASH = 'Verifică datele marcate în formular.';

    public function __construct(
        private readonly Config $config,
        private readonly View $view,
        private readonly Session $session,
    ) {
    }

    public function handle(Throwable $exception, Request $request): Response
    {
        return match (true) {
            $exception instanceof ValidationException => $this->redirectBackWithErrors($exception, $request),
            $exception instanceof UnauthorizedException => $this->redirectToLogin($exception),
            $exception instanceof NotFoundException
                => $this->errorPage('errors/404', 404, 'Pagina nu a fost găsită', $exception->getMessage()),
            $exception instanceof ForbiddenException
                => $this->errorPage('errors/403', 403, 'Acces interzis', $exception->getMessage()),
            $exception instanceof CsrfTokenException
                => $this->errorPage('errors/403', 403, 'Formular expirat', $exception->getMessage()),
            $exception instanceof DatabaseUnavailableException => $this->loggedErrorPage(
                $exception,
                'errors/503',
                503,
                'Serviciu indisponibil',
                $exception->getMessage(),
            ),
            // O excepție de domeniu scăpată necapturată: mesajul este textul nostru, sigur de afișat.
            $exception instanceof AppException => $this->loggedErrorPage(
                $exception,
                'errors/500',
                $exception->statusCode(),
                'Operația nu a putut fi efectuată',
                $exception->getMessage(),
            ),
            // Numai eroarea neprevăzută primește detalii de depanare (și doar cu APP_DEBUG=true).
            default => $this->loggedErrorPage(
                $exception,
                'errors/500',
                500,
                'Eroare internă',
                self::GENERIC_MESSAGE,
                $this->debugDetails($exception),
            ),
        };
    }

    private function redirectBackWithErrors(ValidationException $exception, Request $request): Response
    {
        $this->session->flashErrors($exception->errors());
        $this->session->flashOld($this->oldValues($request->postAll()));
        $this->session->flash(Session::FLASH_ERROR, self::VALIDATION_FLASH);

        return Response::redirect(url(RedirectGuard::safePath($request->refererPath(), '/')));
    }

    private function redirectToLogin(UnauthorizedException $exception): Response
    {
        $this->session->flash(Session::FLASH_INFO, $exception->getMessage());

        return Response::redirect(url('/login'));
    }

    private function loggedErrorPage(
        Throwable $exception,
        string $template,
        int $status,
        string $title,
        string $message,
        ?string $debug = null,
    ): Response {
        $this->log($exception);

        return $this->errorPage($template, $status, $title, $message, $debug);
    }

    private function errorPage(
        string $template,
        int $status,
        string $title,
        string $message,
        ?string $debug = null,
    ): Response {
        try {
            $body = $this->view->render($template, [
                'title' => $title,
                'status' => $status,
                'message' => $message,
                'debug' => $debug,
            ], 'layouts/main');
        } catch (Throwable $renderException) {
            $this->log($renderException);
            $body = '<!DOCTYPE html><title>Eroare</title><h1>Eroare</h1><p>' . e($message) . '</p>';
        }

        return Response::html($body, $status);
    }

    private function debugDetails(Throwable $exception): ?string
    {
        // Detaliile tehnice se arată numai în timpul dezvoltării.
        if (!$this->config->isDebug()) {
            return null;
        }

        return $this->describe($exception) . "\n" . $exception->getTraceAsString();
    }

    private function log(Throwable $exception): void
    {
        $file = $this->config->storagePath() . self::LOG_FILE;
        $directory = dirname($file);
        if (!is_dir($directory)) {
            mkdir($directory, 0775, true);
        }

        $entry = '[' . date('Y-m-d H:i:s') . '] ' . $this->describe($exception) . "\n"
            . $exception->getTraceAsString() . "\n\n";
        file_put_contents($file, $entry, FILE_APPEND | LOCK_EX);
    }

    private function describe(Throwable $exception): string
    {
        return sprintf(
            '%s: %s în %s:%d',
            $exception::class,
            $exception->getMessage(),
            $exception->getFile(),
            $exception->getLine(),
        );
    }

    /**
     * Valorile vechi ale formularului, fără parole și fără token; doar șiruri și liste de șiruri.
     *
     * @param array<string, mixed> $post
     * @return array<string, string|list<string>>
     */
    private function oldValues(array $post): array
    {
        $old = [];
        foreach ($post as $key => $value) {
            $key = (string) $key;
            if (str_contains($key, 'password') || $key === Csrf::FIELD) {
                continue;
            }

            if (is_string($value)) {
                $old[$key] = $value;
            } elseif (is_array($value)) {
                $old[$key] = array_values(array_filter($value, 'is_string'));
            }
        }

        return $old;
    }
}
