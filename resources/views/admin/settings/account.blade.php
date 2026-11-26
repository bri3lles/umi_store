@extends('admin.layouts.app')

@section('title', 'Pengaturan Akun')

@push('styles')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Instrument+Sans:wght@400;500;600;700&family=Red+Hat+Text:wght@500;600;700&family=Spline+Sans+Mono:wght@400;500&display=swap" rel="stylesheet">
@endpush

@section('content')
<div class="st-page ui-page">

    <header class="ui-head">
        <h1>Pengaturan Akun &amp; Toko</h1>
        <p>Kelola profil admin, keamanan kata sandi, jam layanan, dan alamat gudang utama Umi Store.</p>
    </header>

    @if ($errors->any() && ! $errors->hasBag('password'))
        <div class="alert alert--danger" role="alert">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('admin.settings.update') }}" class="st-form" data-settings-form enctype="multipart/form-data" novalidate>
        @csrf
        @method('PUT')

        <div class="st-grid">
            {{-- Kiri: Profil Admin --}}
            <section class="ui-card st-card" aria-labelledby="st-profile-title">
                <div class="st-card__head">
                    <h2 id="st-profile-title">Profil Admin</h2>
                    <span class="ui-pill ui-pill--info">Pemilik Toko</span>
                </div>

                <div class="st-avatar-row">
                    <div class="st-avatar">
                        <img id="adminPhotoPreview" src="{{ $profile['photo'] }}" data-default-photo="{{ $profile['photo_default'] }}" alt="Foto profil">
                        <div>
                            <b>{{ $profile['name'] }}</b>
                            <span class="st-muted">JPG, PNG, atau WEBP, maks. 2MB</span>
                        </div>
                    </div>
                    <div class="st-avatar-actions">
                        <input type="file" id="adminPhotoInput" name="photo" accept="image/jpeg,image/png,image/webp" hidden>
                        <input type="hidden" name="remove_photo" id="adminRemovePhoto" value="0">
                        <button type="button" class="ui-btn ui-btn--sm" data-photo-upload>Unggah Foto</button>
                        <button type="button" class="ui-btn ui-btn--sm ui-btn--danger-soft" data-photo-delete>Hapus</button>
                    </div>
                </div>
                @error('photo')<small class="field__error">{{ $message }}</small>@enderror

                <div class="st-fields">
                    <div class="st-field">
                        <label for="name">Nama Lengkap Pemilik</label>
                        <input type="text" id="name" name="name" class="st-input" value="{{ old('name', $profile['name']) }}">
                    </div>
                    <div class="st-field">
                        <label for="email">Email Administrator</label>
                        <input type="email" id="email" name="email" class="st-input" value="{{ old('email', $profile['email']) }}">
                    </div>
                    <div class="st-field">
                        <label for="phone">No. Handphone / WhatsApp Utama</label>
                        <input type="tel" id="phone" name="phone" class="st-input st-input--mono" value="{{ old('phone', $profile['phone']) }}" placeholder="Contoh: 081234567890">
                    </div>
                </div>

                <div class="st-password">
                    <div>
                        <b>Kata Sandi Akun</b>
                        <span class="st-muted">Gunakan kombinasi huruf dan angka yang kuat.</span>
                    </div>
                    <button type="button" class="ui-btn ui-btn--sm" data-password-open>Ubah Kata Sandi</button>
                </div>
            </section>

            {{-- Kanan: Operasional & Alamat Toko --}}
            <section class="ui-card st-card" aria-labelledby="st-store-title">
                <div class="st-card__head">
                    <h2 id="st-store-title">Operasional &amp; Alamat Toko</h2>
                    <label class="st-toggle {{ $store['open'] ? 'is-open' : 'is-closed' }}" data-store-toggle>
                        <input type="checkbox" name="is_open" value="1" data-store-open @checked($store['open'])>
                        <i class="st-toggle__dot"></i>
                        <span data-store-label>{{ $store['open'] ? 'Toko Buka' : 'Toko Tutup' }}</span>
                    </label>
                </div>

                <div class="st-two">
                    <div class="st-field">
                        <label for="store_name">Nama Resmi Toko</label>
                        <input type="text" id="store_name" name="store_name" class="st-input" value="{{ old('store_name', $store['name']) }}">
                    </div>
                    <div class="st-field">
                        <span class="st-label">Jam Layanan (WIB)</span>
                        <div class="st-time">
                            <input type="time" name="open_time" class="st-input st-input--mono" aria-label="Jam buka" value="{{ old('open_time', $store['open_time']) }}">
                            <span>–</span>
                            <input type="time" name="close_time" class="st-input st-input--mono" aria-label="Jam tutup" value="{{ old('close_time', $store['close_time']) }}">
                        </div>
                    </div>
                </div>

                <div class="st-field">
                    <label for="address">Alamat Gudang Utama / Titik Asal Ekspedisi</label>
                    <textarea id="address" name="address" rows="3" class="st-input">{{ old('address', $store['address']) }}</textarea>
                </div>

                <div class="st-pin">
                    <div class="st-pin__info">
                        <span class="st-pin__icon"><x-admin.icon name="map-pin" :size="18" /></span>
                        <div>
                            <b>Titik Lokasi Umi Store</b>
                            <span class="st-muted">{{ $store['address'] !== '' ? \Illuminate\Support\Str::limit($store['address'], 60) : 'Alamat gudang belum diisi' }}</span>
                        </div>
                    </div>
                    @if ($store['address'] !== '')
                        <a class="ui-btn ui-btn--sm" href="https://www.google.com/maps/search/?api=1&query={{ urlencode($store['address']) }}" target="_blank" rel="noopener">Lihat di Peta</a>
                    @endif
                </div>
            </section>
        </div>

        <div class="st-actions">
            <button type="reset" class="ui-btn">Batalkan</button>
            <button type="submit" class="ui-btn ui-btn--primary"><x-admin.icon name="save" :size="16" /> Simpan Perubahan</button>
        </div>
    </form>

    {{-- Modal ubah kata sandi (di luar form utama agar tidak bersarang) --}}
    <div class="modal {{ $errors->password->any() ? 'is-open' : '' }}" data-modal="password" role="dialog" aria-modal="true" aria-labelledby="password-title">
        <div class="modal__dialog">
            <h2 class="modal__title" id="password-title">Ubah Kata Sandi</h2>
            <p class="modal__text">Gunakan kata sandi baru untuk menjaga keamanan akun Anda.</p>
            <form method="POST" action="{{ route('admin.settings.password') }}" class="form-fill">
                @csrf
                @method('PUT')
                <div class="field modal__field">
                    <label class="field__label" for="current_password">Kata Sandi Saat Ini</label>
                    <input type="password" id="current_password" name="current_password" class="input" autocomplete="current-password" required>
                </div>
                <div class="field modal__field">
                    <label class="field__label" for="new_password">Kata Sandi Baru</label>
                    <input type="password" id="new_password" name="new_password" class="input" autocomplete="new-password" minlength="8" required>
                    <small class="photo-hint">Minimal 8 karakter.</small>
                </div>
                <div class="field modal__field">
                    <label class="field__label" for="password_confirmation">Konfirmasi Kata Sandi Baru</label>
                    <input type="password" id="password_confirmation" name="password_confirmation" class="input" autocomplete="new-password" required>
                </div>
                @if ($errors->password->any())
                    <div class="alert alert--danger modal__field" role="alert">{{ $errors->password->first() }}</div>
                @endif
                <div class="modal__actions">
                    <button type="button" class="btn btn--secondary" data-modal-close>Batal</button>
                    <button type="submit" class="btn btn--primary">Simpan Kata Sandi</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
    <script src="{{ asset('js/admin/settings.js') }}" defer></script>
@endpush
