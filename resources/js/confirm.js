/* Modal global de confirmação.
   Uso declarativo:  <form data-confirm="Texto" data-confirm-title="Título" data-confirm-action="Excluir">…</form>
   (também em <button data-confirm> dentro de um form).
   Uso programático: await TrackScore.confirm({ title, text, action }) → true/false.
   A operação só roda depois do "Confirmar"; durante o envio o botão fica bloqueado (sem duplo clique). */

import { closeAnimated, trapFocus } from './guard.js';

const dlg = document.getElementById('confirm-dialog');
let resolver = null;
let opener = null;

function open({ title = 'Tem certeza?', text = '', action = 'Confirmar', danger = true } = {}) {
    if (!dlg) return Promise.resolve(window.confirm(text || title)); // sem o modal na página, cai no padrão do navegador
    if (resolver || document.querySelector('dialog[open]')) return Promise.resolve(false); // nunca dois modais ao mesmo tempo
    return new Promise((resolve) => {
        resolver = resolve;
        opener = document.activeElement;
        dlg.querySelector('[data-confirm-title]').textContent = title;
        dlg.querySelector('[data-confirm-text]').textContent = text;
        const err = dlg.querySelector('[data-confirm-error]');
        err.hidden = true;
        const yes = dlg.querySelector('[data-confirm-yes]');
        yes.textContent = action;
        yes.className = `btn ${danger ? 'btn-danger' : 'btn-primary'}`;
        dlg.classList.toggle('is-danger', danger);
        yes.disabled = false;
        yes.classList.remove('is-loading');
        dlg.querySelector('[data-confirm-no]').disabled = false;
        dlg.showModal();
        dlg.querySelector('[data-confirm-no]').focus(); // foco no Cancelar: evita confirmar sem querer com Enter
    });
}

async function close(result) {
    const r = resolver; resolver = null;
    const back = opener; opener = null;
    await closeAnimated(dlg);
    r?.(result);
    if (back && document.contains(back)) back.focus();
}

if (dlg) {
    trapFocus(dlg);
    dlg.querySelector('[data-confirm-yes]').addEventListener('click', () => {
        const yes = dlg.querySelector('[data-confirm-yes]');
        if (yes.disabled) return;
        yes.disabled = true; // proteção contra duplo clique
        close(true);
    });
    dlg.querySelector('[data-confirm-no]').addEventListener('click', () => close(false));
    dlg.addEventListener('cancel', (e) => { e.preventDefault(); close(false); });     // Escape
    dlg.addEventListener('click', (e) => { if (e.target === dlg) close(false); });     // clique no fundo
}

document.addEventListener('submit', async (e) => {
    const form = e.target;
    const source = e.submitter?.hasAttribute?.('data-confirm') ? e.submitter : form;
    if (!source.matches?.('[data-confirm]') || form.dataset.confirmed) return;
    e.preventDefault();
    const ok = await open({ title: source.dataset.confirmTitle, text: source.dataset.confirm, action: source.dataset.confirmAction || 'Confirmar' });
    if (!ok) return;
    form.dataset.confirmed = '1';
    form.requestSubmit(e.submitter && e.submitter !== form ? e.submitter : undefined);
}, true);

window.addEventListener('pageshow', () => document.querySelectorAll('form[data-confirmed]').forEach((f) => delete f.dataset.confirmed));
window.TrackScore = Object.assign(window.TrackScore || {}, { confirm: open });
