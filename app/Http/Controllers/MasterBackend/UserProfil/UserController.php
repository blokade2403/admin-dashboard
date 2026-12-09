<?php

namespace App\Http\Controllers\MasterBackend\UserProfil;

use App\Http\Controllers\Controller;
use App\Models\MasterBackend\SettingUser\Fase;
use App\Models\MasterBackend\SettingUser\Position;
use App\Models\MasterBackend\SettingUser\Role;
use App\Models\MasterBackend\SettingUser\Unit;
use App\Models\MasterBackend\UserProfil\User;
use Illuminate\Http\Request;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index()
    {
        $positions = Position::all();
        $roles = Role::all();
        $units = Unit::all();
        $fases = Fase::all();
        $users = User::with(['position', 'roles', 'unit'])->orderBy('nama')->get();
        return view(
            'master_backend.setting_users.manage',
            ['config' => 'users', 'records' => $users, 'positions' => $positions, 'roles' => $roles, 'units' => $units],
        );
    }

    public function create()
    {
        $positions = Position::all();
        $roles = Role::all();
        $units = Unit::all();
        $fases = Fase::all();
        return view('master_backend.user.create', compact('positions', 'roles', 'units', 'fases'), [
            'title' => 'Halaman Create User',
            'title2' => 'User',
            'routePrefix' => 'users',
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'nip' => 'required|string|max:255|unique:users,nip',
            'nama' => 'required|string|max:255',
            'username' => 'required|string|max:255|unique:users,username',
            'email' => 'nullable|email|max:255|unique:users,email',
            'password' => 'required|string|min:8|max:255|confirmed',
            'password_confirmation' => 'required|string',
            'unit_id' => 'required|uuid|exists:units,id',
            'position_id' => 'required|uuid|exists:positions,id',
            'status_user' => 'required|in:aktif,nonaktif',
            'status_edit' => 'required|in:aktif,nonaktif',
            'roles' => 'required|array|min:1|max:100',
            'roles.*' => ['required', 'uuid', 'distinct', Rule::exists('roles', 'id')],
        ]);

        $user = User::create([
            'id' => Str::uuid(),
            'nip' => $request->nip,
            'nama' => $request->nama,
            'username' => $request->username,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'unit_id' => $request->unit_id,
            'position_id' => $request->position_id,
            'status_user' => $request->status_user,
            'status_edit' => $request->status_edit,
        ]);

        $user->roles()->attach($request->roles);

        return redirect()->route('users.index')->with('success', 'User berhasil ditambahkan');
    }

    public function edit($id)
    {
        $user = User::with('roles')->findOrFail($id);
        $positions = Position::all();
        $roles = Role::all();
        $units = Unit::all();
        $fases = Fase::all();

        return view(
            'master_backend.user.edit',
            compact('user', 'positions', 'roles', 'units', 'fases'),
        );
    }

    public function updateStatus(Request $request, $id)
    {
        $validated = $request->validate(['status_edit' => 'required|in:aktif,nonaktif']);
        $user = User::findOrFail($id);
        $user->status_edit = $validated['status_edit'];
        $user->save();

        return back()->with('success', 'Status berhasil diupdate');
    }

    public function bulkAction(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'user_ids' => ['required', 'array', 'min:1', 'max:200'],
            'user_ids.*' => ['required', 'uuid', 'distinct', Rule::exists('users', 'id')],
            'bulk_action' => ['required', Rule::in(['add_role', 'replace_roles', 'remove_role', 'activate', 'deactivate', 'delete'])],
            'role_id' => ['required_if:bulk_action,add_role,replace_roles,remove_role', 'nullable', 'uuid', Rule::exists('roles', 'id')],
        ]);

        if ($validator->fails()) {
            return redirect()->route('users.index')->with('error', 'Pilih data dan aksi yang valid, lalu coba kembali.');
        }

        $data = $validator->validated();
        $users = User::query()->whereIn('id', $data['user_ids'])->get();
        if ($users->count() !== count(array_unique($data['user_ids']))) {
            return redirect()->route('users.index')->with('error', 'Sebagian pengguna tidak ditemukan. Muat ulang daftar lalu pilih kembali.');
        }

        if ($data['bulk_action'] === 'delete') {
            foreach ($users as $user) {
                if ($this->hasCascadeReferences($user)) {
                    return redirect()->route('users.index')->with('error', 'Penghapusan dibatalkan karena satu atau lebih pengguna masih terkait dengan penugasan atau riwayat data.');
                }
            }
        }

        if ($data['bulk_action'] === 'remove_role') {
            foreach ($users as $user) {
                $hasRole = $user->roles()->where('roles.id', $data['role_id'])->exists();
                if ($hasRole && $user->roles()->count() <= 1) {
                    return redirect()->route('users.index')->with('error', 'Role tidak dapat dicabut karena setiap pengguna harus memiliki minimal satu role.');
                }
            }
        }

        try {
            DB::transaction(function () use ($data, $users): void {
                foreach ($users as $user) {
                    match ($data['bulk_action']) {
                        'add_role' => $user->roles()->syncWithoutDetaching([$data['role_id']]),
                        'replace_roles' => $user->roles()->sync([$data['role_id']]),
                        'remove_role' => $user->roles()->detach([$data['role_id']]),
                        'activate' => $user->update(['status_user' => 'aktif']),
                        'deactivate' => $user->update(['status_user' => 'nonaktif']),
                        'delete' => tap($user, function (User $target): void {
                            $target->roles()->detach();
                            $target->validatorRoles()->detach();
                            $target->delete();
                        }),
                    };
                }
            });
        } catch (QueryException $exception) {
            report($exception);

            return redirect()->route('users.index')->with('error', 'Aksi massal gagal diproses karena data masih digunakan atau berubah. Muat ulang daftar lalu coba kembali.');
        }

        $message = match ($data['bulk_action']) {
            'add_role' => 'Role berhasil ditambahkan ke pengguna terpilih.',
            'replace_roles' => 'Role pengguna terpilih berhasil diperbarui.',
            'remove_role' => 'Role berhasil dicabut dari pengguna terpilih.',
            'activate' => 'Pengguna terpilih berhasil diaktifkan.',
            'deactivate' => 'Pengguna terpilih berhasil dinonaktifkan.',
            'delete' => 'Pengguna terpilih berhasil dihapus.',
        };

        return redirect()->route('users.index')->with('success', $message);
    }

    public function update(Request $request, $id)
    {
        $user = User::findOrFail($id);

        $request->validate([
            'nip' => ['required', 'string', 'max:255', Rule::unique('users', 'nip')->ignore($user->id)],
            'nama' => 'required|string|max:255',
            'username' => ['required', 'string', 'max:255', Rule::unique('users', 'username')->ignore($user->id)],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => 'nullable|string|min:8|max:255|confirmed',
            'unit_id' => 'required|uuid|exists:units,id',
            'position_id' => 'required|uuid|exists:positions,id',
            'status_user' => 'required|in:aktif,nonaktif',
            'status_edit' => 'required|in:aktif,nonaktif',
            'roles' => 'required|array|min:1|max:100',
            'roles.*' => ['required', 'uuid', 'distinct', Rule::exists('roles', 'id')],
        ]);

        $data = [
            'nip' => $request->nip,
            'nama' => $request->nama,
            'username' => $request->username,
            'email' => $request->email,
            'unit_id' => $request->unit_id,
            'position_id' => $request->position_id,
            'status_user' => $request->status_user,
            'status_edit' => $request->status_edit,
        ];

        // Update password hanya jika diisi
        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }

        $user->update($data);

        $user->roles()->sync($request->roles);

        return redirect()->route('users.index')->with('success', 'User berhasil diperbarui');
    }

    public function destroy($id)
    {
        $user = User::findOrFail($id);

        if ($this->hasCascadeReferences($user)) {
            return redirect()->route('users.index')->with(
                'error',
                'User tidak dapat dihapus karena masih terkait dengan penugasan atau riwayat data.'
            );
        }

        try {
            DB::transaction(function () use ($user) {
                $user->roles()->detach();
                $user->validatorRoles()->detach();
                $user->delete();
            });
        } catch (QueryException $exception) {
            report($exception);

            return redirect()->route('users.index')->with(
                'error',
                'User tidak dapat dihapus karena masih digunakan pada data lain.'
            );
        }

        return redirect()->route('users.index')->with('success', 'User berhasil dihapus');
    }

    private function hasCascadeReferences(User $user): bool
    {
        // Existing foreign keys cascade from these tables. Preserve their business
        // and audit records by refusing user deletion while a reference exists.
        foreach ([
            'position_assignments', 'user_pptk', 'user_validator_roles',
            'pagu_anggarans', 'rkbu_edit_histories', 'spjs', 'master_spjs',
            'sub_kategori_pendukung_ppk',
        ] as $table) {
            if (Schema::hasTable($table) && DB::table($table)->where('user_id', $user->id)->exists()) {
                return true;
            }
        }

        return false;
    }
}
