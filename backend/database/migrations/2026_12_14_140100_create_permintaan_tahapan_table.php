<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('permintaan_tahapan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('permintaan_id')
                ->constrained('permintaan')
                ->cascadeOnDelete();
            $table->foreignId('parent_id')
                ->nullable()
                ->constrained('permintaan_tahapan')
                ->cascadeOnDelete();
            $table->unsignedSmallInteger('urutan')->default(1);
            $table->string('nama_tahapan', 150);
            $table->text('deskripsi')->nullable();
            $table->enum('status', ['belum', 'proses', 'selesai', 'dilewati'])->default('belum')->index();
            $table->boolean('wajib_bukti')->default(true);
            $table->unsignedTinyInteger('bobot')->default(1);
            $table->date('estimasi_mulai')->nullable();
            $table->date('estimasi_selesai')->nullable();
            $table->foreignId('dikerjakan_oleh')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->text('catatan_hasil')->nullable();
            $table->foreignId('lampiran_id')
                ->nullable()
                ->constrained('lampiran')
                ->nullOnDelete();
            $table->timestamp('mulai_pada')->nullable();
            $table->timestamp('selesai_pada')->nullable();
            $table->timestamps();

            $table->index(['permintaan_id', 'parent_id', 'urutan']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('permintaan_tahapan');
    }
};
