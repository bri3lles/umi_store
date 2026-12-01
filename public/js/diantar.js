(function () {
    'use strict';

    // Isi checkout = item keranjang yang tercentang di database (dikirim server).
    // Pesanan sementara masih di localStorage, jadi kuncinya dipisah per akun agar tidak bocor antar user.
    const UID = (window.umiCheckoutConfig && window.umiCheckoutConfig.userId) || 'guest';
    const ORDER_KEY = 'umiOrders:' + UID;
    const CHECKOUT_KEY = 'umiCheckout:' + UID;

    let cart = [];
    // Alamat milik akun yang login, dikirim server. null = belum punya alamat.
    let address = (window.umiCheckoutConfig && window.umiCheckoutConfig.address) || null;
    let shippingType = 'delivery';
    let deliveryCost = null;
    let shippingCost = 0;

    const money = value => 'Rp ' + Number(value || 0).toLocaleString('id-ID');

    function escapeHtml(value) {
        return String(value ?? '').replace(/[&<>'"]/g, char => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#039;', '"': '&quot;'
        }[char]));
    }

    function loadCart() {
        const items = window.umiCheckoutConfig && window.umiCheckoutConfig.items;
        return Array.isArray(items) ? items : [];
    }

    function normalizeCart(items) {
        return items.map(item => ({
            id: item.id || item.productId || 'product-' + Math.random().toString(36).slice(2),
            name: item.name || item.product_name || 'Produk Umi Store',
            price: Number(item.price || item.harga || 0),
            qty: Math.max(1, Number(item.qty || item.quantity || 1)),
            size: item.size || item.ukuran || '-',
            color: item.color || item.warna || '-',
            image: item.image || item.img || item.image_url || '',
            stock: Number(item.stock || 999)
        }));
    }

    function getCart() {
        cart = normalizeCart(loadCart());
        return cart;
    }

    function subtotal() {
        return getCart().reduce((sum, item) => sum + item.price * item.qty, 0);
    }

    function renderAddress() {
        const recipient = document.getElementById('displayRecipient');
        const addressText = document.getElementById('displayAddressText');
        const noteBox = document.getElementById('displayNoteBox');
        const noteText = document.getElementById('displayNoteText');

        const openBtn = document.getElementById('btnOpenUbahAlamat');

        if (!address) {
            if (recipient) recipient.textContent = 'Belum ada alamat pengiriman';
            if (addressText) addressText.textContent = 'Tambahkan alamat pengiriman untuk melanjutkan pesanan.';
            if (noteBox) noteBox.style.display = 'none';
            if (openBtn) openBtn.innerHTML = '<i class="fa-solid fa-plus"></i> Tambah Alamat';
            return;
        }

        if (recipient) recipient.textContent = address.phone ? `${address.name} (${address.phone})` : address.name;
        if (addressText) addressText.textContent = address.address;
        if (noteBox) noteBox.style.display = address.note ? 'flex' : 'none';
        if (noteText) noteText.textContent = address.note ? `Catatan Pengiriman: "${address.note}"` : '';
        if (openBtn) openBtn.innerHTML = '<i class="fa-solid fa-pen"></i> Ubah Alamat';
    }

    function renderItems() {
        const container = document.getElementById('summaryItemsContainer');
        const empty = document.getElementById('summaryEmptyState');
        const badge = document.getElementById('summaryItemCountBadge');
        if (!container) return;

        const items = getCart();
        const count = items.reduce((sum, item) => sum + item.qty, 0);

        if (badge) badge.textContent = `${count} Produk`;
        if (empty) empty.style.display = items.length ? 'none' : 'block';

        container.querySelectorAll('.summary-item-card').forEach(el => el.remove());

        items.forEach(item => {
            const card = document.createElement('div');
            card.className = 'summary-item-card';
            card.innerHTML = `
                <img src="${escapeHtml(item.image || '/images/placeholder-product.png')}" alt="${escapeHtml(item.name)}" class="summary-item-img" onerror="this.style.visibility='hidden'">
                <div class="summary-item-details" style="flex:1;">
                    <h4>${escapeHtml(item.name)}</h4>
                    <p>${escapeHtml(item.color)} • Size ${escapeHtml(item.size)} • ${item.qty}x</p>
                    <div class="summary-item-price">${money(item.price * item.qty)}</div>
                </div>
            `;
            container.insertBefore(card, empty || null);
        });
    }

    function renderTotals() {
        const sub = subtotal();
        const discount = 0;
        const total = Math.max(0, sub - discount + shippingCost);

        const subtotalEl = document.getElementById('subtotalDisplay');
        const discountRow = document.getElementById('discountRow');
        const discountEl = document.getElementById('discountDisplay');
        const shippingEl = document.getElementById('shippingFeeDisplay');
        const grandEl = document.getElementById('grandTotalDisplay');

        if (subtotalEl) subtotalEl.textContent = money(sub);
        if (discountRow) discountRow.style.display = discount ? 'flex' : 'none';
        if (discountEl) discountEl.textContent = '-' + money(discount);
        if (shippingEl) shippingEl.textContent = shippingCost ? money(shippingCost) : 'GRATIS';
        if (grandEl) grandEl.textContent = money(total);

        return { subtotal: sub, discount, shipping: shippingCost, total };
    }

    window.selectShipping = function (card, cost, type) {
        document.querySelectorAll('.shipping-option-card').forEach(item => {
            item.classList.remove('selected');
            const radio = item.querySelector('input[type="radio"]');
            if (radio) radio.checked = false;
        });

        card.classList.add('selected');
        const radio = card.querySelector('input[type="radio"]');
        if (radio) radio.checked = true;

        shippingType = type || card.dataset.shippingType || 'delivery';
        shippingCost = shippingType === 'pickup' ? 0 : Number(deliveryCost || 0);

        const pickupInfo = document.getElementById('storePickupInfo');
        if (pickupInfo) pickupInfo.style.display = shippingType === 'pickup' ? 'block' : 'none';

        renderTotals();
    };

    function openAddressModal() {
        const modal = document.getElementById('modalUbahAlamat');
        if (!modal) return;
        const heading = document.getElementById('addressModalHeading');
        if (heading) heading.textContent = address ? 'Ubah Alamat Pengiriman' : 'Tambah Alamat Pengiriman';
        document.getElementById('editPhone').value = address?.phone || window.umiCheckoutConfig.accountPhone || '';
        document.getElementById('editStreet').value = address?.address || '';
        document.getElementById('editNote').value = address?.note || '';
        document.getElementById('editDestination').value = address?.destination_label || '';
        document.getElementById('editDestinationId').value = address?.destination_id || '';
        modal.style.display = 'flex';
    }

    function closeAddressModal() {
        const modal = document.getElementById('modalUbahAlamat');
        if (modal) modal.style.display = 'none';
    }

    async function saveEditedAddress() {
        const phone = document.getElementById('editPhone')?.value.trim();
        const street = document.getElementById('editStreet')?.value.trim();
        const note = document.getElementById('editNote')?.value.trim() || '';
        const destinationId = document.getElementById('editDestinationId')?.value || '';
        const destinationLabel = document.getElementById('editDestination')?.value.trim() || '';

        if (!destinationId && !address?.destination_id) {
            showToast('Pilih kecamatan/kota dari daftar yang muncul.', 'error');
            return;
        }

        if (!phone || !street) {
            showToast('Nomor handphone dan alamat wajib diisi.', 'error');
            return;
        }

        const button = document.getElementById('btnSaveEditAddress');
        if (button) button.disabled = true;

        try {
            // Disimpan ke akun yang login (bukan localStorage), jadi ikut tampil di Pengaturan.
            const response = await fetch(window.umiCheckoutConfig.routes.saveAddress, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': window.umiCheckoutConfig.csrfToken
                },
                body: JSON.stringify({
                    phone, address: street, note,
                    destination_id: destinationId || null,
                    destination_label: destinationLabel || null
                })

            });

            const data = await response.json().catch(() => ({}));

            if (!response.ok) {
                const firstError = data.errors ? Object.values(data.errors)[0]?.[0] : null;
                throw new Error(firstError || data.message || 'Alamat gagal disimpan.');
            }

            address = data.address;
            renderAddress();
            closeAddressModal();
            showToast('Alamat pengiriman disimpan.');
            loadDeliveryCost(); // Hitung ulang ongkir setelah alamat diubah.
        } catch (error) {
            showToast(error.message || 'Alamat gagal disimpan.', 'error');
        } finally {
            if (button) button.disabled = false;
        }
    }

    function showToast(message, type = 'success') {
        let toast = document.getElementById('umiCheckoutToast');
        if (!toast) {
            toast = document.createElement('div');
            toast.id = 'umiCheckoutToast';
            toast.style.cssText = 'position:fixed;right:24px;bottom:24px;z-index:9999;padding:13px 17px;border-radius:10px;background:#002D72;color:#fff;font:600 14px Inter,sans-serif;box-shadow:0 10px 30px rgba(0,0,0,.15);transition:.2s;';
            document.body.appendChild(toast);
        }
        toast.textContent = message;
        toast.style.background = type === 'error' ? '#b42318' : '#002D72';
        clearTimeout(window.__umiToastTimer);
        window.__umiToastTimer = setTimeout(() => toast.remove(), 2800);
    }

    function saveCheckoutSnapshot() {
        const totals = renderTotals();
        const snapshot = {
            items: getCart(),
            address,
            shippingType,
            shippingCost,
            totals,
            pickupTime: document.getElementById('pickupTime')?.value || null,
            createdAt: new Date().toISOString()
        };
        localStorage.setItem(CHECKOUT_KEY, JSON.stringify(snapshot));
        return snapshot;
    }

    async function startPayment() {
        if (!getCart().length) {
            showToast('Keranjang masih kosong.', 'error');
            return;
        }

        if (shippingType === 'delivery' && (!address || !address.name || !address.phone || !address.address)) {
            showToast('Lengkapi alamat pengiriman terlebih dahulu.', 'error');
            openAddressModal();
            return;
        }

        if (shippingType === 'delivery' && deliveryCost === null) {
            showToast('Ongkir belum tersedia. Pilih kecamatan/kota pada alamat.', 'error');
            openAddressModal();
            return;
        }

        const snapshot = saveCheckoutSnapshot();
        const button = document.getElementById('btnLanjutBayar');
        if (button) {
            button.disabled = true;
            button.dataset.originalText = button.innerHTML;
            button.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Menyiapkan pembayaran...';
        }

        try {
            const response = await fetch(window.umiCheckoutConfig.routes.paymentToken, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': window.umiCheckoutConfig.csrfToken
                },
                body: JSON.stringify({
                    shipping_type: snapshot.shippingType,
                    pickup_time: snapshot.pickupTime
                })
            });

            const data = await response.json();
            if (!response.ok || !data.snap_token) {
                throw new Error(data.message || 'Token pembayaran tidak tersedia.');
            }

            if (!window.snap) throw new Error('Midtrans Snap belum termuat.');

            activeOrder = data;
            let settled = false;

            window.snap.pay(data.snap_token, {
                // Hanya pembayaran yang sudah lunas yang membawa pembeli ke halaman pesanan.
                onSuccess: function () { settled = true; finishCheckout(data, true); },
                // Belum lunas (QRIS/VA diterbitkan tapi belum dibayar) = sama dengan batal: tetap di halaman ini.
                onPending: function () { settled = true; abandonOrder(data); },
                onError: function () {
                    showToast('Pembayaran gagal. Silakan coba lagi.', 'error');
                },
                onClose: function () {
                    if (settled) return;
                    abandonOrder(data);
                }
            });
        } catch (error) {
            console.error(error);
            showToast(error.message || 'Gagal menyiapkan pembayaran.', 'error');
        } finally {
            if (button) {
                button.disabled = false;
                button.innerHTML = button.dataset.originalText || 'Lanjutkan ke Pembayaran';
            }
        }
    }

    // Pesanan yang sedang menunggu popup Midtrans. Dipakai untuk membatalkannya bila halaman ditinggalkan.
    let activeOrder = null;

    // Belum membayar (popup ditutup / pembayaran tidak diselesaikan): server membatalkan pesanan (stok kembali),
    // produk tetap ada di keranjang, dan pembeli tetap di halaman ini. Hanya bila ternyata sudah lunas
    // (mis. baru saja dibayar) pembeli dibawa ke halaman pesanan.
    async function abandonOrder(order) {
        const routes = window.umiCheckoutConfig.routes;
        try {
            const res = await fetch(routes.checkoutBase + '/' + order.order_id + '/abandon', {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': window.umiCheckoutConfig.csrfToken }
            });
            const result = await res.json().catch(() => ({}));

            if (res.ok && result.payment_status === 'paid') {
                finishCheckout(order, true);
                return;
            }

            if (res.ok && result.abandoned) {
                activeOrder = null;
                showToast('Pembayaran dibatalkan. Produk tetap ada di keranjang.');
                return;
            }
        } catch (e) { /* jaringan bermasalah: pesanan dibersihkan otomatis nanti */ }

        showToast('Pembayaran belum selesai. Silakan coba lagi.', 'error');
    }

    window.addEventListener('pagehide', function () {
        if (!activeOrder || !navigator.sendBeacon) return;
        const body = new FormData();
        body.append('_token', window.umiCheckoutConfig.csrfToken);
        navigator.sendBeacon(window.umiCheckoutConfig.routes.checkoutBase + '/' + activeOrder.order_id + '/abandon', body);
    });

    function finishCheckout(order, trySync) {
        activeOrder = null;
        localStorage.removeItem(CHECKOUT_KEY);
        const routes = window.umiCheckoutConfig.routes;
        const goToOrder = () => { window.location.href = routes.orderBase + '/' + encodeURIComponent(order.order_number); };

        if (!trySync) { goToOrder(); return; }

        // Cadangan webhook: minta server mengecek status ke Midtrans sebelum pindah halaman.
        fetch(routes.syncBase + '/' + order.order_id + '/sync', {
            headers: { 'Accept': 'application/json' }
        }).finally(goToOrder);
    }

    async function loadDeliveryCost() {
    const priceEl = document.getElementById('deliveryPrice');
    if (priceEl) priceEl.textContent = 'Menghitung...';

    try {
        const res = await fetch(window.umiCheckoutConfig.routes.shippingCost, {
            method: 'POST',
            headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': window.umiCheckoutConfig.csrfToken }
        });
        const data = await res.json().catch(() => ({}));
        if (!res.ok) throw new Error(data.message || 'Ongkir gagal dihitung.');

        deliveryCost = Number(data.cost);
        if (priceEl) priceEl.textContent = money(deliveryCost);

        // Kurir, layanan, dan estimasi tiba diambil dari Raja Ongkir, bukan tulisan tetap.
        const info = document.querySelector('[data-shipping-type="delivery"] .shipping-info');
        if (info) {
            info.innerHTML = `<h4>Dikirim <span class="badge-rekomendasi">Reguler</span></h4>
                <p>${escapeHtml(data.courier)} ${escapeHtml(data.service)}</p>
                <p>Estimasi tiba: ${escapeHtml(data.etd || '-')}</p>`;
        }
    } catch (error) {
        deliveryCost = null;
        if (priceEl) priceEl.textContent = 'Belum tersedia';
        const failInfo = document.querySelector('[data-shipping-type="delivery"] .shipping-info');
        if (failInfo) {
            failInfo.innerHTML = `<h4>Dikirim <span class="badge-rekomendasi">Reguler</span></h4>
                <p>Ongkir belum tersedia</p>
                <p>Lengkapi alamat dan kecamatan/kota</p>`;
        }
        if (address) showToast(error.message, 'error');
    }

    if (shippingType === 'delivery') {
        shippingCost = Number(deliveryCost || 0);
        renderTotals();
    }
}

    document.addEventListener('DOMContentLoaded', function () {
        getCart();
        renderAddress();
        renderItems();
        renderTotals();
        loadDeliveryCost();
        
        const destInput = document.getElementById('editDestination');
        const destId = document.getElementById('editDestinationId');
        const destBox = document.getElementById('destinationResults');
        let destTimer;
        
        destInput?.addEventListener('input', () => {
            destId.value = '';
            clearTimeout(destTimer);
            const q = destInput.value.trim();
            if (q.length < 3) { destBox.innerHTML = ''; return; }
            
            destTimer = setTimeout(async () => {
                const res = await fetch(`${window.umiCheckoutConfig.routes.destinationSearch}?search=${encodeURIComponent(q)}`, {
                    headers: { 'Accept': 'application/json' }
                });

                const body = await res.json().catch(() => []);
                if (!res.ok) {
                    destBox.innerHTML = '';
                    showToast((body && body.message) || 'Pencarian lokasi gagal.', 'error');
                    return;
                }
                const list = Array.isArray(body) ? body : [];
                destBox.innerHTML = list.length ? '' : '<div style="padding:8px 12px;color:#64748b">Lokasi tidak ditemukan.</div>';
                list.forEach(d => {
                    const b = document.createElement('button');
                    b.type = 'button';
                    b.textContent = d.label;
                    b.addEventListener('click', () => {
                        destInput.value = d.label;
                        destId.value = d.id;
                        destBox.innerHTML = '';
                    });
                    destBox.appendChild(b);
                });
            }, 350);
        });

        document.getElementById('btnOpenUbahAlamat')?.addEventListener('click', openAddressModal);
        document.getElementById('closeUbahModal')?.addEventListener('click', closeAddressModal);
        document.getElementById('btnSaveEditAddress')?.addEventListener('click', saveEditedAddress);
        document.getElementById('btnLanjutBayar')?.addEventListener('click', startPayment);

        document.getElementById('modalUbahAlamat')?.addEventListener('click', function (event) {
            if (event.target === this) closeAddressModal();
        });

        document.addEventListener('keydown', event => {
            if (event.key === 'Escape') closeAddressModal();
        });

        // Belum punya alamat: munculkan popup untuk mengisi (dipasang paling akhir).
        if (!address) openAddressModal();
    });
})();