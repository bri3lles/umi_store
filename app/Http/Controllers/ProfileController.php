<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        return view('profile.index', compact('user'));
    }


    /** Query dasar pesanan milik pembeli yang sudah dibayar (dipakai halaman & endpoint sync). */
    private function ordersQuery(int $userId)
    {
        return \App\Models\Order::where('user_id', $userId)
            ->whereIn('payment_status', \App\Models\Order::PAID_STATES);
    }

    /**
     * "Sidik jari" halaman Profil > Pesanan: berubah bila ada pesanan baru, status pesanan berubah,
     * admin membalas ulasan, atau status retur berubah.
     */
    private function ordersVersion(int $userId): string
    {
        $o = $this->ordersQuery($userId);
        $rv = \App\Models\Review::where('user_id', $userId);
        $rt = \App\Models\ReturnRequest::where('user_id', $userId);

        return md5(implode('|', [
            $o->count(), $o->max('updated_at'),
            $rv->count(), $rv->max('updated_at'),
            $rt->count(), $rt->max('updated_at'),
        ]));
    }

    /**
     * AJAX: dipanggil berkala oleh halaman Profil > Pesanan.
     * Bila versi sama -> {changed:false}. Bila beda -> kirim kartu pesanan & retur terbaru (HTML) + data modal.
     */
    public function pesananSync(Request $request)
    {
        $userId = $request->user()->id;
        $version = $this->ordersVersion($userId);

        if ($request->query('v') === $version) {
            return response()->json(['changed' => false]);
        }

        $cards = $this->ordersQuery($userId)
            ->with(['items.product', 'reviews', 'returns'])
            ->latest()->get()
            ->map(fn ($o) => \App\Support\OrderView::profile($o))
            ->values();

        $returns = \App\Models\ReturnRequest::where('user_id', $userId)
            ->with(['order', 'product'])
            ->latest()->get()
            ->map(fn ($r) => \App\Support\ReturnView::card($r))
            ->values();

        return response()->json([
            'changed' => true,
            'version' => $version,
            'html' => $cards->map(fn ($c) => view('profile._order-card', ['c' => $c, 'user' => $request->user()])->render())->implode(''),
            'orders' => $cards->keyBy('number'),
            'returns_html' => $returns->map(fn ($r) => view('profile._return-card', ['r' => $r])->render())->implode(''),
            'returns' => $returns->keyBy('id'),
        ]);
    }

    public function pesanan()
    {
        $user = auth()->user();

        // Hanya pesanan yang sudah dibayar. Status-nya sama dengan papan pesanan admin.
        $cards = \App\Models\Order::where('user_id', $user->id)
            ->whereIn('payment_status', \App\Models\Order::PAID_STATES)
            ->with(['items.product', 'reviews', 'returns'])
            ->latest()
            ->get()
            ->map(fn ($o) => \App\Support\OrderView::profile($o))
            ->values();

        // Pengajuan retur/refund milik pembeli (diproses di Admin > Retur).
        $returns = \App\Models\ReturnRequest::where('user_id', $user->id)
            ->with(['order', 'product'])
            ->latest()
            ->get()
            ->map(fn ($r) => \App\Support\ReturnView::card($r))
            ->values();

        $syncVersion = $this->ordersVersion($user->id);

        return view('profile.pesanan', compact('user', 'cards', 'returns', 'syncVersion'));
    }

    /** Pembeli menandai pesanan yang dikirim sebagai diterima -> Selesai (terlihat di papan admin). */
    public function receiveOrder(Request $request, \App\Models\Order $order)
    {
        abort_unless($order->user_id === $request->user()->id, 403);

        $receivable = $order->payment_status === 'paid'
            && ($order->status === 'shipping' || ($order->shipping_method === 'pickup' && $order->status === 'ready'));

        if (! $receivable) {
            return response()->json(['message' => 'Pesanan ini belum bisa dikonfirmasi diterima.'], 422);
        }

        $now = now();
        $order->forceFill([
            'status' => 'done',
            'confirmed_at' => $order->confirmed_at ?? $now,
            'ready_at' => $order->ready_at ?? $now,
            'shipped_at' => $order->shipped_at ?? $now,
            'completed_at' => $now,
            'received_at' => $now,
        ])->save();

        return response()->json(['ok' => true]);
    }

    /** Pembeli membatalkan pesanan yang sudah dibayar tetapi belum dikirim (status new/to_pack). Refund diproses admin. */
    public function cancelOrder(Request $request, \App\Models\Order $order)
    {
        abort_unless($order->user_id === $request->user()->id, 403);

        $reasons = [
            'alamat' => 'Ingin mengubah alamat pengiriman',
            'varian' => 'Ingin mengubah warna / ukuran',
            'promo' => 'Menemukan promo yang lebih hemat',
            'metode' => 'Ingin mengganti metode pembayaran',
            'lainnya' => 'Lainnya / perubahan rencana',
        ];

        $data = $request->validate(
            [
                'reason' => ['required', Rule::in(array_keys($reasons))],
                'bank_name' => ['required', Rule::in(\App\Models\Order::REFUND_BANKS)],
                'bank_account' => ['required', 'regex:/^[0-9]{6,20}$/'],
                'bank_holder' => ['required', 'string', 'max:60'],
            ],
            [
                'reason.required' => 'Pilih alasan pembatalan.',
                'reason.in' => 'Alasan pembatalan tidak valid.',
                'bank_name.required' => 'Pilih bank tujuan refund.',
                'bank_name.in' => 'Bank tujuan refund tidak valid.',
                'bank_account.required' => 'Nomor rekening wajib diisi untuk refund.',
                'bank_account.regex' => 'Nomor rekening hanya angka (6–20 digit).',
                'bank_holder.required' => 'Nama pemilik rekening wajib diisi.',
            ]
        );

        $bank = ['name' => $data['bank_name'], 'account' => $data['bank_account'], 'holder' => trim($data['bank_holder'])];

        if (! $order->cancelByBuyer($reasons[$data['reason']], $bank)) {
            return response()->json([
                'message' => 'Pesanan ini sudah tidak bisa dibatalkan karena statusnya telah berubah (mungkin sudah dikirim toko). Muat ulang halaman untuk melihat status terbaru.',
            ], 422);
        }

        return response()->json(['ok' => true]);
    }

    /** Ulasan per produk setelah pesanan Selesai; tampil di halaman produk dan di menu Ulasan admin. */
    public function storeReview(Request $request, \App\Models\Order $order)
    {
        abort_unless($order->user_id === $request->user()->id, 403);

        if ($order->payment_status !== 'paid' || $order->status !== 'done') {
            return response()->json(['message' => 'Ulasan hanya bisa diberikan setelah pesanan selesai.'], 422);
        }

        $data = $request->validate([
            'product_id' => ['required', 'integer'],
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['required', 'string', 'max:1000'],
            'photos' => ['nullable', 'array', 'max:5'],
            'photos.*' => ['image', 'max:4096'],
        ], [
            'rating.required' => 'Silakan pilih rating terlebih dahulu.',
            'comment.required' => 'Silakan tulis ulasan terlebih dahulu.',
            'photos.max' => 'Maksimal 5 foto.',
            'photos.*.image' => 'File harus berupa foto.',
            'photos.*.max' => 'Ukuran foto maksimal 4 MB.',
        ]);

        if (! $order->items()->where('product_id', $data['product_id'])->exists()) {
            return response()->json(['message' => 'Produk tidak ada di pesanan ini.'], 422);
        }

        $exists = \App\Models\Review::where('user_id', $request->user()->id)
            ->where('order_id', $order->id)->where('product_id', $data['product_id'])->exists();

        if ($exists) {
            return response()->json(['message' => 'Produk ini sudah kamu ulas.'], 422);
        }

        $paths = [];
        foreach ($request->file('photos', []) as $file) {
            $name = \Illuminate\Support\Str::uuid() . '.' . $file->extension();
            $file->move(public_path('uploads/reviews'), $name);
            $paths[] = 'uploads/reviews/' . $name;
        }

        \App\Models\Review::create([
            'user_id' => $request->user()->id,
            'order_id' => $order->id,
            'product_id' => $data['product_id'],
            'rating' => $data['rating'],
            'comment' => trim($data['comment']),
            'visible' => true,
            'photos' => $paths,
        ]);

        return response()->json(['ok' => true]);
    }


    public function wishlist()
    {
        $user = auth()->user();

        $wishlist = \App\Models\Wishlist::where('user_id', $user->id)
            ->with(['product' => fn ($q) => $q->withAvg('reviews', 'rating')->withCount('reviews')])->latest()->get()
            ->filter(fn ($w) => $w->product && $w->product->active)
            ->map(fn ($w) => $w->product)->values();

        return view('profile.wishlist', compact('user', 'wishlist'));
    }


    public function pengaturan()
    {
        $user = auth()->user();

        return view('profile.pengaturan', compact('user'));
    }

    public function updateAddress(Request $request)
    {
        $data = $request->validate([
            'phone' => ['required', 'string', 'max:30'],
            'address' => ['required', 'string', 'min:10', 'max:500'],
            'note' => ['nullable', 'string', 'max:255'],
            'destination_id'    => ['nullable', 'integer', 'min:1'],
            'destination_label' => ['nullable', 'string', 'max:255'],
        ], [
            'phone.required' => 'Nomor telepon wajib diisi.',
            'address.required' => 'Alamat lengkap wajib diisi.',
            'address.min' => 'Alamat terlalu singkat. Tulis jalan, RT/RW, kelurahan, kecamatan, kota, dan kode pos.',
        ]);

        $user = $request->user();
        $user->update([
            'address' => trim($data['address']),
            'address_phone' => trim($data['phone']),
            'address_note' => filled($data['note'] ?? null) ? trim($data['note']) : null,
        ]);

        if (filled($data['destination_id'] ?? null)) {
            $user->update([
                'destination_id'    => (int) $data['destination_id'],
                'destination_label' => $data['destination_label'] ?? null,
            ]);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Alamat pengiriman disimpan.',
                'address' => $user->fresh()->shippingAddress(),
            ]);
        }

        return redirect()
            ->route('profile.pengaturan')
            ->with('success', 'Alamat pengiriman berhasil disimpan.');
    }


    /**
     * Simpan data profil (nama lengkap, tanggal lahir, jenis kelamin) dan foto profil.
     */
    public function updateProfile(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'tanggal_lahir' => ['nullable', 'date', 'before:today'],
            'jenis_kelamin' => ['nullable', Rule::in(['Laki-laki', 'Perempuan'])],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'tanggal_lahir.before' => 'Tanggal lahir tidak valid.',
            'photo.image' => 'File harus berupa gambar.',
            'photo.mimes' => 'Format foto harus JPG, PNG, atau WEBP.',
            'photo.max' => 'Ukuran foto maksimal 2 MB.',
        ]);

        $fields = [
            'name' => trim($data['name']),
            'tanggal_lahir' => $data['tanggal_lahir'] ?? null,
            'jenis_kelamin' => $data['jenis_kelamin'] ?? null,
        ];

        if ($request->hasFile('photo')) {
            // Foto baru: simpan file, hapus foto lama.
            $file = $request->file('photo');
            $name = $user->id.'-'.now()->timestamp.'.'.$file->extension();
            $file->move(public_path('uploads/avatars'), $name);

            $this->deletePhotoFile($user->foto_profil);
            $fields['foto_profil'] = 'uploads/avatars/'.$name;
        } elseif ($request->boolean('remove_photo')) {
            // Foto dihapus: kembali ke foto default.
            $this->deletePhotoFile($user->foto_profil);
            $fields['foto_profil'] = null;
        }

        $user->update($fields);

        return redirect()->route('profile.pengaturan')->with('success', 'Profil berhasil diperbarui.');
    }

    public function updatePassword(Request $request)
    {
        $data = $request->validateWithBag('password', [
            'current_password' => ['required', 'current_password'],
            'new_password' => ['required', 'string', 'min:8', 'different:current_password'],
            'password_confirmation' => ['required', 'same:new_password'],
        ], [
            'current_password.required' => 'Kata sandi saat ini wajib diisi.',
            'current_password.current_password' => 'Kata sandi saat ini salah.',
            'new_password.required' => 'Kata sandi baru wajib diisi.',
            'new_password.min' => 'Kata sandi baru minimal 8 karakter.',
            'password_confirmation.required' => 'Konfirmasi kata sandi wajib diisi.',
            'password_confirmation.same' => 'Konfirmasi kata sandi tidak cocok.',
            'new_password.different' => 'Kata sandi baru harus berbeda dari yang lama.',
        ]);

        $request->user()->update(['password' => $data['new_password']]); // di-hash oleh cast 'hashed'

        return redirect()->route('profile.pengaturan')->with('success', 'Kata sandi berhasil diperbarui.');
    }

    public function updateEmail(Request $request)
    {
        $user = $request->user();

        $data = $request->validateWithBag('email', [
            'new_email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'email_password' => ['required', 'current_password'],
        ], [
            'new_email.required' => 'Email baru wajib diisi.',
            'new_email.email' => 'Format email tidak valid.',
            'new_email.unique' => 'Email sudah dipakai akun lain.',
            'email_password.required' => 'Kata sandi wajib diisi untuk konfirmasi.',
            'email_password.current_password' => 'Kata sandi salah.',
        ]);

        $user->update(['email' => $data['new_email']]);

        return redirect()->route('profile.pengaturan')->with('success', 'Email berhasil diperbarui.');
    }

    public function updatePhone(Request $request)
    {
        $data = $request->validateWithBag('phone', [
            'new_phone' => ['required', 'string', 'max:20', 'regex:/^[0-9+\-\s]{8,}$/'],
        ], [
            'new_phone.required' => 'Nomor telepon baru wajib diisi.',
            'new_phone.regex' => 'Nomor telepon tidak valid.',
        ]);

        $request->user()->update(['phone' => trim($data['new_phone'])]);

        return redirect()->route('profile.pengaturan')->with('success', 'Nomor telepon berhasil diperbarui.');
    }

    private function deletePhotoFile(?string $path): void
    {
        // Hanya hapus file di folder avatar kita sendiri.
        if ($path && str_starts_with($path, 'uploads/avatars/') && is_file(public_path($path))) {
            @unlink(public_path($path));
        }
    }
}