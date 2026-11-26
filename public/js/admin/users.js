
(() => {
    document.addEventListener('click', (event) => {
        const button = event.target.closest('[data-modal-open]');

        if (!button) return;

        const modalName = button.dataset.modalOpen;
        const modal = document.querySelector(`[data-modal="${modalName}"]`);

        if (!modal) return;

        const form = modal.querySelector('form');

        if (form && button.dataset.action) {
            form.action = button.dataset.action;
        }

        // Isi nama user pada modal
        const nameElement = modal.querySelector('[data-modal-name]');

        if (nameElement) {
            nameElement.textContent = button.dataset.name || '';
        }

        // Isi role yang sedang dimiliki user
        const roleSelect = modal.querySelector('[name="role"]');

        if (roleSelect && button.dataset.role) {
            roleSelect.value = button.dataset.role;
        }

        modal.classList.add('is-open');
    });

    // Tutup modal melalui tombol batal atau close
    document.addEventListener('click', (event) => {
        const closeButton = event.target.closest('[data-modal-close]');

        if (!closeButton) return;

        const modal = closeButton.closest('[data-modal]');

        if (modal) {
            modal.classList.remove('is-open');
        }
    });

    // Tutup modal jika klik area luar dialog
    document.addEventListener('click', (event) => {
        if (event.target.matches('.modal.is-open')) {
            event.target.classList.remove('is-open');
        }
    });

    // Tutup modal dengan tombol Escape
    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') return;

        document.querySelectorAll('.modal.is-open').forEach((modal) => {
            modal.classList.remove('is-open');
        });
    });
})();
