<?php

namespace App\Http\Controllers\MasterBackend\SettingInput;

use App\Http\Controllers\Controller;
use App\Models\MasterBackend\SettingInput\PaguAnggaran;
use App\Models\MasterBackend\SettingInput\PaguAnggaranHistory;
use App\Models\MasterBackend\SettingInput\PaguSubkategoriRkbu;
use App\Models\MasterBackend\SettingInput\TahunAnggaran;
use App\Models\MasterBackend\SettingRkbu\RekeningBelanja;
use App\Models\Rkbu\Rkbu;
use App\Services\Workflow\PaguAnggaranService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;

class PaguAnggaranController extends Controller
{
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            $user = auth()->user();
            abort_unless($user && ($user->hasRole('Administrator') || $user->hasRole('Super Admin')), 403);

            return $next($request);
        });
    }

    public function index(Request $request, PaguAnggaranService $paguService)
    {
        $tahunAnggarans = TahunAnggaran::query()->orderByDesc('nama_tahun_anggaran')->get();
        $requestedYearId = $request->input('tahun_anggaran_id');
        $sessionYearId = $request->session()->get('tahun_anggaran_id');
        $tahunAnggaranId = collect([$requestedYearId, $sessionYearId])
            ->first(fn ($id) => $id && $tahunAnggarans->contains('id', $id));
        $tahunAnggaranId ??= $tahunAnggarans->firstWhere('status', 'aktif')?->id ?? $tahunAnggarans->first()?->id;
        $tahunAnggaran = $tahunAnggarans->firstWhere('id', $tahunAnggaranId);
        if ($tahunAnggaran) {
            $request->session()->put(['tahun_anggaran_id' => $tahunAnggaran->id, 'tahun_anggaran' => $tahunAnggaran->nama_tahun_anggaran]);
        }

        $pagus = PaguAnggaran::query()
            ->with(['tahunAnggaran', 'rekeningBelanja.aktivitas.sub_kegiatan.sumber_danas'])
            ->when($tahunAnggaranId, fn ($query) => $query->where('tahun_anggaran_id', $tahunAnggaranId))
            ->orderByDesc('tahun_anggaran_id')
            ->orderBy('id_kode_rekening_belanja')
            ->get()
            ->map(function (PaguAnggaran $pagu) use ($paguService) {
                $pagu->rkbu_terpakai = $paguService->totalRkbuForAccount(
                    $pagu->tahun_anggaran_id,
                    $pagu->id_kode_rekening_belanja,
                    null,
                    $pagu->jenis_sumber_dana
                );
                $pagu->rkbu_tervalidasi = $paguService->approvedRkbuForAccount(
                    $pagu->tahun_anggaran_id,
                    $pagu->id_kode_rekening_belanja,
                    $pagu->jenis_sumber_dana
                );
                $pagu->usulan_terpakai = $paguService->totalUsulanForAccount(
                    $pagu->tahun_anggaran_id,
                    $pagu->id_kode_rekening_belanja,
                    null,
                    $pagu->jenis_sumber_dana
                );
                $pagu->sisa_pagu_rkbu = (float) $pagu->jumlah_pagu - (float) $pagu->rkbu_tervalidasi;

                return $pagu;
            });

        $paguSubkategoriByAccount = $pagus->mapWithKeys(fn (PaguAnggaran $pagu) => [$pagu->id => null])->all();
        if ($tahunAnggaranId) {
            $accountCodes = DB::table('rekening_belanjas')->pluck('kode_rekening_belanja', 'id_kode_rekening_belanja');
            $rkbusBySubkategori = Rkbu::query()
                ->where('tahun_anggaran_id', $tahunAnggaranId)
                ->whereNotNull('sub_kategori_rkbu_id')
                ->with(['sumberDana', 'subKegiatan.sumber_danas', 'subKategoriRkbu.sub_kategori_rekening', 'rekeningBelanja.aktivitas.sub_kegiatan.sumber_danas', 'jenisBelanja'])
                ->get()
                ->groupBy('sub_kategori_rkbu_id');
            $subcategoryPagus = PaguSubkategoriRkbu::query()
                ->where('tahun_anggaran_id', $tahunAnggaranId)
                ->with('subKategoriRkbu.sub_kategori_rekening')
                ->get();

            foreach ($subcategoryPagus as $subcategoryPagu) {
                $rkbus = $rkbusBySubkategori->get($subcategoryPagu->sub_kategori_rkbu_id, collect())
                    ->filter(fn (Rkbu $rkbu) => $paguService->rkbuMatchesFundingSource($rkbu, $subcategoryPagu->jenis_sumber_dana));
                $resolvedAccountIds = $rkbus
                    ->map(fn (Rkbu $rkbu) => $paguService->resolveAccountId($rkbu))
                    ->filter()
                    ->unique()
                    ->values();

                $parentPaguIds = $resolvedAccountIds->map(function ($accountId) use ($pagus, $accountCodes, $subcategoryPagu) {
                    $accountCode = trim((string) $accountCodes->get($accountId), '.');
                    return $pagus
                        ->filter(function (PaguAnggaran $pagu) use ($accountId, $accountCode, $subcategoryPagu) {
                            if ($pagu->jenis_sumber_dana !== $subcategoryPagu->jenis_sumber_dana) return false;
                            $paguCode = trim((string) $pagu->rekeningBelanja?->kode_rekening_belanja, '.');
                            return $pagu->id_kode_rekening_belanja === $accountId
                                || ($paguCode !== '' && $accountCode !== '' && str_starts_with($accountCode, $paguCode . '.'));
                        })
                        ->sortByDesc(fn (PaguAnggaran $pagu) => strlen(trim((string) $pagu->rekeningBelanja?->kode_rekening_belanja, '.')))
                        ->first()?->id;
                })->filter()->unique()->values();

                // When no existing RKBU provides a resolved account, use the
                // subcategory's linked ledger code if it identifies one parent.
                if ($parentPaguIds->count() !== 1) {
                    $mappedCode = trim((string) (
                        $subcategoryPagu->subKategoriRkbu?->sub_kategori_rekening?->kode_sub_kategori_rekening
                        ?: $subcategoryPagu->subKategoriRkbu?->kode_sub_kategori_rkbu
                    ), '.');
                    $staticMatches = $pagus->filter(function (PaguAnggaran $pagu) use ($subcategoryPagu, $mappedCode) {
                        if ($pagu->jenis_sumber_dana !== $subcategoryPagu->jenis_sumber_dana || $mappedCode === '') return false;
                        $paguCode = trim((string) $pagu->rekeningBelanja?->kode_rekening_belanja, '.');
                        return $paguCode === $mappedCode
                            || str_starts_with($mappedCode, $paguCode . '.')
                            || str_starts_with($paguCode, $mappedCode . '.');
                    });
                    if ($staticMatches->count() === 1) $parentPaguIds = collect([$staticMatches->first()->id]);
                }

                if ($parentPaguIds->count() === 1) {
                    $parentPaguId = $parentPaguIds->first();
                    $paguSubkategoriByAccount[$parentPaguId] = ($paguSubkategoriByAccount[$parentPaguId] ?? 0)
                        + (float) $subcategoryPagu->jumlah_pagu;
                }
            }
        }
        $pagus->each(function (PaguAnggaran $pagu) use ($paguSubkategoriByAccount) {
            $pagu->pagu_subkategori = $paguSubkategoriByAccount[$pagu->id] ?? null;
        });

        $summary = [
            'pagu' => (float) $pagus->sum('jumlah_pagu'),
            'rkbu' => (float) $pagus->sum('rkbu_terpakai'),
            'usulan' => (float) $pagus->sum('usulan_terpakai'),
            'sisa_rkbu' => (float) $pagus->sum(fn ($pagu) => (float) $pagu->jumlah_pagu - (float) $pagu->rkbu_terpakai),
            'sisa_usulan' => (float) $pagus->sum(fn ($pagu) => (float) $pagu->jumlah_pagu - (float) $pagu->usulan_terpakai),
        ];
        $paguTotalsByScope = PaguAnggaran::query()
            ->selectRaw('tahun_anggaran_id, jenis_sumber_dana, SUM(jumlah_pagu) as pagu_total')
            ->groupBy('tahun_anggaran_id', 'jenis_sumber_dana')
            ->get()
            ->mapWithKeys(fn ($pagu) => [$pagu->tahun_anggaran_id . '::' . $pagu->jenis_sumber_dana => (float) $pagu->pagu_total]);

        return view('master_backend.setting_input.manage', [
            'config' => 'pagu_anggaran',
            'records' => $pagus,
            'tahunAnggarans' => $tahunAnggarans,
            'tahunAnggaran' => $tahunAnggaran,
            'tahunAnggaranId' => $tahunAnggaranId,
            'rekenings' => $this->rekeningOptions(),
            'summary' => $summary,
            'paguTotalsByScope' => $paguTotalsByScope,
        ]);
    }

    public function create()
    {
        $rekenings = $this->rekeningOptions();
        $tahunAnggarans = TahunAnggaran::query()->orderByDesc('nama_tahun_anggaran')->get();
        $sessionYearId = session('tahun_anggaran_id');
        $defaultYearId = $sessionYearId && $tahunAnggarans->contains('id', $sessionYearId)
            ? $sessionYearId
            : ($tahunAnggarans->firstWhere('status', 'aktif')?->id ?? $tahunAnggarans->first()?->id);
        return view('master_backend.setting_input.pagu_anggaran.form', [
            'pagu' => new PaguAnggaran(['tahun_anggaran_id' => $defaultYearId]),
            'tahunAnggarans' => $tahunAnggarans,
            'rekenings' => $rekenings,
            'rekeningBySource' => $rekenings->groupBy(fn ($rekening) => $rekening->aktivitas?->sub_kegiatan?->sumber_danas?->nama_sumber_dana ?? 'Sumber dana belum diatur'),
            'action' => route('pagu_anggaran.store'),
            'method' => 'POST',
            'title' => 'Tambah Pagu Anggaran',
        ]);
    }

    public function store(Request $request)
    {
        $validated = $this->validated($request);
        PaguAnggaran::create($validated);
        $this->rememberYear($request, $validated['tahun_anggaran_id']);

        return redirect()->route('pagu_anggaran.index')->with('success', 'Pagu anggaran berhasil disimpan.');
    }

    public function edit(PaguAnggaran $paguAnggaran)
    {
        $rekenings = $this->rekeningOptions();
        return view('master_backend.setting_input.pagu_anggaran.form', [
            'pagu' => $paguAnggaran,
            'tahunAnggarans' => TahunAnggaran::query()->orderByDesc('nama_tahun_anggaran')->get(),
            'rekenings' => $rekenings,
            'rekeningBySource' => $rekenings->groupBy(fn ($rekening) => $rekening->aktivitas?->sub_kegiatan?->sumber_danas?->nama_sumber_dana ?? 'Sumber dana belum diatur'),
            'action' => route('pagu_anggaran.update', $paguAnggaran),
            'method' => 'PUT',
            'title' => 'Ubah Pagu Anggaran',
        ]);
    }

    public function update(Request $request, PaguAnggaran $paguAnggaran)
    {
        $validated = $this->validated($request, $paguAnggaran);
        $paguAnggaran->update($validated);
        $this->rememberYear($request, $validated['tahun_anggaran_id']);

        return redirect()->route('pagu_anggaran.index')->with('success', 'Pagu anggaran berhasil diperbarui.');
    }

    public function destroy(PaguAnggaran $paguAnggaran, PaguAnggaranService $paguService)
    {
        if ($paguAnggaran->histories()->exists()) {
            return redirect()->route('pagu_anggaran.index')->with('error', 'Pagu tidak dapat dihapus karena sudah memiliki riwayat perubahan.');
        }

        $rkbu = $paguService->totalRkbuForAccount($paguAnggaran->tahun_anggaran_id, $paguAnggaran->id_kode_rekening_belanja, null, $paguAnggaran->jenis_sumber_dana);
        $usulan = $paguService->totalUsulanForAccount($paguAnggaran->tahun_anggaran_id, $paguAnggaran->id_kode_rekening_belanja, null, $paguAnggaran->jenis_sumber_dana);
        if ($rkbu > 0 || $usulan > 0) {
            return redirect()->route('pagu_anggaran.index')->with('error', 'Pagu tidak dapat dihapus karena sudah digunakan pada RKBU atau usulan belanja.');
        }

        $paguAnggaran->delete();

        return redirect()->route('pagu_anggaran.index')->with('success', 'Pagu anggaran berhasil dihapus.');
    }

    public function history(PaguAnggaran $paguAnggaran)
    {
        $history = PaguAnggaranHistory::query()
            ->with(['user', 'rkbu'])
            ->where('pagu_anggaran_id', $paguAnggaran->id)
            ->latest()
            ->paginate(25);

        return view('master_backend.setting_input.pagu_anggaran.history', compact('paguAnggaran', 'history'));
    }

    private function validated(Request $request, ?PaguAnggaran $pagu = null): array
    {
        return $request->validate([
            'tahun_anggaran_id' => ['required', 'uuid', 'exists:tahun_anggarans,id'],
            'id_kode_rekening_belanja' => [
                'required', 'uuid', 'exists:rekening_belanjas,id_kode_rekening_belanja',
                Rule::unique('pagu_anggarans', 'id_kode_rekening_belanja')
                    ->where('tahun_anggaran_id', $request->input('tahun_anggaran_id'))
                    ->where('jenis_sumber_dana', $request->input('jenis_sumber_dana'))
                    ->ignore($pagu?->id),
            ],
            'jenis_sumber_dana' => ['required', Rule::in(['BLUD', 'Non BLUD'])],
            'jumlah_pagu' => ['required', 'numeric', 'min:0', 'max:9999999999999999.99'],
        ]);
    }

    private function rekeningOptions()
    {
        return RekeningBelanja::query()
            ->with('aktivitas.sub_kegiatan.sumber_danas')
            ->orderBy('kode_rekening_belanja')
            ->get();
    }

    private function rememberYear(Request $request, string $yearId): void
    {
        $yearName = TahunAnggaran::query()->whereKey($yearId)->value('nama_tahun_anggaran');
        if ($yearName !== null) {
            $request->session()->put(['tahun_anggaran_id' => $yearId, 'tahun_anggaran' => $yearName]);
        }
    }
}
