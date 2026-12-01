(() => {
  const dotsWrap = document.getElementById('pin-dots');
  const dots = Array.from(document.querySelectorAll('.pin-dot'));
  const keypad = document.getElementById('keypad');
  const errorEl = document.getElementById('pin-error');
  const loginUrl = document.body.dataset.loginUrl;
  const csrfMeta = document.querySelector('meta[name="csrf-token"]');
  const csrfToken = csrfMeta ? csrfMeta.getAttribute('content') : '';

  if (!dotsWrap || !keypad || !loginUrl) return;

  let pin = '';
  let busy = false;

  function render() {
    dots.forEach((dot, i) => {
      dot.classList.toggle('is-filled', i < pin.length);
    });
  }

  function setBusy(state) {
    busy = state;
    dotsWrap.classList.toggle('is-loading', state);
    keypad.querySelectorAll('button').forEach((btn) => {
      btn.disabled = state;
    });
  }

  function showError(msg) {
    errorEl.textContent = msg;
    dotsWrap.classList.remove('is-shake');
    void dotsWrap.offsetWidth; // reflow para reiniciar animación
    dotsWrap.classList.add('is-shake');
  }

  async function submitPin() {
    setBusy(true);
    errorEl.textContent = '';

    try {
      const res = await fetch(loginUrl, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-Token': csrfToken,
        },
        body: JSON.stringify({ pin }),
      });

      const contentType = res.headers.get('content-type') || '';
      if (!contentType.includes('application/json')) {
        throw new Error('Recarga la página e intenta de nuevo.');
      }

      const json = await res.json();
      if (json.ok && json.data && json.data.redirect) {
        window.location.href = json.data.redirect;
        return;
      }

      pin = '';
      render();
      showError(json.error || 'PIN incorrecto.');
    } catch (err) {
      pin = '';
      render();
      showError(err.message || 'Error de conexión. Intenta de nuevo.');
    } finally {
      setBusy(false);
    }
  }

  function addDigit(d) {
    if (busy || pin.length >= 4) return;
    errorEl.textContent = '';
    pin += d;
    render();
    if (pin.length === 4) {
      submitPin();
    }
  }

  function backspace() {
    if (busy || pin.length === 0) return;
    pin = pin.slice(0, -1);
    render();
  }

  function clearPin() {
    if (busy) return;
    pin = '';
    errorEl.textContent = '';
    render();
  }

  keypad.addEventListener('click', (e) => {
    const btn = e.target.closest('button');
    if (!btn) return;
    if (btn.dataset.digit !== undefined) {
      addDigit(btn.dataset.digit);
    } else if (btn.dataset.action === 'back') {
      backspace();
    } else if (btn.dataset.action === 'clear') {
      clearPin();
    }
  });

  window.addEventListener('keydown', (e) => {
    if (busy) return;
    if (e.key >= '0' && e.key <= '9') {
      e.preventDefault();
      addDigit(e.key);
    } else if (e.key === 'Backspace') {
      e.preventDefault();
      backspace();
    } else if (e.key === 'Escape') {
      e.preventDefault();
      clearPin();
    }
  });
})();
