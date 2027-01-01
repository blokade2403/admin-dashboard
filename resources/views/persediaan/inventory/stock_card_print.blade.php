<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kartu Stok Persediaan</title>
    <style>
        body { font-family: Inter, "Segoe UI", Arial, sans-serif; font-size: 12px; color: #0f172a; margin: 20px; }
        .no-print { margin-bottom: 16px; display: flex; gap: 8px; }
        .btn { padding: 8px 14px; border: 1px solid #cbd5e1; border-radius: 8px; background: #2563eb; color: #fff; font-weight: 600; cursor: pointer; text-decoration: none; }
        .card { border: 1px solid #cbd5e1; border-radius: 10px; padding: 18px; margin-bottom: 24px; page-break-inside: avoid; }
        .card h2 { margin: 0 0 6px; font-size: 16px; }
        .meta { margin: 0 0 12px; color: #475569; font-size: 12px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #cbd5e1; padding: 7px 9px; text-align: left; }
        th { background: #f1f5f9; font-size: 11px; text-transform: uppercase; }
        .num { text-align: right; white-space: nowrap; }
        .center { text-align: center; }
        @media print { .no-print { display: none; } body { margin: 0; } }
    </style>
</head>
<body>
    <div class="no-print">
        <button class="btn" type="button" onclick="window.print()">Cetak</button>
    </div>

    @forelse ($cards as $card)
        @php($item = $card->item)
        <section class="card">
            <h2>Kartu Stok — {{ $item->nama_barang }}</h2>
            <p class="meta">
                Kode: <strong>{{ $item->kode_barang }}</strong> &bull;
                Unit: <strong>{{ $item->unit?->nama_unit ?? '-' }}</strong> &bull;
                Satuan: <strong>{{ $item->satuan }}</strong> &bull;
                Stok Saat Ini: <strong>{{ number_format((float) $item->stok, 2, ',', '.') }}</strong> &bull;
                Dicetak: {{ $printedAt->format('d/m/Y H:i') }}
            </p>
            <table>
                <thead>
                    <tr>
                        <th style="width: 90px;">Tanggal</th>
                        <th style="width: 80px;">Jenis</th>
                        <th class="num" style="width: 90px;">Jumlah</th>
                        <th class="num" style="width: 90px;">Sebelum</th>
                        <th class="num" style="width: 90px;">Sesudah</th>
                        <th>Keterangan</th>
                        <th style="width: 140px;">Petugas</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($card->transactions as $trx)
                        <tr>
                            <td>{{ \Carbon\Carbon::parse($trx->tanggal)->format('d/m/Y') }}</td>
                            <td>{{ ucfirst($trx->jenis) }}</td>
                            <td class="num">{{ number_format((float) $trx->jumlah, 2, ',', '.') }}</td>
                            <td class="num">{{ number_format((float) $trx->stok_sebelum, 2, ',', '.') }}</td>
                            <td class="num"><strong>{{ number_format((float) $trx->stok_sesudah, 2, ',', '.') }}</strong></td>
                            <td>{{ $trx->keterangan ?: '—' }}</td>
                            <td>{{ $trx->actor?->nama ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="center">Belum ada transaksi untuk barang ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </section>
    @empty
        <p>Tidak ada kartu stok untuk ditampilkan.</p>
    @endforelse
</body>
</html>
