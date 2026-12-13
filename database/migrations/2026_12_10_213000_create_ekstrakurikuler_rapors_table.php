<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ekstrakurikuler_rapors', function (Blueprint $table) {
            $table->id();

            $table->foreignId('siswa_id')
                ->constrained('siswas')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();

            $table->foreignId('semester_id')
                ->constrained('semesters')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();

            $table->foreignId('kelas_akademik_id')
                ->constrained('kelas_akademiks')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();

            $table->string('nama_ekskul', 120);
            $table->string('predikat', 30)->default('Baik');
            $table->text('keterangan')->nullable();

            $table->timestamps();

            $table->index(['siswa_id', 'semester_id', 'kelas_akademik_id'], 'idx_ekskul_rapor_siswa_sem_kelas');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ekstrakurikuler_rapors');
    }
};
