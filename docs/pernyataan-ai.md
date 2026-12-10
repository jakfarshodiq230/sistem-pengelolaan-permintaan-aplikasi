# Pernyataan Penggunaan AI

Nama peserta: Jakfar Shodiq
Alat AI yang dipakai: Google Antigravity (AI Coding Assistant)

| Bagian / berkas | Bentuk bantuan AI | Cara saya memverifikasi |
| --- | --- | --- |
| `backend/database/migrations/*` & `backend/database/seeders/DatabaseSeeder.php` | Membantu menyusun skema migration 5 entitas relasional (`perangkat_daerah`, `users`, `permintaan`, `riwayat_status`, `lampiran`) serta membangkitkan data uji fiktif (6 perangkat daerah, 5 akun uji wajib + 3 akun operator tambahan, dan 18 permintaan tersebar di 6 status & 3 prioritas beserta riwayat statusnya). | Menjalankan `php artisan migrate:fresh --seed`, memeriksa struktur *foreign key* serta *index* di MySQL 8, dan memastikan kredensial akun uji sama persis dengan Bagian 5.2. |
| `backend/app/Services/PermintaanStatusService.php` & `backend/app/Policies/PermintaanPolicy.php` | Membantu menyusun implementasi *state machine* perpindahan 6 status dan pencatatan otomatis ke `riwayat_status` di dalam transaksi database, serta aturan otorisasi RBAC 3 peran. | Membaca alur logika baris per baris dan menguji setiap transisi sah maupun transisi terlarang (termasuk penolakan `403` antar perangkat daerah dan `422` syarat wajib) melalui PHPUnit (`ApiAndWorkflowTest`). |
| `backend/app/Http/Controllers/Api/*` & `backend/routes/api.php` | Membantu menyusun 5 endpoint wajib (`/api/login`, `/api/logout`, `/api/me`, `/api/permintaan`, `/api/permintaan/{id}`) dan endpoint tambahan dengan pembungkus JSON seragam `ApiResponse`. | Menguji seluruh respons (`200`, `401`, `403`, `404`, `422`) menggunakan pengujian otomatis PHPUnit dan koleksi Postman (`/docs/postman_collection.json`). |
| `backend/app/Http/Controllers/Web/*` & `backend/resources/views/*` | Membantu menyusun tampilan responsif Bootstrap 5, tabel DataTables berbahasa Indonesia, pemanggilan Fetch API tanpa *reload* halaman, serta validasi unggah lampiran PDF/JPG/PNG maksimal 2 MB di *private disk*. | Menguji alur penuh dari akun Operator, Admin Diskominfo, hingga Developer pada browser (ukuran 360 px s.d. desktop), menguji unggah berkas tidak valid (`.php` dan `> 2 MB`), serta menjalankan `WebPortalTest`. |
| `mobile/src/*`, `mobile/App.tsx` & `mobile/eas.json` | Membantu menyusun struktur aplikasi React Native (Expo SDK 58 TypeScript) terpisah antara `models`, `services`, `context`, dan `screens`, penyimpanan token di `expo-secure-store`, konfigurasi EAS Build (`expo.dev`), serta pengaturan alamat server API dinamis. | Menjalankan pemeriksaan tipe `npx tsc --noEmit`, meninjau kode layanan HTTP & state `AuthContext`, mem-build APK Android melalui layanan *cloud* `expo.dev` (EAS Build) serta kompilasi lokal ke `/release/`, dan menguji alur login hingga detail riwayat status langsung di perangkat Android. |
| `docs/erd.svg`, `docs/postman_collection.json`, `README.md` | Membantu merapikan diagram ERD, struktur koleksi Postman, dan dokumentasi panduan instalasi dari *clone* bersih. | Memeriksa kesesuaian seluruh kolom ERD terhadap tabel MySQL hasil migrasi dan mempraktikkan ulang langkah instalasi yang tertulis di `README.md`. |

Saya menyatakan memahami seluruh kode yang saya serahkan dan
sanggup menjelaskan serta mengubahnya tanpa bantuan AI.

Tanggal: 10 Desember 2026  Tanda tangan / nama: Jakfar Shodiq
