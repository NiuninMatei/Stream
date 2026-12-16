/*
 * app.js: comportamentele comune tuturor paginilor.
 * - meniul hamburger ([data-nav-toggle] → [data-nav]), închis și cu Escape;
 * - închiderea mesajelor flash ([data-dismiss="alert"]);
 * - confirmarea formularelor cu efecte importante ([data-confirm]);
 * - reîncărcarea paginii readuse din memoria browserului cu butonul Înapoi.
 * Starea se exprimă prin clase și atribute, niciodată prin stiluri scrise din JavaScript (CSP).
 */
(() => {
  'use strict';

  // CSS-ul ascunde meniul mobil doar când JavaScript rulează (.js .site-nav).
  document.documentElement.classList.replace('no-js', 'js');

  const toggle = document.querySelector('[data-nav-toggle]');
  const nav = document.querySelector('[data-nav]');

  const setMenuOpen = (isOpen) => {
    nav.classList.toggle('is-open', isOpen);
    toggle.setAttribute('aria-expanded', String(isOpen));
    toggle.setAttribute('aria-label', isOpen ? 'Închide meniul' : 'Deschide meniul');
  };

  if (toggle !== null && nav !== null) {
    toggle.addEventListener('click', () => {
      setMenuOpen(toggle.getAttribute('aria-expanded') !== 'true');
    });

    document.addEventListener('keydown', (event) => {
      if (event.key !== 'Escape' || toggle.getAttribute('aria-expanded') !== 'true') {
        return;
      }
      setMenuOpen(false);
      // Focusul revine pe buton, ca utilizatorul de tastatură să nu se piardă în pagină.
      toggle.focus();
    });
  }

  document.addEventListener('click', (event) => {
    const closeButton = event.target.closest('[data-dismiss="alert"]');
    if (closeButton === null) {
      return;
    }
    const alert = closeButton.closest('.alert');
    if (alert !== null) {
      alert.remove();
    }
  });

  // Un singur ascultător delegat pentru toate formularele cu data-confirm din pagină.
  document.addEventListener('submit', (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-confirm')) {
      return;
    }
    if (!window.confirm(form.dataset.confirm)) {
      event.preventDefault();
    }
  });

  // Butonul Înapoi poate readuce pagina din memoria browserului (bfcache), cu date vechi, de exemplu
  // coșul și soldul de dinainte de plată; o cerere nouă la server arată starea reală.
  window.addEventListener('pageshow', (event) => {
    if (event.persisted) {
      window.location.reload();
    }
  });
})();
