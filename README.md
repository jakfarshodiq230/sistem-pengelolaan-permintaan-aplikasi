# SIPP-APP — Sistem Pengelolaan Permintaan Pengembangan Aplikasi Perangkat Daerah

Prototipe *end-to-end* (Aplikasi Web, REST API, Database Relasional, dan Aplikasi Mobile Android) untuk seleksi **Tenaga Ahli Full Stack Developer (Web & Mobile Application) — Dinas Komunikasi dan Informatika Kabupaten Lampung Utara 2026**.

---

## 1. Identitas Peserta & Teknologi Utama

| Uraian | Keterangan |
| :--- | :--- |
| **Nama Peserta** | **Jakfar Shodiq** |
| **Website & API Live (Online)** | https://sipp-aplikasi.shodiq.site |
| **Framework Backend & Web** | **Laravel 11.57** (PHP 8.2+) + **Laravel Sanctum 4.4** |
| **Frontend Website** | **HTML5, CSS3, JavaScript (Fetch API), Bootstrap 5.3.3, DataTables 1.13** |
| **Database** | **MySQL 8.0+ / MariaDB 10.6+** (Zona waktu `Asia/Jakarta`) |
| **Framework Mobile** | **React Native 0.88.1 (Expo SDK 58, TypeScript 6.0)** — Target Android 10+ |

---

## 2. Gambaran Arsitektur Sistem

Sistem dibangun dalam satu repositori terpadu dengan pemisahan tanggung jawab yang tegas:

```text
+-------------------------------+        +-----------------------------------+
|  Browser (360px - Desktop)    |        | Aplikasi Mobile Android (APK)     |
|  Bootstrap 5 + DataTables     |        | React Native + Expo SecureStore   |
+---------------+---------------+        +-----------------+-----------------+
                | Sesi + CSRF                              | JSON + Bearer Token
                | (HTML & Fetch API)                       | (HTTP / HTTPS)
                v                                          v
+----------------------------------------------------------------------------+
|                     Backend Laravel 11 (/backend)                          |
|  - Web Controllers (MVC Blade)      - API Controllers (Format JSON 4.2)    |
|  - PermintaanPolicy & RoleMiddleware (Penegakan RBAC 3 Peran di Server)    |
|  - PermintaanStatusService (State Machine 6 Status + Riwayat Otomatis)     |
|  - Private File Storage (Lampiran PDF/JPG/PNG <= 2 MB non-executable)      |
+-------------------------------------+--------------------------------------+
                                      | Eloquent ORM (Parameterized Query)
                                      v
+----------------------------------------------------------------------------+
|                        MySQL 8 / MariaDB 10.6+                             |
|  perangkat_daerah | users | permintaan | riwayat_status | lampiran         |
+----------------------------------------------------------------------------+
```

### Struktur Direktori Repositori
- `/backend` — Kode sumber aplikasi web & REST API (Laravel 11).
- `/mobile` — Kode sumber aplikasi mobile Android (React Native Expo TypeScript).
- `/release` — Berkas instalasi Android hasil kompilasi (`sipp-app-diskominfo-v1.0.0.apk`).
- `/docs` — Diagram ERD (`erd.svg` & `erd.png`), koleksi Postman (`postman_collection.json`), tangkapan layar (`screenshots/`), dan pernyataan penggunaan AI (`pernyataan-ai.md`).
- `docker-compose.yml` — Konfigurasi kontainer opsional (PHP 8.2 + MySQL 8.0).

---

## 3. Kebutuhan Sistem & Langkah Instalasi (Clone Baru)

### Prasyarat Sistem
- **PHP** >= 8.2 (dengan ekstensi `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `zip`, `curl`, `gd`)
- **Composer** >= 2.4
- **MySQL** >= 8.0 atau **MariaDB** >= 10.6
- **Node.js** >= 18 & **npm** (opsional bila ingin menjalankan/mengubah kode sumber React Native)

### Opsi A — Instalasi Langsung di Lokal (Ubuntu / Windows / macOS)

1. **Clone repositori dan masuk ke folder backend:**
   ```bash
   git clone <URL_REPOSITORI> permintaan-sistem
   cd permintaan-sistem/backend
   ```

2. **Pasang dependensi PHP dan salin konfigurasi `.env`:**
   ```bash
   composer install
   cp .env.example .env
   php artisan key:generate
   ```

3. **Siapkan database MySQL kosong** (misal `db_permintaan_aplikasi`) lalu sesuaikan kredensial di `backend/.env`:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=db_permintaan_aplikasi
   DB_USERNAME=root
   DB_PASSWORD=
   ```

4. **Jalankan migration dan seeder data uji wajib:**
   ```bash
   php artisan migrate:fresh --seed
   ```

5. **Jalankan server aplikasi (gunakan `--host=0.0.0.0` agar dapat diakses ponsel Android di jaringan Wi-Fi lokal):**
   ```bash
   php artisan serve --host=0.0.0.0 --port=8000
   ```
   *(Catatan pengguna Laragon Windows dengan multi-versi PHP: Anda dapat langsung menjalankan `.\serve.bat` atau `. .\use-php82.ps1` di dalam folder `backend` agar otomatis memakai PHP 8.2+).*
   - Aplikasi Web: `http://localhost:8000`
   - Base URL API (LAN): `http://<IP_KOMPUTER_ANDA>:8000` (contoh: `http://192.168.1.10:8000`)

### Opsi B — Menjalankan dengan Docker Compose (Opsional)
```bash
docker compose up -d --build
```
Kontainer akan otomatis menjalankan *migration* + *seeder* dan membuka layanan di `http://localhost:8000`.

---

## 4. Cara Memasang APK & Mengatur Alamat API pada Aplikasi Mobile

### A. Pemasangan APK di Ponsel Android (Android 10 ke atas)
1. Ambil berkas APK dari folder `/release/sipp-app-diskominfo-v1.0.0.apk`.
2. Kirim ke ponsel Android (atau tarik ke Android Emulator), buka berkas APK, dan izinkan pemasangan aplikasi.
3. Pastikan ponsel Android dan komputer server berada pada **jaringan Wi-Fi / LAN yang sama**, serta server Laravel dijalankan menggunakan `php artisan serve --host=0.0.0.0 --port=8000`.

### B. Mengubah Alamat Server API Tanpa Mengubah Kode
Aplikasi mobile menyediakan **dua cara** pengaturan Base URL API:
1. **Langsung dari Layar Aplikasi (Tanpa Rebuild APK — Direkomendasikan saat Uji Panitia):**
   - Pada halaman **Login**, ketuk tombol **"Ubah URL"** pada bilah *Server API Aktif* (atau tombol **"Server"** di pojok kanan atas setelah login).
   - Masukkan alamat server produksi (`https://sipp-aplikasi.shodiq.site`) atau server lokal, misalnya `http://192.168.1.10:8000` (untuk ponsel fisik) atau `http://10.0.2.2:8000` (untuk Android Studio Emulator).
   - Ketuk **"Uji Koneksi Server"** untuk memastikan server terjangkau, lalu ketuk **"Simpan Alamat"**. Alamat tersimpan permanen di `expo-secure-store`.
2. **Melalui Berkas Konfigurasi sebelum Menjalankan Mode Pengembangan:**
   - Salin `mobile/.env.example` menjadi `mobile/.env`, lalu ubah nilai `EXPO_PUBLIC_API_URL=http://192.168.1.10:8000`.
   - Jalankan `cd mobile && npm install && npx expo start`.

---

## 5. Daftar Akun Uji (Dari Seeder)

Seluruh akun uji berikut otomatis dibuat saat menjalankan `php artisan migrate:fresh --seed`:

### Akun Uji Wajib (Bagian 5.2)
| Peran | Username | Password | Email | Perangkat Daerah |
| :--- | :--- | :--- | :--- | :--- |
| **Admin Diskominfo** | `admin` | `Admin#2026` | `admin@lampungutara.test` | Diskominfo |
| **Developer 1** | `dev1` | `Dev#2026` | `dev1@lampungutara.test` | Diskominfo |
| **Developer 2** | `dev2` | `Dev#2026` | `dev2@lampungutara.test` | Diskominfo |
| **Operator Dinas** | `operator.dinas` | `Operator#2026` | `operator.dinas@lampungutara.test` | Dinas Contoh A |
| **Operator Kecamatan** | `operator.kecamatan` | `Operator#2026` | `operator.kecamatan@lampungutara.test` | Kecamatan Contoh B |

### Akun Uji Tambahan (Variasi Perangkat Daerah Fiktif)
| Peran | Username | Password | Perangkat Daerah |
| :--- | :--- | :--- | :--- |
| Operator Badan | `operator.badan` | `Operator#2026` | Badan Perencanaan Pembangunan Contoh C |
| Operator Dinas | `operator.kesehatan` | `Operator#2026` | Dinas Kesehatan Contoh D |
| Operator Kecamatan | `operator.kotabumi` | `Operator#2026` | Kecamatan Kotabumi Contoh E |

*(Seeder juga membuat **6 perangkat daerah fiktif** dan **18 data permintaan** `REQ-2026-0001` s.d. `REQ-2026-0018` yang tersebar merata pada 6 status dan 3 tingkat prioritas lengkap dengan riwayat status serta lampiran contoh).*

---

## 6. Daftar Endpoint REST API & Contoh Pemakaian

Koleksi lengkap (23 *request* dalam 4 kelompok: Autentikasi 5 Akun Uji, Daftar & Detail Wajib, Siklus Lengkap 6 Status + Unggah Lampiran Multipart, serta Uji Keamanan 401/403/404/422) dapat diimpor langsung ke Postman melalui menu **Import → Files → pilih `/docs/postman_collection.json`**. *(Catatan: gunakan fitur **Import → Files** di Postman, jangan membuka folder `/docs` sebagai Local Git Workspace agar berkas `postman_collection.json` tidak dipecah menjadi folder YAML oleh Postman Desktop).*

### Endpoint Wajib (Bagian 4.1)
| Metode | Path | Autentikasi | Keterangan |
| :---: | :--- | :---: | :--- |
| `POST` | `/api/login` | Publik | Login dengan `username` (atau `email`) & `password`; mengembalikan Bearer token + profil user |
| `POST` | `/api/logout` | Bearer Token | Mencabut token Sanctum yang sedang digunakan |
| `GET` | `/api/me` | Bearer Token | Mengambil profil pengguna yang sedang login |
| `GET` | `/api/permintaan` | Bearer Token | Daftar permintaan sesuai hak akses (`?status=&prioritas=&jenis=&search=&page=1&per_page=10`) |
| `GET` | `/api/permintaan/{id}` | Bearer Token | Detail permintaan beserta `riwayat_status` dan `lampiran` (`403` bila milik OPD lain, `404` bila tidak ada) |

### Endpoint Nilai Tambah
| Metode | Path | Autentikasi | Keterangan |
| :---: | :--- | :---: | :--- |
| `GET` | `/api/dashboard` | Bearer Token | Ringkasan jumlah permintaan per status & prioritas sesuai peran |
| `POST` | `/api/permintaan` | Bearer Token | Mengajukan permintaan baru (JSON atau `multipart/form-data` + `lampiran[]` PDF/JPG/PNG ≤ 2 MB, khusus Operator) |
| `PATCH` | `/api/permintaan/{id}/status` | Bearer Token | Mengubah status permintaan sesuai aturan *state machine* Bagian 3.2 |
| `POST` | `/api/permintaan/{id}/progres` | Bearer Token | Menambahkan catatan progres pengerjaan (khusus Developer yang ditugaskan) |
| `GET` | `/api/developers` | Bearer Token | Daftar akun Developer untuk penugasan (khusus Admin) |
| `GET` | `/api/lampiran-signed/{permintaan}/{lampiran}` | Signed URL (HMAC) | Pratinjau/unduh berkas lampiran privat dengan tanda tangan sementara berbatas waktu |
| `GET` | `/api/lampiran-viewer/{permintaan}/{lampiran}` | Signed URL (HMAC) | Penampil HTML PDF.js inline untuk WebView aplikasi mobile |

### Contoh Pemakaian (`curl`)

**1. Login (`POST /api/login`):**
```bash
curl -X POST http://localhost:8000/api/login \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{"username":"operator.dinas","password":"Operator#2026"}'
```

**2. Ambil Daftar Permintaan (`GET /api/permintaan`):**
```bash
curl -X GET "http://localhost:8000/api/permintaan?status=diajukan&page=1&per_page=10" \
  -H "Accept: application/json" \
  -H "Authorization: Bearer <TOKEN_ANDA>"
```

**Contoh Respons JSON Seragam (Bagian 4.2):**
```json
{
  "success": true,
  "message": "Data permintaan berhasil diambil",
  "data": [
    {
      "id": 1,
      "nomor": "REQ-2026-0001",
      "judul": "Sistem Informasi Arsip Surat Digital Dinas Contoh A",
      "jenis": "aplikasi_baru",
      "status": "diajukan",
      "prioritas": null,
      "perangkat_daerah": "Dinas Contoh A",
      "target_tanggal": "2027-03-15",
      "updated_at": "2026-12-01T08:30:00+07:00"
    }
  ],
  "meta": {
    "page": 1,
    "per_page": 10,
    "total": 1,
    "last_page": 1
  }
}
```

---

## 7. Status Penyelesaian Fitur

### Fitur yang Telah Selesai (100% Kebutuhan Wajib + Nilai Tambah)
- **Database & Seeder:** 5 entitas relasional dengan *foreign key* & *composite index*, migration penuh, serta seeder 6 OPD, 8 akun pengguna (termasuk 5 akun wajib), 18 permintaan di seluruh status/prioritas, riwayat status kronologis, dan contoh lampiran PDF.
- **Backend & Keamanan:** Autentikasi sesi web (CSRF aktif, bcrypt hash), RBAC 3 peran (`PermintaanPolicy` & `RoleMiddleware`), penegakan *state machine* 6 status (`PermintaanStatusService`) dengan pencatatan `riwayat_status` permanen (*immutable*), proteksi IDOR (`403 Forbidden`), serta validasi unggah lampiran PDF/JPG/PNG maksimal 2 MB di *private disk* (tidak dapat dieksekusi dari folder publik).
- **Frontend Web:** Responsif Bootstrap 5 (360 px s.d. desktop dengan *offcanvas sidebar*), Dashboard per status + statistik per OPD/prioritas/developer bagi Admin, DataTables berbahasa Indonesia dengan filter **Fetch API tanpa reload halaman**, formulir validasi *client-side* & *server-side*, halaman detail + timeline + aksi Fetch API, serta CRUD Data Master Pengguna & Perangkat Daerah.
- **REST API & Pengujian:** 5 endpoint wajib Bagian 4.1 + 5 endpoint nilai tambah, format respons seragam Bagian 4.2, koleksi Postman siap pakai, serta pengujian otomatis PHPUnit (`ApiAndWorkflowTest` & `WebPortalTest`).
- **Aplikasi Mobile React Native (Android APK):** Arsitektur terpisah (`models`, `services`, `context`, `screens`), penyimpanan token terenkripsi (`expo-secure-store`), pengaturan Base URL server API dinamis di dalam aplikasi + fitur uji koneksi, layar Login, Daftar Permintaan (ringkasan status, filter, pencarian, indikator loading, tampilan kosong, galat jaringan, *pull-to-refresh*), layar Detail Permintaan + Timeline Riwayat Status (nilai tambah), pengajuan permintaan baru dari mobile (Operator), tindakan cepat perubahan status/progres dari mobile (Admin/Developer), dan Logout.

### Fitur yang Tidak Dibuat / Batasan Prototipe & Alasannya
- **Ubah/hapus draf permintaan melalui aplikasi mobile:** Pada aplikasi mobile, Operator sudah dapat **mengajukan permintaan baru beserta lampiran opsional (PDF, JPG, PNG ≤ 2 MB)** serta **melihat pratinjau langsung PDF/gambar dan mengunduhnya**, sementara penyuntingan ulang teks draf atau penghapusan pengajuan `Diajukan` difokuskan pada portal web agar antarmuka ponsel tetap ringkas dan berfokus pada pemantauan serta pengajuan cepat.
- **Kamera & GPS pada aplikasi mobile:** Sengaja tidak diimplementasikan karena proses bisnis pengajuan pengembangan aplikasi perangkat daerah berbasis dokumen spesifikasi/KAK dan tidak membutuhkan pelacakan lokasi maupun pemotretan langsung.

---

## 8. Daftar Library & Pustaka Pihak Ketiga

| Komponen | Pustaka / Library | Versi | Lisensi & Kegunaan |
| :--- | :--- | :---: | :--- |
| Backend | `laravel/framework` | `^11.31` | MIT — Kerangka kerja utama MVC PHP, routing, validasi, Eloquent ORM, migration |
| Backend API | `laravel/sanctum` | `^4.0` | MIT — Autentikasi Bearer Token untuk REST API & aplikasi mobile |
| Pengujian | `phpunit/phpunit` | `^11.0` | BSD-3 — Pengujian otomatis endpoint REST API, RBAC, dan alur 6 status |
| Frontend Web | `Bootstrap` & `Bootstrap Icons` | `5.3.3` / `1.11.3` | MIT — Tata letak antarmuka web responsif (360 px – desktop) & ikon |
| Frontend Web | `Chart.js` | `4.4.3` | MIT — Visualisasi grafik batang & donat interaktif pada halaman Dashboard |
| Frontend Web | `DataTables` + `jQuery` | `1.13.8` / `3.7.1` | MIT — Tabel interaktif (pencarian, pengurutan, paginasi) |
| Mobile | `expo` & `react-native` | `~58.1.2` / `0.88.1` | MIT — Kerangka kerja aplikasi mobile Android lintas platform |
| Mobile | `@expo/vector-icons` | `^15.0.2` | MIT — Ikon navigasi bawah modern (`Ionicons`) dan antarmuka mobile |
| Mobile | `react-native-webview` & `PDF.js` | `14.0.1` / `3.11` | MIT / Apache-2.0 — Penampil pratinjau dokumen PDF multi-halaman di dalam aplikasi mobile |
| Mobile | `expo-document-picker` | `~58.0.5` | MIT — Pemilih berkas lampiran PDF/JPG/PNG opsional pada form mobile |
| Mobile | `expo-secure-store` | `~58.0.4` | MIT — Penyimpanan terenkripsi Keystore Android untuk token Bearer |
| Mobile | `expo-build-properties` | `~58.0.12` | MIT — Konfigurasi SDK Android & dukungan koneksi HTTP LAN lokal |
