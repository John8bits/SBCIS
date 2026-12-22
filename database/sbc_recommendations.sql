-- MySQL 8.0.16+. Apply after municipality_dataset_migration and municipality_import_modes_migration.
-- No project membership or engineering values are inferred from imported data.
CREATE TABLE IF NOT EXISTS sbc_projects (
    project_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    location VARCHAR(255) NOT NULL DEFAULT '',
    UNIQUE KEY project_identity (name, location),
    CHECK (CHAR_LENGTH(TRIM(name)) > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS sbc_memberships (
    borehole_id INT UNSIGNED PRIMARY KEY,
    project_id INT UNSIGNED NOT NULL,
    UNIQUE KEY project_member (project_id, borehole_id),
    FOREIGN KEY (borehole_id) REFERENCES boreholes(borehole_id) ON DELETE CASCADE,
    FOREIGN KEY (project_id) REFERENCES sbc_projects(project_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS sbc_reports (
    report_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    project_id INT UNSIGNED NOT NULL,
    borehole_id INT UNSIGNED NULL,
    source_reference VARCHAR(255) NOT NULL DEFAULT '',
    version INT UNSIGNED NOT NULL DEFAULT 1,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY report_scope (project_id, (IFNULL(borehole_id, 0))),
    FOREIGN KEY (project_id) REFERENCES sbc_projects(project_id),
    FOREIGN KEY (project_id, borehole_id) REFERENCES sbc_memberships(project_id, borehole_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS sbc_conditions (
    report_id INT UNSIGNED NOT NULL,
    position SMALLINT UNSIGNED NOT NULL,
    foundation_depth DECIMAL(20,9),
    footing_width DECIMAL(20,9),
    foundation_type VARCHAR(160) NOT NULL,
    capacity DECIMAL(20,9) NOT NULL,
    capacity_type ENUM('Allowable','Ultimate','Unspecified') NOT NULL,
    conditions_text TEXT NOT NULL,
    remarks TEXT NOT NULL,
    -- Retain the number of fractional digits actually reported, including trailing zeros.
    decimal_places CHAR(3) NOT NULL,
    PRIMARY KEY (report_id, position),
    FOREIGN KEY (report_id) REFERENCES sbc_reports(report_id) ON DELETE CASCADE,
    CHECK (foundation_depth >= 0 AND footing_width > 0 AND capacity > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS sbc_pages (
    page_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    report_id INT UNSIGNED NOT NULL,
    position SMALLINT UNSIGNED NOT NULL,
    is_public TINYINT UNSIGNED NOT NULL DEFAULT 0,
    mime ENUM('image/jpeg','image/png') NOT NULL,
    image_bytes MEDIUMBLOB NOT NULL,
    UNIQUE KEY page_order (report_id, position),
    FOREIGN KEY (report_id) REFERENCES sbc_reports(report_id) ON DELETE CASCADE,
    CHECK (is_public IN (0,1) AND OCTET_LENGTH(image_bytes) BETWEEN 1 AND 5242880)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
