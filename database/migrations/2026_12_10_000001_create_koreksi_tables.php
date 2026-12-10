<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('koreksi_unggahan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bank_soal_id')->constrained('bank_soal')->cascadeOnDelete();
            $table->foreignId('paket_id')->constrained('paket')->cascadeOnDelete();
            $table->string('nama_berkas');
            $table->string('path_berkas');
            $table->unsignedSmallInteger('jumlah_halaman')->default(0);
            $table->string('status', 24)->default('antre');
            $table->text('pesan_error')->nullable();
            $table->timestamps();

            $table->index(['bank_soal_id', 'status']);
            $table->index(['paket_id', 'created_at']);
        });

        Schema::create('lembar_koreksi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('koreksi_unggahan_id')->constrained('koreksi_unggahan')->cascadeOnDelete();
            $table->unsignedSmallInteger('halaman');
            $table->string('path_gambar');
            $table->string('path_debug')->nullable();
            $table->unsignedSmallInteger('no_absen')->nullable();
            $table->string('nama_siswa', 120)->nullable();
            $table->json('jawaban_terbaca')->nullable();
            $table->json('jawaban_final')->nullable();
            $table->string('status', 24)->default('diproses');
            $table->unsignedSmallInteger('skor_benar')->default(0);
            $table->unsignedSmallInteger('skor_total')->default(0);
            $table->decimal('nilai', 5, 2)->default(0);
            $table->text('pesan_error')->nullable();
            $table->timestamps();

            $table->index(['koreksi_unggahan_id', 'halaman']);
            $table->index(['koreksi_unggahan_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lembar_koreksi');
        Schema::dropIfExists('koreksi_unggahan');
    }
};
