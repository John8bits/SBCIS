-- Source evidence only. A workbook check never creates a report or a project membership.
CREATE TABLE IF NOT EXISTS sbc_workbook_entries (
    row_id BIGINT UNSIGNED PRIMARY KEY,
    source_sha256 CHAR(64) NOT NULL,
    sbc_cell VARCHAR(16) NOT NULL,
    capacity DECIMAL(20,9) NOT NULL,
    capacity_type ENUM('Allowable','Unspecified') NOT NULL,
    note_range VARCHAR(32) NULL,
    source_note TEXT NOT NULL,
    foundation_depth_m VARCHAR(24) NULL,
    footing_width_m VARCHAR(24) NULL,
    width_limit BOOLEAN NOT NULL DEFAULT FALSE,
    checked_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (row_id) REFERENCES municipality_dataset_rows(row_id) ON DELETE CASCADE,
    CHECK (capacity > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
