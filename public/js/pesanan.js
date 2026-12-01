document.addEventListener('DOMContentLoaded', function () {

    initReviewMediaUpload();
    initReturnMediaUpload();
    initOrderSort();
    initModalOutsideClick();

});

/* =========================================================
   DATA PESANAN (dari database, diisi oleh Blade)
========================================================= */

const orderData = Object.assign({}, window.umiOrders || {});
const returnData = window.umiReturns || {};

function esc(value) {
    return String(value == null ? '' : value)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}

function csrfToken() {
    return (window.umiOrderConfig && window.umiOrderConfig.csrfToken) || '';
}

/* =========================================================
   MODAL DASAR
========================================================= */

const modalIds = [
    'orderDetailModal',
    'cancelModal',
    'paymentModal',
    'reviewModal',
    'viewReviewModal',
    'returnModal',
    'returnDetailModal'
];


function closeAllModals() {

    modalIds.forEach(function (id) {

        const modal = document.getElementById(id);

        if (modal) {
            modal.classList.remove('show');
        }

    });

    document.body.classList.remove('modal-open');

}


function openModal(id) {

    closeAllModals();

    const modal = document.getElementById(id);

    if (!modal) return;

    modal.classList.add('show');

    document.body.classList.add('modal-open');

}


/* =========================================================
   DETAIL PESANAN
========================================================= */

function openOrderDetailModal(orderId) {

    const order = orderData[orderId];

    if (!order) return;

    const set = function (id, text) {
        const el = document.getElementById(id);
        if (el) el.textContent = text;
    };

    set('detailModalTitle', 'Detail Pesanan #' + order.number);
    set('detailModalSubtitle', 'Waktu transaksi: ' + order.date);

    set('detailAddressHeading', order.pickup ? 'Pengambilan di Toko' : 'Alamat Pengiriman');
    set('detailReceiver', order.pickup ? 'Ambil di toko' : (order.receiver || '-'));
    set('detailPhone', order.phone && !order.pickup ? '(' + order.phone + ')' : '');
    set('detailAddress', order.address || '-');

    const addrCard = document.getElementById('detailAddress') && document.getElementById('detailAddress').closest('.modal-info-card');
    if (addrCard) addrCard.style.display = order.legacy ? 'none' : '';
    const shipCard = document.getElementById('detailShippingCard');
    if (shipCard) shipCard.style.display = (order.pickup || order.legacy) ? 'none' : '';
    set('detailCourier', order.courier || '-');
    set('detailEtd', order.etd || '-');
    set('detailResi', order.resi || '-');
    const resiRow = document.getElementById('detailResiRow');
    if (resiRow) resiRow.style.display = order.resi ? '' : 'none';

    const items = document.getElementById('detailItems');
    if (items) {
        items.innerHTML = order.items.map(function (item) {
            return '<div class="modal-product">' +
                '<div><strong>' + esc(item.name) + '</strong>' +
                '<p>' + esc(item.variant) + ' · ' + item.qty + ' pcs × ' + esc(item.unit_label) + '</p></div>' +
                '<strong>' + esc(item.price_label) + '</strong></div>';
        }).join('');
    }

    set('detailSubtotal', order.subtotal_label);
    set('detailShipping', order.shipping_label);
    set('detailMethod', order.method);
    set('detailTotal', order.total_label);

    openModal('orderDetailModal');
}

/* =========================================================
   BATALKAN PESANAN
========================================================= */

let selectedCancelOrder = null;


function openCancelModal(orderId) {

    selectedCancelOrder = orderId;

    const target =
        document.getElementById('cancelOrderTarget');

    if (target) {
        target.textContent = '#' + orderId;
    }

    const acc = document.getElementById('cancelBankAccount');
    if (acc) acc.value = '';

    openModal('cancelModal');

}


async function submitCancelModal() {

    if (!selectedCancelOrder) return;

    const order = orderData[selectedCancelOrder];

    if (!order) return;

    const reason = document.querySelector('input[name="cancel_reason"]:checked');

    const bankName = document.getElementById('cancelBankName');
    const bankAccount = document.getElementById('cancelBankAccount');
    const bankHolder = document.getElementById('cancelBankHolder');

    const account = bankAccount ? bankAccount.value.trim() : '';
    const holder = bankHolder ? bankHolder.value.trim() : '';

    if (!/^[0-9]{6,20}$/.test(account)) {
        alert('Nomor rekening hanya angka (6–20 digit).');
        if (bankAccount) bankAccount.focus();
        return;
    }

    if (!holder) {
        alert('Nama pemilik rekening wajib diisi.');
        if (bankHolder) bankHolder.focus();
        return;
    }

    const body = new FormData();
    body.append('reason', reason ? reason.value : 'lainnya');
    body.append('bank_name', bankName ? bankName.value : '');
    body.append('bank_account', account);
    body.append('bank_holder', holder);

    try {
        const res = await fetch(order.urls.cancel, {
            method: 'POST',
            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken() },
            body: body
        });
        const data = await res.json().catch(function () { return {}; });

        if (!res.ok) {
            const firstError = data.errors ? Object.values(data.errors)[0][0] : null;
            alert(data.message && !data.errors ? data.message : (firstError || data.message || 'Gagal membatalkan pesanan.'));
            return;
        }

        closeAllModals();
        syncOrders(true);
    } catch (e) {
        alert('Koneksi bermasalah. Silakan coba lagi.');
    }

}


/* =========================================================
   PEMBAYARAN
========================================================= */

let selectedPaymentOrder = null;


function openPaymentModal(orderId) {

    selectedPaymentOrder = orderId;

    const order = orderData[orderId];

    if (!order) return;

    const target =
        document.getElementById('paymentOrderTarget');

    const total =
        document.getElementById('paymentTotal');

    if (target) {
        target.textContent = '#' + orderId;
    }

    if (total) {
        total.textContent =
            formatRupiah(order.price);
    }

    openModal('paymentModal');

}


function submitPaymentModal() {

    if (!selectedPaymentOrder) return;

    alert(
        'Kamu akan diarahkan ke proses pembayaran untuk pesanan #' +
        selectedPaymentOrder + '.'
    );

    closeAllModals();

}


/* =========================================================
   PESANAN DITERIMA (Dikirim -> Selesai, terlihat di admin)
========================================================= */

async function receiveOrder(orderId) {

    const order = orderData[orderId];

    if (!order) return;

    if (!confirm('Konfirmasi bahwa pesanan #' + order.number + ' sudah kamu terima?')) return;

    try {
        const res = await fetch(order.urls.receive, {
            method: 'POST',
            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken() }
        });
        const data = await res.json().catch(function () { return {}; });

        if (!res.ok) {
            alert(data.message || 'Gagal mengonfirmasi pesanan.');
            return;
        }

        closeAllModals();
        syncOrders(true);
    } catch (e) {
        alert('Koneksi bermasalah. Silakan coba lagi.');
    }
}

/* =========================================================
   REVIEW
========================================================= */

let selectedReviewOrder = null;
let selectedReviewProduct = null;
let selectedRating = 5;
let reviewFiles = [];

function openReviewModal(orderId) {

    const order = orderData[orderId];

    if (!order) return;

    // Ulasan per produk: buka produk pertama yang belum diulas.
    const item = order.items.find(function (i) { return !i.reviewed; });

    if (!item) return;

    selectedReviewOrder = orderId;
    selectedReviewProduct = item.product_id;

    const img = document.getElementById('reviewProductImg');
    const name = document.getElementById('reviewProductName');
    const meta = document.getElementById('reviewProductMeta');

    if (img) img.src = item.image;
    if (name) name.textContent = item.name;
    if (meta) meta.textContent = item.variant + ' · Pesanan #' + order.number;

    setStarRating(5);

    const reviewText = document.getElementById('reviewText');
    const mediaInput = document.getElementById('reviewMedia');

    if (reviewText) reviewText.value = '';
    if (mediaInput) mediaInput.value = '';

    reviewFiles = [];
    renderReviewMedia();

    openModal('reviewModal');
}

function setStarRating(rating) {

    selectedRating = rating;

    const stars = document.querySelectorAll('#ratingStarContainer button');

    stars.forEach(function (star) {
        const value = Number(star.dataset.rating);
        star.style.opacity = value <= rating ? '1' : '.25';
    });

    const labels = [
        '1 Bintang · Sangat Kurang',
        '2 Bintang · Kurang Memuaskan',
        '3 Bintang · Cukup Baik',
        '4 Bintang · Memuaskan',
        '5 Bintang · Sangat Memuaskan'
    ];

    const text = document.getElementById('starRatingText');

    if (text) text.textContent = labels[rating - 1];
}

/* =========================================================
   UPLOAD FOTO ULASAN
========================================================= */

function initReviewMediaUpload() {

    const input = document.getElementById('reviewMedia');

    if (!input) return;

    input.addEventListener('change', function () {

        Array.from(this.files).forEach(function (file) {
            if (file.type.startsWith('image/') && reviewFiles.length < 5) {
                reviewFiles.push(file);
            }
        });

        this.value = '';
        renderReviewMedia();
    });
}

function renderReviewMedia() {

    const preview = document.getElementById('reviewMediaPreview');

    if (!preview) return;

    preview.innerHTML = '';

    reviewFiles.forEach(function (file, index) {

        const item = document.createElement('div');
        item.className = 'media-preview-item';

        const img = document.createElement('img');
        img.src = URL.createObjectURL(file);
        img.alt = 'Preview foto';
        item.appendChild(img);

        const removeButton = document.createElement('button');
        removeButton.type = 'button';
        removeButton.className = 'media-remove';
        removeButton.textContent = '×';
        removeButton.addEventListener('click', function () {
            reviewFiles.splice(index, 1);
            renderReviewMedia();
        });
        item.appendChild(removeButton);

        preview.appendChild(item);
    });
}

/* =========================================================
   KIRIM ULASAN
========================================================= */

async function submitReviewModal() {

    const order = orderData[selectedReviewOrder];
    const text = document.getElementById('reviewText');

    if (!order || !selectedReviewProduct) return;

    if (!selectedRating) {
        alert('Silakan pilih rating terlebih dahulu.');
        return;
    }

    if (!text || !text.value.trim()) {
        alert('Silakan tulis ulasan terlebih dahulu.');
        return;
    }

    const form = new FormData();
    form.append('product_id', selectedReviewProduct);
    form.append('rating', selectedRating);
    form.append('comment', text.value.trim());
    reviewFiles.forEach(function (file) { form.append('photos[]', file); });

    try {
        const res = await fetch(order.urls.review, {
            method: 'POST',
            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken() },
            body: form
        });
        const data = await res.json().catch(function () { return {}; });

        if (!res.ok) {
            const firstError = data.errors ? Object.values(data.errors)[0][0] : null;
            alert(firstError || data.message || 'Gagal mengirim ulasan.');
            return;
        }

        alert('Ulasan berhasil dikirim! Terima kasih.');
        closeAllModals();
        syncOrders(true);
    } catch (e) {
        alert('Koneksi bermasalah. Silakan coba lagi.');
    }
}

/* =========================================================
   LIHAT ULASAN
========================================================= */

function openViewReviewModal(orderId) {

    const order = orderData[orderId];
    const body = document.getElementById('viewReviewBody');

    if (!order || !body) return;

    body.innerHTML = order.items.filter(function (i) { return i.review; }).map(function (item) {

        const r = item.review;
        const photos = r.photos.length
            ? '<div class="buyer-media"><span>FOTO DARI PEMBELI</span><div class="buyer-media-grid">' +
              r.photos.map(function (url) {
                  return '<div class="buyer-media-item"><img src="' + esc(url) + '" alt="Dokumentasi pembeli"></div>';
              }).join('') + '</div></div>'
            : '';
        const reply = r.reply
            ? '<div class="review-content"><span>BALASAN TOKO</span><p>' + esc(r.reply) + '</p></div>'
            : '';

        return '<div class="review-product"><img src="' + esc(item.image) + '" alt="' + esc(item.name) + '">' +
            '<div><strong>' + esc(item.name) + '</strong><p>' + esc(item.variant) + ' · Pesanan #' + esc(order.number) + '</p></div></div>' +
            '<div class="existing-rating"><div class="existing-stars">' + '★'.repeat(r.rating) + '</div>' +
            '<strong>' + r.rating + '.0 / 5.0</strong></div>' +
            '<div class="review-content"><span>ULASAN TESTIMONI</span><p>' + esc(r.comment) + '</p></div>' +
            photos + reply;

    }).join('<hr style="margin:18px 0;border:0;border-top:1px solid #e5e7eb">');

    openModal('viewReviewModal');
}

/* =========================================================
   PENGEMBALIAN
========================================================= */

let selectedReturnOrder = null;


function openReturnModal(orderId) {

    selectedReturnOrder = orderId;

    openModal('returnModal');

}


/* =========================================================
   DETAIL RETUR
========================================================= */

function openReturnDetailModal(id) {

    const r = returnData[id];
    const body = document.getElementById('returnDetailBody');

    if (!r || !body) return;

    const subtitle = document.getElementById('returnDetailSubtitle');
    if (subtitle) subtitle.textContent = r.no + ' · Pesanan #' + r.order_number;

    const row = function (k, v) {
        return v ? '<div class="return-info-row"><span>' + k + '</span><strong>' + v + '</strong></div>' : '';
    };

    const photos = r.photos.length
        ? '<div class="return-evidence">' + r.photos.map(function (u) {
              return '<a href="' + esc(u) + '" target="_blank" rel="noopener"><img src="' + esc(u) + '" alt="Bukti retur"></a>';
          }).join('') + '</div>'
        : '';

    let action = '';

    if (r.can_answer_offer) {
        action = '<div class="modal-info-card"><div class="modal-card-heading"><i class="fa-solid fa-tag"></i><h4>Penawaran dari Toko</h4></div>' +
            '<p class="return-note">Toko menawarkan <strong>' + esc(r.offer_label) + '</strong>. Jika diterima, pengajuan retur ditutup dan barang tidak perlu dikembalikan.</p>' +
            '<div class="return-ship-form"><button type="button" class="btn btn-primary" onclick="answerReturnOffer(' + r.id + ', \'accept\')">Terima Penawaran</button>' +
            '<button type="button" class="btn btn-outline" onclick="answerReturnOffer(' + r.id + ', \'decline\')">Tolak &amp; Lanjutkan Retur</button></div></div>';
    } else if (r.status === 'awaiting') {
        action = '<div class="modal-info-card"><div class="modal-card-heading"><i class="fa-solid fa-truck-fast"></i><h4>Kirim Barang ke Toko</h4></div>' +
            '<div class="return-address">' + esc(r.store_address || 'Alamat toko belum diatur. Hubungi toko.') + '</div>' +
            (r.cost_label ? '<p class="return-note">Ongkir kirim balik: <strong>' + esc(r.cost_label) + '</strong></p>' : '') +
            (r.tracking_back
                ? '<p class="return-note">Ekspedisi: <strong>' + esc(r.courier_back) + '</strong> · Resi: <strong>' + esc(r.tracking_back) + '</strong></p>'
                : '<form class="return-ship-form" onsubmit="return submitReturnShipping(event, ' + r.id + ')">' +
                  '<input type="text" name="courier" maxlength="60" placeholder="Ekspedisi (mis. JNE, J&amp;T)" required>' +
                  '<input type="text" name="tracking" maxlength="60" minlength="5" placeholder="Nomor resi" required>' +
                  '<button type="submit" class="btn btn-primary">Simpan Resi</button></form>') +
            '</div>';
    }

    body.innerHTML =
        '<div class="return-detail-status"><div class="return-status-icon is-' + esc(r.tone) + '"><i class="fa-solid fa-circle-info"></i></div>' +
        '<div><strong>' + esc(r.headline) + '</strong><p>' + esc(r.text) + '</p></div></div>' +
        action +
        '<div class="modal-info-card"><div class="modal-card-heading"><i class="fa-solid fa-box-open"></i><h4>Produk yang Dikembalikan</h4></div>' +
        '<div class="return-product"><div><h4>' + esc(r.product) + '</h4><p>' + esc(r.variant) + ' · ' + r.qty + ' item</p><strong>' + esc(r.amount_label) + '</strong></div></div></div>' +
        '<div class="return-detail-grid">' +
        '<div class="modal-info-card"><div class="modal-card-heading"><i class="fa-solid fa-circle-info"></i><h4>Informasi Retur</h4></div>' +
        row('Tanggal Pengajuan', esc(r.date)) + row('Alasan', esc(r.reason)) + row('Diminta', esc(r.resolution_label) + (r.exchange_to ? ' (' + esc(r.exchange_to) + ')' : '')) +
        row('Pengiriman Balik', esc(r.method_label)) + row('Hasil Pengecekan', r.qc ? esc(r.qc) : '') +
        (r.description ? '<p class="return-note">“' + esc(r.description) + '”</p>' : '') + photos + '</div>' +
        '<div class="modal-info-card"><div class="modal-card-heading"><i class="fa-solid fa-clock-rotate-left"></i><h4>Riwayat</h4></div>' +
        '<ul class="return-timeline">' + r.timeline.map(function (t) {
            return '<li>' + esc(t.label) + (t.time ? '<small>' + esc(t.time) + '</small>' : '') + '</li>';
        }).join('') + '</ul>' +
        (r.bank ? '<div class="refund-account-detail"><span>Rekening Refund</span><strong>' + esc(r.bank) + '</strong></div>' : '') + '</div>' +
        '</div>';

    openModal('returnDetailModal');
}

function postReturn(url, payload) {
    return fetch(url, {
        method: 'POST',
        headers: { 'X-CSRF-TOKEN': csrfToken(), 'Accept': 'application/json', 'Content-Type': 'application/json' },
        body: JSON.stringify(payload || {})
    }).then(function (res) {
        return res.json().catch(function () { return {}; }).then(function (data) {
            if (!res.ok) {
                const errs = data.errors ? Object.values(data.errors)[0][0] : null;
                throw new Error(errs || data.message || 'Terjadi kesalahan. Coba lagi.');
            }
            return data;
        });
    });
}

function answerReturnOffer(id, answer) {
    const r = returnData[id];
    if (!r) return;
    const msg = answer === 'accept'
        ? 'Terima ' + r.offer_label + '? Pengajuan retur akan ditutup dan barang tidak dikembalikan.'
        : 'Tolak penawaran dan lanjutkan pengajuan retur?';
    if (!window.confirm(msg)) return;

    postReturn(r.urls[answer]).then(function () {
        window.location.href = window.location.pathname + '?tab=pengembalian';
    }).catch(function (e) { alert(e.message); });
}

function submitReturnShipping(event, id) {
    event.preventDefault();
    const r = returnData[id];
    const form = event.target;
    postReturn(r.urls.ship, {
        courier: form.courier.value,
        tracking: form.tracking.value
    }).then(function () {
        window.location.href = window.location.pathname + '?tab=pengembalian';
    }).catch(function (e) { alert(e.message); });
    return false;
}


function initReturnMediaUpload() {

    const input =
        document.getElementById('returnMedia');

    if (!input) return;

    input.addEventListener('change', function () {

        const preview =
            document.getElementById(
                'returnMediaPreview'
            );

        if (!preview) return;

        preview.innerHTML = '';

        const file = this.files[0];

        if (!file) return;

        const item =
            document.createElement('div');

        item.className =
            'media-preview-item';


        const img =
            document.createElement('img');

        img.src =
            URL.createObjectURL(file);

        img.alt =
            'Bukti pengembalian';

        item.appendChild(img);

        preview.appendChild(item);

    });

}


function submitReturnModal() {

    alert(
        'Pengajuan pengembalian berhasil dikirim.\n' +
        'Tim Umi Store akan memeriksa pengajuan kamu.'
    );

    closeAllModals();

}


// ===============================
// FILTER STATUS PESANAN
// ===============================
const filterPills = document.querySelectorAll('.filter-pill');
const emptyOrders = document.getElementById('emptyOrders');
const searchInput = document.getElementById('orderSearch');
const sortSelect = document.getElementById('orderSort');

let activeFilter = 'all';
let searchKeyword = '';

filterPills.forEach(pill => {
    pill.addEventListener('click', function () {

        // Hapus status aktif dari semua tombol
        filterPills.forEach(item => {
            item.classList.remove('active');
        });

        // Aktifkan tombol yang dipilih
        this.classList.add('active');

        // Ambil filter
        activeFilter = this.dataset.filter || 'all';

        // Jalankan filter
        applyOrderFilter();
    });
});


// ===============================
// SEARCH PESANAN
// ===============================
if (searchInput) {
    searchInput.addEventListener('input', function () {
        searchKeyword = this.value.toLowerCase().trim();
        applyOrderFilter();
    });
}


// ===============================
// FUNGSI FILTER UTAMA
// ===============================
function applyOrderFilter() {
    let visibleCount = 0;

    document.querySelectorAll('.order-card').forEach(card => {

        // Ambil status dari data-status
        const cardStatus = (card.dataset.status || '').toLowerCase();

        // Ambil teks card untuk pencarian
        const cardText = card.textContent.toLowerCase();

        // Cek status
        const statusMatch =
            activeFilter === 'all' ||
            cardStatus === activeFilter;

        // Cek pencarian
        const searchMatch =
            searchKeyword === '' ||
            cardText.includes(searchKeyword);

        // Tampilkan / sembunyikan
        if (statusMatch && searchMatch) {
            card.style.display = '';
            visibleCount++;
        } else {
            card.style.display = 'none';
        }
    });

    // Empty state
    if (emptyOrders) {
        emptyOrders.style.display =
            visibleCount === 0 ? 'block' : 'none';
    }
}


// Jalankan pertama kali (mis. /profile/pesanan?tab=pengembalian)
(function () {
    const tab = new URLSearchParams(window.location.search).get('tab');
    const pill = tab && document.querySelector('.filter-pill[data-filter="' + tab + '"]');
    if (pill) pill.click();
})();
applyOrderFilter();


/* =========================================================
   SEARCH
========================================================= */

function filterOrders() {
    applyOrderFilter();
}

function initOrderSearch() {

    const input =
        document.getElementById('orderSearch');

    if (!input) return;

    input.addEventListener(
        'input',
        filterOrders
    );

}


/* =========================================================
   SORT
========================================================= */

function initOrderSort() {

    const select =
        document.getElementById('orderSort');

    const grid =
        document.getElementById('ordersGrid');

    if (!select || !grid) return;


    select.addEventListener(
        'change',
        function () {

            const cards =
                Array.from(
                    grid.querySelectorAll('.order-card')
                );


            cards.sort(function (a, b) {

                const dateA =
                    new Date(a.dataset.date);

                const dateB =
                    new Date(b.dataset.date);

                const totalA =
                    Number(a.dataset.total);

                const totalB =
                    Number(b.dataset.total);


                switch (select.value) {

                    case 'oldest':
                        return dateA - dateB;

                    case 'highest':
                        return totalB - totalA;

                    case 'lowest':
                        return totalA - totalB;

                    case 'newest':
                    default:
                        return dateB - dateA;

                }

            });


            cards.forEach(function (card) {

                grid.appendChild(card);

            });


            filterOrders();

        }
    );

}


/* =========================================================
   KLIK AREA LUAR MODAL
========================================================= */

function initModalOutsideClick() {

    document.querySelectorAll(
        '.profile-modal-overlay'
    ).forEach(function (overlay) {

        overlay.addEventListener(
            'click',
            function (event) {

                if (event.target === overlay) {
                    closeAllModals();
                }

            }
        );

    });

}


/* =========================================================
   ESC
========================================================= */

document.addEventListener(
    'keydown',
    function (event) {

        if (event.key === 'Escape') {
            closeAllModals();
        }

    }
);


/* =========================================================
   RUPIAH
========================================================= */

function formatRupiah(number) {

    return 'Rp ' +
        Number(number).toLocaleString(
            'id-ID'
        );

}

/* =========================================================
   AJAX: SINKRONISASI STATUS PESANAN (dikemas / dikirim / selesai)
   Cek ke server tiap beberapa detik; bila ada perubahan dari admin
   (atau Midtrans), kartu pesanan diganti tanpa reload halaman.
========================================================= */

let syncVersion = (window.umiOrderConfig && window.umiOrderConfig.syncVersion) || '';
let syncBusy = false;

async function syncOrders(force) {
    const cfg = window.umiOrderConfig || {};
    if (!cfg.syncUrl || syncBusy) return;

    // Jangan mengganggu pembeli yang sedang membuka modal / tab sedang tidak dilihat.
    if (!force && (document.hidden || document.body.classList.contains('modal-open'))) return;

    syncBusy = true;
    try {
        const res = await fetch(cfg.syncUrl + '?v=' + encodeURIComponent(force ? '' : syncVersion), {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin'
        });
        if (!res.ok) return;

        const data = await res.json();
        if (!data.changed) return;

        syncVersion = data.version;

        // Buang kartu lama (pesanan & pengembalian), lalu pasang yang baru dari server.
        document.querySelectorAll('#ordersGrid .order-card').forEach(function (card) { card.remove(); });
        document.getElementById('orderCards').innerHTML = data.html;
        document.getElementById('returnCards').innerHTML = data.returns_html;

        // Data untuk modal detail / ulasan / batal / retur ikut diperbarui.
        Object.keys(orderData).forEach(function (k) { delete orderData[k]; });
        Object.assign(orderData, data.orders);
        Object.keys(returnData).forEach(function (k) { delete returnData[k]; });
        Object.assign(returnData, data.returns);

        // Angka di tombol "Semua Status (N)".
        const pillAll = document.getElementById('pillAll');
        if (pillAll) {
            pillAll.textContent = 'Semua Status (' + document.querySelectorAll('#ordersGrid .order-card').length + ')';
        }

        applyOrderFilter();
    } catch (e) {
        // Koneksi putus sebentar: coba lagi di siklus berikutnya.
    } finally {
        syncBusy = false;
    }
}

setInterval(syncOrders, 3000);
document.addEventListener('visibilitychange', function () {
    if (!document.hidden) syncOrders();
});