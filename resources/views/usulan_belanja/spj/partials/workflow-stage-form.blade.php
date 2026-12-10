@php
    $workflowStages = collect($workflowChecklist ?? []);
    $activeWorkflowId = $workflowStep->id ?? null;
    $nextWorkflowStage = ($step ?? null) === 'input_pesanan'
        ? $workflowStages->first()
        : $workflowStages->first(fn ($stage) => (int) ($stage['order'] ?? 0) > (int) ($workflowStep->step_order ?? 0));
    $nextWorkflowName = $nextWorkflowStage['name'] ?? null;
    $activeWorkflowIndex = $workflowStages->search(fn ($stage) => (string) ($stage['id'] ?? '') === (string) $activeWorkflowId);
    $workflowDisplayOrder = ($step ?? null) === 'input_pesanan'
        ? 1
        : ($activeWorkflowIndex === false ? 2 : $activeWorkflowIndex + 2);
    $pesananIsComplete = filled($spj->no_surat_pesanan);
    $pengusulName = $spj->usulanBelanja?->nama_pengusul ?? $spj->usulanBelanja?->pengusul?->nama ?? '—';
@endphp
<section class="spjd-workflow-intro" aria-labelledby="spjd-workflow-title">
    <div class="spjd-workflow-heading">
        <span class="spjd-workflow-symbol" aria-hidden="true">⌘</span>
        <div><h2 id="spjd-workflow-title">Rangkaian Tahap SPJ</h2><p>Status tiap tahap, formulir, dokumen, dan riwayat proses pengadaan.</p></div>
        <span class="spjd-workflow-context">Subkategori: <b>{{ $spj->usulanBelanja?->rkbu?->subKategoriRkbu?->nama_sub_kategori_rkbu ?? '—' }}</b></span>
        <span class="spjd-workflow-context">Pengusul: <b>{{ $pengusulName }}</b></span>
    </div>
    <div class="spjd-workflow-timeline">
        <article class="spjd-workflow-stage {{ $pesananIsComplete ? 'is-done' : 'is-active' }}">
            <span class="spjd-workflow-number">1</span>
            <div><strong>Input Surat Pesanan</strong><small>{{ $pesananIsComplete ? 'Selesai' : 'Tahap berjalan' }}</small></div>
        </article>
        @forelse($workflowStages as $index => $stage)
            @php($isActiveStage = !($stage['done'] ?? false) && (string) ($stage['id'] ?? '') === (string) $activeWorkflowId)
            <article class="spjd-workflow-stage {{ ($stage['done'] ?? false) ? 'is-done' : ($isActiveStage ? 'is-active' : '') }}">
                <span class="spjd-workflow-number">{{ $index + 2 }}</span>
                <div><strong>{{ $stage['name'] ?? 'Tahapan Pengadaan' }}</strong><small>{{ ($stage['done'] ?? false) ? 'Selesai' : ($isActiveStage ? 'Tahap berjalan' : 'Menunggu') }}</small></div>
            </article>
        @empty
            <p class="spjd-workflow-empty">Workflow Pengadaan untuk SPJ ini belum memiliki tahapan aktif.</p>
        @endforelse
    </div>
    @if(($step ?? null) === 'selesai')
        <div class="spjd-workflow-done">Seluruh tahapan workflow pengadaan untuk SPJ ini telah selesai.</div>
    @else
        <div class="spjd-workflow-active">
            <div class="spjd-workflow-active-icon" aria-hidden="true">✎</div>
            <div><small>ALUR PENGADAAN DAN VALIDASI · TAHAP {{ $workflowDisplayOrder }} ({{ ($step ?? null) === 'input_pesanan' ? 'Admin Pengadaan' : ($workflowStepName ?? 'Tahap Pengadaan') }})</small><h3>{{ $steps[$step] ?? 'Validasi sesuai Workflow Pengadaan' }}</h3><p>Setiap tahap dan dokumen ditampilkan terpisah agar mudah ditinjau dan divalidasi.</p></div>
            @if($nextWorkflowName)<span class="spjd-workflow-next">Tahap berikutnya: <b>{{ $nextWorkflowName }}</b></span>@endif
        </div>

        @if(($step ?? null) === 'input_pesanan' && ($canPesanan ?? false))
            <form class="spjd-form spjd-stage-form" method="post" action="{{ route('usulan-belanja.pengadaan.pesanan', $spj->id) }}" data-rkbu-confirm data-confirm-title="Simpan surat pesanan?" data-confirm-text="Data surat pesanan akan diteruskan ke tahap workflow berikutnya.">
                @csrf<h3>Input Surat Pesanan</h3>
                <div class="spjd-fields">
                    <label><span>Nomor Surat Pesanan <b>*</b></span><input name="no_surat_pesanan" maxlength="255" value="{{ old('no_surat_pesanan', $spj->no_surat_pesanan) }}" placeholder="Contoh: 027/SP-BLUD/III/2026" required></label>
                    <label><span>Tanggal Surat Pesanan <b>*</b></span><input type="date" name="tgl_surat_pesanan" value="{{ old('tgl_surat_pesanan', $spj->tgl_surat_pesanan) }}" required></label>
                    <label><span>Batas Waktu Pekerjaan <b>*</b></span><input type="date" name="jangka_waktu_pekerjaan" value="{{ old('jangka_waktu_pekerjaan', $spj->jangka_waktu_pekerjaan) }}" required><small>Digunakan pada surat pesanan.</small></label>
                    <label><span>ID Paket <b>*</b></span><input name="idpaket" maxlength="255" value="{{ old('idpaket', $spj->idpaket) }}" placeholder="Contoh: RUP-54829104" required></label>
                    <label class="wide"><span>Rincian Belanja <b>*</b></span><textarea name="rincian_belanja" maxlength="5000" placeholder="Tuliskan rincian barang atau pekerjaan yang tercantum pada surat pesanan..." required>{{ old('rincian_belanja', $spj->rincian_belanja) }}</textarea><small>Rincian ini akan ditampilkan pada dokumen pengadaan.</small></label>
                </div>
                <div class="spjd-form-actions"><button type="button" class="spjd-btn soft" data-fill-order-details>Isi otomatis dari daftar item SPJ</button><button class="spjd-btn primary" type="submit">Simpan dan teruskan</button></div>
            </form>
        @elseif(($step ?? null) === 'upload_foto' && ($canFoto ?? false))
            <form class="spjd-form spjd-stage-form" method="post" enctype="multipart/form-data" action="{{ route('usulan-belanja.pengadaan.foto', $spj->id) }}" data-rkbu-confirm data-confirm-title="Simpan penerimaan barang?" data-confirm-text="Data barang datang akan diteruskan ke tahap berikutnya setelah penerimaan dinyatakan selesai.">
                @csrf<h3>Unggah Foto Dokumentasi Barang Datang · Pendukung PPK</h3><div class="spjd-fields">
                    <label><span>Tanggal Barang Datang <b>*</b></span><input type="date" name="tgl_barang_datang" value="{{ old('tgl_barang_datang', now()->toDateString()) }}" required></label>
                    <label><span>Status Penerimaan <b>*</b></span><select name="status_penerimaan" required><option value="selesai">Penerimaan selesai</option><option value="parsial">Penerimaan parsial</option></select></label>
                    <label><span>Foto utama barang <b>*</b></span><input type="file" name="foto_barang_datang" accept="image/jpeg,image/png" required></label>
                    <label>Foto tambahan 2<input type="file" name="foto_barang_datang_2" accept="image/jpeg,image/png"></label>
                    <label>Foto tambahan 3<input type="file" name="foto_barang_datang_3" accept="image/jpeg,image/png"></label>
                    <label class="wide">Keterangan<textarea name="keterangan_barang_datang" maxlength="5000" placeholder="Catatan penerimaan barang"></textarea></label>
                </div><div class="spjd-form-actions"><button class="spjd-btn primary" type="submit">Simpan dan teruskan</button></div>
            </form>
        @elseif(($step ?? null) === 'validasi_barang' && ($canValidasi ?? false))
            <form class="spjd-form spjd-stage-form" method="post" action="{{ route('usulan-belanja.pengadaan.validasi', $spj->id) }}" data-rkbu-confirm data-confirm-title="Simpan validasi barang?" data-confirm-text="Keputusan validasi akan mengarahkan SPJ ke tahap selanjutnya atau dikembalikan untuk perbaikan.">
                @csrf<h3>Verifikasi Pengurus Barang · Tahap 3</h3><div class="spjd-fields">
                    <label><span>Keputusan <b>*</b></span><select name="keputusan" required><option value="setuju">Setujui</option><option value="revisi">Minta perbaikan</option></select></label>
                    <label>Nomor BAST serah terima unit<input name="no_bast_serah_terima_unit" maxlength="255" value="{{ old('no_bast_serah_terima_unit', $spj->no_bast_serah_terima_unit) }}"></label>
                    <label>Nama penerima barang<input name="nama_penerima_barang" maxlength="255" value="{{ old('nama_penerima_barang', $spj->nama_penerima_barang) }}"></label>
                    <label class="wide"><span>Keterangan verifikasi <b>*</b></span><textarea name="keterangan_verif_pengurus_barang" maxlength="5000" required placeholder="Catatan pemeriksaan barang"></textarea></label>
                </div><div class="spjd-form-actions"><button class="spjd-btn primary" type="submit">Simpan keputusan</button></div>
            </form>
        @elseif(($step ?? null) === 'input_bast' && ($canBast ?? false))
            <form class="spjd-form spjd-stage-form" method="post" action="{{ route('usulan-belanja.pengadaan.bast', $spj->id) }}" data-rkbu-confirm data-confirm-title="Simpan data BAST?" data-confirm-text="Data BAST akan diteruskan ke tahap Tukar Faktur.">
                @csrf<h3>Input Data BAST</h3><div class="spjd-fields">
                    <label><span>Tanggal BAST <b>*</b></span><input type="date" name="tgl_bast" value="{{ old('tgl_bast', $spj->tgl_bast) }}" required></label>
                    <label><span>Nomor Berita Acara <b>*</b></span><input name="no_ba" maxlength="255" value="{{ old('no_ba', $spj->no_ba) }}" required></label>
                    <label><span>Nomor BA pemeriksaan pekerjaan <b>*</b></span><input name="no_ba_hp" maxlength="255" value="{{ old('no_ba_hp', $spj->no_ba_hp) }}" required></label>
                    <label><span>Nomor BA serah terima <b>*</b></span><input name="no_ba_bp" maxlength="255" value="{{ old('no_ba_bp', $spj->no_ba_bp) }}" required></label>
                    <label><span>Nomor DPA <b>*</b></span><input name="no_dpa" maxlength="255" value="{{ old('no_dpa', $spj->no_dpa) }}" required></label>
                </div><div class="spjd-form-actions"><button class="spjd-btn primary" type="submit">Simpan dan teruskan</button></div>
            </form>
        @elseif(($step ?? null) === 'input_tukar_faktur' && ($canTukarFaktur ?? false))
            <form class="spjd-form spjd-stage-form" method="post" action="{{ route('usulan-belanja.pengadaan.tukar-faktur', $spj->id) }}" data-rkbu-confirm data-confirm-title="Simpan Tukar Faktur?" data-confirm-text="Data faktur dan kwitansi akan disimpan untuk proses verifikasi berikutnya.">
                @csrf<h3>Update Tukar Faktur</h3><div class="spjd-fields">
                    <label><span>Tanggal Faktur <b>*</b></span><input type="date" name="tanggal_faktur" value="{{ old('tanggal_faktur', $master->tanggal_faktur ?? '') }}" required></label>
                    <label><span>Tanggal Kwitansi <b>*</b></span><input type="date" name="tgl_kwitansi" value="{{ old('tgl_kwitansi', $master->tgl_kwitansi ?? '') }}" required></label>
                    <label><span>Nomor Faktur <b>*</b></span><input name="no_faktur" maxlength="255" value="{{ old('no_faktur', $master->no_faktur ?? '') }}" required></label>
                </div><div class="spjd-form-actions"><button class="spjd-btn primary" type="submit">Simpan dan teruskan</button></div>
            </form>
        @elseif(($step ?? null) === 'input_penyerahan_spj_admin' && ($canPenyerahanSpjAdmin ?? false))
            <form class="spjd-form spjd-stage-form" method="post" enctype="multipart/form-data" action="{{ route('usulan-belanja.pengadaan.penyerahan-dokumen', $spj->id) }}" data-rkbu-confirm data-confirm-title="Simpan penyerahan dokumen SPJ?" data-confirm-text="Dokumen akan diteruskan ke tahap workflow berikutnya.">
                @csrf<h3>Penyerahan Dokumen SPJ oleh Admin Pengadaan</h3><div class="spjd-fields">
                    <label><span>Tanggal Penyerahan <b>*</b></span><input type="date" name="tanggal_penyerahan_spj" value="{{ old('tanggal_penyerahan_spj', now()->toDateString()) }}" required></label>
                    <label><span>Status Serah Terima <b>*</b></span><select name="status_serah_terima_bendahara" required><option value="Selesai">Selesai</option><option value="Revisi">Revisi</option></select></label>
                    <label><span>Dokumen SPJ PDF <b>*</b></span><input type="file" name="upload_spj_1" accept="application/pdf"></label>
                    <label>Dokumen tambahan PDF<input type="file" name="upload_spj_2" accept="application/pdf"></label>
                    <label class="wide">Catatan<textarea name="catatan" maxlength="5000" placeholder="Catatan penyerahan dokumen"></textarea></label>
                </div><div class="spjd-form-actions"><button class="spjd-btn primary" type="submit">Simpan dan teruskan</button></div>
            </form>
        @elseif(($step ?? null) === 'workflow' && ($canWorkflowStep ?? false))
            <form class="spjd-form spjd-stage-form" method="post" action="{{ route('usulan-belanja.pengadaan.lanjutan', $spj->id) }}" data-rkbu-confirm data-confirm-title="Simpan keputusan workflow?" data-confirm-text="Keputusan akan meneruskan SPJ sesuai urutan workflow Pengadaan.">
                @csrf<h3>Validasi: {{ $workflowStepName ?? 'Workflow Pengadaan' }}</h3><div class="spjd-fields">
                    <label><span>Keputusan <b>*</b></span><select name="keputusan" required><option value="setuju">Setujui dan teruskan</option><option value="revisi">Kembalikan untuk revisi</option></select></label>
                    <label class="wide">Catatan verifikasi<textarea name="catatan" maxlength="5000" placeholder="Tambahkan catatan verifikasi atau alasan revisi"></textarea></label>
                </div><div class="spjd-form-actions"><button class="spjd-btn primary" type="submit">Simpan keputusan</button></div>
            </form>
        @elseif(($step ?? null) === 'pembayaran' && ($canLanjutan ?? false))
            <div class="spjd-form spjd-stage-form"><h3>{{ $workflowStepName ?? 'Pembayaran Bendahara' }}</h3><p>Form pembayaran dan unggah bukti tersedia pada tab <b>Verifikasi Tagihan &amp; Pembayaran</b>.</p><div class="spjd-form-actions"><a class="spjd-btn primary" href="#spjd-payment" data-open-tab="payment">Buka form pembayaran</a></div></div>
        @elseif(($step ?? null) !== 'selesai')
            <div class="spjd-workflow-locked">Tahap ini menunggu petugas yang ditugaskan: <b>{{ $workflowStepName ?? ($steps[$step] ?? 'Workflow Pengadaan') }}</b>.</div>
        @endif
    @endif
</section>
