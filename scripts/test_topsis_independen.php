<?php
declare(strict_types=1);

require __DIR__ . '/../backend/config/koneksi.php';
require __DIR__ . '/../backend/helpers/ahp_math.php';
require __DIR__ . '/../backend/helpers/topsis_math.php';

function independentTopsis(array $alternatives, array $criteria, array $weights): array {
    $m = count($alternatives); $n = count($criteria); $denominators = array_fill(0, $n, 0.0);
    foreach ($criteria as $j => $criterion) foreach ($alternatives as $alternative) {
        $value = (float)$alternative['nilai'][(int)$criterion['id']];
        $denominators[$j] += $value * $value;
    }
    foreach ($denominators as &$denominator) $denominator = sqrt($denominator);
    unset($denominator);
    $weighted = [];
    foreach ($alternatives as $i => $alternative) foreach ($criteria as $j => $criterion) {
        $value = (float)$alternative['nilai'][(int)$criterion['id']];
        $weighted[$i][$j] = $denominators[$j] > 0 ? ($value / $denominators[$j]) * $weights[(int)$criterion['id']] : 0.0;
    }
    $positive = $negative = [];
    foreach ($criteria as $j => $criterion) {
        $column = array_column($weighted, $j);
        $minimum = min($column); $maximum = max($column);
        if (strtolower($criterion['jenis']) === 'benefit') { $positive[$j] = $maximum; $negative[$j] = $minimum; }
        else { $positive[$j] = $minimum; $negative[$j] = $maximum; }
    }
    $ranking = [];
    foreach ($alternatives as $i => $alternative) {
        $plus = $minus = 0.0;
        foreach ($criteria as $j => $_criterion) {
            $plus += ($weighted[$i][$j] - $positive[$j]) ** 2;
            $minus += ($weighted[$i][$j] - $negative[$j]) ** 2;
        }
        $dPlus = sqrt($plus); $dMinus = sqrt($minus);
        $ranking[] = ['kode'=>$alternative['kode'],'d_plus'=>$dPlus,'d_minus'=>$dMinus,'nilai_v'=>($dPlus+$dMinus)>0 ? $dMinus/($dPlus+$dMinus) : 0.0];
    }
    usort($ranking, static function(array $a,array $b): int {
        if (abs($b['nilai_v'] - $a['nilai_v']) > 1e-12) return $b['nilai_v'] <=> $a['nilai_v'];
        return strcmp($a['kode'], $b['kode']);
    });
    foreach ($ranking as $index=>&$row) $row['peringkat']=$index+1;
    unset($row);
    return $ranking;
}

$criteria = $pdo->query('SELECT id,kode,nama,jenis,satuan FROM kriteria WHERE status_aktif=1 ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
if (array_column($criteria,'kode') !== ['C1','C2','C3','C4','C5','C6','C7']) throw new RuntimeException('Kriteria aktif bukan C1-C7 dalam urutan yang diharapkan.');
$alternatives = $pdo->query('SELECT id,kode,merek,model,chipset,tahun_rilis FROM alternatif WHERE status_aktif=1 ORDER BY CAST(SUBSTRING(kode,2) AS UNSIGNED)')->fetchAll(PDO::FETCH_ASSOC);
if (count($alternatives)!==996) throw new RuntimeException('Alternatif aktif bukan 996.');
$valueQuery=$pdo->prepare('SELECT kriteria_id,nilai FROM penilaian p JOIN kriteria k ON k.id=p.kriteria_id AND k.status_aktif=1 WHERE p.alternatif_id=?');
foreach($alternatives as &$alternative){
    $valueQuery->execute([(int)$alternative['id']]); $alternative['nilai']=[];
    foreach($valueQuery->fetchAll(PDO::FETCH_ASSOC) as $value)$alternative['nilai'][(int)$value['kriteria_id']]=(float)$value['nilai'];
    if(count($alternative['nilai'])!==7)throw new RuntimeException($alternative['kode'].' tidak memiliki 7 nilai aktif.');
}
unset($alternative);
$scale=[1/9,1/8,1/7,1/6,1/5,1/4,1/3,1/2,1,2,3,4,5,6,7,8,9];
$priority=[5,3,2,4,6,1,3];$n=count($priority);$matrix=array_fill(0,$n,array_fill(0,$n,1.0));
for($i=0;$i<$n;$i++)for($j=$i+1;$j<$n;$j++){$ratio=$priority[$i]/$priority[$j];$chosen=$scale[0];foreach($scale as $candidate)if(abs($candidate-$ratio)<abs($chosen-$ratio))$chosen=$candidate;$matrix[$i][$j]=$chosen;$matrix[$j][$i]=1/$chosen;}
$ahp=hitungAHP($matrix);$weightMap=[];foreach($criteria as $i=>$criterion)$weightMap[(int)$criterion['id']]=$ahp['bobot'][$i];
$start=microtime(true);$actual=hitungTOPSIS($alternatives,$criteria,$weightMap);$elapsed=(microtime(true)-$start)*1000;
$expected=independentTopsis($alternatives,$criteria,$weightMap);$actualRanking=$actual['ranking'];
if(count($actualRanking)!==996||count($expected)!==996)throw new RuntimeException('TOPSIS tidak menghasilkan 996 ranking.');
$maxError=0.0;
foreach($expected as $i=>$row){
    if($row['kode']!==$actualRanking[$i]['kode']||$row['peringkat']!==$actualRanking[$i]['peringkat'])throw new RuntimeException('Kode/urutan ranking berbeda pada posisi '.($i+1).'.');
    foreach(['nilai_v','d_plus','d_minus'] as $field)$maxError=max($maxError,abs($row[$field]-(float)$actualRanking[$i][$field]));
}
if($maxError>1e-9)throw new RuntimeException('Hasil TOPSIS berbeda dari hitung independen, error maksimum '.$maxError.'.');
echo 'PASS: TOPSIS 996 alternatif cocok dengan implementasi independen; max_error='.sprintf('%.12g',$maxError).'; CR='.number_format($ahp['cr'],9,'.','').'; '.number_format($elapsed,2,'.','').' ms; top10='.implode(',',array_column(array_slice($actualRanking,0,10),'kode')).PHP_EOL;
if($elapsed>=2000)throw new RuntimeException('TOPSIS melewati batas 2 detik.');
