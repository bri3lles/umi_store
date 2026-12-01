(() => {
    const $ = (s, c = document) => c.querySelector(s);
    const form = $('[data-settings-form]');
    if (!form) return;

    /* Foto profil: pratinjau, unggah, hapus */
    const photoInput = $('#adminPhotoInput', form);
    const photoPreview = $('#adminPhotoPreview', form);
    const removeInput = $('#adminRemovePhoto', form);
    const originalPhoto = photoPreview?.src;
    $('[data-photo-upload]', form)?.addEventListener('click', () => photoInput?.click());
    photoInput?.addEventListener('change', () => {
        const file = photoInput.files[0];
        if (!file) return;
        photoPreview.src = URL.createObjectURL(file);
        removeInput.value = '0';
    });
    $('[data-photo-delete]', form)?.addEventListener('click', () => {
        photoInput.value = '';
        photoPreview.src = photoPreview.dataset.defaultPhoto;
        removeInput.value = '1';
    });

    /* Tombol "Batalkan": kembalikan foto ke data tersimpan */
    form.addEventListener('reset', () => {
        removeInput.value = '0';
        if (photoPreview && originalPhoto) photoPreview.src = originalPhoto;
    });

    /* Peta lokasi toko: cari tempat, klik peta, atau geser pin. Koordinat ada di kolom Latitude / Longitude. */
    const mapEl = $('#storeMap', form);
    const latIn = $('#store_lat', form);
    const lngIn = $('#store_lng', form);
    const addrIn = $('#address', form);
    const statusEl = $('[data-map-status]', form);
    const say = (t) => { if (statusEl) statusEl.textContent = t; };

    if (mapEl && !window.L) {
        say('Peta gagal dimuat (cek koneksi internet). Isi Latitude & Longitude manual: di Google Maps klik kanan titik toko, lalu klik angka koordinatnya untuk menyalin.');
    }

    if (mapEl && window.L) {
        const valid = () => latIn.value.trim() !== '' && lngIn.value.trim() !== ''
            && !isNaN(parseFloat(latIn.value)) && !isNaN(parseFloat(lngIn.value));
        const start = valid() ? [parseFloat(latIn.value), parseFloat(lngIn.value)] : [-8.0, 112.65]; // sekitar Bululawang, Malang

        const map = L.map(mapEl).setView(start, valid() ? 17 : 12);
        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap',
        }).addTo(map);
        // Ukuran kotak bisa belum final saat peta dibuat (kartu flex); hitung ulang.
        setTimeout(() => map.invalidateSize(), 150);
        window.addEventListener('load', () => map.invalidateSize());

        let marker = null;
        const placeMarker = (lat, lng) => {
            if (!marker) {
                marker = L.marker([lat, lng], { draggable: true }).addTo(map);
                marker.on('dragend', () => {
                    const p = marker.getLatLng();
                    setPoint(p.lat, p.lng);
                });
            } else {
                marker.setLatLng([lat, lng]);
            }
        };
        const setPoint = (lat, lng, zoom) => {
            latIn.value = lat.toFixed(7);
            lngIn.value = lng.toFixed(7);
            placeMarker(lat, lng);
            if (zoom) map.setView([lat, lng], zoom);
            say('Titik sudah dipilih. Klik "Simpan Perubahan" untuk menyimpan.');
        };
        if (valid()) placeMarker(start[0], start[1]);
        map.on('click', (e) => setPoint(e.latlng.lat, e.latlng.lng));

        // Koordinat diketik / ditempel manual -> pin ikut pindah
        const fromInputs = () => {
            if (!valid()) return;
            const lat = parseFloat(latIn.value), lng = parseFloat(lngIn.value);
            if (lat < -90 || lat > 90 || lng < -180 || lng > 180) return say('Koordinat di luar jangkauan.');
            placeMarker(lat, lng);
            map.setView([lat, lng], 17);
        };
        latIn.addEventListener('change', fromInputs);
        lngIn.addEventListener('change', fromInputs);

        const searchInput = $('#mapSearch', form);
        const doSearch = async () => {
            const q = (searchInput.value || addrIn?.value || '').trim();
            if (!q) return say('Ketik nama tempat atau alamat dulu.');
            say('Mencari…');
            try {
                const r = await fetch('https://nominatim.openstreetmap.org/search?format=jsonv2&limit=1&countrycodes=id&q=' + encodeURIComponent(q));
                const d = await r.json();
                if (!d.length) return say('Tidak ditemukan. Coba kata kunci lain, atau klik langsung di peta.');
                setPoint(parseFloat(d[0].lat), parseFloat(d[0].lon), 17);
                say('Ditemukan. Geser pin bila belum pas, lalu simpan.');
            } catch (e) {
                say('Gagal mencari. Klik langsung di peta untuk menentukan titik.');
            }
        };
        $('[data-map-search]', form)?.addEventListener('click', doSearch);
        searchInput?.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') { e.preventDefault(); doSearch(); }
        });

        $('[data-map-reverse]', form)?.addEventListener('click', async () => {
            if (!valid()) return say('Tentukan titik di peta dulu.');
            try {
                const r = await fetch(`https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat=${latIn.value}&lon=${lngIn.value}`);
                const d = await r.json();
                if (d.display_name && addrIn) { addrIn.value = d.display_name; say('Alamat diisi dari titik peta.'); }
            } catch (e) {
                say('Gagal mengambil alamat dari titik.');
            }
        });
    }

    /* Modal kata sandi */
    const pwModal = $('[data-modal="password"]');
    $('[data-password-open]', form)?.addEventListener('click', () => {
        pwModal?.classList.add('is-open');
        $('#current_password', pwModal)?.focus();
    });
})();