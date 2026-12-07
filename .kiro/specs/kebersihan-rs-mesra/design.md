# Design Document: Sistem Monitoring Pelayanan Kebersihan RS Mesra

## Overview

Sistem Monitoring Pelayanan Kebersihan RS Mesra adalah solusi digital pengganti checklist fisik yang memungkinkan tiga peran (Petugas, Supervisor, Manajemen) berinteraksi melalui aplikasi mobile Flutter dengan backend Laravel 11 REST API. Desain ini mengikuti pola **API-only Laravel** — tidak ada Blade view, semua komunikasi dilakukan lewat JSON over HTTPS.

Sistem mencakup:
- Autentikasi berbasis token (Sanctum)
- Kontrol akses berbasis peran (RBAC)
- Manajemen Area dengan QR Code unik
- Siklus hidup Penugasan (dijadwalkan → dikerjakan → selesai)
- Pelaporan pekerjaan dengan foto sebagai bukti (server timestamp)
- Pelaporan insidental area kotor
- Verifikasi laporan oleh Supervisor
- Dashboard monitoring real-time
- Rekapitulasi kinerja untuk Manajemen

---

## Architecture

### High-Level Architecture

```
┌─────────────────────────────────────────────────────────────────┐
│                    Flutter Android App                          │
│                                                                 │
│  ┌──────────┐  ┌──────────┐  ┌──────────┐  ┌──────────────┐   │
│  │  Petugas │  │Supervisor│  │Manajemen │  │  QR Scanner  │   │
│  │   UI     │  │   UI     │  │   UI     │  │  (flutter    │   │
│  │          │  │          │  │          │  │   camera)    │   │
│  └────┬─────┘  └────┬─────┘  └────┬─────┘  └──────┬───────┘   │
│       └─────────────┴─────────────┴────────────────┘           │
│                           │                                     │
│              Sanctum Bearer Token (Header)                      │
│                           │                                     │
└───────────────────────────┼─────────────────────────────────────┘
                            │  HTTPS REST API (JSON)
                            ▼
┌─────────────────────────────────────────────────────────────────┐
│                   Laravel 11 API Backend                        │
│                                                                 │
│  ┌─────────────────────────────────────────────────────────┐   │
│  │                  routes/api.php                         │   │
│  └───────────────────────┬─────────────────────────────────┘   │
│                           │                                     │
│  ┌────────────────────────▼────────────────────────────────┐   │
│  │          Middleware Stack                                │   │
│  │  auth:sanctum  │  EnsureRole  │  throttle:api           │   │
│  └────────────────────────┬────────────────────────────────┘   │
│                            │                                    │
│  ┌─────────┬───────────────┼──────────────┬──────────────┐     │
│  │  Auth   │   Area        │  Penugasan   │  Laporan     │     │
│  │Controller│  Controller  │  Controller  │  Controller  │     │
│  └────┬────┘ └──────┬──────┘ └──────┬─────┘ └──────┬─────┘    │
│       │             │               │               │          │
│  ┌────▼─────────────▼───────────────▼───────────────▼─────┐   │
│  │                    Service Layer                        │   │
│  │  AuthService │ AreaService │ PenugasanService │         │   │
│  │  LaporanService │ VerifikasiService │ DashboardService  │   │
│  └────────────────────────┬────────────────────────────────┘   │
│                            │                                    │
│  ┌─────────────────────────▼──────────────────────────────┐    │
│  │                    Model Layer (Eloquent)               │    │
│  │  User │ Area │ Penugasan │ LaporanPekerjaan │            │   │
│  │  FotoLaporan │ VerifikasiPekerjaan │ LaporanAreaKotor   │   │
│  └─────────────────────────┬──────────────────────────────┘    │
│                             │                                   │
└─────────────────────────────┼───────────────────────────────────┘
                              │
              ┌───────────────┴───────────────┐
              │                               │
    ┌─────────▼──────────┐       ┌────────────▼───────────┐
    │     MySQL DB        │       │   Laravel Filesystem   │
    │  (data relasional)  │       │   storage/app/public   │
    │                     │       │   (foto laporan)       │
    └─────────────────────┘       └────────────────────────┘
```

### Request Lifecycle

```
Flutter App
    │
    ├─► POST /api/login ──────────────────────────► AuthController
    │                                                   │
    │   ◄── 200 { token, user, role } ◄─────────────────┘
    │
    ├─► GET /api/penugasan (Bearer: <token>)
    │       │
    │       ├─► auth:sanctum middleware (validate token)
    │       ├─► EnsureRole middleware  (check peran)
    │       └─► PenugasanController::index()
    │               │
    │               └─► PenugasanService::getForUser()
    │                       │
    │                       └─► Eloquent query → MySQL
    │
    ◄── 200 { data: [...] }
```

---

## Components and Interfaces

### Laravel Controllers

| Controller | Tanggung Jawab |
|---|---|
| `AuthController` | Login, logout, profil |
| `AreaController` | CRUD Area, generate & ambil QR Code |
| `PenugasanController` | Buat, daftar, filter penugasan |
| `LaporanPekerjaanController` | Submit & daftar laporan pekerjaan |
| `FotoLaporanController` | Upload foto (dipanggil dari LaporanPekerjaan) |
| `VerifikasiController` | Submit & daftar verifikasi supervisor |
| `LaporanAreaKotorController` | Submit & daftar laporan area kotor |
| `DashboardController` | Ringkasan monitoring supervisor |
| `RekapsController` | Rekapitulasi & ringkasan kinerja manajemen |

### Middleware

| Middleware | Fungsi |
|---|---|
| `auth:sanctum` | Validasi Bearer token Sanctum |
| `EnsureRole($roles)` | Cek peran pengguna terhadap daftar peran yang diizinkan |
| `throttle:api` | Rate limiting bawaan Laravel |
| `ForceJsonResponse` | Tambahkan `Accept: application/json` di semua respons |

### API Endpoints Lengkap

#### Authentication

| Method | Endpoint | Akses | Deskripsi |
|---|---|---|---|
| POST | `/api/login` | Public | Login, kembalikan token + data user |
| POST | `/api/logout` | Semua | Cabut token aktif |
| GET | `/api/me` | Semua | Profil user yang sedang login |

#### Area Management

| Method | Endpoint | Akses | Deskripsi |
|---|---|---|---|
| GET | `/api/areas` | Supervisor | Daftar semua area (aktif & nonaktif) |
| GET | `/api/areas/aktif` | Petugas, Supervisor | Daftar area aktif saja |
| POST | `/api/areas` | Supervisor | Buat area baru (auto-generate QR) |
| GET | `/api/areas/{id}` | Supervisor | Detail area |
| PUT | `/api/areas/{id}` | Supervisor | Update data area |
| PATCH | `/api/areas/{id}/status` | Supervisor | Toggle aktif/nonaktif |
| GET | `/api/areas/{id}/qrcode` | Supervisor | Ambil data QR Code |
| GET | `/api/areas/qrscan/{kode}` | Petugas | Resolve QR scan ke detail area + penugasan aktif |

#### Penugasan

| Method | Endpoint | Akses | Deskripsi |
|---|---|---|---|
| GET | `/api/penugasan` | Supervisor | Daftar semua penugasan (filter opsional: status, tanggal) |
| GET | `/api/penugasan/saya` | Petugas | Daftar penugasan milik petugas yang login |
| POST | `/api/penugasan` | Supervisor | Buat penugasan baru |
| GET | `/api/penugasan/{id}` | Supervisor, Petugas | Detail penugasan |

#### Laporan Pekerjaan

| Method | Endpoint | Akses | Deskripsi |
|---|---|---|---|
| GET | `/api/laporan-pekerjaan` | Supervisor | Semua laporan (filter: status_verifikasi) |
| GET | `/api/laporan-pekerjaan/saya` | Petugas | Laporan milik petugas yang login |
| POST | `/api/laporan-pekerjaan` | Petugas | Submit laporan pekerjaan + foto |
| GET | `/api/laporan-pekerjaan/{id}` | Supervisor, Petugas | Detail laporan + foto + verifikasi |

#### Verifikasi Pekerjaan

| Method | Endpoint | Akses | Deskripsi |
|---|---|---|---|
| GET | `/api/verifikasi` | Supervisor | Daftar laporan belum diverifikasi |
| POST | `/api/verifikasi/{id_laporan}` | Supervisor | Submit keputusan verifikasi |

#### Laporan Area Kotor

| Method | Endpoint | Akses | Deskripsi |
|---|---|---|---|
| GET | `/api/laporan-area-kotor` | Supervisor | Semua laporan area kotor |
| GET | `/api/laporan-area-kotor/saya` | Petugas | Laporan area kotor milik petugas |
| POST | `/api/laporan-area-kotor` | Petugas | Submit laporan area kotor |
| GET | `/api/laporan-area-kotor/{id}` | Supervisor, Petugas | Detail laporan area kotor |
| PATCH | `/api/laporan-area-kotor/{id}/status` | Supervisor | Update status tindak lanjut |

#### Dashboard Supervisor

| Method | Endpoint | Akses | Deskripsi |
|---|---|---|---|
| GET | `/api/dashboard/penugasan-hari-ini` | Supervisor | Jumlah penugasan per status hari ini |
| GET | `/api/dashboard/laporan-area-kotor` | Supervisor | Jumlah laporan area kotor per status |

#### Rekapitulasi Manajemen

| Method | Endpoint | Akses | Deskripsi |
|---|---|---|---|
| GET | `/api/rekap/ringkasan` | Manajemen | Total penugasan per status dalam periode |
| GET | `/api/rekap/per-area` | Manajemen | Rekap per area dalam periode |
| GET | `/api/rekap/riwayat` | Manajemen | Daftar laporan disetujui dalam periode |

---

## Data Models

### Database Schema

```sql
-- Tabel users
CREATE TABLE users (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nama_lengkap    VARCHAR(100) NOT NULL,
    email           VARCHAR(255) NOT NULL UNIQUE,
    password        VARCHAR(255) NOT NULL,
    peran           ENUM('petugas','supervisor','manajemen') NOT NULL,
    nomor_telepon   VARCHAR(20) NULL,
    status_aktif    TINYINT(1) NOT NULL DEFAULT 1,
    remember_token  VARCHAR(100) NULL,
    created_at      TIMESTAMP NULL,
    updated_at      TIMESTAMP NULL,
    INDEX idx_peran (peran),
    INDEX idx_status_aktif (status_aktif)
);

-- Tabel areas
CREATE TABLE areas (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    kode_area       VARCHAR(50) NOT NULL UNIQUE,
    nama_area       VARCHAR(150) NOT NULL UNIQUE,
    jenis_area      VARCHAR(100) NOT NULL,
    lokasi          VARCHAR(255) NULL,
    deskripsi       TEXT NULL,
    status_aktif    TINYINT(1) NOT NULL DEFAULT 1,
    qr_code_data    VARCHAR(255) NOT NULL UNIQUE,  -- string unik untuk isi QR
    created_at      TIMESTAMP NULL,
    updated_at      TIMESTAMP NULL,
    INDEX idx_kode_area (kode_area),
    INDEX idx_status_aktif (status_aktif)
);

-- Tabel penugasan
CREATE TABLE penugasan (
    id                   BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_petugas           BIGINT UNSIGNED NOT NULL,
    id_area              BIGINT UNSIGNED NOT NULL,
    id_pembuat           BIGINT UNSIGNED NOT NULL,
    tanggal_tugas        DATE NOT NULL,
    jam_mulai_rencana    TIME NOT NULL,
    jam_selesai_rencana  TIME NOT NULL,
    instruksi            TEXT NULL,
    status_penugasan     ENUM('dijadwalkan','dikerjakan','selesai') NOT NULL DEFAULT 'dijadwalkan',
    created_at           TIMESTAMP NULL,
    updated_at           TIMESTAMP NULL,
    FOREIGN KEY (id_petugas) REFERENCES users(id),
    FOREIGN KEY (id_area)    REFERENCES areas(id),
    FOREIGN KEY (id_pembuat) REFERENCES users(id),
    INDEX idx_id_petugas (id_petugas),
    INDEX idx_id_area (id_area),
    INDEX idx_status_penugasan (status_penugasan),
    INDEX idx_tanggal_tugas (tanggal_tugas)
);

-- Tabel laporan_pekerjaan
CREATE TABLE laporan_pekerjaan (
    id                BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_penugasan      BIGINT UNSIGNED NOT NULL,
    id_petugas        BIGINT UNSIGNED NOT NULL,
    waktu_lapor       TIMESTAMP NOT NULL,  -- Timestamp_Server (set oleh API)
    catatan_pekerjaan TEXT NULL,
    status_laporan    ENUM('menunggu','minta_revisi','disetujui','ditolak') NOT NULL DEFAULT 'menunggu',
    created_at        TIMESTAMP NULL,
    updated_at        TIMESTAMP NULL,
    FOREIGN KEY (id_penugasan) REFERENCES penugasan(id),
    FOREIGN KEY (id_petugas)   REFERENCES users(id),
    INDEX idx_id_penugasan (id_penugasan),
    INDEX idx_id_petugas (id_petugas),
    INDEX idx_status_laporan (status_laporan)
);

-- Tabel foto_laporan
CREATE TABLE foto_laporan (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_laporan      BIGINT UNSIGNED NOT NULL,
    path_foto       VARCHAR(500) NOT NULL,
    keterangan_foto TEXT NULL,
    waktu_unggah    TIMESTAMP NOT NULL,  -- Timestamp_Server
    created_at      TIMESTAMP NULL,
    updated_at      TIMESTAMP NULL,
    FOREIGN KEY (id_laporan) REFERENCES laporan_pekerjaan(id) ON DELETE CASCADE,
    INDEX idx_id_laporan (id_laporan)
);

-- Tabel verifikasi_pekerjaan
CREATE TABLE verifikasi_pekerjaan (
    id                  BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_laporan          BIGINT UNSIGNED NOT NULL UNIQUE,  -- 1 laporan 1 verifikasi
    id_supervisor       BIGINT UNSIGNED NOT NULL,
    status_verifikasi   ENUM('disetujui','minta_revisi','ditolak') NOT NULL,
    catatan_verifikasi  TEXT NULL,
    waktu_verifikasi    TIMESTAMP NOT NULL,  -- Timestamp_Server
    created_at          TIMESTAMP NULL,
    updated_at          TIMESTAMP NULL,
    FOREIGN KEY (id_laporan)    REFERENCES laporan_pekerjaan(id),
    FOREIGN KEY (id_supervisor) REFERENCES users(id),
    INDEX idx_id_laporan (id_laporan),
    INDEX idx_status_verifikasi (status_verifikasi)
);

-- Tabel laporan_area_kotor
CREATE TABLE laporan_area_kotor (
    id                   BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_area              BIGINT UNSIGNED NOT NULL,
    id_pelapor           BIGINT UNSIGNED NOT NULL,
    deskripsi_kondisi    TEXT NOT NULL,
    path_foto            VARCHAR(500) NOT NULL,
    prioritas            ENUM('rendah','normal','tinggi') NOT NULL DEFAULT 'normal',
    status_tindak_lanjut ENUM('baru','diproses','selesai') NOT NULL DEFAULT 'baru',
    waktu_lapor          TIMESTAMP NOT NULL,  -- Timestamp_Server
    catatan_tindak_lanjut TEXT NULL,
    updated_status_at    TIMESTAMP NULL,  -- waktu perubahan status terakhir
    created_at           TIMESTAMP NULL,
    updated_at           TIMESTAMP NULL,
    FOREIGN KEY (id_area)    REFERENCES areas(id),
    FOREIGN KEY (id_pelapor) REFERENCES users(id),
    INDEX idx_id_area (id_area),
    INDEX idx_id_pelapor (id_pelapor),
    INDEX idx_prioritas (prioritas),
    INDEX idx_status_tindak_lanjut (status_tindak_lanjut),
    INDEX idx_waktu_lapor (waktu_lapor)
);
```

### Entity Relationship Diagram

```
users (peran: petugas/supervisor/manajemen)
  │
  ├──< penugasan (id_petugas) >── areas
  │       │
  │       └──< laporan_pekerjaan (id_petugas)
  │                   │
  │                   ├──< foto_laporan
  │                   │
  │                   └──< verifikasi_pekerjaan (id_supervisor) >── users
  │
  └──< laporan_area_kotor (id_pelapor) >── areas

Cardinality:
  users        1──N  penugasan         (seorang petugas punya banyak penugasan)
  areas        1──N  penugasan         (satu area punya banyak penugasan)
  penugasan    1──N  laporan_pekerjaan (satu penugasan bisa ada beberapa laporan revisi)
  laporan_pekerjaan 1──N foto_laporan  (satu laporan bisa punya banyak foto)
  laporan_pekerjaan 1──1 verifikasi_pekerjaan
  areas        1──N  laporan_area_kotor
  users        1──N  laporan_area_kotor
```

---

## Alur Utama Tiap Fitur

### Alur 1: Login

```
Flutter                     Laravel API
  │                             │
  ├─► POST /api/login           │
  │   { email, password }       │
  │                             ├─ Validasi field wajib
  │                             ├─ Auth::attempt(credentials)
  │                             │   ├─ [GAGAL] → 401 { message }
  │                             │   └─ [SUKSES]
  │                             │       ├─ Buat token Sanctum
  │                             │       └─ 200 { token, user{id,nama,peran} }
  │ ◄── 200 { token, user } ────┤
  │                             │
  ├─ Simpan token di local      │
  │  storage Flutter            │
```

### Alur 2: Penugasan oleh Supervisor

```
Supervisor App              Laravel API                  MySQL
  │                             │                          │
  ├─► POST /api/penugasan       │                          │
  │   { id_petugas, id_area,    │                          │
  │     tanggal, jam, instruksi}│                          │
  │                             ├─ Validasi field          │
  │                             ├─ Cek area.status_aktif ──┤► SELECT areas
  │                             │   [nonaktif] → 422       │
  │                             ├─ Cek petugas exists ─────┤► SELECT users
  │                             │   [tdk ada] → 422        │
  │                             ├─ INSERT penugasan ────────┤► INSERT
  │                             │   status='dijadwalkan'   │
  │ ◄── 201 { data: penugasan } ┤                          │
```

### Alur 3: Petugas Scan QR + Submit Laporan

```
Petugas App               Laravel API                  Filesystem + MySQL
  │                             │                             │
  ├─ Scan QR Code               │                             │
  │  (decode qr_code_data)      │                             │
  ├─► GET /api/areas/qrscan/{kode}                            │
  │                             ├─ SELECT area by qr_code_data│
  │                             ├─ SELECT penugasan aktif      │
  │ ◄── 200 { area, penugasan } ┤                             │
  │                             │                             │
  ├─ Isi form + ambil foto      │                             │
  │                             │                             │
  ├─► POST /api/laporan-pekerjaan                             │
  │   { id_penugasan,           │                             │
  │     catatan_pekerjaan,      │                             │
  │     foto[]: file }          │                             │
  │                             ├─ Validasi (foto wajib)      │
  │                             ├─ Cek penugasan milik petugas│
  │                             ├─ waktu_lapor = now()        │
  │                             ├─ Simpan foto ───────────────┤► storage/app/public/
  │                             │   (path per laporan)        │  laporan/{id}/foto_1.jpg
  │                             ├─ INSERT laporan_pekerjaan   │
  │                             ├─ INSERT foto_laporan (N)    │
  │                             ├─ UPDATE penugasan           │
  │                             │   status='dikerjakan'       │
  │ ◄── 201 { data: laporan } ──┤                             │
```

### Alur 4: Verifikasi oleh Supervisor

```
Supervisor App              Laravel API                  MySQL
  │                             │                          │
  ├─► GET /api/verifikasi        │                          │
  │   (laporan belum diverifikasi)                          │
  │ ◄── 200 { data: [...] } ─────┤                          │
  │                              │                          │
  ├─► POST /api/verifikasi/{id}  │                          │
  │   { status_verifikasi,       │                          │
  │     catatan_verifikasi }     │                          │
  │                              ├─ Cek laporan exists       │
  │                              ├─ Cek belum final (disetujui)
  │                              ├─ Validasi catatan wajib   │
  │                              │   jika minta_revisi/ditolak
  │                              ├─ INSERT verifikasi_pekerjaan
  │                              ├─ UPDATE laporan.status_laporan
  │                              ├─ [jika disetujui]:        │
  │                              │   UPDATE penugasan.status='selesai'
  │ ◄── 200 { data: verifikasi } ┤                          │
```

### Alur 5: Laporan Area Kotor

```
Petugas App               Laravel API                  MySQL
  │                             │                          │
  ├─► POST /api/laporan-area-kotor                         │
  │   { id_area, deskripsi,     │                          │
  │     foto: file,             │                          │
  │     prioritas }             │                          │
  │                             ├─ Validasi (foto wajib,   │
  │                             │   prioritas enum valid)  │
  │                             ├─ waktu_lapor = now()     │
  │                             ├─ Simpan foto             │
  │                             ├─ INSERT laporan_area_kotor│
  │                             │   status='baru'          │
  │ ◄── 201 { data: laporan } ──┤                          │
  │                             │                          │
  │  [Supervisor update status] │                          │
  ├─► PATCH /{id}/status        │                          │
  │   { status_tindak_lanjut }  │                          │
  │                             ├─ Validasi transisi valid:│
  │                             │   baru→diproses, diproses→selesai
  │                             ├─ UPDATE status + updated_status_at
  │ ◄── 200 { data: laporan } ──┤                          │
```

### Alur 6: Dashboard Supervisor

```
Supervisor App              Laravel API                  MySQL
  │                             │                          │
  ├─► GET /api/dashboard/penugasan-hari-ini               │
  │                             ├─ SELECT COUNT penugasan  │
  │                             │   WHERE tanggal_tugas = TODAY
  │                             │   GROUP BY status_penugasan
  │ ◄── 200 { dijadwalkan: N,   │                          │
  │           dikerjakan: N,    │                          │
  │           selesai: N }      │                          │
  │                             │                          │
  ├─► GET /api/dashboard/laporan-area-kotor               │
  │                             ├─ SELECT COUNT lak        │
  │                             │   GROUP BY status_tindak_lanjut
  │ ◄── 200 { baru: N,          │                          │
  │           diproses: N,      │                          │
  │           selesai: N }      │                          │
```

### Alur 7: Rekapitulasi Manajemen

```
Manajemen App               Laravel API                  MySQL
  │                             │                          │
  ├─► GET /api/rekap/ringkasan  │                          │
  │   ?dari=2025-01-01          │                          │
  │   &sampai=2025-01-31        │                          │
  │                             ├─ Validasi dari <= sampai │
  │                             ├─ Query aggregate:        │
  │                             │   COUNT total, per status│
  │ ◄── 200 { total, selesai,   │                          │
  │           dijadwalkan,      │                          │
  │           dikerjakan }      │                          │
```

---

## Foto Storage Strategy

### Struktur Penyimpanan

Foto disimpan di Laravel filesystem disk `public` (`storage/app/public`) agar dapat diakses via URL publik melalui symbolic link `public/storage`.

```
storage/app/public/
├── laporan_pekerjaan/
│   └── {id_laporan}/
│       ├── foto_1_<uuid>.jpg
│       ├── foto_2_<uuid>.jpg
│       └── ...
└── laporan_area_kotor/
    └── {id_laporan_area_kotor}/
        └── foto_<uuid>.jpg
```

URL akses: `https://api.rs-mesra.id/storage/laporan_pekerjaan/{id}/{filename}`

### Aturan Upload

| Parameter | Nilai |
|---|---|
| Ukuran maksimum per file | 5 MB |
| Format yang diizinkan | JPEG, PNG, WEBP |
| Minimal foto per laporan pekerjaan | 1 |
| Minimal foto per laporan area kotor | 1 |
| Penamaan file | `{uuid}.{ext}` (hindari collision) |
| Storage driver | `local` (public disk) |

### Implementasi Upload

```php
// LaporanPekerjaanController::store()
$validated = $request->validate([
    'id_penugasan'       => 'required|exists:penugasan,id',
    'catatan_pekerjaan'  => 'nullable|string',
    'foto'               => 'required|array|min:1',
    'foto.*'             => 'required|file|mimes:jpeg,png,webp|max:5120',
]);

foreach ($request->file('foto') as $file) {
    $path = $file->store("laporan_pekerjaan/{$laporan->id}", 'public');
    FotoLaporan::create([
        'id_laporan'  => $laporan->id,
        'path_foto'   => $path,
        'waktu_unggah' => now(),
    ]);
}
```

### Respons URL Foto

API mengembalikan URL lengkap foto dalam respons JSON:

```json
{
  "id": 1,
  "foto": [
    {
      "id": 10,
      "url": "http://localhost/storage/laporan_pekerjaan/1/abc123.jpg",
      "waktu_unggah": "2025-07-10T08:30:00Z"
    }
  ]
}
```

---

## Error Handling

### Konvensi Respons Error

Semua error dikembalikan dalam format JSON konsisten:

```json
{
  "message": "Pesan error yang menjelaskan masalah.",
  "errors": {
    "field_name": ["Pesan validasi field ini."]
  }
}
```

Field `errors` hanya hadir pada HTTP 422 (validation error). HTTP 500 mengembalikan pesan generik tanpa stack trace.

### HTTP Status Code Map

| Kode | Situasi |
|---|---|
| 200 | Sukses (GET, PUT, PATCH) |
| 201 | Sukses buat data baru (POST) |
| 401 | Unauthenticated (token invalid/tidak ada/dicabut) |
| 403 | Unauthorized (peran tidak sesuai, atau akses ke data milik orang lain) |
| 404 | Resource tidak ditemukan |
| 422 | Validasi gagal atau aturan bisnis dilanggar |
| 500 | Internal server error (pesan generik) |

### Global Exception Handler

Di `app/Exceptions/Handler.php`:
- `ValidationException` → 422 dengan daftar field error
- `AuthenticationException` → 401 JSON (override default redirect)
- `AuthorizationException` → 403 JSON
- `ModelNotFoundException` → 404 JSON
- `Throwable` (uncaught) → 500 JSON tanpa detail teknis

### Validasi Transisi Status

| Entitas | Transisi Valid |
|---|---|
| `penugasan.status_penugasan` | `dijadwalkan → dikerjakan → selesai` |
| `laporan_area_kotor.status_tindak_lanjut` | `baru → diproses → selesai` |
| `verifikasi_pekerjaan.status_verifikasi` | Hanya bisa diisi sekali; `disetujui` adalah final (tidak bisa diubah) |

---

## Testing Strategy

Proyek ini menggunakan **Black Box Testing** sesuai spesifikasi. Karena stack Laravel + Flutter, pendekatan testing difokuskan pada:

### 1. API Unit & Feature Tests (PHPUnit + Laravel)

Setiap controller diuji menggunakan Laravel Feature Tests (`tests/Feature/`):

- **AuthTest**: Login valid/invalid, logout, akses tanpa token, akses dengan token dicabut
- **AreaTest**: CRUD area, duplikat nama, nonaktifkan, QR Code
- **PenugasanTest**: Buat penugasan, validasi area nonaktif, filter status
- **LaporanPekerjaanTest**: Submit laporan, validasi foto wajib, ukuran, format
- **VerifikasiTest**: Semua cabang keputusan, laporan sudah final
- **LaporanAreaKotorTest**: Submit, validasi prioritas, transisi status
- **DashboardTest**: Hitungan per status
- **RekapTest**: Periode valid/invalid, agregasi per area

### 2. Property-Based Tests

Lihat bagian **Correctness Properties** di bawah untuk daftar properti yang akan diuji menggunakan pendekatan property-based testing.

**Library**: [joshbrw/laravel-property-tester](https://github.com/joshbrw/laravel-property-tester) atau implementasi manual dengan loop generator di PHPUnit untuk PHP. Alternatif lebih matang: gunakan **Eris** (PHP PBT library).

Setiap property test dijalankan minimum **100 iterasi** dengan data yang di-generate secara acak.

Tag format: `Feature: kebersihan-rs-mesra, Property {N}: {deskripsi}`

### 3. Integration Tests (Black Box)

Menggunakan **Postman Collection** atau **Insomnia** untuk menguji seluruh API endpoint secara end-to-end dengan database test:

- Skenario happy path per fitur
- Skenario error (401, 403, 422, 500)
- Upload foto nyata
- Urutan status (penugasan lifecycle)

### 4. Flutter Widget & Integration Tests

- Widget test untuk tampilan per peran
- Integration test dengan mock HTTP client untuk verifikasi alur login → scan QR → submit laporan

---

## Correctness Properties


*A property adalah karakteristik atau perilaku yang harus selalu berlaku di semua eksekusi sistem yang valid — secara formal, pernyataan tentang apa yang harus dilakukan sistem. Properties menjadi jembatan antara spesifikasi yang dapat dibaca manusia dan garansi kebenaran yang dapat diverifikasi mesin.*

---

### Property 1: Login Round-Trip

*For any* pengguna terdaftar dengan email dan password valid (peran apapun: petugas, supervisor, manajemen), ketika sistem menerima permintaan login dengan kredensial tersebut, respons HARUS mengandung token autentikasi non-null dan data peran pengguna yang sesuai.

**Validates: Requirements 1.1**

---

### Property 2: Kredensial Tidak Valid Selalu Ditolak

*For any* kombinasi email/password yang tidak terdaftar di sistem, permintaan login HARUS selalu menghasilkan HTTP 401, tidak peduli format input (email valid secara sintaks atau tidak, password berbagai panjang).

**Validates: Requirements 1.2**

---

### Property 3: Logout Mencabut Token Secara Permanen

*For any* pengguna yang telah login dan mendapatkan token valid, setelah pengguna melakukan logout, semua permintaan berikutnya ke endpoint terlindungi menggunakan token yang sama HARUS menghasilkan HTTP 401.

**Validates: Requirements 1.3, 1.5**

---

### Property 4: RBAC — Peran Tidak Berwenang Selalu Ditolak

*For any* endpoint yang dibatasi untuk peran tertentu, dan *for any* pengguna dengan peran yang tidak diizinkan, permintaan ke endpoint tersebut HARUS menghasilkan HTTP 403 — berlaku untuk semua kombinasi (endpoint supervisor-only vs. token petugas), (endpoint manajemen-only vs. token supervisor), dan (endpoint petugas/supervisor-only vs. token manajemen).

**Validates: Requirements 2.1, 2.2, 2.3**

---

### Property 5: QR Code Area Selalu Unik

*For any* sekumpulan area yang dibuat secara terpisah (tidak peduli berapa banyak), nilai `qr_code_data` di setiap area HARUS unik — tidak ada dua area yang boleh memiliki nilai QR Code yang sama, dan setiap area yang dibuat HARUS memiliki `qr_code_data` yang non-null dan non-empty.

**Validates: Requirements 3.6**

---

### Property 6: Operasi Tulis Area Mengembalikan Data Terkini

*For any* permintaan pembuatan atau pembaruan area dengan data valid, respons API HARUS mengandung data area yang persis sama dengan yang dikirimkan (nama, jenis, lokasi, deskripsi), sehingga aplikasi dapat memperbarui tampilan tanpa permintaan GET tambahan.

**Validates: Requirements 3.1, 3.3, 11.5**

---

### Property 7: Toggle Status Area Adalah Round-Trip

*For any* area, operasi nonaktifkan → aktifkan HARUS mengembalikan area ke status aktif; dan operasi aktifkan → nonaktifkan HARUS mengembalikan area ke status nonaktif. Status selalu mencerminkan operasi terakhir yang berhasil.

**Validates: Requirements 3.4, 3.5**

---

### Property 8: Penugasan Baru Selalu Dimulai dengan Status 'dijadwalkan'

*For any* kombinasi data penugasan valid (petugas aktif, area aktif, tanggal, jam, instruksi apapun), penugasan yang baru dibuat HARUS selalu memiliki `status_penugasan` = `dijadwalkan`, tidak peduli konten instruksi atau jadwal.

**Validates: Requirements 4.1**

---

### Property 9: Siklus Hidup Penugasan Mengikuti State Machine

*For any* penugasan yang dibuat, urutan transisi status HARUS mengikuti: `dijadwalkan` → `dikerjakan` (saat laporan pertama disubmit) → `selesai` (saat laporan mendapat verifikasi `disetujui`). Tidak ada transisi yang dapat melewati atau membalik urutan ini.

**Validates: Requirements 4.4, 4.5, 7.2**

---

### Property 10: Isolasi Data Petugas

*For any* dua petugas berbeda (A dan B), petugas A yang melakukan GET `/api/penugasan/saya` TIDAK BOLEH mendapatkan penugasan milik petugas B, dan sebaliknya. Demikian pula untuk laporan pekerjaan dan laporan area kotor.

**Validates: Requirements 4.8, 5.5**

---

### Property 11: Filter Penugasan Hanya Mengembalikan Data Sesuai Filter

*For any* filter `status_penugasan` yang diberikan (`dijadwalkan`, `dikerjakan`, atau `selesai`), semua penugasan dalam respons HARUS memiliki status yang persis sama dengan filter — tidak ada penugasan dengan status lain yang boleh muncul dalam hasil.

**Validates: Requirements 4.7**

---

### Property 12: QR Code Scan Round-Trip

*For any* area yang dibuat oleh sistem, memindai nilai `qr_code_data` milik area tersebut (melalui endpoint `/api/areas/qrscan/{kode}`) HARUS mengembalikan detail area yang sama (nama, ID, status) — tidak ada area lain yang boleh dikembalikan untuk kode yang terdaftar.

**Validates: Requirements 5.1**

---

### Property 13: Timestamp Laporan Selalu dari Server

*For any* laporan pekerjaan atau laporan area kotor yang disubmit, nilai `waktu_lapor` yang tersimpan di database dan dikembalikan dalam respons HARUS berasal dari waktu server saat request diterima — nilainya HARUS berada dalam jangka waktu yang wajar (misalnya < 5 detik) dari waktu aktual request, dan TIDAK BOLEH sama dengan nilai timestamp yang dikirimkan oleh klien (jika klien mengirimkan timestamp).

**Validates: Requirements 5.3, 11.4**

---

### Property 14: Laporan Area Kotor Baru Selalu Berstatus 'baru'

*For any* laporan area kotor yang disubmit oleh petugas manapun dengan data valid (area, deskripsi, foto, prioritas valid), laporan yang tersimpan HARUS selalu memiliki `status_tindak_lanjut` = `baru`, tidak peduli nilai prioritas atau konten deskripsi.

**Validates: Requirements 6.1**

---

### Property 15: Nilai Enum Tidak Valid Selalu Ditolak

*For any* permintaan yang menyertakan nilai di luar himpunan enum yang didefinisikan (contoh: `prioritas` di luar `rendah/normal/tinggi`, atau `status_verifikasi` di luar `disetujui/minta_revisi/ditolak`), API HARUS mengembalikan HTTP 422 beserta daftar field yang gagal validasi.

**Validates: Requirements 6.3, 11.1**

---

### Property 16: Verifikasi Non-Approval Wajib Menyertakan Catatan

*For any* permintaan verifikasi dengan status `minta_revisi` atau `ditolak`, jika field `catatan_verifikasi` kosong atau tidak disertakan, API HARUS mengembalikan HTTP 422. Sebaliknya, jika catatan disertakan dan tidak kosong, verifikasi HARUS berhasil disimpan.

**Validates: Requirements 7.3, 7.4, 7.5, 7.6**

---

### Property 17: Laporan yang Sudah Disetujui Tidak Dapat Diverifikasi Ulang

*For any* laporan pekerjaan yang telah mendapatkan verifikasi `disetujui`, semua upaya verifikasi berikutnya (dengan status apapun: disetujui lagi, minta_revisi, atau ditolak) HARUS menghasilkan HTTP 422 — status `disetujui` adalah final dan tidak dapat diubah.

**Validates: Requirements 7.7**

---

### Property 18: State Machine Status Tindak Lanjut Area Kotor

*For any* laporan area kotor, hanya transisi yang valid yang diizinkan: `baru → diproses` dan `diproses → selesai`. Semua transisi lain (misalnya `selesai → baru`, `baru → selesai`, `selesai → diproses`) HARUS menghasilkan HTTP 422. Setiap transisi valid HARUS memperbarui `updated_status_at`.

**Validates: Requirements 8.2, 8.3, 8.4**

---

### Property 19: Hitungan Dashboard Konsisten dengan Data Database

*For any* keadaan database (jumlah penugasan dan laporan area kotor apapun), jumlah yang dikembalikan oleh endpoint dashboard HARUS persis sama dengan COUNT aktual di database untuk hari yang sama dan status yang bersangkutan.

**Validates: Requirements 9.1, 9.2**

---

### Property 20: Rekapitulasi Periode Hanya Menghitung Data dalam Rentang Waktu

*For any* pasangan periode (tanggal_mulai, tanggal_selesai) yang valid (mulai ≤ selesai), data rekapitulasi yang dikembalikan HARUS hanya mencakup penugasan dan laporan dengan `tanggal_tugas` atau `waktu_lapor` dalam rentang [tanggal_mulai, tanggal_selesai] inklusif — data di luar rentang TIDAK BOLEH ikut dihitung.

**Validates: Requirements 10.1, 10.2**

---

### Property 21: Rentang Tanggal Tidak Valid Selalu Ditolak

*For any* pasangan tanggal di mana `tanggal_mulai > tanggal_selesai`, semua endpoint rekapitulasi HARUS mengembalikan HTTP 422 — tidak ada hasil parsial yang boleh dikembalikan untuk rentang tanggal yang tidak logis.

**Validates: Requirements 10.4**

---

### Property 22: Riwayat Kegiatan Selalu Diurutkan Terbaru

*For any* permintaan riwayat kegiatan dalam suatu periode, semua laporan pekerjaan yang disetujui dalam respons HARUS diurutkan berdasarkan `waktu_lapor` secara descending (terbaru di atas) — tidak boleh ada dua item berurutan di mana item berikutnya memiliki `waktu_lapor` lebih baru dari item sebelumnya.

**Validates: Requirements 10.3**

---

### Property 23: Semua Respons API Selalu dalam Format JSON

*For any* request ke endpoint manapun di API (baik yang berhasil maupun yang menghasilkan error — 400, 401, 403, 404, 422, 500), respons HARUS memiliki header `Content-Type: application/json` dan body yang merupakan JSON valid yang dapat di-parse.

**Validates: Requirements 11.2**
