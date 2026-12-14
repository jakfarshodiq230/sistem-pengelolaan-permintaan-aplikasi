<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Perluas kolom jenis dari enum menjadi varchar(50) agar mendukung kategori baru seperti 'lainnya'
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE permintaan MODIFY jenis VARCHAR(50) NOT NULL');
        }

        Schema::create('template_tahapan', function (Blueprint $table) {
            $table->id();
            $table->string('jenis', 50)->index();
            $table->foreignId('parent_id')
                ->nullable()
                ->constrained('template_tahapan')
                ->cascadeOnDelete();
            $table->unsignedSmallInteger('urutan')->default(1);
            $table->string('nama_tahapan', 150);
            $table->text('deskripsi_panduan')->nullable();
            $table->boolean('wajib_bukti')->default(true);
            $table->unsignedTinyInteger('bobot')->default(1);
            $table->boolean('aktif')->default(true);
            $table->timestamps();

            $table->index(['jenis', 'parent_id', 'urutan']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('template_tahapan');
    }
};
