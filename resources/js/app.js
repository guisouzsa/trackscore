/* TrackScore — comportamento de interface (sem dependências). */

const $ = (sel, root = document) => root.querySelector(sel);
const $$ = (sel, root = document) => [...root.querySelectorAll(sel)];
const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

/* ---------- Capas: carregamento e fallback (nunca inventa imagem) ---------- */
function bindCover(img) {
    const wrap = img.closest('.cover');
    const done = () => { img.classList.add('is-loaded'); wrap?.classList.remove('is-loading'); };
    const fail = () => { img.remove(); wrap?.classList.remove('is-loading'); };
    if (img.complete) { img.naturalWidth ? done() : fail(); return; }
    wrap?.classList.add('is-loading');
    img.addEventListener('load', done, { once: true });
    img.addEventListener('error', fail, { once: true });
}
$$('.cover img').forEach(bindCover);

/* ---------- Menus (dropdown) ---------- */
$$('[data-menu]').forEach((menu) => {
    const btn = $('[data-menu-btn]', menu);
    const panel = $('[data-menu-panel]', menu);
    if (!btn || !panel) return;
    const close = () => { panel.hidden = true; btn.setAttribute('aria-expanded', 'false'); };
    btn.addEventListener('click', (e) => { e.stopPropagation(); const open = panel.hidden; $$('[data-menu-panel]').forEach((p) => (p.hidden = true)); panel.hidden = !open; btn.setAttribute('aria-expanded', String(open)); });
    document.addEventListener('click', (e) => { if (!menu.contains(e.target)) close(); });
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') close(); });
});

/* ---------- Toasts ---------- */
$$('.toast').forEach((t) => {
    $('button', t)?.addEventListener('click', () => t.remove());
    if (!t.classList.contains('err')) setTimeout(() => t.remove(), 6000);
});

/* ---------- Confirmação antes de ações destrutivas ---------- */
const dlg = $('#confirm-dialog');
if (dlg) {
    let pending = null;
    document.addEventListener('submit', (e) => {
        const form = e.target;
        if (!form.matches('[data-confirm]') || form.dataset.confirmed) return;
        e.preventDefault();
        pending = form;
        $('[data-confirm-title]', dlg).textContent = form.dataset.confirmTitle || 'Tem certeza?';
        $('[data-confirm-text]', dlg).textContent = form.dataset.confirm;
        dlg.showModal();
    });
    $('[data-confirm-yes]', dlg)?.addEventListener('click', () => { dlg.close(); if (pending) { pending.dataset.confirmed = '1'; pending.requestSubmit(); } });
    $('[data-confirm-no]', dlg)?.addEventListener('click', () => { dlg.close(); pending = null; });
}

/* ---------- Estado de envio (feedback imediato, evita duplo clique) ---------- */
document.addEventListener('submit', (e) => {
    if (e.defaultPrevented) return;
    const btn = e.submitter || $('button[type=submit]', e.target);
    if (btn && !btn.dataset.noLoading) setTimeout(() => btn.classList.add('is-loading'), 0);
});
window.addEventListener('pageshow', () => $$('.is-loading').forEach((b) => b.classList.remove('is-loading')));

/* ---------- Nota (0,5 a 5, passos de 0,5) ---------- */
$$('[data-rating]').forEach((root) => {
    const range = $('input[type=range]', root);
    const stars = $('.stars', root);
    const out = $('.rt-value', root);
    const clear = $('[data-rating-clear]', root);
    const show = () => {
        const v = parseFloat(range.value);
        const unset = range.dataset.unset === '1';
        stars.style.setProperty('--v', unset ? 0 : v);
        out.textContent = unset ? '—' : v.toFixed(1).replace('.', ',');
        range.setAttribute('aria-valuetext', unset ? 'sem nota' : `${v.toFixed(1).replace('.', ',')} de 5`);
    };
    range.addEventListener('input', () => { range.dataset.unset = '0'; show(); });
    range.addEventListener('change', () => { range.dataset.unset = '0'; show(); });
    clear?.addEventListener('click', () => { range.dataset.unset = '1'; range.value = 0.5; show(); });
    root.closest('form')?.addEventListener('submit', (e) => {
        if (range.dataset.unset === '1') { e.preventDefault(); e.stopImmediatePropagation(); $('[data-rating-error]', root).hidden = false; range.focus(); }
    }, true);
    show();
});

/* ---------- Compartilhar ---------- */
$$('[data-share]').forEach((btn) => btn.addEventListener('click', async () => {
    const url = btn.dataset.share || location.href;
    try {
        if (navigator.share) { await navigator.share({ title: document.title, url }); return; }
        await navigator.clipboard.writeText(url);
        const old = btn.innerHTML; btn.textContent = 'Link copiado'; setTimeout(() => (btn.innerHTML = old), 2000);
    } catch { /* usuário cancelou */ }
}));

/* ---------- Busca com sugestões ---------- */
(function search() {
    const root = $('[data-search]');
    if (!root) return;
    const input = $('input', root);
    const box = $('[data-suggest]', root);
    const url = root.dataset.search;
    const fullUrl = root.dataset.full;
    let timer, ctrl, items = [], active = -1;
    const cache = new Map();

    const icon = { artists: 'Artistas', albums: 'Álbuns', tracks: 'Músicas', users: 'Pessoas', lists: 'Listas' };
    const close = () => { box.hidden = true; active = -1; input.setAttribute('aria-expanded', 'false'); };

    const render = (data, q) => {
        let html = '';
        for (const key of Object.keys(icon)) {
            const list = data[key] || [];
            if (!list.length) continue;
            html += `<h4>${icon[key]}</h4>` + list.map((i) => `<a href="${esc(i.url)}" role="option"><span class="sg-img ${key === 'artists' || key === 'users' ? 'round' : ''}">${i.image ? `<img src="${esc(i.image)}" alt="" loading="lazy" onerror="this.remove()">` : esc((i.title || '?').charAt(0).toUpperCase())}</span><span><span class="sg-t">${esc(i.title)}</span><br><span class="sg-s">${esc(i.subtitle)}</span></span></a>`).join('');
        }
        if (!html) html = `<div class="sg-note">${data.degraded ? 'As fontes musicais estão indisponíveis no momento. Tente de novo em instantes.' : `Nada encontrado para “${esc(q)}”.`}</div>`;
        else if (data.degraded) html = '<div class="sg-note">Resultados parciais: uma fonte musical está indisponível.</div>' + html;
        html += `<a class="sg-all" href="${esc(fullUrl)}?q=${encodeURIComponent(q)}">Ver todos os resultados</a>`;
        box.innerHTML = html;
        items = $$('a', box);
        active = -1;
        box.hidden = false;
        input.setAttribute('aria-expanded', 'true');
    };

    const run = async (q) => {
        if (cache.has(q)) return render(cache.get(q), q);
        ctrl?.abort();
        ctrl = new AbortController();
        box.innerHTML = '<div class="sg-note">Buscando…</div>';
        box.hidden = false;
        try {
            const res = await fetch(`${url}?q=${encodeURIComponent(q)}`, { signal: ctrl.signal, headers: { Accept: 'application/json' } });
            if (!res.ok) throw new Error(res.status);
            const data = await res.json();
            if (!data.degraded) cache.set(q, data);
            render(data, q);
        } catch (err) {
            if (err.name === 'AbortError') return;
            box.innerHTML = '<div class="sg-note">Não foi possível buscar agora. Tente novamente.</div>';
        }
    };

    input.addEventListener('input', () => {
        clearTimeout(timer);
        const q = input.value.trim();
        if (q.length < 2) { ctrl?.abort(); close(); return; }
        timer = setTimeout(() => run(q), 320); // debounce: nada de requisição a cada tecla
    });
    input.addEventListener('keydown', (e) => {
        if (box.hidden || !items.length) return;
        if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
            e.preventDefault();
            active = (active + (e.key === 'ArrowDown' ? 1 : -1) + items.length) % items.length;
            items.forEach((el, i) => el.setAttribute('aria-selected', String(i === active)));
            items[active].scrollIntoView({ block: 'nearest' });
        } else if (e.key === 'Enter' && active >= 0) { e.preventDefault(); items[active].click(); }
        else if (e.key === 'Escape') close();
    });
    document.addEventListener('click', (e) => { if (!root.contains(e.target)) close(); });
    document.addEventListener('keydown', (e) => {
        if (e.key === '/' && !/input|textarea|select/i.test(document.activeElement.tagName)) { e.preventDefault(); input.focus(); }
    });
})();
