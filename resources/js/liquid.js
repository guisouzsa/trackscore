/* Blue Liquid Interaction: um listener delegado por tipo de evento. Só grava --lx/--ly (px) no elemento
   e liga/desliga data-lq-on; todo o visual está em liquid.css. Sem bibliotecas, sem laços contínuos. */
const TARGETS = [
    { sel: '.btn-primary, .btn-soft, .btn-ghost, .btn-light', surface: (el) => el },
    { sel: '.card, .shelf-item', surface: (el) => el.querySelector('.cover'), host: true },
    { sel: '.list-card', surface: (el) => el.querySelector('.mosaic'), host: true },
    { sel: '.tile, .aside-card, [data-liquid]', surface: (el) => el },
];
const SEL = TARGETS.map((t) => t.sel).join(',');
const reduce = matchMedia('(prefers-reduced-motion: reduce)');
const finePointer = matchMedia('(hover: hover) and (pointer: fine)');
if ((navigator.deviceMemory && navigator.deviceMemory <= 2) || (navigator.hardwareConcurrency && navigator.hardwareConcurrency <= 2)) document.documentElement.classList.add('lq-low');

const find = (el) => { const host = el.closest?.(SEL); if (!host || host.matches('[disabled], [aria-disabled=true]')) return null; const t = TARGETS.find((x) => host.matches(x.sel)); const surface = t?.surface(host); return surface ? { host, surface } : null; };
const ensure = (surface) => { if (!surface.querySelector(':scope > .lq-glint')) { const g = document.createElement('i'); g.className = 'lq-glint'; g.setAttribute('aria-hidden', 'true'); surface.appendChild(g); } surface.dataset.lqSurface = ''; };
const place = (surface, e) => { const r = surface.getBoundingClientRect(); surface.style.setProperty('--lx', `${e.clientX - r.left}px`); surface.style.setProperty('--ly', `${e.clientY - r.top}px`); };

let current = null, raf = 0, last = null;
function leave() { if (current) { current.host.removeAttribute('data-lq-on'); current.surface.removeAttribute('data-lq-on'); current = null; } }

document.addEventListener('pointermove', (e) => {
    if (reduce.matches || !finePointer.matches || e.pointerType === 'touch') return;
    const hit = find(e.target);
    if (!hit) { leave(); return; }
    if (!current || current.host !== hit.host) { leave(); current = hit; ensure(hit.surface); hit.host.dataset.lqOn = ''; hit.surface.dataset.lqOn = ''; }
    last = e;
    if (!raf) raf = requestAnimationFrame(() => { raf = 0; if (current && last) place(current.surface, last); });
}, { passive: true });
document.addEventListener('pointerleave', leave, true);
document.addEventListener('scroll', () => { if (current) leave(); }, { passive: true, capture: true });

/* Onda curta no clique/toque (botões e capas). Remove-se sozinha; não bloqueia o clique. */
document.addEventListener('pointerdown', (e) => {
    if (reduce.matches) return;
    const hit = find(e.target); if (!hit || e.button > 0) return;
    const { surface } = hit; if (getComputedStyle(surface).overflow === 'visible') return;
    place(surface, e);
    const w = document.createElement('i'); w.className = 'lq-wave'; w.setAttribute('aria-hidden', 'true');
    w.style.setProperty('--lq-wave-size', Math.min(40, Math.max(10, Math.hypot(surface.offsetWidth, surface.offsetHeight) / 5)));
    surface.appendChild(w); w.addEventListener('animationend', () => w.remove(), { once: true });
}, { passive: true });

/* Favoritar: o coração pulsa uma vez; estrelas: reflexo varre a nota ao mudar. */
document.addEventListener('submit', (e) => { const f = e.target; if (f instanceof HTMLFormElement && /favorit/.test(f.action)) { const b = f.querySelector('button'); b?.classList.add('lq-pop'); setTimeout(() => b?.classList.remove('lq-pop'), 600); } }, true);
document.addEventListener('input', (e) => { const v = e.target.closest?.('.rating-input'); if (!v || reduce.matches) return; const vis = v.querySelector('.rt-visual'); if (!vis || vis.classList.contains('lq-spark')) return; vis.classList.add('lq-spark'); setTimeout(() => vis.classList.remove('lq-spark'), 750); });
