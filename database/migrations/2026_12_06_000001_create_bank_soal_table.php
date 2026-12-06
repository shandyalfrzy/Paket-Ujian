<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bank_soal', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('judul', 150);
            $table->string('mata_pelajaran', 100)->nullable();
            $table->string('kurikulum', 50)->default('Merdeka');
            $table->unsignedTinyInteger('jumlah_versi')->default(2);
            $table->string('nama_berkas');
            $table->string('path_berkas');
            $table->unsignedBigInteger('ukuran_berkas')->default(0);
            $table->unsignedSmallInteger('jumlah_soal')->nullable();
            $table->longText('teks_ekstrak')->nullable();
            $table->string('status', 32)->default('queued');
            $table->text('pesan_error')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bank_soal');
    }
};
