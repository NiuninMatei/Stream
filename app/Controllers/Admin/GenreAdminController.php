<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Contracts\GenreRepositoryInterface;
use App\Contracts\RuleInterface;
use App\Core\HttpContext;
use App\Core\Response;
use App\Exceptions\DomainRuleException;
use App\Services\GenreAdminService;
use App\Validation\Rules\MaxLength;
use App\Validation\Rules\Required;

/**
 * Administrarea genurilor: lista cu numărul de jocuri, adăugarea, redenumirea și ștergerea.
 */
final class GenreAdminController extends AdminController
{
    private const MAX_NAME_LENGTH = 50;

    public function __construct(
        HttpContext $http,
        private readonly GenreAdminService $genreAdminService,
        private readonly GenreRepositoryInterface $genres,
    ) {
        parent::__construct($http);
    }

    public function index(): Response
    {
        return $this->view('admin/genres/index', [
            'title' => 'Genuri',
            'genres' => $this->genres->findAllWithGameCounts(),
        ]);
    }

    public function store(): Response
    {
        $data = $this->validate($this->nameRules(), ['name' => 'Numele genului']);

        $this->genreAdminService->create($data['name']);
        $this->flashSuccess(sprintf('Genul „%s” a fost adăugat.', $data['name']));

        return $this->redirect('/admin/genres');
    }

    public function update(int $id): Response
    {
        $data = $this->validate($this->nameRules(), ['name' => 'Numele genului']);

        $this->genreAdminService->rename($id, $data['name']);
        $this->flashSuccess('Genul a fost redenumit.');

        return $this->redirect('/admin/genres');
    }

    public function delete(int $id): Response
    {
        try {
            $this->genreAdminService->delete($id);
            $this->flashSuccess('Genul a fost șters.');
        } catch (DomainRuleException $exception) {
            $this->flashError($exception->getMessage());
        }

        return $this->redirect('/admin/genres');
    }

    /**
     * @return array<string, list<RuleInterface>>
     */
    private function nameRules(): array
    {
        return ['name' => [new Required(), new MaxLength(self::MAX_NAME_LENGTH)]];
    }
}
