-- USE sbcdb;

-- START TRANSACTION;

-- DELETE FROM boreholes
-- WHERE borehole_id IN (
--     1194, 1195, 1196, 1197, 1198,
--     1200, 1201, 1202, 1203, 1204, 1205
-- );

-- UPDATE system_revisions
-- SET revision_value = revision_value + 1
-- WHERE revision_name = 'interpolation_source';

-- COMMIT;