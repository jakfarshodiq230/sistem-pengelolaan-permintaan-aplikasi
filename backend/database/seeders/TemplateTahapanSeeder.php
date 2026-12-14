<?php

namespace Database\Seeders;

use App\Models\TemplateTahapan;
use Illuminate\Database\Seeder;

class TemplateTahapanSeeder extends Seeder
{
    public function run(): void
    {
        if (TemplateTahapan::count() > 0) {
            return;
        }

        $templates = [
            'aplikasi_baru' => [
                [
                    'urutan' => 1,
                    'nama_tahapan' => 'Analisa Kebutuhan Sistem',
                    'deskripsi_panduan' => 'Pengumpulan kebutuhan bisnis, aktor pengguna, dan ruang lingkup fitur.',
                    'wajib_bukti' => true,
                    'bobot' => 1,
                    'subs' => [
                        ['urutan' => 1, 'nama_tahapan' => 'Wawancara & Identifikasi Proses Bisnis', 'deskripsi_panduan' => 'Notulen rapat kebutuhan bersama Perangkat Daerah.', 'wajib_bukti' => true, 'bobot' => 1],
                        ['urutan' => 2, 'nama_tahapan' => 'Dokumen Spesifikasi Kebutuhan (SRS)', 'deskripsi_panduan' => 'Dokumen daftar kebutuhan fungsional & non-fungsional.', 'wajib_bukti' => true, 'bobot' => 1],
                    ],
                ],
                [
                    'urutan' => 2,
                    'nama_tahapan' => 'Perancangan ERD & Flowchart',
                    'deskripsi_panduan' => 'Desain struktur basis data relasional, flowchart alur kerja, dan wireframe antarmuka.',
                    'wajib_bukti' => true,
                    'bobot' => 2,
                    'subs' => [
                        ['urutan' => 1, 'nama_tahapan' => 'Desain Basis Data (ERD)', 'deskripsi_panduan' => 'Diagram relasi entitas, primary/foreign key, dan indeks.', 'wajib_bukti' => true, 'bobot' => 1],
                        ['urutan' => 2, 'nama_tahapan' => 'Flowchart Alur Sistem & Wireframe UI', 'deskripsi_panduan' => 'Diagram alir pengguna dan sketsa layar utama.', 'wajib_bukti' => true, 'bobot' => 1],
                    ],
                ],
                [
                    'urutan' => 3,
                    'nama_tahapan' => 'Pengembangan Aplikasi',
                    'deskripsi_panduan' => 'Implementasi backend, REST API, antarmuka web/mobile, dan hak akses RBAC.',
                    'wajib_bukti' => true,
                    'bobot' => 3,
                    'subs' => [
                        ['urutan' => 1, 'nama_tahapan' => 'Setup Database, Autentikasi & RBAC', 'deskripsi_panduan' => 'Migration, seeder, login, dan pembatasan peran.', 'wajib_bukti' => true, 'bobot' => 1],
                        ['urutan' => 2, 'nama_tahapan' => 'Pengembangan Modul Utama & API', 'deskripsi_panduan' => 'Implementasi fitur inti serta endpoint API.', 'wajib_bukti' => true, 'bobot' => 2],
                    ],
                ],
                [
                    'urutan' => 4,
                    'nama_tahapan' => 'Pengujian (UAT) & Deployment',
                    'deskripsi_panduan' => 'Pengujian fungsional bersama OPD dan pemasangan ke server produksi.',
                    'wajib_bukti' => true,
                    'bobot' => 2,
                    'subs' => [
                        ['urutan' => 1, 'nama_tahapan' => 'Uji Fungsional & UAT Bersama Operator', 'deskripsi_panduan' => 'Berita acara / tangkapan layar hasil uji coba.', 'wajib_bukti' => true, 'bobot' => 1],
                        ['urutan' => 2, 'nama_tahapan' => 'Deployment Server & Serah Terima', 'deskripsi_panduan' => 'Bukti aplikasi aktif berjalan di domain/server.', 'wajib_bukti' => true, 'bobot' => 1],
                    ],
                ],
            ],
            'pengembangan_fitur' => [
                [
                    'urutan' => 1,
                    'nama_tahapan' => 'Analisa Dampak & Desain Fitur',
                    'deskripsi_panduan' => 'Pemetaan modul lama yang terpengaruh dan rancangan perubahan skema/UI.',
                    'wajib_bukti' => true,
                    'bobot' => 1,
                    'subs' => [],
                ],
                [
                    'urutan' => 2,
                    'nama_tahapan' => 'Implementasi & Integrasi Fitur',
                    'deskripsi_panduan' => 'Penulisan kode fitur baru pada backend dan frontend/mobile.',
                    'wajib_bukti' => true,
                    'bobot' => 2,
                    'subs' => [],
                ],
                [
                    'urutan' => 3,
                    'nama_tahapan' => 'Pengujian Regresi & Rilis',
                    'deskripsi_panduan' => 'Verifikasi fitur baru dan lama berjalan normal di produksi.',
                    'wajib_bukti' => true,
                    'bobot' => 1,
                    'subs' => [],
                ],
            ],
            'perbaikan_bug' => [
                [
                    'urutan' => 1,
                    'nama_tahapan' => 'Reproduksi & Analisa Akar Masalah',
                    'deskripsi_panduan' => 'Menemukan penyebab pasti galat dari log sistem dan skenario pengguna.',
                    'wajib_bukti' => true,
                    'bobot' => 1,
                    'subs' => [],
                ],
                [
                    'urutan' => 2,
                    'nama_tahapan' => 'Perbaikan Kode (Hotfix) & Uji Ulang',
                    'deskripsi_panduan' => 'Penerapan perbaikan dan bukti pengujian bahwa galat tidak muncul lagi.',
                    'wajib_bukti' => true,
                    'bobot' => 2,
                    'subs' => [],
                ],
                [
                    'urutan' => 3,
                    'nama_tahapan' => 'Deploy Perbaikan ke Produksi',
                    'deskripsi_panduan' => 'Rilis perbaikan pada server aktif.',
                    'wajib_bukti' => true,
                    'bobot' => 1,
                    'subs' => [],
                ],
            ],
            'it_support' => [
                [
                    'urutan' => 1,
                    'nama_tahapan' => 'Identifikasi & Diagnosa Gangguan',
                    'deskripsi_panduan' => 'Pemeriksaan awal kendala perangkat, jaringan, atau akun pengguna OPD.',
                    'wajib_bukti' => true,
                    'bobot' => 1,
                    'subs' => [
                        ['urutan' => 1, 'nama_tahapan' => 'Verifikasi Gejala & Lokasi Kendala', 'deskripsi_panduan' => 'Pencatatan detail kendala dari pelapor.', 'wajib_bukti' => true, 'bobot' => 1],
                        ['urutan' => 2, 'nama_tahapan' => 'Analisa Penyebab (Jaringan / Perangkat / Sistem)', 'deskripsi_panduan' => 'Identifikasi sumber masalah teknis.', 'wajib_bukti' => true, 'bobot' => 1],
                    ],
                ],
                [
                    'urutan' => 2,
                    'nama_tahapan' => 'Penanganan Teknis (Troubleshooting)',
                    'deskripsi_panduan' => 'Eksekusi perbaikan, konfigurasi ulang, atau pemulihan layanan IT.',
                    'wajib_bukti' => true,
                    'bobot' => 2,
                    'subs' => [
                        ['urutan' => 1, 'nama_tahapan' => 'Eksekusi Perbaikan / Konfigurasi', 'deskripsi_panduan' => 'Tindakan perbaikan di perangkat atau server.', 'wajib_bukti' => true, 'bobot' => 1],
                        ['urutan' => 2, 'nama_tahapan' => 'Uji Fungsi Bersama Pengguna OPD', 'deskripsi_panduan' => 'Konfirmasi layanan kembali normal.', 'wajib_bukti' => true, 'bobot' => 1],
                    ],
                ],
                [
                    'urutan' => 3,
                    'nama_tahapan' => 'Dokumentasi & Penutupan Tiket',
                    'deskripsi_panduan' => 'Berita acara / tangkapan layar bukti penyelesaian IT Support.',
                    'wajib_bukti' => true,
                    'bobot' => 1,
                    'subs' => [],
                ],
            ],
            'lainnya' => [
                [
                    'urutan' => 1,
                    'nama_tahapan' => 'Identifikasi Kebutuhan Teknis',
                    'deskripsi_panduan' => 'Pencatatan ruang lingkup pekerjaan teknis yang diminta.',
                    'wajib_bukti' => true,
                    'bobot' => 1,
                    'subs' => [],
                ],
                [
                    'urutan' => 2,
                    'nama_tahapan' => 'Eksekusi & Verifikasi Hasil',
                    'deskripsi_panduan' => 'Pelaksanaan pekerjaan dan dokumentasi bukti hasil akhir.',
                    'wajib_bukti' => true,
                    'bobot' => 2,
                    'subs' => [],
                ],
            ],
        ];

        foreach ($templates as $jenis => $steps) {
            foreach ($steps as $step) {
                $subs = $step['subs'] ?? [];
                unset($step['subs']);

                $parent = TemplateTahapan::create(array_merge($step, [
                    'jenis' => $jenis,
                    'parent_id' => null,
                    'aktif' => true,
                ]));

                foreach ($subs as $sub) {
                    TemplateTahapan::create(array_merge($sub, [
                        'jenis' => $jenis,
                        'parent_id' => $parent->id,
                        'aktif' => true,
                    ]));
                }
            }
        }
    }
}
