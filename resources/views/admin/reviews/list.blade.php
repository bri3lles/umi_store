@extends('admin.layouts.app')

@section('title', 'Kelola Rating & Ulasan')

@push('styles')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Instrument+Sans:wght@400;500;600;700&family=Red+Hat+Text:wght@500;600;700&display=swap" rel="stylesheet">
@endpush

@section('content')
<div class="rv-page ui-page">

    <header class="ui-head">
        <h1>Kelola Rating &amp; Ulasan</h1>
        <p>Pantau penilaian pembeli, balas ulasan dengan cepat, dan tindak lanjuti komentar yang dilaporkan.</p>
    </header>

    @if ($errors->any())
        <div class="alert alert--danger" role="alert">{{ $errors->first() }}</div>
    @endif

    {{-- Ringkasan rating --}}
    <section class="ui-card rv-summary" aria-label="Ringkasan rating toko">
        <div class="rv-score">
            <span class="rv-score__num">{{ number_format($summary['avg'], 1) }}</span>
            <div class="rv-score__side">
                <x-admin.stars :rating="round($summary['avg'])" :size="17" />
                <div class="rv-score__meta">
                    <span>{{ $summary['total'] }} ulasan</span>
                    @if ($summary['total'])
                        <span class="ui-pill ui-pill--success">{{ $summary['positive'] }}% Positif</span>
                    @endif
                </div>
            </div>
        </div>
        <div class="rv-dist">
            @foreach ($summary['stars'] as $row)
                @php $pct = $summary['total'] ? round($row['count'] / $summary['total'] * 100) : 0; @endphp
                <div class="rv-dist__row">
                    <span class="rv-dist__label">{{ $row['star'] }}★</span>
                    <span class="rv-dist__bar"><span style="width: {{ $pct }}%"></span></span>
                    <span class="rv-dist__count">{{ $row['count'] }}</span>
                </div>
            @endforeach
        </div>
    </section>

    {{-- Pencarian & filter --}}
    <form method="GET" action="{{ route('admin.reviews.index') }}" class="ui-card rv-filter" role="search" aria-label="Pencarian dan filter ulasan">
        <label class="rv-search">
            <x-admin.icon name="search" :size="18" />
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari produk, pembeli, atau komentar..." aria-label="Cari produk, pembeli, atau komentar">
        </label>

        <select name="tab" class="rv-select" aria-label="Filter status ulasan" data-rv-autosubmit>
            @foreach ($tabs as $key => $label)
                <option value="{{ $key }}" @selected($tab === $key)>{{ $label }} ({{ $counts[$key] }})</option>
            @endforeach
        </select>

        <select name="rating" class="rv-select" aria-label="Filter rating bintang" data-rv-autosubmit>
            <option value="">Semua Bintang</option>
            @foreach ([5, 4, 3, 2, 1] as $star)
                <option value="{{ $star }}" @selected((string) request('rating') === (string) $star)>{{ $star }} Bintang</option>
            @endforeach
        </select>

        <a href="{{ route('admin.reviews.index') }}" class="ui-btn">Reset</a>
    </form>

    {{-- Daftar ulasan: satu card per ulasan --}}
    <section class="rv-list" aria-label="Daftar ulasan pembeli">
        @forelse ($paged as $r)
            @php $composerOpen = (string) old('_review') === (string) $r['id'] && $errors->has('message'); @endphp
            <article class="ui-card rv-item {{ $r['hidden'] ? 'is-hidden-review' : '' }}" data-rv-card>

                <div class="rv-item__head">
                    <div class="rv-who">
                        <x-admin.avatar :name="$r['customer']" :size="32" />
                        <div class="rv-who__info">
                            <b>{{ $r['customer'] }}</b>
                            <x-admin.stars :rating="$r['rating']" :size="15" />
                            <span class="rv-muted">{{ $r['time'] }}</span>
                        </div>
                    </div>

                    <div class="rv-actions">
                        @if ($r['reported'])<span class="ui-pill ui-pill--danger">Dilaporkan</span>@endif
                        @if ($r['hidden'])<span class="ui-pill ui-pill--muted">Disembunyikan</span>@endif
                        <span class="ui-pill {{ $r['reply'] ? 'ui-pill--success' : 'ui-pill--warning' }}">{{ $r['reply'] ? 'Sudah Dibalas' : 'Belum Dibalas' }}</span>

                        <button type="button" class="ui-btn ui-btn--sm {{ $r['reply'] ? '' : 'ui-btn--primary' }}" data-rv-reply aria-expanded="{{ $composerOpen ? 'true' : 'false' }}">{{ $r['reply'] ? 'Edit' : 'Balas' }}</button>

                        <form method="POST" action="{{ $r['visibility_url'] }}" class="rv-inline-form">
                            @csrf
                            <button type="submit" class="ui-icon-btn" title="{{ $r['hidden'] ? 'Tampilkan ulasan' : 'Sembunyikan ulasan' }}" aria-label="{{ $r['hidden'] ? 'Tampilkan ulasan' : 'Sembunyikan ulasan' }}">
                                <x-admin.icon :name="$r['hidden'] ? 'eye' : 'eye-off'" :size="17" />
                            </button>
                        </form>

                        <button type="button" class="ui-icon-btn ui-icon-btn--danger" title="Hapus ulasan" aria-label="Hapus ulasan {{ $r['customer'] }}"
                                data-rv-delete data-url="{{ $r['delete_url'] }}" data-customer="{{ $r['customer'] }}" data-product="{{ $r['product'] }}">
                            <x-admin.icon name="trash" :size="17" />
                        </button>
                    </div>
                </div>

                <div class="rv-item__body">
                    <div class="rv-prod">
                        @if ($r['image'])
                            <img src="{{ $r['image'] }}" alt="{{ $r['product'] }}" class="rv-prod__img" loading="lazy">
                        @else
                            <x-admin.product-thumb :color="$r['color']" :size="48" />
                        @endif
                        <div class="rv-prod__info">
                            @if ($r['product_url'])
                                <a href="{{ $r['product_url'] }}" class="rv-prod__name">{{ $r['product'] }}</a>
                            @else
                                <span class="rv-prod__name">{{ $r['product'] }}</span>
                            @endif
                            <span class="rv-muted">{{ $r['variant'] }} • {{ $r['order'] }}</span>
                        </div>
                    </div>

                    <div class="rv-content">
                        <div class="rv-comment">
                            <p>{{ $r['comment'] !== '' ? $r['comment'] : 'Pembeli tidak menulis komentar.' }}</p>
                            @if (count($r['photos']))
                                <div class="rv-photos">
                                    @foreach ($r['photos'] as $photo)
                                        <img src="{{ $photo }}" alt="Foto ulasan pembeli" loading="lazy">
                                    @endforeach
                                </div>
                            @endif
                        </div>

                        @if ($r['reply'])
                            <div class="rv-reply">
                                <span>Balasan Umi Store</span>
                                <p>{{ $r['reply'] }}</p>
                            </div>
                        @endif

                        {{-- Form balasan (muncul saat tombol Balas/Edit ditekan) --}}
                        <form method="POST" action="{{ $r['reply_url'] }}" class="rv-composer" data-rv-composer @unless ($composerOpen) hidden @endunless>
                            @csrf
                            <input type="hidden" name="_review" value="{{ $r['id'] }}">
                            <label for="rv-msg-{{ $r['id'] }}">Tulis Balasan Toko</label>
                            <textarea id="rv-msg-{{ $r['id'] }}" name="message" rows="2" maxlength="500" required placeholder="Tulis balasan ramah untuk pembeli...">{{ $composerOpen ? old('message') : $r['reply'] }}</textarea>
                            <div class="rv-composer__actions">
                                <button type="button" class="ui-btn ui-btn--sm" data-rv-cancel>Batal</button>
                                <button type="submit" class="ui-btn ui-btn--sm ui-btn--primary">Kirim Balasan</button>
                            </div>
                        </form>
                    </div>
                </div>
            </article>
        @empty
            <div class="ui-card rv-empty">Tidak ada ulasan yang cocok. Ubah kata kunci atau filter.</div>
        @endforelse

        <x-admin.pagination :paginator="$paged" />
    </section>

    {{-- Modal hapus --}}
    <div class="modal" data-modal="delete" role="dialog" aria-modal="true" aria-labelledby="del-title">
        <div class="modal__dialog">
            <div class="modal__icon"><x-admin.icon name="alert" :size="22" /></div>
            <h2 class="modal__title" id="del-title">Hapus ulasan?</h2>
            <p class="modal__text">Ulasan dari <strong data-del-customer></strong> untuk <strong data-del-product></strong> akan dihapus permanen dan tidak dapat dikembalikan.</p>
            <div class="modal__actions">
                <button type="button" class="btn btn--secondary" data-modal-close>Batal</button>
                <form method="POST" action="#" data-del-form>@csrf @method('DELETE')<button type="submit" class="btn btn--danger">Hapus</button></form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
    <script src="{{ asset('js/admin/reviews.js') }}" defer></script>
@endpush
