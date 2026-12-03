<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tamus', function (Blueprint $table) {
            if (! Schema::hasColumn('tamus', 'status_pernikahan')) {
                $table->string('status_pernikahan', 20)->nullable()->after('no_identitas');
            }
        });

        // Email atau nomor HP boleh kosong (minimal salah satu, divalidasi di aplikasi).
        Schema::table('tamus', function (Blueprint $table) {
            $table->string('no_hp')->nullable()->change();
            $table->string('email')->nullable()->change();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('email')->nullable()->change();

            if (! Schema::hasColumn('users', 'no_hp')) {
                $table->string('no_hp', 20)->nullable()->unique()->after('email');
            }
        });

        // Salin nomor HP tamu ke akunnya agar bisa dipakai untuk masuk.
        // Nomor yang dipakai lebih dari satu akun dilewati (harus unik).
        $pakai = [];

        DB::table('tamus')
            ->whereNotNull('user_id')
            ->whereNotNull('no_hp')
            ->orderBy('id')
            ->get(['user_id', 'no_hp'])
            ->each(function ($tamu) use (&$pakai) {
                $hp = preg_replace('/[\s\-().]/', '', (string) $tamu->no_hp);
                $hp = preg_replace('/^(\+62|62)/', '0', $hp);

                if ($hp === '' || isset($pakai[$hp])) {
                    return;
                }

                $pakai[$hp] = true;
                DB::table('users')->where('id', $tamu->user_id)->update(['no_hp' => $hp]);
            });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['no_hp']);
            $table->dropColumn('no_hp');
        });

        Schema::table('tamus', function (Blueprint $table) {
            $table->dropColumn('status_pernikahan');
        });
    }
};