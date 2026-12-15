# Panduan Lengkap Tanya-Jawab (Q&A) Presentasi SPK Pemilihan Smartphone (AHP–TOPSIS)

Dokumen ini disusun berdasarkan struktur, logika, database, dan kode aktual pada proyek ini agar Anda siap menjawab pertanyaan dosen dari tingkat paling konseptual/umum hingga paling teknis.

---

## Daftar Isi

1. [Pertanyaan Umum & Konsep SPK](#1-pertanyaan-umum--konsep-spk)
2. [Pertanyaan Desain Sistem & Peran (Kenapa Ada Admin dan Pengguna?)](#2-pertanyaan-desain-sistem--peran-kenapa-ada-admin-dan-pengguna)
3. [Pertanyaan Metodologi AHP (Analytic Hierarchy Process)](#3-pertanyaan-metodologi-ahp-analytic-hierarchy-process)
4. [Pertanyaan Metodologi TOPSIS](#4-pertanyaan-metodologi-topsis)
5. [Pertanyaan Kriteria, Dataset, & Penilaian](#5-pertanyaan-kriteria-dataset--penilaian)
6. [Pertanyaan Arsitektur Teknis, API, & Database](#6-pertanyaan-arsitektur-teknis-api--database)
7. [Pertanyaan Keamanan, Validasi, & Integritas Data](#7-pertanyaan-keamanan-validasi--integritas-data)
8. [Pertanyaan Pengujian, Edge Case, & "Jebakan" Dosen](#8-pertanyaan-pengujian-edge-case--jebakan-dosen)

---

## 1. Pertanyaan Umum & Konsep SPK

### Q1: Apa latar belakang masalah dan tujuan aplikasi ini?
**Jawaban:**
Membeli smartphone melibatkan banyak faktor yang saling bertentangan (*multi-criteria*), misalnya pengguna ingin harga murah, tetapi juga menginginkan RAM besar, baterai awet, kamera tajam, prosesor kencang, dan bobot ringan. Jika membandingkan puluhan perangkat secara manual, pengguna rentan bias atau bingung.
Aplikasi ini membantu pengambil keputusan (*decision maker*) menyaring kandidat smartphone sesuai kebutuhan, membobotkan prioritas kriteria secara terukur, lalu menghasilkan peringkat objektif dari yang paling mendekati solusi ideal.

### Q2: Mengapa menggabungkan metode AHP dan TOPSIS? Kenapa tidak salah satu saja?
**Jawaban:**
Keduanya saling melengkapi kelemahan masing-masing:
- **AHP unggul di pembobotan kriteria**, karena menyediakan perbandingan berpasangan (*pairwise comparison*) dengan Skala Saaty 1–9 serta uji konsistensi ($CR \le 0{,}10$). Namun, jika AHP dipakai langsung untuk meranking 50 alternatif smartphone, pengguna harus mengisi matriks $50 \times 50$ untuk setiap kriteria—ini tidak praktis.
- **TOPSIS unggul di perankingan banyak alternatif**, karena efisien menghitung jarak ke solusi ideal positif ($A^+$) dan negatif ($A^-$) untuk puluhan hingga ratusan alternatif. Namun, TOPSIS tidak memiliki mekanisme baku untuk menentukan bobot kriteria.
- **Solusi Hybrid (AHP–TOPSIS):** AHP dipakai untuk menghasilkan vektor bobot kriteria ($W_j$) yang valid dan konsisten, lalu bobot tersebut dipakai oleh TOPSIS untuk meranking 50 alternatif smartphone.

### Q3: Mengapa aplikasi ini dikategorikan sebagai Sistem Pendukung Keputusan (SPK), bukan sistem penentu keputusan mutlak?
**Jawaban:**
Karena hasil akhir aplikasi berupa **rekomendasi peringkat** berdasarkan nilai preferensi ($V_i$) dan preferensi subjektif pengguna saat mengisi AHP atau memilih filter. Keputusan akhir tetap berada di tangan pengguna, dan sistem juga menyediakan transparansi penuh lewat halaman **Langkah Perhitungan** (`LangkahPage`) agar pengguna memahami *mengapa* suatu smartphone berada di peringkat pertama.

---

## 2. Pertanyaan Desain Sistem & Peran (Kenapa Ada Admin dan Pengguna?)

### Q4: Kenapa sistem ini harus memisahkan peran `Admin` dan `Pengguna`?
**Jawaban:**
Pemisahan peran (*Role-Based Access Control* / RBAC) diterapkan untuk **pemisahan tugas (*separation of duties*)**, **objektivitas data**, dan **keamanan**:
1. **Menjaga objektivitas data master:** Admin bertugas mengelola data yang sifatnya faktual dan berlaku global bagi semua orang: daftar kriteria (`kriteria`), katalog smartphone (`alternatif`), dan matriks nilai spesifikasi (`penilaian`), serta memantau akun (`users`) dan seluruh riwayat (`riwayat`).
2. **Menjaga personalisasi preferensi keputusan:** Setiap `Pengguna` memiliki kebutuhan dan anggaran yang berbeda (misalnya mahasiswa hemat vs gamer vs fotografer). Oleh karena itu, perbandingan berpasangan AHP (`ahp_perbandingan`), bobot AHP (`ahp_bobot`), filter TOPSIS, dan riwayat perhitungan disimpan **per `user_id`**.
3. **Mencegah manipulasi/bias:** Di backend (`backend/config/auth_helper.php`), endpoint `POST /api/ahp.php` dan `POST /api/topsis.php` dilindungi fungsi `requirePengguna($conn)`, sedangkan endpoint master data dilindungi `requireAdmin($conn)`. Pengguna tidak bisa mengubah harga/skor spesifikasi smartphone agar menang, dan Admin tidak mencampuri proses pengambilan keputusan pribadi pengguna.

### Q5: Apa saja hak akses detail masing-masing peran?
**Jawaban:**
Berdasarkan `frontend/src/App.jsx` dan `backend/api/*.php`:
- **Admin (`role = 'admin'`):**
  - Dashboard statistik global (`/admin/dashboard`)
  - CRUD Kriteria (`/admin/kriteria` -> `kriteria.php`)
  - CRUD & Import massal CSV/XLSX Smartphone (`/admin/smartphone` -> `smartphone.php`)
  - Pengisian & Import Nilai Penilaian Smartphone (`/admin/nilai` -> `nilai.php`)
  - Manajemen Pengguna: lihat daftar, aktif/nonaktifkan, ubah role, reset password (`/admin/pengguna` -> `pengguna.php`)
  - Monitoring seluruh riwayat perhitungan semua pengguna + export CSV (`/admin/riwayat` -> `riwayat.php`)
  - Melihat detail langkah perhitungan (`/rekomendasi/:id/langkah`) dan Profil (`/profil`).
- **Pengguna (`role = 'pengguna'`):**
  - Dashboard pengguna & status bobot AHP (`/dashboard`)
  - Katalog Smartphone (`/katalog`)
  - Pembobotan AHP & uji konsistensi (`/ahp` -> `ahp.php`)
  - Proses Rekomendasi TOPSIS dengan filter & pilihan mode bobot (`/rekomendasi` -> `topsis.php`)
  - Detail langkah perhitungan TOPSIS miliknya sendiri (`/rekomendasi/:id/langkah`)
  - Riwayat perhitungan pribadi & export CSV (`/riwayat` -> `riwayat.php`)
  - Profil (`/profil`).

### Q6: Apa yang terjadi jika Pengguna mencoba mengakses halaman Admin secara langsung lewat URL atau API?
**Jawaban:**
- **Di Frontend (`ProtectedRoute` pada `App.jsx`):** Jika role tidak sesuai `allowedRoles`, sistem langsung merender halaman **403 Forbidden** (`ForbiddenPage`).
- **Di Backend (`auth_helper.php`):** Fungsi `requireAdmin($conn)` memeriksa `$user['role'] !== 'admin'`. Jika bukan admin, server menghentikan eksekusi dan mengembalikan HTTP status **403 Forbidden** dengan JSON error. Jadi proteksi tidak hanya di UI, tetapi juga dikunci di sisi server.

### Q7: Apa yang terjadi pada bobot Pengguna jika Admin mengubah kriteria (menambah, menonaktifkan, atau mengubah jenis Cost/Benefit)?
**Jawaban:**
Di `backend/api/kriteria.php`, setiap kali Admin menambah kriteria baru, menghapus/menonaktifkan kriteria, atau mengubah `status_aktif` maupun `jenis` (`cost`/`benefit`), sistem otomatis menjalankan query untuk menandai seluruh baris di tabel `ahp_bobot` menjadi status **`kedaluwarsa`**.
Akibatnya, saat pengguna ingin menjalankan TOPSIS mode AHP, sistem memblokirnya dan meminta pengguna melakukan perhitungan ulang matriks AHP agar bobot selalu selaras dengan daftar kriteria aktif terbaru.

---

## 3. Pertanyaan Metodologi AHP (Analytic Hierarchy Process)

### Q8: Bagaimana alur perhitungan AHP di dalam kode aplikasi ini?
**Jawaban:**
Logika matematis AHP dipisahkan di `backend/helpers/ahp_math.php` dalam fungsi `hitungAHP($matriksInput)` dengan 7 tahapan persis sesuai teori Saaty:
1. **Validasi & Pembentukan Matriks ($M$):** Ukuran $n \times n$ (minimal $n \ge 2$). Diagonal utama ($i = j$) wajib `1`. Segitiga atas ($j > i$) divalidasi harus sesuai Skala Saaty (`1..9` atau pecahan `1/2..1/9`). Segitiga bawah ($j < i$) otomatis dihitung sebagai kebalikannya: $m_{ji} = \frac{1}{m_{ij}}$.
2. **Penjumlahan Tiap Kolom ($S_j$):** $S_j = \sum_{i=1}^{n} m_{ij}$.
3. **Normalisasi Matriks ($N_{ij}$):** Setiap elemen dibagi jumlah kolomnya: $N_{ij} = \frac{m_{ij}}{S_j}$.
4. **Vektor Bobot Prioritas ($W_i$):** Rata-rata tiap baris matriks normalisasi: $W_i = \frac{1}{n} \sum_{j=1}^{n} N_{ij}$ (total semua $W_i = 1$).
5. **Nilai Eigen Maksimum ($\lambda_{\max}$):**
   - Kalikan matriks awal $M$ dengan vektor bobot $W$: $(M \cdot W)_i$.
   - Hitung rasio konsistensi per baris: $\frac{(M \cdot W)_i}{W_i}$.
   - $\lambda_{\max}$ adalah rata-rata dari seluruh rasio tersebut.
6. **Consistency Index ($CI$):** $CI = \frac{\lambda_{\max} - n}{n - 1}$.
7. **Consistency Ratio ($CR$):** $CR = \frac{CI}{RI}$, di mana $RI$ diambil dari tabel Random Index (`getRandomIndexAHP($n)`). Untuk $n = 6$ kriteria, nilai $RI = 1{,}24$.

### Q9: Mengapa syarat konsistensi AHP harus $CR \le 0{,}10$? Bagaimana aplikasi menegakkannya?
**Jawaban:**
Menurut Thomas L. Saaty, batas toleransi ketidakkonsistenan penilaian manusia adalah 10% ($CR \le 0{,}10$). Contoh ketidakkonsistenan: pengguna menilai A lebih penting dari B, B lebih penting dari C, tetapi C dinilai lebih penting dari A.
Di `backend/api/ahp.php`:
- Jika $CR > 0{,}10$, API mengembalikan `saved: false` dengan status `'tidak_konsisten'`, dan **bobot tidak disimpan ke database**.
- Di `backend/api/topsis.php`, proses TOPSIS menggunakan bobot AHP akan **diblokir (HTTP 422)** jika status bobot pengguna `'belum_diisi'`, `'kedaluwarsa'`, atau `'tidak_konsisten'`.

### Q10: Mengapa di `topsis.php` ada proses hitung ulang AHP dari tabel `ahp_perbandingan` sebelum TOPSIS dijalankan?
**Jawaban:**
Di database MySQL, kolom `ahp_bobot.bobot` bertipe `DECIMAL(10,6)` sehingga bobot tersimpan dengan pembulatan 6 angka di belakang koma. Untuk menjaga akurasi matematis dan agar hasil TOPSIS di aplikasi sama persis dengan perhitungan manual di spreadsheet/workbook, `topsis.php` membaca kembali matriks Saaty dari `ahp_perbandingan` lalu memanggil `hitungAHP()` untuk mendapatkan vektor bobot presisi penuh (*floating-point*) sebelum dikirim ke `hitungTOPSIS()`.

---

## 4. Pertanyaan Metodologi TOPSIS

### Q11: Bagaimana langkah perhitungan TOPSIS di dalam kode aplikasi ini?
**Jawaban:**
Seluruh perhitungan TOPSIS berada di `backend/helpers/topsis_math.php` pada fungsi `hitungTOPSIS($alternatifList, $kriteriaList, $bobotMap)`:
1. **Matriks Keputusan ($X$):** $x_{ij}$ adalah nilai alternatif ke-$i$ pada kriteria ke-$j$.
2. **Pembagi Euclidean:** $\text{pembagi}_j = \sqrt{\sum_{i=1}^{m} x_{ij}^2}$ untuk setiap kolom kriteria $j$.
3. **Matriks Ternormalisasi ($R$):** $R_{ij} = \frac{x_{ij}}{\text{pembagi}_j}$. Langkah ini menghilangkan perbedaan satuan (Rupiah, GB, mAh, MP, Skor, Gram) sehingga semua kriteria berada pada skala tak berdimensi.
4. **Matriks Ternormalisasi Terbobot ($Y$):** $Y_{ij} = W_j \cdot R_{ij}$, di mana $W_j$ adalah bobot dari AHP (atau profil bobot).
5. **Solusi Ideal Positif ($A^+$) dan Negatif ($A^-$):**
   - Jika kriteria bertipe **`benefit`** (semakin besar semakin baik): $A_j^+ = \max_i(Y_{ij})$ dan $A_j^- = \min_i(Y_{ij})$.
   - Jika kriteria bertipe **`cost`** (semakin kecil semakin baik, seperti Harga dan Berat): $A_j^+ = \min_i(Y_{ij})$ dan $A_j^- = \max_i(Y_{ij})$.
6. **Jarak ke Solusi Ideal ($D^+$ dan $D^-$):**
   - $D_i^+ = \sqrt{\sum_{j=1}^{n} (Y_{ij} - A_j^+)^2}$
   - $D_i^- = \sqrt{\sum_{j=1}^{n} (Y_{ij} - A_j^-)^2}$
7. **Nilai Preferensi ($V_i$):**
   - $V_i = \frac{D_i^-}{D_i^- + D_i^+}$ (rentang nilai $0 \le V_i \le 1$).
8. **Perankingan:** Alternatif diurutkan menurun berdasarkan $V_i$ terbesar. Jika ada nilai $V_i$ yang identik (selisih $\le 10^{-12}$), digunakan *tie-breaker* urutan `kode` menaik.

### Q12: Apa maksud fitur "Profil Bobot" (Gamer, Fotografer, Hemat) di halaman Rekomendasi TOPSIS?
**Jawaban:**
Selain menggunakan bobot hasil perhitungan **AHP Aktif** milik pengguna, `backend/api/topsis.php` (`daftarProfilBobotTOPSIS()`) menyediakan 3 profil skenario cepat (total masing-masing bobot = 1.00) untuk kriteria C1–C6:
- **Gamer:** Fokus Prosesor C5 (`0.45`) & RAM C2 (`0.20`).
- **Fotografer:** Fokus Kamera C4 (`0.45`), Harga C1 (`0.15`), Baterai C3 (`0.15`).
- **Hemat:** Fokus Harga C1 (`0.50`), Baterai C3 (`0.15`), Prosesor C5 (`0.15`).
Fitur ini memudahkan pengguna menguji sensitivitas ranking (*what-if analysis*) antar skenario tanpa harus menimpa matriks AHP miliknya.

### Q13: Mengapa jika filter spesifikasi diubah, peringkat atau nilai $V$ smartphone yang sama bisa berubah? (Fenomena *Rank Reversal*)
**Jawaban:**
Ini adalah sifat matematis alami dari TOPSIS. Pada langkah normalisasi Euclidean ($\sqrt{\sum x_{ij}^2}$) serta penentuan $A^+$ dan $A^-$, nilai sangat bergantung pada **himpunan kandidat yang lolos filter**. Jika jumlah atau daftar kandidat berubah (misalnya difilter `max_harga <= 5.000.000`), nilai pembagi, $A^+$, dan $A^-$ ikut berubah, sehingga skor $V_i$ dan urutan antar kandidat bisa bergeser.

---

## 5. Pertanyaan Kriteria, Dataset, & Penilaian

### Q14: Kriteria apa saja yang digunakan dan mana yang bertipe Cost vs Benefit?
**Jawaban:**
Sistem menggunakan **6 kriteria aktif (C1–C6)** sesuai `database.sql` dan migrasi `005_align_criteria_with_ahp_topsis_workbooks.sql`:
1. **C1 — Harga** (`cost`, satuan: `Rupiah`) -> makin murah makin baik.
2. **C2 — RAM** (`benefit`, satuan: `GB`) -> makin besar makin baik.
3. **C3 — Baterai** (`benefit`, satuan: `mAh`) -> makin besar makin tahan lama.
4. **C4 — Kamera** (`benefit`, satuan: `MP`) -> makin tinggi resolusi makin baik.
5. **C5 — Prosesor** (`benefit`, satuan: `Skor` 1–100) -> makin tinggi skor performa makin baik.
6. **C6 — Berat** (`cost`, satuan: `Gram`) -> makin ringan makin nyaman.

*(Catatan: Jika sebelumnya pernah ada kriteria C7, pada migrasi `005` kriteria tersebut dinonaktifkan dengan `status_aktif = 0` agar tetap tersimpan untuk audit riwayat lama, namun dikecualikan dari perhitungan baru sehingga selaras dengan acuan C1–C6).*

### Q15: Dari mana data 50 smartphone (A01–A50) berasal dan bagaimana cara kerja tabel `sps_reference_topsis`?
**Jawaban:**
Di database terdapat 50 smartphone awal (`A01`–`A50`) dan nilai spesifikasi di tabel `penilaian`. Selain itu, pada migrasi `006_sps_reference_topsis.sql` ditambahkan tabel `sps_reference_topsis` yang berisi 50 alternatif acuan SPS yang dipetakan ke `alternatif.id`.
Tujuannya: Admin tetap bisa menambah/mengelola katalog smartphone di tabel `alternatif` (terlihat di halaman Katalog), namun saat mesin TOPSIS dijalankan di `topsis.php`, populasi perhitungan mengikuti 50 alternatif acuan SPS (`status_aktif = 1`) sehingga hasil perhitungannya konsisten dan dapat diverifikasi langsung terhadap lembar perhitungan manual/workbook.

---

## 6. Pertanyaan Arsitektur Teknis, API, & Database

### Q16: Bagaimana arsitektur aplikasi ini secara keseluruhan?
**Jawaban:**
Aplikasi menggunakan arsitektur **Client–Server terpisah (Decoupled SPA + REST-like JSON API)**:
- **Frontend (`frontend/`):** Single Page Application (SPA) menggunakan **React 18** + **Vite 6**, routing dengan **React Router DOM v6**, komunikasi HTTP menggunakan **Axios** (`frontend/src/api.js`), dan antarmuka menggunakan **Bootstrap 5** + **React Bootstrap** + ikon **Lucide React**.
- **Backend (`backend/`):** **PHP Native** dengan arsitektur modular:
  - `config/`: koneksi database PDO MySQL (`koneksi.php`), helper RBAC/Token (`auth_helper.php`), dan header CORS (`cors.php`).
  - `helpers/`: mesin rumus murni (`ahp_math.php`, `topsis_math.php`), validasi domain (`domain_validation.php`), parser import CSV/XLSX (`import_file.php`), dan mailer (`mailer.php`).
  - `api/`: endpoint JSON terpisah per domain (`auth.php`, `dashboard.php`, `kriteria.php`, `smartphone.php`, `nilai.php`, `ahp.php`, `topsis.php`, `riwayat.php`, `pengguna.php`).
- **Database (`db_spk_smartphone`):** MySQL/MariaDB dengan `utf8mb4` dan relasi Foreign Key (`ON DELETE CASCADE`).

### Q17: Tabel apa saja yang ada di database dan bagaimana relasinya?
**Jawaban:**
1. `users`: akun Admin & Pengguna, role, status aktif, verifikasi email, dan `api_token`.
2. `password_reset_tokens` & `account_verification_tokens`: token hash SHA-256 sekali pakai dengan masa berlaku (`expires_at`).
3. `kriteria`: master kriteria (kode, nama, jenis cost/benefit, satuan, `status_aktif`).
4. `alternatif`: master smartphone (kode, merek, model, chipset, gambar, tahun rilis, `status_aktif`).
5. `penilaian`: tabel pivot/relasi *many-to-many* antara `alternatif` dan `kriteria` (menyimpan `nilai`, dengan `UNIQUE(alternatif_id, kriteria_id)`).
6. `ahp_perbandingan`: matriks perbandingan berpasangan milik tiap user (`UNIQUE(user_id, kriteria_i, kriteria_j)`).
7. `ahp_bobot`: hasil vektor bobot prioritas, $\lambda_{\max}$, $CI$, $CR$, dan status (`konsisten`/`tidak_konsisten`/`kedaluwarsa`) per user & kriteria.
8. `perhitungan`: header riwayat TOPSIS (`user_id`, `tanggal`, `filter_json`, `bobot_json`, `jumlah_alternatif`).
9. `hasil_ranking`: detail hasil TOPSIS per alternatif pada satu `perhitungan_id` (`d_plus`, `d_minus`, `nilai_v`, `peringkat`, serta `snapshot_json`).
10. `sps_reference_topsis`: matriks acuan 50 alternatif untuk sinkronisasi perhitungan manual TOPSIS.

### Q18: Kenapa menyimpan `filter_json`, `bobot_json`, dan `snapshot_json` di tabel riwayat? Kenapa tidak di-JOIN saja ke master saat melihat riwayat?
**Jawaban:**
Karena data master (`alternatif`, `kriteria`, `penilaian`, `ahp_bobot`) bersifat **dinamis dan bisa berubah** di masa depan (misalnya harga HP turun, kriteria diubah, atau smartphone di-soft-delete). Jika riwayat hanya mengandalkan `JOIN` ke data saat ini, maka riwayat perhitungan bulan lalu akan berubah atau rusak saat dilihat ulang.
Dengan menyimpan **snapshot JSON**, sistem menjamin **auditability & immutability**: detail perhitungan historis (termasuk matriks $X, R, Y, D^+, D^-, V$ di halaman Langkah Perhitungan dan export CSV) akan selalu merepresentasikan kondisi persis saat perhitungan itu dijalankan.

---

## 7. Pertanyaan Keamanan, Validasi, & Integritas Data

### Q19: Bagaimana mekanisme autentikasi dan penyimpanan password di aplikasi ini?
**Jawaban:**
- **Password:** Tidak pernah disimpan dalam plaintext. Registrasi dan reset password menggunakan `password_hash($password, PASSWORD_BCRYPT)`, dan login memverifikasi dengan `password_verify()`.
- **Autentikasi API:** Saat login berhasil, server membuat token acak kriptografis 64 karakter hex (`bin2hex(random_bytes(32))`) dan menyimpannya di `users.api_token`. Frontend menyimpan token di `localStorage` (`spk_api_token`) dan mengirimkannya otomatis di setiap request melalui header `Authorization: Bearer <token>`.
- **Logout & Penonaktifan:** Logout menghapus `api_token` di server. Jika Admin menonaktifkan akun pengguna (`pengguna.php`), `api_token` langsung di-set `NULL` sehingga sesi pengguna langsung terputus.

### Q20: Bagaimana aplikasi mencegah SQL Injection?
**Jawaban:**
Di `backend/config/koneksi.php`, koneksi menggunakan **PDO** dengan `PDO::ATTR_EMULATE_PREPARES => false` (native prepared statements di level driver MySQL) dan seluruh input pengguna pada query di-bind menggunakan parameter (`prepare()` + `bind_param()` / `execute($params)`). Selain itu, parameter numerik seperti `id` di-cast eksplisit ke `(int)`.

### Q21: Mengapa Admin tidak langsung menghapus data (`DELETE`) pada kriteria atau smartphone, melainkan menggunakan `status_aktif = 0` (*soft delete*)?
**Jawaban:**
Karena tabel `kriteria` dan `alternatif` terhubung dengan `hasil_ranking` dan `penilaian` melalui Foreign Key (`ON DELETE CASCADE`). Jika dilakukan *hard delete* pada smartphone yang pernah masuk dalam riwayat perhitungan pengguna, seluruh riwayat ranking terkait akan ikut terhapus atau kehilangan referensi. Dengan *soft delete* (`status_aktif = 0`), item tidak lagi muncul di katalog maupun perhitungan baru, tetapi riwayat lama tetap utuh.

### Q22: Validasi apa saja yang dilakukan saat Admin menginput nilai spesifikasi atau import CSV/XLSX?
**Jawaban:**
Di `backend/helpers/domain_validation.php`:
- Nilai kriteria harus numerik, positif (`> 0`), dan terbatas (`is_finite`).
- Ada batas masuk akal (*plausible bounds*) per satuan: misalnya Harga maks 1 miliar, RAM maks 1024 GB dan harus bilangan bulat, Baterai maks 50.000 mAh, Kamera maks 1000 MP, Berat maks 10.000 gram.
- Pada import massal (`validateSmartphoneImportRows` / `validateNilaiImportRows`), sistem memvalidasi header wajib, duplikasi kode, tahun rilis (2000–2100), kelengkapan kolom kriteria aktif, dan menyediakan mode **preview** sebelum data benar-benar dimasukkan secara transaksional.

---

## 8. Pertanyaan Pengujian, Edge Case, & "Jebakan" Dosen

### Q23: Bagaimana jika tidak ada smartphone yang lolos filter pengguna saat menjalankan TOPSIS?
**Jawaban:**
Di `topsis.php` dan `topsis_math.php`, jika `$filtered` kosong (`count($filtered) === 0`), sistem tidak memaksa menghitung (karena akan menyebabkan pembagian nol/matriks kosong), melainkan mengembalikan HTTP 422 dengan pesan yang jelas agar pengguna melonggarkan filter (misalnya menaikkan anggaran maksimum atau menurunkan batas RAM/Baterai).

### Q24: Bagaimana jika hanya ada 1 smartphone yang lolos filter TOPSIS? Apakah tetap bisa dihitung?
**Jawaban:**
Secara matematis di `hitungTOPSIS()`, jika hanya ada 1 kandidat ($m = 1$), maka nilai $Y_{1j}$ sama dengan $A_j^+$ dan $A_j^-$ sekaligus, sehingga $D^+ = 0$ dan $D^- = 0$. Karena penyebut `dMinus + dPlus = 0`, kode menangani pembagian dengan nol secara aman (`$nilaiV = ($denom > 0) ? ($dMinus / $denom) : 0.0;`) agar tidak terjadi error *Division by Zero*.

### Q25: Bagaimana jika semua alternatif memiliki nilai yang sama persis pada suatu kriteria?
**Jawaban:**
Jika semua nilai $x_{ij}$ sama (misal semua bernilai 0 atau sama), maka:
- Jika semua 0: pembagi Euclidean = 0, kode menjaga `($pembagi[$j] > 0) ? ... : 0.0` agar tidak *Division by Zero*.
- Jika semua bernilai sama (misal semua RAM 8 GB): maka $A_j^+ = A_j^- = Y_{ij}$, sehingga selisih terhadap $A^+$ dan $A^-$ sama-sama nol pada kriteria tersebut—artinya kriteria itu tidak membedakan antar kandidat, dan peringkat ditentukan oleh kriteria lainnya.

### Q26: Bagaimana cara membuktikan bahwa rumus AHP dan TOPSIS di aplikasi ini benar secara matematis?
**Jawaban:**
Di folder `scripts/` tersedia skrip pengujian otomatis:
- `scripts/test_topsis_independen.php` dan `scripts/test_algoritma_regresi.php` untuk memverifikasi keluaran fungsi `hitungAHP()` dan `hitungTOPSIS()`.
- Selain itu, pengguna dapat membuka halaman **Langkah Perhitungan** (`/rekomendasi/:id/langkah`) yang menampilkan seluruh matriks $X$, pembagi Euclidean, matriks $R$, matriks $Y$, $A^+$, $A^-$, $D^+$, $D^-$, hingga nilai akhir $V$ dan peringkat—sehingga dosen atau penguji dapat mencocokkan angka aplikasi dengan perhitungan Excel/manual langkah demi langkah.

### Q27: Apa keterbatasan aplikasi ini dan rencana pengembangannya jika ditanya dosen?
**Jawaban:**
Keterbatasan yang jujur dan konstruktif untuk disampaikan:
1. **Skor Prosesor (`C5`) masih berupa skor agregat (1–100)** sehingga bergantung pada pemetaan benchmark chipset yang diinput Admin (`data/chipset_scores.csv`).
2. **Data harga dan spesifikasi bersifat statis** (dikelola Admin/import CSV), belum terintegrasi *real-time* dengan API marketplace.
3. **Pengembangan lanjutan:** Dapat ditambahkan integrasi API harga real-time, perbandingan *side-by-side* antar 2–3 smartphone terpilih, atau metode uji sensitivitas bobot interaktif.
