<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <title>Laporan Pergeseran Anggaran RKBU</title>
    <style>
        @page {
            margin: 12mm 10mm;
        }

        body {
            margin: 0;
            font-family: DejaVu Sans, sans-serif;
            font-size: 8px;
            color: #172033;
        }

        h1 {
            text-align: center;
            font-size: 15px;
            margin: 18px 0 4px;
        }

        h2 {
            text-align: center;
            font-size: 11px;
            margin: 0 0 16px;
        }

        .meta {
            width: 100%;
            margin-bottom: 12px;
        }

        .meta td {
            padding: 3px 6px;
            vertical-align: top;
        }

        table.lines {
            width: 100%;
            table-layout: fixed;
            border-collapse: collapse;
        }

        .lines th,
        .lines td {
            border: 1px solid #536174;
            padding: 3px;
            overflow-wrap: anywhere;
        }

        .lines th {
            background: #e8edf4;
            text-align: center;
            font-size: 7px;
        }

        .number {
            text-align: right;
        }

        .summary {
            width: 58%;
            margin: 12px 0 0 auto;
            border-collapse: collapse;
        }

        .summary td {
            padding: 4px 7px;
            border-bottom: 1px solid #cbd5e1;
        }

        .summary td:last-child {
            text-align: right;
        }

        .signatures {
            width: 100%;
            margin-top: 28px;
            text-align: center;
            border-collapse: collapse;
            page-break-inside: auto;
        }

        .signatures tr {
            page-break-inside: avoid;
        }

        .signatures td {
            width: 33.333%;
            vertical-align: top;
            padding: 6px;
        }

        .sign-role {
            min-height: 18px;
            font-weight: bold;
        }

        .sign-status {
            min-height: 16px;
            margin-top: 3px;
            font-size: 8px;
        }

        .sign-qr {
            display: block;
            width: 58px;
            height: 58px;
            margin: 4px auto;
        }

        .sign-placeholder {
            height: 66px;
        }

        .sign-name {
            min-height: 14px;
            font-weight: bold;
            text-decoration: underline;
        }

        .sign-nip {
            min-height: 12px;
            font-size: 8px;
        }

        .note {
            margin-top: 10px;
            font-size: 8px;
        }
    </style>
</head>

<body>
    <table class="meta">
        <tr>
            <td><strong>Lampiran Nota Dinas:</strong> {{ $changeRequest->surat_usulan_name }}</td>
            <td><strong>Nomor Permintaan:</strong> PR-{{ strtoupper(substr($changeRequest->id, 0, 8)) }}</td>
        </tr>
        <tr>
            <td><strong>Tahun Anggaran:</strong>
                {{ $changeRequest->tahunAnggaran?->tahun_anggaran ?? session('tahun_anggaran', '—') }}</td>
            <td><strong>Status:</strong> {{ ucfirst($changeRequest->status) }}</td>
        </tr>
        <tr>
            <td><strong>Sumber Dana:</strong> {{ $changeRequest->jenis_sumber_dana }}</td>
            <td><strong>Tanggal:</strong> {{ $changeRequest->created_at?->format('d/m/Y') }}</td>
        </tr>
    </table>
    <h1>RINCIAN PERGESERAN / PERUBAHAN RKBU</h1>
    <h2>Rincian Obyek Belanja · {{ $changeRequest->module }}</h2>
    <table class="lines">
        <colgroup>
            <col style="width: 4%">
            <col style="width: 13%">
            <col style="width: 29%">
            <col style="width: 10%">
            <col style="width: 10%">
            <col style="width: 10%">
            <col style="width: 10%">
            <col style="width: 14%">
        </colgroup>
        <thead>
            <tr>
                <th style="width: 3.5%">No.</th>
                <th>Kode / Nomor RKBU</th>
                <th style="width: 25%">Subkategori / Rincian</th>
                <th>Semula (Rp)</th>
                <th>Tambah (Rp)</th>
                <th>Kurang (Rp)</th>
                <th>Menjadi (Rp)</th>
                <th>Keterangan</th>
            </tr>
        </thead>
        <tbody>
            @php($lineNumber = 1)
            @foreach ($changeRequest->lines->where('line_type', 'source') as $line)
                @php($sourceAmount = (float) $line->amount_before)
                @php($quantityReduction = $line->detail_payload['quantity_reduction'] ?? null)
                @php($quantityUnit = $line->module === 'pegawai' ? 'bulan' : ($line->module === 'persediaan' ? 'unit persediaan' : 'volume 1'))
                <tr>
                    <td>{{ $lineNumber++ }}</td>
                    <td>{{ $line->rkbu?->nomor_rkbu ?? '—' }}</td>
                    <td>{{ $line->rkbu?->subKategoriRkbu?->kode_sub_kategori_rkbu }} —
                        {{ $line->rkbu?->subKategoriRkbu?->nama_sub_kategori_rkbu }}<br>{{ $line->item_name }}<br><small>Unit: {{ $line->rkbu?->unit?->nama_unit ?? 'Unit tidak diketahui' }}</small></td>
                    <td class="number">{{ number_format($sourceAmount, 2, ',', '.') }}</td>
                    <td class="number">—</td>
                    <td class="number">{{ number_format((float) $line->amount, 2, ',', '.') }}</td>
                    <td class="number">{{ number_format(max(0, $sourceAmount - (float) $line->amount), 2, ',', '.') }}
                    </td>
                    <td>{{ $quantityReduction === null ? 'Pengurangan sumber' : 'Kurangi ' . number_format((float) $quantityReduction, floor((float) $quantityReduction) === (float) $quantityReduction ? 0 : 2, ',', '.') . ' ' . $quantityUnit }}
                    </td>
                </tr>
            @endforeach
            @foreach ($changeRequest->lines->where('line_type', 'destination') as $line)
                @php($target = $line->rkbu ?? $line->createdRkbu)
                @php($itemName = $line->detail_payload['nama_barang'] ?? 'Rincian tujuan')
                <tr>
                    <td>{{ $lineNumber++ }}</td>
                    <td>{{ $target?->nomor_rkbu ?? 'RKBU baru' }}</td>
                    <td>{{ $line->subKategori?->kode_sub_kategori_rkbu }} —
                        {{ $line->subKategori?->nama_sub_kategori_rkbu }}<br>{{ $itemName }}<br><small>Unit: {{ $target?->unit?->nama_unit ?? 'Unit tujuan pengaju' }}</small></td>
                    <td class="number">{{ number_format((float) ($line->amount_before ?? 0), 2, ',', '.') }}</td>
                    <td class="number">{{ number_format((float) $line->amount, 2, ',', '.') }}</td>
                    <td class="number">—</td>
                    <td class="number">
                        {{ number_format((float) ($line->amount_before ?? 0) + (float) $line->amount, 2, ',', '.') }}
                    </td>
                    <td>{{ $line->destination_type === 'existing' ? 'Tambah ' . ($line->detail_payload['additional_quantity'] ?? 0) . ' ' . ($line->module === 'pegawai' ? 'bulan' : 'unit') . ' pada detail yang ada' : 'RKBU baru setelah approval Direktur' }}
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
    <table class="summary">
        <tr>
            <td>Total Semula</td>
            <td>Rp {{ number_format((float) $changeRequest->lines->sum('amount_before'), 2, ',', '.') }}</td>
        </tr>
        <tr>
            <td>Total Tambah</td>
            <td>Rp {{ number_format((float) ($changeRequest->detail_payload['total_penambahan'] ?? 0), 2, ',', '.') }}
            </td>
        </tr>
        <tr>
            <td>Total Kurang</td>
            <td>Rp {{ number_format((float) ($changeRequest->detail_payload['total_pengurangan'] ?? 0), 2, ',', '.') }}
            </td>
        </tr>
        <tr>
            <td>Total Menjadi</td>
            <td>Rp
                {{ number_format((float) $changeRequest->lines->sum('amount_before') - (float) ($changeRequest->detail_payload['total_pengurangan'] ?? 0) + (float) ($changeRequest->detail_payload['total_penambahan'] ?? 0), 2, ',', '.') }}
            </td>
        </tr>
        <tr>
            <td><strong>Pengurangan bersih / sisa pagu unit</strong></td>
            <td><strong>Rp
                    {{ number_format((float) $changeRequest->detail_payload['selisih_bersih'], 2, ',', '.') }}</strong>
            </td>
        </tr>
    </table>
    <p class="note"><strong>Alasan:</strong> {{ $changeRequest->alasan }}</p>
    <table class="signatures">
        <tbody>
            @foreach ($signatures->chunk(3) as $signatureRow)
                <tr>
                    @foreach ($signatureRow as $signature)
                        <td>
                            <div class="sign-role">{{ $signature['jabatan'] }}</div>
                            <div class="sign-status">{{ $signature['status_label'] }}</div>
                            @if ($signature['qr_code'])
                                <img class="sign-qr" src="{{ $signature['qr_code'] }}"
                                    alt="QR approval {{ $signature['jabatan'] }}">
                            @else
                                <div class="sign-placeholder"></div>
                            @endif
                            <div class="sign-name">{{ $signature['nama'] }}</div>
                            <div class="sign-nip">{{ $signature['nip'] ? 'NIP ' . $signature['nip'] : 'NIP —' }}</div>
                        </td>
                    @endforeach
                    @for ($column = $signatureRow->count(); $column < 3; $column++)
                        <td></td>
                    @endfor
                </tr>
            @endforeach
        </tbody>
    </table>
    <p class="note">QR code memuat ringkasan identitas dan waktu persetujuan yang tercatat pada sistem; QR bukan tanda
        tangan elektronik tersertifikasi.</p>
</body>

</html>
