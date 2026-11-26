document.addEventListener('DOMContentLoaded', function () {
  // 1. Logika Slider Kategori
  const slider = document.getElementById('categorySlider');
  const btnLeft = document.getElementById('scrollLeft');
  const btnRight = document.getElementById('scrollRight');

  if (slider && btnLeft && btnRight) {
    btnLeft.addEventListener('click', function () {
      slider.scrollBy({ left: -260, behavior: 'smooth' });
    });

    btnRight.addEventListener('click', function () {
      slider.scrollBy({ left: 260, behavior: 'smooth' });
    });
  }

  // 2. Wishlist disimpan di database per akun (lewat /wishlist/{slug}).
  // Tamu yang menekan hati diarahkan ke halaman login.
  const auth = window.umiAuth || { loggedIn: false, wishlist: [] };

  function paintWishlist(btn, active) {
    const icon = btn.querySelector('i');
    btn.classList.toggle('active', active);
    btn.setAttribute('aria-label', active ? 'Hapus dari Wishlist' : 'Tambah Wishlist');
    if (icon) {
      icon.classList.toggle('fa-solid', active);
      icon.classList.toggle('fa-regular', !active);
    }
  }

  const saved = new Set(auth.wishlist || []);

  document.querySelectorAll('.btn-wishlist').forEach(function (btn) {
    const card = btn.closest('.product-card');
    const slug = card && card.dataset.productId;
    if (!slug) return;

    if (saved.has(slug)) paintWishlist(btn, true);

    btn.addEventListener('click', function () {
      if (!auth.loggedIn) { window.location.href = auth.loginUrl; return; }
      const wasActive = btn.classList.contains('active');
      paintWishlist(btn, !wasActive); // tampil dulu, dibatalkan bila server gagal
      fetch('/wishlist/' + encodeURIComponent(slug), {
        method: 'POST',
        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': auth.csrf }
      }).then(function (r) { if (!r.ok) throw new Error(); return r.json(); })
        .then(function (d) { paintWishlist(btn, d.active); })
        .catch(function () { paintWishlist(btn, wasActive); });
    });
  });
});

/* Pesan sukses hilang otomatis setelah 5 detik (memudar lalu dihapus) */
(() => {
    document.querySelectorAll('.alert--success, .settings-alert-success').forEach((el) => {
        setTimeout(() => {
            el.style.transition = 'opacity .4s ease';
            el.style.opacity = '0';
            setTimeout(() => el.remove(), 400);
        }, 5000);
    });
})();
