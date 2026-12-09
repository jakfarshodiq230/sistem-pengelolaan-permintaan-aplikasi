<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('permintaan', function (Blueprint $table) {
            $table->id();
            $table->string('nomor', 30)->unique();
            $table->string('judul', 200)->index();
            $table->enum('jenis', ['aplikasi_baru', 'pengembangan_fitur', 'perbaikan_bug'])->index();
            $table->text('deskripsi');
            $table->date('target_tanggal')->index();
            $table->enum('prioritas', ['rendah', 'sedang', 'tinggi'])->nullable()->index();
            $table->enum('status', [
                'diajukan',
                'diverifikasi',
                'ditolak',
                'disetujui',
                'dikerjakan',
                'selesai',
            ])->default('diajukan')->index();
            $table->text('alasan_penolakan')->nullable();
            $table->text('catatan_penyelesaian')->nullable();
            $table->foreignId('perangkat_daerah_id')
                ->constrained('perangkat_daerah')
                ->restrictOnDelete();
            $table->foreignId('pemohon_id')
                ->constrained('users')
                ->restrictOnDelete();
            $table->foreignId('developer_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamps();

            $table->index(['perangkat_daerah_id', 'status']);
            $table->index(['developer_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('permintaan');
    }
};
