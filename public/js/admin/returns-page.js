// Pilih pengajuan di daftar kiri + pencarian dan filter.
(() => {
    const root = document.querySelector('.rt');
    if (!root) return;
    const items = [...root.querySelectorAll('[data-rt-item]')];
    const details = [...root.querySelectorAll('[data-rt-detail]')];
    const search = root.querySelector('[data-rt-search]');
    const status = root.querySelector('[data-rt-status]');
    const reason = root.querySelector('[data-rt-reason]');
    const count = root.querySelector('[data-rt-count]');
    const empty = root.querySelector('[data-rt-empty]');

    // Diingat supaya pengajuan yang sama tetap terbuka setelah halaman dimuat ulang.
    const KEY = 'rt-selected';
    let selected = null;
    try { selected = sessionStorage.getItem(KEY); } catch (e) {}

    function select(id) {
        items.forEach((i) => {
            const on = i.dataset.rtItem === id;
            i.classList.toggle('is-active', on);
            i.setAttribute('aria-pressed', String(on));
        });
        details.forEach((d) => (d.hidden = d.dataset.rtDetail !== id));
    }

    function apply() {
        const q = search.value.toLowerCase().trim();
        const visible = items.filter((i) => {
            const show = (status.value === 'all' || i.dataset.status === status.value)
                && (reason.value === 'all' || i.dataset.reason === reason.value)
                && (!q || i.dataset.search.includes(q));
            i.hidden = !show;
            return show;
        });
        count.textContent = visible.length
            ? `Menampilkan ${visible.length} dari ${items.length} pengajuan`
            : 'Tidak ada pengajuan yang cocok';
        empty.hidden = visible.length > 0;
        const current = visible.find((i) => i.dataset.rtItem === selected) || visible[0];
        select(current ? current.dataset.rtItem : null);
    }

    items.forEach((i) => i.addEventListener('click', () => {
        selected = i.dataset.rtItem;
        try { sessionStorage.setItem(KEY, selected); } catch (e) {}
        select(selected);
    }));
    search.addEventListener('input', apply);
    status.addEventListener('change', apply);
    reason.addEventListener('change', apply);
    root.querySelector('[data-rt-reset]').addEventListener('click', () => {
        search.value = '';
        status.value = 'all';
        reason.value = 'all';
        apply();
    });
    apply();
})();