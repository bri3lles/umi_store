<?php
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\CartController;
use App\Http\Controllers\WishlistController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\StoreController;
use App\Http\Controllers\MidtransController;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use App\Http\Controllers\ShippingController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PengaturanController;
use Laravel\Socialite\Facades\Socialite;

Route::get('/auth/google', fn () => Socialite::driver('google')->redirect())->name('google.redirect');

Route::get('/auth/google/callback', function (Request $request) {
    $g = Socialite::driver('google')->user();

    // Cocokkan lewat google_id, atau lewat email bila akunnya sudah pernah daftar biasa.
    $user = User::where('google_id', $g->getId())->orWhere('email', $g->getEmail())->first();

    if ($user) {
        $user->update(['google_id' => $user->google_id ?: $g->getId()]);
    } else {
        $user = User::create([
            'name' => $g->getName(),
            'email' => $g->getEmail(),
            'google_id' => $g->getId(),
            'password' => null,
            'role' => 'customer',
        ]);
    }

    if ($user->status === 'inactive') {
        return redirect()->route('login')->withErrors(['email' => 'Akun ini dinonaktifkan. Hubungi pemilik toko.']);
    }

    Auth::login($user, true);
    $request->session()->regenerate();

    return $user->isAdmin() ? redirect()->route('admin.dashboard') : redirect()->intended(route('profile.index'));
})->name('google.callback');

Route::get('/lang/{locale}', function (string $locale) {
    abort_unless(in_array($locale, \App\Http\Middleware\SetLocale::SUPPORTED_LOCALES, true), 404);

    session(['locale' => $locale]);

    return back();
})->name('lang.switch');

// 1. Route Beranda
Route::get('/', [StoreController::class, 'home'])->name('beranda');

// 2. Route Katalog
Route::get('/katalog', [StoreController::class, 'catalog'])->name('katalog');

// 3. Route Tentang
// Alamat & jam layanan diambil dari Pengaturan Akun admin (tabel settings).
Route::get('/about', fn () => view('about', \App\Models\Setting::storeInfo() + [
    'reviewStats' => \App\Models\Review::publicSummary(), // rating & jumlah ulasan dari tabel reviews (kelola di admin > Ulasan)
]))->name('about');
// Data toko dalam JSON: dipanggil berkala oleh js/about.js agar halaman Tentang ikut berubah otomatis
// saat admin menyimpan Pengaturan Akun & Toko (tanpa user perlu refresh).
Route::get('/about/info', fn () => response()->json(\App\Models\Setting::storeInfo())
    ->header('Cache-Control', 'no-store, max-age=0'))->name('about.info');

// 4. Route Detail Produk (data dari database; slug opsional -> produk aktif pertama)
Route::get('/produk/{product:slug?}', [StoreController::class, 'detail'])->name('detail');
Route::get('/detail', fn () => redirect()->route('detail'));

// Keranjang & wishlist disimpan di database per akun, jadi semua route-nya butuh login.
Route::middleware('auth')->group(function () {
    Route::get('/keranjang', [CartController::class, 'index'])->name('keranjang');
    Route::post('/keranjang', [CartController::class, 'store'])->name('cart.store');
    Route::patch('/keranjang/pilih-semua', [CartController::class, 'selectAll'])->name('cart.select-all');
    Route::delete('/keranjang/terpilih', [CartController::class, 'destroySelected'])->name('cart.destroy-selected');
    Route::patch('/keranjang/{item}', [CartController::class, 'update'])->name('cart.update');
    Route::delete('/keranjang/{item}', [CartController::class, 'destroy'])->name('cart.destroy');
    Route::post('/keranjang/{item}/wishlist', [CartController::class, 'toWishlist'])->name('cart.wishlist');

    Route::post('/wishlist/{product:slug}', [WishlistController::class, 'toggle'])->name('wishlist.toggle');
    Route::delete('/wishlist/{product:slug}', [WishlistController::class, 'destroy'])->name('wishlist.destroy');
 
    Route::get('/ongkir/tujuan', [ShippingController::class, 'destinations'])->name('ongkir.tujuan');
    Route::post('/ongkir/hitung', [ShippingController::class, 'cost'])->name('ongkir.hitung');

    Route::post('/midtrans/snap-token', [MidtransController::class, 'getSnapToken'])->name('midtrans.snap');
    Route::get('/checkout/{order}/sync', [MidtransController::class, 'sync'])->name('checkout.sync');
    Route::post('/checkout/{order}/abandon', [MidtransController::class, 'abandon'])->name('checkout.abandon');

    Route::get('/pengaturan', [PengaturanController::class, 'index'])->name('pengaturan.index');
    Route::put('/pengaturan/alamat', [PengaturanController::class, 'updateAddress'])->name('pengaturan.alamat.update');

    // Checkout lama (/checkout) sudah digantikan halaman /diantar.
    Route::get('/checkout', fn () => redirect()->route('diantar'));

    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{orderNumber}', [OrderController::class, 'show'])->name('orders.show');
    Route::get('/orders/{orderNumber}/status', [OrderController::class, 'status'])->name('orders.status'); // AJAX polling
});

Route::post('/midtrans/notification', [MidtransController::class, 'notification'])->name('midtrans.notification');

// 6. Route Diantar
// Checkout butuh akun: alamat pengiriman disimpan di akun yang login.
Route::get('/diantar', function () {
    \App\Models\Order::releaseStaleFor(auth()->id());

    return view('diantar', \App\Models\Setting::storeInfo() + [
        'shippingAddress' => auth()->user()->shippingAddress(),
        // Item keranjang yang tercentang (dari database) = isi checkout.
        'checkoutItems' => \App\Models\CartItem::where('user_id', auth()->id())
            ->where('selected', true)->with('product.productVariants')->get()
            ->filter->isAvailable()->map->toPayload()->values(),
    ]);
})->middleware('auth')->name('diantar');


// Menampilkan halaman login
Route::get('/login', function () {
    return view('auth.login');
})->name('login');

Route::post('/login', function (Request $request) {
    $credentials = $request->validate([
        'email' => 'required|email',
        'password' => 'required',
    ]);

    if (!Auth::attempt($credentials, $request->boolean('remember'))) {
        return back()->withErrors([
            'email' => 'Email atau password salah.',
        ])->onlyInput('email');
    }

    if (Auth::user()->status === 'inactive') {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return back()->withErrors([
            'email' => 'Akun ini dinonaktifkan. Hubungi pemilik toko.',
        ])->onlyInput('email');
    }

    $request->session()->regenerate();

    if (Auth::user()->isAdmin()) {
        return redirect()->route('admin.dashboard');
    }

    return redirect()->intended(route('profile.index'));
})->name('login.submit');


Route::post('/logout', function (Request $request) {
    Auth::logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();
    return redirect()->route('beranda');
})->name('logout');

Route::get('/register', function () {
    return view('auth.register');
})->name('register');

Route::post('/register', function (Request $request) {
    $validated = $request->validate([
        'name' => 'required|string|max:255',
        'phone' => 'required|string|max:20',
        'email' => 'required|string|email|max:255|unique:users,email',
        'password' => 'required|string|min:8',
    ], [
        'password.min' => 'Kata sandi minimal 8 karakter.',
    ]);

    $user = User::create([
        'name' => $validated['name'],
        'phone' => $validated['phone'],
        'email' => $validated['email'],
        'password' => Hash::make($validated['password']),
        'role' => 'customer',
    ]);

    Auth::login($user);

    $request->session()->regenerate();

    return redirect()->route('profile.index');
})->name('register.submit');

// Halaman profil hanya untuk akun yang login (tanpa ini tamu melihat data kosong/dummy).
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'index'])
        ->name('profile.index');

    Route::get('/profile/pesanan', [ProfileController::class, 'pesanan'])
        ->name('profile.pesanan');

    // AJAX: cek perubahan status pesanan (dipanggil berkala oleh pesanan.js)
    Route::get('/profile/pesanan/sync', [ProfileController::class, 'pesananSync'])
        ->name('profile.pesanan.sync');

    Route::post('/profile/pesanan/{order}/terima', [ProfileController::class, 'receiveOrder'])
        ->name('profile.pesanan.receive');

    Route::post('/profile/pesanan/{order}/batal', [ProfileController::class, 'cancelOrder'])
        ->name('profile.pesanan.batal');

    Route::post('/profile/pesanan/{order}/ulasan', [ProfileController::class, 'storeReview'])
        ->name('profile.pesanan.review');

    Route::get('/profile/wishlist', [ProfileController::class, 'wishlist'])
        ->name('profile.wishlist');

    Route::get('/profile/pengaturan', [ProfileController::class, 'pengaturan'])
        ->name('profile.pengaturan');

    Route::post('/profile/alamat', [ProfileController::class, 'updateAddress'])
        ->name('profile.alamat.update');

    Route::post('/profile/pengaturan', [ProfileController::class, 'updateProfile'])
        ->name('profile.update');

    Route::post('/profile/kata-sandi', [ProfileController::class, 'updatePassword'])
        ->name('profile.password.update');

    Route::post('/profile/email', [ProfileController::class, 'updateEmail'])
        ->name('profile.email.update');

    Route::post('/profile/telepon', [ProfileController::class, 'updatePhone'])
        ->name('profile.phone.update');
});

// Retur / refund (pembeli): formulir, kirim resi balik, jawab penawaran toko.
Route::middleware('auth')->group(function () {
    Route::get('/retur', [\App\Http\Controllers\ReturnController::class, 'create'])->name('retur.index');
    Route::get('/retur/{retur}', [\App\Http\Controllers\ReturnController::class, 'show'])->whereNumber('retur')->name('retur.show');
    Route::post('/retur', [\App\Http\Controllers\ReturnController::class, 'store'])->name('retur.store');
    Route::post('/retur/{retur}/resi', [\App\Http\Controllers\ReturnController::class, 'ship'])->name('retur.ship');
    Route::post('/retur/{retur}/penawaran/{answer}', [\App\Http\Controllers\ReturnController::class, 'offer'])
        ->whereIn('answer', ['accept', 'decline'])->name('retur.offer');
});

require __DIR__.'/admin.php';