(() => {
  const csrfMeta = document.querySelector('meta[name="csrf-token"]');
  const csrfToken = csrfMeta ? csrfMeta.getAttribute('content') : '';
  const toastEl = document.getElementById('toast');
  let toastTimer = null;

  function showToast(msg) {
    if (!toastEl) return;
    toastEl.textContent = msg;
    toastEl.classList.add('is-visible');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => toastEl.classList.remove('is-visible'), 2800);
  }

  // --- Editor de día (admin/edit.php) ---
  const editForm = document.getElementById('day-edit-form');
  if (editForm) {
    const saveUrl = document.body.dataset.saveUrl;
    const fileInput = document.getElementById('image');
    const previewImg = document.getElementById('image-preview');
    const noImgText = document.getElementById('no-image-text');
    const removeCheck = document.getElementById('remove_image');
    const rotateControls = document.getElementById('rotate-controls');
    const rotateLeftBtn = document.getElementById('rotate-left-btn');
    const rotateRightBtn = document.getElementById('rotate-right-btn');
    const rotateLabel = document.getElementById('rotate-label');
    const saveBtn = document.getElementById('save-btn');
    const statusEl = document.getElementById('form-status');

    let rotationDeg = 0;

    function updateRotationUI() {
      if (previewImg) {
        previewImg.style.transform = rotationDeg ? `rotate(${rotationDeg}deg)` : '';
      }
      if (rotateLabel) {
        rotateLabel.textContent = `${rotationDeg}°`;
      }
    }

    if (rotateLeftBtn) {
      rotateLeftBtn.addEventListener('click', () => {
        rotationDeg = (rotationDeg + 270) % 360;
        updateRotationUI();
      });
    }

    if (rotateRightBtn) {
      rotateRightBtn.addEventListener('click', () => {
        rotationDeg = (rotationDeg + 90) % 360;
        updateRotationUI();
      });
    }

    if (fileInput && previewImg) {
      fileInput.addEventListener('change', () => {
        const file = fileInput.files && fileInput.files[0];
        if (!file) return;
        const url = URL.createObjectURL(file);
        rotationDeg = 0;
        updateRotationUI();
        previewImg.src = url;
        previewImg.hidden = false;
        if (noImgText) noImgText.hidden = true;
        if (rotateControls) rotateControls.hidden = false;
        if (removeCheck) removeCheck.checked = false;
      });
    }

    editForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      saveBtn.disabled = true;
      statusEl.textContent = 'Optimizando y guardando...';

      try {
        const fd = new FormData();
        fd.append('day', editForm.querySelector('[name="day"]').value);
        fd.append('title', editForm.querySelector('[name="title"]').value);
        fd.append('description', editForm.querySelector('[name="description"]').value);

        if (removeCheck && removeCheck.checked) {
          fd.append('remove_image', '1');
        }

        const rawFile = fileInput && fileInput.files && fileInput.files[0];
        if (rawFile) {
          const resized = window.ImageResize
            ? await window.ImageResize.process(rawFile, rotationDeg)
            : rawFile;
          fd.append('image', resized, resized.name || 'foto.jpg');
          fd.append('rotation', '0');
        } else if (rotationDeg !== 0 && !(removeCheck && removeCheck.checked)) {
          fd.append('rotation', String(rotationDeg));
        }

        const res = await fetch(saveUrl, {
          method: 'POST',
          headers: { 'X-CSRF-Token': csrfToken },
          body: fd,
        });

        const ct = res.headers.get('content-type') || '';
        if (!ct.includes('application/json')) {
          throw new Error('Respuesta inesperada del servidor. Recarga la página.');
        }

        const json = await res.json();
        if (!json.ok) {
          throw new Error(json.error || 'No se pudo guardar.');
        }

        rotationDeg = 0;
        updateRotationUI();

        if (json.data && json.data.image_url) {
          previewImg.src = json.data.image_url + '?t=' + Date.now();
          previewImg.hidden = false;
          if (noImgText) noImgText.hidden = true;
          if (rotateControls) rotateControls.hidden = false;
        } else if (removeCheck && removeCheck.checked) {
          previewImg.hidden = true;
          previewImg.src = '';
          if (noImgText) noImgText.hidden = false;
          if (rotateControls) rotateControls.hidden = true;
          removeCheck.checked = false;
        }

        if (fileInput) fileInput.value = '';
        statusEl.textContent = '✅ Cambios guardados.';
        showToast('Día guardado correctamente');
      } catch (err) {
        statusEl.textContent = '❌ ' + (err.message || 'Error al guardar.');
        showToast(err.message || 'Error al guardar');
      } finally {
        saveBtn.disabled = false;
      }
    });
  }

  // --- Botón Abrir / Cerrar regalo real (admin/index.php) ---
  const toggleUrl = document.body.dataset.toggleUrl;
  if (toggleUrl) {
    document.addEventListener('click', async (e) => {
      const btn = e.target.closest('.js-toggle-open');
      if (!btn) return;

      const day = Number(btn.dataset.day);
      const action = btn.dataset.action;

      if (action === 'close') {
        const ok = window.confirm(
          `¿Seguro que quieres volver a CERRAR el regalo del Día ${day}? Ella podrá abrirlo de nuevo.`
        );
        if (!ok) return;
      }

      btn.disabled = true;
      try {
        const res = await fetch(toggleUrl, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-Token': csrfToken,
          },
          body: JSON.stringify({ day, action }),
        });

        const ct = res.headers.get('content-type') || '';
        if (!ct.includes('application/json')) {
          throw new Error('Recarga la página e intenta de nuevo.');
        }
        const json = await res.json();
        if (!json.ok) {
          throw new Error(json.error || 'No se pudo cambiar el estado.');
        }

        const isOpened = Boolean(json.data && json.data.opened);
        const card = btn.closest('.day-card');
        if (card) {
          card.classList.toggle('is-opened', isOpened);
          const stateTag = card.querySelector('.tag-state');
          if (stateTag) {
            stateTag.textContent = isOpened ? 'Abierto' : 'Cerrado';
            stateTag.classList.toggle('tag-opened', isOpened);
            stateTag.classList.toggle('tag-closed', !isOpened);
          }
        }
        btn.dataset.action = isOpened ? 'close' : 'open';
        btn.textContent = isOpened ? 'Cerrar regalo' : 'Abrir regalo';
        showToast(`Día ${day}: ${isOpened ? 'marcado como abierto' : 'cerrado de nuevo'}`);
      } catch (err) {
        showToast(err.message || 'Error al actualizar');
      } finally {
        btn.disabled = false;
      }
    });
  }
})();
