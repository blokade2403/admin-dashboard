@php
    $formatMoney = fn ($value) => number_format((float) $value, 0, ',', '.');
    $formatQuantity = fn ($value) => number_format((float) $value, 2, ',', '.');
    $months = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];
    $effectiveDate = $letterDate ?? $printedAt;
    $formattedDate = $effectiveDate->format('d') . ' ' . ($months[(int) $effectiveDate->format('n')] ?? $effectiveDate->format('F')) . ' ' . $effectiveDate->format('Y');

    // Kop surat disesuaikan dengan resources/views/usulan_belanja/print.blade.php
    $agencyLines = collect([$judulHeader?->header1, $judulHeader?->header4])->filter(fn ($line) => filled($line));
    $contactLines = collect([$judulHeader?->alamat_rs])->filter(fn ($line) => filled($line));
    $websiteText = filled($judulHeader?->header3)
        ? (str_starts_with(mb_strtolower(trim($judulHeader->header3)), 'website') ? trim($judulHeader->header3) : 'Website : ' . trim($judulHeader->header3))
        : null;
    $contactDetails = collect([
        $judulHeader?->tlp_rs ? 'Telp. ' . $judulHeader->tlp_rs : null,
        $judulHeader?->email_rs ?: null,
        $websiteText,
    ])->filter(fn ($line) => filled($line));

    $rsNameRaw = trim((string) ($judulHeader?->nama_rs ?? ''));
    $rsNameTitle = $rsNameRaw !== ''
        ? \Illuminate\Support\Str::title(mb_strtolower($rsNameRaw))
        : 'Rumah Sakit Umum Daerah';
    $rsNameShort = trim(str_ireplace('Rumah Sakit Umum Daerah', 'RSUD', $rsNameTitle));
    $cityTitle = $judulHeader?->wilayah
        ? \Illuminate\Support\Str::title(mb_strtolower(trim($judulHeader->wilayah)))
        : 'Jakarta';

    $subKategori = $usulan->rkbu?->subKategoriRkbu;
    $halText = $subKategori?->nama_sub_kategori_rkbu
        ?? $subKategori?->kategori?->nama_kategori_rkbu
        ?? 'Pengadaan Barang / Jasa';
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Surat Perintah Belanja - {{ $usulan->no_usulan_belanja }}</title>
    <style>
        @page {
            margin: 18mm 22mm 18mm 22mm;
        }
        * {
            box-sizing: border-box;
        }
        body {
            color: #111;
            font-family: DejaVu Sans, Arial, sans-serif;
            font-size: 9pt;
            line-height: 1.45;
        }
        /* Kop Surat (menyesuaikan /usulan-belanja/{id}/print) */
        .letterhead {
            width: 100%;
            border-collapse: collapse;
            border-bottom: 1.5px solid #222;
            margin: 0 0 18px;
        }
        .letterhead td {
            padding: 0 4px 8px;
            vertical-align: middle;
        }
        .letterhead .logo {
            width: 68px;
            text-align: center;
        }
        .letterhead .logo img {
            width: 54px;
            height: 54px;
            object-fit: contain;
        }
        .letterhead-copy {
            text-align: center;
        }
        .letterhead-copy .agency {
            font-size: 8.5pt;
            line-height: 1.35;
            text-transform: uppercase;
        }
        .letterhead-copy .hospital {
            margin: 2px 0;
            font-size: 10.5pt;
            font-weight: 700;
            line-height: 1.25;
            text-transform: uppercase;
        }
        .letterhead-copy .address,
        .letterhead-copy .contact {
            font-size: 7.5pt;
            line-height: 1.35;
        }
        .letterhead-postal {
            margin-top: 3px;
            text-align: right;
            font-size: 7.5pt;
        }

        /* Header Surat: Nomor / Sifat / Lampiran / Hal + Tanggal / Kepada */
        .meta-layout {
            width: 100%;
            border-collapse: collapse;
            margin: 0 0 20px;
            font-size: 9pt;
        }
        .meta-layout > tbody > tr > td {
            vertical-align: top;
            padding: 0;
        }
        .meta-left {
            width: 60%;
            padding-right: 16px;
        }
        .meta-right {
            width: 40%;
            padding-left: 10px;
        }
        .meta-fields {
            width: 100%;
            border-collapse: collapse;
        }
        .meta-fields td {
            padding: 2px 0;
            vertical-align: top;
            line-height: 1.4;
        }
        .meta-fields .lbl {
            width: 68px;
            white-space: nowrap;
        }
        .meta-fields .sep {
            width: 12px;
            text-align: center;
        }
        .letter-date {
            margin-bottom: 24px;
            text-align: left;
            padding-left: 34px;
        }
        .recipient {
            width: 100%;
            border-collapse: collapse;
        }
        .recipient td {
            padding: 1.5px 0;
            vertical-align: top;
            line-height: 1.4;
        }
        .recipient .yth {
            width: 34px;
            white-space: nowrap;
        }
        .recipient-city {
            padding-left: 34px;
        }

        /* Paragraf pembuka & penutup */
        .opening-text {
            margin: 0 0 14px;
            text-indent: 36px;
            text-align: left;
            line-height: 1.55;
            font-size: 9pt;
        }
        .closing-text {
            margin: 18px 0 38px;
            text-indent: 36px;
            text-align: left;
            line-height: 1.55;
            font-size: 9pt;
        }

        /* Tabel item pengadaan */
        .items-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            font-size: 8pt;
            margin: 0;
        }
        .items-table thead {
            display: table-header-group;
        }
        .items-table th,
        .items-table td {
            border: 0.8px solid #333;
            padding: 5px 6px;
            vertical-align: top;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }
        .items-table th {
            text-align: center;
            font-weight: 700;
            vertical-align: middle;
            background: #fff;
            padding: 6px 5px;
        }
        .items-table .col-no {
            width: 6%;
            text-align: center;
        }
        .items-table .col-name {
            width: 28%;
        }
        .items-table .col-spec {
            width: 24%;
        }
        .items-table .col-qty {
            width: 14%;
            text-align: center;
        }
        .items-table .col-price {
            width: 14%;
            text-align: right;
            white-space: nowrap;
        }
        .items-table .col-amount {
            width: 14%;
            text-align: right;
            white-space: nowrap;
        }
        .item-spec {
            white-space: pre-line;
        }
        .items-table tbody tr {
            page-break-inside: avoid;
        }

        /* Baris ringkasan Subtotal / PPN / Total di dalam tabel */
        .items-table tr.summary-row td {
            border-top: 0;
            border-bottom: 0;
            padding: 4px 6px;
            font-size: 8pt;
        }
        .items-table tr.summary-row td.summary-empty {
            border-left: 0.8px solid #333;
            border-right: 0;
        }
        .items-table tr.summary-row td.summary-label {
            border-left: 0;
            border-right: 0;
            text-align: right;
            white-space: nowrap;
        }
        .items-table tr.summary-row td.summary-value {
            border-left: 0;
            border-right: 0.8px solid #333;
            text-align: right;
            white-space: nowrap;
        }
        .items-table tr.summary-row.is-first td {
            padding-top: 6px;
        }
        .items-table tr.summary-row.is-total td {
            border-bottom: 0.8px solid #333;
            padding-bottom: 6px;
            font-weight: 700;
        }

        /* Blok Tanda Tangan Direktur */
        .signature-wrap {
            width: 100%;
            border-collapse: collapse;
            page-break-inside: avoid;
        }
        .signature-wrap td.sign-spacer {
            width: 52%;
        }
        .signature-wrap td.sign-box {
            width: 48%;
            text-align: center;
            vertical-align: top;
            font-size: 9pt;
            line-height: 1.4;
        }
        .sign-title {
            margin: 0;
        }
        .sign-space {
            height: 62px;
        }
        .sign-name {
            margin: 0;
            font-weight: 400;
        }
        .sign-nip {
            margin: 2px 0 0;
            font-size: 8.5pt;
        }
    </style>
</head>
<body>
    {{-- Kop Surat (sesuai /usulan-belanja/{id}/print) --}}
    <table class="letterhead" role="presentation">
        <tr>
            <td class="logo">@if($logoKiri)<img src="{{ $logoKiri }}" alt="Logo kiri">@endif</td>
            <td class="letterhead-copy">
                @foreach($agencyLines as $line)<div class="agency">{{ $line }}</div>@endforeach
                @if($judulHeader?->nama_rs)<div class="hospital">{{ $judulHeader->nama_rs }}</div>@endif
                @foreach($contactLines as $line)<div class="address">{{ $line }}</div>@endforeach
                @if($contactDetails->isNotEmpty())<div class="contact">{{ $contactDetails->implode(' · ') }}</div>@endif
                @if(filled($judulHeader?->kode_pos))<div class="letterhead-postal">Kode Pos : {{ $judulHeader->kode_pos }}</div>@endif
            </td>
            <td class="logo">@if($logoKanan)<img src="{{ $logoKanan }}" alt="Logo kanan">@endif</td>
        </tr>
    </table>

    {{-- Nomor / Sifat / Lampiran / Hal & Tanggal / Kepada --}}
    <table class="meta-layout" role="presentation">
        <tbody>
            <tr>
                <td class="meta-left">
                    <table class="meta-fields" role="presentation">
                        <tbody>
                            <tr>
                                <td class="lbl">Nomor</td>
                                <td class="sep">:</td>
                                <td>{{ $usulan->no_usulan_belanja }}</td>
                            </tr>
                            <tr>
                                <td class="lbl">Sifat</td>
                                <td class="sep">:</td>
                                <td>Penting</td>
                            </tr>
                            <tr>
                                <td class="lbl">Lampiran</td>
                                <td class="sep">:</td>
                                <td>-</td>
                            </tr>
                            <tr>
                                <td class="lbl">Hal</td>
                                <td class="sep">:</td>
                                <td>{{ $halText }}</td>
                            </tr>
                        </tbody>
                    </table>
                </td>
                <td class="meta-right">
                    <div class="letter-date">{{ $formattedDate }}</div>
                    <table class="recipient" role="presentation">
                        <tbody>
                            <tr>
                                <td class="yth"></td>
                                <td>Kepada</td>
                            </tr>
                            <tr>
                                <td class="yth">Yth.</td>
                                <td>PPK {{ $rsNameShort }}</td>
                            </tr>
                            <tr>
                                <td class="yth"></td>
                                <td>di</td>
                            </tr>
                            <tr>
                                <td class="yth"></td>
                                <td class="recipient-city">{{ $cityTitle }}</td>
                            </tr>
                        </tbody>
                    </table>
                </td>
            </tr>
        </tbody>
    </table>

    <p class="opening-text">
        Bersama surat ini, mohon PPK {{ $rsNameTitle }} belanja dengan no usulan <strong>{{ $usulan->no_usulan_belanja }}</strong> untuk melakukan pengadaan sebagai berikut terlampir:
    </p>

    <table class="items-table">
        <thead>
            <tr>
                <th class="col-no">No</th>
                <th class="col-name">Nama / Jenis Barang</th>
                <th class="col-spec">Spesifikasi Merk/Ukuran</th>
                <th class="col-qty">Jumlah Permintaan</th>
                <th class="col-price">Harga Satuan</th>
                <th class="col-amount">Jumlah Biaya</th>
            </tr>
        </thead>
        <tbody>
            @forelse($items as $item)
                @php
                    $qty = (float) ($item->volume ?? $item->volume_1 ?? 0);
                    $unitLabel = trim((string) ($item->satuan_1 ?? ''));
                @endphp
                <tr>
                    <td class="col-no">{{ $loop->iteration }}</td>
                    <td class="col-name">{{ $item->nama_barang }}</td>
                    <td class="col-spec item-spec">{{ $item->spesifikasi ?: '-' }}</td>
                    <td class="col-qty">{{ $formatQuantity($qty) }}{{ $unitLabel !== '' ? ' ' . $unitLabel : '' }}</td>
                    <td class="col-price">{{ $formatMoney($item->harga_satuan) }}</td>
                    <td class="col-amount">{{ $formatMoney($item->total_anggaran) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" style="text-align:center;padding:12px;">Belum ada rincian barang.</td>
                </tr>
            @endforelse
            <tr class="summary-row is-first">
                <td colspan="4" class="summary-empty"></td>
                <td class="summary-label">Subtotal</td>
                <td class="summary-value">{{ $formatMoney($subtotal) }}</td>
            </tr>
            <tr class="summary-row">
                <td colspan="4" class="summary-empty"></td>
                <td class="summary-label">PPN</td>
                <td class="summary-value">{{ $formatMoney($totalPpn) }}</td>
            </tr>
            <tr class="summary-row is-total">
                <td colspan="4" class="summary-empty"></td>
                <td class="summary-label">Total</td>
                <td class="summary-value">{{ $formatMoney($total) }}</td>
            </tr>
        </tbody>
    </table>

    <p class="closing-text">
        Demikian surat ini disampaikan, atas perhatian dan kerjasamanya diucapkan terima kasih
    </p>

    <table class="signature-wrap" role="presentation">
        <tbody>
            <tr>
                <td class="sign-spacer"></td>
                <td class="sign-box">
                    <p class="sign-title">{{ $signerRole ?? ('Direktur ' . $rsNameTitle) }}</p>
                    <div class="sign-space"></div>
                    <p class="sign-name">{{ $signerName ?? '-' }}</p>
                    @if(!empty($signerNip))
                        <p class="sign-nip">NIP {{ $signerNip }}</p>
                    @endif
                </td>
            </tr>
        </tbody>
    </table>

</body>
</html>
