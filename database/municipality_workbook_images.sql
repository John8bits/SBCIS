-- Apply once after municipality_dataset_migration.sql and municipality_import_modes_migration.sql.
CREATE TABLE IF NOT EXISTS municipality_workbook_images (
    image_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    import_id BIGINT UNSIGNED NOT NULL,
    group_key CHAR(64) NOT NULL,
    source_row INT UNSIGNED NOT NULL,
    mime ENUM('image/png','image/jpeg') NOT NULL,
    image_bytes MEDIUMBLOB NOT NULL,
    related_groups JSON NULL,
    KEY idx_municipality_workbook_image_group (import_id, group_key),
    CONSTRAINT fk_municipality_workbook_image_import FOREIGN KEY (import_id)
        REFERENCES municipality_dataset_imports(import_id),
    CHECK (OCTET_LENGTH(image_bytes) BETWEEN 1 AND 5242880)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE municipality_dataset_rows ADD COLUMN source_no VARCHAR(64) NOT NULL DEFAULT '';
