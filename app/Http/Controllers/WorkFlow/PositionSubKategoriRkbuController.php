<?php

namespace App\Http\Controllers\WorkFlow;

use App\Http\Controllers\Controller;
use App\Models\MasterBackend\SettingRkbu\SubKategoriRkbu;
use App\Models\MasterBackend\SettingUser\Position;
use App\Models\WorkFlow\PositionSubKategoriRkbu;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PositionSubKategoriRkbuController extends Controller
{
    public function index()
    {
        $data = PositionSubKategoriRkbu::with(['position', 'subKategoriRkbu'])
            ->get()
            ->sortBy(fn ($mapping) => strtolower(
                ($mapping->position?->nama_jabatan ?? '').' '.
                ($mapping->subKategoriRkbu?->nama_sub_kategori_rkbu ?? '')
            ))
            ->values();

        $positions = Position::orderBy('nama_jabatan')->get();

        $subKategoriRkbus = SubKategoriRkbu::orderBy('kode_sub_kategori_rkbu')->get();

        return view('master_backend.workflow_setting.manage', [
            'config' => 'position_sub_kategori_rkbu',
            'records' => $data,
            'optionSets' => [
                'positions' => $positions,
                'subKategoriRkbus' => $subKategoriRkbus,
            ],
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'position_id' => ['required', 'uuid', Rule::exists('positions', 'id')],
            'id_sub_kategori_rkbu' => ['required', 'uuid', Rule::exists('sub_kategori_rkbus', 'id_sub_kategori_rkbu')],
        ]);

        PositionSubKategoriRkbu::create($data);

        return back()->with('success', 'Mapping berhasil ditambahkan');
    }

    public function update(Request $request, PositionSubKategoriRkbu $positionSubKategoriRkbu)
    {
        $data = $request->validate([
            'position_id' => ['required', 'uuid', Rule::exists('positions', 'id')],
            'id_sub_kategori_rkbu' => ['required', 'uuid', Rule::exists('sub_kategori_rkbus', 'id_sub_kategori_rkbu')],
        ]);

        $positionSubKategoriRkbu->update($data);

        return redirect()->route('position_sub_kategori_rkbu.index')->with('success', 'Mapping berhasil diperbarui.');
    }

    public function destroy(PositionSubKategoriRkbu $positionSubKategoriRkbu)
    {
        $positionSubKategoriRkbu->delete();

        return back()->with('success', 'Mapping berhasil dihapus');
    }
}
