# e-FINANCE — Aplikasi Pencatatan Keuangan

Aplikasi pencatatan keuangan pribadi dengan dua peran: **admin** (mengelola sistem) dan **klien** (mencatat pemasukan/pengeluaran). Terdiri dari backend PHP native tanpa framework dan frontend SPA Vue 3 di atas database MySQL yang sama.

## Stack

- **PHP native 8** (tanpa framework, tanpa Composer) + MySQL/MariaDB
- **Vue 3 + Vite** (Vue Router, Pinia) sebagai SPA
- **API JSON** di folder `api/` — semua endpoint data wajib login (session PHP yang sama dengan aplikasi lama)
- Grafik dibuat dengan SVG/CSS sendiri, tanpa CDN

## Fitur utama

**Klien**
- Catat, ubah, dan hapus transaksi pribadi
- Ringkasan pemasukan, pengeluaran, dan saldo per bulan
- Target anggaran bulanan dengan progress bar dan peringatan
- Perbandingan pengeluaran per kategori vs bulan lalu, grafik tren 12 bulan
- Pencarian transaksi, ekspor Excel, dan cetak/simpan PDF
- Pusat bantuan untuk mengirim pesan ke admin

**Admin**
- Statistik global per bulan, grafik batang dan doughnut
- Riwayat seluruh transaksi semua klien (ubah/hapus)
- Daftar pengguna: cari, detail, blokir/aktifkan, hapus
- Kelola kategori dan kotak masuk pesan bantuan

## Screenshot aplikasi

| Dashboard admin | Dashboard klien |
|---|---|
| ![Dashboard admin](docs/screenshots/dashboard-admin.png) | ![Dashboard klien](docs/screenshots/dashboard-klien.png) |

## Cara menjalankan

Prasyarat: XAMPP (Apache + PHP 8 + MySQL/MariaDB) dan Node.js 20.19+ atau 22.12+ (syarat Vite 7).

1. **Letakkan proyek** di dalam `htdocs`, misalnya `C:\xampp\htdocs\expense_tracker`.
2. **Nyalakan Apache dan MySQL** dari XAMPP Control Panel.
3. **Impor database**: buka phpMyAdmin → tab **Import** → pilih `database.sql` → **Go**.
   Skrip ini aman dijalankan berulang (memakai `CREATE TABLE IF NOT EXISTS`), tidak menghapus data lama.
   Pengaturan koneksi ada di `config/koneksi.php` (`localhost`, user `root`, tanpa password, database `db_keuangan`).
4. **Jalankan frontend**:
   ```bash
   cd frontend
   npm install
   API_TARGET=http://localhost/expense_tracker npm run dev
   ```
   Buka http://127.0.0.1:5173/

   Jika Apache tidak dipakai, backend bisa dijalankan sendiri dengan PHP built-in server:
   ```bash
   C:\xampp\php\php.exe -S 127.0.0.1:8000 -t .
   ```
   lalu jalankan Vite dengan `API_TARGET=http://127.0.0.1:8000 npm run dev`.

5. **Build produksi** (opsional): `cd frontend && npm run build` → hasil di `frontend/dist`.

Aplikasi PHP versi lama tetap berfungsi dan bisa dibuka langsung di http://localhost/expense_tracker/ setelah login.

## Akun demo

| Peran | Username | Password |
|-------|----------|----------|
| Admin | `admin` | `admin` |
| Klien | `klien` | `klien` |

Akun admin tidak bisa dibuat dari halaman register (register hanya membuat akun klien).

## Panduan lengkap

Penjelasan alur program, struktur file, skema database, aturan hak akses, dan tata cara backup/restore ada di **[readme.txt](readme.txt)**.
