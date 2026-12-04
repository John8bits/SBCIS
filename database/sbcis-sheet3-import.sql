-- SBCIS Sheet3 batch from the reviewed COMPILED DATA.xlsx copy.
-- Site and coordinate fields shown on the first row of a borehole apply to that
-- borehole's later depth rows in the same site. Coordinates remain specific to
-- each borehole ID. Every staged layer joins to its own borehole via borehole_row.
-- The same source rule applies to dp 1. Dinahugan (BH-1 and BH-2, rows 2-21)
-- has no coordinates. This batch excludes Dinahugan and the rest of dp 1.
-- Run the whole script in MySQL 8 with the intended schema selected.
-- Default inserts 12 Sheet3 boreholes with individually listed coordinates.
-- Borehole depth is the deepest documented interval end, not the drilling termination depth.
-- Client rule: use 0 to the first listed depth, then use consecutive values as layer endpoints.
-- Maslog retains the explicit 1.05-1.50 m ranges. Esperanza and Cogon are inactive pending shared-coordinate review.
-- The audit receipt is tied to the batch key. Use the same key for emergency rollback.
-- Use a new batch key for a later selection. Retain the receipt and a database backup.
SET @sbcis_action = 'import';           -- preview | import | rollback
SET @sbcis_batch = 'sheet3-depths-20261202-01';
SET @sbcis_allow_shared_coordinates = 0;
SET @sbcis_rollback_confirmation = ''; -- For rollback, type the exact batch key here.

DROP TEMPORARY TABLE IF EXISTS sbcis_sheet3_boreholes, sbcis_sheet3_layers, sbcis_sheet3_targets;

CREATE TEMPORARY TABLE sbcis_sheet3_boreholes (
    sheet_row INT PRIMARY KEY,
    borehole_code VARCHAR(50) NOT NULL UNIQUE,
    municipality VARCHAR(100) NOT NULL,
    barangay VARCHAR(100) NOT NULL,
    latitude DECIMAL(10,7) NOT NULL,
    longitude DECIMAL(10,7) NOT NULL,
    total_depth_m DECIMAL(8,2),
    include_row BOOLEAN NOT NULL
);
INSERT INTO sbcis_sheet3_boreholes VALUES
    (2, 'ANAHAWAN-CAPACUHAN-BH-1', 'Anahawan', 'Capacuhan', 10.2911850, 125.2405450, 3.00, 1),
    (5, 'ANAHAWAN-CAPACUHAN-BH-2', 'Anahawan', 'Capacuhan', 10.2911730, 125.2406140, 3.00, 1),
    (8, 'ANAHAWAN-CAPACUHAN-BH-3', 'Anahawan', 'Capacuhan', 10.2911170, 125.2406400, 3.00, 1),
    (32, 'LILOAN-ANILAO-BH-1', 'Liloan', 'Anilao', 10.1527060, 125.1406420, 3.00, 1),
    (35, 'LILOAN-ANILAO-BH-2', 'Liloan', 'Anilao', 10.1526320, 125.1405860, 3.00, 1),
    (38, 'LILOAN-ANILAO-BH-3', 'Liloan', 'Anilao', 10.1525380, 125.1405100, 3.00, 1),
    (42, 'BONTOC-ESPERANZA-BH-1', 'Bontoc', 'Esperanza', 10.3586111, 124.9302778, 3.00, 0),
    (45, 'BONTOC-ESPERANZA-BH-2', 'Bontoc', 'Esperanza', 10.3586111, 124.9302778, 3.00, 0),
    (48, 'BONTOC-ESPERANZA-BH-3', 'Bontoc', 'Esperanza', 10.3586111, 124.9302778, 3.00, 0),
    (52, 'TOMAS-OPPUS-MASLOG-BH-1', 'Tomas Oppus', 'Maslog', 10.2788900, 124.9816830, 1.50, 1),
    (53, 'TOMAS-OPPUS-MASLOG-BH-2', 'Tomas Oppus', 'Maslog', 10.2789160, 124.9817450, 1.50, 1),
    (54, 'TOMAS-OPPUS-MASLOG-BH-3', 'Tomas Oppus', 'Maslog', 10.2789400, 124.9818020, 1.50, 1),
    (80, 'BONTOC-DIVISORIA-BH-1', 'Bontoc', 'Divisoria', 10.3419750, 124.9656420, 3.00, 1),
    (83, 'BONTOC-DIVISORIA-BH-2', 'Bontoc', 'Divisoria', 10.3420440, 124.9656890, 3.00, 1),
    (86, 'BONTOC-DIVISORIA-BH-3', 'Bontoc', 'Divisoria', 10.3421300, 124.9657340, 3.00, 1),
    (110, 'PINTUYAN-COGON-BH-1', 'Pintuyan', 'Cogon', 9.9130670, 125.2605700, 3.00, 0),
    (113, 'PINTUYAN-COGON-BH-2', 'Pintuyan', 'Cogon', 9.9130670, 125.2605700, 3.00, 0),
    (116, 'PINTUYAN-COGON-BH-3', 'Pintuyan', 'Cogon', 9.9130670, 125.2605700, 3.00, 0);

CREATE TEMPORARY TABLE sbcis_sheet3_layers (
    sheet_row INT PRIMARY KEY,
    borehole_row INT NOT NULL,
    layer_number INT NOT NULL,
    source_depth VARCHAR(20) NOT NULL,
    soil_type VARCHAR(100) NOT NULL,
    classification VARCHAR(100) NOT NULL,
    soil_description TEXT,
    spt INT UNSIGNED,
    capacity DECIMAL(10,2),
    depth_from_m DECIMAL(8,2),
    depth_to_m DECIMAL(8,2),
    UNIQUE (borehole_row, layer_number)
);
INSERT INTO sbcis_sheet3_layers VALUES
    (2, 2, 1, '1.5', 'sand', 'Silty Sand', NULL, 18.0, 75.0, 0.00, 1.5),
    (3, 2, 2, '2.0', 'sand', 'Silty Sand', NULL, 40.0, 100.0, 1.50, 2.0),
    (4, 2, 3, '3.0', 'sand', 'Silty Sand', NULL, 58.0, 175.0, 2.00, 3.0),
    (5, 5, 1, '1.5', 'sand', 'Silty Sand', 'Source foundation note: Recommended', 18.0, 75.0, 0.00, 1.5),
    (6, 5, 2, '2.0', 'sand', 'Silty Sand', 'Source foundation note: footing width should not more than 2.5 meters', 42.0, 100.0, 1.50, 2.0),
    (7, 5, 3, '3.0', 'sand', 'Silty Sand', NULL, 58.0, 175.0, 2.00, 3.0),
    (8, 8, 1, '1.5', 'sand', 'Silty Sand', NULL, 19.0, 75.0, 0.00, 1.5),
    (9, 8, 2, '2.0', 'sand', 'Silty Sand', NULL, 42.0, 100.0, 1.50, 2.0),
    (10, 8, 3, '3.0', 'sand', 'Silty Sand', NULL, 59.0, 175.0, 2.00, 3.0),
    (32, 32, 1, '1.5', 'silt', 'Sandy Silt', NULL, 28.0, 75.0, 0.00, 1.5),
    (33, 32, 2, '2.0', 'silt', 'Sandy Silt', NULL, 28.0, 100.0, 1.50, 2.0),
    (34, 32, 3, '3.0', 'silt', 'Sandy Silt', NULL, 41.0, 150.0, 2.00, 3.0),
    (35, 35, 1, '1.5', 'silt', 'Sandy Silt', 'Source foundation note: Recommended', 28.0, 75.0, 0.00, 1.5),
    (36, 35, 2, '2.0', 'silt', 'Sandy Silt', 'Source foundation note: footing width should not more than 2.5 meters', 28.0, 100.0, 1.50, 2.0),
    (37, 35, 3, '3.0', 'silt', 'Sandy Silt', NULL, 42.0, 150.0, 2.00, 3.0),
    (38, 38, 1, '1.5', 'silt', 'Sandy Silt', NULL, 29.0, 75.0, 0.00, 1.5),
    (39, 38, 2, '2.0', 'silt', 'Sandy Silt', NULL, 29.0, 100.0, 1.50, 2.0),
    (40, 38, 3, '3.0', 'silt', 'Sandy Silt', NULL, 42.0, 150.0, 2.00, 3.0),
    (42, 42, 1, '1.5', 'silt', 'Sandy Silt', NULL, 12.0, 70.0, 0.00, 1.5),
    (43, 42, 2, '2.0', 'silt', 'Sandy Silt', NULL, 12.0, 90.0, 1.50, 2.0),
    (44, 42, 3, '3.0', 'silt', 'Sandy Silt', NULL, 19.0, 130.0, 2.00, 3.0),
    (45, 45, 1, '1.5', 'silt', 'Sandy Silt', 'Source foundation note: Recommended', 12.0, 70.0, 0.00, 1.5),
    (46, 45, 2, '2.0', 'silt', 'Sandy Silt', 'Source foundation note: footing width should not more than 2.5 meters', 12.0, 90.0, 1.50, 2.0),
    (47, 45, 3, '3.0', 'silt', 'Sandy Silt', NULL, 19.0, 130.0, 2.00, 3.0),
    (48, 48, 1, '1.5', 'silt', 'Sandy Silt', NULL, 13.0, 70.0, 0.00, 1.5),
    (49, 48, 2, '2.0', 'silt', 'Sandy Silt', NULL, 13.0, 90.0, 1.50, 2.0),
    (50, 48, 3, '3.0', 'silt', 'Sandy Silt', NULL, 19.0, 130.0, 2.00, 3.0),
    (52, 52, 1, '1.05-1.5', 'silt', 'Clayey Silt', 'Source: Sheet3. Borehole depth field records the deepest documented interval end (1.50 m). Drilling termination depth was not supplied. Source foundation note: Applicable only to a width of 3.0m equal or less', 16.0, 140.0, 1.05, 1.5),
    (53, 53, 1, '1.05-1.5', 'silt', 'Clayey Silt', 'Source: Sheet3. Borehole depth field records the deepest documented interval end (1.50 m). Drilling termination depth was not supplied. Source foundation note: ISOLATED', 17.0, 140.0, 1.05, 1.5),
    (54, 54, 1, '1.05-1.5', 'silt', 'Clayey Silt', 'Source: Sheet3. Borehole depth field records the deepest documented interval end (1.50 m). Drilling termination depth was not supplied.', 19.0, 140.0, 1.05, 1.5),
    (80, 80, 1, '1.5', 'silt', 'Sandy Silt', NULL, 11.0, 70.0, 0.00, 1.5),
    (81, 80, 2, '2.0', 'silt', 'Sandy Silt', NULL, 11.0, 90.0, 1.50, 2.0),
    (82, 80, 3, '3.0', 'silt', 'Sandy Silt', NULL, 11.0, 100.0, 2.00, 3.0),
    (83, 83, 1, '1.5', 'silt', 'Sandy Silt', 'Source foundation note: Recommended', 11.0, 70.0, 0.00, 1.5),
    (84, 83, 2, '2.0', 'silt', 'Sandy Silt', 'Source foundation note: footing width should not more than 2.5 meters', 11.0, 90.0, 1.50, 2.0),
    (85, 83, 3, '3.0', 'silt', 'Sandy Silt', NULL, 12.0, 100.0, 2.00, 3.0),
    (86, 86, 1, '1.5', 'silt', 'Sandy Silt', NULL, 12.0, 70.0, 0.00, 1.5),
    (87, 86, 2, '2.0', 'silt', 'Sandy Silt', NULL, 12.0, 90.0, 1.50, 2.0),
    (88, 86, 3, '3.0', 'silt', 'Sandy Silt', NULL, 12.0, 100.0, 2.00, 3.0),
    (110, 110, 1, '1.5', 'silt', 'Sandy Silt', NULL, 35.0, 90.0, 0.00, 1.5),
    (111, 110, 2, '2.0', 'silt', 'Sandy Silt', NULL, 35.0, 110.0, 1.50, 2.0),
    (112, 110, 3, '3.0', 'silt', 'Sandy Silt', NULL, 43.0, 160.0, 2.00, 3.0),
    (113, 113, 1, '1.5', 'silt', 'Sandy Silt', 'Source foundation note: Recommended', 36.0, 90.0, 0.00, 1.5),
    (114, 113, 2, '2.0', 'silt', 'Sandy Silt', 'Source foundation note: footing width should not more than 2.5 meters', 36.0, 110.0, 1.50, 2.0),
    (115, 113, 3, '3.0', 'silt', 'Sandy Silt', NULL, 45.0, 160.0, 2.00, 3.0),
    (116, 116, 1, '1.5', 'silt', 'Sandy Silt', NULL, 38.0, 90.0, 0.00, 1.5),
    (117, 116, 2, '2.0', 'silt', 'Sandy Silt', NULL, 38.0, 110.0, 1.50, 2.0),
    (118, 116, 3, '3.0', 'silt', 'Sandy Silt', NULL, 47.0, 160.0, 2.00, 3.0);

-- Keep the documented depth conversion. Only enable held records once their coordinates are confirmed.
-- UPDATE sbcis_sheet3_boreholes SET total_depth_m = <verified_number>, include_row = 1 WHERE sheet_row = 52;
-- UPDATE sbcis_sheet3_layers SET depth_from_m = <verified_start>, depth_to_m = <verified_end> WHERE sheet_row = 2;

CREATE TEMPORARY TABLE sbcis_sheet3_targets (
    borehole_id INT UNSIGNED PRIMARY KEY,
    borehole_code VARCHAR(50) NOT NULL,
    sheet_row INT NOT NULL,
    expected_hash CHAR(64),
    actual_hash CHAR(64)
);

-- This one-off routine wraps write operations in a transaction and is removed after use.
-- If a client stops on a reported error, remove the routine with the final DROP statement.
DROP PROCEDURE IF EXISTS sbcis_sheet3_batch_20261202;
DELIMITER $$
CREATE PROCEDURE sbcis_sheet3_batch_20261202(
    IN batch_action VARCHAR(12), IN batch_key VARCHAR(80),
    IN allow_shared BOOLEAN, IN rollback_confirmation VARCHAR(80)
)
BEGIN
    DECLARE chosen INT DEFAULT 0;
    DECLARE affected INT DEFAULT 0;
    DECLARE locked_count INT DEFAULT 0;
    DECLARE lock_acquired INT DEFAULT 0;
    DECLARE lock_name VARCHAR(64);
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        IF lock_acquired = 1 THEN DO RELEASE_LOCK(lock_name); END IF;
        RESIGNAL;
    END;

    IF batch_action = 'preview' THEN
        SELECT h.sheet_row AS borehole_row, h.borehole_code, h.municipality, h.barangay,
               h.latitude, h.longitude, h.total_depth_m, h.include_row,
               l.sheet_row AS layer_row, l.source_depth, l.depth_from_m, l.depth_to_m,
               l.soil_type, l.classification, l.spt, l.capacity AS capacity_kpa
          FROM sbcis_sheet3_boreholes h JOIN sbcis_sheet3_layers l ON l.borehole_row = h.sheet_row
         ORDER BY h.sheet_row, l.layer_number;
    ELSE
        IF batch_action IS NULL OR batch_action NOT IN ('import', 'rollback')
           OR batch_key IS NULL OR batch_key NOT REGEXP '^[a-z0-9][a-z0-9-]{2,79}$' THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Invalid action or batch key.';
        END IF;
        SET lock_name = SHA2(CONCAT(DATABASE(), ':sbcis-spreadsheet-import'), 256);
        SELECT GET_LOCK(lock_name, 10) INTO lock_acquired;
        IF COALESCE(lock_acquired, 0) <> 1 THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Another spreadsheet batch is running. Try again.';
        END IF;
        SET TRANSACTION ISOLATION LEVEL READ COMMITTED;
        START TRANSACTION;

        IF batch_action = 'import' THEN
            SELECT COUNT(*) INTO chosen FROM sbcis_sheet3_boreholes WHERE include_row = 1;
            IF chosen = 0 THEN
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'No verified boreholes selected. Zero records inserted.';
            END IF;
            IF EXISTS (SELECT 1 FROM audit_log
                         WHERE entity_type = 'spreadsheet_batch' AND entity_id = batch_key) THEN
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Batch key already used. Check audit receipt.';
            END IF;
            IF EXISTS (
                SELECT 1 FROM sbcis_sheet3_boreholes h
                LEFT JOIN sbcis_sheet3_layers l ON l.borehole_row = h.sheet_row
                WHERE h.include_row = 1 AND (h.total_depth_m IS NULL OR h.total_depth_m <= 0
                    OR l.depth_from_m IS NULL OR l.depth_to_m IS NULL OR l.depth_from_m < 0
                    OR l.depth_to_m <= l.depth_from_m OR l.depth_to_m > h.total_depth_m)
            ) THEN
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Missing or invalid verified total depth or layer bounds.';
            END IF;
            IF EXISTS (
                SELECT 1 FROM (
                    SELECT l.depth_from_m, LAG(l.depth_to_m) OVER (
                        PARTITION BY l.borehole_row ORDER BY l.layer_number
                    ) AS previous_end
                    FROM sbcis_sheet3_layers l JOIN sbcis_sheet3_boreholes h ON h.sheet_row = l.borehole_row
                    WHERE h.include_row = 1
                ) ordered_layers WHERE depth_from_m < previous_end
            ) THEN
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'A selected borehole has overlapping or out-of-order layers.';
            END IF;
            IF EXISTS (
                SELECT 1 FROM sbcis_sheet3_boreholes h
                LEFT JOIN municipalities m ON m.municipality_name = h.municipality
                LEFT JOIN barangays b ON b.municipality_id = m.municipality_id AND b.barangay_name = h.barangay
                WHERE h.include_row = 1 AND b.barangay_id IS NULL
            ) THEN
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'A selected location is missing from the saved SBCIS directory.';
            END IF;
            IF EXISTS (
                SELECT 1 FROM sbcis_sheet3_boreholes h JOIN boreholes b ON b.borehole_code = h.borehole_code
                WHERE h.include_row = 1
            ) THEN
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Borehole ID already exists. No records were overwritten.';
            END IF;
            IF COALESCE(allow_shared, 0) <> 1 THEN
                IF EXISTS (SELECT 1 FROM sbcis_sheet3_boreholes WHERE include_row = 1
                            GROUP BY latitude, longitude HAVING COUNT(*) > 1) THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Multiple selected boreholes share coordinates.';
                END IF;
                IF EXISTS (
                    SELECT 1 FROM sbcis_sheet3_boreholes h JOIN boreholes b
                        ON b.latitude = h.latitude AND b.longitude = h.longitude AND b.archived_at IS NULL
                    WHERE h.include_row = 1
                ) THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'A selected borehole shares coordinates with a saved record.';
                END IF;
            END IF;
            INSERT INTO boreholes (borehole_code, municipality_id, barangay_id, borehole_depth_m, latitude, longitude)
            SELECT h.borehole_code, m.municipality_id, b.barangay_id, h.total_depth_m, h.latitude, h.longitude
              FROM sbcis_sheet3_boreholes h JOIN municipalities m ON m.municipality_name = h.municipality
              JOIN barangays b ON b.municipality_id = m.municipality_id AND b.barangay_name = h.barangay
             WHERE h.include_row = 1 ORDER BY h.sheet_row;
            SET affected = ROW_COUNT();
            IF affected <> chosen THEN
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Borehole insert count mismatch. Transaction rolled back.';
            END IF;
            INSERT INTO sbcis_sheet3_targets (borehole_id, borehole_code, sheet_row)
            SELECT b.borehole_id, b.borehole_code, h.sheet_row
              FROM boreholes b JOIN sbcis_sheet3_boreholes h ON b.borehole_code = h.borehole_code
             WHERE h.include_row = 1;
            INSERT INTO soil_layers (borehole_id, layer_number, soil_type, soil_classification, soil_description,
                                     depth_from_m, depth_to_m, spt_n_value, bearing_capacity_kpa)
            SELECT t.borehole_id, l.layer_number, l.soil_type, l.classification,
                   CASE WHEN l.source_depth LIKE '%-%' THEN l.soil_description
                        ELSE CONCAT_WS(' ', CONCAT('Source: Sheet3 row ', l.sheet_row,
                               '. Layer boundaries follow consecutive listed depths per client instruction.',
                               ' Borehole depth is the deepest documented interval end (3.00 m).',
                               ' Drilling termination depth was not supplied.'), l.soil_description)
                   END,
                   l.depth_from_m, l.depth_to_m, l.spt, l.capacity
              FROM sbcis_sheet3_targets t JOIN sbcis_sheet3_layers l ON l.borehole_row = t.sheet_row
             ORDER BY t.borehole_id, l.layer_number;
        ELSE
            IF NOT (BINARY rollback_confirmation <=> BINARY batch_key) THEN
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Rollback requires typing the exact batch key as confirmation.';
            END IF;
            IF EXISTS (SELECT 1 FROM audit_log WHERE entity_type = 'spreadsheet_batch'
                         AND entity_id = batch_key AND action = 'rollback') THEN
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'This batch has already been rolled back.';
            END IF;
            INSERT INTO sbcis_sheet3_targets (borehole_id, borehole_code, sheet_row, expected_hash)
            SELECT j.borehole_id, j.borehole_code, j.sheet_row, j.record_hash
              FROM audit_log a JOIN JSON_TABLE(a.details_json, '$' COLUMNS (
                  borehole_id INT PATH '$.borehole_id' ERROR ON EMPTY,
                  borehole_code VARCHAR(50) PATH '$.borehole_code' ERROR ON EMPTY,
                  sheet_row INT PATH '$.sheet_row' ERROR ON EMPTY,
                  record_hash CHAR(64) PATH '$.record_hash' ERROR ON EMPTY
              )) j
             WHERE a.entity_type = 'spreadsheet_batch' AND a.entity_id = batch_key AND a.action = 'import';
            SET chosen = ROW_COUNT();
            IF chosen = 0 THEN
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'No committed import receipt exists for this batch.';
            END IF;
            SELECT COUNT(*) INTO locked_count FROM boreholes b JOIN sbcis_sheet3_targets t USING (borehole_id)
            FOR UPDATE;
            IF locked_count <> chosen THEN
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Batch record missing. Nothing deleted.';
            END IF;
            SELECT COUNT(*) INTO locked_count FROM soil_layers l JOIN sbcis_sheet3_targets t USING (borehole_id)
            FOR UPDATE;
        END IF;

        UPDATE sbcis_sheet3_targets t JOIN boreholes b ON b.borehole_id = t.borehole_id
           SET t.actual_hash = SHA2(JSON_ARRAY(
               b.borehole_id, b.borehole_code, b.municipality_id, b.barangay_id, b.borehole_depth_m,
               b.latitude, b.longitude, b.elevation_m, b.lock_version, b.archived_at, b.archived_by,
               (SELECT GROUP_CONCAT(SHA2(JSON_ARRAY(l.soil_layer_id, l.layer_number, l.soil_type,
                   l.soil_classification, l.soil_description, l.depth_from_m, l.depth_to_m,
                   l.spt_n_value, l.bearing_capacity_kpa), 256) ORDER BY l.layer_number)
                  FROM soil_layers l WHERE l.borehole_id = b.borehole_id),
               (SELECT COUNT(*) FROM soil_layers l WHERE l.borehole_id = b.borehole_id)
           ), 256);

        IF batch_action = 'import' THEN
            INSERT INTO audit_log (action, entity_type, entity_id, details_json)
            SELECT 'import', 'spreadsheet_batch', batch_key, JSON_OBJECT(
                'borehole_id', t.borehole_id, 'borehole_code', t.borehole_code, 'sheet_row', t.sheet_row,
                'sheet', 'Sheet3', 'record_hash', t.actual_hash)
            FROM sbcis_sheet3_targets t;
        ELSE
            IF EXISTS (SELECT 1 FROM sbcis_sheet3_targets WHERE NOT (expected_hash <=> actual_hash)) THEN
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Batch records changed after import. Nothing deleted.';
            END IF;
            DELETE l FROM soil_layers l JOIN sbcis_sheet3_targets t ON t.borehole_id = l.borehole_id;
            DELETE b FROM boreholes b JOIN sbcis_sheet3_targets t
                ON t.borehole_id = b.borehole_id AND t.borehole_code = b.borehole_code;
            SET affected = ROW_COUNT();
            IF affected <> chosen THEN
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Delete count mismatch. Transaction rolled back.';
            END IF;
            INSERT INTO audit_log (action, entity_type, entity_id, details_json)
            VALUES ('rollback', 'spreadsheet_batch', batch_key, JSON_OBJECT('deleted_boreholes', affected));
        END IF;
        COMMIT;
        DO RELEASE_LOCK(lock_name);
        SET lock_acquired = 0;

        SELECT batch_key AS batch, batch_action AS completed_action, t.sheet_row,
               t.borehole_id, t.borehole_code, h.municipality, h.barangay,
               b.borehole_depth_m AS total_depth_m,
               (SELECT COUNT(*) FROM soil_layers l WHERE l.borehole_id = t.borehole_id) AS saved_layer_count
          FROM sbcis_sheet3_targets t LEFT JOIN sbcis_sheet3_boreholes h ON h.sheet_row = t.sheet_row
          LEFT JOIN boreholes b ON b.borehole_id = t.borehole_id
         ORDER BY t.sheet_row;
    END IF;
END$$
DELIMITER ;

CALL sbcis_sheet3_batch_20261202(
    @sbcis_action, @sbcis_batch, @sbcis_allow_shared_coordinates, @sbcis_rollback_confirmation
);
DROP PROCEDURE sbcis_sheet3_batch_20261202;
DROP TEMPORARY TABLE sbcis_sheet3_targets, sbcis_sheet3_layers, sbcis_sheet3_boreholes;
