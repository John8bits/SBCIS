SET NAMES utf8mb4;
USE `sbcdb`;

CREATE TEMPORARY TABLE `tmp_sbc_import_boreholes` (
  `borehole_code` VARCHAR(50) NOT NULL PRIMARY KEY,
  `municipality_id` INT UNSIGNED NOT NULL,
  `barangay_id` INT UNSIGNED NOT NULL,
  `borehole_depth_m` DECIMAL(8,2) NOT NULL,
  `latitude` DECIMAL(10,7) NOT NULL,
  `longitude` DECIMAL(10,7) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TEMPORARY TABLE `tmp_sbc_import_layers` (
  `borehole_code` VARCHAR(50) NOT NULL,
  `layer_number` INT UNSIGNED NOT NULL,
  `soil_type` VARCHAR(100) NOT NULL,
  `soil_classification` VARCHAR(100) NOT NULL,
  `soil_description` TEXT NULL,
  `depth_from_m` DECIMAL(8,2) NOT NULL,
  `depth_to_m` DECIMAL(8,2) NOT NULL,
  `spt_n_value` INT UNSIGNED NOT NULL,
  `bearing_capacity_kpa` DECIMAL(10,2) NOT NULL,
  PRIMARY KEY (`borehole_code`, `layer_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TEMPORARY TABLE `tmp_sbc_new_codes` (
  `borehole_code` VARCHAR(50) NOT NULL PRIMARY KEY
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Source boreholes
INSERT INTO `tmp_sbc_import_boreholes`
(`borehole_code`, `municipality_id`, `barangay_id`, `borehole_depth_m`, `latitude`, `longitude`) VALUES
('S3-ANAHAWAN-CAPACUHAN-BH-1', 13, 33, 3.00, 10.2911850, 125.2405450), -- Sheet3 rows 2-4
('S3-ANAHAWAN-CAPACUHAN-BH-2', 13, 33, 3.00, 10.2911730, 125.2406140), -- Sheet3 rows 5-7
('S3-ANAHAWAN-CAPACUHAN-BH-3', 13, 33, 3.00, 10.2911170, 125.2406400), -- Sheet3 rows 8-10
('S3-MALITBOG-CANTAMUAC-BH-1', 11, 340, 3.00, 10.1091880, 125.0098830), -- Sheet3 rows 12-14
('S3-MALITBOG-CANTAMUAC-BH-2', 11, 340, 3.00, 10.1091770, 125.0098290), -- Sheet3 rows 15-17
('S3-MALITBOG-CANTAMUAC-BH-3', 11, 340, 3.00, 10.1091640, 125.0097590), -- Sheet3 rows 18-20
('S3-LILOAN-ANILAO-BH-1', 12, 251, 3.00, 10.1527060, 125.1406420), -- Sheet3 rows 32-34
('S3-LILOAN-ANILAO-BH-2', 12, 251, 3.00, 10.1526320, 125.1405860), -- Sheet3 rows 35-37
('S3-LILOAN-ANILAO-BH-3', 12, 251, 3.00, 10.1525380, 125.1405100), -- Sheet3 rows 38-40
('S3-BONTOC-ESPERANZA-BH-1', 14, 56, 3.00, 10.3586111, 124.9302778), -- Sheet3 rows 42-44
('S3-BONTOC-ESPERANZA-BH-2', 14, 56, 3.00, 10.3586111, 124.9302778), -- Sheet3 rows 45-47
('S3-BONTOC-ESPERANZA-BH-3', 14, 56, 3.00, 10.3586111, 124.9302778), -- Sheet3 rows 48-50
('S3-TOMAS-OPPUS-MASLOG-BH-1', 20, 624, 1.50, 10.2788900, 124.9816830), -- Sheet3 rows 52-52
('S3-TOMAS-OPPUS-MASLOG-BH-2', 20, 624, 1.50, 10.2789160, 124.9817450), -- Sheet3 rows 53-53
('S3-TOMAS-OPPUS-MASLOG-BH-3', 20, 624, 1.50, 10.2789400, 124.9818020), -- Sheet3 rows 54-54
('S3-SOGOD-LIBAS-BH-1', 9, 575, 3.00, 10.4320100, 124.9942020), -- Sheet3 rows 60-62
('S3-SOGOD-LIBAS-BH-2', 9, 575, 3.00, 10.4320100, 124.9942020), -- Sheet3 rows 63-65
('S3-SOGOD-LIBAS-BH-3', 9, 575, 3.00, 10.4320100, 124.9942020), -- Sheet3 rows 66-68
('S3-BONTOC-DIVISORIA-BH-1', 14, 55, 3.00, 10.3419750, 124.9656420), -- Sheet3 rows 80-82
('S3-BONTOC-DIVISORIA-BH-2', 14, 55, 3.00, 10.3420440, 124.9656890), -- Sheet3 rows 83-85
('S3-BONTOC-DIVISORIA-BH-3', 14, 55, 3.00, 10.3421300, 124.9657340), -- Sheet3 rows 86-88
('S3-MALITBOG-CABUL-ANONAN-BH-1', 11, 336, 3.00, 10.1630556, 124.9977778), -- Sheet3 rows 90-92
('S3-MALITBOG-CABUL-ANONAN-BH-2', 11, 336, 3.00, 10.1630556, 124.9977778), -- Sheet3 rows 93-95
('S3-MALITBOG-CABUL-ANONAN-BH-3', 11, 336, 3.00, 10.1630556, 124.9977778), -- Sheet3 rows 96-98
('S3-BONTOC-PANGI-BH-1', 14, 71, 3.00, 10.3805556, 124.9569444), -- Sheet3 rows 100-102
('S3-BONTOC-PANGI-BH-2', 14, 71, 3.00, 10.3805556, 124.9569444), -- Sheet3 rows 103-105
('S3-BONTOC-PANGI-BH-3', 14, 71, 3.00, 10.3805556, 124.9569444), -- Sheet3 rows 106-108
('S3-PINTUYAN-COGON-BH-1', 2, 419, 3.00, 9.9130670, 125.2605700), -- Sheet3 rows 110-112
('S3-PINTUYAN-COGON-BH-2', 2, 419, 3.00, 9.9130670, 125.2605700), -- Sheet3 rows 113-115
('S3-PINTUYAN-COGON-BH-3', 2, 419, 3.00, 9.9130670, 125.2605700), -- Sheet3 rows 116-118
('S3-PINTUYAN-MANGLIT-BH-1', 2, 2, 3.00, 9.9738889, 125.2211111), -- Sheet3 rows 120-122
('S3-PINTUYAN-MANGLIT-BH-2', 2, 2, 3.00, 9.9738889, 125.2211111), -- Sheet3 rows 123-125
('S3-PINTUYAN-MANGLIT-BH-3', 2, 2, 3.00, 9.9738889, 125.2211111), -- Sheet3 rows 126-128
('S3-HINUNANGAN-NAVA-BH-1', 15, 200, 1.50, 10.3058333, 125.1852778), -- Sheet3 rows 130-130
('S3-HINUNANGAN-NAVA-BH-2', 15, 200, 1.50, 10.3058333, 125.1852778), -- Sheet3 rows 131-131
('S3-HINUNANGAN-NAVA-BH-3', 15, 200, 1.50, 10.3058333, 125.1852778), -- Sheet3 rows 132-132
('S3-SAN-FRANCISCO-CENTRAL-BH-1', 18, 461, 3.00, 10.0575000, 125.1586111), -- Sheet3 rows 134-136
('S3-SAN-FRANCISCO-CENTRAL-BH-2', 18, 461, 3.00, 10.0575000, 125.1586111), -- Sheet3 rows 137-139
('S3-SAN-FRANCISCO-CENTRAL-BH-3', 18, 461, 3.00, 10.0575000, 125.1586111), -- Sheet3 rows 140-142
('DP1-MACROHON-ICHON-BH-1', 10, 29, 15.00, 10.1116900, 124.9061300), -- dp 1 rows 22-31
('DP1-MACROHON-ICHON-BH-2', 10, 29, 15.00, 10.1116900, 124.9061300); -- dp 1 rows 32-41

-- Source soil measurements
INSERT INTO `tmp_sbc_import_layers`
(`borehole_code`, `layer_number`, `soil_type`, `soil_classification`, `soil_description`, `depth_from_m`, `depth_to_m`, `spt_n_value`, `bearing_capacity_kpa`) VALUES
('S3-ANAHAWAN-CAPACUHAN-BH-1', 1, 'Silty Sand', 'Silty Sand', NULL, 0.00, 1.50, 18, 75.00), -- Sheet3 row 2
('S3-ANAHAWAN-CAPACUHAN-BH-1', 2, 'Silty Sand', 'Silty Sand', NULL, 1.50, 2.00, 40, 100.00), -- Sheet3 row 3
('S3-ANAHAWAN-CAPACUHAN-BH-1', 3, 'Silty Sand', 'Silty Sand', NULL, 2.00, 3.00, 58, 175.00), -- Sheet3 row 4
('S3-ANAHAWAN-CAPACUHAN-BH-2', 1, 'Silty Sand', 'Silty Sand', 'Foundation condition / type: Recommended', 0.00, 1.50, 18, 75.00), -- Sheet3 row 5
('S3-ANAHAWAN-CAPACUHAN-BH-2', 2, 'Silty Sand', 'Silty Sand', 'Foundation condition / type: footing width should not more than 2.5 meters', 1.50, 2.00, 42, 100.00), -- Sheet3 row 6
('S3-ANAHAWAN-CAPACUHAN-BH-2', 3, 'Silty Sand', 'Silty Sand', NULL, 2.00, 3.00, 58, 175.00), -- Sheet3 row 7
('S3-ANAHAWAN-CAPACUHAN-BH-3', 1, 'Silty Sand', 'Silty Sand', NULL, 0.00, 1.50, 19, 75.00), -- Sheet3 row 8
('S3-ANAHAWAN-CAPACUHAN-BH-3', 2, 'Silty Sand', 'Silty Sand', NULL, 1.50, 2.00, 42, 100.00), -- Sheet3 row 9
('S3-ANAHAWAN-CAPACUHAN-BH-3', 3, 'Silty Sand', 'Silty Sand', NULL, 2.00, 3.00, 59, 175.00), -- Sheet3 row 10
('S3-MALITBOG-CANTAMUAC-BH-1', 1, 'Sandy Silt', 'Sandy Silt', NULL, 0.00, 1.50, 35, 85.00), -- Sheet3 row 12
('S3-MALITBOG-CANTAMUAC-BH-1', 2, 'Sandy Silt', 'Sandy Silt', NULL, 1.50, 2.00, 35, 115.00), -- Sheet3 row 13
('S3-MALITBOG-CANTAMUAC-BH-1', 3, 'Sandy Silt', 'Sandy Silt', NULL, 2.00, 3.00, 42, 160.00), -- Sheet3 row 14
('S3-MALITBOG-CANTAMUAC-BH-2', 1, 'Sandy Silt', 'Sandy Silt', 'Foundation condition / type: Recommended', 0.00, 1.50, 37, 85.00), -- Sheet3 row 15
('S3-MALITBOG-CANTAMUAC-BH-2', 2, 'Sandy Silt', 'Sandy Silt', 'Foundation condition / type: footing width should not more than 2.5 meters', 1.50, 2.00, 37, 115.00), -- Sheet3 row 16
('S3-MALITBOG-CANTAMUAC-BH-2', 3, 'Sandy Silt', 'Sandy Silt', NULL, 2.00, 3.00, 43, 160.00), -- Sheet3 row 17
('S3-MALITBOG-CANTAMUAC-BH-3', 1, 'Sandy Silt', 'Sandy Silt', NULL, 0.00, 1.50, 40, 85.00), -- Sheet3 row 18
('S3-MALITBOG-CANTAMUAC-BH-3', 2, 'Sandy Silt', 'Sandy Silt', NULL, 1.50, 2.00, 40, 115.00), -- Sheet3 row 19
('S3-MALITBOG-CANTAMUAC-BH-3', 3, 'Sandy Silt', 'Sandy Silt', NULL, 2.00, 3.00, 45, 160.00), -- Sheet3 row 20
('S3-LILOAN-ANILAO-BH-1', 1, 'Sandy Silt', 'Sandy Silt', NULL, 0.00, 1.50, 28, 75.00), -- Sheet3 row 32
('S3-LILOAN-ANILAO-BH-1', 2, 'Sandy Silt', 'Sandy Silt', NULL, 1.50, 2.00, 28, 100.00), -- Sheet3 row 33
('S3-LILOAN-ANILAO-BH-1', 3, 'Sandy Silt', 'Sandy Silt', NULL, 2.00, 3.00, 41, 150.00), -- Sheet3 row 34
('S3-LILOAN-ANILAO-BH-2', 1, 'Sandy Silt', 'Sandy Silt', 'Foundation condition / type: Recommended', 0.00, 1.50, 28, 75.00), -- Sheet3 row 35
('S3-LILOAN-ANILAO-BH-2', 2, 'Sandy Silt', 'Sandy Silt', 'Foundation condition / type: footing width should not more than 2.5 meters', 1.50, 2.00, 28, 100.00), -- Sheet3 row 36
('S3-LILOAN-ANILAO-BH-2', 3, 'Sandy Silt', 'Sandy Silt', NULL, 2.00, 3.00, 42, 150.00), -- Sheet3 row 37
('S3-LILOAN-ANILAO-BH-3', 1, 'Sandy Silt', 'Sandy Silt', NULL, 0.00, 1.50, 29, 75.00), -- Sheet3 row 38
('S3-LILOAN-ANILAO-BH-3', 2, 'Sandy Silt', 'Sandy Silt', NULL, 1.50, 2.00, 29, 100.00), -- Sheet3 row 39
('S3-LILOAN-ANILAO-BH-3', 3, 'Sandy Silt', 'Sandy Silt', NULL, 2.00, 3.00, 42, 150.00), -- Sheet3 row 40
('S3-BONTOC-ESPERANZA-BH-1', 1, 'Sandy Silt', 'Sandy Silt', NULL, 0.00, 1.50, 12, 70.00), -- Sheet3 row 42
('S3-BONTOC-ESPERANZA-BH-1', 2, 'Sandy Silt', 'Sandy Silt', NULL, 1.50, 2.00, 12, 90.00), -- Sheet3 row 43
('S3-BONTOC-ESPERANZA-BH-1', 3, 'Sandy Silt', 'Sandy Silt', NULL, 2.00, 3.00, 19, 130.00), -- Sheet3 row 44
('S3-BONTOC-ESPERANZA-BH-2', 1, 'Sandy Silt', 'Sandy Silt', 'Foundation condition / type: Recommended', 0.00, 1.50, 12, 70.00), -- Sheet3 row 45
('S3-BONTOC-ESPERANZA-BH-2', 2, 'Sandy Silt', 'Sandy Silt', 'Foundation condition / type: footing width should not more than 2.5 meters', 1.50, 2.00, 12, 90.00), -- Sheet3 row 46
('S3-BONTOC-ESPERANZA-BH-2', 3, 'Sandy Silt', 'Sandy Silt', NULL, 2.00, 3.00, 19, 130.00), -- Sheet3 row 47
('S3-BONTOC-ESPERANZA-BH-3', 1, 'Sandy Silt', 'Sandy Silt', NULL, 0.00, 1.50, 13, 70.00), -- Sheet3 row 48
('S3-BONTOC-ESPERANZA-BH-3', 2, 'Sandy Silt', 'Sandy Silt', NULL, 1.50, 2.00, 13, 90.00), -- Sheet3 row 49
('S3-BONTOC-ESPERANZA-BH-3', 3, 'Sandy Silt', 'Sandy Silt', NULL, 2.00, 3.00, 19, 130.00), -- Sheet3 row 50
('S3-TOMAS-OPPUS-MASLOG-BH-1', 1, 'Clayey Silt', 'Clayey Silt', 'Foundation condition / type: Applicable only to a width of 3.0m equal or less', 1.05, 1.50, 16, 140.00), -- Sheet3 row 52
('S3-TOMAS-OPPUS-MASLOG-BH-2', 1, 'Clayey Silt', 'Clayey Silt', 'Foundation condition / type: ISOLATED', 1.05, 1.50, 17, 140.00), -- Sheet3 row 53
('S3-TOMAS-OPPUS-MASLOG-BH-3', 1, 'Clayey Silt', 'Clayey Silt', NULL, 1.05, 1.50, 19, 140.00), -- Sheet3 row 54
('S3-SOGOD-LIBAS-BH-1', 1, 'Sandy Silt', 'Sandy Silt', NULL, 0.00, 1.50, 39, 90.00), -- Sheet3 row 60
('S3-SOGOD-LIBAS-BH-1', 2, 'Sandy Silt', 'Sandy Silt', NULL, 1.50, 2.00, 39, 110.00), -- Sheet3 row 61
('S3-SOGOD-LIBAS-BH-1', 3, 'Sandy Silt', 'Sandy Silt', NULL, 2.00, 3.00, 61, 160.00), -- Sheet3 row 62
('S3-SOGOD-LIBAS-BH-2', 1, 'Sandy Silt', 'Sandy Silt', 'Foundation condition / type: Recommended', 0.00, 1.50, 40, 90.00), -- Sheet3 row 63
('S3-SOGOD-LIBAS-BH-2', 2, 'Sandy Silt', 'Sandy Silt', 'Foundation condition / type: footing width should not more than 2.5 meters', 1.50, 2.00, 40, 110.00), -- Sheet3 row 64
('S3-SOGOD-LIBAS-BH-2', 3, 'Sandy Silt', 'Sandy Silt', NULL, 2.00, 3.00, 62, 160.00), -- Sheet3 row 65
('S3-SOGOD-LIBAS-BH-3', 1, 'Sandy Silt', 'Sandy Silt', NULL, 0.00, 1.50, 40, 90.00), -- Sheet3 row 66
('S3-SOGOD-LIBAS-BH-3', 2, 'Sandy Silt', 'Sandy Silt', NULL, 1.50, 2.00, 40, 110.00), -- Sheet3 row 67
('S3-SOGOD-LIBAS-BH-3', 3, 'Sandy Silt', 'Sandy Silt', NULL, 2.00, 3.00, 61, 160.00), -- Sheet3 row 68
('S3-BONTOC-DIVISORIA-BH-1', 1, 'Sandy Silt', 'Sandy Silt', NULL, 0.00, 1.50, 11, 70.00), -- Sheet3 row 80
('S3-BONTOC-DIVISORIA-BH-1', 2, 'Sandy Silt', 'Sandy Silt', NULL, 1.50, 2.00, 11, 90.00), -- Sheet3 row 81
('S3-BONTOC-DIVISORIA-BH-1', 3, 'Sandy Silt', 'Sandy Silt', NULL, 2.00, 3.00, 11, 100.00), -- Sheet3 row 82
('S3-BONTOC-DIVISORIA-BH-2', 1, 'Sandy Silt', 'Sandy Silt', 'Foundation condition / type: Recommended', 0.00, 1.50, 11, 70.00), -- Sheet3 row 83
('S3-BONTOC-DIVISORIA-BH-2', 2, 'Sandy Silt', 'Sandy Silt', 'Foundation condition / type: footing width should not more than 2.5 meters', 1.50, 2.00, 11, 90.00), -- Sheet3 row 84
('S3-BONTOC-DIVISORIA-BH-2', 3, 'Sandy Silt', 'Sandy Silt', NULL, 2.00, 3.00, 12, 100.00), -- Sheet3 row 85
('S3-BONTOC-DIVISORIA-BH-3', 1, 'Sandy Silt', 'Sandy Silt', NULL, 0.00, 1.50, 12, 70.00), -- Sheet3 row 86
('S3-BONTOC-DIVISORIA-BH-3', 2, 'Sandy Silt', 'Sandy Silt', NULL, 1.50, 2.00, 12, 90.00), -- Sheet3 row 87
('S3-BONTOC-DIVISORIA-BH-3', 3, 'Sandy Silt', 'Sandy Silt', NULL, 2.00, 3.00, 12, 100.00), -- Sheet3 row 88
('S3-MALITBOG-CABUL-ANONAN-BH-1', 1, 'Sandy Silt', 'Sandy Silt', NULL, 0.00, 1.50, 16, 70.00), -- Sheet3 row 90
('S3-MALITBOG-CABUL-ANONAN-BH-1', 2, 'Sandy Silt', 'Sandy Silt', NULL, 1.50, 2.00, 14, 90.00), -- Sheet3 row 91
('S3-MALITBOG-CABUL-ANONAN-BH-1', 3, 'Sandy Silt', 'Sandy Silt', NULL, 2.00, 3.00, 14, 125.00), -- Sheet3 row 92
('S3-MALITBOG-CABUL-ANONAN-BH-2', 1, 'Sandy Silt', 'Sandy Silt', 'Foundation condition / type: Recommended', 0.00, 1.50, 16, 70.00), -- Sheet3 row 93
('S3-MALITBOG-CABUL-ANONAN-BH-2', 2, 'Sandy Silt', 'Sandy Silt', 'Foundation condition / type: footing width should not more than 2.5 meters', 1.50, 2.00, 15, 90.00), -- Sheet3 row 94
('S3-MALITBOG-CABUL-ANONAN-BH-2', 3, 'Sandy Silt', 'Sandy Silt', NULL, 2.00, 3.00, 15, 125.00), -- Sheet3 row 95
('S3-MALITBOG-CABUL-ANONAN-BH-3', 1, 'Sandy Silt', 'Sandy Silt', NULL, 0.00, 1.50, 17, 70.00), -- Sheet3 row 96
('S3-MALITBOG-CABUL-ANONAN-BH-3', 2, 'Sandy Silt', 'Sandy Silt', NULL, 1.50, 2.00, 15, 90.00), -- Sheet3 row 97
('S3-MALITBOG-CABUL-ANONAN-BH-3', 3, 'Sandy Silt', 'Sandy Silt', NULL, 2.00, 3.00, 15, 125.00), -- Sheet3 row 98
('S3-BONTOC-PANGI-BH-1', 1, 'Sandy Silt', 'Sandy Silt', NULL, 0.00, 1.50, 18, 75.00), -- Sheet3 row 100
('S3-BONTOC-PANGI-BH-1', 2, 'Sandy Silt', 'Sandy Silt', NULL, 1.50, 2.00, 18, 100.00), -- Sheet3 row 101
('S3-BONTOC-PANGI-BH-1', 3, 'Sandy Silt', 'Sandy Silt', NULL, 2.00, 3.00, 36, 160.00), -- Sheet3 row 102
('S3-BONTOC-PANGI-BH-2', 1, 'Sandy Silt', 'Sandy Silt', 'Foundation condition / type: Recommended', 0.00, 1.50, 19, 75.00), -- Sheet3 row 103
('S3-BONTOC-PANGI-BH-2', 2, 'Sandy Silt', 'Sandy Silt', 'Foundation condition / type: footing width should not more than 2.5 meters', 1.50, 2.00, 19, 100.00), -- Sheet3 row 104
('S3-BONTOC-PANGI-BH-2', 3, 'Sandy Silt', 'Sandy Silt', NULL, 2.00, 3.00, 35, 160.00), -- Sheet3 row 105
('S3-BONTOC-PANGI-BH-3', 1, 'Sandy Silt', 'Sandy Silt', NULL, 0.00, 1.50, 21, 75.00), -- Sheet3 row 106
('S3-BONTOC-PANGI-BH-3', 2, 'Sandy Silt', 'Sandy Silt', NULL, 1.50, 2.00, 35, 100.00), -- Sheet3 row 107
('S3-BONTOC-PANGI-BH-3', 3, 'Sandy Silt', 'Sandy Silt', NULL, 2.00, 3.00, 35, 160.00), -- Sheet3 row 108
('S3-PINTUYAN-COGON-BH-1', 1, 'Sandy Silt', 'Sandy Silt', NULL, 0.00, 1.50, 35, 90.00), -- Sheet3 row 110
('S3-PINTUYAN-COGON-BH-1', 2, 'Sandy Silt', 'Sandy Silt', NULL, 1.50, 2.00, 35, 110.00), -- Sheet3 row 111
('S3-PINTUYAN-COGON-BH-1', 3, 'Sandy Silt', 'Sandy Silt', NULL, 2.00, 3.00, 43, 160.00), -- Sheet3 row 112
('S3-PINTUYAN-COGON-BH-2', 1, 'Sandy Silt', 'Sandy Silt', 'Foundation condition / type: Recommended', 0.00, 1.50, 36, 90.00), -- Sheet3 row 113
('S3-PINTUYAN-COGON-BH-2', 2, 'Sandy Silt', 'Sandy Silt', 'Foundation condition / type: footing width should not more than 2.5 meters', 1.50, 2.00, 36, 110.00), -- Sheet3 row 114
('S3-PINTUYAN-COGON-BH-2', 3, 'Sandy Silt', 'Sandy Silt', NULL, 2.00, 3.00, 45, 160.00), -- Sheet3 row 115
('S3-PINTUYAN-COGON-BH-3', 1, 'Sandy Silt', 'Sandy Silt', NULL, 0.00, 1.50, 38, 90.00), -- Sheet3 row 116
('S3-PINTUYAN-COGON-BH-3', 2, 'Sandy Silt', 'Sandy Silt', NULL, 1.50, 2.00, 38, 110.00), -- Sheet3 row 117
('S3-PINTUYAN-COGON-BH-3', 3, 'Sandy Silt', 'Sandy Silt', NULL, 2.00, 3.00, 47, 160.00), -- Sheet3 row 118
('S3-PINTUYAN-MANGLIT-BH-1', 1, 'Clayey Silt', 'Clayey Silt', NULL, 0.00, 1.50, 32, 90.00), -- Sheet3 row 120
('S3-PINTUYAN-MANGLIT-BH-1', 2, 'Clayey Silt', 'Clayey Silt', NULL, 1.50, 2.00, 32, 110.00), -- Sheet3 row 121
('S3-PINTUYAN-MANGLIT-BH-1', 3, 'Clayey Silt', 'Clayey Silt', NULL, 2.00, 3.00, 42, 160.00), -- Sheet3 row 122
('S3-PINTUYAN-MANGLIT-BH-2', 1, 'Clayey Silt', 'Clayey Silt', 'Foundation condition / type: Recommended', 0.00, 1.50, 33, 90.00), -- Sheet3 row 123
('S3-PINTUYAN-MANGLIT-BH-2', 2, 'Clayey Silt', 'Clayey Silt', 'Foundation condition / type: footing width should not more than 2.5 meters', 1.50, 2.00, 33, 110.00), -- Sheet3 row 124
('S3-PINTUYAN-MANGLIT-BH-2', 3, 'Clayey Silt', 'Clayey Silt', NULL, 2.00, 3.00, 44, 160.00), -- Sheet3 row 125
('S3-PINTUYAN-MANGLIT-BH-3', 1, 'Clayey Silt', 'Clayey Silt', NULL, 0.00, 1.50, 35, 90.00), -- Sheet3 row 126
('S3-PINTUYAN-MANGLIT-BH-3', 2, 'Clayey Silt', 'Clayey Silt', NULL, 1.50, 2.00, 35, 110.00), -- Sheet3 row 127
('S3-PINTUYAN-MANGLIT-BH-3', 3, 'Clayey Silt', 'Clayey Silt', NULL, 2.00, 3.00, 46, 160.00), -- Sheet3 row 128
('S3-HINUNANGAN-NAVA-BH-1', 1, 'Sandy Silt', 'Sandy Silt', 'Foundation condition / type: Applicable only to a width of 3.0m equal or less', 0.00, 1.50, 10, 130.00), -- Sheet3 row 130
('S3-HINUNANGAN-NAVA-BH-2', 1, 'Sandy Silt', 'Sandy Silt', 'Foundation condition / type: ISOLATED', 0.00, 1.50, 11, 130.00), -- Sheet3 row 131
('S3-HINUNANGAN-NAVA-BH-3', 1, 'Sandy Silt', 'Sandy Silt', NULL, 0.00, 1.50, 12, 130.00), -- Sheet3 row 132
('S3-SAN-FRANCISCO-CENTRAL-BH-1', 1, 'Sandy Silt', 'Sandy Silt', NULL, 0.00, 1.50, 19, 75.00), -- Sheet3 row 134
('S3-SAN-FRANCISCO-CENTRAL-BH-1', 2, 'Sandy Silt', 'Sandy Silt', NULL, 1.50, 2.00, 19, 100.00), -- Sheet3 row 135
('S3-SAN-FRANCISCO-CENTRAL-BH-1', 3, 'Sandy Silt', 'Sandy Silt', NULL, 2.00, 3.00, 32, 160.00), -- Sheet3 row 136
('S3-SAN-FRANCISCO-CENTRAL-BH-2', 1, 'Sandy Silt', 'Sandy Silt', 'Foundation condition / type: Recommended', 0.00, 1.50, 23, 75.00), -- Sheet3 row 137
('S3-SAN-FRANCISCO-CENTRAL-BH-2', 2, 'Sandy Silt', 'Sandy Silt', 'Foundation condition / type: footing width should not more than 2.5 meters', 1.50, 2.00, 23, 100.00), -- Sheet3 row 138
('S3-SAN-FRANCISCO-CENTRAL-BH-2', 3, 'Sandy Silt', 'Sandy Silt', NULL, 2.00, 3.00, 36, 160.00), -- Sheet3 row 139
('S3-SAN-FRANCISCO-CENTRAL-BH-3', 1, 'Sandy Silt', 'Sandy Silt', NULL, 0.00, 1.50, 25, 75.00), -- Sheet3 row 140
('S3-SAN-FRANCISCO-CENTRAL-BH-3', 2, 'Sandy Silt', 'Sandy Silt', NULL, 1.50, 2.00, 25, 100.00), -- Sheet3 row 141
('S3-SAN-FRANCISCO-CENTRAL-BH-3', 3, 'Sandy Silt', 'Sandy Silt', NULL, 2.00, 3.00, 38, 160.00), -- Sheet3 row 142
('DP1-MACROHON-ICHON-BH-1', 1, 'silty sand', 'silty sand', 'Foundation condition / type: medium dense', 0.00, 1.50, 11, 106.00), -- dp 1 row 22
('DP1-MACROHON-ICHON-BH-1', 2, 'silty sand', 'silty sand', 'Foundation condition / type: medium dense', 1.50, 3.00, 11, 95.00), -- dp 1 row 23
('DP1-MACROHON-ICHON-BH-1', 3, 'silty sand', 'silty sand', 'Foundation condition / type: medium dense', 4.50, 6.00, 14, 138.00), -- dp 1 row 25
('DP1-MACROHON-ICHON-BH-1', 4, 'silty sand', 'silty sand', 'Foundation condition / type: medium dense', 6.00, 7.50, 14, 138.00), -- dp 1 row 26
('DP1-MACROHON-ICHON-BH-1', 5, 'silty sand', 'silty sand', 'Foundation condition / type: medium dense to dense', 9.00, 10.50, 21, 191.00), -- dp 1 row 28
('DP1-MACROHON-ICHON-BH-1', 6, 'silty sand', 'silty sand', 'Foundation condition / type: gravel', 10.50, 12.00, 24, 180.00), -- dp 1 row 29
('DP1-MACROHON-ICHON-BH-2', 1, 'silty sand', 'silty sand', 'Foundation condition / type: medium dense', 0.00, 1.50, 8, 106.00), -- dp 1 row 32
('DP1-MACROHON-ICHON-BH-2', 2, 'silty sand', 'silty sand', 'Foundation condition / type: medium dense', 1.50, 3.00, 8, 95.00), -- dp 1 row 33
('DP1-MACROHON-ICHON-BH-2', 3, 'silty sand', 'silty sand', 'Foundation condition / type: medium dense', 3.00, 4.50, 11, 117.00), -- dp 1 row 34
('DP1-MACROHON-ICHON-BH-2', 4, 'silty sand', 'silty sand', 'Foundation condition / type: medium dense', 4.50, 6.00, 14, 138.00), -- dp 1 row 35
('DP1-MACROHON-ICHON-BH-2', 5, 'silty sand', 'silty sand', 'Foundation condition / type: medium dense to dense', 6.00, 7.50, 17, 138.00), -- dp 1 row 36
('DP1-MACROHON-ICHON-BH-2', 6, 'silty sand', 'silty sand', 'Foundation condition / type: medium dense to dense', 7.50, 9.00, 16, 148.00), -- dp 1 row 37
('DP1-MACROHON-ICHON-BH-2', 7, 'silty sand', 'silty sand', 'Foundation condition / type: medium dense to dense', 9.00, 10.50, 20, 191.00), -- dp 1 row 38
('DP1-MACROHON-ICHON-BH-2', 8, 'silty sand', 'silty sand', 'Foundation condition / type: medium dense to dense', 10.50, 12.00, 20, 180.00), -- dp 1 row 39
('DP1-MACROHON-ICHON-BH-2', 9, 'completely weathered boulders', 'completely weathered boulders', 'Foundation condition / type: completely weathered boulders', 12.00, 13.50, 23, 201.00); -- dp 1 row 40

START TRANSACTION;

-- Identify new codes. A rerun does not overwrite previously imported records.
INSERT INTO `tmp_sbc_new_codes` (`borehole_code`)
SELECT s.borehole_code
FROM `tmp_sbc_import_boreholes` s
WHERE NOT EXISTS (
  SELECT 1 FROM `boreholes` b
  WHERE CONVERT(b.borehole_code USING utf8mb4) COLLATE utf8mb4_unicode_ci = s.borehole_code
);

INSERT INTO `boreholes`
(`borehole_code`, `municipality_id`, `barangay_id`, `borehole_depth_m`, `latitude`, `longitude`)
SELECT s.borehole_code, s.municipality_id, s.barangay_id,
       s.borehole_depth_m, s.latitude, s.longitude
FROM `tmp_sbc_import_boreholes` s
JOIN `tmp_sbc_new_codes` n ON n.borehole_code = s.borehole_code;
SET @sbc_new_boreholes = ROW_COUNT();

INSERT INTO `soil_layers`
(`borehole_id`, `layer_number`, `soil_type`, `soil_classification`, `soil_description`, `depth_from_m`, `depth_to_m`, `spt_n_value`, `bearing_capacity_kpa`)
SELECT b.borehole_id, s.layer_number, s.soil_type, s.soil_classification,
       s.soil_description, s.depth_from_m, s.depth_to_m, s.spt_n_value, s.bearing_capacity_kpa
FROM `tmp_sbc_import_layers` s
JOIN `tmp_sbc_new_codes` n ON n.borehole_code = s.borehole_code
JOIN `boreholes` b ON CONVERT(b.borehole_code USING utf8mb4) COLLATE utf8mb4_unicode_ci = s.borehole_code;
SET @sbc_new_layers = ROW_COUNT();

UPDATE `system_revisions`
SET `revision_value` = `revision_value` + 1
WHERE `revision_name` = 'interpolation_source' AND @sbc_new_boreholes > 0;

COMMIT;

-- Counts for this run (zero on a complete rerun).
SELECT @sbc_new_boreholes AS newly_inserted_boreholes,
       @sbc_new_layers AS newly_inserted_soil_layers;

-- Verify all included codes in the map, including any previously imported.
SELECT CASE WHEN s.borehole_code LIKE 'S3-%' THEN 'Sheet3' ELSE 'dp 1' END AS source_sheet,
       COUNT(DISTINCT v.borehole_id) AS total_boreholes,
       COUNT(v.soil_layer_id) AS total_soil_layers
FROM `tmp_sbc_import_boreholes` s
LEFT JOIN `v_geotechnical_map_data` v
  ON CONVERT(v.borehole_code USING utf8mb4) COLLATE utf8mb4_unicode_ci = s.borehole_code
GROUP BY source_sheet;

DROP TEMPORARY TABLE `tmp_sbc_import_layers`, `tmp_sbc_import_boreholes`, `tmp_sbc_new_codes`;

