<?php
/**
 * =====================================================================
 * MESIN RUMUS TOPSIS
 * (Technique for Order Preference by Similarity to Ideal Solution)
 * =====================================================================
 * File ini memisahkan seluruh tahapan matematis TOPSIS:
 *   1. Matriks Keputusan (X)
 *   2. Pembagi Euclidean & Matriks Ternormalisasi (R)
 *   3. Matriks Ternormalisasi Terbobot (Y)
 *   4. Solusi Ideal Positif (A+) dan Solusi Ideal Negatif (A-)
 *   5. Jarak ke Solusi Ideal Positif (D+) dan Negatif (D-)
 *   6. Nilai Preferensi (V) dan Perankingan Alternatif
 */

/**
 * Menjalankan perhitungan lengkap metode TOPSIS dan mengembalikan
 * seluruh matriks tahapan untuk ditampilkan pada halaman Langkah Perhitungan.
 *
 * @param array $alternatifList Daftar alternatif terfilter. Tiap item wajib memiliki:
 *                              id, kode, merek, model, chipset, tahun_rilis, nilai (map kriteria_id => float)
 * @param array $kriteriaList   Daftar kriteria aktif. Tiap item wajib memiliki:
 *                              id, kode, nama, jenis ('benefit'|'cost'), satuan
 * @param array $bobotMap       Map bobot prioritas AHP: [kriteria_id => float bobot]
 * @return array                Hasil ranking akhir beserta seluruh matriks tahapan (X, R, Y, A+/A-, D+/D-, V).
 * @throws InvalidArgumentException Jika jumlah alternatif atau kriteria kosong.
 */
function hitungTOPSIS(array $alternatifList, array $kriteriaList, array $bobotMap): array {
    $m = count($alternatifList); // Jumlah alternatif kandidat
    $n = count($kriteriaList);   // Jumlah kriteria aktif

    if ($m === 0) {
        throw new InvalidArgumentException('Tidak ada alternatif smartphone yang memenuhi kriteria filter.');
    }
    if ($n === 0) {
        throw new InvalidArgumentException('Tidak ada kriteria aktif untuk perhitungan TOPSIS.');
    }

    // Ambil vektor bobot sesuai urutan $kriteriaList
    $bobotVektor = [];
    foreach ($kriteriaList as $j => $krit) {
        $kid = $krit['id'];
        if (!isset($bobotMap[$kid]) && !isset($bobotMap[(string)$kid])) {
            throw new InvalidArgumentException("Bobot AHP untuk kriteria {$krit['kode']} ({$krit['nama']}) belum tersedia.");
        }
        $bobotVektor[$j] = (float)($bobotMap[$kid] ?? $bobotMap[(string)$kid]);
    }

    // -----------------------------------------------------------------
    // LANGKAH 1: MEMBENTUK MATRIKS KEPUTUSAN (X)
    // x_ij adalah nilai alternatif ke-i pada kriteria ke-j.
    // -----------------------------------------------------------------
    $matriksX = [];
    foreach ($alternatifList as $i => $alt) {
        $row = [];
        foreach ($kriteriaList as $j => $krit) {
            $kid = $krit['id'];
            $val = isset($alt['nilai'][$kid])
                ? (float)$alt['nilai'][$kid]
                : (isset($alt['nilai'][(string)$kid]) ? (float)$alt['nilai'][(string)$kid] : 0.0);
            $row[$j] = $val;
        }
        $matriksX[$i] = $row;
    }

    // -----------------------------------------------------------------
    // LANGKAH 2: MENGHITUNG PEMBAGI NORMALISASI EUCLIDEAN TIAP KOLOM
    // Rumus: pembagi_j = sqrt( Σ (i = 1..m) (x_ij)^2 )
    // -----------------------------------------------------------------
    $pembagi = [];
    for ($j = 0; $j < $n; $j++) {
        $sumSq = 0.0;
        for ($i = 0; $i < $m; $i++) {
            $sumSq += ($matriksX[$i][$j] ** 2);
        }
        $pembagi[$j] = sqrt($sumSq);
    }

    // -----------------------------------------------------------------
    // LANGKAH 3: MATRIKS TERNORMALISASI (R)
    // Menghilangkan perbedaan satuan (Rp, GB, mAh, MP, Skor, Gram).
    // Rumus: R_ij = x_ij / pembagi_j
    // -----------------------------------------------------------------
    $matriksR = [];
    for ($i = 0; $i < $m; $i++) {
        $rowR = [];
        for ($j = 0; $j < $n; $j++) {
            $rowR[$j] = ($pembagi[$j] > 0) ? ($matriksX[$i][$j] / $pembagi[$j]) : 0.0;
        }
        $matriksR[$i] = $rowR;
    }

    // -----------------------------------------------------------------
    // LANGKAH 4: MATRIKS TERNORMALISASI TERBOBOT (Y)
    // Mengalikan matriks normalisasi R dengan bobot AHP (W_j).
    // Rumus: Y_ij = W_j * R_ij
    // -----------------------------------------------------------------
    $matriksY = [];
    for ($i = 0; $i < $m; $i++) {
        $rowY = [];
        for ($j = 0; $j < $n; $j++) {
            $rowY[$j] = $bobotVektor[$j] * $matriksR[$i][$j];
        }
        $matriksY[$i] = $rowY;
    }

    // -----------------------------------------------------------------
    // LANGKAH 5: SOLUSI IDEAL POSITIF (A+) DAN SOLUSI IDEAL NEGATIF (A-)
    // - Untuk kriteria BENEFIT: A+_j = max(Y_ij), A-_j = min(Y_ij)
    // - Untuk kriteria COST   : A+_j = min(Y_ij), A-_j = max(Y_ij)
    // -----------------------------------------------------------------
    $idealPositif = [];
    $idealNegatif = [];
    for ($j = 0; $j < $n; $j++) {
        $colValues = [];
        for ($i = 0; $i < $m; $i++) {
            $colValues[] = $matriksY[$i][$j];
        }
        $maxVal = max($colValues);
        $minVal = min($colValues);

        if (strtolower($kriteriaList[$j]['jenis']) === 'benefit') {
            $idealPositif[$j] = $maxVal;
            $idealNegatif[$j] = $minVal;
        } else {
            // Jenis COST: semakin kecil semakin baik
            $idealPositif[$j] = $minVal;
            $idealNegatif[$j] = $maxVal;
        }
    }

    // -----------------------------------------------------------------
    // LANGKAH 6 & 7: JARAK IDEAL (D+, D-) DAN NILAI PREFERENSI (V)
    // - D+_i = sqrt( Σ (j = 1..n) (Y_ij - A+_j)^2 )
    // - D-_i = sqrt( Σ (j = 1..n) (Y_ij - A-_j)^2 )
    // - V_i  = D-_i / (D-_i + D+_i)
    // -----------------------------------------------------------------
    $detailAlternatif = [];
    for ($i = 0; $i < $m; $i++) {
        $sumPlus = 0.0;
        $sumMinus = 0.0;
        for ($j = 0; $j < $n; $j++) {
            $sumPlus  += (($matriksY[$i][$j] - $idealPositif[$j]) ** 2);
            $sumMinus += (($matriksY[$i][$j] - $idealNegatif[$j]) ** 2);
        }

        $dPlus = sqrt($sumPlus);
        $dMinus = sqrt($sumMinus);
        $denom = $dMinus + $dPlus;
        $nilaiV = ($denom > 0) ? ($dMinus / $denom) : 0.0;

        $alt = $alternatifList[$i];
        $detailAlternatif[] = [
            'alternatif_id' => (int)$alt['id'],
            'kode'          => $alt['kode'],
            'merek'         => $alt['merek'],
            'model'         => $alt['model'],
            'chipset'       => $alt['chipset'],
            'tahun_rilis'   => (int)$alt['tahun_rilis'],
            'x'             => $matriksX[$i],
            'r'             => $matriksR[$i],
            'y'             => $matriksY[$i],
            'd_plus'        => $dPlus,
            'd_minus'       => $dMinus,
            'nilai_v'       => $nilaiV,
        ];
    }

    // -----------------------------------------------------------------
    // LANGKAH 8: PERANKINGAN BERDASARKAN NILAI PREFERENSI (V) TERBESAR
    // Urutkan menurun berdasarkan nilai_v; jika sama persis, urutkan kode.
    // -----------------------------------------------------------------
    $ranking = $detailAlternatif;
    usort($ranking, function (array $a, array $b): int {
        if (abs($b['nilai_v'] - $a['nilai_v']) > 1e-12) {
            return ($b['nilai_v'] <=> $a['nilai_v']);
        }
        return strcmp($a['kode'], $b['kode']);
    });

    foreach ($ranking as $idx => &$item) {
        $item['peringkat'] = $idx + 1;
    }
    unset($item);

    return [
        'jumlah_alternatif' => $m,
        'jumlah_kriteria'   => $n,
        'kriteria'          => $kriteriaList,
        'bobot'             => $bobotVektor,
        'pembagi'           => $pembagi,
        'ideal_positif'     => $idealPositif,
        'ideal_negatif'     => $idealNegatif,
        'tahapan_per_alternatif' => $detailAlternatif,
        'ranking'           => $ranking,
    ];
}
