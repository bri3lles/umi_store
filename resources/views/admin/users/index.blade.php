@extends('admin.layouts.app')

@section('title', __('users.index.title'))

@push('styles')
    {{-- Font sama seperti desain Kelola User: Red Hat Text & Instrument Sans --}}
    <link href="https://fonts.googleapis.com/css2?family=Instrument+Sans:wght@400;500;600;700&family=Red+Hat+Text:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/admin/users.css') }}">
@endpush

@section('content')
<div class="users-page">

{{-- Judul halaman --}}
<header class="users-page__head">
    <h1 class="users-page__title">Kelola User</h1>
    <p class="users-page__subtitle">
        Daftar akun yang terdaftar di Umi Store. Anda dapat melihat detail, mengubah role, atau menghapus user.
    </p>
</header>

<section class="users-card" aria-label="Daftar akun pengguna">

    {{-- Pencarian & filter --}}
    <form method="GET" action="{{ route('admin.users.index') }}" class="users-toolbar" role="search">

        <label class="users-search">
            <x-admin.icon name="search" :size="20" />
            <input
                type="search"
                name="q"
                value="{{ request('q') }}"
                placeholder="Cari nama atau email..."
                aria-label="Cari nama atau email"
                autocomplete="off"
                data-users-search
            >
        </label>

        <div class="users-toolbar__filters">
            <select name="role" class="users-filter" aria-label="Filter berdasarkan role" data-autosubmit>
                <option value="">Semua Role</option>
                @foreach ($roles as $value => $label)
                    <option value="{{ $value }}" @selected(request('role') === $value)>{{ $label }}</option>
                @endforeach
            </select>

            <a href="{{ route('admin.users.index') }}" class="users-reset">
                <x-admin.icon name="return" :size="18" />
                <span>Reset Filter</span>
            </a>
        </div>
    </form>

    {{-- Tabel user --}}
    <div class="users-table-wrap">
        <table class="users-table">
            <thead>
                <tr>
                    <th scope="col">No</th>
                    <th scope="col">Nama</th>
                    <th scope="col">Email</th>
                    <th scope="col">Peran</th>
                    <th scope="col">Tanggal Daftar</th>
                    <th scope="col" class="users-table__actions">Aksi</th>
                </tr>
            </thead>

            <tbody>
                @forelse ($users as $user)
                    @php $isAdmin = $user->role === 'admin'; @endphp

                    <tr>
                        <td class="users-muted users-num">{{ $users->firstItem() + $loop->index }}</td>

                        <td>
                            <div class="users-name-cell">
                                <x-admin.avatar
                                    :name="$user->name"
                                    :photo="$user->foto_profil && is_file(public_path($user->foto_profil))
                                        ? asset($user->foto_profil)
                                        : null"
                                    :size="32"
                                    :class="$isAdmin ? 'users-avatar users-avatar--admin' : 'users-avatar'"
                                />
                                <a href="{{ route('admin.users.show', $user->id) }}" class="users-name">{{ $user->name }}</a>
                            </div>
                        </td>

                        <td class="users-muted">{{ $user->email }}</td>

                        <td>
                            <span class="users-role-badge users-role-badge--{{ $user->role }}">
                                {{ $roles[$user->role] ?? $user->role }}
                            </span>
                        </td>

                        <td class="users-muted users-num">
                            {{ optional($user->created_at)->locale(app()->getLocale())->translatedFormat('d M Y') }}
                        </td>

                        <td class="users-table__actions">
                            <div class="users-row-actions">
                                <a href="{{ route('admin.users.show', $user->id) }}"
                                   class="users-icon-btn"
                                   title="Lihat detail"
                                   aria-label="Lihat detail {{ $user->name }}">
                                    <x-admin.icon name="eye" :size="18" />
                                </a>

                                <button type="button"
                                        class="users-icon-btn"
                                        title="Ubah role"
                                        aria-label="Ubah role {{ $user->name }}"
                                        data-modal-open="role"
                                        data-action="{{ route('admin.users.role', $user->id) }}"
                                        data-name="{{ $user->name }}"
                                        data-role="{{ $user->role }}">
                                    <x-admin.icon name="user-cog" :size="18" />
                                </button>

                                <button type="button"
                                        class="users-icon-btn users-icon-btn--danger"
                                        title="Hapus user"
                                        aria-label="Hapus {{ $user->name }}"
                                        data-modal-open="delete"
                                        data-action="{{ route('admin.users.destroy', $user->id) }}"
                                        data-name="{{ $user->name }}">
                                    <x-admin.icon name="trash" :size="18" />
                                </button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="users-empty">Tidak ada data yang cocok</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Footer: info jumlah data + pagination --}}
    <x-admin.pagination :paginator="$users" />
</section>
</div>

{{-- Modal yang sudah ada --}}
@include('admin.users._delete-modal')
@include('admin.users._role-modal')
@endsection

@push('scripts')
<script>
    // Pencarian otomatis saat mengetik (jeda 400 ms), sama seperti desain.
    (() => {
        const input = document.querySelector('[data-users-search]');
        if (!input) return;
        let timer;
        input.addEventListener('input', () => {
            clearTimeout(timer);
            timer = setTimeout(() => input.form.submit(), 400);
        });
        // Kursor kembali ke akhir teks setelah halaman dimuat ulang.
        if (input.value) {
            input.focus();
            input.setSelectionRange(input.value.length, input.value.length);
        }
    })();
</script>
@endpush