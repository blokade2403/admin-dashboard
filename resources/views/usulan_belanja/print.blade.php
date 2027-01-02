@php
    $subKategori = $rkbu?->subKategoriRkbu;
    $kategori = $subKategori?->kategori;
    $jenisKategori = $kategori?->jenis_kategori_rkbu;
    $subKategoriRekening = $subKategori?->sub_kategori_rekening;
    $kategoriRekening = $subKategoriRekening?->kategori_rekening;
    $documentTitle = 'USULAN ' . mb_strtoupper($jenisKategori?->nama_jenis_kategori_rkbu ?: 'BELANJA');
    $formatMoney = fn ($value) => number_format((float) $value, 0, ',', '.');
    $formatQuantity = fn ($value) => rtrim(rtrim(number_format((float) $value, 3, ',', '.'), '0'), ',');
    $months = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $printedDate = $printedAt->format('d') . ' ' . ($months[(int) $printedAt->format('n')] ?? $printedAt->format('F')) . ' ' . $printedAt->format('Y');
    $city = mb_strtoupper($judulHeader?->wilayah ?: 'JAKARTA');
    $agencyLines = collect([$judulHeader?->header1, $judulHeader?->header4])->filter(fn ($line) => filled($line));
    $contactLines = collect([$judulHeader?->alamat_rs])->filter(fn ($line) => filled($line));
    $contactDetails = collect([
        $judulHeader?->tlp_rs ? 'Telp. ' . $judulHeader->tlp_rs : null,
        $judulHeader?->email_rs,
        $judulHeader?->header3 ? 'Website : ' . $judulHeader->header3 : null,
    ])->filter(fn ($line) => filled($line));
    $extraHeaderLines = collect([$judulHeader?->header4, $judulHeader?->header5, $judulHeader?->header6])
        ->filter(fn ($line) => filled($line));
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $usulan->no_usulan_belanja }} - {{ $documentTitle }}</title>
    <style>
        @page{size:A4 portrait;margin:11mm 12mm 10mm}
        *{box-sizing:border-box}
        html,body{margin:0;padding:0;color:#111;font-family:DejaVu Sans,Arial,sans-serif;font-size:8pt;line-height:1.3}
        body{background:#e9edf2}
        .preview-toolbar{position:sticky;top:0;z-index:5;display:flex;align-items:center;justify-content:space-between;gap:12px;padding:10px max(16px,calc((100vw - 210mm)/2));background:#172338;color:#fff;font-size:12px}
        .preview-toolbar a,.preview-toolbar button{display:inline-flex;align-items:center;justify-content:center;gap:7px;min-height:34px;padding:0 12px;border:1px solid #d4dfed;border-radius:7px;background:#fff;color:#20334f;text-decoration:none;font:600 11px DejaVu Sans,Arial,sans-serif;cursor:pointer}
        .preview-toolbar .toolbar-actions{display:flex;gap:8px}
        .paper{width:210mm;min-height:297mm;margin:18px auto;padding:11mm 12mm 10mm;background:#fff;box-shadow:0 5px 25px #17233824}
        .letterhead{width:100%;border-collapse:collapse;border-bottom:1.5px solid #222;margin:0 0 12px}
        .letterhead td{padding:0 4px 8px;vertical-align:middle}
        .letterhead .logo{width:66px;text-align:center}
        .letterhead .logo img{width:52px;height:52px;object-fit:contain}
        .letterhead-copy{text-align:center}
        .letterhead-copy .agency{font-size:8pt;line-height:1.35;text-transform:uppercase}
        .letterhead-copy .hospital{margin:2px 0;font-size:10pt;font-weight:700;line-height:1.25;text-transform:uppercase}
        .letterhead-copy .address,.letterhead-copy .contact,.letterhead-copy .extra{font-size:7pt;line-height:1.3}
        .document-title{margin:13px 0 12px;text-align:center;font-size:12pt;font-weight:700;letter-spacing:.2px;text-transform:uppercase}
        .metadata{width:100%;border-collapse:collapse;margin:0 0 11px;font-size:7.1pt}
        .metadata>tbody>tr>td{width:60%;padding:0 5px 0 0;vertical-align:top}
        .metadata>tbody>tr>td+td{width:40%;padding:0 0 0 5px}
        .metadata-side{width:100%;border-collapse:collapse}
        .metadata-side td{padding:2px 2px;vertical-align:top}
        .metadata-side .label{width:76px;white-space:nowrap}
        .metadata-side .colon{width:8px;text-align:center}
        .metadata-side .value{overflow-wrap:anywhere}
        .metadata-budget{width:100%;border-collapse:collapse;margin-top:4px}
        .metadata-budget td{padding:3px 3px;font-weight:700}
        .metadata-budget .label{width:76px;white-space:nowrap}
        .metadata-budget .colon{width:8px;text-align:center}
        .metadata-budget .budget-value{width:38%}
        .metadata-budget .right-label{width:95px;white-space:nowrap}
        .metadata-budget .right-value{white-space:nowrap}
        .items-table{width:100%;border-collapse:collapse;table-layout:fixed;font-size:6.8pt}
        .items-table th,.items-table td{border:1px solid #333;padding:4px 4px;vertical-align:top}
        .items-table thead{display:table-header-group}
        .items-table th{text-align:center;font-weight:700;vertical-align:middle}
        .items-table .number{width:5%;text-align:center}
        .items-table .name{width:23%}
        .items-table .specification{width:23%;overflow-wrap:anywhere}
        .items-table .price{width:11%;text-align:right;white-space:nowrap}
        .items-table .coefficient{width:6%;text-align:center}
        .items-table .unit{width:8%;text-align:center;overflow-wrap:anywhere}
        .items-table .amount{width:12%;text-align:right;white-space:nowrap}
        .items-table tbody tr{page-break-inside:avoid}
        .item-name{font-weight:700;text-transform:none}
        .item-rkbu{display:block;margin-top:2px;font-size:6pt}
        .item-specification{white-space:pre-line;overflow-wrap:anywhere}
        .totals{width:100%;border-collapse:collapse;margin:0 0 3px}
        .totals td{padding:2px 4px;font-size:7.5pt}
        .totals .spacer{width:70%}
        .totals .label{width:18%;text-align:right;font-weight:700}
        .totals .amount{width:12%;text-align:right;font-weight:700;white-space:nowrap}
        .totals .grand-total td{padding-top:4px;border-top:1px solid #333;font-size:8pt}
        .print-date{margin:12px 0 12px;text-align:right;font-size:7pt}
        .signatures{width:100%;border-collapse:collapse;table-layout:fixed;margin-top:2px;page-break-inside:avoid}
        .signatures td{width:33.333%;padding:4px 7px 7px;text-align:center;vertical-align:top}
        .sign-role{min-height:22px;font-size:7pt;font-weight:700}
        .sign-status{min-height:17px;margin-top:3px;font-size:6.4pt}
        .sign-qr{display:block;width:53px;height:53px;margin:3px auto;object-fit:contain}
        .sign-placeholder{height:59px}
        .sign-name{min-height:15px;font-size:6.8pt;font-weight:700;text-decoration:underline;overflow-wrap:anywhere}
        .sign-nip{min-height:12px;font-size:6.3pt}
        .notes{margin-top:8px;padding-top:5px;border-top:1px solid #999;font-size:6.7pt;page-break-inside:avoid}
        .notes b{font-weight:700}
        @media screen{.paper.preview-mode{min-height:297mm}}
        @media print{html,body{background:#fff}.preview-toolbar{display:none}.paper{width:auto;min-height:0;margin:0;padding:0;box-shadow:none}}
    </style>
</head>
<body>
    @if($preview ?? false)
        <div class="preview-toolbar"><span>{{ $usulan->no_usulan_belanja }} · Pratinjau cetak</span><div class="toolbar-actions"><a href="{{ route('usulan-belanja.show', $usulan->id) }}">Kembali ke usulan</a><button type="button" onclick="window.print()">Cetak / Simpan PDF</button></div></div>
    @endif
    <main class="paper {{ ($preview ?? false) ? 'preview-mode' : '' }}">
        <table class="letterhead" role="presentation">
            <tr>
                <td class="logo">@if($logoKiri)<img src="{{ $logoKiri }}" alt="Logo kiri">@endif</td>
                <td class="letterhead-copy">
                    @foreach($agencyLines as $line)<div class="agency">{{ $line }}</div>@endforeach
                    @if($judulHeader?->nama_rs)<div class="hospital">{{ $judulHeader->nama_rs }}</div>@endif
                    @foreach($contactLines as $line)<div class="address">{{ $line }}</div>@endforeach
                    @if($contactDetails->isNotEmpty())<div class="contact">{{ $contactDetails->implode(' · ') }}</div>@endif
                    <!-- @foreach($extraHeaderLines as $line)<div class="extra">{{ $line }}</div>@endforeach -->
                </td>
                <td class="logo">@if($logoKanan)<img src="{{ $logoKanan }}" alt="Logo kanan">@endif</td>
            </tr>
        </table>

        <h1 class="document-title">{{ $documentTitle }}</h1>

        <table class="metadata" role="presentation">
            <tbody>
                <tr>
                    <td><table class="metadata-side"><tbody>
                        <tr><td class="label">Nomor</td><td class="colon">:</td><td class="value"><b>{{ $usulan->no_usulan_belanja }}</b></td></tr>
                        <tr><td class="label">Program</td><td class="colon">:</td><td class="value">{{ $programLabel }}</td></tr>
                        <tr><td class="label">Kegiatan</td><td class="colon">:</td><td class="value">{{ $kegiatanLabel }}</td></tr>
                        <tr><td class="label">Sub Kegiatan</td><td class="colon">:</td><td class="value">{{ $subKegiatanLabel }}</td></tr>
                        <tr><td class="label">Aktivitas</td><td class="colon">:</td><td class="value">{{ $aktivitasLabel }}</td></tr>
                        <tr><td class="label">Rekening</td><td class="colon">:</td><td class="value">{{ trim(($kategoriRekening?->kode_kategori_rekening ?? '') . ' ' . ($kategoriRekening?->nama_kategori_rekening ?? ''), ' ') ?: '-' }}</td></tr>
                        <tr><td class="label">Kategori</td><td class="colon">:</td><td class="value">{{ trim(($kategori?->kode_kategori_rkbu ?? '') . ' ' . ($kategori?->nama_kategori_rkbu ?? ''), ' ') ?: '-' }}@if($jenisKategori) / {{ trim(($jenisKategori->kode_jenis_kategori_rkbu ?? '') . ' ' . $jenisKategori->nama_jenis_kategori_rkbu, ' ') }}@endif</td></tr>
                        <tr><td class="label">Sub Kategori</td><td class="colon">:</td><td class="value">{{ trim(($subKategori?->kode_sub_kategori_rkbu ?? '') . ' ' . ($subKategori?->nama_sub_kategori_rkbu ?? ''), ' ') ?: '-' }}@if($subKategoriRekening) / {{ trim(($subKategoriRekening->kode_sub_kategori_rekening ?? '') . ' ' . $subKategoriRekening->nama_sub_kategori_rekening, ' ') }}@endif</td></tr>
                    </tbody></table></td>
                    <td><table class="metadata-side"><tbody>
                        <tr><td class="label">Pengusul</td><td class="colon">:</td><td class="value">{{ $usulan->nama_pengusul ?: ($usulan->pengusul?->nama ?? '-') }}</td></tr>
                        <tr><td class="label">Unit</td><td class="colon">:</td><td class="value">{{ $usulan->unit?->nama_unit ?? '-' }}</td></tr>
                        <tr><td class="label">Sumber Dana</td><td class="colon">:</td><td class="value">{{ $usulan->sumberDana?->nama_sumber_dana ?? '-' }}</td></tr>
                        <tr><td class="label">Tahun Anggaran</td><td class="colon">:</td><td class="value">{{ $usulan->tahunAnggaran?->nama_tahun_anggaran ?? '-' }}</td></tr>
                    </tbody></table></td>
                </tr>
                <tr><td colspan="2"><table class="metadata-budget"><tbody><tr><td class="label">Anggaran</td><td class="colon">:</td><td class="budget-value">Rp {{ $formatMoney($anggaranRkbu) }}</td><td class="right-label">Sisa Anggaran</td><td class="colon">:</td><td class="right-value">Rp {{ $formatMoney($sisaAnggaran) }}</td></tr></tbody></table></td></tr>
            </tbody>
        </table>

        <table class="items-table">
            <thead>
                <tr><th class="number" rowspan="2">No</th><th class="name" rowspan="2">Nama / Jenis Barang</th><th class="specification" rowspan="2">Spesifikasi / Merk / Ukuran</th><th class="price" rowspan="2">Harga Satuan</th><th colspan="4">Uraian Koefisien</th><th class="amount" rowspan="2">Jumlah Biaya</th></tr>
                <tr><th class="coefficient">Koef. 1</th><th class="unit">Uraian</th><th class="coefficient">Koef. 2</th><th class="unit">Uraian</th></tr>
                <tr><th>1</th><th>2</th><th>3</th><th>5</th><th>6</th><th>7</th><th>8</th><th>9</th><th>11 = (5 × 6 × 8)</th></tr>
            </thead>
            <tbody>
                @forelse($items as $item)
                    @php
                        $coefficientOne = (float) $item->volume_1;
                        if ($coefficientOne <= 0 && (float) $item->volume > 0) $coefficientOne = (float) $item->volume;
                        $coefficientTwo = (float) $item->volume_2;
                    @endphp
                    <tr>
                        <td class="number">{{ $loop->iteration }}</td>
                        <td><span class="item-name">{{ $item->nama_barang }}</span><span class="item-rkbu">Nomor RKBU: {{ $item->nomor_rkbu }}</span></td>
                        <td class="item-specification">{{ $item->spesifikasi ?: '-' }}</td>
                        <td class="price">{{ $formatMoney($item->harga_satuan) }}</td>
                        <td class="coefficient">{{ $formatQuantity($coefficientOne) }}</td>
                        <td class="unit">{{ $item->satuan_1 ?: '-' }}</td>
                        <td class="coefficient">{{ $coefficientTwo > 0 ? $formatQuantity($coefficientTwo) : '-' }}</td>
                        <td class="unit">{{ $coefficientTwo > 0 ? ($item->satuan_2 ?: '-') : '-' }}</td>
                        <td class="amount">{{ $formatMoney($item->total_anggaran) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="9" style="text-align:center">Belum ada rincian item.</td></tr>
                @endforelse
            </tbody>
        </table>

        <table class="totals">
            <tbody>
                <tr><td class="spacer"></td><td class="label">Sub Total</td><td class="amount">{{ $formatMoney($subtotal) }}</td></tr>
                <tr><td class="spacer"></td><td class="label">PPN</td><td class="amount">{{ $formatMoney($totalPpn) }}</td></tr>
                <tr class="grand-total"><td class="spacer"></td><td class="label">Total Anggaran</td><td class="amount">{{ $formatMoney($totalAnggaran) }}</td></tr>
            </tbody>
        </table>

        <div class="print-date">{{ $city }}, {{ $printedDate }}</div>

        <table class="signatures">
            <tbody>
                @foreach($signatures->chunk(3) as $signatureRow)
                    <tr>
                        @foreach($signatureRow as $signature)
                            <td>
                                <div class="sign-role">{{ $signature['jabatan'] ?: ' ' }}</div>
                                <div class="sign-status">{{ $signature['status'] === 'approved' ? 'Disetujui ' . ($signature['tanggal'] ? \Illuminate\Support\Carbon::parse($signature['tanggal'])->format('d-m-Y H:i') : '') : ($signature['status'] === 'pending' ? 'Menunggu validasi' : ($signature['status'] === 'submitted' ? 'Diajukan untuk Validasi' : '')) }}</div>
                                @if($signature['qr_code'] !== null && $signature['qr_code'] !== '')
                                    <img class="sign-qr" src="{{ $signature['qr_code'] }}" alt="QR validasi {{ $signature['jabatan'] }}">
                                @else
                                    <div class="sign-placeholder"></div>
                                @endif
                                <div class="sign-name">{{ $signature['nama'] ?: ' ' }}</div>
                                <div class="sign-nip">{{ $signature['nip'] ? 'NIP ' . $signature['nip'] : '' }}</div>
                            </td>
                        @endforeach
                        @for($column = $signatureRow->count(); $column < 3; $column++)<td></td>@endfor
                    </tr>
                @endforeach
            </tbody>
        </table>

        @if($approvals->contains(fn ($approval) => filled($approval->catatan)))
            <div class="notes"><b>Catatan:</b> {{ $approvals->pluck('catatan')->filter(fn ($note) => filled($note))->unique()->implode(' · ') }}</div>
        @endif
    </main>
</body>
</html>
