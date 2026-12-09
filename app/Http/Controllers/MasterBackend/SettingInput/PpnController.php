<?php

namespace App\Http\Controllers\MasterBackend\SettingInput;

use App\Http\Controllers\Controller;
use App\Models\MasterBackend\SettingInput\Ppn;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class PpnController extends Controller
{
    public function index()
    {
        $ppn = Ppn::orderByDesc('created_at')->get();
        return view('master_backend.setting_input.manage', ['config' => 'ppns', 'records' => $ppn]);
    }

    public function create() {}

    public function store(Request $request)
    {
        $data = $request->validate([
            'ppn' => ['required', 'numeric', 'min:0', 'max:100'],
            'status' => ['required', Rule::in(['aktif', 'tidak aktif'])],
        ]);

        $ppn = new Ppn();
        $ppn->ppn = (string) $data['ppn'];
        $ppn->status = $data['status'];
        $ppn->save();

        return redirect()->back()->with('success', 'Data berhasil disimpan');
    }


    public function show($id) {}

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Ppn $statusValidasi) {}

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $ppn = Ppn::findOrFail($id);
        $data = $request->validate([
            'ppn' => ['required', 'numeric', 'min:0', 'max:100'],
            'status' => ['required', Rule::in(['aktif', 'tidak aktif'])],
        ]);
        $ppn->ppn = (string) $data['ppn'];
        $ppn->status = $data['status'];

        $ppn->save();

        return redirect()->back()->with('success', 'Data berhasil diupdate');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Ppn $ppn)
    {
        $ppn->delete();
        return redirect()->route('ppns.index')->with('success', 'Data Berhasil di Hapus');
    }
}
