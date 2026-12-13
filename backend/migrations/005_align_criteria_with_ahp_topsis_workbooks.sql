-- Keep C7 and its saved values for audit/history, but exclude it from new
-- AHP-TOPSIS calculations to match both AHP-TOPSIS reference workbooks (C1-C6).
-- Existing AHP weights were calculated for the previous active-criteria set.
START TRANSACTION;

UPDATE kriteria
SET status_aktif = 0
WHERE kode = 'C7' AND status_aktif <> 0;

UPDATE ahp_bobot
SET status = 'kedaluwarsa'
WHERE status <> 'kedaluwarsa';

COMMIT;
