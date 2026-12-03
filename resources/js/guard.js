/* Proteção contra perda de alterações (global).
   Cada editor se registra com TrackScore.guard.register({ name, isDirty, save, discard }); formulários simples só precisam de <form data-guard>.
   - Navegação interna (links, formulários de busca/saída, botão voltar/avançar): modal próprio com 3 ações. Nada é descartado sem o usuário escolher.
   - Fechar a aba/atualizar: o navegador não permite modal próprio; o aviso nativo (beforeunload) só existe enquanto há alterações pendentes.
   - Rascunhos (localStorage, só neste aparelho): formulários com data-draft restauram o que foi digitado se a página for interrompida. */

const guards = new Set();
const dlg = document.getElementById('unsaved-dialog');
const q = (s) => dlg?.querySelector(s);
const uid = document.querySelector('meta[name="ts-user"]')?.content || 'guest';
let allowLeave = false, nativeOn = false, sentinel = false, sentinelHref = '', asking = false;

const anyDirty = () => [...guards].filter((g) => { try { return g.isDirty(); } catch { return false; } });
const beforeUnload = (e) => { if (!allowLeave && anyDirty().length) { e.preventDefault(); e.returnValue = ''; } };

/* Recalcula proteções: aviso nativo e entrada de histórico só existem com alterações pendentes. */
function update() {
    const dirty = anyDirty().length > 0;
    if (dirty && !nativeOn) { window.addEventListener('beforeunload', beforeUnload); nativeOn = true; }
    if (!dirty && nativeOn) { window.removeEventListener('beforeunload', beforeUnload); nativeOn = false; }
    if (dirty && !sentinel && history.state?.tsGuard !== 1) { history.pushState({ tsGuard: 1 }, '', location.href); sentinel = true; sentinelHref = location.href; }
}

/* Foco preso: Tab/Shift+Tab circulam só entre os botões do modal. */
export function trapFocus(d) {
    d?.addEventListener('keydown', (e) => {
        if (e.key !== 'Tab') return;
        const f = [...d.querySelectorAll('button:not([disabled]), a[href], input, select, textarea')].filter((x) => x.offsetParent !== null);
        if (!f.length) { e.preventDefault(); return; }
        const first = f[0], last = f[f.length - 1];
        if (e.shiftKey && (document.activeElement === first || !d.contains(document.activeElement))) { e.preventDefault(); last.focus(); }
        else if (!e.shiftKey && (document.activeElement === last || !d.contains(document.activeElement))) { e.preventDefault(); first.focus(); }
    });
}
trapFocus(dlg);

/* ---------------- modal ---------------- */
function openDialog() {
    return new Promise((resolve) => {
        const opener = document.activeElement, names = anyDirty().map((g) => g.name).filter(Boolean);
        q('[data-unsaved-what]').textContent = names.length ? `Em edição: ${[...new Set(names)].join(', ')}.` : '';
        const err = q('[data-unsaved-error]'); err.hidden = true; err.textContent = '';
        const btn = { save: q('[data-unsaved="save"]'), discard: q('[data-unsaved="discard"]'), stay: q('[data-unsaved="stay"]') };
        Object.values(btn).forEach((b) => { b.disabled = false; b.classList.remove('is-loading'); });
        const done = (r) => { cleanup(); closeAnimated(dlg).then(() => { if (opener && document.contains(opener)) opener.focus(); resolve(r); }); };
        const onSave = async () => {
            Object.values(btn).forEach((b) => (b.disabled = true)); btn.save.classList.add('is-loading'); err.hidden = true;
            const failures = [];
            for (const g of anyDirty()) { // salva cada edição pendente e só segue se TODAS deram certo
                try { const r = await g.save(); if (r === false || r?.ok === false) failures.push(r?.message || `Não foi possível salvar${g.name ? ` (${g.name})` : ''}.`); } catch { failures.push('Sem conexão com o servidor. Nada foi perdido.'); }
            }
            update();
            if (failures.length) { err.textContent = `${failures[0]} Você continua nesta página, com tudo o que digitou.`; err.hidden = false; Object.values(btn).forEach((b) => (b.disabled = false)); btn.save.classList.remove('is-loading'); btn.stay.focus(); return; }
            done('saved');
        };
        const onDiscard = () => done('discard'), onStay = () => done('stay');
        const onCancel = (e) => { e.preventDefault(); if (!btn.stay.disabled) onStay(); };   // Escape = continuar editando (nunca perde nada)
        const onBackdrop = (e) => { if (e.target === dlg && !btn.stay.disabled) onStay(); };
        function cleanup() { btn.save.removeEventListener('click', onSave); btn.discard.removeEventListener('click', onDiscard); btn.stay.removeEventListener('click', onStay); dlg.removeEventListener('cancel', onCancel); dlg.removeEventListener('click', onBackdrop); }
        btn.save.addEventListener('click', onSave); btn.discard.addEventListener('click', onDiscard); btn.stay.addEventListener('click', onStay);
        dlg.addEventListener('cancel', onCancel); dlg.addEventListener('click', onBackdrop);
        dlg.showModal(); btn.stay.focus();      // foco no "Continuar editando": Enter nunca descarta
    });
}
export function closeAnimated(d) {
    return new Promise((res) => {
        if (!d?.open) return res();
        if (matchMedia('(prefers-reduced-motion: reduce)').matches) { d.close(); return res(); }
        d.classList.add('is-closing'); setTimeout(() => { d.close(); d.classList.remove('is-closing'); res(); }, 170);
    });
}

/* Pergunta (uma vez por vez) e executa `proceed` só se o usuário puder sair. */
async function guardNavigation(proceed) {
    if (!anyDirty().length) { proceed(); return; }
    if (!dlg || asking || document.querySelector('dialog[open]')) return;       // nunca dois modais ao mesmo tempo
    asking = true;
    try {
        const r = await openDialog();
        if (r === 'discard') { for (const g of anyDirty()) { try { g.discard?.(); } catch { /* segue */ } } }
        if (r === 'discard' || r === 'saved') { allowLeave = true; proceed(); }
    } finally { asking = false; }
}

/* ---------------- interceptação ---------------- */
document.addEventListener('click', (e) => {
    if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || !guards.size) return;
    const a = e.target.closest?.('a[href]');
    if (!a || a.target === '_blank' || a.hasAttribute('download') || a.dataset.noGuard !== undefined) return;
    let url; try { url = new URL(a.href, location.href); } catch { return; }
    if (!/^https?:$/.test(url.protocol)) return;
    if (url.origin === location.origin && url.pathname === location.pathname && url.search === location.search) return;   // âncora/mesma página
    if (!anyDirty().length) return;
    e.preventDefault();
    guardNavigation(() => { location.assign(url.href); });
}, true);

document.addEventListener('submit', (e) => {
    const form = e.target;
    if (!(form instanceof HTMLFormElement) || !guards.size) return;
    if (form.__guardOwn || form.matches('[data-guard], [data-pe-form]')) return;   // o próprio formulário protegido está sendo salvo
    if (e.defaultPrevented) return;
    if (!anyDirty().length) return;
    if (form.dataset.confirm !== undefined && !form.dataset.confirmed) return;   // deixa o modal de confirmação agir primeiro; ao confirmar, reenvia e cai aqui
    e.preventDefault();
    const submitter = e.submitter;
    guardNavigation(() => { form.__guardOwn = true; form.requestSubmit(submitter && submitter !== form ? submitter : undefined); });
}, true);
document.addEventListener('submit', (e) => { if ((e.target.__guardOwn || e.target.matches?.('[data-guard]')) && !e.defaultPrevented) allowLeave = true; }, false);   // salvar o formulário protegido não pode disparar o aviso nativo

/* voltar/avançar: o histórico recebe uma entrada-sentinela enquanto há pendências */
window.addEventListener('popstate', () => {
    if (!sentinel) return;
    if (history.state?.tsGuard === 1 || location.href !== sentinelHref) return;   // âncora (#) ou entrada-sentinela: não é uma saída da página
    if (anyDirty().length) {
        history.pushState({ tsGuard: 1 }, '', location.href);                         // permanece na página enquanto o modal decide
        guardNavigation(() => { sentinel = false; history.go(-2); });
    } else { sentinel = false; history.back(); }                                      // já está limpo: o "voltar" segue o fluxo normal
});
window.addEventListener('pageshow', (e) => { if (e.persisted) { allowLeave = false; asking = false; } });

/* ---------------- registro ---------------- */
export function register(g) { guards.add(g); update(); return () => { guards.delete(g); update(); }; }
export const touch = update;

/* ---------------- formulários simples: <form data-guard="Nome" [data-draft]> ---------------- */
const NO_DRAFT = ['password', 'file', 'hidden', 'submit', 'button'];
function formGuard(form) {
    const entries = () => [...new FormData(form)].filter(([k]) => k !== '_token' && k !== '_method').map(([k, v]) => [k, v instanceof File ? (v.size ? `${v.name}:${v.size}` : '') : v]);
    let base = JSON.stringify(entries()), saving = false;
    const key = `ts:draft:${uid}:${location.pathname}:${form.dataset.guard}`;
    const draftable = () => form.hasAttribute('data-draft');
    const clearDraft = () => { try { localStorage.removeItem(key); } catch { /* sem storage */ } };
    const g = {
        name: form.dataset.guard,
        isDirty: () => !saving && JSON.stringify(entries()) !== base,
        discard() { form.reset(); form.dispatchEvent(new Event('input', { bubbles: true })); form.dispatchEvent(new Event('change', { bubbles: true })); base = JSON.stringify(entries()); clearDraft(); update(); },
        async save() {
            if (!form.checkValidity()) { form.reportValidity(); return { ok: false, message: 'Há campos que precisam de atenção.' }; }
            saving = true;
            try {
                const res = await fetch(form.action, { method: 'POST', body: new FormData(form), headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
                if (res.status === 422) { const j = await res.json().catch(() => ({})); saving = false; return { ok: false, message: Object.values(j.errors || {})[0]?.[0] || 'Revise os campos do formulário.' }; }
                if (!res.ok) { saving = false; return { ok: false, message: 'O servidor não conseguiu salvar agora.' }; }
                base = JSON.stringify(entries()); clearDraft(); saving = false; return { ok: true };
            } catch { saving = false; return { ok: false, message: 'Sem conexão com o servidor.' }; }
        },
    };
    form.addEventListener('submit', (e) => { if (!e.defaultPrevented) { form.__guardOwn = true; clearDraft(); } });
    form.addEventListener('input', () => { update(); if (draftable()) scheduleDraft(); });
    form.addEventListener('change', () => { update(); if (draftable()) scheduleDraft(); });
    let t; const scheduleDraft = () => { clearTimeout(t); t = setTimeout(() => { try { const vals = {}; for (const el of form.elements) if (el.name && !NO_DRAFT.includes(el.type) && !el.hasAttribute('data-nodraft')) vals[el.name] = el.type === 'checkbox' || el.type === 'radio' ? (el.checked ? el.value : null) : el.value; if (g.isDirty()) localStorage.setItem(key, JSON.stringify({ at: Date.now(), vals })); else clearDraft(); } catch { /* sem storage */ } }, 600); };
    /* rascunho anterior? oferece restaurar (nunca aplica sozinho) */
    if (draftable()) { try {
        const d = JSON.parse(localStorage.getItem(key) || 'null');
        if (d && Date.now() - d.at < 7 * 864e5 && Object.entries(d.vals).some(([k, v]) => { const el = form.elements[k]; return el && v !== null && el.value !== v && el.type !== 'radio' && el.type !== 'checkbox'; })) {
            const bar = document.createElement('div'); bar.className = 'draft-bar'; bar.setAttribute('role', 'status');
            bar.innerHTML = '<span>Encontramos um rascunho não salvo desta edição.</span><button type="button" class="btn-text" data-d="restore">Restaurar</button><button type="button" class="btn-text" data-d="drop">Descartar rascunho</button>';
            form.prepend(bar);
            bar.addEventListener('click', (e) => { const a = e.target.dataset?.d; if (!a) return; if (a === 'restore') { for (const [k, v] of Object.entries(d.vals)) { const el = form.elements[k]; if (el && v !== null && el.type !== 'radio' && el.type !== 'checkbox') { el.value = v; el.dispatchEvent(new Event('input', { bubbles: true })); } } } else clearDraft(); bar.remove(); update(); });
        } else if (d) clearDraft();
    } catch { /* ignora */ } }
    register(g);
}
document.querySelectorAll('form[data-guard]').forEach(formGuard);

window.TrackScore = Object.assign(window.TrackScore || {}, { guard: { register, touch, anyDirty: () => anyDirty().length > 0, closeAnimated, key: (n) => `ts:draft:${uid}:${location.pathname}:${n}` } });
