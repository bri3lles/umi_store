// Katalog dari database: pencarian, kategori, dan halaman diproses server (link/form biasa).
// Wishlist ditangani main.js. Di sini hanya pilihan urutan yang memuat ulang halaman.
document.addEventListener('DOMContentLoaded', function () {
    const sortSelect = document.getElementById('sortSelect');
    if (!sortSelect) return;

    sortSelect.addEventListener('change', function () {
        const url = new URL(window.location.href);
        url.searchParams.set('sort', sortSelect.value);
        url.searchParams.delete('page');
        window.location.href = url.toString();
    });
});
