# Jawaban Lengkap Final Project SPK 2026 — Sistem Rekomendasi Smartphone Terbaik (AHP + TOPSIS)

Dokumen ini menjawab seluruh poin **Spesifikasi Tugas**, **Dokumentasi Tugas**, dan **Kriteria Penilaian (Rubrik Dosen)** dari `docs/pdf/Final Project SPK 2026.pdf`, diselaraskan dengan laporan kelompok (`docs/pdf/Laporan Final Project SPK Rekomendasi Smartphone.docx.pdf`) serta implementasi aktual di repositori kode.

---

## Identitas Proyek & Kelompok

- **Mata Kuliah:** Sistem Pendukung Keputusan (SPK)
- **Dosen Pengampu:** Iqbal Ramadhani Mukhlis, S.Kom., M.Kom.
- **Topik Final Project (No. 1):** Sistem Rekomendasi Smartphone Terbaik
- **Metode:** *Analytical Hierarchy Process* (**AHP**) untuk pembobotan kriteria & uji konsistensi, serta *Technique for Order Preference by Similarity to Ideal Solution* (**TOPSIS**) untuk pemeringkatan alternatif.
- **Kelompok 6 — Program Studi Sistem Informasi, Fakultas Ilmu Komputer, UPN "Veteran" Jawa Timur (2026):**
  1. Maesy Azzika Anansa (`23082010001`)
  2. Laili Magfiroh Novia Putri (`23082010017`)
  3. Dea Indah Lestari (`23082010023`)
  4. Jonathan Risa Siswanto (`23082010128`)
  5. Ahmad Fadhoil (`23082010144`)

---

## BAGIAN A — Jawaban Spesifikasi Tugas (Poin 1 s.d. 8)

### 1. Setiap kelompok memilih topik yang unik
- **Topik yang dipilih:** **#1 — Sistem Rekomendasi Smartphone Terbaik** (sesuai daftar topik pada `Final Project SPK 2026.pdf`).
- **Alasan pemilihan topik:** Variasi smartphone di pasaran sangat banyak dengan spesifikasi yang saling bertukar (*trade-off*), misalnya harga murah vs RAM besar, baterai besar vs bobot ringan, atau kamera tinggi vs performa chipset. Masalah multikriteria ini membutuhkan metode MADM yang terstruktur agar rekomendasi objektif dan terukur.

### 2. Menggunakan minimal 5 kriteria dari studi literatur (dengan justifikasi yang jelas)
Sistem menggunakan **6 kriteria** (melebihi syarat minimal 5 kriteria):

| Kode | Nama Kriteria | Tipe | Satuan / Skala | Rujukan Literatur & Justifikasi |
|---|---|---|---|---|
| **C1** | Harga | Cost | Rupiah (IDR) | Zavitri et al. (2025); Ramadhani et al. (2024) — Menentukan keterjangkauan finansial; makin rendah makin baik (*cost*). |
| **C2** | RAM | Benefit | GB | Ramadhani et al. (2024) — Menentukan kelancaran *multitasking*; makin besar makin baik (*benefit*). |
| **C3** | Baterai | Benefit | mAh | Zavitri et al. (2025); Ramadhani et al. (2024) — Menentukan daya tahan pemakaian harian; makin besar makin baik (*benefit*). |
| **C4** | Kamera Belakang | Benefit | Megapixel (MP) | Zavitri et al. (2025); Ramadhani et al. (2024) — Mewakili kemampuan fotografi utama; makin tinggi makin baik (*benefit*). |
| **C5** | Performa Prosesor | Benefit | Skor ordinal `1–10` (berbasis chipset) | Zavitri et al. (2025) — Menilai kemampuan komputasi & gaming secara terkuantifikasi; makin tinggi makin baik (*benefit*). |
| **C6** | Berat | Cost | Gram (g) | Aspek ergonomi dan portabilitas pemakaian harian; makin ringan makin nyaman digenggam (*cost*). |

> **Catatan keselarasan kode & DB:** Pada `backend/database.sql` komentar awal pernah menyebut skala C5 `1–100`, namun pada populasi 50 alternatif utama (`sps_reference_topsis` di `backend/api/topsis.php` dan `data/sps_reference_50.csv`) serta perhitungan manual di laporan, skala C5 yang aktif digunakan adalah **skor ordinal `1–10`**.

### 3. Perhitungan bobot menggunakan metode AHP (dengan skala Saaty berdasarkan literatur)
- Pembobotan kriteria dilakukan melalui **matriks perbandingan berpasangan (*pairwise comparison*) berukuran `6 × 6`** menggunakan **Skala Saaty 1–9** (Saaty, 1980; Saaty & Vargas, 2012) yang juga dirujuk oleh Prakoso & Sulaiman (2025) serta Pratama & Budiarso (2024).
- Hasil perhitungan bobot AHP (prioritas):
  - `C1` (Harga) = **0,2910** (`29,10%`)
  - `C5` (Performa Prosesor) = **0,2365** (`23,65%`)
  - `C3` (Baterai) = **0,1820** (`18,20%`)
  - `C2` (RAM) = **0,1367** (`13,67%`)
  - `C4` (Kamera Belakang) = **0,1064** (`10,64%`)
  - `C6` (Berat) = **0,0474** (`4,74%`)
  - **Total bobot** = `1,0000` (`100%`)
- **Uji Konsistensi AHP:**
  - $\lambda_{\max} = 6{,}0657$
  - $CI = \frac{\lambda_{\max} - n}{n - 1} = \frac{6{,}0657 - 6}{5} = 0{,}0131$
  - $RI$ untuk $n = 6$ adalah $1{,}24$
  - $CR = \frac{CI}{RI} = \frac{0{,}0131}{1{,}24} = \mathbf{0{,}0106}$ (`1,06%` $\le 0{,}10$ / `10%`) $\rightarrow$ **KONSISTEN**.
- **Implementasi di kode:** Fungsi `hitungAHP(array $matriksInput)` dan `getRandomIndexAHP(int $n)` pada `backend/helpers/ahp_math.php`, serta endpoint `GET`/`POST` di `backend/api/ahp.php` dengan preset matriks `buildDefaultMatrix(int $n)`.

### 4. Data alternatif menggunakan data dummy minimal 45 data
- Jumlah alternatif yang digunakan adalah **50 data smartphone (`A1`–`A50`)**, melebihi batas minimal 45 data.
- **Sumber data:** Diambil dari dataset *Mobiles Dataset Complete Nov 2026* (49 data dari dataset asli + 1 data diverifikasi melalui web per November 2026, menggunakan kurs tanggal 28 November 2026).
- **Rentang data:** Dari `A1` *Tecno Pop 8 64GB* (`Rp1.650.000`) hingga `A50` *Sony Xperia 1 VI 256GB* (`Rp33.000.000`).
- **Implementasi di kode:** Tersimpan pada populasi referensi `sps_reference_topsis` di `backend/api/topsis.php` dan diekspor pada `data/sps_reference_50.csv` serta tabel database MySQL (`backend/database.sql`).

### 5. Mengimplementasikan salah satu metode MADM (SAW, WP, TOPSIS)
- Metode MADM yang dipilih dan diimplementasikan adalah **TOPSIS** (*Technique for Order Preference by Similarity to Ideal Solution* — Hwang & Yoon, 1981).
- **Tahapan TOPSIS yang diimplementasikan di `hitungTOPSIS()` (`backend/helpers/topsis_math.php`):**
  1. Matriks keputusan $X = [x_{ij}]$ ukuran $50 \times 6$.
  2. Normalisasi Euclidean: $r_{ij} = \frac{x_{ij}}{\sqrt{\sum_{i=1}^{m} x_{ij}^2}}$.
  3. Matriks normalisasi terbobot: $y_{ij} = w_j \cdot r_{ij}$ (dengan $w_j$ dari bobot AHP atau profil bobot aktif).
  4. Penentuan Solusi Ideal Positif ($A^+$) dan Solusi Ideal Negatif ($A^-$) sesuai tipe kriteria (*Benefit* vs *Cost*).
  5. Perhitungan jarak Euclidean tiap alternatif ke solusi ideal ($D_i^+$ dan $D_i^-$).
  6. Perhitungan nilai preferensi kedekatan relatif: $V_i = \frac{D_i^-}{D_i^+ + D_i^-}$, lalu diurutkan menurun (*descending*).

### 6. Membuat aplikasi interaktif untuk menerima input data kriteria dan alternatif, serta memberikan rekomendasi
- **Arsitektur Aplikasi Web Full-Stack:**
  - **Frontend:** React `18.3.1`, Vite `6.0.3`, Bootstrap `5.3.9`, React Router DOM `6.30.6`, Axios `1.22.0`, Lucide React `0.469.0` (`frontend/package.json`, routing di `frontend/src/App.jsx`).
  - **Backend:** PHP REST API dengan koneksi PDO MySQL (`ATTR_EMULATE_PREPARES => false` melalui `PdoCompatConnection` di `backend/config/koneksi.php`).
  - **Kontrol Akses (RBAC):** `backend/config/auth_helper.php` (`getAuthUser`, `requireAdmin`, `requirePengguna`) membedakan peran:
    - **Admin:** mengelola data master kriteria, alternatif smartphone, dan user.
    - **Pengguna:** mengatur pembobotan AHP (atau memilih profil bobot cepat), memfilter kandidat (`max_harga`, `min_ram`, `min_baterai`, `merek`), menjalankan TOPSIS, melihat matriks detail tiap tahap, serta menyimpan/melihat riwayat *snapshot* rekomendasi.

> **Catatan kejujuran terkait laporan vs kode:** Pada bagian *Batasan Masalah* baris ke-3 di laporan tertulis "1 aktor Admin", namun pada *Use Case Diagram* di laporan dan pada implementasi kode (`auth_helper.php` & `App.jsx`), sistem secara nyata mendukung **2 peran (`admin` dan `pengguna`)** agar pemisahan pengelolaan data master dan interaksi rekomendasi pengguna lebih aman.

### 7. Melakukan pengujian dengan beberapa skenario input
Pengujian dilakukan dengan **3 skenario utama** (termasuk variasi profil bobot dan filter):
1. **Skenario 1 (Perubahan Nilai Alternatif `A30`):** Mengubah nilai `A30` *Motorola Edge 50 Pro 128GB* (Harga `10.050.000 -> 9.150.033`, RAM `8 -> 12`, Baterai `4500 -> 5000`) $\rightarrow$ peringkat naik dari **#18** (`Vi = 0,648001`) menjadi **#7** (`Vi = 0,689373`).
2. **Skenario 2 (Perubahan Profil Bobot):**
   - Profil *Gamer* (`C5 = 0,45`): **#1** `A27` (`0,863033`), **#2** `A48` (`0,781081`).
   - Profil *Fotografer* (`C4 = 0,45`): **#1** `A20` *Infinix Note 40X 5G* (`0,854321`).
   - Profil *Hemat* (`C1 = 0,50`): **#1** `A12` *Realme 13+ 5G 256GB* (`0,835730`).
3. **Skenario 3 (Filter Anggaran Maksimum Rp5.000.000):** Kandidat menyusut dari 50 menjadi 12 (`A1`–`A12`); **#1** menjadi `A12` (`Vi = 0,593787`, berbeda dari `0,704856` pada himpunan 50 data) — membuktikan fenomena *rank reversal* alami pada normalisasi Euclidean TOPSIS.

### 8. Konsultasi dengan dosen pengampu minimal 2 kali
- Kelompok telah menyusun laporan lengkap (`Laporan Final Project SPK Rekomendasi Smartphone.docx.pdf`), melakukan validasi perhitungan manual vs sistem, dan menyiapkan seluruh bukti pengujian untuk sesi konsultasi serta presentasi bersama Bapak Iqbal Ramadhani Mukhlis, S.Kom., M.Kom.

---

## BAGIAN B — Jawaban Dokumentasi Tugas (Poin 1 s.d. 4)

### 1. Deskripsi masalah, kriteria yang digunakan, dan data alternatif
- **Masalah:** Calon pembeli smartphone kesulitan membandingkan puluhan model karena adanya pertukaran (*trade-off*) antara harga, RAM, baterai, kamera, performa chipset, dan bobot perangkat.
- **Kriteria:** 6 kriteria (`C1` Harga [Cost], `C2` RAM [Benefit], `C3` Baterai [Benefit], `C4` Kamera [Benefit], `C5` Performa Prosesor [Benefit], `C6` Berat [Cost]).
- **Data Alternatif:** 50 smartphone (`A1`–`A50`) dari *Mobiles Dataset Complete Nov 2026* yang mencakup segmen *entry-level* (`A1` Tecno Pop 8 64GB, Rp1.650.000) hingga *flagship* (`A50` Sony Xperia 1 VI 256GB, Rp33.000.000).

### 2. Perhitungan manual
- **Manual AHP (Bobot & Konsistensi):**
  - Pembagi & rata-rata baris matriks normalisasi menghasilkan bobot: `C1=0,2910`, `C2=0,1367`, `C3=0,1820`, `C4=0,1064`, `C5=0,2365`, `C6=0,0474`.
  - Nilai konsistensi: $\lambda_{\max} = 6{,}0657$, $CI = 0{,}0131$, $RI = 1{,}24$, **$CR = 0{,}0106 \le 0{,}10$** (Konsisten).
- **Manual TOPSIS (50 Alternatif):**
  - Pembagi normalisasi Euclidean ($\sqrt{\sum x_{ij}^2}$):
    - `C1` = `91.138.274,0675`
    - `C2` = `59,9833`
    - `C3` = `35.305,6400`
    - `C4` = `407,0749`
    - `C5` = `41,1582`
    - `C6` = `1.389,0529`
  - Solusi Ideal Positif ($A^+$): `[0,00527; 0,03647; 0,03351; 0,02822; 0,05746; 0,00584]`
  - Solusi Ideal Negatif ($A^-$): `[0,10536; 0,00684; 0,01650; 0,00209; 0,00575; 0,00850]`
  - **Hasil Top 3 Manual & Aplikasi:**
    1. **#1:** `A27` — *Realme GT 7 Pro 128GB* (`Vi = 0,77487`)
    2. **#2:** `A22` — *Realme 13 Pro+ 5G 512GB* (`Vi = 0,76838`)
    3. **#3:** `A21` — *Realme GT 6T 128GB* (`Vi = 0,73442`)
  - **Peringkat Terakhir (#50):** `A50` — *Sony Xperia 1 VI 256GB* (`Vi = 0,33849`) karena harga sangat tinggi (`Rp33.000.000`) menekan nilai preferensi pada bobot `C1 = 0,2910`.

### 3. Tampilan antarmuka dan cara kerja aplikasi
- **Alur Kerja Aplikasi:**
  1. **Login / Registrasi** (`/login`, `/register` di `frontend/src/App.jsx`) membedakan sesi `admin` dan `pengguna`.
  2. **Admin** mengelola data kriteria (`C1–C6`) dan 50 data alternatif smartphone (`A1–A50`) melalui halaman manajemen master.
  3. **Pengguna** membuka modul **Pembobotan AHP** (`backend/api/ahp.php`) untuk mengisi matriks perbandingan berpasangan atau memakai matriks default, lalu mengecek nilai $CR \le 0{,}10$.
  4. **Pengguna** membuka modul **Rekomendasi TOPSIS** (`backend/api/topsis.php`), memilih profil bobot (AHP Default / profil cepat dari `daftarProfilBobotTOPSIS()`) dan filter opsional (`max_harga`, `min_ram`, `min_baterai`, `merek`).
  5. Sistem menampilkan peringkat akhir ($V_i$), detail matriks keputusan ($X$), matriks normalisasi ($R$), matriks terbobot ($Y$), solusi ideal ($A^+, A^-$), jarak ($D^+, D^-$), serta menyimpan *snapshot* riwayat perhitungan.

### 4. Hasil pengujian dengan beberapa skenario
Telah didokumentasikan pada **3 skenario pengujian** di laporan dan diverifikasi lewat skrip pengujian di repositori (`scripts/test_topsis_independen.php` dan `scripts/test_algoritma_regresi.php`).

---

## BAGIAN C — Jawaban Semua Pertanyaan Penilaian / Rubrik Dosen

### 1. Kesesuaian Sistem dengan Kriteria (Bobot Nilai: 25%)

#### Pertanyaan 1a: *Bagaimana relevansi kriteria yang dipilih terhadap masalah yang diangkat?*
- Dalam pemilihan smartphone, konsumen selalu mempertimbangkan keseimbangan antara **biaya yang dikeluarkan** (`C1` Harga), **kemampuan komputasi & multitasking** (`C2` RAM & `C5` Performa Prosesor), **daya tahan penggunaan** (`C3` Baterai), **kebutuhan dokumentasi** (`C4` Kamera Belakang), serta **kenyamanan fisik saat digenggam** (`C6` Berat).
- Keenam kriteria bersifat terukur (kuantitatif/ordinal jelas), tidak saling tumpang tindih, dan merepresentasikan dimensi ekonomi, teknis, serta ergonomi secara seimbang.

#### Pertanyaan 1b: *Apakah terdapat justifikasi yang jelas terhadap pemilihan kriteria?*
- **Ya.** Justifikasi ditopang oleh dua sumber:
  1. **Studi Literatur:**
     - `C1` (Harga), `C3` (Baterai), `C4` (Kamera), `C5` (Performa Prosesor) dirujuk dari **Zavitri et al. (2025)**.
     - `C1` (Harga), `C2` (RAM), `C3` (Baterai), `C4` (Kamera) dirujuk dari **Ramadhani et al. (2024)**.
  2. **Justifikasi Domain Masalah:**
     - `C6` (Berat dalam gram, tipe *Cost*) ditambahkan untuk menangkap aspek ergonomi/portabilitas agar smartphone ber-baterai besar tidak otomatis menang tanpa penalti bobot fisik.
     - Pembagian tipe **Benefit** (`C2, C3, C4, C5`) dan **Cost** (`C1, C6`) mencerminkan arah preferensi rasional pengguna.

---

### 2. Akurasi Perhitungan MADM (Bobot Nilai: 30%)

#### Pertanyaan 2a: *Apakah langkah-langkah perhitungan sudah sesuai dengan prosedur metode (AHP + TOPSIS)?*
- **Sesuai 100%.**
  - **AHP (`backend/helpers/ahp_math.php`):**
    1. Validasi matriks bujur sangkar & nilai resiprokal ($a_{ji} = 1 / a_{ij}$).
    2. Penjumlahan tiap kolom matriks perbandingan berpasangan.
    3. Normalisasi setiap elemen dengan jumlah kolomnya, lalu menghitung rata-rata baris sebagai vektor bobot prioritas ($w_j$).
    4. Menghitung vektor jumlah terbobot $A \cdot w$, lalu $\lambda_{\max} = \frac{1}{n}\sum \frac{(Aw)_i}{w_i}$.
    5. Menghitung $CI = (\lambda_{\max}-n)/(n-1)$ dan $CR = CI / RI$ (dengan tabel `getRandomIndexAHP()` sesuai $n$).
  - **TOPSIS (`backend/helpers/topsis_math.php`):**
    1. Normalisasi Euclidean ($r_{ij} = x_{ij} / \sqrt{\sum x_{ij}^2}$).
    2. Normalisasi terbobot ($y_{ij} = w_j \cdot r_{ij}$).
    3. Solusi Ideal Positif ($A^+$ = `max` untuk *Benefit*, `min` untuk *Cost*) dan Negatif ($A^-$ = `min` untuk *Benefit*, `max` untuk *Cost*).
    4. Jarak Euclidean ($D_i^+$, $D_i^-$).
    5. Preferensi kedekatan relatif $V_i = D_i^- / (D_i^+ + D_i^-)$ dan pengurutan peringkat.

#### Pertanyaan 2b: *Apakah hasil perhitungan akurat berdasarkan input kriteria dan bobot yang diberikan?*
- **Akurat.**
  - Pada bobot default AHP (`C1=0,2910`, `C2=0,1367`, `C3=0,1820`, `C4=0,1064`, `C5=0,2365`, `C6=0,0474`), nilai `A27` *Realme GT 7 Pro 128GB* (`Vi = 0,77487`) unggul karena memiliki kombinasi performa chipset sangat tinggi, RAM & baterai besar, dengan harga yang jauh lebih kompetitif dibanding `A50` (*Sony Xperia 1 VI*, Rp33.000.000, `Vi = 0,33849`).
  - Ketika bobot diubah pada **Skenario 2** (*Gamer*, *Fotografer*, *Hemat*), juara #1 berpindah secara logis mengikuti kriteria dominan (`A27` untuk Gamer, `A20` untuk Fotografer, `A12` untuk Hemat).
  - Ketika nilai spesifikasi `A30` diperbaiki pada **Skenario 1**, peringkatnya naik dari `#18` (`0,648001`) ke `#7` (`0,689373`).

#### Pertanyaan 2c: *Apakah hasil perhitungan manual dan aplikasi sudah sesuai?*
- **Sudah sesuai.**
  - Seluruh angka kunci antara perhitungan manual di laporan (`Laporan Final Project SPK Rekomendasi Smartphone.docx.pdf`) dan keluaran sistem (`backend/helpers/ahp_math.php` & `backend/helpers/topsis_math.php`) identik (perbedaan hanya pada pembulatan tampilan desimal):
    - Bobot AHP & $CR = 0{,}0106$ cocok.
    - Top 3 TOPSIS pada 50 alternatif identik: `#1 A27 (0,77487)`, `#2 A22 (0,76838)`, `#3 A21 (0,73442)`, dan `#50 A50 (0,33849)`.
  - Verifikasi kode otomatis juga tersedia melalui `scripts/test_topsis_independen.php` dan `scripts/test_algoritma_regresi.php`.

---

### 3. Antarmuka dan Fungsionalitas Aplikasi (Bobot Nilai: 15%)

#### Pertanyaan 3a: *Apakah antarmuka memudahkan pengguna dalam menginput data dan melihat hasil?*
- **Ya.** Antarmuka dibangun dengan React + Bootstrap 5 (`frontend/`) yang memisahkan menu secara jelas:
  - Input perbandingan berpasangan AHP berbentuk matriks/pilihan skala Saaty disertai indikator status konsistensi ($CR \le 0{,}10$).
  - Input filter kebutuhan (*budget* maksimum, RAM minimum, baterai minimum, merek) dan pilihan profil bobot cepat.
  - Hasil rekomendasi ditampilkan berupa tabel peringkat terurut beserta rincian langkah matriks TOPSIS (normalisasi, terbobot, ideal, jarak, nilai $V_i$).

#### Pertanyaan 3b: *Apakah seluruh fungsi aplikasi berjalan sesuai dengan spesifikasi yang ditetapkan?*
- **Berjalan sesuai spesifikasi.**
  - Autentikasi & otorisasi berbasis role (`admin` dan `pengguna` di `backend/config/auth_helper.php` & `ProtectedRoute` di `frontend/src/App.jsx`).
  - CRUD kriteria & alternatif oleh `admin`.
  - Perhitungan AHP beserta validasi konsistensi oleh `pengguna` (`backend/api/ahp.php`).
  - Perhitungan TOPSIS dengan dukungan filter & profil bobot serta penyimpanan *snapshot* hasil (`backend/api/topsis.php`).

#### Pertanyaan 3c: *Apakah aplikasi mampu mengolah input, melakukan perhitungan, dan menampilkan output dengan baik?*
- **Ya.** Alur *end-to-end* berjalan tanpa ketergantungan *hardcode* hasil:
  1. Input dari React dikirim lewat Axios (JSON) ke API PHP.
  2. API PHP membaca data dari PDO MySQL (`PdoCompatConnection`), menjalankan `hitungAHP()` / `hitungTOPSIS()`.
  3. Output dikembalikan sebagai JSON terstruktur dan dirender secara reaktif pada antarmuka React.

---

### 4. Laporan dan Dokumentasi (Bobot Nilai: 10%)

#### Pertanyaan 4a: *Apakah laporan mencakup semua bagian yang diminta dalam dokumentasi tugas?*
- **Mencakup seluruhnya.** File `docs/pdf/Laporan Final Project SPK Rekomendasi Smartphone.docx.pdf` (52 halaman) telah memuat:
  1. Deskripsi masalah, 6 kriteria + literatur, dan 50 data alternatif (`A1`–`A50`).
  2. Perhitungan manual lengkap AHP (`6×6`, bobot, $\lambda_{\max}, CI, CR$) dan TOPSIS (50 alternatif dari matriks $X$ hingga peringkat $V_i$).
  3. Tampilan antarmuka, Use Case Diagram, dan alur cara kerja aplikasi.
  4. Hasil pengujian 3 skenario (perubahan nilai alternatif, perubahan profil bobot, dan filter anggaran) beserta Daftar Pustaka.

#### Pertanyaan 4b: *Apakah laporan dikumpulkan sesuai deadline?*
- Laporan dan repositori aplikasi sudah selesai disusun dalam versi final (`Laporan Final Project SPK Rekomendasi Smartphone.docx.pdf` dan kode sumber di workspace ini) dan siap dikumpulkan/dipresentasikan sesuai jadwal dosen pengampu.

---

### 5. Presentasi (Bobot Nilai: 20%)

#### Pertanyaan 5a: *Kesiapan kehadiran tepat waktu*
- Kelompok 6 siap hadir tepat waktu sesuai jadwal presentasi yang ditetapkan oleh dosen pengampu, dengan pembagian materi (latar belakang & kriteria, demo AHP & TOPSIS manual, serta demo aplikasi & pengujian skenario) yang sudah terstruktur.

#### Pertanyaan 5b: *Bagaimana menjelaskan deskripsi masalah dan hasil perhitungan dengan jelas saat presentasi?*
Ringkasan alur penjelasan 4 langkah yang direkomendasikan saat presentasi:
1. **Masalah & Kriteria (1–2 menit):** Jelaskan mengapa memilih smartphone itu sulit (*trade-off* 6 kriteria: Harga `Cost`, RAM `Benefit`, Baterai `Benefit`, Kamera `Benefit`, Prosesor `Benefit`, Berat `Cost`) dan rujuk literatur Zavitri et al. (2025) & Ramadhani et al. (2024).
2. **Mengapa AHP + TOPSIS (1 menit):** AHP dipakai untuk menentukan bobot secara objektif dan teruji konsistensinya ($CR = 0{,}0106 \le 0{,}10$); TOPSIS dipakai untuk merangking 50 smartphone berdasarkan kedekatan ke solusi ideal positif dan terjauh dari solusi ideal negatif.
3. **Hasil Manual vs Aplikasi (2 menit):** Tunjukkan kesamaan hasil Top 3 (`#1 A27 Realme GT 7 Pro 128GB` `0,77487`, `#2 A22 Realme 13 Pro+ 5G 512GB` `0,76838`, `#3 A21 Realme GT 6T 128GB` `0,73442`) serta alasan `A50 Sony Xperia 1 VI` di peringkat `#50` (`0,33849`) akibat harga Rp33 juta pada bobot harga 29,10%.
4. **Demo Skenario Uji (2 menit):** Tunjukkan perubahan peringkat ketika skenario bobot diubah (*Gamer/Fotografer/Hemat*) dan saat filter budget Rp5 juta diterapkan (`A12` menjadi #1).
