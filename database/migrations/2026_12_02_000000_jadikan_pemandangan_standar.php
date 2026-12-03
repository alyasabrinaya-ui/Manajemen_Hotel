<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('kamars', 'ada_view')) {
            DB::table('kamars')->update(['ada_view' => true]);
        }
    }

    public function down(): void
    {
        // Data yang sudah memiliki pemandangan tidak diubah kembali saat rollback.
    }
};
