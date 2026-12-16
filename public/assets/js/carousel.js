/*
 * carousel.js: caruselul de pe pagina principală și din galeria jocului ([data-carousel]).
 * - butoanele anterior / următor, punctele și săgețile de la tastatură;
 * - redarea automată (data-carousel-autoplay, în milisecunde), cu pauză la hover, la focus
 *   și când fila nu este vizibilă; butonul [data-carousel-toggle] o oprește sau o pornește;
 * - fără JavaScript pista rămâne derulabilă cu scroll-snap, iar controalele rămân ascunse.
 * Starea se exprimă doar prin atribute (aria-current, hidden, inert), niciodată prin stiluri (CSP).
 */
(() => {
  'use strict';

  const SCROLL_SETTLE_MS = 100;
  const MIN_SLIDES = 2;
  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  const createDots = (container, count) => {
    const dots = [];
    for (let i = 0; i < count; i += 1) {
      const dot = document.createElement('button');
      dot.type = 'button';
      dot.className = 'carousel__dot';
      dot.setAttribute('aria-label', `Diapozitivul ${i + 1} din ${count}`);
      container.append(dot);
      dots.push(dot);
    }
    return dots;
  };

  const markCurrentDot = (dots, index) => {
    dots.forEach((dot, i) => {
      if (i === index) {
        dot.setAttribute('aria-current', 'true');
      } else {
        dot.removeAttribute('aria-current');
      }
    });
  };

  // Diapozitivele nevăzute devin inert: tasta Tab nu mai trece prin legăturile lor până la controale.
  const markCurrentSlide = (slides, index) => {
    slides.forEach((slide, i) => {
      slide.inert = i !== index;
    });
  };

  // Redarea automată: rulează doar când nimic nu o oprește (utilizatorul, mouse-ul, focusul, fila ascunsă).
  const setupAutoplay = (root, next, intervalMs) => {
    const toggle = root.querySelector('[data-carousel-toggle]');
    const state = { stoppedByUser: false, hovered: false, focused: false };
    let timer = null;

    const shouldPlay = () => !state.stoppedByUser && !state.hovered && !state.focused && !document.hidden;

    const update = () => {
      if (shouldPlay() && timer === null) {
        timer = window.setInterval(next, intervalMs);
      } else if (!shouldPlay() && timer !== null) {
        window.clearInterval(timer);
        timer = null;
      }
    };

    root.addEventListener('mouseenter', () => { state.hovered = true; update(); });
    root.addEventListener('mouseleave', () => { state.hovered = false; update(); });
    root.addEventListener('focusin', () => { state.focused = true; update(); });
    root.addEventListener('focusout', (event) => {
      // Focusul care trece de la un buton la altul din carusel nu reia derularea.
      state.focused = root.contains(event.relatedTarget);
      update();
    });
    document.addEventListener('visibilitychange', update);

    if (toggle !== null) {
      toggle.addEventListener('click', () => {
        state.stoppedByUser = !state.stoppedByUser;
        toggle.setAttribute('aria-label', state.stoppedByUser ? 'Pornește derularea automată' : 'Oprește derularea automată');
        toggle.textContent = state.stoppedByUser ? '▶' : '❚❚';
        update();
      });
    }

    update();
  };

  const setupCarousel = (root) => {
    const track = root.querySelector('[data-carousel-track]');
    const slides = Array.from(root.querySelectorAll('[data-carousel-slide]'));
    const controls = root.querySelector('[data-carousel-controls]');
    const dotsContainer = root.querySelector('[data-carousel-dots]');
    if (track === null || controls === null || dotsContainer === null || slides.length < MIN_SLIDES) {
      return;
    }

    const count = slides.length;
    const dots = createDots(dotsContainer, count);
    let current = 0;

    const goTo = (index) => {
      current = (index + count) % count;
      track.scrollTo({ left: slides[current].offsetLeft, behavior: reduceMotion ? 'auto' : 'smooth' });
      markCurrentDot(dots, current);
      markCurrentSlide(slides, current);
    };
    const next = () => goTo(current + 1);
    const previous = () => goTo(current - 1);

    controls.hidden = false;
    markCurrentDot(dots, current);
    markCurrentSlide(slides, current);

    root.querySelector('[data-carousel-prev]')?.addEventListener('click', previous);
    root.querySelector('[data-carousel-next]')?.addEventListener('click', next);
    dots.forEach((dot, i) => dot.addEventListener('click', () => goTo(i)));

    root.addEventListener('keydown', (event) => {
      if (event.key === 'ArrowLeft') {
        event.preventDefault();
        previous();
      } else if (event.key === 'ArrowRight') {
        event.preventDefault();
        next();
      }
    });

    // Glisarea pe ecranele tactile derulează nativ (cu snap); punctele se actualizează după ce derularea se oprește.
    let scrollTimer = null;
    track.addEventListener('scroll', () => {
      window.clearTimeout(scrollTimer);
      scrollTimer = window.setTimeout(() => {
        current = Math.round(track.scrollLeft / track.clientWidth);
        markCurrentDot(dots, current);
        markCurrentSlide(slides, current);
      }, SCROLL_SETTLE_MS);
    });

    const intervalMs = Number(root.dataset.carouselAutoplay ?? 0);
    const toggle = root.querySelector('[data-carousel-toggle]');
    if (intervalMs > 0 && !reduceMotion) {
      setupAutoplay(root, next, intervalMs);
    } else if (toggle !== null) {
      toggle.hidden = true;
    }
  };

  document.querySelectorAll('[data-carousel]').forEach(setupCarousel);
})();
