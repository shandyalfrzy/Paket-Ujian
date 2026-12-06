<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('soal_varian', function (Blueprint $table) {
            $table->boolean('sudah_diregenerasi')->default(false)->after('keputusan_guru');
            $table->json('opsi_akhir')->nullable()->after('sudah_diregenerasi');
            $table->string('kunci_akhir', 4)->nullable()->after('opsi_akhir');
        });
    }

    public function down(): void
    {
        Schema::table('soal_varian', function (Blueprint $table) {
            $table->dropColumn(['sudah_diregenerasi', 'opsi_akhir', 'kunci_akhir']);
        });
    }
};
