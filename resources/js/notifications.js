/* Central global de notificações — UMA instância por aba.

   Transporte "quase em tempo real" nativo do Laravel (o projeto não usa Supabase, então Supabase Realtime não se aplica):
   - um único serviço consulta GET /notificacoes/resumo (resposta mínima + ETag → 304 quando nada mudou);
   - só UMA aba do navegador consulta (Web Locks API) e avisa as outras via BroadcastChannel;
   - intervalo adaptativo: 30 s com a aba visível, 2 min escondida, pausa offline, recuo exponencial em erro;
   - ao voltar para a aba/conexão, atualiza na hora;
   - notificações novas viram toast (sem duplicar: ids já vistos ficam guardados).
   Todas as ações só alteram a interface depois de o servidor confirmar. */

const root = document.querySelector('[data-notifications]');

if (root && !window.__tsNotifications) {
    window.__tsNotifications = true;

    const $ = (sel, el = root) => el.querySelector(sel);
    const btn = $('[data-notif-btn]');
    const panel = $('[data-notif-panel]');
    const body = $('[data-notif-body]');
    const badge = $('[data-notif-badge]');
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
    const cfg = root.dataset;
    const url = (tpl, id) => tpl.replace(':id', encodeURIComponent(id));
    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

    const state = { tab: 'todas', cat: '', items: [], next: null, loading: false, loaded: false, unread: parseInt(cfg.unread || '0', 10), latest: cfg.latest || null, etag: null, open: false };
    const seen = new Set(JSON.parse(sessionStorage.getItem('ts-notif-seen') || '[]'));
    const remember = (id) => { seen.add(id); sessionStorage.setItem('ts-notif-seen', JSON.stringify([...seen].slice(-200))); };
    const channel = 'BroadcastChannel' in window ? new BroadcastChannel('trackscore-notifications') : null;

    /* ---------- requisições ---------- */
    async function api(path, { method = 'GET', headers = {} } = {}) {
        const res = await fetch(path, {
            method, credentials: 'same-origin',
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', ...(method !== 'GET' ? { 'X-CSRF-TOKEN': csrf } : {}), ...headers },
        });
        if (res.status === 401 || res.status === 419) { stopPolling(); throw Object.assign(new Error('auth'), { auth: true }); }
        if (!res.ok && res.status !== 304) throw new Error(String(res.status));
        return res;
    }

    /* ---------- contador ---------- */
    function renderBadge() {
        const n = state.unread;
        badge.hidden = n < 1;
        badge.textContent = n > 99 ? '99+' : String(n);
        document.querySelectorAll('[data-notif-badge-nav]').forEach((b) => { b.hidden = n < 1; b.textContent = n > 99 ? '99+' : String(n); });
        btn.setAttribute('aria-label', `Notificações${n ? ` (${n} não lidas)` : ''}`);
        document.title = document.title.replace(/^\(\d+\+?\)\s/, '');
        if (n > 0) document.title = `(${n > 99 ? '99+' : n}) ${document.title}`;
    }

    /* ---------- lista ---------- */
    const emptyText = () => (state.tab === 'nao-lidas' ? 'Você está em dia: nenhuma notificação não lida.' : state.cat ? 'Nenhuma notificação nesta categoria.' : 'Você será avisado quando alguém seguir você, curtir ou comentar suas avaliações e listas.');

    function itemHtml(n) {
        const initial = esc((n.actor.name || 'T').slice(0, 1).toUpperCase());
        const avatar = n.actor.avatar ? `<img src="${esc(n.actor.avatar)}" alt="" loading="lazy">` : initial;
        return `<li class="notif-item${n.read ? '' : ' is-unread'}" data-id="${esc(n.id)}">
            <a class="notif-link" href="${esc(n.url || cfg.urlPage)}" data-notif-open role="menuitem">
                <span class="avatar sm">${avatar}</span>
                <span class="notif-txt"><span>${esc(n.text)}</span><time datetime="${esc(n.at)}">${esc(n.ago)}</time></span>
                ${n.read ? '' : '<span class="notif-dot" aria-label="não lida"></span>'}
            </a>
            <div class="notif-item-tools">
                ${n.read ? '' : `<button type="button" class="icon-btn sm" data-notif-mark title="Marcar como lida" aria-label="Marcar como lida"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12.5 4.5 4.5L19 7.5"/></svg></button>`}
                <button type="button" class="icon-btn sm" data-notif-del title="Excluir" aria-label="Excluir notificação"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 7h16M10 11v6M14 11v6M6 7l1 12h10l1-12M9 7V4h6v3"/></svg></button>
            </div>
        </li>`;
    }

    function render() {
        if (state.loading && !state.items.length) {
            body.innerHTML = '<div class="notif-skeleton" aria-hidden="true"><i></i><i></i><i></i></div><p class="sr-only">Carregando notificações…</p>';
            return;
        }
        if (state.error && !state.items.length) {
            body.innerHTML = '<div class="notif-empty"><p>Não foi possível carregar suas notificações agora.</p><button type="button" class="btn btn-ghost btn-sm" data-notif-retry>Tentar de novo</button></div>';
            return;
        }
        if (!state.items.length) { body.innerHTML = `<div class="notif-empty"><p>${esc(emptyText())}</p></div>`; return; }
        body.innerHTML = `<ul class="notif-list" role="menu">${state.items.map(itemHtml).join('')}</ul>${state.next ? `<div class="notif-more"><button type="button" class="btn btn-ghost btn-sm" data-notif-more ${state.loading ? 'disabled' : ''}>${state.loading ? 'Carregando…' : 'Carregar mais'}</button></div>` : ''}`;
    }

    async function load({ reset = true } = {}) {
        if (state.loading) return;
        state.loading = true; state.error = false;
        if (reset) { state.items = []; state.next = null; }
        render();
        try {
            const q = new URLSearchParams({ tab: state.tab });
            if (state.cat) q.set('categoria', state.cat);
            if (!reset && state.next) q.set('cursor', state.next);
            const data = await (await api(`${cfg.urlList}?${q}`)).json();
            state.items = reset ? data.items : state.items.concat(data.items.filter((n) => !state.items.some((x) => x.id === n.id)));
            state.next = data.next; state.unread = data.unread; state.loaded = true;
            data.items.forEach((n) => remember(n.id));
            renderBadge();
        } catch (e) { if (!e.auth) state.error = true; }
        state.loading = false;
        render();
    }

    /* ---------- ações (a UI só muda depois do OK do servidor) ---------- */
    async function act(path, method, onOk, failMsg) {
        try {
            const data = await (await api(path, { method })).json();
            state.unread = data.unread; renderBadge(); onOk?.();
            channel?.postMessage({ type: 'changed' });
        } catch (e) { if (!e.auth) window.TrackScore?.toast.error(failMsg); }
    }
    const markOne = (id) => act(url(cfg.urlReadOne, id), 'POST', () => {
        const n = state.items.find((x) => x.id === id); if (n) n.read = true;
        if (state.tab === 'nao-lidas') state.items = state.items.filter((x) => x.id !== id);
        render();
    }, 'Não foi possível marcar como lida. Tente novamente.');
    const delOne = (id) => act(url(cfg.urlDelete, id), 'DELETE', () => { state.items = state.items.filter((x) => x.id !== id); render(); }, 'Não foi possível excluir a notificação. Tente novamente.');
    const readAll = () => act(cfg.urlReadAll, 'POST', () => { state.items.forEach((n) => (n.read = true)); if (state.tab === 'nao-lidas') state.items = []; render(); window.TrackScore?.toast.success('Tudo marcado como lido.'); }, 'Não foi possível marcar tudo como lido. Tente novamente.');

    /* ---------- abrir / fechar ---------- */
    let opener = btn;
    function setOpen(open, { focus = true, from } = {}) {
        if (open && from) opener = from;
        state.open = open;
        panel.hidden = !open;
        btn.setAttribute('aria-expanded', String(open));
        document.documentElement.classList.toggle('notif-open', open && matchMedia('(max-width: 640px)').matches);
        if (open) { load(); if (focus) (panel.querySelector('[data-notif-tab][aria-selected="true"]') || panel).focus(); }
        else if (focus) (opener.offsetParent !== null ? opener : btn).focus();
    }
    btn.addEventListener('click', (e) => { e.preventDefault(); setOpen(!state.open, { from: btn }); });
    document.addEventListener('click', (e) => {
        const t = e.target.closest('[data-notif-trigger]');
        if (t) { e.preventDefault(); setOpen(!state.open, { from: t }); }
    });
    $('[data-notif-close]').addEventListener('click', () => setOpen(false));
    $('[data-notif-readall]').addEventListener('click', readAll);
    $('[data-notif-expand]').addEventListener('click', (e) => {
        const on = panel.classList.toggle('is-expanded');
        e.currentTarget.setAttribute('aria-pressed', String(on));
        localStorage.setItem('ts-notif-expanded', on ? '1' : '0');
    });
    if (localStorage.getItem('ts-notif-expanded') === '1') { panel.classList.add('is-expanded'); $('[data-notif-expand]').setAttribute('aria-pressed', 'true'); }

    document.addEventListener('click', (e) => { if (state.open && !root.contains(e.target) && !e.target.closest('[data-notif-trigger]')) setOpen(false, { focus: false }); });
    document.addEventListener('keydown', (e) => {
        if (!state.open) return;
        if (e.key === 'Escape') { e.preventDefault(); setOpen(false); return; }
        if (e.key === 'Tab') { // mantém o foco dentro do painel enquanto aberto
            const f = [...panel.querySelectorAll('button:not([disabled]), a[href], select')].filter((el) => el.offsetParent !== null);
            if (!f.length) return;
            const first = f[0], last = f[f.length - 1];
            if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
            else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
        }
        if (e.key === 'ArrowDown' || e.key === 'ArrowUp') { // navegação por teclado entre itens
            const links = [...panel.querySelectorAll('[data-notif-open]')];
            if (!links.length) return;
            const i = links.indexOf(document.activeElement);
            e.preventDefault();
            links[e.key === 'ArrowDown' ? Math.min(i + 1, links.length - 1) : Math.max(i - 1, 0)].focus();
        }
    });

    /* ---------- abas / categoria / delegação ---------- */
    panel.querySelectorAll('[data-notif-tab]').forEach((t) => t.addEventListener('click', () => {
        state.tab = t.dataset.notifTab;
        panel.querySelectorAll('[data-notif-tab]').forEach((x) => x.setAttribute('aria-selected', String(x === t)));
        load();
    }));
    $('[data-notif-cat]').addEventListener('change', (e) => { state.cat = e.target.value; load(); });
    body.addEventListener('click', (e) => {
        const li = e.target.closest('.notif-item');
        if (e.target.closest('[data-notif-more]')) return load({ reset: false });
        if (e.target.closest('[data-notif-retry]')) return load();
        if (!li) return;
        if (e.target.closest('[data-notif-mark]')) return markOne(li.dataset.id);
        if (e.target.closest('[data-notif-del]')) return delOne(li.dataset.id);
        if (e.target.closest('[data-notif-open]')) {
            const n = state.items.find((x) => x.id === li.dataset.id);
            if (n && !n.read) navigator.sendBeacon?.(url(cfg.urlReadOne, n.id) + '?_token=' + encodeURIComponent(csrf)); // marca como lida ao abrir
        }
    });
    // rolagem progressiva
    body.addEventListener('scroll', () => {
        if (state.next && !state.loading && body.scrollTop + body.clientHeight >= body.scrollHeight - 60) load({ reset: false });
    }, { passive: true });

    /* ---------- tempo quase real: resumo leve ---------- */
    let timer = null, failures = 0, stopped = false, leader = false;
    const delay = () => (document.hidden ? 120000 : 30000) * Math.min(2 ** failures, 8);
    function schedule() { clearTimeout(timer); if (leader && !stopped) timer = setTimeout(poll, delay()); }
    function stopPolling() { stopped = true; clearTimeout(timer); }

    async function poll() {
        if (!navigator.onLine) return schedule();
        try {
            const res = await api(cfg.urlSummary, { headers: state.etag ? { 'If-None-Match': state.etag } : {} });
            failures = 0;
            if (res.status !== 304) {
                state.etag = res.headers.get('ETag');
                applySummary(await res.json());
                channel?.postMessage({ type: 'summary', data: { unread: state.unread, latest: state.latest } });
            }
        } catch (e) { if (!e.auth) failures++; }
        schedule();
    }

    async function applySummary({ unread, latest }) {
        const isNew = latest && latest !== state.latest;
        state.unread = unread; renderBadge();
        if (isNew) {
            state.latest = latest;
            if (state.open) { load(); return; }
            // busca só as não lidas mais recentes para avisar (toast), sem repetir as já vistas
            try {
                const data = await (await api(`${cfg.urlList}?tab=nao-lidas`)).json();
                data.items.filter((n) => !seen.has(n.id)).slice(0, 3).reverse().forEach((n) => {
                    remember(n.id);
                    window.TrackScore?.toast.info(n.text, { title: 'Nova notificação', action: n.url ? { label: 'Abrir', href: n.url } : undefined, duration: 8000 });
                });
                state.loaded = false;
            } catch { /* o contador já foi atualizado; o toast é só um extra */ }
        }
    }

    // Só uma aba consulta o servidor; as demais recebem pelo BroadcastChannel.
    function startLeader() {
        if (navigator.locks?.request) {
            navigator.locks.request('trackscore-notifications-poll', () => new Promise(() => { leader = true; schedule(); })); // mantém o lock até a aba fechar
        } else { leader = true; schedule(); }
    }
    channel?.addEventListener('message', ({ data }) => {
        if (data.type === 'summary') applySummary(data.data);
        if (data.type === 'changed') { state.etag = null; if (state.open) load(); else poll(); }
    });
    document.addEventListener('visibilitychange', () => { if (!document.hidden) { failures = 0; poll(); } });
    window.addEventListener('online', () => { failures = 0; poll(); });

    // a página atual mudou os dados (ex.: voltar do histórico)
    window.addEventListener('pageshow', (e) => { if (e.persisted) poll(); });

    renderBadge();
    startLeader();
    window.TrackScore = Object.assign(window.TrackScore || {}, { notifications: { refresh: poll, open: () => setOpen(true) } });
}
