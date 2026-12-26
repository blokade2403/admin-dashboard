<?php

namespace App\Services\Workflow;

use App\Models\MasterBackend\SettingInput\PaguAnggaran;
use App\Models\MasterBackend\SettingInput\PaguAnggaranHistory;
use App\Models\MasterBackend\SettingInput\TahunAnggaran;
use App\Models\MasterBackend\SettingRkbu\RekeningBelanja;
use App\Models\MasterBackend\SettingRkbu\SubKategoriRkbu;
use App\Models\MasterBackend\SettingRkbu\SumberDana;
use App\Models\Rkbu\Rkbu;
use App\Models\Rkbu\RkbuChangeRequest;
use App\Models\UsulanBelanja\UsulanBelanja;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaguAnggaranService
{
    private const DETAIL_TABLES = [
        'rkbu_detail_barjass',
        'rkbu_detail_modals',
        'rkbu_detail_modal_alkes',
        'rkbu_detail_persediaans',
        'rkbu_detail_pegawais',
    ];

    public function phaseOrder(?string $tahunAnggaranId = null): int
    {
        $tahun = TahunAnggaran::query()
            ->with('fase')
            ->when($tahunAnggaranId, fn ($query) => $query->whereKey($tahunAnggaranId))
            ->when(! $tahunAnggaranId, fn ($query) => $query->where('status', 'aktif'))
            ->first();

        return (int) ($tahun?->fase?->urutan ?? 1);
    }

    public function isAdministrator($user = null): bool
    {
        $user ??= auth()->user();

        return $user && $user->roles()->whereIn('nama_role', ['Administrator', 'Super Admin'])->exists();
    }

    public function assertRkbuEditableByCurrentUser(Rkbu $rkbu): void
    {
        if ($this->phaseOrder($rkbu->tahun_anggaran_id) >= 2 && ! $this->isAdministrator()) {
            abort(403, 'Pada fase perubahan, perubahan RKBU harus dilakukan oleh Administrator.');
        }
    }

    public function assertCreateAllowedByCurrentUser(?string $tahunAnggaranId = null): void
    {
        if ($this->phaseOrder($tahunAnggaranId) >= 2 && ! $this->isAdministrator()) {
            abort(403, 'Pada fase perubahan, penambahan RKBU harus dilakukan oleh Administrator.');
        }
    }

    public function resolveAccountId(Rkbu $rkbu): ?string
    {
        $rkbu->loadMissing(['subKategoriRkbu.sub_kategori_rekening', 'subKegiatan', 'jenisBelanja']);
        // Match the full displayed subcategory code first. The related subcategory
        // ledger can be only a broad code (for example 5.1), shared by many accounts.
        $subcategoryCode = trim((string) $rkbu->subKategoriRkbu?->kode_sub_kategori_rkbu, '.');
        if ($subcategoryCode !== '') {
            $exactAccountId = DB::table('rekening_belanjas')
                ->join('aktivitas', 'aktivitas.id_aktivitas', '=', 'rekening_belanjas.id_aktivitas')
                ->join('sub_kegiatans', 'sub_kegiatans.id_sub_kegiatan', '=', 'aktivitas.id_sub_kegiatan')
                ->where('rekening_belanjas.kode_rekening_belanja', $subcategoryCode)
                ->when($rkbu->sub_kegiatan_id, fn ($query) => $query->where('sub_kegiatans.id_sub_kegiatan', $rkbu->sub_kegiatan_id))
                ->when($rkbu->sumber_dana_id, fn ($query) => $query->where('sub_kegiatans.id_sumber_dana', $rkbu->sumber_dana_id))
                ->value('rekening_belanjas.id_kode_rekening_belanja');
            if ($exactAccountId) {
                return (string) $exactAccountId;
            }
        }

        // Keep compatibility with legacy rows that stored a direct account ID.
        $direct = $rkbu->getAttribute('id_kode_rekening_belanja');
        if ($direct) {
            return (string) $direct;
        }

        // Barjas and other grouped RKBU records use the ledger code stored on
        // jenis_belanja, while their subcategory may be a more detailed code.
        $jenisBelanjaCode = trim((string) $rkbu->jenisBelanja?->kode_jenis_belanja, '.');
        $subcategoryMajorCode = implode('.', array_slice(explode('.', $subcategoryCode), 0, 3));
        $jenisBelanjaMajorCode = implode('.', array_slice(explode('.', $jenisBelanjaCode), 0, 3));
        if ($jenisBelanjaCode !== '' && $jenisBelanjaMajorCode === $subcategoryMajorCode) {
            $jenisBelanjaAccountId = DB::table('rekening_belanjas')
                ->join('aktivitas', 'aktivitas.id_aktivitas', '=', 'rekening_belanjas.id_aktivitas')
                ->join('sub_kegiatans', 'sub_kegiatans.id_sub_kegiatan', '=', 'aktivitas.id_sub_kegiatan')
                ->where('rekening_belanjas.kode_rekening_belanja', $jenisBelanjaCode)
                ->when($rkbu->sub_kegiatan_id, fn ($query) => $query->where('sub_kegiatans.id_sub_kegiatan', $rkbu->sub_kegiatan_id))
                ->when($rkbu->sumber_dana_id, fn ($query) => $query->where('sub_kegiatans.id_sumber_dana', $rkbu->sumber_dana_id))
                ->value('rekening_belanjas.id_kode_rekening_belanja');
            if ($jenisBelanjaAccountId) {
                return (string) $jenisBelanjaAccountId;
            }
        }

        // The linked subcategory ledger may be broad (for example 5.1). When
        // the category identifies a more specific spending group (for example
        // Barjas 5.1.02), keep that prefix so it cannot resolve to another group
        // such as Pegawai 5.1.01.
        $subAccountCode = $jenisBelanjaCode !== '' && $jenisBelanjaMajorCode === $subcategoryMajorCode
            ? $jenisBelanjaMajorCode
            : ($rkbu->subKategoriRkbu?->sub_kategori_rekening?->kode_sub_kategori_rekening
                ?: ($subcategoryCode !== '' ? rtrim($subcategoryCode, 'Xx.') : null));
        if (! $subAccountCode) {
            return null;
        }

        $query = DB::table('rekening_belanjas')
            ->join('aktivitas', 'aktivitas.id_aktivitas', '=', 'rekening_belanjas.id_aktivitas')
            ->join('sub_kegiatans', 'sub_kegiatans.id_sub_kegiatan', '=', 'aktivitas.id_sub_kegiatan')
            ->where(function ($query) use ($subAccountCode) {
                $query->where('rekening_belanjas.kode_rekening_belanja', 'like', $subAccountCode . '%')
                    ->orWhereRaw('? LIKE CONCAT(rekening_belanjas.kode_rekening_belanja, ".%")', [$subAccountCode]);
            })
            ->when($rkbu->sub_kegiatan_id, fn ($query) => $query->where('sub_kegiatans.id_sub_kegiatan', $rkbu->sub_kegiatan_id))
            ->when($rkbu->sumber_dana_id, fn ($query) => $query->where('sub_kegiatans.id_sumber_dana', $rkbu->sumber_dana_id))
            ->when(! $rkbu->sub_kegiatan_id && $rkbu->tahun_anggaran_id && $rkbu->sumberDana?->nama_sumber_dana, function ($query) use ($rkbu) {
                $query->orderByRaw(
                    'EXISTS (SELECT 1 FROM pagu_anggarans pa WHERE pa.id_kode_rekening_belanja = rekening_belanjas.id_kode_rekening_belanja AND pa.tahun_anggaran_id = ? AND pa.jenis_sumber_dana = ?) DESC',
                    [$rkbu->tahun_anggaran_id, $rkbu->sumberDana->nama_sumber_dana],
                );
            })
            ->orderByRaw('LENGTH(rekening_belanjas.kode_rekening_belanja) DESC');

        return $query->value('rekening_belanjas.id_kode_rekening_belanja');
    }

    public function detailTotal(Rkbu $rkbu): float
    {
        return collect(self::DETAIL_TABLES)->sum(fn ($table) => (float) DB::table($table)
            ->where('rkbu_id', $rkbu->id)
            ->sum('total_anggaran'));
    }

    public function totalRkbuForAccount(string $tahunId, string $accountId, ?string $excludeRkbuId = null, ?string $fundingSource = null): float
    {
        $total = 0.0;
        $pagu = $this->paguForAccount($tahunId, $accountId, $fundingSource);
        if (! $pagu) {
            return $total;
        }
        $accountCodes = RekeningBelanja::query()->pluck('kode_rekening_belanja', 'id_kode_rekening_belanja');
        $rkbUs = Rkbu::query()
            ->where('tahun_anggaran_id', $tahunId)
            ->whereIn('status', ['proses', 'approved', 'revision'])
            ->when($excludeRkbuId, fn ($query) => $query->where('id', '<>', $excludeRkbuId))
            ->with(['subKategoriRkbu.sub_kategori_rekening', 'subKegiatan.sumber_danas', 'sumberDana', 'rekeningBelanja.aktivitas.sub_kegiatan.sumber_danas', 'jenisBelanja']);

        foreach ($rkbUs->cursor() as $rkbu) {
            if ($this->accountIsWithinPagu($this->resolveAccountId($rkbu), $pagu, $accountCodes)
                && $this->rkbuMatchesFundingSource($rkbu, $fundingSource ?? $pagu->jenis_sumber_dana)) {
                $total += $this->detailTotal($rkbu);
            }
        }

        return $total;
    }

    public function approvedRkbuForAccount(string $tahunId, string $accountId, ?string $fundingSource = null, ?string $excludeRkbuId = null): float
    {
        $total = 0.0;
        $pagu = $this->paguForAccount($tahunId, $accountId, $fundingSource);
        if (! $pagu) {
            return $total;
        }

        $accountCodes = RekeningBelanja::query()->pluck('kode_rekening_belanja', 'id_kode_rekening_belanja');
        $rkbUs = Rkbu::query()
            ->where('tahun_anggaran_id', $tahunId)
            ->where('status', 'approved')
            ->when($excludeRkbuId, fn ($query) => $query->where('id', '<>', $excludeRkbuId))
            ->with(['subKategoriRkbu.sub_kategori_rekening', 'subKegiatan.sumber_danas', 'sumberDana', 'rekeningBelanja.aktivitas.sub_kegiatan.sumber_danas', 'jenisBelanja']);

        foreach ($rkbUs->cursor() as $rkbu) {
            if ($this->accountIsWithinPagu($this->resolveAccountId($rkbu), $pagu, $accountCodes)
                && $this->rkbuMatchesFundingSource($rkbu, $fundingSource ?? $pagu->jenis_sumber_dana)) {
                $total += $this->detailTotal($rkbu);
            }
        }

        return $total;
    }

    public function assertSubcategoryPaguAvailableForSubmission(Rkbu $rkbu): void
    {
        $phaseOrder = $this->phaseOrder($rkbu->tahun_anggaran_id);
        $isAdditionChangeRequest = RkbuChangeRequest::query()
            ->where('rkbu_id', $rkbu->id)
            ->where('jenis_permintaan', 'penambahan')
            ->exists();

        if ($phaseOrder === 2 || ($phaseOrder !== 1 && ! $isAdditionChangeRequest)) {
            return;
        }

        $rkbu->loadMissing(['subKategoriRkbu', 'sumberDana', 'subKegiatan.sumber_danas', 'rekeningBelanja.aktivitas.sub_kegiatan.sumber_danas']);
        $source = $this->fundingSourceForSubcategoryPagu($rkbu);
        $paguQuery = DB::table('pagu_subkategori_rkbus')
            ->where('tahun_anggaran_id', $rkbu->tahun_anggaran_id)
            ->where('sub_kategori_rkbu_id', $rkbu->sub_kategori_rkbu_id)
            ->where('jenis_sumber_dana', $source);
        $pagu = $paguQuery->lockForUpdate()->value('jumlah_pagu');

        if ($pagu === null) {
            if ($isAdditionChangeRequest) {
                $subcatLabel = trim(
                    ($rkbu->subKategoriRkbu?->kode_sub_kategori_rkbu ? $rkbu->subKategoriRkbu->kode_sub_kategori_rkbu . ' - ' : '')
                    . ($rkbu->subKategoriRkbu?->nama_sub_kategori_rkbu ?? 'terpilih')
                );
                throw new \RuntimeException(
                    'Tidak bisa ajukan RKBU. Konfirmasi ke administrator, sub kategori RKBU "' . $subcatLabel . '" (' . $source . ') belum di setting.'
                );
            }

            throw new \RuntimeException('Pagu subkategori RKBU untuk sumber dana ' . $source . ' belum ditetapkan. RKBU belum dapat diajukan pada fase perencanaan.');
        }

        $reserved = Rkbu::query()
            ->where('tahun_anggaran_id', $rkbu->tahun_anggaran_id)
            ->where('sub_kategori_rkbu_id', $rkbu->sub_kategori_rkbu_id)
            ->whereIn('status', ['proses', 'approved', 'revision'])
            ->where('id', '<>', $rkbu->id)
            ->with(['sumberDana', 'subKegiatan.sumber_danas', 'rekeningBelanja.aktivitas.sub_kegiatan.sumber_danas'])
            ->get()
            ->filter(fn (Rkbu $item) => $this->rkbuMatchesFundingSource($item, $source))
            ->sum(fn (Rkbu $item) => $this->detailTotal($item));
        // Compare whole cents so harmless floating point residue does not
        // reject a submission whose displayed amount exactly matches its pagu.
        $paguCents = (int) round((float) $pagu * 100);
        $reservedCents = (int) round($reserved * 100);
        $currentCents = (int) round($this->detailTotal($rkbu) * 100);
        $remainingCents = max(0, $paguCents - $reservedCents);

        if ($reservedCents + $currentCents > $paguCents) {
            $remaining = $remainingCents / 100;
            $shortfall = max(0, $currentCents - $remainingCents) / 100;
            $currentTotal = $currentCents / 100;
            throw new \RuntimeException('Pengajuan ditolak: sisa pagu subkategori untuk pengajuan Rp ' . number_format($remaining, 0, ',', '.') . ', sedangkan total RKBU ini Rp ' . number_format($currentTotal, 0, ',', '.') . '. Kekurangan pagu Rp ' . number_format($shortfall, 0, ',', '.') . '.');
        }
    }

    public function accountSummary(?string $tahunId, string $module = 'all'): array
    {
        if (! $tahunId) {
            return [];
        }

        $pagus = PaguAnggaran::query()
            ->with('rekeningBelanja.aktivitas.sub_kegiatan.sumber_danas')
            ->where('tahun_anggaran_id', $tahunId)
            ->get();
        $rkbUs = Rkbu::query()
            ->where('tahun_anggaran_id', $tahunId)
            ->where('status', 'approved')
            ->with([
                'subKategoriRkbu.kategori.jenis_kategori_rkbu',
                'subKategoriRkbu.sub_kategori_rekening',
                'jenisKategoriRkbu',
                'sumberDana',
                'subKegiatan.sumber_danas',
                'rekeningBelanja.aktivitas.sub_kegiatan.sumber_danas',
                'jenisBelanja',
            ])
            ->get();
        $accountCodes = RekeningBelanja::query()
            ->pluck('kode_rekening_belanja', 'id_kode_rekening_belanja');

        // Resolve each RKBU/account combination once. The same subcategory,
        // activity, and funding source commonly occur on many approved rows.
        $accountResolutionCache = [];
        $resolvedAccountIds = [];
        foreach ($rkbUs as $rkbu) {
            $cacheKey = implode('|', [
                $rkbu->subKategoriRkbu?->kode_sub_kategori_rkbu ?? '',
                $rkbu->sub_kegiatan_id ?? '',
                $rkbu->sumber_dana_id ?? '',
                $rkbu->getAttribute('id_kode_rekening_belanja') ?? '',
                $rkbu->jenisBelanja?->kode_jenis_belanja ?? '',
                $rkbu->subKategoriRkbu?->sub_kategori_rekening?->kode_sub_kategori_rekening ?? '',
            ]);
            if (! array_key_exists($cacheKey, $accountResolutionCache)) {
                $accountResolutionCache[$cacheKey] = $this->resolveAccountId($rkbu);
            }
            $resolvedAccountIds[(string) $rkbu->getKey()] = $accountResolutionCache[$cacheKey];
        }

        // Aggregate each detail table in bulk rather than issuing up to five
        // extra queries for every approved RKBU while building the summary.
        $detailTotals = [];
        $approvedIds = $rkbUs->modelKeys();
        foreach (self::DETAIL_TABLES as $table) {
            foreach (array_chunk($approvedIds, 500) as $idChunk) {
                if ($idChunk === []) {
                    continue;
                }
                $tableTotals = DB::table($table)
                    ->select('rkbu_id', DB::raw('SUM(total_anggaran) as total'))
                    ->whereIn('rkbu_id', $idChunk)
                    ->groupBy('rkbu_id')
                    ->get();
                foreach ($tableTotals as $row) {
                    $id = (string) $row->rkbu_id;
                    $detailTotals[$id] = ($detailTotals[$id] ?? 0) + (float) $row->total;
                }
            }
        }

        return $pagus->map(function (PaguAnggaran $pagu) use ($pagus, $rkbUs, $module, $accountCodes, $resolvedAccountIds, $detailTotals) {
            if (! $this->paguMatchesModule($pagu, $module)) {
                return null;
            }

            $approvedTotal = 0.0;

            foreach ($rkbUs as $rkbu) {
                $rkbuAccountId = $resolvedAccountIds[(string) $rkbu->getKey()] ?? null;
                $matchesAccount = $this->accountIsWithinPagu($rkbuAccountId, $pagu, $accountCodes);

                // Some BLUD budgets use 5.1.02.99.99.9999 as a single
                // Barang dan Jasa allocation. Utility bills keep their own
                // 5.1.02.02.* account codes, so they need this aggregate fallback.
                if (! $matchesAccount && $this->isBarjasAggregatePagu($pagu)) {
                    $hasSpecificPagu = $pagus->contains(function (PaguAnggaran $candidate) use ($pagu, $rkbuAccountId, $accountCodes) {
                        return $candidate->id !== $pagu->id
                            && mb_strtolower((string) $candidate->jenis_sumber_dana) === mb_strtolower((string) $pagu->jenis_sumber_dana)
                            && $this->accountIsWithinPagu($rkbuAccountId, $candidate, $accountCodes);
                    });

                    $matchesAccount = ! $hasSpecificPagu;
                }

                if (
                    ! $matchesAccount
                    || ! $this->rkbuMatchesModule($rkbu, $module)
                    || ! $this->rkbuMatchesFundingSource($rkbu, $pagu->jenis_sumber_dana)
                ) {
                    continue;
                }

                $approvedTotal += $detailTotals[(string) $rkbu->getKey()] ?? 0;
            }

            return [
                    'rekening' => trim(($pagu->rekeningBelanja?->kode_rekening_belanja ?? '') . ' - ' . ($pagu->rekeningBelanja?->nama_rekening_belanja ?? '')),
                    'pagu' => (float) $pagu->jumlah_pagu,
                    'approved_total' => $approvedTotal,
                    'selisih' => (float) $pagu->jumlah_pagu - $approvedTotal,
                ];
            })
            ->filter()
            ->values()
            ->all();
    }

    private function accountIsWithinPagu(?string $rkbuAccountId, PaguAnggaran $pagu, $accountCodes): bool
    {
        if (! $rkbuAccountId) {
            return false;
        }

        if ($rkbuAccountId === $pagu->id_kode_rekening_belanja) {
            return true;
        }

        $paguCode = trim((string) $pagu->rekeningBelanja?->kode_rekening_belanja, '.');
        $rkbuCode = trim((string) $accountCodes->get($rkbuAccountId), '.');

        return $paguCode !== ''
            && $rkbuCode !== ''
            && str_starts_with($rkbuCode, $paguCode . '.');
    }

    private function rkbuMatchesModule(Rkbu $rkbu, string $module): bool
    {
        if ($module === 'all') {
            return true;
        }

        $category = mb_strtolower((string) (
            $rkbu->jenisKategoriRkbu?->nama_jenis_kategori_rkbu
            ?? $rkbu->subKategoriRkbu?->kategori?->jenis_kategori_rkbu?->nama_jenis_kategori_rkbu
        ));

        $keywords = match ($module) {
            'barjas', 'persediaan' => ['barang jasa', 'barang dan jasa', 'barang persediaan', 'persediaan'],
            'pegawai' => ['pegawai'],
            // The combined modal approval page must include every modal class,
            // including equipment and machinery categories without "kantor"/"alkes".
            'modal' => ['modal'],
            'modal-kantor', 'modal-alkes' => ['modal kantor', 'modal kantor lainnya', 'modal alat kesehatan', 'modal alkes'],
            default => [],
        };

        return collect($keywords)->contains(fn (string $keyword) => str_contains($category, $keyword));
    }

    private function paguMatchesModule(PaguAnggaran $pagu, string $module): bool
    {
        if ($module === 'all') {
            return true;
        }

        $label = mb_strtolower(implode(' ', [
            $pagu->rekeningBelanja?->kode_rekening_belanja ?? '',
            $pagu->rekeningBelanja?->nama_rekening_belanja ?? '',
        ]));

        return match ($module) {
            'barjas', 'persediaan' => str_contains($label, 'barang dan jasa')
                || str_contains($label, 'barang/jasa'),
            'pegawai' => str_contains($label, 'belanja pegawai') || preg_match('/\\b5\\.1\\.01\\b/', $label) === 1,
            'modal', 'modal-kantor', 'modal-alkes' => str_contains($label, 'belanja modal')
                || preg_match('/\\b5\\.2(?:\\.|\\b)/', $label) === 1,
            default => false,
        };
    }

    private function isBarjasAggregatePagu(PaguAnggaran $pagu): bool
    {
        return trim((string) $pagu->rekeningBelanja?->kode_rekening_belanja, '.') === '5.1.02.99.99.9999'
            && str_contains(mb_strtolower((string) $pagu->rekeningBelanja?->nama_rekening_belanja), 'barang dan jasa');
    }

    public function rkbuMatchesFundingSource(Rkbu $rkbu, string $paguFundingSource): bool
    {
        $source = mb_strtolower((string) (
            $rkbu->sumberDana?->nama_sumber_dana
            ?? $rkbu->subKegiatan?->sumber_danas?->nama_sumber_dana
            ?? $rkbu->rekeningBelanja?->aktivitas?->sub_kegiatan?->sumber_danas?->nama_sumber_dana
        ));
        $paguSource = mb_strtolower($paguFundingSource);
        if ($source === '') {
            return false;
        }

        $isBlud = str_contains($source, 'blud') && ! str_contains($source, 'non blud');

        if (str_contains($paguSource, 'non blud')) {
            return ! $isBlud;
        }

        if (str_contains($paguSource, 'blud')) {
            return $isBlud;
        }

        return $source === $paguSource;
    }

    public function totalUsulanForAccount(string $tahunId, string $accountId, ?string $excludeUsulanId = null, ?string $fundingSource = null): float
    {
        $pagu = $this->paguForAccount($tahunId, $accountId, $fundingSource);
        if (! $pagu) {
            return 0.0;
        }
        $accountCodes = RekeningBelanja::query()->pluck('kode_rekening_belanja', 'id_kode_rekening_belanja');
        $total = 0.0;
        $items = DB::table('usulan_belanja_items as items')
            ->join('usulan_belanjas as usulan', 'usulan.id', '=', 'items.usulan_belanja_id')
            ->join('rkbus', 'rkbus.id', '=', 'items.rkbu_id')
            ->where('rkbus.tahun_anggaran_id', $tahunId)
            ->whereIn('usulan.status_usulan', ['proses', 'approved'])
            ->when($excludeUsulanId, fn ($query) => $query->where('usulan.id', '<>', $excludeUsulanId))
            ->select('items.*', 'rkbus.id as related_rkbu_id')
            ->get();
        $rkbUs = Rkbu::query()->with(['subKategoriRkbu.sub_kategori_rekening', 'subKegiatan.sumber_danas', 'sumberDana', 'rekeningBelanja.aktivitas.sub_kegiatan.sumber_danas', 'jenisBelanja'])
            ->whereIn('id', $items->pluck('related_rkbu_id')->unique())->get()->keyBy('id');

        foreach ($items as $item) {
            $rkbu = $rkbUs->get($item->related_rkbu_id);
            if ($rkbu && $this->accountIsWithinPagu($this->resolveAccountId($rkbu), $pagu, $accountCodes)
                && $this->rkbuMatchesFundingSource($rkbu, $fundingSource ?? $pagu->jenis_sumber_dana)) {
                $subtotal = (float) $item->harga_satuan * (float) $item->volume;
                $total += $subtotal + ($subtotal * (float) $item->ppn / 100);
            }
        }

        return $total;
    }

    /** Resolve a pagu set on this account or on its nearest parent account. */
    private function paguForAccount(string $tahunId, string $accountId, ?string $fundingSource = null): ?PaguAnggaran
    {
        $accountCode = trim((string) RekeningBelanja::query()
            ->where('id_kode_rekening_belanja', $accountId)
            ->value('kode_rekening_belanja'), '.');

        if ($accountCode === '') {
            return null;
        }

        return PaguAnggaran::query()
            ->with('rekeningBelanja')
            ->where('tahun_anggaran_id', $tahunId)
            ->when($fundingSource, fn ($query) => $query->where('jenis_sumber_dana', $fundingSource))
            ->lockForUpdate()
            ->get()
            ->filter(function (PaguAnggaran $pagu) use ($accountId, $accountCode) {
                $paguCode = trim((string) $pagu->rekeningBelanja?->kode_rekening_belanja, '.');

                return $pagu->id_kode_rekening_belanja === $accountId
                    || ($paguCode !== '' && str_starts_with($accountCode, $paguCode . '.'));
            })
            ->sortByDesc(fn (PaguAnggaran $pagu) => strlen(trim((string) $pagu->rekeningBelanja?->kode_rekening_belanja, '.')))
            ->first();
    }

    public function paguAmountForAccount(string $tahunId, string $accountId, ?string $fundingSource = null): ?float
    {
        $pagu = $this->paguForAccount($tahunId, $accountId, $fundingSource);

        return $pagu ? (float) $pagu->jumlah_pagu : null;
    }

    public function assertRkbuWithinPagu(Rkbu $rkbu, ?float $newTotal = null): void
    {
        $rkbu->loadMissing(['subKategoriRkbu', 'sumberDana', 'subKegiatan.sumber_danas', 'rekeningBelanja.aktivitas.sub_kegiatan.sumber_danas']);
        $total = $newTotal ?? $this->detailTotal($rkbu);
        $changeRequest = RkbuChangeRequest::query()
            ->where('rkbu_id', $rkbu->id)
            ->where('status', 'processed')
            ->latest('processed_at')
            ->first();
        if ($changeRequest && $changeRequest->jenis_permintaan !== 'paket_pergeseran') {
            $this->assertRkbuWithinChangeRequestPagu($rkbu, $changeRequest);
            if ($this->isAccountReductionRequest($changeRequest, $total)) {
                return;
            }
        }
        $subcategoryId = $rkbu->sub_kategori_rkbu_id;
        $source = $this->fundingSourceForSubcategoryPagu($rkbu);

        // Subcategory allocations constrain planning only. During later phases,
        // RKBU may shift between subcategories as long as the parent account
        // allocation below still covers the account total.
        if (! $changeRequest && in_array($this->phaseOrder($rkbu->tahun_anggaran_id), [1, 3], true)) {
            $subcategoryPagu = $subcategoryId ? DB::table('pagu_subkategori_rkbus')
                ->where('tahun_anggaran_id', $rkbu->tahun_anggaran_id)
                ->where('sub_kategori_rkbu_id', $subcategoryId)
                ->where('jenis_sumber_dana', $source)
                ->value('jumlah_pagu') : null;
            $subcategoryTotal = Rkbu::query()->where('tahun_anggaran_id', $rkbu->tahun_anggaran_id)
                ->where('sub_kategori_rkbu_id', $subcategoryId)
                ->where('status', 'approved')
                ->where('id', '<>', $rkbu->id)->with(['sumberDana', 'subKegiatan.sumber_danas', 'rekeningBelanja.aktivitas.sub_kegiatan.sumber_danas'])
                ->get()->filter(fn (Rkbu $item) => $this->rkbuMatchesFundingSource($item, $source))
                ->sum(fn (Rkbu $item) => $this->detailTotal($item));
            $requiredPagu = $subcategoryTotal + $total;
            if ($subcategoryPagu === null) {
                throw ValidationException::withMessages(['pagu' => 'Pagu subkategori RKBU untuk sumber dana ' . $source . ' belum ditetapkan. Sisa pagu Rp 0, sedangkan total RKBU yang akan divalidasi Rp ' . number_format($total, 0, ',', '.') . '. Kekurangan pagu Rp ' . number_format($total, 0, ',', '.') . '.']);
            }
            if ($requiredPagu > (float) $subcategoryPagu) {
                $remainingPagu = max(0, (float) $subcategoryPagu - $subcategoryTotal);
                $shortfall = max(0, $total - $remainingPagu);
                throw ValidationException::withMessages(['pagu' => 'Persetujuan ditolak: sisa pagu subkategori Rp ' . number_format($remainingPagu, 0, ',', '.') . ', sedangkan total RKBU yang akan divalidasi Rp ' . number_format($total, 0, ',', '.') . '. Kekurangan pagu Rp ' . number_format($shortfall, 0, ',', '.') . '.']);
            }
        }

        $accountId = $this->resolveAccountId($rkbu);
        if (! $accountId) {
            throw ValidationException::withMessages([
                'rekening' => 'Rekening Belanja RKBU belum dapat ditentukan. Lengkapi hubungan rekening sebelum persetujuan fase perubahan.',
            ]);
        }

        $pagu = $this->paguForAccount($rkbu->tahun_anggaran_id, $accountId, $source);
        if (! $pagu) {
            throw ValidationException::withMessages([
                'pagu' => 'Pagu untuk Rekening Belanja ini belum ditetapkan pada tahun anggaran aktif.',
            ]);
        }

        $total = $this->approvedRkbuForAccount($rkbu->tahun_anggaran_id, $accountId, $source, $rkbu->id)
            + $total;

        if ($total > (float) $pagu->jumlah_pagu) {
            throw ValidationException::withMessages([
                'pagu' => 'Persetujuan ditolak: total RKBU rekening ini menjadi Rp ' . number_format($total, 0, ',', '.')
                    . ', melebihi pagu Rp ' . number_format((float) $pagu->jumlah_pagu, 0, ',', '.') . '.',
            ]);
        }
    }

    public function assertChangeRequestWithinPagu(RkbuChangeRequest $changeRequest, ?float $requestedTotal = null): void
    {
        if ($changeRequest->jenis_permintaan === 'paket_pergeseran') {
            $accountId = $this->accountIdForChangeRequest($changeRequest);
            if (! $accountId) {
                throw ValidationException::withMessages([
                    'pagu' => 'Rekening Belanja paket tidak dapat ditentukan dari pemetaan subkategori sumber.',
                ]);
            }

            $pagu = $this->paguForAccount(
                $changeRequest->tahun_anggaran_id,
                $accountId,
                $changeRequest->jenis_sumber_dana,
            );
            if (! $pagu) {
                throw ValidationException::withMessages([
                    'pagu' => 'Pagu Rekening Belanja untuk sumber dana paket ini belum ditetapkan.',
                ]);
            }

            $totalReduction = (float) $changeRequest->lines()
                ->where('line_type', 'source')
                ->sum('amount');
            $totalAddition = (float) $changeRequest->lines()
                ->where('line_type', 'destination')
                ->sum('amount');
            $isNetPoolAllocation = ! empty($changeRequest->detail_payload['net_pool_allocation']);
            $projectedTotal = $this->totalRkbuForAccount(
                $changeRequest->tahun_anggaran_id,
                $accountId,
                null,
                $changeRequest->jenis_sumber_dana,
            ) + $totalAddition - ($isNetPoolAllocation ? 0 : $totalReduction);
            $otherReservations = 0.0;
            $accountCodes = RekeningBelanja::query()->pluck('kode_rekening_belanja', 'id_kode_rekening_belanja');

            $confirmedRequests = RkbuChangeRequest::query()
                ->where('tahun_anggaran_id', $changeRequest->tahun_anggaran_id)
                ->where('jenis_sumber_dana', $changeRequest->jenis_sumber_dana)
                ->where('status', 'confirmed')
                ->where('id', '<>', $changeRequest->id)
                ->get();
            foreach ($confirmedRequests as $otherRequest) {
                if ($this->isAccountReductionRequest($otherRequest)) {
                    continue;
                }

                $otherAccountId = $this->accountIdForChangeRequest($otherRequest);
                if (! $otherAccountId || ! $this->accountIsWithinPagu($otherAccountId, $pagu, $accountCodes)) {
                    continue;
                }

                if ($otherRequest->jenis_permintaan === 'paket_pergeseran') {
                    $otherReduction = (float) $otherRequest->lines()
                        ->where('line_type', 'source')
                        ->sum('amount');
                    $otherAddition = (float) $otherRequest->lines()
                        ->where('line_type', 'destination')
                        ->sum('amount');
                    $otherReservations += ! empty($otherRequest->detail_payload['net_pool_allocation'])
                        ? $otherAddition
                        : $otherAddition - $otherReduction;
                } else {
                    $otherReservations += (float) $otherRequest->nilai_anggaran_diminta;
                }
            }

            if ($projectedTotal + $otherReservations > (float) $pagu->jumlah_pagu) {
                throw ValidationException::withMessages([
                    'pagu' => 'Total RKBU Rekening Belanja setelah pergeseran dan reservasi permintaan lain menjadi Rp '
                        . number_format($projectedTotal + $otherReservations, 0, ',', '.')
                        . ', melebihi pagu Rp ' . number_format((float) $pagu->jumlah_pagu, 0, ',', '.') . '.',
                ]);
            }

            return;
        }

        $amountToReserve = $requestedTotal ?? (float) $changeRequest->nilai_anggaran_diminta;
        if ($changeRequest->jenis_permintaan === 'pergeseran'
            && $changeRequest->rkbu_id
            && $changeRequest->nilai_anggaran_sebelum !== null
            && $amountToReserve < (float) $changeRequest->nilai_anggaran_sebelum) {
            $source = Rkbu::query()->with(['subKategoriRkbu.sub_kategori_rekening', 'subKegiatan.sumber_danas', 'sumberDana', 'rekeningBelanja.aktivitas.sub_kegiatan.sumber_danas', 'jenisBelanja'])
                ->find($changeRequest->rkbu_id);
            $sourceAccountId = $source ? $this->resolveAccountId($source) : null;
            $targetAccountId = $this->accountIdForChangeRequest($changeRequest);
            if (! $sourceAccountId
                || ! $targetAccountId
                || ! $this->accountsSharePagu(
                    $changeRequest->tahun_anggaran_id,
                    (string) $sourceAccountId,
                    (string) $targetAccountId,
                    (string) $changeRequest->jenis_sumber_dana,
                )
                || mb_strtolower((string) $changeRequest->jenis_sumber_dana_sebelum) !== mb_strtolower((string) $changeRequest->jenis_sumber_dana)) {
                throw ValidationException::withMessages([
                    'pagu' => 'Permintaan pengurangan hanya dapat bergeser ke subkategori yang terpetakan ke rekening belanja yang sama dengan RKBU asal dan memakai sumber dana yang sama. Periksa pemetaan rekening dan sumber dana sebelum mengajukan kembali.',
                ]);
            }
        }
        if ($this->isAccountReductionRequest($changeRequest, $amountToReserve)) {
            return;
        }
        if ($changeRequest->jenis_permintaan === 'pergeseran'
            && $changeRequest->nilai_anggaran_sebelum !== null
            && $amountToReserve < (float) $changeRequest->nilai_anggaran_sebelum) {
            throw ValidationException::withMessages(['pagu' => 'Nilai permintaan lebih rendah, tetapi rekening/subkategori tujuan atau sumber dananya berbeda dari RKBU asal. Pengurangan hanya membebaskan pagu rekening asal. Ajukan pengurangan dengan rekening dan sumber dana yang sama; setelah disimpan, ajukan penambahan terpisah pada rekening tujuan.']);
        }

        $accountId = $this->accountIdForChangeRequest($changeRequest);
        if (! $accountId) {
            throw ValidationException::withMessages(['pagu' => 'Rekening Belanja untuk subkategori permintaan belum dapat ditentukan. Lengkapi pemetaan rekening belanja terlebih dahulu.']);
        }

        $pagu = $this->paguForAccount($changeRequest->tahun_anggaran_id, $accountId, $changeRequest->jenis_sumber_dana);
        if ($pagu === null) {
            throw ValidationException::withMessages(['pagu' => 'Pagu Rekening Belanja untuk sumber dana ini belum ditetapkan.']);
        }

        $reserved = $this->totalRkbuForAccount(
            $changeRequest->tahun_anggaran_id,
            $accountId,
            $changeRequest->jenis_permintaan === 'paket_pergeseran' ? null : $changeRequest->rkbu_id,
            $changeRequest->jenis_sumber_dana,
        );
        if ($changeRequest->jenis_permintaan === 'paket_pergeseran') {
            $sourceCredits = $changeRequest->lines()
                ->where('line_type', 'source')
                ->with('rkbu')
                ->get()
                ->filter(function ($line) {
                    $source = $line->rkbu;
                    if (in_array($source?->status, ['proses', 'approved', 'revision'], true)) {
                        return true;
                    }
                    if (! $source || $source->status !== 'draft') {
                        return false;
                    }

                    return RkbuChangeRequest::query()
                        ->where('status', 'processed')
                        ->where(function ($query) use ($source) {
                            $query->where('rkbu_id', $source->id)
                                ->orWhereHas('lines', fn ($lines) => $lines
                                    ->where('rkbu_id', $source->id)
                                    ->orWhere('created_rkbu_id', $source->id));
                        })
                        ->exists();
                })
                ->sum('amount');
            $reserved = max(0, $reserved - (float) $sourceCredits);
        }
        $accountCodes = RekeningBelanja::query()->pluck('kode_rekening_belanja', 'id_kode_rekening_belanja');

        $confirmedRequests = RkbuChangeRequest::query()
            ->where('tahun_anggaran_id', $changeRequest->tahun_anggaran_id)
            ->where('jenis_sumber_dana', $changeRequest->jenis_sumber_dana)
            ->where('status', 'confirmed')
            ->where('id', '<>', $changeRequest->id)
            ->get();
        foreach ($confirmedRequests as $otherRequest) {
            if ($this->isAccountReductionRequest($otherRequest)) {
                continue;
            }
            $otherAccountId = $this->accountIdForChangeRequest($otherRequest);
            if ($otherAccountId && $this->accountIsWithinPagu($otherAccountId, $pagu, $accountCodes)) {
                $reserved += (float) $otherRequest->nilai_anggaran_diminta;
            }
        }

        $processedDrafts = RkbuChangeRequest::query()
            ->with('rkbu.subKategoriRkbu.sub_kategori_rekening', 'rkbu.subKegiatan.sumber_danas', 'rkbu.sumberDana', 'rkbu.rekeningBelanja.aktivitas.sub_kegiatan.sumber_danas', 'rkbu.jenisBelanja')
            ->where('tahun_anggaran_id', $changeRequest->tahun_anggaran_id)
            ->where('status', 'processed')
            ->where('id', '<>', $changeRequest->id)
            ->whereNotNull('rkbu_id')
            ->get();
        $processedDraftIds = [];
        foreach ($processedDrafts as $processedRequest) {
            if ($processedRequest->jenis_permintaan === 'paket_pergeseran') {
                $packageRkbuIds = $processedRequest->lines()
                    ->where(function ($query) {
                        $query->where('line_type', 'source')
                            ->orWhereNotNull('created_rkbu_id');
                    })
                    ->get(['rkbu_id', 'created_rkbu_id'])
                    ->flatMap(fn ($line) => [$line->rkbu_id, $line->created_rkbu_id])
                    ->filter()
                    ->unique();
                foreach (Rkbu::query()
                    ->whereIn('id', $packageRkbuIds)
                    ->where('status', 'draft')
                    ->with(['subKategoriRkbu.sub_kategori_rekening', 'subKegiatan.sumber_danas', 'sumberDana', 'rekeningBelanja.aktivitas.sub_kegiatan.sumber_danas', 'jenisBelanja'])
                    ->get() as $packageRkbu) {
                    if ($this->rkbuMatchesFundingSource($packageRkbu, $changeRequest->jenis_sumber_dana)
                        && ! isset($processedDraftIds[$packageRkbu->id])
                        && $this->accountIsWithinPagu($this->resolveAccountId($packageRkbu), $pagu, $accountCodes)) {
                        $reserved += $this->detailTotal($packageRkbu);
                        $processedDraftIds[$packageRkbu->id] = true;
                    }
                }
                continue;
            }
            $draft = $processedRequest->rkbu;
            if (! $draft || $draft->status !== 'draft' || ! $this->rkbuMatchesFundingSource($draft, $changeRequest->jenis_sumber_dana)) {
                continue;
            }
            if (! isset($processedDraftIds[$draft->id])
                && $this->accountIsWithinPagu($this->resolveAccountId($draft), $pagu, $accountCodes)) {
                $reserved += $this->detailTotal($draft);
                $processedDraftIds[$draft->id] = true;
            }
        }

        if ($reserved + $amountToReserve > (float) $pagu->jumlah_pagu) {
            throw ValidationException::withMessages(['pagu' => 'Permintaan melebihi sisa pagu Rekening Belanja sebesar Rp ' . number_format(max(0, (float) $pagu->jumlah_pagu - $reserved), 0, ',', '.') . '.']);
        }
    }

    public function assertChangeRequestSourceUnchanged(RkbuChangeRequest $changeRequest): void
    {
        $source = Rkbu::query()
            ->with(['subKategoriRkbu.sub_kategori_rekening', 'subKegiatan', 'jenisBelanja', 'sumberDana'])
            ->lockForUpdate()
            ->find($changeRequest->rkbu_id);
        if (! $source
            || $changeRequest->nilai_anggaran_sebelum === null
            || abs($this->detailTotal($source) - (float) $changeRequest->nilai_anggaran_sebelum) > 0.005
            || (string) $this->resolveAccountId($source) !== (string) $changeRequest->rekening_belanja_asal_id
            || mb_strtolower((string) $source->sumberDana?->nama_sumber_dana) !== mb_strtolower((string) $changeRequest->jenis_sumber_dana_sebelum)) {
            throw ValidationException::withMessages(['rkbu_id' => 'RKBU sumber berubah setelah permintaan dibuat. Muat ulang data dan ajukan permintaan pergeseran yang baru.']);
        }
    }

    public function assertRkbuWithinChangeRequestPagu(Rkbu $rkbu, RkbuChangeRequest $changeRequest): void
    {
        $rkbu->loadMissing(['subKategoriRkbu', 'sumberDana', 'subKegiatan.sumber_danas', 'rekeningBelanja.aktivitas.sub_kegiatan.sumber_danas']);
        if ($changeRequest->jenis_permintaan === 'paket_pergeseran') {
            $this->assertChangeRequestWithinPagu($changeRequest);

            return;
        }

        if ((float) $this->detailTotal($rkbu) > (float) $changeRequest->nilai_anggaran_diminta) {
            throw ValidationException::withMessages(['pagu' => 'Nilai RKBU melebihi nilai yang telah dikonfirmasi pada permintaan perubahan.']);
        }

        $requestTotal = (float) $this->detailTotal($rkbu);
        $this->assertChangeRequestWithinPagu($changeRequest, $requestTotal);
    }

    public function accountIdForChangeRequest(RkbuChangeRequest $changeRequest): ?string
    {
        $source = $changeRequest->rkbu_id
            ? Rkbu::query()->find($changeRequest->rkbu_id)
            : null;

        return $this->accountIdForSubcategory(
            $changeRequest->tahun_anggaran_id,
            $changeRequest->sub_kategori_rkbu_id,
            $changeRequest->jenis_sumber_dana,
            $source?->sub_kegiatan_id,
        );
    }

    public function accountIdForSubcategory(string $yearId, string $subcategoryId, string $fundingSourceName, ?string $subActivityId = null): ?string
    {
        $subcategory = SubKategoriRkbu::query()
            ->with(['sub_kategori_rekening', 'kategori.jenis_kategori_rkbu.jenis_belanja'])
            ->find($subcategoryId);
        $fundingSource = SumberDana::query()->where('nama_sumber_dana', $fundingSourceName)->first();
        if (! $subcategory || ! $fundingSource) {
            return null;
        }
        $jenisKategori = $subcategory->kategori?->jenis_kategori_rkbu;
        $jenisBelanja = $jenisKategori?->jenis_belanja;

        $rkbu = new Rkbu([
            'tahun_anggaran_id' => $yearId,
            'sub_kategori_rkbu_id' => $subcategory->id_sub_kategori_rkbu,
            'jenis_kategori_rkbu_id' => $jenisKategori?->id_jenis_kategori_rkbu,
            'jenis_belanja_id' => $jenisKategori?->id_jenis_belanja,
            'sumber_dana_id' => $fundingSource->id_sumber_dana,
            'sub_kegiatan_id' => $subActivityId,
        ]);
        $rkbu->setRelation('subKategoriRkbu', $subcategory);
        $rkbu->setRelation('jenisBelanja', $jenisBelanja);
        $rkbu->setRelation('sumberDana', $fundingSource);

        return $this->resolveAccountId($rkbu);
    }

    public function isAccountReductionRequest(RkbuChangeRequest $changeRequest, ?float $newTotal = null): bool
    {
        if ($changeRequest->jenis_permintaan !== 'pergeseran'
            || ! $changeRequest->rkbu_id
            || ! $changeRequest->jenis_sumber_dana_sebelum
            || mb_strtolower($changeRequest->jenis_sumber_dana_sebelum) !== mb_strtolower($changeRequest->jenis_sumber_dana)
            || $changeRequest->nilai_anggaran_sebelum === null) {
            return false;
        }

        $targetTotal = $newTotal ?? (float) $changeRequest->nilai_anggaran_diminta;
        if ($targetTotal >= (float) $changeRequest->nilai_anggaran_sebelum) {
            return false;
        }

        $source = Rkbu::query()->with(['subKategoriRkbu.sub_kategori_rekening', 'subKegiatan.sumber_danas', 'sumberDana', 'rekeningBelanja.aktivitas.sub_kegiatan.sumber_danas', 'jenisBelanja'])
            ->find($changeRequest->rkbu_id);
        if (! $source) {
            return false;
        }

        $sourceAccountId = $this->resolveAccountId($source);
        $targetAccountId = $this->accountIdForChangeRequest($changeRequest);
        if (! $sourceAccountId || ! $targetAccountId || ! $this->accountsSharePagu(
            $changeRequest->tahun_anggaran_id,
            (string) $sourceAccountId,
            (string) $targetAccountId,
            (string) $changeRequest->jenis_sumber_dana,
        )) {
            return false;
        }

        return true;
    }

    public function accountsSharePagu(string $tahunId, string $sourceAccountId, string $targetAccountId, string $fundingSource): bool
    {
        if ($sourceAccountId === $targetAccountId) {
            return true;
        }

        $sourcePagu = $this->paguForAccount($tahunId, $sourceAccountId, $fundingSource);
        $targetPagu = $this->paguForAccount($tahunId, $targetAccountId, $fundingSource);

        return $sourcePagu !== null
            && $targetPagu !== null
            && (string) $sourcePagu->id_kode_rekening_belanja === (string) $targetPagu->id_kode_rekening_belanja;
    }

    private function fundingSourceForSubcategoryPagu(Rkbu $rkbu): string
    {
        if ($this->rkbuMatchesFundingSource($rkbu, 'BLUD')) {
            return 'BLUD';
        }
        if ($this->rkbuMatchesFundingSource($rkbu, 'Non BLUD')) {
            return 'Non BLUD';
        }

        // Resolve legacy RKBU rows only when there is a single unambiguous allocation.
        $configuredSources = $rkbu->sub_kategori_rkbu_id
            ? DB::table('pagu_subkategori_rkbus')
                ->where('tahun_anggaran_id', $rkbu->tahun_anggaran_id)
                ->where('sub_kategori_rkbu_id', $rkbu->sub_kategori_rkbu_id)
                ->pluck('jenis_sumber_dana')->unique()->values()
            : collect();

        if ($configuredSources->count() > 1) {
            throw ValidationException::withMessages(['pagu' => 'Sumber dana RKBU belum dapat ditentukan. Lengkapi sumber dana RKBU agar pagu subkategori yang sesuai dapat diperiksa.']);
        }

        return $configuredSources->first() ?? 'Non BLUD';
    }

    public function assertUsulanWithinPagu(UsulanBelanja $usulan): void
    {
        $currentItems = DB::table('usulan_belanja_items')
            ->where('usulan_belanja_id', $usulan->id)
            ->whereNotNull('rkbu_id')
            ->groupBy('rkbu_id')
            ->select('rkbu_id')
            ->selectRaw('SUM(harga_satuan * volume * (1 + COALESCE(ppn, 0) / 100)) as total')
            ->get();
        $currentByAccount = [];

        foreach ($currentItems as $item) {
            $sourceRkbu = Rkbu::query()
                ->with(['subKategoriRkbu.sub_kategori_rekening', 'subKegiatan'])
                ->find($item->rkbu_id);
            $accountId = $sourceRkbu ? $this->resolveAccountId($sourceRkbu) : null;
            if (! $sourceRkbu || ! $accountId) {
                throw ValidationException::withMessages([
                    'pagu' => 'Rekening Belanja untuk salah satu item usulan belum dapat ditentukan.',
                ]);
            }

            $currentByAccount[$accountId] = ($currentByAccount[$accountId] ?? 0) + (float) $item->total;
        }

        foreach ($currentByAccount as $accountId => $currentTotal) {
            $pagu = $this->paguForAccount($usulan->tahun_anggaran_id, $accountId);
            if (! $pagu) {
                throw ValidationException::withMessages([
                    'pagu' => 'Pagu untuk salah satu Rekening Belanja usulan belum ditetapkan.',
                ]);
            }

            $total = $this->totalUsulanForAccount($usulan->tahun_anggaran_id, $accountId, $usulan->id) + $currentTotal;
            if ($total > (float) $pagu->jumlah_pagu) {
                throw ValidationException::withMessages([
                    'pagu' => 'Usulan Belanja ditolak: total usulan rekening ini menjadi Rp ' . number_format($total, 0, ',', '.')
                        . ', melebihi pagu Rp ' . number_format((float) $pagu->jumlah_pagu, 0, ',', '.') . '.',
                ]);
            }
        }
    }

    public function recordChange(array $attributes): PaguAnggaranHistory
    {
        return PaguAnggaranHistory::create($attributes);
    }
}
