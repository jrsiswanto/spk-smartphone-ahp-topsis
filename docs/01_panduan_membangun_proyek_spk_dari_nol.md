# Blueprint & Panduan Membangun Proyek SPK Smartphone dari Nol (0)

Dokumen ini dirancang khusus sebagai **instruksi pembangunan proyek dari kosong (`0`)** untuk membuat aplikasi web **Sistem Pendukung Keputusan (SPK) Pemilihan Smartphone Terbaik menggunakan Metode AHP–TOPSIS** dengan arsitektur paling sederhana dan mudah dijelaskan:
- **Frontend:** React + Vite (SPA, tanpa konfigurasi rumit)
- **Backend:** PHP Native murni (tanpa Composer/framework berat)
- **Database:** MySQL (XAMPP)

---

## Ringkasan Spesifikasi Sistem yang Harus Dibangun

1. **Tiga Peran Pengguna & Hak Akses:**
   - **Tamu:** Akses `/login`, `/register`, `/forgot-password`.
   - **Pengguna (`pengguna`):** Dashboard Pengguna, Form Perbandingan AHP (Skala Saaty 1–9, validasi $CR \le 0,1$), Pencarian Rekomendasi TOPSIS (filter anggaran, RAM, baterai, merek), Detail Langkah Perhitungan TOPSIS, Katalog Smartphone, Riwayat Saya, Ekspor CSV, dan Profil.
   - **Admin (`admin`):** Dashboard Admin, CRUD Data Kriteria (minimal 5 kriteria aktif), CRUD Data Smartphone (minimal 45 data), Import CSV Smartphone & Nilai Kriteria, Matriks Data Nilai Kriteria, Kelola Pengguna (aktif/nonaktif, reset password), Riwayat Perhitungan semua pengguna, Ekspor CSV, dan Profil.
2. **Mekanisme Autentikasi:** Menggunakan token sesi sederhana yang disimpan di kolom `api_token` pada tabel `users` dan dikirim melalui header HTTP `Authorization: Bearer <token>` dari `localStorage` React.
3. **Posisi Perhitungan Rumus:** Seluruh rumus matematis AHP ($\lambda_{\max}$, $CI$, $CR$) dan TOPSIS ($R$, $Y$, $A^+/A^-$, $D^+/D^-$, nilai preferensi $V$) diproses di **Backend PHP Native** agar mudah ditelusuri dan dicocokkan dengan perhitungan manual.

---

## Tahap 1: Pembuatan Struktur Direktori Proyek dari Nol

Jalankan perintah terminal berikut di dalam folder `htdocs` XAMPP (`C:\xampp\htdocs` pada Windows) untuk membuat kerangka proyek dan menginisialisasi React Vite:

```bash
cd C:\xampp\htdocs
mkdir spk-smartphone
cd spk-smartphone

# 1. Buat struktur folder Backend PHP Native
mkdir backend
mkdir backend\config
mkdir backend\helpers
mkdir backend\api

# 2. Inisialisasi proyek Frontend React + Vite dari 0
npm create vite@latest frontend -- --template react
cd frontend
npm install
npm install react-router-dom lucide-react

# 3. Buat struktur folder di dalam frontend/src
mkdir src\components
mkdir src\pages
mkdir src\pages\user
mkdir src\pages\admin
```

### Pohon File Lengkap yang Harus Dibuat
Pastikan seluruh file di bawah ini dibuat pada posisinya masing-masing:

```text
spk-smartphone/
├── INSTALASI.md
├── KAMUS_SISTEM.md
├── backend/
│   ├── database.sql
│   ├── config/
│   │   ├── cors.php
│   │   ├── koneksi.php
│   │   └── auth_helper.php
│   ├── helpers/
│   │   ├── ahp_math.php
│   │   └── topsis_math.php
│   └── api/
│       ├── auth.php
│       ├── dashboard.php
│       ├── kriteria.php
│       ├── smartphone.php
│       ├── nilai.php
│       ├── ahp.php
│       ├── topsis.php
│       ├── riwayat.php
│       └── pengguna.php
└── frontend/
    └── src/
        ├── App.jsx
        ├── api.js
        ├── index.css
        ├── components/
        │   ├── Layout.jsx
        │   ├── ModalHapus.jsx
        │   └── Toast.jsx
        └── pages/
            ├── AuthPages.jsx
            ├── ProfilPage.jsx
            ├── user/
            │   ├── UserDashboard.jsx
            │   ├── AhpPage.jsx
            │   ├── TopsisPage.jsx
            │   ├── LangkahPage.jsx
            │   ├── KatalogPage.jsx
            │   └── RiwayatUserPage.jsx
            └── admin/
                ├── AdminDashboard.jsx
                ├── KriteriaAdmin.jsx
                ├── SmartphoneAdmin.jsx
                ├── NilaiAdmin.jsx
                ├── PenggunaAdmin.jsx
                └── RiwayatAdmin.jsx
```

---

## Tahap 2: Setup Database MySQL di XAMPP

1. Buka **XAMPP Control Panel**, nyalakan **Apache** dan **MySQL**.
2. Buka `http://localhost/phpmyadmin`, buat database baru bernama `db_spk_smartphone` (`utf8mb4_general_ci`).
3. Buat file `backend/database.sql` berisi 8 tabel wajib:
   - `users` (`id, nama, email, password, role, status_aktif, api_token, created_at, updated_at`)
   - `kriteria` (`id, kode, nama, jenis, satuan, keterangan, status_aktif, created_at, updated_at`)
   - `alternatif` (`id, kode, merek, model, chipset, tahun_rilis, status_aktif, created_at, updated_at`)
   - `penilaian` (`id, alternatif_id, kriteria_id, nilai`)
   - `ahp_perbandingan` (`id, user_id, kriteria_i, kriteria_j, nilai`)
   - `ahp_bobot` (`id, user_id, kriteria_id, bobot, lambda_max, ci, cr, status, updated_at`)
   - `perhitungan` (`id, user_id, tanggal, filter_json, bobot_json, jumlah_alternatif`)
   - `hasil_ranking` (`id, perhitungan_id, alternatif_id, d_plus, d_minus, nilai_v, peringkat`)
4. Isi `database.sql` dengan data awal:
   - **2 Akun Uji:** `admin@spk.test` (password: `admin123`, role: `admin`) dan `user@spk.test` (password: `user123`, role: `pengguna`).
   - **6 Kriteria:** `C1 Harga (cost)`, `C2 RAM (benefit)`, `C3 Baterai (benefit)`, `C4 Kamera (benefit)`, `C5 Prosesor (benefit)`, `C6 Berat (cost)`.
   - **50 Data Smartphone (`A01` s.d. `A50`)** lengkap beserta 300 baris matriks nilai pada tabel `penilaian` (skrip SQL lengkap tersedia di `KAMUS_SISTEM.md`).
5. Impor `backend/database.sql` ke database `db_spk_smartphone`.

---

## Tahap 3: Pembuatan File Inti Backend (`backend/config/`)

Buat tiga file konfigurasi dasar berikut terlebih dahulu sebelum membuat endpoint API:

### 1. `backend/config/cors.php`
Mengizinkan komunikasi JSON dari React (`localhost:5173`) ke PHP XAMPP (`localhost:80`):
```php
<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}
```

### 2. `backend/config/koneksi.php`
```php
<?php
$conn = new mysqli("localhost", "root", "", "db_spk_smartphone");
if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Koneksi database gagal: " . $conn->connect_error]);
    exit();
}
$conn->set_charset("utf8mb4");
```

### 3. `backend/config/auth_helper.php`
Fungsi pengecekan token login dan pembatasan hak akses peran (`401 Unauthorized` & `403 Forbidden`):
```php
<?php
function getAuthUser($conn) {
    $headers = function_exists('apache_request_headers') ? apache_request_headers() : $_SERVER;
    $authHeader = $headers['Authorization'] ?? $headers['authorization'] ?? $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    if (!preg_match('/Bearer\s(\S+)/', $authHeader, $matches)) {
        http_response_code(401);
        echo json_encode(["success" => false, "message" => "Sesi tidak valid. Silakan login kembali."]);
        exit();
    }
    $token = $conn->real_escape_string($matches[1]);
    $res = $conn->query("SELECT id, nama, email, role, status_aktif FROM users WHERE api_token = '$token' LIMIT 1");
    if (!$res || $res->num_rows === 0) {
        http_response_code(401);
        echo json_encode(["success" => false, "message" => "Token tidak ditemukan."]);
        exit();
    }
    $user = $res->fetch_assoc();
    if ((int)$user['status_aktif'] !== 1) {
        http_response_code(403);
        echo json_encode(["success" => false, "message" => "Akun Anda dinonaktifkan oleh Admin."]);
        exit();
    }
    return $user;
}

function requireAdmin($conn) {
    $user = getAuthUser($conn);
    if ($user['role'] !== 'admin') {
        http_response_code(403);
        echo json_encode(["success" => false, "message" => "Akses ditolak (403). Hanya Admin yang diizinkan."]);
        exit();
    }
    return $user;
}
```

---

## Tahap 4: Pembuatan Mesin Rumus (`backend/helpers/`)

1. **`backend/helpers/ahp_math.php`:**
   - Menerima matriks perbandingan berpasangan $n \times n$ (skala Saaty $1..9$ dan kebalikannya).
   - Menghitung jumlah tiap kolom $\rightarrow$ matriks normalisasi $\rightarrow$ rata-rata baris sebagai vektor bobot $W$.
   - Menghitung $\lambda_{\max}$, $CI = \frac{\lambda_{\max} - n}{n - 1}$, dan $CR = \frac{CI}{RI}$ (dengan tabel Random Index $RI$: $n=5 \rightarrow 1.12$, $n=6 \rightarrow 1.24$, $n=7 \rightarrow 1.32$, $n=8 \rightarrow 1.41$, $n=9 \rightarrow 1.45$, $n=10 \rightarrow 1.49$).
   - Mengembalikan status `konsisten` jika $CR \le 0.1$ dan `tidak_konsisten` jika $CR > 0.1$.

2. **`backend/helpers/topsis_math.php`:**
   - Menerima daftar alternatif terfilter ($m$ baris), daftar kriteria aktif ($n$ kolom beserta jenis `benefit`/`cost`), bobot AHP ($W$), dan matriks keputusan ($X$).
   - Menghitung pembagi akar kuadrat tiap kolom: $\sqrt{\sum_{i=1}^{m} x_{ij}^2}$.
   - Menghitung matriks ternormalisasi $R_{ij} = \frac{x_{ij}}{\sqrt{\sum x_{ij}^2}}$.
   - Menghitung matriks ternormalisasi terbobot $Y_{ij} = W_j \times R_{ij}$.
   - Menentukan solusi ideal positif $A^+$ ($\max Y_{ij}$ untuk `benefit`, $\min Y_{ij}$ untuk `cost`) dan negatif $A^-$ ($\min Y_{ij}$ untuk `benefit`, $\max Y_{ij}$ untuk `cost`).
   - Menghitung jarak Euclidean $D_i^+ = \sqrt{\sum (Y_{ij} - A_j^+)^2}$ dan $D_i^- = \sqrt{\sum (Y_{ij} - A_j^-)^2}$.
   - Menghitung nilai preferensi $V_i = \frac{D_i^-}{D_i^- + D_i^+}$, mengurutkan peringkat dari $V_i$ terbesar, dan mengembalikan seluruh matriks tahapan agar dapat ditampilkan pada halaman **Langkah Perhitungan TOPSIS**.

---

## Tahap 5: Pembuatan Endpoint API (`backend/api/`)

Setiap file di `backend/api/` diawali dengan `require_once '../config/cors.php'; require_once '../config/koneksi.php';` dan merespons format JSON seragam `{"success": true/false, "message": "...", "data": ...}`:

| File API | Metode & Aksi Utama |
| :--- | :--- |
| `auth.php` | `POST ?action=login`, `POST ?action=register`, `POST ?action=forgot`, `POST ?action=profil`, `POST ?action=logout` |
| `dashboard.php` | `GET` statistik ringkasan sesuai peran token (`admin` atau `pengguna`) |
| `kriteria.php` | `GET` daftar kriteria, `POST` tambah, `PUT` edit, `DELETE` hapus; setiap perubahan status aktif kriteria mengubah status `ahp_bobot` semua user menjadi `kedaluwarsa`. |
| `smartphone.php` | `GET` daftar/detail/filter katalog, `POST` tambah satuan atau `?action=import_csv` (menggunakan `fgetcsv` bawaan PHP tanpa Composer), `PUT` edit, `DELETE` nonaktifkan/hapus. |
| `nilai.php` | `GET` matriks alternatif $\times$ kriteria, `POST` simpan perubahan nilai atau `?action=import_csv`. |
| `ahp.php` | `GET` perbandingan & bobot tersimpan user, `POST` hitung & simpan perbandingan AHP (menolak simpan final bila $CR > 0.1$). |
| `topsis.php` | `POST` jalankan filter & perhitungan TOPSIS (wajib punya bobot AHP status `konsisten`), simpan ke `perhitungan` & `hasil_ranking`, serta `GET ?id=...` untuk detail langkah perhitungan. |
| `riwayat.php` | `GET` daftar riwayat (user melihat miliknya sendiri, admin melihat semua user), `GET ?action=export_csv&id=...` untuk unduh file `.csv`, `DELETE` hapus riwayat. |
| `pengguna.php` | `GET` daftar pengguna (khusus Admin), `PUT` toggle `status_aktif` atau reset password, `DELETE` hapus pengguna. |

---

## Tahap 6: Pembuatan Antarmuka Frontend (`frontend/src/`)

1. **`frontend/src/api.js`:** Konfigurasi `BASE_URL = "http://localhost/spk-smartphone/backend/api"` dan wrapper `apiFetch(endpoint, options)` yang otomatis menyisipkan `Authorization: Bearer <token>` dari `localStorage`.
2. **`frontend/src/App.jsx`:** Mengatur `BrowserRouter` dengan pembagian rute:
   - Rute Publik: `/login`, `/register`, `/forgot-password`
   - Rute Pengguna: `/dashboard`, `/ahp`, `/rekomendasi`, `/rekomendasi/:id/langkah`, `/katalog`, `/riwayat`, `/profil`
   - Rute Admin: `/admin/dashboard`, `/admin/kriteria`, `/admin/smartphone`, `/admin/nilai`, `/admin/pengguna`, `/admin/riwayat`, `/profil`
   - Guard rute: pengguna biasa yang membuka `/admin/*` langsung diarahkan ke halaman `403 Akses Ditolak`.
3. **`frontend/src/components/Layout.jsx`:** Menampilkan **Topbar** (nama akun, badge peran, tombol Logout) dan **Sidebar** yang menunya otomatis menyesuaikan peran (`Admin` vs `Pengguna`).
4. **Halaman Fungsional (`pages/user/` & `pages/admin/`):** Menerapkan seluruh tabel, form input, modal konfirmasi hapus (`ModalHapus.jsx`), notifikasi (`Toast.jsx`), dan tombol unduh CSV sesuai rancangan.

---

## Tahap 7: Menjalankan & Menguji Aplikasi

1. Pastikan **Apache** dan **MySQL** di XAMPP dalam keadaan **Start (hijau)**.
2. Jalankan server React di terminal folder `frontend`:
   ```bash
   cd C:\xampp\htdocs\spk-smartphone\frontend
   npm run dev
   ```
3. Buka `http://localhost:5173` di browser.
4. Uji login dengan `admin@spk.test` (`admin123`) untuk mengecek data master, lalu login dengan `user@spk.test` (`user123`) untuk menguji perhitungan AHP ($CR \le 0,1$) hingga perankingan TOPSIS.