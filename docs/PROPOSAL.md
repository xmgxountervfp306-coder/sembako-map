# Proposal Ringkas — Aplikasi Pemetaan Harga dan Stok Sembako Masyarakat

**Anggota:** (isi nama, NIM, kelas)  **Repositori:** (isi tautan GitHub)

**Latar belakang.** Harga dan ketersediaan sembako berbeda antar pasar dan berubah cepat, sementara masyarakat sulit membandingkannya dan pemerintah daerah sulit mendeteksi lonjakan harga atau stok kritis secara dini.

**Tujuan & pengguna.** Menyediakan peta dan perbandingan harga/stok sembako. Pengguna: masyarakat (publik/pelapor), petugas pasar (input & verifikasi), admin (pengelolaan master data).

**Fitur inti & aturan bisnis.** Lihat README (bagian Fitur dan Aturan bisnis).

**ERD awal & endpoint.** Lihat `docs/ERD.md` dan tabel endpoint pada README (≥ 10 endpoint).

**Teknologi.** Laravel, MySQL/MariaDB, Git/GitHub, Postman; UAS: Bootstrap/Tailwind, Leaflet, Sanctum, PHPUnit.

**Pembagian tugas (contoh 4 anggota).**
| Anggota | Tanggung jawab |
|---|---|
| A | Migration, seeder, relasi Eloquent, ERD |
| B | Routing, controller CRUD (wilayah, pasar, kategori, komoditas), aturan bisnis harga & stok |
| C | Form Request, autentikasi, RBAC/middleware, kepemilikan pasar, keamanan |
| D | Laporan warga, endpoint peta/perbandingan/tren, Postman, README & dokumentasi |

**Rencana milestone.** P1–3 proposal & repo; P4–7 database, CRUD, keamanan, API; P8 rilis `uts-v1.0`; P9–11 UI & integrasi; P12–15 pengujian, deployment, dokumentasi; P16 rilis `uas-v1.0`.
