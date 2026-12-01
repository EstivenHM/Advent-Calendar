/**
 * Animación sutil de nieve en canvas.
 * Contrato: se autoinicia sobre #snow y expone Snow.toggle().
 */
window.Snow = (() => {
  const canvas = document.getElementById('snow');
  const toggleBtn = document.getElementById('snow-toggle');
  if (!canvas) return { toggle: () => {} };

  const ctx = canvas.getContext('2d');
  const STORAGE_KEY = 'advent_snow_enabled';
  const reducedMotion =
    window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  let enabled = true;
  try {
    const saved = localStorage.getItem(STORAGE_KEY);
    if (saved !== null) {
      enabled = saved === '1';
    } else if (reducedMotion) {
      enabled = false;
    }
  } catch {
    enabled = !reducedMotion;
  }

  let width = 0;
  let height = 0;
  let flakes = [];
  let rafId = null;
  let lastTime = 0;

  function flakeCount() {
    return window.innerWidth < 768 ? 42 : 76;
  }

  function createFlake(randomY = false) {
    return {
      x: Math.random() * width,
      y: randomY ? Math.random() * height : -10,
      r: 1.2 + Math.random() * 2.5,
      speedY: 18 + Math.random() * 30,
      swayAmp: 8 + Math.random() * 18,
      swaySpeed: 0.4 + Math.random() * 0.8,
      phase: Math.random() * Math.PI * 2,
      alpha: 0.35 + Math.random() * 0.5,
    };
  }

  function resize() {
    const dpr = Math.min(window.devicePixelRatio || 1, 2);
    width = window.innerWidth;
    height = window.innerHeight;
    canvas.width = Math.floor(width * dpr);
    canvas.height = Math.floor(height * dpr);
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);

    const target = flakeCount();
    while (flakes.length < target) flakes.push(createFlake(true));
    if (flakes.length > target) flakes.length = target;
  }

  function draw(ts) {
    if (!enabled || document.hidden) {
      rafId = null;
      return;
    }
    const dt = Math.min((ts - (lastTime || ts)) / 1000, 0.05);
    lastTime = ts;

    ctx.clearRect(0, 0, width, height);

    for (let i = 0; i < flakes.length; i++) {
      const f = flakes[i];
      f.y += f.speedY * dt;
      f.phase += f.swaySpeed * dt;
      const x = f.x + Math.sin(f.phase) * f.swayAmp;

      if (f.y > height + 8) {
        flakes[i] = createFlake(false);
        continue;
      }

      ctx.beginPath();
      ctx.arc(x, f.y, f.r, 0, Math.PI * 2);
      ctx.fillStyle = `rgba(255, 255, 255, ${f.alpha})`;
      ctx.fill();
    }

    rafId = requestAnimationFrame(draw);
  }

  function syncUI() {
    canvas.classList.toggle('is-off', !enabled);
    if (toggleBtn) {
      toggleBtn.classList.toggle('is-off', !enabled);
      toggleBtn.setAttribute('aria-pressed', enabled ? 'true' : 'false');
    }
    if (enabled && !document.hidden) {
      if (!rafId) {
        lastTime = 0;
        rafId = requestAnimationFrame(draw);
      }
    } else if (rafId) {
      cancelAnimationFrame(rafId);
      rafId = null;
      ctx.clearRect(0, 0, width, height);
    }
  }

  function toggle() {
    enabled = !enabled;
    try {
      localStorage.setItem(STORAGE_KEY, enabled ? '1' : '0');
    } catch {
      // Ignorar si localStorage no está disponible
    }
    syncUI();
  }

  window.addEventListener('resize', resize);
  document.addEventListener('visibilitychange', () => {
    if (document.hidden && rafId) {
      cancelAnimationFrame(rafId);
      rafId = null;
    } else if (!document.hidden && enabled && !rafId) {
      lastTime = 0;
      rafId = requestAnimationFrame(draw);
    }
  });

  if (toggleBtn) {
    toggleBtn.addEventListener('click', toggle);
  }

  resize();
  syncUI();

  return { toggle };
})();
