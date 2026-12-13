<?php

namespace App\Support\Rkbu;

use App\Models\MasterBackend\SettingInput\JudulHeader;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;

class RkbuModalPdf
{
    /** Render the filtered print view used by both office and medical equipment plans. */
    public function stream(Request $request, string $modelClass, string $title, string $filename, array $categories, ?string $jenisKategori = null)
    {
        $filters = RkbuListFilters::validate($request);
        $validated = $request->validate(['q' => 'nullable|string|max:100']);
        $search = trim((string) ($validated['q'] ?? ''));
        /** @var Model $model */
        $model = new $modelClass();
        $query = $model->newQuery()
            ->with([
                'rkbu.unit', 'rkbu.subKategoriRkbu.kategori.jenis_kategori_rkbu',
                'rkbu.subKegiatan.kegiatan.program', 'rkbu.tahunAnggaran',
            ])
            ->whereHas('rkbu', function ($rkbu) {
                $rkbu->where('tahun_anggaran_id', session('tahun_anggaran_id'));
                $user = auth()->user();
                $canManageAll = $user && ($user->hasRole('Super Admin')
                    || ($user->hasRole('Administrator') && $user->status_edit === 'aktif'));
                if (! $canManageAll) {
                    $rkbu->where('created_by', auth()->id());
                }
            });

        RkbuListFilters::apply($query, $filters);
        if ($search !== '') {
            $like = '%' . addcslashes($search, '%_\\') . '%';
            $query->where(function ($items) use ($like) {
                $items->where('nama_barang', 'like', $like)
                    ->orWhere('spesifikasi', 'like', $like)
                    ->orWhere('harga_satuan', 'like', $like)
                    ->orWhereHas('rkbu', fn ($rkbu) => $rkbu
                        ->where('nomor_rkbu', 'like', $like)
                        ->orWhereHas('subKategoriRkbu', fn ($sub) => $sub
                            ->where('kode_sub_kategori_rkbu', 'like', $like)
                            ->orWhere('nama_sub_kategori_rkbu', 'like', $like))
                        ->orWhereHas('creator', fn ($user) => $user->where('nama', 'like', $like)));
            });
        }

        $query->whereHas('rkbu.subKategoriRkbu', function ($subcategory) use ($categories, $jenisKategori) {
            $subcategory->where(function ($labels) use ($categories) {
                foreach ($categories as $index => $category) {
                    $pattern = '%' . $category . '%';
                    $condition = fn ($terms) => $terms->where('nama_sub_kategori_rkbu', 'like', $pattern)
                        ->orWhereHas('kategori', fn ($kategori) => $kategori
                            ->where('nama_kategori_rkbu', 'like', $pattern)
                            ->orWhereHas('jenis_kategori_rkbu', fn ($jenis) => $jenis->where('nama_jenis_kategori_rkbu', 'like', $pattern)));
                    $index === 0 ? $labels->where($condition) : $labels->orWhere($condition);
                }
            });
            if ($jenisKategori) {
                $subcategory->whereHas('kategori.jenis_kategori_rkbu', fn ($jenis) => $jenis->where('nama_jenis_kategori_rkbu', $jenisKategori));
            }
        });

        $records = $query->get()->sortBy(fn ($record) =>
            ($record->rkbu?->subKategoriRkbu?->kode_sub_kategori_rkbu ?? '') . ' ' . $record->nama_barang
        )->values();

        $pdf = Pdf::loadView('rkbu.rkbu_modal.pdf', [
            'records' => $records,
            'judulHeader' => JudulHeader::first(),
            'title' => $title,
            'tahunAnggaran' => session('tahun_anggaran'),
            'totalAnggaran' => $records->sum('total_anggaran'),
        ])->setPaper('a4', 'portrait');
        $pdf->render();
        $pdf->getCanvas()->page_text(48, 810, 'Halaman {PAGE_NUM}/{PAGE_COUNT}', null, 8, [0, 0, 0]);

        return $pdf->stream($filename . '-' . now()->format('Ymd-His') . '.pdf');
    }
}
