-- Final revised SBCIS import after reviewing the full saved-directory output from 2026-12-06.
-- Strict scope: 50 boreholes / 198 layers. All staged records are DATA CONSOLIDATION candidates.
-- Includes only official municipality/barangay names validated against the cached PSGC directory (fetched 2026-12-04).
-- The full saved-directory output shows target barangays absent and Hinundayan/Libagon municipalities missing. Missing official rows are added only when absent, inside the same transaction.
-- No S3/DP1 sheet prefixes are used. Shared coordinates within one source site are preserved; target DB code/coordinate conflicts block the batch.
-- Source coordinates are exactly representable by DECIMAL(10,7). Project/site context remains in source codes where applicable.
-- Kawayan (Libagon) is excluded because PSGC lists Cawayan, not Kawayan. Tigbawan (Malitbog) is excluded because PSGC has Tigbawan I and II.
-- Also excluded: Silago-Awayon (source coordinates exceed DECIMAL(10,7)) and Tomas Oppus-Hinagtikan BH-1 (no coordinates on its own rows).
-- All directory and record inserts are transactional. The temporary stored procedure rolls back on failed checks or SQL exceptions.
-- Execute the whole file in phpMyAdmin with the intended SBCIS database selected. Requires CREATE ROUTINE and DROP ROUTINE privileges.

SET NAMES utf8mb4;
DROP TEMPORARY TABLE IF EXISTS tmp_sbcis_import_layers;
DROP TEMPORARY TABLE IF EXISTS tmp_sbcis_import_boreholes;
DROP TEMPORARY TABLE IF EXISTS tmp_sbcis_import_directory;
CREATE TEMPORARY TABLE tmp_sbcis_import_directory (
  municipality_psgc_code CHAR(9) NOT NULL,
  municipality_name VARCHAR(100) NOT NULL,
  barangay_psgc_code CHAR(9) NOT NULL,
  barangay_name VARCHAR(100) NOT NULL,
  PRIMARY KEY (municipality_psgc_code, barangay_psgc_code),
  UNIQUE KEY uq_sbcis_import_dir_name (municipality_name, barangay_name)
) ENGINE=InnoDB;
CREATE TEMPORARY TABLE tmp_sbcis_import_boreholes (
  borehole_code VARCHAR(50) NOT NULL PRIMARY KEY,
  municipality_name VARCHAR(100) NOT NULL,
  barangay_name VARCHAR(100) NOT NULL,
  borehole_depth_m DECIMAL(8,2) NOT NULL,
  latitude DECIMAL(10,7) NOT NULL,
  longitude DECIMAL(10,7) NOT NULL
) ENGINE=InnoDB;
CREATE TEMPORARY TABLE tmp_sbcis_import_layers (
  borehole_code VARCHAR(50) NOT NULL,
  layer_number INT UNSIGNED NOT NULL,
  soil_type VARCHAR(100) NOT NULL,
  depth_from_m DECIMAL(8,2) NOT NULL,
  depth_to_m DECIMAL(8,2) NOT NULL,
  spt_n_value INT UNSIGNED NOT NULL,
  bearing_capacity_kpa DECIMAL(10,2) NOT NULL,
  soil_description TEXT NULL,
  PRIMARY KEY (borehole_code, layer_number)
) ENGINE=InnoDB;

-- PSGC directory rows used by this batch; PSGC codes are retained in staging for audit, not stored in SBCIS tables.
INSERT INTO tmp_sbcis_import_directory (municipality_psgc_code, municipality_name, barangay_psgc_code, barangay_name) VALUES
  ('086402000', 'Bontoc', '086402002', 'Baugo'),
  ('086402000', 'Bontoc', '086402003', 'Beniton'),
  ('086402000', 'Bontoc', '086402017', 'Hitawos'),
  ('086402000', 'Bontoc', '086402020', 'Mahayahay'),
  ('086402000', 'Bontoc', '086402023', 'Paku'),
  ('086402000', 'Bontoc', '086402030', 'Santa Cruz'),
  ('086403000', 'Hinunangan', '086403010', 'Canipaan'),
  ('086403000', 'Hinunangan', '086403020', 'Nueva Esperanza'),
  ('086403000', 'Hinunangan', '086403030', 'San Pedro Island'),
  ('086403000', 'Hinunangan', '086403032', 'Santo Niño II'),
  ('086404000', 'Hinundayan', '086404001', 'Amaga'),
  ('086404000', 'Hinundayan', '086404003', 'An-an'),
  ('086404000', 'Hinundayan', '086404017', 'Sagbok'),
  ('086405000', 'Libagon', '086405006', 'Magkasag'),
  ('086405000', 'Libagon', '086405008', 'Nahaong'),
  ('086406000', 'Liloan', '086406006', 'Caligangan'),
  ('086406000', 'Liloan', '086406010', 'Guintoylan'),
  ('086406000', 'Liloan', '086406012', 'Ilag'),
  ('086406000', 'Liloan', '086406016', 'Molopolo'),
  ('086418000', 'Tomas Oppus', '086418004', 'Cabascan'),
  ('086418000', 'Tomas Oppus', '086418008', 'Carnaga');

INSERT INTO tmp_sbcis_import_boreholes (borehole_code, municipality_name, barangay_name, borehole_depth_m, latitude, longitude) VALUES
  ('BONTOC-BAUGO-BH-1', 'Bontoc', 'Baugo', 3, 10.2357761, 124.873107),
  ('BONTOC-BAUGO-BH-2', 'Bontoc', 'Baugo', 3, 10.2357761, 124.873107),
  ('BONTOC-BAUGO-BH-3', 'Bontoc', 'Baugo', 3, 10.2357761, 124.873107),
  ('BONTOC-BENITON-BH-1', 'Bontoc', 'Beniton', 3, 10.3730731, 124.9234203),
  ('BONTOC-BENITON-BH-2', 'Bontoc', 'Beniton', 3, 10.3730731, 124.9234203),
  ('BONTOC-BENITON-BH-3', 'Bontoc', 'Beniton', 3, 10.3730731, 124.9234203),
  ('BONTOC-HITAWOS-BH-1', 'Bontoc', 'Hitawos', 3, 10.4350262, 124.8980262),
  ('BONTOC-HITAWOS-BH-2', 'Bontoc', 'Hitawos', 3, 10.4350262, 124.8980262),
  ('BONTOC-HITAWOS-BH-3', 'Bontoc', 'Hitawos', 3, 10.4350262, 124.8980262),
  ('BONTOC-MAHAYAHAY-BH-1', 'Bontoc', 'Mahayahay', 10, 10.3084134, 124.9123703),
  ('BONTOC-MAHAYAHAY-BH-2', 'Bontoc', 'Mahayahay', 10, 10.3084134, 124.9123703),
  ('BONTOC-PAKU-BH-1', 'Bontoc', 'Paku', 10, 10.3184991, 124.9220417),
  ('BONTOC-PAKU-BH-2', 'Bontoc', 'Paku', 10, 10.3184991, 124.9220417),
  ('BONTOC-SANTA-CRUZ-BH-1', 'Bontoc', 'Santa Cruz', 3, 10.3780777, 124.9686188),
  ('BONTOC-SANTA-CRUZ-BH-2', 'Bontoc', 'Santa Cruz', 3, 10.3780777, 124.9686188),
  ('BONTOC-SANTA-CRUZ-BH-3', 'Bontoc', 'Santa Cruz', 3, 10.3780777, 124.9686188),
  ('HINUNANGAN-CANIPAAN-BH-3', 'Hinunangan', 'Canipaan', 3, 10.4153094, 125.1904936),
  ('HINUNANGAN-NUEVA-ESPERANZA-BH-1', 'Hinunangan', 'Nueva Esperanza', 9, 10.368137, 125.1680576),
  ('HINUNANGAN-NUEVA-ESPERANZA-BH-2', 'Hinunangan', 'Nueva Esperanza', 9, 10.368137, 125.1680576),
  ('HINUNANGAN-SAN-PEDRO-ISLAND-BH-1', 'Hinunangan', 'San Pedro Island', 6, 10.4618305, 125.2234087),
  ('HINUNANGAN-SAN-PEDRO-ISLAND-BH-2', 'Hinunangan', 'San Pedro Island', 6, 10.4618305, 125.2234087),
  ('HINUNANGAN-SANTO-NINO-II-BH-1', 'Hinunangan', 'Santo Niño II', 3, 10.3707226, 125.1583399),
  ('HINUNANGAN-SANTO-NINO-II-BH-2', 'Hinunangan', 'Santo Niño II', 3, 10.3707226, 125.1583399),
  ('HINUNANGAN-SANTO-NINO-II-BH-3', 'Hinunangan', 'Santo Niño II', 3, 10.3707226, 125.1583399),
  ('HINUNDAYAN-AMAGA-BH-1', 'Hinundayan', 'Amaga', 10.5, 10.3233084, 125.2467709),
  ('HINUNDAYAN-AMAGA-BH-2', 'Hinundayan', 'Amaga', 10.5, 10.3233084, 125.2467709),
  ('HINUNDAYAN-AN-AN-BH-1', 'Hinundayan', 'An-an', 3, 10.3810463, 125.2398721),
  ('HINUNDAYAN-AN-AN-BH-2', 'Hinundayan', 'An-an', 3, 10.3810463, 125.2398721),
  ('HINUNDAYAN-AN-AN-BH-3', 'Hinundayan', 'An-an', 3, 10.3810463, 125.2398721),
  ('HINUNDAYAN-SAGBOK-BH-1', 'Hinundayan', 'Sagbok', 3, 10.3199467, 125.2642404),
  ('HINUNDAYAN-SAGBOK-BH-2', 'Hinundayan', 'Sagbok', 3, 10.3199467, 125.2642404),
  ('HINUNDAYAN-SAGBOK-BH-3', 'Hinundayan', 'Sagbok', 3, 10.3199467, 125.2642404),
  ('LIBAGON-MAGKASAG-BH-3', 'Libagon', 'Magkasag', 3, 10.2431209, 125.0750736),
  ('LIBAGON-NAHAONG-BH-1', 'Libagon', 'Nahaong', 10.5, 10.3616077, 125.0286445),
  ('LIBAGON-NAHAONG-BH-2', 'Libagon', 'Nahaong', 10.5, 10.3616077, 125.0286445),
  ('LILOAN-CALIGANGAN-BH-1', 'Liloan', 'Caligangan', 3, 10.1257383, 125.2020939),
  ('LILOAN-CALIGANGAN-BH-2', 'Liloan', 'Caligangan', 4.5, 10.1257383, 125.2020939),
  ('LILOAN-GUINTOYLAN-BH-1', 'Liloan', 'Guintoylan', 3, 10.1319214, 125.1650264),
  ('LILOAN-GUINTOYLAN-BH-2', 'Liloan', 'Guintoylan', 3, 10.1319214, 125.1650264),
  ('LILOAN-GUINTOYLAN-BH-3', 'Liloan', 'Guintoylan', 3, 10.1319214, 125.1650264),
  ('LILOAN-ILAG-BH-1', 'Liloan', 'Ilag', 3, 10.2049608, 125.0939939),
  ('LILOAN-ILAG-BH-2', 'Liloan', 'Ilag', 3, 10.2049608, 125.0939939),
  ('LILOAN-ILAG-BH-3', 'Liloan', 'Ilag', 3, 10.2049608, 125.0939939),
  ('LILOAN-MOLOPOLO-BH-1', 'Liloan', 'Molopolo', 10.5, 10.1831578, 125.1348686),
  ('LILOAN-MOLOPOLO-BH-2', 'Liloan', 'Molopolo', 10.5, 10.1831578, 125.1348686),
  ('TOMAS-OPPUS-CABASCAN-BH-1', 'Tomas Oppus', 'Cabascan', 7.5, 10.3103286, 124.962687),
  ('TOMAS-OPPUS-CABASCAN-BH-2', 'Tomas Oppus', 'Cabascan', 7.5, 10.3103286, 124.962687),
  ('TOMAS-OPPUS-CARNAGA-BH-1', 'Tomas Oppus', 'Carnaga', 3, 10.2920258, 124.9377892),
  ('TOMAS-OPPUS-CARNAGA-BH-2', 'Tomas Oppus', 'Carnaga', 3, 10.2920258, 124.9377892),
  ('TOMAS-OPPUS-CARNAGA-BH-3', 'Tomas Oppus', 'Carnaga', 3, 10.2920258, 124.9377892);

INSERT INTO tmp_sbcis_import_layers (borehole_code, layer_number, soil_type, depth_from_m, depth_to_m, spt_n_value, bearing_capacity_kpa, soil_description) VALUES
  ('BONTOC-BAUGO-BH-1', 1, 'Sandy Silt', 0, 1.5, 32, 90, 'Recommended footing width should not more than 2.5 meters'),
  ('BONTOC-BAUGO-BH-1', 2, 'Sandy Silt', 1.5, 2, 32, 110, NULL),
  ('BONTOC-BAUGO-BH-1', 3, 'Sandy Silt', 2, 3, 51, 160, NULL),
  ('BONTOC-BAUGO-BH-2', 1, 'Sandy Silt', 0, 1.5, 33, 90, NULL),
  ('BONTOC-BAUGO-BH-2', 2, 'Sandy Silt', 1.5, 2, 33, 110, NULL),
  ('BONTOC-BAUGO-BH-2', 3, 'Sandy Silt', 2, 3, 51, 190, NULL),
  ('BONTOC-BAUGO-BH-3', 1, 'Sandy Silt', 0, 1.5, 35, 90, NULL),
  ('BONTOC-BAUGO-BH-3', 2, 'Sandy Silt', 1.5, 2, 35, 110, NULL),
  ('BONTOC-BAUGO-BH-3', 3, 'Sandy Silt', 2, 3, 52, 160, NULL),
  ('BONTOC-BENITON-BH-1', 1, 'Sandy SILT', 0, 1.5, 24, 75, 'Recommended footing width should not more than 2.5 meters'),
  ('BONTOC-BENITON-BH-1', 2, 'Sandy SILT', 1.5, 2, 22, 95, NULL),
  ('BONTOC-BENITON-BH-1', 3, 'Sandy SILT', 2, 3, 22, 130, NULL),
  ('BONTOC-BENITON-BH-2', 1, 'Sandy SILT', 0, 1.5, 26, 75, NULL),
  ('BONTOC-BENITON-BH-2', 2, 'Sandy SILT', 1.5, 2, 26, 95, NULL),
  ('BONTOC-BENITON-BH-2', 3, 'Sandy SILT', 2, 3, 33, 130, NULL),
  ('BONTOC-BENITON-BH-3', 1, 'Sandy SILT', 0, 1.5, 25, 75, NULL),
  ('BONTOC-BENITON-BH-3', 2, 'Sandy SILT', 1.5, 2, 21, 95, NULL),
  ('BONTOC-BENITON-BH-3', 3, 'Sandy SILT', 2, 3, 21, 130, NULL),
  ('BONTOC-HITAWOS-BH-1', 1, 'Sandy SILT', 0, 1.5, 38, 90, 'Recommended for footing width of not more than 2.5'),
  ('BONTOC-HITAWOS-BH-1', 2, 'Sandy SILT', 1.5, 2, 38, 110, NULL),
  ('BONTOC-HITAWOS-BH-1', 3, 'Sandy SILT', 2, 3, 44, 160, NULL),
  ('BONTOC-HITAWOS-BH-2', 1, 'Sandy SILT', 0, 1.5, 39, 90, NULL),
  ('BONTOC-HITAWOS-BH-2', 2, 'Sandy SILT', 1.5, 2, 39, 110, NULL),
  ('BONTOC-HITAWOS-BH-2', 3, 'Sandy SILT', 2, 3, 46, 160, NULL),
  ('BONTOC-HITAWOS-BH-3', 1, 'Sandy SILT', 0, 1.5, 41, 90, NULL),
  ('BONTOC-HITAWOS-BH-3', 2, 'Sandy SILT', 1.5, 2, 41, 110, NULL),
  ('BONTOC-HITAWOS-BH-3', 3, 'Sandy SILT', 2, 3, 48, 160, NULL),
  ('BONTOC-MAHAYAHAY-BH-1', 1, 'Elastic Silt', 0, 1.5, 12, 128.46, '1.5 m footing, 0.8 m embedment'),
  ('BONTOC-MAHAYAHAY-BH-1', 2, 'Sandy Fat Clay with Gravel', 1.5, 3, 43, 128.46, NULL),
  ('BONTOC-MAHAYAHAY-BH-1', 3, 'Sandy Fat Clay', 3, 4.5, 21, 128.46, NULL),
  ('BONTOC-MAHAYAHAY-BH-1', 4, 'Silty Sand with Gravel', 4.5, 6, 32, 128.46, NULL),
  ('BONTOC-MAHAYAHAY-BH-1', 5, 'Fat Clay with Sand', 6, 7.5, 20, 128.46, NULL),
  ('BONTOC-MAHAYAHAY-BH-1', 6, 'Fat Clay', 7.5, 9, 20, 128.46, NULL),
  ('BONTOC-MAHAYAHAY-BH-1', 7, 'Elastic Silt', 9, 10, 19, 128.46, NULL),
  ('BONTOC-MAHAYAHAY-BH-2', 1, 'Elastic Silt', 0, 1.5, 13, 128.46, NULL),
  ('BONTOC-MAHAYAHAY-BH-2', 2, 'Fat Clay with Gravel', 1.5, 3, 46, 128.46, NULL),
  ('BONTOC-MAHAYAHAY-BH-2', 3, 'Fat Clay with Sand', 3, 4.5, 23, 128.46, NULL),
  ('BONTOC-MAHAYAHAY-BH-2', 4, 'Silty Sand with Gravel', 4.5, 6, 34, 128.46, NULL),
  ('BONTOC-MAHAYAHAY-BH-2', 5, 'Sandy Fat Clay with Gravel', 6, 7.5, 23, 128.46, NULL),
  ('BONTOC-MAHAYAHAY-BH-2', 6, 'Fat Clay', 7.5, 9, 24, 128.46, NULL),
  ('BONTOC-MAHAYAHAY-BH-2', 7, 'Elastic Silt', 9, 10, 21, 128.46, NULL),
  ('BONTOC-PAKU-BH-1', 1, 'Fat Clay', 0, 1.5, 22, 53, '1.5 m footing, 0.8 m embedment'),
  ('BONTOC-PAKU-BH-1', 2, 'Fat Clay', 1.5, 3, 11, 53, NULL),
  ('BONTOC-PAKU-BH-1', 3, 'Fat Clay', 3, 4.5, 7, 53, NULL),
  ('BONTOC-PAKU-BH-1', 4, 'Fat Clay', 4.5, 6, 30, 53, NULL),
  ('BONTOC-PAKU-BH-1', 5, 'Sandy Fat Clay', 6, 7.5, 30, 53, NULL),
  ('BONTOC-PAKU-BH-1', 6, 'Fat Clay', 7.5, 9, 33, 53, NULL),
  ('BONTOC-PAKU-BH-1', 7, 'Fat Clay', 9, 10, 44, 53, NULL),
  ('BONTOC-PAKU-BH-2', 1, 'Fat Clay', 0, 1.5, 22, 53, NULL),
  ('BONTOC-PAKU-BH-2', 2, 'Fat Clay', 1.5, 3, 13, 53, NULL),
  ('BONTOC-PAKU-BH-2', 3, 'Lean Clay', 3, 4.5, 6, 53, NULL),
  ('BONTOC-PAKU-BH-2', 4, 'Fat Clay with Sand', 4.5, 6, 39, 53, NULL),
  ('BONTOC-PAKU-BH-2', 5, 'Lean Clay with Sand', 6, 7.5, 17, 53, NULL),
  ('BONTOC-PAKU-BH-2', 6, 'Fat Clay', 7.5, 9, 56, 53, NULL),
  ('BONTOC-PAKU-BH-2', 7, 'Fat Clay', 9, 10, 51, 53, NULL),
  ('BONTOC-SANTA-CRUZ-BH-1', 1, 'Silty SAND', 0, 1.5, 45, 80, 'Recommended for footing width of not more than 2.5'),
  ('BONTOC-SANTA-CRUZ-BH-1', 2, 'Silty SAND', 1.5, 2, 45, 110, NULL),
  ('BONTOC-SANTA-CRUZ-BH-1', 3, 'Silty SAND', 2, 3, 56, 175, NULL),
  ('BONTOC-SANTA-CRUZ-BH-2', 1, 'Silty SAND', 0, 1.5, 38, 80, NULL),
  ('BONTOC-SANTA-CRUZ-BH-2', 2, 'Silty SAND', 1.5, 2, 38, 110, NULL),
  ('BONTOC-SANTA-CRUZ-BH-2', 3, 'Silty SAND', 2, 3, 60, 175, NULL),
  ('BONTOC-SANTA-CRUZ-BH-3', 1, 'Silty SAND', 0, 1.5, 36, 80, NULL),
  ('BONTOC-SANTA-CRUZ-BH-3', 2, 'Silty SAND', 1.5, 2, 36, 110, NULL),
  ('BONTOC-SANTA-CRUZ-BH-3', 3, 'Silty SAND', 2, 3, 58, 175, NULL),
  ('HINUNANGAN-CANIPAAN-BH-3', 1, 'Sandy SILT', 0, 1.5, 14, 70, NULL),
  ('HINUNANGAN-CANIPAAN-BH-3', 2, 'Silty SAND', 1.5, 2, 14, 95, NULL),
  ('HINUNANGAN-CANIPAAN-BH-3', 3, 'Silty SAND', 2, 3, 26, 130, NULL),
  ('HINUNANGAN-NUEVA-ESPERANZA-BH-1', 1, 'Fat Clay', 0, 1.5, 6, 53.2, '1.5m footing, 0.8m embedment'),
  ('HINUNANGAN-NUEVA-ESPERANZA-BH-1', 2, 'Lean Clay', 1.5, 3, 9, 53.2, NULL),
  ('HINUNANGAN-NUEVA-ESPERANZA-BH-1', 3, 'Lean Clay', 3, 4.5, 16, 53.2, NULL),
  ('HINUNANGAN-NUEVA-ESPERANZA-BH-1', 4, 'Lean Clay', 4.5, 6, 15, 53.2, NULL),
  ('HINUNANGAN-NUEVA-ESPERANZA-BH-1', 5, 'Lean Clay', 6, 7.5, 14, 53.2, NULL),
  ('HINUNANGAN-NUEVA-ESPERANZA-BH-1', 6, 'Silty Sand', 7.5, 9, 59, 53.2, NULL),
  ('HINUNANGAN-NUEVA-ESPERANZA-BH-2', 1, 'Fat Clay', 0, 1.5, 9, 53.2, NULL),
  ('HINUNANGAN-NUEVA-ESPERANZA-BH-2', 2, 'Lean Clay', 1.5, 3, 13, 53.2, NULL),
  ('HINUNANGAN-NUEVA-ESPERANZA-BH-2', 3, 'Lean Clay', 3, 4.5, 12, 53.2, NULL),
  ('HINUNANGAN-NUEVA-ESPERANZA-BH-2', 4, 'Lean Clay', 4.5, 6, 19, 53.2, NULL),
  ('HINUNANGAN-NUEVA-ESPERANZA-BH-2', 5, 'Lean Clay', 6, 7.5, 17, 53.2, NULL),
  ('HINUNANGAN-NUEVA-ESPERANZA-BH-2', 6, 'Silty Sand', 7.5, 9, 55, 53.2, NULL),
  ('HINUNANGAN-SAN-PEDRO-ISLAND-BH-1', 1, 'Silty Sand', 0, 1.5, 21, 169.07, '1.5m footing- 0.8m embedment'),
  ('HINUNANGAN-SAN-PEDRO-ISLAND-BH-1', 2, 'Silty Sand', 1.5, 3, 51, 169.07, NULL),
  ('HINUNANGAN-SAN-PEDRO-ISLAND-BH-1', 3, 'Silty Sand', 3, 4.5, 58, 169.07, NULL),
  ('HINUNANGAN-SAN-PEDRO-ISLAND-BH-1', 4, 'Silty Sand', 4.5, 6, 58, 169.07, NULL),
  ('HINUNANGAN-SAN-PEDRO-ISLAND-BH-2', 1, 'Silty Sand', 0, 1.5, 22, 169.07, NULL),
  ('HINUNANGAN-SAN-PEDRO-ISLAND-BH-2', 2, 'Silty Sand', 1.5, 3, 45, 169.07, NULL),
  ('HINUNANGAN-SAN-PEDRO-ISLAND-BH-2', 3, 'Silty Sand', 3, 4.5, 57, 169.07, NULL),
  ('HINUNANGAN-SAN-PEDRO-ISLAND-BH-2', 4, 'Silty Sand', 4.5, 6, 59, 169.07, NULL),
  ('HINUNANGAN-SANTO-NINO-II-BH-1', 1, 'Clayey SILT', 0, 1.5, 23, 75, '2.5m footing, 1.5m embedment'),
  ('HINUNANGAN-SANTO-NINO-II-BH-1', 2, 'Clayey SILT', 1.5, 2, 23, 95, NULL),
  ('HINUNANGAN-SANTO-NINO-II-BH-1', 3, 'Clayey SILT', 2, 3, 32, 150, NULL),
  ('HINUNANGAN-SANTO-NINO-II-BH-2', 1, 'Clayey SILT', 0, 1.5, 25, 75, NULL),
  ('HINUNANGAN-SANTO-NINO-II-BH-2', 2, 'Clayey SILT', 1.5, 2, 25, 95, NULL),
  ('HINUNANGAN-SANTO-NINO-II-BH-2', 3, 'Clayey SILT', 2, 3, 34, 150, NULL),
  ('HINUNANGAN-SANTO-NINO-II-BH-3', 1, 'Clayey SILT', 0, 1.5, 27, 75, NULL),
  ('HINUNANGAN-SANTO-NINO-II-BH-3', 2, 'Clayey SILT', 1.5, 2, 27, 95, NULL),
  ('HINUNANGAN-SANTO-NINO-II-BH-3', 3, 'Clayey SILT', 2, 3, 37, 150, NULL),
  ('HINUNDAYAN-AMAGA-BH-1', 1, 'Fat Clay', 0, 1.5, 9, 38.15, '1.5m footing, 0.8 embedment'),
  ('HINUNDAYAN-AMAGA-BH-1', 2, 'Fat Clay', 1.5, 3, 14, 38.15, NULL),
  ('HINUNDAYAN-AMAGA-BH-1', 3, 'Fat Clay', 3, 4.5, 8, 38.15, NULL),
  ('HINUNDAYAN-AMAGA-BH-1', 4, 'Lean Clay', 4.5, 6, 6, 38.15, NULL),
  ('HINUNDAYAN-AMAGA-BH-1', 5, 'Lean Clay', 6, 7.5, 8, 38.15, NULL),
  ('HINUNDAYAN-AMAGA-BH-1', 6, 'Lean Clay', 7.5, 9, 16, 38.15, NULL),
  ('HINUNDAYAN-AMAGA-BH-1', 7, 'Lean Clay', 9, 10.5, 25, 38.15, NULL),
  ('HINUNDAYAN-AMAGA-BH-2', 1, 'Lean Clay', 0, 1.5, 7, 38.15, NULL),
  ('HINUNDAYAN-AMAGA-BH-2', 2, 'Lean Clay', 1.5, 3, 13, 38.15, NULL),
  ('HINUNDAYAN-AMAGA-BH-2', 3, 'Lean Clay', 3, 4.5, 8, 38.15, NULL),
  ('HINUNDAYAN-AMAGA-BH-2', 4, 'Silty Sand', 4.5, 6, 7, 38.15, NULL),
  ('HINUNDAYAN-AMAGA-BH-2', 5, 'Silty Sand', 6, 7.5, 4, 38.15, NULL),
  ('HINUNDAYAN-AMAGA-BH-2', 6, 'Silty Sand', 7.5, 9, 20, 38.15, NULL),
  ('HINUNDAYAN-AMAGA-BH-2', 7, 'Silty Sand', 9, 10.5, 23, 38.15, NULL),
  ('HINUNDAYAN-AN-AN-BH-1', 1, 'Sandy SILT', 0, 1.5, 19, 75, '2.5m footing, 1.5m embedment'),
  ('HINUNDAYAN-AN-AN-BH-1', 2, 'Sandy SILT', 1.5, 2, 19, 110, NULL),
  ('HINUNDAYAN-AN-AN-BH-1', 3, 'Sandy SILT', 2, 3, 55, 160, NULL),
  ('HINUNDAYAN-AN-AN-BH-2', 1, 'Sandy SILT', 0, 1.5, 19, 75, NULL),
  ('HINUNDAYAN-AN-AN-BH-2', 2, 'Sandy SILT', 1.5, 2, 19, 110, NULL),
  ('HINUNDAYAN-AN-AN-BH-2', 3, 'Sandy SILT', 2, 3, 56, 165, NULL),
  ('HINUNDAYAN-AN-AN-BH-3', 1, 'Sandy SILT', 0, 1.5, 20, 75, NULL),
  ('HINUNDAYAN-AN-AN-BH-3', 2, 'Sandy SILT', 1.5, 2, 20, 110, NULL),
  ('HINUNDAYAN-AN-AN-BH-3', 3, 'Sandy SILT', 2, 3, 55, 165, NULL),
  ('HINUNDAYAN-SAGBOK-BH-1', 1, 'Sandy SILT', 0, 1.5, 42, 90, '2.5m footing, 1.5 embedment'),
  ('HINUNDAYAN-SAGBOK-BH-1', 2, 'Sandy SILT', 1.5, 2, 42, 110, NULL),
  ('HINUNDAYAN-SAGBOK-BH-1', 3, 'Sandy SILT', 2, 3, 44, 160, NULL),
  ('HINUNDAYAN-SAGBOK-BH-2', 1, 'Sandy SILT', 0, 1.5, 44, 90, NULL),
  ('HINUNDAYAN-SAGBOK-BH-2', 2, 'Sandy SILT', 1.5, 2, 44, 110, NULL),
  ('HINUNDAYAN-SAGBOK-BH-2', 3, 'Sandy SILT', 2, 3, 46, 160, NULL),
  ('HINUNDAYAN-SAGBOK-BH-3', 1, 'Sandy SILT', 0, 1.5, 46, 90, NULL),
  ('HINUNDAYAN-SAGBOK-BH-3', 2, 'Sandy SILT', 1.5, 2, 46, 110, NULL),
  ('HINUNDAYAN-SAGBOK-BH-3', 3, 'Sandy SILT', 2, 3, 48, 160, NULL),
  ('LIBAGON-MAGKASAG-BH-3', 1, 'Silty SAND', 0, 1.5, 44, 80, NULL),
  ('LIBAGON-MAGKASAG-BH-3', 2, 'Silty SAND', 1.5, 2, 44, 110, NULL),
  ('LIBAGON-MAGKASAG-BH-3', 3, 'Silty SAND', 2, 3, 49, 175, NULL),
  ('LIBAGON-NAHAONG-BH-1', 1, 'Lean Clay', 0, 1.5, 17, 64.13, '1.5m footing, 0.8m embedment'),
  ('LIBAGON-NAHAONG-BH-1', 2, 'Silty Sand', 1.5, 3, 14, 64.13, NULL),
  ('LIBAGON-NAHAONG-BH-1', 3, 'Silty Sand', 3, 4.5, 27, 64.13, NULL),
  ('LIBAGON-NAHAONG-BH-1', 4, 'Silty Sand', 4.5, 6, 27, 64.13, NULL),
  ('LIBAGON-NAHAONG-BH-1', 5, 'Silty Sand', 6, 7.5, 30, 64.13, NULL),
  ('LIBAGON-NAHAONG-BH-1', 6, 'Silty Sand', 7.5, 9, 30, 64.13, NULL),
  ('LIBAGON-NAHAONG-BH-1', 7, 'Silty Sand', 9, 10.5, 43, 64.13, NULL),
  ('LIBAGON-NAHAONG-BH-2', 1, 'Lean Clay', 0, 1.5, 12, 64.13, NULL),
  ('LIBAGON-NAHAONG-BH-2', 2, 'Silty Sand', 1.5, 3, 21, 64.13, NULL),
  ('LIBAGON-NAHAONG-BH-2', 3, 'Silty Sand', 3, 4.5, 24, 64.13, NULL),
  ('LIBAGON-NAHAONG-BH-2', 4, 'Silty Sand', 4.5, 6, 15, 64.13, NULL),
  ('LIBAGON-NAHAONG-BH-2', 5, 'Silty Sand', 6, 7.5, 24, 64.13, NULL),
  ('LIBAGON-NAHAONG-BH-2', 6, 'Silty Sand', 7.5, 9, 36, 64.13, NULL),
  ('LIBAGON-NAHAONG-BH-2', 7, 'Silty Sand', 9, 10.5, 40, 64.13, NULL),
  ('LILOAN-CALIGANGAN-BH-1', 1, 'Fat Clay with Sand', 0, 1.5, 16, 145.59, '1.5m footing, 0.8m embedment'),
  ('LILOAN-CALIGANGAN-BH-1', 2, 'NO RECOVERY', 1.5, 3, 69, 145.59, NULL),
  ('LILOAN-CALIGANGAN-BH-2', 1, 'Sandy Fat Clay', 0, 1.5, 14, 145.59, NULL),
  ('LILOAN-CALIGANGAN-BH-2', 2, 'Sandy Fat Clay', 1.5, 3, 21, 145.59, NULL),
  ('LILOAN-CALIGANGAN-BH-2', 3, 'NO RECOVERY', 3, 4.5, 64, 145.59, NULL),
  ('LILOAN-GUINTOYLAN-BH-1', 1, 'Sandy Silt', 0, 1.5, 11, 70, 'not more than 2.5m footing, 1.5 embedment'),
  ('LILOAN-GUINTOYLAN-BH-1', 2, 'Sandy Silt', 1.5, 2, 11, 90, NULL),
  ('LILOAN-GUINTOYLAN-BH-1', 3, 'Sandy Silt', 2, 3, 22, 135, NULL),
  ('LILOAN-GUINTOYLAN-BH-2', 1, 'Sandy Silt', 0, 1.5, 11, 70, NULL),
  ('LILOAN-GUINTOYLAN-BH-2', 2, 'Sandy Silt', 1.5, 2, 11, 90, NULL),
  ('LILOAN-GUINTOYLAN-BH-2', 3, 'Sandy Silt', 2, 3, 23, 135, NULL),
  ('LILOAN-GUINTOYLAN-BH-3', 1, 'Sandy Silt', 0, 1.5, 12, 70, NULL),
  ('LILOAN-GUINTOYLAN-BH-3', 2, 'Sandy Silt', 1.5, 2, 12, 90, NULL),
  ('LILOAN-GUINTOYLAN-BH-3', 3, 'Sandy Silt', 2, 3, 23, 135, NULL),
  ('LILOAN-ILAG-BH-1', 1, 'Sandy SILT', 0, 1.5, 13, 70, 'Recommended for footing width of not more tham 2.5m'),
  ('LILOAN-ILAG-BH-1', 2, 'Sandy SILT', 1.5, 2, 13, 90, NULL),
  ('LILOAN-ILAG-BH-1', 3, 'Sandy SILT', 2, 3, 24, 125, NULL),
  ('LILOAN-ILAG-BH-2', 1, 'Sandy SILT', 0, 1.5, 15, 70, NULL),
  ('LILOAN-ILAG-BH-2', 2, 'Sandy SILT', 1.5, 2, 15, 90, NULL),
  ('LILOAN-ILAG-BH-2', 3, 'Sandy SILT', 2, 3, 26, 125, NULL),
  ('LILOAN-ILAG-BH-3', 1, 'Sandy SILT', 0, 1.5, 18, 70, NULL),
  ('LILOAN-ILAG-BH-3', 2, 'Sandy SILT', 1.5, 2, 18, 90, NULL),
  ('LILOAN-ILAG-BH-3', 3, 'Sandy SILT', 2, 3, 32, 125, NULL),
  ('LILOAN-MOLOPOLO-BH-1', 1, 'Silty Sand with Gravel', 0, 1.5, 19, 105.87, '1.5m footing, 1m embedment'),
  ('LILOAN-MOLOPOLO-BH-1', 2, 'Silty Sand with Gravel', 1.5, 3, 20, 105.87, NULL),
  ('LILOAN-MOLOPOLO-BH-1', 3, 'Silty Sand with Gravel', 3, 4.5, 29, 105.87, NULL),
  ('LILOAN-MOLOPOLO-BH-1', 4, 'Silty Sand with Gravel', 4.5, 6, 33, 105.87, NULL),
  ('LILOAN-MOLOPOLO-BH-1', 5, 'Silty Sand with Gravel', 6, 7.5, 38, 105.87, NULL),
  ('LILOAN-MOLOPOLO-BH-1', 6, 'Silty Sand with Gravel', 7.5, 9, 44, 105.87, NULL),
  ('LILOAN-MOLOPOLO-BH-1', 7, 'Silty Sand with Gravel', 9, 10.5, 49, 105.87, NULL),
  ('LILOAN-MOLOPOLO-BH-2', 1, 'Silty Sand with Gravel', 0, 1.5, 17, 105.87, NULL),
  ('LILOAN-MOLOPOLO-BH-2', 2, 'Silty Sand with Gravel', 1.5, 3, 19, 105.87, NULL),
  ('LILOAN-MOLOPOLO-BH-2', 3, 'Silty Sand with Gravel', 3, 4.5, 29, 105.87, NULL),
  ('LILOAN-MOLOPOLO-BH-2', 4, 'Silty Sand with Gravel', 4.5, 6, 26, 105.87, NULL),
  ('LILOAN-MOLOPOLO-BH-2', 5, 'Silty Sand with Gravel', 6, 7.5, 36, 105.87, NULL),
  ('LILOAN-MOLOPOLO-BH-2', 6, 'Silty Sand with Gravel', 7.5, 9, 47, 105.87, NULL),
  ('LILOAN-MOLOPOLO-BH-2', 7, 'Silty Sand with Gravel', 9, 10.5, 49, 105.87, NULL),
  ('TOMAS-OPPUS-CABASCAN-BH-1', 1, 'Silty Sand with Gravel', 0, 1.5, 15, 44.45, '1.5 footing, 0.8 embedment'),
  ('TOMAS-OPPUS-CABASCAN-BH-1', 2, 'Sandy Silt with Gravel', 1.5, 3, 30, 44.45, NULL),
  ('TOMAS-OPPUS-CABASCAN-BH-1', 3, 'Silty Sand with Gravel', 3, 4.5, 60, 44.45, NULL),
  ('TOMAS-OPPUS-CABASCAN-BH-1', 4, 'Silty Sand', 4.5, 6, 38, 44.45, NULL),
  ('TOMAS-OPPUS-CABASCAN-BH-1', 5, 'Silty Sand', 6, 7.5, 62, 44.45, NULL),
  ('TOMAS-OPPUS-CABASCAN-BH-2', 1, 'Silty Sand with Gravel', 0, 1.5, 13, 44.45, NULL),
  ('TOMAS-OPPUS-CABASCAN-BH-2', 2, 'Sandy Silt with Gravel', 1.5, 3, 31, 44.45, NULL),
  ('TOMAS-OPPUS-CABASCAN-BH-2', 3, 'Silty Sand', 3, 4.5, 53, 44.45, NULL),
  ('TOMAS-OPPUS-CABASCAN-BH-2', 4, 'Completely Weathered Siltstone', 4.5, 6, 39, 44.45, NULL),
  ('TOMAS-OPPUS-CABASCAN-BH-2', 5, 'Completely Weathered Siltstone', 6, 7.5, 63, 44.45, NULL),
  ('TOMAS-OPPUS-CARNAGA-BH-1', 1, 'Sandy SILT', 0, 1.5, 17, 140, 'Applicable only for footing with widths less than or equal to 3'),
  ('TOMAS-OPPUS-CARNAGA-BH-1', 2, 'Sandy SILT', 1.5, 3, 30, 200, NULL),
  ('TOMAS-OPPUS-CARNAGA-BH-2', 1, 'Sandy SILT', 0, 1.5, 19, 140, NULL),
  ('TOMAS-OPPUS-CARNAGA-BH-2', 2, 'Sandy SILT', 1.5, 3, 29, 200, NULL),
  ('TOMAS-OPPUS-CARNAGA-BH-3', 1, 'Sandy SILT', 0, 1.5, 21, 140, NULL),
  ('TOMAS-OPPUS-CARNAGA-BH-3', 2, 'Sandy SILT', 1.5, 3, 29, 200, NULL);

DELIMITER $$
DROP PROCEDURE IF EXISTS sbcis_import_20261206$$
CREATE PROCEDURE sbcis_import_20261206()
BEGIN
  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    ROLLBACK;
    SET @sbcis_success = 0; SET @sbcis_error = 'SQL exception; transaction rolled back';
    SET @sbcis_actual_boreholes = 0; SET @sbcis_actual_layers = 0;
  END;
  SET @sbcis_error = NULL; SET @sbcis_success = 0; SET @sbcis_preflight_ok = 0;
  SET @sbcis_revision_before = NULL; SET @sbcis_revision_after = NULL;
  SET @sbcis_revision_delta = NULL; SET @sbcis_revision_mode = 'not checked'; SET @sbcis_data_complete = 0;
  SET @sbcis_actual_boreholes = 0; SET @sbcis_actual_layers = 0;
  SET @sbcis_actual_directory_pairs = 0; SET @sbcis_new_municipality_rows = 0; SET @sbcis_new_barangay_rows = 0;
  START TRANSACTION;
  SET @sbcis_revision_rows = (SELECT COUNT(*) FROM system_revisions WHERE revision_name='interpolation_source');
  SELECT revision_value INTO @sbcis_revision_before
  FROM system_revisions WHERE revision_name='interpolation_source' FOR UPDATE;
  SET @sbcis_ambiguous_directory_rows = (
    SELECT COUNT(*) FROM tmp_sbcis_import_directory d
    WHERE (SELECT COUNT(*) FROM municipalities m WHERE m.municipality_name=d.municipality_name)>1
       OR (SELECT COUNT(*) FROM barangays br JOIN municipalities m ON m.municipality_id=br.municipality_id
           WHERE m.municipality_name=d.municipality_name AND br.barangay_name=d.barangay_name)>1
  );
  SET @sbcis_unmapped_boreholes = (
    SELECT COUNT(*) FROM tmp_sbcis_import_boreholes t
    WHERE NOT EXISTS (SELECT 1 FROM tmp_sbcis_import_directory d WHERE d.municipality_name=t.municipality_name AND d.barangay_name=t.barangay_name)
  );
  SET @sbcis_code_conflicts = (SELECT COUNT(*) FROM boreholes b JOIN tmp_sbcis_import_boreholes t ON LOWER(b.borehole_code)=LOWER(t.borehole_code));
  SET @sbcis_coordinate_conflicts = (SELECT COUNT(*) FROM boreholes b JOIN tmp_sbcis_import_boreholes t ON b.latitude=t.latitude AND b.longitude=t.longitude AND LOWER(b.borehole_code)<>LOWER(t.borehole_code));
  SET @sbcis_new_municipality_rows = (
    SELECT COUNT(*) FROM (SELECT DISTINCT municipality_name FROM tmp_sbcis_import_directory) d
    WHERE NOT EXISTS (SELECT 1 FROM municipalities m WHERE m.municipality_name=d.municipality_name)
  );
  SET @sbcis_new_barangay_rows = (
    SELECT COUNT(*) FROM tmp_sbcis_import_directory d
    WHERE NOT EXISTS (
      SELECT 1 FROM barangays br JOIN municipalities m ON m.municipality_id=br.municipality_id
      WHERE m.municipality_name=d.municipality_name AND br.barangay_name=d.barangay_name
    )
  );
  SET @sbcis_preflight_ok = IF(
    (SELECT COUNT(*) FROM tmp_sbcis_import_boreholes)=50
    AND (SELECT COUNT(*) FROM tmp_sbcis_import_layers)=198
    AND (SELECT COUNT(*) FROM tmp_sbcis_import_directory)=21
    AND @sbcis_revision_rows=1 AND @sbcis_revision_before IS NOT NULL
    AND @sbcis_ambiguous_directory_rows=0 AND @sbcis_unmapped_boreholes=0
    AND @sbcis_code_conflicts=0 AND @sbcis_coordinate_conflicts=0,
    1,0);
  IF @sbcis_preflight_ok=1 THEN
    INSERT INTO municipalities (municipality_name)
    SELECT DISTINCT d.municipality_name FROM tmp_sbcis_import_directory d
    WHERE NOT EXISTS (SELECT 1 FROM municipalities m WHERE m.municipality_name=d.municipality_name);
    INSERT INTO barangays (municipality_id, barangay_name)
    SELECT m.municipality_id, d.barangay_name FROM tmp_sbcis_import_directory d
    JOIN municipalities m ON m.municipality_name=d.municipality_name
    WHERE NOT EXISTS (SELECT 1 FROM barangays br WHERE br.municipality_id=m.municipality_id AND br.barangay_name=d.barangay_name);
  END IF;
  SET @sbcis_actual_directory_pairs = (
    SELECT COUNT(*) FROM tmp_sbcis_import_directory d
    JOIN municipalities m ON m.municipality_name=d.municipality_name
    JOIN barangays br ON br.municipality_id=m.municipality_id AND br.barangay_name=d.barangay_name
  );
  INSERT INTO boreholes (borehole_code, municipality_id, barangay_id, borehole_depth_m, latitude, longitude)
  SELECT t.borehole_code,m.municipality_id,br.barangay_id,t.borehole_depth_m,t.latitude,t.longitude
  FROM tmp_sbcis_import_boreholes t JOIN municipalities m ON m.municipality_name=t.municipality_name
  JOIN barangays br ON br.municipality_id=m.municipality_id AND br.barangay_name=t.barangay_name
  WHERE @sbcis_preflight_ok=1 AND @sbcis_actual_directory_pairs=21;
  INSERT INTO soil_layers (borehole_id,layer_number,soil_type,soil_classification,soil_description,depth_from_m,depth_to_m,spt_n_value,bearing_capacity_kpa)
  SELECT b.borehole_id,t.layer_number,t.soil_type,t.soil_type,t.soil_description,t.depth_from_m,t.depth_to_m,t.spt_n_value,t.bearing_capacity_kpa
  FROM tmp_sbcis_import_layers t JOIN boreholes b ON b.borehole_code=t.borehole_code
  WHERE @sbcis_preflight_ok=1 AND @sbcis_actual_directory_pairs=21;
  SET @sbcis_actual_boreholes=(SELECT COUNT(*) FROM boreholes b JOIN tmp_sbcis_import_boreholes t ON b.borehole_code=t.borehole_code);
  SET @sbcis_actual_layers=(SELECT COUNT(*) FROM soil_layers l JOIN boreholes b ON b.borehole_id=l.borehole_id JOIN tmp_sbcis_import_layers t ON t.borehole_code=b.borehole_code AND t.layer_number=l.layer_number);
  SET @sbcis_data_complete=IF(@sbcis_preflight_ok=1 AND @sbcis_actual_directory_pairs=21 AND @sbcis_actual_boreholes=50 AND @sbcis_actual_layers=198,1,0);
  SET @sbcis_revision_after=(SELECT revision_value FROM system_revisions WHERE revision_name='interpolation_source');
  SET @sbcis_revision_delta=@sbcis_revision_after-@sbcis_revision_before;
  IF @sbcis_data_complete=1 AND @sbcis_revision_delta=0 THEN
    -- No row-level revision trigger fired; advance the source revision once for this complete atomic import.
    UPDATE system_revisions SET revision_value=revision_value+1
    WHERE revision_name='interpolation_source' AND revision_value=@sbcis_revision_before;
    SET @sbcis_revision_after=(SELECT revision_value FROM system_revisions WHERE revision_name='interpolation_source');
    SET @sbcis_revision_delta=@sbcis_revision_after-@sbcis_revision_before;
    SET @sbcis_revision_mode='single fallback increment (no row trigger increments)';
  ELSEIF @sbcis_data_complete=1 AND @sbcis_revision_delta=248 THEN
    SET @sbcis_revision_mode='row triggers advanced revision by 248';
  ELSE
    SET @sbcis_revision_mode='unexpected revision delta; transaction blocked';
  END IF;
  SET @sbcis_success=IF(@sbcis_data_complete=1 AND ((@sbcis_revision_mode='row triggers advanced revision by 248' AND @sbcis_revision_delta=248) OR (@sbcis_revision_mode='single fallback increment (no row trigger increments)' AND @sbcis_revision_delta=1)),1,0);
  IF @sbcis_success=1 THEN COMMIT; ELSE ROLLBACK; END IF;
END$$
DELIMITER ;
CALL sbcis_import_20261206();
DROP PROCEDURE sbcis_import_20261206;

SELECT IF(@sbcis_success=1,'IMPORT COMMITTED','IMPORT ROLLED BACK / BLOCKED') AS status,@sbcis_preflight_ok AS preflight_ok,@sbcis_ambiguous_directory_rows AS ambiguous_directory_rows,@sbcis_unmapped_boreholes AS unmapped_boreholes,@sbcis_code_conflicts AS borehole_code_conflicts,@sbcis_coordinate_conflicts AS coordinate_conflicts,@sbcis_new_municipality_rows AS planned_new_municipalities,@sbcis_new_barangay_rows AS planned_new_barangays,@sbcis_actual_directory_pairs AS resolved_directory_pairs,@sbcis_actual_boreholes AS checked_boreholes,@sbcis_actual_layers AS checked_layers,@sbcis_revision_before AS interpolation_revision_before,@sbcis_revision_after AS interpolation_revision_after,@sbcis_revision_delta AS interpolation_revision_delta,@sbcis_revision_mode AS interpolation_revision_mode,@sbcis_error AS sql_error_note;
SELECT b.borehole_code,m.municipality_name,br.barangay_name,b.latitude,b.longitude,b.borehole_depth_m,COUNT(l.soil_layer_id) AS layer_count FROM tmp_sbcis_import_boreholes t JOIN boreholes b ON b.borehole_code=t.borehole_code JOIN municipalities m ON m.municipality_id=b.municipality_id JOIN barangays br ON br.barangay_id=b.barangay_id LEFT JOIN soil_layers l ON l.borehole_id=b.borehole_id WHERE @sbcis_success=1 GROUP BY b.borehole_id,b.borehole_code,m.municipality_name,br.barangay_name,b.latitude,b.longitude,b.borehole_depth_m ORDER BY b.borehole_code;
SELECT b.borehole_code,l.layer_number,l.depth_from_m,l.depth_to_m,l.soil_type,l.spt_n_value,l.bearing_capacity_kpa,l.soil_description FROM tmp_sbcis_import_layers t JOIN boreholes b ON b.borehole_code=t.borehole_code JOIN soil_layers l ON l.borehole_id=b.borehole_id AND l.layer_number=t.layer_number WHERE @sbcis_success=1 ORDER BY b.borehole_code,l.layer_number;
DROP TEMPORARY TABLE tmp_sbcis_import_layers;
DROP TEMPORARY TABLE tmp_sbcis_import_boreholes;
DROP TEMPORARY TABLE tmp_sbcis_import_directory;
