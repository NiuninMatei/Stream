<?php
/**
 * Paginarea catalogului; linkurile păstrează filtrele curente și schimbă doar pagina.
 *
 * @var App\Support\Paginator $paginator
 * @var App\Support\GameFilter $filter
 */
?>
<?php if ($paginator->totalPages() > 1): ?>
  <nav class="pagination" aria-label="Paginare">
    <ul class="pagination__list">
      <li class="pagination__item">
        <?php if ($paginator->hasPrevious()): ?>
          <a class="pagination__link" rel="prev"
             href="<?= e(url('/store', $filter->toQuery(['page' => $paginator->previousPage()]))) ?>">‹ Înapoi</a>
        <?php else: ?>
          <span class="pagination__link pagination__link--disabled" aria-disabled="true">‹ Înapoi</span>
        <?php endif; ?>
      </li>
      <?php foreach ($paginator->pages() as $page): ?>
        <li class="pagination__item">
          <?php if ($page === $paginator->currentPage()): ?>
            <a class="pagination__link is-current" aria-current="page"
               href="<?= e(url('/store', $filter->toQuery(['page' => $page]))) ?>"><?= e($page) ?></a>
          <?php else: ?>
            <a class="pagination__link"
               href="<?= e(url('/store', $filter->toQuery(['page' => $page]))) ?>"><?= e($page) ?></a>
          <?php endif; ?>
        </li>
      <?php endforeach; ?>
      <li class="pagination__item">
        <?php if ($paginator->hasNext()): ?>
          <a class="pagination__link" rel="next"
             href="<?= e(url('/store', $filter->toQuery(['page' => $paginator->nextPage()]))) ?>">Înainte ›</a>
        <?php else: ?>
          <span class="pagination__link pagination__link--disabled" aria-disabled="true">Înainte ›</span>
        <?php endif; ?>
      </li>
    </ul>
  </nav>
<?php endif; ?>
