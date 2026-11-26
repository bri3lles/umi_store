// Keranjang belanja: data disimpan di database per akun. Halaman ini hanya menampilkan
// dan mengirim perubahan ke server (/keranjang/...), tidak memakai localStorage.
document.addEventListener('DOMContentLoaded', function () {
    const cfg = window.umiCartConfig;
    if (!cfg) return;

    const list = document.getElementById('cartList');
    const emptyState = document.getElementById('cartEmptyState');
    const selectAll = document.getElementById('selectAll');
    const selectAllCount = document.getElementById('selectAllCount');
    const summaryBadge = document.querySelector('.summary-card .summary-item-badge');
    const subtotalEl = document.querySelector('.summary-card .price-row span:last-child');
    const totalEl = document.querySelector('.summary-card .total-price');

    let items = cfg.items || [];

    const money = v => 'Rp ' + Number(v || 0).toLocaleString('id-ID');
    const esc = v => String(v ?? '').replace(/[&<>'"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#039;', '"': '&quot;' }[c]));

    function toast(message) {
        let el = document.getElementById('umiCartToast');
        if (!el) {
            el = document.createElement('div');
            el.id = 'umiCartToast';
            el.style.cssText = 'position:fixed;right:24px;bottom:24px;z-index:9999;background:#002D72;color:#fff;padding:12px 16px;border-radius:10px;font:600 14px Inter,sans-serif';
            document.body.appendChild(el);
        }
        el.textContent = message;
        clearTimeout(window.__cartToast);
        window.__cartToast = setTimeout(() => el.remove(), 2200);
    }

    async function api(method, url, body) {
        try {
            const res = await fetch(url, {
                method,
                headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': cfg.csrf },
                body: body ? JSON.stringify(body) : undefined
            });
            const data = await res.json().catch(() => ({}));
            if (!res.ok) { toast(data.message || 'Gagal menyimpan perubahan.'); return false; }
            items = data.items;
            render();
            return true;
        } catch (e) {
            toast('Koneksi bermasalah. Coba lagi.');
            return false;
        }
    }

    function itemHtml(it) {
        const dot = it.colorHex ? `<span class="dot-color" style="background:${esc(it.colorHex)};border:1px solid #cbd5e1;"></span> ` : '';
        const meta = `<div class="cart-item-meta-row">
              ${it.size ? `<span class="meta-badge">Ukuran: ${esc(it.size)}</span>` : ''}
              ${it.color ? `<span class="meta-color">${dot}${esc(it.color)}</span>` : ''}
            </div>`;

        if (!it.available) {
            return `<div class="cart-item-card out-of-stock" data-id="${it.id}">
          <div class="cart-item-checkbox"><input type="checkbox" disabled></div>
          <div class="img-container-out"><img src="${esc(it.image)}" alt="${esc(it.name)}"><span class="badge-out-stock">STOK HABIS</span></div>
          <div class="cart-item-details">
            <div class="cart-item-title" style="color: var(--text-muted);">${esc(it.name)}</div>
            ${meta}
            <div class="out-warning"><i class="fa-solid fa-circle-exclamation"></i> Produk ini sedang tidak tersedia</div>
          </div>
          <div class="cart-item-right-content">
            <button type="button" class="btn-wishlist" data-act="wishlist"><i class="fa-regular fa-heart"></i> Pindahkan ke Wishlist</button>
            <button type="button" class="btn-delete" data-act="delete" title="Hapus"><i class="fa-regular fa-trash-can"></i></button>
          </div>
        </div>`;
        }

        return `<div class="cart-item-card" data-id="${it.id}">
          <div class="cart-item-checkbox"><input type="checkbox" class="item-checkbox" ${it.selected ? 'checked' : ''}></div>
          <a href="${esc(it.url)}"><img src="${esc(it.image)}" alt="${esc(it.name)}"></a>
          <div class="cart-item-details">
            <div class="cart-item-title">${esc(it.name)}</div>
            ${meta}
            <div class="cart-item-unit-price">${money(it.price)} / pcs</div>
          </div>
          <div class="cart-item-right-content">
            <div class="cart-item-total-price">${money(it.price * it.qty)}</div>
            <div class="cart-item-actions-row">
              <button type="button" class="btn-delete" data-act="delete" title="Hapus"><i class="fa-regular fa-trash-can"></i></button>
              <div class="qty-control">
                <button type="button" class="qty-btn" data-act="minus">−</button>
                <span class="qty-number">${it.qty}</span>
                <button type="button" class="qty-btn" data-act="plus">+</button>
              </div>
            </div>
          </div>
        </div>`;
    }

    function render() {
        list.innerHTML = items.map(itemHtml).join('');

        const buyable = items.filter(i => i.available);
        const picked = buyable.filter(i => i.selected);
        const count = picked.reduce((n, i) => n + i.qty, 0);
        const subtotal = picked.reduce((n, i) => n + i.price * i.qty, 0);

        if (selectAllCount) selectAllCount.textContent = count;
        if (summaryBadge) summaryBadge.textContent = `${count} Item`;
        if (subtotalEl) subtotalEl.textContent = money(subtotal);
        if (totalEl) totalEl.textContent = money(subtotal);
        if (selectAll) selectAll.checked = buyable.length > 0 && picked.length === buyable.length;
        if (emptyState) emptyState.style.display = items.length ? 'none' : 'block';
    }

    const find = el => items.find(i => String(i.id) === el.closest('.cart-item-card')?.dataset.id);

    list.addEventListener('click', function (e) {
        const btn = e.target.closest('[data-act]');
        if (!btn) return;
        const it = find(btn);
        if (!it) return;
        const url = `${cfg.urls.base}/${it.id}`;

        if (btn.dataset.act === 'plus') {
            if (it.qty >= it.stock) { toast('Stok tidak mencukupi.'); return; }
            api('PATCH', url, { quantity: it.qty + 1 });
        } else if (btn.dataset.act === 'minus') {
            if (it.qty > 1) api('PATCH', url, { quantity: it.qty - 1 });
        } else if (btn.dataset.act === 'delete') {
            api('DELETE', url).then(ok => ok && toast('Produk dihapus dari keranjang.'));
        } else if (btn.dataset.act === 'wishlist') {
            api('POST', `${url}/wishlist`).then(ok => ok && toast('Dipindahkan ke wishlist.'));
        }
    });

    list.addEventListener('change', function (e) {
        if (!e.target.matches('.item-checkbox')) return;
        const it = find(e.target);
        if (it) api('PATCH', `${cfg.urls.base}/${it.id}`, { selected: e.target.checked });
    });

    selectAll?.addEventListener('change', () => api('PATCH', cfg.urls.selectAll, { selected: selectAll.checked }));

    function deleteSelected() {
        if (!items.some(i => i.selected && i.available)) { toast('Pilih minimal satu produk.'); return; }
        api('DELETE', cfg.urls.destroySelected);
    }
    document.querySelector('.btn-delete-selected')?.addEventListener('click', deleteSelected);

    // Checkout memakai item yang tercentang di database (dibaca server di halaman /diantar).
    document.getElementById('btnOpenPopup')?.addEventListener('click', function () {
        if (!items.some(i => i.selected && i.available)) { toast('Pilih minimal satu produk.'); return; }
        window.location.href = window.routeDiantar;
    });

    render();
});
