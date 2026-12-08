<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

// Fitur chat internal dihapus: buang tabelnya (pesan lebih dulu karena bergantung ke percakapan).
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('chat_pesan');
        Schema::dropIfExists('chat_percakapan');
    }

    public function down(): void
    {
        // Tidak dikembalikan: tabel dibuat ulang oleh migrasi 2025_01_05_000001_create_chat_tables bila fitur chat dipakai lagi.
    }
};
