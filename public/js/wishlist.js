// Halaman Wishlist: daftar dirender server dari database; di sini hanya hapus item.
document.addEventListener('DOMContentLoaded', function () {
    const grid = document.getElementById('wishlistGrid');
    const empty = document.getElementById('wishlistEmpty');
    if (!grid) return;
    const auth = window.umiAuth || {};

    grid.addEventListener('click', function (e) {
        const btn = e.target.closest('.wishlist-btn');
        if (!btn) return;
        btn.disabled = true;
        fetch('/wishlist/' + encodeURIComponent(btn.dataset.id), {
            method: 'DELETE',
            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': auth.csrf }
        }).then(function (r) {
            if (!r.ok) throw new Error();
            btn.closest('.wishlist-product-card').remove();
            if (!grid.children.length && empty) empty.style.display = 'block';
        }).catch(function () { btn.disabled = false; });
    });
});
