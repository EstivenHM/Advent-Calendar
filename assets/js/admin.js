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
      photo: {
        hint: 'Una foto especial acompañada de un mensaje bonito.',
        titleLabel: 'Título del día',
        titlePh: 'Ej. Nuestra primera foto juntos ❤️',
        descLabel: 'Descripción / mensaje',
        descPh: 'Escribe algo bonito para este día...',
        descRows: 5,
        showImage: true,
        imageLabel: 'Foto (JPG, PNG o WebP · se optimiza automáticamente)',
      },
      voucher: {
        hint: 'Un cupón/ticket canjeable (cena, masaje, peli, escapada, etc.).',
        titleLabel: '¿Por qué es el vale?',
        titlePh: 'Ej. Vale por una cena romántica 🍝',
        descLabel: 'Detalles del vale',
        descPh: 'Ej. Tú eliges el restaurante, la hora y el postre...',
        descRows: 4,
        showImage: true,
        imageLabel: 'Foto opcional para acompañar el ticket',
      },
      song: {
        hint: 'Dedica una canción con botón directo para abrir el link.',
        titleLabel: 'Nombre de la canción',
        titlePh: 'Ej. Perfect',
        descLabel: 'Dedicatoria',
        descPh: 'Por qué esta canción me recuerda a ti...',
        descRows: 4,
        showImage: true,
        imageLabel: 'Foto / portada opcional',
      },
      five_things: {
        hint: 'Lista especial de 5 razones por las que te enamora.',
        titleLabel: 'Título de la lista',
        titlePh: '5 cosas que me enamoran de ti ❤️',
        descLabel: 'Nota adicional (opcional)',
        descPh: 'Un mensajito corto al inicio o final de la lista...',
        descRows: 3,
        showImage: false,
      },
      riddle: {
        hint: 'Una adivinanza con 1 respuesta correcta y 2 falsas (se mezclan automáticamente).',
        titleLabel: 'Título de la adivinanza',
        titlePh: 'Ej. ¿Cuánto me conoces? 🧩',
        descLabel: 'Pregunta / Adivinanza',
        descPh: 'Escribe aquí la adivinanza o pregunta...',
        descRows: 4,
        showImage: false,
      },
      surprise: {
        hint: 'Un vale misterioso para reclamar una sorpresa especial.',
        titleLabel: 'Título de la sorpresa',
        titlePh: 'Ej. ¡Vale por una sorpresa secreta! 🎁',
        descLabel: 'Mensaje del vale',
        descPh: 'Ej. Guárdalo bien, hoy te espera algo muy especial...',
        descRows: 4,
        showImage: false,
      },
      video: {
        hint: 'Un minivideo (recomendado ~30 segundos) con un texto bonito debajo.',
        titleLabel: 'Título del minivideo',
        titlePh: 'Ej. Un mensajito especial para ti 🎬',
        descLabel: 'Texto debajo del video',
        descPh: 'Escribe el mensaje que aparecerá debajo del video...',
        descRows: 4,
        showImage: false,
      },
      letter: {
        hint: 'Una carta emotiva con saludo, cuerpo largo y firma (ideal para el Día 24).',
        titleLabel: 'Título de la carta',
        titlePh: 'Ej. Para el amor de mi vida 💌',
        descLabel: 'Cuerpo de la carta',
        descPh: 'Escribe todo lo que sientes...',
        descRows: 10,
        showImage: false,
      },
    };

    let rotationDeg = 0;

    function getSelectedType() {
      const checked = editForm.querySelector('input[name="content_type"]:checked');
      return checked ? checked.value : 'photo';
    }

    function syncTypeUI() {
      const type = getSelectedType();
      const cfg = TYPE_UI[type] || TYPE_UI.photo;

      editForm.querySelectorAll('.type-option').forEach((opt) => {
        const input = opt.querySelector('input[name="content_type"]');
        opt.classList.toggle('is-selected', Boolean(input && input.checked));
      });

      editForm.querySelectorAll('.type-fields').forEach((block) => {
        block.hidden = block.dataset.for !== type;
      });

      if (typeHint) typeHint.textContent = cfg.hint;
      if (labelTitle) labelTitle.textContent = cfg.titleLabel;
      if (titleInput) titleInput.placeholder = cfg.titlePh;
      if (labelDesc) labelDesc.textContent = cfg.descLabel;
      if (descInput) {
        descInput.placeholder = cfg.descPh;
        descInput.rows = cfg.descRows;
      }
      if (imageSection) {
        imageSection.hidden = !cfg.showImage;
      }
      if (labelImage && cfg.imageLabel) {
        labelImage.textContent = cfg.imageLabel;
      }
    }

    if (typeSelector) {
      typeSelector.addEventListener('change', syncTypeUI);
    }
    syncTypeUI();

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

    if (videoInput && videoPreview) {
      videoInput.addEventListener('change', () => {
        const file = videoInput.files && videoInput.files[0];
        if (!file) return;
        const url = URL.createObjectURL(file);
        videoPreview.src = url;
        videoPreview.hidden = false;
        if (noVideoText) noVideoText.hidden = true;
        if (removeVideoCheck) removeVideoCheck.checked = false;
        if (videoDurationNote) {
          videoDurationNote.textContent = 'Analizando duración del video...';
          videoDurationNote.classList.remove('is-warn');
        }
        videoPreview.onloadedmetadata = () => {
          const secs = Math.round(videoPreview.duration || 0);
          if (videoDurationNote && secs > 0) {
            if (secs > 35) {
              videoDurationNote.textContent = `⚠️ Duración: ${secs}s (se recomienda máximo ~30 segundos para que cargue rápido).`;
              videoDurationNote.classList.add('is-warn');
            } else {
              videoDurationNote.textContent = `✅ Duración detectada: ${secs}s.`;
              videoDurationNote.classList.remove('is-warn');
            }
          }
        };
      });
    }

    editForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      saveBtn.disabled = true;
      statusEl.textContent = 'Guardando cambios...';

      try {
        const type = getSelectedType();
        const fd = new FormData();
        fd.append('day', editForm.querySelector('[name="day"]').value);
        fd.append('content_type', type);
        fd.append('title', titleInput ? titleInput.value : '');
        fd.append('description', descInput ? descInput.value : '');

        // Campos específicos del tipo seleccionado
        const activeFields = editForm.querySelectorAll(`.type-fields[data-for="${type}"] input:not([type="file"]):not([type="checkbox"]), .type-fields[data-for="${type}"] textarea`);
        activeFields.forEach((field) => {
          if (field.name) {
            fd.append(field.name, field.value);
          }
        });

        if (removeCheck && removeCheck.checked) {
          fd.append('remove_image', '1');
        }
        if (removeVideoCheck && removeVideoCheck.checked) {
          fd.append('remove_video', '1');
        }

        const rawFile = fileInput && fileInput.files && fileInput.files[0];
        if (rawFile) {
          statusEl.textContent = 'Optimizando foto y guardando...';
          const resized = window.ImageResize
            ? await window.ImageResize.process(rawFile, rotationDeg)
            : rawFile;
          fd.append('image', resized, resized.name || 'foto.jpg');
          fd.append('rotation', '0');
        } else if (rotationDeg !== 0 && !(removeCheck && removeCheck.checked)) {
          fd.append('rotation', String(rotationDeg));
        }

        const rawVideo = videoInput && videoInput.files && videoInput.files[0];
        if (rawVideo) {
          if (rawVideo.size > 35 * 1024 * 1024) {
            throw new Error('El video supera los 35 MB. Comprímelo o recórtalo un poco.');
          }
          statusEl.textContent = 'Subiendo video... esto puede tardar unos segundos.';
          fd.append('video', rawVideo, rawVideo.name || 'video.mp4');
        }

        const res = await fetch(saveUrl, {
          method: 'POST',
          headers: { 'X-CSRF-Token': csrfToken },
          body: fd,
        });

        const ct = res.headers.get('content-type') || '';
        if (!ct.includes('application/json')) {
          throw new Error('Respuesta inesperada del servidor. Si subiste un video grande, revisa el límite de subida de PHP.');
        }

        const json = await res.json();
        if (!json.ok) {
          throw new Error(json.error || 'No se pudo guardar.');
        }

        rotationDeg = 0;
        updateRotationUI();

        if (json.data && json.data.image_url && previewImg) {
          previewImg.src = json.data.image_url + '?t=' + Date.now();
          previewImg.hidden = false;
          if (noImgText) noImgText.hidden = true;
          if (rotateControls) rotateControls.hidden = false;
        } else if (removeCheck && removeCheck.checked && previewImg) {
          previewImg.hidden = true;
          previewImg.src = '';
          if (noImgText) noImgText.hidden = false;
          if (rotateControls) rotateControls.hidden = true;
          removeCheck.checked = false;
        }

        if (json.data && json.data.video_url && videoPreview) {
          videoPreview.src = json.data.video_url + '?t=' + Date.now();
          videoPreview.hidden = false;
          if (noVideoText) noVideoText.hidden = true;
        } else if (removeVideoCheck && removeVideoCheck.checked && videoPreview) {
          videoPreview.hidden = true;
          videoPreview.src = '';
          if (noVideoText) noVideoText.hidden = false;
          removeVideoCheck.checked = false;
        }

        if (fileInput) fileInput.value = '';
        if (videoInput) videoInput.value = '';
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
