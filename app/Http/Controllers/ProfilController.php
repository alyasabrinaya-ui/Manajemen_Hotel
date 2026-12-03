<?php

namespace App\Http\Controllers;

use App\Support\Kontak;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class ProfilController extends Controller
{
    public function edit(Request $request)
    {
        return view('profil.edit', ['user' => $request->user()]);
    }

    public function update(Request $request)
    {
        $user = $request->user();
        $tamu = $user->hasRole('tamu');

        $request->merge(Kontak::bersihkan($request->only(['email', 'no_hp'])));

        if ($tamu) {
            // Tamu: cukup salah satu email atau nomor HP.
            $kontak = Kontak::aturan();
        } else {
            // Staf masuk dengan email, jadi email tetap wajib.
            $kontak = [
                'email' => ['required', 'string', 'email:rfc', 'max:255'],
                'no_hp' => ['nullable', 'string', 'regex:'.Kontak::REGEX_HP],
            ];
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],

            'email' => [
                ...$kontak['email'],
                Rule::unique('users', 'email')->ignore($user),
            ],

            'no_hp' => [
                ...$kontak['no_hp'],
                Rule::unique('users', 'no_hp')->ignore($user),
            ],

            ...($tamu ? [
                'no_identitas' => ['required', 'digits:16'],
                'status_pernikahan' => Kontak::aturanStatusPernikahan(),
            ] : []),
        ], [
            'email.unique' => 'Email ini sudah dipakai akun lain.',
            'no_hp.unique' => 'Nomor HP ini sudah dipakai akun lain.',
            ...Kontak::pesan(),
        ]);

        DB::transaction(function () use ($user, $data, $tamu) {
            $user = $user->newQuery()
                ->lockForUpdate()
                ->findOrFail($user->id);

            $user->fill([
                'name' => $data['name'],
                'email' => $data['email'] ?? null,
                'no_hp' => $data['no_hp'] ?? null,
            ]);

            if ($user->isDirty('email')) {
                $user->email_verified_at = null;
            }

            $user->save();

            if ($tamu) {
                $user->tamu()->updateOrCreate([], [
                    'nama' => $data['name'],
                    'email' => $data['email'] ?? null,
                    'no_hp' => $data['no_hp'] ?? null,
                    'no_identitas' => $data['no_identitas'],
                    'status_pernikahan' => $data['status_pernikahan'],
                ]);
            }
        }, attempts: 5);

        return back()->with('success', 'Profil berhasil diperbarui.');
    }

    public function password(Request $request)
    {
        $data = $request->validate([
            'current_password' => [
                'required',
                'current_password',
            ],

            'password' => [
                'required',
                'confirmed',
                Password::min(8),
                'max:72',
            ],
        ]);

        $request->user()->update([
            'password' => $data['password'],
        ]);

        $request->session()->regenerate();

        return back()->with(
            'success',
            'Kata sandi berhasil diperbarui.'
        );
    }
}