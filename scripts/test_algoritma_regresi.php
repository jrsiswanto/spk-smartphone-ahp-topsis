<?php
declare(strict_types=1);

/** Compare the working AHP/TOPSIS math against HEAD using the current A01-A50 DB data. */

function stop(string $message): never {
    fwrite(STDERR, $message . PHP_EOL);
    exit(1);
}

if (($argv[1] ?? '') === '--child') {
    [, , $fixturePath, $ahpPath, $topsisPath] = $argv;
    require $ahpPath;
    require $topsisPath;
    $fixture = json_decode((string)file_get_contents($fixturePath), true, 512, JSON_THROW_ON_ERROR);
    $output = [];
    foreach ($fixture['scenarios'] as $scenarioName => $matrix) {
        $ahp = hitungAHP($matrix);
        $weightMap = [];
        foreach ($fixture['criteria'] as $index => $criterion) $weightMap[$criterion['id']] = $ahp['bobot'][$index];
        $topsis = hitungTOPSIS($fixture['alternatives'], $fixture['criteria'], $weightMap);
        $output[$scenarioName] = [
            'bobot' => $ahp['bobot'], 'lambda_max' => $ahp['lambda_max'], 'ci' => $ahp['ci'], 'cr' => $ahp['cr'],
            'ranking' => array_map(static fn(array $r): array => [
                'kode' => $r['kode'], 'nilai_v' => $r['nilai_v'], 'd_plus' => $r['d_plus'], 'd_minus' => $r['d_minus'],
                'peringkat' => $r['peringkat'],
            ], $topsis['ranking']),
        ];
    }
    echo json_encode($output, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    exit(0);
}

function runChild(string $fixture, string $ahp, string $topsis): array {
    $process = proc_open([PHP_BINARY, __FILE__, '--child', $fixture, $ahp, $topsis], [0 => ['pipe','r'], 1 => ['pipe','w'], 2 => ['pipe','w']], $pipes, dirname(__DIR__));
    if (!is_resource($process)) stop('Tidak dapat memulai proses PHP pembanding.');
    fclose($pipes[0]);
    $stdout = stream_get_contents($pipes[1]); fclose($pipes[1]);
    $stderr = stream_get_contents($pipes[2]); fclose($pipes[2]);
    $exitCode = proc_close($process);
    if ($exitCode !== 0) stop('Proses pembanding gagal: ' . trim((string)$stderr));
    return json_decode((string)$stdout, true, 512, JSON_THROW_ON_ERROR);
}

function compareValues(mixed $baseline, mixed $current, string $path = '$'): void {
    if (is_array($baseline) && is_array($current)) {
        if (array_keys($baseline) !== array_keys($current)) stop("Struktur berbeda pada {$path}.");
        foreach ($baseline as $key => $value) compareValues($value, $current[$key], $path . '[' . $key . ']');
        return;
    }
    if (is_numeric($baseline) && is_numeric($current)) {
        if (abs((float)$baseline - (float)$current) > 1e-9) stop("Nilai berbeda >1e-9 pada {$path}: {$baseline} vs {$current}.");
        return;
    }
    if ($baseline !== $current) stop("Nilai berbeda pada {$path}.");
}

function makePairwise(array $priority): array {
    $scale = [1/9,1/8,1/7,1/6,1/5,1/4,1/3,1/2,1,2,3,4,5,6,7,8,9];
    $n = count($priority); $matrix = array_fill(0, $n, array_fill(0, $n, 1.0));
    for ($i = 0; $i < $n; $i++) for ($j = $i + 1; $j < $n; $j++) {
        $ratio = $priority[$i] / $priority[$j];
        $chosen = $scale[0];
        foreach ($scale as $candidate) if (abs($candidate - $ratio) < abs($chosen - $ratio)) $chosen = $candidate;
        $matrix[$i][$j] = $chosen; $matrix[$j][$i] = 1 / $chosen;
    }
    return $matrix;
}

$root = dirname(__DIR__);
require $root . '/backend/config/koneksi.php';
$criteriaRows = $pdo->query("SELECT id,kode,nama,jenis,satuan FROM kriteria WHERE status_aktif=1 ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
if (count($criteriaRows) !== 7) stop('Regresi butuh tepat 7 kriteria aktif C1-C7; DB berbeda.');
$criteriaCodes = array_column($criteriaRows, 'kode');
if ($criteriaCodes !== ['C1','C2','C3','C4','C5','C6','C7']) stop('Urutan/daftar kriteria aktif bukan C1-C7.');
$alternatives = $pdo->query("SELECT id,kode,merek,model,chipset,tahun_rilis FROM alternatif WHERE kode REGEXP '^A(0[1-9]|[1-4][0-9]|50)$' ORDER BY CAST(SUBSTRING(kode,2) AS UNSIGNED)")->fetchAll(PDO::FETCH_ASSOC);
if (count($alternatives) !== 50) stop('DB tidak memiliki 50 alternatif A01-A50 aktif.');
$valueQuery = $pdo->prepare('SELECT kriteria_id,nilai FROM penilaian WHERE alternatif_id=?');
foreach ($alternatives as &$alt) {
    $valueQuery->execute([(int)$alt['id']]);
    $alt['nilai'] = [];
    foreach ($valueQuery->fetchAll(PDO::FETCH_ASSOC) as $v) $alt['nilai'][(int)$v['kriteria_id']] = (float)$v['nilai'];
    foreach ($criteriaRows as $criterion) if (!isset($alt['nilai'][(int)$criterion['id']])) stop($alt['kode'] . ' memiliki nilai kosong pada ' . $criterion['kode']);
}
unset($alt);
$fixture = [
    'criteria' => array_map(static fn(array $c): array => ['id'=>(int)$c['id'],'kode'=>$c['kode'],'nama'=>$c['nama'],'jenis'=>$c['jenis'],'satuan'=>$c['satuan']], $criteriaRows),
    'alternatives' => $alternatives,
    'scenarios' => [
        'prioritas_harga_performa' => makePairwise([5,3,2,4,6,1,3]),
        'prioritas_baterai_layar_kamera' => makePairwise([2,4,5,5,3,2,6]),
    ],
];
$fixturePath = tempnam(sys_get_temp_dir(), 'spk-reg-fixture-');
$baselineAHP = tempnam(sys_get_temp_dir(), 'spk-reg-ahp-') . '.php';
$baselineTOPSIS = tempnam(sys_get_temp_dir(), 'spk-reg-topsis-') . '.php';
try {
    file_put_contents($fixturePath, json_encode($fixture, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
    foreach (['ahp_math.php' => $baselineAHP, 'topsis_math.php' => $baselineTOPSIS] as $file => $target) {
        $source = shell_exec('git show HEAD:backend/helpers/' . $file);
        if (!is_string($source) || $source === '') stop('Baseline HEAD tidak dapat dibaca: ' . $file);
        file_put_contents($target, $source);
    }
    $baseline = runChild($fixturePath, $baselineAHP, $baselineTOPSIS);
    $current = runChild($fixturePath, $root . '/backend/helpers/ahp_math.php', $root . '/backend/helpers/topsis_math.php');
    compareValues($baseline, $current);
    echo "PASS: skor AHP/TOPSIS dan urutan ranking sama dengan HEAD pada 2 skenario, toleransi 1e-9.\n";
    foreach ($current as $name => $result) echo $name . ': CR=' . number_format($result['cr'], 9, '.', '') . '; top1=' . $result['ranking'][0]['kode'] . '; top10=' . implode(',', array_column(array_slice($result['ranking'], 0, 10), 'kode')) . PHP_EOL;
} finally {
    if (is_file($fixturePath)) unlink($fixturePath);
    if (is_file($baselineAHP)) unlink($baselineAHP);
    if (is_file($baselineTOPSIS)) unlink($baselineTOPSIS);
}
