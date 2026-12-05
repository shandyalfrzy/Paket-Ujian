<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exam_packages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('subject', 100)->nullable();
            $table->unsignedTinyInteger('version_count')->default(2);
            $table->string('source_filename');
            $table->string('source_path');
            $table->unsignedBigInteger('source_size')->default(0);
            $table->unsignedSmallInteger('question_count')->nullable();
            $table->string('status', 32)->default('queued');
            $table->text('error_message')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });

        Schema::create('exam_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_package_id')->constrained()->cascadeOnDelete();
            $table->string('package_label', 8)->default('A');
            $table->unsignedSmallInteger('question_number');
            $table->text('source_stem');
            $table->text('variant_stem');
            $table->json('options');
            $table->string('answer_key', 4);
            $table->string('topic')->nullable();
            $table->string('competency')->nullable();
            $table->string('cognitive_level', 32)->nullable();
            $table->string('verification_status', 24)->default('pending');
            $table->string('review_status', 24)->default('pending');
            $table->timestamps();

            $table->index(['exam_package_id', 'package_label']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_questions');
        Schema::dropIfExists('exam_packages');
    }
};
