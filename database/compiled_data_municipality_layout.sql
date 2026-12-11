-- Optional workbook metadata for the municipality sheets.
ALTER TABLE compiled_data_records
    ADD COLUMN source_number VARCHAR(64) NULL,
    ADD COLUMN source_project TEXT NULL;

ALTER TABLE compiled_data_sheets
    ADD COLUMN workbook_barangays SMALLINT UNSIGNED NULL,
    ADD COLUMN workbook_boreholes SMALLINT UNSIGNED NULL;
