<?php
/**
 * Pagina „Despre Stream”: ce este aplicația, cum se cumpără, regulile de plată și de rambursare, autorii și resursele.
 * Sumele și termenele vin din constantele folosite de servicii (WalletPolicy, RefundPolicy).
 *
 * @var App\Core\View $this
 * @var ?App\Models\User $currentUser
 * @var string $title
 * @var list<int> $allowedDepositsCents
 * @var int $maxBalanceCents
 * @var int $refundDays
 */
// „20, 50, 100 sau 250 lei”: sumele în lei întregi, ultima legată prin „sau”.
$depositAmounts = array_map(static fn (int $cents): string => format_whole_amount($cents), $allowedDepositsCents);
$lastDeposit = array_pop($depositAmounts);
$depositsText = ($depositAmounts === [] ? '' : implode(', ', $depositAmounts) . ' sau ') . $lastDeposit . ' lei';
?>
<div class="container">
  <header class="page-header">
    <h1 class="page-header__title"><?= e($title) ?></h1>
    <p class="page-header__subtitle">Un magazin de jocuri digitale, construit ca proiect de facultate.</p>
  </header>

  <div class="prose">
    <section>
      <h2>Ce este Stream</h2>
      <p>
        Stream este un magazin de jocuri digitale în care poți răsfoi catalogul, poți cumpăra jocuri,
        le poți descărca din bibliotecă și poți scrie recenzii. Toate jocurile sunt fictive, iar plățile
        sunt simulate.
      </p>
    </section>

    <section>
      <h2>Cum cumperi</h2>
      <ol>
        <li>Alegi jocurile din <a href="<?= e(url('/store')) ?>">magazin</a> și le adaugi în coș.</li>
        <li>Adaugi fonduri în portofel (simulare, fără card) și finalizezi comanda: prețul se plătește din portofel.</li>
        <li>Jocurile apar în <a href="<?= e(url('/library')) ?>">bibliotecă</a>, de unde le descarci.</li>
      </ol>
      <?php if ($currentUser === null): ?>
        <p>Pentru coș, portofel și bibliotecă ai nevoie de un cont: <a href="<?= e(url('/register')) ?>">creează unul</a> în câteva secunde.</p>
      <?php endif; ?>
    </section>

    <section>
      <h2>Reguli de plată și de rambursare</h2>
      <div class="table-wrapper">
        <table class="table">
          <caption class="visually-hidden">Reguli de plată și de rambursare</caption>
          <thead>
            <tr>
              <th scope="col">Regulă</th>
              <th scope="col">Detalii</th>
            </tr>
          </thead>
          <tbody>
            <tr>
              <th scope="row">Adăugare de fonduri</th>
              <td><?= e($depositsText) ?>, simulare fără plată reală</td>
            </tr>
            <tr>
              <th scope="row">Sold maxim</th>
              <td><?= e(format_money($maxBalanceCents)) ?></td>
            </tr>
            <tr>
              <th scope="row">Plata</th>
              <td>din portofel, la finalizarea comenzii</td>
            </tr>
            <tr>
              <th scope="row">Jocuri gratuite</th>
              <td>trec prin coș, cu total 0 lei</td>
            </tr>
            <tr>
              <th scope="row">Rambursare</th>
              <td>în <?= e($refundDays) ?> zile de la cumpărare, numai dacă jocul nu a fost descărcat; jocurile gratuite nu se rambursează</td>
            </tr>
            <tr>
              <th scope="row">Recenzii</th>
              <td>doar pentru jocurile din bibliotecă, câte una pe joc</td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>

    <section>
      <h2>Autori și resurse</h2>
      <p>
        Autorul proiectului este Niunin Matei-Gabriel. Aplicația a fost realizată cu asistentul AI Claude
        (Anthropic), care a proiectat-o și a scris codul, textele, imaginile și fragmentele muzicale, la cererea
        și sub îndrumarea autorului.
      </p>
      <p>
        Programele și bibliotecile folosite, cu licențele și deținătorii lor, sunt enumerate în fișierul README
        al proiectului, la secțiunea
        <a href="https://github.com/NiuninMatei/Stream#autori-resurse-%C8%99i-licen%C8%9Be" rel="noopener">„Autori, resurse și licențe”</a>.
      </p>
    </section>
  </div>
</div>
