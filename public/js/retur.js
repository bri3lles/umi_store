(function () {
    'use strict';

    const cfg = window.umiReturn || { variants: {}, remaining: {}, oldQty: 1 };

    const form = document.getElementById('return-form');
    const picks = Array.from(document.querySelectorAll('input[name="order_item_id"]'));
    const qty = document.getElementById('return-qty');
    const reason = document.getElementById('return-reason');
    const description = document.getElementById('return-description');
    const descriptionCount = document.getElementById('description-count');
    const imageInput = document.getElementById('return-images');
    const uploadPreview = document.getElementById('upload-preview');
    const agreement = document.getElementById('agreement');
    const submitButton = document.getElementById('btn-submit-return');
    const refundFields = document.getElementById('refund-fields');
    const account = document.getElementById('account-number');
    const subtotalEl = document.getElementById('summary-subtotal');
    const totalRefundEl = document.getElementById('summary-total-refund');
    const miniListEl = document.getElementById('selected-items-mini');

    if (!form) return;

    const money = value => 'Rp ' + Number(value || 0).toLocaleString('id-ID');
    const esc = v => String(v == null ? '' : v).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

    // File terpilih disimpan di sini agar foto bisa dihapus satu per satu sebelum dikirim.
    let files = [];

    function selectedItem() {
        const radio = picks.find(p => p.checked) || picks[0];
        const card = radio && radio.closest('.return-product');
        return radio ? {
            id: radio.value,
            name: card.dataset.name,
            price: Number(card.dataset.price),
            max: Number(card.dataset.max)
        } : null;
    }

    function fillQty(keep) {
        const item = selectedItem();
        if (!item || !qty) return;
        const current = Number(keep || qty.value || 1);
        qty.innerHTML = '';
        for (let i = 1; i <= item.max; i++) {
            const opt = document.createElement('option');
            opt.value = i;
            opt.textContent = i + ' pcs';
            if (i === Math.min(current, item.max)) opt.selected = true;
            qty.appendChild(opt);
        }
    }

    function resolution() {
        return 'refund';
    }

    function renderSummary() {
        const item = selectedItem();
        if (!item) return;
        const total = item.price * Number(qty.value || 1);
        subtotalEl.textContent = money(total);
        totalRefundEl.textContent = money(total);
        miniListEl.innerHTML = `<div class="summary-item"><span title="${esc(item.name)}">${esc(item.name)} ×${esc(qty.value || 1)}</span><strong>${money(total)}</strong></div>`;
    }

    function syncMethod() {
        document.querySelectorAll('input[name="return_method"]').forEach(r => r.closest('.shipping-option')?.classList.toggle('active', r.checked));
    }

    function validNow() {
        return Boolean(selectedItem())
            && Boolean(reason.value)
            && description.value.trim().length >= 15
            && files.length > 0
            && agreement.checked
            && /^[0-9]{6,20}$/.test(account.value.trim());
    }

    function updateSubmitButton() {
        const valid = validNow();
        submitButton.disabled = !valid;
        submitButton.classList.toggle('enabled', valid);
    }

    function syncInputFiles() {
        const dt = new DataTransfer();
        files.forEach(f => dt.items.add(f));
        imageInput.files = dt.files;
    }

    function renderPreviews() {
        uploadPreview.querySelectorAll('.return-upload-preview').forEach(el => el.remove());
        const box = uploadPreview.querySelector('.upload-box');

        files.forEach((file, index) => {
            const wrapper = document.createElement('div');
            wrapper.className = 'return-upload-preview';
            wrapper.innerHTML = `<img src="${URL.createObjectURL(file)}" alt="Bukti foto retur"><button type="button" aria-label="Hapus foto"><i class="fa-solid fa-xmark"></i></button>`;
            wrapper.querySelector('button').addEventListener('click', () => {
                files.splice(index, 1);
                syncInputFiles();
                renderPreviews();
                updateSubmitButton();
            });
            uploadPreview.insertBefore(wrapper, box);
        });

        box.style.display = files.length >= 5 ? 'none' : '';
    }

    function toast(message) {
        let el = document.getElementById('umiReturnToast');
        if (!el) {
            el = document.createElement('div');
            el.id = 'umiReturnToast';
            el.style.cssText = 'position:fixed;right:24px;bottom:24px;z-index:9999;padding:13px 17px;border-radius:10px;background:#b42318;color:#fff;font:600 14px Inter,sans-serif;box-shadow:0 10px 30px rgba(0,0,0,.15)';
            document.body.appendChild(el);
        }
        el.textContent = message;
        clearTimeout(window.__returnToast);
        window.__returnToast = setTimeout(() => el.remove(), 3500);
    }

    document.addEventListener('DOMContentLoaded', () => {
        fillQty(cfg.oldQty);
        renderSummary();
        syncMethod();

        picks.forEach(p => p.addEventListener('change', () => {
            picks.forEach(x => x.closest('.return-product')?.classList.toggle('is-selected', x.checked));
            fillQty(1);
            renderSummary();
            updateSubmitButton();
        }));
        picks.forEach(x => x.closest('.return-product')?.classList.toggle('is-selected', x.checked));

        qty.addEventListener('change', renderSummary);
        reason.addEventListener('change', updateSubmitButton);
        agreement.addEventListener('change', updateSubmitButton);
        account.addEventListener('input', updateSubmitButton);
        document.querySelectorAll('input[name="return_method"]').forEach(r => r.addEventListener('change', syncMethod));

        description.addEventListener('input', () => {
            descriptionCount.textContent = `${description.value.length} / 500`;
            updateSubmitButton();
        });
        descriptionCount.textContent = `${description.value.length} / 500`;

        imageInput.addEventListener('change', () => {
            const incoming = Array.from(imageInput.files).filter(f => /^image\/(jpeg|png)$/.test(f.type));
            const tooBig = incoming.filter(f => f.size > 5 * 1024 * 1024);
            if (tooBig.length) toast('Ukuran tiap foto maksimal 5 MB.');
            files = files.concat(incoming.filter(f => f.size <= 5 * 1024 * 1024)).slice(0, 5);
            syncInputFiles();
            renderPreviews();
            updateSubmitButton();
        });

        form.addEventListener('submit', event => {
            if (!validNow()) {
                event.preventDefault();
                toast('Lengkapi data pengajuan terlebih dahulu.');
                return;
            }
            submitButton.disabled = true; // cegah kirim ganda
        });

        updateSubmitButton();
    });
})();
