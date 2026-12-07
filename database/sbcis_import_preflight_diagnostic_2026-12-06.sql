-- READ-ONLY diagnostic for the blocked 2026-12-06 import preflight.
-- Run in phpMyAdmin with the same SBCIS database selected. It changes no data.
SELECT
  DATABASE() AS selected_database,
  (SELECT COUNT(*) FROM system_revisions WHERE revision_name='interpolation_source') AS interpolation_revision_rows,
  (SELECT MAX(revision_value) FROM system_revisions WHERE revision_name='interpolation_source') AS interpolation_revision,
  (SELECT COUNT(*) FROM information_schema.TRIGGERS
    WHERE TRIGGER_SCHEMA=DATABASE() AND EVENT_MANIPULATION='INSERT'
      AND EVENT_OBJECT_TABLE IN ('boreholes','soil_layers')
      AND ACTION_STATEMENT LIKE '%system_revisions%') AS preflight_revision_insert_trigger_count,
  (SELECT GROUP_CONCAT(CONCAT(TRIGGER_NAME, ' [', EVENT_OBJECT_TABLE, ']') ORDER BY EVENT_OBJECT_TABLE SEPARATOR ', ')
    FROM information_schema.TRIGGERS
    WHERE TRIGGER_SCHEMA=DATABASE() AND EVENT_MANIPULATION='INSERT'
      AND EVENT_OBJECT_TABLE IN ('boreholes','soil_layers')) AS visible_borehole_layer_insert_triggers,
  (SELECT COUNT(*) FROM information_schema.TABLES
    WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('municipalities','barangays','boreholes','soil_layers','system_revisions')
      AND ENGINE='InnoDB') AS required_innodb_table_count,
  (SELECT GROUP_CONCAT(CONCAT(TABLE_NAME, '=', COALESCE(ENGINE,'NULL')) ORDER BY TABLE_NAME SEPARATOR ', ')
    FROM information_schema.TABLES
    WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('municipalities','barangays','boreholes','soil_layers','system_revisions')) AS table_engines;
