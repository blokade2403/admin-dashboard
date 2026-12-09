<?php

namespace App\Http\Controllers\MasterBackend\SettingInput;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Validator;
use App\Models\MasterBackend\SettingInput\TahunAnggaran;
use App\Models\MasterBackend\SettingUser\Fase;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class TahunAnggaranController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $tahun_anggarans = TahunAnggaran::with('fase')->orderByDesc('nama_tahun_anggaran')->get();
        $fase = Fase::orderBy('urutan')->get();

        return view('master_backend.setting_input.manage', [
            'config' => 'tahun_anggarans', 'records' => $tahun_anggarans, 'fases' => $fase,
        ]);
    }

    public function create()
    {
        $fase = Fase::all();
        return view('master_backend.setting_input.tahun_anggaran.create', [
            'title' => 'Halaman Tahun Anggaran',
            'title2' => 'Tahun Anggaran',
            'routePrefix' => 'tahun_anggarans',
            'fase' => $fase,
        ]);
    }

    public function store(Request $request, TahunAnggaran $TahunAnggaran)
    {
        $data = $request->validate([
            'nama_tahun_anggaran' => ['required', 'string', 'max:255'],
            'status' => ['required', Rule::in(['aktif', 'nonaktif'])],
            'fase_id' => ['required', 'uuid', Rule::exists('fases', 'id')],
        ]);

        $TahunAnggaran = new TahunAnggaran($data);

        $TahunAnggaran->save();

        return redirect()
            ->route('tahun_anggarans.index')
            ->with('success', 'Tahun Anggaran updated successfully.');
    }

    /**
     * Display the specified resource.
     */
    public function show(TahunAnggaran $TahunAnggaran)
    {
        return view('master_backend.setting_input.tahun_anggaran.show', compact('TahunAnggaran'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(TahunAnggaran $TahunAnggaran)
    {
        $fase = Fase::all();
        return view('master_backend.setting_input.tahun_anggaran.edit', compact('TahunAnggaran'), [
            'title' => 'Halaman Tahun Anggaran',
            'title2' => 'Tahun Anggaran',
            'routePrefix' => 'tahun_anggarans',
            'fase' => $fase,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, TahunAnggaran $TahunAnggaran)
    {
        $data = $request->validate([
            'nama_tahun_anggaran' => ['required', 'string', 'max:255'],
            'status' => ['required', Rule::in(['aktif', 'nonaktif'])],
            'fase_id' => ['required', 'uuid', Rule::exists('fases', 'id')],
        ]);
        $TahunAnggaran->update($data);
        return redirect()
            ->route('tahun_anggarans.index')
            ->with('success', 'Data Berhasil di Update');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(TahunAnggaran $TahunAnggaran)
    {
        $references = [
            ['rkbus', 'tahun_anggaran_id'], ['usulan_belanjas', 'tahun_anggaran_id'],
            ['pagu_anggarans', 'tahun_anggaran_id'], ['pagu_subkategori_rkbus', 'tahun_anggaran_id'],
            ['tanggal_perencanaans', 'id_tahun_anggaran'], ['dokumen_perencanaans', 'tahun_anggaran_id'],
            ['pagu_anggaran_histories', 'tahun_anggaran_id'], ['rba_ikhtisar_realisasis', 'tahun_anggaran_id'],
            ['target_pendapatans', 'tahun_anggaran_id'],
        ];
        foreach ($references as [$table, $column]) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, $column) && DB::table($table)->where($column, $TahunAnggaran->id)->exists()) {
                return redirect()->route('tahun_anggarans.index')->with('error', 'Tahun anggaran masih memiliki data terkait dan tidak dapat dihapus.');
            }
        }

        $TahunAnggaran->delete();

        return redirect()
            ->route('tahun_anggarans.index')
            ->with('success', 'Tahun Anggaran deleted successfully.');
    }
}
