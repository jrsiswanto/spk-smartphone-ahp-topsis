# Laporan gambar smartphone

- Model dasar unik setelah varian kapasitas digabung: **719**.
- Gambar asli yang saat ini tersedia dan lolos pemeriksaan lisensi: **0**.
- Model dasar yang memakai fallback ilustrasi React yang sudah ada: **719**.
- Alternatif dataset yang memakai fallback (varian kapasitas dihitung terpisah): **996**.
- Tidak ada gambar rusak karena belum ada gambar baru yang diunduh.
- Sumber, lisensi, dan atribusi akan ditulis ke `frontend/public/images/smartphones/ATTRIBUTION.csv`.
- Script mengambil gambar Commons berlisensi CC0, Public Domain, CC BY, atau CC BY-SA, dengan timeout, retry, jeda, dan cache. File yang sudah berhasil diunduh akan dilewati pada eksekusi berikutnya; pencarian dan atribusi tersimpan di cache/CSV.
- Dari root project, setelah import dataset dan ketika komputer memiliki internet, jalankan satu perintah ini di PowerShell: `php scripts/fetch_images.php --sync-db`.
- Script menulis ulang laporan hitungan terbaru ke `docs/laporan_gambar.md`. Jika kandidat tidak cocok atau lisensinya tidak jelas, model tetap memakai placeholder lama.
