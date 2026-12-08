-- Restore Compiled Data sheet metadata after records were imported without the
-- companion metadata migration. This file touches only compiled_data_sheets.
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

INSERT IGNORE INTO compiled_data_sheets (sheet_key, sheet_label)
SELECT 'Sheet3', 'Sheet3'
WHERE EXISTS (SELECT 1 FROM compiled_data_records WHERE sheet_name = 'Sheet3');

INSERT IGNORE INTO compiled_data_sheets (sheet_key, sheet_label)
SELECT 'dp 1', 'DP1'
WHERE EXISTS (SELECT 1 FROM compiled_data_records WHERE sheet_name = 'dp 1');

INSERT IGNORE INTO compiled_data_sheets (sheet_key, sheet_label)
SELECT DISTINCT r.sheet_name, r.sheet_name
FROM compiled_data_records r
WHERE r.sheet_name NOT IN ('Sheet3', 'dp 1')
  AND NOT EXISTS (SELECT 1 FROM compiled_data_sheets s WHERE s.sheet_key = r.sheet_name);
