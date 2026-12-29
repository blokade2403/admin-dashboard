<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Ringkasan Anggaran Pagu Sub Kategori RKBU — {{ $source }}</title>
    <style>
        @page {
            margin: 12mm 12mm 14mm 12mm;
        }
        * {
            box-sizing: border-box;
        }
        body {
            margin: 0;
            font-family: DejaVu Sans, sans-serif;
            font-size: 8.5px;
            line-height: 1.4;
            color: #0f172a;
        }
        .header-box {
            border-bottom: 2px solid #1d4ed8;
            padding-bottom: 8px;
            margin-bottom: 12px;
        }
        .eyebrow {
            font-size: 7.5px;
            font-weight: bold;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: #1d4ed8;
            margin: 0 0 3px 0;
        }
        h1 {
            margin: 0;
            font-size: 13.5px;
            font-weight: bold;
            color: #0f172a;
        }
        .meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 6px;
        }
        .meta-table td {
            padding: 2px 0;
            font-size: 8px;
            color: #475569;
        }
        .meta-table td.right {
            text-align: right;
        }
        .source-pill {
            display: inline-block;
            padding: 1px 6px;
            border-radius: 3px;
            font-weight: bold;
            font-size: 8px;
        }
        .source-pill.blud {
            background: #dbeafe;
            color: #1e40af;
        }
        .source-pill.non-blud {
            background: #fef3c7;
            color: #92400e;
        }
        .summary-grid {
            width: 100%;
            border-collapse: separate;
            border-spacing: 6px 0;
            margin: 0 -6px 12px -6px;
        }
        .summary-card {
            width: 33.333%;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            background: #f8fafc;
            padding: 6px 8px;
            vertical-align: top;
        }
        .summary-card.highlight {
            background: #eff6ff;
            border-color: #bfdbfe;
        }
        .summary-label {
            display: block;
            font-size: 7px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #64748b;
            margin-bottom: 3px;
        }
        .summary-value {
            display: block;
            font-size: 10px;
            font-weight: bold;
            color: #0f172a;
        }
        table.report {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }
        table.report thead {
            display: table-header-group;
        }
        table.report tr {
            page-break-inside: avoid;
        }
        table.report th {
            background: #1e3a8a;
            color: #ffffff;
            padding: 6px 7px;
            font-size: 8px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            border: 1px solid #1e3a8a;
            text-align: left;
        }
        table.report th.num,
        table.report td.num {
            text-align: right;
            white-space: nowrap;
        }
        table.report td {
            padding: 5px 7px;
            border: 1px solid #dbe4f0;
            vertical-align: top;
            overflow-wrap: anywhere;
        }
        .lvl-0 td {
            background: #e0ecff;
            color: #1e3a8a;
            font-weight: bold;
            font-size: 8.5px;
        }
        .lvl-1 td {
            background: #eef5ff;
            color: #1e293b;
            font-weight: bold;
            font-size: 8.2px;
        }
        .lvl-2 td {
            background: #f8fafc;
            color: #1e293b;
            font-weight: bold;
            font-size: 8px;
        }
        .lvl-3 td {
            background: #fcfdff;
            color: #334155;
            font-weight: bold;
            font-size: 8px;
        }
        .lvl-4 td {
            background: #ffffff;
            color: #334155;
            font-weight: normal;
            font-size: 8px;
        }
        .indent-0 { padding-left: 4px; }
        .indent-1 { padding-left: 14px; }
        .indent-2 { padding-left: 24px; }
        .indent-3 { padding-left: 34px; }
        .indent-4 { padding-left: 44px; }
        .type-tag {
            display: inline-block;
            font-size: 6.8px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            padding: 1px 4px;
            border-radius: 2px;
            margin-right: 4px;
        }
        .lvl-0 .type-tag { background: #1d4ed8; color: #ffffff; }
        .lvl-1 .type-tag { background: #bae6fd; color: #075985; }
        .lvl-2 .type-tag { background: #e2e8f0; color: #334155; }
        .lvl-3 .type-tag { background: #e0e7ff; color: #3730a3; }
        .code-text {
            font-weight: bold;
            margin-right: 4px;
        }
        .lvl-4 .code-text {
            color: #475569;
        }
        table.report tfoot td {
            background: #0f172a;
            color: #ffffff;
            font-weight: bold;
            font-size: 8.5px;
            padding: 7px;
            border: 1px solid #0f172a;
        }
        .empty-row {
            text-align: center;
            padding: 18px;
            color: #64748b;
            font-style: italic;
        }
        .doc-footer {
            margin-top: 10px;
            font-size: 7.5px;
            color: #64748b;
        }
    </style>
</head>
<body>
    @php
        $formatRp = static fn ($amount): string => 'Rp ' . number_format((float) $amount, 0, ',', '.');
    @endphp

    <div class="header-box">
        <p class="eyebrow">Si-Penguin · Ringkasan Anggaran</p>
        <h1>Ringkasan Anggaran Pagu Sub Kategori RKBU ({{ $source }})</h1>
        <table class="meta-table">
            <tr>
                <td>
                    <strong>Tahun Anggaran:</strong> {{ $year?->nama_tahun_anggaran ?? '—' }}
                    @if($year?->fase?->nama_fase)
                        ({{ $year->fase->nama_fase }})
                    @endif
                    &nbsp;|&nbsp;
                    <strong>Sumber Dana:</strong>
                    <span class="source-pill {{ $source === 'BLUD' ? 'blud' : 'non-blud' }}">{{ $source }}</span>
                </td>
                <td class="right">
                    <strong>Tanggal Cetak:</strong> {{ $printedAt->format('d/m/Y H:i') }}
                </td>
            </tr>
        </table>
    </div>

    <table class="summary-grid">
        <tr>
            <td class="summary-card">
                <span class="summary-label">Pagu Anggaran ({{ $source }})</span>
                <span class="summary-value">{{ $formatRp($paguAnggaranTotal) }}</span>
            </td>
            <td class="summary-card highlight">
                <span class="summary-label">Total Pagu Sub Kategori RKBU</span>
                <span class="summary-value">{{ $formatRp($totalPaguSubkategori) }}</span>
            </td>
            <td class="summary-card">
                <span class="summary-label">Total Pagu Approval RKBU</span>
                <span class="summary-value">{{ $formatRp($totalPaguApproval) }}</span>
            </td>
        </tr>
    </table>

    <table class="report">
        <colgroup>
            <col style="width: 50%">
            <col style="width: 25%">
            <col style="width: 25%">
        </colgroup>
        <thead>
            <tr>
                <th style="width: 50%">Program / Kegiatan / Sub Kegiatan / Aktivitas / Sub Kategori RKBU</th>
                <th class="num" style="width: 25%">Pagu Sub Kategori RKBU</th>
                <th class="num" style="width: 25%">Pagu Approval RKBU</th>
            </tr>
        </thead>
        <tbody>
            @forelse($hierarchyRows as $row)
                <tr class="lvl-{{ $row['level'] }}">
                    <td>
                        <div class="indent-{{ $row['level'] }}">
                            @if($row['level'] < 4)
                                <span class="type-tag">{{ $row['type'] }}</span>
                            @endif
                            @if($row['code'] !== '' && $row['code'] !== '—')
                                <span class="code-text">{{ $row['code'] }}</span>
                            @endif
                            <span>{{ $row['name'] }}</span>
                        </div>
                    </td>
                    <td class="num">{{ $formatRp($row['pagu_subkategori']) }}</td>
                    <td class="num">{{ $formatRp($row['pagu_approval']) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="3" class="empty-row">
                        Belum ada data pagu sub kategori RKBU atau RKBU approved untuk sumber dana {{ $source }} pada tahun anggaran terpilih.
                    </td>
                </tr>
            @endforelse
        </tbody>
        @if($hierarchyRows->isNotEmpty())
            <tfoot>
                <tr>
                    <td>TOTAL KESELURUHAN ({{ strtoupper($source) }})</td>
                    <td class="num">{{ $formatRp($totalPaguSubkategori) }}</td>
                    <td class="num">{{ $formatRp($totalPaguApproval) }}</td>
                </tr>
            </tfoot>
        @endif
    </table>

    <p class="doc-footer">
        Dicetak oleh {{ $printedBy }} pada {{ $printedAt->format('d/m/Y H:i:s') }}.
        Kolom Pagu Approval RKBU menjumlahkan seluruh RKBU berstatus approved pada tahun anggaran dan sumber dana {{ $source }}.
    </p>
</body>
</html>
