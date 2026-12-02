========================================================================
 e-FINANCE - APLIKASI CATATAN KEUANGAN PRIBADI
 Panduan Membaca Alur Program
========================================================================

Aplikasi ini adalah pencatatan keuangan (expense tracker) berbasis
PHP native + MySQL, tanpa framework dan tanpa Composer. Ada dua peran
pengguna: ADMIN (pengelola sistem) dan KLIEN (pemakai pencatatan).

Dokumen ini menjelaskan: cara menjalankan, struktur file, skema
database, dan alur program dari halaman dibuka sampai session ditutup.


------------------------------------------------------------------------
1. KEBUTUHAN SISTEM
------------------------------------------------------------------------
- XAMPP (Apache + PHP 8 + MySQL/MariaDB)  -> diuji pada PHP 8.2.12
- Node.js 20.19+ atau 22.12+ beserta npm -> hanya untuk frontend
  SPA Vue 3 + Vite (bagian 16); aplikasi PHP lama tidak membutuhkannya
- Browser apa pun
- Koneksi internet hanya untuk grafik Chart.js di dashboard PHP lama
  (dimuat dari CDN). Grafik SPA dibuat lokal, tidak butuh internet.


------------------------------------------------------------------------
2. CARA MENJALANKAN
------------------------------------------------------------------------
1. Letakkan folder project di dalam htdocs:
      C:\xampp\htdocs\expense_tracker
2. Jalankan Apache dan MySQL dari XAMPP Control Panel.
3. Pastikan database bernama "db_keuangan" sudah ada (lihat bagian 4).
4. Buka browser:  http://localhost/expense_tracker/
5. Halaman login: http://localhost/expense_tracker/auth/login.php

Pengaturan koneksi database ada di: config/koneksi.php
   host = localhost | user = root | password = (kosong) | db = db_keuangan

Akun admin TIDAK bisa dibuat dari halaman register. Akun admin harus
sudah ada di tabel users dengan role = 'admin'. Halaman register hanya
membuat akun dengan role 'klien'.

Cara menjalankan versi SPA (Vue 3 + Vite) berbeda dan butuh dua proses;
langkahnya ada di bagian 16 B.


------------------------------------------------------------------------
3. STRUKTUR FILE
------------------------------------------------------------------------
expense_tracker/
|
|-- readme.txt ................. dokumen ini
|-- README.md .................. ringkasan repo + screenshot dashboard
|-- index.php .................. HALAMAN UTAMA (satu file, dua tampilan)
|                                 - role admin  -> dashboard admin
|                                 - role klien  -> dashboard klien
|
|-- docs/
|   |-- screenshots/ ........... dashboard-admin.png, dashboard-klien.png
|                                 (gambar yang tampil di README.md)
|
|-- api/ ....................... endpoint JSON untuk SPA (rincian: bagian 16)
|-- frontend/ .................. SPA Vue 3 + Vite (rincian: bagian 16)
|
|-- config/
|   |-- koneksi.php ............ koneksi mysqli ke db_keuangan
|   |-- session.php ............ BOOTSTRAP SESSION TERPUSAT (baru)
|                                 semua halaman wajib meng-include file ini
|
|-- auth/ ...................... autentikasi & akun
|   |-- login.php .............. form login + verifikasi password + cek blokir
|   |-- register.php ........... pendaftaran akun baru (role klien)
|   |-- logout.php ............. menutup session (hapus data + cookie)
|   |-- cek_session.php ........ guard lama (shim ke config/session.php)
|   |-- edit_target.php ........ atur target anggaran bulanan (klien)
|   |-- hubungi_admin.php ...... kirim pesan/banding & lihat balasan (publik)
|
|-- admin/ ..................... halaman khusus ADMIN
|   |-- tambah_kategori.php .... form tambah master kategori
|   |-- hapus_kategori.php ..... hapus kategori (GET)
|   |-- balas_pesan.php ........ form balas pesan dari klien
|   |-- hapus_pesan.php ........ hapus pesan (GET)
|   |-- detail_user.php ........ ringkasan + riwayat transaksi satu klien
|   |-- toggle_status.php ...... aktif <-> blokir akun klien (GET)
|   |-- hapus_user.php ......... hapus akun pengguna (GET)
|
|-- transaksi/ ................. operasi data transaksi
|   |-- tambah.php ............. INSERT transaksi baru (klien)
|   |-- edit.php ............... UPDATE transaksi siapa saja (admin)
|   |-- edit_klien.php ......... UPDATE transaksi milik sendiri (klien)
|   |-- hapus.php .............. DELETE transaksi (admin)
|   |-- hapus_klien.php ........ DELETE transaksi milik sendiri (klien)
|   |-- ekspor_excel.php ....... unduh laporan .xls (klien)
|   |-- ekspor_pdf.php ......... tampilan cetak / simpan PDF (klien)
|
|-- assets/
    |-- style.css .............. seluruh tampilan
    |-- script.js .............. formatRupiah() + live search tabel


------------------------------------------------------------------------
4. SKEMA DATABASE (db_keuangan)
------------------------------------------------------------------------
Tabel users
   id                INT, primary key, auto increment
   nama              VARCHAR(100)
   email             VARCHAR(100), UNIQUE
   username          VARCHAR(50), UNIQUE  -> nama login singkat (admin / klien)
   password          VARCHAR(255)  -> hash bcrypt (password_hash)
   role              ENUM('admin','klien'), default 'klien'
   created_at        TIMESTAMP
   target_anggaran   DECIMAL(15,2), default 0  (batas pengeluaran klien)
   status            ENUM('aktif','diblokir'), default 'aktif'

Tabel transaksi
   id                INT, primary key
   user_id           INT  -> pemilik transaksi (relasi ke users.id)
   judul             VARCHAR(150)  -> keterangan transaksi
   jenis             ENUM('pemasukan','pengeluaran')
   kategori          VARCHAR(50)   -> NAMA kategori (bukan ID)
   nominal           DECIMAL(15,2)
   tanggal           DATE
   created_at        TIMESTAMP
   Catatan: kategori disimpan sebagai teks, bukan foreign key ke tabel
   kategori. Menghapus master kategori tidak mengubah data transaksi lama.

Tabel kategori
   id                INT, primary key
   nama_kategori     VARCHAR(100), UNIQUE
   -> dipakai sebagai isi dropdown kategori di form transaksi

Tabel pesan_bantuan
   id                INT, primary key
   email_klien       VARCHAR(150)
   nama_klien        VARCHAR(150)
   pesan             TEXT
   balasan           TEXT (NULL jika belum dibalas)
   status_baca       ENUM('belum_dibaca','sudah_dibaca')
   status_pesan      ENUM('menunggu','dibalas')
   created_at        TIMESTAMP


------------------------------------------------------------------------
5. ALUR SESSION (config/session.php)
------------------------------------------------------------------------
Ini bagian terpenting untuk memahami "kenapa halaman bisa/ tidak bisa
dibuka". Semua halaman meng-include config/session.php di baris paling
atas, SEBELUM ada output apa pun.

A. SAAT HALAMAN DIBUKA (menampilkan)
   1. session_start() dijalankan dengan cookie aman:
      nama   : EFINANCE_SESSID
      HttpOnly : ya  (tidak bisa dibaca JavaScript)
      SameSite : Lax (tidak ikut dikirim dari situs lain)
   2. Jika ada session login, sistem memeriksa last_activity:
      - diam lebih dari 1800 detik (30 menit) -> session ditutup,
        pengguna dianggap belum login
      - belum timeout -> last_activity diperbarui ke waktu sekarang
   3. Halaman memanggil guard sesuai kebutuhannya:

      wajib_sesi('auth/login.php')
          -> dipakai index.php. Belum login = dialihkan ke form login.

      wajib_role(['admin'])
          -> seluruh file di admin/, transaksi/edit.php,
             transaksi/hapus.php. Klien yang mencoba membuka akan
             dialihkan ke ../index.php.

      wajib_role(['klien'])
          -> transaksi/tambah.php, edit_klien.php, hapus_klien.php,
             ekspor_excel.php, ekspor_pdf.php, auth/edit_target.php.
             Admin yang mencoba membuka akan dialihkan ke ../index.php.

      wajib_akun_aktif($conn, '../auth/login.php')
          -> mengecek ulang kolom status di tabel users pada SETIAP
             request. Jika akun diblokir admin (atau sudah dihapus),
             session langsung ditutup dan pengguna dikirim ke login.

   4. Data session dibaca lewat helper, bukan $_SESSION langsung:
      sesi_aktif()    -> true/false
      sesi_user_id()  -> id pengguna
      sesi_role()     -> 'admin' / 'klien'
      sesi_nama()     -> nama tampilan

B. SAAT LOGIN (membuka session)
   1. auth/login.php mencari USERNAME atau EMAIL di tabel users
      (prepared statement: WHERE username = ? OR email = ?).
   2. Jika status = 'diblokir' -> login ditolak, muncul tombol
      "Hubungi Admin" menuju auth/hubungi_admin.php.
   3. Jika password_verify() berhasil -> mulai_sesi_pengguna($user):
      - session_regenerate_id(true)  (ID session diganti, anti-pembajakan)
      - user_id, user_nama, user_role, last_activity disimpan
   4. Pengguna diarahkan ke ../index.php.

C. SAAT HALAMAN DITUTUP (menutup session)
   auth/logout.php memanggil akhiri_sesi():
   - $_SESSION dikosongkan
   - cookie EFINANCE_SESSID dikedaluwarsakan
   - session_destroy()
   lalu diarahkan ke login.php.
   Tombol Logout tersedia di navbar index.php, admin/detail_user.php,
   dan admin/balas_pesan.php.

D. SESSION BERAKHIR TANPA LOGOUT
   Halaman login menampilkan pesan "Session Anda telah berakhir" jika
   diarahkan dengan ?pesan=sesi_berakhir, yaitu ketika:
   - session menganggur lebih dari 30 menit, atau
   - akun diblokir/dihapus admin saat sedang login.


------------------------------------------------------------------------
6. ALUR DASHBOARD KLIEN (index.php bagian "else")
------------------------------------------------------------------------
1. Guard session dijalankan (wajib_sesi + wajib_akun_aktif).
2. Ambil target_anggaran milik klien dari tabel users.
3. Ambil transaksi milik klien:
   - tanpa filter: semua transaksi
   - dengan filter: tanggal BETWEEN start_date AND end_date
     (parameter dari form GET "Dari / Sampai")
4. Hitung:
   - total_masuk  = jumlah nominal jenis 'pemasukan'
   - total_keluar = jumlah nominal jenis 'pengeluaran'
   - saldo        = total_masuk - total_keluar
   - proporsi per kategori (kategori tak dikenal masuk "Lainnya")
   - persen_anggaran = total_keluar / target_anggaran * 100 (maks 100%)
     lebih dari 100% -> progress bar merah + peringatan
5. Tampilkan: banner, lalu satu baris dua kolom -> form catat transaksi
   (kolom 4) dan daftar transaksi yang sudah ditambahkan (kolom 8)
   berisi tabel riwayat + filter tanggal + tombol Ekspor Excel / Cetak
   PDF, kemudian widget target anggaran, 3 kartu ringkasan
   (pemasukan, pengeluaran, sisa saldo), dan terakhir grafik bar +
   doughnut (Chart.js).


------------------------------------------------------------------------
7. ALUR CATAT / UBAH / HAPUS TRANSAKSI
------------------------------------------------------------------------
TAMBAH (klien)
   index.php form -> POST transaksi/tambah.php
   -> wajib_role(['klien']) + wajib_akun_aktif()
   -> nominal "400.000" dibersihkan menjadi 400000
      (str_replace titik & koma, lalu cast float)
   -> INSERT INTO transaksi -> redirect ../index.php

UBAH (klien)
   tombol Edit -> transaksi/edit_klien.php?id=...
   -> SELECT ... WHERE id = ? AND user_id = ?  (hanya milik sendiri)
   -> UPDATE ... WHERE id = ? AND user_id = ?  -> redirect index

UBAH (admin)
   tombol Edit di dashboard admin -> transaksi/edit.php?id=...
   -> admin boleh mengubah transaksi milik siapa saja (tanpa user_id)

HAPUS (admin)
   transaksi/hapus.php?id=...  -> DELETE WHERE id = ?

HAPUS (klien)
   transaksi/hapus_klien.php?id=...
   -> DELETE WHERE id = ? AND user_id = ?  (hanya milik sendiri)

Semua penyimpanan memakai prepared statement (bind_param).
Konfirmasi hapus memakai dialog JavaScript confirm().


------------------------------------------------------------------------
8. ALUR DASHBOARD ADMIN (index.php bagian "if admin")
------------------------------------------------------------------------
1. Guard session: wajib_sesi + wajib_akun_aktif.
2. Query global:
   - semua transaksi + nama pemilik (JOIN users)
   - semua users (urut created_at terbaru)
   - semua kategori (urut id)
   - statistik: jumlah transaksi, akumulasi nominal, jumlah klien
   - total pemasukan/pengeluaran seluruh sistem + proporsi kategori
3. Tampilan berurutan:
   a. 3 kartu statistik (Total Klien, Total Transaksi, Akumulasi)
   b. Kotak masuk pesan bantuan klien
      -> tombol Balas (admin/balas_pesan.php?id=...)
      -> tombol Hapus (admin/hapus_pesan.php?id=...)
   c. Dua grafik global (bar pemasukan vs pengeluaran, doughnut kategori)
   d. Master kategori: tambah (admin/tambah_kategori.php),
      hapus (admin/hapus_kategori.php)
   e. Daftar pengguna + pencarian live (filterTabelUser)
      -> Detail  : admin/detail_user.php?id=...  (riwayat + total klien)
      -> Blokir/Aktifkan : admin/toggle_status.php?id=...
      -> Hapus   : admin/hapus_user.php?id=...  (tidak bisa hapus diri sendiri)
   f. Tabel seluruh transaksi semua klien (Edit / Hapus)


------------------------------------------------------------------------
9. ALUR TARGET ANGGARAN (auth/edit_target.php)
------------------------------------------------------------------------
1. Hanya role klien (wajib_role(['klien'])).
2. Form memakai format ribuan (1.500.000) yang dibersihkan di server.
3. Nilai negatif ditolak. 0 berarti "belum diatur".
4. UPDATE users SET target_anggaran = ? WHERE id = ?
5. Nilai ini dipakai index.php untuk progress bar dan peringatan.
   Catatan: perhitungannya memakai total pengeluaran dari data yang
   sedang ditampilkan (tanpa filter = seluruh waktu), bukan khusus
   bulan berjalan.


------------------------------------------------------------------------
10. ALUR PESAN BANTUAN (klien <-> admin)
------------------------------------------------------------------------
KLIEN (auth/hubungi_admin.php - halaman publik, bisa diakses tanpa login
       supaya akun yang diblokir tetap dapat mengirim banding)
   1. Masukkan email akun -> divalidasi harus ada di users role klien.
   2. Tulis pesan -> INSERT ke pesan_bantuan (status 'menunggu').
   3. Halaman yang sama menampilkan riwayat pesan + balasan admin.

ADMIN (index.php "Kotak Masuk Pengajuan")
   1. Melihat semua pesan, urut created_at terbaru.
   2. Balas -> admin/balas_pesan.php?id=...
      -> UPDATE balasan + status_pesan='dibalas'
   3. Hapus -> admin/hapus_pesan.php?id=...


------------------------------------------------------------------------
11. ALUR EKSPOR LAPORAN (klien)
------------------------------------------------------------------------
ekspor_excel.php
   - query transaksi milik klien (mengikuti filter tanggal bila ada)
   - mengirim header Content-Type: application/vnd.ms-excel
   - isi berupa tabel HTML dengan ekstensi .xls (dibuka Excel)

ekspor_pdf.php
   - menyusun laporan rapi lalu otomatis memanggil window.print()
   - pengguna memilih "Save as PDF" pada dialog cetak


------------------------------------------------------------------------
12. RINGKASAN ATURAN HAK AKSES
------------------------------------------------------------------------
Halaman                          | Admin | Klien | Tamu
---------------------------------|-------|-------|------
auth/login.php, register.php     |  ya   |  ya   | ya
auth/hubungi_admin.php           |  ya   |  ya   | ya
index.php (dashboard)            |  ya   |  ya   | tidak
admin/*  (semua file)            |  ya   | tidak | tidak
transaksi/tambah.php             | tidak |  ya   | tidak
transaksi/edit_klien.php         | tidak |  ya   | tidak
transaksi/hapus_klien.php        | tidak |  ya   | tidak
transaksi/ekspor_excel.php       | tidak |  ya   | tidak
transaksi/ekspor_pdf.php         | tidak |  ya   | tidak
transaksi/edit.php, hapus.php    |  ya   | tidak | tidak
auth/edit_target.php             | tidak |  ya   | tidak
auth/logout.php                  |  ya   |  ya   | ya (tanpa efek)


------------------------------------------------------------------------
13. AKUN DEFAULT
------------------------------------------------------------------------
   Role   | Username | Password | Email
   -------|----------|----------|---------------------
   Admin  | admin    | admin    | admin123@gmail.com
   Klien  | klien    | klien    | klien123@gmail.com

   Halaman register hanya membuat akun role klien. Akun admin dibuat
   manual di database. Password disimpan sebagai hash bcrypt, jadi ubah
   password lewat aplikasi/database memakai password_hash().


------------------------------------------------------------------------
14. CATATAN TEKNIS & KETERBATASAN YANG DIKETAHUI
------------------------------------------------------------------------
1. Halaman PHP lama belum punya proteksi token CSRF; operasi
   hapus/blokir di sana memakai tautan GET (?id=...), sehingga bisa
   dipicu dari halaman lain. Khusus endpoint JSON di api/ yang dipakai
   SPA, POST/PUT/DELETE sekarang wajib header X-CSRF-Token (lihat §16 C).
2. Nominal di form diisi sebagai teks berformat ribuan lalu dibersihkan
   di server; validasi sisi server masih minimal (belum ada cek > 0
   di transaksi/tambah.php).
3. Parameter start_date / end_date disisipkan ke dalam href tombol
   ekspor tanpa urlencode.
4. auth/hubungi_admin.php hanya memvalidasi email yang terdaftar,
   belum memverifikasi bahwa pengirim benar pemilik email tersebut.
5. Field kategori pada transaksi berupa teks bebas, bukan relasi ke
   tabel kategori.
6. Grafik memerlukan akses internet (Chart.js dari CDN).
7. config/koneksi.php memakai user root tanpa password - sesuai
   lingkungan XAMPP lokal, jangan dipakai apa adanya di hosting.
8. Folder project ini sudah menjadi repository Git dan terhubung ke
   GitHub di branch main:
   https://github.com/lintangramadhan397/PencatatanKeuangan.git
   Yang di-commit hanya kode sumber dan dokumentasi. File yang
   diabaikan lewat .gitignore: frontend/node_modules/, frontend/dist/,
   *.log, screenshot uji di root (/*.png), dan db_keuangan_backup_*.sql
   (berisi data asli, jangan diunggah). Gambar di docs/screenshots/
   tetap ikut karena aturan /*.png hanya berlaku untuk root.

------------------------------------------------------------------------
15. BACKUP & RESTORE DATABASE
------------------------------------------------------------------------
Ada DUA file SQL di folder project. Perannya berbeda, jangan tertukar:

   database.sql
      STRUKTUR saja (4 tabel kosong) + akun default admin/klien + 12
      kategori awal. Dipakai untuk MEMBUAT database dari nol di komputer
      lain atau setelah "DROP DATABASE". Aman dijalankan berulang:
      memakai CREATE TABLE IF NOT EXISTS + INSERT IGNORE, jadi data yang
      sudah ada TIDAK dihapus.

   db_keuangan_backup_2026-11-25.sql
      ISI DATA asli hasil mysqldump (users, kategori, transaksi,
      pesan_bantuan beserta id dan AUTO_INCREMENT-nya). Dipakai untuk
      MEMULIHKAN data. Berisi DROP TABLE IF EXISTS, jadi saat dijalankan
      tabel lama akan DITIMPA isi backup.

Ringkasnya: database.sql = bangun rumah kosong, backup = pindahkan
seluruh isi rumah.

A. MEMBUAT BACKUP (jalankan di folder project, satu baris utuh)
   C:\xampp\mysql\bin\mysqldump.exe -u root --default-character-set=utf8mb4 --single-transaction --routines --events --add-drop-table --complete-insert db_keuangan > db_keuangan_backup_2026-11-25.sql

   Ganti tanggal pada nama file setiap kali backup. Gunakan nama baru,
   jangan menimpa backup lama, supaya masih ada salinan sebelumnya.
   Opsi yang dipakai: --single-transaction (data terbaca konsisten),
   --add-drop-table (restore bersih), --complete-insert (nama kolom
   eksplisit), utf8mb4 (karakter seperti "&" tidak rusak).

B. MEMULIHKAN DARI BACKUP
   C:\xampp\mysql\bin\mysql.exe -u root db_keuangan < db_keuangan_backup_2026-11-25.sql

   Database db_keuangan harus sudah ada. Kalau belum:
   C:\xampp\mysql\bin\mysql.exe -u root -e "CREATE DATABASE db_keuangan CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

C. LEWAT PHPMYADMIN (tanpa terminal)
   Backup : pilih db_keuangan -> tab Export -> Go -> simpan file .sql
   Restore: pilih db_keuangan -> tab Import -> pilih file .sql -> Go

D. CARA MEMBUKTIKAN BACKUP BERGUNA
   Import file backup ke database percobaan, lalu bandingkan:
   C:\xampp\mysql\bin\mysql.exe -u root -e "CREATE DATABASE cek_restore;"
   C:\xampp\mysql\bin\mysql.exe -u root cek_restore < db_keuangan_backup_2026-11-25.sql
   C:\xampp\mysql\bin\mysql.exe -u root -e "CHECKSUM TABLE db_keuangan.transaksi, cek_restore.transaksi;"
   Angka checksum kedua database harus sama, lalu hapus database uji:
   C:\xampp\mysql\bin\mysql.exe -u root -e "DROP DATABASE cek_restore;"

E. CATATAN PENTING
   1. Lakukan backup SEBELUM mengubah kode atau struktur database.
   2. File backup memuat hash password dan data pribadi klien. Jangan
      diunggah ke repository publik atau dibagikan sembarangan.
   3. File backup tidak bisa menggantikan database.sql: backup tidak
      menjelaskan cara aplikasi dipasang, hanya menyalin isi database.

------------------------------------------------------------------------
16. MIGRASI KE VUE 3 (SPA) - STATUS & CARA MENJALANKAN
------------------------------------------------------------------------
Aplikasi PHP lama tetap utuh dan masih bisa dipakai. Di sampingnya ada
versi SPA (Single Page Application) Vue 3 yang memakai DATABASE YANG SAMA
(db_keuangan) lewat API JSON di folder api/.

A. STRUKTUR BARU
   api/                 endpoint JSON (tidak pernah mencetak HTML)
     bootstrap.php      session + koneksi + helper balasan JSON + guard CSRF
     login.php, logout.php, session.php
     kategori.php       master kategori (GET semua login, tulis admin)
     transaksi.php      transaksi + ringkasan + filter bulan/rentang, perbandingan + tren 12 bulan
     users.php          admin: daftar/detail/status/hapus pengguna
     statistik.php      admin: statistik global per bulan + proporsi kategori + tren 12 bulan
     target.php         klien: target anggaran
     pesan.php          pesan bantuan (wajib login: klien hanya melihat riwayat
                        miliknya, admin melihat semua; identitas dari session)
     register.php       pendaftaran akun klien (publik)

   frontend/            SPA Vue 3 + Vite + Vue Router + Pinia
     src/views/         Login, Register, Dashboard (klien/admin), Target,
                        Detail Pengguna, Pusat Bantuan
     src/components/    form & tabel transaksi, widget anggaran, grafik,
                        kelola kategori, daftar pengguna, kotak pesan
     src/api/client.js  pembungkus fetch (cookie session + header
                        X-CSRF-Token ikut terkirim)
     src/stores/auth.js status login terpusat (Pinia)
     src/utils/         format Rupiah/tanggal, warna kategori, ekspor

B. CARA MENJALANKAN (dua terminal)
   1. Backend PHP. Kalau Apache XAMPP hidup, cukup buka
      http://localhost/expense_tracker/. Kalau Apache mati, jalankan dari
      folder project:
         C:\xampp\php\php.exe -S 127.0.0.1:8000 -t .
   2. Frontend (butuh Node.js 20.19+ atau 22.12+, syarat Vite 7):
         cd frontend
         npm install          (sekali saja)
         API_TARGET=http://127.0.0.1:8000 npm run dev
      Buka http://127.0.0.1:5173/
      Tanpa API_TARGET, proxy memakai http://localhost/expense_tracker
      (Apache).
   3. Build produksi: cd frontend && npm run build  -> frontend/dist

C. STATUS FITUR YANG SUDAH DIPINDAHKAN KE SPA
   [x] Login, logout, cek session, deteksi akun diblokir
   [x] Register akun klien
   [x] Dashboard klien: catat/ubah/hapus transaksi, pemilih bulan,
       pencarian, target anggaran (progress selalu bulan berjalan),
       perbandingan pengeluaran per kategori vs bulan lalu, grafik tren
       12 bulan pemasukan vs pengeluaran, 3 kartu ringkasan bulan
       terpilih, grafik batang + doughnut, ekspor Excel & cetak PDF
   [x] Dashboard admin: pemilih bulan untuk statistik global, grafik
       global, tabel seluruh transaksi, dan perbandingan pengeluaran per
       kategori vs bulan lalu, grafik tren 12 bulan pemasukan vs
       pengeluaran; kotak pesan (balas/hapus), kelola kategori
       (tambah/ubah/hapus), daftar pengguna (cari, detail, blokir/aktifkan,
       hapus), kelola transaksi semua klien (ubah/hapus), ekspor laporan
   [x] Pusat bantuan klien (kirim pesan + lihat balasan admin)
   [x] Identitas pengirim pesan bantuan diambil dari session (user_id) yang
       di-join ke tabel users, bukan dari email yang diketik di form. Status
       akun tidak diperiksa saat kirim, supaya klien yang baru diblokir tetap
       bisa mengirim banding dengan session yang masih ada.
   [x] Token CSRF untuk POST/PUT/DELETE di api/. Token 32 byte per session
       dibuat server (csrf_token() di api/bootstrap.php) dan dikirim lewat
       /api/session.php serta /api/login.php. Frontend menyimpannya di
       src/api/client.js dan mengirim balik header X-CSRF-Token; server
       membandingkannya dengan hash_equals() dan menjawab 403 code
       "csrf_tidak_valid" bila beda/kosong. Header diperiksa oleh
       wajib_json() (POST/PUT) dan wajib_csrf() (DELETE). Bila token
       kedaluwarsa, client.js mengambil token baru sekali lalu mengulang
       permintaan. Lapisan lain tetap ada: POST/PUT wajib JSON +
       cookie session SameSite Lax.

D. ATURAN KEAMANAN API
   - Semua endpoint data wajib login; memakai session yang sama
     (EFINANCE_SESSID) dengan aplikasi lama, termasuk idle timeout
     30 menit.
   - Klien hanya bisa membaca/mengubah/menghapus transaksi miliknya
     (WHERE user_id = session). Baris milik user lain dijawab 404 supaya
     keberadaannya tidak bocor.
   - POST transaksi selalu memakai user_id dari session, bukan dari body.
   - Admin tidak bisa memblokir/menghapus akunnya sendiri.
   - Menghapus pengguna ikut menghapus transaksi miliknya dalam satu
     transaksi database.
   - Password tidak pernah dikirim ke browser (payload_user).
   - POST/PUT/DELETE wajib menyertakan header X-CSRF-Token yang cocok
     dengan token di session (didapat dari /api/session.php atau
     /api/login.php). Tanpa token atau token salah dijawab
     403 { code: "csrf_tidak_valid" }. GET tidak butuh token.
   - Token dibuat ulang saat session baru dibuat dan ikut hilang saat
     logout/session dihancurkan, jadi tidak bisa dipakai ulang.

E. CATATAN
   - File PHP lama TIDAK dihapus/diubah; halaman lama tetap berfungsi.
   - Grafik SPA dibuat dengan komponen SVG/CSS sendiri, jadi tidak butuh
     CDN Chart.js seperti index.php.
   - Ekspor Excel/PDF di SPA dibuat di browser dari data yang sudah dimuat.

========================================================================
 Selesai. Versi PHP lama: login -> index.php -> guard session ->
 dashboard sesuai role -> aksi transaksi -> logout.
 Versi SPA: login -> http://127.0.0.1:5173/ -> dashboard Vue -> logout.
========================================================================
