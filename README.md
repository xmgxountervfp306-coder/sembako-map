# Peta Harga & Stok Sembako Masyarakat

Aplikasi web untuk memetakan harga dan ketersediaan stok sembako (beras, minyak, gula, telur, daging, cabai, bawang, dll.) di pasar dan toko dalam satu kota, sehingga masyarakat dapat membandingkan harga dan petugas dapat memantau lonjakan harga serta stok kritis.

Mata kuliah Pengembangan Web (IT23310) — Universitas Mega Buana Palopo. **Milestone 1 (UTS): back-end + RESTful API.**

## Fitur

| Kelompok | Fitur |
|---|---|
| Publik | Peta pasar (GeoJSON) dengan harga/stok per komoditas; perbandingan harga antar pasar (termurah, termahal, rata-rata); tren harga harian; daftar pasar/komoditas; kirim laporan harga/stok warga |
| Petugas | Catat/ubah/hapus harga di pasar yang dikelola; kelola stok (status otomatis aman/menipis/kosong); verifikasi laporan warga; dashboard & peringatan stok kritis |
| Admin | Semua fitur petugas pada seluruh pasar + CRUD wilayah, pasar, kategori, komoditas, dan akun pengguna |

### Aturan bisnis (selain CRUD)
1. **Harga melebihi harga acuan (HET/HAP)** ditandai otomatis (`is_above_reference`).
2. **Satu harga per pasar–komoditas–hari**; duplikat ditolak (409), perubahan lewat `PUT`.
3. **Status stok dihitung otomatis**: `kosong` (≤0), `menipis` (≤ ambang minimum), `aman`.
4. **Persetujuan laporan warga** berjalan dalam satu transaksi DB: membuat catatan harga bersumber `warga` dan memperbarui info stok; laporan yang sudah diproses tidak dapat diproses ulang (409).
5. **Kepemilikan pasar**: petugas hanya dapat mengelola pasar yang ditugaskan kepadanya (403 untuk pasar lain); pasar nonaktif tidak dapat dicatat harganya.
6. Pasar/wilayah/kategori yang masih memiliki data turunan tidak dapat dihapus (409).

## Peran pengguna
| Role | Keterangan | Hak akses |
|---|---|---|
| `masyarakat` | Pengguna umum (registrasi mandiri) | Peta, pencarian toko terdekat, kalkulator, pasar murah, kirim laporan |
| `petugas` | **Penjual**/pengelola toko (registrasi mandiri) | Kelola toko, harga, stok, dan verifikasi laporan **untuk tokonya sendiri** |
| `admin` | Administrator (dibuat seeder) | Semua data, termasuk master data dan akun |

## Fitur sesuai rancangan soal
- **Real-time stok:** `GET /api/markets/{id}/stocks` mengembalikan stok terkini beserta `updated_at` dan `as_of`; klien memperbarui lewat polling.
- **Pencarian toko dan rute terdekat:** `GET /api/markets/nearby?lat=&lng=&radius_km=&q=&commodity_id=&sort=distance|price` menghitung jarak (Haversine) dan memberi `route_url` (Google Maps).
- **Kalkulator perbandingan harga:** `POST /api/calculator/compare` menghitung total daftar belanja di tiap pasar, menandai barang yang tidak tersedia, menentukan pasar termurah, dan menghitung penghematan maksimum.
- **Informasi pasar murah:** `GET /api/cheap-markets` memeringkat pasar berdasarkan indeks harga terhadap rata-rata seluruh pasar (indeks < 1 = lebih murah).
- **Validasi stok:** status stok otomatis (aman/menipis/kosong), validasi kecukupan stok pada kalkulator, dan penolakan input stok tidak valid.
- **Login dan registrasi:** `POST /api/auth/register` (role `masyarakat` atau `petugas`; admin tidak bisa mendaftar sendiri) lalu login otomatis.

## Teknologi
Laravel 11/12 (PHP ≥ 8.2), MySQL/MariaDB, Git/GitHub, Postman. Autentikasi sesi + RBAC (`admin`, `petugas`); password di-hash (cast `hashed`); CSRF aktif untuk rute web (endpoint `/api/*` dikecualikan pada UTS agar dapat diuji lewat Postman; token Sanctum direncanakan di UAS).

## Instalasi
```bash
composer create-project laravel/laravel sembako-map
cd sembako-map
# salin isi folder proyek ini (app, bootstrap, database, routes, postman, docs) ke dalam proyek, timpa file yang sama
# atur .env mengikuti .env.example.snippet, buat database `sembako_map`
php artisan migrate:fresh --seed
php artisan serve
```
Akun uji (dummy, password `password`): `admin@sembako.test`, `petugas1@sembako.test` (penjual/pengelola pasar 1–2), `petugas2@sembako.test` (pasar 3–4), `warga@sembako.test` (masyarakat).

## Pengujian API
Impor `postman/sembako-api.postman_collection.json`, set `baseUrl` (default `http://127.0.0.1:8000`), lalu jalankan folder 1→4 secara berurutan (cookie sesi disimpan Postman). Ulangi `migrate:fresh --seed` sebelum menjalankan ulang seluruh koleksi. Koleksi mencakup kasus sukses dan gagal (422, 401, 403, 404, 409).

## Daftar endpoint
Prefix `/api`. 🌐 publik · 🔐 login · 👑 admin.

| Method & URI | Akses | Keterangan |
|---|---|---|
| POST `/auth/login` · POST `/auth/logout` · GET `/auth/me` | 🌐/🔐 | Sesi |
| GET `/map?commodity_id=` | 🌐 | GeoJSON pasar + harga/stok terbaru |
| GET `/commodities`, `/commodities/{id}` | 🌐 | Filter `search`, `category_id` |
| GET `/commodities/{id}/compare` · `/trend?days=&market_id=` | 🌐 | Perbandingan & tren harga |
| GET `/markets`, `/markets/{id}` · GET `/regions` · GET `/categories` | 🌐 | Data master (baca) |
| POST `/reports` | 🌐 | Laporan warga (throttle 5/menit) |
| GET `/dashboard` | 🔐 | Ringkasan (sesuai role) |
| GET/POST `/prices` · GET/PUT/DELETE `/prices/{id}` | 🔐 | Filter `market_id, commodity_id, from, to, above_reference` |
| GET `/stocks` · GET `/stocks/critical` · PUT `/markets/{m}/stocks/{c}` | 🔐 | Stok |
| GET `/reports`, `/reports/{id}` · POST `/reports/{id}/approve` · `/reject` | 🔐 | Verifikasi laporan |
| POST/PUT/DELETE `/categories`, `/commodities`, `/markets`, `/regions` (+ GET `/regions/{id}`, `/categories/{id}`) | 👑 | CRUD master |
| apiResource `/users` | 👑 | Kelola akun |

Status code: 200/201 sukses, 204 hapus, 401 belum login, 403 tanpa izin, 404 tidak ditemukan, 409 konflik aturan bisnis, 422 validasi gagal.

## Rencana UAS
Antarmuka responsif (Bootstrap/Tailwind + Leaflet untuk peta) yang mengonsumsi API via Fetch/Axios; Laravel Sanctum token; unit test (mis. `Stock::statusFor`, `Price::exceeds`) dan feature test (login, RBAC, approve laporan, validasi); optimasi N+1/indeks; deployment publik; dokumentasi API.

## Catatan data & AI
Seluruh data seeder adalah **sintetis**; harga acuan dan koordinat hanya contoh demonstrasi. Penggunaan AI dicatat pada `docs/LOGBOOK.md`.
