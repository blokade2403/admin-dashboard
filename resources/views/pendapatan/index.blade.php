@extends('layouts.admin')

@section('title', 'Keuangan & Pendapatan')
@section('breadcrumb', 'Pelaporan / Keuangan & Pendapatan')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/pendapatan.css') }}?v=20261213-1">
@endpush

@section('content')
    @php
        $monthShort = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
            7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];
        $targetTotal = (float) ($summary['target_pendapatan'] ?? 0);
        $realizationTotal = (float) ($summary['realisasi_pendapatan'] ?? 0);
        $expenseTotal = (float) ($summary['realisasi_belanja'] ?? 0);
        $achievement = $targetTotal > 0 ? ($realizationTotal / $targetTotal) * 100 : 0;
        $monthlyIncome = array_fill(1, 12, 0.0);

        foreach ($targets as $target) {
            foreach ($monthlyIncome as $month => $total) {
                $monthlyIncome[$month] += (float) ($target->monthly[$month] ?? 0);
            }
        }

        $monthlyTarget = $targetTotal / 12;
        $chartMaximum = max(array_merge(
            [1, $monthlyTarget],
            array_values($monthlyIncome),
            array_values($expenseMonthly)
        ));
        $yearLabel = $year?->nama_tahun_anggaran ?? 'Belum dipilih';
    @endphp

    <div class="income-page">
        @if (session('success'))
            <div class="income-alert is-success" role="status">{{ session('success') }}</div>
        @endif
        @if ($errors->any())
            <div class="income-alert is-error" role="alert">{{ $errors->first() }}</div>
        @endif

        <header class="income-hero">
            <div class="income-hero-copy">
                <span class="income-eyebrow"><i></i> Modul Pendapatan BLUD</span>
                <h1>Laporan Keuangan &amp; Pendapatan</h1>
                <p>Pantau target, realisasi penerimaan, dan arus kas BLUD dalam satu tampilan.</p>
            </div>
            <div class="income-hero-tools">
                <nav class="income-jump-links" aria-label="Navigasi laporan">
                    <a href="#income-summary">Ringkasan</a>
                    <a href="#income-manage">Input data</a>
                    <a href="#income-chart">Grafik</a>
                    <a href="#income-table">Rincian</a>
                </nav>
                <form method="get" action="{{ route('pendapatan.index') }}" class="income-year-picker">
                    <label for="income-year">Tahun anggaran</label>
                    <select id="income-year" name="tahun_anggaran_id" onchange="this.form.submit()">
                        @forelse ($years as $option)
                            <option value="{{ $option->id }}" @selected($yearId === $option->id)>
                                {{ $option->nama_tahun_anggaran }}
                            </option>
                        @empty
                            <option value="">Belum ada tahun anggaran</option>
                        @endforelse
                    </select>
                </form>
            </div>
        </header>

        <section class="income-kpis" id="income-summary" aria-label="Ringkasan keuangan {{ $yearLabel }}">
            <article class="income-kpi">
                <div class="income-kpi-heading"><span>Belanja BLUD</span><i class="is-blue"><svg><use href="#icon-cart"/></svg></i></div>
                <strong>Rp {{ number_format($expenseTotal, 0, ',', '.') }}</strong>
                <small>Realisasi tahun anggaran {{ $yearLabel }}</small>
            </article>
            <article class="income-kpi">
                <div class="income-kpi-heading"><span>Target Pendapatan</span><i class="is-amber"><svg><use href="#icon-calendar"/></svg></i></div>
                <strong>Rp {{ number_format($targetTotal, 0, ',', '.') }}</strong>
                <small>{{ number_format($targets->count()) }} rekening · {{ $yearLabel }}</small>
            </article>
            <article class="income-kpi">
                <div class="income-kpi-heading"><span>Realisasi Pendapatan</span><i class="is-green"><svg><use href="#icon-chart"/></svg></i></div>
                <strong>Rp {{ number_format($realizationTotal, 0, ',', '.') }}</strong>
                <div class="income-kpi-progress">
                    <span>Capaian {{ number_format($achievement, 2, ',', '.') }}%</span>
                    <span class="income-progress-track"><i style="width: {{ min(100, max(0, $achievement)) }}%"></i></span>
                </div>
            </article>
            <article class="income-kpi">
                <div class="income-kpi-heading"><span>Selisih Arus Kas BLUD</span><i class="is-violet"><svg><use href="#icon-activity"/></svg></i></div>
                <strong class="{{ ($summary['selisih_kas'] ?? 0) < 0 ? 'is-negative' : '' }}">Rp {{ number_format((float) ($summary['selisih_kas'] ?? 0), 0, ',', '.') }}</strong>
                <small>Realisasi pendapatan dikurangi belanja</small>
            </article>
        </section>

        <section class="income-manage-card" id="income-manage">
            <header class="income-section-heading">
                <div>
                    <span class="income-eyebrow">Kelola data</span>
                    <h2>Input dan koreksi pendapatan</h2>
                </div>
                @if ($canManage)
                    <span class="income-manage-badge"><svg><use href="#icon-shield"/></svg> Akses pengelolaan aktif</span>
                @else
                    <span class="income-readonly-badge">Tampilan baca saja</span>
                @endif
            </header>

            @if ($canManage)
                <div class="income-tabs" role="tablist" aria-label="Pengelolaan data pendapatan">
                    <button class="is-active" type="button" role="tab" aria-selected="true" aria-controls="income-panel-realization" data-income-tab="realization">
                        <svg><use href="#icon-plus"/></svg> Input / Koreksi Realisasi
                    </button>
                    <button type="button" role="tab" aria-selected="false" aria-controls="income-panel-target" data-income-tab="target">
                        <svg><use href="#icon-calendar"/></svg> Target Tahunan
                    </button>
                    <button type="button" role="tab" aria-selected="false" aria-controls="income-panel-accounts" data-income-tab="accounts">
                        <svg><use href="#icon-folder"/></svg> Master Rekening
                    </button>
                </div>

                <div class="income-tab-panel" id="income-panel-realization" role="tabpanel">
                    @if ($targets->isNotEmpty())
                        <form method="post" action="{{ route('pendapatan.realisasi.save') }}" class="income-form-grid">
                            @csrf
                            <input type="hidden" name="tahun_anggaran_id" value="{{ $yearId }}">
                            <label class="income-field income-field-wide">
                                <span>Target rekening</span>
                                <select name="target_pendapatan_id" required>
                                    @foreach ($targets as $target)
                                        <option value="{{ $target->id }}">
                                            {{ $target->kode_rekening }} — {{ $target->nama_rekening }}
                                        </option>
                                    @endforeach
                                </select>
                            </label>
                            <label class="income-field">
                                <span>Bulan penerimaan</span>
                                <select name="bulan" required>
                                    @foreach ($months as $month => $label)
                                        <option value="{{ $month }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <label class="income-field">
                                <span>Nominal realisasi (Rp)</span>
                                <input name="jumlah_realisasi" type="number" min="0" step="0.01" placeholder="0" required>
                            </label>
                            <label class="income-field income-field-wide">
                                <span>Keterangan / nomor STS <small>(opsional)</small></span>
                                <input name="keterangan" type="text" maxlength="2000" placeholder="Tambahkan keterangan penerimaan...">
                            </label>
                            <div class="income-form-actions income-field-wide">
                                <p>Data akan disimpan sebagai realisasi rekening dan bulan yang dipilih.</p>
                                <button class="income-button is-green" type="submit"><svg><use href="#icon-check"/></svg> Simpan realisasi</button>
                            </div>
                        </form>
                    @else
                        <div class="income-empty-note">Buat target rekening terlebih dahulu sebelum mencatat realisasi.</div>
                    @endif
                </div>

                <div class="income-tab-panel" id="income-panel-target" role="tabpanel" hidden>
                    @if ($yearId && $accounts->isNotEmpty())
                        <form method="post" action="{{ route('pendapatan.target.save') }}" enctype="multipart/form-data" class="income-form-grid">
                            @csrf
                            <input type="hidden" name="tahun_anggaran_id" value="{{ $yearId }}">
                            <label class="income-field income-field-wide">
                                <span>Rekening pendapatan</span>
                                <select name="rekening_pendapatan_id" required>
                                    @foreach ($accounts as $account)
                                        <option value="{{ $account->id }}">
                                            {{ $account->kode_rekening }} — {{ $account->nama_rekening }}
                                        </option>
                                    @endforeach
                                </select>
                            </label>
                            <label class="income-field">
                                <span>Target tahunan (Rp)</span>
                                <input name="target_tahunan" type="number" min="0" step="0.01" placeholder="0" required>
                            </label>
                            <label class="income-field">
                                <span>Bukti surat target <small>(PDF/JPG/PNG, maks. 5 MB)</small></span>
                                <input name="lampiran_surat" type="file" accept=".pdf,.jpg,.jpeg,.png">
                            </label>
                            <div class="income-form-actions income-field-wide">
                                <p>Target bulanan pada grafik dihitung dari target tahunan dibagi 12.</p>
                                <button class="income-button is-blue" type="submit"><svg><use href="#icon-check"/></svg> Simpan target</button>
                            </div>
                        </form>
                    @else
                        <div class="income-empty-note">
                            @if (!$yearId)
                                Tahun anggaran belum tersedia. Tambahkan tahun anggaran sebelum mengatur target.
                            @else
                                Belum ada rekening aktif untuk diberi target.
                            @endif
                        </div>
                    @endif
                </div>

                <div class="income-tab-panel" id="income-panel-accounts" role="tabpanel" hidden>
                    <form method="post" action="{{ route('pendapatan.rekening.save') }}" class="income-form-grid income-add-account">
                        @csrf
                        <label class="income-field">
                            <span>Kode rekening <small>(Akun 4 atau SILPA)</small></span>
                            <input name="kode_rekening" type="text" maxlength="100" placeholder="Contoh: 4.1.04.16.02.0001" required>
                        </label>
                        <label class="income-field">
                            <span>Nama rekening</span>
                            <input name="nama_rekening" type="text" maxlength="255" placeholder="Nama rekening pendapatan..." required>
                        </label>
                        <label class="income-silpa-check"><input name="is_silpa" type="checkbox" value="1"> Tandai sebagai SILPA</label>
                        <div class="income-form-actions income-field-wide">
                            <p>Rekening baru akan tersedia untuk pengaturan target tahun anggaran.</p>
                            <button class="income-button is-dark" type="submit"><svg><use href="#icon-plus"/></svg> Tambah rekening</button>
                        </div>
                    </form>

                    <div class="income-account-list">
                        <h3>Rekening aktif <span>{{ number_format($accounts->count()) }}</span></h3>
                        @forelse ($accounts as $account)
                            <details class="income-account-edit">
                                <summary>
                                    <span><b>{{ $account->kode_rekening }}</b><small>{{ $account->nama_rekening }}</small></span>
                                    <span class="income-edit-label"><svg><use href="#icon-edit"/></svg> Koreksi</span>
                                </summary>
                                <form method="post" action="{{ route('pendapatan.rekening.update', $account->id) }}" class="income-account-edit-form">
                                    @csrf
                                    @method('PUT')
                                    <input type="hidden" name="tahun_anggaran_id" value="{{ $yearId }}">
                                    <label class="income-field"><span>Kode rekening</span><input name="kode_rekening" type="text" maxlength="100" value="{{ $account->kode_rekening }}" required></label>
                                    <label class="income-field"><span>Nama rekening</span><input name="nama_rekening" type="text" maxlength="255" value="{{ $account->nama_rekening }}" required></label>
                                    <label class="income-silpa-check"><input name="is_silpa" type="checkbox" value="1" @checked($account->is_silpa)> Tandai sebagai SILPA</label>
                                    <button class="income-button is-blue" type="submit">Simpan perubahan</button>
                                </form>
                            </details>
                        @empty
                            <p class="income-empty-note">Belum ada rekening pendapatan aktif.</p>
                        @endforelse
                    </div>
                </div>
            @else
                <p class="income-readonly-note">Input dan koreksi tersedia untuk pengguna dengan akses Bendahara atau Super Admin.</p>
            @endif
        </section>

        <section class="income-chart-card" id="income-chart">
            <header class="income-section-heading">
                <div>
                    <span class="income-eyebrow">Tren bulanan · {{ $yearLabel }}</span>
                    <h2>Grafik target dan arus kas BLUD</h2>
                    <p>Perbandingan target pendapatan bulanan, penerimaan, dan belanja BLUD.</p>
                </div>
                <div class="income-legend" aria-label="Keterangan grafik">
                    <span><i class="is-amber"></i> Target bulanan</span>
                    <span><i class="is-green"></i> Pendapatan</span>
                    <span><i class="is-blue"></i> Belanja BLUD</span>
                </div>
            </header>
            <div class="income-chart" role="img" aria-label="Grafik target dan realisasi pendapatan serta belanja BLUD per bulan">
                @foreach ($months as $month => $label)
                    @php
                        $chartValues = [
                            'target' => $monthlyTarget,
                            'income' => $monthlyIncome[$month] ?? 0,
                            'expense' => $expenseMonthly[$month] ?? 0,
                        ];
                    @endphp
                    <div class="income-chart-month">
                        <div class="income-chart-bars">
                            @foreach ($chartValues as $series => $value)
                                @php
                                    $height = $value > 0 ? max(3, ($value / $chartMaximum) * 100) : 0;
                                @endphp
                                <span class="income-chart-bar is-{{ $series }}" style="height: {{ $height }}%" title="{{ ucfirst($series) }}: Rp {{ number_format($value, 0, ',', '.') }}"></span>
                            @endforeach
                        </div>
                        <small>{{ $monthShort[$month] ?? $label }}</small>
                    </div>
                @endforeach
            </div>
        </section>

        <section class="income-table-card" id="income-table">
            <header class="income-table-heading">
                <div>
                    <span class="income-eyebrow">Rincian rekening</span>
                    <h2>Target dan realisasi pendapatan</h2>
                    <p>Koreksi target atau nilai realisasi bulanan langsung dari tabel.</p>
                </div>
                <div class="income-table-filters">
                    <label class="income-search"><svg><use href="#icon-search"/></svg><input type="search" id="income-search" placeholder="Cari kode atau nama rekening..." aria-label="Cari rekening pendapatan"></label>
                    <select id="income-filter" aria-label="Filter rekening">
                        <option value="all">Semua rekening</option>
                        <option value="targeted">Bertarget (&gt; Rp 0)</option>
                        <option value="no-realization">Belum ada realisasi</option>
                    </select>
                </div>
            </header>
            <div class="income-table-wrap">
                <table class="income-table">
                    <thead>
                        <tr>
                            <th class="income-account-col">Rekening pendapatan</th>
                            <th class="numeric">Target tahunan</th>
                            <th class="numeric">Total realisasi</th>
                            <th class="center">Capaian</th>
                            @foreach ($monthShort as $label)
                                <th class="numeric">{{ $label }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody id="income-table-body">
                        @forelse ($targets as $target)
                            @php
                                $rowRealization = (float) $target->total_realisasi;
                                $rowTarget = (float) $target->target_tahunan;
                                $rowAchievement = $rowTarget > 0 ? ($rowRealization / $rowTarget) * 100 : 0;
                            @endphp
                            <tr data-income-row data-code="{{ strtolower($target->kode_rekening) }}" data-name="{{ strtolower($target->nama_rekening) }}" data-target="{{ $rowTarget }}" data-realization="{{ $rowRealization }}">
                                <td class="income-account-col">
                                    <strong>{{ $target->nama_rekening }}</strong>
                                    <small>{{ $target->kode_rekening }}@if($target->is_silpa)<span class="income-silpa-tag">SILPA</span>@endif</small>
                                    @if ($target->lampiran_surat_path)
                                        <a class="income-proof-link" href="{{ \Illuminate\Support\Facades\Storage::url($target->lampiran_surat_path) }}" target="_blank" rel="noopener">Lihat bukti surat target</a>
                                    @endif
                                </td>
                                <td class="numeric income-target-cell">
                                    <strong>Rp {{ number_format($rowTarget, 0, ',', '.') }}</strong>
                                    @if ($canManage)
                                        <details class="income-cell-edit">
                                            <summary>Edit target</summary>
                                            <form method="post" action="{{ route('pendapatan.target.update', $target->id) }}" enctype="multipart/form-data">
                                                @csrf
                                                @method('PUT')
                                                <input type="hidden" name="tahun_anggaran_id" value="{{ $yearId }}">
                                                <label>Target baru (Rp)<input name="target_tahunan" type="number" min="0" step="0.01" value="{{ $rowTarget }}" required></label>
                                                <label>Bukti surat (opsional)<input name="lampiran_surat" type="file" accept=".pdf,.jpg,.jpeg,.png"></label>
                                                <button type="submit" class="income-button is-blue">Simpan target</button>
                                            </form>
                                        </details>
                                    @endif
                                </td>
                                <td class="numeric income-realization-cell">
                                    <strong>Rp {{ number_format($rowRealization, 0, ',', '.') }}</strong>
                                </td>
                                <td class="center">
                                    <span class="income-achievement {{ $rowAchievement >= 100 ? 'is-complete' : ($rowAchievement > 0 ? 'is-progress' : '') }}">
                                        {{ number_format($rowAchievement, 1, ',', '.') }}%
                                    </span>
                                </td>
                                @foreach ($months as $month => $label)
                                    @php($monthValue = (float) ($target->monthly[$month] ?? 0))
                                    <td class="numeric income-month-cell" data-month-value="{{ $monthValue }}">
                                        @if ($canManage)
                                            <details class="income-cell-edit income-month-edit">
                                                <summary>{{ $monthValue > 0 ? 'Rp ' . number_format($monthValue, 0, ',', '.') : '—' }}</summary>
                                                <form method="post" action="{{ route('pendapatan.realisasi.save') }}">
                                                    @csrf
                                                    <input type="hidden" name="tahun_anggaran_id" value="{{ $yearId }}">
                                                    <input type="hidden" name="target_pendapatan_id" value="{{ $target->id }}">
                                                    <input type="hidden" name="bulan" value="{{ $month }}">
                                                    <label>Realisasi {{ $label }} (Rp)<input name="jumlah_realisasi" type="number" min="0" step="0.01" value="{{ $monthValue }}" required></label>
                                                    <label>Keterangan<input name="keterangan" type="text" maxlength="2000" value="{{ $target->realizationRows[$month]->keterangan ?? '' }}"></label>
                                                    <button type="submit" class="income-button is-blue">Simpan realisasi</button>
                                                </form>
                                            </details>
                                        @else
                                            <span>{{ $monthValue > 0 ? 'Rp ' . number_format($monthValue, 0, ',', '.') : '—' }}</span>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @empty
                            <tr><td class="income-empty-row" colspan="16">Belum ada target rekening untuk tahun anggaran ini.</td></tr>
                        @endforelse
                    </tbody>
                    @if ($targets->isNotEmpty())
                        <tfoot>
                            <tr>
                                <th class="income-account-col">Total <span data-income-total-count>{{ $targets->count() }} rekening</span></th>
                                <td class="numeric" data-income-total-target>Rp {{ number_format($targetTotal, 0, ',', '.') }}</td>
                                <td class="numeric" data-income-total-realization>Rp {{ number_format($realizationTotal, 0, ',', '.') }}</td>
                                <td class="center" data-income-total-achievement>{{ number_format($achievement, 1, ',', '.') }}%</td>
                                @foreach ($months as $month => $label)
                                    <td class="numeric" data-income-total-month="{{ $month }}">Rp {{ number_format($monthlyIncome[$month] ?? 0, 0, ',', '.') }}</td>
                                @endforeach
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
            <footer class="income-table-footer">
                <span>Geser tabel ke samping untuk melihat seluruh rincian bulanan.</span>
                <span>Data tahun anggaran {{ $yearLabel }}</span>
            </footer>
        </section>
    </div>
@endsection

@push('scripts')
    <script>
        (() => {
            const tabButtons = Array.from(document.querySelectorAll('[data-income-tab]'));
            const panels = Array.from(document.querySelectorAll('.income-tab-panel'));

            tabButtons.forEach((button) => {
                button.addEventListener('click', () => {
                    tabButtons.forEach((tab) => {
                        const active = tab === button;
                        tab.classList.toggle('is-active', active);
                        tab.setAttribute('aria-selected', active ? 'true' : 'false');
                    });
                    panels.forEach((panel) => {
                        panel.hidden = panel.id !== button.getAttribute('aria-controls');
                    });
                });
            });

            const search = document.getElementById('income-search');
            const filter = document.getElementById('income-filter');
            const rows = Array.from(document.querySelectorAll('[data-income-row]'));

            const formatRupiah = (value) => `Rp ${new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(value)}`;

            function filterRows() {
                const keyword = (search?.value || '').trim().toLocaleLowerCase('id-ID');
                const mode = filter?.value || 'all';
                const visible = rows.filter((row) => {
                    const target = Number(row.dataset.target || 0);
                    const realization = Number(row.dataset.realization || 0);
                    const matchesSearch = `${row.dataset.code || ''} ${row.dataset.name || ''}`.includes(keyword);
                    const matchesFilter = mode === 'targeted' ? target > 0 : (mode === 'no-realization' ? realization === 0 : true);
                    row.hidden = !(matchesSearch && matchesFilter);
                    return !row.hidden;
                });

                const totals = visible.reduce((result, row) => {
                    result.target += Number(row.dataset.target || 0);
                    result.realization += Number(row.dataset.realization || 0);
                    row.querySelectorAll('[data-month-value]').forEach((cell, index) => {
                        result.months[index] = (result.months[index] || 0) + Number(cell.dataset.monthValue || 0);
                    });
                    return result;
                }, { target: 0, realization: 0, months: [] });
                const percent = totals.target > 0 ? totals.realization / totals.target * 100 : 0;
                const count = document.querySelector('[data-income-total-count]');
                const totalTarget = document.querySelector('[data-income-total-target]');
                const totalRealization = document.querySelector('[data-income-total-realization]');
                const totalAchievement = document.querySelector('[data-income-total-achievement]');

                if (count) count.textContent = `${visible.length} rekening`;
                if (totalTarget) totalTarget.textContent = formatRupiah(totals.target);
                if (totalRealization) totalRealization.textContent = formatRupiah(totals.realization);
                if (totalAchievement) totalAchievement.textContent = `${percent.toLocaleString('id-ID', { maximumFractionDigits: 1 })}%`;
                document.querySelectorAll('[data-income-total-month]').forEach((cell) => {
                    cell.textContent = formatRupiah(totals.months[Number(cell.dataset.incomeTotalMonth) - 1] || 0);
                });
            }

            search?.addEventListener('input', filterRows);
            filter?.addEventListener('change', filterRows);
        })();
    </script>
@endpush
