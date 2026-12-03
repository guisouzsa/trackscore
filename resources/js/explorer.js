/* Explorer: mostra na hora o que está em cache e revalida em segundo plano.
   - cada categoria é revalidada por conta própria (atualização parcial); o servidor só chama a fonte se o dado venceu;
   - uma requisição por categoria por vez (deduplicação) e requisições obsoletas são canceladas ao trocar de filtro;
   - nada some durante a atualização: o conteúdo atual só é trocado quando chega algo diferente;
   - sem timers nem listeners soltos: tudo é disparado por abertura da página, filtro ou retorno à aba. */

const root = document.querySelector('[data-explorer]');
const $ = (s, r = document) => r.querySelector(s);
const $$ = (s, r = document) => [...r.querySelectorAll(s)];

if (root) {
    const list = $('[data-xp-root]', root);
    const statusEl = $('[data-xp-status]', root);
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const state = { genre: root.dataset.genre || '0', type: root.dataset.type || '', gen: 0, ctrl: null, busy: 0, failed: 0, lastRun: Date.now() };
    const reduce = matchMedia('(prefers-reduced-motion: reduce)');
    const inflight = new Map(); // categoria -> Promise (deduplicação)

    const sections = () => $$('[data-xp-section]', list);
    const qs = () => new URLSearchParams({ ...(state.genre !== '0' ? { genero: state.genre } : {}), ...(state.type ? { tipo: state.type } : {}) });
    const pageUrl = () => { const q = qs().toString(); return location.pathname + (q ? `?${q}` : ''); };

    function setStatus() {
        if (state.busy > 0) statusEl.textContent = 'Atualizando…';
        else if (state.failed > 0) statusEl.textContent = 'Algumas fontes estão indisponíveis: mostrando os últimos dados guardados.';
        else statusEl.textContent = '';
        statusEl.classList.toggle('is-busy', state.busy > 0);
    }

    function swapBody(el, html) {
        const body = $('[data-xp-body]', el);
        if (reduce.matches) { body.innerHTML = html; return; }
        body.classList.add('is-out');
        setTimeout(() => { body.innerHTML = html; body.classList.remove('is-out'); body.classList.add('is-in'); requestAnimationFrame(() => body.classList.remove('is-in')); }, 120);
    }

    function apply(el, p) {
        const meta = $('[data-xp-meta]', el); if (meta && p.meta) meta.textContent = p.meta.trim();
        const changed = p.hash !== el.dataset.hash || (el.dataset.state === 'missing' && p.state !== 'missing');
        el.dataset.state = p.state;
        if (changed || $('.xp-sk', el)) { el.dataset.hash = p.hash; swapBody(el, p.html); document.dispatchEvent(new CustomEvent('ts:content', { detail: { root: el } })); }
    }

    function live(el, on) { const l = $('[data-xp-live]', el); if (l) l.hidden = !on; el.setAttribute('aria-busy', String(on)); }

    async function refreshCat(cat, gen, attempt = 0) {
        if (inflight.has(cat)) return inflight.get(cat);
        const el = $(`[data-xp-section="${cat}"]`, list);
        if (!el) return;
        const job = (async () => {
            live(el, true); state.busy++; setStatus();
            try {
                const url = root.dataset.urlRefresh.replace('CAT', cat) + (qs().toString() ? `?${qs()}` : '');
                const res = await fetch(url, { method: 'POST', headers: { 'X-CSRF-TOKEN': csrf, Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin', signal: state.ctrl.signal });
                if (!res.ok) throw new Error(String(res.status));
                const p = await res.json();
                if (gen !== state.gen) return;
                if (p.status === 'busy' && attempt < 3) { await new Promise((r) => setTimeout(r, 1200)); inflight.delete(cat); return refreshCat(cat, gen, attempt + 1); }
                apply(el, p);
                if (p.status === 'failed' || p.status === 'backoff') state.failed++;
            } catch (err) {
                if (err.name === 'AbortError') return;
                state.failed++;
                if (el.dataset.state === 'missing') swapBody(el, '<div class="empty"><h3>Fonte indisponível no momento</h3><p>Não foi possível carregar agora.</p><button type="button" class="btn btn-ghost btn-sm" data-xp-retry="' + cat + '">Tentar de novo</button></div>');
            } finally {
                live(el, false); state.busy--; setStatus(); inflight.delete(cat);
            }
        })();
        inflight.set(cat, job);
        return job;
    }

    /** Revalida só o que não está fresco. O grupo do gráfico (popular/artistas/músicas/em crescimento) compartilha uma chamada: vai em série. */
    async function run() {
        state.ctrl?.abort(); state.ctrl = new AbortController();
        const gen = ++state.gen; state.failed = 0; state.lastRun = Date.now();
        const stale = sections().filter((s) => s.dataset.state !== 'fresh').map((s) => s.dataset.xpSection);
        const chart = ['popular', 'artists', 'tracks', 'rising'].filter((c) => stale.includes(c));
        const other = stale.filter((c) => !chart.includes(c));
        const tasks = other.map((c) => refreshCat(c, gen));
        if (chart.length) tasks.push((async () => { await refreshCat(chart[0], gen); for (const c of chart.slice(1)) await refreshCat(c, gen); })());
        await Promise.allSettled(tasks);
        if (gen === state.gen) setStatus();
    }

    async function load(push) {
        state.ctrl?.abort(); state.ctrl = new AbortController();
        const gen = ++state.gen;
        inflight.clear();
        list.classList.add('is-loading'); list.setAttribute('aria-busy', 'true');
        try {
            const res = await fetch(`${root.dataset.urlData}${qs().toString() ? `?${qs()}` : ''}`, { headers: { Accept: 'application/json' }, credentials: 'same-origin', signal: state.ctrl.signal });
            if (!res.ok) throw new Error(String(res.status));
            const data = await res.json();
            if (gen !== state.gen) return;
            list.innerHTML = Object.values(data.sections).map((s) => s.section).join('');
            document.dispatchEvent(new CustomEvent('ts:content', { detail: { root: list } }));
            if (push) history.pushState({ xp: 1 }, '', pageUrl());
        } catch (err) {
            if (err.name === 'AbortError') return;
            location.href = pageUrl(); // não deu para trocar aqui: navegação normal
            return;
        } finally {
            list.classList.remove('is-loading'); list.removeAttribute('aria-busy');
        }
        run();
    }

    function syncChips() {
        $$('[data-xp-filter]', root).forEach((a) => {
            const on = a.dataset.genero !== undefined ? a.dataset.genero === state.genre : (a.dataset.tipo ?? '') === state.type;
            a.setAttribute('aria-current', String(on));
        });
    }

    root.addEventListener('click', (e) => {
        const retry = e.target.closest('[data-xp-retry]');
        if (retry) { const el = retry.closest('[data-xp-section]'); if (el) { el.dataset.state = 'missing'; swapBody(el, ''); refreshCat(retry.dataset.xpRetry, state.gen); } return; }
        const a = e.target.closest('[data-xp-filter]');
        if (!a || e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
        e.preventDefault();
        document.documentElement.classList.remove('is-navigating');
        const next = { genre: a.dataset.genero ?? state.genre, type: a.dataset.tipo ?? state.type };
        if (next.genre === state.genre && next.type === state.type) return;
        Object.assign(state, next); syncChips(); load(true);
    });

    addEventListener('popstate', () => {
        const q = new URLSearchParams(location.search);
        Object.assign(state, { genre: q.get('genero') || '0', type: q.get('tipo') || '' }); syncChips(); load(false);
    });

    // Voltar para a aba depois de um tempo: revalida (o servidor ignora o que ainda está fresco).
    document.addEventListener('visibilitychange', () => { if (!document.hidden && Date.now() - state.lastRun > 5 * 60 * 1000) run(); });

    history.replaceState({ xp: 1 }, '', location.href);
    run(); // ao abrir/recarregar: o que está em cache já está na tela; aqui só se revalida o que venceu
}
