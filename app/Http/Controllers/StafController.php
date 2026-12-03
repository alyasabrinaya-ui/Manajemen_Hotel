<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

class StafController extends Controller
{
    private const ROLES = ['admin', 'resepsionis'];

    public function index()
    {
        $staf = User::role(self::ROLES)->with('roles')->orderBy('name')->paginate(12);

        return view('admin.staf-index', compact('staf'));
    }

    public function create()
    {
        return view('admin.staf-form', ['staf' => new User]);
    }

    public function store(Request $request)
    {
        return $this->simpan($request, new User);
    }

    // Ubah peran saja, langsung dari tabel staf
    public function peran(Request $request, User $staf)
    {
        abort_unless($staf->hasAnyRole(self::ROLES), 404);
        $data = $request->validate(['role' => ['required', Rule::in(self::ROLES)]]);

        DB::transaction(function () use ($request, $staf, $data) {
            $staf = User::lockForUpdate()->findOrFail($staf->id);
            $this->jagaAdmin($request, $staf, $data['role']);
            $staf->syncRoles([$data['role']]);
        }, attempts: 5);

        return back()->with('success', 'Peran '.$staf->name.' diubah menjadi '.$data['role'].'.');
    }

    private function simpan(Request $request, User $staf)
    {
        abort_if($staf->exists, 404);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($staf)],
            'role' => ['required', Rule::in(self::ROLES)],
            'password' => ['required', 'confirmed', Password::min(12), 'max:72'],
        ]);

        DB::transaction(function () use ($request, $staf, $data) {
            $this->jagaAdmin($request, $staf, $data['role']);

            $staf->fill(['name' => $data['name'], 'email' => $data['email']]);
            $staf->password = $data['password'];
            if ($staf->isDirty('email')) {
                $staf->email_verified_at = null;
            }
            $staf->save();
            $staf->syncRoles([$data['role']]);
        }, attempts: 5);

        return redirect()->route('admin.staf.index')->with('success', 'Akun staf tersimpan.');
    }

    private function jagaAdmin(Request $request, User $staf, string $peranBaru): void
    {
        if ($request->user()->is($staf) && $peranBaru !== 'admin') {
            throw ValidationException::withMessages(['role' => 'Peran akun Anda sendiri harus tetap admin.']);
        }
        if ($peranBaru !== 'admin' && $staf->exists && $staf->hasRole('admin')) {
            Role::where('name', 'admin')->where('guard_name', 'web')->lockForUpdate()->firstOrFail();
            $jumlahAdmin = User::role('admin')->lockForUpdate()->get(['id'])->count();
            if ($jumlahAdmin <= 1) {
                throw ValidationException::withMessages(['role' => 'Sistem harus memiliki setidaknya satu admin.']);
            }
        }
    }
}