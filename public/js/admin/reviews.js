(() => {
    const $ = (s, c = document) => c.querySelector(s);
    const $$ = (s, c = document) => [...c.querySelectorAll(s)];
    const page = $('.rv-page');
    if (!page) return;

    /* Filter status & bintang: langsung terapkan saat dipilih */
    $$('[data-rv-autosubmit]', page).forEach((select) =>
        select.addEventListener('change', () => select.form.submit())
    );

    const toggleComposer = (card, open) => {
        const composer = $('[data-rv-composer]', card);
        const trigger = $('[data-rv-reply]', card);
        if (!composer) return;
        composer.hidden = open === undefined ? !composer.hidden : !open;
        trigger?.setAttribute('aria-expanded', String(!composer.hidden));
        if (!composer.hidden) $('textarea', composer)?.focus();
    };

    const delModal = $('[data-modal="delete"]');

    page.addEventListener('click', (e) => {
        const card = e.target.closest('[data-rv-card]');

        if (e.target.closest('[data-rv-reply]') && card) {
            toggleComposer(card);
        } else if (e.target.closest('[data-rv-cancel]') && card) {
            toggleComposer(card, false);
        } else if (e.target.closest('[data-rv-delete]') && delModal) {
            const btn = e.target.closest('[data-rv-delete]');
            $('[data-del-customer]', delModal).textContent = btn.dataset.customer;
            $('[data-del-product]', delModal).textContent = btn.dataset.product;
            $('[data-del-form]', delModal).action = btn.dataset.url;
            delModal.classList.add('is-open');
        }
    });
})();
