<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Nilai tengah semester (UTS / rapor bayangan). Tabel terpisah dari `nilais` agar tidak ikut
// rapor resmi, leger, ranking, maupun syarat kenaikan kelas.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nilai_tengahs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('siswa_id')->constrained('siswas')->cascadeOnDelete();
            $table->foreignId('mapel_id')->constrained('mapels')->cascadeOnDelete();
            $table->foreignId('tahun_ajaran_id')->constrained('tahun_ajarans')->cascadeOnDelete();
            $table->unsignedTinyInteger('nilai')->nullable();
            $table->string('catatan', 500)->nullable();
            $table->timestamps();
            $table->unique(['siswa_id', 'mapel_id', 'tahun_ajaran_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nilai_tengahs');
    }
};
