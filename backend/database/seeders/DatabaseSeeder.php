<?php

namespace Database\Seeders;

use App\Models\Lampiran;
use App\Models\PerangkatDaerah;
use App\Models\Permintaan;
use App\Models\RiwayatStatus;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(TemplateTahapanSeeder::class);

        // 1. Seed 6 Perangkat Daerah Fiktif (minimal 5, mencakup dinas, badan, kecamatan)
        $opdData = [
            'diskominfo' => [
                'kode' => 'DISKOMINFO',
                'nama' => 'Diskominfo',
                'jenis' => 'dinas',
                'alamat' => 'Jl. Jenderal Sudirman No. 1, Kotabumi (Fiktif)',
                'telepon' => '(0724) 21001',
            ],
            'dinas_a' => [
                'kode' => 'DINAS-A',
                'nama' => 'Dinas Contoh A',
                'jenis' => 'dinas',
                'alamat' => 'Jl. Soekarno Hatta No. 10, Lampung Utara (Fiktif)',
                'telepon' => '(0724) 21002',
            ],
            'kec_b' => [
                'kode' => 'KEC-B',
                'nama' => 'Kecamatan Contoh B',
                'jenis' => 'kecamatan',
                'alamat' => 'Jl. Raya Abung No. 15, Lampung Utara (Fiktif)',
                'telepon' => '(0724) 21003',
            ],
            'badan_c' => [
                'kode' => 'BAPPEDA-C',
                'nama' => 'Badan Perencanaan Pembangunan Contoh C',
                'jenis' => 'badan',
                'alamat' => 'Jl. Alamsyah RPN No. 22, Lampung Utara (Fiktif)',
                'telepon' => '(0724) 21004',
            ],
            'dinas_d' => [
                'kode' => 'DINKES-D',
                'nama' => 'Dinas Kesehatan Contoh D',
                'jenis' => 'dinas',
                'alamat' => 'Jl. Kesehatan No. 8, Lampung Utara (Fiktif)',
                'telepon' => '(0724) 21005',
            ],
            'kec_e' => [
                'kode' => 'KEC-E',
                'nama' => 'Kecamatan Kotabumi Contoh E',
                'jenis' => 'kecamatan',
                'alamat' => 'Jl. Merdeka No. 45, Lampung Utara (Fiktif)',
                'telepon' => '(0724) 21006',
            ],
        ];

        $opd = [];
        foreach ($opdData as $key => $item) {
            $opd[$key] = PerangkatDaerah::updateOrCreate(['kode' => $item['kode']], $item);
        }

        // 2. Seed 5 Akun Uji Wajib (Bagian 5.2) + 3 Operator Tambahan untuk variasi OPD
        $admin = User::updateOrCreate(
            ['username' => 'admin'],
            [
                'nama' => 'Admin Diskominfo',
                'email' => 'admin@lampungutara.test',
                'password' => Hash::make('Admin#2026'),
                'peran' => User::ROLE_ADMIN,
                'perangkat_daerah_id' => $opd['diskominfo']->id,
            ]
        );

        $dev1 = User::updateOrCreate(
            ['username' => 'dev1'],
            [
                'nama' => 'Budi Santoso (Developer 1)',
                'email' => 'dev1@lampungutara.test',
                'password' => Hash::make('Dev#2026'),
                'peran' => User::ROLE_DEVELOPER,
                'perangkat_daerah_id' => $opd['diskominfo']->id,
            ]
        );

        $dev2 = User::updateOrCreate(
            ['username' => 'dev2'],
            [
                'nama' => 'Siti Rahmawati (Developer 2)',
                'email' => 'dev2@lampungutara.test',
                'password' => Hash::make('Dev#2026'),
                'peran' => User::ROLE_DEVELOPER,
                'perangkat_daerah_id' => $opd['diskominfo']->id,
            ]
        );

        $opDinas = User::updateOrCreate(
            ['username' => 'operator.dinas'],
            [
                'nama' => 'Operator Dinas Contoh A',
                'email' => 'operator.dinas@lampungutara.test',
                'password' => Hash::make('Operator#2026'),
                'peran' => User::ROLE_OPERATOR,
                'perangkat_daerah_id' => $opd['dinas_a']->id,
            ]
        );

        $opKec = User::updateOrCreate(
            ['username' => 'operator.kecamatan'],
            [
                'nama' => 'Operator Kecamatan Contoh B',
                'email' => 'operator.kecamatan@lampungutara.test',
                'password' => Hash::make('Operator#2026'),
                'peran' => User::ROLE_OPERATOR,
                'perangkat_daerah_id' => $opd['kec_b']->id,
            ]
        );

        $opBadan = User::updateOrCreate(
            ['username' => 'operator.badan'],
            [
                'nama' => 'Operator Badan Contoh C',
                'email' => 'operator.badan@lampungutara.test',
                'password' => Hash::make('Operator#2026'),
                'peran' => User::ROLE_OPERATOR,
                'perangkat_daerah_id' => $opd['badan_c']->id,
            ]
        );

        $opDinkes = User::updateOrCreate(
            ['username' => 'operator.kesehatan'],
            [
                'nama' => 'Operator Dinas Kesehatan Contoh D',
                'email' => 'operator.kesehatan@lampungutara.test',
                'password' => Hash::make('Operator#2026'),
                'peran' => User::ROLE_OPERATOR,
                'perangkat_daerah_id' => $opd['dinas_d']->id,
            ]
        );

        $opKotabumi = User::updateOrCreate(
            ['username' => 'operator.kotabumi'],
            [
                'nama' => 'Operator Kecamatan Kotabumi Contoh E',
                'email' => 'operator.kotabumi@lampungutara.test',
                'password' => Hash::make('Operator#2026'),
                'peran' => User::ROLE_OPERATOR,
                'perangkat_daerah_id' => $opd['kec_e']->id,
            ]
        );

        // 3. Seed 18 Permintaan Tersebar di 6 Status & 3 Prioritas beserta Riwayat Statusnya
        if (Permintaan::count() > 0) {
            return;
        }

        $items = [
            // --- STATUS: DIAJUKAN (3 data) ---
            [
                'nomor' => 'REQ-2026-0001',
                'judul' => 'Sistem Informasi Arsip Surat Digital Dinas Contoh A',
                'jenis' => 'aplikasi_baru',
                'deskripsi' => 'Pembuatan aplikasi pengelolaan surat masuk, surat keluar, dan disposisi elektronik internal perangkat daerah.',
                'target_tanggal' => '2027-03-15',
                'prioritas' => null,
                'status' => Permintaan::STATUS_DIAJUKAN,
                'opd' => $opd['dinas_a'],
                'pemohon' => $opDinas,
                'developer' => null,
                'base_time' => '2026-12-01 08:30:00',
            ],
            [
                'nomor' => 'REQ-2026-0002',
                'judul' => 'Penambahan Fitur Cetak Rekap Pengantar Domisili PDF',
                'jenis' => 'pengembangan_fitur',
                'deskripsi' => 'Menambahkan tombol ekspor laporan bulanan layanan surat pengantar warga dalam format PDF siap cetak.',
                'target_tanggal' => '2027-01-25',
                'prioritas' => null,
                'status' => Permintaan::STATUS_DIAJUKAN,
                'opd' => $opd['kec_b'],
                'pemohon' => $opKec,
                'developer' => null,
                'base_time' => '2026-12-02 09:15:00',
            ],
            [
                'nomor' => 'REQ-2026-0003',
                'judul' => 'Perbaikan Validasi NIK pada Formulir Pelayanan Kecamatan',
                'jenis' => 'perbaikan_bug',
                'deskripsi' => 'Input NIK 16 digit terkadang terpotong pada tampilan mobile browser ketika operator menginput dari tablet.',
                'target_tanggal' => '2026-12-28',
                'prioritas' => null,
                'status' => Permintaan::STATUS_DIAJUKAN,
                'opd' => $opd['kec_e'],
                'pemohon' => $opKotabumi,
                'developer' => null,
                'base_time' => '2026-12-03 10:00:00',
            ],

            // --- STATUS: DIVERIFIKASI (3 data) ---
            [
                'nomor' => 'REQ-2026-0004',
                'judul' => 'Aplikasi Antrean Layanan Terpadu Kecamatan Contoh B',
                'jenis' => 'aplikasi_baru',
                'deskripsi' => 'Sistem nomor antrean loket pelayanan masyarakat dengan layar panggil dan ringkasan statistik harian.',
                'target_tanggal' => '2027-02-15',
                'prioritas' => null,
                'status' => Permintaan::STATUS_DIVERIFIKASI,
                'opd' => $opd['kec_b'],
                'pemohon' => $opKec,
                'developer' => null,
                'base_time' => '2026-11-28 08:45:00',
            ],
            [
                'nomor' => 'REQ-2026-0005',
                'judul' => 'Modul Integrasi Grafik Realisasi Program Pembangunan',
                'jenis' => 'pengembangan_fitur',
                'deskripsi' => 'Penambahan visualisasi grafik triwulan pada dashboard evaluasi kinerja pembangunan daerah.',
                'target_tanggal' => '2027-02-01',
                'prioritas' => null,
                'status' => Permintaan::STATUS_DIVERIFIKASI,
                'opd' => $opd['badan_c'],
                'pemohon' => $opBadan,
                'developer' => null,
                'base_time' => '2026-11-29 11:00:00',
            ],
            [
                'nomor' => 'REQ-2026-0006',
                'judul' => 'Perbaikan Selisih Perhitungan Stok Obat Gudang Farmasi',
                'jenis' => 'perbaikan_bug',
                'deskripsi' => 'Perhitungan sisa stok akhir bulan tidak memperhitungkan transaksi retur batch kedaluwarsa.',
                'target_tanggal' => '2026-12-22',
                'prioritas' => null,
                'status' => Permintaan::STATUS_DIVERIFIKASI,
                'opd' => $opd['dinas_d'],
                'pemohon' => $opDinkes,
                'developer' => null,
                'base_time' => '2026-11-30 13:20:00',
            ],

            // --- STATUS: DITOLAK (2 data) ---
            [
                'nomor' => 'REQ-2026-0007',
                'judul' => 'Pembuatan Aplikasi Absensi Pegawai Khusus Internal Dinas',
                'jenis' => 'aplikasi_baru',
                'deskripsi' => 'Permohonan pembuatan aplikasi presensi GPS tersendiri untuk pegawai Dinas Contoh A.',
                'target_tanggal' => '2027-03-01',
                'prioritas' => null,
                'status' => Permintaan::STATUS_DITOLAK,
                'alasan_penolakan' => 'Ditolak karena Pemerintah Kabupaten telah memiliki aplikasi presensi terpusat yang wajib digunakan seluruh perangkat daerah.',
                'opd' => $opd['dinas_a'],
                'pemohon' => $opDinas,
                'developer' => null,
                'base_time' => '2026-11-25 09:00:00',
            ],
            [
                'nomor' => 'REQ-2026-0008',
                'judul' => 'Pengembangan Portal Berita Kecamatan Independen di Luar Domain Resmi',
                'jenis' => 'aplikasi_baru',
                'deskripsi' => 'Permintaan hosting dan pembuatan website berita dengan domain komersial terpisah.',
                'target_tanggal' => '2027-01-30',
                'prioritas' => null,
                'status' => Permintaan::STATUS_DITOLAK,
                'alasan_penolakan' => 'Sesuai kebijakan tata kelola SPBE, seluruh subdomain perangkat daerah wajib berada di bawah domain resmi pemerintah daerah.',
                'opd' => $opd['kec_b'],
                'pemohon' => $opKec,
                'developer' => null,
                'base_time' => '2026-11-26 14:10:00',
            ],

            // --- STATUS: DISETUJUI (3 data — tersebar prioritas rendah, sedang, tinggi & dev1/dev2) ---
            [
                'nomor' => 'REQ-2026-0009',
                'judul' => 'Dashboard Pemantauan Ketersediaan Tempat Tidur Puskesmas Rawat Inap',
                'jenis' => 'aplikasi_baru',
                'deskripsi' => 'Aplikasi web responsif untuk menampilkan kapasitas ruang rawat inap puskesmas secara berkala.',
                'target_tanggal' => '2027-01-20',
                'prioritas' => 'tinggi',
                'status' => Permintaan::STATUS_DISETUJUI,
                'opd' => $opd['dinas_d'],
                'pemohon' => $opDinkes,
                'developer' => $dev1,
                'base_time' => '2026-11-20 08:15:00',
            ],
            [
                'nomor' => 'REQ-2026-0010',
                'judul' => 'Fitur Filter Tahun Anggaran pada Sistem Musrenbang Kecamatan',
                'jenis' => 'pengembangan_fitur',
                'deskripsi' => 'Menambahkan filter multi-tahun serta pencarian usulan berdasarkan prioritas kelurahan/desa.',
                'target_tanggal' => '2027-02-10',
                'prioritas' => 'sedang',
                'status' => Permintaan::STATUS_DISETUJUI,
                'opd' => $opd['badan_c'],
                'pemohon' => $opBadan,
                'developer' => $dev2,
                'base_time' => '2026-11-21 10:30:00',
            ],
            [
                'nomor' => 'REQ-2026-0011',
                'judul' => 'Penyesuaian Label Kolom Tabel Inventaris Barang Ruangan',
                'jenis' => 'perbaikan_bug',
                'deskripsi' => 'Perbaikan penamaan header kolom kode klasifikasi aset pada halaman cetak kartu inventaris ruangan.',
                'target_tanggal' => '2027-02-28',
                'prioritas' => 'rendah',
                'status' => Permintaan::STATUS_DISETUJUI,
                'opd' => $opd['dinas_a'],
                'pemohon' => $opDinas,
                'developer' => $dev1,
                'base_time' => '2026-11-22 09:40:00',
            ],

            // --- STATUS: DIKERJAKAN (3 data) ---
            [
                'nomor' => 'REQ-2026-0012',
                'judul' => 'Sistem Pendataan UMKM Binaan Dinas Contoh A',
                'jenis' => 'aplikasi_baru',
                'deskripsi' => 'Aplikasi pendataan pelaku UMKM berdasarkan kategori usaha, omzet tahunan, dan status legalitas usaha.',
                'target_tanggal' => '2027-01-15',
                'prioritas' => 'tinggi',
                'status' => Permintaan::STATUS_DIKERJAKAN,
                'opd' => $opd['dinas_a'],
                'pemohon' => $opDinas,
                'developer' => $dev1,
                'base_time' => '2026-11-15 08:30:00',
                'progres_note' => 'Skema database dan modul CRUD pelaku UMKM sudah selesai 70%, sedang mengerjakan fitur ekspor Excel.',
            ],
            [
                'nomor' => 'REQ-2026-0013',
                'judul' => 'Optimasi Kecepatan Muat Daftar Permohonan Layanan Kecamatan',
                'jenis' => 'perbaikan_bug',
                'deskripsi' => 'Halaman daftar permohonan membutuhkan waktu lebih dari 10 detik saat data mencapai ribuan baris.',
                'target_tanggal' => '2026-12-20',
                'prioritas' => 'tinggi',
                'status' => Permintaan::STATUS_DIKERJAKAN,
                'opd' => $opd['kec_b'],
                'pemohon' => $opKec,
                'developer' => $dev2,
                'base_time' => '2026-11-16 09:00:00',
                'progres_note' => 'Sudah menambahkan composite index pada kolom pencarian dan mengimplementasikan server-side pagination.',
            ],
            [
                'nomor' => 'REQ-2026-0014',
                'judul' => 'Penambahan Notifikasi Status Verifikasi Berkas di Portal Kecamatan',
                'jenis' => 'pengembangan_fitur',
                'deskripsi' => 'Menampilkan indikator riwayat tahapan verifikasi berkas agar pemohon mengetahui posisi dokumennya.',
                'target_tanggal' => '2027-01-18',
                'prioritas' => 'sedang',
                'status' => Permintaan::STATUS_DIKERJAKAN,
                'opd' => $opd['kec_e'],
                'pemohon' => $opKotabumi,
                'developer' => $dev1,
                'base_time' => '2026-11-17 13:45:00',
                'progres_note' => 'Komponen timeline riwayat status sedang diuji coba bersama operator kecamatan.',
            ],

            // --- STATUS: SELESAI (4 data) ---
            [
                'nomor' => 'REQ-2026-0015',
                'judul' => 'Aplikasi Buku Tamu Elektronik Pelayanan Dinas Contoh A',
                'jenis' => 'aplikasi_baru',
                'deskripsi' => 'Pencatatan kunjungan tamu digital disertai keperluan kunjungan, bidang tujuan, dan rekap bulanan.',
                'target_tanggal' => '2026-12-05',
                'prioritas' => 'sedang',
                'status' => Permintaan::STATUS_SELESAI,
                'catatan_penyelesaian' => 'Aplikasi telah selesai diuji bersama operator Dinas Contoh A dan sudah dipasang pada perangkat resepsionis.',
                'opd' => $opd['dinas_a'],
                'pemohon' => $opDinas,
                'developer' => $dev1,
                'base_time' => '2026-11-01 08:00:00',
            ],
            [
                'nomor' => 'REQ-2026-0016',
                'judul' => 'Perbaikan Galat Unggah Dokumen PDF di Atas 1 MB pada E-Kelurahan',
                'jenis' => 'perbaikan_bug',
                'deskripsi' => 'Pengguna gagal mengunggah lampiran PDF ukuran 1.5 MB meskipun batas ketentuan adalah 2 MB.',
                'target_tanggal' => '2026-11-25',
                'prioritas' => 'tinggi',
                'status' => Permintaan::STATUS_SELESAI,
                'catatan_penyelesaian' => 'Konfigurasi upload_max_filesize dan validasi form telah disesuaikan hingga 2 MB serta diuji ulang.',
                'opd' => $opd['kec_b'],
                'pemohon' => $opKec,
                'developer' => $dev2,
                'base_time' => '2026-11-03 09:20:00',
            ],
            [
                'nomor' => 'REQ-2026-0017',
                'judul' => 'Fitur Unduh Template Dokumen Renja pada Portal Bappeda',
                'jenis' => 'pengembangan_fitur',
                'deskripsi' => 'Menyediakan halaman pusat unduhan template dokumen perencanaan terbaru bagi seluruh perangkat daerah.',
                'target_tanggal' => '2026-11-30',
                'prioritas' => 'rendah',
                'status' => Permintaan::STATUS_SELESAI,
                'catatan_penyelesaian' => 'Modul manajemen berkas template telah dirilis dan dapat diakses oleh seluruh operator perangkat daerah.',
                'opd' => $opd['badan_c'],
                'pemohon' => $opBadan,
                'developer' => $dev2,
                'base_time' => '2026-11-05 10:15:00',
            ],
            [
                'nomor' => 'REQ-2026-0018',
                'judul' => 'Pembaruan Grafik Indikator Imunisasi Dasar Lengkap Puskesmas',
                'jenis' => 'pengembangan_fitur',
                'deskripsi' => 'Menyesuaikan rumus persentase capaian sasaran bulanan pada dashboard pemantauan kesehatan.',
                'target_tanggal' => '2026-12-01',
                'prioritas' => 'sedang',
                'status' => Permintaan::STATUS_SELESAI,
                'catatan_penyelesaian' => 'Rumus agregasi capaian sudah diperbarui sesuai pedoman terbaru dan diverifikasi oleh tim program.',
                'opd' => $opd['dinas_d'],
                'pemohon' => $opDinkes,
                'developer' => $dev1,
                'base_time' => '2026-11-07 08:50:00',
            ],
            [
                'nomor' => 'REQ-2026-0019',
                'judul' => 'Integrasi Single Sign-On (SSO) Portal Layanan Daerah dengan Server Diskominfo',
                'jenis' => 'lainnya',
                'deskripsi' => 'Migrasi dan sinkronisasi autentikasi OAuth2 antar aplikasi layanan OPD ke pusat identitas Diskominfo.',
                'target_tanggal' => '2026-12-28',
                'prioritas' => 'tinggi',
                'status' => Permintaan::STATUS_DIKERJAKAN,
                'opd' => $opd['badan_c'],
                'pemohon' => $opBadan,
                'developer' => $dev2,
                'base_time' => '2026-12-01 09:00:00',
                'progres_note' => 'Tahap identifikasi endpoint OAuth2 selesai beserta dokumen spesifikasi integrasi.',
            ],
            [
                'nomor' => 'REQ-2026-0020',
                'judul' => 'Sistem Informasi Pengelolaan Aset & Pemeliharaan Kendaraan Dinas',
                'jenis' => 'aplikasi_baru',
                'deskripsi' => 'Pembangunan sistem inventarisasi kendaraan dinas, jadwal servis berkala, dan riwayat penggunaan BBM.',
                'target_tanggal' => '2026-12-12',
                'prioritas' => 'tinggi',
                'status' => Permintaan::STATUS_DIKERJAKAN,
                'opd' => $opd['dinas_a'],
                'pemohon' => $opDinas,
                'developer' => $dev1,
                'base_time' => '2026-11-20 08:30:00',
                'progres_note' => 'Analisa kebutuhan dan perancangan ERD selesai beserta bukti PDF, lanjut pengembangan modul utama.',
            ],
            [
                'nomor' => 'REQ-2026-0021',
                'judul' => 'Penanganan Gangguan Koneksi VPN & Akses Sistem Layanan Kecamatan',
                'jenis' => 'it_support',
                'deskripsi' => 'Koneksi VPN dari kantor Kecamatan Contoh B menuju server pusat Diskominfo terputus berkala setiap siang hari.',
                'target_tanggal' => '2026-12-20',
                'prioritas' => 'tinggi',
                'status' => Permintaan::STATUS_DIKERJAKAN,
                'opd' => $opd['kec_b'],
                'pemohon' => $opKec,
                'developer' => $dev2,
                'base_time' => '2026-12-05 09:30:00',
                'progres_note' => 'Diagnosa awal selesai, sedang dilakukan penyesuaian konfigurasi gateway dan uji kestabilan.',
            ],
            [
                'nomor' => 'REQ-2026-0022',
                'judul' => 'Dukungan Konfigurasi Akun Email Resmi & Sertifikat SSL Subdomain Dinas',
                'jenis' => 'it_support',
                'deskripsi' => 'Permintaan bantuan teknis pembuatan akun email resmi bidang serta pembaruan sertifikat SSL subdomain.',
                'target_tanggal' => '2026-12-24',
                'prioritas' => null,
                'status' => Permintaan::STATUS_DIAJUKAN,
                'opd' => $opd['dinas_d'],
                'pemohon' => $opDinkes,
                'developer' => null,
                'base_time' => '2026-12-10 10:15:00',
            ],
        ];

        // Buat contoh berkas lampiran PDF KAK fiktif yang memiliki teks terbaca saat dipratinjau
        Storage::disk('local')->makeDirectory('lampiran');
        $buildReadablePdf = function (string $nomor, string $judul, string $opdNama): string {
            $safeJudul = substr(preg_replace('/[^A-Za-z0-9 .,()-]/', '', $judul), 0, 75);
            $safeOpd = substr(preg_replace('/[^A-Za-z0-9 .,()-]/', '', $opdNama), 0, 65);
            $stream = "BT\n"
                . "/F1 16 Tf 50 770 Td (KERANGKA ACUAN KERJA \\(KAK\\) USULAN APLIKASI) Tj\n"
                . "/F1 11 Tf 0 -22 Td (Dinas Komunikasi dan Informatika Kabupaten Lampung Utara) Tj\n"
                . "0 -30 Td (Nomor Permintaan : {$nomor}) Tj\n"
                . "0 -18 Td (Perangkat Daerah : {$safeOpd}) Tj\n"
                . "0 -18 Td (Judul Usulan     : {$safeJudul}) Tj\n"
                . "0 -30 Td (Dokumen lampiran contoh \\(data uji fiktif\\) untuk keperluan pratinjau PDF.) Tj\n"
                . "ET";
            $len = strlen($stream);

            return "%PDF-1.4\n"
                . "1 0 obj<< /Type /Catalog /Pages 2 0 R >>endobj\n"
                . "2 0 obj<< /Type /Pages /Kids [3 0 R] /Count 1 >>endobj\n"
                . "3 0 obj<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>endobj\n"
                . "4 0 obj<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>endobj\n"
                . "5 0 obj<< /Length {$len} >>\nstream\n{$stream}\nendstream\nendobj\n"
                . "xref\n0 6\n"
                . "0000000000 65535 f \n"
                . "0000000009 00000 n \n"
                . "0000000058 00000 n \n"
                . "0000000115 00000 n \n"
                . "0000000241 00000 n \n"
                . "0000000309 00000 n \n"
                . "trailer<< /Size 6 /Root 1 0 R >>\nstartxref\n" . (360 + $len) . "\n%%EOF";
        };

        foreach ($items as $idx => $row) {
            $t0 = Carbon::parse($row['base_time'], 'Asia/Jakarta');

            $permintaan = Permintaan::create([
                'nomor' => $row['nomor'],
                'judul' => $row['judul'],
                'jenis' => $row['jenis'],
                'deskripsi' => $row['deskripsi'],
                'target_tanggal' => $row['target_tanggal'],
                'prioritas' => $row['prioritas'],
                'status' => $row['status'],
                'alasan_penolakan' => $row['alasan_penolakan'] ?? null,
                'catatan_penyelesaian' => $row['catatan_penyelesaian'] ?? null,
                'perangkat_daerah_id' => $row['opd']->id,
                'pemohon_id' => $row['pemohon']->id,
                'developer_id' => $row['developer']?->id,
                'created_at' => $t0,
                'updated_at' => $t0,
            ]);

            // Langkah 1: — -> diajukan
            RiwayatStatus::create([
                'permintaan_id' => $permintaan->id,
                'status_dari' => null,
                'status_ke' => Permintaan::STATUS_DIAJUKAN,
                'user_id' => $row['pemohon']->id,
                'catatan' => 'Permintaan awal diajukan oleh operator perangkat daerah.',
                'waktu' => $t0,
            ]);

            $lastTime = $t0;

            if ($row['status'] === Permintaan::STATUS_DITOLAK) {
                $lastTime = $t0->copy()->addHours(6);
                RiwayatStatus::create([
                    'permintaan_id' => $permintaan->id,
                    'status_dari' => Permintaan::STATUS_DIAJUKAN,
                    'status_ke' => Permintaan::STATUS_DITOLAK,
                    'user_id' => $admin->id,
                    'catatan' => $row['alasan_penolakan'],
                    'waktu' => $lastTime,
                ]);
            }

            if (in_array($row['status'], [
                Permintaan::STATUS_DIVERIFIKASI,
                Permintaan::STATUS_DISETUJUI,
                Permintaan::STATUS_DIKERJAKAN,
                Permintaan::STATUS_SELESAI,
            ], true)) {
                $lastTime = $t0->copy()->addHours(5);
                RiwayatStatus::create([
                    'permintaan_id' => $permintaan->id,
                    'status_dari' => Permintaan::STATUS_DIAJUKAN,
                    'status_ke' => Permintaan::STATUS_DIVERIFIKASI,
                    'user_id' => $admin->id,
                    'catatan' => 'Dokumen kebutuhan telah lengkap dan lolos verifikasi awal Diskominfo.',
                    'waktu' => $lastTime,
                ]);
            }

            if (in_array($row['status'], [
                Permintaan::STATUS_DISETUJUI,
                Permintaan::STATUS_DIKERJAKAN,
                Permintaan::STATUS_SELESAI,
            ], true)) {
                $lastTime = $lastTime->copy()->addHours(4);
                RiwayatStatus::create([
                    'permintaan_id' => $permintaan->id,
                    'status_dari' => Permintaan::STATUS_DIVERIFIKASI,
                    'status_ke' => Permintaan::STATUS_DISETUJUI,
                    'user_id' => $admin->id,
                    'catatan' => sprintf(
                        'Disetujui dengan prioritas %s dan ditugaskan kepada %s.',
                        ucfirst((string) $row['prioritas']),
                        $row['developer']->nama
                    ),
                    'waktu' => $lastTime,
                ]);
            }

            if (in_array($row['status'], [
                Permintaan::STATUS_DIKERJAKAN,
                Permintaan::STATUS_SELESAI,
            ], true)) {
                $lastTime = $lastTime->copy()->addDay();
                RiwayatStatus::create([
                    'permintaan_id' => $permintaan->id,
                    'status_dari' => Permintaan::STATUS_DISETUJUI,
                    'status_ke' => Permintaan::STATUS_DIKERJAKAN,
                    'user_id' => $row['developer']->id,
                    'catatan' => 'Developer mulai mengerjakan pengembangan sesuai spesifikasi kebutuhan.',
                    'waktu' => $lastTime,
                ]);

                if (! empty($row['progres_note'])) {
                    $lastTime = $lastTime->copy()->addDays(2);
                    RiwayatStatus::create([
                        'permintaan_id' => $permintaan->id,
                        'status_dari' => Permintaan::STATUS_DIKERJAKAN,
                        'status_ke' => Permintaan::STATUS_DIKERJAKAN,
                        'user_id' => $row['developer']->id,
                        'catatan' => '[Progres] ' . $row['progres_note'],
                        'waktu' => $lastTime,
                    ]);
                }
            }

            if ($row['status'] === Permintaan::STATUS_SELESAI) {
                $lastTime = $lastTime->copy()->addDays(4);
                RiwayatStatus::create([
                    'permintaan_id' => $permintaan->id,
                    'status_dari' => Permintaan::STATUS_DIKERJAKAN,
                    'status_ke' => Permintaan::STATUS_SELESAI,
                    'user_id' => $row['developer']->id,
                    'catatan' => $row['catatan_penyelesaian'],
                    'waktu' => $lastTime,
                ]);
            }

            $permintaan->timestamps = false;
            $permintaan->update(['updated_at' => $lastTime]);

            // Tambahkan contoh lampiran PDF untuk 3 permintaan pertama agar siap didemokan
            if ($idx < 3) {
                $pdfBytes = $buildReadablePdf($row['nomor'], $row['judul'], $row['opd']->nama);
                $storedName = 'lampiran/contoh-kak-' . strtolower($row['nomor']) . '.pdf';
                Storage::disk('local')->put($storedName, $pdfBytes);
                Lampiran::create([
                    'permintaan_id' => $permintaan->id,
                    'nama_file' => 'KAK_' . $row['nomor'] . '.pdf',
                    'path' => $storedName,
                    'ukuran' => strlen($pdfBytes),
                    'tipe' => 'application/pdf',
                ]);
            }

            // Bangkitkan contoh tahapan & sub-tahapan penjadwalan untuk status disetujui/dikerjakan/selesai
            if (in_array($row['status'], [
                Permintaan::STATUS_DISETUJUI,
                Permintaan::STATUS_DIKERJAKAN,
                Permintaan::STATUS_SELESAI,
            ], true)) {
                $tplSteps = \App\Models\TemplateTahapan::where('jenis', $row['jenis'])
                    ->whereNull('parent_id')
                    ->where('aktif', true)
                    ->with(['subTahapan' => fn ($q) => $q->where('aktif', true)])
                    ->orderBy('urutan')
                    ->get();

                $startSchedule = $t0->copy()->startOfDay();
                $endSchedule = ($permintaan->target_tanggal ?? $t0->copy()->addDays(21))->copy()->startOfDay();
                if ($endSchedule->lte($startSchedule)) {
                    $endSchedule = $startSchedule->copy()->addDays(14);
                }
                $totalDays = max(1, $startSchedule->diffInDays($endSchedule));
                $stepCount = max(1, $tplSteps->count());
                $daysPerStep = max(1, (int) floor($totalDays / $stepCount));

                foreach ($tplSteps as $sIdx => $tpl) {
                    $stStart = $startSchedule->copy()->addDays($sIdx * $daysPerStep);
                    $stEnd = $sIdx === $stepCount - 1
                        ? $endSchedule->copy()
                        : $stStart->copy()->addDays(max(0, $daysPerStep - 1));

                    $stepStatus = 'belum';
                    if ($row['status'] === Permintaan::STATUS_SELESAI) {
                        $stepStatus = 'selesai';
                    } elseif ($row['status'] === Permintaan::STATUS_DIKERJAKAN) {
                        $stepStatus = $sIdx === 0 ? 'selesai' : ($sIdx === 1 ? 'proses' : 'belum');
                    }

                    $buktiId = null;
                    if ($stepStatus === 'selesai') {
                        $buktiBytes = $buildReadablePdf($row['nomor'], 'Bukti Tahap: ' . $tpl->nama_tahapan, $row['opd']->nama);
                        $buktiPath = 'lampiran/bukti-' . strtolower($row['nomor']) . '-step-' . ($sIdx + 1) . '.pdf';
                        Storage::disk('local')->put($buktiPath, $buktiBytes);
                        $lamp = Lampiran::create([
                            'permintaan_id' => $permintaan->id,
                            'nama_file' => 'Bukti_' . $row['nomor'] . '_Tahap' . ($sIdx + 1) . '.pdf',
                            'path' => $buktiPath,
                            'ukuran' => strlen($buktiBytes),
                            'tipe' => 'application/pdf',
                        ]);
                        $buktiId = $lamp->id;
                    }

                    $parentStep = \App\Models\PermintaanTahapan::create([
                        'permintaan_id' => $permintaan->id,
                        'parent_id' => null,
                        'urutan' => $tpl->urutan,
                        'nama_tahapan' => $tpl->nama_tahapan,
                        'deskripsi' => $tpl->deskripsi_panduan,
                        'status' => $stepStatus,
                        'wajib_bukti' => $tpl->wajib_bukti,
                        'bobot' => $tpl->bobot,
                        'estimasi_mulai' => $stStart->toDateString(),
                        'estimasi_selesai' => $stEnd->toDateString(),
                        'dikerjakan_oleh' => $stepStatus !== 'belum' ? $row['developer']?->id : null,
                        'catatan_hasil' => $stepStatus === 'selesai' ? 'Tahap telah diselesaikan dan diverifikasi.' : null,
                        'lampiran_id' => $buktiId,
                        'mulai_pada' => $stepStatus !== 'belum' ? $stStart : null,
                        'selesai_pada' => $stepStatus === 'selesai' ? $stEnd : null,
                    ]);

                    $subs = $tpl->subTahapan;
                    $subCount = $subs->count();
                    if ($subCount > 0) {
                        $subSpan = max(1, (int) floor(max(1, $stStart->diffInDays($stEnd) + 1) / $subCount));
                        foreach ($subs as $subIdx => $subTpl) {
                            $subStart = $stStart->copy()->addDays($subIdx * $subSpan);
                            $subEnd = $subIdx === $subCount - 1
                                ? $stEnd->copy()
                                : $subStart->copy()->addDays(max(0, $subSpan - 1));
                            $subStatus = $stepStatus === 'selesai'
                                ? 'selesai'
                                : ($stepStatus === 'proses' && $subIdx === 0 ? 'selesai' : ($stepStatus === 'proses' && $subIdx === 1 ? 'proses' : 'belum'));

                            \App\Models\PermintaanTahapan::create([
                                'permintaan_id' => $permintaan->id,
                                'parent_id' => $parentStep->id,
                                'urutan' => $subTpl->urutan,
                                'nama_tahapan' => $subTpl->nama_tahapan,
                                'deskripsi' => $subTpl->deskripsi_panduan,
                                'status' => $subStatus,
                                'wajib_bukti' => $subTpl->wajib_bukti,
                                'bobot' => $subTpl->bobot,
                                'estimasi_mulai' => $subStart->toDateString(),
                                'estimasi_selesai' => $subEnd->toDateString(),
                                'dikerjakan_oleh' => $subStatus !== 'belum' ? $row['developer']?->id : null,
                                'catatan_hasil' => $subStatus === 'selesai' ? 'Sub-tahap selesai dikerjakan.' : null,
                                'lampiran_id' => $subStatus === 'selesai' ? $buktiId : null,
                                'mulai_pada' => $subStatus !== 'belum' ? $subStart : null,
                                'selesai_pada' => $subStatus === 'selesai' ? $subEnd : null,
                            ]);
                        }
                    }
                }
            }
        }
    }
}
