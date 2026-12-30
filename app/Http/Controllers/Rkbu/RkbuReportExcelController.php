<?php

namespace App\Http\Controllers\Rkbu;

use App\Exports\RkbuFilteredReportExport;
use App\Http\Controllers\Controller;
use App\Models\MasterBackend\SettingInput\JudulHeader;
use App\Models\Rkbu\RkbuDetailBarjas;
use App\Models\Rkbu\RkbuDetailModal;
use App\Models\Rkbu\RkbuDetailModalAlkes;
use App\Models\Rkbu\RkbuDetailPegawai;
use App\Models\Rkbu\RkbuDetailPersediaan;
use App\Support\Rkbu\RkbuListFilters;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class RkbuReportExcelController extends Controller
{
    private const MODULES = [
        'barjas' => [RkbuDetailBarjas::class, 'RKBU Barjas', 'rkbu-barjas', null, null],
        'persediaan' => [RkbuDetailPersediaan::class, 'RKBU Persediaan', 'rkbu-persediaan', null, null],
        'modal_kantor' => [RkbuDetailModal::class, 'RKBU Modal Kantor', 'rkbu-modal-kantor', ['kantor', 'peralatan kantor'], 'Modal Kantor'],
        'modal_alkes' => [RkbuDetailModalAlkes::class, 'RKBU Modal Alkes', 'rkbu-modal-alkes', ['alkes', 'alat kesehatan'], null],
        'pegawai' => [RkbuDetailPegawai::class, 'RKBU Pegawai', 'rkbu-pegawai', null, null],
    ];

    public function download(Request $request)
    {
        $module = (string) $request->route('rkbuModule');
        abort_unless(isset(self::MODULES[$module]), 404);
        [$modelClass, $title, $filename, $categoryTerms, $jenisKategori] = self::MODULES[$module];

        $filters = RkbuListFilters::validate($request);
        $validated = $request->validate(['q' => 'nullable|string|max:100']);
        $search = trim((string) ($validated['q'] ?? ''));
        $model = new $modelClass();
        $query = $model->newQuery()
            ->with([
                'rkbu.unit', 'rkbu.subKategoriRkbu.kategori.jenis_kategori_rkbu',
                'rkbu.subKegiatan.kegiatan.program', 'rkbu.tahunAnggaran',
            ])
            ->whereHas('rkbu', function (Builder $rkbu) use ($module) {
                $rkbu->where('tahun_anggaran_id', session('tahun_anggaran_id'));
                $user = auth()->user();
                $canManageAll = $module === 'barjas'
                    ? ($user && ($user->hasRole('Administrator') || $user->hasRole('Super Admin')))
                    : ($user && ($user->hasRole('Super Admin')
                        || ($user->hasRole('Administrator') && $user->status_edit === 'aktif')));
                if (! $canManageAll) $rkbu->where('created_by', auth()->id());
            });

        RkbuListFilters::apply($query, $filters);
        if ($search !== '') {
            $like = '%' . addcslashes($search, '%_\\') . '%';
            $query->where(function (Builder $items) use ($like, $module) {
                $items->where($module === 'pegawai' ? 'nama_pegawai' : 'nama_barang', 'like', $like)
                    ->when($module === 'pegawai', fn (Builder $q) => $q->orWhere('nip', 'like', $like)->orWhere('jabatan', 'like', $like))
                    ->when($module !== 'pegawai', fn (Builder $q) => $q->orWhere('spesifikasi', 'like', $like)->orWhere('harga_satuan', 'like', $like))
                    ->orWhereHas('rkbu', fn (Builder $rkbu) => $rkbu
                        ->where('nomor_rkbu', 'like', $like)
                        ->orWhereHas('subKategoriRkbu', fn (Builder $sub) => $sub
                            ->where('kode_sub_kategori_rkbu', 'like', $like)
                            ->orWhere('nama_sub_kategori_rkbu', 'like', $like))
                        ->orWhereHas('creator', fn (Builder $user) => $user->where('nama', 'like', $like)));
            });
        }
        if ($categoryTerms) {
            $query->whereHas('rkbu.subKategoriRkbu', function (Builder $subcategory) use ($categoryTerms, $jenisKategori) {
                $subcategory->where(function (Builder $labels) use ($categoryTerms) {
                    foreach ($categoryTerms as $index => $term) {
                        $pattern = '%' . $term . '%';
                        $condition = fn (Builder $terms) => $terms->where('nama_sub_kategori_rkbu', 'like', $pattern)
                            ->orWhereHas('kategori', fn (Builder $kategori) => $kategori
                                ->where('nama_kategori_rkbu', 'like', $pattern)
                                ->orWhereHas('jenis_kategori_rkbu', fn (Builder $jenis) => $jenis->where('nama_jenis_kategori_rkbu', 'like', $pattern)));
                        $index === 0 ? $labels->where($condition) : $labels->orWhere($condition);
                    }
                });
                if ($jenisKategori) {
                    $subcategory->whereHas('kategori.jenis_kategori_rkbu', fn (Builder $jenis) => $jenis->where('nama_jenis_kategori_rkbu', $jenisKategori));
                }
            });
        }

        $records = $query->get()->sortBy(fn ($record) =>
            ($record->rkbu?->subKategoriRkbu?->kode_sub_kategori_rkbu ?? '') . ' ' . ($module === 'pegawai' ? $record->nama_pegawai : $record->nama_barang)
        )->values();
        $first = $records->first();
        $subKegiatan = $first?->rkbu?->subKegiatan;
        $kegiatan = $subKegiatan?->kegiatan;
        $program = $kegiatan?->program;
        $data = [
            'module' => $module,
            'title' => $title,
            'records' => $records,
            'judulHeader' => JudulHeader::first(),
            'tahunAnggaran' => session('tahun_anggaran'),
            'totalAnggaran' => $records->sum('total_anggaran'),
            'program' => $program,
            'kegiatan' => $kegiatan,
            'subKegiatan' => $subKegiatan,
        ];

        return Excel::download(new RkbuFilteredReportExport($data), $filename . '-' . now()->format('Ymd-His') . '.xlsx');
    }
}
