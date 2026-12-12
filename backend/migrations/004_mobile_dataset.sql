-- Additive schema for the normalized November 2026 smartphone dataset.
-- Apply to the existing database only; this migration preserves all current rows.
ALTER TABLE alternatif
    ADD COLUMN IF NOT EXISTS front_camera_mp DECIMAL(8,2) NULL,
    ADD COLUMN IF NOT EXISTS screen_size_inch DECIMAL(6,2) NULL,
    ADD COLUMN IF NOT EXISTS price_basis VARCHAR(255) NULL,
    ADD COLUMN IF NOT EXISTS data_status VARCHAR(120) NULL,
    ADD COLUMN IF NOT EXISTS estimated_cells TEXT NULL,
    ADD COLUMN IF NOT EXISTS verification_source_url VARCHAR(500) NULL,
    ADD COLUMN IF NOT EXISTS dataset_key CHAR(64) NULL,
    ADD COLUMN IF NOT EXISTS c7_estimated TINYINT(1) NOT NULL DEFAULT 0;

ALTER TABLE hasil_ranking
    ADD COLUMN IF NOT EXISTS snapshot_json LONGTEXT NULL;

CREATE TABLE IF NOT EXISTS chipset_scores (
    id INT AUTO_INCREMENT PRIMARY KEY,
    chipset VARCHAR(150) NOT NULL UNIQUE,
    score DECIMAL(5,2) NOT NULL,
    is_estimated TINYINT(1) NOT NULL DEFAULT 1,
    basis VARCHAR(255) NOT NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
