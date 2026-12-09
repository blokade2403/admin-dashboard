<?php

namespace App\Http\Controllers\MasterBackend\SettingUser;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\MasterBackend\SettingUser\Fase;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class FaseController extends Controller
{
    public function index()
    {
        $fases = Fase::orderBy('urutan')->get();
        $fases->loadCount('tahunAnggarans');
        return view('master_backend.setting_users.manage', ['config' => 'fases', 'records' => $fases]);
    }

    public function create()
    {
        return view('master_backend.setting_users.fase.create', [
            'title' => 'Halaman Fase',
            'title2' => 'Fase',
            'routePrefix' => 'fases',
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate(['nama_fase' => 'required|string|max:255', 'urutan' => 'required|integer|min:1|max:255']);
        $fase = new Fase($validated);

        $fase->save();
        return redirect()
            ->route('fases.index')
            ->with('success', 'Data Struktur fase Berhasil di Tambahkan');
    }

    public function show(Fase $fase)
    {
        //
    }

    public function edit(Fase $fase)
    {
        return view('master_backend.setting_users.fase.edit', [
            'fases' => $fase,
            'title' => 'Halaman Fase',
            'title2' => 'Fase',
            'routePrefix' => 'fases',
        ]);
    }

    public function update(Request $request, Fase $fase)
    {
        $validated = $request->validate(['nama_fase' => 'required|string|max:255', 'urutan' => 'required|integer|min:1|max:255']);
        $fase->update($validated);
        return redirect()
            ->route('fases.index')
            ->with('success', 'Data Struktur fase Berhasil di Update');
    }

    public function destroy($id)
    {
        $fase = Fase::findOrFail($id);
        $isReferenced = $fase->tahunAnggarans()->exists();
        foreach (['tanggal_perencanaans', 'dokumen_perencanaans'] as $table) {
            if (Schema::hasTable($table) && DB::table($table)->where('fase_id', $fase->id)->exists()) {
                $isReferenced = true;
                break;
            }
        }
        if ($isReferenced) {
            return redirect()->route('fases.index')->with('error', 'Fase masih digunakan oleh tahun anggaran atau dokumen perencanaan dan tidak dapat dihapus.');
        }
        $fase->delete();

        return redirect()->route('fases.index')->with('success', 'Data fase Berhasil dihapus.');
    }
}
