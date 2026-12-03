<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kamars', function (Blueprint $table) {
            $table->boolean('boleh_merokok')->default(false)->after('status');
            $table->boolean('ada_view')->default(true)->after('boleh_merokok');
        });
    }

    public function down(): void
    {
        Schema::table('kamars', function (Blueprint $table) {
            $table->dropColumn(['boleh_merokok', 'ada_view']);
        });
    }
};