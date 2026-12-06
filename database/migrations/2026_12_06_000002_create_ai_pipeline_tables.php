<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('soal_sumber', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bank_soal_id')->constrained('bank_soal')->cascadeOnDelete();
            $table->unsignedSmallInteger('nomor');
            $table->text('pertanyaan');
            $table->json('opsi');
            $table->string('kunci', 4);
            $table->string('materi')->nullable();
            $table->string('kompetensi')->nullable();
            $table->string('level_kognitif', 32)->nullable();
            $table->timestamps();

            $table->index(['bank_soal_id', 'nomor']);
        });

        Schema::create('paket', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bank_soal_id')->constrained('bank_soal')->cascadeOnDelete();
            $table->string('kode', 8);
            $table->string('status', 32)->default('draft');
            $table->timestamps();

            $table->unique(['bank_soal_id', 'kode']);
        });

        Schema::create('soal_varian', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bank_soal_id')->constrained('bank_soal')->cascadeOnDelete();
            $table->foreignId('paket_id')->constrained('paket')->cascadeOnDelete();
            $table->foreignId('soal_sumber_id')->constrained('soal_sumber')->cascadeOnDelete();
            $table->unsignedSmallInteger('nomor');
            $table->text('pertanyaan');
            $table->json('opsi');
            $table->string('kunci', 4);
            $table->string('status', 32)->default('dibuat');
            $table->unsignedTinyInteger('jumlah_percobaan')->default(0);
            $table->text('alasan_gagal')->nullable();
            $table->string('keputusan_guru', 24)->default('pending');
            $table->timestamps();

            $table->index(['bank_soal_id', 'paket_id', 'nomor']);
            $table->index(['bank_soal_id', 'status']);
        });

        Schema::create('llm_log', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bank_soal_id')->nullable()->constrained('bank_soal')->nullOnDelete();
            $table->foreignId('soal_sumber_id')->nullable()->constrained('soal_sumber')->nullOnDelete();
            $table->foreignId('soal_varian_id')->nullable()->constrained('soal_varian')->nullOnDelete();
            $table->string('penyedia', 50);
            $table->string('model', 100);
            $table->string('peran_agen', 50);
            $table->longText('prompt');
            $table->longText('respons')->nullable();
            $table->unsignedInteger('durasi_ms')->default(0);
            $table->string('hasil', 32)->default('sukses');
            $table->text('pesan_error')->nullable();
            $table->timestamps();

            $table->index(['bank_soal_id', 'peran_agen']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('llm_log');
        Schema::dropIfExists('soal_varian');
        Schema::dropIfExists('paket');
        Schema::dropIfExists('soal_sumber');
    }
};
