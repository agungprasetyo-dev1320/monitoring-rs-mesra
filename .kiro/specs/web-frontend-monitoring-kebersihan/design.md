# Design Document: Aplikasi_Web — Sistem Monitoring Pelayanan Kebersihan RS Mesra

## Overview

Aplikasi_Web adalah frontend web server-rendered (Laravel Blade + Tailwind CSS 4) yang menghadirkan seluruh halaman untuk tiga peran (Petugas, Supervisor, Manajemen) di atas backend Laravel yang sudah berjalan. Desain ini menambahkan **lapisan web (session-based)** tanpa mengubah lapisan API yang ada:

- Autentikasi memakai **Sesi_Web** (guard `web`, cookie sesi), bukan token Sanctum. Halaman SPA token-di-localStorage pada `resources/views/app.blade.php` digantikan halaman Blade server-rendered.
- Semua rute baru berada di `routes/web.php`. Tidak ada satu pun rute `/api` yang berubah alamat, metode, atau aturan perannya.
- Baca/tulis data tetap melalui **model Eloquent dan aturan bisnis backend yang sama** dengan API. Untuk mencegah duplikasi logika, aturan bisnis inti diekstrak ke **service class** (`app/Services/*`) yang dipakai bersama oleh controller API dan controller Web.
- Desain visual mempertahankan Aplikasi_Mobile sebagai acuan: Tema_Peran (`theme-petugas` teal, `theme-supervisor` biru, `theme-manajemen` ungu), tipografi Inter, kartu statistik, tabel data, pil status, tombol, dan formulir memakai kelas komponen yang sudah terdefinisi di `resources/css/app.css`.
- Lingkup halaman mengikuti fitur yang benar-benar tersedia di backend. Penjadwalan bulanan adalah **tampilan turunan dari data Penugasan** (tidak ada entitas jadwal baru). Laporan_Kekurangan masuk lingkup karena endpoint backend-nya sudah tersedia.

Pengerjaan bertahap: (1) autentikasi sesi + Layout_Utama, (2) dasbor tiga peran, (3) halaman fitur per peran — setiap tahap diakhiri menjalankan ulang feature test backend untuk API (lihat Testing Strategy).

### Perubahan berkas tingkat tinggi

| Area | Perubahan |
|---|---|
| `routes/web.php` | Rute login/logout, dasbor, dan seluruh halaman fitur per peran |
| `app/Http/Controllers/Web/*` | Controller web baru (namespace `App\Http\Controllers\Web`) |
| `app/Services/*` | Ekstraksi aturan bisnis + agregasi agar dipakai bersama API dan web |
| `app/Http/Middleware/EnsureRole.php` | Cabang render: JSON 403 untuk `api/*`, `abort(403)` untuk web |
| `resources/views/*` | Layout login/app shell, halaman per peran, komponen Blade anonim |
| `resources/js/web.js` | JS minimal (toggle sidebar, konfirmasi dialog, toast flash) |
| `resources/views/app.blade.php` | Shell SPA token lama diganti menjadi redirect ke `/login` (berkas tetap ada) |
| `database/migrations/*` | Hanya penyelarasan enum `prioritas` (tambah `darurat`) — tidak ada tabel/kolom lain |
| `tests/Feature/*` | Feature test web baru per tahap |

---

## Architecture

### Arsitektur tingkat tinggi

```mermaid
flowchart LR
    subgraph Klien["Peramban Pengguna"]
        B1["Petugas (teal)"]
        B2["Supervisor (biru)"]
        B3["Manajemen (ungu)"]
    end

    subgraph Web["Laravel Web Layer (routes/web.php)"]
        W1["Middleware web: EncryptCookies, StartSession, VerifyCsrfToken, auth (guard sesi), EnsureRole"]
        W2["Controllers Web\nApp\\Http\\Controllers\\Web\\*"]
        W3["Blade Layout & Komponen\nresources/views/**"]
    end

    subgraph Shared["Logika Bersama"]
        S1["Service Layer\nApp\\Services\\*"]
        S2["Model Eloquent\nUser, Area, Penugasan, Laporan*, Foto*, Verifikasi*"]
        S3["Storage disk public\nstorage/app/public/**"]
    end

    subgraph API["Laravel API Layer (routes/api.php — TIDAK berubah)"]
        A1["auth:sanctum + ForceJsonResponse + EnsureRole"]
        A2["Controllers API (Auth, Area, Penugasan, Laporan*, Verifikasi, Dashboard, Rekaps, Petugas)"]
        A3["Aplikasi_Mobile Flutter + koleksi Postman"]
    end

    DB[("Database (MySQL)")]

    B1 & B2 & B3 -->|HTTP + cookie sesi + CSRF token| W1 --> W2 --> S1
    W2 --> W3
    S1 --> S2 --> DB
    S1 --> S3
    A1 --> A2 --> S1
    A3 -->|Bearer token| A1
```

Kunci arsitektur: kedua lapisan presentasi (web Blade dan API JSON) berdiri di atas **service layer dan model yang sama**, sehingga data dan aturan bisnis tunggal (Requirement 22.2) serta perubahan logika agregasi otomatis konsisten di kedua antarmuka (Requirements 7.4, 8.4).

### Request lifecycle web

```mermaid
sequenceDiagram
    participant P as Peramban
    participant R as routes/web.php
    participant MW as Middleware web
    participant C as Web Controller
    participant SV as Service
    participant M as Eloquent Model
    participant V as Blade View

    P->>R: GET /petugas/tugas (cookie sesi)
    R->>MW: StartSession → auth → EnsureRole:petugas
    alt tamu
        MW-->>P: 302 redirect /login
    else peran salah
        MW-->>P: 403 halaman error
    else peran benar
        MW->>C: Web/PetugasTugasController::index
        C->>SV: penugasanUntukPetugas(user, filter)
        SV->>M: query Eloquent (id_petugas = user id)
        M-->>SV: koleksi Penugasan
        SV-->>C: array data tampilan
        C->>V: view('web.petugas.tugas', ...)
        V-->>P: HTML (Layout_Utama + tema teal)
    end
```

### Middleware & keamanan

- Guard autentikasi: `auth` default Laravel (guard `web`, provider `users` pada `config/auth.php`). Tanpa sesi → Laravel mengalihkan ke rute bernama `login` (Requirement 1.4, 1.6).
- Otorisasi peran: middleware `role:petugas` dsb. **diperiksa server-side pada setiap rute web terlindungi**. `EnsureRole` diperluas agar respons sesuai lapisan: JSON `{message: "Akses ditolak."}` 403 untuk request `api/*` (perilaku API tidak berubah, feature test API tetap lulus), dan `abort(403)` untuk request web sehingga Laravel merender halaman error 403 (Requirement 2.4). Menyembunyikan tautan menu hanya lapisan kosmetik.
- CSRF: seluruh formulir POST/PATCH/PUT/DELETE memuat `@csrf`. Middleware `ValidateCsrfToken` aktif pada grup `web` bawaan; permintaan tanpa token valid ditolak 419 sebelum aksi tulis dijalankan (Requirement 1.7).
- Sesi: konfigurasi `config/session.php` bawaan (cookie sesi terenkripsi); logout memanggil `Auth::guard('web')->logout()` + invalidasi sesi + regenerate token (Requirement 1.5).

### Route map (`routes/web.php`)

Semua rute bernama (URL dihasilkan dengan `route()`, sesuai konvensi proyek).

**Publik:**

| Method | URI | Nama rute | Akses | Tujuan |
|---|---|---|---|---|
| GET | `/` | — | Publik | Redirect: tamu → `login`; login → `dashboard` sesuai peran (menggantikan render SPA lama) |
| GET | `/login` | `login` | Publik | Halaman_Login |
| POST | `/login` | `login.attempt` | Publik | Buat Sesi_Web |
| POST | `/logout` | `logout` | Login | Akhiri Sesi_Web |

**Bersama (login, semua peran) — middleware `auth`:**

| Method | URI | Nama rute | Tujuan |
|---|---|---|---|
| GET | `/profil` | `profil.show` | Halaman profil hanya-baca (Req 13.4) |

**Petugas — middleware `auth` + `role:petugas`:**

| Method | URI | Nama rute | Tujuan (Req) |
|---|---|---|---|
| GET | `/petugas` | `petugas.dashboard` | Dasbor petugas (6) |
| GET | `/petugas/tugas` | `petugas.tugas.index` | Daftar tugas miliknya + filter status/pencarian area (9.1–9.2) |
| GET | `/petugas/tugas/{penugasan}` | `petugas.tugas.show` | Detail tugas + laporan terkait + form mulai/lapor/kirim ulang (9.3, 10.4) |
| POST | `/petugas/tugas/{penugasan}/mulai` | `petugas.tugas.mulai` | Mulai kerja dengan `qr_code_data` (9.5–9.7) |
| POST | `/petugas/laporan-pekerjaan` | `petugas.laporan.store` | Kirim laporan pekerjaan + foto (10.1–10.3, 10.7–10.8) |
| POST | `/petugas/laporan-pekerjaan/{laporan}` | `petugas.laporan.update` | Kirim ulang laporan revisi (10.4–10.5) |
| DELETE | `/petugas/laporan-pekerjaan/{laporan}` | `petugas.laporan.destroy` | Hapus laporan menunggu + berkas foto (10.6) |
| GET | `/petugas/area-kotor` | `petugas.areakotor.index` | Daftar laporan area kotor milik/ditugaskan (11.3) |
| GET | `/petugas/area-kotor/buat` | `petugas.areakotor.create` | Form laporan area kotor (11.1) |
| POST | `/petugas/area-kotor` | `petugas.areakotor.store` | Simpan laporan area kotor (11.1–11.2) |
| POST | `/petugas/area-kotor/{laporan}/foto-bersih` | `petugas.areakotor.bersih` | Unggah foto bersih (11.4–11.6) |
| GET | `/petugas/kekurangan` | `petugas.kekurangan.index` | Daftar laporan kekurangan miliknya (12.3) |
| GET | `/petugas/kekurangan/buat` | `petugas.kekurangan.create` | Form laporan kekurangan (12.1) |
| POST | `/petugas/kekurangan` | `petugas.kekurangan.store` | Simpan laporan kekurangan (12.1–12.2) |
| DELETE | `/petugas/kekurangan/{laporan}` | `petugas.kekurangan.destroy` | Hapus laporan baru + berkas (12.4–12.6) |
| GET | `/petugas/riwayat` | `petugas.riwayat.index` | Riwayat laporan pekerjaan miliknya (13.1) |

**Supervisor — middleware `auth` + `role:supervisor`:**

| Method | URI | Nama rute | Tujuan (Req) |
|---|---|---|---|
| GET | `/supervisor` | `supervisor.dashboard` | Dasbor supervisor (7) |
| GET | `/supervisor/petugas` | `supervisor.petugas.index` | Kelola petugas + pencarian (14.1) |
| GET | `/supervisor/petugas/buat` | `supervisor.petugas.create` | Form petugas baru (14.2) |
| POST | `/supervisor/petugas` | `supervisor.petugas.store` | Simpan petugas baru (14.2–14.3) |
| GET | `/supervisor/petugas/{user}/edit` | `supervisor.petugas.edit` | Form ubah/reset password (14.4–14.7) |
| PUT | `/supervisor/petugas/{user}` | `supervisor.petugas.update` | Simpan perubahan data (14.4) |
| PATCH | `/supervisor/petugas/{user}/status` | `supervisor.petugas.status` | Nonaktifkan/aktifkan (14.5) |
| PATCH | `/supervisor/petugas/{user}/reset-password` | `supervisor.petugas.reset` | Reset password (14.6–14.7) |
| DELETE | `/supervisor/petugas/{user}` | `supervisor.petugas.destroy` | Hapus petugas (14.8) |
| GET | `/supervisor/area` | `supervisor.area.index` | Kelola area + pencarian (15.1) |
| GET | `/supervisor/area/buat` | `supervisor.area.create` | Form area baru (15.2) |
| POST | `/supervisor/area` | `supervisor.area.store` | Simpan area + QR unik (15.2–15.3) |
| GET | `/supervisor/area/{area}` | `supervisor.area.show` | Detail area + QR + unduh/cetak (15.5) |
| GET | `/supervisor/area/{area}/edit` | `supervisor.area.edit` | Form ubah area (15.4) |
| PUT | `/supervisor/area/{area}` | `supervisor.area.update` | Simpan perubahan area (15.4) |
| PATCH | `/supervisor/area/{area}/status` | `supervisor.area.status` | Toggle status aktif (15.6) |
| GET | `/supervisor/penugasan` | `supervisor.penugasan.index` | Daftar penugasan + filter (16.1–16.2) |
| GET | `/supervisor/penugasan/buat` | `supervisor.penugasan.create` | Form penugasan baru (16.3) |
| POST | `/supervisor/penugasan` | `supervisor.penugasan.store` | Simpan penugasan (16.3–16.4) |
| GET | `/supervisor/penugasan/{penugasan}` | `supervisor.penugasan.show` | Detail penugasan (9.3 untuk supervisor) |
| PUT | `/supervisor/penugasan/{penugasan}` | `supervisor.penugasan.update` | Ubah jam rencana (16.5–16.6) |
| DELETE | `/supervisor/penugasan/{penugasan}` | `supervisor.penugasan.destroy` | Hapus penugasan dijadwalkan (16.6–16.7) |
| GET | `/supervisor/penjadwalan` | `supervisor.jadwal.index` | Kalender_Bulanan + filter petugas + navigasi bulan (17) |
| GET | `/supervisor/verifikasi` | `supervisor.verifikasi.index` | Daftar laporan menunggu (18.1) |
| POST | `/supervisor/verifikasi/{laporan}` | `supervisor.verifikasi.store` | Simpan keputusan verifikasi (18.2–18.5) |
| GET | `/supervisor/verifikasi/riwayat` | `supervisor.verifikasi.riwayat` | Riwayat verifikasi + filter tanggal/bulan (13.2–13.3) |
| GET | `/supervisor/area-kotor/buat` | `supervisor.areakotor.create` | Form laporan area kotor (supervisor boleh assign petugas) (11.1) |
| POST | `/supervisor/area-kotor` | `supervisor.areakotor.store` | Simpan laporan area kotor (11.1–11.2) |
| GET | `/supervisor/area-kotor` | `supervisor.areakotor.index` | Monitoring semua laporan area kotor (19.1) |
| PATCH | `/supervisor/area-kotor/{laporan}/assign` | `supervisor.areakotor.assign` | Assign petugas → diproses (19.2–19.3) |
| PATCH | `/supervisor/area-kotor/{laporan}/status` | `supervisor.areakotor.status` | Ubah status tindak lanjut transisi valid (19.4–19.5) |
| GET | `/supervisor/kekurangan` | `supervisor.kekurangan.index` | Monitoring laporan kekurangan + filter status (19.6) |
| PATCH | `/supervisor/kekurangan/{laporan}/status` | `supervisor.kekurangan.status` | Ubah status kekurangan + catatan respons (19.6) |

**Manajemen — middleware `auth` + `role:manajemen`:**

| Method | URI | Nama rute | Tujuan (Req) |
|---|---|---|---|
| GET | `/manajemen` | `manajemen.dashboard` | Dasbor manajemen (8) |
| GET | `/manajemen/monitoring` | `manajemen.monitoring.index` | Monitoring kebersihan + filter status/periode (20.1–20.2, 20.6) |
| GET | `/manajemen/statistik-petugas` | `manajemen.statistik.index` | Statistik kinerja petugas + periode (20.3, 20.6) |
| GET | `/manajemen/rekap` | `manajemen.rekap.index` | Rekap penugasan per status + per area + riwayat + filter petugas (20.4–20.6) |

Setelah login sukses, redirect ditentukan peran: `petugas.dashboard`, `supervisor.dashboard`, atau `manajemen.dashboard` (Requirement 1.1).

---

## Components and Interfaces

### Struktur berkas frontend

```
app/
├── Http/
│   ├── Controllers/
│   │   ├── (AuthController, AreaController, ... API — tetap, hanya mendelegasikan ke service)
│   │   └── Web/                       # namespace App\Http\Controllers\Web
│   │       ├── AuthSessionController.php     # showLoginForm, attempt, destroy
│   │       ├── DashboardController.php       # show sesuai peran (petugas/supervisor/manajemen)
│   │       ├── ProfilController.php
│   │       ├── PetugasTugasController.php
│   │       ├── PetugasLaporanPekerjaanController.php
│   │       ├── PetugasAreaKotorController.php
│   │       ├── PetugasKekuranganController.php
│   │       ├── PetugasRiwayatController.php
│   │       ├── KelolaPetugasController.php
│   │       ├── KelolaAreaController.php
│   │       ├── KelolaPenugasanController.php
│   │       ├── JadwalController.php          # Kalender_Bulanan turunan Penugasan
│   │       ├── VerifikasiWebController.php
│   │       ├── MonitoringSupervisorController.php
│   │       ├── MonitoringKekuranganController.php
│   │       └── ManajemenController.php       # monitoring/statistik/rekap
│   └── Middleware/
│       └── EnsureRole.php             # diperluas: cabang JSON (api/*) vs abort(403) (web)
├── Services/                          # logika bisnis bersama API ↔ Web
│   ├── PenugasanService.php           # indexSaya/store/update/destroy/mulai/cekSesi/cekQr
│   ├── LaporanPekerjaanService.php    # store/update/destroy (foto + status penugasan)
│   ├── LaporanAreaKotorService.php    # store/assign/updateStatus/kirimFotoBersih
│   ├── LaporanKekuranganService.php   # store/updateStatus/destroy
│   ├── VerifikasiService.php          # index/riwayat/store + aturan catatan & final
│   ├── PetugasService.php             # CRUD + toggle + resetPassword + aturan hapus
│   ├── AreaService.php                # CRUD + generateQr + toggleStatus + qrscanResolve
│   ├── DashboardService.php           # agregasi dasbor petugas/supervisor/manajemen
│   └── RekapService.php               # ringkasan/perArea/riwayat/monitoring + guard periode
└── Models/                            # tidak berubah (User, Area, Penugasan, Laporan*, Foto*, Verifikasi*)

resources/
├── css/app.css                        # sudah memuat tema peran + komponen; hanya tambahan kecil bila perlu
├── js/
│   ├── app.js                         # tetap dimuat (SPA lama dihapus referensinya dari Blade baru; file dipertahankan)
│   └── web.js                         # toggle sidebar < 1024px, dialog konfirmasi hapus, auto-hide toast
└── views/
    ├── app.blade.php                  # digantikan fungsi: hanya redirect ke login/dashboard
    ├── layouts/
    │   ├── app.blade.php              # kerangka HTML umum (head, @vite, @stack)
    │   └── shell.blade.php            # Layout_Utama: sidebar + topbar + konten (meng-extend layouts.app)
    ├── auth/login.blade.php           # Halaman_Login (tema netral gelap ala Aplikasi_Mobile)
    ├── components/
    │   ├── stat-card.blade.php        # ikon + label + satu nilai numerik (0 tetap dirender)
    │   ├── status-pill.blade.php      # pil status per enum, label & warna konsisten
    │   ├── photo-grid.blade.php       # galeri foto rasio aspek terjaga + tautan berkas asli
    │   ├── empty-state.blade.php
    │   ├── flash-toast.blade.php      # render session flash success/error sebagai toast
    │   ├── form-field.blade.php       # label + input + pesan error kolom + nilai old()
    │   ├── filter-bar.blade.php       # form GET pencarian/filter (status, tanggal, periode)
    │   ├── table-card.blade.php       # section-card + wrapper tabel overflow-x-auto
    │   ├── confirm-submit.blade.php   # tombol/ikon submit dengan dialog konfirmasi sebelum POST/DELETE
    │   ├── qr-code.blade.php          # render gambar QR dari qr_code_data + tombol unduh/cetak
    │   └── calendar-month.blade.php    # grid Kalender_Bulanan dari koleksi Penugasan
    ├── errors/403.blade.php, 404.blade.php, 419.blade.php, 500.blade.php
    └── web/
        ├── petugas/{dashboard,tugas/index,tugas/show,area-kotor/index,area-kotor/create,kekurangan/index,kekurangan/create,riwayat}.blade.php
        ├── supervisor/{dashboard,petugas/index,petugas/create,petugas/edit,area/index,area/create,area/show,area/edit,penugasan/index,penugasan/create,penugasan/show,jadwal/index,verifikasi/index,verifikasi/riwayat,area-kotor/index,area-kotor/create,kekurangan/index}.blade.php
        └── manajemen/{dashboard,monitoring/index,statistik/index,rekap/index}.blade.php
```

### Layout_Utama (`layouts/shell.blade.php`)

Struktur menyalin kerangka shell SPA saat ini sehingga tema CSS yang ada langsung bekerja:

- `<body class="theme-{peran}">` — kelas tema peran diterapkan pada seluruh halaman setelah login (Req 3.1). Pemetaan peran → kelas: `petugas → theme-petugas`, `supervisor → theme-supervisor`, `manajemen → theme-manajemen`.
- Sidebar `#sidebar` (fixed, `w-64`, `-translate-x-full lg:translate-x-0`) dengan `#sidebar-icon`, `#sidebar-role-label`, `nav #sidebar-nav` berisi `.nav-item` per menu peran, footer `#user-avatar` (inisial dua kata pertama nama), `#user-name`, `#user-email`, tombol `#logout-btn` (POST `logout`) (Req 3.2).
- Overlay `#sidebar-overlay` + tombol `#sidebar-toggle` hanya tampil `lg:hidden`; JS `web.js` mengganti kelas translate (Req 3.4, breakpoint 1024px = `lg` Tailwind).
- Topbar `#topbar` dengan `#page-title` (judul halaman), `#topbar-role-badge` `.badge-role`, `#sidebar-toggle`.
- `<main>` merender `@yield('content')` dan `@if (session('flash_success') || session('flash_error')) <x-flash-toast/> @endif`.
- Font Inter dimuat via Google Fonts `<link>` di head (konvensi komentar pada `resources/css/app.css`), dan `--font-sans` bertema Inter (Req 3.5).
- Menu aktif: komponen menu menerima `active` berdasarkan nama rute halaman (`request()->routeIs(...)`) sehingga `.nav-item.active` tersorot (Req 3.3).

### Menu navigasi per peran

| Peran | Item sidebar (urut) |
|---|---|
| Petugas | Dasbor (`petugas.dashboard`), Tugas Saya (`petugas.tugas.index`), Laporan Area Kotor (`petugas.areakotor.index`), Laporan Kekurangan (`petugas.kekurangan.index`), Riwayat Laporan (`petugas.riwayat.index`), Profil (`profil.show`) |
| Supervisor | Dasbor (`supervisor.dashboard`), Kelola Petugas, Kelola Area, Kelola Penugasan, Penjadwalan Bulanan, Verifikasi Laporan, Riwayat Verifikasi (`supervisor.verifikasi.riwayat`), Laporan Area Kotor (buat + monitoring), Laporan Kekurangan (monitoring), Profil |
| Manajemen | Dasbor (`manajemen.dashboard`), Monitoring Kebersihan, Statistik Petugas, Rekapitulasi, Profil |

Tautan menu dihasilkan hanya untuk peran yang sedang login; akses lintas peran tetap ditolak middleware di server (Req 2.1–2.4).

### Inventaris komponen & pemetaan kelas stylesheet

| Komponen Blade | Kelas/gaya dipakai | Pemakaian | Req |
|---|---|---|---|
| `x-stat-card` | `.stat-card`, `.stat-card-accent` (gradien tema), ikon SVG | Semua dasbor & rekap; properti `value` selalu dicetak angka (termasuk `0`) | 4.4, 6.1, 7.1–7.2, 8.1–8.3, 20.5 |
| `x-status-pill` | `.status-pill` + kelas warna per nilai | Semua tabel/detail untuk Status_Penugasan, Status_Laporan, Status_Verifikasi, Status_Tindak_Lanjut, Status_Kekurangan, Prioritas | 4.2 |
| `x-table-card` | `.section-card`, `.data-table`, wrapper `overflow-x-auto` | Semua halaman daftar (tabel dapat digulir dalam wadahnya) | 5.2 |
| `x-form-field` | `.form-label`, `.form-input`, `.form-select`, pesan error merah per kolom, `old('field')` | Semua formulir; atribut HTML `required`, `type`, `accept`, `max`/`min` sebagai lapisan pertama | 5.3, 21.2, 21.4 |
| `x-filter-bar` | `.section-card`, `.form-select`, `.form-input` (GET form) | Daftar tugas petugas, penugasan, kekurangan, monitoring manajemen, statistik, rekap, riwayat verifikasi | 9.2, 13.3, 16.2, 19.6, 20.2–20.4 |
| `x-photo-grid` | grid Tailwind, `object-cover`, `<a href="{url asli}" target="_blank">` | Galeri foto laporan pekerjaan/area kotor/kekurangan | 5.4, 10.4, 18.1, 19.1, 19.6 |
| `x-empty-state` | `.empty-state` | Daftar kosong (tugas hari ini, laporan, riwayat, hasil filter) | 6.3, 11.3, 12.3 |
| `x-flash-toast` | `.toast`, `.toast-success`, `.toast-error` | Notifikasi_Flash setelah redirect tulis | 21.1, 21.3 |
| `x-confirm-submit` | `.btn`, `.btn-danger`, `.btn-sm` + dialog konfirmasi | Hapus petugas/penugasan/laporan/kekurangan; hapus tidak dieksekusi sebelum konfirmasi | 12.4, 14.8, 16.7, 10.6 |
| `x-qr-code` | `.section-card` + gambar QR + tombol unduh/cetak | Detail area supervisor | 15.5 |
| `x-calendar-month` | grid Tailwind `grid-cols-7`, `.status-pill` ringkas | Halaman penjadwalan; setiap penugasan adalah tautan ke `supervisor.penugasan.show`; header memuat tombol bulan ‹/› + `?petugas=&bulan=&tahun=`; pintasan tombol ke `supervisor.penugasan.create` | 17.1–17.5 |

### Render QR Code (Req 15.5)

`qr_code_data` (format `AREA-<KODE>-<RANDOM8>`) milik Area harus dirender menjadi gambar QR yang dapat diunduh dan dicetak. Kebijakan desain (dengan persetujuan dependensi sesuai aturan proyek):

1. **Pilihan utama**: render server-side dengan paket `chillerlan/php-qrcode` (satu dependensi runtime, tanpa aset eksternal). Controller menghasilkan data URI/PNG dan `x-qr-code` menampilkan gambar; tombol unduh memakai response `download` rute `supervisor.area.show` dengan `?unduh=1`; tombol cetak memakai `window.print()` dari `web.js`.
2. **Bila penambahan dependensi tidak disetujui**: fallback tanpa dependensi baru — halaman detail menampilkan `qr_code_data` sebagai teks besar + tombol cetak; petugas tetap dapat memasukkan kode secara manual pada form mulai kerja (Req 9.5 memperbolehkan "memindai atau memasukkan").

Memindai QR dari kamera **bukan lingkup fase ini** agar tidak ada dependensi JS baru; alur mulai kerja memakai input manual kode QR yang tampil pada cetakan QR Area (keputusan sadar: menjaga pipeline Vite dan nol dependensi npm).

### Data & alur tulis: service layer

Controller web TIDAK menulis aturan bisnis sendiri. Pola untuk setiap aksi tulis:

1. Validasi permintaan (aturan identik dengan API, dipindah/dibagikan di service atau FormRequest bersama).
2. Panggil method service yang sama dengan yang dipanggil controller API.
3. Service mengembalikan hasil/exception domain (`ValidationException` bawaan untuk 422, `AuthorizationException` untuk 403, `ModelNotFoundException` untuk 404).
4. Controller web membungkus hasil: `redirect()->route(...)->with('flash_success', '...')` atau `back()->withErrors(...)->withInput()`.

Contoh pemetaan:

| Aksi web | Service method (dipakai juga oleh controller API) |
|---|---|
| `POST /petugas/tugas/{p}/mulai` | `PenugasanService::mulai(User, Penugasan, string $qrCodeData)` — cek kepemilikan, status `dijadwalkan`, sesi `jam_mulai_rencana` (tolak bila belum mulai; boleh bila terlambat), kecocokan QR vs `area->qr_code_data` |
| `POST /petugas/laporan-pekerjaan` | `LaporanPekerjaanService::store(...)` — kepemilikan, status `dikerjakan`, sesi, simpan laporan `menunggu` + `waktu_lapor = now()`, simpan foto konvensi path, penugasan → `selesai` (DB transaction) |
| `POST /petugas/laporan-pekerjaan/{l}` | `LaporanPekerjaanService::update(...)` — hanya status `menunggu`, catatan + `foto_baru[]` + `hapus_foto_ids[]`, jaga minimal 1 foto |
| `DELETE .../{l}` | `LaporanPekerjaanService::destroy(...)` — hanya `menunggu`, hapus berkas + baris, penugasan kembali `dijadwalkan` bila tanpa laporan lain |
| `PATCH /supervisor/verifikasi/{l}` | `VerifikasiService::store(...)` — tolak laporan `disetujui` (final), catatan wajib untuk `minta_revisi`/`ditolak`, simpan verifikasi + status laporan (+ penugasan `selesai` bila disetujui) |
| `PATCH .../assign` & `.../status` (area kotor) | `LaporanAreaKotorService::assignPetugas` / `updateStatus` — peta transisi `baru→diproses→selesai` |
| `PATCH /supervisor/kekurangan/{l}/status` | `LaporanKekuranganService::updateStatus` — transisi `baru→diproses→selesai` + `catatan_respons` |
| `POST/PUT/PATCH/DELETE petugas & area` | `PetugasService` / `AreaService` — validasi unik, Hash password, generate `qr_code_data = AREA-<KODE>-<RANDOM8>` |
| Dasbor & rekap | `DashboardService` / `RekapService` — kueri agregasi identik dengan endpoint `/api/dashboard/*`, `/api/manajemen/*`, `/api/rekap/*` |

Refactor dilakukan dengan memindahkan isi method controller API ke service, lalu controller API mendelegasikan (tanda tangan respons JSON tidak berubah). Gate pengamanannya adalah feature test API yang dijalankan ulang di setiap tahap (Req 22.1, 23.3).

---

## Data Models

### Model & skema: tidak ada sumber data baru

Aplikasi_Web memakai model Eloquent yang ada tanpa perubahan relasi: `User` (peran/status_aktif), `Area` (qr_code_data), `Penugasan`, `LaporanPekerjaan` (+ `terlambat` turunan, lihat bawah), `FotoLaporan`, `VerifikasiPekerjaan`, `LaporanAreaKotor`, `LaporanKekurangan`, `FotoKekurangan`. Tidak ada tabel, kolom, atau sumber data baru untuk fitur yang sudah tersedia (Req 22.2). Satu-satunya penyelarasan skema diperlukan untuk data yang **sudah divalidasi backend tapi belum bisa tersimpan**:

**Penyelarasan `prioritas` `darurat`.** `LaporanAreaKotorController::store` (API) memvalidasi `'prioritas' => 'in:rendah,normal,tinggi,darurat'` dan glossary/requirements mendefinisikan `darurat`, namun migration `laporan_area_kotor` membuat enum hanya `('rendah','normal','tinggi')`. MySQL menolak nilai `darurat` pada kolom enum tersebut. Desain ini menambahkan satu migration kecil `ALTER TABLE ... MODIFY prioritas ENUM('rendah','normal','tinggi','darurat')` sehingga aturan bisnis backend dan kebutuhan halaman web (dropdown prioritas memuat empat nilai) menjadi konsisten. Ini penyelarasan terhadap aturan yang sudah ada, bukan fitur/entitas baru; tidak ada perubahan pada respons API.

### Payload tampilan (view models)

Halaman web menerima koleksi/model + array agregat dari service; tidak ada kelas DTO baru. Konvensi payload per halaman:

| Halaman | Payload |
|---|---|
| Dasbor petugas | `['kartuTugas' => ['dijadwalkan'=>..,'dikerjakan'=>..,'selesai'=>..,'total'=>..], 'kartuLaporan' => ['menunggu'=>..,'minta_revisi'=>..,'disetujui'=>..,'ditolak'=>..], 'tugasHariIni' => Penugasan (dengan `area`, `status_penugasan`)]` — semua agregat dibatasi `id_petugas = auth()->id()` dan `tanggal_tugas = today()` (Req 6.4) |
| Dasbor supervisor | keluaran `DashboardService::penugasanHariIni()` + `laporanAreaKotor()` + `menungguVerifikasi` (identik endpoint API) (Req 7.4) |
| Dasbor manajemen | keluaran `DashboardService::manajemenDashboard()` (Req 8.4) |
| Daftar tugas petugas | `Penugasan` eager-load `area:id,nama_area,kode_area,lokasi,qr_code_data` + filter `status`, `q` (pencarian nama area via `whereHas`) |
| Detail tugas | `Penugasan` eager-load `area`, `laporanPekerjaan.foto`, `laporanPekerjaan.verifikasi.supervisor` |
| Verifikasi & riwayat | `LaporanPekerjaan` eager-load `penugasan.area`, `petugas`, `foto`, `verifikasi.supervisor` |
| Monitoring area kotor | `LaporanAreaKotor` eager-load `area`, `pelapor`, `petugasDitugaskan`; atribut ter-append `foto_url`/`foto_bersih_url` dari model dipakai untuk tautan gambar |
| Monitoring kekurangan | `LaporanKekurangan` eager-load `petugas`, `foto` (URL via accessor analog `FotoLaporan::getUrlAttribute`) |
| Kalender bulanan | koleksi `Penugasan` bulan terpilih + `petugas`, `area` ringkas; view mengelompokkan per `tanggal_tugas` |
| Rekap/statistik manajemen | keluaran `RekapService` (`ringkasan`, `perArea`, `riwayat`, `monitoringKebersihan`, `statistikPetugas`) dengan guard periode `dari <= sampai` |

### Penanda `terlambat` (Req 18.1)

Migration `2026_12_10_033448_add_terlambat_to_laporan_pekerjaan_table.php` **kosong** (tidak menambah kolom), sehingga kolom `terlambat` belum ada di database. Agar tetap mematuhi "tidak ada kolom baru untuk fitur yang sudah tersedia", halaman verifikasi web menghitung penanda secara turunan saat render: `terlambat = waktu_lapor->setDate(tanggal_tugas) > jam_selesai_rencana(tanggal_tugas)` (laporan dikirim setelah jam selesai rencana hari tugas). Nilai turunan ini hanya presentasi; tidak menulis kolom apa pun. Bila kelak backend menambahkan kolom `terlambat` resmi, service akan memakainya tanpa mengubah view.

### Konvensi penyimpanan foto (disk `public`)

Tepat mengikuti konvensi backend yang sudah ada, sehingga URL foto tetap dapat diakses API maupun web (Req 22.5):

```
storage/app/public/
├── laporan_pekerjaan/{id_laporan}/{uuid}.{ext}
├── laporan_area_kotor/{id_laporan}/{uuid}.{ext}
├── laporan_area_kotor/{id_laporan}/{uuid}_bersih.{ext}
└── laporan_kekurangan/{id_kekurangan}/{uuid}.{ext}
```

Aturan unggah (sama dengan backend): JPEG/PNG/WEBP (`mimes:jpeg,jpg,png,webp`), maksimum 5 MB per berkas (`max:5120`), minimal satu foto untuk Laporan_Pekerjaan dan satu foto bukti untuk Laporan_Area_Kotor, maksimum 3 foto untuk Laporan_Kekurangan. Atribut HTML `accept="image/jpeg,image/png,image/webp"` dan `required` ditambahkan sebagai lapisan pertama (Req 21.4). Penghapusan laporan selalu menghapus berkas pada disk `public` melalui service (Req 10.6, 12.4). Tautan berkas asli dibangun dari `Storage::disk('public')->url($path)` (symlink `public/storage`).

### Data flow tulis contoh: laporan pekerjaan

```mermaid
sequenceDiagram
    participant PT as Petugas (teal)
    participant WC as Web/LaporanPekerjaanController
    participant SV as LaporanPekerjaanService
    participant DB as MySQL
    participant ST as Storage public

    PT->>WC: POST form (catatan + foto[], @csrf)
    WC->>WC: validasi foto wajib/mime/max
    alt penugasan bukan miliknya
        WC-->>PT: 403
    else status ≠ dikerjakan / sebelum jam mulai
        SV-->>WC: ValidationException (pesan sesi/belum mulai)
        WC-->>PT: back() + error + old input
    else valid
        SV->>DB: BEGIN
        SV->>DB: INSERT laporan (menunggu, waktu_lapor=now())
        SV->>ST: storeAs laporan_pekerjaan/{id}/{uuid}.ext
        SV->>DB: INSERT foto_laporan (N)
        SV->>DB: UPDATE penugasan → selesai
        SV->>DB: COMMIT
        WC-->>PT: redirect detail tugas + flash_success
    end
```

---

## Correctness Properties


*A property adalah karakteristik atau perilaku yang harus selalu berlaku di semua eksekusi sistem yang valid — secara formal, pernyataan tentang apa yang harus dilakukan sistem. Properties menjadi jembatan antara spesifikasi yang dapat dibaca manusia dan garansi kebenaran yang dapat diverifikasi mesin.*

PBT dinilai **layak** untuk fitur ini: meskipun presentasi Blade bukan target PBT, kontrol akses, scoping kepemilikan, transisi status, agregasi dasbor, dan penyimpanan berkas adalah logika server kita yang bervariasi bermakna terhadap data acak dan murah dijalankan berulang lewat feature test dengan database test. Presentasi murni (hamburger responsif, "gaya terdekat", zoom input) tidak dijadikan property dan ditangani checklist manual/contoh.

### Property 1: Tamu selalu dialihkan ke Halaman_Login

*For any* rute web terlindungan (GET), ketika permintaan datang tanpa Sesi_Web valid, sistem HARUS mengalihkan ke rute `login` tanpa merender isi halaman terlindunga.

**Validates: Requirements 1.4, 1.6**

### Property 2: Otorisasi peran ditolak di server tanpa efek tulis

*For any* kombinasi (peran login, rute web terlindungan milik peran lain), sistem HARUS mengembalikan halaman 403 dan jumlah baris pada tabel Area, Penugasan, Laporan_Pekerjaan, Verifikasi, Laporan_Area_Kotor, Laporan_Kekurangan, serta berkas pada disk `public` tidak berubah; untuk peran yang berwenang, respons halaman HARUS berupa 200 yang hanya memuat tautan navigasi milik peran tersebut.

**Validates: Requirements 2.1, 2.2, 2.3, 2.4**

### Property 3: Scoping data per pengguna/peran pada semua halaman daftar

*For any* dataset acak dan *for any* petugas yang login, setiap baris yang dirender pada halaman daftar tugas, riwayat laporan, laporan kekurangan, dan kalender bulanan ter-filter petugas HARUS memiliki `id_petugas` (atau `id_pelapor`/`id_petugas_ditugaskan` untuk area kotor milik/ditugaskan) sama dengan pengguna login; untuk supervisor/manajemen, baris mencakup seluruh data sesuai cakupan perannya; hasil filter status/pencarian/petugas/periode selalu subset dari daftar tanpa filter yang memenuhi predikatnya.

**Validates: Requirements 6.4, 9.1, 9.2, 9.4, 10.7, 11.3, 11.5, 12.3, 12.5, 13.1, 16.1, 16.2, 17.2, 20.4**

### Property 4: Kartu statistik selalu dirender dengan agregasi konsisten backend (termasuk nol)

*For any* dataset acak (termasuk dataset kosong), seluruh Kartu_Statistik yang diwajibkan pada dasbor Petugas, Supervisor, Manajemen, dan halaman rekap HARUS dirender sebagai angka — `0` bila agregatnya kosong — dengan nilai yang identik dengan agregasi `DashboardService`/`RekapService` yang juga dipakai endpoint dasbor/rekap `/api` terkait untuk dataset yang sama.

**Validates: Requirements 4.4, 6.1, 7.1, 7.2, 7.3, 7.4, 8.1, 8.2, 8.3, 8.4, 20.1, 20.3, 20.5**

### Property 5: Transisi status valid lengkap, jalur tolak tidak memutasi data

*For any* entitas berstatus awal apa pun dan *for any* keputusan aksi tulis web (mulai kerja, kirim/kirim ulang/hapus laporan, foto bersih, assign petugas, ubah status tindak lanjut/kekurangan, verifikasi, ubah/hapus penugasan, hapus kekurangan):

- bila seluruh prasyarat terpenuhi (kepemilikan, status sebelumnya, sesi waktu, QR cocok, catatan verifikasi terisi), sistem HARUS menyimpan hasil transisi beserta seluruh efek sampingnya (Timestamp_Server, `updated_status_at`, status penugasan/laporan terkait, berkas foto), lalu menampilkan Notifikasi_Flash sukses;
- bila satu prasyarat gagal (QR tidak cocok, sesi belum dimulai, status sudah `dikerjakan`/`selesai`/final `disetujui`/sudah diproses, catatan revisi kosong, pemilik salah), sistem HARUS menampilkan pesan tanpa mengubah baris data mana pun.

**Validates: Requirements 9.5, 9.6, 9.7, 10.1, 10.5, 10.8, 11.4, 11.6, 12.6, 16.5, 16.6, 18.2, 18.3, 18.4, 18.5, 19.2, 19.3, 19.4, 19.5, 19.6**

### Property 6: Round-trip tulis web ↔ API dengan konvensi berkas foto

*For any* input formulir valid yang dikirim melalui Aplikasi_Web, data tersimpan dengan status awal sesuai aturan backend (`menunggu`/`baru`/`dijadwalkan`), Timestamp_Server dicatat backend, setiap berkas foto tersimpan pada disk `public` di bawah path konvensi (`laporan_pekerjaan/{id}/`, `laporan_area_kotor/{id}/`, `laporan_kekurangan/{id}/`) dan URL-nya dapat diakses; data tersebut HARUS terlihat identik melalui endpoint `/api` terkait bagi pengguna berwenang, dan sebaliknya data yang dibuat via API dirender oleh halaman web. Penghapusan yang sah menghapus baris foto beserta berkasnya dari disk.

**Validates: Requirements 10.1, 10.6, 11.1, 12.1, 12.4, 22.3, 22.5**

### Property 7: Validasi gagal mempertahankan state tanpa menyimpan

*For any* input formulir tidak valid (email/password login salah atau akun nonaktif, foto wajib kosong/tipe/ukuran/lebih batas, jumlah di luar 1–9999, deskripsi <10 atau >500 karakter, kode/nama duplikat, password <8 atau konfirmasi beda, prioritas di luar enum, petugas assignee bukan peran petugas, periode `dari > sampai` atau tanggal kurang), sistem HARUS menampilkan kembali formulir dengan nilai old input terisi dan pesan kesalahan pada kolom terkait, tanpa membuat Sesi_Web, tanpa menyimpan/mengubah baris, dan tanpa menjalankan kueri rekap untuk periode invalid.

**Validates: Requirements 1.2, 1.3, 10.2, 10.3, 11.2, 12.2, 14.3, 14.7, 15.3, 16.4, 18.4, 20.6, 21.2**

### Property 8: Halaman baca tidak mengubah data

*For any* permintaan GET ke halaman mana pun pada Aplikasi_Web (dasbor, daftar, detail, kalender, monitoring, statistik, rekap, profil, riwayat), sistem HARUS tidak menambah, mengubah, atau menghapus baris pada tabel Area, Penugasan, Laporan_Pekerjaan, Verifikasi, Laporan_Area_Kotor, dan Laporan_Kekurangan (termasuk navigasi bulan pada Kalender_Bulanan yang tidak membuat data jadwal tambahan).

**Validates: Requirements 17.3, 22.4**

### Property 9: Komponen status dan tema konsisten lintas halaman

*For any* halaman web yang dirender setelah login dan *for any* nilai enum status/prioritas yang ditampilkan, komponen pil status HARUS menghasilkan label dan kelas warna yang sama untuk nilai yang sama di seluruh tabel dan halaman detail, tema peran (`theme-petugas`/`theme-supervisor`/`theme-manajemen`) sesuai peran login diterapkan pada Layout_Utama, dan setiap Kartu_Statistik memuat ikon, label, dan tepat satu nilai numerik.

**Validates: Requirements 3.1, 4.1, 4.2, 4.4**

### Property 10: Logout mengakhiri sesi secara permanen

*For any* pengguna yang telah login dan kemudian menekan tombol keluar, sistem HARUS mengakhiri Sesi_Web dan setiap permintaan berikutnya ke halaman terlindunga dari sesi tersebut dialihkan ke Halaman_Login.

**Validates: Requirements 1.5**

### Properti yang tidak dites otomatis

Responsif hamburger < 1024px, susun kolom formulir ≥16px, "gaya komponen terdekat tanpa palet baru", pengalaman dialog konfirmasi, dan render visual QR (Req 3.4, 4.3, 5.3, 14.8, 15.5) diverifikasi lewat contoh markup terstruktur pada feature test (kehadiran kelas/atribut) dan review manual/visual per tahap.

---

## Error Handling

### Kebijakan render error web

Exception handler pada `bootstrap/app.php` sudah memaksa JSON untuk `api/*`; untuk request web, jalur render default Laravel/Blade dipakai dengan view kustom `resources/views/errors/{kode}.blade.php` (meng-extend `layouts.app`, tema netral):

| Situasi | Respons | Tampilan |
|---|---|---|
| Tamu membuka halaman terlindungi | 302 → `login` | — (Req 1.4) |
| Login kredensial salah / akun nonaktif | kembali ke form + `errors` + `old('email')` | pesan kredensial / akun tidak aktif (Req 1.2, 1.3) |
| Peran tidak berwenang (rute/kepemilikan) | 403 | halaman error 403 tanpa aksi tulis (Req 2.4, 9.4, 10.7, 11.5, 12.5) |
| Data tidak ditemukan | 404 | halaman error 404 |
| CSRF token invalid/hilang | 419 | halaman error token, tanpa menjalankan tulis (Req 1.7) |
| Validasi / aturan bisnis dilanggar | redirect balik ke formulir | pesan per kolom + old input (Req 21.2) |
| Error lain | redirect balik + flash gagal | Notifikasi_Flash generik tanpa detail teknis (Req 21.3) |

### Sumber pesan domain

Semua pesan validasi/transisi diambil dari service layer (teks Indonesia yang sama dengan API bila tersedia, mis. "Penugasan tidak dapat dihapus karena sudah dikerjakan atau selesai.", "Transisi yang diizinkan: baru → diproses, diproses → selesai.", "QR ini bukan untuk area {nama}.", "Tugas ini baru bisa dimulai pukul {jam}."). `ValidationException` pada konteks web otomatis memicu redirect + `withErrors`; `AuthorizationException` → 403; `ModelNotFoundException` → 404.

### Notifikasi_Flash

Konvensi kunci sesi: `flash_success` dan `flash_error`. Setiap aksi tulis yang berhasil menulis `flash_success` berisi pesan Indonesia yang menyebut entitas tersimpan (mis. "Laporan pekerjaan berhasil disimpan."). Error generik memakai `flash_error`. `x-flash-toast` merender keduanya sebagai toast yang disembunyikan otomatis oleh `web.js`.

---

## Testing Strategy

Pendekatan ganda: **feature test PHPUnit** untuk alur konkret per peran + **property-based test** untuk properti universal dengan data acak (generator data lewat factory/Faker), keduanya di `tests/Feature/`. Tidak ada test/tinker debug script tambahan di luar suite.

### Ekstraksi service & gate API

- Refactor controller API → service dilakukan incrementally per fitur; setiap penyentuhan API wajib menutup dengan menjalankan ulang feature test API (Req 23.3) — `php artisan test --compact tests/Feature` atau `vendor/bin/phpunit`.
- Smoke compatibility (Req 22.1, 23.1–23.2): snapshot `php artisan route:list --path=api` sebelum/sesudah fase (tidak ada rute `/api` berubah), assertion keberadaan folder referensi Aplikasi_Mobile dan `postman/`, dan keberhasilan `npm run build` setiap kali aset/Blade berubah.

### Rencana feature test per tahap (contoh berbasis, memakai factory user/model yang ada)

| Tahap | Berkas feature test | Cakupan contoh |
|---|---|---|
| 1 — Auth & layout | `WebAuthSessionTest`, `WebLayoutRoleTest` | login valid tiap peran → redirect dasbor benar; kredensial salah/nonaktif → old + error tanpa sesi; logout; tamu dialihkan lintas seluruh rute terlindungi; CSRF 419 tanpa tulis; render `theme-{peran}`, nama/inisial/peran, tombol keluar, font Inter |
| 2 — Dasbor | `WebDashboardPetugasTest`, `WebDashboardSupervisorTest`, `WebDashboardManajemenTest` | kartu per status dirender bernilai 0 pada DB kosong; nilai agregat sama dengan endpoint API pada dataset acak; daftar tugas hari ini + tautan detail + empty state; tautan ke verifikasi |
| 3a — Halaman petugas | `WebPetugasTugasTest`, `WebPetugasLaporanTest`, `WebPetugasAreaKotorTest`, `WebPetugasKekuranganTest`, `WebPetugasRiwayatTest` | daftar/detail milik sendiri, 403 milik lain; mulai kerja valid/QR salah/sebelum sesi/status maju; submit laporan valid/tanpa foto/berkas buruk; revisi (catatan + tambah/hapus foto, minimal 1 foto); hapus laporan menghapus berkas dan mengembalikan status penugasan; area kotor buat + foto bersih oleh petugas ditugaskan; kekurangan buat/hapus dengan transisi |
| 3b — Halaman supervisor | `WebSupervisorKelolaPetugasTest`, `WebSupervisorKelolaAreaTest`, `WebSupervisorPenugasanTest`, `WebSupervisorJadwalTest`, `WebSupervisorVerifikasiTest`, `WebSupervisorMonitoringTest` | CRUD petugas + validasi email/password/toggle/reset/hapus dengan flash; CRUD area + QR unik + toggle + pilihan penugasan hanya area aktif; penugasan CRUD + duplikat + guard status; kalender bulan/petugas; verifikasi tiga keputusan + catatan wajib + final; assign/transisi status area kotor & kekurangan; riwayat verifikasi default hari ini + filter tanggal/bulan |
| 3c — Halaman manajemen | `WebManajemenMonitoringTest`, `WebManajemenStatistikTest`, `WebManajemenRekapTest` | monitoring default 30 hari + top-5 area + filter; statistik satu baris per petugas + persentase 1 desimal; rekap kartu/tabel/riwayat + filter petugas; periode invalid menolak tanpa kueri |
| RBAC lintas | `WebRoleAccessMatrixTest` | matriks peran × rute: 403/200 konsisten; menu hanya memuat rute peran sendiri |
| Profil | `WebProfilTest` | field hanya-baca tanpa kontrol mutasi |

Semua test dibuat via `php artisan make:test --phpunit {Name} --no-interaction`; file PHP yang diubah diformat dengan `vendor/bin/pint --dirty --format agent`.

### Property-based testing

- **Library**: tanpa menambah dependensi baru (aturan proyek: tidak mengubah dependencies tanpa persetujuan), property test diimplementasikan sebagai loop PHPUnit + Faker/factory: satu method per property menjalankan **≥100 iterasi** dengan dataset acak (jumlah penugasan/laporan/status acak, waktu acak melalui `Carbon::setTestNow`, berkas dummy acak tipe/ukuran). Bila kelak disetujui, `gitmetadata/eris` (Eris) dapat menggantikan loop tanpa mengubah kontrak properti.
- **Setiap property test** memuat komentar tag mengacu properti dokumen ini, format: `Feature: web-frontend-monitoring-kebersihan, Property {N}: {teks properti}`.
- **Satu property = satu test PBT** (Property 1–10 di atas). Generator harus mencakup edge case yang teridentifikasi pada prework: nilai agregat 0, daftar kosong, foto tidak valid/tanpa foto, >3 foto, jumlah 0/>9999, deskripsi 9/501 karakter, password 7 karakter, konfirmasi beda, QR salah, sesi belum mulai, status maju/final, periode `dari > sampai`, akun nonaktif.
- Aset yang diuji PBT: middleware/pembatasan `EnsureRole`, query scoping+filter service, peta transisi status, agregasi dasbor/rekap vs endpoint API, konvensi path foto + pembersihan berkas, guard validasi (tanpa mutasi), invarian baca-saja GET, konsistensi komponen status/tema pada render, logout permanen.

### Verifikasi manual/visual per tahap (non-PBT)

Checklist: hamburger/overlay < 1024px dan sidebar tampil saat toggle; formulir satu kolom dengan input ≥16px pada ponsel; tabel digulir dalam wadah; foto tampil rasio aspek terjaga dan tautan berkas asli; dialog konfirmasi hapus petugas/penugasan/laporan; QR tercetak terbaca saat dipindai/diketik manual; estetika "gaya komponen terdekat" tanpa palet baru.

---

## Design Decisions & Rationale

| # | Keputusan | Alasan |
|---|---|---|
| 1 | Blade server-rendered + Sesi_Web, SPA token dihapus fungsinya (`/` redirect) | Memenuhi Req 1/22; menghilangkan login token localStorage; Blade memakai tema/komponen CSS yang sudah ada sehingga selaras dengan Aplikasi_Mobile (Req 4.1) |
| 2 | Ekstraksi logika ke `app/Services/*` dipakai API dan web | Menjamin data & aturan tunggal (Req 22.2) serta konsistensi agregasi dasbor web vs API (Req 7.4, 8.4); refactor aman karena feature test API menjadi gate |
| 3 | `EnsureRole` bercabang JSON (api) vs abort 403 (web) | Satu middleware, perilaku API tidak berubah; web mendapat halaman 403 server-side sehingga menyembunyikan menu tidak memadamkan pengaman (Req 2.4) |
| 4 | QR dirender server-side (pakai `chillerlan/php-qrcode`, menunggu persetujuan dependensi) dengan fallback cetak kode manual | Render gambar QR wajib (Req 15.5); menghindari layanan eksternal; fallback tetap memenuhi "memasukkan QR" (Req 9.5) tanpa dependensi |
| 5 | Kalender bulanan murni turunan Penugasan (`?petugas&bulan&tahun`) | Req 17 & 22.2 melarang entitas jadwal baru; navigasi bulan hanya kueri baca |
| 6 | Migration penyelarasan enum `prioritas` + `darurat` | Validasi backend sudah menerima `darurat` tetapi kolom enum belum; penyelarasan skema, bukan fitur baru; dropdown web memuat empat nilai Prioritas |
| 7 | `terlambat` dihitung turunan saat render verifikasi | Migration kolom tersebut kosong; hindari kolom baru; presentasi-only dan mudah diganti saat backend resmi menambah kolom |
| 8 | Notifikasi_Flash via session key + komponen toast; validasi via redirect balik + old + error kolom | Pola PRG Laravel; memenuhi Req 21.1–21.3 dan merender ulang formulir terisi |
| 9 | JS baru hanya `resources/js/web.js` kecil (toggle, konfirmasi, toast) | Tanpa dependensi npm; pipeline Vite tetap sederhana dan build tetap lulus (Req 23.2) |
| 10 | PBT via loop PHPUnit + Faker (≥100 iterasi) alih-alih menambah library | Menghormati larangan mengubah dependencies tanpa persetujuan; kontrak properti tetap sama bila Eris disetujui kemudian |
| 11 | Foto: konvensi path disk `public` backend dipertahankan persis | URL foto tetap diakses API/web (Req 22.5); hapus laporan membersihkan berkas (Req 10.6, 12.4) |
| 12 | Bersihkan menu per peran + middleware per grup rute | Navigasi sederhana per tabel route map; penolakan lintas peran tetap server-side (Req 2) |

## Traceability Ringkas Requirement → Bagian Desain

| Requirement | Bagian desain utama |
|---|---|
| 1 (Auth sesi) | Architecture/Middleware, Route map publik, Property 1, 7, 10 |
| 2 (RBAC) | Middleware `EnsureRole`, Route map per grup, Property 2 |
| 3 (Layout & tema) | Layout_Utama, tema peran, Property 9, checklist manual |
| 4 (Kesesuaian desain mobile) | Inventaris komponen + kelas stylesheet, Property 4, 9 |
| 5 (Responsivitas) | Komponen tabel/form/foto, checklist manual |
| 6–8 (Dasbor) | Data Models payload dasbor, Property 4 |
| 9–10 (Tugas & laporan petugas) | Route map petugas, Service layer Penugasan/Laporan, Property 3, 5, 6, 7 |
| 11–12 (Area kotor & kekurangan) | Route map, service terkait, Property 3, 5, 6, 7 |
| 13 (Riwayat & profil) | Route map riwayat/profil, Property 3 |
| 14–16 (Kelola petugas/area/penugasan) | Route map supervisor, Service Petugas/Area/Penugasan, Property 5, 6, 7 |
| 17 (Penjadwalan bulanan) | `x-calendar-month`, Property 3, 8 |
| 18–19 (Verifikasi & monitoring) | Route map, Service Verifikasi/AreaKotor/Kekurangan, penanda `terlambat` turunan, Property 3, 5, 7 |
| 20 (Monitoring/statistik/rekap manajemen) | Route map manajemen, RekapService + guard periode, Property 4, 7 |
| 21 (Validasi & notifikasi) | Error Handling, Property 7 |
| 22 (Kompatibilitas API) | Architecture shared services, foto disk public, Property 6, 8, smoke route:list |
| 23 (Artefak & build) | Testing Strategy gate API + `npm run build` + smoke keberadaan folder referensi |
