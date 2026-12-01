# Kamus Sistem: SPK Pemilihan Smartphone (Metode AHP–TOPSIS)

Dokumen ini adalah buku panduan lengkap untuk proyek **Sistem Pendukung Keputusan (SPK) Pemilihan Smartphone Terbaik** yang dibangun menggunakan **React (Frontend)**, **PHP Native (Backend)**, dan **MySQL XAMPP (Database)**. Gunakan dokumen ini untuk memahami struktur kode, susunan database, kontrak API, hingga penjelasan rumus saat presentasi ke dosen.

---

## Navigasi Cepat (Klik Judul Bagian untuk Langsung Menuju Lokasi)

| No | Bagian Dokumentasi | Isi Utama yang Dijelaskan |
| :---: | :--- | :--- |
| **1** | **[Gambaran Umum & Akun Uji Awal](#1-gambaran-umum--akun-uji-awal)** | Cara kerja React $\leftrightarrow$ PHP $\leftrightarrow$ MySQL, pembagian 3 peran, dan akun login default. |
| **2** | **[Struktur Folder & Fungsi Setiap File](#2-struktur-folder--fungsi-setiap-file)** | Susunan folder `backend/` & `frontend/` beserta fungsi singkat setiap file. |
| **3** | **[Skema Database & 50 Data Awal SQL](#3-skema-database--50-data-awal-sql)** | Skrip SQL siap impor berisi 8 tabel, akun awal, 6 kriteria, dan 50 HP (`A01–A50`). |
| **4** | **[Kontrak API JSON (PHP Native)](#4-kontrak-api-json-php-native)** | Daftar lengkap endpoint PHP, header token, parameter input, dan format output JSON. |
| **5** | **[Alur Rumus AHP & TOPSIS di Backend](#5-alur-rumus-ahp--topsis-di-backend)** | Urutan perhitungan matematis AHP dan TOPSIS untuk dicocokkan dengan hitungan manual. |
| **6** | **[Daftar Halaman & Aturan Validasi Sistem](#6-daftar-halaman--aturan-validasi-sistem)** | Pemetaan rute halaman Publik, Pengguna, Admin, serta aturan validasi bisnis. |

---

## 1. Gambaran Umum & Akun Uji Awal

Arsitektur aplikasi ini memisahkan **tampilan antarmuka (React)** dari **mesin rumus dan database (PHP Native + MySQL XAMPP)** tanpa menggunakan *framework* atau *library* berat (tanpa Composer). Tujuannya agar ukuran proyek ringan, mudah dijalankan di komputer mana pun, dan logika rumusnya mudah dibaca baris demi baris.

```text
+-----------------------+       HTTP Request (JSON / CSV)       +---------------------------+
|   FRONTEND (React)    | ------------------------------------> |  BACKEND (PHP Native)     |
|  - Vite + Komponen    |                                       |  - Validasi Token & Role  |
|  - Matriks Saaty 1-9  | <------------------------------------ |  - Mesin Rumus AHP        |
|  - Grafik & Tabel     |       HTTP Response (JSON / CSV)      |  - Mesin Rumus TOPSIS     |
+-----------------------+                                       +---------------------------+
                                                                              |
                                                                              | mysqli (SQL)
                                                                              v
                                                                +---------------------------+
                                                                |  DATABASE (MySQL XAMPP)   |
                                                                |  - db_spk_smartphone      |
                                                                |  - 8 Tabel & 50 Data HP   |
                                                                +---------------------------+
```

### Kredensial Akun Default (Tersedia Setelah Impor `database.sql`)

| Peran | Email Login | Password | Hak Akses Utama |
| :--- | :--- | :--- | :--- |
| **Admin** | `admin@spk.test` | `admin123` | Kelola 6 kriteria, kelola 50 smartphone, import CSV, matriks nilai, kelola pengguna, lihat/hapus semua riwayat. |
| **Pengguna** | `user@spk.test` | `user123` | Isi perbandingan AHP ($CR \le 0,1$), jalankan filter & ranking TOPSIS, lihat langkah hitung, katalog, riwayat & ekspor CSV. |
| **Tamu** | *(Belum Login)* | — | Hanya dapat membuka halaman `/login`, `/register`, dan `/forgot-password`. |

---

## 2. Struktur Folder & Fungsi Setiap File

Struktur direktori dibuat ringkas agar setiap file memiliki satu tugas spesifik yang mudah dijelaskan.

```text
spk-smartphone/
├── INSTALASI.md                        # Panduan perintah pembangunan proyek dari 0
├── KAMUS_SISTEM.md                     # Kamus arsitektur, SQL, API, dan rumus (dokumen ini)
│
├── backend/                            # Dijalankan oleh server Apache XAMPP
│   ├── database.sql                    # Struktur 8 tabel + akun awal + 6 kriteria + 50 HP (A01-A50)
│   ├── config/
│   │   ├── cors.php                    # Mengizinkan akses lintas port (React 5173 -> Apache 80)
│   │   ├── koneksi.php                 # Membuka koneksi mysqli ke database db_spk_smartphone
│   │   └── auth_helper.php             # Mengecek token sesi dari header Authorization & membatasi role
│   ├── helpers/
│   │   ├── ahp_math.php                # Rumus murni AHP: normalisasi, vektor bobot, λmax, CI, dan CR
│   │   └── topsis_math.php             # Rumus murni TOPSIS: matriks X, R, Y, ideal A+/A-, D+/D-, nilai V
│   └── api/
│       ├── auth.php                    # Proses login, register, lupa password, ubah profil, & logout
│       ├── dashboard.php               # Mengambil ringkasan kartu statistik & grafik dashboard
│       ├── kriteria.php                # CRUD kriteria (Admin) & menandai bobot AHP kedaluwarsa saat diubah
│       ├── smartphone.php              # CRUD data smartphone, filter katalog, & Import CSV (Admin)
│       ├── nilai.php                   # Tampil/edit matriks nilai (smartphone x kriteria) & Import CSV
│       ├── ahp.php                     # Simpan perbandingan berpasangan & hitung bobot AHP per user
│       ├── topsis.php                  # Filter kandidat HP, hitung ranking TOPSIS, & simpan riwayat
│       ├── riwayat.php                 # Daftar riwayat perhitungan, detail, hapus, & Export CSV
│       └── pengguna.php                # Daftar pengguna, aktif/nonaktif akun, & reset password (Admin)
│
└── frontend/                           # Aplikasi Web React + Vite
    ├── index.html                      # Halaman HTML induk
    ├── package.json                    # Daftar dependensi (react, react-router-dom, lucide-react)
    └── src/
        ├── main.jsx                    # Titik masuk utama aplikasi React
        ├── App.jsx                     # Pengaturan seluruh rute URL & pembatasan akses peran (403)
        ├── api.js                      # Fungsi fetch() terpusat yang otomatis mengirim Bearer Token
        ├── components/
        │   ├── Layout.jsx              # Topbar (nama, peran, logout) + Sidebar dinamis sesuai peran
        │   ├── ModalHapus.jsx          # Pop-up konfirmasi sebelum menghapus data (K-01)
        │   └── Toast.jsx               # Notifikasi pesan berhasil/gagal setelah aksi (K-02)
        └── pages/
            ├── AuthPages.jsx           # H-01 Login, H-02 Register, H-03 Lupa Password
            ├── ProfilPage.jsx          # U-11 / A-16 Halaman ubah nama, email, dan password
            ├── user/
            │   ├── UserDashboard.jsx   # U-01 Dashboard Pengguna (status CR & Top 5 riwayat terakhir)
            │   ├── AhpPage.jsx         # U-02 & U-03 Form matriks skala Saaty (1-9) & hasil bobot AHP
            │   ├── TopsisPage.jsx      # U-04 & U-05 Filter spesifikasi, proses TOPSIS, grafik & ranking
            │   ├── LangkahPage.jsx     # U-06 Tampilan tabel langkah perhitungan TOPSIS (read-only)
            │   ├── KatalogPage.jsx     # U-07 & U-08 Katalog seluruh smartphone & detail spesifikasi
            │   └── RiwayatUserPage.jsx # U-09 & U-10 Riwayat rekomendasi pribadi & tombol Export CSV
            └── admin/
                ├── AdminDashboard.jsx  # A-01 Statistik master data, grafik merek, & aktivitas terbaru
                ├── KriteriaAdmin.jsx   # A-02 s.d. A-05 Manajemen kriteria (benefit/cost)
                ├── SmartphoneAdmin.jsx # A-06 s.d. A-10 Manajemen smartphone & fitur Import CSV
                ├── NilaiAdmin.jsx      # A-11 Matriks pengisian nilai kriteria & Import CSV nilai
                ├── PenggunaAdmin.jsx   # A-12 & A-13 Manajemen akun pengguna & reset password
                └── RiwayatAdmin.jsx    # A-14 & A-15 Monitoring, filter, & export riwayat semua user
```

---

## 3. Skema Database & 50 Data Awal SQL

Skrip berikut siap disimpan sebagai `backend/database.sql` atau langsung dijalankan di **phpMyAdmin** pada database `db_spk_smartphone`. Skrip ini membentuk **8 tabel relasional** beserta **2 akun awal**, **6 kriteria**, dan **50 data smartphone (`A01–A50`)** dengan 300 nilai kriteria lengkap.

```sql
CREATE DATABASE IF NOT EXISTS db_spk_smartphone CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE db_spk_smartphone;

-- 1. Tabel Users (Admin & Pengguna)
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'pengguna') NOT NULL DEFAULT 'pengguna',
    status_aktif TINYINT(1) NOT NULL DEFAULT 1,
    api_token VARCHAR(128) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- 2. Tabel Kriteria (6 Kriteria Aktif)
CREATE TABLE kriteria (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kode VARCHAR(10) NOT NULL UNIQUE,
    nama VARCHAR(100) NOT NULL,
    jenis ENUM('benefit', 'cost') NOT NULL,
    satuan VARCHAR(30) NOT NULL,
    keterangan TEXT NULL,
    status_aktif TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- 3. Tabel Alternatif (50 Smartphone A01-A50)
CREATE TABLE alternatif (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kode VARCHAR(10) NOT NULL UNIQUE,
    merek VARCHAR(50) NOT NULL,
    model VARCHAR(100) NOT NULL,
    chipset VARCHAR(100) NOT NULL,
    tahun_rilis INT NOT NULL,
    status_aktif TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- 4. Tabel Penilaian (Matriks Keputusan: Alternatif x Kriteria)
CREATE TABLE penilaian (
    id INT AUTO_INCREMENT PRIMARY KEY,
    alternatif_id INT NOT NULL,
    kriteria_id INT NOT NULL,
    nilai DECIMAL(15,2) NOT NULL,
    UNIQUE KEY unik_alt_krit (alternatif_id, kriteria_id),
    FOREIGN KEY (alternatif_id) REFERENCES alternatif(id) ON DELETE CASCADE,
    FOREIGN KEY (kriteria_id) REFERENCES kriteria(id) ON DELETE CASCADE
);

-- 5. Tabel Perbandingan Berpasangan AHP per Pengguna
CREATE TABLE ahp_perbandingan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    kriteria_i INT NOT NULL,
    kriteria_j INT NOT NULL,
    nilai DECIMAL(10,4) NOT NULL,
    UNIQUE KEY unik_user_pair (user_id, kriteria_i, kriteria_j),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (kriteria_i) REFERENCES kriteria(id) ON DELETE CASCADE,
    FOREIGN KEY (kriteria_j) REFERENCES kriteria(id) ON DELETE CASCADE
);

-- 6. Tabel Bobot AHP Hasil Perhitungan per Pengguna
CREATE TABLE ahp_bobot (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    kriteria_id INT NOT NULL,
    bobot DECIMAL(10,6) NOT NULL,
    lambda_max DECIMAL(10,6) NOT NULL,
    ci DECIMAL(10,6) NOT NULL,
    cr DECIMAL(10,6) NOT NULL,
    status ENUM('konsisten', 'tidak_konsisten', 'kedaluwarsa') NOT NULL DEFAULT 'konsisten',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY unik_user_krit (user_id, kriteria_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (kriteria_id) REFERENCES kriteria(id) ON DELETE CASCADE
);

-- 7. Tabel Header Perhitungan TOPSIS (Riwayat)
CREATE TABLE perhitungan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    tanggal DATETIME DEFAULT CURRENT_TIMESTAMP,
    filter_json TEXT NULL,
    bobot_json TEXT NOT NULL,
    jumlah_alternatif INT NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- 8. Tabel Detail Hasil Ranking TOPSIS
CREATE TABLE hasil_ranking (
    id INT AUTO_INCREMENT PRIMARY KEY,
    perhitungan_id INT NOT NULL,
    alternatif_id INT NOT NULL,
    d_plus DECIMAL(12,6) NOT NULL,
    d_minus DECIMAL(12,6) NOT NULL,
    nilai_v DECIMAL(12,6) NOT NULL,
    peringkat INT NOT NULL,
    FOREIGN KEY (perhitungan_id) REFERENCES perhitungan(id) ON DELETE CASCADE,
    FOREIGN KEY (alternatif_id) REFERENCES alternatif(id) ON DELETE CASCADE
);

-- =====================================================================
-- DATA AWAL: AKUN ADMIN & PENGGUNA (Password: admin123 & user123)
-- =====================================================================
INSERT INTO users (id, nama, email, password, role, status_aktif) VALUES
(1, 'Administrator SPK', 'admin@spk.test', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 1),
(2, 'Mahasiswa Penguji', 'user@spk.test', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'pengguna', 1);

-- =====================================================================
-- DATA AWAL: 6 KRITERIA UTAMA
-- =====================================================================
INSERT INTO kriteria (id, kode, nama, jenis, satuan, keterangan, status_aktif) VALUES
(1, 'C1', 'Harga', 'cost', 'Rupiah', 'Harga peluncuran smartphone dalam Rupiah (semakin murah semakin baik)', 1),
(2, 'C2', 'RAM', 'benefit', 'GB', 'Kapasitas memori RAM perangkat (semakin besar semakin baik)', 1),
(3, 'C3', 'Baterai', 'benefit', 'mAh', 'Kapasitas daya baterai (semakin besar semakin tahan lama)', 1),
(4, 'C4', 'Kamera', 'benefit', 'MP', 'Resolusi kamera utama belakang (semakin tinggi semakin baik)', 1),
(5, 'C5', 'Prosesor', 'benefit', 'Skor', 'Skor performa chipset/prosesor skala 1-100', 1),
(6, 'C6', 'Berat', 'cost', 'Gram', 'Bobot fisik perangkat dalam gram (semakin ringan semakin nyaman)', 1);

-- =====================================================================
-- DATA AWAL: 50 ALTERNATIF SMARTPHONE (A01 s.d. A50)
-- =====================================================================
INSERT INTO alternatif (id, kode, merek, model, chipset, tahun_rilis, status_aktif) VALUES
(1, 'A01', 'Apple', 'iPhone 16 128GB', 'A17 Bionic', 2024, 1),
(2, 'A02', 'Apple', 'iPhone 16 256GB', 'A17 Bionic', 2024, 1),
(3, 'A03', 'Apple', 'iPhone 16 512GB', 'A17 Bionic', 2024, 1),
(4, 'A04', 'Apple', 'iPhone 16 Plus 128GB', 'A18', 2024, 1),
(5, 'A05', 'Apple', 'iPhone 16 Plus 256GB', 'A18', 2024, 1),
(6, 'A06', 'Apple', 'iPhone 16 Plus 512GB', 'A18', 2024, 1),
(7, 'A07', 'Apple', 'iPhone 16 Pro 128GB', 'A18 Pro', 2024, 1),
(8, 'A08', 'Apple', 'iPhone 16 Pro 256GB', 'A18 Pro', 2024, 1),
(9, 'A09', 'Apple', 'iPhone 16 Pro 512GB', 'A18 Pro', 2024, 1),
(10, 'A10', 'Apple', 'iPhone 16 Pro Max 128GB', 'A18 Pro', 2024, 1),
(11, 'A11', 'Samsung', 'Galaxy S24 Ultra 128GB', 'Snapdragon 8 Gen 3', 2024, 1),
(12, 'A12', 'Samsung', 'Galaxy S24 Ultra 256GB', 'Snapdragon 8 Gen 3', 2024, 1),
(13, 'A13', 'Samsung', 'Galaxy S24+ 128GB', 'Exynos 2400', 2024, 1),
(14, 'A14', 'Samsung', 'Galaxy S24+ 256GB', 'Exynos 2400', 2024, 1),
(15, 'A15', 'Samsung', 'Galaxy S24 128GB', 'Exynos 2400', 2024, 1),
(16, 'A16', 'Samsung', 'Galaxy S24 256GB', 'Exynos 2400', 2024, 1),
(17, 'A17', 'Samsung', 'Galaxy A55 5G 128GB', 'Exynos 1480', 2024, 1),
(18, 'A18', 'Samsung', 'Galaxy A35 5G 128GB', 'Exynos 1380', 2024, 1),
(19, 'A19', 'Samsung', 'Galaxy A25 5G 128GB', 'Exynos 1280', 2024, 1),
(20, 'A20', 'Samsung', 'Galaxy A15 5G 128GB', 'Dimensity 6100+', 2024, 1),
(21, 'A21', 'OnePlus', 'OnePlus 12 256GB', 'Snapdragon 8 Gen 3', 2024, 1),
(22, 'A22', 'OnePlus', 'OnePlus 12 512GB', 'Snapdragon 8 Gen 3', 2024, 1),
(23, 'A23', 'OnePlus', 'OnePlus 12R 128GB', 'Snapdragon 8 Gen 2', 2024, 1),
(24, 'A24', 'OnePlus', 'OnePlus 12R 256GB', 'Snapdragon 8 Gen 2', 2024, 1),
(25, 'A25', 'OnePlus', 'OnePlus Nord 4 128GB', 'Snapdragon 7+ Gen 3', 2024, 1),
(26, 'A26', 'OnePlus', 'OnePlus Nord 4 256GB', 'Snapdragon 7+ Gen 3', 2024, 1),
(27, 'A27', 'OnePlus', 'OnePlus Nord CE 4 128GB', 'Snapdragon 7 Gen 3', 2024, 1),
(28, 'A28', 'OnePlus', 'OnePlus Nord CE 4 256GB', 'Snapdragon 7 Gen 3', 2024, 1),
(29, 'A29', 'OnePlus', 'OnePlus Nord CE 4 Lite 128GB', 'Snapdragon 695', 2024, 1),
(30, 'A30', 'OnePlus', 'OnePlus Nord CE 4 Lite 256GB', 'Snapdragon 695', 2024, 1),
(31, 'A31', 'Vivo', 'Vivo X100 Pro 512GB', 'Dimensity 9300', 2024, 1),
(32, 'A32', 'Vivo', 'Vivo X100 256GB', 'Dimensity 9300', 2024, 1),
(33, 'A33', 'Vivo', 'Vivo V30 Pro 512GB', 'Dimensity 8200', 2024, 1),
(34, 'A34', 'Vivo', 'Vivo V30 256GB', 'Snapdragon 7 Gen 3', 2024, 1),
(35, 'A35', 'Vivo', 'Vivo V30e 256GB', 'Snapdragon 6 Gen 1', 2024, 1),
(36, 'A36', 'Vivo', 'Vivo T3 5G 128GB', 'Dimensity 7200', 2024, 1),
(37, 'A37', 'Vivo', 'Vivo T3x 5G 128GB', 'Snapdragon 6 Gen 1', 2024, 1),
(38, 'A38', 'Vivo', 'Vivo Y200e 5G 128GB', 'Snapdragon 4 Gen 2', 2024, 1),
(39, 'A39', 'Vivo', 'Vivo Y28 5G 128GB', 'Dimensity 6020', 2024, 1),
(40, 'A40', 'Vivo', 'Vivo Y18 64GB', 'Helio G85', 2024, 1),
(41, 'A41', 'Xiaomi', 'Xiaomi 14 Ultra 512GB', 'Snapdragon 8 Gen 3', 2024, 1),
(42, 'A42', 'Xiaomi', 'Xiaomi 14 512GB', 'Snapdragon 8 Gen 3', 2024, 1),
(43, 'A43', 'Xiaomi', 'Redmi Note 13 Pro+ 256GB', 'Dimensity 7200-Ultra', 2024, 1),
(44, 'A44', 'Xiaomi', 'Redmi Note 13 Pro 128GB', 'Snapdragon 7s Gen 2', 2024, 1),
(45, 'A45', 'Xiaomi', 'Redmi Note 13 5G 128GB', 'Dimensity 6080', 2024, 1),
(46, 'A46', 'Xiaomi', 'Poco F6 Pro 512GB', 'Snapdragon 8 Gen 2', 2024, 1),
(47, 'A47', 'Xiaomi', 'Poco F6 256GB', 'Snapdragon 8s Gen 3', 2024, 1),
(48, 'A48', 'Xiaomi', 'Poco X6 Pro 256GB', 'Dimensity 8300-Ultra', 2024, 1),
(49, 'A49', 'Xiaomi', 'Poco X6 256GB', 'Snapdragon 7s Gen 2', 2024, 1),
(50, 'A50', 'Xiaomi', 'Poco M6 Pro 256GB', 'Helio G99-Ultra', 2024, 1);

-- =====================================================================
-- DATA AWAL: MATRIKS PENILAIAN (50 ALTERNATIF x 6 KRITERIA = 300 BARIS)
-- Urutan kriteria_id: 1=Harga(Rp), 2=RAM(GB), 3=Baterai(mAh), 4=Kamera(MP), 5=Prosesor(Skor), 6=Berat(g)
-- =====================================================================
INSERT INTO penilaian (alternatif_id, kriteria_id, nilai) VALUES
(1,1,13299833.33),(1,2,6),(1,3,3600),(1,4,48),(1,5,90),(1,6,174),
(2,1,14133166.67),(2,2,6),(2,3,3600),(2,4,48),(2,5,90),(2,6,174),
(3,1,15799833.33),(3,2,6),(3,3,3600),(3,4,48),(3,5,90),(3,6,174),
(4,1,14966500.00),(4,2,6),(4,3,4000),(4,4,48),(4,5,94),(4,6,203),
(5,1,15799833.33),(5,2,6),(5,3,4000),(5,4,48),(5,5,94),(5,6,203),
(6,1,17466500.00),(6,2,6),(6,3,4000),(6,4,48),(6,5,94),(6,6,203),
(7,1,16633166.67),(7,2,6),(7,3,4400),(7,4,48),(7,5,98),(7,6,206),
(8,1,17466500.00),(8,2,8),(8,3,4400),(8,4,48),(8,5,98),(8,6,206),
(9,1,19133166.67),(9,2,8),(9,3,4400),(9,4,48),(9,5,98),(9,6,206),
(10,1,18299833.33),(10,2,8),(10,3,4500),(10,4,48),(10,5,98),(10,6,240),
(11,1,19999833.33),(11,2,12),(11,3,5000),(11,4,200),(11,5,95),(11,6,234),
(12,1,21666500.00),(12,2,12),(12,3,5000),(12,4,200),(12,5,95),(12,6,234),
(13,1,16666500.00),(13,2,8),(13,3,4800),(13,4,50),(13,5,88),(13,6,196),
(14,1,18333166.67),(14,2,8),(14,3,4800),(14,4,50),(14,5,88),(14,6,196),
(15,1,13333166.67),(15,2,8),(15,3,4000),(15,4,50),(15,5,88),(15,6,168),
(16,1,14999833.33),(16,2,8),(16,3,4000),(16,4,50),(16,5,88),(16,6,168),
(17,1,6166500.00),(17,2,8),(17,3,5000),(17,4,50),(17,5,68),(17,6,213),
(18,1,5166500.00),(18,2,8),(18,3,5000),(18,4,50),(18,5,62),(18,6,209),
(19,1,4499833.33),(19,2,6),(19,3,5000),(19,4,50),(19,5,56),(19,6,197),
(20,1,2999833.33),(20,2,6),(20,3,5000),(20,4,50),(20,5,52),(20,6,200),
(21,1,10833166.67),(21,2,12),(21,3,5400),(21,4,50),(21,5,95),(21,6,220),
(22,1,11666500.00),(22,2,16),(22,3,5400),(22,4,50),(22,5,95),(22,6,220),
(23,1,6666500.00),(23,2,8),(23,3,5500),(23,4,50),(23,5,87),(23,6,207),
(24,1,7666500.00),(24,2,16),(24,3,5500),(24,4,50),(24,5,87),(24,6,207),
(25,1,4999833.33),(25,2,8),(25,3,5500),(25,4,50),(25,5,82),(25,6,199),
(26,1,5499833.33),(26,2,12),(26,3,5500),(26,4,50),(26,5,82),(26,6,199),
(27,1,4166500.00),(27,2,8),(27,3,5500),(27,4,50),(27,5,74),(27,6,186),
(28,1,4499833.33),(28,2,8),(28,3,5500),(28,4,50),(28,5,74),(28,6,186),
(29,1,3333166.67),(29,2,8),(29,3,5500),(29,4,50),(29,5,54),(29,6,191),
(30,1,3833166.67),(30,2,8),(30,3,5500),(30,4,50),(30,5,54),(30,6,191),
(31,1,14999833.33),(31,2,16),(31,3,5400),(31,4,50),(31,5,93),(31,6,225),
(32,1,10666500.00),(32,2,12),(32,3,5000),(32,4,50),(32,5,93),(32,6,206),
(33,1,6999833.33),(33,2,8),(33,3,5000),(33,4,50),(33,5,78),(33,6,188),
(34,1,5666500.00),(34,2,8),(34,3,5000),(34,4,50),(34,5,74),(34,6,186),
(35,1,4666500.00),(35,2,8),(35,3,5500),(35,4,50),(35,5,60),(35,6,188),
(36,1,3333166.67),(36,2,8),(36,3,5000),(36,4,50),(36,5,66),(36,6,188),
(37,1,2499833.33),(37,2,6),(37,3,6000),(37,4,50),(37,5,60),(37,6,199),
(38,1,3333166.67),(38,2,8),(38,3,5000),(38,4,50),(38,5,50),(38,6,191),
(39,1,2333166.67),(39,2,4),(39,3,5000),(39,4,50),(39,5,48),(39,6,186),
(40,1,1499833.33),(40,2,4),(40,3,5000),(40,4,50),(40,5,44),(40,6,185),
(41,1,16666500.00),(41,2,16),(41,3,5000),(41,4,50),(41,5,95),(41,6,220),
(42,1,11666500.00),(42,2,12),(42,3,4610),(42,4,50),(42,5,95),(42,6,193),
(43,1,5333166.67),(43,2,8),(43,3,5000),(43,4,200),(43,5,68),(43,6,204),
(44,1,4333166.67),(44,2,8),(44,3,5100),(44,4,200),(44,5,64),(44,6,187),
(45,1,2999833.33),(45,2,6),(45,3,5000),(45,4,108),(45,5,52),(45,6,173),
(46,1,6666500.00),(46,2,12),(46,3,5000),(46,4,50),(46,5,87),(46,6,209),
(47,1,4999833.33),(47,2,8),(47,3,5000),(47,4,50),(47,5,85),(47,6,179),
(48,1,4499833.33),(48,2,8),(48,3,5000),(48,4,64),(48,5,80),(48,6,186),
(49,1,3666500.00),(49,2,8),(49,3,5100),(49,4,64),(49,5,64),(49,6,181),
(50,1,2499833.33),(50,2,8),(50,3,5000),(50,4,64),(50,5,46),(50,6,179);
```

---

## 4. Kontrak API JSON (PHP Native)

Seluruh komunikasi antara Frontend React (`localhost:5173`) dan Backend PHP (`http://localhost/spk-smartphone/backend/api/`) menggunakan format JSON. Untuk endpoint yang dilindungi autentikasi, React mengirimkan token dari `localStorage` melalui header:
`Authorization: Bearer <api_token>`

### Daftar Endpoint & Spesifikasi Data

| File Endpoint | Method & Parameter | Hak Akses | Contoh Payload Input & Output JSON |
| :--- | :--- | :--- | :--- |
| **`auth.php`** | `POST ?action=login` | Publik | **In:** `{"email":"user@spk.test","password":"user123"}`<br>**Out:** `{"success":true,"data":{"token":"a8f9...","user":{"id":2,"nama":"...","role":"pengguna"}}}` |
| **`auth.php`** | `POST ?action=register` | Publik | **In:** `{"nama":"Budi","email":"budi@test.com","password":"password123"}` (otomatis `role='pengguna'`) |
| **`auth.php`** | `POST ?action=forgot` | Publik | **In:** `{"email":"user@spk.test","password_baru":"user1234"}` |
| **`auth.php`** | `POST ?action=profil` | Login | **In:** `{"nama":"Nama Baru","email":"...","password_baru":""}` |
| **`auth.php`** | `POST ?action=logout` | Login | Menghapus nilai `api_token` di tabel `users` menjadi `NULL` |
| **`dashboard.php`** | `GET` | Login | **Out:** Statistik total smartphone, kriteria aktif, nilai CR pengguna, & 5 riwayat terbaru |
| **`kriteria.php`** | `GET` / `POST` / `PUT` / `DELETE` | GET: Login<br>Lainnya: Admin | **In (POST/PUT):** `{"kode":"C7","nama":"Layar","jenis":"benefit","satuan":"Hz","status_aktif":1}` |
| **`smartphone.php`** | `GET` / `POST` / `PUT` / `DELETE` | GET: Login<br>Lainnya: Admin | Mendukung `POST ?action=import_csv` (`multipart/form-data` file `.csv` diproses dengan `fgetcsv()`) |
| **`nilai.php`** | `GET` / `POST` | GET: Login<br>POST: Admin | **In:** `{"alternatif_id":1,"nilai":{"1":13299833.33,"2":6,"3":3600,"4":48,"5":90,"6":174}}` |
| **`ahp.php`** | `GET` / `POST` | Pengguna | **In:** `{"matriks":[[1,3,2,...],[0.3333,1,0.5,...]]}`<br>**Out:** `{"bobot":[0.35,0.20,...],"lambda_max":6.12,"ci":0.024,"cr":0.019,"konsisten":true}` |
| **`topsis.php`** | `POST` (Proses)<br>`GET ?id=1` (Langkah) | Pengguna | **In:** `{"max_harga":10000000,"min_ram":8,"min_baterai":5000,"merek":"Samsung"}`<br>**Out:** Daftar ranking `V` + seluruh matriks tahapan ($X, R, Y, A^+, A^-, D^+, D^-$) |
| **`riwayat.php`** | `GET` / `DELETE`<br>`GET ?action=export_csv&id=1` | Login | Pengguna hanya melihat miliknya; Admin melihat semua user. Export mengunduh file `.csv` |
| **`pengguna.php`** | `GET` / `PUT` / `DELETE` | Admin | **In (PUT):** `{"id":2,"action":"toggle_status"}` atau `{"id":2,"action":"reset_password"}` |

---

## 5. Alur Rumus AHP & TOPSIS di Backend

Seluruh perhitungan matematis ditempatkan di folder `backend/helpers/` agar alurnya terpisah dari kode antarmuka dan mudah ditunjukkan kepada dosen.

### A. Tahapan Perhitungan AHP (`backend/helpers/ahp_math.php`)
1. **Matriks Perbandingan Berpasangan ($M$):** Berukuran $n \times n$ ($6 \times 6$ untuk 6 kriteria). Nilai diagonal utama $m_{ii} = 1$, sedangkan elemen segitiga bawah otomatis diisi kebalikannya ($m_{ji} = \frac{1}{m_{ij}}$).
2. **Penjumlahan Kolom:** Menjumlahkan seluruh nilai pada tiap kolom $j$:
   $$S_j = \sum_{i=1}^{n} m_{ij}$$
3. **Normalisasi Matriks:** Membagi setiap elemen matriks dengan total kolomnya:
   $$n_{ij} = \frac{m_{ij}}{S_j}$$
4. **Menghitung Bobot Prioritas ($W$):** Menghitung rata-rata tiap baris matriks normalisasi:
   $$W_i = \frac{1}{n} \sum_{j=1}^{n} n_{ij}$$
5. **Uji Konsistensi ($\lambda_{\max}$, $CI$, $CR$):**
   - Menghitung nilai eigen maksimum $\lambda_{\max}$ dari rata-rata rasio $(M \times W)_i / W_i$.
   - Menghitung *Consistency Index*: $CI = \frac{\lambda_{\max} - n}{n - 1}$.
   - Menghitung *Consistency Ratio*: $CR = \frac{CI}{RI}$ (untuk $n = 6$, nilai *Random Index* $RI = 1,24$).
   - **Syarat Sah:** Bobot disimpan ke database hanya jika $CR \le 0,1$ (**KONSISTEN**).

### B. Tahapan Perhitungan TOPSIS (`backend/helpers/topsis_math.php`)
1. **Matriks Keputusan ($X$):** Berisi $m$ baris smartphone yang lolos filter dan $n$ kolom kriteria aktif ($x_{ij}$).
2. **Normalisasi Matriks ($R$):** Menghilangkan perbedaan satuan (Rupiah, GB, mAh, MP, Skor, Gram) dengan normalisasi Euclidean:
   $$R_{ij} = \frac{x_{ij}}{\sqrt{\sum_{i=1}^{m} x_{ij}^2}}$$
3. **Matriks Ternormalisasi Terbobot ($Y$):** Mengalikan matriks $R$ dengan bobot prioritas AHP ($W_j$):
   $$Y_{ij} = W_j \times R_{ij}$$
4. **Solusi Ideal Positif ($A^+$) dan Negatif ($A^-$):**
   - Kriteria **Benefit** (`C2 RAM`, `C3 Baterai`, `C4 Kamera`, `C5 Prosesor`):
     $$A_j^+ = \max_i (Y_{ij}), \quad A_j^- = \min_i (Y_{ij})$$
   - Kriteria **Cost** (`C1 Harga`, `C6 Berat`):
     $$A_j^+ = \min_i (Y_{ij}), \quad A_j^- = \max_i (Y_{ij})$$
5. **Jarak ke Solusi Ideal ($D_i^+$ dan $D_i^-$):**
   $$D_i^+ = \sqrt{\sum_{j=1}^{n} (Y_{ij} - A_j^+)^2}, \quad D_i^- = \sqrt{\sum_{j=1}^{n} (Y_{ij} - A_j^-)^2}$$
6. **Nilai Preferensi ($V_i$) & Perankingan:**
   $$V_i = \frac{D_i^-}{D_i^- + D_i^+}$$
   Alternatif diurutkan dari nilai $V_i$ terbesar ke terkecil; peringkat #1 adalah smartphone terbaik sesuai preferensi pengguna.

---

## 6. Daftar Halaman & Aturan Validasi Sistem

### Peta Rute Halaman Web
* **Halaman Publik:** `/login` (`H-01`), `/register` (`H-02`), `/forgot-password` (`H-03`).
* **Halaman Pengguna:** `/dashboard` (`U-01`), `/ahp` (`U-02`, `U-03`), `/rekomendasi` (`U-04`, `U-05`), `/rekomendasi/:id/langkah` (`U-06`), `/katalog` (`U-07`, `U-08`), `/riwayat` (`U-09`, `U-10`), `/profil` (`U-11`).
* **Halaman Admin:** `/admin/dashboard` (`A-01`), `/admin/kriteria` (`A-02`–`A-05`), `/admin/smartphone` (`A-06`–`A-10`), `/admin/nilai` (`A-11`), `/admin/pengguna` (`A-12`–`A-13`), `/admin/riwayat` (`A-14`–`A-15`), `/profil` (`A-16`).

### Aturan Validasi Utama
1. **Pembatasan Hak Akses:** Rute `/admin/*` hanya dapat diakses oleh akun ber-role `admin`; pengguna biasa yang mencoba membukanya akan ditolak (`403 Forbidden`).
2. **Wajib Bobot Konsisten:** Menu **Cari Rekomendasi (TOPSIS)** tidak dapat dijalankan sebelum pengguna memiliki bobot AHP dengan status `konsisten` ($CR \le 0,1$).
3. **Invalidasi Otomatis Saat Kriteria Berubah:** Setiap penambahan, penonaktifan, atau penghapusan kriteria aktif oleh Admin otomatis mengubah status `ahp_bobot` semua pengguna menjadi `kedaluwarsa` sehingga bobot dihitung ulang sesuai jumlah kriteria baru.
4. **Keutuhan Riwayat:** Setiap perhitungan TOPSIS menyimpan salinan bobot (`bobot_json`) dan filter (`filter_json`) pada saat itu, serta menonaktifkan data lama (*soft delete*) agar catatan riwayat tidak hilang.
5. **Validasi Import CSV:** Pada fitur import massal, baris yang memiliki kode duplikat, kolom wajib kosong, atau nilai bukan angka akan dilewati dan dilaporkan sebagai baris gagal, sementara baris yang valid tetap disimpan.