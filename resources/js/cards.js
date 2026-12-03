/* Editor de Music Cards.
   A imagem é desenhada em <canvas> no próprio navegador a partir dos dados da avaliação (window.__card).
   Nada é enviado nem guardado no servidor, exceto as preferências, e só quando o usuário clica em "Salvar preferências". */
import '../css/cards.css';

const card = window.__card;
const $ = (s, r = document) => r.querySelector(s);
const $$ = (s, r = document) => [...r.querySelectorAll(s)];
const toast = (t, m, o) => window.TrackScore?.toast?.[t]?.(m, o);

const FORMATS = { story: [1080, 1920], post: [1080, 1350], square: [1080, 1080] };
const FORMAT_NAME = { story: 'story', post: 'post', square: 'quadrado' };
const FONTS = {
    sans: '"Plus Jakarta Sans Variable", "Inter Variable", system-ui, sans-serif',
    serif: '"Newsreader Variable", Georgia, "Times New Roman", serif',
    neutral: '"Inter Variable", system-ui, -apple-system, "Segoe UI", sans-serif',
};
const NAVY = '#0A1F44', BLUE = '#1F5FD6';
const LOGO = ['M32,32L24.59,21.81L32,3Z', 'M32,32L32,3L39.41,21.81Z', 'M32,32L39.41,21.81L59.58,23.04Z', 'M32,32L59.58,23.04L43.98,35.89Z', 'M32,32L43.98,35.89L49.05,55.46Z', 'M32,32L49.05,55.46L32,44.6Z', 'M32,32L32,44.6L14.95,55.46Z', 'M32,32L14.95,55.46L20.02,35.89Z', 'M32,32L20.02,35.89L4.42,23.04Z', 'M32,32L4.42,23.04L24.59,21.81Z'].map((d) => new Path2D(d));

const DEF = { template: 'cinematic', format: 'story', bg: 'blur', solid: '#F4F6FA', coverSize: 78, coverAlign: 'center', shadow: true, radius: 12, font: 'sans', scale: 100, weight: 'bold', align: 'center', ratingStyle: 'both', showBody: true, showDate: true, showUser: true, showBrand: true };
const TPL = {
    cinematic: { bg: 'blur', coverSize: 78, coverAlign: 'center', shadow: true, radius: 12, font: 'sans', weight: 'bold', align: 'center', ratingStyle: 'both' },
    editorial: { bg: 'light', coverSize: 64, coverAlign: 'left', shadow: false, radius: 0, font: 'serif', weight: 'regular', align: 'left', ratingStyle: 'both' },
    classic: { bg: 'derived', coverSize: 78, coverAlign: 'left', shadow: true, radius: 12, font: 'sans', weight: 'bold', align: 'left', ratingStyle: 'stars' },
    minimal: { bg: 'solid', solid: '#F4F6FA', coverSize: 48, coverAlign: 'left', shadow: false, radius: 12, font: 'neutral', weight: 'bold', align: 'left', ratingStyle: 'number' },
};

/* ---------------------------------------------------------------- estado */
const saved = card.prefs && !Array.isArray(card.prefs) ? card.prefs : {};
let st = { ...DEF, ...TPL[saved.template || DEF.template] };
for (const k of Object.keys(DEF)) if (k in saved && typeof saved[k] === typeof DEF[k]) st[k] = saved[k];
if (card.spoiler) st.showBody = false;          // avaliação com spoiler: trecho começa desligado

/* ---------------------------------------------------------------- utilidades de cor */
const hex = ([r, g, b]) => `rgb(${r | 0} ${g | 0} ${b | 0})`;
const mix = (a, b, t) => a.map((v, i) => v + (b[i] - v) * t);
const lum = ([r, g, b]) => (0.2126 * r + 0.7152 * g + 0.0722 * b) / 255;
const parseHex = (h) => { const m = /^#?([0-9a-f]{6})$/i.exec(h || ''); return m ? [0, 2, 4].map((i) => parseInt(m[1].slice(i, i + 2), 16)) : [244, 246, 250]; };

/* ---------------------------------------------------------------- capa */
const cover = { img: null, avg: [31, 95, 214], failed: false, loading: false };
function loadCover() {
    return new Promise((resolve) => {
        if (!card.cover) { cover.failed = true; return resolve(); }
        const img = new Image();
        img.crossOrigin = 'anonymous';
        img.onload = () => {
            cover.img = img;
            try {
                const c = document.createElement('canvas'); c.width = c.height = 24;
                const x = c.getContext('2d', { willReadFrequently: true });
                x.drawImage(img, 0, 0, 24, 24);
                const d = x.getImageData(0, 0, 24, 24).data;
                let r = 0, g = 0, b = 0, w = 0;
                for (let i = 0; i < d.length; i += 4) {
                    const mx = Math.max(d[i], d[i + 1], d[i + 2]), mn = Math.min(d[i], d[i + 1], d[i + 2]);
                    const wt = 0.15 + (mx ? (mx - mn) / mx : 0);   // cores vivas pesam mais
                    r += d[i] * wt; g += d[i + 1] * wt; b += d[i + 2] * wt; w += wt;
                }
                cover.avg = [r / w, g / w, b / w];
            } catch { /* canvas sem leitura: mantém a cor padrão */ }
            resolve();
        };
        img.onerror = () => { cover.failed = true; resolve(); };
        img.src = card.cover;
    });
}

/* ---------------------------------------------------------------- tema (cores de fundo e texto) */
function theme(p) {
    const a = cover.avg, has = !!cover.img;
    switch (p.bg) {
        case 'light': return { kind: 'flat', base: [246, 243, 236], fg: NAVY, fg2: 'rgb(10 31 68 / .62)', star: BLUE, starOff: 'rgb(10 31 68 / .16)', rule: 'rgb(10 31 68 / .2)', light: true };
        case 'dark': return { kind: 'flat', base: [11, 18, 32], fg: '#fff', fg2: 'rgb(255 255 255 / .68)', star: '#fff', starOff: 'rgb(255 255 255 / .22)', rule: 'rgb(255 255 255 / .22)' };
        case 'solid': { const b = parseHex(p.solid), l = lum(b) > 0.55; return { kind: 'flat', base: b, fg: l ? NAVY : '#fff', fg2: l ? 'rgb(10 31 68 / .62)' : 'rgb(255 255 255 / .7)', star: l ? BLUE : '#fff', starOff: l ? 'rgb(10 31 68 / .16)' : 'rgb(255 255 255 / .22)', rule: l ? 'rgb(10 31 68 / .2)' : 'rgb(255 255 255 / .22)', light: l }; }
        case 'derived': return { kind: 'derived', base: has ? mix(a, [6, 12, 28], 0.62) : [16, 36, 80], fg: '#fff', fg2: 'rgb(255 255 255 / .7)', star: '#fff', starOff: 'rgb(255 255 255 / .24)', rule: 'rgb(255 255 255 / .22)' };
        case 'gradient': return { kind: 'gradient', base: has ? mix(a, [6, 12, 28], 0.4) : [31, 95, 214], to: has ? mix(a, [6, 12, 28], 0.85) : [10, 31, 68], fg: '#fff', fg2: 'rgb(255 255 255 / .72)', star: '#fff', starOff: 'rgb(255 255 255 / .26)', rule: 'rgb(255 255 255 / .24)' };
        default: return { kind: 'blur', base: [8, 14, 30], fg: '#fff', fg2: 'rgb(255 255 255 / .74)', star: '#fff', starOff: 'rgb(255 255 255 / .26)', rule: 'rgb(255 255 255 / .26)' };
    }
}

function paintBackground(ctx, W, H, th) {
    if (th.kind === 'blur' && cover.img) {
        const img = cover.img, step = (w, h) => { const c = document.createElement('canvas'); c.width = w; c.height = h; const x = c.getContext('2d'); x.imageSmoothingQuality = 'high'; return [c, x]; };
        const sw = Math.ceil(W / 28), sh = Math.ceil(H / 28), rs = Math.max(sw / img.width, sh / img.height);
        const [c1, x1] = step(sw, sh);
        x1.drawImage(img, (sw - img.width * rs) / 2, (sh - img.height * rs) / 2, img.width * rs, img.height * rs);
        const [c2, x2] = step(sw * 4, sh * 4);               // ampliação em duas etapas = desfoque suave sem depender de ctx.filter
        x2.drawImage(c1, 0, 0, c2.width, c2.height);
        ctx.imageSmoothingQuality = 'high';
        ctx.drawImage(c2, 0, 0, W, H);
        ctx.fillStyle = 'rgb(5 10 24 / .42)'; ctx.fillRect(0, 0, W, H);
        const g = ctx.createLinearGradient(0, 0, 0, H); g.addColorStop(0, 'rgb(0 0 0 / .05)'); g.addColorStop(1, 'rgb(0 0 0 / .45)');
        ctx.fillStyle = g; ctx.fillRect(0, 0, W, H);
    } else if (th.kind === 'derived') {
        const g = ctx.createLinearGradient(0, 0, 0, H); g.addColorStop(0, hex(mix(th.base, [255, 255, 255], 0.06))); g.addColorStop(1, hex(mix(th.base, [0, 0, 0], 0.35)));
        ctx.fillStyle = g; ctx.fillRect(0, 0, W, H);
    } else if (th.kind === 'gradient') {
        const g = ctx.createLinearGradient(0, 0, W * 0.4, H); g.addColorStop(0, hex(th.base)); g.addColorStop(1, hex(th.to));
        ctx.fillStyle = g; ctx.fillRect(0, 0, W, H);
    } else {
        ctx.fillStyle = hex(th.base); ctx.fillRect(0, 0, W, H);
    }
}

/* ---------------------------------------------------------------- primitivas de desenho */
const rrect = (ctx, x, y, w, h, r) => { ctx.beginPath(); if (r > 0) ctx.roundRect(x, y, w, h, r); else ctx.rect(x, y, w, h); };

function drawCover(ctx, x, y, s, p, th) {
    const r = Math.min(p.radius, s / 2);
    if (p.shadow) { ctx.save(); ctx.shadowColor = 'rgb(0 0 0 / .5)'; ctx.shadowBlur = s * 0.1; ctx.shadowOffsetY = s * 0.04; ctx.fillStyle = '#000'; rrect(ctx, x, y, s, s, r); ctx.fill(); ctx.restore(); }
    ctx.save(); rrect(ctx, x, y, s, s, r); ctx.clip();
    if (cover.img) {
        const iw = cover.img.width, ih = cover.img.height, m = Math.min(iw, ih);
        ctx.imageSmoothingQuality = 'high';
        ctx.drawImage(cover.img, (iw - m) / 2, (ih - m) / 2, m, m, x, y, s, s);
    } else {
        const g = ctx.createLinearGradient(x, y, x + s, y + s); g.addColorStop(0, '#2b4a86'); g.addColorStop(1, '#0f2147');
        ctx.fillStyle = g; ctx.fillRect(x, y, s, s);
        ctx.fillStyle = 'rgb(255 255 255 / .55)'; ctx.font = `600 ${s * 0.4}px ${FONTS.sans}`; ctx.textAlign = 'center'; ctx.textBaseline = 'middle'; ctx.fillText('♪', x + s / 2, y + s / 2);
    }
    ctx.restore();
    ctx.save(); ctx.strokeStyle = th.light ? 'rgb(10 31 68 / .12)' : 'rgb(255 255 255 / .14)'; ctx.lineWidth = 2; rrect(ctx, x + 1, y + 1, s - 2, s - 2, Math.max(0, r - 1)); ctx.stroke(); ctx.restore();
}

function starPath(ctx, cx, cy, R) {
    ctx.beginPath();
    for (let i = 0; i < 10; i++) { const a = -Math.PI / 2 + (i * Math.PI) / 5, r = i % 2 ? R * 0.48 : R; ctx.lineTo(cx + Math.cos(a) * r, cy + Math.sin(a) * r); }
    ctx.closePath();
}
function drawStars(ctx, x, y, size, rating, th) {
    const gap = size * 0.18;
    for (let i = 0; i < 5; i++) {
        const cx = x + i * (size + gap) + size / 2, cy = y + size / 2, fill = Math.max(0, Math.min(1, rating - i));
        ctx.fillStyle = th.starOff; starPath(ctx, cx, cy, size / 2); ctx.fill();
        if (fill > 0) { ctx.save(); ctx.beginPath(); ctx.rect(cx - size / 2, cy - size / 2, size * fill, size); ctx.clip(); ctx.fillStyle = th.star; starPath(ctx, cx, cy, size / 2); ctx.fill(); ctx.restore(); }
    }
    return 5 * size + 4 * gap;
}
function drawMark(ctx, x, y, s, th) {
    ctx.save(); ctx.translate(x, y); ctx.scale(s / 64, s / 64);
    LOGO.forEach((pth, i) => { ctx.fillStyle = i % 2 ? (th.light ? BLUE : '#7fa8ff') : (th.light ? NAVY : '#fff'); ctx.fill(pth); });
    ctx.restore();
}

function wrap(ctx, text, maxW, maxLines) {
    const words = text.replace(/\s+/g, ' ').trim().split(' ').filter(Boolean), lines = [];
    let cur = '', i = 0;
    for (; i < words.length; i++) {
        let w = words[i];
        while (ctx.measureText(w).width > maxW) {           // palavra maior que a linha: quebra por caractere
            let k = w.length; while (k > 1 && ctx.measureText(w.slice(0, k)).width > maxW) k--;
            if (cur) { lines.push(cur); cur = ''; if (lines.length >= maxLines) break; }
            lines.push(w.slice(0, k)); w = w.slice(k);
            if (lines.length >= maxLines) break;
        }
        if (lines.length >= maxLines) break;
        const t = cur ? `${cur} ${w}` : w;
        if (ctx.measureText(t).width <= maxW) cur = t; else { lines.push(cur); cur = w; if (lines.length >= maxLines) { cur = ''; break; } }
    }
    if (cur && lines.length < maxLines) lines.push(cur);
    const truncated = i < words.length && words.length > 0 && lines.join(' ').split(' ').length < words.length;
    if (truncated && lines.length) {
        let l = lines[lines.length - 1];
        while (l && ctx.measureText(`${l}…`).width > maxW) l = l.slice(0, -1);
        lines[lines.length - 1] = `${l.replace(/[\s,.;:!?-]+$/, '')}…`;
    }
    return lines;
}
const ellipsize = (ctx, t, maxW) => { if (ctx.measureText(t).width <= maxW) return t; while (t.length > 1 && ctx.measureText(`${t}…`).width > maxW) t = t.slice(0, -1); return `${t}…`; };
const fmtRating = (r) => (r % 1 === 0 ? String(r) : r.toFixed(1).replace('.', ','));

/* ---------------------------------------------------------------- bloco de texto (título, artista, nota, trecho, assinatura) */
function textBlock(ctx, p, th, x, y, w, maxH, o) {
    const k = p.scale / 100, al = o.align, ax = al === 'center' ? x + w / 2 : x;
    const heavy = p.font === 'serif' ? (p.weight === 'bold' ? 600 : 500) : (p.weight === 'bold' ? 750 : 600);
    const reg = p.font === 'serif' ? 400 : 500;
    const family = FONTS[p.font];
    const out = [];
    let h = 0;

    // título: reduz a fonte até caber em N linhas
    let ts = (o.titleSize || 76) * k, tl;
    const maxTitleLines = o.titleLines || 3;
    for (; ts >= 34 * k; ts -= 4) { ctx.font = `${heavy} ${ts}px ${family}`; tl = wrap(ctx, card.title, w, maxTitleLines + 1); if (tl.length <= maxTitleLines) break; }
    ctx.font = `${heavy} ${ts}px ${family}`; tl = wrap(ctx, card.title, w, maxTitleLines);
    const tlh = ts * 1.1;
    out.push({ t: 'text', lines: tl, font: ctx.font, color: th.fg, lh: tlh, y: h }); h += tl.length * tlh;

    // artista
    const as = (o.artistSize || 38) * k;
    ctx.font = `${reg + 100 > 700 ? 600 : reg + 100} ${as}px ${family}`;
    const al2 = wrap(ctx, card.artist || '', w, 2);
    if (al2.length) { h += 14 * k; out.push({ t: 'text', lines: al2, font: ctx.font, color: th.fg2, lh: as * 1.25, y: h }); h += al2.length * as * 1.25; }

    // nota
    if (p.ratingStyle !== 'none') {
        h += (o.ratingGap || 34) * k;
        const ss = (o.starSize || 54) * k, ns = (o.numSize || 96) * k;
        const numFont = `${p.font === 'serif' ? 500 : 750} ${ns}px ${p.font === 'neutral' ? FONTS.neutral : p.font === 'serif' ? FONTS.serif : FONTS.sans}`;
        const starsW = 5 * ss + 4 * ss * 0.18;
        ctx.font = numFont; const numW = ctx.measureText(fmtRating(card.rating)).width;
        let rh;
        if (p.ratingStyle === 'stars') rh = ss;
        else if (p.ratingStyle === 'number') rh = ns * 0.86;
        else if (numW + 28 * k + starsW <= w) rh = Math.max(ns, ss); else rh = ns + 16 * k + ss;
        out.push({ t: 'rating', y: h, h: rh, ss, ns, numFont, numW, starsW, style: p.ratingStyle });
        h += rh;
    }

    // trecho do comentário (flexível: ocupa o espaço que sobrar)
    const bs = (o.bodySize || 34) * k, blh = bs * 1.45;
    const fixed = h + (card.date || p.showUser ? 40 * k : 0);
    let bodyLines = [];
    const body = (card.body || '').trim();
    if (p.showBody && body) {
        ctx.font = `${o.bodyItalic ? 'italic ' : ''}${reg}px`.replace('px', '') + ` ${bs}px ${family}`;
        const bodyFont = ctx.font;
        const gap = (o.bodyGap || 40) * k;
        const room = Math.floor((maxH - fixed - gap) / blh);
        const lines = Math.min(room, o.bodyCap || 6);
        if (lines >= 2) { bodyLines = wrap(ctx, `“${body}”`, w - (o.bodyIndent || 0), lines); h += gap; out.push({ t: 'text', lines: bodyLines, font: bodyFont, color: th.fg, lh: blh, y: h, alpha: 0.92, indent: o.bodyIndent || 0 }); h += bodyLines.length * blh; }
    }

    // assinatura: nome · @usuário · data
    const parts = [];
    if (p.showUser) parts.push(`${card.name}  ${card.username}`);
    if (p.showDate) parts.push(card.date);
    if (parts.length) {
        const ms = 27 * k; ctx.font = `600 ${ms}px ${FONTS.neutral}`;
        h += 36 * k;
        const one = parts.join('   ·   ');
        const ml = ctx.measureText(one).width <= w ? [one] : parts.map((x) => ellipsize(ctx, x, w));   // coluna estreita: uma informação por linha
        out.push({ t: 'text', lines: ml, font: ctx.font, color: th.fg2, lh: ms * 1.3, y: h });
        h += ml.length * ms * 1.3;
    }

    return { items: out, h, ok: h <= maxH && (!(p.showBody && body) || bodyLines.length >= Math.min(2, 2)), hasBody: bodyLines.length > 0, ax, al, x, w };
}
function paintBlock(ctx, b, y0) {
    ctx.textBaseline = 'top';
    for (const it of b.items) {
        const y = y0 + it.y;
        if (it.t === 'text') {
            ctx.font = it.font; ctx.fillStyle = it.color; ctx.textAlign = b.al === 'center' ? 'center' : 'left';
            ctx.globalAlpha = it.alpha ?? 1;
            it.lines.forEach((l, i) => ctx.fillText(l, b.ax + (b.al === 'center' ? 0 : it.indent || 0), y + i * it.lh));
            ctx.globalAlpha = 1;
        } else {
            const { ss, ns, numFont, numW, starsW, style } = it;
            const th = b.th;
            const drawNum = (nx, ny) => { ctx.font = numFont; ctx.fillStyle = th.fg; ctx.textAlign = 'left'; ctx.fillText(fmtRating(card.rating), nx, ny); };
            const rowW = style === 'stars' ? starsW : style === 'number' ? numW + ns * 0.56 : (numW + 28 * ss / 54 + starsW <= b.w ? numW + 28 * ss / 54 + starsW : Math.max(numW, starsW));
            const sx = b.al === 'center' ? b.x + (b.w - rowW) / 2 : b.x;
            ctx.textBaseline = 'top';
            if (style === 'stars') drawStars(ctx, sx, y, ss, card.rating, th);
            else if (style === 'number') { drawNum(sx, y - ns * 0.12); ctx.font = `600 ${ns * 0.3}px ${FONTS.neutral}`; ctx.fillStyle = th.fg2; ctx.fillText('/ 5', sx + numW + ns * 0.08, y + ns * 0.5); }
            else if (rowW === numW + 28 * ss / 54 + starsW) { drawNum(sx, y + it.h / 2 - ns * 0.62); drawStars(ctx, sx + numW + 28 * ss / 54, y + (it.h - ss) / 2, ss, card.rating, th); }
            else { drawNum(b.al === 'center' ? b.x + (b.w - numW) / 2 : b.x, y - ns * 0.12); drawStars(ctx, b.al === 'center' ? b.x + (b.w - starsW) / 2 : b.x, y + ns + 16 * ss / 54, ss, card.rating, th); }
        }
    }
}

function brand(ctx, W, H, M, th, align) {
    const s = 44; ctx.font = `700 28px ${FONTS.sans}`;
    const tw = ctx.measureText('Track Score').width, total = s + 14 + tw;
    const x = align === 'center' ? (W - total) / 2 : M, y = H - M - s;
    ctx.save(); ctx.globalAlpha = 0.85; drawMark(ctx, x, y, s, th);
    ctx.fillStyle = th.fg; ctx.textAlign = 'left'; ctx.textBaseline = 'middle'; ctx.fillText('Track Score', x + s + 14, y + s / 2 + 1); ctx.restore();
}

/* ---------------------------------------------------------------- composições */
function compose(ctx, W, H, p) {
    const th = theme(p);
    paintBackground(ctx, W, H, th);
    const M = H === 1080 ? 72 : 84, cw = W - M * 2, brandH = p.showBrand ? 44 + 40 : 0;
    const top = H >= 1900 ? 150 : M, bottom = H - M - brandH;
    const avail = bottom - top;
    const cs = p.coverSize / 100;
    const T = p.template;
    let drawn = false;

    // helper: tenta tamanhos de capa decrescentes até o texto caber sem cortes
    const fit = (sFull, minS, textH, gapV) => {
        for (let s = sFull; s >= minS; s -= sFull * 0.04) { const b = textH(s); if (b.ok) return { s, b }; }
        const s = minS; return { s, b: textH(s) };
    };

    if (T === 'classic') {
        // capa de um lado, informações do outro
        const gap = 56, colCover = Math.min(cw * 0.5, cw * 0.5 * (cs / 0.78)), tw = cw - colCover - gap;
        const s = Math.max(cw * 0.3, colCover);
        const w = cw - s - gap;
        const b = textBlock(ctx, { ...p, align: 'left' }, th, 0, 0, w, avail, { align: 'left', titleSize: 60, artistSize: 32, starSize: 40, numSize: 78, bodySize: 29, bodyCap: H >= 1900 ? 12 : H >= 1350 ? 8 : 4, ratingGap: 28, titleLines: 4 });
        b.th = th; b.x = M + s + gap; b.ax = b.x; b.w = w;
        // reposiciona (as posições foram medidas em x=0)
        const blockH = Math.max(s, b.h), y0 = top + Math.max(0, (avail - blockH) / 2);
        drawCover(ctx, M, y0 + (blockH - s) / 2, s, p, th);
        paintBlock(ctx, { ...b, x: M + s + gap, ax: M + s + gap, w }, y0 + (blockH - b.h) / 2);
        drawn = true; void tw;
    } else if (T === 'editorial') {
        // texto primeiro: filete + título grande no topo, depois capa à esquerda com a nota ao lado e o trecho como citação
        ctx.fillStyle = th.fg2; ctx.font = `600 26px ${FONTS.neutral}`; ctx.textBaseline = 'top'; ctx.textAlign = 'left';
        ctx.fillText(card.kind === 'album' ? 'AVALIAÇÃO DE ÁLBUM' : 'AVALIAÇÃO DE MÚSICA', M, top);
        ctx.fillStyle = th.rule; ctx.fillRect(M, top + 48, cw, 2);
        const k = p.scale / 100, heavy = p.weight === 'bold' ? 600 : 500;
        let ts = 96 * k, tl;
        for (; ts >= 44 * k; ts -= 4) { ctx.font = `${heavy} ${ts}px ${FONTS[p.font]}`; tl = wrap(ctx, card.title, cw, 4); if (tl.length <= 3) break; }
        ctx.font = `${heavy} ${ts}px ${FONTS[p.font]}`; tl = wrap(ctx, card.title, cw, 3);
        let y = top + 92; ctx.fillStyle = th.fg; tl.forEach((l, i) => ctx.fillText(l, M, y + i * ts * 1.08)); y += tl.length * ts * 1.08 + 16;
        ctx.font = `400 ${40 * k}px ${FONTS[p.font]}`; ctx.fillStyle = th.fg2; const al = wrap(ctx, card.artist, cw, 2); al.forEach((l, i) => ctx.fillText(l, M, y + i * 48 * k)); y += al.length * 48 * k + 40;
        const room = bottom - y;
        const sFull = cw * 0.52 * (cs / 0.64), sMin = cw * 0.26;
        const colX = (s) => M + s + 48, colW = (s) => cw - s - 48;
        const wantsBody = p.showBody && !!card.body.trim();
        const below = p.coverAlign === 'center' && p.ratingStyle !== 'none', extraH = below ? 150 : 0;   // capa centralizada: a nota vai embaixo dela
        const calc = (s) => { const bodyRoom = room - s - 44 - 80 - extraH; return { ok: !wantsBody || bodyRoom >= 3 * 38 * k * 1.45 + 30, bodyRoom: bodyRoom + 80 }; };
        const { s, b } = fit(Math.min(sFull * (H >= 1900 ? 1.35 : 1), cw * 0.7), sMin, calc);
        drawCover(ctx, p.coverAlign === 'center' ? (W - s) / 2 : M, y, s, p, th);
        // nota ao lado da capa
        if (below) {
            const ns = 104 * k, ss = 46 * k, nt = fmtRating(card.rating);
            ctx.font = `500 ${ns}px ${FONTS[p.font === 'neutral' ? 'neutral' : 'serif']}`; const nw = ctx.measureText(nt).width;
            const showNum = p.ratingStyle !== 'stars', showStars = p.ratingStyle !== 'number', sw = 5 * ss + 4 * ss * 0.18, gap = showNum && showStars ? 28 : 0;
            let rx = (W - ((showNum ? nw : 0) + gap + (showStars ? sw : 0))) / 2; const ry = y + s + 26;
            ctx.textBaseline = 'top'; ctx.textAlign = 'left';
            if (showNum) { ctx.fillStyle = th.fg; ctx.fillText(nt, rx, ry - ns * 0.1); rx += nw + gap; }
            if (showStars) drawStars(ctx, rx, ry + (ns * 0.8 - ss) / 2, ss, card.rating, th);
        } else if (p.ratingStyle !== 'none') {
            const rx = M + s + 48, rw = cw - s - 48, ns = 150 * k, ss = Math.min(46 * k, rw / 6);
            ctx.textBaseline = 'top'; ctx.textAlign = 'left';
            let ry = y + (s - (p.ratingStyle === 'stars' ? ss : p.ratingStyle === 'number' ? ns * 0.9 : ns * 0.9 + ss + 18)) / 2;
            if (p.ratingStyle !== 'stars') { ctx.font = `500 ${ns}px ${FONTS[p.font === 'neutral' ? 'neutral' : 'serif']}`; ctx.fillStyle = th.fg; ctx.fillText(fmtRating(card.rating), rx, ry - ns * 0.1); ry += ns * 0.9 + 18; }
            if (p.ratingStyle !== 'number') drawStars(ctx, rx, ry, ss, card.rating, th);
            if (rw < 200) void 0;
        }
        const by = y + s + 44 + extraH;
        if (p.showBody && card.body.trim() && b.bodyRoom > 0) {
            const bs = 38 * k, blh = bs * 1.45, lines = Math.min(Math.floor((b.bodyRoom - 70) / blh), 8);
            if (lines >= 2) {
                ctx.font = `italic 400 ${bs}px ${FONTS.serif}`; ctx.fillStyle = th.fg;
                const bl = wrap(ctx, `“${card.body.trim()}”`, cw - 40, lines);
                ctx.fillStyle = BLUE; ctx.fillRect(M, by, 6, bl.length * blh); ctx.fillStyle = th.fg;
                bl.forEach((l, i) => ctx.fillText(l, M + 40, by + i * blh));
            }
        }
        const parts = []; if (p.showUser) parts.push(`${card.name}  ${card.username}`); if (p.showDate) parts.push(card.date);
        if (parts.length) { ctx.fillStyle = th.rule; ctx.fillRect(M, bottom - 62, cw, 2); ctx.font = `600 27px ${FONTS.neutral}`; ctx.fillStyle = th.fg2; ctx.textAlign = 'left'; ctx.fillText(ellipsize(ctx, parts.join('   ·   '), cw), M, bottom - 38); }
        drawn = true;
    } else if (T === 'minimal') {
        const sFull = Math.min(cw * 0.62, cw * 0.62 * (cs / 0.48));
        const { s, b } = fit(sFull, cw * 0.22, (s) => textBlock(ctx, { ...p, align: 'left' }, th, 0, 0, cw, avail - s - 72, { align: 'left', titleSize: 64, artistSize: 34, numSize: 190, starSize: 56, ratingGap: 44, bodySize: 32, bodyCap: 6, titleLines: 3 }));
        b.th = th;
        const total = s + 72 + b.h, y0 = top + Math.max(0, (avail - total) / 2);
        drawCover(ctx, p.coverAlign === 'center' ? (W - s) / 2 : M, y0, s, p, th);
        paintBlock(ctx, { ...b, x: M, ax: M, w: cw, th, al: 'left' }, y0 + s + 72);
        drawn = true;
    }

    if (!drawn) {                                                   // cinematic
        const gap = 52, sFull = Math.min(cw, cw * (cs / 0.78) * 0.86);
        const { s, b } = fit(sFull, cw * 0.3, (s) => textBlock(ctx, p, th, 0, 0, cw, avail - s - gap, { align: p.align, titleSize: 74, artistSize: 38, starSize: 56, numSize: 100, bodySize: 33, bodyCap: H >= 1900 ? 8 : 4, titleLines: 3 }));
        b.th = th;
        const total = s + gap + b.h, y0 = top + Math.max(0, (avail - total) / 2);
        drawCover(ctx, p.coverAlign === 'center' ? (W - s) / 2 : M, y0, s, p, th);
        paintBlock(ctx, { ...b, x: M, ax: p.align === 'center' ? M + cw / 2 : M, w: cw, th, al: p.align }, y0 + s + gap);
    }
    if (p.showBrand) brand(ctx, W, H, M, th, T === 'cinematic' || p.align === 'center' ? 'center' : 'left');
}

/* ---------------------------------------------------------------- renderização / interface */
const canvas = $('[data-canvas]'), ctx = canvas.getContext('2d');
let pending = false, ready = false;
function render() {
    pending = false;
    const [W, H] = FORMATS[st.format];
    if (canvas.width !== W || canvas.height !== H) { canvas.width = W; canvas.height = H; }
    ctx.clearRect(0, 0, W, H);
    try { compose(ctx, W, H, st); } catch (e) { console.error(e); setStatus('Não foi possível desenhar o card.'); }
    canvas.setAttribute('aria-label', `Pré-visualização do card de ${card.title}, formato ${FORMAT_NAME[st.format]}`);
}
const schedule = () => { if (!ready || pending) return; pending = true; requestAnimationFrame(render); };
const statusEl = $('[data-status]');
const setStatus = (t) => { if (statusEl) statusEl.textContent = t || ''; };

function sync() {
    $$('[data-k]').forEach((el) => {
        const k = el.dataset.k, v = st[k];
        if (el.type === 'checkbox') el.checked = !!v;
        else if (el.type === 'range' || el.type === 'color') { el.value = v; const o = el.parentElement.querySelector('output'); if (o) o.textContent = k === 'coverSize' ? `${v}%` : `${v}%`; }
        else if (el.dataset.v !== undefined) el.setAttribute('aria-pressed', String(String(v) === el.dataset.v));
    });
    $('[data-solid-row]')?.toggleAttribute('hidden', st.bg !== 'solid');
}
function bind() {
    $$('[data-k]').forEach((el) => {
        const k = el.dataset.k;
        const set = (v) => { st[k] = v; if (k === 'template') st = { ...st, ...TPL[v], template: v, format: st.format }; sync(); schedule(); };
        if (el.type === 'checkbox') el.addEventListener('change', () => set(el.checked));
        else if (el.type === 'range') el.addEventListener('input', () => set(Number(el.value)));
        else if (el.type === 'color') el.addEventListener('input', () => { st.bg = 'solid'; set(el.value); });
        else el.addEventListener('click', () => { const raw = el.dataset.v; set(typeof DEF[k] === 'number' ? Number(raw) : raw); });
    });
}

async function toBlob() {
    if (pending) render();
    return new Promise((res, rej) => canvas.toBlob((b) => (b ? res(b) : rej(new Error('toBlob'))), 'image/png'));
}
const fileName = () => `trackscore-${card.title.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '').slice(0, 40) || 'card'}-${FORMAT_NAME[st.format]}.png`;
const busy = (btn, on) => { btn?.classList.toggle('is-loading', on); if (btn) btn.disabled = on; };

function download(blob) {
    const a = document.createElement('a'); a.href = URL.createObjectURL(blob); a.download = fileName(); document.body.appendChild(a); a.click(); a.remove();
    setTimeout(() => URL.revokeObjectURL(a.href), 4000);
}
async function onDownload(btn) {
    busy(btn, true);
    try { download(await toBlob()); toast('success', 'Imagem baixada.'); }
    catch { toast('error', 'Não foi possível gerar a imagem. Tente novamente.'); }
    finally { busy(btn, false); }
}
async function onShare(btn) {
    busy(btn, true);
    try {
        const blob = await toBlob(), file = new File([blob], fileName(), { type: 'image/png' });
        const data = { files: [file], title: card.title, text: `${card.title} — ${card.artist}` };
        if (navigator.canShare && navigator.canShare(data) && navigator.share) {
            try { await navigator.share(data); } catch (e) { if (e?.name !== 'AbortError') throw e; }
        } else {
            download(blob); toast('info', 'Seu navegador não compartilha imagens direto. A imagem foi baixada.');
        }
    } catch { toast('error', 'Não foi possível compartilhar. Use "Baixar PNG".'); }
    finally { busy(btn, false); }
}
async function onCopyLink() {
    if (!card.link) return;
    try { await navigator.clipboard.writeText(card.link); toast('success', 'Link da avaliação copiado.'); }
    catch { toast('error', 'Não foi possível copiar o link.'); }
}
const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content;
async function savePrefs(btn, reset) {
    busy(btn, true);
    try {
        const body = reset ? null : JSON.stringify(Object.fromEntries(Object.keys(DEF).map((k) => [k, st[k]])));
        const r = await fetch(card.saveUrl, { method: reset ? 'DELETE' : 'PUT', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf() }, body });
        if (!r.ok) throw new Error();
        if (reset) { st = { ...DEF, ...TPL.cinematic, format: st.format }; if (card.spoiler) st.showBody = false; sync(); schedule(); }
        toast('success', reset ? 'Preferências restauradas.' : 'Preferências salvas.');
    } catch { toast('error', 'Não foi possível salvar as preferências.'); }
    finally { busy(btn, false); }
}

async function start() {
    bind(); sync();
    setStatus('Carregando…');
    const fontLoads = ['750 40px "Plus Jakarta Sans Variable"', '500 40px "Plus Jakarta Sans Variable"', '600 40px "Newsreader Variable"', 'italic 400 40px "Newsreader Variable"', '600 40px "Inter Variable"'].map((f) => document.fonts.load(f, 'Aa').catch(() => {}));
    await Promise.all([loadCover(), ...fontLoads]);
    ready = true; render(); canvas.dataset.ready = '1';
    setStatus(cover.failed ? (card.cover ? 'Não foi possível carregar a capa; o card usa um espaço reservado.' : 'Este item não tem capa; o card usa um espaço reservado.') : '');
    $$('[data-act]').forEach((b) => b.addEventListener('click', () => ({ download: onDownload, share: onShare, copy: onCopyLink, save: (x) => savePrefs(x, false), reset: (x) => savePrefs(x, true) })[b.dataset.act]?.(b)));
    if (!(navigator.canShare && navigator.share)) $('[data-act="share"]')?.setAttribute('title', 'Neste navegador, o botão baixa a imagem.');
}
start();
