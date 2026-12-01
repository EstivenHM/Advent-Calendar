/**
 * Modal accesible para mostrar el detalle del día + lightbox de imagen.
 * Contrato: Modal.show({day, title, description, image_url}, opts), Modal.close()
 */
window.Modal = (() => {
  const backdrop = document.getElementById('day-modal');
  const closeBtn = document.getElementById('modal-close');
  const dayPill = document.getElementById('modal-day-pill');
  const mediaWrap = document.getElementById('modal-media');
  const imgEl = document.getElementById('modal-image');
  const titleEl = document.getElementById('modal-title');
  const descEl = document.getElementById('modal-desc');
  const recloseBtn = document.getElementById('modal-reclose-btn');

  const lightbox = document.getElementById('lightbox');
  const lightboxImg = document.getElementById('lightbox-img');
  const lightboxClose = document.getElementById('lightbox-close');

  let lastFocused = null;
  let onRecloseHandler = null;

  function closeLightbox() {
    if (!lightbox) return;
    lightbox.hidden = true;
    lightbox.setAttribute('aria-hidden', 'true');
    if (lightboxImg) lightboxImg.src = '';
  }

  function openLightbox(src, alt) {
    if (!lightbox || !lightboxImg || !src) return;
    lightboxImg.src = src;
    lightboxImg.alt = alt || '';
    lightbox.hidden = false;
    lightbox.setAttribute('aria-hidden', 'false');
    if (lightboxClose) lightboxClose.focus();
  }

  function close() {
    if (!backdrop || backdrop.hidden) return;
    closeLightbox();
    backdrop.classList.remove('is-open');
    backdrop.setAttribute('aria-hidden', 'true');
    setTimeout(() => {
      backdrop.hidden = true;
      document.body.style.overflow = '';
      if (lastFocused && typeof lastFocused.focus === 'function') {
        lastFocused.focus();
      }
    }, 220);
  }

  function show(data, opts = {}) {
    if (!backdrop) return;
    lastFocused = document.activeElement;
    onRecloseHandler = opts.onPreviewReclose || null;

    if (dayPill) dayPill.textContent = `Día ${data.day}`;
    if (titleEl) titleEl.textContent = data.title || `Día ${data.day}`;
    if (descEl) descEl.textContent = data.description || '';

    if (mediaWrap && imgEl) {
      if (data.image_url) {
        imgEl.src = data.image_url;
        imgEl.alt = data.title || `Foto del día ${data.day}`;
        mediaWrap.hidden = false;
      } else {
        imgEl.src = '';
        mediaWrap.hidden = true;
      }
    }

    if (recloseBtn) {
      recloseBtn.hidden = !opts.isPreview;
    }

    backdrop.hidden = false;
    backdrop.setAttribute('aria-hidden', 'false');
    document.body.style.overflow = 'hidden';

    requestAnimationFrame(() => {
      backdrop.classList.add('is-open');
      if (closeBtn) closeBtn.focus();
    });
  }

  if (closeBtn) closeBtn.addEventListener('click', close);

  if (backdrop) {
    backdrop.addEventListener('click', (e) => {
      if (e.target === backdrop) close();
    });
  }

  if (mediaWrap && imgEl) {
    mediaWrap.addEventListener('click', () => {
      if (imgEl.src) openLightbox(imgEl.src, imgEl.alt);
    });
  }

  if (lightboxClose) lightboxClose.addEventListener('click', closeLightbox);
  if (lightbox) {
    lightbox.addEventListener('click', (e) => {
      if (e.target === lightbox) closeLightbox();
    });
  }

  if (recloseBtn) {
    recloseBtn.addEventListener('click', () => {
      if (typeof onRecloseHandler === 'function') {
        onRecloseHandler();
      }
    });
  }

  window.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
      if (lightbox && !lightbox.hidden) {
        closeLightbox();
      } else if (backdrop && !backdrop.hidden) {
        close();
      }
    } else if (e.key === 'Tab' && backdrop && !backdrop.hidden) {
      // Focus trap dentro del modal
      const focusables = Array.from(
        backdrop.querySelectorAll('button:not([hidden]), a[href], [tabindex]:not([tabindex="-1"])')
      );
      if (focusables.length === 0) return;
      const first = focusables[0];
      const last = focusables[focusables.length - 1];
      if (e.shiftKey && document.activeElement === first) {
        e.preventDefault();
        last.focus();
      } else if (!e.shiftKey && document.activeElement === last) {
        e.preventDefault();
        first.focus();
      }
    }
  });

  return { show, close };
})();
