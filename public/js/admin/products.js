(() => {
    const $ = (s, c = document) => c.querySelector(s);
    const $$ = (s, c = document) => [...c.querySelectorAll(s)];
    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const digits = (v) => Number(String(v || '').replace(/\D/g, '')) || 0;
    const rupiah = (n) => 'Rp ' + Number(n || 0).toLocaleString('id-ID');

    const MAX_SIZE = 5 * 1024 * 1024;
    const validImage = (f) => {
        if (!/^image\/(jpeg|png|webp)$/.test(f.type)) return 'Format harus JPG, PNG, atau WEBP.';
        if (f.size > MAX_SIZE) return `"${f.name}" melebihi 5MB.`;
        return '';
    };

    const form = $('[data-product-form]');
    if (!form) return;
    const field = (name) => $(`[name="${name}"]`, form);

    /* ---------- 1. Informasi dasar ---------- */
    const nameInput = field('name');
    const nameCount = $('[data-name-count]', form);
    const updateCount = () => {
        if (nameCount && nameInput) nameCount.textContent = `${nameInput.value.length} / 100`;
    };
    nameInput?.addEventListener('input', updateCount);
    updateCount();

    $('[data-sku-auto]', form)?.addEventListener('click', () => {
        const cat = (field('category')?.value || 'BSN').replace(/[^A-Za-z]/g, '').slice(0, 3).toUpperCase() || 'BSN';
        if (field('sku')) {
            field('sku').value = `UMI-${cat}-${Math.floor(100 + Math.random() * 900)}`;
            renderVariants();
        }
    });

    /* ---------- Harga ---------- */
    const marginEl = $('[data-margin]', form);
    function updateMargin() {
        if (!marginEl) return;
        const cost = digits(field('cost_price')?.value);
        const price = digits(field('price')?.value);
        if (!price) { marginEl.textContent = ''; return; }
        const profit = price - cost;
        marginEl.textContent = `Estimasi laba per item: ${rupiah(profit)} (${((profit / price) * 100).toFixed(1).replace('.', ',')}%)`;
    }
    $$('[data-money]', form).forEach((i) =>
        i.addEventListener('input', () => {
            const d = i.value.replace(/\D/g, '');
            i.value = d ? Number(d).toLocaleString('id-ID') : '';
            updateMargin();
        })
    );
    updateMargin();

    /* ---------- 2. Galeri foto ---------- */
    const gal = $('[data-gallery]', form);
    if (gal) {
        const input = $('input[type=file]', gal);
        const grid = $('[data-gallery-grid]', gal);
        const counter = $('[data-gallery-count]', gal);
        const err = $('[data-gallery-error]', gal);
        const zone = $('[data-dropzone]', gal);
        const removed = $('[data-removed-photos]', gal);
        const cfg = JSON.parse(gal.dataset.initial || '{}');
        let items = (cfg.items || []).map((i) => ({ id: i.id, src: i.src, label: i.label }));

        const syncInput = () => {
            const dt = new DataTransfer();
            items.forEach((i) => i.file && dt.items.add(i.file));
            input.files = dt.files;
        };
        const syncRemoved = (ids) => {
            if (removed) removed.innerHTML = ids.map((id) => `<input type="hidden" name="remove_photos[]" value="${id}">`).join('');
        };
        let removedIds = [];

        const isCover = (it, i) => (it.id ? it.id === cfg.coverId : i === 0 && !cfg.hasPhotos);
        const renderGallery = () => {
            if (counter) counter.textContent = `${items.length} Foto Terpasang`;
            if (!grid) return;
            grid.classList.toggle('is-hidden', items.length === 0);
            grid.innerHTML = items.map((it, i) => `
                <div class="studio-thumb-item">
                    ${it.src ? `<img src="${esc(it.src)}" alt="Foto produk ${i + 1}">` : ''}
                    ${isCover(it, i) ? '<span class="studio-thumb-badge">Sampul</span>' : ''}
                    <button type="button" data-rm-photo="${i}" aria-label="Hapus foto" class="studio-thumb-rm">
                        <iconify-icon icon="lucide:x" width="14" height="14" aria-hidden="true"></iconify-icon>
                    </button>
                </div>`).join('');
        };
        const addFiles = (files) => {
            if (err) err.textContent = '';
            for (const f of files) {
                const msg = validImage(f);
                if (msg) { if (err) err.textContent = msg; continue; }
                items.push({ file: f, src: URL.createObjectURL(f), label: f.name.replace(/\.[^.]+$/, '') });
            }
            syncInput();
            renderGallery();
        };

        input?.addEventListener('change', () => addFiles([...input.files]));
        ['dragenter', 'dragover'].forEach((ev) => zone?.addEventListener(ev, (e) => { e.preventDefault(); zone.classList.add('is-drag'); }));
        ['dragleave', 'drop'].forEach((ev) => zone?.addEventListener(ev, () => zone.classList.remove('is-drag')));
        zone?.addEventListener('drop', (e) => { e.preventDefault(); addFiles([...e.dataTransfer.files]); });
        grid?.addEventListener('click', (e) => {
            const btn = e.target.closest('[data-rm-photo]');
            if (!btn) return;
            const [it] = items.splice(Number(btn.dataset.rmPhoto), 1);
            if (it?.id) { removedIds.push(it.id); syncRemoved(removedIds); }
            syncInput();
            renderGallery();
        });
        renderGallery();
    }

    /* ---------- 3. Varian (Warna & Ukuran) ---------- */
    const panel = $('[data-variants-panel]', form);
    const body = $('[data-variant-body]', form);
    const stockInput = $('[data-stock-total]', form);
    const stockMode = $('[data-stock-mode]', form);
    const colorsBox = $('[data-colors]', form);
    const suggestBox = $('[data-color-suggest]', form);
    const colorPhotoErr = $('[data-color-photo-error]', form);
    const cfg = JSON.parse(panel?.dataset.initial || '{}');
    const PALETTE = cfg.palette && Object.keys(cfg.palette).length ? cfg.palette : {
        'Dusty Pink': '#D8A7B1',
        'Sage Green': '#8DA399',
        'Mocca Warm': '#9C7A63',
        'Navy': '#1D2D50',
        'Hitam Jetblack': '#1A1A1A',
    };
    const SUGGEST = Object.keys(PALETTE).slice(0, 5);
    const ORDER = ['S', 'M', 'L', 'XL', 'XXL', 'All Size'];
    const state = {
        colors: (cfg.colors || []).map((c) => ({
            name: c.name,
            hex: c.hex,
            src: c.photo || null,
            file: null,
            keep: !!c.photo,
        })),
        sizes: [...(cfg.sizes || [])],
        rows: {},
        previewPhoto: null,
    };
    const key = (c, s) => `${c}|${s}`;
    (cfg.rows || []).forEach((r) => (state.rows[key(r.color, r.size)] = { extra: r.extra || 0, stock: r.stock || 0 }));

    const code = (name) => {
        const w = name.trim().split(/\s+/);
        return (w.map((x) => x[0]).join('') + w[w.length - 1].slice(1)).slice(0, 3).toUpperCase();
    };

    const syncColorFileInput = (idx, file) => {
        const input = colorsBox?.querySelector(`input[type="file"][data-color-photo-input="${idx}"]`);
        if (!input) return;
        const dt = new DataTransfer();
        if (file) dt.items.add(file);
        input.files = dt.files;
    };

    function renderColors() {
        if (!colorsBox) return;
        colorsBox.innerHTML = state.colors.map((c, i) => `
            <div class="studio-color-card is-selected" data-color-card="${i}">
                <div class="studio-color-card__top">
                    <span class="studio-color-dot" style="background-color: ${esc(c.hex)};" aria-hidden="true"></span>
                    <span class="color-card__name">${esc(c.name)}</span>
                    <button type="button" data-rm-color="${i}" aria-label="Hapus warna ${esc(c.name)}" class="studio-color-rm">×</button>
                </div>

                <div class="studio-color-card__photo">
                    ${c.src
                        ? `<img src="${esc(c.src)}" alt="Foto warna ${esc(c.name)}" class="studio-color-thumb">`
                        : `<span class="studio-color-placeholder">Tanpa foto</span>`
                    }
                    <div class="studio-color-photo-actions">
                        <label class="studio-color-upload-btn">
                            <span>${c.src ? 'Ganti Foto' : 'Upload Foto'}</span>
                            <input type="file" name="colors[${i}][photo]" data-color-photo-input="${i}"
                                   accept="image/jpeg,image/png,image/webp" class="sr-only">
                        </label>
                        ${c.src
                            ? `<button type="button" data-rm-color-photo="${i}" class="studio-color-clear-btn">Hapus Foto</button>`
                            : ''
                        }
                    </div>
                </div>

                <input type="hidden" name="colors[${i}][name]" value="${esc(c.name)}">
                <input type="hidden" name="colors[${i}][hex]" value="${esc(c.hex)}">
                <input type="hidden" name="colors[${i}][keep_photo]" value="${c.keep && !c.file ? 1 : 0}">
            </div>`).join('');

        state.colors.forEach((c, i) => {
            if (c.file) syncColorFileInput(i, c.file);
        });

        if (suggestBox) {
            suggestBox.innerHTML = SUGGEST.filter((n) => !state.colors.some((c) => c.name === n))
                .map((n) => `
                    <button type="button" data-add-suggest="${esc(n)}" class="studio-color-chip">
                        <span class="studio-color-dot" style="background-color: ${esc(PALETTE[n])};" aria-hidden="true"></span>
                        <span>${esc(n)}</span>
                    </button>`).join('');
        }
    }

    function syncSizes() {
        $$('[data-size]', form).forEach((b) => {
            const on = state.sizes.includes(b.dataset.size);
            b.classList.toggle('is-on', on);
            b.setAttribute('aria-pressed', String(on));
        });
    }

    function updateTotal() {
        if (!body || !stockInput) return;
        const stocks = $$('[data-stock]', body);
        const auto = stocks.length > 0;
        stockInput.readOnly = auto;
        if (stockMode) stockMode.textContent = auto ? 'Otomatis dari varian' : 'Input manual';
        if (auto) stockInput.value = stocks.reduce((sum, i) => sum + (Number(i.value) || 0), 0);
    }

    function renderVariants() {
        if (!body) return;
        const colors = state.colors.length ? state.colors : [null];
        const sizes = state.sizes.length ? state.sizes : [null];
        const combos = [];
        if (state.colors.length || state.sizes.length) colors.forEach((c) => sizes.forEach((s) => combos.push([c, s])));

        const base = (field('sku')?.value || 'UMI-VAR').trim();
        body.innerHTML = combos.length ? combos.map(([c, s], i) => {
            const k = key(c ? c.name : '', s || '');
            const row = state.rows[k] || (state.rows[k] = { extra: 0, stock: 10 });
            const sku = [base, c && code(c.name), s && s.replace(/\s/g, '').toUpperCase()].filter(Boolean).join('-');
            const label = [c && c.name, s].filter(Boolean).join(' / ');
            return `<tr>
                <td><strong>${esc(label)}</strong>
                    <input type="hidden" name="variants[${i}][color]" value="${esc(c ? c.name : '')}">
                    <input type="hidden" name="variants[${i}][size]" value="${esc(s || '')}">
                    <input type="hidden" name="variants[${i}][sku]" value="${esc(sku)}"></td>
                <td><input type="text" inputmode="numeric" data-extra="${esc(k)}" name="variants[${i}][extra_price]" value="${Number(row.extra).toLocaleString('id-ID')}" aria-label="Harga tambahan ${esc(label)}" class="studio-control studio-control--mono"></td>
                <td><input type="number" min="0" data-stock="${esc(k)}" name="variants[${i}][stock]" value="${row.stock}" aria-label="Stok ${esc(label)}" class="studio-control studio-control--mono"></td>
                <td class="studio-counter">${esc(sku)}</td>
                <td><span class="${row.stock > 0 ? 'studio-badge-ok' : 'studio-badge-out'}" data-status>${row.stock > 0 ? 'Aktif' : 'Habis'}</span></td>
            </tr>`;
        }).join('') : '<tr><td colspan="5" class="studio-table__empty">Pilih warna dan ukuran untuk membuat kombinasi varian.</td></tr>';
        updateTotal();
    }

    const refreshColors = () => { renderColors(); renderVariants(); };

    body?.addEventListener('input', (e) => {
        const el = e.target;
        if (el.dataset.stock !== undefined) {
            const n = Math.max(0, Number(el.value) || 0);
            state.rows[el.dataset.stock].stock = n;
            const badge = $('[data-status]', el.closest('tr'));
            if (badge) {
                badge.className = n > 0 ? 'studio-badge-ok' : 'studio-badge-out';
                badge.textContent = n > 0 ? 'Aktif' : 'Habis';
            }
            updateTotal();
        } else if (el.dataset.extra !== undefined) {
            const n = digits(el.value);
            state.rows[el.dataset.extra].extra = n;
            el.value = n.toLocaleString('id-ID');
        }
    });

    colorsBox?.addEventListener('change', (e) => {
        const input = e.target.closest('[data-color-photo-input]');
        if (!input) return;
        const idx = Number(input.dataset.colorPhotoInput);
        const file = input.files?.[0];
        if (!file) return;

        if (colorPhotoErr) colorPhotoErr.textContent = '';
        const msg = validImage(file);
        if (msg) {
            if (colorPhotoErr) colorPhotoErr.textContent = msg;
            input.value = '';
            return;
        }

        const item = state.colors[idx];
        if (!item) return;
        item.file = file;
        item.src = URL.createObjectURL(file);
        item.keep = false;
        state.previewPhoto = item.src;
        renderColors();
        syncPreview();
    });

    colorsBox?.addEventListener('click', (e) => {
        const rmPhoto = e.target.closest('[data-rm-color-photo]');
        if (rmPhoto) {
            const idx = Number(rmPhoto.dataset.rmColorPhoto);
            const item = state.colors[idx];
            if (!item) return;
            if (state.previewPhoto === item.src) state.previewPhoto = null;
            item.file = null;
            item.src = null;
            item.keep = false;
            renderColors();
            syncPreview();
            return;
        }

        const rm = e.target.closest('[data-rm-color]');
        if (!rm) return;
        const removed = state.colors.splice(Number(rm.dataset.rmColor), 1)[0];
        if (removed && state.previewPhoto === removed.src) state.previewPhoto = null;
        refreshColors();
        syncPreview();
    });

    suggestBox?.addEventListener('click', (e) => {
        const add = e.target.closest('[data-add-suggest]');
        if (!add) return;
        state.colors.push({ name: add.dataset.addSuggest, hex: PALETTE[add.dataset.addSuggest], src: null, file: null, keep: false });
        refreshColors();
        syncPreview();
    });

    const colorForm = $('[data-color-form]', form);
    const colorName = $('[data-color-name]', form);
    const colorHex = $('[data-color-hex]', form);
    $('[data-add-color]', form)?.addEventListener('click', () => {
        colorForm?.classList.toggle('is-hidden');
        colorName?.focus();
    });
    const addCustomColor = () => {
        const name = colorName?.value.trim();
        if (!name || state.colors.some((c) => c.name.toLowerCase() === name.toLowerCase())) return;
        state.colors.push({ name, hex: colorHex?.value || '#6B4F4B', src: null, file: null, keep: false });
        colorName.value = '';
        colorForm?.classList.add('is-hidden');
        refreshColors();
        syncPreview();
    };
    $('[data-color-submit]', form)?.addEventListener('click', addCustomColor);
    colorName?.addEventListener('keydown', (e) => { if (e.key === 'Enter') { e.preventDefault(); addCustomColor(); } });

    $$('[data-size]', form).forEach((b) =>
        b.addEventListener('click', () => {
            const s = b.dataset.size;
            if (state.sizes.includes(s)) state.sizes = state.sizes.filter((x) => x !== s);
            else if (s === 'All Size') state.sizes = ['All Size'];
            else state.sizes = state.sizes.filter((x) => x !== 'All Size').concat(s);
            state.sizes.sort((a, b) => ORDER.indexOf(a) - ORDER.indexOf(b));
            syncSizes();
            renderVariants();
        })
    );
    field('sku')?.addEventListener('input', renderVariants);

    renderColors();
    syncSizes();
    renderVariants();

    /* ---------- 4. Daftar poin: keunggulan & perawatan ---------- */
    $$('[data-list]', form).forEach((box) => {
        const rows = $('[data-list-rows]', box);
        const tpl = $('[data-list-tpl]', box);
        $('[data-list-add]', box)?.addEventListener('click', () => {
            rows.appendChild(tpl.content.cloneNode(true));
            rows.lastElementChild.querySelector('input')?.focus();
        });
        box.addEventListener('click', (e) => {
            const rm = e.target.closest('[data-list-rm]');
            if (!rm) return;
            const row = rm.closest('.studio-list-row');
            if (rows.children.length === 1) row.querySelector('input').value = '';
            else row.remove();
        });
    });

    /* ---------- 5. Panduan ukuran ---------- */
    const sc = $('[data-sizechart]', form);
    if (sc) {
        const head = $('[data-sc-head]', sc);
        const tbody = $('[data-sc-body]', sc);
        const init = JSON.parse(sc.dataset.initial || '{}');
        const chart = {
            headers: (init.headers && init.headers.length ? init.headers : ['Ukuran', 'Lingkar Dada (cm)', 'Panjang Baju (cm)', 'Rekomendasi BB']).map(String),
            rows: (init.rows || []).map((r) => r.map(String)),
        };
        chart.rows.forEach((r) => { while (r.length < chart.headers.length) r.push(''); });

        const renderChart = () => {
            if (head) {
                head.innerHTML = '<tr>' + chart.headers.map((h, c) => `
                    <th>
                        <div style="display: flex; align-items: center; gap: 4px;">
                            <input type="text" name="size_chart[headers][]" value="${esc(h)}" maxlength="40" data-sc-h="${c}" aria-label="Judul kolom ${c + 1}" class="studio-control studio-control--mono">
                            ${chart.headers.length > 1 ? `<button type="button" data-sc-rm-col="${c}" aria-label="Hapus kolom ${c + 1}" title="Hapus kolom" class="studio-del-btn"><iconify-icon icon="lucide:trash-2" width="16" height="16" aria-hidden="true"></iconify-icon></button>` : ''}
                        </div>
                    </th>`).join('') + '<th>Aksi</th></tr>';
            }
            if (!tbody) return;
            tbody.innerHTML = chart.rows.length ? chart.rows.map((r, i) => '<tr>' + r.map((cell, c) => `
                <td><input type="text" name="size_chart[rows][${i}][]" value="${esc(cell)}" maxlength="60" data-sc-r="${i}" data-sc-c="${c}" aria-label="${esc(chart.headers[c])} baris ${i + 1}" class="studio-control studio-control--mono"></td>`).join('') +
                `<td><button type="button" data-sc-rm-row="${i}" aria-label="Hapus baris ${i + 1}" class="studio-del-btn"><iconify-icon icon="lucide:trash-2" width="16" height="16" aria-hidden="true"></iconify-icon></button></td></tr>`).join('')
                : `<tr><td colspan="${chart.headers.length + 1}" class="studio-table__empty">Belum ada baris. Klik "Tambah Baris" atau "Isi dari Ukuran Terpilih".</td></tr>`;
        };

        sc.addEventListener('input', (e) => {
            const el = e.target;
            if (el.dataset.scH !== undefined) chart.headers[Number(el.dataset.scH)] = el.value;
            else if (el.dataset.scR !== undefined) chart.rows[Number(el.dataset.scR)][Number(el.dataset.scC)] = el.value;
        });
        sc.addEventListener('click', (e) => {
            const rmRow = e.target.closest('[data-sc-rm-row]');
            const rmCol = e.target.closest('[data-sc-rm-col]');
            if (rmCol) {
                const c = Number(rmCol.dataset.scRmCol);
                const filled = chart.rows.some((r) => r[c]);
                if (filled && !confirm(`Hapus kolom "${chart.headers[c]}" beserta isinya?`)) return;
                chart.headers.splice(c, 1);
                chart.rows.forEach((r) => r.splice(c, 1));
            }
            else if (rmRow) chart.rows.splice(Number(rmRow.dataset.scRmRow), 1);
            else if (e.target.closest('[data-sc-add-row]')) chart.rows.push(chart.headers.map(() => ''));
            else if (e.target.closest('[data-sc-add-col]')) {
                if (chart.headers.length >= 8) { alert('Maksimal 8 kolom.'); return; }
                chart.headers.push('Kolom ' + (chart.headers.length + 1));
                chart.rows.forEach((r) => r.push(''));
            }
            else if (e.target.closest('[data-sc-fill]')) {
                const have = chart.rows.map((r) => r[0]);
                state.sizes.filter((s) => !have.includes(s)).forEach((s) => {
                    const r = chart.headers.map(() => '');
                    r[0] = s;
                    chart.rows.push(r);
                });
            } else return;
            renderChart();
        });
        renderChart();
    }

    /* ---------- Pratinjau Katalog ---------- */
    const previewName = $('[data-preview-name]', form);
    const previewCat = $('[data-preview-category]', form);
    const previewPrice = $('[data-preview-price]', form);
    const previewCover = $('[data-preview-cover]', form);
    const previewColors = $('[data-preview-colors]', form);

    const syncPreview = () => {
        const n = field('name')?.value?.trim();
        if (previewName) previewName.textContent = n || 'Gamis Silk Motif Floral Ayana Series';
        if (previewCat) previewCat.textContent = field('category')?.value || 'Kategori';
        if (previewPrice) previewPrice.textContent = rupiah(digits(field('price')?.value));

        const firstPhoto = form.querySelector('[data-gallery-grid] img');
        const coverSrc = state.previewPhoto || firstPhoto?.src || '';
        if (previewCover) {
            previewCover.innerHTML = coverSrc
                ? `<img src="${esc(coverSrc)}" alt="Sampul produk">`
                : `<iconify-icon icon="lucide:shirt" width="28" height="28" aria-hidden="true"></iconify-icon><span>Sampul Produk (1:1)</span>`;
        }

        if (previewColors) {
            if (!state.colors.length) {
                previewColors.innerHTML = '<span>Belum ada warna dipilih</span>';
            } else {
                previewColors.innerHTML = state.colors.map((c, idx) =>
                    `<button type="button" data-preview-color-idx="${idx}" title="${esc(c.name)}" class="studio-color-dot" style="background-color: ${esc(c.hex)}; cursor: pointer;"></button>`
                ).join('');
            }
        }
    };

    previewColors?.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-preview-color-idx]');
        if (!btn) return;
        const c = state.colors[Number(btn.dataset.previewColorIdx)];
        if (c?.src) {
            state.previewPhoto = c.src;
            syncPreview();
        }
    });

    ['name', 'category', 'price'].forEach((n) => field(n)?.addEventListener('input', syncPreview));
    field('category')?.addEventListener('change', syncPreview);
    form.addEventListener('change', syncPreview);
    form.addEventListener('input', syncPreview);
    syncPreview();

    /* ---------- Wizard 4 Langkah ---------- */
    const wizard = $('[data-product-wizard]', form) || form;
    const panels = $$('[data-wizard-panel]', wizard);
    const tabs = $$('[data-wizard-step]', wizard);
    const prevBtn = $('[data-wizard-prev]', wizard);
    const nextBtn = $('[data-wizard-next]', wizard);
    const nextLabel = $('#btn-next-label', wizard);
    const submitBtn = $('[data-wizard-submit]', wizard);

    const nextLabels = {
        1: 'Lanjut: Varian & Stok',
        2: 'Lanjut: Detail & Ukuran',
        3: 'Lanjut: Harga & Kirim',
    };

    let current = 1;
    const show = (n) => {
        const parsed = parseInt(n, 10);
        current = Number.isNaN(parsed) ? 1 : Math.max(1, Math.min(4, parsed));

        panels.forEach((p) => {
            const panelStep = parseInt(p.dataset.wizardPanel, 10);
            const active = panelStep === current;
            p.classList.toggle('wizard-visible', active);
            p.style.display = active ? 'flex' : 'none';
        });

        tabs.forEach((t) => {
            const tabStep = parseInt(t.dataset.wizardStep, 10);
            const active = tabStep === current;
            t.classList.toggle('is-active', active);
            t.setAttribute('aria-current', active ? 'step' : 'false');
        });

        if (prevBtn) {
            prevBtn.classList.toggle('is-hidden', current === 1);
            prevBtn.disabled = current === 1;
        }
        if (current === 4) {
            nextBtn?.classList.add('is-hidden');
            submitBtn?.classList.remove('is-hidden');
        } else {
            nextBtn?.classList.remove('is-hidden');
            submitBtn?.classList.add('is-hidden');
            if (nextLabel) nextLabel.textContent = nextLabels[current] || 'Lanjut';
        }
    };

    wizard.addEventListener('click', (e) => {
        const tab = e.target.closest('[data-wizard-step]');
        if (tab && wizard.contains(tab)) {
            e.preventDefault();
            show(tab.dataset.wizardStep);
        }
    });

    nextBtn?.addEventListener('click', () => { if (current < 4) show(current + 1); });
    prevBtn?.addEventListener('click', () => { if (current > 1) show(current - 1); });
    show(1);
})();