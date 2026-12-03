/* Comportamentos de formulário e navegação compartilhados. */

const $ = (sel, root = document) => root.querySelector(sel);
const $$ = (sel, root = document) => [...root.querySelectorAll(sel)];

/* Barra de progresso ao navegar / enviar formulários. */
const html = document.documentElement;
document.addEventListener('click', (e) => {
    const a = e.target.closest('a[href]');
    if (!a || e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || a.target === '_blank' || a.hasAttribute('download')) return;
    const url = new URL(a.href, location.href);
    if (url.origin === location.origin && !(url.pathname === location.pathname && url.hash)) html.classList.add('is-navigating');
});
document.addEventListener('submit', (e) => { if (!e.defaultPrevented) html.classList.add('is-navigating'); });
window.addEventListener('pageshow', () => html.classList.remove('is-navigating'));

/* Selects que aplicam o filtro ao mudar. */
document.addEventListener('change', (e) => { if (e.target.matches('[data-autosubmit]')) e.target.form?.requestSubmit(); });

/* Disponibilidade do username (o servidor valida de novo ao salvar). */
$$('[data-username-check]').forEach((input) => {
    const out = $(input.dataset.usernameTarget || '[data-username-msg]', input.closest('.field') || document);
    const url = input.dataset.usernameCheck;
    let timer, ctrl;
    const show = (cls, text) => {
        input.classList.toggle('is-valid', cls === 'ok');
        input.classList.toggle('is-invalid', cls === 'err');
        if (out) { out.textContent = text; out.className = `${cls === 'ok' ? 'ok-text' : cls === 'err' ? 'error-text' : 'hint'}`; out.setAttribute('data-username-msg', ''); }
    };
    input.addEventListener('input', () => {
        clearTimeout(timer); ctrl?.abort();
        const value = input.value.trim().replace(/^@/, '');
        if (value === (input.dataset.current || '')) { show('hint', 'Este é o seu nome de usuário atual.'); return; }
        if (!value) { show('hint', ''); return; }
        timer = setTimeout(async () => {
            ctrl = new AbortController();
            show('hint', 'Verificando…');
            try {
                const res = await fetch(`${url}?u=${encodeURIComponent(value)}`, { signal: ctrl.signal, headers: { Accept: 'application/json' } });
                if (!res.ok) throw new Error(res.status);
                const data = await res.json();
                show(data.available ? 'ok' : 'err', data.available ? `@${data.username} está disponível.` : data.message);
            } catch (err) {
                if (err.name !== 'AbortError') show('hint', 'Não foi possível verificar agora. O servidor confirmará ao salvar.');
            }
        }, 350);
    });
});

/* Prévia local de avatar/banner antes de enviar. */
$$('input[type=file][data-preview]').forEach((input) => {
    input.addEventListener('change', () => {
        const target = document.querySelector(input.dataset.preview);
        const file = input.files?.[0];
        if (!target || !file) return;
        if (file.size > (parseInt(input.dataset.maxMb || '4', 10) * 1024 * 1024)) {
            window.TrackScore?.toast.error(`A imagem passa de ${input.dataset.maxMb || 4} MB. Escolha um arquivo menor.`);
            input.value = '';
            return;
        }
        const url = URL.createObjectURL(file);
        if (target.tagName === 'IMG') target.src = url; else target.style.backgroundImage = `url('${url}')`;
    });
});

/* Contador de caracteres em textareas com data-count. */
$$('textarea[data-count]').forEach((ta) => {
    const out = document.querySelector(ta.dataset.count);
    const update = () => { if (out) out.textContent = `${ta.value.length}/${ta.maxLength}`; };
    ta.addEventListener('input', update); update();
});

/* Enquadramento vertical do banner (prévia ao vivo). */
$$('[data-banner-pos]').forEach((range) => {
    const target = document.querySelector(range.dataset.bannerPos);
    range.addEventListener('input', () => { if (target) target.style.backgroundPosition = `center ${range.value}%`; });
});

const bindDynamic = (root = document) => {
    /* Intervalo personalizado: só mostra as datas quando o período é "custom" (e não envia antes de preencher). */
    $$('[data-period]', root).forEach((sel) => {
        const range = sel.closest('form')?.querySelector('[data-range]');
        sel.addEventListener('change', (e) => { if (sel.value === 'custom') { e.stopImmediatePropagation(); if (range) range.hidden = false; range?.querySelector('input')?.focus(); } }, true);
    });
    /* Atraso escalonado da entrada das capas. */
    $$('.is-reveal', root).forEach((g) => [...g.children].forEach((c, i) => c.style.setProperty('--i', i)));
};
bindDynamic();
document.addEventListener('ts:content', (e) => bindDynamic(e.detail?.root || document)); // conteúdo trocado sem recarregar a página
