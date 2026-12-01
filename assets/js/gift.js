/**
 * Controla la animación de ruptura del envoltorio del regalo.
 * Contrato: Gift.playOpen(el) -> Promise, Gift.setClosed(el)
 */
window.Gift = (() => {
  // 8 polígonos que cubren el 100% del regalo y salen volando en distintas direcciones
  const SHARDS = [
    { clip: 'polygon(0 0, 52% 0, 48% 48%, 0 42%)',       tx: -58, ty: -62, rot: -38 },
    { clip: 'polygon(52% 0, 100% 0, 100% 44%, 48% 48%)', tx: 62,  ty: -58, rot: 36 },
    { clip: 'polygon(0 42%, 48% 48%, 40% 76%, 0 72%)',   tx: -74, ty: 8,   rot: -28 },
    { clip: 'polygon(48% 48%, 100% 44%, 100% 75%, 58% 72%)', tx: 72, ty: 10, rot: 29 },
    { clip: 'polygon(0 72%, 40% 76%, 32% 100%, 0 100%)', tx: -54, ty: 66,  rot: -42 },
    { clip: 'polygon(40% 76%, 58% 72%, 68% 100%, 32% 100%)', tx: 4, ty: 78, rot: 16 },
    { clip: 'polygon(58% 72%, 100% 75%, 100% 100%, 68% 100%)', tx: 58, ty: 68, rot: 44 },
    { clip: 'polygon(30% 28%, 70% 28%, 70% 68%, 30% 68%)', tx: 0, ty: -76, rot: 22 },
  ];

  const SPARKLE_COLORS = ['#f7d486', '#ffffff', '#e74c3c', '#58d68d'];

  function prefersReducedMotion() {
    return window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  }

  function cleanup(el) {
    const existing = el.querySelector('.gift-shards-layer');
    if (existing) existing.remove();
    el.classList.remove('is-unwrapping');
  }

  function setClosed(el) {
    if (!el) return;
    cleanup(el);
    el.classList.remove('is-opened');
  }

  function playOpen(el) {
    return new Promise((resolve) => {
      if (!el) {
        resolve();
        return;
      }

      cleanup(el);

      if (prefersReducedMotion()) {
        el.classList.add('is-opened');
        setTimeout(resolve, 280);
        return;
      }

      const layer = document.createElement('div');
      layer.className = 'gift-shards-layer';

      const glow = document.createElement('div');
      glow.className = 'gift-glow-burst';
      layer.appendChild(glow);

      const shardNodes = SHARDS.map((s) => {
        const node = document.createElement('div');
        node.className = 'gift-shard';
        node.style.clipPath = s.clip;
        layer.appendChild(node);
        return { node, spec: s };
      });

      const bowNode = document.createElement('div');
      bowNode.className = 'gift-shard-bow';
      layer.appendChild(bowNode);

      const sparkles = [];
      for (let i = 0; i < 12; i++) {
        const sp = document.createElement('span');
        sp.className = 'gift-sparkle';
        sp.style.background = SPARKLE_COLORS[i % SPARKLE_COLORS.length];
        const angle = (Math.PI * 2 * i) / 12 + (Math.random() * 0.3 - 0.15);
        const dist = 48 + Math.random() * 44;
        layer.appendChild(sp);
        sparkles.push({
          node: sp,
          dx: Math.cos(angle) * dist,
          dy: Math.sin(angle) * dist,
        });
      }

      el.appendChild(layer);
      el.classList.add('is-unwrapping');

      // Disparar transición en el siguiente frame
      requestAnimationFrame(() => {
        requestAnimationFrame(() => {
          shardNodes.forEach(({ node, spec }) => {
            node.style.transform = `translate(${spec.tx}%, ${spec.ty}%) rotate(${spec.rot}deg) scale(0.75)`;
            node.style.opacity = '0';
          });

          bowNode.style.transform = 'translate(-50%, -180%) scale(1.45) rotate(25deg)';
          bowNode.style.opacity = '0';

          sparkles.forEach(({ node, dx, dy }) => {
            node.style.transform = `translate(${dx}px, ${dy}px) scale(0.2)`;
            node.style.opacity = '0';
          });
        });
      });

      setTimeout(() => {
        el.classList.add('is-opened');
        cleanup(el);
        resolve();
      }, 1050);
    });
  }

  return { playOpen, setClosed };
})();
