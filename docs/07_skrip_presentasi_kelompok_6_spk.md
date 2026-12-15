# Skrip Presentasi Kelompok 6 — Sistem Rekomendasi Smartphone Terbaik (AHP + TOPSIS)

Dokumen ini berisi **pembagian tugas bicara untuk 5 anggota Kelompok 6** dalam alur presentasi yang mengikuti **alur kerja aplikasi secara berurutan**, sekaligus menjawab seluruh poin **Spesifikasi Tugas**, **Dokumentasi Tugas**, dan **Rubrik Penilaian** pada `docs/pdf/Final Project SPK 2026.pdf`.

---

## Peta Pembagian Peran & Alur Presentasi (Estimasi Total: ±10–12 Menit)

| Urutan | Pembicara | Fokus Peran | Cakupan Pertanyaan `Final Project SPK 2026` |
|---|---|---|---|
| **1** | **Jonathan Risa Siswanto** | Kerangka Aplikasi, Arsitektur Repo GitHub, Struktur Folder & Fungsi Tiap File | Topik unik (#1), arsitektur interaktif (Spesifikasi #6), pemisahan aktor Admin vs Pengguna (Antarmuka & Fungsionalitas 3b–3c) |
| **2** | **Dea Indah Lestari** | Perhitungan Sebelum Program (Masalah, Kriteria, Literatur, 50 Data, Manual AHP & TOPSIS) | Kriteria & justifikasi (1a, 1b), min 5 kriteria literatur, AHP Saaty, min 45 data (50 data), perhitungan manual lengkap (Dokumentasi #1–2, Akurasi 2a–2b) |
| **3** | **Ahmad Fadhoil** | Front End Bagian 1 (Auth, Layout, Katalog & Halaman Manajemen Admin) | Kemudahan input data master kriteria & alternatif, tampilan antarmuka & alur login-admin (Antarmuka 3a–3b, Dokumentasi #3) |
| **4** | **Maesy Azzika Anansa** | Front End Bagian 2 (Alur Pengguna: Input AHP, Filter & Ranking TOPSIS, Langkah Matriks, Riwayat) | Kemudahan input bobot/filter & melihat hasil rekomendasi, transparansi tahapan TOPSIS (Antarmuka 3a–3c, Dokumentasi #3) |
| **5** | **Laili Magfiroh Novia Putri** | Logika Program Backend, Koneksi API-DB, Kecocokan Manual vs Aplikasi & 3 Skenario Uji | Prosedur metode di kode (`ahp_math.php`, `topsis_math.php`), akurasi & kesesuaian manual vs aplikasi (2a, 2b, 2c), 3 skenario pengujian (Spesifikasi #7, Dokumentasi #4) |

---

## 1. Jonathan Risa Siswanto — Kerangka Aplikasi & Arsitektur Repo GitHub (±2 Menit)

### Naskah Bicara
> "Selamat pagi/siang Bapak Iqbal Ramadhani Mukhlis dan teman-teman. Kami dari **Kelompok 6** akan mempresentasikan Final Project SPK dengan topik nomor 1, yaitu **Sistem Rekomendasi Smartphone Terbaik** menggunakan metode **AHP** dan **TOPSIS**.
>
> Saya **Jonathan**, sebagai pembuat repositori dan perancang kerangka sistem, akan menjelaskan arsitektur keseluruhan aplikasi beserta fungsi tiap file agar terlihat bagaimana data mengalir dari antarmuka sampai ke database.
>
> Aplikasi ini dibangun dengan arsitektur **Full-Stack Web Terpisah** antara Frontend dan Backend:
> 1. **Di sisi Frontend (`frontend/src/`)**, kami menggunakan **React 18 + Vite + Bootstrap 5**. Pusat navigasinya ada di `App.jsx` yang mengatur *routing* dan komponen `ProtectedRoute` untuk membedakan hak akses, serta `api.js` berbasis Axios untuk mengirim dan menerima data JSON dari backend.
> 2. **Di sisi Backend (`backend/`)**, kami menggunakan **PHP REST API** dengan koneksi **PDO MySQL** yang dibungkus di `backend/config/koneksi.php` melalui class `PdoCompatConnection` dengan *prepared statements* asli (`ATTR_EMULATE_PREPARES => false`) agar aman dari SQL Injection.
> 3. **Struktur Backend kami dibagi menjadi 3 lapis:**
>    - `backend/config/`: ada `koneksi.php` untuk database, `cors.php` untuk izin akses frontend-backend, dan `auth_helper.php` (`getAuthUser`, `requireAdmin`, `requirePengguna`) untuk menjaga agar hanya Admin yang bisa mengubah data master dan Pengguna fokus pada perhitungan SPK.
>    - `backend/helpers/`: berisi inti rumus murni, yaitu `ahp_math.php` dan `topsis_math.php`, plus validasi domain (`domain_validation.php`) dan import data (`import_file.php`).
>    - `backend/api/`: berisi endpoint untuk setiap fitur, seperti `auth.php`, `kriteria.php`, `smartphone.php`, `nilai.php`, `ahp.php`, `topsis.php`, `riwayat.php`, `dashboard.php`, dan `pengguna.php`.
>
> **Catatan kecil untuk kejelasan dokumentasi:** Di teks *Batasan Masalah* laporan tertulis '1 aktor Admin', tetapi pada *Use Case Diagram* dan implementasi aktual di kode, kami memisahkan **2 peran (`admin` dan `pengguna`)** agar data master smartphone dan kriteria tidak terubah sembarangan saat user melakukan simulasi rekomendasi.
>
> Sebelum masuk ke demo alur aplikasi, **Dea** akan menjelaskan terlebih dahulu fondasi masalah, kriteria, 50 data alternatif, serta perhitungan manual sebelum program dibuat."

### Poin Cepat Jonathan jika Ditanya Dosen
- **Kenapa pakai `helpers/` terpisah dari `api/`?** Agar fungsi matematika `hitungAHP()` dan `hitungTOPSIS()` bersifat *pure function*, mudah diuji secara independen (seperti di `scripts/test_topsis_independen.php` dan `scripts/test_algoritma_regresi.php`), dan tidak tercampur dengan query SQL.
- **Database schema ada di mana?** Di `backend/database.sql` dan `backend/migrations/` (`001` sampai `006_sps_reference_topsis.sql`).

---

## 2. Dea Indah Lestari — Perhitungan Sebelum Program (Masalah, Kriteria, Data & Manual) (±2,5 Menit)

### Naskah Bicara
> "Terima kasih Jonathan. Saya **Dea**, akan menjelaskan tahap perancangan dan **perhitungan manual sebelum masuk ke program**.
>
> **Pertama, masalah dan relevansi kriteria (menjawab Penilaian 1a & 1b):**
> Pembeli smartphone sering bingung karena adanya *trade-off* antara harga murah, performa, kamera, baterai, dan kenyamanan genggaman. Oleh karena itu, kami menetapkan **6 kriteria** (melebihi syarat minimal 5 kriteria) yang dijustifikasi oleh studi literatur:
> - **C1 Harga (Cost, Rupiah)** — dirujuk dari Zavitri et al. (2025) dan Ramadhani et al. (2024).
> - **C2 RAM (Benefit, GB)** — dirujuk dari Ramadhani et al. (2024).
> - **C3 Baterai (Benefit, mAh)** — dirujuk dari Zavitri et al. (2025) dan Ramadhani et al. (2024).
> - **C4 Kamera Belakang (Benefit, MP)** — dirujuk dari Zavitri et al. (2025) dan Ramadhani et al. (2024).
> - **C5 Performa Prosesor (Benefit, Skor ordinal 1–10 berbasis chipset)** — dirujuk dari Zavitri et al. (2025).
> - **C6 Berat (Cost, Gram)** — kami tambahkan sebagai aspek ergonomi agar HP berbaterai besar tetap memperhitungkan kenyamanan bobot fisik.
>
> **Kedua, data alternatif:**
> Kami menggunakan **50 data smartphone (`A1`–`A50`)** dari *Mobiles Dataset Complete Nov 2026* (melebihi syarat minimal 45 data), mulai dari segmen *entry-level* `A1` Tecno Pop 8 (`Rp1.650.000`) hingga *flagship* `A50` Sony Xperia 1 VI (`Rp33.000.000`).
>
> **Ketiga, perhitungan manual AHP (menjawab Spesifikasi #3 & Dokumentasi #2):**
> Kami menyusun matriks perbandingan berpasangan `6 × 6` dengan **Skala Saaty 1–9** (Saaty, 1980). Dari normalisasi kolom dan rata-rata baris, didapat bobot prioritas:
> - **C1 Harga = `0,2910` (29,10%)**, **C5 Prosesor = `0,2365` (23,65%)**, **C3 Baterai = `0,1820` (18,20%)**, **C2 RAM = `0,1367` (13,67%)**, **C4 Kamera = `0,1064` (10,64%)**, dan **C6 Berat = `0,0474` (4,74%)**.
> - Uji konsistensinya menghasilkan $\lambda_{\max} = 6{,}0657$, $CI = 0{,}0131$, $RI (n=6) = 1{,}24$, sehingga **Consistency Ratio ($CR$) = `0,0106` (`1,06%`) $\le 0{,}10$**. Artinya pembobotan kami **konsisten**.
>
> **Keempat, perhitungan manual TOPSIS (Hwang & Yoon, 1981):**
> Bobot AHP tadi dimasukkan ke matriks keputusan $50 \times 6$, lalu dinormalisasi secara Euclidean, dikalikan bobot menjadi matriks terbobot ($Y$), dicari Solusi Ideal Positif ($A^+$) dan Negatif ($A^-$), lalu dihitung jarak $D_i^+$ dan $D_i^-$ hingga didapat nilai preferensi $V_i = \frac{D_i^-}{D_i^+ + D_i^-}$.
> - Hasil manual menempatkan **#1 `A27` Realme GT 7 Pro 128GB (`Vi = 0,77487`)**, **#2 `A22` Realme 13 Pro+ 5G 512GB (`Vi = 0,76838`)**, dan **#3 `A21` Realme GT 6T 128GB (`Vi = 0,73442`)**. Sedangkan peringkat terakhir **#50 adalah `A50` Sony Xperia 1 VI (`Vi = 0,33849`)** karena harganya Rp33 juta tertekan oleh bobot biaya C1 sebesar 29,10%.
>
> Selanjutnya, **Fadhoil** akan menjelaskan bagaimana data kriteria dan 50 alternatif ini masuk dan dikelola di sisi Front End."

### Poin Cepat Dea jika Ditanya Dosen
- **Kenapa C1 dan C6 tipe Cost, sedangkan C2–C5 Benefit?** Karena untuk Harga (C1) dan Berat (C6), nilai yang *lebih kecil* lebih menguntungkan pengguna; sedangkan RAM, Baterai, Kamera, dan Performa Prosesor makin besar makin baik.
- **Kenapa `A50` Sony Xperia 1 VI jadi peringkat 50 padahal flagship?** Karena TOPSIS menilai kompromi seluruh kriteria sesuai bobot: harga `Rp33.000.000` (tertinggi dari 50 HP) dengan bobot C1 `29,10%` membuat jaraknya ke solusi ideal positif $D^+$ menjadi sangat besar.

---

## 3. Ahmad Fadhoil — Front End Bagian 1: Auth, Layout & Manajemen Data Admin (±2 Menit)

### Naskah Bicara
> "Terima kasih Dea. Saya **Fadhoil**, akan menjelaskan alur aplikasi di sisi **Front End** mulai dari pengguna masuk hingga pengelolaan data master oleh Admin.
>
> 1. **Gerbang Masuk (`AuthPages.jsx` & `Layout.jsx`):**
>    Saat aplikasi dibuka, pengguna diarahkan ke halaman login/registrasi di `frontend/src/pages/AuthPages.jsx`. Setelah login berhasil melalui `api.js` ke `backend/api/auth.php`, sistem membaca peran user (`admin` atau `pengguna`) dan `Layout.jsx` otomatis menyesuaikan menu navigasi di sidebar/navbar.
> 2. **Alur Admin — Mengelola Data Master (`frontend/src/pages/admin/`):**
>    Sesuai spesifikasi aplikasi interaktif, Admin memiliki akses penuh untuk menginput dan memperbarui data SPK:
>    - Di `AdminDashboard.jsx`, admin melihat ringkasan jumlah kriteria, smartphone, dan riwayat.
>    - Di `KriteriaAdmin.jsx`, admin dapat melihat atau mengelola 6 kriteria (`C1–C6`) beserta tipe *Benefit/Cost*-nya (terhubung ke `backend/api/kriteria.php`).
>    - Di `SmartphoneAdmin.jsx` dan `NilaiAdmin.jsx`, admin menginput 50 data alternatif smartphone beserta nilai spesifikasinya untuk masing-masing kriteria (terhubung ke `smartphone.php` dan `nilai.php`), lengkap dengan komponen `SmartphoneImage.jsx`, `ModalHapus.jsx`, dan notifikasi `Toast.jsx`.
>    - Di `PenggunaAdmin.jsx`, admin mengelola akun pengguna yang terdaftar.
> 3. **Halaman Katalog (`KatalogPage.jsx`):**
>    Dari sisi pengguna, sebelum menghitung rekomendasi, pengguna juga bisa menelusuri daftar 50 smartphone beserta spesifikasinya di `KatalogPage.jsx`.
>
> Dengan antarmuka Bootstrap 5 yang terstruktur per menu, penginputan data kriteria maupun alternatif menjadi sangat mudah. Selanjutnya, **Maesy** akan melanjutkan alur utama di sisi Pengguna saat menjalankan pembobotan AHP dan perankingan TOPSIS."

### Poin Cepat Fadhoil jika Ditanya Dosen
- **Kalau ada error di UI bagaimana?** Di `frontend/src/` sudah ada `ErrorBoundary.jsx` untuk menangkap error render React dan `Toast.jsx` untuk menampilkan pesan validasi dari API.

---

## 4. Maesy Azzika Anansa — Front End Bagian 2: Alur Pengguna (AHP, TOPSIS, Langkah & Riwayat) (±2 Menit)

### Naskah Bicara
> "Terima kasih Fadhoil. Saya **Maesy**, akan melanjutkan penjelasan Front End pada **alur utama Pengguna** dalam mendapatkan rekomendasi smartphone (`frontend/src/pages/user/`):
>
> 1. **Dashboard Pengguna (`UserDashboard.jsx`):**
>    Menampilkan ringkasan status bobot AHP user dan akses cepat ke proses pembobotan maupun rekomendasi.
> 2. **Input Pembobotan AHP (`AhpPage.jsx`):**
>    Di halaman ini, pengguna dapat mengisi **matriks perbandingan berpasangan `6 × 6`** menggunakan skala Saaty (`1–9`), atau menggunakan tombol *default* matriks kelompok kami. Saat dihitung, antarmuka langsung menampilkan bobot hasil, nilai $\lambda_{\max}$, $CI$, serta indikator warna apakah **$CR \le 0{,}10$ (Konsisten)** atau perlu diperbaiki.
> 3. **Filter & Rekomendasi TOPSIS (`TopsisPage.jsx`):**
>    Ini adalah inti fitur rekomendasi. Pengguna bisa memilih **profil bobot** (misalnya memakai hasil AHP sendiri, atau profil cepat seperti *Gamer*, *Fotografer*, atau *Hemat*), lalu menambahkan **filter kebutuhan** seperti batas harga maksimal (`max_harga`), RAM minimal (`min_ram`), baterai minimal (`min_baterai`), atau merek tertentu. Begitu tombol hitung ditekan, tabel peringkat Top Rekomendasi langsung tampil dari nilai $V_i$ tertinggi ke terendah.
> 4. **Transparansi Langkah Perhitungan (`LangkahPage.jsx`) & Riwayat (`RiwayatUserPage.jsx`):**
>    Untuk membuktikan aplikasi tidak melakukan *hardcode*, `LangkahPage.jsx` menampilkan seluruh tahapan matriks TOPSIS secara terbuka: Matriks Keputusan ($X$), Matriks Normalisasi ($R$), Matriks Terbobot ($Y$), Solusi Ideal ($A^+, A^-$), Jarak ($D^+, D^-$), hingga Skor Akhir ($V_i$). Setiap perhitungan juga tersimpan sebagai *snapshot* di `RiwayatUserPage.jsx` (dan bisa dipantau di `RiwayatAdmin.jsx`).
>
> Bagaimana cara backend memproses klik dari halaman-halaman tadi dan membuktikan hasilnya sama dengan hitungan manual? Akan dijelaskan oleh **Laili**."

### Poin Cepat Maesy jika Ditanya Dosen
- **Apakah user wajib isi matriks AHP dari nol setiap kali?** Tidak. Di `AhpPage.jsx` sudah disediakan preset matriks default konsisten (`CR = 0,0106`), dan di `TopsisPage.jsx` tersedia pilihan profil bobot cepat.

---

## 5. Laili Magfiroh Novia Putri — Logika Program Backend, Kesesuaian Manual & Skenario Uji (±2,5 Menit)

### Naskah Bicara
> "Terima kasih Maesy. Saya **Laili**, akan menjelaskan **logika program di sisi Backend** sekaligus menjawab aspek **Akurasi Perhitungan (Penilaian 2a–2c)** dan **Hasil Pengujian Skenario (Spesifikasi #7 & Dokumentasi #4)**.
>
> 1. **Logika AHP di Backend (`backend/helpers/ahp_math.php` & `backend/api/ahp.php`):**
>    Saat `AhpPage.jsx` mengirim matriks `6 × 6` ke `ahp.php`, endpoint memvalidasi hak akses via `requirePengguna()`, lalu memanggil `hitungAHP(array $matriksInput)`. Di dalamnya dilakukan penjumlahan kolom, normalisasi matriks, rata-rata baris untuk bobot $w_j$, perkalian matriks $A \cdot w$ untuk $\lambda_{\max}$, serta pengecekan `CR = CI / RI` menggunakan `getRandomIndexAHP(int $n)` (untuk $n=6$, $RI = 1{,}24$).
> 2. **Logika TOPSIS di Backend (`backend/helpers/topsis_math.php` & `backend/api/topsis.php`):**
>    Saat `TopsisPage.jsx` meminta rekomendasi, `topsis.php` mengambil populasi 50 alternatif (`sps_reference_topsis` / database), menerapkan filter user (`max_harga`, `min_ram`, `min_baterai`, `merek`), mengambil bobot dari AHP atau `daftarProfilBobotTOPSIS()`, lalu memanggil `hitungTOPSIS($alternatifList, $kriteriaList, $bobotMap)`.
>    Fungsi `hitungTOPSIS()` mengeksekusi 5 tahap persis prosedur Hwang & Yoon: normalisasi Euclidean, pembobotan, penentuan `A+`/`A-` berdasarkan tipe `benefit`/`cost`, jarak Euclidean `D+`/`D-`, dan skor `Vi = D- / (D+ + D-)`, lalu hasilnya disimpan sebagai *snapshot* riwayat.
> 3. **Kesesuaian Manual vs Aplikasi (Penilaian 2c):**
>    Kami sudah membandingkan output `hitungAHP()` dan `hitungTOPSIS()` dengan perhitungan manual Dea tadi—hasilnya **100% cocok**: `CR = 0,0106`, dan Top 3 adalah `#1 A27 Realme GT 7 Pro (0,77487)`, `#2 A22 Realme 13 Pro+ 5G (0,76838)`, `#3 A21 Realme GT 6T (0,73442)`. Kami juga memiliki skrip verifikasi `scripts/test_topsis_independen.php` dan `scripts/test_algoritma_regresi.php`.
> 4. **Hasil Pengujian 3 Skenario (Dokumentasi #4):**
>    - **Skenario 1 (Ubah Nilai `A30` Motorola Edge 50 Pro):** Harga diturunkan (`10.050.000 -> 9.150.033`), RAM dinaikkan (`8 -> 12`), baterai dinaikkan (`4500 -> 5000`). Hasilnya peringkat `A30` naik dari **#18 (`0,648001`)** menjadi **#7 (`0,689373`)**.
>    - **Skenario 2 (Ubah Profil Bobot):** Pada profil *Gamer* (`C5 = 0,45`), `#1` tetap `A27` (`0,863033`). Pada profil *Fotografer* (`C4 = 0,45`), `#1` berpindah ke `A20` Infinix Note 40X 5G (`0,854321`). Pada profil *Hemat* (`C1 = 0,50`), `#1` berpindah ke `A12` Realme 13+ 5G (`0,835730`).
>    - **Skenario 3 (Filter Budget Maks Rp5.000.000):** Kandidat menyusut dari 50 menjadi 12 (`A1–A12`), dan `#1` adalah `A12` (`Vi = 0,593787`, berbeda dari `0,704856` saat 50 data) karena efek *rank reversal* alami pada pembagi normalisasi Euclidean TOPSIS.
>
> Demikian presentasi dari Kelompok 6. Terima kasih atas perhatiannya, kami persilakan Bapak dosen apabila ada pertanyaan atau ingin mencoba langsung aplikasinya."

### Poin Cepat Laili jika Ditanya Dosen
- **Apa itu *rank reversal* di Skenario 3?** Di TOPSIS, pembagi normalisasi adalah $\sqrt{\sum x_{ij}^2}$ dari seluruh kandidat yang aktif. Saat kandidat disaring dari 50 menjadi 12 HP saja, nilai pembagi serta titik ideal $A^+/A^-$ ikut berubah, sehingga nilai $V_i$ dan urutan relatif antar kandidat yang tersisa bisa bergeser. Itu sifat matematis normal TOPSIS.
