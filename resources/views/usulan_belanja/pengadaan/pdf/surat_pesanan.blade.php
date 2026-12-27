@php
    $firstItem = $keranjang->first();
    $namaRsTitle = trim((string) ($namaRsDokumen ?? ''));
    if ($namaRsTitle === '' && ! empty($judulHeaders?->nama_rs)) {
        $namaRsTitle = ucwords(mb_strtolower((string) $judulHeaders->nama_rs, 'UTF-8'));
    }

    $kotaDokumen = trim((string) ($judulHeaders?->wilayah ?? ''));
    if ($kotaDokumen === '') {
        $kotaDokumen = 'Jakarta';
    } else {
        $kotaDokumen = ucwords(mb_strtolower($kotaDokumen, 'UTF-8'));
    }

    $netTotal = (float) ($get_total ?? 0) - (float) ($ppn ?? 0);
    $ppnTotal = (float) ($ppn ?? 0);
    $grandTotal = (float) ($get_total ?? 0);

    $formatQty = static function ($value): string {
        $number = (float) ($value ?? 0);
        if (abs($number - round($number)) < 0.0001) {
            return number_format($number, 0, ',', '.');
        }
        return rtrim(rtrim(number_format($number, 2, ',', '.'), '0'), ',');
    };

    $resolveLogo = static function (?string $filename): ?string {
        if (! $filename) {
            return null;
        }
        $base = basename($filename);
        $candidates = [
            storage_path('app/public/' . ltrim($filename, '/')),
            storage_path('app/public/uploads/' . $base),
            public_path('storage/' . ltrim($filename, '/')),
            public_path('storage/uploads/' . $base),
            public_path($filename),
        ];
        foreach ($candidates as $path) {
            if ($path && is_file($path) && is_readable($path)) {
                $mime = @mime_content_type($path) ?: 'image/png';
                $data = @file_get_contents($path);
                if ($data !== false) {
                    return 'data:' . $mime . ';base64,' . base64_encode($data);
                }
            }
        }
        return null;
    };

    $logoLeft = $resolveLogo($judulHeaders?->gambar2 ?? null) ?? $resolveLogo($judulHeaders?->gambar1 ?? null);
    $logoRight = ($judulHeaders?->gambar2 && $judulHeaders?->gambar1)
        ? $resolveLogo($judulHeaders->gambar1)
        : null;

    $telpFaxText = collect([
        ! empty($judulHeaders?->tlp_rs) ? 'Telp. ' . $judulHeaders->tlp_rs : null,
        ! empty($judulHeaders?->tlp_rs) ? 'Faksimile. ' . $judulHeaders->tlp_rs : null,
    ])->filter()->implode('  ');

    $websiteRaw = trim((string) ($judulHeaders?->header3 ?? ''));
    $websiteText = $websiteRaw !== ''
        ? (stripos($websiteRaw, 'website') === 0 ? $websiteRaw : 'Website : ' . $websiteRaw)
        : '';

    $kodePosText = ! empty($judulHeaders?->kode_pos) ? 'Kode Pos : ' . $judulHeaders->kode_pos : '';

    $emailPpkText = collect([$email ?? null, $tlp ?? null])->filter(fn ($v) => filled($v))->implode(' / ');
    $emailProviderText = collect([
        $detail_master_spj->email_perusahaan ?? null,
        $detail_master_spj->tlp_perusahaan ?? null,
    ])->filter(fn ($v) => filled($v))->implode(' / ');

    $durasiHari = max(1, (int) ($selisih_hari ?? 0) + 1);
    $durasiTerbilang = ucfirst(trim((string) ($jumlah_hari_terbilang ?? '')));
    $terbilangText = trim((string) ($terbilang_total ?? ''));
    if ($terbilangText !== '' && stripos($terbilangText, 'rupiah') === false) {
        $terbilangText .= ' Rupiah';
    }
    $terbilangText = preg_replace('/\s+/', ' ', $terbilangText);

    $kegiatanText = $firstItem
        ? trim(($firstItem->kode_sub_kategori_rkbu ?? '') . '. ' . ($firstItem->nama_sub_kategori_rkbu ?? ''), '. ')
        : '-';
    $rekeningText = $firstItem
        ? trim(($firstItem->kode_rekening_belanja ?? '') . '. ' . ($firstItem->nama_rekening_belanja ?? ''), '. ')
        : '-';

    $idPaketText = filled($detail_master_spj->idpaket ?? null) ? $detail_master_spj->idpaket : '-';
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Surat Pesanan - {{ $detail_master_spj->no_surat_pesanan ?? $spj->no_usulan_belanja ?? '' }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 10mm 14mm 12mm 14mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 0;
            font-family: Helvetica, Arial, sans-serif;
            font-size: 8.8pt;
            line-height: 1.28;
            color: #111827;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        /* Kop Surat */
        .kop-wrapper {
            border-bottom: 2pt solid #111827;
            padding-bottom: 3pt;
            margin-bottom: 1.2pt;
        }

        .kop-underline {
            border-top: 0.75pt solid #111827;
            margin-bottom: 6pt;
        }

        .kop-table td {
            border: none;
            padding: 0;
            vertical-align: middle;
        }

        .kop-logo {
            width: 14%;
            text-align: left;
        }

        .kop-logo-right {
            width: 14%;
            text-align: right;
        }

        .kop-logo img,
        .kop-logo-right img {
            max-width: 58pt;
            max-height: 58pt;
            width: auto;
            height: auto;
        }

        .kop-text {
            width: 72%;
            text-align: center;
            line-height: 1.25;
        }

        .kop-agency {
            font-size: 9.5pt;
            font-weight: normal;
            text-transform: uppercase;
            letter-spacing: 0.2pt;
        }

        .kop-dinas {
            font-size: 10pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.3pt;
        }

        .kop-rs {
            font-size: 11pt;
            font-weight: bold;
            text-transform: uppercase;
            margin-top: 1pt;
        }

        .kop-address {
            font-size: 7.4pt;
            margin-top: 2pt;
            color: #1f2937;
        }

        .kop-meta {
            width: 100%;
            margin-top: 1pt;
            font-size: 7.2pt;
            color: #1f2937;
        }

        .kop-meta td {
            border: none;
            padding: 0;
        }

        /* Judul Surat */
        .doc-header {
            text-align: center;
            margin: 3pt 0 7pt;
        }

        .doc-title {
            margin: 0 0 2pt;
            font-size: 11.5pt;
            font-weight: bold;
            letter-spacing: 0.6pt;
            text-decoration: underline;
            text-transform: uppercase;
        }

        .doc-meta-table {
            width: 72%;
            margin: 2pt auto 0;
        }

        .doc-meta-table td {
            border: none;
            padding: 0.8pt 2pt;
            font-size: 7.8pt;
            line-height: 1.25;
            vertical-align: top;
            text-align: left;
        }

        .doc-meta-table .dm-label {
            width: 26%;
            font-weight: bold;
            color: #1f2937;
            white-space: nowrap;
        }

        .doc-meta-table .dm-sep {
            width: 3%;
            text-align: center;
        }

        .doc-meta-table .dm-val {
            width: 71%;
        }

        /* Section Pihak */
        .section-intro {
            margin: 4pt 0 2pt;
            font-size: 7.9pt;
        }

        .info-table {
            width: 100%;
            margin: 0 0 2pt;
        }

        .info-table td {
            border: none;
            padding: 1.1pt 2pt;
            vertical-align: top;
            font-size: 7.8pt;
            line-height: 1.28;
        }

        .info-table .col-label {
            width: 25%;
            padding-left: 14pt;
            color: #1f2937;
        }

        .info-table .col-sep {
            width: 3%;
            text-align: center;
        }

        .info-table .col-val {
            width: 72%;
        }

        .party-tag {
            margin: 1.5pt 0 5pt;
            font-size: 7.9pt;
        }

        /* Tabel Barang */
        .items-table {
            width: 100%;
            margin: 5pt 0 7pt;
            border-collapse: collapse;
            table-layout: fixed;
        }

        .items-table thead {
            display: table-header-group;
        }

        .items-table th {
            background-color: #f1f5f9;
            border: 0.7pt solid #1f2937;
            padding: 4pt 4pt;
            font-size: 7.8pt;
            font-weight: bold;
            text-align: center;
            vertical-align: middle;
            color: #0f172a;
        }

        .items-table td {
            border: 0.7pt solid #1f2937;
            padding: 4pt 4pt;
            font-size: 7.7pt;
            vertical-align: top;
            line-height: 1.26;
        }

        .items-table tbody tr {
            page-break-inside: avoid;
        }

        .col-no {
            width: 6%;
            text-align: center;
        }

        .col-name {
            width: 36%;
            text-align: left;
            word-wrap: break-word;
        }

        .col-qty {
            width: 11%;
            text-align: center;
        }

        .col-unit {
            width: 11%;
            text-align: center;
        }

        .col-price {
            width: 16%;
            text-align: right;
            white-space: nowrap;
        }

        .col-total {
            width: 20%;
            text-align: right;
            white-space: nowrap;
        }

        .item-title {
            font-weight: bold;
            color: #0f172a;
        }

        .item-spec {
            margin-top: 2pt;
            font-size: 7.2pt;
            color: #374151;
            white-space: pre-line;
            line-height: 1.28;
        }

        .summary-row td {
            border: 0.7pt solid #1f2937;
            padding: 3pt 4pt;
            font-size: 7.7pt;
            vertical-align: middle;
            page-break-inside: avoid;
        }

        .terbilang-cell {
            background-color: #f8fafc;
            text-align: center;
            vertical-align: middle !important;
            padding: 4pt 8pt !important;
            font-size: 7.8pt;
            font-weight: bold;
            font-style: italic;
            line-height: 1.3;
            color: #0f172a;
        }

        .sum-label {
            font-weight: bold;
            text-align: left;
            padding-left: 6pt !important;
            background-color: #f8fafc;
            color: #1e293b;
        }

        .sum-val {
            font-weight: bold;
            text-align: right;
            white-space: nowrap;
        }

        .sum-grand td.sum-label,
        .sum-grand td.sum-val {
            background-color: #e2e8f0;
            font-size: 8pt;
            color: #0f172a;
        }

        /* Ketentuan Pengiriman */
        .terms-block {
            margin-top: 2pt;
            page-break-inside: avoid;
        }

        .terms-table {
            width: 100%;
            margin-top: 1pt;
        }

        .terms-table tr {
            page-break-inside: avoid;
        }

        .terms-table td {
            border: none;
            padding: 1.2pt 2pt;
            font-size: 7.8pt;
            line-height: 1.28;
            vertical-align: top;
        }

        .terms-no {
            width: 4%;
            padding-left: 6pt !important;
            text-align: left;
        }

        .terms-label {
            width: 26%;
            color: #1f2937;
        }

        .terms-sep {
            width: 3%;
            text-align: center;
        }

        .terms-val {
            width: 67%;
            text-align: justify;
        }

        /* Blok Tanda Tangan */
        .signatures-block {
            margin-top: 10pt;
            page-break-inside: avoid;
        }

        .sig-table {
            width: 100%;
            table-layout: fixed;
        }

        .sig-table td {
            border: none;
            padding: 0 6pt;
            vertical-align: top;
            text-align: center;
            font-size: 8.4pt;
            line-height: 1.28;
        }

        .sig-spacer {
            height: 38pt;
        }

        .sig-role {
            font-weight: normal;
            color: #1f2937;
        }

        .sig-name {
            font-weight: bold;
            text-decoration: underline;
            color: #0f172a;
        }

        .sig-sub {
            font-size: 8pt;
            color: #374151;
            margin-top: 1pt;
        }

        .sig-vendor-wrap {
            margin-top: 10pt;
            text-align: center;
            page-break-inside: avoid;
            font-size: 8.4pt;
        }

        .sig-vendor-company {
            font-weight: bold;
            font-size: 8.6pt;
            color: #0f172a;
        }

        .sig-vendor-space {
            height: 36pt;
        }

        .empty-row {
            text-align: center;
            color: #6b7280;
            font-style: italic;
            padding: 12pt !important;
        }
    </style>
</head>
<body>
    {{-- Kop Surat --}}
    <div class="kop-wrapper">
        <table class="kop-table">
            <tr>
                <td class="kop-logo">
                    @if ($logoLeft)
                        <img src="{{ $logoLeft }}" alt="Logo">
                    @endif
                </td>
                <td class="kop-text">
                    @if (! empty($judulHeaders?->header1))
                        <div class="kop-agency">{{ $judulHeaders->header1 }}</div>
                    @endif
                    @if (! empty($judulHeaders?->header4))
                        <div class="kop-dinas">{{ $judulHeaders->header4 }}</div>
                    @elseif (! empty($judulHeaders?->header2))
                        <div class="kop-dinas">{{ $judulHeaders->header2 }}</div>
                    @endif
                    @if (! empty($judulHeaders?->nama_rs))
                        <div class="kop-rs">{{ $judulHeaders->nama_rs }}</div>
                    @endif
                    @if (! empty($judulHeaders?->alamat_rs))
                        <div class="kop-address">{{ $judulHeaders->alamat_rs }}</div>
                    @endif
                    @if ($telpFaxText !== '')
                        <div class="kop-address">{{ $telpFaxText }}</div>
                    @endif
                    @if ($websiteText !== '' || $kodePosText !== '')
                        <table class="kop-meta">
                            <tr>
                                <td style="width: 25%;"></td>
                                <td style="width: 50%; text-align: center;">{{ $websiteText }}</td>
                                <td style="width: 25%; text-align: right; white-space: nowrap;">{{ $kodePosText }}</td>
                            </tr>
                        </table>
                    @endif
                </td>
                <td class="kop-logo-right">
                    @if ($logoRight)
                        <img src="{{ $logoRight }}" alt="Logo">
                    @endif
                </td>
            </tr>
        </table>
    </div>
    <div class="kop-underline"></div>

    {{-- Judul & Metadata Dokumen --}}
    <div class="doc-header">
        <h1 class="doc-title">Surat Pesanan</h1>
        <table class="doc-meta-table">
            <tr>
                <td class="dm-label">Nomor Usulan</td>
                <td class="dm-sep">:</td>
                <td class="dm-val">{{ $firstItem->no_usulan_barang ?? $spj->no_usulan_belanja ?? '-' }}</td>
            </tr>
            <tr>
                <td class="dm-label">Nomor</td>
                <td class="dm-sep">:</td>
                <td class="dm-val">{{ $detail_master_spj->no_surat_pesanan ?? '-' }}</td>
            </tr>
            <tr>
                <td class="dm-label">Kegiatan</td>
                <td class="dm-sep">:</td>
                <td class="dm-val">{{ $kegiatanText }}</td>
            </tr>
            <tr>
                <td class="dm-label">Kode Rekening</td>
                <td class="dm-sep">:</td>
                <td class="dm-val">{{ $rekeningText }}</td>
            </tr>
            <tr>
                <td class="dm-label">ID Paket</td>
                <td class="dm-sep">:</td>
                <td class="dm-val">{{ $idPaketText }}</td>
            </tr>
        </table>
    </div>

    {{-- Pihak Pertama: PPK --}}
    <p class="section-intro">Yang bertanda tangan di bawah ini :</p>
    <table class="info-table">
        <tr>
            <td class="col-label">Nama</td>
            <td class="col-sep">:</td>
            <td class="col-val">{{ $detail_master_spj->nama_ppk ?? '-' }}</td>
        </tr>
        <tr>
            <td class="col-label">Jabatan</td>
            <td class="col-sep">:</td>
            <td class="col-val">Pejabat Pembuat Komitmen {{ $namaRsTitle }}</td>
        </tr>
        <tr>
            <td class="col-label">Email / Telp</td>
            <td class="col-sep">:</td>
            <td class="col-val">{{ $emailPpkText !== '' ? $emailPpkText : '-' }}</td>
        </tr>
        <tr>
            <td class="col-label">Alamat</td>
            <td class="col-sep">:</td>
            <td class="col-val">{{ $alamat ?: '-' }}</td>
        </tr>
    </table>
    <p class="party-tag">Selanjutnya disebut sebagai : <strong>Pejabat Pembuat Komitmen</strong></p>

    {{-- Pihak Kedua: Penyedia Barang --}}
    <p class="section-intro">Bersama ini memerintahkan :</p>
    <table class="info-table">
        <tr>
            <td class="col-label">Nama Perusahaan</td>
            <td class="col-sep">:</td>
            <td class="col-val">{{ $detail_master_spj->nama_perusahaan ?? '-' }}</td>
        </tr>
        <tr>
            <td class="col-label">Email / Telp</td>
            <td class="col-sep">:</td>
            <td class="col-val">{{ $emailProviderText !== '' ? $emailProviderText : '-' }}</td>
        </tr>
        <tr>
            <td class="col-label">Alamat</td>
            <td class="col-sep">:</td>
            <td class="col-val">{{ $detail_master_spj->alamat_perusahaan ?? '-' }}</td>
        </tr>
    </table>
    <p class="party-tag">Selanjutnya disebut sebagai : <strong>Penyedia Barang</strong></p>

    {{-- Tabel Rincian Barang/Jasa --}}
    <table class="items-table">
        <thead>
            <tr>
                <th class="col-no">No</th>
                <th class="col-name" style="text-align: center;">Nama Barang/Jasa</th>
                <th class="col-qty">Jumlah</th>
                <th class="col-unit">Satuan</th>
                <th class="col-price" style="text-align: center;">Harga Satuan</th>
                <th class="col-total" style="text-align: center;">Total</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($keranjang as $index => $item)
                @php
                    $rowTotal = (float) ($item->total_anggaran_usulan_barang ?? 0) - (float) ($item->total_ppn ?? 0);
                @endphp
                <tr>
                    <td class="col-no">{{ $index + 1 }}</td>
                    <td class="col-name">
                        <div class="item-title">{{ $item->nama_barang ?? '-' }}</div>
                        @if (filled($item->spek_detail ?? null) && trim((string) $item->spek_detail) !== '-')
                            <div class="item-spec">Spesifikasi: {{ trim((string) $item->spek_detail) }}</div>
                        @endif
                    </td>
                    <td class="col-qty">{{ $formatQty($item->jumlah_usulan_barang ?? 0) }}</td>
                    <td class="col-unit">{{ $item->satuan_1_detail ?? '-' }}</td>
                    <td class="col-price">{{ number_format((float) ($item->harga_barang ?? 0), 0, ',', '.') }}</td>
                    <td class="col-total">{{ number_format($rowTotal, 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="empty-row">Tidak ada data rincian barang/jasa.</td>
                </tr>
            @endforelse
            <tr class="summary-row">
                <td colspan="4" rowspan="3" class="terbilang-cell">
                    {{ $terbilangText !== '' ? $terbilangText : '-' }}
                </td>
                <td class="sum-label">Sub Total</td>
                <td class="sum-val">{{ number_format($netTotal, 0, ',', '.') }}</td>
            </tr>
            <tr class="summary-row">
                <td class="sum-label">PPN</td>
                <td class="sum-val">{{ number_format($ppnTotal, 0, ',', '.') }}</td>
            </tr>
            <tr class="summary-row sum-grand">
                <td class="sum-label">Total</td>
                <td class="sum-val">{{ number_format($grandTotal, 0, ',', '.') }}</td>
            </tr>
        </tbody>
    </table>

    {{-- Ketentuan Pengiriman --}}
    <div class="terms-block">
        <p class="section-intro" style="margin-top: 2pt;">Untuk mengirimkan barang dengan memperhatikan ketentuan-ketentuan sebagai berikut :</p>
        <table class="terms-table">
            <tr>
                <td class="terms-no">1.</td>
                <td class="terms-label">Tanggal diterima</td>
                <td class="terms-sep">:</td>
                <td class="terms-val">{{ $tgl_pesanan }} s/d {{ $tgl_pekerjaan }}</td>
            </tr>
            <tr>
                <td class="terms-no">2.</td>
                <td class="terms-label">Syarat Pekerjaan</td>
                <td class="terms-sep">:</td>
                <td class="terms-val">Sesuai dengan persyaratan dan ketentuan di dalam kontrak.</td>
            </tr>
            <tr>
                <td class="terms-no">3.</td>
                <td class="terms-label">Waktu Penyelesaian</td>
                <td class="terms-sep">:</td>
                <td class="terms-val">
                    Selama {{ $durasiHari }} ({{ $durasiTerbilang }}) hari kalender dan pekerjaan harus sudah selesai pada tanggal {{ $tgl_pekerjaan }}.
                </td>
            </tr>
            <tr>
                <td class="terms-no">4.</td>
                <td class="terms-label">Alamat Pengiriman Barang</td>
                <td class="terms-sep">:</td>
                <td class="terms-val">{{ $alamat ?: '-' }}</td>
            </tr>
            <tr>
                <td class="terms-no">5.</td>
                <td class="terms-label">Denda</td>
                <td class="terms-sep">:</td>
                <td class="terms-val">
                    Setiap hari keterlambatan penyelesaian pekerjaan Penyedia barang akan dikenakan Denda Keterlambatan sebesar 1/1000 (satu per seribu) dari bagian kontrak yang belum dikerjakan.
                </td>
            </tr>
        </table>
    </div>

    {{-- Tanda Tangan --}}
    <div class="signatures-block">
        <table class="sig-table">
            <tr>
                <td style="width: 46%;">&nbsp;</td>
                <td style="width: 8%;"></td>
                <td style="width: 46%;">{{ $kotaDokumen }}, {{ $tgl_pesanan }}</td>
            </tr>
            <tr>
                <td class="sig-role">Pejabat Pembuat Komitmen<br>{{ $namaRsTitle }}</td>
                <td></td>
                <td class="sig-role">Pejabat Pengadaan Barang/Jasa<br>{{ $namaRsTitle }}</td>
            </tr>
            <tr>
                <td class="sig-spacer"></td>
                <td></td>
                <td class="sig-spacer"></td>
            </tr>
            <tr>
                <td>
                    <div class="sig-name">{{ $detail_master_spj->nama_ppk ?? '................................' }}</div>
                    <div class="sig-sub">NIP {{ $detail_master_spj->nip_ppk ?? '................................' }}</div>
                </td>
                <td></td>
                <td>
                    <div class="sig-name">{{ $detail_master_spj->nama_ppbj ?? '................................' }}</div>
                    <div class="sig-sub">NIP {{ $detail_master_spj->nip_ppbj ?? '................................' }}</div>
                </td>
            </tr>
        </table>

        <div class="sig-vendor-wrap">
            <div>Untuk dan atas nama</div>
            <div class="sig-vendor-company">{{ $detail_master_spj->nama_perusahaan ?? '-' }}</div>
            <div class="sig-vendor-space"></div>
            <div class="sig-name">{{ $detail_master_spj->nama_direktur_perusahaan ?? '................................' }}</div>
            <div class="sig-sub">{{ $detail_master_spj->jabatan_perusahaan ?? 'Direktur' }}</div>
        </div>
    </div>
</body>
</html>
