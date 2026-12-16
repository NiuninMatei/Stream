<?php

declare(strict_types=1);

namespace App\Core;

use LogicException;
use Throwable;

/**
 * Randarea șabloanelor PHP din app/Views, cu datele partajate de toate paginile și layout-ul ales.
 */
final class View
{
    private const TEMPLATE_PATTERN = '/^[a-z0-9_\/-]+$/';

    /** @var array<string, mixed> */
    private array $shared = [
        'currentUser' => null,
        'cartCount' => 0,
        'currentPath' => '/',
    ];

    public function __construct(private readonly string $viewsPath)
    {
    }

    public function share(string $key, mixed $value): void
    {
        $this->shared[$key] = $value;
    }

    /**
     * @param array<string, mixed> $data
     */
    public function render(string $template, array $data = [], ?string $layout = null): string
    {
        $vars = array_merge($this->shared, ['title' => 'Stream'], $data);
        $content = $this->renderFile($template, $vars);

        if ($layout === null) {
            return $content;
        }

        return $this->renderFile($layout, $vars + ['content' => $content]);
    }

    /**
     * @param array<string, mixed> $data
     */
    public function partial(string $template, array $data = []): string
    {
        return $this->renderFile($template, array_merge($this->shared, $data));
    }

    /**
     * @param array<string, mixed> $__vars
     */
    private function renderFile(string $__template, array $__vars): string
    {
        // Numele șablonului vine numai din cod; verificarea oprește orice cale în afara app/Views.
        if (preg_match(self::TEMPLATE_PATTERN, $__template) !== 1) {
            throw new LogicException("Numele de șablon „{$__template}” nu este valid.");
        }

        $__file = $this->viewsPath . '/' . $__template . '.php';
        if (!is_file($__file)) {
            throw new LogicException("Șablonul „{$__template}” nu există.");
        }

        // Variabilele interne au prefixul __ ca să nu se ciocnească cu datele vederii.
        ob_start();
        try {
            extract($__vars, EXTR_SKIP);
            require $__file;
        } catch (Throwable $__exception) {
            ob_end_clean();
            throw $__exception;
        }

        return (string) ob_get_clean();
    }
}
