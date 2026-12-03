<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('gurus', function (Blueprint $table) {
            if (! Schema::hasColumn('gurus', 'status')) {
                $table->string('status', 10)->default('aktif')->after('telepon'); // aktif | nonaktif
            }
        });
    }

    public function down(): void
    {
        Schema::table('gurus', function (Blueprint $table) {
            if (Schema::hasColumn('gurus', 'status')) {
                $table->dropColumn('status');
            }
        });
    }
};
