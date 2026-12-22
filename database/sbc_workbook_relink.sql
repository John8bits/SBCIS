-- Restore checked SBC links after reimporting the same workbook.
-- Select the SBCIS database in phpMyAdmin before importing this file.
-- The statement only inserts missing evidence links. It preserves all import history.
-- A different file fingerprint or a changed source row requires checking the original workbook.
INSERT INTO sbc_workbook_entries
    (row_id, source_sha256, sbc_cell, capacity, capacity_type, note_range,
     source_note, foundation_depth_m, footing_width_m, width_limit, checked_at)
SELECT candidate.row_id, candidate.source_sha256, candidate.sbc_cell, candidate.capacity,
       candidate.capacity_type, candidate.note_range, candidate.source_note,
       candidate.foundation_depth_m, candidate.footing_width_m, candidate.width_limit, candidate.checked_at
FROM (
    SELECT current_row.row_id, evidence.source_sha256, evidence.sbc_cell, evidence.capacity,
           evidence.capacity_type, evidence.note_range, evidence.source_note,
           evidence.foundation_depth_m, evidence.footing_width_m, evidence.width_limit, evidence.checked_at,
           ROW_NUMBER() OVER (PARTITION BY current_row.row_id ORDER BY evidence.row_id DESC) AS match_rank
    FROM municipality_dataset_rows AS current_row
    JOIN municipality_dataset_imports AS current_import ON current_import.import_id = current_row.import_id
    JOIN municipality_dataset_rows AS prior_row
      ON prior_row.borehole_id = current_row.borehole_id
     AND prior_row.soil_layer_id = current_row.soil_layer_id
     AND prior_row.source_sheet = current_row.source_sheet
     AND prior_row.source_row = current_row.source_row
     AND prior_row.is_current = 0 AND prior_row.active_eligible = 1
    JOIN municipality_dataset_imports AS prior_import ON prior_import.import_id = prior_row.import_id
    JOIN sbc_workbook_entries AS evidence ON evidence.row_id = prior_row.row_id
    JOIN boreholes AS b ON b.borehole_id = current_row.borehole_id AND b.archived_at IS NULL
    JOIN soil_layers AS l ON l.soil_layer_id = current_row.soil_layer_id AND l.borehole_id = b.borehole_id
    LEFT JOIN sbc_workbook_entries AS existing ON existing.row_id = current_row.row_id
    WHERE current_row.is_current = 1 AND current_row.active_eligible = 1 AND existing.row_id IS NULL
      AND CAST(current_import.source_sha256 AS BINARY) = prior_import.source_sha256
      AND CAST(current_import.source_sha256 AS BINARY) = evidence.source_sha256
      AND CAST(current_row.group_key AS BINARY) = prior_row.group_key
      AND CAST(current_row.source_sheet AS BINARY) = prior_row.source_sheet
      AND CAST(current_row.municipality AS BINARY) = prior_row.municipality
      AND CAST(current_row.barangay AS BINARY) = prior_row.barangay
      AND CAST(current_row.project AS BINARY) = prior_row.project
      AND CAST(current_row.borehole_label AS BINARY) = prior_row.borehole_label
      AND CAST(current_row.latitude_raw AS BINARY) = prior_row.latitude_raw
      AND CAST(current_row.longitude_raw AS BINARY) = prior_row.longitude_raw
      AND CAST(current_row.depth_raw AS BINARY) = prior_row.depth_raw
      AND CAST(current_row.soil_classification AS BINARY) = prior_row.soil_classification
      AND CAST(current_row.spt_raw AS BINARY) = prior_row.spt_raw
      AND CAST(current_row.bearing_capacity_raw AS BINARY) = prior_row.bearing_capacity_raw
      AND CAST(current_row.foundation_condition AS BINARY) = prior_row.foundation_condition
      AND CAST(b.source_worksheet AS BINARY) = current_row.source_sheet
      AND CAST(b.source_borehole_id AS BINARY) = current_row.borehole_label
      AND CAST(b.source_project AS BINARY) = current_row.project
      AND CAST(b.source_barangay AS BINARY) = current_row.barangay
      AND CAST(l.source_depth_text AS BINARY) = current_row.depth_raw
      AND CAST(l.source_foundation AS BINARY) = current_row.foundation_condition
      AND l.bearing_capacity_kpa = evidence.capacity
) AS candidate
WHERE candidate.match_rank = 1;

SELECT ROW_COUNT() AS restored_workbook_links;
