/* Serviço global de toasts: window.TrackScore.toast.{success,error,warning,info}(mensagem, opções).
   Também adota as mensagens de sessão do servidor (#flash-data). Nunca mostra detalhes técnicos. */

const ICONS = {
    success: '<path d="m5 12.5 4.5 4.5L19 7.5"/>',
    error: '<circle cx="12" cy="12" r="9"/><path d="M12 7.5v5.5M12 16.5v.01"/>',
    warning: '<path d="M12 3 2 20h20z"/><path d="M12 10v4M12 17.5v.01"/>',
    info: '<circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8v.01"/>',
};
const DEFAULTS = { success: 4500, info: 6000, warning: 8000, error: 0 }; // 0 = fica até ser dispensado
const MAX_VISIBLE = 4;

const root = () => document.querySelector('[data-toasts]');
const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
const seen = new Map(); // evita empilhar a mesma mensagem repetida

function dismiss(el) {
    if (!el || el.dataset.closing) return;
    el.dataset.closing = '1';
    clearTimeout(el._timer);
    el.classList.add('is-leaving');
    setTimeout(() => el.remove(), 180);
}

export function toast(type, message, options = {}) {
    const box = root();
    if (!box || !message) return null;
    type = ICONS[type] ? type : 'info';
    const key = `${type}|${message}`;
    if (seen.has(key) && Date.now() - seen.get(key) < 1500) return null;
    seen.set(key, Date.now());

    while (box.children.length >= (options.max ?? MAX_VISIBLE)) dismiss(box.firstElementChild);

    const el = document.createElement('div');
    el.className = `toast ${type === 'success' ? 'ok' : type === 'error' ? 'err' : type}`;
    el.setAttribute('role', type === 'error' || type === 'warning' ? 'alert' : 'status');
    el.innerHTML = `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${ICONS[type]}</svg>
        <div class="toast-body">${options.title ? `<strong>${esc(options.title)}</strong>` : ''}<span>${esc(message)}</span>${options.action ? `<a class="toast-action" ${options.action.href ? `href="${esc(options.action.href)}"` : 'href="#"'}>${esc(options.action.label)}</a>` : ''}</div>
        <button type="button" aria-label="Fechar aviso">×</button>`;
    el.querySelector('button').addEventListener('click', () => dismiss(el));
    const action = el.querySelector('.toast-action');
    if (action) action.addEventListener('click', (e) => { if (!options.action.href) e.preventDefault(); options.action.onClick?.(); dismiss(el); });

    const ms = options.sticky ? 0 : options.duration ?? DEFAULTS[type];
    if (ms > 0) {
        const start = () => { el._timer = setTimeout(() => dismiss(el), ms); };
        el.addEventListener('mouseenter', () => clearTimeout(el._timer));
        el.addEventListener('mouseleave', start);
        start();
    }
    box.appendChild(el);
    return el;
}
toast.success = (m, o) => toast('success', m, o);
toast.error = (m, o) => toast('error', m, { sticky: true, ...o });
toast.warning = (m, o) => toast('warning', m, o);
toast.info = (m, o) => toast('info', m, o);

window.TrackScore = Object.assign(window.TrackScore || {}, { toast });

/* Mensagens vindas do servidor (só chegam depois de a operação ter sido confirmada pelo backend). */
const flash = document.getElementById('flash-data');
if (flash) {
    try { JSON.parse(flash.textContent).forEach((f) => toast(f.type, f.message, { sticky: !!f.sticky })); } catch { /* ignora JSON inválido */ }
}

/* Conexão: avisa uma vez quando cai e quando volta. */
let offlineToast = null;
window.addEventListener('offline', () => { offlineToast = toast.warning('Você está sem conexão. As ações só serão concluídas quando ela voltar.', { sticky: true }); });
window.addEventListener('online', () => { if (offlineToast) dismiss(offlineToast); offlineToast = null; toast.success('Conexão restabelecida.'); });
