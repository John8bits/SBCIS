CREATE TABLE IF NOT EXISTS sbc_interpolation_sites (
    project_id INT UNSIGNED NOT NULL,
    condition_key CHAR(64) NOT NULL,
    signature CHAR(64) NOT NULL,
    borehole_id INT UNSIGNED NOT NULL,
    report_id INT UNSIGNED NOT NULL,
    position SMALLINT UNSIGNED NOT NULL,
    approved_by INT UNSIGNED NOT NULL,
    approved_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (project_id, condition_key),
    FOREIGN KEY (project_id,borehole_id) REFERENCES sbc_memberships(project_id,borehole_id) ON DELETE CASCADE,
    FOREIGN KEY (report_id,position) REFERENCES sbc_conditions(report_id,position) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
