/**
 * Redimensiona y rota una imagen en el navegador a un máximo de 1600px y JPEG calidad 0.85
 * para evitar límites de subida en hosting compartido y corregir orientación.
 */
window.ImageResize = (() => {
  const MAX_DIM = 1600;
  const QUALITY = 0.85;

  function loadImage(file) {
    return new Promise((resolve, reject) => {
      const url = URL.createObjectURL(file);
      const img = new Image();
      img.onload = () => {
        URL.revokeObjectURL(url);
        resolve(img);
      };
      img.onerror = () => {
        URL.revokeObjectURL(url);
        reject(new Error('No se pudo leer la imagen seleccionada.'));
      };
      img.src = url;
    });
  }

  async function process(file, rotationDeg = 0) {
    if (!file) return null;
    const img = await loadImage(file);

    const deg = ((Number(rotationDeg) % 360) + 360) % 360;
    const swapDims = deg === 90 || deg === 270;

    let { width, height } = img;
    if (width > MAX_DIM || height > MAX_DIM) {
      if (width >= height) {
        height = Math.round((height * MAX_DIM) / width);
        width = MAX_DIM;
      } else {
        width = Math.round((width * MAX_DIM) / height);
        height = MAX_DIM;
      }
    }

    const canvas = document.createElement('canvas');
    canvas.width = swapDims ? height : width;
    canvas.height = swapDims ? width : height;

    const ctx = canvas.getContext('2d');
    ctx.fillStyle = '#ffffff';
    ctx.fillRect(0, 0, canvas.width, canvas.height);

    ctx.translate(canvas.width / 2, canvas.height / 2);
    if (deg !== 0) {
      ctx.rotate((deg * Math.PI) / 180);
    }
    ctx.drawImage(img, -width / 2, -height / 2, width, height);

    const blob = await new Promise((resolve) =>
      canvas.toBlob(resolve, 'image/jpeg', QUALITY)
    );
    if (!blob) return file;

    const baseName = (file.name || 'foto').replace(/\.[^.]+$/, '');
    return new File([blob], `${baseName}.jpg`, { type: 'image/jpeg' });
  }

  return { process };
})();
