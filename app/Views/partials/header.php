<?php
/**
 * Antetul site-ului: sigla, butonul meniului pentru ecranele mici și navigația principală.
 * Linkurile depind de vizitator: neautentificat, utilizator sau administrator.
 *
 * @var App\Core\View $this
 * @var ?App\Models\User $currentUser
 * @var int $cartCount
 */
?>
<header class="site-header">
  <div class="site-header__inner container">
    <a class="site-header__brand" href="<?= e(url('/')) ?>" aria-label="Stream, pagina principală"><?= $this->partial('partials/logo') ?></a>
    <button type="button" class="nav-toggle" data-nav-toggle aria-controls="site-nav" aria-expanded="false" aria-label="Deschide meniul">
      <span class="nav-toggle__bar"></span><span class="nav-toggle__bar"></span><span class="nav-toggle__bar"></span>
    </button>
    <nav class="site-nav" id="site-nav" data-nav aria-label="Navigare principală">
      <ul class="site-nav__list">
        <li class="site-nav__item">
          <a class="<?= e(is_current('/store') ? 'site-nav__link is-active' : 'site-nav__link') ?>"
             href="<?= e(url('/store')) ?>"<?php if (is_current('/store')): ?> aria-current="page"<?php endif; ?>>Magazin</a>
        </li>
        <li class="site-nav__item">
          <a class="<?= e(is_current('/about') ? 'site-nav__link is-active' : 'site-nav__link') ?>"
             href="<?= e(url('/about')) ?>"<?php if (is_current('/about')): ?> aria-current="page"<?php endif; ?>>Despre</a>
        </li>
        <?php if ($currentUser === null): ?>
          <li class="site-nav__item">
            <a class="<?= e(is_current('/login') ? 'site-nav__link is-active' : 'site-nav__link') ?>"
               href="<?= e(url('/login')) ?>"<?php if (is_current('/login')): ?> aria-current="page"<?php endif; ?>>Autentificare</a>
          </li>
          <li class="site-nav__item">
            <a class="<?= e(is_current('/register') ? 'btn btn--primary btn--small is-active' : 'btn btn--primary btn--small') ?>"
               href="<?= e(url('/register')) ?>"<?php if (is_current('/register')): ?> aria-current="page"<?php endif; ?>>Creează cont</a>
          </li>
        <?php else: ?>
          <li class="site-nav__item">
            <a class="<?= e(is_current('/library') ? 'site-nav__link is-active' : 'site-nav__link') ?>"
               href="<?= e(url('/library')) ?>"<?php if (is_current('/library')): ?> aria-current="page"<?php endif; ?>>Biblioteca</a>
          </li>
          <li class="site-nav__item">
            <a class="<?= e(is_current('/wishlist') ? 'site-nav__link is-active' : 'site-nav__link') ?>"
               href="<?= e(url('/wishlist')) ?>"<?php if (is_current('/wishlist')): ?> aria-current="page"<?php endif; ?>>Dorințe</a>
          </li>
          <li class="site-nav__item">
            <a class="<?= e(is_current('/cart') ? 'site-nav__link is-active' : 'site-nav__link') ?>"
               href="<?= e(url('/cart')) ?>"<?php if (is_current('/cart')): ?> aria-current="page"<?php endif; ?>>
              Coș
              <?php if ($cartCount > 0): ?>
                <span class="site-nav__badge" aria-label="<?= e($cartCount === 1 ? '1 joc în coș' : $cartCount . ' jocuri în coș') ?>"><?= e($cartCount) ?></span>
              <?php endif; ?>
            </a>
          </li>
          <li class="site-nav__item">
            <a class="<?= e(is_current('/wallet') ? 'site-nav__link is-active' : 'site-nav__link') ?>"
               href="<?= e(url('/wallet')) ?>"<?php if (is_current('/wallet')): ?> aria-current="page"<?php endif; ?>>
              Portofel
              <span class="site-nav__balance"><?= e(format_money($currentUser->walletBalanceCents)) ?></span>
            </a>
          </li>
          <li class="site-nav__item">
            <a class="<?= e(is_current('/account') ? 'site-nav__link is-active' : 'site-nav__link') ?>"
               href="<?= e(url('/account')) ?>"<?php if (is_current('/account')): ?> aria-current="page"<?php endif; ?>>Contul meu</a>
          </li>
          <?php if ($currentUser->isAdmin()): ?>
            <li class="site-nav__item">
              <a class="<?= e(is_current('/admin') ? 'site-nav__link is-active' : 'site-nav__link') ?>"
                 href="<?= e(url('/admin')) ?>"<?php if (is_current('/admin')): ?> aria-current="page"<?php endif; ?>>Administrare</a>
            </li>
          <?php endif; ?>
          <li class="site-nav__item">
            <form class="site-nav__form" method="post" action="<?= e(url('/logout')) ?>">
              <?= csrf_field() ?>
              <button type="submit" class="site-nav__button">Deconectare</button>
            </form>
          </li>
        <?php endif; ?>
      </ul>
    </nav>
  </div>
</header>
