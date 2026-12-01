<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Profil admin yang sedang login (tabel users) dan pengaturan toko (tabel settings). */
class SettingController extends Controller
{
    private const STORE_DEFAULTS = [
        'store_name' => 'Umi Store',
        'is_open' => '1',
        'open_time' => '08:00',
        'close_time' => '17:00',
        'store_address' => '',
        'store_lat' => '',
        'store_lng' => '',
    ];

    public function index()
    {
        $user = auth()->user();
        $s = Setting::many(self::STORE_DEFAULTS);

        return view('admin.settings.account', [
            'profile' => [
                'name' => $user->name,
                'role' => 'Admin',
                'photo' => $user->photoUrl(),
                'photo_default' => User::DEFAULT_PHOTO,
                'since' => 'Akun Aktif Sejak ' . $user->created_at->locale('id')->translatedFormat('F Y'),
                'email' => $user->email,
                'phone' => $user->phone ?? '',
            ],
            'store' => [
                'name' => $s['store_name'],
                'open' => $s['is_open'] === '1',
                'open_time' => $s['open_time'],
                'close_time' => $s['close_time'],
                'address' => $s['store_address'],
                'address_label' => $s['store_name'],
                'lat' => $s['store_lat'],
                'lng' => $s['store_lng'],
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => 'required|string|max:100',
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => 'required|string|max:20',
            'store_name' => 'required|string|max:150',
            'open_time' => 'required|date_format:H:i',
            'close_time' => 'required|date_format:H:i',
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'address' => 'required|string|max:255',
            'store_lat' => 'nullable|numeric|between:-90,90',
            'store_lng' => 'nullable|numeric|between:-180,180',
        ], [
            'photo.image' => 'File harus berupa gambar.',
            'photo.mimes' => 'Format foto harus JPG, PNG, atau WEBP.',
            'photo.max' => 'Ukuran foto maksimal 2 MB.',
        ]);

        $fields = ['name' => $data['name'], 'email' => $data['email'], 'phone' => $data['phone']];

        if ($request->hasFile('photo')) {
            $file = $request->file('photo');
            $name = $user->id.'-'.now()->timestamp.'.'.$file->extension();
            $file->move(public_path('uploads/avatars'), $name);

            $this->deletePhotoFile($user->foto_profil);
            $fields['foto_profil'] = 'uploads/avatars/'.$name;
        } elseif ($request->boolean('remove_photo')) {
            $this->deletePhotoFile($user->foto_profil);
            $fields['foto_profil'] = null;
        }

        $user->update($fields);

        Setting::put('store_name', $data['store_name']);
        // Form tidak lagi punya saklar Buka/Tutup; jangan timpa nilainya jadi '0' tiap simpan.
        if ($request->has('is_open')) {
            Setting::put('is_open', $request->boolean('is_open') ? '1' : '0');
        }
        Setting::put('open_time', $data['open_time']);
        Setting::put('close_time', $data['close_time']);
        Setting::put('store_address', $data['address']);
        Setting::put('store_lat', (string) ($data['store_lat'] ?? ''));
        Setting::put('store_lng', (string) ($data['store_lng'] ?? ''));

        return back()->with('success', 'Perubahan pengaturan akun & toko berhasil disimpan.');
    }

    public function updatePassword(Request $request): RedirectResponse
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
            'new_password.different' => 'Kata sandi baru harus berbeda dari yang lama.',
            'password_confirmation.required' => 'Konfirmasi kata sandi wajib diisi.',
            'password_confirmation.same' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $request->user()->update(['password' => $data['new_password']]); // di-hash oleh cast 'hashed'

        return redirect()->route('admin.settings.index')->with('success', 'Kata sandi berhasil diperbarui.');
    }

    private function deletePhotoFile(?string $path): void
    {
        // Hanya hapus file di folder avatar kita sendiri.
        if ($path && str_starts_with($path, 'uploads/avatars/') && is_file(public_path($path))) {
            @unlink(public_path($path));
        }
    }
}