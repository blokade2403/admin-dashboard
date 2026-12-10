<section class="spjd-stage-records" aria-labelledby="spjd-stage-records-title">
    <header class="spjd-stage-records-head"><div><h2 id="spjd-stage-records-title">Data yang Sudah Diinput per Tahap</h2><p>Ringkasan nomor dan tanggal dokumen dari tahap pengadaan.</p></div></header>
    <div class="spjd-stage-record-groups">
        <article class="spjd-stage-record-group">
            <header><span>1</span><h3>Surat Pesanan</h3></header>
            <div class="spjd-stage-record-grid">
                <div class="spjd-stage-record-item"><small>Nomor Surat Pesanan</small><strong>{{ $spj->no_surat_pesanan ?: 'Belum dicatat' }}</strong></div>
                <div class="spjd-stage-record-item"><small>Tanggal Surat Pesanan</small><strong>{{ $spj->tgl_surat_pesanan ? \Illuminate\Support\Carbon::parse($spj->tgl_surat_pesanan)->format('d M Y') : 'Belum dicatat' }}</strong></div>
                <div class="spjd-stage-record-item"><small>Batas Waktu Pekerjaan</small><strong>{{ $master->jangka_waktu_pekerjaan ? \Illuminate\Support\Carbon::parse($master->jangka_waktu_pekerjaan)->format('d M Y') : 'Belum dicatat' }}</strong></div>
                <div class="spjd-stage-record-item"><small>ID Paket e-Katalog / SIRUP</small><strong>{{ $spj->idpaket ?: 'Belum dicatat' }}</strong></div>
                <div class="spjd-stage-record-item wide"><small>Rincian Belanja</small><strong>{{ $spj->rincian_belanja ?: 'Belum dicatat' }}</strong></div>
            </div>
        </article>
        <article class="spjd-stage-record-group">
            <header><span>4</span><h3>BAST dan Tukar Faktur</h3></header>
            <div class="spjd-stage-record-grid">
                <div class="spjd-stage-record-item"><small>Tanggal BAST</small><strong>{{ $spj->tgl_bast ? \Illuminate\Support\Carbon::parse($spj->tgl_bast)->format('d M Y') : 'Belum dicatat' }}</strong></div>
                <div class="spjd-stage-record-item"><small>Nomor BAST</small><strong>{{ $spj->no_ba ?: 'Belum dicatat' }}</strong></div>
                <div class="spjd-stage-record-item"><small>Nomor BA Pemeriksaan Pekerjaan</small><strong>{{ $spj->no_ba_hp ?: 'Belum dicatat' }}</strong></div>
                <div class="spjd-stage-record-item"><small>Nomor BA Serah Terima</small><strong>{{ $spj->no_ba_bp ?: 'Belum dicatat' }}</strong></div>
                <div class="spjd-stage-record-item"><small>Nomor DPA</small><strong>{{ $spj->no_dpa ?: 'Belum dicatat' }}</strong></div>
                <div class="spjd-stage-record-item"><small>Tanggal Faktur</small><strong>{{ $master->tanggal_faktur ? \Illuminate\Support\Carbon::parse($master->tanggal_faktur)->format('d M Y') : 'Belum dicatat' }}</strong></div>
                <div class="spjd-stage-record-item"><small>Tanggal Kwitansi</small><strong>{{ $master->tgl_kwitansi ? \Illuminate\Support\Carbon::parse($master->tgl_kwitansi)->format('d M Y') : 'Belum dicatat' }}</strong></div>
                <div class="spjd-stage-record-item"><small>Nomor Faktur</small><strong>{{ $master->no_faktur ?: 'Belum dicatat' }}</strong></div>
            </div>
        </article>
    </div>
</section>
