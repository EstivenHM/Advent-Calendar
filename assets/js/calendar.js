(() => {
  const grid = document.getElementById('calendar-grid');
  const counterEl = document.getElementById('cal-counter');
  const toastEl = document.getElementById('toast');
  const resetBtn = document.getElementById('reset-preview-btn');

  if (!grid) return;

  const daysUrl = document.body.dataset.daysUrl;
  const openUrl = document.body.dataset.openUrl;
  const isPreview = document.body.dataset.preview === '1';
  const csrfMeta = document.querySelector('meta[name="csrf-token"]');
  const csrfToken = csrfMeta ? csrfMeta.getAttribute('content') : '';

  const stateByDay = new Map();
  let busyDay = null;
  let toastTimer = null;

  function showToast(msg) {
    if (!toastEl) return;
    toastEl.textContent = msg;
    toastEl.classList.add('is-visible');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => toastEl.classList.remove('is-visible'), 3000);
  }

  function updateCounter() {
    if (!counterEl) return;
    let opened = 0;
    stateByDay.forEach((d) => {
      if (d.opened) opened++;
    });
    counterEl.textContent = `${opened} / 24 abiertos`;
  }

  function updateGiftInside(el, dayObj) {
    const thumb = el.querySelector('.gift-thumb');
    const fallback = el.querySelector('.gift-inside-fallback');
    const iconEl = el.querySelector('.gift-inside-icon');
    const typeEl = el.querySelector('.gift-inside-type');

    if (thumb && dayObj.thumb_url) {
      thumb.src = dayObj.thumb_url;
      thumb.alt = `Recuerdo del día ${dayObj.day}`;
      thumb.hidden = false;
      if (fallback) fallback.hidden = true;
    } else {
      if (thumb) {
        thumb.hidden = true;
        thumb.src = '';
      }
      if (fallback) fallback.hidden = false;
      if (iconEl) iconEl.textContent = dayObj.type_icon || '✨';
      if (typeEl) typeEl.textContent = dayObj.type_label || '';
    }
  }

  function applyDayState(dayObj) {
    stateByDay.set(dayObj.day, dayObj);
    const el = grid.querySelector(`.gift[data-day="${dayObj.day}"]`);
    if (!el) return;

    el.classList.remove('is-locked', 'is-available', 'is-opened', 'is-unwrapping');

    const statusLabel = el.querySelector('.gift-status-label');

    if (dayObj.opened) {
      el.classList.add('is-opened');
      el.setAttribute('aria-label', `Día ${dayObj.day} abierto. Ver sorpresa.`);
      if (statusLabel) statusLabel.textContent = '';
      updateGiftInside(el, dayObj);
    } else if (dayObj.unlocked) {
      el.classList.add('is-available');
      el.setAttribute('aria-label', `Día ${dayObj.day} disponible. Toca para abrir.`);
      if (statusLabel) statusLabel.textContent = '¡Ábreme!';
    } else {
      el.classList.add('is-locked');
      const left = dayObj.days_left;
      const text = left === 1 ? '1 día' : left > 1 ? `${left}d` : '';
      el.setAttribute('aria-label', `Día ${dayObj.day} bloqueado. ${left > 0 ? `Faltan ${left} días` : ''}`);
      if (statusLabel) statusLabel.textContent = text ? `🔒 ${text}` : '🔒';
    }
  }

  async function fetchJson(url, options = {}) {
    const res = await fetch(url, options);
    const ct = res.headers.get('content-type') || '';
    if (!ct.includes('application/json')) {
      throw new Error('Recarga la página para continuar.');
    }
    return res.json();
  }

  async function loadDays() {
    try {
      const json = await fetchJson(daysUrl, { cache: 'no-store' });
      if (!json.ok || !json.data) {
        throw new Error(json.error || 'No se pudo cargar el calendario.');
      }
      json.data.days.forEach(applyDayState);
      updateCounter();
    } catch (err) {
      showToast(err.message || 'Error al cargar el calendario.');
    }
  }

  async function handleGiftClick(el) {
    const day = Number(el.dataset.day);
    if (!day || busyDay !== null) return;

    const info = stateByDay.get(day);
    if (!info) return;

    if (!info.unlocked && !info.opened) {
      el.classList.remove('is-nudge');
      void el.offsetWidth;
      el.classList.add('is-nudge');
      const msg =
        info.days_left === 1
          ? 'Aún no, paciencia 🎅 Falta 1 día.'
          : info.days_left > 1
            ? `Aún no, paciencia 🎅 Faltan ${info.days_left} días.`
            : 'Aún no, paciencia 🎅';
      showToast(msg);
      return;
    }

    const wasAlreadyOpened = info.opened;
    busyDay = day;

    try {
      const json = await fetchJson(openUrl, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-Token': csrfToken,
        },
        body: JSON.stringify({ day, preview: isPreview }),
      });

      if (!json.ok || !json.data) {
        showToast(json.error || 'No se pudo abrir este regalo.');
        return;
      }

      const content = json.data;

      if (!wasAlreadyOpened) {
        info.opened = true;
        info.thumb_url = content.image_url || null;
        info.content_type = content.content_type || 'photo';
        info.type_icon = content.type_icon || '✨';
        info.type_label = content.type_label || '';
        updateGiftInside(el, info);

        if (window.Gift && typeof window.Gift.playOpen === 'function') {
          await window.Gift.playOpen(el);
        }
        applyDayState(info);
        updateCounter();
      }

      if (window.Modal && typeof window.Modal.show === 'function') {
        window.Modal.show(content, {
          isPreview,
          onPreviewReclose: isPreview ? () => reclosePreviewDay(day, el) : null,
        });
      }
    } catch (err) {
      showToast(err.message || 'Error al abrir el regalo.');
    } finally {
      busyDay = null;
    }
  }

  async function reclosePreviewDay(day, el) {
    try {
      const json = await fetchJson(openUrl, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-Token': csrfToken,
        },
        body: JSON.stringify({ day, preview: true, action: 'close' }),
      });
      if (!json.ok) {
        showToast(json.error || 'No se pudo cerrar el regalo.');
        return;
      }
      if (window.Modal) window.Modal.close();
      if (window.Gift && typeof window.Gift.setClosed === 'function') {
        window.Gift.setClosed(el);
      }
      const info = stateByDay.get(day);
      if (info) {
        info.opened = false;
        info.thumb_url = null;
        info.content_type = null;
        info.type_icon = null;
        info.type_label = null;
        applyDayState(info);
        updateCounter();
      }
      showToast(`Día ${day} cerrado en modo prueba.`);
    } catch (err) {
      showToast(err.message || 'Error al cerrar regalo.');
    }
  }

  if (resetBtn && isPreview) {
    resetBtn.addEventListener('click', async () => {
      resetBtn.disabled = true;
      try {
        const json = await fetchJson(openUrl, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-Token': csrfToken,
          },
          body: JSON.stringify({ preview: true, action: 'reset' }),
        });
        if (json.ok) {
          grid.querySelectorAll('.gift').forEach((el) => {
            if (window.Gift && typeof window.Gift.setClosed === 'function') {
              window.Gift.setClosed(el);
            }
          });
          await loadDays();
          showToast('Modo prueba reiniciado.');
        }
      } catch (err) {
        showToast(err.message || 'Error al reiniciar.');
      } finally {
        resetBtn.disabled = false;
      }
    });
  }

  grid.addEventListener('click', (e) => {
    const gift = e.target.closest('.gift');
    if (gift) handleGiftClick(gift);
  });

  grid.addEventListener('keydown', (e) => {
    if (e.key === 'Enter' || e.key === ' ') {
      const gift = e.target.closest('.gift');
      if (gift) {
        e.preventDefault();
        handleGiftClick(gift);
      }
    }
  });

  loadDays();
})();
