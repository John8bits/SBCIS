-- Standalone reference dataset. No foreign keys, triggers, or GIS dependencies.
CREATE TABLE IF NOT EXISTS compiled_data_records (
    compiled_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    sheet_name VARCHAR(16) NOT NULL,
    source_row INT UNSIGNED NOT NULL,
    municipality VARCHAR(120) NOT NULL,
    barangay VARCHAR(160) NOT NULL,
    borehole_id VARCHAR(100) NOT NULL,
    latitude VARCHAR(64) NOT NULL,
    longitude VARCHAR(64) NOT NULL,
    depth_m VARCHAR(64) NOT NULL,
    soil_classification TEXT NOT NULL,
    spt_n_value VARCHAR(120) NOT NULL,
    bearing_capacity_kpa VARCHAR(64) NOT NULL,
    foundation_condition TEXT NOT NULL,
    record_hash BINARY(32) NOT NULL,
    UNIQUE KEY uq_compiled_record (sheet_name, record_hash),
    KEY idx_compiled_location (sheet_name, municipality, barangay),
    KEY idx_compiled_borehole (sheet_name, borehole_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Stable keys keep existing record IDs and historical Sheet3/DP1 links intact.
CREATE TABLE IF NOT EXISTS compiled_data_sheets (
    sheet_id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    sheet_key VARCHAR(16) NOT NULL UNIQUE,
    sheet_label VARCHAR(80) NOT NULL UNIQUE,
    revision INT UNSIGNED NOT NULL DEFAULT 0,
    imported_at DATETIME NULL,
    imported_by INT UNSIGNED NULL,
    source_file VARCHAR(255) NULL,
    source_worksheet VARCHAR(80) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
