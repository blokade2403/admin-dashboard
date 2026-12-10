@php($pdfMode = $pdfMode ?? false)
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Laporan Tugas Perencanaan {{ $period->translatedFormat('F Y') }}</title>
    <style>
        *{box-sizing:border-box}body{margin:0;padding:28px;background:#f1f5f9;color:#1e293b;font:12px Arial,sans-serif}.report{max-width:900px;margin:0 auto;padding:28px;background:#fff;border:1px solid #e2e8f0;border-radius:12px}.report-head{display:flex;justify-content:space-between;align-items:flex-start;border-bottom:2px solid #2563eb;padding-bottom:16px;margin-bottom:18px}.report-head h1{margin:0 0 5px;font-size:20px}.report-head p{margin:0;color:#64748b}.report-meta{text-align:right;color:#64748b;line-height:1.7}.summary{display:flex;gap:10px;margin:16px 0}.summary div{flex:1;padding:12px;border:1px solid #e2e8f0;border-radius:8px;background:#f8fafc}.summary b,.summary span{display:block}.summary span{margin-top:5px;color:#64748b;font-size:10px}table{width:100%;border-collapse:collapse}th,td{padding:9px 8px;border:1px solid #e2e8f0;text-align:left;vertical-align:top}th{background:#eff6ff;color:#1e40af;font-size:9px;letter-spacing:.04em}td{line-height:1.45}.status{font-weight:bold}.done{color:#059669}.pending{color:#d97706}.signature{display:flex;justify-content:flex-end;margin-top:42px}.signature div{width:220px;text-align:center}.signature .space{height:65px}.no-print{max-width:900px;margin:0 auto 12px;display:flex;justify-content:flex-end;gap:8px}.no-print a,.no-print button{padding:9px 12px;border:1px solid #cbd5e1;border-radius:7px;background:#fff;color:#334155;text-decoration:none;cursor:pointer}.no-print .primary{border-color:#2563eb;background:#2563eb;color:#fff}
        @media print{body{padding:0;background:#fff}.report{max-width:none;padding:0;border:0;border-radius:0}.no-print{display:none!important}.summary div{break-inside:avoid}thead{display:table-header-group}tr{break-inside:avoid}}
    </style>
</head>
<body>
    @unless($pdfMode)<div class="no-print"><a href="{{ route('perencanaan.tugas.index', ['month' => $period->format('Y-m')]) }}">Kembali ke tugas</a><a href="{{ route('perencanaan.tugas.report.download', $period->format('Y-m')) }}" class="primary">Unduh PDF</a><button onclick="window.print()">Cetak</button></div>@endunless
    <main class="report">
        <header class="report-head"><div><h1>Laporan Tugas Perencanaan</h1><p>Rekap agenda dan penyelesaian tugas</p></div><div class="report-meta">Periode: <strong>{{ $period->translatedFormat('F Y') }}</strong><br>Nama: {{ $user->nama ?? $user->name ?? $user->username }}<br>Jabatan: {{ $position?->nama_jabatan ?? 'Perencana' }}</div></header>
        <section class="summary"><div><b>{{ $tasks->count() }}</b><span>Total tugas pada periode</span></div><div><b>{{ $tasks->filter(fn ($task) => $task->tanggal_selesai)->count() }}</b><span>Tugas selesai</span></div><div><b>{{ $tasks->filter(fn ($task) => !$task->tanggal_selesai)->count() }}</b><span>Belum selesai</span></div></section>
        <table><thead><tr><th>No.</th><th>Tanggal informasi</th><th>Informasi tugas</th><th>Tugas dari</th><th>Deadline</th><th>Status</th><th>Tanggal selesai</th></tr></thead><tbody>
        @forelse($tasks as $index => $task)<tr><td>{{ $index + 1 }}</td><td>{{ $task->tanggal_informasi->format('d-m-Y') }}</td><td>{{ $task->informasi_tugas }}@if($task->link_tugas)<br><small>{{ $task->link_tugas }}</small>@endif</td><td>{{ $task->tugas_dari }}</td><td>{{ $task->dateline_tugas->format('d-m-Y H:i') }}</td><td class="status {{ $task->tanggal_selesai ? 'done' : 'pending' }}">{{ $task->tanggal_selesai ? 'Selesai' : 'Belum selesai' }}</td><td>{{ $task->tanggal_selesai?->format('d-m-Y') ?? '—' }}</td></tr>@empty<tr><td colspan="7" style="text-align:center;color:#64748b">Tidak ada tugas pada periode ini.</td></tr>@endforelse
        </tbody></table>
        <div class="signature"><div>{{ now()->translatedFormat('d F Y') }}<br>Atasan / Penanggung Jawab<div class="space"></div><strong>{{ $supervisor?->nama ?? $supervisor?->name ?? '____________________' }}</strong><br>{{ $supervisorPosition?->nama_jabatan ?? '' }}</div></div>
    </main>
</body>
</html>
