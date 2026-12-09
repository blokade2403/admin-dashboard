<?php

namespace App\Http\Controllers\MasterBackend\SettingInput;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Validator;
use App\Models\MasterBackend\SettingInput\UraianSatu;

class UraianSatuController extends Controller
{
    public function index()
    {
        $uraian_satus = UraianSatu::orderBy('nama_uraian_1')->get();
        return view('master_backend.setting_input.manage', ['config' => 'uraian_satus', 'records' => $uraian_satus]);
    }

    public function create()
    {
        return view('master_backend.setting_input.uraian_satu.create', [
            'title' => 'Halaman Uraian Satu',
            'title2' => 'Uraian Satu',
            'routePrefix' => 'uraian_satus',
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate(['nama_uraian_1' => ['required', 'string', 'max:255']]);
        UraianSatu::create($data);

        // Redirect ke halaman yang diinginkan dengan pesan sukses
        return redirect()
            ->route('uraian_satus.index')
            ->with('success', 'KSP berhasil ditambahkan.');
    }

    public function show(UraianSatu $uraianSatu)
    {
        //
    }

    public function edit(UraianSatu $uraianSatu)
    {
        // $uraianSatu = UraianSatu::all();
        return view('master_backend.setting_input.uraian_satu.edit', compact('uraianSatu'), [
            'title' => 'Halaman Uraian Satu',
            'title2' => 'Uraian Satu',
            'routePrefix' => 'uraian_satus',
        ]);
    }

    public function update(Request $request, UraianSatu $uraianSatu)
    {
        $data = $request->validate(['nama_uraian_1' => ['required', 'string', 'max:255']]);
        $uraianSatu->update($data);

        // Redirect ke halaman yang diinginkan dengan pesan sukses
        return redirect()
            ->route('uraian_satus.index')
            ->with('success', 'Data uraian_satu berhasil ditambahkan.');
    }

    public function destroy($id)
    {
        $uraianSatu = UraianSatu::findOrFail($id);
        $uraianSatu->delete();
        return redirect()->route('uraian_satus.index')->with('success', 'Data Berhasil di Delete');
    }
}
