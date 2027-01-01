<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Stok Persediaan</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #0f172a; }
        h1 { margin: 0 0 4px; font-size: 15px; }
        .meta { margin: 0 0 12px; color: #475569; font-size: 9.5px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #cbd5e1; padding: 6px 8px; vertical-align: top; }
        th { background: #f1f5f9; text-align: left; font-size: 9px; text-transform: uppercase; }
        .num { text-align: right; white-space: nowrap; }
        .center { text-align: center; }
        tfoot td { font-weight: bold; background: #f8fafc; }
    </style>
</head>
<body>
    <h1>Laporan Stok Persediaan</h1>
    <p class="meta">Dicetak pada: {{ $printedAt->format('d/m/Y H:i') }}</p>

    <table>
        <thead>
            <tr>
                <th class="center" style="width: 30px;">No</th>
                <th style="width: 100px;">Kode</th>
                <th>Nama Barang</th>
                <th>Sub Kategori RKBU</th>
                <th>Unit</th>
                <th class="num" style="width: 80px;">Stok</th>
                <th style="width: 60px;">Satuan</th>
                <th class="num" style="width: 95px;">Harga Satuan</th>
                <th class="num" style="width: 55px;">PPN %</th>
                <th class="num" style="width: 110px;">Nilai Total</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($items as $idx => $item)
                @php($rowValue = (float) $item->stok * (float) ($item->harga_satuan ?? 0) * (1 + (float) ($item->ppn ?? 0) / 100))
                <tr>
                    <td class="center">{{ $idx + 1 }}</td>
                    <td>{{ $item->kode_barang }}</td>
                    <td>
                        <strong>{{ $item->nama_barang }}</strong>
                        @if ($item->spesifikasi)
                            <div style="color:#64748b;font-size:8.5px;">{{ $item->spesifikasi }}</div>
                        @endif
                    </td>
                    <td>{{ $item->subKategoriRkbu?->nama_sub_kategori_rkbu ?? '-' }}</td>
                    <td>{{ $item->unit?->nama_unit ?? '-' }}</td>
                    <td class="num">{{ number_format((float) $item->stok, 2, ',', '.') }}</td>
                    <td>{{ $item->satuan }}</td>
                    <td class="num">Rp {{ number_format((float) ($item->harga_satuan ?? 0), 0, ',', '.') }}</td>
                    <td class="num">{{ number_format((float) ($item->ppn ?? 0), 2, ',', '.') }}</td>
                    <td class="num">Rp {{ number_format($rowValue, 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="10" class="center">Tidak ada data stok persediaan.</td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr>
                <td colspan="9" class="num">Total Nilai Persediaan</td>
                <td class="num">Rp {{ number_format((float) $totalValue, 0, ',', '.') }}</td>
            </tr>
        </tfoot>
    </table>
</body>
</html>
