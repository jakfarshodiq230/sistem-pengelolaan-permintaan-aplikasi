<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('riwayat_status', function (Blueprint $table) {
            $table->id();
            $table->foreignId('permintaan_id')
                ->constrained('permintaan')
                ->cascadeOnDelete();
            $table->string('status_dari', 20)->nullable();
            $table->string('status_ke', 20)->index();
            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete();
            $table->text('catatan')->nullable();
            $table->timestamp('waktu')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_status');
    }
};
