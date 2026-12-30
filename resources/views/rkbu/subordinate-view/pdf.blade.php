<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 24px 28px; }
        body { font-family: DejaVu Sans, sans-serif; color: #111; font-size: 8px; }
        .letterhead { text-align: center; margin-bottom: 18px; line-height: 1.25; font-size: 10px; }
        .letterhead strong { display: block; font-weight: normal; }
        .total { margin: 8px 0 12px; font-weight: bold; }
        table.items { width: 100%; border-collapse: collapse; table-layout: fixed; }
        .items th, .items td { border: .6px solid #555; padding: 4px 3px; vertical-align: top; overflow-wrap: anywhere; }
        .items th { text-align: center; }
        .center { text-align: center; }.right { text-align: right; }
        .signatures { width: 100%; margin-top: 32px; border-collapse: collapse; page-break-inside: avoid; }
        .signatures td { width: 33%; text-align: center; vertical-align: top; padding: 4px 12px; }
        .sign-space { height: 58px; }
    </style>
</head>
<body>
    <div class="letterhead">
        <strong>{{ $judulHeader?->header1 }}</strong><strong>{{ $judulHeader?->nama_rs }}</strong>
        <strong>{{ $judulHeader?->header6 }}</strong><strong>TAHUN ANGGARAN {{ $tahunAnggaran ?? '—' }}</strong>
    </div>
    <div class="total">Total Anggaran: Rp {{ number_format((float) $totalAnggaran, 0, ',', '.') }}</div>
    <table class="items">
        <thead><tr><th style="width:4%">No</th><th style="width:13%">Nomor RKBU</th><th style="width:17%">Sub Kategori</th><th style="width:19%">Nama / Jenis</th><th style="width:20%">Spesifikasi</th><th style="width:8%">Volume</th><th style="width:10%">Harga Satuan</th><th style="width:9%">Jumlah Biaya</th></tr></thead>
        <tbody>
            @forelse($records as $record)
                <tr>
                    <td class="center">{{ $loop->iteration }}</td><td>{{ $record->rkbu?->nomor_rkbu }}</td>
                    <td>{{ trim(($record->rkbu?->subKategoriRkbu?->kode_sub_kategori_rkbu ?? '') . ' ' . ($record->rkbu?->subKategoriRkbu?->nama_sub_kategori_rkbu ?? '')) }}</td>
                    <td>{{ $record->{$config['name']} }}</td><td>{{ $record->spesifikasi ?: '—' }}</td>
                    <td class="center">{{ number_format((float) ($record->jumlah_volume ?? $record->rencana_pengadaan_tahun_x1 ?? $record->bulan ?? 0), 0, ',', '.') }}</td>
                    <td class="right">{{ number_format((float) ($record->harga_satuan ?? 0), 0, ',', '.') }}</td>
                    <td class="right">{{ number_format((float) ($record->total_anggaran ?? 0), 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr><td colspan="8" class="center">Tidak ada data sesuai filter.</td></tr>
            @endforelse
        </tbody>
    </table>
    <table class="signatures"><tr>
        @foreach($signatures as $signature)
            <td>{{ $signature['role'] }}<div class="sign-space"></div><strong><u>{{ $signature['name'] }}</u></strong></td>
        @endforeach
    </tr></table>
</body>
</html>
