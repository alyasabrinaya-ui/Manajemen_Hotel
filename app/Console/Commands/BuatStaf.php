<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Spatie\Permission\Models\Role;

class BuatStaf extends Command
{
    protected $signature = 'hotel:buat-staf {role=admin} {--name=} {--email=}';

    protected $description = 'Membuat akun admin atau resepsionis dengan kata sandi yang dimasukkan secara tersembunyi';

    public function handle(): int
    {
        $role = $this->argument('role');
        if (! in_array($role, ['admin', 'resepsionis'], true) || ! Role::where('name', $role)->where('guard_name', 'web')->exists()) {
            $this->error('Pilih admin atau resepsionis dan jalankan seeder peran terlebih dahulu.');

            return self::FAILURE;
        }

        $validator = Validator::make([
            'name' => $this->option('name') ?: $this->ask('Nama lengkap'),
            'email' => $this->option('email') ?: $this->ask('Email'),
            'password' => $this->secret('Kata sandi (minimal 12 karakter)', fallback: false),
            'password_confirmation' => $this->secret('Ulangi kata sandi', fallback: false),
        ], [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')],
            'password' => ['required', 'confirmed', Password::min(12), 'max:72'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        DB::transaction(fn () => User::create($validator->validated())->assignRole($role));
        $this->info('Akun staf berhasil dibuat.');

        return self::SUCCESS;
    }
}
