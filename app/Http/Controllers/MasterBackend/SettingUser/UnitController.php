<?php

namespace App\Http\Controllers\MasterBackend\SettingUser;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Validation\Rule;
use App\Models\MasterBackend\SettingUser\Unit;

class UnitController extends Controller
{
    public function index()
    {
        $units = Unit::withCount(['users', 'positions'])->orderBy('nama_unit')->get();
        return view('master_backend.setting_users.manage', ['config' => 'units', 'records' => $units]);
    }

    public function create()
    {
        return view('master_backend.setting_users.unit.create', [
            'title' => 'Halaman Unit',
            'title2' => 'Unit',
            'routePrefix' => 'units',
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate(['nama_unit' => ['required', 'string', 'max:255', 'unique:units,nama_unit']]);
        $unit = new Unit($validated);

        $unit->save();
        return redirect()->route('units.index')->with('success', 'Unit berhasil ditambahkan.');
    }

    public function show(Unit $unit)
    {
        //
    }

    public function edit(Unit $unit)
    {
        return view('master_backend.setting_users.unit.edit', [
            'units' => $unit,
            'title' => 'Halaman Unit',
            'title2' => 'Unit',
            'routePrefix' => 'units',
        ]);
    }

    public function update(Request $request, Unit $unit)
    {
        $validated = $request->validate(['nama_unit' => ['required', 'string', 'max:255', Rule::unique('units', 'nama_unit')->ignore($unit->id)]]);
        $unit->update($validated);
        return redirect()->route('units.index')->with('success', 'Data Unit berhasil Di Update.');
    }

    public function destroy($id)
    {
        try {
            $unit = Unit::findOrFail($id);
            if ($unit->users()->exists() || $unit->positions()->exists()) {
                return redirect()->route('units.index')->with('error', 'Unit masih digunakan oleh pengguna atau jabatan dan tidak dapat dihapus.');
            }
            $unit->delete();

            return redirect()->route('units.index')->with('success', 'Data berhasil dihapus');
        } catch (\Exception $e) {
            return redirect()->route('units.index')->with('error', 'Data gagal dihapus');
        }
    }
}
