<?php
/**
 * =====================================================================
 * MESIN RUMUS AHP (ANALYTIC HIERARCHY PROCESS)
 * =====================================================================
 * File ini memisahkan seluruh logika matematis AHP agar mudah dibaca,
 * diuji secara mandiri, dan dijelaskan langkah demi langkah saat presentasi.
 *
 * Referensi Skala Saaty (1 - 9) & Tabel Random Index (RI):
 *   n = 1 -> 0.00 | n = 2 -> 0.00 | n = 3 -> 0.58 | n = 4 -> 0.90
 *   n = 5 -> 1.12 | n = 6 -> 1.24 | n = 7 -> 1.32 | n = 8 -> 1.41
 *   n = 9 -> 1.45 | n = 10 -> 1.49
 */

/**
 * Mengambil nilai Random Index (RI) sesuai jumlah kriteria (n).
 */
function getRandomIndexAHP(int $n): float {
    $riTable = [
        1  => 0.00,
        2  => 0.00,
        3  => 0.58,
        4  => 0.90,
        5  => 1.12,
        6  => 1.24,
        7  => 1.32,
        8  => 1.41,
        9  => 1.45,
        10 => 1.49,
        11 => 1.51,
        12 => 1.48,
        13 => 1.56,
        14 => 1.57,
        15 => 1.59,
    ];

    if (isset($riTable[$n])) {
        return $riTable[$n];
    }
    return 1.59;
}

/**
 * Menghitung bobot prioritas dan uji konsistensi AHP dari matriks perbandingan berpasangan.
 *
 * @param array $matriksInput Matriks bujur sangkar n x n berisi nilai skala Saaty (positif).
 * @return array Hasil lengkap setiap tahapan perhitungan AHP.
 * @throws InvalidArgumentException Jika dimensi atau nilai matriks tidak valid.
 */
function hitungAHP(array $matriksInput): array {
    $n = count($matriksInput);
    if ($n < 2) {
        throw new InvalidArgumentException('Jumlah kriteria minimal 2 untuk perhitungan AHP.');
    }

    // -----------------------------------------------------------------
    // LANGKAH 1: VALIDASI & PEMBENTUKAN MATRIKS PERBANDINGAN (M)
    // Diagonal utama bernilai 1, elemen segitiga bawah adalah kebalikan
    // dari elemen segitiga atas: m[j][i] = 1 / m[i][j].
    // -----------------------------------------------------------------
    $matriks = [];
    $skalaSaaty = [1.0, 2.0, 3.0, 4.0, 5.0, 6.0, 7.0, 8.0, 9.0,
        1 / 2, 1 / 3, 1 / 4, 1 / 5, 1 / 6, 1 / 7, 1 / 8, 1 / 9];
    for ($i = 0; $i < $n; $i++) {
        if (!isset($matriksInput[$i]) || !is_array($matriksInput[$i]) || count($matriksInput[$i]) !== $n) {
            throw new InvalidArgumentException("Matriks perbandingan harus berbentuk bujur sangkar {$n} x {$n}.");
        }
        $matriks[$i] = [];
        for ($j = 0; $j < $n; $j++) {
            $val = (float)$matriksInput[$i][$j];
            $validSaaty = false;
            foreach ($skalaSaaty as $allowed) {
                if (abs($val - $allowed) < 1e-9) {
                    $validSaaty = true;
                    break;
                }
            }
            if (!$validSaaty) {
                throw new InvalidArgumentException("Nilai perbandingan baris " . ($i + 1) . " kolom " . ($j + 1) . " harus mengikuti skala Saaty 1–9 atau kebalikannya.");
            }
            $matriks[$i][$j] = $val;
        }
    }

    // Pastikan diagonal utama tepat bernilai 1 dan konsistensi resiprokal segitiga bawah
    for ($i = 0; $i < $n; $i++) {
        $matriks[$i][$i] = 1.0;
        for ($j = $i + 1; $j < $n; $j++) {
            $matriks[$j][$i] = 1.0 / $matriks[$i][$j];
        }
    }

    // -----------------------------------------------------------------
    // LANGKAH 2: PENJUMLAHAN SETIAP KOLOM MATRIKS (S_j)
    // Rumus: S_j = Σ (i = 1..n) m_ij
    // -----------------------------------------------------------------
    $jumlahKolom = array_fill(0, $n, 0.0);
    for ($j = 0; $j < $n; $j++) {
        $sum = 0.0;
        for ($i = 0; $i < $n; $i++) {
            $sum += $matriks[$i][$j];
        }
        $jumlahKolom[$j] = $sum;
    }

    // -----------------------------------------------------------------
    // LANGKAH 3: NORMALISASI MATRIKS (N_ij)
    // Membagi setiap elemen matriks dengan total kolomnya.
    // Rumus: N_ij = m_ij / S_j
    // -----------------------------------------------------------------
    $matriksNormalisasi = [];
    for ($i = 0; $i < $n; $i++) {
        $matriksNormalisasi[$i] = [];
        for ($j = 0; $j < $n; $j++) {
            $matriksNormalisasi[$i][$j] = $matriks[$i][$j] / $jumlahKolom[$j];
        }
    }

    // -----------------------------------------------------------------
    // LANGKAH 4: MENGHITUNG VEKTOR BOBOT PRIORITAS (W_i)
    // Rata-rata setiap baris pada matriks normalisasi (Priority Vector).
    // Rumus: W_i = (1 / n) * Σ (j = 1..n) N_ij
    // -----------------------------------------------------------------
    $bobot = [];
    for ($i = 0; $i < $n; $i++) {
        $rowSum = array_sum($matriksNormalisasi[$i]);
        $bobot[$i] = $rowSum / $n;
    }

    // -----------------------------------------------------------------
    // LANGKAH 5: MENGHITUNG NILAI EIGEN MAKSIMUM (λ_max)
    // a. Kalikan matriks awal M dengan vektor bobot W: (M * W)_i
    // b. Bagi setiap elemen hasil perkalian dengan bobotnya: (M * W)_i / W_i
    // c. Rata-rata seluruh rasio tersebut menghasilkan λ_max.
    // -----------------------------------------------------------------
    $weightedSum = [];
    $rasioKonsistensi = [];
    for ($i = 0; $i < $n; $i++) {
        $ws = 0.0;
        for ($j = 0; $j < $n; $j++) {
            $ws += $matriks[$i][$j] * $bobot[$j];
        }
        $weightedSum[$i] = $ws;
        $rasioKonsistensi[$i] = $bobot[$i] > 0 ? ($ws / $bobot[$i]) : 0.0;
    }
    $lambdaMax = array_sum($rasioKonsistensi) / $n;

    // -----------------------------------------------------------------
    // LANGKAH 6: MENGHITUNG CONSISTENCY INDEX (CI)
    // Rumus: CI = (λ_max - n) / (n - 1)
    // -----------------------------------------------------------------
    $ci = ($n > 1) ? (($lambdaMax - $n) / ($n - 1)) : 0.0;
    // Koreksi presisi floating-point jika bernilai sangat kecil negatif (-0.0000000001)
    if ($ci < 0 && abs($ci) < 1e-12) {
        $ci = 0.0;
    }

    // -----------------------------------------------------------------
    // LANGKAH 7: MENGHITUNG CONSISTENCY RATIO (CR)
    // Rumus: CR = CI / RI
    // Syarat Konsisten: CR <= 0.1 (10%)
    // -----------------------------------------------------------------
    $ri = getRandomIndexAHP($n);
    $cr = ($ri > 0) ? ($ci / $ri) : 0.0;
    if ($cr < 0 && abs($cr) < 1e-12) {
        $cr = 0.0;
    }

    $konsisten = ($cr <= 0.1);
    $status = $konsisten ? 'konsisten' : 'tidak_konsisten';

    return [
        'n' => $n,
        'matriks' => $matriks,
        'jumlah_kolom' => $jumlahKolom,
        'matriks_normalisasi' => $matriksNormalisasi,
        'bobot' => $bobot,
        'weighted_sum' => $weightedSum,
        'rasio_konsistensi' => $rasioKonsistensi,
        'lambda_max' => $lambdaMax,
        'ci' => $ci,
        'ri' => $ri,
        'cr' => $cr,
        'konsisten' => $konsisten,
        'status' => $status,
    ];
}
