-- Additive reference matrix used to reproduce the 50-alternative SPS workbook.
-- This table does not change the smartphone inventory or the regular ratings.
CREATE TABLE IF NOT EXISTS sps_reference_topsis (
    alternatif_id INT NOT NULL PRIMARY KEY,
    kode_sps VARCHAR(10) NOT NULL UNIQUE,
    merek_sps VARCHAR(50) NOT NULL,
    model_sps VARCHAR(150) NOT NULL,
    c1_harga DECIMAL(15,2) NOT NULL,
    c2_ram DECIMAL(10,2) NOT NULL,
    c3_baterai DECIMAL(10,2) NOT NULL,
    c4_kamera DECIMAL(10,2) NOT NULL,
    c5_prosesor DECIMAL(10,2) NOT NULL,
    c6_berat DECIMAL(10,2) NOT NULL,
    CONSTRAINT fk_sps_reference_alternatif
        FOREIGN KEY (alternatif_id) REFERENCES alternatif(id) ON DELETE CASCADE,
    INDEX idx_sps_reference_code (kode_sps)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
