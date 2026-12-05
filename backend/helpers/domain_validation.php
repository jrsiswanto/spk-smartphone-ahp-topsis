<?php

function maxPlausibleCriterionValue(array $criterion): float {
    $label = strtolower(($criterion['nama'] ?? '') . ' ' . ($criterion['satuan'] ?? ''));
    if (str_contains($label, 'rupiah') || str_contains($label, 'harga')) return 1000000000;
    if (str_contains($label, 'ram') || preg_match('/\bgb\b/', $label)) return 1024;
    if (str_contains($label, 'baterai') || str_contains($label, 'mah')) return 50000;
    if (str_contains($label, 'kamera') || str_contains($label, 'mp')) return 1000;
    if (str_contains($label, 'berat') || str_contains($label, 'gram')) return 10000;
    return 1000000000;
}

function validateCriterionValue($value, array $criterion): ?string {
    if (!is_numeric($value)) return 'harus berupa angka';
    $number = (float)$value;
    if (!is_finite($number) || $number <= 0) return 'harus angka positif dan terbatas';
    $maximum = maxPlausibleCriterionValue($criterion);
    if ($number > $maximum) return "melebihi batas masuk akal {$maximum} {$criterion['satuan']}";
    if (str_contains(strtolower($criterion['satuan']), 'gb') && floor($number) !== $number) return 'harus bilangan bulat dalam GB';
    return null;
}

function normalizeActiveCriterionValues(PdoCompatConnection $conn, array $values): array {
    $criteria=[]; $query=$conn->query('SELECT id,nama,satuan FROM kriteria WHERE status_aktif=1');
    while($row=$query->fetch_assoc()) $criteria[(int)$row['id']]=$row;
    $normalized=[];
    foreach($values as $key=>$value){
        $id=(int)$key;
        if($id<=0 || !isset($criteria[$id])) throw new InvalidArgumentException('Nilai harus merujuk pada kriteria aktif yang tersedia.');
        if($value==='' || $value===null) continue;
        $reason=validateCriterionValue($value,$criteria[$id]);
        if($reason) throw new InvalidArgumentException("Nilai {$criteria[$id]['nama']} {$reason}.");
        $normalized[$id]=(float)$value;
    }
    return $normalized;
}

function validateImportHeaders(array $rawHeaders, array $criteria, array $baseRequired): array {
    $headers = array_map(static fn($h) => strtolower(trim(preg_replace('/^\xEF\xBB\xBF/', '', (string)$h))), $rawHeaders);
    $errors = [];
    if (count($headers) !== count(array_unique($headers))) $errors[] = ['baris' => 1, 'alasan' => 'Nama kolom duplikat.'];
    $map = [];
    foreach ($baseRequired as $column) {
        $index = array_search($column, $headers, true);
        if ($index === false) $errors[] = ['baris' => 1, 'alasan' => "Kolom wajib '{$column}' tidak ditemukan."];
        else $map[$column] = $index;
    }
    $criterionMap = [];
    foreach ($criteria as $criterion) {
        $index = false;
        foreach ($headers as $i => $header) {
            if ($header === strtolower($criterion['kode']) || $header === strtolower($criterion['nama'])) $index = $i;
        }
        if ($index === false) $errors[] = ['baris' => 1, 'alasan' => "Kolom nilai untuk kriteria {$criterion['kode']} ({$criterion['nama']}) wajib tersedia."];
        else $criterionMap[$index] = $criterion;
    }
    foreach ($headers as $index => $header) {
        if (in_array($index, $map, true) || isset($criterionMap[$index])) continue;
        $errors[] = ['baris' => 1, 'alasan' => "Kolom '{$header}' tidak dikenal."];
    }
    return [$map, $criterionMap, $errors];
}

function validateSmartphoneImportRows(PdoCompatConnection $conn, array $rows, array $criteria): array {
    [$base, $criterionColumns, $errors] = validateImportHeaders($rows[0] ?? [], $criteria, ['kode','merek','model','chipset','tahun_rilis']);
    $known = [];
    $existing = $conn->query('SELECT UPPER(kode) AS kode FROM alternatif');
    while ($item = $existing->fetch_assoc()) $known[$item['kode']] = true;
    $records = []; $seen = [];
    foreach (array_slice($rows, 1, null, true) as $index => $row) {
        $line = $index + 1;
        if (count(array_filter($row, static fn($v) => trim((string)$v) !== '')) === 0) continue;
        if (count($row) !== count($rows[0])) $errors[] = ['baris'=>$line,'alasan'=>'Jumlah kolom pada baris ini tidak sesuai dengan header.'];
        $record = [];
        foreach (['kode','merek','model','chipset'] as $field) $record[$field] = trim((string)($row[$base[$field] ?? -1] ?? ''));
        $record['kode'] = strtoupper($record['kode']);
        $year = trim((string)($row[$base['tahun_rilis'] ?? -1] ?? ''));
        foreach (['kode','merek','model','chipset'] as $field) if ($record[$field] === '') $errors[] = ['baris'=>$line,'kode'=>$record['kode'] ?: '-','alasan'=>"Kolom {$field} wajib diisi."];
        if (!ctype_digit($year) || (int)$year < 2000 || (int)$year > 2100) $errors[] = ['baris'=>$line,'kode'=>$record['kode'],'alasan'=>'Tahun rilis harus bilangan bulat antara 2000-2100.'];
        else $record['tahun_rilis'] = (int)$year;
        if ($record['kode'] !== '' && (isset($known[$record['kode']]) || isset($seen[$record['kode']]))) $errors[] = ['baris'=>$line,'kode'=>$record['kode'],'alasan'=>'Kode smartphone sudah digunakan atau duplikat dalam file.'];
        $seen[$record['kode']] = true;
        $record['nilai'] = [];
        foreach ($criterionColumns as $column => $criterion) {
            $raw = trim((string)($row[$column] ?? ''));
            $reason = $raw === '' ? 'wajib diisi' : validateCriterionValue(str_replace(' ', '', $raw), $criterion);
            if ($reason) $errors[] = ['baris'=>$line,'kode'=>$record['kode'],'alasan'=>"Nilai {$criterion['nama']} {$reason}."];
            else $record['nilai'][(int)$criterion['id']] = (float)$raw;
        }
        $records[] = $record;
    }
    if (!$records) $errors[] = ['baris'=>2,'alasan'=>'File tidak memiliki baris data.'];
    return ['records'=>$records,'errors'=>$errors];
}

function validateNilaiImportRows(PdoCompatConnection $conn, array $rows, array $criteria): array {
    [$base, $criterionColumns, $errors] = validateImportHeaders($rows[0] ?? [], $criteria, ['kode']);
    $alternatives = [];
    $result = $conn->query('SELECT id, UPPER(kode) AS kode FROM alternatif WHERE status_aktif = 1');
    while ($item = $result->fetch_assoc()) $alternatives[$item['kode']] = (int)$item['id'];
    $records=[]; $seen=[];
    foreach (array_slice($rows, 1, null, true) as $index=>$row) {
        $line=$index+1;
        if (count(array_filter($row, static fn($v)=>trim((string)$v)!==''))===0) continue;
        if (count($row) !== count($rows[0])) $errors[]=['baris'=>$line,'alasan'=>'Jumlah kolom pada baris ini tidak sesuai dengan header.'];
        $code=strtoupper(trim((string)($row[$base['kode']??-1]??'')));
        if (!isset($alternatives[$code])) $errors[]=['baris'=>$line,'kode'=>$code?:'-','alasan'=>'Kode smartphone tidak ditemukan atau tidak aktif.'];
        if (isset($seen[$code])) $errors[]=['baris'=>$line,'kode'=>$code,'alasan'=>'Kode smartphone duplikat di dalam file.'];
        $seen[$code]=true; $values=[];
        foreach ($criterionColumns as $column=>$criterion) {
            $raw=trim((string)($row[$column]??''));
            $reason=$raw===''?'wajib diisi':validateCriterionValue(str_replace(' ','',$raw),$criterion);
            if ($reason) $errors[]=['baris'=>$line,'kode'=>$code,'alasan'=>"Nilai {$criterion['nama']} {$reason}."];
            else $values[(int)$criterion['id']]=(float)$raw;
        }
        $records[]=['kode'=>$code,'alternatif_id'=>$alternatives[$code]??null,'nilai'=>$values];
    }
    if (!$records) $errors[]=['baris'=>2,'alasan'=>'File tidak memiliki baris data.'];
    return ['records'=>$records,'errors'=>$errors];
}
