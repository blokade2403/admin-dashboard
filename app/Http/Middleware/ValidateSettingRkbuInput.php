<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class ValidateSettingRkbuInput
{
    private const RULES = [
        'aktivitas' => [
            'id_program' => ['required', 'exists:programs,id_program'],
            'id_sub_kegiatan' => ['required', 'exists:sub_kegiatans,id_sub_kegiatan'],
            'kode_aktivitas' => ['required', 'string', 'max:255'],
            'nama_aktivitas' => ['required', 'string', 'max:255'],
        ],
        'jenis_belanjas' => [
            'kode_jenis_belanja' => ['required', 'string', 'max:255'],
            'nama_jenis_belanja' => ['required', 'string', 'max:255'],
        ],
        'jenis_kategori_rkbus' => [
            'id_jenis_belanja' => ['required', 'exists:jenis_belanjas,id_jenis_belanja'],
            'kode_jenis_kategori_rkbu' => ['required', 'string', 'max:255'],
            'nama_jenis_kategori_rkbu' => ['required', 'string', 'max:255'],
        ],
        'programs' => [
            'kode_program' => ['required', 'string', 'max:255'],
            'nama_program' => ['required', 'string', 'max:255'],
        ],
        'kegiatans' => [
            'id_program' => ['required', 'exists:programs,id_program'],
            'kode_kegiatan' => ['required', 'string', 'max:255'],
            'nama_kegiatan' => ['required', 'string', 'max:255'],
        ],
        'sub_kegiatans' => [
            'id_kegiatan' => ['required', 'exists:kegiatans,id_kegiatan'],
            'kode_sub_kegiatan' => ['required', 'string', 'max:255'],
            'nama_sub_kegiatan' => ['required', 'string', 'max:255'],
            'id_sumber_dana' => ['required', 'exists:sumber_danas,id_sumber_dana'],
            'tujuan_sub_kegiatan' => ['required', 'string', 'max:5000'],
            'indikator_sub_kegiatan' => ['required', 'string', 'max:5000'],
        ],
        'kategori_rekenings' => [
            'kode_kategori_rekening' => ['required', 'string', 'max:255'],
            'nama_kategori_rekening' => ['required', 'string', 'max:255'],
        ],
        'obyek_belanjas' => [
            'id_jenis_kategori_rkbu' => ['required', 'exists:jenis_kategori_rkbus,id_jenis_kategori_rkbu'],
            'kode_obyek_belanja' => ['required', 'string', 'max:255'],
            'nama_obyek_belanja' => ['required', 'string', 'max:255'],
        ],
        'kategori_rkbus' => [
            'id_jenis_kategori_rkbu' => ['required', 'exists:jenis_kategori_rkbus,id_jenis_kategori_rkbu'],
            'id_obyek_belanja' => ['required', 'exists:obyek_belanjas,id_obyek_belanja'],
            'kode_kategori_rkbu' => ['required', 'string', 'max:255'],
            'nama_kategori_rkbu' => ['required', 'string', 'max:255'],
        ],
        'sumber_danas' => [
            'nama_sumber_dana' => ['required', 'string', 'max:255'],
        ],
        'rekening_belanjas' => [
            'id_aktivitas' => ['required', 'exists:aktivitas,id_aktivitas'],
            'kode_rekening_belanja' => ['required', 'string', 'max:255'],
            'nama_rekening_belanja' => ['required', 'string', 'max:255'],
        ],
        'sub_kategori_rekenings' => [
            'id_kategori_rekening' => ['required', 'exists:kategori_rekenings,id_kategori_rekening'],
            'kode_sub_kategori_rekening' => ['required', 'string', 'max:255'],
            'nama_sub_kategori_rekening' => ['required', 'string', 'max:255'],
        ],
        'sub_kategori_rkbus' => [
            'id_kategori_rkbu' => ['required', 'exists:kategori_rkbus,id_kategori_rkbu'],
            'id_sub_kategori_rekening' => ['required', 'exists:sub_kategori_rekenings,id_sub_kategori_rekening'],
            'kode_sub_kategori_rkbu' => ['required', 'string', 'max:255'],
            'nama_sub_kategori_rkbu' => ['required', 'string', 'max:255'],
            'status' => ['nullable', 'string', 'max:255'],
        ],
    ];

    public function handle(Request $request, Closure $next)
    {
        if ($request->isMethod('post') || $request->isMethod('put') || $request->isMethod('patch')) {
            $routeName = $request->route()?->getName();
            [$resource, $action] = array_pad(explode('.', (string) $routeName, 2), 2, null);

            if (in_array($action, ['store', 'update'], true) && isset(self::RULES[$resource])) {
                $request->validate(self::RULES[$resource]);
            }
        }

        return $next($request);
    }
}
