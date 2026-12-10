<?php

namespace App\Http\Controllers\UsulanBelanja;

use App\Http\Controllers\Controller;
use App\Http\Requests\UsulanBelanja\ValidasiUsulanBelanjaRequest;
use App\Models\UsulanBelanja\UsulanBelanja;
use App\Services\Workflow\UsulanBelanjaWorkflowService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ValidasiUsulanBelanjaController extends Controller
{
    public function __construct(
        private UsulanBelanjaWorkflowService $workflow
    ) {}

    public function index(Request $request)
    {
        $userId = auth()->id();
        $tahunAnggaranId = session('tahun_anggaran_id');

        $assignments = DB::table('position_assignments')
            ->where('user_id', $userId)
            ->where('is_active', true)
            ->whereDate('tanggal_mulai', '<=', today())
            ->where(fn ($query) => $query->whereNull('tanggal_selesai')->orWhereDate('tanggal_selesai', '>=', today()))
            ->get(['id', 'position_id']);
        $assignmentIds = $assignments->pluck('id');
        $positionIds = $assignments->pluck('position_id')->filter()->unique();

        $ids = DB::table('approvals as approval')
            ->join('workflow_instances as instance', 'instance.id', '=', 'approval.workflow_instance_id')
            ->join('usulan_belanjas as usulan', 'usulan.workflow_instance_id', '=', 'instance.id')
            ->where('approval.status', 'pending')
            ->where('approval.is_current', true)
            ->whereColumn('approval.workflow_step_id', 'instance.current_step_id')
            ->where('instance.status', 'proses')
            ->where('usulan.status_usulan', 'proses')
            ->where(function ($query) use ($userId, $assignmentIds, $positionIds) {
                $query->where('approval.validator_user_id', $userId);
                if ($assignmentIds->isNotEmpty()) {
                    $query->orWhereIn('approval.position_assignment_id', $assignmentIds);
                }
                if ($positionIds->isNotEmpty()) {
                    $query->orWhereIn('approval.position_id', $positionIds);
                }
            })
            ->when($tahunAnggaranId, fn ($query) => $query->where('usulan.tahun_anggaran_id', $tahunAnggaranId))
            ->pluck('approval.workflow_instance_id')
            ->unique();

        $baseQuery = UsulanBelanja::query()
            ->whereIn('workflow_instance_id', $ids)
            ->when($tahunAnggaranId, fn ($query) => $query->where('tahun_anggaran_id', $tahunAnggaranId))
            ->where('status_usulan', 'proses');

        $jenisKategoriRkbus = DB::table('usulan_belanjas as usulan')
            ->join('jenis_kategori_rkbus as jenis', 'jenis.id_jenis_kategori_rkbu', '=', 'usulan.jenis_kategori_rkbu_id')
            ->whereIn('usulan.workflow_instance_id', $ids)
            ->where('usulan.tahun_anggaran_id', $tahunAnggaranId)
            ->where('usulan.status_usulan', 'proses')
            ->select('jenis.id_jenis_kategori_rkbu', 'jenis.nama_jenis_kategori_rkbu')
            ->distinct()->orderBy('jenis.nama_jenis_kategori_rkbu')->get();
        $subKategoriRkbus = DB::table('usulan_belanjas as usulan')
            ->join('sub_kategori_rkbus as subkategori', 'subkategori.id_sub_kategori_rkbu', '=', 'usulan.sub_kategori_rkbu_id')
            ->whereIn('usulan.workflow_instance_id', $ids)
            ->where('usulan.tahun_anggaran_id', $tahunAnggaranId)
            ->where('usulan.status_usulan', 'proses')
            ->select('subkategori.id_sub_kategori_rkbu', 'subkategori.nama_sub_kategori_rkbu', 'usulan.jenis_kategori_rkbu_id')
            ->distinct()->orderBy('subkategori.nama_sub_kategori_rkbu')->get();
        $pengusuls = (clone $baseQuery)->select('user_id', 'nama_pengusul')->distinct()->orderBy('nama_pengusul')->get();

        if ($request->filled('jenis_kategori_rkbu_id')) {
            $baseQuery->where('jenis_kategori_rkbu_id', $request->input('jenis_kategori_rkbu_id'));
        }
        if ($request->filled('sub_kategori_rkbu_id')) {
            $baseQuery->where('sub_kategori_rkbu_id', $request->input('sub_kategori_rkbu_id'));
        }
        if ($request->filled('pengusul_id')) {
            $baseQuery->where('user_id', $request->input('pengusul_id'));
        }

        $usulans = $baseQuery->with([
            'pengusul',
            'rkbu.subKategoriRkbu',
            'tahunAnggaran',
        ])
            ->addSelect([
                'total_nominal' => DB::table('usulan_belanja_items')
                    ->selectRaw('COALESCE(SUM(harga_satuan * volume * (1 + COALESCE(ppn, 0) / 100)), 0)')
                    ->whereColumn('usulan_belanja_items.usulan_belanja_id', 'usulan_belanjas.id')
                    ->whereNotNull('detail_type')
                    ->whereNotNull('detail_id'),
            ])
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('usulan_belanja.validasi', compact('usulans', 'jenisKategoriRkbus', 'subKategoriRkbus', 'pengusuls'));
    }

    public function proses(
        ValidasiUsulanBelanjaRequest $request,
        UsulanBelanja $usulanBelanja
    ) {
        try {
            $this->workflow->prosesKeputusan(
                $usulanBelanja->id,
                $request->validated('aksi'),
                $request->validated('catatan'),
                $request->user()
            );
        } catch (RuntimeException $exception) {
            if (str_starts_with($exception->getMessage(), 'Validator tidak ditemukan')) {
                return back()->with('sweet_alert', [
                    'title' => str_contains($exception->getMessage(), 'penugasan aktif')
                        ? 'Pejabat PPTK belum aktif'
                        : 'Validator belum ditentukan',
                    'text' => $exception->getMessage(),
                    'icon' => 'warning',
                ]);
            }

            return back()->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('usulan-belanja.show', $usulanBelanja->id)
            ->with('success', 'Keputusan validasi berhasil diproses.');
    }
}
