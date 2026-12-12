# Laporan perubahan dataset smartphone

- Status import: **diterapkan**
- Dataset valid: **996** baris unik dari 1.015 baris berisi.
- Baris duplikat yang digabungkan: **19**; prioritas sumber: diverifikasi web, dikoreksi via web, dataset asli, belum diverifikasi.
- Snapshot riwayat lama: **169 hasil**.
- Backup SQL: `backup/sebelum_import_20261211_0305.sql`
- Workbook menyediakan C1-C6; C7 gerak (Hz) dipasangkan dari `data/refresh_rate_map.csv` karena kolom itu tidak ada di workbook. Semua 996 nilai C7 lolos validasi dan sumber/keyakinan dicatat per model.
- Skor C5 untuk A01-A50 tidak ditulis ulang; nilainya diverifikasi identik dengan backup SQL.
- Seluruh chipset mapping tersedia di `data/chipset_scores.csv`; nilai `is_estimated=1` adalah skor heuristic dan perlu review.
- Peta C7 yang dipakai: `data/refresh_rate_map.csv`; semua sumber `aturan` disimpan dengan `alternatif.c7_estimated=1`, nilai `manual` dengan flag 0.
- Koreksi spesifikasi yang kosong diisi dari sumber pabrikan/regulasi: Realme 15 5G 185 g; Motorola Edge 60 Fusion 180,1 g; Moto G96 178 g; iQOO Z10 199 g; Infinix GT 30 Pro 188 g; Google Pixel 11 Pro Fold kamera utama 48 MP dan berat 238 g (8,4 oz dikonversi); Motorola Edge 70 Neo 204 g; iPhone Duo 4.883 mAh berdasarkan label energi EU yang dilaporkan sumber teknologi. URL sumber tersimpan pada kolom `verification_source_url`.

## Perubahan A01–A50

| Kode | Sebelum | Sesudah | Perbedaan |
|---|---|---|---|
| A01 | Apple iPhone 16 128GB | Apple iPhone 16 128GB | C1: `13299833.33` → `14650000`<br>C5: dipertahankan `90` |
| A02 | Apple iPhone 16 256GB | Apple iPhone 16 256GB | C1: `14133166.67` → `15600000`<br>C5: dipertahankan `90` |
| A03 | Apple iPhone 16 512GB | Apple iPhone 16 512GB | C1: `15799833.33` → `16500000`<br>C5: dipertahankan `90` |
| A04 | Apple iPhone 16 Plus 128GB | Apple iPhone 16 Plus 128GB | chipset: `A18` → `A17 Bionic`<br>C1: `14966500` → `16500000`<br>C3: `4000` → `4200`<br>C5: dipertahankan `94` |
| A05 | Apple iPhone 16 Plus 256GB | Apple iPhone 16 Plus 256GB | chipset: `A18` → `A17 Bionic`<br>C1: `15799833.33` → `17400000`<br>C3: `4000` → `4200`<br>C5: dipertahankan `94` |
| A06 | Apple iPhone 16 Plus 512GB | Apple iPhone 16 Plus 512GB | chipset: `A18` → `A17 Bionic`<br>C1: `17466500` → `18350000`<br>C3: `4000` → `4200`<br>C5: dipertahankan `94` |
| A07 | Apple iPhone 16 Pro 128GB | Apple iPhone 16 Pro 128GB | chipset: `A18 Pro` → `A17 Pro`<br>C1: `16633166.67` → `18350000`<br>C4: `48` → `50`<br>C5: dipertahankan `98` |
| A08 | Apple iPhone 16 Pro 256GB | Apple iPhone 16 Pro 256GB | chipset: `A18 Pro` → `A17 Pro`<br>C1: `17466500` → `19250000`<br>C4: `48` → `50`<br>C5: dipertahankan `98` |
| A09 | Apple iPhone 16 Pro 512GB | Apple iPhone 16 Pro 512GB | chipset: `A18 Pro` → `A17 Pro`<br>C1: `19133166.67` → `20150000`<br>C4: `48` → `50`<br>C5: dipertahankan `98` |
| A10 | Apple iPhone 16 Pro Max 128GB | Apple iPhone 16 Pro Max 128GB | chipset: `A18 Pro` → `A17 Pro`<br>C1: `18299833.33` → `20150000`<br>C2: `8` → `6`<br>C6: `240` → `221`<br>C5: dipertahankan `98` |
| A11 | Samsung Galaxy S24 Ultra 128GB | Samsung Galaxy S24 Ultra 128GB | chipset: `Snapdragon 8 Gen 3` → `Exynos 2400`<br>C1: `19999833.33` → `22000000`<br>C5: dipertahankan `95` |
| A12 | Samsung Galaxy S24 Ultra 256GB | Samsung Galaxy S24 Ultra 256GB | chipset: `Snapdragon 8 Gen 3` → `Exynos 2400`<br>C1: `21666500` → `23850000`<br>C5: dipertahankan `95` |
| A15 | Samsung Galaxy S24 128GB | Samsung Galaxy S24+ 128GB | model: `Galaxy S24 128GB` → `Galaxy S24+ 128GB`<br>C1: `13333166.67` → `16500000`<br>C3: `4000` → `4800`<br>C6: `168` → `196`<br>C5: dipertahankan `88` |
| A16 | Samsung Galaxy S24 256GB | Samsung Galaxy S24+ 256GB | model: `Galaxy S24 256GB` → `Galaxy S24+ 256GB`<br>C1: `14999833.33` → `18350000`<br>C3: `4000` → `4800`<br>C6: `168` → `196`<br>C5: dipertahankan `88` |
| A21 | OnePlus OnePlus 12 256GB | OnePlus OnePlus 12 256GB | C1: `10833166.67` → `14650000`<br>C3: `5400` → `5000`<br>C6: `220` → `205`<br>C5: dipertahankan `95` |
| A24 | OnePlus OnePlus 12R 256GB | OnePlus OnePlus 12R 256GB | C1: `7666500` → `12850000`<br>C2: `16` → `12`<br>C3: `5500` → `4500`<br>C6: `207` → `203`<br>C5: dipertahankan `87` |
| A36 | Vivo Vivo T3 5G 128GB | Vivo T3 5G 128GB | model: `Vivo T3 5G 128GB` → `T3 5G 128GB`<br>chipset: `Dimensity 7200` → `Snapdragon 870`<br>C1: `3333166.67` → `6400000`<br>C6: `188` → `180`<br>C5: dipertahankan `66` |
| A42 | Xiaomi Xiaomi 14 512GB | Xiaomi Xiaomi 14 512GB | tahun_rilis: `2024` → `2023`<br>C1: `11666500` → `14650000`<br>C6: `193` → `189`<br>C5: dipertahankan `95` |
| A48 | Xiaomi Poco X6 Pro 256GB | POCO X6 Pro 256GB | merek: `Xiaomi` → `POCO`<br>model: `Poco X6 Pro 256GB` → `X6 Pro 256GB`<br>chipset: `Dimensity 8300-Ultra` → `MediaTek Dimensity 8300`<br>C1: `4499833.33` → `7300000`<br>C4: `64` → `108`<br>C6: `186` → `205`<br>C5: dipertahankan `80` |

## Skor chipset hasil estimasi

| Chipset | Skor / 100 | Dasar tier (estimasi) |
|---|---:|---|
| A11 Bionic | 54.00 | Estimasi tier Apple A11 |
| A12 Bionic | 60.00 | Estimasi tier Apple A12 |
| A12Z Bionic | 60.00 | Estimasi tier Apple A12 |
| A13 Bionic | 65.00 | Estimasi tier Apple A13 |
| A14 Bionic | 70.00 | Estimasi tier Apple A14 |
| A15 Bionic | 78.00 | Estimasi tier Apple A15 |
| A16 Bionic | 84.00 | Estimasi tier Apple A16 |
| A17 Pro | 96.00 | Estimasi tier Apple A17 Pro |
| Apple A18 | 94.00 | Estimasi tier Apple A18 |
| Apple A19 | 96.00 | Estimasi tier Apple A19 |
| Apple A19 Pro | 98.00 | Estimasi tier Apple A19 Pro |
| Apple A20 Pro | 100.00 | Estimasi tier Apple A20 Pro |
| Dimensity 1000+ | 65.00 | Estimasi tier MediaTek flagship lama |
| Dimensity 1000L | 65.00 | Estimasi tier MediaTek flagship lama |
| Dimensity 1100 | 64.00 | Estimasi tier MediaTek upper-midrange lama |
| Dimensity 1200 | 65.00 | Estimasi tier MediaTek upper-midrange lama |
| Dimensity 1300 | 66.00 | Estimasi tier MediaTek upper-midrange lama |
| Dimensity 6300 | 54.00 | Estimasi tier MediaTek entry-midrange |
| Dimensity 7050 | 60.00 | Estimasi tier MediaTek midrange |
| Dimensity 7300 | 72.00 | Estimasi tier MediaTek midrange |
| Dimensity 8100 | 75.00 | Estimasi tier MediaTek upper-midrange |
| Dimensity 8350 | 86.00 | Estimasi tier MediaTek upper-midrange |
| Dimensity 900 | 56.00 | Estimasi tier MediaTek midrange lama |
| Dimensity 9000+ | 88.00 | Estimasi tier MediaTek flagship |
| Dimensity 9200 | 90.00 | Estimasi tier MediaTek flagship |
| Dimensity 9300+ | 93.00 | Estimasi tier MediaTek flagship |
| Dimensity 9400 | 99.00 | Estimasi tier MediaTek flagship |
| Exynos 1580 | 77.00 | Estimasi tier Samsung upper-midrange |
| Exynos 2200 | 83.00 | Estimasi tier Samsung flagship |
| Exynos 2500 | 96.00 | Estimasi tier Samsung flagship |
| Exynos 2600 | 99.00 | Estimasi tier Samsung flagship terbaru |
| Exynos 2600 / Snapdragon 8 Elite Gen 5 | 99.00 | Estimasi tier Qualcomm flagship terbaru |
| Exynos 7570 | 30.00 | Estimasi tier Samsung entry lama |
| Exynos 7870 | 38.00 | Estimasi tier Samsung entry lama |
| Exynos 850 | 35.00 | Estimasi tier Samsung entry |
| Exynos 9609 | 52.00 | Estimasi tier Samsung midrange lama |
| Exynos 9810 | 55.00 | Estimasi tier Samsung flagship lama |
| Exynos 9825 | 68.00 | Estimasi tier Samsung flagship lama |
| Exynos 990 | 72.00 | Estimasi tier Samsung flagship lama |
| Google Tensor | 94.00 | Estimasi generasi Google Tensor |
| Google Tensor G2 | 76.00 | Estimasi generasi Google Tensor |
| Google Tensor G3 | 81.00 | Estimasi generasi Google Tensor |
| Google Tensor G4 | 85.00 | Estimasi generasi Google Tensor |
| Google Tensor G5 | 92.00 | Estimasi generasi Google Tensor |
| Google Tensor G6 | 94.00 | Estimasi generasi Google Tensor |
| Helio P22 | 25.00 | Estimasi tier MediaTek Helio entry lama |
| Kirin 710A | 48.00 | Estimasi tier HiSilicon entry-midrange |
| Kirin 710F | 48.00 | Estimasi tier HiSilicon entry-midrange |
| Kirin 820 5G | 65.00 | Estimasi tier HiSilicon midrange |
| Kirin 9000 5G | 84.00 | Estimasi tier HiSilicon flagship |
| Kirin 9000S | 84.00 | Estimasi tier HiSilicon flagship |
| Kirin 9010 | 83.00 | Estimasi tier HiSilicon flagship |
| Kirin 9020 | 87.00 | Estimasi tier HiSilicon flagship |
| Kirin 985 5G | 68.00 | Estimasi tier HiSilicon upper-midrange |
| Kirin 990 5G | 70.00 | Estimasi tier HiSilicon flagship lama |
| Kirin 990E 5G | 70.00 | Estimasi tier HiSilicon flagship lama |
| MediaTek Dimensity 1000+ | 65.00 | Estimasi tier MediaTek flagship lama |
| MediaTek Dimensity 1080 | 60.00 | Estimasi tier MediaTek midrange lama |
| MediaTek Dimensity 1100 | 64.00 | Estimasi tier MediaTek upper-midrange lama |
| MediaTek Dimensity 1200 | 65.00 | Estimasi tier MediaTek upper-midrange lama |
| MediaTek Dimensity 1200-AI | 65.00 | Estimasi tier MediaTek upper-midrange lama |
| MediaTek Dimensity 1300 | 66.00 | Estimasi tier MediaTek upper-midrange lama |
| MediaTek Dimensity 1300T | 66.00 | Estimasi tier MediaTek upper-midrange lama |
| MediaTek Dimensity 6020 | 48.00 | Estimasi tier MediaTek entry |
| MediaTek Dimensity 6100+ | 52.00 | Estimasi tier MediaTek entry-midrange |
| MediaTek Dimensity 700 | 45.00 | Estimasi tier MediaTek entry-midrange |
| MediaTek Dimensity 7025 | 56.00 | Estimasi tier MediaTek midrange |
| MediaTek Dimensity 7025-Ultra | 56.00 | Estimasi tier MediaTek midrange |
| MediaTek Dimensity 7050 | 60.00 | Estimasi tier MediaTek midrange |
| MediaTek Dimensity 720 | 45.00 | Estimasi tier MediaTek entry-midrange |
| MediaTek Dimensity 7200 | 66.00 | Estimasi tier MediaTek midrange |
| MediaTek Dimensity 7300 | 72.00 | Estimasi tier MediaTek midrange |
| MediaTek Dimensity 7300 Energy | 72.00 | Estimasi tier MediaTek midrange |
| MediaTek Dimensity 7300 Ultra | 72.00 | Estimasi tier MediaTek midrange |
| MediaTek Dimensity 7300+ Energy | 72.00 | Estimasi tier MediaTek midrange |
| MediaTek Dimensity 7300-Ultra | 72.00 | Estimasi tier MediaTek midrange |
| MediaTek Dimensity 7400 | 75.00 | Estimasi tier MediaTek midrange |
| MediaTek Dimensity 7400X | 75.00 | Estimasi tier MediaTek midrange |
| MediaTek Dimensity 800 | 52.00 | Estimasi tier MediaTek midrange lama |
| MediaTek Dimensity 8000 | 77.00 | Estimasi tier MediaTek upper-midrange |
| MediaTek Dimensity 8000-Max | 77.00 | Estimasi tier MediaTek upper-midrange |
| MediaTek Dimensity 800U | 52.00 | Estimasi tier MediaTek midrange lama |
| MediaTek Dimensity 8020 | 65.00 | Estimasi tier MediaTek midrange |
| MediaTek Dimensity 8050 | 64.00 | Estimasi tier MediaTek midrange |
| MediaTek Dimensity 810 | 46.00 | Estimasi tier MediaTek entry-midrange |
| MediaTek Dimensity 8100 | 75.00 | Estimasi tier MediaTek upper-midrange |
| MediaTek Dimensity 8200 | 78.00 | Estimasi tier MediaTek upper-midrange |
| MediaTek Dimensity 8300 | 83.00 | Estimasi tier MediaTek upper-midrange |
| MediaTek Dimensity 8350 | 86.00 | Estimasi tier MediaTek upper-midrange |
| MediaTek Dimensity 8350 Apex | 86.00 | Estimasi tier MediaTek upper-midrange |
| MediaTek Dimensity 8350 Extreme | 86.00 | Estimasi tier MediaTek upper-midrange |
| MediaTek Dimensity 8350 Ultimate | 86.00 | Estimasi tier MediaTek upper-midrange |
| MediaTek Dimensity 8400 | 88.00 | Estimasi tier MediaTek upper flagship |
| MediaTek Dimensity 8450 | 91.00 | Estimasi tier MediaTek upper flagship |
| MediaTek Dimensity 900 | 56.00 | Estimasi tier MediaTek midrange lama |
| MediaTek Dimensity 9000 | 88.00 | Estimasi tier MediaTek flagship |
| MediaTek Dimensity 920 | 57.00 | Estimasi tier MediaTek midrange lama |
| MediaTek Dimensity 9200 | 90.00 | Estimasi tier MediaTek flagship |
| MediaTek Dimensity 9200+ | 90.00 | Estimasi tier MediaTek flagship |
| MediaTek Dimensity 9300+ | 93.00 | Estimasi tier MediaTek flagship |
| MediaTek Dimensity 9400e | 99.00 | Estimasi tier MediaTek flagship |
| MediaTek Dimensity 9500 | 100.00 | Estimasi tier MediaTek flagship |
| MediaTek Dimensity 9600 Pro | 100.00 | Estimasi tier MediaTek flagship terbaru |
| MediaTek Dimensity 9600M | 100.00 | Estimasi tier MediaTek flagship terbaru |
| MediaTek G35 | 34.00 | Estimasi tier MediaTek Helio |
| MediaTek G99 | 52.00 | Estimasi tier MediaTek Helio |
| MediaTek Helio A20 | 25.00 | Estimasi tier MediaTek Helio entry |
| MediaTek Helio A22 | 25.00 | Estimasi tier MediaTek Helio entry |
| MediaTek Helio A25 | 25.00 | Estimasi tier MediaTek Helio entry |
| MediaTek Helio G100 | 55.00 | Estimasi tier MediaTek Helio |
| MediaTek Helio G25 | 30.00 | Estimasi tier MediaTek Helio |
| MediaTek Helio G35 | 34.00 | Estimasi tier MediaTek Helio |
| MediaTek Helio G36 | 33.00 | Estimasi tier MediaTek Helio |
| MediaTek Helio G37 | 35.00 | Estimasi tier MediaTek Helio |
| MediaTek Helio G70 | 42.00 | Estimasi tier MediaTek Helio |
| MediaTek Helio G80 | 42.00 | Estimasi tier MediaTek Helio |
| MediaTek Helio G85 | 44.00 | Estimasi tier MediaTek Helio |
| MediaTek Helio G88 | 46.00 | Estimasi tier MediaTek Helio |
| MediaTek Helio G90T | 55.00 | Estimasi tier MediaTek Helio |
| MediaTek Helio G95 | 57.00 | Estimasi tier MediaTek Helio |
| MediaTek Helio G96 | 50.00 | Estimasi tier MediaTek Helio |
| MediaTek Helio G99 | 52.00 | Estimasi tier MediaTek Helio |
| MediaTek Helio P22 | 25.00 | Estimasi tier MediaTek Helio entry lama |
| MediaTek Helio P22T | 25.00 | Estimasi tier MediaTek Helio entry lama |
| MediaTek Helio P35 | 32.00 | Estimasi tier MediaTek Helio lama |
| MediaTek Helio P65 | 38.00 | Estimasi tier MediaTek Helio lama |
| MediaTek Helio P70 | 40.00 | Estimasi tier MediaTek Helio lama |
| MediaTek MT6592 | 26.00 | Estimasi tier MediaTek legacy |
| MediaTek MT6762G Helio G25 | 30.00 | Estimasi tier MediaTek Helio |
| MediaTek MT8768T | 35.00 | Estimasi tier MediaTek entry lama |
| MediaTek MT8786 | 44.00 | Estimasi tier MediaTek entry-midrange |
| Qualcomm MSM8916 | 20.00 | Estimasi tier Qualcomm entry lama |
| Qualcomm Snapdragon 439 | 33.00 | Estimasi tier Qualcomm entry |
| Qualcomm Snapdragon 460 | 42.00 | Estimasi tier Qualcomm entry |
| Qualcomm Snapdragon 480 | 51.00 | Estimasi tier Qualcomm entry 5G |
| Qualcomm Snapdragon 6 Gen 1 | 60.00 | Estimasi tier Qualcomm midrange |
| Qualcomm Snapdragon 660 | 46.00 | Estimasi tier Qualcomm midrange lama |
| Qualcomm Snapdragon 662 | 47.00 | Estimasi tier Qualcomm entry-midrange |
| Qualcomm Snapdragon 675 | 50.00 | Estimasi tier Qualcomm midrange lama |
| Qualcomm Snapdragon 680 | 45.00 | Estimasi tier Qualcomm entry lama |
| Qualcomm Snapdragon 685 | 48.00 | Estimasi tier Qualcomm entry lama |
| Qualcomm Snapdragon 690 | 52.00 | Estimasi tier Qualcomm midrange lama |
| Qualcomm Snapdragon 695 | 54.00 | Estimasi tier Qualcomm midrange lama |
| Qualcomm Snapdragon 6s Gen 1 | 48.00 | Estimasi tier Qualcomm entry-midrange |
| Qualcomm Snapdragon 7 Gen 1 | 70.00 | Estimasi tier Qualcomm midrange |
| Qualcomm Snapdragon 7 Plus Gen 3 | 82.00 | Estimasi tier Qualcomm upper-midrange |
| Qualcomm Snapdragon 7+ Gen 2 | 78.00 | Estimasi tier Qualcomm upper-midrange |
| Qualcomm Snapdragon 7+ Gen 3 | 82.00 | Estimasi tier Qualcomm upper-midrange |
| Qualcomm Snapdragon 710 | 52.00 | Estimasi tier Qualcomm midrange lama |
| Qualcomm Snapdragon 712 | 53.00 | Estimasi tier Qualcomm midrange lama |
| Qualcomm Snapdragon 732G | 56.00 | Estimasi tier Qualcomm midrange |
| Qualcomm Snapdragon 765G | 62.00 | Estimasi tier Qualcomm midrange |
| Qualcomm Snapdragon 768G | 63.00 | Estimasi tier Qualcomm midrange |
| Qualcomm Snapdragon 778G | 66.00 | Estimasi tier Qualcomm midrange |
| Qualcomm Snapdragon 778G+ | 66.00 | Estimasi tier Qualcomm midrange |
| Qualcomm Snapdragon 782G | 68.00 | Estimasi tier Qualcomm midrange |
| Qualcomm Snapdragon 7s Gen 1 | 60.00 | Estimasi tier Qualcomm midrange |
| Qualcomm Snapdragon 7s Gen 2 | 64.00 | Estimasi tier Qualcomm midrange |
| Qualcomm Snapdragon 7s Gen 3 | 68.00 | Estimasi tier Qualcomm midrange |
| Qualcomm Snapdragon 8 Elite | 99.00 | Estimasi tier Qualcomm flagship terbaru |
| Qualcomm Snapdragon 8 Gen 1 | 83.00 | Estimasi tier Qualcomm flagship |
| Qualcomm Snapdragon 8 Gen 2 | 87.00 | Estimasi tier Qualcomm flagship |
| Qualcomm Snapdragon 8 Gen 3 | 95.00 | Estimasi tier Qualcomm flagship |
| Qualcomm Snapdragon 8+ Gen 1 | 85.00 | Estimasi tier Qualcomm flagship |
| Qualcomm Snapdragon 855 | 68.00 | Estimasi tier Qualcomm flagship lama |
| Qualcomm Snapdragon 870 | 76.00 | Estimasi tier Qualcomm flagship lama |
| Qualcomm Snapdragon 888 | 79.00 | Estimasi tier Qualcomm flagship lama |
| Qualcomm Snapdragon 888+ | 79.00 | Estimasi tier Qualcomm flagship lama |
| Qualcomm Snapdragon 8s Gen 3 | 85.00 | Estimasi tier Qualcomm upper-midrange |
| Snapdragon 4 Gen 1 | 45.00 | Estimasi tier Qualcomm entry |
| Snapdragon 425 | 25.00 | Estimasi tier Qualcomm entry lama |
| Snapdragon 430 | 28.00 | Estimasi tier Qualcomm entry lama |
| Snapdragon 439 | 33.00 | Estimasi tier Qualcomm entry |
| Snapdragon 450 | 35.00 | Estimasi tier Qualcomm entry |
| Snapdragon 460 | 42.00 | Estimasi tier Qualcomm entry |
| Snapdragon 480 | 51.00 | Estimasi tier Qualcomm entry 5G |
| Snapdragon 480+ | 51.00 | Estimasi tier Qualcomm entry 5G |
| Snapdragon 480+ 5G | 51.00 | Estimasi tier Qualcomm entry 5G |
| Snapdragon 6 Gen 3 | 68.00 | Estimasi tier Qualcomm midrange |
| Snapdragon 615 | 36.00 | Estimasi tier Qualcomm entry lama |
| Snapdragon 617 | 36.00 | Estimasi tier Qualcomm entry lama |
| Snapdragon 625 | 39.00 | Estimasi tier Qualcomm entry-midrange |
| Snapdragon 626 | 40.00 | Estimasi tier Qualcomm entry-midrange |
| Snapdragon 632 | 41.00 | Estimasi tier Qualcomm entry-midrange |
| Snapdragon 652 | 44.00 | Estimasi tier Qualcomm midrange lama |
| Snapdragon 653 | 44.00 | Estimasi tier Qualcomm midrange lama |
| Snapdragon 662 | 47.00 | Estimasi tier Qualcomm entry-midrange |
| Snapdragon 670 | 49.00 | Estimasi tier Qualcomm midrange lama |
| Snapdragon 680 4G | 45.00 | Estimasi tier Qualcomm entry lama |
| Snapdragon 685 | 48.00 | Estimasi tier Qualcomm entry lama |
| Snapdragon 695 5G | 54.00 | Estimasi tier Qualcomm midrange lama |
| Snapdragon 6s 4G Gen 1 | 48.00 | Estimasi tier Qualcomm entry-midrange |
| Snapdragon 6s Gen 3 | 56.00 | Estimasi tier Qualcomm entry-midrange |
| Snapdragon 7 Gen 1 | 70.00 | Estimasi tier Qualcomm midrange |
| Snapdragon 7 Gen 4 | 80.00 | Estimasi tier Qualcomm upper-midrange |
| Snapdragon 7+ Gen 2 | 78.00 | Estimasi tier Qualcomm upper-midrange |
| Snapdragon 710 | 52.00 | Estimasi tier Qualcomm midrange lama |
| Snapdragon 720G | 54.00 | Estimasi tier Qualcomm midrange |
| Snapdragon 730G | 55.00 | Estimasi tier Qualcomm midrange |
| Snapdragon 732G | 56.00 | Estimasi tier Qualcomm midrange |
| Snapdragon 750G | 58.00 | Estimasi tier Qualcomm midrange |
| Snapdragon 765G | 62.00 | Estimasi tier Qualcomm midrange |
| Snapdragon 778G | 66.00 | Estimasi tier Qualcomm midrange |
| Snapdragon 778G 4G | 66.00 | Estimasi tier Qualcomm midrange |
| Snapdragon 782G | 68.00 | Estimasi tier Qualcomm midrange |
| Snapdragon 7s Gen 3 | 68.00 | Estimasi tier Qualcomm midrange |
| Snapdragon 8 Elite | 99.00 | Estimasi tier Qualcomm flagship terbaru |
| Snapdragon 8 Elite Extreme Gen 6 | 99.00 | Estimasi tier Qualcomm flagship terbaru |
| Snapdragon 8 Elite for Galaxy | 99.00 | Estimasi tier Qualcomm flagship terbaru |
| Snapdragon 8 Elite Gen 5 | 99.00 | Estimasi tier Qualcomm flagship terbaru |
| Snapdragon 8 Elite Gen 5 for Galaxy | 99.00 | Estimasi tier Qualcomm flagship terbaru |
| Snapdragon 8 Elite Gen 6 | 99.00 | Estimasi tier Qualcomm flagship terbaru |
| Snapdragon 8 Gen 1 | 83.00 | Estimasi tier Qualcomm flagship |
| Snapdragon 8+ Gen 1 | 85.00 | Estimasi tier Qualcomm flagship |
| Snapdragon 8+ Gen 1 4G | 85.00 | Estimasi tier Qualcomm flagship |
| Snapdragon 8+ Gen 2 | 90.00 | Estimasi tier Qualcomm flagship |
| Snapdragon 835 | 58.00 | Estimasi tier Qualcomm flagship lama |
| Snapdragon 845 | 62.00 | Estimasi tier Qualcomm flagship lama |
| Snapdragon 855 | 68.00 | Estimasi tier Qualcomm flagship lama |
| Snapdragon 860 | 70.00 | Estimasi tier Qualcomm upper-midrange lama |
| Snapdragon 865 | 73.00 | Estimasi tier Qualcomm flagship lama |
| Snapdragon 870 | 76.00 | Estimasi tier Qualcomm flagship lama |
| Snapdragon 888 | 79.00 | Estimasi tier Qualcomm flagship lama |
| Snapdragon 888 4G | 79.00 | Estimasi tier Qualcomm flagship lama |
| Snapdragon 888+ 5G | 79.00 | Estimasi tier Qualcomm flagship lama |
| Snapdragon 8s Gen 4 | 88.00 | Estimasi tier Qualcomm upper-midrange |
| Spreadtrum SC8830 | 20.00 | Estimasi tier Spreadtrum legacy |
| Unisoc SC9832E | 29.00 | Estimasi tier Unisoc entry |
| Unisoc SC9863A | 35.00 | Estimasi tier Unisoc entry |
| Unisoc T606 | 38.00 | Estimasi tier Unisoc |
| Unisoc T610 | 40.00 | Estimasi tier Unisoc |
| Unisoc T612 | 40.00 | Estimasi tier Unisoc |
| Unisoc T616 | 45.00 | Estimasi tier Unisoc |
| Unisoc T618 | 44.00 | Estimasi tier Unisoc |
| Unisoc T700 | 45.00 | Estimasi tier Unisoc |
| Unisoc T760 | 58.00 | Estimasi tier Unisoc |

## Baris lama di luar dataset

| Kode | Model lama | Penanganan |
|---|---|---|
| A13 | Samsung Galaxy S24+ 128GB | Tetap tersimpan; dinonaktifkan saat apply agar alternatif aktif mengikuti dataset. |
| A14 | Samsung Galaxy S24+ 256GB | Tetap tersimpan; dinonaktifkan saat apply agar alternatif aktif mengikuti dataset. |
| A17 | Samsung Galaxy A55 5G 128GB | Tetap tersimpan; dinonaktifkan saat apply agar alternatif aktif mengikuti dataset. |
| A18 | Samsung Galaxy A35 5G 128GB | Tetap tersimpan; dinonaktifkan saat apply agar alternatif aktif mengikuti dataset. |
| A19 | Samsung Galaxy A25 5G 128GB | Tetap tersimpan; dinonaktifkan saat apply agar alternatif aktif mengikuti dataset. |
| A20 | Samsung Galaxy A15 5G 128GB | Tetap tersimpan; dinonaktifkan saat apply agar alternatif aktif mengikuti dataset. |
| A22 | OnePlus OnePlus 12 512GB | Tetap tersimpan; dinonaktifkan saat apply agar alternatif aktif mengikuti dataset. |
| A23 | OnePlus OnePlus 12R 128GB | Tetap tersimpan; dinonaktifkan saat apply agar alternatif aktif mengikuti dataset. |
| A25 | OnePlus OnePlus Nord 4 128GB | Tetap tersimpan; dinonaktifkan saat apply agar alternatif aktif mengikuti dataset. |
| A26 | OnePlus OnePlus Nord 4 256GB | Tetap tersimpan; dinonaktifkan saat apply agar alternatif aktif mengikuti dataset. |
| A27 | OnePlus OnePlus Nord CE 4 128GB | Tetap tersimpan; dinonaktifkan saat apply agar alternatif aktif mengikuti dataset. |
| A28 | OnePlus OnePlus Nord CE 4 256GB | Tetap tersimpan; dinonaktifkan saat apply agar alternatif aktif mengikuti dataset. |
| A29 | OnePlus OnePlus Nord CE 4 Lite 128GB | Tetap tersimpan; dinonaktifkan saat apply agar alternatif aktif mengikuti dataset. |
| A30 | OnePlus OnePlus Nord CE 4 Lite 256GB | Tetap tersimpan; dinonaktifkan saat apply agar alternatif aktif mengikuti dataset. |
| A31 | Vivo Vivo X100 Pro 512GB | Tetap tersimpan; dinonaktifkan saat apply agar alternatif aktif mengikuti dataset. |
| A32 | Vivo Vivo X100 256GB | Tetap tersimpan; dinonaktifkan saat apply agar alternatif aktif mengikuti dataset. |
| A33 | Vivo Vivo V30 Pro 512GB | Tetap tersimpan; dinonaktifkan saat apply agar alternatif aktif mengikuti dataset. |
| A34 | Vivo Vivo V30 256GB | Tetap tersimpan; dinonaktifkan saat apply agar alternatif aktif mengikuti dataset. |
| A35 | Vivo Vivo V30e 256GB | Tetap tersimpan; dinonaktifkan saat apply agar alternatif aktif mengikuti dataset. |
| A37 | Vivo Vivo T3x 5G 128GB | Tetap tersimpan; dinonaktifkan saat apply agar alternatif aktif mengikuti dataset. |
| A38 | Vivo Vivo Y200e 5G 128GB | Tetap tersimpan; dinonaktifkan saat apply agar alternatif aktif mengikuti dataset. |
| A39 | Vivo Vivo Y28 5G 128GB | Tetap tersimpan; dinonaktifkan saat apply agar alternatif aktif mengikuti dataset. |
| A40 | Vivo Vivo Y18 64GB | Tetap tersimpan; dinonaktifkan saat apply agar alternatif aktif mengikuti dataset. |
| A41 | Xiaomi Xiaomi 14 Ultra 512GB | Tetap tersimpan; dinonaktifkan saat apply agar alternatif aktif mengikuti dataset. |
| A43 | Xiaomi Redmi Note 13 Pro+ 256GB | Tetap tersimpan; dinonaktifkan saat apply agar alternatif aktif mengikuti dataset. |
| A44 | Xiaomi Redmi Note 13 Pro 128GB | Tetap tersimpan; dinonaktifkan saat apply agar alternatif aktif mengikuti dataset. |
| A45 | Xiaomi Redmi Note 13 5G 128GB | Tetap tersimpan; dinonaktifkan saat apply agar alternatif aktif mengikuti dataset. |
| A46 | Xiaomi Poco F6 Pro 512GB | Tetap tersimpan; dinonaktifkan saat apply agar alternatif aktif mengikuti dataset. |
| A47 | Xiaomi Poco F6 256GB | Tetap tersimpan; dinonaktifkan saat apply agar alternatif aktif mengikuti dataset. |
| A49 | Xiaomi Poco X6 256GB | Tetap tersimpan; dinonaktifkan saat apply agar alternatif aktif mengikuti dataset. |
| A50 | Xiaomi Poco M6 Pro 256GB | Tetap tersimpan; dinonaktifkan saat apply agar alternatif aktif mengikuti dataset. |

Baris lama tidak dihapus. Snapshot hasil perhitungan diambil sebelum status aktifnya dinonaktifkan.

## Keyakinan pemetaan C7

- Tinggi: **262**
- Sedang: **289**
- Rendah: **445**

## Distribusi refresh rate C7 per merek

| Merek | Jumlah per refresh rate |
|---|---|
| Apple | 60 Hz: 74<br>120 Hz: 34 |
| Google | 60 Hz: 4<br>90 Hz: 7<br>120 Hz: 20 |
| Honor | 60 Hz: 1<br>90 Hz: 64<br>120 Hz: 29 |
| Huawei | 90 Hz: 12<br>120 Hz: 31 |
| Infinix | 60 Hz: 1<br>90 Hz: 43<br>120 Hz: 9<br>144 Hz: 3 |
| iQOO | 120 Hz: 6 |
| Lenovo | 60 Hz: 7<br>90 Hz: 5<br>120 Hz: 3 |
| Motorola | 90 Hz: 12<br>120 Hz: 57 |
| Nokia | 60 Hz: 1<br>90 Hz: 9<br>120 Hz: 1 |
| OnePlus | 60 Hz: 6<br>90 Hz: 3<br>120 Hz: 49 |
| Oppo | 60 Hz: 4<br>90 Hz: 95<br>120 Hz: 21 |
| POCO | 90 Hz: 16<br>120 Hz: 18 |
| Realme | 90 Hz: 33<br>120 Hz: 38 |
| Samsung | 60 Hz: 14<br>90 Hz: 9<br>120 Hz: 81 |
| Sony | 120 Hz: 10 |
| Tecno | 60 Hz: 2<br>90 Hz: 22<br>120 Hz: 15 |
| Vivo | 60 Hz: 28<br>90 Hz: 11<br>120 Hz: 55 |
| Xiaomi | 90 Hz: 2<br>120 Hz: 31 |

## Model dengan keyakinan rendah untuk C7

| Kode | Merek | Model | Hz | Catatan |
|---|---|---|---:|---|
| A36 | Vivo | T3 5G 128GB | 120 | Seri vivo X/iQOO Z atau tier harga atas ditaksir 120 Hz; periksa varian. |
| A170 | Samsung | Galaxy M54 128GB | 120 | Pola seri tidak jelas; nilai umum diperkirakan dari tier harga dan tahun. |
| A171 | Samsung | Galaxy M54 256GB | 120 | Pola seri tidak jelas; nilai umum diperkirakan dari tier harga dan tahun. |
| A172 | Samsung | Galaxy M34 128GB | 90 | Pola seri tidak jelas; nilai umum diperkirakan dari tier harga dan tahun. |
| A173 | Samsung | Galaxy M34 256GB | 120 | Pola seri tidak jelas; nilai umum diperkirakan dari tier harga dan tahun. |
| A174 | Samsung | Galaxy M14 128GB | 90 | Pola seri tidak jelas; nilai umum diperkirakan dari tier harga dan tahun. |
| A175 | Samsung | Galaxy M14 256GB | 90 | Pola seri tidak jelas; nilai umum diperkirakan dari tier harga dan tahun. |
| A176 | Samsung | Galaxy M04 64GB | 90 | Pola seri tidak jelas; nilai umum diperkirakan dari tier harga dan tahun. |
| A177 | Samsung | Galaxy M04 128GB | 90 | Pola seri tidak jelas; nilai umum diperkirakan dari tier harga dan tahun. |
| A178 | Samsung | Galaxy F54 128GB | 120 | Pola seri tidak jelas; nilai umum diperkirakan dari tier harga dan tahun. |
| A179 | Samsung | Galaxy F54 256GB | 120 | Pola seri tidak jelas; nilai umum diperkirakan dari tier harga dan tahun. |
| A180 | Samsung | Galaxy F34 128GB | 90 | Pola seri tidak jelas; nilai umum diperkirakan dari tier harga dan tahun. |
| A181 | Samsung | Galaxy F34 256GB | 120 | Pola seri tidak jelas; nilai umum diperkirakan dari tier harga dan tahun. |
| A182 | Samsung | Galaxy F14 128GB | 90 | Pola seri tidak jelas; nilai umum diperkirakan dari tier harga dan tahun. |
| A183 | Samsung | Galaxy F14 256GB | 90 | Pola seri tidak jelas; nilai umum diperkirakan dari tier harga dan tahun. |
| A192 | Samsung | Galaxy Xcover 6 Pro 128GB | 120 | Pola seri tidak jelas; nilai umum diperkirakan dari tier harga dan tahun. |
| A193 | Samsung | Galaxy Xcover 5 64GB | 90 | Pola seri tidak jelas; nilai umum diperkirakan dari tier harga dan tahun. |
| A201 | Samsung | Galaxy W22 5G 256GB | 120 | Pola seri tidak jelas; nilai umum diperkirakan dari tier harga dan tahun. |
| A202 | Samsung | Galaxy W21 5G 256GB | 120 | Pola seri tidak jelas; nilai umum diperkirakan dari tier harga dan tahun. |
| A214 | Samsung | Galaxy Tab Active 5 128GB | 120 | Pola seri tidak jelas; nilai umum diperkirakan dari tier harga dan tahun. |
| A215 | Samsung | Galaxy Tab Active 4 Pro 128GB | 120 | Pola seri tidak jelas; nilai umum diperkirakan dari tier harga dan tahun. |
| A216 | Samsung | Galaxy Tab Active 3 64GB | 120 | Pola seri tidak jelas; nilai umum diperkirakan dari tier harga dan tahun. |
| A275 | Vivo | V40e 128GB | 120 | Seri vivo X/iQOO Z atau tier harga atas ditaksir 120 Hz; periksa varian. |
| A276 | Vivo | Y200 GT 128GB | 120 | Seri vivo X/iQOO Z atau tier harga atas ditaksir 120 Hz; periksa varian. |
| A277 | Vivo | Y100 5G 128GB | 120 | Seri vivo X/iQOO Z atau tier harga atas ditaksir 120 Hz; periksa varian. |
| A280 | Vivo | iQOO 12 256GB | 120 | Seri vivo X/iQOO Z atau tier harga atas ditaksir 120 Hz; periksa varian. |
| A291 | Vivo | V19 128GB | 120 | Seri vivo X/iQOO Z atau tier harga atas ditaksir 120 Hz; periksa varian. |
| A292 | Vivo | V19 256GB | 120 | Seri vivo X/iQOO Z atau tier harga atas ditaksir 120 Hz; periksa varian. |
| A295 | Vivo | Y12s 64GB | 90 | Seri vivo X/iQOO Z atau tier harga atas ditaksir 120 Hz; periksa varian. |
| A296 | Vivo | Y12s 128GB | 90 | Seri vivo X/iQOO Z atau tier harga atas ditaksir 120 Hz; periksa varian. |
| A305 | Vivo | Y30 128GB | 90 | Seri vivo X/iQOO Z atau tier harga atas ditaksir 120 Hz; periksa varian. |
| A306 | Vivo | Y30 64GB | 90 | Seri vivo X/iQOO Z atau tier harga atas ditaksir 120 Hz; periksa varian. |
| A311 | Vivo | V23e 128GB | 120 | Seri vivo X/iQOO Z atau tier harga atas ditaksir 120 Hz; periksa varian. |
| A312 | Vivo | V23e 256GB | 120 | Seri vivo X/iQOO Z atau tier harga atas ditaksir 120 Hz; periksa varian. |
| A313 | Vivo | Y33s 128GB | 90 | Seri vivo X/iQOO Z atau tier harga atas ditaksir 120 Hz; periksa varian. |
| A314 | Vivo | Y33s 64GB | 90 | Seri vivo X/iQOO Z atau tier harga atas ditaksir 120 Hz; periksa varian. |
| A319 | Vivo | Y75 5G 128GB | 120 | Seri vivo X/iQOO Z atau tier harga atas ditaksir 120 Hz; periksa varian. |
| A320 | Vivo | Y75 5G 256GB | 120 | Seri vivo X/iQOO Z atau tier harga atas ditaksir 120 Hz; periksa varian. |
| A321 | Vivo | Y53s 128GB | 90 | Seri vivo X/iQOO Z atau tier harga atas ditaksir 120 Hz; periksa varian. |
| A322 | Vivo | Y53s 64GB | 90 | Seri vivo X/iQOO Z atau tier harga atas ditaksir 120 Hz; periksa varian. |
| A327 | Vivo | T1 5G 128GB | 120 | Seri vivo X/iQOO Z atau tier harga atas ditaksir 120 Hz; periksa varian. |
| A328 | Vivo | T1 5G 256GB | 120 | Seri vivo X/iQOO Z atau tier harga atas ditaksir 120 Hz; periksa varian. |
| A331 | Vivo | V27 128GB | 120 | Seri vivo X/iQOO Z atau tier harga atas ditaksir 120 Hz; periksa varian. |
| A332 | Vivo | V27 256GB | 120 | Seri vivo X/iQOO Z atau tier harga atas ditaksir 120 Hz; periksa varian. |
| A339 | Vivo | Y100 128GB | 120 | Seri vivo X/iQOO Z atau tier harga atas ditaksir 120 Hz; periksa varian. |
| A340 | Vivo | Y100 256GB | 120 | Seri vivo X/iQOO Z atau tier harga atas ditaksir 120 Hz; periksa varian. |
| A341 | Vivo | T2 Series 128GB | 120 | Seri vivo X/iQOO Z atau tier harga atas ditaksir 120 Hz; periksa varian. |
| A342 | Vivo | T2 Series 256GB | 120 | Seri vivo X/iQOO Z atau tier harga atas ditaksir 120 Hz; periksa varian. |
| A343 | Vivo | V23 5G 128GB | 120 | Seri vivo X/iQOO Z atau tier harga atas ditaksir 120 Hz; periksa varian. |
| A344 | Vivo | V23 5G 256GB | 120 | Seri vivo X/iQOO Z atau tier harga atas ditaksir 120 Hz; periksa varian. |
| A347 | Vivo | Y21 128GB | 90 | Seri vivo X/iQOO Z atau tier harga atas ditaksir 120 Hz; periksa varian. |
| A348 | Vivo | Y21 64GB | 90 | Seri vivo X/iQOO Z atau tier harga atas ditaksir 120 Hz; periksa varian. |
| A349 | Vivo | Pad 128GB | 120 | Seri vivo X/iQOO Z atau tier harga atas ditaksir 120 Hz; periksa varian. |
| A350 | Vivo | Pad 2 256GB | 120 | Seri vivo X/iQOO Z atau tier harga atas ditaksir 120 Hz; periksa varian. |
| A351 | Vivo | Pad Air 128GB | 120 | Seri vivo X/iQOO Z atau tier harga atas ditaksir 120 Hz; periksa varian. |
| A352 | Vivo | Pad 3 128GB | 120 | Seri vivo X/iQOO Z atau tier harga atas ditaksir 120 Hz; periksa varian. |
| A355 | iQOO | Pad 128GB | 120 | Seri vivo X/iQOO Z atau tier harga atas ditaksir 120 Hz; periksa varian. |
| A356 | iQOO | Pad 2 256GB | 120 | Seri vivo X/iQOO Z atau tier harga atas ditaksir 120 Hz; periksa varian. |
| A362 | Oppo | Reno13 F 4G 256GB | 90 | OPPO Find/Reno ditaksir 120 Hz; seri A mengikuti tier harga. |
| A363 | Oppo | Reno13 F 256GB | 90 | OPPO Find/Reno ditaksir 120 Hz; seri A mengikuti tier harga. |
| A364 | Oppo | Reno13 Pro 512GB | 90 | OPPO Find/Reno ditaksir 120 Hz; seri A mengikuti tier harga. |
| A365 | Oppo | Reno13 256GB | 90 | OPPO Find/Reno ditaksir 120 Hz; seri A mengikuti tier harga. |
| A366 | Oppo | Reno12 F 4G 256GB | 90 | OPPO Find/Reno ditaksir 120 Hz; seri A mengikuti tier harga. |
| A367 | Oppo | Reno12 F 256GB | 90 | OPPO Find/Reno ditaksir 120 Hz; seri A mengikuti tier harga. |
| A368 | Oppo | Reno12 Pro 512GB | 90 | OPPO Find/Reno ditaksir 120 Hz; seri A mengikuti tier harga. |
| A369 | Oppo | Reno12 256GB | 90 | OPPO Find/Reno ditaksir 120 Hz; seri A mengikuti tier harga. |
| A370 | Oppo | Reno11 F 256GB | 90 | OPPO Find/Reno ditaksir 120 Hz; seri A mengikuti tier harga. |
| A371 | Oppo | Reno11 Pro 512GB | 90 | OPPO Find/Reno ditaksir 120 Hz; seri A mengikuti tier harga. |
| A372 | Oppo | A5 Pro 256GB | 90 | OPPO Find/Reno ditaksir 120 Hz; seri A mengikuti tier harga. |
| A373 | Oppo | A5 Pro 512GB | 90 | OPPO Find/Reno ditaksir 120 Hz; seri A mengikuti tier harga. |
| A374 | Oppo | A80 256GB | 90 | OPPO Find/Reno ditaksir 120 Hz; seri A mengikuti tier harga. |
| A375 | Oppo | A3 4G 128GB | 90 | OPPO Find/Reno ditaksir 120 Hz; seri A mengikuti tier harga. |
| A376 | Oppo | A3x 4G 128GB | 90 | OPPO Find/Reno ditaksir 120 Hz; seri A mengikuti tier harga. |
| A377 | Oppo | A3x 4G 256GB | 90 | OPPO Find/Reno ditaksir 120 Hz; seri A mengikuti tier harga. |
| A378 | Oppo | A3 128GB | 90 | OPPO Find/Reno ditaksir 120 Hz; seri A mengikuti tier harga. |
| A379 | Oppo | A3x 128GB | 90 | OPPO Find/Reno ditaksir 120 Hz; seri A mengikuti tier harga. |
| A380 | Oppo | A3x 256GB | 90 | OPPO Find/Reno ditaksir 120 Hz; seri A mengikuti tier harga. |
| A381 | Oppo | A60 128GB | 90 | OPPO Find/Reno ditaksir 120 Hz; seri A mengikuti tier harga. |
| A382 | Oppo | A60 256GB | 90 | OPPO Find/Reno ditaksir 120 Hz; seri A mengikuti tier harga. |
| A383 | Oppo | K12 Plus 256GB | 90 | OPPO Find/Reno ditaksir 120 Hz; seri A mengikuti tier harga. |
| A384 | Oppo | K12 Plus 512GB | 90 | OPPO Find/Reno ditaksir 120 Hz; seri A mengikuti tier harga. |
| A385 | Oppo | F27 128GB | 90 | OPPO Find/Reno ditaksir 120 Hz; seri A mengikuti tier harga. |
| A386 | Oppo | F27 256GB | 90 | OPPO Find/Reno ditaksir 120 Hz; seri A mengikuti tier harga. |
| A387 | Oppo | F27 Pro+ 256GB | 90 | OPPO Find/Reno ditaksir 120 Hz; seri A mengikuti tier harga. |
| A388 | Oppo | F27 Pro+ 512GB | 90 | OPPO Find/Reno ditaksir 120 Hz; seri A mengikuti tier harga. |
| A389 | Oppo | F25 Pro 128GB | 90 | OPPO Find/Reno ditaksir 120 Hz; seri A mengikuti tier harga. |
| A390 | Oppo | F25 Pro 256GB | 90 | OPPO Find/Reno ditaksir 120 Hz; seri A mengikuti tier harga. |
| A391 | Oppo | Pad 3 128GB | 90 | OPPO Find/Reno ditaksir 120 Hz; seri A mengikuti tier harga. |
| A392 | Oppo | Pad 3 256GB | 90 | OPPO Find/Reno ditaksir 120 Hz; seri A mengikuti tier harga. |
| A393 | Oppo | Pad 3 Pro 256GB | 90 | OPPO Find/Reno ditaksir 120 Hz; seri A mengikuti tier harga. |
| A394 | Oppo | Pad 3 Pro 512GB | 90 | OPPO Find/Reno ditaksir 120 Hz; seri A mengikuti tier harga. |
| A395 | Oppo | Pad Neo 128GB | 90 | OPPO Find/Reno ditaksir 120 Hz; seri A mengikuti tier harga. |
| A396 | Oppo | Pad Neo 256GB | 90 | OPPO Find/Reno ditaksir 120 Hz; seri A mengikuti tier harga. |
| A411 | Oppo | Reno10 5G 128GB | 90 | OPPO Find/Reno ditaksir 120 Hz; seri A mengikuti tier harga. |
| A412 | Oppo | Reno10 5G 256GB | 90 | OPPO Find/Reno ditaksir 120 Hz; seri A mengikuti tier harga. |
| A413 | Oppo | Reno10 Pro 5G 256GB | 90 | OPPO Find/Reno ditaksir 120 Hz; seri A mengikuti tier harga. |
| A414 | Oppo | Reno10 Pro+ 5G 256GB | 90 | OPPO Find/Reno ditaksir 120 Hz; seri A mengikuti tier harga. |
| A415 | Oppo | Reno9 5G 128GB | 90 | OPPO Find/Reno ditaksir 120 Hz; seri A mengikuti tier harga. |
| A416 | Oppo | Reno9 5G 256GB | 90 | OPPO Find/Reno ditaksir 120 Hz; seri A mengikuti tier harga. |
| A417 | Oppo | Reno9 Pro 5G 256GB | 90 | OPPO Find/Reno ditaksir 120 Hz; seri A mengikuti tier harga. |
| A418 | Oppo | Reno9 Pro+ 5G 256GB | 90 | OPPO Find/Reno ditaksir 120 Hz; seri A mengikuti tier harga. |
| A419 | Oppo | Reno8 5G 128GB | 90 | OPPO Find/Reno ditaksir 120 Hz; seri A mengikuti tier harga. |
| A420 | Oppo | Reno8 5G 256GB | 90 | OPPO Find/Reno ditaksir 120 Hz; seri A mengikuti tier harga. |
| A421 | Oppo | Reno8 Pro 5G 256GB | 90 | OPPO Find/Reno ditaksir 120 Hz; seri A mengikuti tier harga. |
| A422 | Oppo | Reno8 Pro+ 5G 256GB | 90 | OPPO Find/Reno ditaksir 120 Hz; seri A mengikuti tier harga. |
| A423 | Oppo | Reno7 5G 128GB | 90 | OPPO Find/Reno ditaksir 120 Hz; seri A mengikuti tier harga. |
| A424 | Oppo | Reno7 5G 256GB | 90 | OPPO Find/Reno ditaksir 120 Hz; seri A mengikuti tier harga. |
| A425 | Oppo | Reno7 Pro 5G 256GB | 90 | OPPO Find/Reno ditaksir 120 Hz; seri A mengikuti tier harga. |
| A426 | Oppo | Reno6 5G 128GB | 90 | OPPO Find/Reno ditaksir 120 Hz; seri A mengikuti tier harga. |
| A427 | Oppo | Reno6 5G 256GB | 90 | OPPO Find/Reno ditaksir 120 Hz; seri A mengikuti tier harga. |
| A428 | Oppo | Reno6 Pro 5G 128GB | 90 | OPPO Find/Reno ditaksir 120 Hz; seri A mengikuti tier harga. |
| A429 | Oppo | Reno6 Pro 5G 256GB | 90 | OPPO Find/Reno ditaksir 120 Hz; seri A mengikuti tier harga. |
| A430 | Oppo | Reno6 Pro+ 5G 256GB | 90 | OPPO Find/Reno ditaksir 120 Hz; seri A mengikuti tier harga. |
| A431 | Oppo | Reno5 5G 128GB | 90 | OPPO Find/Reno ditaksir 120 Hz; seri A mengikuti tier harga. |
| A432 | Oppo | Reno5 5G 256GB | 90 | OPPO Find/Reno ditaksir 120 Hz; seri A mengikuti tier harga. |
| A433 | Oppo | Reno5 Pro 5G 128GB | 90 | OPPO Find/Reno ditaksir 120 Hz; seri A mengikuti tier harga. |
| A434 | Oppo | Reno5 Pro 5G 256GB | 90 | OPPO Find/Reno ditaksir 120 Hz; seri A mengikuti tier harga. |
| A435 | Oppo | Reno5 Pro+ 5G 256GB | 90 | OPPO Find/Reno ditaksir 120 Hz; seri A mengikuti tier harga. |
| A436 | Oppo | Reno4 5G 128GB | 90 | OPPO Find/Reno ditaksir 120 Hz; seri A mengikuti tier harga. |
| A437 | Oppo | Reno4 5G 256GB | 90 | OPPO Find/Reno ditaksir 120 Hz; seri A mengikuti tier harga. |
| A438 | Oppo | Reno4 Pro 5G 256GB | 90 | OPPO Find/Reno ditaksir 120 Hz; seri A mengikuti tier harga. |
| A442 | Oppo | A59 5G 128GB | 90 | OPPO Find/Reno ditaksir 120 Hz; seri A mengikuti tier harga. |
| A443 | Oppo | A59 5G 256GB | 90 | OPPO Find/Reno ditaksir 120 Hz; seri A mengikuti tier harga. |
| A444 | Oppo | A58 5G 256GB | 90 | OPPO Find/Reno ditaksir 120 Hz; seri A mengikuti tier harga. |
| A445 | Oppo | A57 5G 128GB | 90 | OPPO Find/Reno ditaksir 120 Hz; seri A mengikuti tier harga. |
| A446 | Oppo | A56 5G 128GB | 90 | OPPO Find/Reno ditaksir 120 Hz; seri A mengikuti tier harga. |
| A447 | Oppo | A55 5G 128GB | 90 | OPPO Find/Reno ditaksir 120 Hz; seri A mengikuti tier harga. |
| A448 | Oppo | A54 5G 128GB | 90 | OPPO Find/Reno ditaksir 120 Hz; seri A mengikuti tier harga. |
| A449 | Oppo | A53 5G 128GB | 90 | OPPO Find/Reno ditaksir 120 Hz; seri A mengikuti tier harga. |
| A450 | Oppo | A52 5G 128GB | 90 | OPPO Find/Reno ditaksir 120 Hz; seri A mengikuti tier harga. |
| A451 | Oppo | A51 5G 128GB | 90 | OPPO Find/Reno ditaksir 120 Hz; seri A mengikuti tier harga. |
| A452 | Oppo | A50 5G 128GB | 90 | OPPO Find/Reno ditaksir 120 Hz; seri A mengikuti tier harga. |
| A453 | Oppo | A49 5G 128GB | 60 | OPPO Find/Reno ditaksir 120 Hz; seri A mengikuti tier harga. |
| A454 | Oppo | A40 128GB | 90 | OPPO Find/Reno ditaksir 120 Hz; seri A mengikuti tier harga. |
| A455 | Oppo | A40 256GB | 90 | OPPO Find/Reno ditaksir 120 Hz; seri A mengikuti tier harga. |
| A456 | Oppo | K11x 128GB | 90 | OPPO Find/Reno ditaksir 120 Hz; seri A mengikuti tier harga. |
| A457 | Oppo | K11x 256GB | 90 | OPPO Find/Reno ditaksir 120 Hz; seri A mengikuti tier harga. |
| A458 | Oppo | K10x 128GB | 90 | OPPO Find/Reno ditaksir 120 Hz; seri A mengikuti tier harga. |
| A459 | Oppo | K10x 256GB | 90 | OPPO Find/Reno ditaksir 120 Hz; seri A mengikuti tier harga. |
| A460 | Oppo | K10 5G 128GB | 90 | OPPO Find/Reno ditaksir 120 Hz; seri A mengikuti tier harga. |
| A461 | Oppo | K9x 128GB | 90 | OPPO Find/Reno ditaksir 120 Hz; seri A mengikuti tier harga. |
| A462 | Oppo | K9x 256GB | 90 | OPPO Find/Reno ditaksir 120 Hz; seri A mengikuti tier harga. |
| A463 | Oppo | K9 Pro 5G 128GB | 90 | OPPO Find/Reno ditaksir 120 Hz; seri A mengikuti tier harga. |
| A464 | Oppo | K9 Pro 5G 256GB | 90 | OPPO Find/Reno ditaksir 120 Hz; seri A mengikuti tier harga. |
| A465 | Oppo | K9 5G 128GB | 90 | OPPO Find/Reno ditaksir 120 Hz; seri A mengikuti tier harga. |
| A466 | Oppo | K9 5G 256GB | 90 | OPPO Find/Reno ditaksir 120 Hz; seri A mengikuti tier harga. |
| A467 | Oppo | K7x 128GB | 90 | OPPO Find/Reno ditaksir 120 Hz; seri A mengikuti tier harga. |
| A468 | Oppo | K7 5G 128GB | 90 | OPPO Find/Reno ditaksir 120 Hz; seri A mengikuti tier harga. |
| A469 | Oppo | K7 5G 256GB | 90 | OPPO Find/Reno ditaksir 120 Hz; seri A mengikuti tier harga. |
| A470 | Oppo | K11 128GB | 90 | OPPO Find/Reno ditaksir 120 Hz; seri A mengikuti tier harga. |
| A471 | Oppo | K11 256GB | 90 | OPPO Find/Reno ditaksir 120 Hz; seri A mengikuti tier harga. |
| A472 | Oppo | K10 5G 256GB | 90 | OPPO Find/Reno ditaksir 120 Hz; seri A mengikuti tier harga. |
| A484 | Realme | 14x 5G 128GB | 120 | realme C/angka mengikuti tier harga; verifikasi varian. |
| A485 | Realme | 14x 5G 256GB | 120 | realme C/angka mengikuti tier harga; verifikasi varian. |
| A486 | Realme | 13+ 5G 128GB | 120 | realme C/angka mengikuti tier harga; verifikasi varian. |
| A487 | Realme | 13+ 5G 256GB | 120 | realme C/angka mengikuti tier harga; verifikasi varian. |
| A488 | Realme | 13 5G 128GB | 90 | realme C/angka mengikuti tier harga; verifikasi varian. |
| A489 | Realme | 13 5G 256GB | 90 | realme C/angka mengikuti tier harga; verifikasi varian. |
| A494 | Realme | P1 Speed 5G 128GB | 120 | realme C/angka mengikuti tier harga; verifikasi varian. |
| A495 | Realme | P1 Speed 5G 256GB | 120 | realme C/angka mengikuti tier harga; verifikasi varian. |
| A498 | Realme | P1 5G 128GB | 90 | realme C/angka mengikuti tier harga; verifikasi varian. |
| A499 | Realme | P1 5G 256GB | 90 | realme C/angka mengikuti tier harga; verifikasi varian. |
| A502 | Realme | Narzo 70 Turbo 5G 128GB | 90 | realme C/angka mengikuti tier harga; verifikasi varian. |
| A503 | Realme | Narzo 70 Turbo 5G 256GB | 120 | realme C/angka mengikuti tier harga; verifikasi varian. |
| A504 | Realme | Narzo N61 128GB | 90 | realme C/angka mengikuti tier harga; verifikasi varian. |
| A505 | Realme | Narzo N63 128GB | 90 | realme C/angka mengikuti tier harga; verifikasi varian. |
| A506 | Realme | Narzo N65 5G 128GB | 90 | realme C/angka mengikuti tier harga; verifikasi varian. |
| A507 | Realme | Narzo 70 5G 128GB | 90 | realme C/angka mengikuti tier harga; verifikasi varian. |
| A508 | Realme | C75 128GB | 90 | realme C/angka mengikuti tier harga; verifikasi varian. |
| A509 | Realme | C75 256GB | 90 | realme C/angka mengikuti tier harga; verifikasi varian. |
| A510 | Realme | C61 128GB | 90 | realme C/angka mengikuti tier harga; verifikasi varian. |
| A511 | Realme | C67 128GB | 90 | realme C/angka mengikuti tier harga; verifikasi varian. |
| A512 | Realme | C67 256GB | 90 | realme C/angka mengikuti tier harga; verifikasi varian. |
| A513 | Realme | C65 128GB | 90 | realme C/angka mengikuti tier harga; verifikasi varian. |
| A514 | Realme | C65 256GB | 90 | realme C/angka mengikuti tier harga; verifikasi varian. |
| A515 | Realme | C63 128GB | 90 | realme C/angka mengikuti tier harga; verifikasi varian. |
| A516 | Realme | C55 128GB | 90 | realme C/angka mengikuti tier harga; verifikasi varian. |
| A517 | Realme | C55 256GB | 90 | realme C/angka mengikuti tier harga; verifikasi varian. |
| A518 | Realme | Note 60x 128GB | 90 | realme C/angka mengikuti tier harga; verifikasi varian. |
| A519 | Realme | Note 60 128GB | 90 | realme C/angka mengikuti tier harga; verifikasi varian. |
| A520 | Realme | Note 60 256GB | 90 | realme C/angka mengikuti tier harga; verifikasi varian. |
| A521 | Realme | Note 50 128GB | 90 | realme C/angka mengikuti tier harga; verifikasi varian. |
| A523 | Realme | Neo 7 128GB | 120 | realme C/angka mengikuti tier harga; verifikasi varian. |
| A524 | Realme | Neo 7 256GB | 120 | realme C/angka mengikuti tier harga; verifikasi varian. |
| A526 | Realme | Pad 64GB | 90 | realme C/angka mengikuti tier harga; verifikasi varian. |
| A527 | Realme | Pad 128GB | 90 | realme C/angka mengikuti tier harga; verifikasi varian. |
| A528 | Realme | Pad 2 128GB | 120 | realme C/angka mengikuti tier harga; verifikasi varian. |
| A529 | Realme | Pad 2 256GB | 120 | realme C/angka mengikuti tier harga; verifikasi varian. |
| A530 | Realme | Pad 2 Lite 64GB | 90 | realme C/angka mengikuti tier harga; verifikasi varian. |
| A531 | Realme | Pad 2 Lite 128GB | 90 | realme C/angka mengikuti tier harga; verifikasi varian. |
| A532 | Realme | Pad X 64GB | 120 | realme C/angka mengikuti tier harga; verifikasi varian. |
| A533 | Realme | Pad X 128GB | 120 | realme C/angka mengikuti tier harga; verifikasi varian. |
| A534 | Realme | Pad Mini 32GB | 90 | realme C/angka mengikuti tier harga; verifikasi varian. |
| A535 | Realme | Pad Mini 64GB | 90 | realme C/angka mengikuti tier harga; verifikasi varian. |
| A536 | Realme | Pad Slim 64GB | 90 | realme C/angka mengikuti tier harga; verifikasi varian. |
| A537 | Realme | Pad Slim 128GB | 90 | realme C/angka mengikuti tier harga; verifikasi varian. |
| A538 | Realme | TechLife Pad Neo 64GB | 90 | realme C/angka mengikuti tier harga; verifikasi varian. |
| A539 | Realme | TechLife Pad Neo 128GB | 90 | realme C/angka mengikuti tier harga; verifikasi varian. |
| A564 | Lenovo | Legion Y70 128GB | 120 | Pola seri tidak jelas; nilai umum diperkirakan dari tier harga dan tahun. |
| A565 | Lenovo | Legion Y70 256GB | 120 | Pola seri tidak jelas; nilai umum diperkirakan dari tier harga dan tahun. |
| A566 | Lenovo | Legion Y70 512GB | 120 | Pola seri tidak jelas; nilai umum diperkirakan dari tier harga dan tahun. |
| A567 | Lenovo | K14 Plus 64GB | 90 | Pola seri tidak jelas; nilai umum diperkirakan dari tier harga dan tahun. |
| A568 | Lenovo | K14 Plus 128GB | 90 | Pola seri tidak jelas; nilai umum diperkirakan dari tier harga dan tahun. |
| A569 | Lenovo | K13 Pro 128GB | 90 | Pola seri tidak jelas; nilai umum diperkirakan dari tier harga dan tahun. |
| A570 | Lenovo | K13 32GB | 90 | Pola seri tidak jelas; nilai umum diperkirakan dari tier harga dan tahun. |
| A571 | Lenovo | K13 Note 64GB | 90 | Pola seri tidak jelas; nilai umum diperkirakan dari tier harga dan tahun. |
| A585 | Motorola | G84 5G 128GB | 120 | Moto G mengikuti tier harga; verifikasi varian. |
| A586 | Motorola | G84 5G 256GB | 120 | Moto G mengikuti tier harga; verifikasi varian. |
| A587 | Motorola | Moto G Stylus 64GB | 90 | Moto G mengikuti tier harga; verifikasi varian. |
| A588 | Motorola | Moto G Stylus 128GB | 120 | Moto G mengikuti tier harga; verifikasi varian. |
| A589 | Motorola | One Vision 3 128GB | 120 | Moto G mengikuti tier harga; verifikasi varian. |
| A590 | Motorola | One Vision 3 256GB | 120 | Moto G mengikuti tier harga; verifikasi varian. |
| A593 | Motorola | Moto E40 Plus 64GB | 90 | Moto G mengikuti tier harga; verifikasi varian. |
| A594 | Motorola | Moto E40 Plus 128GB | 90 | Moto G mengikuti tier harga; verifikasi varian. |
| A595 | Motorola | Moto G Power 64GB | 120 | Moto G mengikuti tier harga; verifikasi varian. |
| A596 | Motorola | Moto G Power 128GB | 120 | Moto G mengikuti tier harga; verifikasi varian. |
| A597 | Motorola | Moto G Play 32GB | 90 | Moto G mengikuti tier harga; verifikasi varian. |
| A598 | Motorola | Moto G Play 64GB | 90 | Moto G mengikuti tier harga; verifikasi varian. |
| A599 | Motorola | Moto G75 5G 128GB | 120 | Moto G mengikuti tier harga; verifikasi varian. |
| A600 | Motorola | Moto G75 5G 256GB | 120 | Moto G mengikuti tier harga; verifikasi varian. |
| A601 | Motorola | Moto S50 128GB | 120 | Moto G mengikuti tier harga; verifikasi varian. |
| A602 | Motorola | Moto S50 256GB | 120 | Moto G mengikuti tier harga; verifikasi varian. |
| A605 | Motorola | Moto G55 128GB | 120 | Moto G mengikuti tier harga; verifikasi varian. |
| A606 | Motorola | Moto G55 256GB | 120 | Moto G mengikuti tier harga; verifikasi varian. |
| A607 | Motorola | Moto G35 128GB | 90 | Moto G mengikuti tier harga; verifikasi varian. |
| A608 | Motorola | Moto G35 256GB | 120 | Moto G mengikuti tier harga; verifikasi varian. |
| A609 | Motorola | Moto G45 128GB | 120 | Moto G mengikuti tier harga; verifikasi varian. |
| A610 | Motorola | Moto G45 256GB | 120 | Moto G mengikuti tier harga; verifikasi varian. |
| A615 | Motorola | Moto G85 128GB | 120 | Moto G mengikuti tier harga; verifikasi varian. |
| A616 | Motorola | Moto G85 256GB | 120 | Moto G mengikuti tier harga; verifikasi varian. |
| A617 | Motorola | S50 Neo 256GB | 120 | Moto G mengikuti tier harga; verifikasi varian. |
| A618 | Motorola | S50 Neo 512GB | 120 | Moto G mengikuti tier harga; verifikasi varian. |
| A619 | Motorola | Moto E14 64GB | 90 | Moto G mengikuti tier harga; verifikasi varian. |
| A620 | Motorola | Moto E14 128GB | 90 | Moto G mengikuti tier harga; verifikasi varian. |
| A623 | Motorola | Moto X50 Ultra 512GB | 120 | Moto G mengikuti tier harga; verifikasi varian. |
| A624 | Motorola | Moto G Stylus 5G 256GB | 120 | Moto G mengikuti tier harga; verifikasi varian. |
| A625 | Motorola | Moto G Stylus 5G 512GB | 120 | Moto G mengikuti tier harga; verifikasi varian. |
| A631 | Motorola | Moto G82 5G 128GB | 120 | Moto G mengikuti tier harga; verifikasi varian. |
| A632 | Motorola | Moto G82 5G 256GB | 120 | Moto G mengikuti tier harga; verifikasi varian. |
| A633 | Motorola | Moto G62 5G 128GB | 120 | Moto G mengikuti tier harga; verifikasi varian. |
| A634 | Motorola | Moto G62 5G 256GB | 120 | Moto G mengikuti tier harga; verifikasi varian. |
| A635 | Motorola | Moto G42 128GB | 120 | Moto G mengikuti tier harga; verifikasi varian. |
| A636 | Motorola | Moto G32 128GB | 120 | Moto G mengikuti tier harga; verifikasi varian. |
| A637 | Motorola | Moto E32s 64GB | 90 | Moto G mengikuti tier harga; verifikasi varian. |
| A638 | Motorola | Moto E22i 32GB | 90 | Moto G mengikuti tier harga; verifikasi varian. |
| A639 | Motorola | Moto E22 64GB | 90 | Moto G mengikuti tier harga; verifikasi varian. |
| A640 | Motorola | Moto G22 64GB | 120 | Moto G mengikuti tier harga; verifikasi varian. |
| A641 | Huawei | P50 | 90 | Seri flagship/Honor angka terbaru ditaksir 120 Hz; periksa varian regional. |
| A643 | Huawei | P50 Pocket | 90 | Seri flagship/Honor angka terbaru ditaksir 120 Hz; periksa varian regional. |
| A646 | Huawei | Nova 9 | 90 | Seri flagship/Honor angka terbaru ditaksir 120 Hz; periksa varian regional. |
| A648 | Huawei | P50E | 90 | Seri flagship/Honor angka terbaru ditaksir 120 Hz; periksa varian regional. |
| A652 | Huawei | Nova 10 | 90 | Seri flagship/Honor angka terbaru ditaksir 120 Hz; periksa varian regional. |
| A654 | Huawei | Nova 10 SE | 90 | Seri flagship/Honor angka terbaru ditaksir 120 Hz; periksa varian regional. |
| A655 | Huawei | P60 | 90 | Seri flagship/Honor angka terbaru ditaksir 120 Hz; periksa varian regional. |
| A657 | Huawei | P60 Art | 90 | Seri flagship/Honor angka terbaru ditaksir 120 Hz; periksa varian regional. |
| A662 | Huawei | Nova 11 | 90 | Seri flagship/Honor angka terbaru ditaksir 120 Hz; periksa varian regional. |
| A673 | Huawei | Nova 12 | 90 | Seri flagship/Honor angka terbaru ditaksir 120 Hz; periksa varian regional. |
| A677 | Huawei | Nova 13 256GB | 90 | Seri flagship/Honor angka terbaru ditaksir 120 Hz; periksa varian regional. |
| A678 | Huawei | Nova 13 512GB | 90 | Seri flagship/Honor angka terbaru ditaksir 120 Hz; periksa varian regional. |
| A681 | Nokia | G42 5G 128GB | 90 | Pola seri tidak jelas; nilai umum diperkirakan dari tier harga dan tahun. |
| A682 | Nokia | G20 64GB | 90 | Pola seri tidak jelas; nilai umum diperkirakan dari tier harga dan tahun. |
| A683 | Nokia | G20 128GB | 90 | Pola seri tidak jelas; nilai umum diperkirakan dari tier harga dan tahun. |
| A684 | Nokia | C32 64GB | 90 | Pola seri tidak jelas; nilai umum diperkirakan dari tier harga dan tahun. |
| A685 | Nokia | C32 128GB | 90 | Pola seri tidak jelas; nilai umum diperkirakan dari tier harga dan tahun. |
| A686 | Nokia | G21 64GB | 90 | Pola seri tidak jelas; nilai umum diperkirakan dari tier harga dan tahun. |
| A687 | Nokia | G21 128GB | 90 | Pola seri tidak jelas; nilai umum diperkirakan dari tier harga dan tahun. |
| A688 | Nokia | C22 64GB | 60 | Pola seri tidak jelas; nilai umum diperkirakan dari tier harga dan tahun. |
| A689 | Nokia | C22 128GB | 90 | Pola seri tidak jelas; nilai umum diperkirakan dari tier harga dan tahun. |
| A690 | Nokia | G400 128GB | 90 | Pola seri tidak jelas; nilai umum diperkirakan dari tier harga dan tahun. |
| A691 | Sony | Xperia 1 IV 256GB | 120 | Pola seri tidak jelas; nilai umum diperkirakan dari tier harga dan tahun. |
| A692 | Sony | Xperia 5 IV 128GB | 120 | Pola seri tidak jelas; nilai umum diperkirakan dari tier harga dan tahun. |
| A693 | Sony | Xperia 10 IV 128GB | 120 | Pola seri tidak jelas; nilai umum diperkirakan dari tier harga dan tahun. |
| A694 | Sony | Xperia 1 V 256GB | 120 | Pola seri tidak jelas; nilai umum diperkirakan dari tier harga dan tahun. |
| A695 | Sony | Xperia 5 V 128GB | 120 | Pola seri tidak jelas; nilai umum diperkirakan dari tier harga dan tahun. |
| A696 | Sony | Xperia 10 V 128GB | 120 | Pola seri tidak jelas; nilai umum diperkirakan dari tier harga dan tahun. |
| A697 | Sony | Xperia 1 VI 256GB | 120 | Pola seri tidak jelas; nilai umum diperkirakan dari tier harga dan tahun. |
| A698 | Sony | Xperia 5 VI 128GB | 120 | Pola seri tidak jelas; nilai umum diperkirakan dari tier harga dan tahun. |
| A699 | Sony | Xperia 10 VI 128GB | 120 | Pola seri tidak jelas; nilai umum diperkirakan dari tier harga dan tahun. |
| A700 | Nokia | T21 | 120 | Pola seri tidak jelas; nilai umum diperkirakan dari tier harga dan tahun. |
| A724 | Tecno | Spark Go 1S 64GB | 90 | TECNO Phantom/Camon/Spark ditaksir menurut seri dan tier harga. |
| A725 | Tecno | Megapad 11 256GB | 90 | TECNO Phantom/Camon/Spark ditaksir menurut seri dan tier harga. |
| A726 | Tecno | Pop 9 4G 64GB | 90 | TECNO Phantom/Camon/Spark ditaksir menurut seri dan tier harga. |
| A727 | Tecno | Megapad 128GB | 90 | TECNO Phantom/Camon/Spark ditaksir menurut seri dan tier harga. |
| A728 | Tecno | Camon 30S 256GB | 120 | TECNO Phantom/Camon/Spark ditaksir menurut seri dan tier harga. |
| A729 | Tecno | Spark 30C 5G 128GB | 90 | TECNO Phantom/Camon/Spark ditaksir menurut seri dan tier harga. |
| A730 | Tecno | Spark 30 5G 128GB | 90 | TECNO Phantom/Camon/Spark ditaksir menurut seri dan tier harga. |
| A731 | Tecno | Pop 9 64GB | 90 | TECNO Phantom/Camon/Spark ditaksir menurut seri dan tier harga. |
| A732 | Tecno | Spark 30 Pro 256GB | 90 | TECNO Phantom/Camon/Spark ditaksir menurut seri dan tier harga. |
| A733 | Tecno | Spark 30 128GB | 90 | TECNO Phantom/Camon/Spark ditaksir menurut seri dan tier harga. |
| A736 | Tecno | Pova 6 Neo 5G 256GB | 90 | TECNO Phantom/Camon/Spark ditaksir menurut seri dan tier harga. |
| A737 | Tecno | Spark 30C 128GB | 90 | TECNO Phantom/Camon/Spark ditaksir menurut seri dan tier harga. |
| A738 | Tecno | Spark Go 1 64GB | 60 | TECNO Phantom/Camon/Spark ditaksir menurut seri dan tier harga. |
| A739 | Tecno | Camon 30S Pro 512GB | 120 | TECNO Phantom/Camon/Spark ditaksir menurut seri dan tier harga. |
| A740 | Tecno | Spark 20P 128GB | 90 | TECNO Phantom/Camon/Spark ditaksir menurut seri dan tier harga. |
| A741 | Tecno | Spark 20 Pro 5G 256GB | 90 | TECNO Phantom/Camon/Spark ditaksir menurut seri dan tier harga. |
| A742 | Tecno | Pova 6 Neo 256GB | 90 | TECNO Phantom/Camon/Spark ditaksir menurut seri dan tier harga. |
| A743 | Tecno | Camon 30 Premier 512GB | 120 | TECNO Phantom/Camon/Spark ditaksir menurut seri dan tier harga. |
| A744 | Tecno | Camon 30 Pro 512GB | 120 | TECNO Phantom/Camon/Spark ditaksir menurut seri dan tier harga. |
| A745 | Tecno | Camon 30 5G 256GB | 120 | TECNO Phantom/Camon/Spark ditaksir menurut seri dan tier harga. |
| A746 | Tecno | Camon 30 128GB | 120 | TECNO Phantom/Camon/Spark ditaksir menurut seri dan tier harga. |
| A747 | Tecno | Pova 6 Pro 512GB | 90 | TECNO Phantom/Camon/Spark ditaksir menurut seri dan tier harga. |
| A748 | Tecno | Spark 20 Pro+ 256GB | 90 | TECNO Phantom/Camon/Spark ditaksir menurut seri dan tier harga. |
| A749 | Tecno | Spark 20 Pro 128GB | 90 | TECNO Phantom/Camon/Spark ditaksir menurut seri dan tier harga. |
| A750 | Tecno | Spark 20 128GB | 90 | TECNO Phantom/Camon/Spark ditaksir menurut seri dan tier harga. |
| A751 | Tecno | Spark 20C 128GB | 90 | TECNO Phantom/Camon/Spark ditaksir menurut seri dan tier harga. |
| A752 | Tecno | Spark Go 2024 64GB | 60 | TECNO Phantom/Camon/Spark ditaksir menurut seri dan tier harga. |
| A753 | Tecno | Pop 8 64GB | 90 | TECNO Phantom/Camon/Spark ditaksir menurut seri dan tier harga. |
| A754 | Tecno | Camon 20s Pro 5G 512GB | 120 | TECNO Phantom/Camon/Spark ditaksir menurut seri dan tier harga. |
| A755 | Tecno | Camon 20s Pro 256GB | 120 | TECNO Phantom/Camon/Spark ditaksir menurut seri dan tier harga. |
| A756 | Tecno | Camon 20s 256GB | 120 | TECNO Phantom/Camon/Spark ditaksir menurut seri dan tier harga. |
| A757 | Tecno | Camon 20 Premier 512GB | 120 | TECNO Phantom/Camon/Spark ditaksir menurut seri dan tier harga. |
| A758 | Tecno | Camon 20 Pro 5G 256GB | 120 | TECNO Phantom/Camon/Spark ditaksir menurut seri dan tier harga. |
| A759 | Tecno | Camon 20 Pro 128GB | 120 | TECNO Phantom/Camon/Spark ditaksir menurut seri dan tier harga. |
| A760 | Tecno | Camon 20 128GB | 120 | TECNO Phantom/Camon/Spark ditaksir menurut seri dan tier harga. |
| A761 | Tecno | Pova 5G 512GB | 90 | TECNO Phantom/Camon/Spark ditaksir menurut seri dan tier harga. |
| A762 | Tecno | Pova 5 256GB | 90 | TECNO Phantom/Camon/Spark ditaksir menurut seri dan tier harga. |
| A763 | Infinix | Xpad | 90 | Infinix GT/Note/Hot ditaksir menurut seri dan tier; varian berbeda perlu verifikasi. |
| A764 | Infinix | Xpad 5G | 90 | Infinix GT/Note/Hot ditaksir menurut seri dan tier; varian berbeda perlu verifikasi. |
| A765 | Infinix | Xpad Lite | 90 | Infinix GT/Note/Hot ditaksir menurut seri dan tier; varian berbeda perlu verifikasi. |
| A766 | Infinix | Xpad Pro | 90 | Infinix GT/Note/Hot ditaksir menurut seri dan tier; varian berbeda perlu verifikasi. |
| A767 | Infinix | Hot 50 | 90 | Infinix GT/Note/Hot ditaksir menurut seri dan tier; varian berbeda perlu verifikasi. |
| A768 | Infinix | Hot 50i | 90 | Infinix GT/Note/Hot ditaksir menurut seri dan tier; varian berbeda perlu verifikasi. |
| A769 | Infinix | Hot 50 5G | 90 | Infinix GT/Note/Hot ditaksir menurut seri dan tier; varian berbeda perlu verifikasi. |
| A770 | Infinix | Hot 50 Pro | 90 | Infinix GT/Note/Hot ditaksir menurut seri dan tier; varian berbeda perlu verifikasi. |
| A771 | Infinix | Hot 50 Pro+ | 90 | Infinix GT/Note/Hot ditaksir menurut seri dan tier; varian berbeda perlu verifikasi. |
| A773 | Infinix | Note 40X 5G | 120 | Infinix GT/Note/Hot ditaksir menurut seri dan tier; varian berbeda perlu verifikasi. |
| A774 | Infinix | Note 40S | 120 | Infinix GT/Note/Hot ditaksir menurut seri dan tier; varian berbeda perlu verifikasi. |
| A775 | Infinix | Note 40 5G | 120 | Infinix GT/Note/Hot ditaksir menurut seri dan tier; varian berbeda perlu verifikasi. |
| A776 | Infinix | Note 40 Pro 5G | 120 | Infinix GT/Note/Hot ditaksir menurut seri dan tier; varian berbeda perlu verifikasi. |
| A777 | Infinix | Note 40 Racing Edition | 120 | Infinix GT/Note/Hot ditaksir menurut seri dan tier; varian berbeda perlu verifikasi. |
| A778 | Infinix | Hot 40 | 90 | Infinix GT/Note/Hot ditaksir menurut seri dan tier; varian berbeda perlu verifikasi. |
| A779 | Infinix | Hot 40i | 90 | Infinix GT/Note/Hot ditaksir menurut seri dan tier; varian berbeda perlu verifikasi. |
| A780 | Infinix | Hot 40 Pro | 90 | Infinix GT/Note/Hot ditaksir menurut seri dan tier; varian berbeda perlu verifikasi. |
| A781 | Infinix | Zero 40 | 90 | Infinix GT/Note/Hot ditaksir menurut seri dan tier; varian berbeda perlu verifikasi. |
| A782 | Infinix | Zero 40 5G | 90 | Infinix GT/Note/Hot ditaksir menurut seri dan tier; varian berbeda perlu verifikasi. |
| A783 | Infinix | Zero Flip | 90 | Infinix GT/Note/Hot ditaksir menurut seri dan tier; varian berbeda perlu verifikasi. |
| A784 | Infinix | Note 40 | 120 | Infinix GT/Note/Hot ditaksir menurut seri dan tier; varian berbeda perlu verifikasi. |
| A785 | Infinix | Note 40 Pro | 120 | Infinix GT/Note/Hot ditaksir menurut seri dan tier; varian berbeda perlu verifikasi. |
| A786 | Infinix | Hot 30 128GB | 90 | Infinix GT/Note/Hot ditaksir menurut seri dan tier; varian berbeda perlu verifikasi. |
| A787 | Infinix | Hot 30i 128GB | 90 | Infinix GT/Note/Hot ditaksir menurut seri dan tier; varian berbeda perlu verifikasi. |
| A788 | Infinix | Hot 30i NFC 128GB | 90 | Infinix GT/Note/Hot ditaksir menurut seri dan tier; varian berbeda perlu verifikasi. |
| A789 | Infinix | Hot 30 Play 128GB | 90 | Infinix GT/Note/Hot ditaksir menurut seri dan tier; varian berbeda perlu verifikasi. |
| A790 | Infinix | Hot 30 5G 128GB | 90 | Infinix GT/Note/Hot ditaksir menurut seri dan tier; varian berbeda perlu verifikasi. |
| A791 | Infinix | Zero 30 256GB | 90 | Infinix GT/Note/Hot ditaksir menurut seri dan tier; varian berbeda perlu verifikasi. |
| A792 | Infinix | Zero 30 5G 256GB | 90 | Infinix GT/Note/Hot ditaksir menurut seri dan tier; varian berbeda perlu verifikasi. |
| A794 | Infinix | Hot 12 128GB | 90 | Infinix GT/Note/Hot ditaksir menurut seri dan tier; varian berbeda perlu verifikasi. |
| A795 | Infinix | Hot 12 Play 128GB | 90 | Infinix GT/Note/Hot ditaksir menurut seri dan tier; varian berbeda perlu verifikasi. |
| A796 | Infinix | Hot 12 Pro 128GB | 90 | Infinix GT/Note/Hot ditaksir menurut seri dan tier; varian berbeda perlu verifikasi. |
| A797 | Infinix | Hot 12i 64GB | 90 | Infinix GT/Note/Hot ditaksir menurut seri dan tier; varian berbeda perlu verifikasi. |
| A798 | Infinix | Hot 20 128GB | 90 | Infinix GT/Note/Hot ditaksir menurut seri dan tier; varian berbeda perlu verifikasi. |
| A799 | Infinix | Hot 20 Play 128GB | 90 | Infinix GT/Note/Hot ditaksir menurut seri dan tier; varian berbeda perlu verifikasi. |
| A800 | Infinix | Hot 20s 128GB | 90 | Infinix GT/Note/Hot ditaksir menurut seri dan tier; varian berbeda perlu verifikasi. |
| A801 | Infinix | Hot 20 5G 128GB | 90 | Infinix GT/Note/Hot ditaksir menurut seri dan tier; varian berbeda perlu verifikasi. |
| A802 | Infinix | Hot 20i 64GB | 90 | Infinix GT/Note/Hot ditaksir menurut seri dan tier; varian berbeda perlu verifikasi. |
| A803 | Infinix | Hot 10T 128GB | 90 | Infinix GT/Note/Hot ditaksir menurut seri dan tier; varian berbeda perlu verifikasi. |
| A804 | Infinix | Hot 10S 128GB | 90 | Infinix GT/Note/Hot ditaksir menurut seri dan tier; varian berbeda perlu verifikasi. |
| A805 | Infinix | Hot 10S NFC 128GB | 90 | Infinix GT/Note/Hot ditaksir menurut seri dan tier; varian berbeda perlu verifikasi. |
| A806 | Infinix | Hot 10 Lite 64GB | 60 | Infinix GT/Note/Hot ditaksir menurut seri dan tier; varian berbeda perlu verifikasi. |
| A807 | Infinix | Hot 10 Play 64GB | 90 | Infinix GT/Note/Hot ditaksir menurut seri dan tier; varian berbeda perlu verifikasi. |
| A808 | Infinix | Hot 11 128GB | 90 | Infinix GT/Note/Hot ditaksir menurut seri dan tier; varian berbeda perlu verifikasi. |
| A809 | Infinix | Hot 11 Play 128GB | 90 | Infinix GT/Note/Hot ditaksir menurut seri dan tier; varian berbeda perlu verifikasi. |
| A810 | Infinix | Hot 11s 128GB | 90 | Infinix GT/Note/Hot ditaksir menurut seri dan tier; varian berbeda perlu verifikasi. |
| A811 | Infinix | Smart HD 32GB | 90 | Infinix GT/Note/Hot ditaksir menurut seri dan tier; varian berbeda perlu verifikasi. |
| A812 | Infinix | Note 8i 128GB | 120 | Infinix GT/Note/Hot ditaksir menurut seri dan tier; varian berbeda perlu verifikasi. |
| A813 | Infinix | Note 8 128GB | 120 | Infinix GT/Note/Hot ditaksir menurut seri dan tier; varian berbeda perlu verifikasi. |
| A814 | Infinix | Zero 8i 128GB | 90 | Infinix GT/Note/Hot ditaksir menurut seri dan tier; varian berbeda perlu verifikasi. |
| A815 | Infinix | Hot 10 128GB | 90 | Infinix GT/Note/Hot ditaksir menurut seri dan tier; varian berbeda perlu verifikasi. |
| A816 | Infinix | Zero 8 128GB | 90 | Infinix GT/Note/Hot ditaksir menurut seri dan tier; varian berbeda perlu verifikasi. |
| A817 | Infinix | Smart 5 64GB | 90 | Infinix GT/Note/Hot ditaksir menurut seri dan tier; varian berbeda perlu verifikasi. |
| A818 | Honor | 9X Lite | 90 | Seri flagship/Honor angka terbaru ditaksir 120 Hz; periksa varian regional. |
| A819 | Honor | 30.0 | 90 | Seri flagship/Honor angka terbaru ditaksir 120 Hz; periksa varian regional. |
| A822 | Honor | 30S | 90 | Seri flagship/Honor angka terbaru ditaksir 120 Hz; periksa varian regional. |
| A823 | Honor | X10 | 90 | Seri flagship/Honor angka terbaru ditaksir 120 Hz; periksa varian regional. |
| A824 | Honor | X10 Max | 90 | Seri flagship/Honor angka terbaru ditaksir 120 Hz; periksa varian regional. |
| A825 | Honor | Play 4 | 90 | Seri flagship/Honor angka terbaru ditaksir 120 Hz; periksa varian regional. |
| A827 | Honor | 10X Lite | 90 | Seri flagship/Honor angka terbaru ditaksir 120 Hz; periksa varian regional. |
| A828 | Honor | V40 | 90 | Seri flagship/Honor angka terbaru ditaksir 120 Hz; periksa varian regional. |
| A829 | Honor | 50.0 | 90 | Seri flagship/Honor angka terbaru ditaksir 120 Hz; periksa varian regional. |
| A831 | Honor | 50 SE | 90 | Seri flagship/Honor angka terbaru ditaksir 120 Hz; periksa varian regional. |
| A832 | Honor | X20 | 90 | Seri flagship/Honor angka terbaru ditaksir 120 Hz; periksa varian regional. |
| A833 | Honor | X20 SE | 90 | Seri flagship/Honor angka terbaru ditaksir 120 Hz; periksa varian regional. |
| A834 | Honor | Play 5 | 90 | Seri flagship/Honor angka terbaru ditaksir 120 Hz; periksa varian regional. |
| A835 | Honor | Play 5T | 90 | Seri flagship/Honor angka terbaru ditaksir 120 Hz; periksa varian regional. |
| A836 | Honor | Magic3 | 90 | Seri flagship/Honor angka terbaru ditaksir 120 Hz; periksa varian regional. |
| A839 | Honor | 60.0 | 90 | Seri flagship/Honor angka terbaru ditaksir 120 Hz; periksa varian regional. |
| A841 | Honor | 60 SE | 90 | Seri flagship/Honor angka terbaru ditaksir 120 Hz; periksa varian regional. |
| A842 | Honor | X30 | 90 | Seri flagship/Honor angka terbaru ditaksir 120 Hz; periksa varian regional. |
| A843 | Honor | X30i | 90 | Seri flagship/Honor angka terbaru ditaksir 120 Hz; periksa varian regional. |
| A844 | Honor | X30 Max | 90 | Seri flagship/Honor angka terbaru ditaksir 120 Hz; periksa varian regional. |
| A845 | Honor | Play 6 | 90 | Seri flagship/Honor angka terbaru ditaksir 120 Hz; periksa varian regional. |
| A846 | Honor | Play 6T | 90 | Seri flagship/Honor angka terbaru ditaksir 120 Hz; periksa varian regional. |
| A847 | Honor | Magic4 | 90 | Seri flagship/Honor angka terbaru ditaksir 120 Hz; periksa varian regional. |
| A849 | Honor | Magic4 Ultimate | 90 | Seri flagship/Honor angka terbaru ditaksir 120 Hz; periksa varian regional. |
| A851 | Honor | 70.0 | 90 | Seri flagship/Honor angka terbaru ditaksir 120 Hz; periksa varian regional. |
| A854 | Honor | X40 | 90 | Seri flagship/Honor angka terbaru ditaksir 120 Hz; periksa varian regional. |
| A855 | Honor | X40i | 90 | Seri flagship/Honor angka terbaru ditaksir 120 Hz; periksa varian regional. |
| A856 | Honor | Play 7 | 90 | Seri flagship/Honor angka terbaru ditaksir 120 Hz; periksa varian regional. |
| A857 | Honor | Play 7T | 90 | Seri flagship/Honor angka terbaru ditaksir 120 Hz; periksa varian regional. |
| A858 | Honor | Magic5 | 90 | Seri flagship/Honor angka terbaru ditaksir 120 Hz; periksa varian regional. |
| A860 | Honor | Magic5 Ultimate | 90 | Seri flagship/Honor angka terbaru ditaksir 120 Hz; periksa varian regional. |
| A862 | Honor | 80.0 | 90 | Seri flagship/Honor angka terbaru ditaksir 120 Hz; periksa varian regional. |
| A864 | Honor | 80 SE | 90 | Seri flagship/Honor angka terbaru ditaksir 120 Hz; periksa varian regional. |
| A865 | Honor | X50 | 90 | Seri flagship/Honor angka terbaru ditaksir 120 Hz; periksa varian regional. |
| A866 | Honor | X50i | 90 | Seri flagship/Honor angka terbaru ditaksir 120 Hz; periksa varian regional. |
| A867 | Honor | Play 8 | 90 | Seri flagship/Honor angka terbaru ditaksir 120 Hz; periksa varian regional. |
| A868 | Honor | Play 8T | 90 | Seri flagship/Honor angka terbaru ditaksir 120 Hz; periksa varian regional. |
| A869 | Honor | Magic6 | 90 | Seri flagship/Honor angka terbaru ditaksir 120 Hz; periksa varian regional. |
| A871 | Honor | Magic6 Ultimate | 90 | Seri flagship/Honor angka terbaru ditaksir 120 Hz; periksa varian regional. |
| A873 | Honor | 90.0 | 90 | Seri flagship/Honor angka terbaru ditaksir 120 Hz; periksa varian regional. |
| A875 | Honor | 90 SE | 90 | Seri flagship/Honor angka terbaru ditaksir 120 Hz; periksa varian regional. |
| A876 | Honor | X60 | 90 | Seri flagship/Honor angka terbaru ditaksir 120 Hz; periksa varian regional. |
| A877 | Honor | X60i | 90 | Seri flagship/Honor angka terbaru ditaksir 120 Hz; periksa varian regional. |
| A878 | Honor | Play 9 | 90 | Seri flagship/Honor angka terbaru ditaksir 120 Hz; periksa varian regional. |
| A879 | Honor | Play 9T | 90 | Seri flagship/Honor angka terbaru ditaksir 120 Hz; periksa varian regional. |
| A880 | Honor | Magic7 | 90 | Seri flagship/Honor angka terbaru ditaksir 120 Hz; periksa varian regional. |
| A882 | Honor | Magic7 Ultimate | 90 | Seri flagship/Honor angka terbaru ditaksir 120 Hz; periksa varian regional. |
| A884 | Honor | Pad 6 | 90 | Seri flagship/Honor angka terbaru ditaksir 120 Hz; periksa varian regional. |
| A885 | Honor | Pad X6 | 90 | Seri flagship/Honor angka terbaru ditaksir 120 Hz; periksa varian regional. |
| A886 | Honor | Pad 7 | 90 | Seri flagship/Honor angka terbaru ditaksir 120 Hz; periksa varian regional. |
| A887 | Honor | Tablet V7 | 90 | Seri flagship/Honor angka terbaru ditaksir 120 Hz; periksa varian regional. |
| A889 | Honor | Pad 8 | 90 | Seri flagship/Honor angka terbaru ditaksir 120 Hz; periksa varian regional. |
| A890 | Honor | Pad X8 | 90 | Seri flagship/Honor angka terbaru ditaksir 120 Hz; periksa varian regional. |
| A891 | Honor | Pad X8 Lite | 90 | Seri flagship/Honor angka terbaru ditaksir 120 Hz; periksa varian regional. |
| A892 | Honor | Pad V8 | 90 | Seri flagship/Honor angka terbaru ditaksir 120 Hz; periksa varian regional. |
| A894 | Honor | Pad 9 | 90 | Seri flagship/Honor angka terbaru ditaksir 120 Hz; periksa varian regional. |
| A896 | Honor | Pad X9 | 90 | Seri flagship/Honor angka terbaru ditaksir 120 Hz; periksa varian regional. |
| A898 | Honor | MagicPad 13 | 90 | Seri flagship/Honor angka terbaru ditaksir 120 Hz; periksa varian regional. |
| A899 | Honor | MagicPad 2 | 90 | Seri flagship/Honor angka terbaru ditaksir 120 Hz; periksa varian regional. |
| A900 | Honor | Pad X8a | 90 | Seri flagship/Honor angka terbaru ditaksir 120 Hz; periksa varian regional. |
| A901 | Honor | Pad X8a Kids Edition | 60 | Seri flagship/Honor angka terbaru ditaksir 120 Hz; periksa varian regional. |
| A903 | Honor | Pad V9 | 90 | Seri flagship/Honor angka terbaru ditaksir 120 Hz; periksa varian regional. |
| A905 | Honor | Pad X10 | 90 | Seri flagship/Honor angka terbaru ditaksir 120 Hz; periksa varian regional. |
| A907 | Honor | MagicPad 3 | 90 | Seri flagship/Honor angka terbaru ditaksir 120 Hz; periksa varian regional. |
| A908 | Honor | Pad V10 | 90 | Seri flagship/Honor angka terbaru ditaksir 120 Hz; periksa varian regional. |
| A974 | Realme | 15 5G 128GB | 120 | realme C/angka mengikuti tier harga; verifikasi varian. |
| A983 | Vivo | V50 5G 128GB | 120 | Seri vivo X/iQOO Z atau tier harga atas ditaksir 120 Hz; periksa varian. |
| A984 | Vivo | V60 5G 128GB | 120 | Seri vivo X/iQOO Z atau tier harga atas ditaksir 120 Hz; periksa varian. |
| A985 | Vivo | T4 5G 128GB | 90 | Seri vivo X/iQOO Z atau tier harga atas ditaksir 120 Hz; periksa varian. |
| A987 | Vivo | X Fold5 512GB | 120 | Seri vivo X/iQOO Z atau tier harga atas ditaksir 120 Hz; periksa varian. |
| A990 | Oppo | Reno14 5G 256GB | 90 | OPPO Find/Reno ditaksir 120 Hz; seri A mengikuti tier harga. |
| A991 | Oppo | Reno14 Pro 5G 256GB | 90 | OPPO Find/Reno ditaksir 120 Hz; seri A mengikuti tier harga. |
| A1000 | Motorola | Moto G96 5G 128GB | 90 | Moto G mengikuti tier harga; verifikasi varian. |
| A1004 | Sony | Xperia 1 VII 256GB | 120 | Pola seri tidak jelas; nilai umum diperkirakan dari tier harga dan tahun. |
| A1007 | iQOO | 15 256GB | 120 | Seri vivo X/iQOO Z atau tier harga atas ditaksir 120 Hz; periksa varian. |
| A1024 | Motorola | Signature 27 512GB | 120 | Moto G mengikuti tier harga; verifikasi varian. |
