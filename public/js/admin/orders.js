(() => {
    const $ = (s, c = document) => c.querySelector(s);
    const $$ = (s, c = document) => [...c.querySelectorAll(s)];
    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const detailModal = $('[data-modal="detail"]');
    const rejectModal = $('[data-modal="reject"]');
    const dispatchModal = $('[data-modal="dispatch"]');
    const refundModal = $('[data-modal="refund"]');
    if (!dispatchModal) return;

    /* =========================================================
       AJAX: aksi admin tanpa reload + sinkronisasi otomatis
       - submit form aksi (/admin/orders/...) dikirim lewat fetch
       - papan (ringkasan + tabel + pagination) diganti dari HTML balasan
       - tiap beberapa detik cek perubahan (pesanan baru, pembeli menekan
         "Diterima"/"Batalkan", notifikasi Midtrans) dan segarkan papan
    ========================================================= */
    const root = $('.op');
    let boardVersion = root?.dataset.syncVersion || null;
    let flashTimer;

    const swap = (sel, doc) => {
        const cur = $(sel), next = doc.querySelector(sel);
        if (cur && next) cur.replaceWith(next);
    };

    function showFlash(doc) {
        const box = $('#op-flash');
        if (!box) return;
        const msg = doc.querySelector('.admin-content > .alert, .op > .alert, #op-flash .alert');
        box.innerHTML = msg ? msg.outerHTML : '';
        clearTimeout(flashTimer);
        if (msg) flashTimer = setTimeout(() => { box.innerHTML = ''; }, 6000);
    }

    function applyDoc(doc, withFlash) {
        swap('.op-summary', doc);   // kartu angka ringkasan
        swap('#op-list', doc);      // tabel + pagination
        // angka di dropdown filter status, mis. "Pesanan Baru (3)"
        const next = doc.querySelectorAll('select[name="tab"] option');
        $$('select[name="tab"] option').forEach((opt, i) => { if (next[i]) opt.textContent = next[i].textContent; });
        if (withFlash) showFlash(doc);
    }

    const parse = (html) => new DOMParser().parseFromString(html, 'text/html');

    async function refreshBoard() {
        const res = await fetch(location.href, { headers: { 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' });
        if (res.ok) applyDoc(parse(await res.text()), false);
    }

    document.addEventListener('submit', async (e) => {
        const form = e.target;
        // e.defaultPrevented: hormati confirm() pada onsubmit bawaan (Siap Diambil / Selesai)
        if (e.defaultPrevented || form.method.toLowerCase() !== 'post' || !form.action.includes('/admin/orders/') || form.target === '_blank') return;
        e.preventDefault();

        const btn = form.querySelector('[type="submit"]');
        if (btn) btn.disabled = true;

        try {
            const res = await fetch(form.action, {
                method: 'POST',
                body: new FormData(form),          // sudah memuat _token dari @csrf
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',        // redirect back() diikuti otomatis -> HTML papan terbaru
            });
            document.querySelectorAll('.modal.is-open').forEach((m) => m.classList.remove('is-open'));
            applyDoc(parse(await res.text()), true);
            boardVersion = null;                    // jadikan baseline baru pada polling berikutnya
        } catch (err) {
            form.submit();                          // koneksi gagal: kembali ke cara lama (reload)
        } finally {
            if (btn) btn.disabled = false;
        }
    });

    setInterval(async () => {
        if (!root || document.hidden || document.querySelector('.modal.is-open')) return;
        try {
            const res = await fetch(root.dataset.syncUrl, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
            if (!res.ok) return;
            const { version } = await res.json();
            if (boardVersion !== null && version !== boardVersion) await refreshBoard();
            boardVersion = version;
        } catch (err) { /* coba lagi di siklus berikutnya */ }
    }, 2000); // polling ringan (hanya count + max(updated_at)); papan baru dimuat ulang bila versi berubah

    document.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-order-action]');
        const row = btn?.closest('[data-order]');
        if (!row) return;
        const o = JSON.parse(row.dataset.order);

        switch (btn.dataset.orderAction) {
            case 'dispatch':
                $('[data-dp-order]', dispatchModal).textContent = o.no;
                $('[data-dp-buyer]', dispatchModal).textContent = o.buyer;
                $('[data-dp-courier]', dispatchModal).textContent = o.courier;
                $('[data-dp-resi]', dispatchModal).textContent = o.resi || '-';
                $('[data-dp-form]', dispatchModal).action = o.dispatch_url;
                dispatchModal.classList.add('is-open');
                break;
            case 'refund':
                $('[data-rf-order]', refundModal).textContent = o.no;
                $('[data-rf-total]', refundModal).textContent = o.total_label;
                $('[data-rf-buyer]', refundModal).textContent = o.buyer;
                $('[data-rf-bank]', refundModal).textContent = o.refund_bank || 'Pembeli belum mengisi rekening (pesanan lama). Hubungi pembeli.';
                $('[data-rf-form]', refundModal).action = o.refund_url;
                $('[data-rf-form]', refundModal).reset();
                refundModal.classList.add('is-open');
                break;
            case 'detail':
                fillDetail(o);
                detailModal.classList.add('is-open');
                break;
            case 'reject':
                $('[data-rj-order]', rejectModal).textContent = o.no;
                $('[data-rj-buyer]', rejectModal).textContent = o.buyer;
                $('[data-rj-form]', rejectModal).action = o.reject_url;
                $('[data-rj-form]', rejectModal).reset();
                rejectModal.classList.add('is-open');
                break;
        }
    });

    function fillDetail(o) {
        $('[data-od-no]', detailModal).textContent = o.no;
        const st = $('[data-od-status]', detailModal);
        st.className = `status status--${o.status_tone}`;
        st.textContent = o.status_label;

        const cancelled = o.status === 'cancelled';
        $('[data-od-body]', detailModal).innerHTML = `
            <div>
                <section class="od-section"><h3>Pembeli &amp; alamat</h3>
                    <p><b>${esc(o.buyer)}</b> • ${esc(o.phone)}<br>${esc(o.address)}</p></section>
                <section class="od-section"><h3>Pengiriman</h3>
                    <p><b>${esc(o.courier)}</b><br>${o.resi ? 'No. resi: ' + esc(o.resi) : 'Nomor resi belum tersedia'}</p></section>
                <section class="od-section"><h3>Riwayat pesanan</h3>
                    <ul class="timeline">${o.timeline.map((t, i) => `<li class="${cancelled && i === o.timeline.length - 1 ? 'is-cancel' : ''}"><b>${esc(t.label)}</b><small>${esc(t.time)}</small></li>`).join('')}</ul></section>
            </div>
            <div>
                <section class="od-section"><h3>Produk dipesan</h3>
                    <div class="od-items">${o.items.map((i) => `<div class="od-item"><div><b>${esc(i.name)}</b><small>Varian: ${esc(i.variant)} • ${i.qty} pcs</small></div><b>${esc(i.price_label)}</b></div>`).join('')}</div>
                    <div class="od-sum">
                        <div><span>Subtotal</span><span>${esc(o.subtotal_label)}</span></div>
                        <div><span>Ongkos kirim</span><span>${esc(o.shipping_label)}</span></div>
                        <div class="od-total"><span>Total bayar</span><span>${esc(o.total_label)}</span></div>
                    </div></section>
                <section class="od-section"><h3>Pembayaran</h3>
                    <p>${esc(o.method)} ${o.verified ? '• <b style="color:#05603A">Terverifikasi</b>' : '• Belum dibayar'}</p></section>
            </div>`;
    }

})();