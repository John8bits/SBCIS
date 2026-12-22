-- Apply once after a database backup. No rows are removed by this migration.
-- Import replacement itself is transactional in MunicipalityDatasetService.
ALTER TABLE boreholes
    MODIFY latitude DECIMAL(10,7) NULL,
    MODIFY longitude DECIMAL(10,7) NULL,
    ADD COLUMN source_dataset_id BIGINT UNSIGNED NULL,
    ADD COLUMN source_worksheet VARCHAR(80) NULL,
    ADD COLUMN source_borehole_id VARCHAR(100) NULL,
    ADD COLUMN source_project VARCHAR(255) NULL,
    ADD COLUMN source_barangay VARCHAR(160) NULL,
    ADD COLUMN coordinate_status VARCHAR(20) NULL;

ALTER TABLE soil_layers
    ADD COLUMN source_depth_text VARCHAR(64) NULL,
    ADD COLUMN source_spt_text VARCHAR(120) NULL,
    ADD COLUMN source_foundation TEXT NULL,
    ADD COLUMN source_row INT UNSIGNED NULL;

CREATE TABLE municipality_dataset_imports (
    import_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    source_file VARCHAR(255) NOT NULL,
    source_sha256 CHAR(64) NOT NULL,
    imported_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    imported_by INT UNSIGNED NULL,
    source_sheets JSON NOT NULL,
    source_rows INT UNSIGNED NOT NULL,
    active_rows INT UNSIGNED NOT NULL,
    borehole_count INT UNSIGNED NOT NULL,
    gis_borehole_count INT UNSIGNED NOT NULL,
    issue_count INT UNSIGNED NOT NULL,
    status VARCHAR(16) NOT NULL DEFAULT 'active',
    KEY idx_municipality_import_status (status, imported_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE municipality_dataset_state (
    state_id TINYINT UNSIGNED PRIMARY KEY,
    active_import_id BIGINT UNSIGNED NULL,
    revision BIGINT UNSIGNED NOT NULL DEFAULT 0,
    CONSTRAINT fk_municipality_state_import FOREIGN KEY (active_import_id)
        REFERENCES municipality_dataset_imports(import_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO municipality_dataset_state (state_id, active_import_id, revision) VALUES (1, NULL, 0);

CREATE TABLE municipality_dataset_rows (
    row_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    import_id BIGINT UNSIGNED NOT NULL,
    source_sheet VARCHAR(80) NOT NULL,
    source_row INT UNSIGNED NOT NULL,
    group_key CHAR(64) NOT NULL,
    municipality VARCHAR(120) NOT NULL,
    barangay VARCHAR(160) NOT NULL,
    project VARCHAR(255) NOT NULL,
    borehole_label VARCHAR(100) NOT NULL,
    latitude_raw VARCHAR(64) NOT NULL,
    longitude_raw VARCHAR(64) NOT NULL,
    depth_raw VARCHAR(64) NOT NULL,
    soil_classification TEXT NOT NULL,
    spt_raw VARCHAR(120) NOT NULL,
    bearing_capacity_raw VARCHAR(64) NOT NULL,
    foundation_condition TEXT NOT NULL,
    active_eligible TINYINT(1) NOT NULL,
    coordinate_status VARCHAR(20) NOT NULL,
    issue_json JSON NOT NULL,
    borehole_id INT UNSIGNED NULL,
    soil_layer_id INT UNSIGNED NULL,
    UNIQUE KEY uq_municipality_source (import_id, source_sheet, source_row),
    KEY idx_municipality_rows_location (import_id, source_sheet, barangay),
    KEY idx_municipality_rows_borehole (import_id, borehole_label),
    CONSTRAINT fk_municipality_row_import FOREIGN KEY (import_id)
        REFERENCES municipality_dataset_imports(import_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE municipality_dataset_backups (
    backup_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    replacement_import_id BIGINT UNSIGNED NOT NULL,
    source_table VARCHAR(20) NOT NULL,
    source_id INT UNSIGNED NOT NULL,
    row_json JSON NOT NULL,
    captured_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_municipality_backup (replacement_import_id, source_table, source_id),
    CONSTRAINT fk_municipality_backup_import FOREIGN KEY (replacement_import_id)
        REFERENCES municipality_dataset_imports(import_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE boreholes
    ADD INDEX idx_borehole_source_dataset (source_dataset_id),
    ADD CONSTRAINT fk_borehole_source_dataset FOREIGN KEY (source_dataset_id)
        REFERENCES municipality_dataset_imports(import_id);
