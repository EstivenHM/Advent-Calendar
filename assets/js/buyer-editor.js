(() => {
  const saveUrl = document.body.dataset.saveUrl;
  const editToken = document.body.dataset.editToken || '';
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

  // --- Copiar enlace público ---
  const copyBtn = document.getElementById('copy-public-btn');
  const publicInput = document.getElementById('public-url-input');
  if (copyBtn && publicInput) {
    copyBtn.addEventListener('click', async () => {
      try {
        await navigator.clipboard.writeText(publicInput.value);
        copyBtn.textContent = '✅ ¡Enlace copiado!';
        showToast('Enlace para regalar copiado al portapapeles');
        setTimeout(() => {
          copyBtn.textContent = '📋 Copiar enlace para enviar';
        }, 2200);
      } catch (_) {
        publicInput.select();
        document.execCommand('copy');
        showToast('Enlace copiado');
      }
    });
  }

  // --- Publicar / Pasar a borrador ---
  const togglePubBtn = document.getElementById('toggle-publish-btn');
  const shareBox = document.getElementById('share-box');
  const pubPill = document.getElementById('publish-pill');
  const pubDesc = document.getElementById('publish-desc');
  if (togglePubBtn) {
    togglePubBtn.addEventListener('click', async () => {
      const isCurrentlyPub = togglePubBtn.dataset.published === '1';
      const action = isCurrentlyPub ? 'unpublish' : 'publish';
      togglePubBtn.disabled = true;

      try {
        const fd = new FormData();
        fd.append('token', editToken);
        fd.append('action', action);

        const res = await fetch(saveUrl, {
          method: 'POST',
          headers: { 'X-CSRF-Token': csrfToken },
          body: fd,
        });
        const json = await res.json();
        if (!json.ok) throw new Error(json.error || 'No se pudo cambiar el estado.');

        const nowPub = Boolean(json.data && json.data.is_published);
        togglePubBtn.dataset.published = nowPub ? '1' : '0';
        togglePubBtn.className = `btn ${nowPub ? 'btn-ghost' : 'btn-gold'} btn-sm`;
        togglePubBtn.textContent = nowPub
          ? 'Pasar a borrador (ocultar temporalmente)'
          : '🚀 Publicar y activar enlace';

        if (shareBox) shareBox.classList.toggle('is-draft', !nowPub);
        if (pubPill) {
          pubPill.className = `share-status-pill ${nowPub ? 'is-published' : 'is-draft'}`;
          pubPill.textContent = nowPub
            ? '🟢 Publicado · Visible para tu pareja'
            : '🟡 Borrador · Enlace bloqueado hasta publicar';
        }
        if (pubDesc) {
          pubDesc.textContent = nowPub
            ? 'Tu calendario ya está activo. Copia este enlace seguro (solo lectura) o envíalo directo por WhatsApp.'
            : 'Mientras esté en borrador, nadie puede verlo. Cuando termines de editar, presiona "Publicar y activar enlace".';
        }
        showToast(nowPub ? '🎉 ¡Calendario publicado! Ya puedes enviar el enlace.' : 'Calendario pasado a borrador.');
      } catch (err) {
        showToast(err.message || 'Error al actualizar');
      } finally {
        togglePubBtn.disabled = false;
      }
    });
  }

  // --- Tabs (24 días / Datos generales) ---
  document.querySelectorAll('.store-tab-btn').forEach((btn) => {
    btn.addEventListener('click', () => {
      const target = btn.dataset.tab;
      document.querySelectorAll('.store-tab-btn').forEach((b) => b.classList.toggle('is-active', b === btn));
      const pDays = document.getElementById('panel-days');
      const pSettings = document.getElementById('panel-settings');
      if (pDays) pDays.hidden = target !== 'days';
      if (pSettings) pSettings.hidden = target !== 'settings';
    });
  });

  // --- Guardar datos generales ---
  const settingsForm = document.getElementById('buyer-settings-form');
  if (settingsForm) {
    const saveSettingsBtn = document.getElementById('save-settings-btn');
    const settingsStatus = document.getElementById('settings-status');

    settingsForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      saveSettingsBtn.disabled = true;
      if (settingsStatus) settingsStatus.textContent = 'Guardando...';
      try {
        const fd = new FormData(settingsForm);
        fd.append('token', editToken);
        fd.append('action', 'save_settings');
        const catchUp = settingsForm.querySelector('[name="allow_catch_up"]');
        fd.set('allow_catch_up', catchUp && catchUp.checked ? '1' : '0');

        const res = await fetch(saveUrl, {
          method: 'POST',
          headers: { 'X-CSRF-Token': csrfToken },
          body: fd,
        });
        const json = await res.json();
        if (!json.ok) throw new Error(json.error || 'No se pudo guardar.');

        if (settingsStatus) settingsStatus.textContent = '✅ Datos guardados.';
        showToast('Configuración guardada');
      } catch (err) {
        if (settingsStatus) settingsStatus.textContent = '❌ ' + (err.message || 'Error');
        showToast(err.message || 'Error al guardar');
      } finally {
        saveSettingsBtn.disabled = false;
      }
    });
  }

  // --- Editor de día individual ---
  const dayForm = document.getElementById('buyer-day-form');
  if (dayForm) {
    const typeSelector = document.getElementById('type-selector');
    const typeHint = document.getElementById('type-hint');
    const labelTitle = document.getElementById('label-title');
    const titleInput = document.getElementById('title');
    const labelDesc = document.getElementById('label-description');
    const descInput = document.getElementById('description');
    const imageSection = document.getElementById('image-section');
    const labelImage = document.getElementById('label-image');

    const fileInput = document.getElementById('image');
    const previewImg = document.getElementById('image-preview');
    const noImgText = document.getElementById('no-image-text');
    const removeCheck = document.getElementById('remove_image');
    const rotateControls = document.getElementById('rotate-controls');
    const rotateLeftBtn = document.getElementById('rotate-left-btn');
    const rotateRightBtn = document.getElementById('rotate-right-btn');
    const rotateLabel = document.getElementById('rotate-label');

    const videoInput = document.getElementById('video');
    const videoPreview = document.getElementById('video-preview');
    const noVideoText = document.getElementById('no-video-text');
    const removeVideoCheck = document.getElementById('remove_video');
    const videoDurationNote = document.getElementById('video-duration-note');

    const saveBtn = document.getElementById('save-btn');
    const statusEl = document.getElementById('form-status');

    const TYPE_UI = {
      photo: { hint: 'Una foto especial acompañada de un mensaje bonito.', titleLabel: 'Título del día', descLabel: 'Descripción / mensaje', descRows: 5, showImage: true, imageLabel: 'Foto (JPG, PNG o WebP)' },
      voucher: { hint: 'Un cupón/ticket canjeable (cena, masaje, peli, etc.).', titleLabel: '¿Por qué es el vale?', descLabel: 'Detalles del vale', descRows: 4, showImage: true, imageLabel: 'Foto opcional para el ticket' },
      song: { hint: 'Dedica una canción con botón directo para abrir el link.', titleLabel: 'Nombre de la canción', descLabel: 'Dedicatoria', descRows: 4, showImage: true, imageLabel: 'Foto / portada opcional' },
      five_things: { hint: 'Lista especial de 5 razones por las que te enamora.', titleLabel: 'Título de la lista', descLabel: 'Nota adicional (opcional)', descRows: 3, showImage: false },
      riddle: { hint: 'Una adivinanza con 1 respuesta correcta y 2 falsas.', titleLabel: 'Título de la adivinanza', descLabel: 'Pregunta / Adivinanza', descRows: 4, showImage: false },
      surprise: { hint: 'Un vale misterioso para reclamar una sorpresa especial.', titleLabel: 'Título de la sorpresa', descLabel: 'Mensaje del vale', descRows: 4, showImage: false },
      video: { hint: 'Un minivideo (máx. ~30 seg) con un texto debajo.', titleLabel: 'Título del minivideo', descLabel: 'Texto debajo del video', descRows: 4, showImage: false },
      letter: { hint: 'Una carta emotiva con saludo, cuerpo largo y firma.', titleLabel: 'Título de la carta', descLabel: 'Cuerpo de la carta', descRows: 10, showImage: false },
    };

    let rotationDeg = 0;

    function getSelectedType() {
      const checked = dayForm.querySelector('input[name="content_type"]:checked');
      return checked ? checked.value : 'photo';
    }

    function syncTypeUI() {
      const type = getSelectedType();
      const cfg = TYPE_UI[type] || TYPE_UI.photo;
      dayForm.querySelectorAll('.type-option').forEach((opt) => {
        const input = opt.querySelector('input[name="content_type"]');
        opt.classList.toggle('is-selected', Boolean(input && input.checked));
      });
      dayForm.querySelectorAll('.type-fields').forEach((block) => {
        block.hidden = block.dataset.for !== type;
      });
      if (typeHint) typeHint.textContent = cfg.hint;
      if (labelTitle) labelTitle.textContent = cfg.titleLabel;
      if (labelDesc) labelDesc.textContent = cfg.descLabel;
      if (descInput) descInput.rows = cfg.descRows;
      if (imageSection) imageSection.hidden = !cfg.showImage;
      if (labelImage && cfg.imageLabel) labelImage.textContent = cfg.imageLabel;
    }

    if (typeSelector) typeSelector.addEventListener('change', syncTypeUI);
    syncTypeUI();

    function updateRotationUI() {
      if (previewImg) previewImg.style.transform = rotationDeg ? `rotate(${rotationDeg}deg)` : '';
      if (rotateLabel) rotateLabel.textContent = `${rotationDeg}°`;
    }
    if (rotateLeftBtn) rotateLeftBtn.addEventListener('click', () => { rotationDeg = (rotationDeg + 270) % 360; updateRotationUI(); });
    if (rotateRightBtn) rotateRightBtn.addEventListener('click', () => { rotationDeg = (rotationDeg + 90) % 360; updateRotationUI(); });

    if (fileInput && previewImg) {
      fileInput.addEventListener('change', () => {
        const file = fileInput.files && fileInput.files[0];
        if (!file) return;
        rotationDeg = 0;
        updateRotationUI();
        previewImg.src = URL.createObjectURL(file);
        previewImg.hidden = false;
        if (noImgText) noImgText.hidden = true;
        if (rotateControls) rotateControls.hidden = false;
        if (removeCheck) removeCheck.checked = false;
      });
    }

    if (videoInput && videoPreview) {
      videoInput.addEventListener('change', () => {
        const file = videoInput.files && videoInput.files[0];
        if (!file) return;
        videoPreview.src = URL.createObjectURL(file);
        videoPreview.hidden = false;
        if (noVideoText) noVideoText.hidden = true;
        if (removeVideoCheck) removeVideoCheck.checked = false;
        videoPreview.onloadedmetadata = () => {
          const secs = Math.round(videoPreview.duration || 0);
          if (videoDurationNote && secs > 0) {
            videoDurationNote.textContent = secs > 35
              ? `⚠️ Duración: ${secs}s (se recomienda máximo ~30s).`
              : `✅ Duración detectada: ${secs}s.`;
            videoDurationNote.classList.toggle('is-warn', secs > 35);
          }
        };
      });
    }

    dayForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      saveBtn.disabled = true;
      if (statusEl) statusEl.textContent = 'Guardando cambios...';

      try {
        const type = getSelectedType();
        const fd = new FormData();
        fd.append('token', editToken);
        fd.append('action', 'save_day');
        fd.append('day', dayForm.querySelector('[name="day"]').value);
        fd.append('content_type', type);
        fd.append('title', titleInput ? titleInput.value : '');
        fd.append('description', descInput ? descInput.value : '');

        dayForm.querySelectorAll(`.type-fields[data-for="${type}"] input:not([type="file"]):not([type="checkbox"]), .type-fields[data-for="${type}"] textarea`).forEach((field) => {
          if (field.name) fd.append(field.name, field.value);
        });

        if (removeCheck && removeCheck.checked) fd.append('remove_image', '1');
        if (removeVideoCheck && removeVideoCheck.checked) fd.append('remove_video', '1');

        const rawFile = fileInput && fileInput.files && fileInput.files[0];
        if (rawFile) {
          const resized = window.ImageResize ? await window.ImageResize.process(rawFile, rotationDeg) : rawFile;
          fd.append('image', resized, resized.name || 'foto.jpg');
          fd.append('rotation', '0');
        } else if (rotationDeg !== 0 && !(removeCheck && removeCheck.checked)) {
          fd.append('rotation', String(rotationDeg));
        }

        const rawVideo = videoInput && videoInput.files && videoInput.files[0];
        if (rawVideo) {
          if (rawVideo.size > 35 * 1024 * 1024) throw new Error('El video supera los 35 MB.');
          fd.append('video', rawVideo, rawVideo.name || 'video.mp4');
        }

        const res = await fetch(saveUrl, {
          method: 'POST',
          headers: { 'X-CSRF-Token': csrfToken },
          body: fd,
        });
        const json = await res.json();
        if (!json.ok) throw new Error(json.error || 'No se pudo guardar.');

        rotationDeg = 0;
        updateRotationUI();
        if (fileInput) fileInput.value = '';
        if (videoInput) videoInput.value = '';
        if (statusEl) statusEl.textContent = '✅ Día guardado correctamente.';
        showToast('Día guardado');
      } catch (err) {
        if (statusEl) statusEl.textContent = '❌ ' + (err.message || 'Error');
        showToast(err.message || 'Error al guardar');
      } finally {
        saveBtn.disabled = false;
      }
    });
  }
})();
