# 08 — Kamus Teknis Lengkap & Bedah Kode Menyeluruh (Backend, Frontend, Database & Matematika SPK)

Dokumen ini disusun sebagai **referensi teknis tingkat lanjut** yang membedah seluruh kode program aplikasi **SPK Pemilihan Smartphone Terbaik (AHP + TOPSIS)** beserta seluruh istilah teknis yang relevan. Gunakan dokumen ini untuk menjawab pertanyaan mendalam dari dosen penguji, baik mengenai konsep matematika SPK, arsitektur perangkat lunak, keamanan, database, hingga detail implementasi per file.

---

## DAFTAR ISI

1. [Kamus Istilah Teknis Lengkap (SPK, Matematika, Web, Security & Database)](#1-kamus-istilah-teknis-lengkap)
2. [Bedah Alur Eksekusi End-to-End (Request–Response Lifecycle)](#2-bedah-alur-eksekusi-end-to-end)
3. [Bedah Detail Modul Backend (`backend/config/` & `backend/helpers/`)](#3-bedah-detail-modul-backend-config--helpers)
4. [Bedah Detail Seluruh Endpoint REST API (`backend/api/`)](#4-bedah-detail-seluruh-endpoint-rest-api)
5. [Bedah Detail Frontend React (`frontend/src/`)](#5-bedah-detail-frontend-react)
6. [Bedah Skema Database MySQL & Integritas Historis](#6-bedah-skema-database-mysql--integritas-historis)
7. [Bedah Skrip Pengujian & Otomasi (`scripts/`)](#7-bedah-skrip-pengujian--otomasi)
8. [Bank Pertanyaan Jebakan Teknis Dosen & Jawaban Akurat](#8-bank-pertanyaan-jebakan-teknis-dosen--jawaban-akurat)

---

## 1. Kamus Istilah Teknis Lengkap

### A. Istilah Sistem Pendukung Keputusan (SPK) & Matematika MADM

1. **SPK / DSS (*Decision Support System*)**
   Sistem informasi berbasis komputer yang membantu pengambil keputusan menghadapi masalah semi-terstruktur dengan menggabungkan data, model matematis, dan antarmuka interaktif—bukan menggantikan manusia, melainkan memberi rekomendasi objektif.

2. **MADM (*Multi-Attribute Decision Making*)**
   Cabang metode SPK untuk memilih atau memeringkat sejumlah alternatif diskrit yang sudah diketahui (dalam proyek ini: 50 smartphone `A1`–`A50`) berdasarkan beberapa atribut/kriteria (`C1`–`C6`) yang saling bertentangan (*trade-off*).

3. **AHP (*Analytical Hierarchy Process*)**
   Metode yang dikembangkan oleh Thomas L. Saaty (1980) untuk menentukan bobot prioritas kriteria melalui matriks perbandingan berpasangan (*pairwise comparison*) dan menguji konsistensi penilaian pengambil keputusan.

4. **Skala Saaty (1–9)**
   Skala fundamental AHP untuk menyatakan tingkat kepentingan relatif antar dua kriteria:
   - `1`: Sama penting (*Equal importance*)
   - `3`: Sedikit lebih penting (*Moderate importance*)
   - `5`: Lebih penting (*Strong importance*)
   - `7`: Sangat lebih penting (*Very strong importance*)
   - `9`: Mutlak lebih penting (*Extreme importance*)
   - `2, 4, 6, 8`: Nilai tengah/kompromi
   - Nilai kebalikan/resiprokal ($1/x$): Jika kriteria A bernilai $k$ terhadap B, maka B bernilai $1/k$ terhadap A.

5. **Pairwise Comparison Matrix (Matriks Perbandingan Berpasangan)**
   Matriks bujur sangkar $A = [a_{ij}]$ berukuran $n \times n$ (dalam proyek ini $6 \times 6$) dengan diagonal utama $a_{ii} = 1$ dan sifat resiprokal $a_{ji} = 1 / a_{ij}$.

6. **Priority Vector / Eigenvector Bobot ($w$)**
   Vektor bobot hasil normalisasi matriks AHP (rata-rata setiap baris dari matriks yang sudah dinormalisasi per kolom), dengan syarat $\sum_{j=1}^{n} w_j = 1$. Pada proyek ini: `C1=0,2910`, `C2=0,1367`, `C3=0,1820`, `C4=0,1064`, `C5=0,2365`, `C6=0,0474`.

7. **Principal Eigenvalue ($\lambda_{\max}$)**
   Nilai eigen maksimum yang dihitung dengan rumus:
   $$\lambda_{\max} = \frac{1}{n} \sum_{i=1}^{n} \frac{(A \cdot w)_i}{w_i}$$
   Pada matriks yang konsisten sempurna, $\lambda_{\max} = n$. Pada proyek ini, $\lambda_{\max} = 6{,}0657$.

8. **CI (*Consistency Index*)**
   Indeks penyimpangan konsistensi terhadap ukuran matriks $n$:
   $$CI = \frac{\lambda_{\max} - n}{n - 1}$$
   Pada proyek ini ($n=6$): $CI = (6{,}0657 - 6)/5 = 0{,}0131$.

9. **RI (*Random Index*)**
   Indeks konsistensi rata-rata dari matriks acak berukuran $n$ menurut tabel Saaty (diimplementasikan di `getRandomIndexAHP(int $n)` pada `backend/helpers/ahp_math.php`). Untuk $n = 6$, $RI = 1{,}24$.

10. **CR (*Consistency Ratio*)**
    Rasio antara $CI$ dan $RI$:
    $$CR = \frac{CI}{RI}$$
    Ambang batas standar AHP adalah **$CR \le 0{,}10$ (`10%`)**. Jika $CR > 0{,}10$, penilaian dianggap tidak konsisten dan perlu direvisi. Pada proyek ini: $CR = 0{,}0131 / 1{,}24 = \mathbf{0{,}0106}$ (`1,06%`), sehingga **KONSISTEN**.

11. **TOPSIS (*Technique for Order Preference by Similarity to Ideal Solution*)**
    Metode MADM oleh Hwang & Yoon (1981) yang memilih alternatif terbaik berdasarkan prinsip: alternatif optimal memiliki jarak terdekat ke Solusi Ideal Positif ($A^+$) dan jarak terjauh dari Solusi Ideal Negatif ($A^-$).

12. **Kriteria *Benefit* vs *Cost***
    - **Benefit:** Semakin besar nilainya semakin baik (`C2` RAM, `C3` Baterai, `C4` Kamera, `C5` Performa Prosesor).
    - **Cost:** Semakin kecil nilainya semakin baik (`C1` Harga, `C6` Berat).

13. **Normalisasi Euclidean (Normalisasi Vektor)**
    Mengubah skala satuan yang berbeda (Rupiah, GB, mAh, MP, skor, gram) menjadi matriks tanpa satuan ($r_{ij}$) dengan rumus:
    $$r_{ij} = \frac{x_{ij}}{\sqrt{\sum_{i=1}^{m} x_{ij}^2}}$$
    Keunggulannya dibanding normalisasi min-max: mempertahankan proporsi antar nilai dan tidak langsung runtuh ke angka `0` untuk nilai minimum.

14. **Matriks Normalisasi Terbobot ($Y$)**
    Mengalikan matriks ternormalisasi dengan bobot kriteria: $y_{ij} = w_j \cdot r_{ij}$.

15. **Solusi Ideal Positif ($A^+$) dan Negatif ($A^-$)**
    - Untuk kriteria **Benefit**: $A_j^+ = \max_i(y_{ij})$ dan $A_j^- = \min_i(y_{ij})$.
    - Untuk kriteria **Cost**: $A_j^+ = \min_i(y_{ij})$ dan $A_j^- = \max_i(y_{ij})$.

16. **Jarak Euclidean ($D_i^+$ dan $D_i^-$)**
    $$D_i^+ = \sqrt{\sum_{j=1}^{n} (y_{ij} - A_j^+)^2}, \qquad D_i^- = \sqrt{\sum_{j=1}^{n} (y_{ij} - A_j^-)^2}$$

17. **Nilai Preferensi / *Closeness Coefficient* ($V_i$)**
    $$V_i = \frac{D_i^-}{D_i^+ + D_i^-}, \qquad 0 \le V_i \le 1$$
    Semakin mendekati `1`, semakin dekat alternatif ke kondisi ideal positif.

18. **Rank Reversal**
    Fenomena bergesernya skor $V_i$ atau urutan peringkat antar alternatif ketika himpunan kandidat berubah (misalnya difilter dari 50 menjadi 12 HP pada Skenario 3), karena pembagi $\sqrt{\sum x_{ij}^2}$ dan titik ideal $A^+/A^-$ dihitung ulang terhadap himpunan kandidat aktif.

---

### B. Istilah Arsitektur Web, API & Keamanan

19. **SPA (*Single Page Application*)**
    Aplikasi web berbasis React yang memuat satu dokumen HTML utama (`frontend/index.html`), lalu perpindahan halaman ditangani di sisi browser oleh `react-router-dom` tanpa me-reload seluruh halaman dari server.

20. **REST API (*Representational State Transfer API*)**
    Gaya arsitektur komunikasi client–server menggunakan protokol HTTP dan metode standar: `GET` (baca), `POST` (tambah/aksi), `PUT` (ubah), `DELETE` (hapus) dengan pertukaran data berformat JSON.

21. **CORS (*Cross-Origin Resource Sharing*)**
    Mekanisme keamanan browser yang membatasi request lintas-origin (misal dari Vite `http://localhost:5173` ke Apache `http://localhost`). Diatur di `backend/config/cors.php` agar mengizinkan header `Content-Type`, `Authorization`, `X-Requested-With`, serta metode `GET, POST, PUT, DELETE, OPTIONS`.

22. **Preflight Request (`OPTIONS`)**
    Request otomatis yang dikirim browser sebelum request non-sederhana (seperti `POST` dengan `Authorization: Bearer ...` atau `Content-Type: application/json`) untuk mengecek izin CORS. Di `cors.php`, jika metode adalah `OPTIONS`, server langsung membalas HTTP `200` dan `exit()`.

23. **Bearer Token Authentication**
    Skema autentikasi stateless berbasis token acak (`bin2hex(random_bytes(32))` sepanjang 64 karakter hex) yang disimpan di kolom `users.api_token`, dikirim oleh frontend pada header `Authorization: Bearer <token>`, dan divalidasi oleh `getAuthUser()` di `backend/config/auth_helper.php`.

24. **RBAC (*Role-Based Access Control*)**
    Pembatasan hak akses berdasarkan peran (`admin` vs `pengguna`). Di backend ditegakkan melalui `requireAdmin()` dan `requirePengguna()`; di frontend melalui komponen `ProtectedRoute` di `frontend/src/App.jsx`.

25. **Password Hashing (`PASSWORD_BCRYPT`)**
    Penyimpanan password satu arah (*one-way hash*) menggunakan fungsi `password_hash($password, PASSWORD_BCRYPT)` dan verifikasi via `password_verify()`, sehingga password asli tidak pernah tersimpan dalam bentuk *plaintext* di database.

26. **PDO (*PHP Data Objects*) & `ATTR_EMULATE_PREPARES => false`**
    Lapisan abstraksi akses database di PHP (`backend/config/koneksi.php`). Dengan `ATTR_EMULATE_PREPARES => false`, *prepared statement* dikirim dan dikompilasi secara native oleh server MySQL, mencegah **SQL Injection**.

27. **Prepared Statement (`?` / `bind_param`)**
    Teknik memisahkan struktur query SQL dari data parameter input pengguna agar input tidak dapat memanipulasi logika query SQL.

28. **Transaksi Database (ACID: `begin_transaction`, `commit`, `rollback`)**
    Mekanisme memastikan sekelompok operasi tulis (misalnya impor massal CSV di `nilai.php` atau aktivasi akun di `auth.php`) bersifat atomik: berhasil semua (`commit`) atau dibatalkan semua jika ada kegagalan (`rollback`).

29. **Pessimistic Row Locking (`FOR UPDATE`)**
    Penguncian baris pada transaksi SQL (digunakan saat aktivasi token email di `auth.php` baris 32) untuk mencegah *race condition* jika tautan aktivasi diklik dua kali bersamaan.

30. **Soft Delete vs Hard Delete**
    - **Soft Delete:** Menandai baris sebagai nonaktif (`status_aktif = 0`) tanpa menghapus baris fisik, digunakan di `kriteria.php` jika kriteria sudah pernah dipakai di `penilaian`, `ahp_bobot`, atau `perhitungan`.
    - **Hard Delete:** Menghapus baris permanen (`DELETE FROM ...`), hanya dilakukan jika data belum memiliki relasi historis.

31. **Snapshot Immutability (`snapshot_json`)**
    Menyimpan salinan spesifikasi dan nilai alternatif saat perhitungan dilakukan di kolom `hasil_ranking.snapshot_json`. Tujuannya: jika di masa depan Admin mengubah harga atau RAM suatu HP, riwayat rekomendasi lama tetap menampilkan nilai historis yang benar-benar dipakai saat perhitungan itu terjadi.

32. **UTF-8 BOM (`\xEF\xBB\xBF`)**
    Tiga byte penanda UTF-8 (*Byte Order Mark*) yang ditulis di awal file CSV pada `nilai.php` dan `riwayat.php` agar Microsoft Excel di Windows langsung mengenali karakter UTF-8 dan pemisah kolom dengan benar.

33. **Blob Download (`URL.createObjectURL`)**
    Teknik di `frontend/src/api.js` (`downloadCsv`) untuk mengunduh file CSV secara terautentikasi via Axios (`responseType: 'blob'`), menyisipkan header `Authorization: Bearer`, lalu memicu unduhan di browser tanpa membuka tab tanpa header auth.

---

## 2. Bedah Alur Eksekusi End-to-End

Contoh alur ketika **Pengguna menekan tombol "Hitung Rekomendasi TOPSIS"** di `TopsisPage.jsx`:

1. **Frontend UI (`TopsisPage.jsx`):** Mengumpulkan input filter (`max_harga`, `min_ram`, `min_baterai`, `merek`) dan sumber bobot (AHP milik user atau profil cepat), lalu memanggil `apiFetch('topsis.php', { method: 'POST', body: JSON.stringify(payload) })`.
2. **HTTP Wrapper (`frontend/src/api.js`):**
   - Membaca `spk_api_token` dari `localStorage` via `getToken()`.
   - Membentuk header `Content-Type: application/json` dan `Authorization: Bearer <token>`.
   - Mengirim request lewat instance Axios `http` (`timeout: 30000`) ke `BASE_URL`.
3. **CORS & Headers (`backend/config/cors.php`):**
   - Browser mengirim `OPTIONS` *preflight*; `cors.php` langsung merespons `200 OK`.
   - Browser mengirim `POST` asli; `cors.php` menyetel `Content-Type: application/json; charset=UTF-8`.
4. **Koneksi Database (`backend/config/koneksi.php`):**
   - `PdoCompatConnection` terhubung ke MySQL via PDO dengan `ATTR_ERRMODE => ERRMODE_EXCEPTION` dan `ATTR_EMULATE_PREPARES => false`.
5. **Autentikasi & Otorisasi (`backend/config/auth_helper.php`):**
   - `requirePengguna($conn)` memanggil `getAuthUser($conn)`.
   - Token diekstrak dari header `Authorization` (dukungan `HTTP_AUTHORIZATION`, `REDIRECT_HTTP_AUTHORIZATION`, atau `apache_request_headers()`).
   - Query ke `users` berdasarkan `api_token`; cek `status_aktif === 1` dan `role === 'pengguna'`. Jika gagal: `401` atau `403`.
6. **Eksekusi Bisnis & Matematika (`backend/api/topsis.php` + `backend/helpers/topsis_math.php`):**
   - Mengambil kriteria aktif dan alternatif (`sps_reference_topsis` / database), menerapkan filter, memvalidasi bobot berjumlah `~1.0`.
   - Memanggil `hitungTOPSIS($alternatifList, $kriteriaList, $bobotMap)`.
   - Menyimpan header di tabel `perhitungan` dan detail peringkat di tabel `hasil_ranking` (beserta `snapshot_json`).
7. **Response JSON & Render React:**
   - Backend memanggil `sendJson(true, ..., $data, 200)` dengan struktur standar `{ success, message, data }`.
   - Jika suatu saat server membalas `401` (selain endpoint login), `api.js` otomatis memanggil `clearSession()` dan mengarahkan browser ke `/login`.
   - Jika `200 OK`, `TopsisPage.jsx` merender peringkat smartphone, skor $V_i$, dan menyediakan tautan ke `LangkahPage.jsx` serta ekspor CSV.

---

## 3. Bedah Detail Modul Backend (`backend/config/` & `backend/helpers/`)

### 3.1 `backend/config/cors.php`
- **Fungsi:** Mengatur izin lintas-origin antara Vite dev server (`http://localhost:5173`, `http://127.0.0.1:5173`, `http://localhost:3000`) dan backend PHP.
- **Detail Penting:**
  - Mengekspos header `Content-Disposition` (`Access-Control-Expose-Headers: Content-Disposition`) agar fungsi `downloadCsv()` di frontend dapat membaca nama file unduhan dari server!
  - Menangani `OPTIONS` dengan kode `200` dan langsung `exit()`.

### 3.2 `backend/config/koneksi.php`
- **Fungsi:** Menyediakan adapter koneksi `PdoCompatConnection` dan `PdoCompatStatement` di atas **PDO MySQL**.
- **Kenapa memakai wrapper `PdoCompatConnection`?**
  Agar kode API tetap ringkas menggunakan pola `prepare()`, `bind_param()`, `execute()`, `get_result()`, `fetch_assoc()`, dan `insert_id`, sementara di balik layar seluruh query dijalankan melalui **PDO native prepared statements** (`PDO::ATTR_EMULATE_PREPARES => false`, `PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC`).
- **Keamanan:** Jika terjadi error koneksi PDO, server mengembalikan JSON HTTP `500` tanpa membocorkan detail kredensial database.

### 3.3 `backend/config/auth_helper.php`
- **`sendJson(bool $success, string $message, $data = null, int $statusCode = 200): void`**
  Helper tunggal untuk format respons JSON seragam (`success`, `message`, `data`).
- **`getJsonBody(): array`**
  Membaca `php://input` dan mem-parsing JSON menjadi array asosiatif.
- **`getBearerToken(): ?string`**
  Mengambil token Bearer dari header `Authorization` dengan beberapa fallback server Apache (`$_SERVER['HTTP_AUTHORIZATION']`, `REDIRECT_HTTP_AUTHORIZATION`, `apache_request_headers()`).
- **`getAuthUser(PdoCompatConnection $conn): array`**
  Mencocokkan `api_token` di tabel `users`. Mengembalikan `401` jika token kosong/tidak valid, dan `403` jika akun dinonaktifkan (`status_aktif !== 1`).
- **`requireAdmin(PdoCompatConnection $conn): array`** & **`requirePengguna(PdoCompatConnection $conn): array`**
  Menegakkan pembatasan peran dengan HTTP `403` jika role tidak sesuai.

### 3.4 `backend/helpers/ahp_math.php`
- **`getRandomIndexAHP(int $n): float`**
  Mengembalikan konstanta Random Index Saaty untuk $n = 1 \dots 15$:
  `1:0.00, 2:0.00, 3:0.58, 4:0.90, 5:1.12, 6:1.24, 7:1.32, 8:1.41, 9:1.45, 10:1.49, ...`
- **`hitungAHP(array $matriksInput): array`**
  1. Validasi jumlah kriteria $n \ge 1$ dan setiap baris berbentuk matriks bujur sangkar $n \times n$ dengan nilai $> 0$.
  2. Menghitung `jumlah_kolom` tiap kolom $j$.
  3. Membentuk `matriks_normalisasi` ($a_{ij} / \text{jumlah\_kolom}[j]$).
  4. Menghitung vektor `bobot` ($w_i =$ rata-rata baris matriks normalisasi).
  5. Menghitung `vektor_jumlah_terbobot` ($A \cdot w$) dan `rasio_konsistensi_vektor` ($(A \cdot w)_i / w_i$).
  6. Menghitung `lambda_max`, `ci`, `ri`, `cr`, serta boolean `is_konsisten` (`$cr <= 0.10` atau `$n <= 2`).

### 3.5 `backend/helpers/topsis_math.php`
- **`hitungTOPSIS(array $alternatifList, array $kriteriaList, array $bobotMap): array`**
  1. Validasi daftar alternatif & kriteria tidak kosong.
  2. Membangun **Matriks Keputusan ($X$)** dan memvalidasi bahwa setiap alternatif memiliki nilai numerik lengkap untuk semua kriteria aktif.
  3. Menghitung **Pembagi Normalisasi Euclidean** (`sqrt(sum(x^2))` per kriteria); jika pembagi `0`, melempar `InvalidArgumentException` (mencegah *division by zero*).
  4. Membentuk **Matriks Ternormalisasi ($R$)** dan **Matriks Terbobot ($Y$)**.
  5. Menentukan **Solusi Ideal Positif ($A^+$)** dan **Solusi Ideal Negatif ($A^-$)** sesuai `jenis` (`benefit` vs `cost`).
  6. Menghitung jarak **`d_plus` ($D_i^+$)** dan **`d_minus` ($D_i^-$)**.
  7. Menghitung **`nilai_v` ($V_i = D_i^- / (D_i^+ + D_i^-)$)** dengan guard jika penyebut `0` maka `nilai_v = 0.0`.
  8. Mengurutkan ranking menurun berdasarkan `nilai_v` (tie-breaker: `d_minus` lebih besar, lalu kode/nama alternatif).

### 3.6 `backend/helpers/domain_validation.php`
- **`maxPlausibleCriterionValue(array $criterion): float`** & **`validateCriterionValue($value, array $criterion): ?string`**
  Menjaga kewajaran domain nilai agar tidak ada input ekstrem/tidak masuk akal saat input manual maupun impor CSV/XLSX:
  - Harga/Rupiah: maks `1.000.000.000`
  - RAM/GB: maks `1024` dan wajib bilangan bulat (`floor($number) === $number`)
  - Baterai/mAh: maks `50.000`
  - Kamera/MP: maks `1.000`
  - Berat/gram: maks `10.000`
  - Wajib numerik, terhingga (`is_finite`), dan $> 0$.
- **`validateSmartphoneImportRows()`** & **`validateNilaiImportRows()`**
  Memvalidasi header wajib, duplikasi kode, rentang tahun rilis (`2000–2100`), dan kelengkapan nilai seluruh kriteria aktif sebelum transaksi database dijalankan.

---

## 4. Bedah Detail Seluruh Endpoint REST API (`backend/api/`)

| File Endpoint | Metode HTTP & Aksi | Hak Akses | Ringkasan Logika & Fitur Penting |
|---|---|---|---|
| `auth.php` | `GET ?action=me`, `GET ?action=activate`, `POST ?action=login/register/forgot/profil/logout` | Publik (login/register/activate/forgot) & Login (`me/profil/logout`) | Verifikasi bcrypt, cek `email_verified = 1` & `status_aktif = 1`, generate token 64 hex, aktivasi akun dengan transaksi `FOR UPDATE`. |
| `dashboard.php` | `GET` | Login (`admin` / `pengguna`) | Untuk Admin: KPI master HP, kelengkapan sel penilaian (%), grafik merek, 5 aktivitas terbaru. Untuk Pengguna: status AHP (`belum_diisi`/`kedaluwarsa`/konsisten), total riwayat, Top 5 terakhir. |
| `kriteria.php` | `GET`, `POST`, `PUT`, `DELETE` | `GET`: Login; `POST/PUT/DELETE`: Admin | Menjaga aturan **minimal 5 kriteria aktif** (`422` jika mencoba menonaktifkan di bawah 5). Mengubah status/jenis kriteria otomatis menandai seluruh `ahp_bobot` sebagai `kedaluwarsa`. Mendukung *soft delete* jika sudah berelasi. |
| `smartphone.php` | `GET`, `POST`, `PUT`, `DELETE`, import/preview | `GET`: Login; Tulis: Admin | CRUD data alternatif smartphone (`kode`, `merek`, `model`, `chipset`, `tahun_rilis`, gambar). |
| `nilai.php` | `GET`, `GET ?action=template_csv`, `POST`, `POST ?action=preview_import/import_csv`, `DELETE` | `GET`: Login; Tulis: Admin | Mengembalikan matriks `alternatif × kriteria` beserta indikator `belum_lengkap`. Mendukung unduh template CSV (dengan BOM UTF-8) dan impor massal transaksional (`ON DUPLICATE KEY UPDATE`). |
| `ahp.php` | `GET`, `POST` | Pengguna (`requirePengguna`) | `buildDefaultMatrix(int $n)` menyediakan preset matriks konsisten (`CR = 0,0106`). `POST` menghitung `hitungAHP()` dan menyimpan bobot per user ke tabel `ahp_bobot`. |
| `topsis.php` | `GET`, `POST` | Pengguna (`requirePengguna`) | Menyediakan `daftarProfilBobotTOPSIS()`, populasi 50 alternatif `sps_reference_topsis`, filter (`max_harga`, `min_ram`, `min_baterai`, `merek`), eksekusi `hitungTOPSIS()`, dan penyimpanan ke `perhitungan` + `hasil_ranking` dengan `snapshot_json`. |
| `riwayat.php` | `GET`, `GET ?id=`, `GET ?action=export_csv&id=`, `DELETE` | Login (Pengguna: milik sendiri; Admin: semua) | Membaca `snapshot_json` jika tersedia sehingga data historis tidak berubah meski master diedit. Ekspor CSV dengan header `Content-Disposition` dan BOM UTF-8. |
| `pengguna.php` | `GET`, `PUT` (`toggle_status`/`reset_password`), `DELETE` | Admin (`requireAdmin`) | Mencegah Admin menonaktifkan/menghapus akun sendiri, serta mencegah penghapusan **satu-satunya Admin aktif** (`422`). Menonaktifkan akun langsung mengosongkan `api_token`. |

---

## 5. Bedah Detail Frontend React (`frontend/src/`)

### 5.1 Konfigurasi & Utilitas Inti
- **`frontend/package.json`:** React `18.3.1`, React Router DOM `6.30.6`, Axios `1.22.0`, Bootstrap `5.3.9`, Lucide React `0.469.0`, Vite `6.0.3`.
- **`frontend/src/api.js`:**
  - `BASE_URL` dari `import.meta.env.VITE_API_BASE_URL` atau default XAMPP `http://localhost/spk-smartphone-ahp-topsis/backend/api`.
  - Penyimpanan sesi di `localStorage` (`spk_api_token`, `spk_user`).
  - `apiFetch()`: mendeteksi otomatis `FormData` vs JSON, menyisipkan `Authorization: Bearer <token>`, menangani auto-logout jika server membalas `401`.
  - `downloadCsv()`: mengunduh CSV sebagai `Blob` agar tetap membawa Bearer token.
- **`frontend/src/App.jsx`:**
  - Komponen `ProtectedRoute` mengecek token + role user sebelum merender halaman admin (`/admin/*`) maupun pengguna (`/user/*`).

### 5.2 Komponen Reusable (`frontend/src/components/`)
- `Layout.jsx`: Kerangka navigasi sidebar/header responsif sesuai role.
- `ErrorBoundary.jsx`: Menangkap error runtime React agar layar tidak blank putih.
- `ModalHapus.jsx`: Dialog konfirmasi sebelum operasi `DELETE`.
- `SmartphoneImage.jsx`: Menampilkan foto smartphone dengan fallback ilustrasi jika gambar lokal belum tersedia.
- `Toast.jsx`: Notifikasi feedback sukses/error untuk setiap aksi user.

### 5.3 Halaman Admin (`frontend/src/pages/admin/`) & Pengguna (`frontend/src/pages/user/`)
- **Admin:** `AdminDashboard.jsx`, `KriteriaAdmin.jsx`, `SmartphoneAdmin.jsx`, `NilaiAdmin.jsx`, `PenggunaAdmin.jsx`, `RiwayatAdmin.jsx`.
- **Pengguna:** `UserDashboard.jsx`, `KatalogPage.jsx`, `AhpPage.jsx`, `TopsisPage.jsx`, `LangkahPage.jsx`, `RiwayatUserPage.jsx`.
- **Umum:** `AuthPages.jsx` (Login, Register, Forgot/Reset Password), `ProfilPage.jsx`.

---

## 6. Bedah Skema Database MySQL & Integritas Historis

Berdasarkan `backend/database.sql` dan `backend/migrations/001`–`006`:

1. **`users`**: Menyimpan akun (`id`, `nama`, `email`, `password` bcrypt, `role` enum `'admin'|'pengguna'`, `status_aktif`, `email_verified`, `api_token`).
2. **`kriteria`**: Menyimpan daftar kriteria (`id`, `kode` unik seperti `C1`–`C6`, `nama`, `jenis` `'benefit'|'cost'`, `satuan`, `status_aktif`).
3. **`alternatif`**: Menyimpan master smartphone (`id`, `kode` `A1`–`A50`, `merek`, `model`, `chipset`, `tahun_rilis`, `status_aktif`).
4. **`penilaian`**: Tabel relasi *many-to-many* bernilai (`alternatif_id`, `kriteria_id`, `nilai`) dengan *unique constraint* pada pasangan `(alternatif_id, kriteria_id)` sehingga bisa memakai `ON DUPLICATE KEY UPDATE`.
5. **`ahp_bobot`**: Menyimpan hasil bobot AHP per user (`user_id`, `kriteria_id`, `bobot`, `lambda_max`, `ci`, `cr`, `status` `'aktif'|'kedaluwarsa'`).
6. **`perhitungan`**: Header riwayat eksekusi TOPSIS (`id`, `user_id`, `tanggal`, `filter_json`, `bobot_json`, `jumlah_alternatif`).
7. **`hasil_ranking`**: Detail peringkat per perhitungan (`perhitungan_id`, `alternatif_id`, `peringkat`, `d_plus`, `d_minus`, `nilai_v`, `snapshot_json`).
8. **`account_verification_tokens`** & tabel token reset password: Menyimpan `token_hash` (`SHA-256`), `expires_at`, dan `used_at` untuk verifikasi email & keamanan reset password.

---

## 7. Bedah Skrip Pengujian & Otomasi (`scripts/`)

1. **`scripts/test_topsis_independen.php`**
   Menguji algoritma `hitungTOPSIS()` secara terisolasi tanpa ketergantungan HTTP/DB untuk memastikan rumus normalisasi, solusi ideal, jarak, dan skor $V_i$ berjalan akurat.
2. **`scripts/test_algoritma_regresi.php`**
   Skrip uji regresi untuk memastikan perubahan kode tidak merusak konsistensi perhitungan `hitungAHP()` dan `hitungTOPSIS()` terhadap hasil acuan (`CR = 0,0106`, Top 3 `A27/A22/A21`).
3. **`scripts/import_mobile_dataset.php`**
   Mengimpor dan menormalisasi dataset smartphone dari Excel/CSV ke format tervalidasi (`data/mobiles_dataset_normalized.csv`) serta menulis laporan ke `docs/03_laporan_perubahan_data.md`.
4. **`scripts/fetch_images.php`**
   Mengunduh gambar smartphone berlisensi bebas (CC0, Public Domain, CC BY, CC BY-SA) dengan cache dan atribusi CSV (`ATTRIBUTION.csv`), serta menulis status ke `docs/04_laporan_gambar.md`.

---

## 8. Bank Pertanyaan Jebakan Teknis Dosen & Jawaban Akurat

### Q1: *"Bagaimana jika pembagi normalisasi Euclidean ($\sqrt{\sum x_{ij}^2}$) bernilai `0`?"*
**Jawaban:** Di `backend/helpers/topsis_math.php`, sebelum membagi `x_ij / pembagi`, ada pengecekan eksplisit `if ($pembagi <= 0)`. Jika terjadi, fungsi langsung melempar `InvalidArgumentException` agar tidak muncul error *Division by zero*. Selain itu, di `domain_validation.php`, setiap nilai kriteria wajib $> 0$.

### Q2: *"Bagaimana jika seluruh kandidat punya spesifikasi identik sehingga $D_i^+ + D_i^- = 0$?"*
**Jawaban:** Di `hitungTOPSIS()`, saat menghitung $V_i = D_i^- / (D_i^+ + D_i^-)$, terdapat pengecekan penyebut: jika `($dPlus + $dMinus) == 0`, maka `nilai_v` ditetapkan `0.0` dengan aman tanpa `NaN` atau crash.

### Q3: *"Kenapa di `koneksi.php` pakai PDO dengan `ATTR_EMULATE_PREPARES => false`?"*
**Jawaban:** Karena dengan `ATTR_EMULATE_PREPARES => false`, placeholder `?` dikompilasi langsung oleh engine MySQL (*native prepared statements*), bukan disimulasikan oleh string replacement PHP. Ini memberikan perlindungan maksimal terhadap SQL Injection.

### Q4: *"Apa yang terjadi pada riwayat rekomendasi lama kalau Admin hari ini mengubah harga HP `A27` atau menonaktifkan kriteria?"*
**Jawaban:**
1. Jika Admin menonaktifkan kriteria yang sudah dipakai di `penilaian`/`ahp_bobot`/`perhitungan`, `kriteria.php` melakukan **soft delete** (`status_aktif = 0`) sehingga foreign key dan data lama tidak rusak, serta menandai seluruh `ahp_bobot` sebagai `kedaluwarsa` agar user menghitung ulang AHP.
2. Pada riwayat TOPSIS, `hasil_ranking.snapshot_json` menyimpan salinan spesifikasi dan nilai kriteria saat perhitungan dijalankan, dan `riwayat.php` memprioritaskan `snapshot_json` saat menampilkan detail maupun ekspor CSV. Jadi riwayat masa lalu tetap akurat secara historis.

### Q5: *"Kenapa Admin tidak bisa menghapus kriteria hingga tersisa kurang dari 5?"*
**Jawaban:** Karena spesifikasi tugas SPK mewajibkan **minimal 5 kriteria**. Guard ini diterapkan langsung di backend (`kriteria.php` pada `PUT` dan `DELETE`) dengan HTTP `422 Unprocessable Entity` apabila jumlah kriteria aktif $\le 5$.

### Q6: *"Bagaimana cara Frontend mengunduh CSV jika endpoint `riwayat.php?action=export_csv` butuh Bearer Token?"*
**Jawaban:** Link `<a href="...">` biasa tidak bisa mengirim header `Authorization: Bearer`. Oleh karena itu, `frontend/src/api.js` menyediakan fungsi `downloadCsv()` yang meminta file melalui Axios (`responseType: 'blob'`) dengan header Bearer token, membaca nama file dari header `Content-Disposition` (yang diekspos oleh `cors.php`), lalu membuat URL sementara via `URL.createObjectURL(blob)` untuk memicu unduhan di browser.
