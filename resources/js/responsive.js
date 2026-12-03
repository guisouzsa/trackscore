/* Ajustes de comportamento responsivo. */

const html = document.documentElement;

/* Teclado virtual aberto (viewport visual bem menor que a janela): esconde a barra inferior para não cobrir campos/botões. */
if (window.visualViewport) {
    const check = () => {
        const open = window.visualViewport.height < window.innerHeight * 0.75 && /^(INPUT|TEXTAREA|SELECT)$/.test(document.activeElement?.tagName || '');
        html.classList.toggle('kbd-open', open);
    };
    window.visualViewport.addEventListener('resize', check);
    document.addEventListener('focusout', () => setTimeout(check, 50));
}

/* Seções "dobráveis" (details.fold): abertas e fixas no desktop; recolhidas por padrão no celular. */
const folds = [...document.querySelectorAll('details.fold')];
if (folds.length) {
    const mq = window.matchMedia('(min-width: 1181px)');
    const apply = (first) => folds.forEach((d) => {
        if (mq.matches) d.open = true;
        else if (first) d.open = d.hasAttribute('data-open-mobile');
        d.classList.toggle('is-fixed', mq.matches);
    });
    apply(true);
    mq.addEventListener('change', () => apply(false));
    folds.forEach((d) => d.querySelector('summary')?.addEventListener('click', (e) => { if (mq.matches) e.preventDefault(); }));
}

/* Placeholder curto da busca em telas estreitas (o texto completo não cabe). */
const searchInput = document.querySelector('.search input[type=search], .search input[name=q]');
if (searchInput) {
    const full = searchInput.placeholder;
    const mq = window.matchMedia('(max-width: 640px)');
    const set = () => { searchInput.placeholder = mq.matches ? 'Buscar' : full; };
    set();
    mq.addEventListener('change', set);
}
