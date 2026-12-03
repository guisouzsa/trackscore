/* Seções do perfil sem recarregar a página.
   As abas e os links "Ver todos" do perfil continuam sendo links normais (funcionam sem JS, abrem em nova aba
   e têm URL própria); aqui o clique só troca o miolo da página e atualiza o histórico, então o botão voltar,
   o scroll e o restante do perfil (cabeçalho, lateral) são preservados. Qualquer falha cai na navegação normal. */

const wrap = document.querySelector('.profile-wrap');
const owner = location.pathname.match(/^\/@[^/]+/)?.[0];

if (wrap && owner) {
    const isTabUrl = (u) => {
        if (u.origin !== location.origin) return false;
        const rest = u.pathname.replace(/\/$/, '');
        if (!rest.startsWith(owner)) return false;
        const tail = rest.slice(owner.length);
        return tail === '' || (/^\/[a-z-]+$/.test(tail) && !/^\/(seguidores|seguindo)$/.test(tail));
    };
    let ctrl = null;

    const body = () => wrap.querySelector('.profile-body');
    const tabs = () => wrap.querySelector('.ptabs');

    async function load(url, push) {
        ctrl?.abort();
        ctrl = new AbortController();
        const target = body();
        target.setAttribute('aria-busy', 'true');
        target.classList.add('is-swapping');
        try {
            const res = await fetch(url, { signal: ctrl.signal, headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'text/html' }, credentials: 'same-origin' });
            if (!res.ok || new URL(res.url).pathname !== new URL(url).pathname) throw new Error(String(res.status));
            const doc = new DOMParser().parseFromString(await res.text(), 'text/html');
            const nextBody = doc.querySelector('.profile-body');
            const nextTabs = doc.querySelector('.ptabs');
            if (!nextBody || !nextTabs) throw new Error('layout');
            target.innerHTML = nextBody.innerHTML;
            tabs().innerHTML = nextTabs.innerHTML;
            document.title = doc.title;
            if (push) history.pushState({ pt: 1 }, '', url);
            const top = tabs().getBoundingClientRect().top;
            if (top < 0 || top > innerHeight * 0.6) tabs().scrollIntoView({ block: 'start', behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
            document.dispatchEvent(new CustomEvent('ts:content', { detail: { root: target } }));
        } catch (err) {
            if (err.name === 'AbortError') return;
            location.href = url; // não deu para trocar aqui: navegação normal
        } finally {
            target.removeAttribute('aria-busy');
            target.classList.remove('is-swapping');
        }
    }

    history.replaceState({ pt: 1 }, '', location.href);

    document.addEventListener('click', (e) => {
        const a = e.target.closest('a[href]');
        if (!a || e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || a.target === '_blank' || a.hasAttribute('download')) return;
        if (!wrap.contains(a)) return;
        const url = new URL(a.href, location.href);
        if (!isTabUrl(url)) return;
        e.preventDefault();
        if (url.href === location.href) return;
        document.documentElement.classList.remove('is-navigating');
        load(url.href, true);
    });

    addEventListener('popstate', (e) => {
        if (e.state?.pt && isTabUrl(new URL(location.href))) load(location.href, false);
    });
}
