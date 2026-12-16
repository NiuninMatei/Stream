<?php

declare(strict_types=1);

namespace App\Core;

use App\Validation\Validator;

/**
 * Dependențele comune ale tuturor controllerelor, grupate într-un singur parametru de constructor.
 */
final readonly class HttpContext
{
    public function __construct(
        public Request $request,
        public Session $session,
        public Auth $auth,
        public View $view,
        public Validator $validator,
    ) {
    }
}
