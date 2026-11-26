@extends('admin.layouts.app')

@section('title', __('users.show.title'))

@push('styles')
    <link href="https://fonts.googleapis.com/css2?family=Instrument+Sans:wght@400;500;600;700&family=Red+Hat+Text:wght@500;600;700&family=Spline+Sans+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/admin/users.css') }}">
@endpush

@section('content')
@php
    $isCustomer = $user->role === 'customer';
    $ordersLabel = $isCustomer
        ? __('users.show.orders_count', ['count' => $ordersCount])
        : __('users.show.not_applicable');
    $dateFormat = __('users.show.date_format');
    $avatarPhoto = $user->foto_profil && is_file(public_path($user->foto_profil))
        ? asset($user->foto_profil)
        : null;
@endphp

<div class="users-page users-detail">

    {{-- Judul halaman + tombol aksi --}}
    <header class="users-detail__head">
        <div class="users-page__head">
            <h1 class="users-page__title">{{ __('users.show.title') }}</h1>
            <p class="users-page__subtitle">{{ __('users.show.subtitle') }}</p>
        </div>

        <div class="users-detail__actions">
            <a href="{{ route('admin.users.index') }}" class="users-btn users-btn--secondary">
                <x-admin.icon name="arrow-left" :size="16" />
                <span>{{ __('users.show.back') }}</span>
            </a>

            <button type="button" class="users-btn users-btn--primary"
                    data-modal-open="role"
                    data-action="{{ route('admin.users.role', $user->id) }}"
                    data-name="{{ $user->name }}"
                    data-role="{{ $user->role }}">
                <x-admin.icon name="user-cog" :size="16" />
                <span>{{ __('users.show.edit_role') }}</span>
            </button>

            <button type="button" class="users-btn users-btn--danger"
                    data-modal-open="delete"
                    data-action="{{ route('admin.users.destroy', $user->id) }}"
                    data-name="{{ $user->name }}">
                <x-admin.icon name="trash" :size="16" />
                <span>{{ __('users.show.delete') }}</span>
            </button>
        </div>
    </header>

    {{-- Kartu ringkasan profil --}}
    <section class="users-panel users-hero" aria-label="Ringkasan profil pengguna">
        <div class="users-hero__who">
            <x-admin.avatar
                :name="$user->name"
                :photo="$avatarPhoto"
                :size="64"
                class="users-avatar users-avatar--hero"
            />

            <div class="users-hero__text">
                <div class="users-hero__title">
                    <h2 class="users-hero__name">{{ $user->name }}</h2>
                    <span class="users-role-badge users-role-badge--{{ $user->role }}">
                        {{ $roles[$user->role] ?? $user->role }}
                    </span>
                </div>
                <p class="users-hero__email">{{ $user->email }}</p>
            </div>
        </div>

        <div class="users-hero__metrics">
            <div class="users-metric">
                <span class="users-metric__label">{{ __('users.show.field_user_id') }}</span>
                <span class="users-metric__value users-mono">#{{ str_pad($user->id, 4, '0', STR_PAD_LEFT) }}</span>
            </div>
            <div class="users-metric">
                <span class="users-metric__label">{{ __('users.show.field_total_orders') }}</span>
                <span class="users-metric__value users-metric__value--primary">{{ $ordersLabel }}</span>
            </div>
            <div class="users-metric">
                <span class="users-metric__label">Terdaftar</span>
                <span class="users-metric__value users-metric__value--body">
                    {{ $user->created_at->locale(app()->getLocale())->translatedFormat('d M Y') }}
                </span>
            </div>
        </div>
    </section>

    {{-- Dua kolom: Informasi Akun & Alamat/Aktivitas --}}
    <div class="users-detail__grid">

        <section class="users-panel users-detail__info" aria-labelledby="section-account-info">
            <header class="users-panel__head">
                <h2 id="section-account-info">{{ __('users.show.account_info_title') }}</h2>
            </header>

            <dl class="users-dl">
                <div>
                    <dt>{{ __('users.show.field_name') }}</dt>
                    <dd class="users-dl__strong">{{ $user->name }}</dd>
                </div>
                <div>
                    <dt>{{ __('users.show.field_email') }}</dt>
                    <dd class="users-dl__break">{{ $user->email }}</dd>
                </div>
                <div>
                    <dt>{{ __('users.show.field_phone') }}</dt>
                    <dd class="users-mono">{{ $user->phone ?: '—' }}</dd>
                </div>
                <div>
                    <dt>{{ __('users.show.field_role') }}</dt>
                    <dd class="users-dl__strong">{{ $roles[$user->role] ?? $user->role }}</dd>
                </div>
                <div>
                    <dt>{{ __('users.show.field_user_id') }}</dt>
                    <dd class="users-mono">#{{ str_pad($user->id, 4, '0', STR_PAD_LEFT) }}</dd>
                </div>
                <div>
                    <dt>{{ __('users.show.field_created_at') }}</dt>
                    <dd>{{ $user->created_at->locale(app()->getLocale())->translatedFormat($dateFormat) }}</dd>
                </div>
            </dl>
        </section>

        <section class="users-panel users-detail__side" aria-labelledby="section-address-orders">
            <header class="users-panel__head">
                <h2 id="section-address-orders">Alamat &amp; Aktivitas</h2>
            </header>

            <div class="users-box">
                <div class="users-box__title">
                    <x-admin.icon name="map-pin" :size="16" />
                    <span>Alamat Utama</span>
                </div>

                @if ($user->hasAddress())
                    <p class="users-box__text">{{ $user->address }}</p>
                    @if ($user->address_phone)
                        <p class="users-box__sub users-mono">{{ $user->address_phone }}</p>
                    @endif
                    @if ($user->address_note)
                        <p class="users-box__sub">{{ $user->address_note }}</p>
                    @endif
                @else
                    <p class="users-box__sub">{{ __('users.show.no_address') }}</p>
                @endif
            </div>

            <div class="users-box users-box--row">
                <div class="users-box__left">
                    <span class="users-box__icon"><x-admin.icon name="bag" :size="18" /></span>
                    <div class="users-box__stack">
                        <span class="users-metric__label">{{ __('users.show.field_total_orders') }}</span>
                        <span class="users-box__strong">{{ $ordersLabel }}</span>
                    </div>
                </div>

                @if ($isCustomer && Route::has('admin.orders.index'))
                    <a href="{{ route('admin.orders.index') }}" class="users-link">Lihat Pesanan</a>
                @endif
            </div>
        </section>
    </div>
</div>

@include('admin.users._delete-modal')
@include('admin.users._role-modal')
@endsection