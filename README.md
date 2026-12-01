# Sistem Basis Data Pengelolaan Program Literasi AI (AI Ready ASEAN)

Aplikasi web CRUD berbasis **PHP Native** dan **PostgreSQL** untuk mendukung pengelolaan data program literasi kecerdasan buatan (AI) oleh **PT Kaizen Collaborative Impact**. Proyek ini merupakan implementasi **Tugas Proyek Fase 4 — Mata Kuliah Basis Data (Ilmu Komputer, IPB University)**.

## Anggota Kelompok 14
* **Alliqa Ananta Amsyir** (M0403251038)
* **Khaira Ahza Aufaddina** (M0403251090)
* **Timothy Jeconia Aryaputra Sitorus** (M0403251151)
* **Daisha Nizrina Asri** (M0403251196)

## Proses Bisnis Utama & Fitur CRUD
Aplikasi memfokuskan pada proses bisnis **Manajemen Pendaftaran & Keikutsertaan Peserta Program** (`Institusi`, `Peserta`, `Program`, dan `Keikutsertaan`) serta mendukung pengelolaan ke seluruh 12 tabel hasil normalisasi 3NF:
* **Autentikasi (`index.php`, `logout.php`):** Verifikasi login langsung ke user DBMS PostgreSQL (`pg_connect`).
* **Read (`dashboard.php`):** Menampilkan daftar data per tabel secara dinamis dengan navigasi dropdown 12 tabel.
* **Create (`form.php`):** Menambahkan data baru dilengkapi dropdown otomatis untuk *Foreign Key* dan validasi *domain constraint*.
* **Update (`form.php`):** Memperbarui data yang tersimpan dengan mengunci kolom *Primary Key* (`readonly`).
* **Delete (`dashboard.php`):** Menghapus data dengan konfirmasi dialog JavaScript (`confirm()`) serta penanganan error `ON DELETE RESTRICT`.

## Cara Menjalankan Aplikasi
1. **Setup Database PostgreSQL:**
   * Buat database baru bernama `ai_ready_asean` di DBeaver atau pgAdmin.
   * Jalankan seluruh isi file `ai_ready_asean.sql` untuk membuat tabel dan data awal.
2. **Setup Web Server (XAMPP):**
   * Salin seluruh file proyek ke dalam folder `C:\xampp\htdocs\ai_ready_asean_lab\`.
   * Pastikan ekstensi `extension=pgsql` dan `extension=pdo_pgsql` aktif di file `php.ini` XAMPP, lalu jalankan modul **Apache**.
3. **Akses Aplikasi:**
   * Buka `http://localhost/ai_ready_asean_lab/index.php` di browser.
   * Login menggunakan **Username** (contoh: `postgres`) dan **Password** PostgreSQL lokal pada perangkat Anda.
