# Implementation Plan: Sistem Monitoring Pelayanan Kebersihan RS Mesra — Backend Laravel API

## Overview

Implementasi backend Laravel 11 REST API untuk sistem monitoring kebersihan RS Mesra. Seluruh komunikasi lewat JSON over HTTPS menggunakan Sanctum Bearer Token. Flutter mobile app di-skip — scope ini hanya backend PHP.

Stack: Laravel 11, MySQL, Laravel Sanctum, PHPUnit (Laravel Feature Tests).

---

## Tasks

- [x] 1. Setup Project
  - [x] 1.1 Install Laravel Sanctum dan konfigurasi
    - Jalankan `composer require laravel/sanctum` lalu `php artisan vendor:publish --provider="Laravel\Sanctum\SanctumServiceProvider"`
    - Tambahkan `HasApiTokens` trait ke model `User`
    - Daftarkan `EnsureFrontendRequestsAreStateful` di `bootstrap/app.php` (Laravel 11 style — middleware via `withMiddleware`)
    - _Requirements: 1.1, 1.3_

  - [x] 1.2 Konfigurasi koneksi MySQL dan environment
    - Edit `.env`: set `DB_CONNECTION=mysql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`
    - Pastikan `config/database.php` menggunakan variabel env tersebut
    - Buat file `routes/api.php` (Laravel 11 tidak membuatnya otomatis — daftarkan di `bootstrap/app.php` via `withRouting`)
    - _Requirements: 11.2_

  - [x] 1.3 Setup storage link dan konfigurasi filesystem
    - Jalankan `php artisan storage:link` untuk membuat symlink `public/storage`
    - Verifikasi `config/filesystems.php` disk `public` mengarah ke `storage/app/public`
    - _Requirements: 5.3, 6.1_

  - [x] 1.4 Buat middleware `ForceJsonResponse`
    - Buat file `app/Http/Middleware/ForceJsonResponse.php`
    - Middleware menambahkan header `Accept: application/json` pada setiap request masuk sehingga Laravel selalu mengembalikan JSON untuk error
    - Daftarkan sebagai global middleware di `bootstrap/app.php`
    - _Requirements: 11.2_

- [x] 2. Database Migrations
  - [x] 2.1 Migration: update tabel `users`
    - Buat migration baru `add_fields_to_users_table`
    - Tambahkan kolom: `nama_lengkap VARCHAR(100) NOT NULL`, `peran ENUM('petugas','supervisor','manajemen') NOT NULL`, `nomor_telepon VARCHAR(20) NULL`, `status_aktif TINYINT(1) NOT NULL DEFAULT 1`
    - Tambahkan index: `idx_peran (peran)`, `idx_status_aktif (status_aktif)`
    - Hapus kolom `name` bawaan Laravel (rename atau drop sesuai migration yang ada)
    - _Requirements: 1.1, 2.1_

  - [x] 2.2 Migration: tabel `areas`
    - Buat migration `create_areas_table`
    - Kolom: `id`, `kode_area VARCHAR(50) UNIQUE`, `nama_area VARCHAR(150) UNIQUE`, `jenis_area VARCHAR(100)`, `lokasi VARCHAR(255) NULL`, `deskripsi TEXT NULL`, `status_aktif TINYINT(1) DEFAULT 1`, `qr_code_data VARCHAR(255) UNIQUE`, `timestamps`
    - Tambahkan index: `idx_kode_area`, `idx_status_aktif`
    - _Requirements: 3.1, 3.6_

  - [x] 2.3 Migration: tabel `penugasan`
    - Buat migration `create_penugasan_table`
    - Kolom: `id`, `id_petugas FK→users`, `id_area FK→areas`, `id_pembuat FK→users`, `tanggal_tugas DATE`, `jam_mulai_rencana TIME`, `jam_selesai_rencana TIME`, `instruksi TEXT NULL`, `status_penugasan ENUM('dijadwalkan','dikerjakan','selesai') DEFAULT 'dijadwalkan'`, `timestamps`
    - Tambahkan index: `idx_id_petugas`, `idx_id_area`, `idx_status_penugasan`, `idx_tanggal_tugas`
    - _Requirements: 4.1, 4.4, 4.5_

  - [x] 2.4 Migration: tabel `laporan_pekerjaan`
    - Buat migration `create_laporan_pekerjaan_table`
    - Kolom: `id`, `id_penugasan FK→penugasan`, `id_petugas FK→users`, `waktu_lapor TIMESTAMP NOT NULL`, `catatan_pekerjaan TEXT NULL`, `status_laporan ENUM('menunggu','minta_revisi','disetujui','ditolak') DEFAULT 'menunggu'`, `timestamps`
    - Tambahkan index: `idx_id_penugasan`, `idx_id_petugas`, `idx_status_laporan`
    - _Requirements: 5.3, 7.1, 11.4_

  - [x] 2.5 Migration: tabel `foto_laporan`
    - Buat migration `create_foto_laporan_table`
    - Kolom: `id`, `id_laporan FK→laporan_pekerjaan (ON DELETE CASCADE)`, `path_foto VARCHAR(500)`, `keterangan_foto TEXT NULL`, `waktu_unggah TIMESTAMP NOT NULL`, `timestamps`
    - Tambahkan index: `idx_id_laporan`
    - _Requirements: 5.3, 5.6, 5.7_

  - [x] 2.6 Migration: tabel `verifikasi_pekerjaan`
    - Buat migration `create_verifikasi_pekerjaan_table`
    - Kolom: `id`, `id_laporan BIGINT UNIQUE FK→laporan_pekerjaan`, `id_supervisor FK→users`, `status_verifikasi ENUM('disetujui','minta_revisi','ditolak')`, `catatan_verifikasi TEXT NULL`, `waktu_verifikasi TIMESTAMP NOT NULL`, `timestamps`
    - Tambahkan index: `idx_id_laporan`, `idx_status_verifikasi`
    - _Requirements: 7.2, 7.3, 7.5_

  - [x] 2.7 Migration: tabel `laporan_area_kotor`
    - Buat migration `create_laporan_area_kotor_table`
    - Kolom: `id`, `id_area FK→areas`, `id_pelapor FK→users`, `deskripsi_kondisi TEXT NOT NULL`, `path_foto VARCHAR(500) NOT NULL`, `prioritas ENUM('rendah','normal','tinggi') DEFAULT 'normal'`, `status_tindak_lanjut ENUM('baru','diproses','selesai') DEFAULT 'baru'`, `waktu_lapor TIMESTAMP NOT NULL`, `catatan_tindak_lanjut TEXT NULL`, `updated_status_at TIMESTAMP NULL`, `timestamps`
    - Tambahkan index: `idx_id_area`, `idx_id_pelapor`, `idx_prioritas`, `idx_status_tindak_lanjut`, `idx_waktu_lapor`
    - _Requirements: 6.1, 6.3, 8.2, 8.3_

- [x] 3. Eloquent Models
  - [x] 3.1 Update model `User`
    - Tambahkan `HasApiTokens` (Sanctum)
    - Set `$fillable`: `nama_lengkap`, `email`, `password`, `peran`, `nomor_telepon`, `status_aktif`
    - Set `$hidden`: `password`, `remember_token`
    - Set `$casts`: `password => 'hashed'`, `status_aktif => 'boolean'`
    - Definisikan relasi: `penugasanSebagaiPetugas()`, `penugasanSebagaiPembuat()`, `laporanPekerjaan()`, `laporanAreaKotor()`, `verifikasiDibuat()`
    - _Requirements: 1.1, 2.1_

  - [x] 3.2 Buat model `Area`
    - Buat file `app/Models/Area.php`
    - Set `$fillable`: `kode_area`, `nama_area`, `jenis_area`, `lokasi`, `deskripsi`, `status_aktif`, `qr_code_data`
    - Set `$casts`: `status_aktif => 'boolean'`
    - Definisikan relasi: `penugasan()` hasMany, `laporanAreaKotor()` hasMany
    - _Requirements: 3.1, 3.6_

  - [x] 3.3 Buat model `Penugasan`
    - Buat file `app/Models/Penugasan.php`
    - Set `$fillable`: `id_petugas`, `id_area`, `id_pembuat`, `tanggal_tugas`, `jam_mulai_rencana`, `jam_selesai_rencana`, `instruksi`, `status_penugasan`
    - Set `$casts`: `tanggal_tugas => 'date'`
    - Definisikan relasi: `petugas()` belongsTo User, `area()` belongsTo Area, `pembuat()` belongsTo User, `laporanPekerjaan()` hasMany
    - _Requirements: 4.1, 4.4, 4.5_

  - [x] 3.4 Buat model `LaporanPekerjaan`
    - Buat file `app/Models/LaporanPekerjaan.php`
    - Set `$fillable`: `id_penugasan`, `id_petugas`, `waktu_lapor`, `catatan_pekerjaan`, `status_laporan`
    - Set `$casts`: `waktu_lapor => 'datetime'`
    - Definisikan relasi: `penugasan()` belongsTo, `petugas()` belongsTo User, `foto()` hasMany FotoLaporan, `verifikasi()` hasOne VerifikasiPekerjaan
    - _Requirements: 5.3, 7.1_

  - [x] 3.5 Buat model `FotoLaporan`
    - Buat file `app/Models/FotoLaporan.php`
    - Set `$fillable`: `id_laporan`, `path_foto`, `keterangan_foto`, `waktu_unggah`
    - Set `$casts`: `waktu_unggah => 'datetime'`
    - Tambahkan accessor `url` yang mengembalikan `Storage::url($this->path_foto)` agar respons JSON menyertakan URL lengkap
    - Definisikan relasi: `laporan()` belongsTo LaporanPekerjaan
    - _Requirements: 5.3_

  - [x] 3.6 Buat model `VerifikasiPekerjaan`
    - Buat file `app/Models/VerifikasiPekerjaan.php`
    - Set `$fillable`: `id_laporan`, `id_supervisor`, `status_verifikasi`, `catatan_verifikasi`, `waktu_verifikasi`
    - Set `$casts`: `waktu_verifikasi => 'datetime'`
    - Definisikan relasi: `laporan()` belongsTo LaporanPekerjaan, `supervisor()` belongsTo User
    - _Requirements: 7.2, 7.3, 7.5_

  - [x] 3.7 Buat model `LaporanAreaKotor`
    - Buat file `app/Models/LaporanAreaKotor.php`
    - Set `$fillable`: `id_area`, `id_pelapor`, `deskripsi_kondisi`, `path_foto`, `prioritas`, `status_tindak_lanjut`, `waktu_lapor`, `catatan_tindak_lanjut`, `updated_status_at`
    - Set `$casts`: `waktu_lapor => 'datetime'`, `updated_status_at => 'datetime'`
    - Tambahkan accessor `foto_url` yang mengembalikan `Storage::url($this->path_foto)`
    - Definisikan relasi: `area()` belongsTo Area, `pelapor()` belongsTo User
    - _Requirements: 6.1, 8.1_

- [x] 4. Database Seeders
  - [x] 4.1 Buat `UserSeeder`
    - Buat file `database/seeders/UserSeeder.php`
    - Seed 4 user: 1 supervisor (`supervisor@rs-mesra.id`), 2 petugas (`petugas1@rs-mesra.id`, `petugas2@rs-mesra.id`), 1 manajemen (`manajemen@rs-mesra.id`)
    - Semua password menggunakan `bcrypt('password')` atau `Hash::make('password123')`
    - _Requirements: 1.1, 2.1_

  - [x] 4.2 Buat `AreaSeeder`
    - Buat file `database/seeders/AreaSeeder.php`
    - Seed minimal 5 area contoh dengan data lengkap: `kode_area`, `nama_area`, `jenis_area`, `lokasi`, `status_aktif = true`
    - Generate `qr_code_data` unik per area menggunakan `Str::uuid()` atau kombinasi `kode_area + hash`
    - _Requirements: 3.1, 3.6_

  - [x] 4.3 Update `DatabaseSeeder` untuk memanggil kedua seeder
    - Edit `database/seeders/DatabaseSeeder.php`
    - Panggil `UserSeeder::class` kemudian `AreaSeeder::class` agar dapat dijalankan via `php artisan db:seed`
    - _Requirements: 1.1, 3.1_

- [x] 5. EnsureRole Middleware
  - [x] 5.1 Buat middleware `EnsureRole`
    - Buat file `app/Http/Middleware/EnsureRole.php`
    - Konstruktor atau `handle()` menerima parameter `$roles` (array atau string CSV dari peran yang diizinkan)
    - Cek `$request->user()->peran` terhadap daftar peran yang diizinkan; jika tidak cocok kembalikan response JSON HTTP 403 `{"message": "Akses ditolak."}`
    - Daftarkan alias middleware `role` di `bootstrap/app.php` via `withMiddleware()->alias(['role' => EnsureRole::class])`
    - _Requirements: 2.1, 2.2, 2.3_

- [x] 6. Autentikasi — AuthController + Routes
  - [x] 6.1 Buat `AuthController`
    - Buat file `app/Http/Controllers/AuthController.php`
    - Method `login(Request $request)`: validasi `email (required|email)` dan `password (required|string)`; gunakan `Auth::attempt()`; jika gagal kembalikan 401; jika sukses buat token Sanctum dan kembalikan 200 `{token, user: {id, nama_lengkap, peran}}`
    - Method `logout(Request $request)`: cabut token aktif via `$request->user()->currentAccessToken()->delete()`; kembalikan 200 `{message}`
    - Method `me(Request $request)`: kembalikan data user yang sedang login
    - _Requirements: 1.1, 1.2, 1.3_

  - [ ]* 6.2 Tulis Feature Test `AuthTest`
    - Buat file `tests/Feature/AuthTest.php`
    - **Property 1: Login Round-Trip** — test login berhasil dengan kredensial valid untuk ketiga peran, respons mengandung token non-null dan data peran yang sesuai. **Validates: Requirements 1.1**
    - **Property 2: Kredensial Tidak Valid Selalu Ditolak** — test login dengan email/password tidak terdaftar selalu menghasilkan 401. **Validates: Requirements 1.2**
    - **Property 3: Logout Mencabut Token Secara Permanen** — test logout lalu akses endpoint terlindungi dengan token sama menghasilkan 401. **Validates: Requirements 1.3, 1.5**
    - Test akses endpoint terlindungi tanpa token → 401 (Requirements 1.4)
    - _Requirements: 1.1, 1.2, 1.3, 1.4, 1.5_

  - [x] 6.3 Daftarkan routes autentikasi di `routes/api.php`
    - `POST /api/login` → `AuthController@login` (public, tanpa middleware auth)
    - `POST /api/logout` → `AuthController@logout` (middleware `auth:sanctum`)
    - `GET /api/me` → `AuthController@me` (middleware `auth:sanctum`)
    - _Requirements: 1.1, 1.3_

- [x] 7. Area Management — AreaController + Routes
  - [x] 7.1 Buat `AreaController`
    - Buat file `app/Http/Controllers/AreaController.php`
    - Method `index()`: kembalikan semua area (aktif & nonaktif), untuk supervisor
    - Method `indexAktif()`: kembalikan hanya area dengan `status_aktif = true`, untuk petugas dan supervisor
    - Method `store(Request $request)`: validasi `nama_area (required|unique:areas)`, `kode_area (required|unique:areas)`, `jenis_area (required)`, `lokasi (nullable)`, `deskripsi (nullable)`; generate `qr_code_data` unik via `Str::uuid()`; simpan; kembalikan 201 dengan data area
    - Method `show($id)`: kembalikan detail area by ID
    - Method `update(Request $request, $id)`: validasi dan update data area; kembalikan 200 dengan data terbaru
    - Method `toggleStatus($id)`: toggle `status_aktif` antara true/false; kembalikan 200 dengan data terbaru
    - Method `qrcode($id)`: kembalikan `qr_code_data` area untuk dirender jadi gambar QR oleh Flutter
    - Method `qrscan($kode)`: cari area berdasarkan `qr_code_data`; kembalikan detail area beserta penugasan aktif (status `dijadwalkan` atau `dikerjakan`) yang terkait
    - _Requirements: 3.1, 3.2, 3.3, 3.4, 3.5, 3.6, 3.7, 3.9_

  - [ ]* 7.2 Tulis Feature Test `AreaTest`
    - Buat file `tests/Feature/AreaTest.php`
    - **Property 5: QR Code Area Selalu Unik** — buat beberapa area, pastikan semua `qr_code_data` unik dan non-null. **Validates: Requirements 3.6**
    - **Property 6: Operasi Tulis Area Mengembalikan Data Terkini** — buat dan update area, pastikan respons mengandung data yang sama dengan yang dikirim. **Validates: Requirements 3.1, 3.3, 11.5**
    - **Property 7: Toggle Status Area Adalah Round-Trip** — nonaktifkan lalu aktifkan area, verifikasi status kembali ke aktif. **Validates: Requirements 3.4, 3.5**
    - **Property 12: QR Code Scan Round-Trip** — scan `qr_code_data` area yang ada mengembalikan detail area yang benar. **Validates: Requirements 5.1**
    - Test duplikat `nama_area` → 422 (Requirements 3.2)
    - Test area nonaktif tidak dapat digunakan pada penugasan baru (Requirements 3.5)
    - _Requirements: 3.1, 3.2, 3.3, 3.4, 3.5, 3.6, 3.7, 3.9_

  - [x] 7.3 Daftarkan routes Area di `routes/api.php`
    - `GET /api/areas` → `AreaController@index` (middleware: `auth:sanctum`, `role:supervisor`)
    - `GET /api/areas/aktif` → `AreaController@indexAktif` (middleware: `auth:sanctum`, `role:petugas,supervisor`)
    - `POST /api/areas` → `AreaController@store` (middleware: `auth:sanctum`, `role:supervisor`)
    - `GET /api/areas/{id}` → `AreaController@show` (middleware: `auth:sanctum`, `role:supervisor`)
    - `PUT /api/areas/{id}` → `AreaController@update` (middleware: `auth:sanctum`, `role:supervisor`)
    - `PATCH /api/areas/{id}/status` → `AreaController@toggleStatus` (middleware: `auth:sanctum`, `role:supervisor`)
    - `GET /api/areas/{id}/qrcode` → `AreaController@qrcode` (middleware: `auth:sanctum`, `role:supervisor`)
    - `GET /api/areas/qrscan/{kode}` → `AreaController@qrscan` (middleware: `auth:sanctum`, `role:petugas`)
    - _Requirements: 3.1, 3.5, 3.6, 3.7_

- [ ] 8. Penugasan — PenugasanController + Routes
  - [x] 8.1 Buat `PenugasanController`
    - Buat file `app/Http/Controllers/PenugasanController.php`
    - Method `index(Request $request)`: untuk supervisor — kembalikan semua penugasan beserta relasi `petugas`, `area`; support query param `?status=` untuk filter `status_penugasan` dan `?tanggal=` untuk filter tanggal
    - Method `indexSaya(Request $request)`: untuk petugas — kembalikan hanya penugasan milik `$request->user()->id` (filter berdasarkan `id_petugas`)
    - Method `store(Request $request)`: validasi `id_petugas (required|exists:users,id|where peran=petugas)`, `id_area (required|exists:areas,id)`, `tanggal_tugas`, `jam_mulai_rencana`, `jam_selesai_rencana`, `instruksi (nullable)`; cek `area.status_aktif = true` → jika tidak, 422; set `id_pembuat = $request->user()->id`, `status_penugasan = 'dijadwalkan'`; kembalikan 201
    - Method `show($id)`: kembalikan detail penugasan beserta relasi area, petugas, dan laporan pekerjaan terbaru; petugas hanya bisa akses penugasan miliknya (cek ownership, 403 jika bukan miliknya)
    - _Requirements: 4.1, 4.2, 4.3, 4.6, 4.7, 4.8_

  - [ ]* 8.2 Tulis Feature Test `PenugasanTest`
    - Buat file `tests/Feature/PenugasanTest.php`
    - **Property 8: Penugasan Baru Selalu Status 'dijadwalkan'** — buat penugasan dengan berbagai data valid, pastikan status selalu `dijadwalkan`. **Validates: Requirements 4.1**
    - **Property 11: Filter Penugasan Hanya Mengembalikan Data Sesuai Filter** — test filter `?status=dijadwalkan`, semua item dalam respons HARUS berstatus `dijadwalkan`. **Validates: Requirements 4.7**
    - **Property 10: Isolasi Data Petugas** — petugas A tidak melihat penugasan petugas B via `/api/penugasan/saya`. **Validates: Requirements 4.8, 5.5**
    - Test area nonaktif → 422 (Requirements 4.2)
    - Test id_petugas tidak valid → 422 (Requirements 4.3)
    - Test filter tanggal oleh supervisor (Requirements 9.3)
    - _Requirements: 4.1, 4.2, 4.3, 4.6, 4.7, 4.8_

  - [x] 8.3 Daftarkan routes Penugasan di `routes/api.php`
    - `GET /api/penugasan` → `PenugasanController@index` (middleware: `auth:sanctum`, `role:supervisor`)
    - `GET /api/penugasan/saya` → `PenugasanController@indexSaya` (middleware: `auth:sanctum`, `role:petugas`)
    - `POST /api/penugasan` → `PenugasanController@store` (middleware: `auth:sanctum`, `role:supervisor`)
    - `GET /api/penugasan/{id}` → `PenugasanController@show` (middleware: `auth:sanctum`, `role:supervisor,petugas`)
    - _Requirements: 4.1, 4.6, 4.7, 4.8_

- [x] 9. Checkpoint — Pastikan semua test yang ada lulus sebelum lanjut
  - Jalankan `php artisan test` dan pastikan AuthTest, AreaTest, PenugasanTest lulus
  - Pastikan migrasi berjalan clean dengan `php artisan migrate:fresh --seed`
  - Tanya user jika ada pertanyaan sebelum lanjut

- [x] 10. LaporanPekerjaan — LaporanPekerjaanController + Routes
  - [x] 10.1 Buat `LaporanPekerjaanController`
    - Buat file `app/Http/Controllers/LaporanPekerjaanController.php`
    - Method `index(Request $request)`: untuk supervisor — kembalikan semua laporan dengan relasi `penugasan`, `petugas`, `foto`, `verifikasi`; support filter `?status_verifikasi=`
    - Method `indexSaya(Request $request)`: untuk petugas — kembalikan laporan milik user yang login beserta `status_laporan` dan catatan verifikasi terbaru
    - Method `store(Request $request)`: validasi `id_penugasan (required|exists:penugasan,id)`, `catatan_pekerjaan (nullable|string)`, `foto (required|array|min:1)`, `foto.* (required|file|mimes:jpeg,png,webp|max:5120)`; cek penugasan milik petugas yang login (403 jika bukan miliknya); set `waktu_lapor = now()` (Timestamp_Server); simpan `LaporanPekerjaan`; loop simpan setiap file foto ke `storage/app/public/laporan_pekerjaan/{id_laporan}/` dengan nama `{uuid}.{ext}` via `Storage::disk('public')->putFileAs()`; buat record `FotoLaporan` per foto; update `penugasan.status_penugasan = 'dikerjakan'`; kembalikan 201 dengan data laporan beserta foto
    - Method `show($id)`: kembalikan detail laporan beserta foto dan verifikasi; petugas hanya bisa akses laporan miliknya
    - _Requirements: 5.3, 5.4, 5.5, 5.6, 5.7, 5.8_

  - [ ]* 10.2 Tulis Feature Test `LaporanPekerjaanTest`
    - Buat file `tests/Feature/LaporanPekerjaanTest.php`
    - **Property 13: Timestamp Laporan Selalu dari Server** — submit laporan dan pastikan `waktu_lapor` dalam respons berasal dari waktu server (bukan dari request body). **Validates: Requirements 5.3, 11.4**
    - Test laporan tanpa foto → 422 (Requirements 5.4)
    - Test foto melebihi 5MB → 422 (Requirements 5.6)
    - Test format file tidak valid (misal `.pdf`) → 422 (Requirements 5.7)
    - Test submit laporan untuk penugasan milik petugas lain → 403 (Requirements 5.5)
    - Test setelah submit laporan, `status_penugasan` berubah menjadi `dikerjakan` (Requirements 4.4)
    - _Requirements: 5.3, 5.4, 5.5, 5.6, 5.7, 5.8_

  - [x] 10.3 Daftarkan routes LaporanPekerjaan di `routes/api.php`
    - `GET /api/laporan-pekerjaan` → `LaporanPekerjaanController@index` (middleware: `auth:sanctum`, `role:supervisor`)
    - `GET /api/laporan-pekerjaan/saya` → `LaporanPekerjaanController@indexSaya` (middleware: `auth:sanctum`, `role:petugas`)
    - `POST /api/laporan-pekerjaan` → `LaporanPekerjaanController@store` (middleware: `auth:sanctum`, `role:petugas`)
    - `GET /api/laporan-pekerjaan/{id}` → `LaporanPekerjaanController@show` (middleware: `auth:sanctum`, `role:supervisor,petugas`)
    - _Requirements: 5.3, 5.8_

- [x] 11. Verifikasi — VerifikasiController + Routes
  - [x] 11.1 Buat `VerifikasiController`
    - Buat file `app/Http/Controllers/VerifikasiController.php`
    - Method `index()`: kembalikan daftar `LaporanPekerjaan` yang belum diverifikasi (`status_laporan = 'menunggu'`) beserta foto dan `waktu_lapor`
    - Method `store(Request $request, $id_laporan)`: validasi `status_verifikasi (required|in:disetujui,minta_revisi,ditolak)` dan `catatan_verifikasi (required_if:status_verifikasi,minta_revisi|required_if:status_verifikasi,ditolak|string)`; cek laporan dengan `id_laporan` ada (404 jika tidak); cek `status_laporan` bukan `disetujui` (422 "laporan sudah final" jika sudah); set `waktu_verifikasi = now()`; buat record `VerifikasiPekerjaan`; update `laporan_pekerjaan.status_laporan` sesuai keputusan; jika `disetujui`, update `penugasan.status_penugasan = 'selesai'`; kembalikan 200 dengan data verifikasi
    - _Requirements: 7.1, 7.2, 7.3, 7.4, 7.5, 7.6, 7.7_

  - [ ]* 11.2 Tulis Feature Test `VerifikasiTest`
    - Buat file `tests/Feature/VerifikasiTest.php`
    - **Property 9: Siklus Hidup Penugasan Mengikuti State Machine** — submit laporan lalu verifikasi `disetujui`, pastikan `status_penugasan` jadi `selesai`. **Validates: Requirements 4.4, 4.5, 7.2**
    - **Property 16: Verifikasi Non-Approval Wajib Menyertakan Catatan** — test `minta_revisi` tanpa catatan → 422; dengan catatan → sukses. **Validates: Requirements 7.3, 7.4, 7.5, 7.6**
    - **Property 17: Laporan yang Sudah Disetujui Tidak Dapat Diverifikasi Ulang** — verifikasi laporan yang sudah `disetujui` → 422. **Validates: Requirements 7.7**
    - Test keputusan `ditolak` tanpa catatan → 422 (Requirements 7.6)
    - Test GET `/api/verifikasi` hanya mengembalikan laporan belum diverifikasi (Requirements 7.1)
    - _Requirements: 7.1, 7.2, 7.3, 7.4, 7.5, 7.6, 7.7_

  - [x] 11.3 Daftarkan routes Verifikasi di `routes/api.php`
    - `GET /api/verifikasi` → `VerifikasiController@index` (middleware: `auth:sanctum`, `role:supervisor`)
    - `POST /api/verifikasi/{id_laporan}` → `VerifikasiController@store` (middleware: `auth:sanctum`, `role:supervisor`)
    - _Requirements: 7.1, 7.2_

- [x] 12. LaporanAreaKotor — LaporanAreaKotorController + Routes
  - [x] 12.1 Buat `LaporanAreaKotorController`
    - Buat file `app/Http/Controllers/LaporanAreaKotorController.php`
    - Method `index()`: untuk supervisor — kembalikan semua laporan area kotor beserta `prioritas`, `status_tindak_lanjut`, foto URL, `waktu_lapor`, dan nama pelapor
    - Method `indexSaya(Request $request)`: untuk petugas — kembalikan laporan milik user yang login beserta `status_tindak_lanjut` terkini
    - Method `store(Request $request)`: validasi `id_area (required|exists:areas,id)`, `deskripsi_kondisi (required|string)`, `foto (required|file|mimes:jpeg,png,webp|max:5120)`, `prioritas (required|in:rendah,normal,tinggi)`; set `id_pelapor = $request->user()->id`, `waktu_lapor = now()`, `status_tindak_lanjut = 'baru'`; simpan foto ke `storage/app/public/laporan_area_kotor/{id}/`; kembalikan 201
    - Method `show($id)`: kembalikan detail laporan area kotor beserta relasi area dan pelapor; petugas hanya bisa akses miliknya
    - Method `updateStatus(Request $request, $id)`: untuk supervisor — validasi `status_tindak_lanjut (required|in:diproses,selesai)`; cek transisi valid (`baru→diproses`, `diproses→selesai`), jika tidak valid kembalikan 422 beserta pesan transisi yang diizinkan; set `updated_status_at = now()`; kembalikan 200 dengan data terbaru
    - _Requirements: 6.1, 6.2, 6.3, 6.4, 8.1, 8.2, 8.3, 8.4_

  - [ ]* 12.2 Tulis Feature Test `LaporanAreaKotorTest`
    - Buat file `tests/Feature/LaporanAreaKotorTest.php`
    - **Property 14: Laporan Area Kotor Baru Selalu Berstatus 'baru'** — submit laporan area kotor, pastikan `status_tindak_lanjut = 'baru'`. **Validates: Requirements 6.1**
    - **Property 15: Nilai Enum Tidak Valid Selalu Ditolak** — test `prioritas` di luar `rendah/normal/tinggi` → 422. **Validates: Requirements 6.3, 11.1**
    - **Property 18: State Machine Status Tindak Lanjut Area Kotor** — test semua transisi valid dan tidak valid; transisi `selesai→baru` → 422; transisi `baru→diproses` → sukses. **Validates: Requirements 8.2, 8.3, 8.4**
    - Test laporan tanpa foto → 422 (Requirements 6.2)
    - Test GET `/api/laporan-area-kotor/saya` isolasi data petugas (Requirements 6.4, Property 10)
    - _Requirements: 6.1, 6.2, 6.3, 6.4, 8.1, 8.2, 8.3, 8.4_

  - [x] 12.3 Daftarkan routes LaporanAreaKotor di `routes/api.php`
    - `GET /api/laporan-area-kotor` → `LaporanAreaKotorController@index` (middleware: `auth:sanctum`, `role:supervisor`)
    - `GET /api/laporan-area-kotor/saya` → `LaporanAreaKotorController@indexSaya` (middleware: `auth:sanctum`, `role:petugas`)
    - `POST /api/laporan-area-kotor` → `LaporanAreaKotorController@store` (middleware: `auth:sanctum`, `role:petugas`)
    - `GET /api/laporan-area-kotor/{id}` → `LaporanAreaKotorController@show` (middleware: `auth:sanctum`, `role:supervisor,petugas`)
    - `PATCH /api/laporan-area-kotor/{id}/status` → `LaporanAreaKotorController@updateStatus` (middleware: `auth:sanctum`, `role:supervisor`)
    - _Requirements: 6.1, 6.4, 8.1, 8.2_

- [x] 13. Dashboard — DashboardController + Routes
  - [x] 13.1 Buat `DashboardController`
    - Buat file `app/Http/Controllers/DashboardController.php`
    - Method `penugasanHariIni()`: query `SELECT COUNT(*) FROM penugasan WHERE tanggal_tugas = TODAY GROUP BY status_penugasan`; kembalikan `{dijadwalkan: N, dikerjakan: N, selesai: N}` — pastikan semua kunci hadir meski nilainya 0
    - Method `laporanAreaKotor()`: query `SELECT COUNT(*) FROM laporan_area_kotor GROUP BY status_tindak_lanjut`; kembalikan `{baru: N, diproses: N, selesai: N}` — pastikan semua kunci hadir meski nilainya 0
    - _Requirements: 9.1, 9.2_

  - [ ]* 13.2 Tulis Feature Test `DashboardTest`
    - Buat file `tests/Feature/DashboardTest.php`
    - **Property 19: Hitungan Dashboard Konsisten dengan Data Database** — buat penugasan dengan berbagai status, pastikan hitungan dashboard persis sama dengan COUNT di database. **Validates: Requirements 9.1, 9.2**
    - Test format respons lengkap (semua kunci status hadir) bahkan saat data kosong
    - Test akses oleh petugas atau manajemen → 403
    - _Requirements: 9.1, 9.2_

  - [x] 13.3 Daftarkan routes Dashboard di `routes/api.php`
    - `GET /api/dashboard/penugasan-hari-ini` → `DashboardController@penugasanHariIni` (middleware: `auth:sanctum`, `role:supervisor`)
    - `GET /api/dashboard/laporan-area-kotor` → `DashboardController@laporanAreaKotor` (middleware: `auth:sanctum`, `role:supervisor`)
    - _Requirements: 9.1, 9.2_

- [x] 14. Rekap — RekapsController + Routes
  - [x] 14.1 Buat `RekapsController`
    - Buat file `app/Http/Controllers/RekapsController.php`
    - Buat private method `validatePeriode(Request $request)`: validasi `dari (required|date)` dan `sampai (required|date|after_or_equal:dari)`; jika `dari > sampai` kembalikan 422 `{"message": "Rentang tanggal tidak valid."}`
    - Method `ringkasan(Request $request)`: panggil `validatePeriode`; query aggregate COUNT penugasan per status dalam rentang `[dari, sampai]` inklusif; kembalikan `{total, selesai, dijadwalkan, dikerjakan}`
    - Method `perArea(Request $request)`: panggil `validatePeriode`; query per area dalam periode: jumlah penugasan selesai, jumlah laporan area kotor, rata-rata waktu penyelesaian (selisih `created_at` penugasan vs `waktu_lapor` laporan yang disetujui)
    - Method `riwayat(Request $request)`: panggil `validatePeriode`; kembalikan daftar `LaporanPekerjaan` yang disetujui (`status_laporan = 'disetujui'`) dalam periode, beserta nama petugas, nama area, dan `waktu_lapor`, **diurutkan `waktu_lapor DESC`**
    - _Requirements: 10.1, 10.2, 10.3, 10.4_

  - [ ]* 14.2 Tulis Feature Test `RekapTest`
    - Buat file `tests/Feature/RekapTest.php`
    - **Property 20: Rekapitulasi Periode Hanya Menghitung Data dalam Rentang Waktu** — buat data di dalam dan di luar periode, pastikan hanya data dalam rentang yang dihitung. **Validates: Requirements 10.1, 10.2**
    - **Property 21: Rentang Tanggal Tidak Valid Selalu Ditolak** — `dari > sampai` → 422 untuk semua endpoint rekap. **Validates: Requirements 10.4**
    - **Property 22: Riwayat Kegiatan Selalu Diurutkan Terbaru** — pastikan item respons `riwayat` diurutkan `waktu_lapor DESC`. **Validates: Requirements 10.3**
    - Test akses oleh supervisor atau petugas → 403
    - _Requirements: 10.1, 10.2, 10.3, 10.4_

  - [x] 14.3 Daftarkan routes Rekap di `routes/api.php`
    - `GET /api/rekap/ringkasan` → `RekapsController@ringkasan` (middleware: `auth:sanctum`, `role:manajemen`)
    - `GET /api/rekap/per-area` → `RekapsController@perArea` (middleware: `auth:sanctum`, `role:manajemen`)
    - `GET /api/rekap/riwayat` → `RekapsController@riwayat` (middleware: `auth:sanctum`, `role:manajemen`)
    - _Requirements: 10.1, 10.2, 10.3_

- [x] 15. Exception Handler — Override untuk JSON Responses
  - [x] 15.1 Override global exception handler di `bootstrap/app.php`
    - Di Laravel 11, exception handling dikonfigurasi via `withExceptions()` di `bootstrap/app.php`
    - Tangani `ValidationException` → 422 JSON `{"message": "...", "errors": {...}}`
    - Tangani `AuthenticationException` → 401 JSON `{"message": "Unauthenticated."}` (override default redirect)
    - Tangani `AuthorizationException` → 403 JSON `{"message": "Akses ditolak."}`
    - Tangani `ModelNotFoundException` → 404 JSON `{"message": "Data tidak ditemukan."}`
    - Tangani `Throwable` (semua exception lainnya) → 500 JSON `{"message": "Terjadi kesalahan pada server."}` tanpa stack trace (pastikan tidak bocor di production via `APP_DEBUG=false`)
    - _Requirements: 11.1, 11.2, 11.3_

  - [ ]* 15.2 Tulis Feature Test untuk error handling JSON
    - **Property 4: RBAC — Peran Tidak Berwenang Selalu Ditolak** — test semua kombinasi (petugas→endpoint supervisor, supervisor→endpoint manajemen, manajemen→endpoint petugas) menghasilkan 403 JSON valid. **Validates: Requirements 2.1, 2.2, 2.3**
    - **Property 23: Semua Respons API Selalu dalam Format JSON** — test endpoint error (401, 403, 404, 422, 500) semua mengembalikan `Content-Type: application/json` dengan body JSON valid. **Validates: Requirements 11.2**
    - Test `ModelNotFoundException` (akses resource ID tidak ada) → 404 JSON (Requirements 11.3)
    - _Requirements: 2.1, 2.2, 2.3, 11.1, 11.2, 11.3_

- [x] 16. Final Checkpoint — Semua Test Lulus
  - Jalankan `php artisan test` dan pastikan seluruh test lulus (AuthTest, AreaTest, PenugasanTest, LaporanPekerjaanTest, VerifikasiTest, LaporanAreaKotorTest, DashboardTest, RekapTest)
  - Jalankan `php artisan migrate:fresh --seed` dan verifikasi seeder berjalan tanpa error
  - Tanya user jika ada pertanyaan sebelum menyatakan implementasi selesai

---

## Notes

- Task bertanda `*` bersifat opsional dan dapat di-skip untuk MVP yang lebih cepat
- Setiap task merujuk ke requirement spesifik untuk keterlacakan
- Property test (bertanda **Property N**) memvalidasi kebenaran universal sesuai design.md
- Checkpoint di task 9 dan 16 memastikan validasi inkremental sebelum lanjut ke modul berikutnya
- Seluruh respons harus JSON — `ForceJsonResponse` middleware memastikan ini di semua kondisi
- Gunakan `php artisan test` (bukan `--watch`) untuk menjalankan test
- Stack trace TIDAK BOLEH muncul di respons API production (`APP_DEBUG=false`)
- File foto disimpan di `storage/app/public/` dan diakses via `Storage::url()` — pastikan `php artisan storage:link` sudah dijalankan

---

## Task Dependency Graph

```json
{
  "waves": [
    { "id": 0, "tasks": ["1.1", "1.2", "1.3", "1.4"] },
    { "id": 1, "tasks": ["2.1", "2.2", "2.3", "2.4", "2.5", "2.6", "2.7"] },
    { "id": 2, "tasks": ["3.1", "3.2", "3.3", "3.4", "3.5", "3.6", "3.7"] },
    { "id": 3, "tasks": ["4.1", "4.2", "5.1"] },
    { "id": 4, "tasks": ["4.3"] },
    { "id": 5, "tasks": ["6.1"] },
    { "id": 6, "tasks": ["6.2", "6.3"] },
    { "id": 7, "tasks": ["7.1"] },
    { "id": 8, "tasks": ["7.2", "7.3"] },
    { "id": 9, "tasks": ["8.1"] },
    { "id": 10, "tasks": ["8.2", "8.3"] },
    { "id": 11, "tasks": ["10.1"] },
    { "id": 12, "tasks": ["10.2", "10.3"] },
    { "id": 13, "tasks": ["11.1"] },
    { "id": 14, "tasks": ["11.2", "11.3"] },
    { "id": 15, "tasks": ["12.1"] },
    { "id": 16, "tasks": ["12.2", "12.3"] },
    { "id": 17, "tasks": ["13.1"] },
    { "id": 18, "tasks": ["13.2", "13.3"] },
    { "id": 19, "tasks": ["14.1"] },
    { "id": 20, "tasks": ["14.2", "14.3"] },
    { "id": 21, "tasks": ["15.1"] },
    { "id": 22, "tasks": ["15.2"] }
  ]
}
```
