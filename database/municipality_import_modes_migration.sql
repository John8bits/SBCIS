-- Apply after municipality_dataset_migration.sql. Existing active records are preserved.
ALTER TABLE municipality_dataset_rows
    ADD COLUMN is_current TINYINT(1) NOT NULL DEFAULT 1,
    ADD INDEX idx_municipality_current_sheet (is_current, source_sheet, source_row);

UPDATE municipality_dataset_rows
SET is_current = (import_id = (SELECT active_import_id FROM municipality_dataset_state WHERE state_id = 1));

ALTER TABLE municipality_dataset_imports
    ADD COLUMN import_mode VARCHAR(20) NOT NULL DEFAULT 'replace_all',
    ADD COLUMN selected_sheets JSON NULL,
    ADD COLUMN preview_json JSON NULL;
