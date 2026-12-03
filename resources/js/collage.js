/* Colagens: motor de canvas + editor em etapas. O servidor guarda só referências (Track Score) ou nome+imagem (Spotify) e configurações;
   a imagem é montada e exportada aqui, no navegador. Formato principal: Stories 1080×1920. */
import '../css/collage.css';
import { register, touch } from './guard.js';

const P = window.__collage;
const $ = (s, r = document) => r.querySelector(s);
const $$ = (s, r = document) => [...r.querySelectorAll(s)];
const toast = (t, m, o) => window.TrackScore?.toast?.[t]?.(m, o);
const VIEW = !!P.view;

const SIZES = { story: [1080, 1920], portrait: [1080, 1350], square: [1080, 1080], vertical: [1080, 1920], horizontal: [1920, 1080] };
const FONT = '"Plus Jakarta Sans Variable", "Inter Variable", system-ui, sans-serif';
const LOGO = ['M32,32L24.59,21.81L32,3Z', 'M32,32L32,3L39.41,21.81Z', 'M32,32L39.41,21.81L59.58,23.04Z', 'M32,32L59.58,23.04L43.98,35.89Z', 'M32,32L43.98,35.89L49.05,55.46Z', 'M32,32L49.05,55.46L32,44.6Z', 'M32,32L32,44.6L14.95,55.46Z', 'M32,32L14.95,55.46L20.02,35.89Z', 'M32,32L20.02,35.89L4.42,23.04Z', 'M32,32L4.42,23.04L24.59,21.81Z'].map((d) => new Path2D(d));
const GROUP_LABEL = { ts: 'Track Score', sp: 'Spotify', artist: 'Artistas', track: 'Músicas', album: 'Álbuns' };

/* ================================================================ fundos
   Cada fundo é pintado uma vez numa tela auxiliar (cache) — nada é recalculado ao arrastar capas. */
const rng = (seed) => { let t = (seed * 2654435761) >>> 0; return () => { t = (t + 0x6d2b79f5) >>> 0; let r = Math.imul(t ^ (t >>> 15), 1 | t); r = (r + Math.imul(r ^ (r >>> 7), 61 | r)) ^ r; return ((r ^ (r >>> 14)) >>> 0) / 4294967296; }; };
const lum = (hex) => { const n = parseInt(hex.slice(1), 16); return (0.299 * (n >> 16) + 0.587 * ((n >> 8) & 255) + 0.114 * (n & 255)) / 255; };
const mix = (a, b, t) => { const p = (h) => [parseInt(h.slice(1, 3), 16), parseInt(h.slice(3, 5), 16), parseInt(h.slice(5, 7), 16)]; const x = p(a), y = p(b); return `rgb(${x.map((v, i) => Math.round(v + (y[i] - v) * t)).join(' ')})`; };
const solid = (c, dark) => ({ dark, paint: (g, W, H) => { g.fillStyle = c; g.fillRect(0, 0, W, H); } });
const vgrad = (stops, dark) => ({ dark, paint: (g, W, H) => { const l = g.createLinearGradient(0, 0, W * 0.25, H); stops.forEach(([o, c]) => l.addColorStop(o, c)); g.fillStyle = l; g.fillRect(0, 0, W, H); } });
function starField(g, W, H, count, seed, big = 0.0025) {
    const r = rng(seed), u = Math.min(W, H) / 1080;
    for (let i = 0; i < count; i++) {
        const x = r() * W, y = r() * H, a = 0.25 + r() * 0.75, s = (r() < 0.06 ? 2.4 : r() < 0.3 ? 1.5 : 0.9) * u * (1 + r() * 0.5);
        g.fillStyle = `rgb(255 255 255 / ${a})`; g.beginPath(); g.arc(x, y, s, 0, 7); g.fill();
        if (r() < big * 12) { const gl = g.createRadialGradient(x, y, 0, x, y, s * 7); gl.addColorStop(0, 'rgb(190 215 255 / .45)'); gl.addColorStop(1, 'rgb(190 215 255 / 0)'); g.fillStyle = gl; g.fillRect(x - s * 7, y - s * 7, s * 14, s * 14); }
    }
}
const night = (g, W, H, a = '#050a18', b = '#12244a') => { const l = g.createLinearGradient(0, 0, 0, H); l.addColorStop(0, a); l.addColorStop(1, b); g.fillStyle = l; g.fillRect(0, 0, W, H); };
function noise(g, W, H, amount, seed, tint = 0) {
    const d = g.getImageData(0, 0, W, H), r = rng(seed);
    for (let i = 0; i < d.data.length; i += 4) { const n = (r() - 0.5) * amount + tint; d.data[i] += n; d.data[i + 1] += n; d.data[i + 2] += n; }
    g.putImageData(d, 0, 0);
}
const blob = (g, x, y, rad, c0, c1 = 'rgb(255 255 255 / 0)') => { const gr = g.createRadialGradient(x, y, 0, x, y, rad); gr.addColorStop(0, c0); gr.addColorStop(1, c1); g.fillStyle = gr; g.fillRect(x - rad, y - rad, rad * 2, rad * 2); };

const BG = {
    /* minimalistas */
    black: { label: 'Preto', group: 'min', ...solid('#000000', true) },
    graphite: { label: 'Cinza escuro', group: 'min', ...solid('#1c2229', true) },
    navy: { label: 'Azul-marinho', group: 'min', ...solid('#16253b', true) },
    white: { label: 'Branco', group: 'min', ...solid('#ffffff', false) },
    paleblue: { label: 'Azul muito claro', group: 'min', ...solid('#eaf2f9', false) },
    sand: { label: 'Neutro', group: 'min', ...solid('#ece7de', false) },
    mist: { label: 'Névoa', group: 'min', ...solid('#dceaf5', false), legacy: true },
    dark: { label: 'Escuro', group: 'min', ...solid('#0f1722', true), legacy: true },
    ink: { label: 'Azul', group: 'min', ...solid('#344c65', true), legacy: true },
    /* estrelas e céu */
    stars: { label: 'Céu estrelado', group: 'sky', dark: true, paint: (g, W, H) => { night(g, W, H); starField(g, W, H, Math.round(W * H / 2600), 7); } },
    'stars-sparse': { label: 'Poucas estrelas', group: 'sky', dark: true, paint: (g, W, H) => { night(g, W, H, '#070d1c', '#0e1b38'); starField(g, W, H, Math.round(W * H / 26000), 11); } },
    constellation: { label: 'Constelações', group: 'sky', dark: true, paint: (g, W, H) => {
        night(g, W, H, '#060b19', '#101f3f'); starField(g, W, H, Math.round(W * H / 20000), 5);
        const r = rng(21), u = Math.min(W, H) / 1080;
        for (let k = 0; k < 5; k++) { let x = r() * W * 0.8 + W * 0.1, y = r() * H * 0.8 + H * 0.1; const pts = [[x, y]]; for (let i = 0; i < 5; i++) { x += (r() - 0.35) * 150 * u; y += (r() - 0.5) * 130 * u; pts.push([x, y]); }
            g.strokeStyle = 'rgb(180 205 245 / .28)'; g.lineWidth = 1.4 * u; g.beginPath(); pts.forEach(([a, b], i) => (i ? g.lineTo(a, b) : g.moveTo(a, b))); g.stroke();
            pts.forEach(([a, b]) => { g.fillStyle = 'rgb(235 243 255 / .95)'; g.beginPath(); g.arc(a, b, 3.4 * u, 0, 7); g.fill(); blob(g, a, b, 20 * u, 'rgb(190 215 255 / .35)'); }); }
    } },
    moon: { label: 'Lua e estrelas', group: 'sky', dark: true, paint: (g, W, H) => {
        night(g, W, H, '#050a17', '#14274f'); starField(g, W, H, Math.round(W * H / 6500), 3);
        const u = Math.min(W, H) / 1080, cx = W * 0.78, cy = H * 0.14, R = 92 * u;
        blob(g, cx, cy, R * 4, 'rgb(190 215 255 / .28)');
        g.save(); g.beginPath(); g.arc(cx, cy, R, 0, 7); g.clip(); g.fillStyle = '#f2f6ff'; g.fillRect(cx - R, cy - R, R * 2, R * 2); g.fillStyle = '#12244a'; g.beginPath(); g.arc(cx + R * 0.42, cy - R * 0.1, R * 0.92, 0, 7); g.fill(); g.restore();
    } },
    nightglow: { label: 'Noite com brilho', group: 'sky', dark: true, paint: (g, W, H) => { night(g, W, H, '#070d1d', '#0c1a36'); blob(g, W * 0.5, H * 1.02, Math.max(W, H) * 0.7, 'rgb(90 140 210 / .5)'); blob(g, W * 0.1, H * 0.1, W * 0.5, 'rgb(70 110 190 / .22)'); starField(g, W, H, Math.round(W * H / 9000), 13); } },
    /* gradientes */
    'g-blue-white': { label: 'Azul e branco', group: 'grad', ...vgrad([[0, '#ffffff'], [0.55, '#e4eef7'], [1, '#b9d1e6']], false) },
    'g-navy': { label: 'Azul-marinho', group: 'grad', ...vgrad([[0, '#344c65'], [1, '#0d1624']], true) },
    'g-gray-blue': { label: 'Cinza e azul', group: 'grad', ...vgrad([[0, '#e1e5ea'], [1, '#9fb4c8']], false) },
    'g-cover': { label: 'Cores das capas', group: 'grad', dark: true, dynamic: 'cover', paint: (g, W, H, ctx) => { const c = ctx.coverColor || [52, 76, 101]; const d = (k) => `rgb(${c.map((v) => Math.round(v * k)).join(' ')})`; const l = g.createLinearGradient(0, 0, 0, H); l.addColorStop(0, d(0.62)); l.addColorStop(1, d(0.16)); g.fillStyle = l; g.fillRect(0, 0, W, H); } },
    /* texturas */
    paper: { label: 'Papel', group: 'tex', dark: false, paint: (g, W, H) => { g.fillStyle = '#f5f0e4'; g.fillRect(0, 0, W, H); noise(g, W, H, 14, 2); const r = rng(9); g.strokeStyle = 'rgb(120 100 70 / .05)'; for (let i = 0; i < W * H / 12000; i++) { const x = r() * W, y = r() * H; g.beginPath(); g.moveTo(x, y); g.lineTo(x + (r() - 0.5) * 40, y + (r() - 0.5) * 10); g.stroke(); } } },
    grain: { label: 'Granulado', group: 'tex', dark: false, paint: (g, W, H) => { g.fillStyle = '#eef1f5'; g.fillRect(0, 0, W, H); noise(g, W, H, 26, 4); } },
    editorial: { label: 'Editorial', group: 'tex', dark: false, paint: (g, W, H) => { const u = Math.min(W, H) / 1080; g.fillStyle = '#f3efe6'; g.fillRect(0, 0, W, H); noise(g, W, H, 8, 6); g.strokeStyle = 'rgb(38 55 71 / .22)'; g.lineWidth = 2 * u; g.strokeRect(30 * u, 30 * u, W - 60 * u, H - 60 * u); g.lineWidth = 1 * u; g.strokeRect(40 * u, 40 * u, W - 80 * u, H - 80 * u); } },
    matte: { label: 'Superfície fosca', group: 'tex', dark: true, paint: (g, W, H) => { g.fillStyle = '#242a31'; g.fillRect(0, 0, W, H); blob(g, W / 2, H / 2, Math.max(W, H) * 0.75, 'rgb(255 255 255 / .06)', 'rgb(0 0 0 / .32)'); noise(g, W, H, 10, 8); } },
    print: { label: 'Impressão', group: 'tex', dark: false, paint: (g, W, H) => { const u = Math.min(W, H) / 1080; g.fillStyle = '#f4efe5'; g.fillRect(0, 0, W, H); g.fillStyle = 'rgb(52 76 101 / .12)'; const step = 18 * u; for (let y = 0, row = 0; y < H + step; y += step, row++) for (let x = (row % 2) * step / 2; x < W + step; x += step) { const d = 0.5 + 2.4 * u * (y / H); g.beginPath(); g.arc(x, y, d, 0, 7); g.fill(); } } },
    /* liquid glass */
    'lq-glass': { label: 'Vidro azul', group: 'lq', dark: false, paint: (g, W, H) => { const u = Math.max(W, H) / 1920; g.fillStyle = '#f4f8fc'; g.fillRect(0, 0, W, H); blob(g, W * 0.2, H * 0.18, 520 * u, 'rgb(150 190 225 / .55)'); blob(g, W * 0.85, H * 0.55, 620 * u, 'rgb(120 165 210 / .4)'); blob(g, W * 0.3, H * 0.92, 560 * u, 'rgb(175 205 232 / .55)'); const l = g.createLinearGradient(0, 0, W, H * 0.5); l.addColorStop(0.35, 'rgb(255 255 255 / 0)'); l.addColorStop(0.5, 'rgb(255 255 255 / .55)'); l.addColorStop(0.65, 'rgb(255 255 255 / 0)'); g.fillStyle = l; g.fillRect(0, 0, W, H); } },
    'lq-reflect': { label: 'Reflexos azulados', group: 'lq', dark: false, paint: (g, W, H) => { g.fillStyle = '#e7f0f8'; g.fillRect(0, 0, W, H); const u = Math.min(W, H) / 1080; for (let i = 0; i < 6; i++) { const x = W * (0.1 + i * 0.17); const l = g.createLinearGradient(x, 0, x + 260 * u, H); l.addColorStop(0, 'rgb(255 255 255 / 0)'); l.addColorStop(0.5, `rgb(255 255 255 / ${i % 2 ? 0.5 : 0.3})`); l.addColorStop(1, 'rgb(150 190 225 / 0)'); g.fillStyle = l; g.beginPath(); g.moveTo(x, 0); g.lineTo(x + 160 * u, 0); g.lineTo(x + 520 * u, H); g.lineTo(x + 360 * u, H); g.closePath(); g.fill(); } } },
    'lq-liquid': { label: 'Superfície líquida', group: 'lq', dark: false, paint: (g, W, H) => { g.fillStyle = '#eef4fa'; g.fillRect(0, 0, W, H); const u = Math.min(W, H) / 1080; for (let k = 0; k < 7; k++) { const y0 = H * (0.08 + k * 0.14), amp = (26 + k * 6) * u; g.beginPath(); g.moveTo(0, H); g.lineTo(0, y0); for (let x = 0; x <= W; x += 12) g.lineTo(x, y0 + Math.sin(x / (170 * u) + k * 1.3) * amp + Math.sin(x / (61 * u) + k) * amp * 0.25); g.lineTo(W, H); g.closePath(); g.fillStyle = `rgb(${120 + k * 6} ${165 + k * 4} 210 / .1)`; g.fill(); } } },
    'lq-glow': { label: 'Brilho difuso', group: 'lq', dark: true, paint: (g, W, H) => { g.fillStyle = '#0e1a2c'; g.fillRect(0, 0, W, H); blob(g, W * 0.25, H * 0.2, Math.max(W, H) * 0.5, 'rgb(90 150 220 / .5)'); blob(g, W * 0.8, H * 0.6, Math.max(W, H) * 0.45, 'rgb(70 120 190 / .4)'); blob(g, W * 0.4, H * 1, Math.max(W, H) * 0.5, 'rgb(130 180 235 / .3)'); } },
    /* personalizados */
    'custom-solid': { label: 'Cor escolhida', group: 'custom', custom: true, paint: (g, W, H, ctx) => { g.fillStyle = ctx.c1; g.fillRect(0, 0, W, H); } },
    'custom-gradient': { label: 'Duas cores', group: 'custom', custom: true, paint: (g, W, H, ctx) => { const l = g.createLinearGradient(0, 0, W * 0.3, H); l.addColorStop(0, ctx.c1); l.addColorStop(1, mix(ctx.c1, ctx.c2, ctx.intensity / 100)); g.fillStyle = l; g.fillRect(0, 0, W, H); } },
};
const BG_GROUPS = { min: 'Minimalistas', sky: 'Estrelas e céu', grad: 'Gradientes', tex: 'Texturas', lq: 'Liquid glass', custom: 'Personalizados' };
const bgDark = (cfg) => { const b = BG[cfg.bg] || BG.white; return b.custom ? lum(cfg.c1 || '#0f1722') < 0.5 : b.dark; };
const bgCache = new Map();
function paintBg(g, W, H, cfg, coverColor) {
    const b = BG[cfg.bg] || BG.white, key = `${cfg.bg}|${W}|${H}|${b.custom ? `${cfg.c1}|${cfg.c2}|${cfg.intensity}` : ''}|${b.dynamic ? (coverColor || []).join(',') : ''}`;
    let c = bgCache.get(key);
    if (!c) {
        c = document.createElement('canvas'); c.width = W; c.height = H;
        b.paint(c.getContext('2d', { willReadFrequently: true }), W, H, { c1: cfg.c1 || '#0f1722', c2: cfg.c2 || '#344c65', intensity: cfg.intensity ?? 60, coverColor });
        if (bgCache.size > 14) bgCache.delete(bgCache.keys().next().value);
        bgCache.set(key, c);
    }
    g.drawImage(c, 0, 0);
}

/* ================================================================ imagens */
const imgs = new Map();
function cover(a, key) {
    if (!a?.cover) return null;
    let e = imgs.get(key);
    if (!e) {
        e = { img: new Image(), ok: false };
        e.img.crossOrigin = 'anonymous';
        e.img.onload = () => { e.ok = true; schedule(); thumbsDirty(); };
        e.img.onerror = () => { e.failed = true; schedule(); };
        e.img.src = a.cover; imgs.set(key, e);
    }
    return e.ok ? e.img : null;
}
function avgColor(items) {                                    // cor média da primeira capa carregada (para o fundo "cores das capas")
    for (const it of items) { const e = imgs.get(it.key); if (e?.ok) { try { const c = document.createElement('canvas'); c.width = c.height = 8; const g = c.getContext('2d'); g.drawImage(e.img, 0, 0, 8, 8); const d = g.getImageData(0, 0, 8, 8).data; let r = 0, gg = 0, b = 0; for (let i = 0; i < d.length; i += 4) { r += d[i]; gg += d[i + 1]; b += d[i + 2]; } const n = d.length / 4; return [r / n, gg / n, b / n].map(Math.round); } catch { return null; } } }
    return null;
}

/* ================================================================ layouts → [{s, x, y, r, z, row?}] */
function bestGrid(n, w, h) { let best = { c: 1, cell: 0, rows: n }; for (let c = 1; c <= n; c++) { const rows = Math.ceil(n / c), cell = Math.min(w / c, h / rows); if (cell > best.cell) best = { c, cell, rows }; } return best; }
function gridPlace(n, rect, gap, scale, from = 0) {
    const { c, cell, rows } = bestGrid(n, rect.w, rect.h), out = [];
    const bw = c * cell, bh = rows * cell, ox = rect.x + (rect.w - bw) / 2, oy = rect.y + (rect.h - bh) / 2;
    for (let i = 0; i < n; i++) { const r = Math.floor(i / c), col = i % c, inRow = r === rows - 1 ? n - r * c : c, rowOx = ox + (bw - inRow * cell) / 2; out.push({ s: (cell - gap) * scale, x: rowOx + col * cell + cell / 2, y: oy + r * cell + cell / 2, r: 0, z: from + i }); }
    return out;
}
const seedOf = (it) => [...it.key].reduce((a, c) => (a * 31 + c.charCodeAt(0)) | 0, 7) >>> 0;
function groupsOf(items) {                                    // "Dividido": por origem; se só há uma, por tipo
    const srcs = [...new Set(items.map((i) => i.src))];
    const by = srcs.length > 1 ? (i) => i.src : (i) => i.kind;
    const keys = [...new Set(items.map(by))];
    return { keys, by };
}
function layout(cfg, items, rect, u) {
    const n = items.length; if (!n) return [];
    const gap = cfg.gap * u, k = cfg.size / 100, rot = cfg.rotation;
    switch (cfg.layout) {
        case 'mosaic': {
            if (n < 4) return gridPlace(n, rect, gap, k);
            let c = Math.max(3, Math.ceil(Math.sqrt((n + 3) * rect.w / rect.h))), rows = Math.ceil((n + 3) / c);
            while (c * rows < n + 3) rows++;
            const cell = Math.min(rect.w / c, rect.h / rows), occ = Array.from({ length: rows }, () => Array(c).fill(false)), out = [];
            const ox = rect.x + (rect.w - c * cell) / 2, oy = rect.y + (rect.h - rows * cell) / 2;
            const put = (span) => { for (let r = 0; r <= rows - span; r++) for (let q = 0; q <= c - span; q++) { let free = true; for (let a = 0; a < span && free; a++) for (let b = 0; b < span; b++) if (occ[r + a][q + b]) { free = false; break; } if (free) { for (let a = 0; a < span; a++) for (let b = 0; b < span; b++) occ[r + a][q + b] = true; return { r, q }; } } return null; };
            items.forEach((_, i) => { const span = i === 0 ? 2 : 1, pos = put(span) || put(1); if (!pos) return; out.push({ s: (span * cell - gap) * k, x: ox + (pos.q + span / 2) * cell, y: oy + (pos.r + span / 2) * cell, r: 0, z: i }); });
            return out;
        }
        case 'stack': {
            const horiz = rect.w >= rect.h, span = horiz ? rect.w : rect.h;
            const s = Math.min(Math.min(rect.w, rect.h) * 0.62, span / (1 + 0.3 * (n - 1))) * k;
            const dx = n > 1 ? (rect.w - s) / (n - 1) : 0, dy = n > 1 ? (rect.h - s) / (n - 1) : 0;
            return items.map((_, i) => ({ s, x: rect.x + s / 2 + (horiz ? i * dx : (rect.w - s) / 2), y: rect.y + s / 2 + (horiz ? (rect.h - s) / 2 + Math.sin(i * 1.7) * s * 0.06 : i * dy), r: ((i % 3) - 1) * rot * 0.9, z: i }));
        }
        case 'overlap': {
            const { c, cell, rows } = bestGrid(n, rect.w, rect.h), ox = rect.x + (rect.w - c * cell) / 2, oy = rect.y + (rect.h - rows * cell) / 2;
            return items.map((it, i) => { const g = rng(seedOf(it)), rr = Math.floor(i / c), q = i % c, inRow = rr === rows - 1 ? n - rr * c : c, rowOx = ox + (c * cell - inRow * cell) / 2;
                return { s: cell * 1.2 * k, x: rowOx + q * cell + cell / 2 + (g() - 0.5) * cell * 0.22, y: oy + rr * cell + cell / 2 + (g() - 0.5) * cell * 0.22, r: (g() * 2 - 1) * rot, z: i }; });
        }
        case 'editorial': {
            if (n === 1) return [{ s: Math.min(rect.w, rect.h) * 0.9 * k, x: rect.x + rect.w / 2, y: rect.y + rect.h / 2, r: 0, z: 0 }];
            const wide = rect.w >= rect.h, hero = wide ? Math.min(rect.h, rect.w * 0.52) : Math.min(rect.w, rect.h * 0.5), sH = hero * Math.min(k, 1.05);
            const rest = wide ? { x: rect.x + hero + gap * 1.5, y: rect.y, w: rect.w - hero - gap * 1.5, h: rect.h } : { x: rect.x, y: rect.y + hero + gap * 1.5, w: rect.w, h: rect.h - hero - gap * 1.5 };
            const first = { s: sH, x: wide ? rect.x + hero / 2 : rect.x + rect.w / 2, y: wide ? rect.y + rect.h / 2 : rect.y + hero / 2, r: 0, z: 0 };
            return [first, ...gridPlace(n - 1, rest, gap, k, 1)];
        }
        case 'asym': {                                          // um destaque grande + duas capas ao lado + o restante em faixa
            if (n === 1) return [{ s: Math.min(rect.w, rect.h) * 0.8 * k, x: rect.x + rect.w / 2, y: rect.y + rect.h / 2, r: 0, z: 0 }];
            const hero = Math.min(rect.w * 0.64, rect.h * 0.5), side = (rect.w - hero - gap) , out = [{ s: hero * Math.min(k, 1.05), x: rect.x + hero / 2, y: rect.y + hero / 2, r: -rot * 0.35, z: 0 }];
            const sideN = Math.min(2, n - 1), sz = Math.min(side, (hero - gap * (sideN - 1)) / sideN);
            for (let i = 0; i < sideN; i++) out.push({ s: sz * k, x: rect.x + hero + gap + side / 2, y: rect.y + sz / 2 + i * (sz + gap), r: (i ? -1 : 1) * rot * 0.4, z: 1 + i });
            const rest = n - 1 - sideN;
            if (rest > 0) out.push(...gridPlace(rest, { x: rect.x, y: rect.y + hero + gap * 1.5, w: rect.w, h: rect.h - hero - gap * 1.5 }, gap, k, 1 + sideN));
            return out;
        }
        case 'list': {                                          // ranking em linhas: capa à esquerda, texto à direita
            const rowH = Math.min(rect.h / n, 170 * u), tot = rowH * n, y0 = rect.y + (rect.h - tot) / 2;
            return items.map((_, i) => ({ s: rowH * 0.84 * Math.min(k, 1.1), x: rect.x + rowH * 0.5, y: y0 + i * rowH + rowH / 2, r: 0, z: i, row: { x0: rect.x, w: rect.w, h: rowH } }));
        }
        case 'split': {
            const { keys, by } = groupsOf(items);
            if (keys.length < 2) return gridPlace(n, rect, gap, k);
            const lab = 54 * u, h = (rect.h - gap) / keys.length, out = new Array(n);
            keys.forEach((key, gi) => {
                const idx = items.map((it, i) => (by(it) === key ? i : -1)).filter((i) => i >= 0), r0 = { x: rect.x, y: rect.y + gi * (h + gap) + lab, w: rect.w, h: h - lab };
                gridPlace(idx.length, r0, gap, k).forEach((p, j) => { out[idx[j]] = { ...p, z: idx[j], label: j === 0 ? { text: GROUP_LABEL[key] || key, x: rect.x, y: rect.y + gi * (h + gap) } : undefined }; });
            });
            return out;
        }
        case 'freeform': {
            const fallback = layout({ ...cfg, layout: 'overlap' }, items, rect, u), m = Math.min(rect.w, rect.h);
            return items.map((it, i) => it.x === undefined ? fallback[i] : { s: it.s * m, x: rect.x + it.x * rect.w, y: rect.y + it.y * rect.h, r: it.r || 0, z: it.z ?? i });
        }
        default: return gridPlace(n, rect, gap, k);
    }
}

/* ================================================================ desenho */
function metrics(W, H, cfg, model) {
    const u = Math.min(W, H) / 1080, pad = 64 * u, sh = cfg.show;
    const hasPeriod = sh.period && cfg.meta?.period;
    const head = (sh.title ? 74 * u : 0) + ((sh.description && model.description) || hasPeriod ? 46 * u : 0);
    const foot = sh.user || sh.count || sh.date || sh.brand ? 78 * u : 0;
    return { u, pad, head, foot, rect: { x: pad, y: pad + head + (head ? 18 * u : 0), w: W - pad * 2, h: H - pad * 2 - head - foot - (head ? 18 * u : 0) } };
}
function wrapText(ctx, text, maxW, maxLines) {
    const words = text.split(/\s+/).filter(Boolean), lines = []; let cur = '';
    for (const w of words) { const t = cur ? `${cur} ${w}` : w; if (ctx.measureText(t).width <= maxW) cur = t; else { if (cur) lines.push(cur); cur = w; if (lines.length >= maxLines) break; } }
    if (cur && lines.length < maxLines) lines.push(cur);
    return lines;
}
const fit = (ctx, t, maxW) => { t = String(t ?? ''); if (ctx.measureText(t).width <= maxW) return t; while (t.length > 1 && ctx.measureText(`${t}…`).width > maxW) t = t.slice(0, -1); return `${t}…`; };
function starShape(g, cx, cy, r) { g.beginPath(); for (let i = 0; i < 10; i++) { const a = -Math.PI / 2 + (i * Math.PI) / 5, rr = i % 2 ? r * 0.42 : r; g[i ? 'lineTo' : 'moveTo'](cx + Math.cos(a) * rr, cy + Math.sin(a) * rr); } g.closePath(); }
function drawStars(g, x, y, rating, size, dark) {                // x = início, y = centro vertical
    const gap = size * 1.12;
    for (let i = 0; i < 5; i++) {
        const cx = x + size / 2 + i * gap; g.save(); starShape(g, cx, y, size / 2); g.fillStyle = dark ? 'rgb(255 255 255 / .28)' : 'rgb(38 55 71 / .18)'; g.fill(); g.clip();
        g.fillStyle = '#f0a31a'; g.fillRect(cx - size / 2, y - size / 2, size * Math.max(0, Math.min(1, rating - i)), size); g.restore();
    }
    return size * 1.12 * 5;
}
const fmtRating = (r) => r.toFixed(1).replace('.', ',');
function pill(g, text, x, y, u, bg, fg, align = 'left') {
    g.font = `700 ${17 * u}px ${FONT}`; const w = g.measureText(text).width + 22 * u, h = 30 * u, x0 = align === 'right' ? x - w : x;
    g.fillStyle = bg; g.beginPath(); g.roundRect(x0, y, w, h, h / 2); g.fill(); g.fillStyle = fg; g.textAlign = 'left'; g.textBaseline = 'middle'; g.fillText(text, x0 + 11 * u, y + h / 2 + 1);
}
const originPill = (g, it, x, y, u, align) => it.src === 'sp' ? pill(g, 'Spotify', x, y, u, 'rgb(20 60 40 / .86)', '#9ff0bf', align) : pill(g, 'Track Score', x, y, u, 'rgb(38 55 71 / .82)', '#fff', align);
function badgeNum(g, n, x, y, u) { const r = 20 * u; g.fillStyle = 'rgb(15 23 34 / .82)'; g.beginPath(); g.arc(x, y, r, 0, 7); g.fill(); g.fillStyle = '#fff'; g.font = `800 ${r * 1.05}px ${FONT}`; g.textAlign = 'center'; g.textBaseline = 'middle'; g.fillText(String(n), x, y + 1); }

function drawPlaceholder(g, s, i, sample) {
    const hues = [[169, 197, 220], [117, 150, 180], [63, 100, 137], [220, 234, 245], [90, 125, 160], [52, 76, 101]], c = hues[i % hues.length];
    const gr = g.createLinearGradient(-s / 2, -s / 2, s / 2, s / 2); gr.addColorStop(0, `rgb(${c.join(' ')})`); gr.addColorStop(1, `rgb(${c.map((v) => Math.round(v * 0.62)).join(' ')})`); g.fillStyle = gr; g.fillRect(-s / 2, -s / 2, s, s);
    if (sample) { g.fillStyle = 'rgb(255 255 255 / .22)'; g.beginPath(); g.arc(0, 0, s * 0.22, 0, 7); g.fill(); }
}

function render(g, W, H, model, ui = {}) {
    const cfg = model.config, sh = cfg.show, dark = bgDark(cfg), fg = dark ? '#ffffff' : '#263747', fg2 = dark ? 'rgb(255 255 255 / .68)' : '#526475';
    const { u, pad, rect } = metrics(W, H, cfg, model), items = model.items;
    g.clearRect(0, 0, W, H); paintBg(g, W, H, cfg, BG[cfg.bg]?.dynamic ? avgColor(items) : null);
    const al = cfg.align, ax = al === 'center' ? W / 2 : pad;
    g.textAlign = al === 'center' ? 'center' : 'left'; g.textBaseline = 'top';
    let y = pad;
    if (sh.title) { g.font = `700 ${50 * u}px ${FONT}`; g.fillStyle = fg; g.fillText(fit(g, model.title || 'Sem título', W - pad * 2), ax, y); y += 66 * u; }
    const sub = [sh.period && cfg.meta?.period ? cfg.meta.period : null, sh.description && model.description ? model.description : null].filter(Boolean).join('  ·  ');
    if (sub) { g.font = `500 ${26 * u}px ${FONT}`; g.fillStyle = fg2; g.fillText(fit(g, sub, W - pad * 2), ax, y); }

    const pl = layout(cfg, items, rect, u), order = pl.map((p, i) => ({ p, i })).filter((o) => o.p).sort((a, b) => a.p.z - b.p.z);
    const wantsText = sh.names || sh.artists || sh.rating || sh.stars;
    for (const { p, i } of order) {
        const it = items[i], a = it.album || {}, img = model.sample ? null : cover(a, it.key), s = p.s, isArtist = (a.kind || it.kind) === 'artist', box = isArtist ? s * 0.84 : s;
        g.save(); g.translate(p.x, p.y); g.rotate((p.r * Math.PI) / 180);
        g.shadowColor = dark ? 'rgb(0 0 0 / .5)' : 'rgb(38 55 71 / .3)'; g.shadowBlur = box * 0.07; g.shadowOffsetY = box * 0.025;
        if (isArtist) { g.fillStyle = '#fff'; g.beginPath(); g.arc(0, -(s - box) / 2, box / 2, 0, 7); g.fill(); g.shadowColor = 'transparent'; g.save(); g.beginPath(); g.arc(0, -(s - box) / 2, box / 2, 0, 7); g.clip(); g.translate(0, -(s - box) / 2); if (img) { const m = Math.min(img.width, img.height); g.imageSmoothingQuality = 'high'; g.drawImage(img, (img.width - m) / 2, (img.height - m) / 2, m, m, -box / 2, -box / 2, box, box); } else drawPlaceholder(g, box, i, model.sample); g.restore(); g.strokeStyle = dark ? 'rgb(255 255 255 / .2)' : 'rgb(38 55 71 / .14)'; g.lineWidth = Math.max(1, u * 1.5); g.beginPath(); g.arc(0, -(s - box) / 2, box / 2, 0, 7); g.stroke(); }
        else {
            g.fillStyle = '#fff'; g.fillRect(-s / 2, -s / 2, s, s); g.shadowColor = 'transparent';
            if (img) { const m = Math.min(img.width, img.height); g.imageSmoothingQuality = 'high'; g.drawImage(img, (img.width - m) / 2, (img.height - m) / 2, m, m, -s / 2, -s / 2, s, s); } else drawPlaceholder(g, s, i, model.sample);
            g.strokeStyle = dark ? 'rgb(255 255 255 / .16)' : 'rgb(38 55 71 / .12)'; g.lineWidth = Math.max(1, u * 1.5); g.strokeRect(-s / 2, -s / 2, s, s);
        }
        const big = s >= 150 * u && !p.row;
        if (!model.sample && big && !isArtist && wantsText) {                           // legenda sobre a capa (faixa inferior)
            const lines = [], fs = Math.max(15 * u, Math.min(s * 0.075, 30 * u));
            if (sh.names && a.title) lines.push({ t: a.title, w: 700, f: fs, c: '#fff' });
            if (sh.artists && a.artist) lines.push({ t: a.artist, w: 500, f: fs * 0.82, c: 'rgb(255 255 255 / .82)' });
            const hasR = (sh.stars || sh.rating) && a.rating != null, rowH = fs * 1.15;
            const h = lines.reduce((t, l) => t + l.f * 1.22, 0) + (hasR ? rowH : 0) + fs * 0.9;
            if (lines.length || hasR) {
                const gr = g.createLinearGradient(0, s / 2 - h * 1.25, 0, s / 2); gr.addColorStop(0, 'rgb(8 14 22 / 0)'); gr.addColorStop(0.5, 'rgb(8 14 22 / .62)'); gr.addColorStop(1, 'rgb(8 14 22 / .86)'); g.fillStyle = gr; g.fillRect(-s / 2, s / 2 - h * 1.25, s, h * 1.25);
                let yy = s / 2 - fs * 0.5; g.textAlign = 'left'; g.textBaseline = 'alphabetic';
                [...lines].reverse().forEach((l) => { g.font = `${l.w} ${l.f}px ${FONT}`; g.fillStyle = l.c; g.fillText(fit(g, l.t, s - fs * 1.4), -s / 2 + fs * 0.7, yy); yy -= l.f * 1.22; });
                if (hasR) { const yc = yy - rowH * 0.35; let xx = -s / 2 + fs * 0.7; if (sh.stars) xx += drawStars(g, xx, yc, a.rating, fs * 0.82, true) + fs * 0.4; if (sh.rating) { g.font = `700 ${fs * 0.9}px ${FONT}`; g.fillStyle = '#fff'; g.textBaseline = 'middle'; g.fillText(fmtRating(a.rating), xx, yc); } }
            }
        }
        if (!model.sample && isArtist && big && (sh.names && a.title)) { g.textAlign = 'center'; g.textBaseline = 'top'; g.font = `700 ${Math.max(15 * u, s * 0.085)}px ${FONT}`; g.fillStyle = fg; g.fillText(fit(g, a.title, s * 1.1), 0, s / 2 - s * 0.13); }
        if (sh.pos && !p.row && s >= 90 * u) badgeNum(g, i + 1, -s / 2 + 26 * u, -s / 2 + 26 * u + (isArtist ? (s - box) / 2 * -1 + (s - box) / 2 : 0), u);
        if (sh.origin && !p.row && s >= 150 * u && !model.sample) originPill(g, it, s / 2 - 10 * u, -s / 2 + 10 * u, u, 'right');
        g.restore();
        if (p.row && !model.sample) {                                                    // linha de ranking
            const x0 = p.x + s / 2 + 26 * u; g.textBaseline = 'middle'; g.textAlign = 'left'; let xx = x0;
            if (sh.pos) { g.font = `800 ${Math.min(58 * u, p.row.h * 0.4)}px ${FONT}`; g.fillStyle = dark ? 'rgb(255 255 255 / .5)' : 'rgb(52 76 101 / .45)'; g.fillText(String(i + 1), xx, p.y); xx += g.measureText(String(i + 1)).width + 26 * u; if (i + 1 < 10) xx = Math.max(xx, x0 + 64 * u); }
            const maxW = p.row.x0 + p.row.w - xx - (sh.origin ? 150 * u : 0); const fs = Math.min(36 * u, p.row.h * 0.25); let dy = (sh.artists && a.artist ? -fs * 0.6 : 0);
            if (sh.names) { g.font = `700 ${fs}px ${FONT}`; g.fillStyle = fg; g.fillText(fit(g, a.title || '', maxW), xx, p.y + dy); }
            if (sh.artists && a.artist) { g.font = `500 ${fs * 0.76}px ${FONT}`; g.fillStyle = fg2; g.fillText(fit(g, a.artist, maxW), xx, p.y + dy + fs * 1.2); }
            if ((sh.stars || sh.rating) && a.rating != null) { const yy = p.y + dy + fs * 2.3; let x2 = xx; if (sh.stars) x2 += drawStars(g, x2, yy, a.rating, fs * 0.62, dark) + fs * 0.3; if (sh.rating) { g.font = `700 ${fs * 0.7}px ${FONT}`; g.fillStyle = fg; g.fillText(fmtRating(a.rating), x2, yy); } }
            if (sh.origin) originPill(g, it, p.row.x0 + p.row.w, p.y - 15 * u, u, 'right');
        }
        if (ui.selected === it.key) { g.save(); g.translate(p.x, p.y); g.rotate((p.r * Math.PI) / 180); g.strokeStyle = '#3f6489'; g.lineWidth = 4 * u; g.setLineDash([14 * u, 8 * u]); g.strokeRect(-s / 2 - 6 * u, -s / 2 - 6 * u, s + 12 * u, s + 12 * u); g.restore(); }
    }
    if (cfg.layout === 'split') order.forEach(({ p }) => { if (p.label) { g.textAlign = 'left'; g.textBaseline = 'top'; g.font = `700 ${22 * u}px ${FONT}`; g.fillStyle = fg2; g.fillText(p.label.text.toUpperCase().split('').join(' '), p.label.x, p.label.y + 6 * u); } });
    model.cache = pl;

    /* rodapé */
    const bits = [];
    if (sh.user) bits.push(P.user); if (sh.count) bits.push(`${items.length} ${items.length === 1 ? 'item' : 'itens'}`); if (sh.date) bits.push(P.date);
    g.textBaseline = 'middle'; const fy = H - pad - 22 * u;
    g.font = `600 ${24 * u}px ${FONT}`; g.fillStyle = fg2;
    const brandW = sh.brand ? 36 * u + 10 * u + g.measureText('Track Score').width : 0, info = bits.join('   ·   ');
    if (cfg.align === 'center') { g.textAlign = 'center'; if (info) g.fillText(info, W / 2, fy - (sh.brand ? 18 * u : 0)); if (sh.brand) drawBrand(g, (W - brandW) / 2, fy + (info ? 14 * u : 0), u, dark, fg); }
    else { g.textAlign = 'left'; if (info) g.fillText(info, pad, fy); if (sh.brand) drawBrand(g, W - pad - brandW, fy, u, dark, fg); }
}
function drawBrand(g, x, cy, u, dark, fg) {
    const s = 36 * u; g.save(); g.translate(x, cy - s / 2); g.scale(s / 64, s / 64);
    LOGO.forEach((p, i) => { g.fillStyle = i % 2 ? (dark ? '#7fa8ff' : '#3f6489') : (dark ? '#fff' : '#344c65'); g.fill(p); }); g.restore();
    g.font = `700 ${24 * u}px ${FONT}`; g.fillStyle = fg; g.textAlign = 'left'; g.textBaseline = 'middle'; g.fillText('Track Score', x + s + 10 * u, cy + 1);
}

/* ================================================================ estado + histórico */
const clone = (o) => JSON.parse(JSON.stringify(o));
const DEFAULTS = P.defaults || {};
const normItem = (i) => ({ ...i, album: i.album });
const st = { title: P.title, description: P.description || '', isPublic: !!P.isPublic, config: clone(P.config), items: clone(P.items).map(normItem), cache: [] };
const storedItem = ({ album, ...r }) => (r.src === 'sp' ? { ...r, n: r.n ?? album?.title, a: r.a ?? album?.artist } : r);
const snap = () => JSON.stringify({ title: st.title, description: st.description, isPublic: st.isPublic, config: st.config, items: st.items.map(storedItem) });
const albums = new Map(st.items.map((i) => [i.key, i.album]));
let last = snap(), saved = last, selected = null;
const undoS = [], redoS = [];

function apply(json) {
    const o = JSON.parse(json);
    Object.assign(st, { title: o.title, description: o.description, isPublic: o.isPublic, config: o.config });
    st.items = o.items.map((i) => ({ ...i, album: albums.get(i.key) }));
    if (selected && !st.items.some((i) => i.key === selected)) selected = null;
    window.syncUI?.(); draw(); window.refreshState?.();
}
function commit() { const now = snap(); if (now === last) return; undoS.push(last); if (undoS.length > 80) undoS.shift(); redoS.length = 0; last = now; window.refreshState?.(); }
const undo = () => { if (!undoS.length) return; redoS.push(last); last = undoS.pop(); apply(last); };
const redo = () => { if (!redoS.length) return; undoS.push(last); last = redoS.pop(); apply(last); };

const canvas = $('[data-canvas]'), ctx = canvas.getContext('2d');
let pending = false;
const draw = () => { pending = false; const [W, H] = SIZES[st.config.aspect] || SIZES.story; if (canvas.width !== W || canvas.height !== H) { canvas.width = W; canvas.height = H; } render(ctx, W, H, st, { selected: VIEW ? null : selected }); };
const schedule = () => { if (!pending) { pending = true; requestAnimationFrame(draw); } };
let thumbTimer = 0; const thumbsDirty = () => { clearTimeout(thumbTimer); thumbTimer = setTimeout(() => window.drawThumbs?.(), 250); };

/* ================================================================ exportação */
const nameOf = (ar) => `colagem-${(st.title || 'trackscore').normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '').slice(0, 40) || 'trackscore'}-${ar}.png`;
async function exportBlob(ar) {
    const [W, H] = SIZES[ar] || SIZES.story, c = document.createElement('canvas'); c.width = W; c.height = H;
    const keep = st.cache; render(c.getContext('2d'), W, H, st, {}); st.cache = keep;
    return new Promise((res, rej) => c.toBlob((b) => (b ? res(b) : rej()), 'image/png'));
}
const busy = (b, on) => { b?.classList.toggle('is-loading', on); if (b) b.disabled = on; };
async function waitImages() { await Promise.all(st.items.map((i) => new Promise((r) => { const e = imgs.get(i.key); if (!i.album?.cover || !e || e.ok || e.failed) return r(); e.img.addEventListener('load', r, { once: true }); e.img.addEventListener('error', r, { once: true }); setTimeout(r, 6000); }))); }
async function doExport(btn, share, aspect) {
    busy(btn, true);
    try {
        await waitImages();
        const ar = aspect || st.config.aspect, blob = await exportBlob(ar), file = new File([blob], nameOf(ar), { type: 'image/png' });
        if (share && navigator.canShare && navigator.canShare({ files: [file] }) && navigator.share) { try { await navigator.share({ files: [file], title: st.title }); } catch (e) { if (e?.name !== 'AbortError') throw e; } }
        else { const a = document.createElement('a'); a.href = URL.createObjectURL(blob); a.download = file.name; document.body.appendChild(a); a.click(); a.remove(); setTimeout(() => URL.revokeObjectURL(a.href), 4000); toast(share ? 'info' : 'success', share ? 'Seu navegador não compartilha imagens direto. A imagem foi baixada.' : 'Imagem baixada.'); }
    } catch { toast('error', 'Não foi possível gerar a imagem. Se alguma capa não carregou, tente de novo.'); } finally { busy(btn, false); }
}
window.__collageApi = { exportBlob, st, SIZES };

/* ================================================================ modelos prontos */
const SHOW_OFF = { title: false, description: false, user: false, count: false, date: false, brand: false, names: false, artists: false, pos: false, rating: false, stars: false, origin: false, period: false };
const TEMPLATES = [
    { id: 'basic', group: 'ts', name: 'Mínimo', desc: 'Fundo preto e capas. Nada além disso.', cfg: { layout: 'grid', bg: 'black', gap: 14, show: {} }, src: [['ts.fav_albums', 9]], sample: 9 },
    { id: 'ts-fav', group: 'ts', name: 'Álbuns favoritos', desc: 'Seus favoritos em grade.', cfg: { layout: 'grid', bg: 'graphite', gap: 18, show: { title: true, user: true, brand: true, names: true, artists: true } }, src: [['ts.fav_albums', 9]], sample: 9 },
    { id: 'ts-best', group: 'ts', name: 'Melhores avaliações', desc: 'Capas com nota e estrelas.', cfg: { layout: 'asym', bg: 'paper', gap: 16, rotation: 4, show: { title: true, user: true, brand: true, names: true, artists: true, stars: true, rating: true } }, src: [['ts.top_reviews', 7]], sample: 7 },
    { id: 'ts-library', group: 'ts', name: 'Biblioteca musical', desc: 'Mosaico dos álbuns que você ouviu.', cfg: { layout: 'mosaic', bg: 'g-blue-white', gap: 10, show: { title: true, user: true, brand: true, count: true } }, src: [['ts.library', 16]], sample: 14 },
    { id: 'ts-list', group: 'ts', name: 'Minha lista', desc: 'Capas empilhadas de uma lista sua.', cfg: { layout: 'stack', bg: 'editorial', rotation: 7, show: { title: true, description: true, user: true, brand: true } }, src: [['ts.list', 6]], sample: 6 },
    { id: 'ts-artists', group: 'ts', name: 'Artistas favoritos', desc: 'Fotos em círculo sob um céu discreto.', cfg: { layout: 'grid', bg: 'stars-sparse', gap: 30, show: { title: true, user: true, brand: true, names: true } }, src: [['ts.fav_artists', 9]], sample: 9, round: true },
    { id: 'sp-artists', group: 'sp', name: 'Artistas mais ouvidos', desc: 'Ranking em linhas, com posição e período.', cfg: { layout: 'list', bg: 'nightglow', show: { title: true, user: true, brand: true, names: true, pos: true, period: true, origin: true } }, src: [['sp.artists', 7]], sample: 7, round: true },
    { id: 'sp-tracks', group: 'sp', name: 'Músicas mais ouvidas', desc: 'Grade com posição em cada capa.', cfg: { layout: 'grid', bg: 'g-navy', gap: 16, show: { title: true, user: true, brand: true, names: true, artists: true, pos: true, period: true } }, src: [['sp.tracks', 9]], sample: 9 },
    { id: 'sp-rank', group: 'sp', name: 'Ranking musical', desc: 'Destaque no primeiro lugar.', cfg: { layout: 'asym', bg: 'lq-glow', rotation: 5, show: { title: true, user: true, brand: true, names: true, pos: true, period: true } }, src: [['sp.artists', 7]], sample: 7, round: true },
    { id: 'sp-profile', group: 'sp', name: 'Perfil musical', desc: 'Artistas e músicas divididos em duas faixas.', cfg: { layout: 'split', bg: 'constellation', gap: 14, show: { title: true, user: true, brand: true, names: true, period: true } }, src: [['sp.artists', 6], ['sp.tracks', 6]], sample: 12, split: true },
    { id: 'sp-summary', group: 'sp', name: 'Resumo de escuta', desc: 'Capas sobrepostas sob um céu estrelado.', cfg: { layout: 'overlap', bg: 'stars', rotation: 8, show: { title: true, user: true, brand: true, period: true } }, src: [['sp.tracks', 10]], sample: 10 },
    { id: 'mix-universe', group: 'mix', name: 'Meu universo musical', desc: 'Favoritos do Track Score e artistas do Spotify.', cfg: { layout: 'split', bg: 'moon', gap: 14, show: { title: true, user: true, brand: true, names: true, origin: true, period: true } }, src: [['ts.fav_albums', 6], ['sp.artists', 6]], sample: 12, split: true },
    { id: 'mix-vs', group: 'mix', name: 'O que amo vs. o que escuto', desc: 'Favoritos de um lado, mais ouvidas do outro.', cfg: { layout: 'split', bg: 'graphite', gap: 14, show: { title: true, user: true, brand: true, names: true, artists: true, origin: true, period: true } }, src: [['ts.fav_albums', 6], ['sp.tracks', 6]], sample: 12, split: true },
    { id: 'mix-discover', group: 'mix', name: 'Favoritos e descobertas', desc: 'Composição assimétrica com as duas origens.', cfg: { layout: 'asym', bg: 'g-gray-blue', rotation: 4, show: { title: true, user: true, brand: true, names: true, origin: true } }, src: [['ts.fav_albums', 4], ['sp.artists', 4]], sample: 8 },
    { id: 'mix-year', group: 'mix', name: 'Meu ano musical', desc: 'Melhores notas e o que mais tocou no ano.', cfg: { layout: 'overlap', bg: 'nightglow', rotation: 7, show: { title: true, user: true, brand: true, origin: true, period: true } }, src: [['ts.top_reviews', 6], ['sp.artists', 6]], range: 'long_term', sample: 12 },
    { id: 'mix-identity', group: 'mix', name: 'Minha identidade musical', desc: 'Editorial com artistas favoritos e músicas mais ouvidas.', cfg: { layout: 'editorial', bg: 'lq-glass', gap: 16, show: { title: true, user: true, brand: true, names: true, origin: true } }, src: [['ts.fav_artists', 5], ['sp.tracks', 5]], sample: 10 },
];
const GROUP_NAMES = { ts: 'Track Score', sp: 'Spotify', mix: 'Misto: Track Score + Spotify' };

/* ================================================================ editor */
function initEditor() {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
    const stateEl = $('[data-state]'), saveBtn = $('[data-act="save"]'), undoBtn = $('[data-act="undo"]'), redoBtn = $('[data-act="redo"]');
    const list = $('[data-items]'), countEl = $('[data-count]');
    const spotify = P.sources.spotify;

    function refreshState() {
        const dirty = snap() !== saved;
        undoBtn.disabled = !undoS.length; redoBtn.disabled = !redoS.length;
        stateEl.textContent = dirty ? 'Alterações não salvas' : 'Tudo salvo'; stateEl.classList.toggle('is-dirty', dirty);
        saveBtn.disabled = !dirty; refreshContextual(); touch(); persistDraft();
    }
    window.refreshState = refreshState;

    /* ---- controles ligados ao estado ---- */
    const getPath = (o, p) => p.split('.').reduce((a, k) => a?.[k], o);
    const setPath = (o, p, v) => { const ks = p.split('.'); const l = ks.pop(); ks.reduce((a, k) => (a[k] ??= {}), o)[l] = v; };
    function syncUI() {
        $$('[data-k]').forEach((el) => {
            const v = getPath(st, el.dataset.k);
            if (el.type === 'checkbox') el.checked = !!v;
            else if (el.type === 'range' || el.type === 'color' || el.tagName === 'INPUT' || el.tagName === 'TEXTAREA') { el.value = v ?? el.value; const o = el.parentElement.querySelector('output'); if (o) o.textContent = el.dataset.unit ? `${v}${el.dataset.unit}` : v; }
            else el.setAttribute('aria-pressed', String(String(v) === el.dataset.v));
        });
        $$('[data-bg]').forEach((b) => b.setAttribute('aria-pressed', String(b.dataset.bg === st.config.bg)));
        $$('[data-tpl]').forEach((b) => b.classList.toggle('is-on', false));
        renderItems(); refreshContextual(); $('[data-custom-colors]').hidden = !BG[st.config.bg]?.custom; $('[data-c2]').hidden = st.config.bg !== 'custom-gradient';
    }
    window.syncUI = syncUI;
    $$('[data-k]').forEach((el) => {
        const k = el.dataset.k, num = el.type === 'range';
        const set = (v) => { setPath(st, k, v); draw(); refreshState(); };
        if (el.type === 'checkbox') el.addEventListener('change', () => { set(el.checked); commit(); });
        else if (num) { el.addEventListener('input', () => { set(Number(el.value)); const o = el.parentElement.querySelector('output'); if (o) o.textContent = el.dataset.unit ? `${el.value}${el.dataset.unit}` : el.value; }); el.addEventListener('change', commit); }
        else if (el.tagName === 'INPUT' || el.tagName === 'TEXTAREA') { el.addEventListener('input', () => set(el.value)); el.addEventListener('change', commit); }
        else el.addEventListener('click', () => { set(el.dataset.v); syncUI(); commit(); });
    });

    /* ---- o que mostrar depende do conteúdo escolhido ---- */
    function refreshContextual() {
        const kinds = new Set(st.items.map((i) => i.kind)), srcs = new Set(st.items.map((i) => i.src));
        const has = { artist: kinds.has('artist'), track: kinds.has('track'), album: kinds.has('album'), rating: st.items.some((i) => i.album?.rating != null), mixed: srcs.size > 1, sp: srcs.has('sp'), period: !!st.config.meta?.period, any: st.items.length > 0, nonArtist: kinds.has('album') || kinds.has('track') };
        $$('[data-need]').forEach((el) => { el.hidden = !el.dataset.need.split(' ').some((n) => has[n]); });
        const nm = $('[data-names-label]'); if (nm) nm.textContent = ['album', 'track', 'artist'].filter((k) => has[k]).map((k) => ({ album: 'título do álbum', track: 'nome da música', artist: 'nome do artista' }[k])).join(' / ') || 'nome';
        const kind = has.mixed ? 'Colagem mista · Track Score + Spotify' : has.sp ? 'Colagem do Spotify' : has.any ? 'Colagem do Track Score' : 'Escolha o conteúdo';
        $('[data-kind]').textContent = kind; $('[data-kind]').dataset.k = has.mixed ? 'mix' : has.sp ? 'sp' : has.any ? 'ts' : '';
    }

    /* ---- etapas ---- */
    const stepBtns = $$('[data-step-btn]'), panels = $$('[data-step]');
    function goStep(n) { stepBtns.forEach((b) => { const on = b.dataset.stepBtn === String(n); b.setAttribute('aria-selected', String(on)); b.tabIndex = on ? 0 : -1; }); panels.forEach((p) => { p.hidden = p.dataset.step !== String(n); }); if (Number(n) === 2 || Number(n) === 4) window.drawThumbs?.(); $('[data-panel-scroll]')?.scrollTo?.({ top: 0 }); }
    stepBtns.forEach((b) => b.addEventListener('click', () => goStep(b.dataset.stepBtn)));
    $$('[data-goto]').forEach((b) => b.addEventListener('click', () => goStep(b.dataset.goto)));

    /* ---- formato (sempre visível): reorganiza sozinho ---- */
    $$('[data-aspect]').forEach((b) => b.addEventListener('click', () => { st.config.aspect = b.dataset.aspect; $$('[data-aspect]').forEach((x) => x.setAttribute('aria-pressed', String(x === b))); draw(); commit(); refreshState(); }));
    const syncAspect = () => $$('[data-aspect]').forEach((x) => x.setAttribute('aria-pressed', String(x.dataset.aspect === st.config.aspect || (x.dataset.aspect === 'story' && st.config.aspect === 'vertical'))));

    /* ---- seleção e arraste na tela ---- */
    const toLocal = (e) => { const r = canvas.getBoundingClientRect(); return { x: ((e.clientX - r.left) / r.width) * canvas.width, y: ((e.clientY - r.top) / r.height) * canvas.height }; };
    const hit = (pt) => {
        const order = st.cache.map((p, i) => ({ p, i })).filter((o) => o.p).sort((a, b) => b.p.z - a.p.z);
        for (const { p, i } of order) { const a = (-p.r * Math.PI) / 180, dx = pt.x - p.x, dy = pt.y - p.y, lx = dx * Math.cos(a) - dy * Math.sin(a), ly = dx * Math.sin(a) + dy * Math.cos(a); if (Math.abs(lx) <= p.s / 2 && Math.abs(ly) <= p.s / 2) return i; }
        return -1;
    };
    function bake() {
        const [W, H] = SIZES[st.config.aspect] || SIZES.story, { rect } = metrics(W, H, st.config, st), m = Math.min(rect.w, rect.h);
        st.cache.forEach((p, i) => { if (p) Object.assign(st.items[i], { x: (p.x - rect.x) / rect.w, y: (p.y - rect.y) / rect.h, s: p.s / m, r: p.r, z: p.z }); });
        st.config.layout = 'freeform'; syncUI();
    }
    let drag = null;
    canvas.addEventListener('pointerdown', (e) => {
        const i = hit(toLocal(e)); selected = i >= 0 ? st.items[i].key : null; syncSel();
        if (i < 0) { draw(); return; }
        const pt = toLocal(e); drag = { i, sx: pt.x, sy: pt.y, moved: false }; canvas.setPointerCapture(e.pointerId); draw();
    });
    canvas.addEventListener('pointermove', (e) => {
        if (!drag) return; const pt = toLocal(e), it = st.items[drag.i];
        if (!drag.moved) { if (Math.hypot(pt.x - drag.sx, pt.y - drag.sy) < 6) return; if (st.config.layout !== 'freeform') bake(); const [W, H] = SIZES[st.config.aspect] || SIZES.story; Object.assign(drag, { ox: it.x, oy: it.y, rect: metrics(W, H, st.config, st).rect }); }
        it.x = Math.max(-0.2, Math.min(1.2, drag.ox + (pt.x - drag.sx) / drag.rect.w)); it.y = Math.max(-0.2, Math.min(1.2, drag.oy + (pt.y - drag.sy) / drag.rect.h)); drag.moved = true; draw();
    });
    const endDrag = () => { if (drag?.moved) commit(); drag = null; };
    canvas.addEventListener('pointerup', endDrag); canvas.addEventListener('pointercancel', endDrag);

    /* ---- item selecionado ---- */
    const selPanel = $('[data-selection]'), selSize = $('[data-sel-size]'), selRot = $('[data-sel-rot]');
    const cur = () => st.items.find((i) => i.key === selected);
    function syncSel() {
        const it = cur(); selPanel.hidden = !it;
        if (it) { const i = st.items.indexOf(it), p = st.cache[i]; const [W, H] = SIZES[st.config.aspect] || SIZES.story, rc = metrics(W, H, st.config, st).rect, m = Math.min(rc.w, rc.h); selSize.value = Math.round((it.s ?? (p ? p.s / m : 0.3)) * 100) || 30; selRot.value = Math.round(it.r ?? p?.r ?? 0); $('[data-sel-name]').textContent = it.album?.title || ''; }
        $$('[data-items] li').forEach((li) => li.classList.toggle('is-sel', li.dataset.key === selected));
    }
    const ensureFree = () => { if (st.config.layout !== 'freeform') bake(); };
    selSize.addEventListener('input', () => { const it = cur(); if (!it) return; ensureFree(); it.s = Number(selSize.value) / 100; draw(); });
    selRot.addEventListener('input', () => { const it = cur(); if (!it) return; ensureFree(); it.r = Number(selRot.value); draw(); });
    selSize.addEventListener('change', commit); selRot.addEventListener('change', commit);
    const zmove = (dir) => { const it = cur(); if (!it) return; ensureFree(); const zs = st.items.map((x, i) => x.z ?? st.cache[i]?.z ?? i); st.items.forEach((x, j) => { x.z = zs[j]; }); it.z = dir > 0 ? Math.max(...zs) + 1 : Math.min(...zs) - 1; [...st.items].sort((a, b) => a.z - b.z).forEach((x, j) => { x.z = j; }); draw(); commit(); };
    $('[data-sel-front]').addEventListener('click', () => zmove(1)); $('[data-sel-back]').addEventListener('click', () => zmove(-1));
    $('[data-sel-remove]').addEventListener('click', () => removeItem(selected));

    /* ---- itens ---- */
    const MAX = 40;
    function renderItems() {
        list.innerHTML = '';
        st.items.forEach((it, i) => {
            const li = document.createElement('li'); li.dataset.key = it.key; li.tabIndex = 0;
            li.innerHTML = `<span class="pos">${i + 1}</span><img alt="" loading="lazy" width="40" height="40"><span class="t"><b></b><small></small></span><span class="ib"><button type="button" data-up aria-label="Mover para cima">↑</button><button type="button" data-down aria-label="Mover para baixo">↓</button><button type="button" data-rm aria-label="Remover">×</button></span>`;
            if (it.album?.cover) li.querySelector('img').src = it.album.cover; else li.querySelector('img').remove();
            li.querySelector('b').textContent = it.album?.title || 'Item';
            li.querySelector('small').innerHTML = `<i class="src src-${it.src}">${it.src === 'sp' ? 'Spotify' : 'Track Score'}</i> ${{ album: 'Álbum', artist: 'Artista', track: 'Música' }[it.kind] || ''}${it.album?.artist ? ` · ${it.album.artist.replace(/</g, '&lt;')}` : ''}`;
            li.addEventListener('click', (e) => { if (e.target.closest('button')) return; selected = it.key; syncSel(); draw(); });
            li.querySelector('[data-up]').disabled = i === 0; li.querySelector('[data-down]').disabled = i === st.items.length - 1;
            li.querySelector('[data-up]').addEventListener('click', () => move(i, -1)); li.querySelector('[data-down]').addEventListener('click', () => move(i, 1));
            li.querySelector('[data-rm]').addEventListener('click', () => removeItem(it.key));
            list.appendChild(li);
        });
        $('[data-empty]').hidden = st.items.length > 0; countEl.textContent = `${st.items.length}/${MAX}`; syncSel(); markAdded();
    }
    function move(i, d) { const j = i + d; if (j < 0 || j >= st.items.length) return; [st.items[i], st.items[j]] = [st.items[j], st.items[i]]; if (st.config.layout === 'freeform') { const a = st.items[i], b = st.items[j]; [a.z, b.z] = [b.z, a.z]; } renderItems(); draw(); commit(); }
    function removeItem(key) { const i = st.items.findIndex((x) => x.key === key); if (i < 0) return; st.items.splice(i, 1); if (selected === key) selected = null; renderItems(); draw(); commit(); }
    function pushItem(raw) {
        if (st.items.length >= MAX || st.items.some((x) => x.key === raw.key)) return false;
        albums.set(raw.key, raw.album);
        const it = { key: raw.key, src: raw.src, kind: raw.kind, album: raw.album };
        if (raw.ref) it.ref = raw.ref; if (raw.src === 'sp') { it.n = raw.album.title; it.a = raw.album.artist; if (raw.i) it.i = raw.i; }
        if (st.config.layout === 'freeform') Object.assign(it, { x: 0.3 + Math.random() * 0.4, y: 0.3 + Math.random() * 0.4, s: 0.3, r: 0, z: st.items.length });
        st.items.push(it); cover(it.album, it.key); return true;
    }
    function markAdded() { $$('[data-results] li').forEach((li) => { const on = st.items.some((x) => x.key === li.dataset.key); li.classList.toggle('is-added', on); const b = li.querySelector('button'); b.textContent = on ? 'Adicionado' : 'Adicionar'; b.disabled = on; }); }

    /* ---- fontes: Track Score, Spotify e misto ---- */
    const mode = () => $('[data-mode]:checked')?.value || 'add';
    const srcNote = $('[data-src-note]');
    async function loadSource(s, { limit = 12, range, listId, replace } = {}) {
        const qs = new URLSearchParams({ s, limit }); if (range) qs.set('range', range); if (listId) qs.set('list', listId);
        const r = await fetch(`${P.urls.source}?${qs}`, { headers: { Accept: 'application/json' } });
        const j = await r.json().catch(() => ({}));
        if (!r.ok) { const e = new Error(j.error || 'Não foi possível carregar esses dados agora.'); e.code = j.code; throw e; }
        if (replace) { st.items = []; selected = null; }
        let added = 0; j.items.forEach((it) => { if (pushItem(it)) added++; });
        if (j.meta?.period) { st.config.meta = { ...(st.config.meta || {}), period: j.meta.period }; }
        return { ...j, added };
    }
    async function addSource(btn, s, opts = {}) {
        busy(btn, true); srcNote.textContent = '';
        try {
            const r = await loadSource(s, { ...opts, replace: mode() === 'replace' });
            renderItems(); draw(); commit(); refreshState();
            srcNote.textContent = r.items.length ? `${r.added} de ${r.items.length} adicionados — ${r.meta.label}${r.meta.period ? ` (${r.meta.period})` : ''}.${r.meta.note ? ` ${r.meta.note}` : ''}${r.added < r.items.length ? ' Os demais já estavam na colagem ou o limite de 40 foi atingido.' : ''}` : (r.meta.note || 'Nada para adicionar aqui ainda.');
            if (!r.items.length) toast('info', r.meta.note || 'Você ainda não tem itens nessa categoria.');
        } catch (e) { srcNote.textContent = e.message; toast('error', e.message); } finally { busy(btn, false); }
    }
    $$('[data-source]').forEach((b) => b.addEventListener('click', () => {
        const s = b.dataset.source, opts = { limit: Number(b.dataset.limit || 12) };
        if (s.startsWith('sp.')) opts.range = $('[data-range]')?.value || 'medium_term';
        if (s === 'ts.list') { opts.listId = $('[data-list-pick]')?.value; if (!opts.listId) { toast('info', 'Escolha uma lista.'); return; } }
        addSource(b, s, opts);
    }));

    /* busca de álbuns da conta */
    const results = $('[data-results]'); let next = null, timer, ctrl;
    async function search(q, append = false) {
        ctrl?.abort(); ctrl = new AbortController(); const status = $('[data-search-state]'); status.textContent = 'Buscando…';
        try {
            const url = append && next ? next : `${P.urls.search}?q=${encodeURIComponent(q)}`;
            const r = await fetch(url, { headers: { Accept: 'application/json' }, signal: ctrl.signal }); if (!r.ok) throw new Error();
            const j = await r.json(); next = j.next; if (!append) results.innerHTML = '';
            j.data.forEach((a) => { const li = document.createElement('li'); li.dataset.key = a.key; li.innerHTML = '<img alt="" loading="lazy" width="40" height="40"><span class="t"><b></b><small></small></span><button type="button" class="btn-soft sm">Adicionar</button>'; if (a.album.cover) li.querySelector('img').src = a.album.cover; else li.querySelector('img').remove(); li.querySelector('b').textContent = a.album.title; li.querySelector('small').textContent = a.album.artist; li.querySelector('button').addEventListener('click', () => { if (st.items.length >= MAX) { toast('warning', 'Uma colagem aceita até 40 itens.'); return; } if (pushItem(a)) { renderItems(); draw(); commit(); } }); results.appendChild(li); });
            status.textContent = j.data.length || append ? '' : 'Nenhum álbum seu encontrado. Avalie ou adicione álbuns à biblioteca para usá-los aqui.';
            $('[data-more]').hidden = !next; markAdded();
        } catch (e) { if (e.name !== 'AbortError') status.textContent = 'Não foi possível buscar agora.'; }
    }
    $('[data-q]').addEventListener('input', (e) => { clearTimeout(timer); timer = setTimeout(() => search(e.target.value.trim()), 300); });
    $('[data-more]').addEventListener('click', () => search('', true));

    /* ---- galeria de modelos (prévias desenhadas com o mesmo motor) ---- */
    const gallery = $('[data-gallery]');
    function sampleItems(t) { return Array.from({ length: t.sample }, (_, i) => ({ key: `s${i}`, src: t.group === 'sp' ? 'sp' : i % 2 && t.group === 'mix' ? 'sp' : 'ts', kind: t.round && !(t.split && i >= t.sample / 2) ? 'artist' : 'album', album: { kind: t.round && !(t.split && i >= t.sample / 2) ? 'artist' : 'album' } })); }
    const tplConfig = (t) => { const c = clone(DEFAULTS); Object.assign(c, t.cfg, { show: { ...SHOW_OFF, ...t.cfg.show }, aspect: 'story', meta: { period: t.group === 'ts' ? null : 'Últimos 6 meses' } }); return c; };
    gallery.innerHTML = Object.entries(GROUP_NAMES).map(([g, label]) => `<section class="gal-group"><h3>${label}</h3><div class="gal-row">${TEMPLATES.filter((t) => t.group === g).map((t) => `<button type="button" class="tpl" data-tpl="${t.id}" aria-label="Usar o modelo ${t.name}"><canvas width="144" height="256"></canvas><b>${t.name}</b><small>${t.desc}</small></button>`).join('')}</div></section>`).join('');
    window.drawThumbs = () => TEMPLATES.forEach((t) => { const c = $(`[data-tpl="${t.id}"] canvas`, gallery); if (!c || !c.offsetParent) return; render(c.getContext('2d'), 144, 256, { title: 'Título', description: '', config: tplConfig(t), items: sampleItems(t), sample: true }, {}); });
    $$('[data-tpl]', gallery).forEach((b) => b.addEventListener('click', () => applyTemplate(TEMPLATES.find((t) => t.id === b.dataset.tpl), b)));
    async function applyTemplate(t, btn) {
        const needSp = t.src.some(([s]) => s.startsWith('sp.'));
        if (needSp && !spotify.connected) { toast('info', 'Esse modelo usa dados do Spotify. Conecte o Spotify para usá-lo.'); goStep(1); return; }
        busy(btn, true);
        try {
            const keepTitle = st.title; st.config = { ...tplConfig(t), meta: { period: null } }; st.items = []; selected = null;
            let failed = null;
            for (const [s, limit] of t.src) {
                try {
                    const opts = { limit }; if (s.startsWith('sp.')) opts.range = t.range || $('[data-range]')?.value || 'medium_term';
                    if (s === 'ts.list') { opts.listId = $('[data-list-pick]')?.value || P.sources.lists[0]?.id; if (!opts.listId) throw new Error('Você ainda não tem listas com álbuns.'); }
                    await loadSource(s, opts);
                } catch (e) { failed = e.message; }
            }
            st.title = keepTitle; syncUI(); syncAspect(); draw(); commit(); refreshState();
            if (failed) toast('warning', `Modelo aplicado, mas parte do conteúdo não carregou: ${failed}`);
            else if (!st.items.length) toast('info', 'Modelo aplicado. Você ainda não tem itens dessa categoria: escolha o conteúdo no primeiro passo.');
            else toast('success', `Modelo "${t.name}" aplicado.`);
        } finally { busy(btn, false); }
    }

    /* ---- fundos ---- */
    const bgBox = $('[data-bgs]');
    bgBox.innerHTML = Object.entries(BG_GROUPS).map(([g, label]) => `<section class="bg-group"><h3>${label}</h3><div class="bg-row">${Object.entries(BG).filter(([, b]) => b.group === g && !b.legacy).map(([id, b]) => `<button type="button" class="bgs" data-bg="${id}" aria-pressed="false" aria-label="Fundo ${b.label}"><canvas width="54" height="96"></canvas><span>${b.label}</span></button>`).join('')}</div></section>`).join('');
    const bgThumbs = () => $$('[data-bg] canvas', bgBox).forEach((c) => { if (!c.offsetParent) return; const id = c.parentElement.dataset.bg, b = BG[id], g = c.getContext('2d', { willReadFrequently: true }); g.clearRect(0, 0, 54, 96); b.paint(g, 54, 96, { c1: st.config.c1 || '#0f1722', c2: st.config.c2 || '#344c65', intensity: st.config.intensity ?? 60, coverColor: b.dynamic ? avgColor(st.items) : null }); });
    const baseDraw = window.drawThumbs; window.drawThumbs = () => { baseDraw(); bgThumbs(); };
    $$('[data-bg]', bgBox).forEach((b) => b.addEventListener('click', () => { st.config.bg = b.dataset.bg; syncUI(); draw(); commit(); refreshState(); }));

    /* ---- ações ---- */
    let savingNow = false;
    async function save(btn) {
        if (savingNow) return { ok: false, message: 'Já estamos salvando.' };
        savingNow = true; busy(btn, true);
        try {
            const r = await fetch(P.urls.save, { method: 'PUT', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf }, body: JSON.stringify({ title: st.title || 'Minha colagem', description: st.description, is_public: st.isPublic, config: st.config, items: st.items.map(storedItem) }) });
            if (r.status === 422) { const j = await r.json(); const m = Object.values(j.errors || {})[0]?.[0] || 'Revise os dados da colagem.'; toast('error', m); return { ok: false, message: m }; }
            if (!r.ok) throw new Error();
            saved = snap(); clearDraft(); refreshState(); toast('success', 'Colagem salva.'); return { ok: true };
        } catch { toast('error', 'Sem conexão. Suas alterações continuam aqui; tente salvar de novo.'); return { ok: false, message: 'Sem conexão com o servidor.' }; }
        finally { savingNow = false; busy(btn, false); saveBtn.disabled = snap() === saved; }
    }
    /* proteção de saída + rascunho local (só neste aparelho): restaurável se a aba for interrompida */
    const draftKey = `ts:draft:${document.querySelector('meta[name="ts-user"]')?.content || 'guest'}:collage:${P.id}`;
    let draftTimer; const clearDraft = () => { clearTimeout(draftTimer); try { localStorage.removeItem(draftKey); } catch { /* sem storage */ } };
    function persistDraft() { clearTimeout(draftTimer); draftTimer = setTimeout(() => { try { if (snap() !== saved) localStorage.setItem(draftKey, JSON.stringify({ at: Date.now(), snap: snap(), albums: Object.fromEntries(albums) })); else localStorage.removeItem(draftKey); } catch { /* sem storage */ } }, 800); }
    register({ name: 'Colagem', isDirty: () => snap() !== saved && !savingNow, save: () => save(saveBtn), discard: () => { clearDraft(); } });
    try {
        const d = JSON.parse(localStorage.getItem(draftKey) || 'null');
        if (d && Date.now() - d.at < 7 * 864e5 && d.snap !== saved) {
            const bar = document.createElement('div'); bar.className = 'draft-bar'; bar.setAttribute('role', 'status');
            bar.innerHTML = '<span>Há uma edição desta colagem que não foi salva.</span><button type="button" class="btn-text" data-d="restore">Restaurar</button><button type="button" class="btn-text" data-d="drop">Descartar</button>';
            $('.col-head').after(bar);
            bar.addEventListener('click', (e) => { const a = e.target.dataset?.d; if (!a) return; if (a === 'restore') { Object.entries(d.albums || {}).forEach(([k, v]) => albums.set(k, v)); apply(d.snap); commit(); } else clearDraft(); bar.remove(); });
        } else if (d) clearDraft();
    } catch { /* rascunho inválido: ignora */ }

    const actions = {
        undo, redo, save: () => { save(saveBtn); },
        reset: () => { const keep = st.items; st.config = { ...clone(DEFAULTS), aspect: st.config.aspect }; st.items.forEach((i) => { delete i.x; delete i.y; delete i.s; delete i.r; delete i.z; }); st.items = keep; selected = null; syncUI(); syncAspect(); draw(); commit(); toast('info', 'Aparência restaurada. Use Desfazer para voltar.'); },
        download: (b) => doExport(b, false, $('[data-export-aspect]')?.value), share: (b) => doExport(b, true, $('[data-export-aspect]')?.value),
        copy: () => { if (!st.isPublic) { toast('warning', 'Ative o link público e salve para compartilhar.'); return; } if (snap() !== saved) { toast('warning', 'Salve a colagem antes de copiar o link.'); return; } navigator.clipboard.writeText(P.urls.public).then(() => toast('success', 'Link copiado.'), () => toast('error', 'Não foi possível copiar.')); },
    };
    $$('[data-act]').forEach((b) => b.addEventListener('click', () => actions[b.dataset.act]?.(b)));
    document.addEventListener('keydown', (e) => {
        if (e.target.matches('input, textarea, select')) return;
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'z') { e.preventDefault(); e.shiftKey ? redo() : undo(); }
        else if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'y') { e.preventDefault(); redo(); }
        else if ((e.key === 'Delete' || e.key === 'Backspace') && selected !== null && !e.target.closest('[data-step-btn]')) { e.preventDefault(); removeItem(selected); }
    });

    st.items.forEach((i) => cover(i.album, i.key));
    document.fonts.load(`700 40px ${FONT}`).finally(() => { syncUI(); syncAspect(); draw(); refreshState(); search(''); goStep(st.items.length ? 3 : 1); canvas.dataset.ready = '1'; });
}

/* ---- arranque (por último: usa constantes definidas acima) ---- */
if (VIEW) {
    st.items.forEach((i) => cover(i.album, i.key));
    document.fonts.load(`700 40px ${FONT}`).finally(() => { draw(); canvas.dataset.ready = '1'; });
    $$('[data-act]').forEach((b) => b.addEventListener('click', () => { if (b.dataset.act === 'download') doExport(b, false); if (b.dataset.act === 'share') doExport(b, true); if (b.dataset.act === 'copy') navigator.clipboard.writeText(location.href).then(() => toast('success', 'Link copiado.'), () => toast('error', 'Não foi possível copiar.')); }));
} else initEditor();
