// Halaman Wishlist: kartu memakai partial product-card yang sama dengan katalog.
// Di sini tombol hati hanya menghapus item dari wishlist, lalu kartunya dihilangkan.
document.addEventListener('DOMContentLoaded', function () {
    const grid = document.getElementById('wishlistGrid');
    const empty = document.getElementById('wishlistEmpty');
    if (!grid) return;
    const auth = window.umiAuth || {};

    // Fase capture: jalan lebih dulu dari handler toggle di main.js,
    // lalu stopPropagation supaya main.js tidak ikut mengirim request (yang bisa menambah ulang item).
    grid.addEventListener('click', function (e) {
        const btn = e.target.closest('.btn-wishlist');
        if (!btn) return;
        e.stopPropagation();

        const card = btn.closest('.product-card');
        const slug = card && card.dataset.productId;
        if (!slug) return;

        btn.disabled = true;
        fetch('/wishlist/' + encodeURIComponent(slug), {
            method: 'DELETE',
            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': auth.csrf }
        }).then(function (r) {
            if (!r.ok) throw new Error();
            card.remove();
            if (!grid.children.length && empty) empty.style.display = 'block';
        }).catch(function () { btn.disabled = false; });
    }, true);
});
