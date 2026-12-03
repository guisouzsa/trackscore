/* Edição de perfil: seletores de imagem (com redução no navegador), prévia ao vivo, alterações não salvas e envio resiliente. */
import { register, touch } from './guard.js';

const $ = (s, r = document) => r.querySelector(s);
const $$ = (s, r = document) => [...r.querySelectorAll(s)];
const toast = window.TrackScore?.toast;
const root = $('[data-pe]');
const form = $('[data-pe-form]');
if (root && form) init();

function init() {
    const bar = $('[data-pe-bar]'), msg = $('[data-pe-msg]'), saveBtn = $('[data-pe-save]'), discardBtn = $('[data-pe-discard]');
    const pv = (n) => root.querySelector(`[data-pv="${n}"]`);
    const pvRoot = $('[data-pv-root]');
    const ACCEPT = ['image/png', 'image/jpeg', 'image/webp'];
    let saving = false;

    /* ---------------- estado "sujo" ---------------- */
    const snapshot = () => JSON.stringify([...new FormData(form)].filter(([k]) => k !== '_token').map(([k, v]) => [k, v instanceof File ? (v.size ? `${v.name}:${v.size}` : '') : v]));
    let base = snapshot();
    const isDirty = () => snapshot() !== base;
    const refresh = () => {
        const d = isDirty();
        bar.classList.toggle('is-dirty', d); bar.classList.remove('is-error');
        saveBtn.disabled = !d || saving; discardBtn.disabled = !d || saving;
        msg.textContent = saving ? 'Salvando…' : d ? 'Você tem alterações não salvas' : 'Sem alterações';
        touch();
    };
    form.addEventListener('input', () => { syncText(); refresh(); });
    form.addEventListener('change', () => { syncText(); refresh(); });

    /* ---------------- prévia de texto/cor ---------------- */
    const val = (n) => form.elements[n]?.value ?? '';
    function syncText() {
        pv('name').textContent = val('display_name').trim() || 'Seu nome';
        pv('username').textContent = val('username').trim().replace(/^@/, '') || 'usuario';
        pv('bio').textContent = val('bio');
        const loc = val('location').trim(); pv('location').textContent = loc; pv('location').hidden = !loc;
        pv('private').hidden = !form.elements.is_private?.checked;
        const acc = form.querySelector('input[name=accent]:checked');
        if (acc?.dataset.hex) pvRoot.style.setProperty('--pv-accent', acc.dataset.hex); else pvRoot.style.removeProperty('--pv-accent');
    }

    /* ---------------- redução de imagem no navegador ---------------- */
    async function shrink(file, kind) {
        const bmp = await createImageBitmap(file).catch(() => null);
        if (!bmp) throw new Error('decode');
        let sx = 0, sy = 0, sw = bmp.width, sh = bmp.height, tw, th;
        if (kind === 'avatar') { const m = Math.min(sw, sh); sx = (sw - m) / 2; sy = (sh - m) / 2; sw = sh = m; tw = th = Math.min(512, m); }
        else { const k = Math.min(1, 1800 / sw); tw = Math.round(sw * k); th = Math.round(sh * k); if (th > 1000) { th = 1000; tw = Math.round(sw * (1000 / sh)); } }
        const c = document.createElement('canvas'); c.width = tw; c.height = th;
        const x = c.getContext('2d'); x.imageSmoothingQuality = 'high'; x.drawImage(bmp, sx, sy, sw, sh, 0, 0, tw, th);
        bmp.close?.();
        const type = c.toDataURL('image/webp').startsWith('data:image/webp') ? 'image/webp' : 'image/jpeg';
        const blob = await new Promise((r) => c.toBlob(r, type, 0.86));
        if (!blob) throw new Error('encode');
        return new File([blob], `${kind}.${type === 'image/webp' ? 'webp' : 'jpg'}`, { type });
    }

    /* ---------------- seletores (avatar e banner) ---------------- */
    $$('[data-pick]').forEach((box) => {
        const kind = box.dataset.pick, maxBytes = Number(box.dataset.maxMb) * 1048576, original = box.dataset.original || '';
        const input = $('input[type=file]', box), removeFlag = $(`[data-remove="${kind}"]`);
        const open = $('[data-pick-open]', box), rm = $('[data-pick-remove]', box), undo = $('[data-pick-undo]', box);
        const state = $('[data-pick-state]', box), err = $('[data-pick-error]', box), label = $('[data-pick-label]', box);
        const thumb = $('[data-pick-thumb]', box), stage = $('[data-banner-stage]', box);
        let objectUrl = null;

        const paint = (url) => {                              // url vazia = padrão
            if (objectUrl && objectUrl !== url) { URL.revokeObjectURL(objectUrl); objectUrl = null; }
            if (kind === 'avatar') {
                const html = url ? `<img src="${url}" alt="">` : null;
                thumb.innerHTML = url ? `<img src="${url}" alt="Foto de perfil">` : thumb.dataset.fallback || thumb.innerHTML;
                const p = pv('avatar'); p.innerHTML = url ? `<img src="${url}" alt="">` : `<span class="pv-initial">${(val('display_name').trim()[0] || '?').toUpperCase()}</span>`; void html;
            } else {
                for (const el of [stage, pv('banner')]) { el.style.backgroundImage = url ? `url('${url}')` : ''; }
                stage.toggleAttribute('data-empty', !url); pv('banner').classList.toggle('is-default', !url);
                $('[data-banner-tip]', box).hidden = !url;
            }
        };
        if (kind === 'avatar') thumb.dataset.fallback = thumb.innerHTML;
        if (kind === 'banner' && original) $('[data-banner-tip]', box).hidden = false;
        const setState = (t, ok = false) => { state.textContent = t; state.classList.toggle('ok', ok); };
        const setErr = (t) => { err.textContent = t; };
        const sync = (hasImage) => { label.textContent = hasImage ? (kind === 'avatar' ? 'Substituir foto' : 'Trocar banner') : (kind === 'avatar' ? 'Escolher foto' : 'Escolher banner'); rm.hidden = !hasImage; };

        open.addEventListener('click', () => input.click());
        input.addEventListener('change', async () => {
            const file = input.files?.[0]; setErr(''); setState('');
            if (!file) return;
            if (!ACCEPT.includes(file.type)) { input.value = ''; setErr('Formato não aceito. Use JPG, PNG ou WebP.'); return; }
            if (file.size > 25 * 1048576) { input.value = ''; setErr('Esse arquivo é grande demais (máximo 25 MB para ler no navegador).'); return; }
            open.classList.add('is-loading'); setState('Preparando imagem…');
            try {
                let out = file;
                try { out = await shrink(file, kind); } catch { /* sem suporte: envia o original, o servidor valida */ }
                if (out.size > maxBytes) throw new Error('size');
                const dt = new DataTransfer(); dt.items.add(out); input.files = dt.files;
                removeFlag.value = '';
                objectUrl = URL.createObjectURL(out); paint(objectUrl); sync(true);
                undo.hidden = false; setState(`Nova imagem pronta (${Math.max(1, Math.round(out.size / 1024))} KB). Salve para aplicar.`, true);
            } catch (e) {
                input.value = ''; setErr(`A imagem continua grande demais (limite ${box.dataset.maxMb} MB). Tente outra.`);
            } finally { open.classList.remove('is-loading'); refresh(); }
        });
        rm.addEventListener('click', () => {
            input.value = ''; removeFlag.value = '1'; paint(''); sync(false); undo.hidden = false; setErr('');
            setState(kind === 'avatar' ? 'Foto será removida ao salvar.' : 'O perfil voltará à capa padrão ao salvar.'); refresh();
        });
        undo.addEventListener('click', () => {
            input.value = ''; removeFlag.value = ''; paint(original); sync(!!original); undo.hidden = true; setErr(''); setState(''); refresh();
        });
        box.__reset = () => { input.value = ''; removeFlag.value = ''; paint(original); sync(!!original); undo.hidden = true; setErr(''); setState(''); };

        /* enquadramento do banner: arrastar ou slider */
        if (kind === 'banner') {
            const range = $('[data-banner-pos]', box);
            const apply = () => { stage.style.backgroundPosition = pv('banner').style.backgroundPosition = `center ${range.value}%`; };
            range.addEventListener('input', apply); apply();
            let startY = null, startV = 0;
            stage.addEventListener('pointerdown', (e) => { if (stage.hasAttribute('data-empty')) return; startY = e.clientY; startV = Number(range.value); stage.setPointerCapture(e.pointerId); });
            stage.addEventListener('pointermove', (e) => { if (startY === null) return; const v = Math.max(0, Math.min(100, startV - ((e.clientY - startY) / stage.clientHeight) * 100)); range.value = Math.round(v); apply(); range.dispatchEvent(new Event('input', { bubbles: true })); });
            const end = () => { startY = null; };
            stage.addEventListener('pointerup', end); stage.addEventListener('pointercancel', end);
        }
    });

    /* ---------------- descartar ---------------- */
    discardBtn.addEventListener('click', () => {
        form.reset(); $$('[data-pick]').forEach((b) => b.__reset?.());
        $$('[data-username-check]').forEach((i) => i.dispatchEvent(new Event('input')));
        syncText(); $$('textarea[data-count]').forEach((t) => t.dispatchEvent(new Event('input')));
        $$('[data-banner-pos]').forEach((r) => r.dispatchEvent(new Event('input')));
        base = snapshot(); refresh(); toast?.info('Alterações descartadas.');
    });

    /* ---------------- envio (sem perder o que foi digitado em caso de falha) ---------------- */
    const clearErrors = () => { $$('.is-invalid', form).forEach((e) => e.classList.remove('is-invalid')); $$('[data-js-err]', form).forEach((e) => e.remove()); };
    /* Salva sem recarregar. `go` = ir para a página do perfil ao concluir (envio normal); o modal de saída passa go=false e segue o próprio destino. */
    async function doSave(go) {
        if (saving) return { ok: false, message: 'Já estamos salvando.' };
        saving = true; saveBtn.classList.add('is-loading'); refresh(); clearErrors();
        let result = { ok: false, message: 'Não foi possível salvar.' };
        try {
            const res = await fetch(form.action, { method: 'POST', body: new FormData(form), headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
            if (res.status === 422) {
                const { errors = {} } = await res.json();
                let first = null;
                for (const [field, list] of Object.entries(errors)) {
                    const name = field.split('.')[0], el = form.elements[name] || form.elements[`${name}[0][url]`];
                    const holder = el?.closest?.('.field, .pick') || form;
                    el?.classList?.add('is-invalid');
                    const s = document.createElement('span'); s.className = 'error-text'; s.dataset.jsErr = ''; s.setAttribute('role', 'alert'); s.textContent = list[0];
                    holder.appendChild(s); first ||= holder;
                }
                toast?.error('Revise os campos destacados. Nada foi perdido.');
                first?.scrollIntoView({ block: 'center', behavior: 'smooth' });
                bar.classList.add('is-error'); msg.textContent = 'Corrija os campos destacados';
                result = { ok: false, message: 'Revise os campos destacados no formulário.' };
            } else if (!res.ok) throw new Error(res.status);
            else {
                const data = await res.json();
                base = snapshot();                  // nada pendente: libera a saída sem aviso
                result = { ok: true };
                saving = false; refresh();
                if (go) location.assign(data.redirect || location.href);
            }
        } catch {
            toast?.error('Sem conexão com o servidor. Suas alterações continuam aqui; tente salvar de novo.');
            bar.classList.add('is-error'); msg.textContent = 'Não foi possível salvar. Tente novamente.';
            result = { ok: false, message: 'Sem conexão com o servidor.' };
        } finally { saving = false; saveBtn.classList.remove('is-loading'); if (!bar.classList.contains('is-error')) refresh(); else { saveBtn.disabled = false; discardBtn.disabled = false; } }
        return result;
    }
    form.addEventListener('submit', (e) => { e.preventDefault(); if (!isDirty()) return; doSave(true); });
    register({ name: 'Perfil', isDirty: () => isDirty() && !saving, save: () => doSave(false), discard: () => discardBtn.click() });

    /* ---------------- navegação lateral ---------------- */
    const links = $$('.pe-nav a'), secs = links.map((a) => $(a.getAttribute('href')));
    if ('IntersectionObserver' in window) {
        const io = new IntersectionObserver((es) => es.forEach((en) => { if (en.isIntersecting) links.forEach((a) => a.classList.toggle('is-on', a.getAttribute('href') === `#${en.target.id}`)); }), { rootMargin: '-20% 0px -70% 0px' });
        secs.forEach((s) => s && io.observe(s));
    }

    syncText(); refresh();
}
