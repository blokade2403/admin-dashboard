@extends('layouts.admin')

@section('title', 'Validasi Usulan Belanja')
@section('breadcrumb', 'Proses / Usulan Belanja / Validasi')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/rkbu-management.css') }}">
    <link rel="stylesheet" href="{{ asset('css/usulan-belanja-validasi.css') }}{{ is_file(public_path('css/usulan-belanja-validasi.css')) ? '?v=' . filemtime(public_path('css/usulan-belanja-validasi.css')) : '' }}">
@endpush

@section('content')
    <main class="rkbu-management ub-modern-validasi">
        {{-- Segmented Tab Navigation --}}
        <nav class="ubv-tabs" aria-label="Navigasi Usulan Belanja">
            <a href="{{ route('usulan-belanja.index') }}">Daftar Usulan</a>
            <a class="is-current" href="{{ route('usulan-belanja.validasi.index') }}">Validasi</a>
        </nav>

        {{-- Hero Header Card --}}
        <header class="ubv-hero">
            <div class="ubv-hero-left">
                <div class="ubv-hero-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
                </div>
                <div>
                    <h1>Validasi Usulan Belanja</h1>
                    <p>Periksa usulan yang menunggu keputusan Anda. Persetujuan akan meneruskan usulan ke validator berikutnya.</p>
                </div>
            </div>
            <div class="ubv-counter-box" aria-label="Jumlah usulan menunggu validasi">
                <div class="ubv-counter-copy">
                    <small>Menunggu</small>
                    <span>Keputusan Anda</span>
                </div>
                <div class="ubv-counter-num">{{ number_format($usulans->total(), 0, ',', '.') }}</div>
            </div>
        </header>

        @if (session('success'))<div class="rm-alert success" role="status" style="margin-bottom:18px">{{ session('success') }}</div>@endif
        @if (session('error'))<div class="rm-alert error" role="alert" style="margin-bottom:18px">{{ session('error') }}</div>@endif
        @if ($errors->any())<div class="rm-alert error" role="alert" style="margin-bottom:18px">{{ $errors->first() }}</div>@endif

        {{-- Filter Card --}}
        <section class="ubv-filter-card" aria-label="Filter validasi usulan belanja">
            <form method="get" action="{{ route('usulan-belanja.validasi.index') }}" class="ubv-filter-grid">
                <label class="ubv-filter-field ubv-filter-kat">
                    <span>Jenis Kategori</span>
                    <select name="jenis_kategori_rkbu_id">
                        <option value="">Semua jenis kategori</option>
                        @foreach ($jenisKategoriRkbus as $jenis)
                            <option value="{{ $jenis->id_jenis_kategori_rkbu }}" @selected(request('jenis_kategori_rkbu_id') === $jenis->id_jenis_kategori_rkbu)>{{ $jenis->nama_jenis_kategori_rkbu }}</option>
                        @endforeach
                    </select>
                </label>

                <label class="ubv-filter-field ubv-filter-sub">
                    <span>Subkategori</span>
                    <select name="sub_kategori_rkbu_id">
                        <option value="">Semua subkategori</option>
                        @foreach ($subKategoriRkbus as $subkategori)
                            <option value="{{ $subkategori->id_sub_kategori_rkbu }}" @selected(request('sub_kategori_rkbu_id') === $subkategori->id_sub_kategori_rkbu)>{{ $subkategori->nama_sub_kategori_rkbu }}</option>
                        @endforeach
                    </select>
                </label>

                <label class="ubv-filter-field ubv-filter-user">
                    <span>Pengusul</span>
                    <select name="pengusul_id">
                        <option value="">Semua pengusul</option>
                        @foreach ($pengusuls as $pengusul)
                            <option value="{{ $pengusul->user_id }}" @selected(request('pengusul_id') === $pengusul->user_id)>{{ $pengusul->nama_pengusul ?: ($pengusul->pengusul?->nama ?? 'Pengusul') }}</option>
                        @endforeach
                    </select>
                </label>

                <div class="ubv-filter-actions">
                    <button type="submit" class="ubv-btn-filter">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/></svg>
                        <span>Filter</span>
                    </button>
                    <a href="{{ route('usulan-belanja.validasi.index') }}" class="ubv-btn-reset">Reset</a>
                </div>
            </form>
        </section>

        {{-- Card-Based Validation List --}}
        <section class="ubv-list" aria-label="Daftar usulan menunggu validasi">
            @forelse ($usulans as $usulan)
                @php($subcategory = $usulan->rkbu?->subKategoriRkbu)
                <article class="ubv-card">
                    <div class="ubv-card-grid">
                        {{-- Left Info Section --}}
                        <div class="ubv-info">
                            <div class="ubv-info-top">
                                <span class="ubv-index">{{ $usulans->firstItem() + $loop->index }}</span>
                                <div class="ubv-title-group">
                                    <div class="ubv-title-line">
                                        <a href="{{ route('usulan-belanja.show', $usulan->id) }}">{{ $usulan->no_usulan_belanja }}</a>
                                        <span class="ubv-waiting-pill">
                                            <i aria-hidden="true"></i>
                                            Menunggu Validasi
                                        </span>
                                    </div>
                                    <p class="ubv-subcat-line">
                                        @if ($subcategory?->kode_sub_kategori_rkbu)
                                            <strong>{{ $subcategory->kode_sub_kategori_rkbu }}</strong> &bull;
                                        @endif
                                        {{ $subcategory?->nama_sub_kategori_rkbu ?? 'Subkategori RKBU' }}
                                    </p>
                                </div>
                            </div>

                            <div class="ubv-meta-grid">
                                <div class="ubv-meta">
                                    <small>Pengusul</small>
                                    <div class="ubv-meta-val">
                                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                                        <span class="truncate">{{ $usulan->nama_pengusul ?: ($usulan->pengusul?->nama ?? 'Pengusul') }}</span>
                                    </div>
                                </div>
                                <div class="ubv-meta">
                                    <small>Sumber Dana</small>
                                    <div class="ubv-meta-val">
                                        <span class="ubv-fund-badge">{{ $usulan->sumberDana?->nama_sumber_dana ?? 'Belum ditentukan' }}</span>
                                    </div>
                                </div>
                                <div class="ubv-meta is-total">
                                    <small>Total Usulan</small>
                                    <div class="ubv-meta-val">Rp {{ number_format((float) $usulan->total_nominal, 0, ',', '.') }}</div>
                                </div>
                            </div>
                        </div>

                        {{-- Right Decision Panel --}}
                        <form class="ubv-decision-form" method="post" action="{{ route('usulan-belanja.validasi.proses', $usulan->id) }}" data-decision-form>
                            @csrf
                            <input type="hidden" name="aksi" value="approved" data-decision-input>

                            <div>
                                <span class="ubv-decision-label">Pilih Keputusan</span>
                                <div class="ubv-decision-group" role="group" aria-label="Keputusan untuk {{ $usulan->no_usulan_belanja }}">
                                    <button type="button" class="ubv-choice-btn is-active" data-choice="approved" aria-pressed="true">
                                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
                                        <span>Setujui</span>
                                    </button>
                                    <button type="button" class="ubv-choice-btn" data-choice="revision" aria-pressed="false">
                                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/></svg>
                                        <span>Revisi</span>
                                    </button>
                                    <button type="button" class="ubv-choice-btn" data-choice="rejected" aria-pressed="false">
                                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
                                        <span>Tolak</span>
                                    </button>
                                </div>
                            </div>

                            <div>
                                <div class="ubv-note-head">
                                    <label for="note-{{ $usulan->id }}">Catatan Validasi</label>
                                    <span class="ubv-note-hint" data-note-hint>Opsional untuk persetujuan</span>
                                </div>
                                <textarea id="note-{{ $usulan->id }}" name="catatan" maxlength="5000" placeholder="Tuliskan catatan atau alasan keputusan..." data-note-input></textarea>
                            </div>

                            <button type="submit" class="ubv-btn-save">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><path d="M17 21v-8H7v8M7 3v5h8"/></svg>
                                <span>Simpan Keputusan</span>
                            </button>
                        </form>
                    </div>
                </article>
            @empty
                <div class="ubv-empty">
                    <div class="ubv-empty-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24"><polyline points="22 12 16 12 14 15 10 15 8 12 2 12"/><path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/></svg>
                    </div>
                    <h3>Tidak ada usulan yang menunggu validasi</h3>
                    <p>Coba ubah atau reset filter untuk melihat usulan lainnya.</p>
                </div>
            @endforelse
        </section>

        {{-- Footer Info & Pagination --}}
        <footer class="ubv-footer">
            <span>Menampilkan {{ $usulans->firstItem() ?? 0 }}–{{ $usulans->lastItem() ?? 0 }} dari {{ number_format($usulans->total(), 0, ',', '.') }} usulan</span>
            {{ $usulans->links() }}
        </footer>
    </main>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-decision-form]').forEach((form) => {
        const input = form.querySelector('[data-decision-input]');
        const buttons = form.querySelectorAll('[data-choice]');
        const note = form.querySelector('[data-note-input]');
        const hint = form.querySelector('[data-note-hint]');

        const sync = (choice) => {
            if (input) input.value = choice;
            buttons.forEach((btn) => {
                const active = btn.dataset.choice === choice;
                btn.classList.toggle('is-active', active);
                btn.setAttribute('aria-pressed', active ? 'true' : 'false');
            });
            const required = choice === 'revision' || choice === 'rejected';
            if (note) {
                note.required = required;
                note.setCustomValidity('');
            }
            if (hint) {
                hint.textContent = required ? 'Wajib diisi' : 'Opsional untuk persetujuan';
                hint.classList.toggle('is-required', required);
            }
        };

        buttons.forEach((btn) => {
            btn.addEventListener('click', () => sync(btn.dataset.choice));
        });

        note?.addEventListener('input', () => note.setCustomValidity(''));

        form.addEventListener('submit', (event) => {
            const choice = input?.value || 'approved';
            if ((choice === 'revision' || choice === 'rejected') && !note?.value.trim()) {
                event.preventDefault();
                note?.setCustomValidity('Catatan wajib diisi untuk keputusan Revisi atau Penolakan.');
                note?.focus();
                note?.reportValidity();
            }
        });

        sync(input?.value || 'approved');
    });
});
</script>
@endpush
