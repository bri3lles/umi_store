document.addEventListener("DOMContentLoaded", () => {

    /* =====================================================
       PASSWORD SHOW / HIDE
       ===================================================== */

    const passwordButtons = document.querySelectorAll(
        "[data-password-toggle]"
    );

    passwordButtons.forEach((button) => {

        button.addEventListener("click", () => {

            const targetId = button.dataset.target;
            const input = document.getElementById(targetId);

            if (!input) return;

            const icon = button.querySelector(
                ".material-symbols-outlined"
            );

            if (input.type === "password") {

                input.type = "text";

                if (icon) {
                    icon.textContent = "visibility_off";
                }

            } else {

                input.type = "password";

                if (icon) {
                    icon.textContent = "visibility";
                }

            }

        });

    });


    /* =====================================================
       PASSWORD STRENGTH
       ===================================================== */

    const newPassword = document.getElementById("new_password");
    const strengthBars = document.querySelectorAll(
        ".strength-bars span"
    );
    const strengthLabel = document.getElementById("strengthLabel");

    function updatePasswordStrength() {

        if (!newPassword || !strengthLabel) return;

        const password = newPassword.value;

        let strength = 0;

        if (password.length >= 6) {
            strength++;
        }

        if (password.length >= 8) {
            strength++;
        }

        if (/[A-Z]/.test(password)) {
            strength++;
        }

        if (/[0-9!@#$%^&*]/.test(password)) {
            strength++;
        }


        strengthBars.forEach((bar, index) => {

            bar.classList.toggle(
                "is-active",
                index < strength
            );

        });


        if (password.length === 0) {

            strengthLabel.textContent = "Belum diisi";

        } else if (strength <= 1) {

            strengthLabel.textContent = "Lemah";

        } else if (strength === 2) {

            strengthLabel.textContent = "Sedang";

        } else if (strength === 3) {

            strengthLabel.textContent = "Baik";

        } else {

            strengthLabel.textContent = "Kuat";

        }

    }

    if (newPassword) {
        newPassword.addEventListener(
            "input",
            updatePasswordStrength
        );
    }


// public/js/pengaturan.js (atau resources/js/pengaturan.js)

document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('form-pengaturan-alamat');
    if (!form) return;

    const searchInput = document.getElementById('kecamatan-search');
    const destinationIdInput = document.getElementById('destination_id');
    const destinationLabelInput = document.getElementById('destination_label');
    const resultsBox = document.getElementById('kecamatan-results');
    const statusText = document.getElementById('kecamatan-status');

    // Ambil URL endpoint dari form atau fallback ke URL yang dipakai diantar.js
    const searchUrl = form.dataset.destinationSearchUrl || '/ongkir/tujuan';

    let debounceTimer = null;
    let abortController = null;

    function updateStatus(message, isError = false) {
        if (!statusText) return;
        statusText.textContent = message;
        statusText.classList.toggle('text-danger', isError);
        statusText.classList.toggle('text-muted', !isError);
    }

    function hideResults() {
        if (!resultsBox) return;
        resultsBox.innerHTML = '';
        resultsBox.style.display = 'none';
    }

    function selectDestination(item) {
        // Sesuaikan properti JSON (misalnya item.id / item.destination_id dan item.label) dengan respons endpoint diantar.js
        const id = item.destination_id ?? item.id ?? '';
        const label = item.label ?? item.name ?? item.destination_label ?? '';

        if (!id || !label) return;

        destinationIdInput.value = id;
        destinationLabelInput.value = label;
        searchInput.value = label;

        updateStatus(`Terpilih: ${label}`);
        hideResults();
    }

    function renderResults(items) {
        resultsBox.innerHTML = '';

        if (!Array.isArray(items) || items.length === 0) {
            resultsBox.innerHTML = '<div class="list-group-item text-muted small">Kecamatan tidak ditemukan.</div>';
            resultsBox.style.display = 'block';
            return;
        }

        items.forEach((item) => {
            const label = item.label ?? item.name ?? item.destination_label ?? '';
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'list-group-item list-group-item-action text-start';
            btn.textContent = label;
            btn.addEventListener('click', () => selectDestination(item));
            resultsBox.appendChild(btn);
        });

        resultsBox.style.display = 'block';
    }

    async function fetchDestinations(query) {
        if (abortController) {
            abortController.abort();
        }
        abortController = new AbortController();

        resultsBox.innerHTML = '<div class="list-group-item text-muted small">Mencari kecamatan...</div>';
        resultsBox.style.display = 'block';

        try {
            // ShippingController@destinations memvalidasi parameter "search" (sama seperti diantar.js)
            const url = new URL(searchUrl, window.location.origin);
            url.searchParams.set('search', query);

            const response = await fetch(url.toString(), {
                signal: abortController.signal,
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });

            if (!response.ok) {
                throw new Error('Gagal memuat daftar kecamatan');
            }

            const data = await response.json();
            const list = Array.isArray(data) ? data : (data.data ?? data.results ?? []);
            renderResults(list);
        } catch (err) {
            if (err.name === 'AbortError') return;
            resultsBox.innerHTML = '<div class="list-group-item text-danger small">Terjadi kesalahan saat mencari kecamatan.</div>';
            resultsBox.style.display = 'block';
        }
    }

    searchInput.addEventListener('input', () => {
        const query = searchInput.value.trim();

        // Jika teks berubah dari label yang sudah terpilih, kosongkan destination_id agar tidak basi
        if (query !== (destinationLabelInput.value || '').trim()) {
            destinationIdInput.value = '';
            destinationLabelInput.value = '';
            updateStatus('Pilih salah satu kecamatan dari daftar hasil pencarian.', true);
        }

        clearTimeout(debounceTimer);

        if (query.length < 3) {
            hideResults();
            return;
        }

        debounceTimer = setTimeout(() => {
            fetchDestinations(query);
        }, 300);
    });

    document.addEventListener('click', (event) => {
        if (!resultsBox.contains(event.target) && event.target !== searchInput) {
            hideResults();
        }
    });

    form.addEventListener('submit', (event) => {
        if (!destinationIdInput.value) {
            event.preventDefault();
            updateStatus('Silakan pilih kecamatan dari daftar pencarian sebelum menyimpan alamat.', true);
            searchInput.focus();
        }
    });
});


    /* =====================================================
       FORM ALAMAT
       Form dikirim sungguhan (POST ke profile.alamat.update),
       jadi tidak ada handler submit demo lagi di sini.
       ===================================================== */


    /* =====================================================
       FOTO PROFIL
       ===================================================== */

    const photoInput = document.getElementById(
        "profilePhotoInput"
    );

    const photoPreview = document.getElementById(
        "profilePreview"
    );

    const uploadButtons = document.querySelectorAll(
        "[data-photo-upload]"
    );

    const deleteButton = document.querySelector(
        "[data-photo-delete]"
    );


    const originalPhoto =
        photoPreview?.getAttribute("src");


    uploadButtons.forEach((button) => {

        button.addEventListener("click", () => {

            if (photoInput) {
                photoInput.click();
            }

        });

    });


    if (photoInput) {

        photoInput.addEventListener("change", () => {

            const file = photoInput.files[0];

            if (!file || !photoPreview) return;


            if (!file.type.startsWith("image/")) {

                alert("File harus berupa gambar.");

                photoInput.value = "";

                return;

            }


            if (file.size > 2 * 1024 * 1024) {

                alert(
                    "Ukuran foto maksimal 2 MB."
                );

                photoInput.value = "";

                return;

            }


            const reader = new FileReader();

            reader.onload = (event) => {

                photoPreview.src =
                    event.target.result;

            };

            reader.readAsDataURL(file);

        });

    }


    const removePhotoInput = document.getElementById("removePhotoInput");

    if (deleteButton) {

        deleteButton.addEventListener("click", () => {

            // Kembali ke foto default; baru tersimpan setelah klik "Simpan Perubahan".
            if (photoPreview) {
                photoPreview.src = photoPreview.dataset.defaultPhoto || originalPhoto;
            }

            if (photoInput) {
                photoInput.value = "";
            }

            if (removePhotoInput) {
                removePhotoInput.value = "1";
            }

        });

    }

    if (photoInput) {

        photoInput.addEventListener("change", () => {

            if (photoInput.files[0] && removePhotoInput) {
                removePhotoInput.value = "0";
            }

        });

    }

});

document.addEventListener("DOMContentLoaded", function () {

    /* =====================================================
       MODAL HELPERS
       ===================================================== */

    function openModal(modal) {
        if (!modal) return;

        modal.classList.add("is-open");
        modal.setAttribute("aria-hidden", "false");

        document.body.style.overflow = "hidden";
    }


    function closeModal(modal) {
        if (!modal) return;

        modal.classList.remove("is-open");
        modal.setAttribute("aria-hidden", "true");

        if (!document.querySelector(".account-modal-overlay.is-open, .address-modal-overlay.is-open")) {
            document.body.style.overflow = "";
        }
    }


    /* =====================================================
       UBAH PASSWORD
       ===================================================== */

    const passwordModal = document.getElementById("passwordModal");

    document.querySelectorAll("[data-open-password-modal]")
        .forEach(button => {

            button.addEventListener("click", function () {
                openModal(passwordModal);
            });

        });


    /* =====================================================
       UBAH EMAIL
       ===================================================== */

    const emailModal = document.getElementById("emailModal");

    document.querySelectorAll("[data-open-email-modal]")
        .forEach(button => {

            button.addEventListener("click", function () {
                openModal(emailModal);
            });

        });


    /* =====================================================
       UBAH NOMOR TELEPON
       ===================================================== */

    const phoneModal = document.getElementById("phoneModal");

    document.querySelectorAll("[data-open-phone-modal]")
        .forEach(button => {

            button.addEventListener("click", function () {
                openModal(phoneModal);
            });

        });


    /* =====================================================
       CLOSE ACCOUNT MODALS
       ===================================================== */

    document.querySelectorAll("[data-close-account-modal]")
        .forEach(button => {

            button.addEventListener("click", function () {

                const modal = this.closest(".account-modal-overlay");

                closeModal(modal);

            });

        });


    /* =====================================================
       CLOSE SAAT KLIK BACKDROP
       ===================================================== */

    document.querySelectorAll(".account-modal-overlay")
        .forEach(overlay => {

            overlay.addEventListener("click", function (event) {

                if (event.target === overlay) {
                    closeModal(overlay);
                }

            });

        });


    /* =====================================================
       ESCAPE
       ===================================================== */

    document.addEventListener("keydown", function (event) {

        if (event.key !== "Escape") return;

        const openedModal = document.querySelector(
            ".account-modal-overlay.is-open"
        );

        if (openedModal) {
            closeModal(openedModal);
        }

    });


    /* =====================================================
       FORM KATA SANDI / EMAIL / TELEPON
       Dikirim sungguhan ke server; validasi dan pesan error dari Laravel.
       ===================================================== */

});
