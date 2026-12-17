# Implementation Plan: Aplikasi_Web — Sistem Monitoring Pelayanan Kebersihan RS Mesra

## Overview

Implementasi dilaksanakan dalam tiga tahap berurutan sesuai desain:

1. **Tahap 1 — Auth sesi + Layout_Utama**: migration penyelarasan enum, ekstraksi service layer, pembaruan middleware, `AuthSessionController`, layout Blade + komponen anonim, `web.js`, dan `routes/web.php` kerangka.
2. **Tahap 2 — Dasbor tiga peran**: `DashboardService`, tiga controller dasbor web, dan tiga view dasbor.
3. **Tahap 3 — Halaman fitur per peran**: seluruh controller, service, dan view halaman Petugas, Supervisor, dan Manajemen; feature test per peran; PBT untuk seluruh property.

Setiap tahap diakhiri dengan menjalankan ulang seluruh feature test API (`php artisan test --compact tests/Feature`) untuk memastikan tidak ada regresi API.

---

## Tasks

### Stage 1 — Auth Sesi + Layout Utama

- [x] 1. Selaraskan skema database dan siapkan service layer bersama
  - [x] 1.1 Buat migration penyelarasan enum `prioritas` pada tabel `laporan_area_kotor`
    - Gunakan `php artisan make:migration --no-interaction add_darurat_to_laporan_area_kotor_prioritas`
    - Isi `up()` dengan `ALTER TABLE laporan_area_kotor MODIFY prioritas ENUM('rendah','normal','tinggi','darurat') NOT NULL`; `down()` mengembalikan ke tiga nilai
    - Jalankan `php artisan migrate --no-interaction`
    - _Requirements: 11.1, 11.2 — Design: Data Models/Penyelarasan `prioritas`_

  - [x] 1.2 Ekstrak logika `PenugasanService`
    - Buat `app/Services/PenugasanService.php` dengan method: `indexSaya(User, array $filter)`, `store(array $data)`, `update(Penugasan, array $data)`, `destroy(Penugasan)`, `mulai(User, Penugasan, string $qrCodeData)`, `cekSesi(Penugasan)`, `cekQr(Penugasan, string $qrCodeData)`
    - Pindahkan isi logika dari `PenugasanController` (API) ke service; controller API hanya mendelegasikan dengan tanda tangan respons JSON tidak berubah
    - _Requirements: 9.5–9.7, 16.3–16.7, 22.1–22.2 — Design: Service layer_

  - [x] 1.3 Ekstrak logika `LaporanPekerjaanService`
    - Buat `app/Services/LaporanPekerjaanService.php` dengan method: `store(User, Penugasan, array $data, array $files)`, `update(User, LaporanPekerjaan, array $data, array $newFiles, array $deleteIds)`, `destroy(User, LaporanPekerjaan)`
    - Pindahkan dari `LaporanPekerjaanController` (API); pastikan konvensi path `laporan_pekerjaan/{id}/{uuid}.ext` dan DB transaction dipertahankan
    - _Requirements: 10.1–10.8, 22.2, 22.5 — Design: Service layer_

  - [x] 1.4 Ekstrak logika `LaporanAreaKotorService`
    - Buat `app/Services/LaporanAreaKotorService.php` dengan method: `store(User, array $data, $file)`, `assignPetugas(LaporanAreaKotor, int $idPetugas)`, `updateStatus(LaporanAreaKotor, string $status)`, `kirimFotoBersih(User, LaporanAreaKotor, $file)`
    - _Requirements: 11.1–11.6, 19.1–19.5, 22.2 — Design: Service layer_

  - [x] 1.5 Ekstrak logika `LaporanKekuranganService`
    - Buat `app/Services/LaporanKekuranganService.php` dengan method: `store(User, array $data, array $files)`, `updateStatus(LaporanKekurangan, string $status, ?string $catatanRespons)`, `destroy(User, LaporanKekurangan)`
    - _Requirements: 12.1–12.6, 19.6, 22.2 — Design: Service layer_

  - [x] 1.6 Ekstrak logika `VerifikasiService`
    - Buat `app/Services/VerifikasiService.php` dengan method: `index()`, `riwayat(array $filter)`, `store(User, LaporanPekerjaan, array $data)`; catatan wajib untuk `minta_revisi`/`ditolak`; tolak laporan `disetujui` (final)
    - _Requirements: 18.1–18.5, 13.2–13.3, 22.2 — Design: Service layer_

  - [x] 1.7 Ekstrak logika `PetugasService`
    - Buat `app/Services/PetugasService.php` dengan method: `index(array $filter)`, `store(array $data)`, `update(User, array $data)`, `toggleStatus(User)`, `resetPassword(User, array $data)`, `destroy(User)`
    - _Requirements: 14.1–14.8, 22.2 — Design: Service layer_

  - [x] 1.8 Ekstrak logika `AreaService`
    - Buat `app/Services/AreaService.php` dengan method: `index(array $filter)`, `store(array $data)`, `update(Area, array $data)`, `generateQr(string $kodeArea): string`, `toggleStatus(Area)`, `qrscanResolve(string $qrCodeData): Area`
    - Format `qr_code_data = AREA-<KODE>-<RANDOM8>` dipertahankan persis
    - _Requirements: 15.1–15.6, 22.2 — Design: Service layer_

  - [x]* 1.9 Jalankan ulang seluruh feature test API setelah ekstraksi service
    - Jalankan `php artisan test --compact tests/Feature --no-interaction`
    - Semua test yang ada harus tetap lulus (tidak ada regresi JSON API)
    - _Requirements: 22.1, 23.3 — Design: Testing Strategy/gate API_

- [x] 2. Perbarui middleware `EnsureRole` dan setup guard web
  - [x] 2.1 Perluas `EnsureRole` dengan cabang JSON vs abort 403
    - Buka `app/Http/Middleware/EnsureRole.php`; tambahkan kondisi: bila request path diawali `api/`, kembalikan JSON `{message: "Akses ditolak."}` 403 (perilaku lama dipertahankan persis); bila bukan `api/*`, panggil `abort(403)` sehingga Laravel merender `resources/views/errors/403.blade.php`
    - _Requirements: 2.4 — Design: Middleware & keamanan_

  - [x] 2.2 Verifikasi konfigurasi guard `web` pada `config/auth.php`
    - Pastikan guard `web` menggunakan provider `users` dengan model `User`; tidak ada perubahan bila sudah benar
    - Pastikan rute bernama `login` ada di `routes/web.php` agar redirect tamu berfungsi (Req 1.4)
    - _Requirements: 1.4, 1.6 — Design: Architecture/Middleware_

  - [x]* 2.3 Tulis property test Property 2 — otorisasi peran ditolak di server tanpa efek tulis
    - Gunakan `php artisan make:test --phpunit --no-interaction WebRoleAccessMatrixTest`
    - Loop ≥100 iterasi: pilih kombinasi (peran login, rute web milik peran lain) secara acak; assert respons 403, assert tidak ada perubahan baris di semua tabel tulis
    - Tag komentar: `Feature: web-frontend-monitoring-kebersihan, Property 2: Otorisasi peran ditolak di server tanpa efek tulis`
    - _Requirements: 2.1–2.4 — Design: Property 2_

- [x] 3. Buat controller autentikasi web dan halaman login
  - [x] 3.1 Buat `AuthSessionController` untuk web
    - Gunakan `php artisan make:class App/Http/Controllers/Web/AuthSessionController --no-interaction`
    - Method `showLoginForm()`: kembalikan view `auth.login`
    - Method `attempt(Request $request)`: validasi email wajib + password wajib; panggil `Auth::guard('web')->attempt(['email'=>...,'password'=>...,'status_aktif'=>true])`; bila gagal (credential salah atau akun nonaktif), redirect balik dengan `withErrors` dan `withInput(['email'])`; bila berhasil, redirect ke rute dasbor sesuai `Auth::user()->peran` (`petugas.dashboard`, `supervisor.dashboard`, `manajemen.dashboard`)
    - Method `destroy(Request $request)`: panggil `Auth::guard('web')->logout()`, `$request->session()->invalidate()`, `$request->session()->regenerateToken()`, redirect ke `login`
    - _Requirements: 1.1–1.7 — Design: Route map publik, Components/AuthSessionController_

  - [x] 3.2 Buat view `resources/views/auth/login.blade.php`
    - Extend `layouts.app`; tema netral gelap selaras Aplikasi_Mobile
    - Formulir POST ke rute `login.attempt` dengan `@csrf`, input `email` (nilai `old('email')`), input `password`, tombol submit
    - Tampilkan `@error('email')` dan `@error('password')` di bawah kolom masing-masing
    - _Requirements: 1.2, 1.3, 21.2, 21.4 — Design: Components/auth/login.blade.php_

  - [x]* 3.3 Tulis feature test `WebAuthSessionTest`
    - Gunakan `php artisan make:test --phpunit --no-interaction WebAuthSessionTest`
    - Test: login valid tiap peran (3 kasus) → redirect ke rute dasbor benar; kredensial salah → kembali form + error + old email, tanpa sesi; akun nonaktif → ditolak tanpa sesi; logout → sesi berakhir; tamu GET halaman terlindungi → 302 ke `login`; POST tanpa CSRF → 419 tanpa data tersimpan
    - _Requirements: 1.1–1.7 — Design: Testing Strategy tahap 1_

  - [x]* 3.4 Tulis property test Property 1 — tamu selalu dialihkan ke `login`
    - Tambahkan method ke `WebAuthSessionTest` atau test terpisah
    - Loop ≥100 iterasi: pilih rute web terlindungi secara acak (dari daftar route map); kirim GET tanpa sesi; assert `Location` header menuju rute `login`, assert isi halaman tidak terrender
    - Tag: `Feature: web-frontend-monitoring-kebersihan, Property 1: Tamu selalu dialihkan ke Halaman_Login`
    - _Requirements: 1.4, 1.6 — Design: Property 1_

  - [x]* 3.5 Tulis property test Property 10 — logout mengakhiri sesi secara permanen
    - Loop ≥100 iterasi: login, logout, lalu kirim GET ke rute terlindungi; assert redirect ke `login`
    - Tag: `Feature: web-frontend-monitoring-kebersihan, Property 10: Logout mengakhiri sesi secara permanen`
    - _Requirements: 1.5 — Design: Property 10_

- [x] 4. Buat Layout_Utama dan komponen Blade anonim
  - [x] 4.1 Buat layout dasar `resources/views/layouts/app.blade.php`
    - Kerangka HTML lengkap: `<!DOCTYPE html>`, `<head>` dengan tag viewport, `<link>` Google Fonts Inter, `@vite(['resources/css/app.css','resources/js/web.js'])`, `@stack('scripts')`, dan `@yield('content')`
    - _Requirements: 3.5, 5.1, 23.2 — Design: Struktur berkas frontend_

  - [x] 4.2 Buat `resources/views/layouts/shell.blade.php` (Layout_Utama)
    - Extend `layouts.app`; `<body class="theme-{{ auth()->user()->peran }}">` (Req 3.1)
    - Sidebar `#sidebar` dengan `#sidebar-icon`, `#sidebar-role-label`, `nav #sidebar-nav` berisi item menu per peran (gunakan `request()->routeIs(...)` untuk kelas `.active` pada Req 3.3), footer dengan `#user-avatar` (inisial dua kata pertama nama), `#user-name`, `#user-email`, tombol `#logout-btn` (form POST ke rute `logout` dengan `@csrf`) (Req 3.2)
    - Overlay `#sidebar-overlay` + tombol hamburger `#sidebar-toggle` dengan kelas `lg:hidden` (Req 3.4)
    - Topbar `#topbar` dengan `#page-title`, `#topbar-role-badge`, `#sidebar-toggle`
    - `<main>` merender `@yield('content')`; muat `<x-flash-toast/>` bila ada session flash
    - Menu navigasi per peran sesuai tabel desain (Petugas 6 item, Supervisor 10 item, Manajemen 4 item)
    - _Requirements: 3.1–3.5 — Design: Layout_Utama_

  - [x] 4.3 Buat komponen `resources/views/components/stat-card.blade.php`
    - Props: `icon`, `label`, `value`; gunakan kelas `.stat-card`, `.stat-card-accent`; cetak `{{ $value }}` sebagai angka (termasuk `0`)
    - _Requirements: 4.4, 6.1 — Design: Inventaris komponen_

  - [x] 4.4 Buat komponen `resources/views/components/status-pill.blade.php`
    - Props: `status`, `type` (opsional, untuk membedakan enum); map nilai enum ke label Indonesia + kelas warna; label dan warna konsisten untuk nilai yang sama di seluruh tabel dan halaman
    - _Requirements: 4.2 — Design: Inventaris komponen_

  - [x] 4.5 Buat komponen `resources/views/components/flash-toast.blade.php`
    - Render `session('flash_success')` sebagai `.toast.toast-success` dan `session('flash_error')` sebagai `.toast.toast-error`; `web.js` menyembunyikan otomatis
    - _Requirements: 21.1, 21.3 — Design: Inventaris komponen_

  - [x] 4.6 Buat komponen `resources/views/components/empty-state.blade.php`
    - Props: `message`; gunakan kelas `.empty-state`
    - _Requirements: 6.3, 11.3, 12.3 — Design: Inventaris komponen_

  - [x] 4.7 Buat komponen `resources/views/components/form-field.blade.php`
    - Props: `name`, `label`, `type` (default `text`), `required` (default false), `accept`, `min`, `max`, `value`; render label `.form-label`, input `.form-input`/`.form-select`, pesan `@error($name)`, dan `old($name, $value)`
    - _Requirements: 5.3, 21.2, 21.4 — Design: Inventaris komponen_

  - [x] 4.8 Buat komponen `resources/views/components/table-card.blade.php`
    - Props: `title` (opsional); wrapper `.section-card` + div `overflow-x-auto` + tabel `.data-table`; slot untuk baris tabel
    - _Requirements: 5.2 — Design: Inventaris komponen_

  - [x] 4.9 Buat komponen `resources/views/components/filter-bar.blade.php`
    - Props: slot untuk field filter GET; wrapper `.section-card` dengan form method GET; submit otomatis atau tombol filter
    - _Requirements: 9.2, 16.2, 20.2 — Design: Inventaris komponen_

  - [x] 4.10 Buat komponen `resources/views/components/photo-grid.blade.php`
    - Props: `photos` (koleksi/array path); grid Tailwind, `object-cover`, setiap foto adalah `<a href="{{ Storage::disk('public')->url($path) }}" target="_blank"><img></a>`
    - _Requirements: 5.4, 10.4 — Design: Inventaris komponen_

  - [x] 4.11 Buat komponen `resources/views/components/confirm-submit.blade.php`
    - Props: `action`, `method` (default `POST`), `label`, `confirm-message`, `class`; render form dengan `@csrf`, `@method($method)`, tombol dengan atribut data untuk dialog konfirmasi via `web.js`
    - _Requirements: 12.4, 14.8, 16.7, 10.6 — Design: Inventaris komponen_

  - [x] 4.12 Buat komponen `resources/views/components/qr-code.blade.php`
    - Props: `qrCodeData`, `areaName`; render gambar QR (gunakan `chillerlan/php-qrcode` bila tersedia, fallback teks besar); tombol unduh (rute `supervisor.area.show?unduh=1`) dan tombol cetak (`window.print()`)
    - _Requirements: 15.5 — Design: Render QR Code_

  - [x] 4.13 Buat komponen `resources/views/components/calendar-month.blade.php`
    - Props: `penugasans` (koleksi), `bulan`, `tahun`, `petugasList`, `petugasId`; grid Tailwind `grid-cols-7`; setiap penugasan dirender sebagai `<x-status-pill>` ringkas yang merupakan tautan ke `supervisor.penugasan.show`; header dengan tombol ‹/› bulan (`?bulan=&tahun=`) dan pintasan ke `supervisor.penugasan.create`
    - _Requirements: 17.1–17.5 — Design: Inventaris komponen_

  - [x] 4.14 Buat halaman error Blade: `resources/views/errors/403.blade.php`, `404.blade.php`, `419.blade.php`, `500.blade.php`
    - Masing-masing extend `layouts.app`; tema netral; pesan singkat per kode error
    - _Requirements: 1.7, 2.4 — Design: Error Handling_

- [x] 5. Buat `resources/js/web.js` dan daftarkan ke Vite
  - [x] 5.1 Tulis `resources/js/web.js`
    - Toggle sidebar: klik `#sidebar-toggle` menambah/menghapus `-translate-x-full` pada `#sidebar` dan menampilkan/menyembunyikan `#sidebar-overlay`; klik overlay menutup sidebar
    - Dialog konfirmasi hapus: tangkap submit form yang elemen submit-nya memiliki atribut `data-confirm`; tampilkan `confirm()` browser; batalkan submit bila ditolak
    - Auto-hide toast: cari elemen `.toast`, set `setTimeout` 4 detik untuk fade-out/remove
    - _Requirements: 3.4, 14.8, 21.1 — Design: Components/web.js_

  - [x] 5.2 Daftarkan `web.js` pada `vite.config.js` (atau konfirmasi sudah terdaftar)
    - Pastikan `resources/js/web.js` masuk array `input` di `vite.config.js`; jalankan `npm run build` dan pastikan tidak ada error build
    - _Requirements: 23.2 — Design: Perubahan berkas tingkat tinggi_

- [x] 6. Daftarkan rute `routes/web.php` kerangka tahap 1
  - [x] 6.1 Tambahkan rute publik dan auth sesi ke `routes/web.php`
    - Rute `GET /` (redirect sesuai login/peran atau `login`), `GET /login` (bernama `login`), `POST /login` (bernama `login.attempt`), `POST /logout` (bernama `logout`, middleware `auth`)
    - Rute `GET /profil` (bernama `profil.show`, middleware `auth`) → `Web\ProfilController@show` (placeholder; view bisa kosong dulu)
    - Grup `middleware(['auth','role:petugas'])` → prefiks `/petugas` → rute `GET /petugas` bernama `petugas.dashboard` (placeholder DashboardController)
    - Grup `middleware(['auth','role:supervisor'])` → `GET /supervisor` bernama `supervisor.dashboard` (placeholder)
    - Grup `middleware(['auth','role:manajemen'])` → `GET /manajemen` bernama `manajemen.dashboard` (placeholder)
    - _Requirements: 1.1–1.7, 2.1–2.4, 22.1 — Design: Route map_

- [x] 7. Checkpoint Tahap 1 — jalankan ulang seluruh feature test API
  - Jalankan `php artisan test --compact tests/Feature --no-interaction`
  - Semua test yang ada harus lulus; perbaiki dulu bila ada regresi sebelum lanjut ke Tahap 2

---

### Stage 2 — Dasbor Tiga Peran

- [x] 8. Buat `DashboardService` dengan agregasi tiga peran
  - [x] 8.1 Buat `app/Services/DashboardService.php`
    - Method `petugasDashboard(User): array` — agregasi terbatas `id_petugas = user->id` dan `tanggal_tugas = today()`: hitung per Status_Penugasan, per Status_Laporan, ambil koleksi `tugasHariIni` eager-load `area`
    - Method `penugasanHariIni(): array` — jumlah per Status_Penugasan + total (hari ini, semua petugas)
    - Method `laporanAreaKotor(): array` — jumlah per Status_Tindak_Lanjut + total
    - Method `menungguVerifikasi(): int` — jumlah Laporan_Pekerjaan status `menunggu`
    - Method `manajemenDashboard(): array` — petugas aktif + total, penugasan hari ini per status + belum selesai, laporan menunggu, area kotor per status
    - Pastikan logika agregasi identik dengan endpoint `/api/dashboard/*` yang ada
    - _Requirements: 6.1–6.4, 7.1–7.4, 8.1–8.4 — Design: Data Models payload dasbor_

  - [x]* 8.2 Tulis property test Property 4 — kartu statistik selalu dirender dengan agregasi konsisten backend (termasuk nol)
    - Gunakan `php artisan make:test --phpunit --no-interaction WebDashboardPropertyTest`
    - Loop ≥100 iterasi: buat dataset acak (jumlah penugasan/laporan/status acak via factory); bandingkan output `DashboardService` dengan keluaran JSON endpoint `/api/dashboard/*` untuk dataset yang sama; assert semua nilai identik; assert kartu bernilai 0 bila dataset kosong
    - Tag: `Feature: web-frontend-monitoring-kebersihan, Property 4: Kartu statistik selalu dirender dengan agregasi konsisten backend (termasuk nol)`
    - _Requirements: 4.4, 6.1, 7.1–7.4, 8.1–8.4 — Design: Property 4_

- [x] 9. Buat controller dan view dasbor Petugas
  - [x] 9.1 Buat `app/Http/Controllers/Web/DashboardController.php` method `petugas()`
    - Panggil `DashboardService::petugasDashboard(auth()->user())`; kembalikan view `web.petugas.dashboard` dengan payload
    - _Requirements: 6.1–6.4 — Design: Components/DashboardController_

  - [x] 9.2 Buat `resources/views/web/petugas/dashboard.blade.php`
    - Extend `layouts.shell`; gunakan `<x-stat-card>` untuk setiap Kartu_Statistik per Status_Penugasan dan per Status_Laporan; daftar `tugasHariIni` dengan Status_Penugasan dan tautan ke `petugas.tugas.show`; `<x-empty-state>` bila daftar kosong
    - _Requirements: 6.1–6.4, 4.4 — Design: Data Models payload dasbor_

  - [x]* 9.3 Tulis feature test `WebDashboardPetugasTest`
    - Gunakan `php artisan make:test --phpunit --no-interaction WebDashboardPetugasTest`
    - Test: kartu per status dirender angka 0 pada DB kosong; nilai kartu sesuai factory; daftar tugas hari ini tampil; tautan ke detail; empty state; petugas lain tidak tampil data miliknya
    - _Requirements: 6.1–6.4 — Design: Testing Strategy tahap 2_

- [x] 10. Buat controller dan view dasbor Supervisor
  - [x] 10.1 Tambahkan method `supervisor()` ke `DashboardController`
    - Panggil `DashboardService::penugasanHariIni()`, `DashboardService::laporanAreaKotor()`, `DashboardService::menungguVerifikasi()`; kembalikan view `web.supervisor.dashboard`
    - _Requirements: 7.1–7.4 — Design: Components/DashboardController_

  - [x] 10.2 Buat `resources/views/web/supervisor/dashboard.blade.php`
    - `<x-stat-card>` untuk penugasan per status (+ total), area kotor per status (+ total), `menungguVerifikasi` dengan tautan ke `supervisor.verifikasi.index`
    - _Requirements: 7.1–7.4, 4.4 — Design: Data Models payload dasbor_

  - [x]* 10.3 Tulis feature test `WebDashboardSupervisorTest`
    - Kartu bernilai 0 pada DB kosong; nilai agregat identik dengan endpoint API pada dataset factory; tautan ke verifikasi ada
    - _Requirements: 7.1–7.4 — Design: Testing Strategy tahap 2_

- [x] 11. Buat controller dan view dasbor Manajemen
  - [x] 11.1 Tambahkan method `manajemen()` ke `DashboardController`
    - Panggil `DashboardService::manajemenDashboard()`; kembalikan view `web.manajemen.dashboard`
    - _Requirements: 8.1–8.4 — Design: Components/DashboardController_

  - [x] 11.2 Buat `resources/views/web/manajemen/dashboard.blade.php`
    - `<x-stat-card>` untuk petugas aktif/total, penugasan per status + belum selesai, laporan menunggu, area kotor per status
    - _Requirements: 8.1–8.4, 4.4 — Design: Data Models payload dasbor_

  - [x]* 11.3 Tulis feature test `WebDashboardManajemenTest`
    - Kartu bernilai 0 pada DB kosong; nilai agregat identik dengan endpoint API; petugas aktif vs total dihitung benar
    - _Requirements: 8.1–8.4 — Design: Testing Strategy tahap 2_

- [x] 12. Tambahkan rute dasbor ke `routes/web.php` dan perbarui redirect `/`
  - [x] 12.1 Daftarkan rute dasbor tiga peran dan perbarui redirect root
    - Hubungkan `petugas.dashboard` → `DashboardController@petugas`, `supervisor.dashboard` → `DashboardController@supervisor`, `manajemen.dashboard` → `DashboardController@manajemen`
    - Perbarui rute `GET /` agar redirect ke `petugas.dashboard`, `supervisor.dashboard`, atau `manajemen.dashboard` sesuai peran login (atau ke `login` bila tamu)
    - _Requirements: 1.1, 22.1 — Design: Route map_

- [x] 13. Checkpoint Tahap 2 — jalankan ulang seluruh feature test API
  - Jalankan `php artisan test --compact tests/Feature --no-interaction`
  - Semua test harus lulus; perbaiki dulu sebelum lanjut ke Tahap 3

---

### Stage 3A — Halaman Fitur Petugas

- [ ] 14. Implementasikan halaman tugas Petugas
  - [x] 14.1 Buat `Web/PetugasTugasController` (index, show, mulai)
    - Gunakan `php artisan make:class App/Http/Controllers/Web/PetugasTugasController --no-interaction`
    - `index`: panggil `PenugasanService::indexSaya(user, filter)`; eager-load `area`; kembalikan `web.petugas.tugas.index`
    - `show`: cek `penugasan->id_petugas === auth()->id()` atau abort 403; eager-load `area`, `laporanPekerjaan.foto`, `laporanPekerjaan.verifikasi.supervisor`; kembalikan `web.petugas.tugas.show`
    - `mulai`: panggil `PenugasanService::mulai(user, penugasan, $request->qr_code_data)`; redirect balik dengan flash
    - _Requirements: 9.1–9.7 — Design: Route map petugas_

  - [x] 14.2 Buat `resources/views/web/petugas/tugas/index.blade.php`
    - `<x-filter-bar>` untuk filter Status_Penugasan dan pencarian nama Area; `<x-table-card>` dengan baris penugasan, `<x-status-pill>`, tautan ke `petugas.tugas.show`; `<x-empty-state>` bila kosong
    - _Requirements: 9.1–9.2, 5.2 — Design: Data Models payload_

  - [x] 14.3 Buat `resources/views/web/petugas/tugas/show.blade.php`
    - Detail penugasan (nama area, kode, tanggal, jam, instruksi, status); form input QR + POST ke `petugas.tugas.mulai` untuk status `dijadwalkan`; daftar laporan terkait dengan status + catatan verifikasi; form kirim laporan dan kirim ulang (via controller laporan); `<x-photo-grid>` untuk foto
    - _Requirements: 9.3–9.7, 10.4 — Design: Data Models payload_

- [x] 15. Implementasikan halaman laporan pekerjaan Petugas
  - [x] 15.1 Buat `Web/PetugasLaporanPekerjaanController` (store, update, destroy)
    - `store`: validasi request (foto wajib, mime, max 5 MB, penugasan `dikerjakan`); panggil `LaporanPekerjaanService::store`; redirect ke `petugas.tugas.show` + flash
    - `update`: panggil `LaporanPekerjaanService::update`; redirect balik + flash
    - `destroy`: panggil `LaporanPekerjaanService::destroy`; redirect ke `petugas.tugas.index` + flash
    - _Requirements: 10.1–10.8 — Design: Service layer_

  - [ ]* 15.2 Tulis feature test `WebPetugasLaporanTest`
    - Submit valid → laporan tersimpan status `menunggu`, penugasan jadi `selesai`, foto di disk; submit tanpa foto → error validasi; berkas buruk → error validasi; revisi: catatan + tambah/hapus foto, minimal 1 foto; hapus laporan menghapus berkas + status penugasan kembali `dijadwalkan`; Penugasan bukan miliknya → 403
    - _Requirements: 10.1–10.8 — Design: Testing Strategy 3a_

  - [ ]* 15.3 Tulis property test Property 6 — round-trip tulis web ↔ API dengan konvensi berkas foto
    - Loop ≥100 iterasi: submit formulir valid; assert baris tersimpan di tabel; assert berkas ada di path `laporan_pekerjaan/{id}/{uuid}.ext`; assert data terlihat via endpoint `/api`; hapus → berkas terhapus
    - Tag: `Feature: web-frontend-monitoring-kebersihan, Property 6: Round-trip tulis web ↔ API dengan konvensi berkas foto`
    - _Requirements: 10.1, 10.6, 22.3, 22.5 — Design: Property 6_

- [x] 16. Implementasikan halaman laporan area kotor Petugas
  - [x] 16.1 Buat `Web/PetugasAreaKotorController` (index, create, store, bersih)
    - `index`: query laporan yang dibuat sendiri atau ditugaskan kepadanya; eager-load `area`; view `web.petugas.area-kotor.index`
    - `create`: kembalikan view `web.petugas.area-kotor.create` dengan daftar Area aktif
    - `store`: panggil `LaporanAreaKotorService::store`; redirect balik + flash
    - `bersih`: panggil `LaporanAreaKotorService::kirimFotoBersih`; redirect balik + flash
    - _Requirements: 11.1–11.6 — Design: Route map petugas_

  - [x] 16.2 Buat view `resources/views/web/petugas/area-kotor/index.blade.php` dan `create.blade.php`
    - `index`: `<x-table-card>` dengan foto, `<x-status-pill>` prioritas dan status, form upload foto bersih untuk laporan ditugaskan; `<x-empty-state>`
    - `create`: formulir dengan dropdown Area aktif, `<x-form-field>` deskripsi, dropdown Prioritas (empat nilai termasuk `darurat`), input foto `accept="image/jpeg,image/png,image/webp"`
    - _Requirements: 11.1–11.6, 5.2 — Design: Components_

- [x] 17. Implementasikan halaman laporan kekurangan Petugas
  - [x] 17.1 Buat `Web/PetugasKekuranganController` (index, create, store, destroy)
    - `index`: query `id_petugas = auth()->id()`, diurutkan `created_at desc`; view `web.petugas.kekurangan.index`
    - `create`: view `web.petugas.kekurangan.create`
    - `store`: panggil `LaporanKekuranganService::store`; redirect balik + flash
    - `destroy`: panggil `LaporanKekuranganService::destroy`; redirect ke index + flash
    - _Requirements: 12.1–12.6 — Design: Route map petugas_

  - [x] 17.2 Buat view `resources/views/web/petugas/kekurangan/index.blade.php` dan `create.blade.php`
    - `index`: tabel dengan Status_Kekurangan + `<x-confirm-submit>` hapus; `<x-empty-state>`
    - `create`: `<x-form-field>` untuk nama item, jumlah (min=1 max=9999), satuan, catatan opsional; input foto multiple max 3
    - _Requirements: 12.1–12.6, 21.4 — Design: Components_

- [x] 18. Implementasikan halaman riwayat laporan Petugas
  - [x] 18.1 Buat `Web/PetugasRiwayatController` (index) dan view
    - Query Laporan_Pekerjaan `id_petugas = auth()->id()` diurutkan `waktu_lapor desc`; eager-load `foto`, `penugasan.area`, `verifikasi`; view `web.petugas.riwayat.index`
    - View: `<x-table-card>` dengan Status_Laporan, catatan verifikasi terkini, `<x-photo-grid>`
    - _Requirements: 13.1 — Design: Route map petugas_

- [x] 19. Tambahkan rute lengkap Petugas ke `routes/web.php`
  - [x] 19.1 Daftarkan semua rute petugas sesuai route map desain
    - Tambahkan seluruh rute grup `role:petugas`: tugas index/show/mulai, laporan store/update/destroy, area-kotor index/create/store/foto-bersih, kekurangan index/create/store/destroy, riwayat index
    - _Requirements: 9–13, 22.1 — Design: Route map petugas_

  - [ ]* 19.2 Tulis feature test `WebPetugasTugasTest`
    - Daftar hanya milik sendiri; filter status + pencarian area; detail tampil; 403 Penugasan milik lain; mulai kerja valid/QR salah/sebelum sesi/status sudah `dikerjakan`
    - _Requirements: 9.1–9.7 — Design: Testing Strategy 3a_

  - [ ]* 19.3 Tulis feature test `WebPetugasAreaKotorTest`
    - Buat laporan valid; validasi deskripsi/foto/prioritas; foto bersih oleh petugas ditugaskan; 403 unggah bukan oleh petugas ditugaskan
    - _Requirements: 11.1–11.6 — Design: Testing Strategy 3a_

  - [ ]* 19.4 Tulis feature test `WebPetugasKekuranganTest`
    - Buat laporan valid; validasi jumlah/foto >3/berkas buruk; hapus status `baru`; tolak hapus status `diproses`/`selesai`; 403 hapus bukan milik sendiri
    - _Requirements: 12.1–12.6 — Design: Testing Strategy 3a_

  - [ ]* 19.5 Tulis property test Property 3 — scoping data per pengguna/peran pada semua halaman daftar
    - Loop ≥100 iterasi: buat beberapa petugas dengan laporan/penugasan; login sebagai satu petugas; GET halaman daftar tugas, riwayat, kekurangan; assert setiap baris tampil memiliki `id_petugas = auth()->id()`
    - Tag: `Feature: web-frontend-monitoring-kebersihan, Property 3: Scoping data per pengguna/peran pada semua halaman daftar`
    - _Requirements: 6.4, 9.1, 12.3, 13.1 — Design: Property 3_

  - [ ]* 19.6 Tulis property test Property 5 — transisi status valid lengkap, jalur tolak tidak memutasi data
    - Loop ≥100 iterasi: pilih kombinasi status awal dan aksi secara acak; bila prasyarat terpenuhi, assert baris berubah + flash sukses; bila prasyarat gagal, assert baris tidak berubah
    - Tag: `Feature: web-frontend-monitoring-kebersihan, Property 5: Transisi status valid lengkap, jalur tolak tidak memutasi data`
    - _Requirements: 9.5–9.7, 10.1, 10.5, 10.8, 11.4, 11.6, 12.6 — Design: Property 5_

  - [ ]* 19.7 Tulis property test Property 7 — validasi gagal mempertahankan state tanpa menyimpan
    - Loop ≥100 iterasi: kirim input tidak valid (foto kosong, ukuran >5 MB, jumlah 0/>9999, deskripsi <10 karakter, password <8); assert formulir dikembalikan dengan old input + error per kolom; assert tidak ada baris baru di tabel terkait
    - Tag: `Feature: web-frontend-monitoring-kebersihan, Property 7: Validasi gagal mempertahankan state tanpa menyimpan`
    - _Requirements: 10.2, 10.3, 11.2, 12.2 — Design: Property 7_

- [x] 20. Checkpoint Tahap 3A — jalankan ulang seluruh feature test API
  - Jalankan `php artisan test --compact tests/Feature --no-interaction`
  - Semua test harus lulus sebelum lanjut ke halaman Supervisor

---

### Stage 3B — Halaman Fitur Supervisor

- [x] 21. Implementasikan kelola petugas
  - [x] 21.1 Buat `Web/KelolaPetugasController` (index, create, store, edit, update, status, reset, destroy)
    - Semua aksi tulis mendelegasikan ke `PetugasService`; GET index dengan pencarian nama via filter; redirect + flash per aksi
    - _Requirements: 14.1–14.8 — Design: Route map supervisor_

  - [x] 21.2 Buat view `resources/views/web/supervisor/petugas/index.blade.php`, `create.blade.php`, `edit.blade.php`
    - `index`: `<x-table-card>` nama/email/telepon/status_aktif; tombol nonaktifkan/aktifkan (`<x-confirm-submit>` PATCH), reset password, hapus dengan dialog; `<x-filter-bar>` pencarian nama
    - `create`: `<x-form-field>` nama, email, password (min 8)
    - `edit`: form ubah nama/email/telepon + form terpisah reset password dengan konfirmasi
    - _Requirements: 14.1–14.8, 21.2–21.4 — Design: Components_

  - [ ]* 21.3 Tulis feature test `WebSupervisorKelolaPetugasTest`
    - CRUD lengkap; validasi email duplikat + password pendek + konfirmasi beda; toggle status flash benar; hapus dengan dialog konfirmasi; reset password
    - _Requirements: 14.1–14.8 — Design: Testing Strategy 3b_

- [x] 22. Implementasikan kelola area dan QR
  - [x] 22.1 Buat `Web/KelolaAreaController` (index, create, store, show, edit, update, status)

  - [x] 22.2 Buat view `resources/views/web/supervisor/area/index.blade.php`, `create.blade.php`, `show.blade.php`, `edit.blade.php`
    - `index`: tabel kode/nama/jenis/lokasi/status_aktif; pencarian; tombol toggle status
    - `show`: data area + `<x-qr-code>` dengan `qr_code_data`; tombol unduh + cetak
    - `create`/`edit`: `<x-form-field>` kode, nama, jenis, lokasi
    - _Requirements: 15.1–15.6 — Design: Components/x-qr-code_

  - [ ]* 22.3 Tulis feature test `WebSupervisorKelolaAreaTest`
    - CRUD; QR unik di-generate saat buat; validasi nama/kode duplikat; toggle status; area nonaktif tidak muncul di dropdown Penugasan baru
    - _Requirements: 15.1–15.6 — Design: Testing Strategy 3b_

- [x] 23. Implementasikan kelola penugasan
  - [x] 23.1 Buat `Web/KelolaPenugasanController` (index, create, store, show, update, destroy)

  - [x] 23.2 Buat view `resources/views/web/supervisor/penugasan/index.blade.php`, `create.blade.php`, `show.blade.php`
    - `index`: `<x-filter-bar>` status + tanggal; tabel nama petugas/area/tanggal/jam/status; `<x-confirm-submit>` hapus
    - `create`: dropdown Petugas + dropdown Area aktif, input tanggal/jam mulai/jam selesai/instruksi
    - `show`: detail + tombol ubah jam rencana (hanya untuk `dijadwalkan`)
    - _Requirements: 16.1–16.7, 21.4 — Design: Data Models payload_

  - [ ]* 23.3 Tulis feature test `WebSupervisorPenugasanTest`
    - CRUD; filter status/tanggal; validasi duplikat petugas-area-tanggal-jam; tolak ubah/hapus `dikerjakan`/`selesai`; hapus dengan dialog
    - _Requirements: 16.1–16.7 — Design: Testing Strategy 3b_

- [x] 24. Implementasikan penjadwalan bulanan (kalender)
  - [x] 24.1 Buat `Web/JadwalController` (index) dan view
    - Query Penugasan bulan + tahun dari query string; filter opsional `petugas`; eager-load `petugas`, `area`; kirim ke view `web.supervisor.jadwal.index`
    - View: `<x-calendar-month>` + dropdown filter petugas + tombol ‹/› bulan; pintasan ke `supervisor.penugasan.create`
    - Navigasi bulan HANYA membaca Penugasan, tidak membuat data jadwal baru
    - _Requirements: 17.1–17.5 — Design: Components/x-calendar-month_

  - [ ]* 24.2 Tulis feature test `WebSupervisorJadwalTest`
    - Default bulan berjalan; filter petugas menyaring baris; navigasi bulan tidak membuat data baru; klik penugasan → rute detail; pintasan create ada
    - _Requirements: 17.1–17.5 — Design: Testing Strategy 3b_

- [x] 25. Implementasikan verifikasi laporan pekerjaan
  - [x] 25.1 Buat `Web/VerifikasiWebController` (index, store, riwayat)

  - [x] 25.2 Buat view `resources/views/web/supervisor/verifikasi/index.blade.php` dan `riwayat.blade.php`
    - `index`: daftar laporan menunggu; `<x-photo-grid>`; penanda terlambat; form keputusan (dropdown `disetujui`/`minta_revisi`/`ditolak` + textarea catatan + submit); laporan `disetujui` (final) tanpa kontrol keputusan
    - `riwayat`: `<x-filter-bar>` tanggal/bulan-tahun; tabel Status_Verifikasi/catatan/nama petugas/timestamp
    - _Requirements: 18.1–18.5, 13.2–13.3 — Design: Components_

  - [ ]* 25.3 Tulis feature test `WebSupervisorVerifikasiTest`
    - Tiga keputusan verifikasi; catatan wajib untuk `minta_revisi`/`ditolak`; tolak laporan sudah `disetujui`; penanda terlambat dirender; riwayat default hari ini + filter tanggal/bulan
    - _Requirements: 18.1–18.5, 13.2–13.3 — Design: Testing Strategy 3b_

- [x] 26. Implementasikan monitoring area kotor dan kekurangan supervisor
  - [x] 26.1 Buat `Web/MonitoringSupervisorController` (areaKotorIndex, assign, updateStatusAreaKotor, areaKotorCreate, areaKotorStore)

  - [x] 26.2 Buat `Web/MonitoringKekuranganController` (index, updateStatus)

  - [x] 26.3 Buat view `resources/views/web/supervisor/area-kotor/index.blade.php`, `create.blade.php`, dan `resources/views/web/supervisor/kekurangan/index.blade.php`
    - `area-kotor/index`: tabel dengan nama area/pelapor/petugas ditugaskan/prioritas/status; form assign petugas; tombol ubah status; `<x-photo-grid>`
    - `area-kotor/create`: formulir supervisor (sama dengan petugas + opsional assign petugas)
    - `kekurangan/index`: `<x-filter-bar>` status; tabel; form ubah status + catatan respons
    - _Requirements: 19.1–19.6, 11.1 — Design: Components_

  - [ ]* 26.4 Tulis feature test `WebSupervisorMonitoringTest`
    - Semua laporan area kotor tampil; assign petugas valid + validasi bukan petugas; transisi status valid/invalid; monitoring kekurangan + filter + update status + catatan; create area kotor supervisor dengan assign
    - _Requirements: 19.1–19.6, 11.1–11.2 — Design: Testing Strategy 3b_

- [x] 27. Tambahkan rute lengkap Supervisor ke `routes/web.php`
  - [x] 27.1 Daftarkan semua rute grup `role:supervisor` sesuai route map desain
    - Petugas CRUD + toggle + reset + hapus; area CRUD + status; penugasan CRUD; jadwal index; verifikasi index + store + riwayat; area kotor index/create/store/assign/status; kekurangan index + status
    - _Requirements: 14–19, 22.1 — Design: Route map supervisor_

- [x] 28. Checkpoint Tahap 3B — jalankan ulang seluruh feature test API
  - Jalankan `php artisan test --compact tests/Feature --no-interaction`
  - Semua test harus lulus sebelum lanjut ke halaman Manajemen

---

### Stage 3C — Halaman Fitur Manajemen

- [x] 29. Buat `RekapService` dan halaman manajemen
  - [x] 29.1 Buat `app/Services/RekapService.php`

  - [x] 29.2 Buat `Web/ManajemenController` (monitoring, statistik, rekap)

  - [x] 29.3 Buat view `resources/views/web/manajemen/monitoring/index.blade.php`

  - [x] 29.4 Buat view `resources/views/web/manajemen/statistik/index.blade.php`

  - [x] 29.5 Buat view `resources/views/web/manajemen/rekap/index.blade.php`

  - [ ]* 29.6 Tulis feature test `WebManajemenMonitoringTest`
    - Default 30 hari; filter status; filter periode; periode invalid ditolak tanpa kueri; top-5 area; empty state
    - _Requirements: 20.1–20.2, 20.6 — Design: Testing Strategy 3c_

  - [ ]* 29.7 Tulis feature test `WebManajemenStatistikTest`
    - Satu baris per petugas termasuk nonaktif; persentase 1 desimal; filter periode; periode invalid ditolak
    - _Requirements: 20.3, 20.6 — Design: Testing Strategy 3c_

  - [ ]* 29.8 Tulis feature test `WebManajemenRekapTest`
    - Kartu bernilai 0 bila kosong; tabel per area; filter petugas membatasi semua nilai; riwayat hanya `disetujui`; periode invalid ditolak
    - _Requirements: 20.4–20.6 — Design: Testing Strategy 3c_

- [x] 30. Tambahkan rute manajemen, profil, dan selesaikan `routes/web.php`
  - [x] 30.1 Daftarkan rute manajemen dan profil
    - Grup `role:manajemen`: `monitoring.index`, `statistik.index`, `rekap.index`
    - Pastikan `profil.show` → `Web\ProfilController@show` (implementasi lengkap: tampilkan nama, email, peran, telepon, status_aktif hanya-baca)
    - _Requirements: 13.4, 20.1–20.6, 22.1 — Design: Route map_

---

### Stage 3D — Tes Lintas Peran dan Properti Sisa

- [x] 31. Tulis tes lintas peran dan property yang tersisa
  - [ ]* 31.1 Tulis feature test `WebRoleAccessMatrixTest` (RBAC lintas peran + menu)
    - Matriks peran × rute: petugas coba GET rute supervisor/manajemen → 403; supervisor coba petugas/manajemen → 403; manajemen coba petugas/supervisor → 403; masing-masing GET rute milik sendiri → 200; assert menu hanya memuat item rute peran sendiri
    - _Requirements: 2.1–2.4 — Design: Testing Strategy/RBAC lintas, Property 2_

  - [ ]* 31.2 Tulis feature test `WebProfilTest`
    - Login tiga peran; GET `profil.show`; assert nama/email/peran/telepon/status_aktif dirender; assert tidak ada kontrol ubah data
    - _Requirements: 13.4 — Design: Testing Strategy_

  - [ ]* 31.3 Tulis property test Property 8 — halaman baca tidak mengubah data
    - Loop ≥100 iterasi: pilih GET halaman acak (dasbor, daftar, detail, kalender, monitoring, statistik, rekap, profil, riwayat); catat jumlah baris semua tabel tulis sebelum; GET; assert jumlah baris tidak berubah
    - Tag: `Feature: web-frontend-monitoring-kebersihan, Property 8: Halaman baca tidak mengubah data`
    - _Requirements: 17.3, 22.4 — Design: Property 8_

  - [ ]* 31.4 Tulis property test Property 9 — komponen status dan tema konsisten lintas halaman
    - Loop ≥100 iterasi: login tiga peran; GET halaman random; assert elemen `body` memuat kelas `theme-{peran}` yang sesuai; assert nilai enum yang sama menghasilkan label + kelas warna yang sama pada `x-status-pill`
    - Tag: `Feature: web-frontend-monitoring-kebersihan, Property 9: Komponen status dan tema konsisten lintas halaman`
    - _Requirements: 3.1, 4.1, 4.2 — Design: Property 9_

- [x] 32. Checkpoint akhir dan verifikasi build
  - [x] 32.1 Jalankan ulang seluruh feature test (web + API)

  - [x] 32.2 Jalankan `npm run build` dan verifikasi tidak ada error Vite
    - Build sukses: 4 modules transformed, tidak ada error Vite manifest.

  - [x] 32.3 Verifikasi `app.blade.php` SPA lama hanya melakukan redirect
    - Dikonfirmasi: `app.blade.php` hanya melakukan redirect ke `login`/`dashboard`, tidak merender SPA, file dipertahankan.

  - [x] 32.4 Format seluruh file PHP yang diubah dengan Pint
    - `vendor/bin/pint --dirty --format agent` → result: passed (tidak ada perubahan diperlukan).

---

## Notes

- Sub-task dengan postfix `*` bersifat opsional (test) dan tidak akan diimplementasikan secara otomatis.
- Tahap harus dikerjakan secara berurutan: Tahap 1 → Tahap 2 → Tahap 3A → Tahap 3B → Tahap 3C → 3D. Setiap tahap diakhiri checkpoint `php artisan test --compact tests/Feature`.
- Setiap file PHP baru atau yang diubah wajib diformat dengan `vendor/bin/pint --dirty --format agent`.
- Controller web dibuat manual via `php artisan make:class` (namespace `App\Http\Controllers\Web`), bukan `make:controller`, agar struktur direktori sesuai desain.
- QR code memerlukan persetujuan dependensi `chillerlan/php-qrcode`; bila tidak disetujui, gunakan fallback teks + cetak manual sesuai Design Decisions #4.
- Property test menggunakan loop PHPUnit + Faker (≥100 iterasi) tanpa dependensi library PBT baru, sesuai Design Decisions #10.

## Task Dependency Graph

```json
{
  "waves": [
    { "id": 0, "tasks": ["1.1", "1.2", "1.3", "1.4", "1.5", "1.6", "1.7", "1.8"] },
    { "id": 1, "tasks": ["1.9", "2.1", "2.2"] },
    { "id": 2, "tasks": ["2.3", "3.1"] },
    { "id": 3, "tasks": ["3.2", "3.3", "3.4", "3.5"] },
    { "id": 4, "tasks": ["4.1"] },
    { "id": 5, "tasks": ["4.2", "4.3", "4.4", "4.5", "4.6", "4.7", "4.8", "4.9", "4.10", "4.11", "4.12", "4.13", "4.14"] },
    { "id": 6, "tasks": ["5.1"] },
    { "id": 7, "tasks": ["5.2", "6.1"] },
    { "id": 8, "tasks": ["8.1"] },
    { "id": 9, "tasks": ["8.2", "9.1", "10.1", "11.1"] },
    { "id": 10, "tasks": ["9.2", "10.2", "11.2"] },
    { "id": 11, "tasks": ["9.3", "10.3", "11.3", "12.1"] },
    { "id": 12, "tasks": ["14.1", "14.2", "14.3"] },
    { "id": 13, "tasks": ["15.1", "16.1"] },
    { "id": 14, "tasks": ["15.2", "15.3", "16.2", "17.1"] },
    { "id": 15, "tasks": ["17.2", "18.1"] },
    { "id": 16, "tasks": ["19.1"] },
    { "id": 17, "tasks": ["19.2", "19.3", "19.4", "19.5", "19.6", "19.7"] },
    { "id": 18, "tasks": ["21.1", "22.1", "23.1", "24.1", "25.1", "26.1", "26.2"] },
    { "id": 19, "tasks": ["21.2", "22.2", "23.2", "24.2", "25.2", "26.3"] },
    { "id": 20, "tasks": ["21.3", "22.3", "23.3", "25.3", "26.4"] },
    { "id": 21, "tasks": ["27.1"] },
    { "id": 22, "tasks": ["29.1"] },
    { "id": 23, "tasks": ["29.2"] },
    { "id": 24, "tasks": ["29.3", "29.4", "29.5"] },
    { "id": 25, "tasks": ["29.6", "29.7", "29.8", "30.1"] },
    { "id": 26, "tasks": ["31.1", "31.2", "31.3", "31.4"] },
    { "id": 27, "tasks": ["32.1", "32.2", "32.3", "32.4"] }
  ]
}
```
