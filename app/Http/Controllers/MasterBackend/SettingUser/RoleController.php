<?php

namespace App\Http\Controllers\MasterBackend\SettingUser;

use App\Http\Controllers\Controller;
use App\Models\MasterBackend\SettingUser\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class RoleController extends Controller
{
    public function index()
    {
        $roles = Role::orderBy('nama_role')->get();
        $roles->loadCount('users');
        return view('master_backend.setting_users.manage', ['config' => 'roles', 'records' => $roles]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'nama_role' => 'required|string|max:255|unique:roles,nama_role',
        ]);

        Role::create([
            'id' => Str::uuid(),
            'nama_role' => $request->nama_role,
        ]);

        return back()->with('success', 'Role berhasil ditambahkan');
    }

    public function update(Request $request, $id)
    {
        $role = Role::findOrFail($id);

        $request->validate([
            'nama_role' => ['required', 'string', 'max:255', Rule::unique('roles', 'nama_role')->ignore($role->id)],
        ]);

        $role->update([
            'nama_role' => $request->nama_role,
        ]);

        return back()->with('success', 'Role berhasil diupdate');
    }

    public function destroy($id)
    {
        try {
            $role = Role::findOrFail($id);
            if ($role->users()->exists()) {
                return redirect()->route('roles.index')->with('error', 'Role masih ditetapkan pada pengguna dan tidak dapat dihapus.');
            }
            $role->delete();

            return redirect()->route('roles.index')->with('success', 'Data berhasil dihapus');
        } catch (\Exception $e) {
            return redirect()->route('roles.index')->with('error', 'Data gagal dihapus');
        }
    }
}
