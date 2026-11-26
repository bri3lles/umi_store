<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\ReturnRequest;
use App\Support\ReturnRules;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Retur / refund dari sisi pembeli.
 * Pengajuan masuk ke Admin > Retur dengan status "review"; alur selanjutnya diatur admin
 * (lihat Admin\ReturnController), pembeli hanya mengirim resi balik dan menjawab penawaran toko.
 */
class ReturnController extends Controller
{
    /** Formulir pengajuan: /retur?order=NOMOR_PESANAN */
    public function create(Request $request)
    {
        $order = Order::with(['items.product.productVariants', 'returns'])
            ->where('user_id', $request->user()->id)
            ->where('order_number', (string) $request->query('order'))
            ->first();

        if (! $order) {
            return redirect()->route('profile.pesanan')
                ->with('error', 'Pilih pesanan yang selesai lalu tekan "Ajukan Pengembalian".');
        }

        if (! ReturnRules::isFinished($order)) {
            return redirect()->route('profile.pesanan')->with('error', 'Retur hanya bisa diajukan setelah pesanan selesai.');
        }

        if (! ReturnRules::withinWindow($order)) {
            return redirect()->route('profile.pesanan')
                ->with('error', 'Batas pengajuan retur ' . ReturnRules::WINDOW_DAYS . ' hari setelah pesanan diterima sudah lewat.');
        }

        $remaining = ReturnRules::remaining($order);
        $items = $order->items->filter(fn ($i) => ($remaining[$i->id] ?? 0) > 0)->values();

        if ($items->isEmpty()) {
            return redirect()->route('profile.pesanan')->with('error', 'Semua produk di pesanan ini sudah diajukan retur.');
        }

        return view('retur.index', [
            'order' => $order,
            'items' => $items,
            'remaining' => $remaining,
            'reasons' => ReturnRules::REASONS,
            'deadline' => ReturnRules::deadline($order),
            'receivedAt' => ReturnRules::receivedAt($order),
        ]);
    }

    /** Halaman detail satu pengajuan retur (mirip detail pesanan). */
    public function show(Request $request, int $retur)
    {
        $r = $this->owned($request, $retur);
        $r->load(['order', 'product']);

        return view('retur.show', ['r' => \App\Support\ReturnView::card($r), 'model' => $r]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'order' => ['required', 'string'],
            'order_item_id' => ['required', 'integer'],
            'quantity' => ['required', 'integer', 'min:1'],
            'reason' => ['required', Rule::in(array_keys(ReturnRules::REASONS))],
            'description' => ['required', 'string', 'min:15', 'max:500'],
            'photos' => ['required', 'array', 'min:1', 'max:5'],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png', 'max:5120'],
            'bank_name' => ['required', 'string', 'max:60'],
            'bank_account' => ['required', 'regex:/^[0-9]{6,20}$/'],
            'return_method' => ['required', Rule::in(['pickup', 'dropoff'])],
            'agreement' => ['accepted'],
        ], [
            'order_item_id.required' => 'Pilih produk yang ingin diretur.',
            'reason.required' => 'Pilih alasan pengembalian.',
            'description.required' => 'Jelaskan kendala produk.',
            'description.min' => 'Penjelasan minimal 15 karakter.',
            'photos.required' => 'Foto bukti produk wajib diunggah.',
            'photos.max' => 'Maksimal 5 foto.',
            'photos.*.image' => 'Bukti harus berupa foto.',
            'photos.*.mimes' => 'Foto harus berformat JPG atau PNG.',
            'photos.*.max' => 'Ukuran tiap foto maksimal 5 MB.',
            'bank_name.required' => 'Pilih bank tujuan refund.',
            'bank_account.required' => 'Nomor rekening wajib diisi untuk refund.',
            'bank_account.regex' => 'Nomor rekening hanya angka (6–20 digit).',
            'agreement.accepted' => 'Centang pernyataan data benar terlebih dahulu.',
        ]);

        $order = Order::with(['items.product', 'returns'])
            ->where('user_id', $user->id)
            ->where('order_number', $data['order'])
            ->firstOrFail();

        if (! ReturnRules::isFinished($order)) {
            return back()->withInput()->withErrors(['order_item_id' => 'Retur hanya bisa diajukan setelah pesanan selesai.']);
        }
        if (! ReturnRules::withinWindow($order)) {
            return back()->withInput()->withErrors(['order_item_id' => 'Batas pengajuan retur ' . ReturnRules::WINDOW_DAYS . ' hari sudah lewat.']);
        }

        $item = $order->items->firstWhere('id', (int) $data['order_item_id']);
        if (! $item) {
            return back()->withInput()->withErrors(['order_item_id' => 'Produk tidak ada di pesanan ini.']);
        }

        $left = ReturnRules::remaining($order)[$item->id] ?? 0;
        if ($left < 1) {
            return back()->withInput()->withErrors(['order_item_id' => 'Produk ini sudah diajukan retur.']);
        }
        if ((int) $data['quantity'] > $left) {
            return back()->withInput()->withErrors(['quantity' => "Jumlah retur maksimal {$left}."]);
        }

        $paths = [];
        foreach ($request->file('photos', []) as $file) {
            $name = Str::uuid() . '.' . $file->extension();
            $file->move(public_path('uploads/returns'), $name);
            $paths[] = 'uploads/returns/' . $name;
        }

        $qty = (int) $data['quantity'];

        $return = ReturnRequest::create([
            'user_id' => $user->id,
            'order_id' => $order->id,
            'product_id' => $item->product_id,
            'size' => $item->size,
            'color' => $item->color,
            'quantity' => $qty,
            'reason' => $data['reason'],
            'description' => trim($data['description']),
            'photo' => $paths[0] ?? null,
            'photos' => $paths,
            'status' => 'review',
            'resolution' => 'refund',
            'refund_amount' => (int) $item->price * $qty,
            'return_method' => $data['return_method'],
            'bank_name' => $data['bank_name'],
            'bank_account' => $data['bank_account'],
            'bank_holder' => $user->name,
        ]);

        return redirect()->route('profile.pesanan', ['tab' => 'pengembalian'])
            ->with('success', "Pengajuan retur {$return->number()} terkirim. Tim Umi Store akan meninjaunya.");
    }

    /** Pembeli mengisi ekspedisi & nomor resi setelah retur disetujui admin. */
    public function ship(Request $request, int $retur)
    {
        $r = $this->owned($request, $retur);

        if ($r->status !== 'awaiting') {
            return $this->fail($request, 'Resi hanya bisa diisi setelah retur disetujui toko.');
        }

        $data = $request->validate([
            'courier' => ['required', 'string', 'max:60'],
            'tracking' => ['required', 'string', 'min:5', 'max:60'],
        ], [
            'courier.required' => 'Nama ekspedisi wajib diisi.',
            'tracking.required' => 'Nomor resi wajib diisi.',
            'tracking.min' => 'Nomor resi terlalu pendek.',
        ]);

        $r->update(['courier_back' => trim($data['courier']), 'tracking_back' => trim($data['tracking'])]);

        return $this->ok($request, 'Nomor resi tersimpan. Toko akan mengecek barang saat paket tiba.');
    }

    /** Menerima / menolak penawaran diskon-voucher dari toko. */
    public function offer(Request $request, int $retur, string $answer)
    {
        abort_unless(in_array($answer, ['accept', 'decline'], true), 404);
        $r = $this->owned($request, $retur);

        if ($r->status !== 'review' || ! $r->offer_type || $r->offer_response) {
            return $this->fail($request, 'Tidak ada penawaran yang menunggu jawaban kamu.');
        }

        if ($answer === 'accept') {
            // Kompensasi disepakati: pengajuan ditutup tanpa barang kembali & tanpa refund.
            $r->update([
                'offer_response' => 'accepted', 'offer_responded_at' => now(),
                'status' => 'done', 'completed_at' => now(),
            ]);

            return $this->ok($request, 'Penawaran diterima. Toko akan mengirim detail kompensasi ke kamu.');
        }

        $r->update(['offer_response' => 'declined', 'offer_responded_at' => now()]);

        return $this->ok($request, 'Penawaran ditolak. Pengajuan retur kamu dilanjutkan untuk ditinjau.');
    }

    private function owned(Request $request, int $id): ReturnRequest
    {
        $r = ReturnRequest::findOrFail($id);
        abort_unless($r->user_id === $request->user()->id, 403);

        return $r;
    }

    private function ok(Request $request, string $message)
    {
        return $request->expectsJson() ? response()->json(['ok' => true, 'message' => $message])
            : redirect()->route('profile.pesanan', ['tab' => 'pengembalian'])->with('success', $message);
    }

    private function fail(Request $request, string $message)
    {
        return $request->expectsJson() ? response()->json(['message' => $message], 422)
            : redirect()->route('profile.pesanan', ['tab' => 'pengembalian'])->with('error', $message);
    }
}
