<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role', 'status', 'phone', 'address', 'address_phone', 'address_note', 'tanggal_lahir', 'jenis_kelamin', 'foto_profil', 'destination_id', 'destination_label', 'google_id'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'tanggal_lahir' => 'date',
        ];
    }

    /**
     * Mengecek apakah user adalah admin atau owner.
     */
    public function isAdmin(): bool
    {
        return in_array($this->role, ['admin', 'owner'], true);
    }

    /**
     * Apakah akun ini sudah mengisi alamat pengiriman?
     * Form daftar tidak punya kolom alamat, jadi akun baru selalu belum punya.
     */
    public function hasAddress(): bool
    {
        return filled(trim((string) $this->address));
    }

    /**
     * Alamat pengiriman dalam bentuk array siap pakai (halaman checkout),
     * atau null bila belum diisi. Nama penerima selalu nama lengkap akun;
     * telepon jatuh ke telepon akun bila belum diisi khusus untuk alamat.
     */
    public function shippingAddress(): ?array
    {
        if (! $this->hasAddress()) {
            return null;
        }

        return [
            'name' => $this->name, // selalu nama lengkap akun
            'phone' => $this->address_phone ?: $this->phone,
            'address' => $this->address,
            'note' => $this->address_note,
            'destination_id'    => $this->destination_id,
            'destination_label' => $this->destination_label,
        ];
    }

    public const DEFAULT_PHOTO = 'https://i.pinimg.com/736x/9d/16/4e/9d164e4e074d11ce4de0a508914537a8.jpg';

    /**
     * URL foto profil: foto yang diunggah user, atau foto default
     * bila belum pernah mengunggah / foto sudah dihapus.
     */
    public function photoUrl(): string
    {
        if (filled($this->foto_profil) && is_file(public_path($this->foto_profil))) {
            return asset($this->foto_profil);
        }

        return self::DEFAULT_PHOTO;
    }
}
