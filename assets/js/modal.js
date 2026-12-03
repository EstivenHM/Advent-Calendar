/**
 * Modal accesible para mostrar todos los tipos de regalo + lightbox de imagen.
 * Soporta: photo, voucher, song, five_things, riddle, surprise, video, letter.
 */
window.Modal = (() => {
  const backdrop = document.getElementById('day-modal');
  const cardEl = document.getElementById('modal-card');
  const closeBtn = document.getElementById('modal-close');
  const dayPill = document.getElementById('modal-day-pill');
  const typePill = document.getElementById('modal-type-pill');
  const mediaWrap = document.getElementById('modal-media');
  const imgEl = document.getElementById('modal-image');
  const videoWrap = document.getElementById('modal-video-wrap');
  const videoEl = document.getElementById('modal-video');
  const dynamicEl = document.getElementById('modal-dynamic');
  const titleEl = document.getElementById('modal-title');
  const descEl = document.getElementById('modal-desc');
  const recloseBtn = document.getElementById('modal-reclose-btn');

  const lightbox = document.getElementById('lightbox');
  const lightboxImg = document.getElementById('lightbox-img');
  const lightboxClose = document.getElementById('lightbox-close');

  let lastFocused = null;
  let onRecloseHandler = null;

  function el(tag, className, text) {
    const node = document.createElement(tag);
    if (className) node.className = className;
    if (text !== undefined && text !== null) node.textContent = text;
    return node;
  }

  function shuffleArray(arr) {
    const copy = arr.slice();
    for (let i = copy.length - 1; i > 0; i--) {
      const j = Math.floor(Math.random() * (i + 1));
      [copy[i], copy[j]] = [copy[j], copy[i]];
    }
    return copy;
  }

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

  function stopVideo() {
    if (!videoEl) return;
    try {
      videoEl.pause();
      videoEl.currentTime = 0;
    } catch (_) {
      // ignore
    }
    videoEl.removeAttribute('src');
    videoEl.load();
  }

  function close() {
    if (!backdrop || backdrop.hidden) return;
    closeLightbox();
    stopVideo();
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

  function renderVoucher(data, cdata) {
    const ticket = el('div', 'gift-ticket');
    const head = el('div', 'gift-ticket-head');
    head.appendChild(el('span', 'gift-ticket-kicker', '🎟️ VALE OFICIAL · CANJEABLE'));
    if (cdata.voucher_code) {
      head.appendChild(el('span', 'gift-ticket-code', cdata.voucher_code));
    }
    ticket.appendChild(head);

    ticket.appendChild(el('h2', 'gift-ticket-title', data.title || 'Vale especial'));
    if (data.description) {
      ticket.appendChild(el('p', 'gift-ticket-desc', data.description));
    }

    const divider = el('div', 'gift-ticket-perforation');
    ticket.appendChild(divider);

    const foot = el('div', 'gift-ticket-foot');
    foot.appendChild(
      el('span', 'gift-ticket-valid', cdata.voucher_valid || 'Válido cuando tú quieras · Con todo mi amor ❤️')
    );
    ticket.appendChild(foot);

    return ticket;
  }

  function renderSong(data, cdata) {
    const wrap = el('div', 'gift-song-card');

    const top = el('div', 'gift-song-top');
    const disc = el('div', 'gift-song-disc', '🎵');
    top.appendChild(disc);

    const info = el('div', 'gift-song-info');
    info.appendChild(el('span', 'gift-song-kicker', 'DEDICATORIA MUSICAL'));
    info.appendChild(el('h2', 'gift-song-title', data.title || 'Una canción para ti'));
    if (cdata.song_artist) {
      info.appendChild(el('p', 'gift-song-artist', cdata.song_artist));
    }
    top.appendChild(info);
    wrap.appendChild(top);

    if (data.description) {
      wrap.appendChild(el('p', 'gift-song-dedication', data.description));
    }

    if (cdata.song_url && /^https?:\/\//i.test(cdata.song_url)) {
      const btn = document.createElement('a');
      btn.className = 'btn gift-song-btn';
      btn.href = cdata.song_url;
      btn.target = '_blank';
      btn.rel = 'noopener noreferrer';
      btn.textContent = cdata.song_btn_label || 'Escuchar canción 🎧';
      wrap.appendChild(btn);
    }

    return wrap;
  }

  function renderFiveThings(data, cdata) {
    const wrap = el('div', 'gift-five');
    wrap.appendChild(el('h2', 'modal-title', data.title || '5 cosas que me enamoran de ti'));

    if (data.description) {
      wrap.appendChild(el('p', 'gift-five-intro', data.description));
    }

    const items = Array.isArray(cdata.items) ? cdata.items : [];
    const list = el('ol', 'gift-five-list');
    items.forEach((text, idx) => {
      const li = el('li', 'gift-five-item');
      li.style.animationDelay = `${idx * 75}ms`;
      li.appendChild(el('span', 'gift-five-num', String(idx + 1)));
      li.appendChild(el('span', 'gift-five-text', text));
      list.appendChild(li);
    });
    wrap.appendChild(list);

    return wrap;
  }

  function renderRiddle(data, cdata) {
    const wrap = el('div', 'gift-riddle');
    wrap.appendChild(el('h2', 'modal-title', data.title || 'Adivinanza del día'));

    if (data.description) {
      const qBox = el('div', 'gift-riddle-question');
      qBox.appendChild(el('span', 'gift-riddle-icon', '🧩'));
      qBox.appendChild(el('p', '', data.description));
      wrap.appendChild(qBox);
    }

    const rawOptions = [];
    if (cdata.riddle_correct) rawOptions.push({ text: cdata.riddle_correct, correct: true });
    if (cdata.riddle_wrong_1) rawOptions.push({ text: cdata.riddle_wrong_1, correct: false });
    if (cdata.riddle_wrong_2) rawOptions.push({ text: cdata.riddle_wrong_2, correct: false });

    const options = shuffleArray(rawOptions);
    const optionsWrap = el('div', 'gift-riddle-options');
    const feedback = el('div', 'gift-riddle-feedback');
    feedback.hidden = true;

    let solved = false;

    options.forEach((opt) => {
      const btn = el('button', 'gift-riddle-option', opt.text);
      btn.type = 'button';
      btn.addEventListener('click', () => {
        if (solved) return;
        if (opt.correct) {
          solved = true;
          btn.classList.add('is-correct');
          optionsWrap.querySelectorAll('.gift-riddle-option').forEach((b) => {
            if (b !== btn) b.disabled = true;
          });
          feedback.className = 'gift-riddle-feedback is-success';
          feedback.textContent = cdata.riddle_success_msg
            ? `🎉 ¡Acertaste! ${cdata.riddle_success_msg}`
            : '🎉 ¡Respuesta correcta! Eres increíble ❤️';
          feedback.hidden = false;
        } else {
          btn.classList.remove('is-wrong');
          void btn.offsetWidth;
          btn.classList.add('is-wrong');
          btn.disabled = true;
          feedback.className = 'gift-riddle-feedback is-error';
          feedback.textContent = '¡Casi! Esa no es... intenta con otra 😉';
          feedback.hidden = false;
        }
      });
      optionsWrap.appendChild(btn);
    });

    wrap.appendChild(optionsWrap);
    wrap.appendChild(feedback);

    return wrap;
  }

  function renderSurprise(data, cdata) {
    const card = el('div', 'gift-surprise-card');
    card.appendChild(el('span', 'gift-surprise-badge', cdata.surprise_badge || 'SORPRESA ESPECIAL'));
    card.appendChild(el('div', 'gift-surprise-icon', '🎁✨'));
    card.appendChild(el('h2', 'gift-surprise-title', data.title || 'Vale por una sorpresa'));

    if (data.description) {
      card.appendChild(el('p', 'gift-surprise-desc', data.description));
    }

    if (cdata.surprise_hint) {
      const hintWrap = el('div', 'gift-surprise-hint-wrap');
      const revealBtn = el('button', 'btn btn-gold btn-sm', '✨ Destapar pista secreta');
      revealBtn.type = 'button';
      const hintText = el('p', 'gift-surprise-hint', cdata.surprise_hint);
      hintText.hidden = true;

      revealBtn.addEventListener('click', () => {
        hintText.hidden = false;
        revealBtn.hidden = true;
      });

      hintWrap.appendChild(revealBtn);
      hintWrap.appendChild(hintText);
      card.appendChild(hintWrap);
    }

    return card;
  }

  function renderLetter(data, cdata) {
    const paper = el('article', 'gift-letter');
    paper.appendChild(el('div', 'gift-letter-seal', '💌'));
    if (data.title) {
      paper.appendChild(el('h2', 'gift-letter-title', data.title));
    }
    if (cdata.letter_greeting) {
      paper.appendChild(el('p', 'gift-letter-greeting', cdata.letter_greeting));
    }
    if (data.description) {
      paper.appendChild(el('div', 'gift-letter-body', data.description));
    }
    if (cdata.letter_signature) {
      paper.appendChild(el('p', 'gift-letter-signature', cdata.letter_signature));
    }
    return paper;
  }

  function show(data, opts = {}) {
    if (!backdrop) return;
    lastFocused = document.activeElement;
    onRecloseHandler = opts.onPreviewReclose || null;

    const type = data.content_type || 'photo';
    const cdata = (data.content_data && typeof data.content_data === 'object') ? data.content_data : {};

    if (cardEl) {
      cardEl.dataset.type = type;
    }

    if (dayPill) {
      dayPill.textContent = data.day === 24 ? 'Día 24 · El Gran Día ✨' : `Día ${data.day}`;
    }

    if (typePill) {
      if (data.type_icon && data.type_label) {
        typePill.textContent = `${data.type_icon} ${data.type_label}`;
        typePill.hidden = false;
      } else {
        typePill.hidden = true;
      }
    }

    // Resetear zonas de media y contenido dinámico
    stopVideo();
    if (videoWrap) videoWrap.hidden = true;
    if (dynamicEl) dynamicEl.innerHTML = '';

    // Imagen (solo para tipos que la usan)
    const showImage = Boolean(data.image_url) && (type === 'photo' || type === 'voucher' || type === 'song');
    if (mediaWrap && imgEl) {
      if (showImage) {
        imgEl.src = data.image_url;
        imgEl.alt = data.title || `Foto del día ${data.day}`;
        mediaWrap.hidden = false;
      } else {
        imgEl.src = '';
        mediaWrap.hidden = true;
      }
    }

    // Video (para tipo video)
    if (type === 'video' && videoWrap && videoEl && data.video_url) {
      videoEl.src = data.video_url;
      videoWrap.hidden = false;
    }

    // Render especializado o estándar
    const usesStandardTitleDesc = (type === 'photo' || type === 'video');
    if (titleEl) {
      titleEl.hidden = !usesStandardTitleDesc;
      titleEl.textContent = data.title || `Día ${data.day}`;
    }
    if (descEl) {
      descEl.hidden = !usesStandardTitleDesc || !data.description;
      descEl.textContent = data.description || '';
    }

    if (dynamicEl && !usesStandardTitleDesc) {
      let view = null;
      if (type === 'voucher') view = renderVoucher(data, cdata);
      else if (type === 'song') view = renderSong(data, cdata);
      else if (type === 'five_things') view = renderFiveThings(data, cdata);
      else if (type === 'riddle') view = renderRiddle(data, cdata);
      else if (type === 'surprise') view = renderSurprise(data, cdata);
      else if (type === 'letter') view = renderLetter(data, cdata);

      if (view) dynamicEl.appendChild(view);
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
      const focusables = Array.from(
        backdrop.querySelectorAll('button:not([hidden]):not(:disabled), a[href], [tabindex]:not([tabindex="-1"])')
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
