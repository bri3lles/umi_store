@extends('profile.index')

@section('title', 'Pengaturan Akun - Umi Store')

@php
    $profileUser = $user ?? auth()->user();

    // Kolom di tabel users: name, email, phone, address (+ address_phone/note, foto_profil, dll).
    $nama = $profileUser->name;
    $email = $profileUser->email;
    $telepon = $profileUser->phone;
    $jenisKelamin = $profileUser->jenis_kelamin ?? '';

    $hasAddress = $profileUser->hasAddress();
    $alamat = $profileUser->shippingAddress();

    $foto = $profileUser->photoUrl();
    $fotoDefault = \App\Models\User::DEFAULT_PHOTO;
    $tanggalLahir = optional($profileUser->tanggal_lahir)->format('Y-m-d') ?? '';
@endphp

@push('styles')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700&display=swap"
          rel="stylesheet">

    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200"
          rel="stylesheet">

    <link rel="stylesheet" href="{{ asset('css/pengaturan.css') }}">
@endpush


@section('profile-content')

<div class="settings-page">


    @if (session('success'))
        <div class="settings-alert settings-alert-success" role="status">
            <span class="material-symbols-outlined">check_circle</span>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    {{-- CONTENT GRID --}}
    <div class="settings-grid">


        {{-- ===================================================== --}}
        {{-- INFORMASI PROFIL --}}
        {{-- ===================================================== --}}
        <section class="settings-card profile-settings-card">

            <div class="settings-card-header">

                <div class="settings-title-wrapper">

                    <div class="settings-icon-box">
                        <span class="material-symbols-outlined">badge</span>
                    </div>

                    <div>
                        <h3>Informasi Profil & Kontak</h3>
                        <p>Data ini digunakan untuk proses pesanan dan komunikasi.</p>
                    </div>

                </div>

            </div>


            {{-- FOTO PROFIL --}}
            <div class="profile-photo-section">

                <div class="profile-photo-wrapper">

                    <img
                        id="profilePreview"
                        src="{{ $foto }}"
                        data-default-photo="{{ $fotoDefault }}"
                        alt="Foto profil"
                    >

                </div>


                <div class="profile-photo-actions">

                    <input
                        type="file"
                        id="profilePhotoInput"
                        name="photo"
                        form="profileForm"
                        accept="image/jpeg,image/png,image/webp"
                        hidden
                    >

                    <input type="hidden" name="remove_photo" id="removePhotoInput" value="0" form="profileForm">

                    <div class="photo-buttons">

                        <button
                            type="button"
                            class="btn-outline"
                            data-photo-upload
                        >
                            <span class="material-symbols-outlined">upload</span>
                            Unggah Foto Baru
                        </button>

                        <button
                            type="button"
                            class="btn-danger-outline"
                            data-photo-delete
                        >
                            Hapus
                        </button>

                    </div>

                    <p>
                        Format JPG, PNG atau WEBP maks. 2.0 MB.
                        Disarankan resolusi 1:1 persegi.
                        Klik "Simpan Perubahan" untuk menerapkan foto.
                    </p>

                    @error('photo')
                        <small class="field-error">{{ $message }}</small>
                    @enderror

                </div>

            </div>


            <form
                class="settings-form"
                id="profileForm"
                data-profile-form
                method="POST"
                action="{{ route('profile.update') }}"
                enctype="multipart/form-data"
            >

                @csrf

                {{-- NAMA --}}
                <div class="form-group">

                    <label for="nama">
                        Nama Lengkap
                    </label>

                    <input
                        type="text"
                        id="nama"
                        name="name"
                        value="{{ old('name', $nama) }}"
                        placeholder="Masukkan nama lengkap"
                        maxlength="255"
                        required
                    >

                    @error('name')
                        <small class="field-error">{{ $message }}</small>
                    @enderror

                </div>


                {{-- TANGGAL LAHIR --}}
                <div class="form-group">

                    <label for="tanggal_lahir">
                        Tanggal Lahir
                    </label>

                    <input
                        type="date"
                        id="tanggal_lahir"
                        name="tanggal_lahir"
                        value="{{ old('tanggal_lahir', $tanggalLahir) }}"
                    >

                    @error('tanggal_lahir')
                        <small class="field-error">{{ $message }}</small>
                    @enderror

                </div>


                {{-- JENIS KELAMIN --}}
                <div class="form-group">

                    <label>
                        Jenis Kelamin
                    </label>

                    <div class="radio-group">

                        <label class="radio-option">
                            <input
                                type="radio"
                                name="jenis_kelamin"
                                value="Laki-laki"
                                {{ old('jenis_kelamin', $jenisKelamin) === 'Laki-laki' ? 'checked' : '' }}
                            >
                            <span>Laki-laki</span>
                        </label>

                        <label class="radio-option">
                            <input
                                type="radio"
                                name="jenis_kelamin"
                                value="Perempuan"
                                {{ old('jenis_kelamin', $jenisKelamin) === 'Perempuan' ? 'checked' : '' }}
                            >
                            <span>Perempuan</span>
                        </label>

                    </div>

                </div>


                {{-- EMAIL --}}
                <div class="verified-contact">

                    <div class="contact-icon">
                        <span class="material-symbols-outlined">mail</span>
                    </div>

                    <div class="contact-info">

                        <div class="contact-title">
                            <strong>Email</strong>
                        </div>

                        <p>{{ $email }}</p>

                    </div>

                    <button
    type="button"
    class="contact-change-btn"
    data-open-email-modal
>
    Ubah Email
</button>

                </div>


                {{-- NOMOR TELEPON --}}
                <div class="verified-contact">

                    <div class="contact-icon">
                        <span class="material-symbols-outlined">phone</span>
                    </div>

                    <div class="contact-info">

                        <div class="contact-title">

                            <strong>Nomor Telepon</strong>

                        </div>

                        <p>{{ $telepon ?: 'Belum diisi' }}</p>

                    </div>

                    <button
    type="button"
    class="contact-change-btn"
    data-open-phone-modal
>
    Ubah Nomor
</button>

                </div>


                {{-- CARD FOOTER --}}
                <div class="settings-card-footer">

                    <div class="secure-note">

                        <span class="material-symbols-outlined">
                            lock
                        </span>

                        <span>
                            Data Anda terlindungi 
                        </span>

                    </div>

                    <button
                        type="submit"
                        class="btn-primary"
                        data-save-profile
                    >
                        <span class="material-symbols-outlined">save</span>
                        Simpan Perubahan
                    </button>

                </div>

            </form>

        </section>



        {{-- ===================================================== --}}
        {{-- KOLOM KANAN --}}
        {{-- ===================================================== --}}
        <div class="settings-right-column">


            {{-- KEAMANAN --}}
            <section class="settings-card security-card">

                <div class="settings-card-header">

                    <div class="settings-title-wrapper">

                        <div class="settings-icon-box">
                            <span class="material-symbols-outlined">
                                security
                            </span>
                        </div>

                        <div>
                            <h3>Keamanan & Kata Sandi</h3>
                            <p>Pastikan akun Anda tetap aman.</p>
                        </div>

                    </div>

                </div>


                <div class="security-content">

    <div class="security-summary">
        <div class="security-summary-icon">
            <span class="material-symbols-outlined">
                lock
            </span>
        </div>

        <div>
            <strong>Kata Sandi</strong>
            <p>
                Gunakan kata sandi yang kuat dan jangan bagikan kepada siapa pun.
            </p>
        </div>
    </div>

    <button
        type="button"
        class="security-change-btn"
        data-open-password-modal
    >
        <span class="material-symbols-outlined">
            lock_reset
        </span>
        Ubah Kata Sandi
    </button>

</div>

            </section>



            {{-- ================================================= --}}
            {{-- ALAMAT --}}
            {{-- ================================================= --}}
            <section class="settings-card address-card">

                <div class="settings-card-header">

                    <div class="settings-title-wrapper">

                        <div class="settings-icon-box">
                            <span class="material-symbols-outlined">
                                location_on
                            </span>
                        </div>

                        <div>
                            <h3>Alamat Pengiriman</h3>
                            <p>Digunakan untuk proses pengiriman pesanan.</p>
                        </div>

                    </div>

                </div>


                @if ($hasAddress)

                    <div class="address-box">

                        <div class="address-top">

                            <button
                                type="button"
                                class="address-edit-btn"
                                data-open-address-modal
                            >
                                <span class="material-symbols-outlined">
                                    edit
                                </span>
                                Ubah Alamat
                            </button>

                        </div>


                        <div class="address-user">

                            <strong>{{ $alamat['name'] }}</strong>

                            @if ($alamat['phone'])
                                <span>{{ $alamat['phone'] }}</span>
                            @endif

                        </div>


                        <p class="address-text">{{ $alamat['address'] }}</p>


                        @if ($alamat['note'])
                            <div class="courier-note">

                                <span class="material-symbols-outlined">
                                    local_shipping
                                </span>

                                <span>
                                    Catatan kurir: {{ $alamat['note'] }}
                                </span>

                            </div>
                        @endif

                    </div>

                @else

                    {{-- Belum ada alamat: tidak ada yang ditampilkan, hanya ajakan mengisi --}}
                    <div class="address-empty">

                        <p>Belum ada alamat pengiriman.</p>

                        <button
                            type="button"
                            class="address-add-btn"
                            data-open-address-modal
                        >
                            <span class="material-symbols-outlined">
                                add_location_alt
                            </span>
                            Tambah Alamat
                        </button>

                    </div>

                @endif

            </section>

        </div>

    </div>

</div>



{{-- ============================================================= --}}
{{-- MODAL UBAH ALAMAT --}}
{{-- ============================================================= --}}
<div
    class="address-modal-overlay {{ $errors->hasAny(['address_phone', 'address', 'address_note', 'destination_id', 'destination_label']) ? 'is-open' : '' }}"
    id="addressModal"
    aria-hidden="{{ $errors->hasAny(['address_phone', 'address', 'address_note', 'destination_id', 'destination_label']) ? 'false' : 'true' }}"
>

    <div
        class="address-modal"
        role="dialog"
        aria-modal="true"
        aria-labelledby="addressModalTitle"
    >

        <div class="modal-header">

            <div>
                <h3 id="addressModalTitle">
                    {{ $hasAddress ? 'Ubah Alamat Pengiriman' : 'Tambah Alamat Pengiriman' }}
                </h3>

                <p>
                    Pastikan alamat yang Anda masukkan sudah benar.
                </p>
            </div>

        </div>


        {{-- Form alamat pengiriman (PUT pengaturan.alamat.update) --}}
<form id="form-pengaturan-alamat"
      method="POST"
      action="{{ route('pengaturan.alamat.update') }}"
      data-destination-search-url="{{ route('ongkir.tujuan') }}">
    @csrf
    @method('PUT')

    @if ($errors->hasAny(['address_phone', 'address', 'address_note', 'destination_id', 'destination_label']))
        <div class="alert alert-danger small py-2">
            <ul class="mb-0 ps-3">
                @foreach ($errors->only(['address_phone', 'address', 'address_note', 'destination_id', 'destination_label']) as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="mb-3">
        <label for="address_phone" class="form-label">No. HP Penerima</label>
        <input type="text"
               id="address_phone"
               name="address_phone"
               class="form-control"
               value="{{ old('address_phone', $user->address_phone) }}">
    </div>

    <div class="mb-3 position-relative">
        <label for="kecamatan-search" class="form-label">Kecamatan / Kota Tujuan</label>
        <input type="text"
               id="kecamatan-search"
               class="form-control"
               autocomplete="off"
               placeholder="Ketik minimal 3 huruf nama kecamatan atau kota..."
               value="{{ old('destination_label', $user->destination_label) }}">

        {{-- Nilai yang dikirim ke backend & disimpan ke tabel users --}}
        <input type="hidden"
               id="destination_id"
               name="destination_id"
               value="{{ old('destination_id', $user->destination_id) }}">

        <input type="hidden"
               id="destination_label"
               name="destination_label"
               value="{{ old('destination_label', $user->destination_label) }}">

        <small id="kecamatan-status" class="text-muted d-block mt-1">
            @if ($user->destination_id && $user->destination_label)
                Terpilih: {{ $user->destination_label }} (ID: {{ $user->destination_id }})
            @else
                Belum ada kecamatan terpilih. Ongkir memerlukan kecamatan yang valid.
            @endif
        </small>

        {{-- Daftar hasil pencarian (samakan struktur/class dengan diantar.js jika perlu) --}}
        <div id="kecamatan-results"
             class="list-group position-absolute w-100 shadow-sm bg-white"
             style="z-index: 1050; display: none; max-height: 240px; overflow-y: auto;"></div>
    </div>

    <div class="mb-3">
        <label for="address" class="form-label">Alamat Lengkap (Jalan, No. Rumah, RT/RW)</label>
        <textarea id="address"
                  name="address"
                  rows="3"
                  class="form-control">{{ old('address', $user->address) }}</textarea>
    </div>

    <div class="mb-3">
        <label for="address_note" class="form-label">Catatan Alamat (Opsional)</label>
        <input type="text"
               id="address_note"
               name="address_note"
               class="form-control"
               value="{{ old('address_note', $user->address_note) }}">
    </div>

    <button type="submit" class="btn btn-primary">Simpan Alamat</button>
</form>

    </div>

</div>

{{-- ============================================================= --}}
{{-- MODAL UBAH KATA SANDI --}}
{{-- ============================================================= --}}

<div
    class="account-modal-overlay {{ $errors->password->any() ? 'is-open' : '' }}"
    id="passwordModal"
    aria-hidden="{{ $errors->password->any() ? 'false' : 'true' }}"
>
    <div
        class="account-modal"
        role="dialog"
        aria-modal="true"
        aria-labelledby="passwordModalTitle"
    >

        <div class="account-modal-header">

            <div>
                <h3 id="passwordModalTitle">
                    Ubah Kata Sandi
                </h3>

                <p>
                    Gunakan kata sandi baru untuk menjaga keamanan akun Anda.
                </p>
            </div>

        </div>


        <form
            class="account-modal-form"
            data-password-form
            method="POST"
            action="{{ route('profile.password.update') }}"
        >

            @csrf

            <div class="account-modal-body">

                {{-- PASSWORD SAAT INI --}}
                <div class="form-group">

                    <label for="modal_current_password">
                        Kata Sandi Saat Ini
                    </label>

                    <div class="password-input">

    <input
        type="password"
        id="modal_current_password"
        name="current_password"
        placeholder="Masukkan kata sandi saat ini"
        autocomplete="current-password"
        required
    >

    <button
        type="button"
        data-password-toggle
        data-target="modal_current_password"
    >
        <span class="material-symbols-outlined">
            visibility
        </span>
    </button>

</div>

                </div>


                {{-- PASSWORD BARU --}}
                <div class="form-group">

                    <label for="modal_new_password">
                        Kata Sandi Baru
                    </label>

                    <div class="password-input">

    <input
        type="password"
        id="modal_new_password"
        name="new_password"
        placeholder="Masukkan kata sandi baru"
        autocomplete="new-password"
        minlength="8"
        required
    >

    <button
        type="button"
        data-password-toggle
        data-target="modal_new_password"
    >
        <span class="material-symbols-outlined">
            visibility
        </span>
    </button>

</div>

                    <small>
                        Gunakan minimal 8 karakter dengan kombinasi huruf dan angka.
                    </small>

                </div>


                {{-- KONFIRMASI --}}
                <div class="form-group">

                    <label for="modal_password_confirmation">
                        Konfirmasi Kata Sandi Baru
                    </label>

                    <div class="password-input">

    <input
        type="password"
        id="modal_password_confirmation"
        name="password_confirmation"
        placeholder="Ulangi kata sandi baru"
        autocomplete="new-password"
        required
    >

    <button
        type="button"
        data-password-toggle
        data-target="modal_password_confirmation"
    >
        <span class="material-symbols-outlined">
            visibility
        </span>
    </button>

</div>

                </div>


                @foreach (['current_password', 'new_password', 'password_confirmation'] as $f)
                    @if ($errors->password->has($f))
                        <small class="field-error">{{ $errors->password->first($f) }}</small>
                    @endif
                @endforeach

                <div class="password-modal-note">
                    <span class="material-symbols-outlined">
                        info
                    </span>

                    <span>
                        Setelah kata sandi diubah, gunakan kata sandi baru
                        untuk login berikutnya.
                    </span>
                </div>

            </div>


            <div class="account-modal-footer">

                <button
                    type="button"
                    class="btn-modal-cancel"
                    data-close-account-modal
                >
                    Batal
                </button>

                <button type="submit" class="account-modal-save-btn">
    Simpan Kata Sandi
</button>

            </div>

        </form>

    </div>
</div>

{{-- ============================================================= --}}
{{-- MODAL UBAH EMAIL --}}
{{-- ============================================================= --}}

<div
    class="account-modal-overlay {{ $errors->email->any() ? 'is-open' : '' }}"
    id="emailModal"
    aria-hidden="{{ $errors->email->any() ? 'false' : 'true' }}"
>
    <div
        class="account-modal"
        role="dialog"
        aria-modal="true"
        aria-labelledby="emailModalTitle"
    >

        <div class="account-modal-header">

            <div>
                <h3 id="emailModalTitle">
                    Ubah Email
                </h3>

                <p>
                    Masukkan alamat email baru yang ingin digunakan.
                </p>
            </div>

        </div>


        <form class="account-modal-form" method="POST" action="{{ route('profile.email.update') }}">

            @csrf

            <div class="account-modal-body">

                <div class="form-group">

                    <label>
                        Email Saat Ini
                    </label>

                    <input
                        type="email"
                        value="{{ $email }}"
                        disabled
                    >

                </div>


                <div class="form-group">

                    <label for="new_email">
                        Email Baru
                    </label>

                    <input
                        type="email"
                        id="new_email"
                        name="new_email"
                        value="{{ old('new_email') }}"
                        placeholder="Masukkan email baru"
                        required
                    >

                    <small>
                        Pastikan email baru masih aktif. Email ini dipakai untuk login.
                    </small>

                </div>


                <div class="form-group">

                    <label for="email_password">
                        Kata Sandi
                    </label>

                    <div class="password-input">

                        <input
                            type="password"
                            id="email_password"
                            name="email_password"
                            placeholder="Masukkan kata sandi untuk konfirmasi"
                            autocomplete="current-password"
                            required
                        >

                        <button
                            type="button"
                            data-password-toggle
                            data-target="email_password"
                        >
                            <span class="material-symbols-outlined">
                                visibility
                            </span>
                        </button>

                    </div>

                </div>


                @foreach (['new_email', 'email_password'] as $f)
                    @if ($errors->email->has($f))
                        <small class="field-error">{{ $errors->email->first($f) }}</small>
                    @endif
                @endforeach

                <div class="account-modal-note">
                    <span class="material-symbols-outlined">
                        mail
                    </span>

                    <span>
                        Setelah email diubah, gunakan email baru untuk login berikutnya.
                    </span>
                </div>

            </div>


            <div class="account-modal-footer">

                <button
                    type="button"
                    class="btn-modal-cancel"
                    data-close-account-modal
                >
                    Batal
                </button>

                <button type="submit" class="account-modal-save-btn">
    Simpan Email
</button>
            </div>

        </form>

    </div>
</div>

{{-- ============================================================= --}}
{{-- MODAL UBAH NOMOR TELEPON --}}
{{-- ============================================================= --}}

<div
    class="account-modal-overlay {{ $errors->phone->any() ? 'is-open' : '' }}"
    id="phoneModal"
    aria-hidden="{{ $errors->phone->any() ? 'false' : 'true' }}"
>
    <div
        class="account-modal"
        role="dialog"
        aria-modal="true"
        aria-labelledby="phoneModalTitle"
    >

        <div class="account-modal-header">

            <div>
                <h3 id="phoneModalTitle">
                    Ubah Nomor Telepon
                </h3>

                <p>
                    Masukkan nomor telepon baru yang ingin digunakan.
                </p>
            </div>

        </div>


        <form class="account-modal-form" method="POST" action="{{ route('profile.phone.update') }}">

            @csrf

            <div class="account-modal-body">

                <div class="form-group">

                    <label>
                        Nomor Telepon Saat Ini
                    </label>

                    <input
                        type="text"
                        value="{{ $telepon }}"
                        placeholder="Belum diisi"
                        disabled
                    >

                </div>


                <div class="form-group">

                    <label for="new_phone">
                        Nomor Telepon Baru
                    </label>

                    <input
                        type="tel"
                        id="new_phone"
                        name="new_phone"
                        value="{{ old('new_phone') }}"
                        placeholder="Contoh: 081234567890"
                        maxlength="20"
                        required
                    >

                    <small>
                        Gunakan nomor telepon yang aktif.
                    </small>

                </div>


                @if ($errors->phone->has('new_phone'))
                    <small class="field-error">{{ $errors->phone->first('new_phone') }}</small>
                @endif

                <div class="account-modal-note">
                    <span class="material-symbols-outlined">
                        phone
                    </span>

                    <span>
                        Nomor ini juga dipakai sebagai kontak saat pesanan diproses.
                    </span>
                </div>

            </div>


            <div class="account-modal-footer">

                <button
                    type="button"
                    class="btn-modal-cancel"
                    data-close-account-modal
                >
                    Batal
                </button>

                <button type="submit" class="account-modal-save-btn">
    Simpan Nomor
</button>

            </div>

        </form>

    </div>
</div>


@push('scripts')
    <script src="{{ asset('js/pengaturan.js') }}"></script>
@endpush

@endsection