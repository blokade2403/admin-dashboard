<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ProtectSettingRkbuReferences
{
    private const REFERENCES = [
        'aktivitas' => [['rekening_belanjas', 'id_aktivitas']],
        'jenis_belanjas' => [['jenis_kategori_rkbus', 'id_jenis_belanja']],
        'jenis_kategori_rkbus' => [['obyek_belanjas', 'id_jenis_kategori_rkbu'], ['kategori_rkbus', 'id_jenis_kategori_rkbu']],
        'programs' => [['kegiatans', 'id_program']],
        'kegiatans' => [['sub_kegiatans', 'id_kegiatan']],
        'sub_kegiatans' => [['aktivitas', 'id_sub_kegiatan']],
        'kategori_rekenings' => [['sub_kategori_rekenings', 'id_kategori_rekening']],
        'obyek_belanjas' => [['kategori_rkbus', 'id_obyek_belanja']],
        'kategori_rkbus' => [['sub_kategori_rkbus', 'id_kategori_rkbu']],
        'sumber_danas' => [['sub_kegiatans', 'id_sumber_dana']],
        'rekening_belanjas' => [['rkbus', 'id_kode_rekening_belanja'], ['pagu_anggarans', 'id_kode_rekening_belanja']],
        'sub_kategori_rekenings' => [['sub_kategori_rkbus', 'id_sub_kategori_rekening']],
        'sub_kategori_rkbus' => [
            ['rkbus', 'id_sub_kategori_rkbu'],
            ['usulan_barangs', 'id_sub_kategori_rkbu'],
            ['pagu_subkategori_rkbus', 'sub_kategori_rkbu_id'],
            ['position_sub_kategori_rkbus', 'id_sub_kategori_rkbu'],
            ['sub_kategori_pendukung_ppk', 'sub_kategori_rkbu_id'],
        ],
    ];

    public function handle(Request $request, Closure $next)
    {
        if ($request->isMethod('delete')) {
            [$resource, $action] = array_pad(explode('.', (string) $request->route()?->getName(), 2), 2, null);

            if ($action === 'destroy' && isset(self::REFERENCES[$resource])) {
                $id = $request->route()->parameter(array_key_first($request->route()->parameters()));
                $id = is_object($id) && method_exists($id, 'getKey') ? $id->getKey() : $id;

                foreach (self::REFERENCES[$resource] as [$table, $column]) {
                    if (Schema::hasTable($table) && Schema::hasColumn($table, $column) && DB::table($table)->where($column, $id)->exists()) {
                        return redirect()->route($resource.'.index')
                            ->with('error', 'Data masih digunakan oleh data lain dan tidak dapat dihapus.');
                    }
                }
            }
        }

        return $next($request);
    }
}
