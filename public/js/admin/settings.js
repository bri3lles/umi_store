(() => {
    const $ = (s, c = document) => c.querySelector(s);
    const form = $('[data-settings-form]');
    if (!form) return;

    /* Toko buka/tutup: warna pil dan label ikut berubah */
    const toggle = $('[data-store-toggle]', form);
    const openInput = $('[data-store-open]', form);
    const syncToggle = () => {
        toggle.classList.toggle('is-open', openInput.checked);
        toggle.classList.toggle('is-closed', !openInput.checked);
        $('[data-store-label]', toggle).textContent = openInput.checked ? 'Toko Buka' : 'Toko Tutup';
    };
    openInput?.addEventListener('change', syncToggle);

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

    /* Tombol "Batalkan": kembalikan foto dan status toko ke data tersimpan */
    form.addEventListener('reset', () => {
        removeInput.value = '0';
        if (photoPreview && originalPhoto) photoPreview.src = originalPhoto;
        setTimeout(syncToggle, 0); // tunggu nilai form dikembalikan browser
    });

    /* Modal kata sandi */
    const pwModal = $('[data-modal="password"]');
    $('[data-password-open]', form)?.addEventListener('click', () => {
        pwModal?.classList.add('is-open');
        $('#current_password', pwModal)?.focus();
    });
})();
