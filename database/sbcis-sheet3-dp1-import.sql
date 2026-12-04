-- SBCIS import for COMPILED DATA.xlsx, tabs Sheet3 and dp 1.
-- Run the entire script on MySQL 8 with the intended SBCIS schema selected.
-- Preview is read-only for application data. Set to 1 to apply the batch.
-- Source map discrepancies appear in the output. Coordinates are kept as recorded.
-- A rerun skips existing codes, including legacy Sheet3 codes, without updating them.
-- Single depths are interval ends, starting at 0 or the previous depth.
-- Explicit intervals are used as supplied. Borehole depth is the deepest logged end.
-- Source blanks and nonnumeric SPT values remain NULL in numeric fields.
-- Source row 62 and 104 suffixes distinguish two different Maasin borehole groups.
SET NAMES utf8mb4;
SET @sbcis_s3dp1_apply = 0;
SET @sbcis_s3dp1_batch = 'sheet3-dp1-20261202';

DROP TEMPORARY TABLE IF EXISTS sbcis_s3dp1_boreholes, sbcis_s3dp1_layers, sbcis_s3dp1_targets;
CREATE TEMPORARY TABLE sbcis_s3dp1_boreholes (
    borehole_code VARCHAR(50) PRIMARY KEY,
    legacy_code VARCHAR(50) NOT NULL,
    source_sheet VARCHAR(10) NOT NULL,
    site_row INT NOT NULL,
    first_row INT NOT NULL,
    last_row INT NOT NULL,
    source_bh_id VARCHAR(30) NOT NULL,
    source_municipality VARCHAR(100) NOT NULL,
    source_barangay VARCHAR(100) NOT NULL,
    database_municipality VARCHAR(100) NOT NULL,
    database_barangay VARCHAR(100),
    latitude DECIMAL(10,7) NOT NULL,
    longitude DECIMAL(10,7) NOT NULL,
    total_depth_m DECIMAL(8,2) NOT NULL,
    coordinate_source_rows VARCHAR(100) NOT NULL,
    review_notes TEXT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TEMPORARY TABLE sbcis_s3dp1_layers (
    borehole_code VARCHAR(50) NOT NULL,
    layer_number INT UNSIGNED NOT NULL,
    source_row INT NOT NULL,
    source_depth VARCHAR(30) NOT NULL,
    soil_type VARCHAR(100) NOT NULL,
    soil_classification VARCHAR(100),
    soil_description TEXT,
    depth_from_m DECIMAL(8,2) NOT NULL,
    depth_to_m DECIMAL(8,2) NOT NULL,
    spt_n_value INT UNSIGNED,
    bearing_capacity_kpa DECIMAL(10,2),
    PRIMARY KEY (borehole_code, layer_number)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TEMPORARY TABLE sbcis_s3dp1_targets (
    borehole_code VARCHAR(50) PRIMARY KEY,
    municipality_id INT UNSIGNED,
    barangay_id INT UNSIGNED,
    borehole_id INT UNSIGNED,
    status VARCHAR(36) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

INSERT INTO sbcis_s3dp1_boreholes VALUES
    ('S3-ANAHAWAN-CAPACUHAN-BH-1', 'ANAHAWAN-CAPACUHAN-BH-1', 'Sheet3', 2, 2, 4, 'BH-1', 'Anahawan', 'Capacuhan', 'Anahawan', 'Capacuhan', 10.291185, 125.240545, 3.0, '2', NULL),
    ('S3-ANAHAWAN-CAPACUHAN-BH-2', 'ANAHAWAN-CAPACUHAN-BH-2', 'Sheet3', 2, 5, 7, 'BH-2', 'Anahawan', 'Capacuhan', 'Anahawan', 'Capacuhan', 10.291173, 125.240614, 3.0, '5', NULL),
    ('S3-ANAHAWAN-CAPACUHAN-BH-3', 'ANAHAWAN-CAPACUHAN-BH-3', 'Sheet3', 2, 8, 10, 'BH-3', 'Anahawan', 'Capacuhan', 'Anahawan', 'Capacuhan', 10.291117, 125.24064, 3.0, '8', NULL),
    ('S3-MALITBOG-CANTAMUAC-BH-1', 'MALITBOG-CANTAMUAC-BH-1', 'Sheet3', 12, 12, 14, 'BH-1', 'Malitbog', 'Cantamuac', 'Malitbog', 'Cantamuac', 10.109188, 125.009883, 3.0, '12', 'SBCIS map municipality at source coordinates: Padre Burgos / San Juan'),
    ('S3-MALITBOG-CANTAMUAC-BH-2', 'MALITBOG-CANTAMUAC-BH-2', 'Sheet3', 12, 15, 17, 'BH-2', 'Malitbog', 'Cantamuac', 'Malitbog', 'Cantamuac', 10.109177, 125.009829, 3.0, '15', 'SBCIS map municipality at source coordinates: Padre Burgos / San Juan'),
    ('S3-MALITBOG-CANTAMUAC-BH-3', 'MALITBOG-CANTAMUAC-BH-3', 'Sheet3', 12, 18, 20, 'BH-3', 'Malitbog', 'Cantamuac', 'Malitbog', 'Cantamuac', 10.109164, 125.009759, 3.0, '18', 'SBCIS map municipality at source coordinates: Padre Burgos / San Juan'),
    ('S3-LILOAN-ANILAO-BH-1', 'LILOAN-ANILAO-BH-1', 'Sheet3', 32, 32, 34, 'BH-1', 'Liloan', 'Anilao', 'Liloan', 'Anilao', 10.152706, 125.140642, 3.0, '32', NULL),
    ('S3-LILOAN-ANILAO-BH-2', 'LILOAN-ANILAO-BH-2', 'Sheet3', 32, 35, 37, 'BH-2', 'Liloan', 'Anilao', 'Liloan', 'Anilao', 10.152632, 125.140586, 3.0, '35', NULL),
    ('S3-LILOAN-ANILAO-BH-3', 'LILOAN-ANILAO-BH-3', 'Sheet3', 32, 38, 40, 'BH-3', 'Liloan', 'Anilao', 'Liloan', 'Anilao', 10.152538, 125.14051, 3.0, '38', NULL),
    ('S3-BONTOC-ESPERANZA-BH-1', 'BONTOC-ESPERANZA-BH-1', 'Sheet3', 42, 42, 44, 'BH-1', 'Bontoc', 'Esperanza', 'Bontoc', 'Esperanza', 10.358611111, 124.93027777778, 3.0, '42', NULL),
    ('S3-BONTOC-ESPERANZA-BH-2', 'BONTOC-ESPERANZA-BH-2', 'Sheet3', 42, 45, 47, 'BH-2', 'Bontoc', 'Esperanza', 'Bontoc', 'Esperanza', 10.358611111, 124.93027777778, 3.0, '45', NULL),
    ('S3-BONTOC-ESPERANZA-BH-3', 'BONTOC-ESPERANZA-BH-3', 'Sheet3', 42, 48, 50, 'BH-3', 'Bontoc', 'Esperanza', 'Bontoc', 'Esperanza', 10.358611111, 124.93027777778, 3.0, '48', NULL),
    ('S3-TOMAS-OPPUS-MASLOG-BH-1', 'TOMAS-OPPUS-MASLOG-BH-1', 'Sheet3', 52, 52, 52, 'BH-1', 'Tomas Oppus', 'Maslog', 'Tomas Oppus', 'Maslog', 10.27889, 124.981683, 1.5, '52', NULL),
    ('S3-TOMAS-OPPUS-MASLOG-BH-2', 'TOMAS-OPPUS-MASLOG-BH-2', 'Sheet3', 52, 53, 53, 'BH-2', 'Tomas Oppus', 'Maslog', 'Tomas Oppus', 'Maslog', 10.278916, 124.981745, 1.5, '53', NULL),
    ('S3-TOMAS-OPPUS-MASLOG-BH-3', 'TOMAS-OPPUS-MASLOG-BH-3', 'Sheet3', 52, 54, 54, 'BH-3', 'Tomas Oppus', 'Maslog', 'Tomas Oppus', 'Maslog', 10.27894, 124.981802, 1.5, '54', NULL),
    ('S3-SOGOD-SAN-ISIDRO-BH-1', 'SOGOD-SAN-ISIDRO-BH-1', 'Sheet3', 56, 56, 56, 'BH-1', 'Sogod', 'San Isidro', 'Sogod', 'San Isidro', 10.4119444444, 125.9905555556, 1.5, '56', 'Source coordinates do not intersect an SBCIS barangay polygon'),
    ('S3-SOGOD-SAN-ISIDRO-BH-2', 'SOGOD-SAN-ISIDRO-BH-2', 'Sheet3', 56, 57, 57, 'BH-2', 'Sogod', 'San Isidro', 'Sogod', 'San Isidro', 10.4119444444, 125.9905555556, 1.5, '57', 'Source coordinates do not intersect an SBCIS barangay polygon'),
    ('S3-SOGOD-SAN-ISIDRO-BH-3', 'SOGOD-SAN-ISIDRO-BH-3', 'Sheet3', 56, 58, 58, 'BH-3', 'Sogod', 'San Isidro', 'Sogod', 'San Isidro', 10.4119444444, 125.9905555556, 1.5, '58', 'Source coordinates do not intersect an SBCIS barangay polygon'),
    ('S3-SOGOD-LIBAS-BH-1', 'SOGOD-LIBAS-BH-1', 'Sheet3', 60, 60, 62, 'BH-1', 'Sogod', 'Libas', 'Sogod', 'Libas', 10.43201, 124.994202, 3.0, '60', 'SBCIS map barangay at source coordinates: Hibod-Hibod'),
    ('S3-SOGOD-LIBAS-BH-2', 'SOGOD-LIBAS-BH-2', 'Sheet3', 60, 63, 65, 'BH-2', 'Sogod', 'Libas', 'Sogod', 'Libas', 10.43201, 124.994202, 3.0, '63', 'SBCIS map barangay at source coordinates: Hibod-Hibod'),
    ('S3-SOGOD-LIBAS-BH-3', 'SOGOD-LIBAS-BH-3', 'Sheet3', 60, 66, 68, 'BH-3', 'Sogod', 'Libas', 'Sogod', 'Libas', 10.43201, 124.994202, 3.0, '66', 'SBCIS map barangay at source coordinates: Hibod-Hibod'),
    ('S3-SILAGO-AWAYON-BH-1', 'SILAGO-AWAYON-BH-1', 'Sheet3', 70, 70, 72, 'BH-1', 'Silago', 'Awayon', 'Silago', NULL, 10.4880555556, 125.1841666667, 3.0, '70', 'Source barangay has no exact unambiguous SBCIS match; database barangay left blank | SBCIS map barangay at source coordinates: Mercedes'),
    ('S3-SILAGO-AWAYON-BH-2', 'SILAGO-AWAYON-BH-2', 'Sheet3', 70, 73, 75, 'BH-2', 'Silago', 'Awayon', 'Silago', NULL, 10.4880555556, 125.1841666667, 3.0, '73', 'Source barangay has no exact unambiguous SBCIS match; database barangay left blank | SBCIS map barangay at source coordinates: Mercedes'),
    ('S3-SILAGO-AWAYON-BH-3', 'SILAGO-AWAYON-BH-3', 'Sheet3', 70, 76, 78, 'BH-3', 'Silago', 'Awayon', 'Silago', NULL, 10.4880555556, 125.1841666667, 3.0, '76', 'Source barangay has no exact unambiguous SBCIS match; database barangay left blank | SBCIS map barangay at source coordinates: Mercedes'),
    ('S3-BONTOC-DIVISORIA-BH-1', 'BONTOC-DIVISORIA-BH-1', 'Sheet3', 80, 80, 82, 'BH-1', 'Bontoc', 'Divisoria', 'Bontoc', 'Divisoria', 10.341975, 124.965642, 3.0, '80', NULL),
    ('S3-BONTOC-DIVISORIA-BH-2', 'BONTOC-DIVISORIA-BH-2', 'Sheet3', 80, 83, 85, 'BH-2', 'Bontoc', 'Divisoria', 'Bontoc', 'Divisoria', 10.342044, 124.965689, 3.0, '83', NULL),
    ('S3-BONTOC-DIVISORIA-BH-3', 'BONTOC-DIVISORIA-BH-3', 'Sheet3', 80, 86, 88, 'BH-3', 'Bontoc', 'Divisoria', 'Bontoc', 'Divisoria', 10.34213, 124.965734, 3.0, '86', NULL),
    ('S3-MALITBOG-CABUL-ANONAN-BH-1', 'MALITBOG-CABUL-ANONAN-BH-1', 'Sheet3', 90, 90, 92, 'BH-1', 'Malitbog', 'Cabul-anonan', 'Malitbog', 'Cabul-anonan (Pob.)', 10.1630555556, 124.9977777778, 3.0, '90,91,92', 'SBCIS map barangay at source coordinates: Pasil'),
    ('S3-MALITBOG-CABUL-ANONAN-BH-2', 'MALITBOG-CABUL-ANONAN-BH-2', 'Sheet3', 90, 93, 95, 'BH-2', 'Malitbog', 'Cabul-anonan', 'Malitbog', 'Cabul-anonan (Pob.)', 10.1630555556, 124.9977777778, 3.0, '93,94,95', 'SBCIS map barangay at source coordinates: Pasil'),
    ('S3-MALITBOG-CABUL-ANONAN-BH-3', 'MALITBOG-CABUL-ANONAN-BH-3', 'Sheet3', 90, 96, 98, 'BH-3', 'Malitbog', 'Cabul-anonan', 'Malitbog', 'Cabul-anonan (Pob.)', 10.1630555556, 124.9977777778, 3.0, '96,97,98', 'SBCIS map barangay at source coordinates: Pasil'),
    ('S3-BONTOC-PANGI-BH-1', 'BONTOC-PANGI-BH-1', 'Sheet3', 100, 100, 102, 'BH-1', 'Bontoc', 'Pangi', 'Bontoc', 'Pangi', 10.3805555556, 124.9569444444, 3.0, '100', 'SBCIS map barangay at source coordinates: Santa Cruz'),
    ('S3-BONTOC-PANGI-BH-2', 'BONTOC-PANGI-BH-2', 'Sheet3', 100, 103, 105, 'BH-2', 'Bontoc', 'Pangi', 'Bontoc', 'Pangi', 10.3805555556, 124.9569444444, 3.0, '103', 'SBCIS map barangay at source coordinates: Santa Cruz'),
    ('S3-BONTOC-PANGI-BH-3', 'BONTOC-PANGI-BH-3', 'Sheet3', 100, 106, 108, 'BH-3', 'Bontoc', 'Pangi', 'Bontoc', 'Pangi', 10.3805555556, 124.9569444444, 3.0, '106', 'SBCIS map barangay at source coordinates: Santa Cruz'),
    ('S3-PINTUYAN-COGON-BH-1', 'PINTUYAN-COGON-BH-1', 'Sheet3', 110, 110, 112, 'BH-1', 'Pintuyan', 'Cogon', 'Pintuyan', 'Cogon', 9.913067, 125.26057, 3.0, '110', NULL),
    ('S3-PINTUYAN-COGON-BH-2', 'PINTUYAN-COGON-BH-2', 'Sheet3', 110, 113, 115, 'BH-2', 'Pintuyan', 'Cogon', 'Pintuyan', 'Cogon', 9.913067, 125.26057, 3.0, '113', NULL),
    ('S3-PINTUYAN-COGON-BH-3', 'PINTUYAN-COGON-BH-3', 'Sheet3', 110, 116, 118, 'BH-3', 'Pintuyan', 'Cogon', 'Pintuyan', 'Cogon', 9.913067, 125.26057, 3.0, '116', NULL),
    ('S3-PINTUYAN-MANGLIT-BH-1', 'PINTUYAN-MANGLIT-BH-1', 'Sheet3', 120, 120, 122, 'BH-1', 'Pintuyan', 'Manglit', 'Pintuyan', 'Manglit', 9.9738888889, 125.2211111111, 3.0, '120,121,122', 'SBCIS map barangay at source coordinates: Catbawan'),
    ('S3-PINTUYAN-MANGLIT-BH-2', 'PINTUYAN-MANGLIT-BH-2', 'Sheet3', 120, 123, 125, 'BH-2', 'Pintuyan', 'Manglit', 'Pintuyan', 'Manglit', 9.9738888889, 125.2211111111, 3.0, '123,124,125', 'SBCIS map barangay at source coordinates: Catbawan'),
    ('S3-PINTUYAN-MANGLIT-BH-3', 'PINTUYAN-MANGLIT-BH-3', 'Sheet3', 120, 126, 128, 'BH-3', 'Pintuyan', 'Manglit', 'Pintuyan', 'Manglit', 9.9738888889, 125.2211111111, 3.0, '126,127,128', 'SBCIS map barangay at source coordinates: Catbawan'),
    ('S3-HINUNANGAN-NAVA-BH-1', 'HINUNANGAN-NAVA-BH-1', 'Sheet3', 130, 130, 130, 'BH-1', 'HInunangan', 'Nava', 'Hinunangan', 'Nava', 10.3058333333, 125.1852777778, 1.5, '130', 'SBCIS map municipality at source coordinates: Anahawan / Capacuhan'),
    ('S3-HINUNANGAN-NAVA-BH-2', 'HINUNANGAN-NAVA-BH-2', 'Sheet3', 130, 131, 131, 'BH-2', 'HInunangan', 'Nava', 'Hinunangan', 'Nava', 10.3058333333, 125.1852777778, 1.5, '131', 'SBCIS map municipality at source coordinates: Anahawan / Capacuhan'),
    ('S3-HINUNANGAN-NAVA-BH-3', 'HINUNANGAN-NAVA-BH-3', 'Sheet3', 130, 132, 132, 'BH-3', 'HInunangan', 'Nava', 'Hinunangan', 'Nava', 10.3058333333, 125.1852777778, 1.5, '132', 'SBCIS map municipality at source coordinates: Anahawan / Capacuhan'),
    ('S3-SAN-FRANCISCO-CENTRAL-BH-1', 'SAN-FRANCISCO-CENTRAL-BH-1', 'Sheet3', 134, 134, 136, 'BH-1', 'San Francisco', 'Central', 'San Francisco', 'Central (Pob.)', 10.0575, 125.1586111111, 3.0, '134,135,136', 'SBCIS map barangay at source coordinates: Dakit'),
    ('S3-SAN-FRANCISCO-CENTRAL-BH-2', 'SAN-FRANCISCO-CENTRAL-BH-2', 'Sheet3', 134, 137, 139, 'BH-2', 'San Francisco', 'Central', 'San Francisco', 'Central (Pob.)', 10.0575, 125.1586111111, 3.0, '137,138,139', 'SBCIS map barangay at source coordinates: Dakit'),
    ('S3-SAN-FRANCISCO-CENTRAL-BH-3', 'SAN-FRANCISCO-CENTRAL-BH-3', 'Sheet3', 134, 140, 142, 'BH-3', 'San Francisco', 'Central', 'San Francisco', 'Central (Pob.)', 10.0575, 125.1586111111, 3.0, '140,141,142', 'SBCIS map barangay at source coordinates: Dakit'),
    ('DP1-MACROHON-ICHON-BH-1', 'DP1-MACROHON-ICHON-BH-1', 'dp 1', 22, 22, 31, 'BH-1', 'Macrohon', 'Santolan-Brgy. Ichon', 'Macrohon', 'Ichon', 10.11169, 124.90613, 15.0, '22', NULL),
    ('DP1-MACROHON-ICHON-BH-2', 'DP1-MACROHON-ICHON-BH-2', 'dp 1', 22, 32, 41, 'BH-2', 'Macrohon', 'Santolan-Brgy. Ichon', 'Macrohon', 'Ichon', 10.11169, 124.90613, 15.0, '32', NULL),
    ('DP1-MALITBOG-TIGBAWAN-BH-1', 'DP1-MALITBOG-TIGBAWAN-BH-1', 'dp 1', 42, 42, 51, 'BH-1', 'Malitbog', 'Tigbawan', 'Malitbog', NULL, 10.198557, 124.941587, 15.0, '42', 'Source barangay has no exact unambiguous SBCIS match; database barangay left blank | SBCIS map barangay at source coordinates: Kauswagan'),
    ('DP1-MALITBOG-TIGBAWAN-BH-2', 'DP1-MALITBOG-TIGBAWAN-BH-2', 'dp 1', 42, 52, 61, 'BH-2', 'Malitbog', 'Tigbawan', 'Malitbog', NULL, 10.206083, 124.956857, 15.0, '52', 'Source barangay has no exact unambiguous SBCIS match; database barangay left blank | SBCIS map barangay at source coordinates: Fatima'),
    ('DP1-MAASIN-CITY-ST-NINO-R62-BH-1', 'DP1-MAASIN-CITY-ST-NINO-R62-BH-1', 'dp 1', 62, 62, 82, 'BH-1', 'Maasin City', 'St. Nino', 'City of Maasin', 'Santo Niño', 10.310056, 124.976751, 30.0, '62', 'SBCIS map municipality at source coordinates: Tomas Oppus / Bogo'),
    ('DP1-MAASIN-CITY-ST-NINO-R62-BH-2', 'DP1-MAASIN-CITY-ST-NINO-R62-BH-2', 'dp 1', 62, 83, 103, 'BH-2', 'Maasin City', 'St. Nino', 'City of Maasin', 'Santo Niño', 10.310079, 124.976535, 30.0, '83', 'SBCIS map municipality at source coordinates: Tomas Oppus / Bogo'),
    ('DP1-MAASIN-CITY-ST-NINO-R104-BH-1', 'DP1-MAASIN-CITY-ST-NINO-R104-BH-1', 'dp 1', 104, 104, 124, 'BH-1', 'Maasin City', 'St. Nino', 'City of Maasin', 'Santo Niño', 10.214096, 124.8731, 30.0, '104', 'SBCIS map barangay at source coordinates: Laboon'),
    ('DP1-MAASIN-CITY-ST-NINO-R104-BH-2', 'DP1-MAASIN-CITY-ST-NINO-R104-BH-2', 'dp 1', 104, 125, 145, 'BH-2', 'Maasin City', 'St. Nino', 'City of Maasin', 'Santo Niño', 10.2141, 124.8732, 30.0, '125', 'SBCIS map barangay at source coordinates: Laboon');

INSERT INTO sbcis_s3dp1_layers VALUES
    ('S3-ANAHAWAN-CAPACUHAN-BH-1', 1, 2, '1.5', 'Silty Sand', 'Silty Sand', NULL, 0, 1.5, 18, 75.0),
    ('S3-ANAHAWAN-CAPACUHAN-BH-1', 2, 3, '2.0', 'Silty Sand', 'Silty Sand', NULL, 1.5, 2.0, 40, 100.0),
    ('S3-ANAHAWAN-CAPACUHAN-BH-1', 3, 4, '3.0', 'Silty Sand', 'Silty Sand', NULL, 2.0, 3.0, 58, 175.0),
    ('S3-ANAHAWAN-CAPACUHAN-BH-2', 1, 5, '1.5', 'Silty Sand', 'Silty Sand', 'Recommended', 0, 1.5, 18, 75.0),
    ('S3-ANAHAWAN-CAPACUHAN-BH-2', 2, 6, '2.0', 'Silty Sand', 'Silty Sand', 'footing width should not more than 2.5 meters', 1.5, 2.0, 42, 100.0),
    ('S3-ANAHAWAN-CAPACUHAN-BH-2', 3, 7, '3.0', 'Silty Sand', 'Silty Sand', NULL, 2.0, 3.0, 58, 175.0),
    ('S3-ANAHAWAN-CAPACUHAN-BH-3', 1, 8, '1.5', 'Silty Sand', 'Silty Sand', NULL, 0, 1.5, 19, 75.0),
    ('S3-ANAHAWAN-CAPACUHAN-BH-3', 2, 9, '2.0', 'Silty Sand', 'Silty Sand', NULL, 1.5, 2.0, 42, 100.0),
    ('S3-ANAHAWAN-CAPACUHAN-BH-3', 3, 10, '3.0', 'Silty Sand', 'Silty Sand', NULL, 2.0, 3.0, 59, 175.0),
    ('S3-MALITBOG-CANTAMUAC-BH-1', 1, 12, '1.5', 'Sandy Silt', 'Sandy Silt', 'Source location: Malitbog / Cantamuac', 0, 1.5, 35, 85.0),
    ('S3-MALITBOG-CANTAMUAC-BH-1', 2, 13, '2.0', 'Sandy Silt', 'Sandy Silt', NULL, 1.5, 2.0, 35, 115.0),
    ('S3-MALITBOG-CANTAMUAC-BH-1', 3, 14, '3.0', 'Sandy Silt', 'Sandy Silt', NULL, 2.0, 3.0, 42, 160.0),
    ('S3-MALITBOG-CANTAMUAC-BH-2', 1, 15, '1.5', 'Sandy Silt', 'Sandy Silt', 'Recommended | Source location: Malitbog / Cantamuac', 0, 1.5, 37, 85.0),
    ('S3-MALITBOG-CANTAMUAC-BH-2', 2, 16, '2.0', 'Sandy Silt', 'Sandy Silt', 'footing width should not more than 2.5 meters', 1.5, 2.0, 37, 115.0),
    ('S3-MALITBOG-CANTAMUAC-BH-2', 3, 17, '3.0', 'Sandy Silt', 'Sandy Silt', NULL, 2.0, 3.0, 43, 160.0),
    ('S3-MALITBOG-CANTAMUAC-BH-3', 1, 18, '1.5', 'Sandy Silt', 'Sandy Silt', 'Source location: Malitbog / Cantamuac', 0, 1.5, 40, 85.0),
    ('S3-MALITBOG-CANTAMUAC-BH-3', 2, 19, '2.0', 'Sandy Silt', 'Sandy Silt', NULL, 1.5, 2.0, 40, 115.0),
    ('S3-MALITBOG-CANTAMUAC-BH-3', 3, 20, '3.0', 'Sandy Silt', 'Sandy Silt', NULL, 2.0, 3.0, 45, 160.0),
    ('S3-LILOAN-ANILAO-BH-1', 1, 32, '1.5', 'Sandy Silt', 'Sandy Silt', NULL, 0, 1.5, 28, 75.0),
    ('S3-LILOAN-ANILAO-BH-1', 2, 33, '2.0', 'Sandy Silt', 'Sandy Silt', NULL, 1.5, 2.0, 28, 100.0),
    ('S3-LILOAN-ANILAO-BH-1', 3, 34, '3.0', 'Sandy Silt', 'Sandy Silt', NULL, 2.0, 3.0, 41, 150.0),
    ('S3-LILOAN-ANILAO-BH-2', 1, 35, '1.5', 'Sandy Silt', 'Sandy Silt', 'Recommended', 0, 1.5, 28, 75.0),
    ('S3-LILOAN-ANILAO-BH-2', 2, 36, '2.0', 'Sandy Silt', 'Sandy Silt', 'footing width should not more than 2.5 meters', 1.5, 2.0, 28, 100.0),
    ('S3-LILOAN-ANILAO-BH-2', 3, 37, '3.0', 'Sandy Silt', 'Sandy Silt', NULL, 2.0, 3.0, 42, 150.0),
    ('S3-LILOAN-ANILAO-BH-3', 1, 38, '1.5', 'Sandy Silt', 'Sandy Silt', NULL, 0, 1.5, 29, 75.0),
    ('S3-LILOAN-ANILAO-BH-3', 2, 39, '2.0', 'Sandy Silt', 'Sandy Silt', NULL, 1.5, 2.0, 29, 100.0),
    ('S3-LILOAN-ANILAO-BH-3', 3, 40, '3.0', 'Sandy Silt', 'Sandy Silt', NULL, 2.0, 3.0, 42, 150.0),
    ('S3-BONTOC-ESPERANZA-BH-1', 1, 42, '1.5', 'Sandy Silt', 'Sandy Silt', NULL, 0, 1.5, 12, 70.0),
    ('S3-BONTOC-ESPERANZA-BH-1', 2, 43, '2.0', 'Sandy Silt', 'Sandy Silt', NULL, 1.5, 2.0, 12, 90.0),
    ('S3-BONTOC-ESPERANZA-BH-1', 3, 44, '3.0', 'Sandy Silt', 'Sandy Silt', NULL, 2.0, 3.0, 19, 130.0),
    ('S3-BONTOC-ESPERANZA-BH-2', 1, 45, '1.5', 'Sandy Silt', 'Sandy Silt', 'Recommended', 0, 1.5, 12, 70.0),
    ('S3-BONTOC-ESPERANZA-BH-2', 2, 46, '2.0', 'Sandy Silt', 'Sandy Silt', 'footing width should not more than 2.5 meters', 1.5, 2.0, 12, 90.0),
    ('S3-BONTOC-ESPERANZA-BH-2', 3, 47, '3.0', 'Sandy Silt', 'Sandy Silt', NULL, 2.0, 3.0, 19, 130.0),
    ('S3-BONTOC-ESPERANZA-BH-3', 1, 48, '1.5', 'Sandy Silt', 'Sandy Silt', NULL, 0, 1.5, 13, 70.0),
    ('S3-BONTOC-ESPERANZA-BH-3', 2, 49, '2.0', 'Sandy Silt', 'Sandy Silt', NULL, 1.5, 2.0, 13, 90.0),
    ('S3-BONTOC-ESPERANZA-BH-3', 3, 50, '3.0', 'Sandy Silt', 'Sandy Silt', NULL, 2.0, 3.0, 19, 130.0),
    ('S3-TOMAS-OPPUS-MASLOG-BH-1', 1, 52, '1.05-1.5', 'Clayey Silt', 'Clayey Silt', 'Applicable only to a width of 3.0m equal or less', 1.05, 1.5, 16, 140.0),
    ('S3-TOMAS-OPPUS-MASLOG-BH-2', 1, 53, '1.05-1.5', 'Clayey Silt', 'Clayey Silt', 'ISOLATED', 1.05, 1.5, 17, 140.0),
    ('S3-TOMAS-OPPUS-MASLOG-BH-3', 1, 54, '1.05-1.5', 'Clayey Silt', 'Clayey Silt', NULL, 1.05, 1.5, 19, 140.0),
    ('S3-SOGOD-SAN-ISIDRO-BH-1', 1, 56, '1.05-1.5', 'Sandy Silt', 'Sandy Silt', 'Applicable only to a width of 3.0m equal or less | Source location: Sogod / San Isidro', 1.05, 1.5, 9, 130.0),
    ('S3-SOGOD-SAN-ISIDRO-BH-2', 1, 57, '1.05-1.5', 'Sandy Silt', 'Sandy Silt', 'ISOLATED | Source location: Sogod / San Isidro', 1.05, 1.5, 13, 130.0),
    ('S3-SOGOD-SAN-ISIDRO-BH-3', 1, 58, '1.05-1.5', 'Sandy Silt', 'Sandy Silt', 'Source location: Sogod / San Isidro', 1.05, 1.5, 15, 130.0),
    ('S3-SOGOD-LIBAS-BH-1', 1, 60, '1.5', 'Sandy Silt', 'Sandy Silt', 'Source location: Sogod / Libas', 0, 1.5, 39, 90.0),
    ('S3-SOGOD-LIBAS-BH-1', 2, 61, '2.0', 'Sandy Silt', 'Sandy Silt', NULL, 1.5, 2.0, 39, 110.0),
    ('S3-SOGOD-LIBAS-BH-1', 3, 62, '3.0', 'Sandy Silt', 'Sandy Silt', NULL, 2.0, 3.0, 61, 160.0),
    ('S3-SOGOD-LIBAS-BH-2', 1, 63, '1.5', 'Sandy Silt', 'Sandy Silt', 'Recommended | Source location: Sogod / Libas', 0, 1.5, 40, 90.0),
    ('S3-SOGOD-LIBAS-BH-2', 2, 64, '2.0', 'Sandy Silt', 'Sandy Silt', 'footing width should not more than 2.5 meters', 1.5, 2.0, 40, 110.0),
    ('S3-SOGOD-LIBAS-BH-2', 3, 65, '3.0', 'Sandy Silt', 'Sandy Silt', NULL, 2.0, 3.0, 62, 160.0),
    ('S3-SOGOD-LIBAS-BH-3', 1, 66, '1.5', 'Sandy Silt', 'Sandy Silt', 'Source location: Sogod / Libas', 0, 1.5, 40, 90.0),
    ('S3-SOGOD-LIBAS-BH-3', 2, 67, '2.0', 'Sandy Silt', 'Sandy Silt', NULL, 1.5, 2.0, 40, 110.0),
    ('S3-SOGOD-LIBAS-BH-3', 3, 68, '3.0', 'Sandy Silt', 'Sandy Silt', NULL, 2.0, 3.0, 61, 160.0),
    ('S3-SILAGO-AWAYON-BH-1', 1, 70, '1.5', 'Clayey Silt', 'Clayey Silt', 'Source location: Silago / Awayon', 0, 1.5, 10, 70.0),
    ('S3-SILAGO-AWAYON-BH-1', 2, 71, '2.0', 'Clayey Silt', 'Clayey Silt', NULL, 1.5, 2.0, 10, 90.0),
    ('S3-SILAGO-AWAYON-BH-1', 3, 72, '3.0', 'Clayey Silt', 'Clayey Silt', NULL, 2.0, 3.0, 21, 130.0),
    ('S3-SILAGO-AWAYON-BH-2', 1, 73, '1.5', 'Clayey Silt', 'Clayey Silt', 'Recommended | Source location: Silago / Awayon', 0, 1.5, 10, 70.0),
    ('S3-SILAGO-AWAYON-BH-2', 2, 74, '2.0', 'Clayey Silt', 'Clayey Silt', 'footing width should not more than 2.5 meters', 1.5, 2.0, 10, 90.0),
    ('S3-SILAGO-AWAYON-BH-2', 3, 75, '3.0', 'Clayey Silt', 'Clayey Silt', NULL, 2.0, 3.0, 23, 130.0),
    ('S3-SILAGO-AWAYON-BH-3', 1, 76, '1.5', 'Clayey Silt', 'Clayey Silt', 'Source location: Silago / Awayon', 0, 1.5, 12, 70.0),
    ('S3-SILAGO-AWAYON-BH-3', 2, 77, '2.0', 'Clayey Silt', 'Clayey Silt', NULL, 1.5, 2.0, 12, 90.0),
    ('S3-SILAGO-AWAYON-BH-3', 3, 78, '3.0', 'Clayey Silt', 'Clayey Silt', NULL, 2.0, 3.0, 25, 130.0),
    ('S3-BONTOC-DIVISORIA-BH-1', 1, 80, '1.5', 'Sandy Silt', 'Sandy Silt', NULL, 0, 1.5, 11, 70.0),
    ('S3-BONTOC-DIVISORIA-BH-1', 2, 81, '2.0', 'Sandy Silt', 'Sandy Silt', NULL, 1.5, 2.0, 11, 90.0),
    ('S3-BONTOC-DIVISORIA-BH-1', 3, 82, '3.0', 'Sandy Silt', 'Sandy Silt', NULL, 2.0, 3.0, 11, 100.0),
    ('S3-BONTOC-DIVISORIA-BH-2', 1, 83, '1.5', 'Sandy Silt', 'Sandy Silt', 'Recommended', 0, 1.5, 11, 70.0),
    ('S3-BONTOC-DIVISORIA-BH-2', 2, 84, '2.0', 'Sandy Silt', 'Sandy Silt', 'footing width should not more than 2.5 meters', 1.5, 2.0, 11, 90.0),
    ('S3-BONTOC-DIVISORIA-BH-2', 3, 85, '3.0', 'Sandy Silt', 'Sandy Silt', NULL, 2.0, 3.0, 12, 100.0),
    ('S3-BONTOC-DIVISORIA-BH-3', 1, 86, '1.5', 'Sandy Silt', 'Sandy Silt', NULL, 0, 1.5, 12, 70.0),
    ('S3-BONTOC-DIVISORIA-BH-3', 2, 87, '2.0', 'Sandy Silt', 'Sandy Silt', NULL, 1.5, 2.0, 12, 90.0),
    ('S3-BONTOC-DIVISORIA-BH-3', 3, 88, '3.0', 'Sandy Silt', 'Sandy Silt', NULL, 2.0, 3.0, 12, 100.0),
    ('S3-MALITBOG-CABUL-ANONAN-BH-1', 1, 90, '1.5', 'Sandy Silt', 'Sandy Silt', 'Source location: Malitbog / Cabul-anonan', 0, 1.5, 16, 70.0),
    ('S3-MALITBOG-CABUL-ANONAN-BH-1', 2, 91, '2.0', 'Sandy Silt', 'Sandy Silt', NULL, 1.5, 2.0, 14, 90.0),
    ('S3-MALITBOG-CABUL-ANONAN-BH-1', 3, 92, '3.0', 'Sandy Silt', 'Sandy Silt', NULL, 2.0, 3.0, 14, 125.0),
    ('S3-MALITBOG-CABUL-ANONAN-BH-2', 1, 93, '1.5', 'Sandy Silt', 'Sandy Silt', 'Recommended | Source location: Malitbog / Cabul-anonan', 0, 1.5, 16, 70.0),
    ('S3-MALITBOG-CABUL-ANONAN-BH-2', 2, 94, '2.0', 'Sandy Silt', 'Sandy Silt', 'footing width should not more than 2.5 meters', 1.5, 2.0, 15, 90.0),
    ('S3-MALITBOG-CABUL-ANONAN-BH-2', 3, 95, '3.0', 'Sandy Silt', 'Sandy Silt', NULL, 2.0, 3.0, 15, 125.0),
    ('S3-MALITBOG-CABUL-ANONAN-BH-3', 1, 96, '1.5', 'Sandy Silt', 'Sandy Silt', 'Source location: Malitbog / Cabul-anonan', 0, 1.5, 17, 70.0),
    ('S3-MALITBOG-CABUL-ANONAN-BH-3', 2, 97, '2.0', 'Sandy Silt', 'Sandy Silt', NULL, 1.5, 2.0, 15, 90.0),
    ('S3-MALITBOG-CABUL-ANONAN-BH-3', 3, 98, '3.0', 'Sandy Silt', 'Sandy Silt', NULL, 2.0, 3.0, 15, 125.0),
    ('S3-BONTOC-PANGI-BH-1', 1, 100, '1.5', 'Sandy Silt', 'Sandy Silt', 'Source location: Bontoc / Pangi', 0, 1.5, 18, 75.0),
    ('S3-BONTOC-PANGI-BH-1', 2, 101, '2.0', 'Sandy Silt', 'Sandy Silt', NULL, 1.5, 2.0, 18, 100.0),
    ('S3-BONTOC-PANGI-BH-1', 3, 102, '3.0', 'Sandy Silt', 'Sandy Silt', NULL, 2.0, 3.0, 36, 160.0),
    ('S3-BONTOC-PANGI-BH-2', 1, 103, '1.5', 'Sandy Silt', 'Sandy Silt', 'Recommended | Source location: Bontoc / Pangi', 0, 1.5, 19, 75.0),
    ('S3-BONTOC-PANGI-BH-2', 2, 104, '2.0', 'Sandy Silt', 'Sandy Silt', 'footing width should not more than 2.5 meters', 1.5, 2.0, 19, 100.0),
    ('S3-BONTOC-PANGI-BH-2', 3, 105, '3.0', 'Sandy Silt', 'Sandy Silt', NULL, 2.0, 3.0, 35, 160.0),
    ('S3-BONTOC-PANGI-BH-3', 1, 106, '1.5', 'Sandy Silt', 'Sandy Silt', 'Source location: Bontoc / Pangi', 0, 1.5, 21, 75.0),
    ('S3-BONTOC-PANGI-BH-3', 2, 107, '2.0', 'Sandy Silt', 'Sandy Silt', NULL, 1.5, 2.0, 35, 100.0),
    ('S3-BONTOC-PANGI-BH-3', 3, 108, '3.0', 'Sandy Silt', 'Sandy Silt', NULL, 2.0, 3.0, 35, 160.0),
    ('S3-PINTUYAN-COGON-BH-1', 1, 110, '1.5', 'Sandy Silt', 'Sandy Silt', NULL, 0, 1.5, 35, 90.0),
    ('S3-PINTUYAN-COGON-BH-1', 2, 111, '2.0', 'Sandy Silt', 'Sandy Silt', NULL, 1.5, 2.0, 35, 110.0),
    ('S3-PINTUYAN-COGON-BH-1', 3, 112, '3.0', 'Sandy Silt', 'Sandy Silt', NULL, 2.0, 3.0, 43, 160.0),
    ('S3-PINTUYAN-COGON-BH-2', 1, 113, '1.5', 'Sandy Silt', 'Sandy Silt', 'Recommended', 0, 1.5, 36, 90.0),
    ('S3-PINTUYAN-COGON-BH-2', 2, 114, '2.0', 'Sandy Silt', 'Sandy Silt', 'footing width should not more than 2.5 meters', 1.5, 2.0, 36, 110.0),
    ('S3-PINTUYAN-COGON-BH-2', 3, 115, '3.0', 'Sandy Silt', 'Sandy Silt', NULL, 2.0, 3.0, 45, 160.0),
    ('S3-PINTUYAN-COGON-BH-3', 1, 116, '1.5', 'Sandy Silt', 'Sandy Silt', NULL, 0, 1.5, 38, 90.0),
    ('S3-PINTUYAN-COGON-BH-3', 2, 117, '2.0', 'Sandy Silt', 'Sandy Silt', NULL, 1.5, 2.0, 38, 110.0),
    ('S3-PINTUYAN-COGON-BH-3', 3, 118, '3.0', 'Sandy Silt', 'Sandy Silt', NULL, 2.0, 3.0, 47, 160.0),
    ('S3-PINTUYAN-MANGLIT-BH-1', 1, 120, '1.5', 'Clayey Silt', 'Clayey Silt', 'Source location: Pintuyan / Manglit', 0, 1.5, 32, 90.0),
    ('S3-PINTUYAN-MANGLIT-BH-1', 2, 121, '2.0', 'Clayey Silt', 'Clayey Silt', NULL, 1.5, 2.0, 32, 110.0),
    ('S3-PINTUYAN-MANGLIT-BH-1', 3, 122, '3.0', 'Clayey Silt', 'Clayey Silt', NULL, 2.0, 3.0, 42, 160.0),
    ('S3-PINTUYAN-MANGLIT-BH-2', 1, 123, '1.5', 'Clayey Silt', 'Clayey Silt', 'Recommended | Source location: Pintuyan / Manglit', 0, 1.5, 33, 90.0),
    ('S3-PINTUYAN-MANGLIT-BH-2', 2, 124, '2.0', 'Clayey Silt', 'Clayey Silt', 'footing width should not more than 2.5 meters', 1.5, 2.0, 33, 110.0),
    ('S3-PINTUYAN-MANGLIT-BH-2', 3, 125, '3.0', 'Clayey Silt', 'Clayey Silt', NULL, 2.0, 3.0, 44, 160.0),
    ('S3-PINTUYAN-MANGLIT-BH-3', 1, 126, '1.5', 'Clayey Silt', 'Clayey Silt', 'Source location: Pintuyan / Manglit', 0, 1.5, 35, 90.0),
    ('S3-PINTUYAN-MANGLIT-BH-3', 2, 127, '2.0', 'Clayey Silt', 'Clayey Silt', NULL, 1.5, 2.0, 35, 110.0),
    ('S3-PINTUYAN-MANGLIT-BH-3', 3, 128, '3.0', 'Clayey Silt', 'Clayey Silt', NULL, 2.0, 3.0, 46, 160.0),
    ('S3-HINUNANGAN-NAVA-BH-1', 1, 130, '1.5', 'Sandy Silt', 'Sandy Silt', 'Applicable only to a width of 3.0m equal or less | Source location: HInunangan / Nava', 0, 1.5, 10, 130.0),
    ('S3-HINUNANGAN-NAVA-BH-2', 1, 131, '1.5', 'Sandy Silt', 'Sandy Silt', 'ISOLATED | Source location: HInunangan / Nava', 0, 1.5, 11, 130.0),
    ('S3-HINUNANGAN-NAVA-BH-3', 1, 132, '1.5', 'Sandy Silt', 'Sandy Silt', 'Source location: HInunangan / Nava', 0, 1.5, 12, 130.0),
    ('S3-SAN-FRANCISCO-CENTRAL-BH-1', 1, 134, '1.5', 'Sandy Silt', 'Sandy Silt', 'Source location: San Francisco / Central', 0, 1.5, 19, 75.0),
    ('S3-SAN-FRANCISCO-CENTRAL-BH-1', 2, 135, '2.0', 'Sandy Silt', 'Sandy Silt', NULL, 1.5, 2.0, 19, 100.0),
    ('S3-SAN-FRANCISCO-CENTRAL-BH-1', 3, 136, '3.0', 'Sandy Silt', 'Sandy Silt', NULL, 2.0, 3.0, 32, 160.0),
    ('S3-SAN-FRANCISCO-CENTRAL-BH-2', 1, 137, '1.5', 'Sandy Silt', 'Sandy Silt', 'Recommended | Source location: San Francisco / Central', 0, 1.5, 23, 75.0),
    ('S3-SAN-FRANCISCO-CENTRAL-BH-2', 2, 138, '2.0', 'Sandy Silt', 'Sandy Silt', 'footing width should not more than 2.5 meters', 1.5, 2.0, 23, 100.0),
    ('S3-SAN-FRANCISCO-CENTRAL-BH-2', 3, 139, '3.0', 'Sandy Silt', 'Sandy Silt', NULL, 2.0, 3.0, 36, 160.0),
    ('S3-SAN-FRANCISCO-CENTRAL-BH-3', 1, 140, '1.5', 'Sandy Silt', 'Sandy Silt', 'Source location: San Francisco / Central', 0, 1.5, 25, 75.0),
    ('S3-SAN-FRANCISCO-CENTRAL-BH-3', 2, 141, '2.0', 'Sandy Silt', 'Sandy Silt', NULL, 1.5, 2.0, 25, 100.0),
    ('S3-SAN-FRANCISCO-CENTRAL-BH-3', 3, 142, '3.0', 'Sandy Silt', 'Sandy Silt', NULL, 2.0, 3.0, 38, 160.0),
    ('DP1-MACROHON-ICHON-BH-1', 1, 22, '1.5', 'silty sand', 'silty sand', 'medium dense', 0, 1.5, 11, 106.0),
    ('DP1-MACROHON-ICHON-BH-1', 2, 23, '3.0', 'silty sand', 'silty sand', 'medium dense', 1.5, 3.0, 11, 95.0),
    ('DP1-MACROHON-ICHON-BH-1', 3, 24, '4.5', 'gravel and silty sand', 'gravel and silty sand', 'medium dense | Source SPT N-value: coring', 3.0, 4.5, NULL, 117.0),
    ('DP1-MACROHON-ICHON-BH-1', 4, 25, '6.0', 'silty sand', 'silty sand', 'medium dense', 4.5, 6.0, 14, 138.0),
    ('DP1-MACROHON-ICHON-BH-1', 5, 26, '7.5', 'silty sand', 'silty sand', 'medium dense', 6.0, 7.5, 14, 138.0),
    ('DP1-MACROHON-ICHON-BH-1', 6, 27, '9.0', 'silty sand', 'silty sand', 'medium dense to dense | Source SPT N-value: coring', 7.5, 9.0, NULL, 148.0),
    ('DP1-MACROHON-ICHON-BH-1', 7, 28, '10.5', 'silty sand', 'silty sand', 'medium dense to dense', 9.0, 10.5, 21, 191.0),
    ('DP1-MACROHON-ICHON-BH-1', 8, 29, '12.0', 'silty sand', 'silty sand', 'gravel', 10.5, 12.0, 24, 180.0),
    ('DP1-MACROHON-ICHON-BH-1', 9, 30, '13.5', 'silty sand', 'silty sand', 'gravel | Source SPT N-value: coring', 12.0, 13.5, NULL, 201.0),
    ('DP1-MACROHON-ICHON-BH-1', 10, 31, '15.0', 'silty sand', 'silty sand', 'gravel | Source SPT N-value: coring', 13.5, 15.0, NULL, 488.0),
    ('DP1-MACROHON-ICHON-BH-2', 1, 32, '1.5', 'silty sand', 'silty sand', 'medium dense', 0, 1.5, 8, 106.0),
    ('DP1-MACROHON-ICHON-BH-2', 2, 33, '3.0', 'silty sand', 'silty sand', 'medium dense', 1.5, 3.0, 8, 95.0),
    ('DP1-MACROHON-ICHON-BH-2', 3, 34, '4.5', 'silty sand', 'silty sand', 'medium dense', 3.0, 4.5, 11, 117.0),
    ('DP1-MACROHON-ICHON-BH-2', 4, 35, '6.0', 'silty sand', 'silty sand', 'medium dense', 4.5, 6.0, 14, 138.0),
    ('DP1-MACROHON-ICHON-BH-2', 5, 36, '7.5', 'silty sand', 'silty sand', 'medium dense to dense', 6.0, 7.5, 17, 138.0),
    ('DP1-MACROHON-ICHON-BH-2', 6, 37, '9.0', 'silty sand', 'silty sand', 'medium dense to dense', 7.5, 9.0, 16, 148.0),
    ('DP1-MACROHON-ICHON-BH-2', 7, 38, '10.5', 'silty sand', 'silty sand', 'medium dense to dense', 9.0, 10.5, 20, 191.0),
    ('DP1-MACROHON-ICHON-BH-2', 8, 39, '12.0', 'silty sand', 'silty sand', 'medium dense to dense', 10.5, 12.0, 20, 180.0),
    ('DP1-MACROHON-ICHON-BH-2', 9, 40, '13.5', 'completely weathered boulders', 'completely weathered boulders', 'completely weathered boulders', 12.0, 13.5, 23, 201.0),
    ('DP1-MACROHON-ICHON-BH-2', 10, 41, '15.0', 'completely weathered boulders', 'completely weathered boulders', 'completely weathered boulders | Source SPT N-value: coring', 13.5, 15.0, NULL, 488.0),
    ('DP1-MALITBOG-TIGBAWAN-BH-1', 1, 42, '1.5', 'silty sand', 'silty sand', 'medium dense | Source location: Malitbog / Tigbawan', 0, 1.5, 13, 180.0),
    ('DP1-MALITBOG-TIGBAWAN-BH-1', 2, 43, '3.0', 'poorly graded sand with silt', 'poorly graded sand with silt', 'medium dense', 1.5, 3.0, 12, 159.0),
    ('DP1-MALITBOG-TIGBAWAN-BH-1', 3, 44, '4.5', 'poorly graded sand with silt', 'poorly graded sand with silt', 'medium dense', 3.0, 4.5, 16, 212.0),
    ('DP1-MALITBOG-TIGBAWAN-BH-1', 4, 45, '6.0', 'poorly graded sand with silt', 'poorly graded sand with silt', 'dense to very dense', 4.5, 6.0, 52, 572.0),
    ('DP1-MALITBOG-TIGBAWAN-BH-1', 5, 46, '7.5', 'poorly graded sand with silt', 'poorly graded sand with silt', 'dense to very dense', 6.0, 7.5, 48, 530.0),
    ('DP1-MALITBOG-TIGBAWAN-BH-1', 6, 47, '9.0', 'poorly graded sand with silt', 'poorly graded sand with silt', 'dense to very dense', 7.5, 9.0, 42, 424.0),
    ('DP1-MALITBOG-TIGBAWAN-BH-1', 7, 48, '10.5', 'silty sand', 'silty sand', 'dense to very dense', 9.0, 10.5, 49, 477.0),
    ('DP1-MALITBOG-TIGBAWAN-BH-1', 8, 49, '12.0', 'silty sand', 'silty sand', 'dense to very dense', 10.5, 12.0, 48, 445.0),
    ('DP1-MALITBOG-TIGBAWAN-BH-1', 9, 50, '13.5', 'poorly graded sand with silt', 'poorly graded sand with silt', 'dense to very dense', 12.0, 13.5, 50, 424.0),
    ('DP1-MALITBOG-TIGBAWAN-BH-1', 10, 51, '15.0', 'poorly graded sand with silt', 'poorly graded sand with silt', 'dense to very dense', 13.5, 15.0, 53, 424.0),
    ('DP1-MALITBOG-TIGBAWAN-BH-2', 1, 52, '1.5', 'silty Sand', 'silty Sand', 'very dense | Source location: Malitbog / Tigbawan', 0, 1.5, 51, 689.0),
    ('DP1-MALITBOG-TIGBAWAN-BH-2', 2, 53, '3.0', 'silty Sand', 'silty Sand', 'completely weathered boulders', 1.5, 3.0, 60, 678.0),
    ('DP1-MALITBOG-TIGBAWAN-BH-2', 3, 54, '4.5', 'silty Sand', 'silty Sand', 'completely weathered boulders', 3.0, 4.5, 60, 657.0),
    ('DP1-MALITBOG-TIGBAWAN-BH-2', 4, 55, '6.0', 'silty Sand', 'silty Sand', 'completely weathered boulders', 4.5, 6.0, 60, 583.0),
    ('DP1-MALITBOG-TIGBAWAN-BH-2', 5, 56, '7.5', 'silty Sand', 'silty Sand', 'completely weathered boulders', 6.0, 7.5, 60, 594.0),
    ('DP1-MALITBOG-TIGBAWAN-BH-2', 6, 57, '9.0', 'silty Sand', 'silty Sand', 'completely weathered boulders', 7.5, 9.0, 60, 551.0),
    ('DP1-MALITBOG-TIGBAWAN-BH-2', 7, 58, '10.5', 'silty Sand', 'silty Sand', 'completely weathered boulders', 9.0, 10.5, 60, 541.0),
    ('DP1-MALITBOG-TIGBAWAN-BH-2', 8, 59, '12.0', 'silty Sand', 'silty Sand', 'completely weathered boulders', 10.5, 12.0, 60, 509.0),
    ('DP1-MALITBOG-TIGBAWAN-BH-2', 9, 60, '13.5', 'silty Sand', 'silty Sand', 'completely weathered boulders', 12.0, 13.5, 60, 477.0),
    ('DP1-MALITBOG-TIGBAWAN-BH-2', 10, 61, '15.0', 'silty Sand', 'silty Sand', 'completely weathered boulders', 13.5, 15.0, 60, 456.0),
    ('DP1-MAASIN-CITY-ST-NINO-R62-BH-1', 1, 62, '1.5', 'clayey sand', 'clayey sand', 'footing siize = 6 x 1(meters) | Source SPT N-value: coring | Source location: Maasin City / St. Nino', 0, 1.5, NULL, NULL),
    ('DP1-MAASIN-CITY-ST-NINO-R62-BH-1', 2, 63, '2.0', 'inorganic silt', 'inorganic silt', NULL, 1.5, 2.0, 4, NULL),
    ('DP1-MAASIN-CITY-ST-NINO-R62-BH-1', 3, 64, '3.0', 'silty sand', 'silty sand', NULL, 2.0, 3.0, 4, NULL),
    ('DP1-MAASIN-CITY-ST-NINO-R62-BH-1', 4, 65, '4.5', 'silty sand', 'silty sand', 'Source SPT N-value: 8-37', 3.0, 4.5, NULL, NULL),
    ('DP1-MAASIN-CITY-ST-NINO-R62-BH-1', 5, 66, '6.0', 'silty sand', 'silty sand', NULL, 4.5, 6.0, NULL, NULL),
    ('DP1-MAASIN-CITY-ST-NINO-R62-BH-1', 6, 67, '7.5', 'silty sand', 'silty sand', NULL, 6.0, 7.5, NULL, NULL),
    ('DP1-MAASIN-CITY-ST-NINO-R62-BH-1', 7, 68, '9.0', 'silty sand', 'silty sand', NULL, 7.5, 9.0, NULL, NULL),
    ('DP1-MAASIN-CITY-ST-NINO-R62-BH-1', 8, 69, '10.5', 'silty sand', 'silty sand', NULL, 9.0, 10.5, NULL, NULL),
    ('DP1-MAASIN-CITY-ST-NINO-R62-BH-1', 9, 70, '12.0', 'silty sand', 'silty sand', NULL, 10.5, 12.0, NULL, NULL),
    ('DP1-MAASIN-CITY-ST-NINO-R62-BH-1', 10, 71, '13.5', 'silty sand', 'silty sand', NULL, 12.0, 13.5, NULL, NULL),
    ('DP1-MAASIN-CITY-ST-NINO-R62-BH-1', 11, 72, '15.0', 'silty sand', 'silty sand', NULL, 13.5, 15.0, NULL, NULL),
    ('DP1-MAASIN-CITY-ST-NINO-R62-BH-1', 12, 73, '16.5', 'silty sand', 'silty sand', NULL, 15.0, 16.5, NULL, NULL),
    ('DP1-MAASIN-CITY-ST-NINO-R62-BH-1', 13, 74, '18.0', 'silty sand', 'silty sand', NULL, 16.5, 18.0, NULL, NULL),
    ('DP1-MAASIN-CITY-ST-NINO-R62-BH-1', 14, 75, '19.5', 'silty sand', 'silty sand', NULL, 18.0, 19.5, NULL, NULL),
    ('DP1-MAASIN-CITY-ST-NINO-R62-BH-1', 15, 76, '21.0', 'silty sand', 'silty sand', 'Source SPT N-value: 40-50', 19.5, 21.0, NULL, NULL),
    ('DP1-MAASIN-CITY-ST-NINO-R62-BH-1', 16, 77, '22.2', 'silty sand', 'silty sand', NULL, 21.0, 22.2, NULL, NULL),
    ('DP1-MAASIN-CITY-ST-NINO-R62-BH-1', 17, 78, '24.0', 'silty sand', 'silty sand', NULL, 22.2, 24.0, NULL, NULL),
    ('DP1-MAASIN-CITY-ST-NINO-R62-BH-1', 18, 79, '25.5', 'silty sand', 'silty sand', NULL, 24.0, 25.5, NULL, NULL),
    ('DP1-MAASIN-CITY-ST-NINO-R62-BH-1', 19, 80, '27.0', 'silty sand', 'silty sand', NULL, 25.5, 27.0, NULL, NULL),
    ('DP1-MAASIN-CITY-ST-NINO-R62-BH-1', 20, 81, '28.5', 'silty sand', 'silty sand', NULL, 27.0, 28.5, NULL, NULL),
    ('DP1-MAASIN-CITY-ST-NINO-R62-BH-1', 21, 82, '30.0', 'silty sand', 'silty sand', NULL, 28.5, 30.0, NULL, NULL),
    ('DP1-MAASIN-CITY-ST-NINO-R62-BH-2', 1, 83, '1.5', 'clayey sand', 'clayey sand', 'Source SPT N-value: coring | Source location: Maasin City / St. Nino', 0, 1.5, NULL, NULL),
    ('DP1-MAASIN-CITY-ST-NINO-R62-BH-2', 2, 84, '2.0', 'silty sand', 'silty sand', NULL, 1.5, 2.0, 4, NULL),
    ('DP1-MAASIN-CITY-ST-NINO-R62-BH-2', 3, 85, '3.0', 'silty sand', 'silty sand', NULL, 2.0, 3.0, 8, NULL),
    ('DP1-MAASIN-CITY-ST-NINO-R62-BH-2', 4, 86, '4.5', 'silty sand', 'silty sand', 'Source SPT N-value: 2026-10-15 (Excel date-formatted cell; verify source)', 3.0, 4.5, NULL, NULL),
    ('DP1-MAASIN-CITY-ST-NINO-R62-BH-2', 5, 87, '6.0', 'silty sand', 'silty sand', NULL, 4.5, 6.0, NULL, NULL),
    ('DP1-MAASIN-CITY-ST-NINO-R62-BH-2', 6, 88, '7.5', 'silty sand', 'silty sand', NULL, 6.0, 7.5, NULL, NULL),
    ('DP1-MAASIN-CITY-ST-NINO-R62-BH-2', 7, 89, '9.0', 'silty sand', 'silty sand', NULL, 7.5, 9.0, 16, NULL),
    ('DP1-MAASIN-CITY-ST-NINO-R62-BH-2', 8, 90, '10.5', 'poorly graded sand with silt', 'poorly graded sand with silt', NULL, 9.0, 10.5, 16, NULL),
    ('DP1-MAASIN-CITY-ST-NINO-R62-BH-2', 9, 91, '12.0', 'silty sand', 'silty sand', 'Source SPT N-value: 20-38', 10.5, 12.0, NULL, NULL),
    ('DP1-MAASIN-CITY-ST-NINO-R62-BH-2', 10, 92, '13.5', 'silty sand', 'silty sand', NULL, 12.0, 13.5, NULL, NULL),
    ('DP1-MAASIN-CITY-ST-NINO-R62-BH-2', 11, 93, '15.0', 'silty sand', 'silty sand', NULL, 13.5, 15.0, NULL, NULL),
    ('DP1-MAASIN-CITY-ST-NINO-R62-BH-2', 12, 94, '16.5', 'silty sand', 'silty sand', NULL, 15.0, 16.5, NULL, NULL),
    ('DP1-MAASIN-CITY-ST-NINO-R62-BH-2', 13, 95, '18.0', 'silty sand', 'silty sand', NULL, 16.5, 18.0, NULL, NULL),
    ('DP1-MAASIN-CITY-ST-NINO-R62-BH-2', 14, 96, '19.5', 'silty sand', 'silty sand', 'Source SPT N-value: 42-51', 18.0, 19.5, NULL, NULL),
    ('DP1-MAASIN-CITY-ST-NINO-R62-BH-2', 15, 97, '21.0', 'poorly graded sand with silt', 'poorly graded sand with silt', NULL, 19.5, 21.0, NULL, NULL),
    ('DP1-MAASIN-CITY-ST-NINO-R62-BH-2', 16, 98, '22.2', 'poorly graded sand with silt', 'poorly graded sand with silt', NULL, 21.0, 22.2, NULL, NULL),
    ('DP1-MAASIN-CITY-ST-NINO-R62-BH-2', 17, 99, '24.0', 'poorly graded sand with silt', 'poorly graded sand with silt', 'Source SPT N-value: 54-64', 22.2, 24.0, NULL, NULL),
    ('DP1-MAASIN-CITY-ST-NINO-R62-BH-2', 18, 100, '25.5', 'silty sand', 'silty sand', NULL, 24.0, 25.5, NULL, NULL),
    ('DP1-MAASIN-CITY-ST-NINO-R62-BH-2', 19, 101, '27.0', 'silty sand', 'silty sand', NULL, 25.5, 27.0, NULL, NULL),
    ('DP1-MAASIN-CITY-ST-NINO-R62-BH-2', 20, 102, '28.5', 'silty sand', 'silty sand', NULL, 27.0, 28.5, NULL, NULL),
    ('DP1-MAASIN-CITY-ST-NINO-R62-BH-2', 21, 103, '30.0', 'silty sand', 'silty sand', NULL, 28.5, 30.0, NULL, NULL),
    ('DP1-MAASIN-CITY-ST-NINO-R104-BH-1', 1, 104, '1.5', 'Not recorded', NULL, 'footing siize = 6 x 1(meters) | Source location: Maasin City / St. Nino', 0, 1.5, 8, 58.0),
    ('DP1-MAASIN-CITY-ST-NINO-R104-BH-1', 2, 105, '2.0', 'Not recorded', NULL, 'Source SPT N-value: 2026-11-24 (Excel date-formatted cell; verify source)', 1.5, 2.0, NULL, 53.0),
    ('DP1-MAASIN-CITY-ST-NINO-R104-BH-1', 3, 106, '3.0', 'Not recorded', NULL, NULL, 2.0, 3.0, NULL, 88.0),
    ('DP1-MAASIN-CITY-ST-NINO-R104-BH-1', 4, 107, '4.5', 'Not recorded', NULL, NULL, 3.0, 4.5, NULL, 199.0),
    ('DP1-MAASIN-CITY-ST-NINO-R104-BH-1', 5, 108, '6.0', 'Not recorded', NULL, NULL, 4.5, 6.0, NULL, 251.0),
    ('DP1-MAASIN-CITY-ST-NINO-R104-BH-1', 6, 109, '7.5', 'Not recorded', NULL, NULL, 6.0, 7.5, NULL, 272.0),
    ('DP1-MAASIN-CITY-ST-NINO-R104-BH-1', 7, 110, '9.0', 'Not recorded', NULL, NULL, 7.5, 9.0, NULL, 348.0),
    ('DP1-MAASIN-CITY-ST-NINO-R104-BH-1', 8, 111, '10.5', 'Not recorded', NULL, NULL, 9.0, 10.5, 27, 368.0),
    ('DP1-MAASIN-CITY-ST-NINO-R104-BH-1', 9, 112, '12.0', 'Not recorded', NULL, 'Source SPT N-value: 29-39', 10.5, 12.0, NULL, 496.0),
    ('DP1-MAASIN-CITY-ST-NINO-R104-BH-1', 10, 113, '13.5', 'Not recorded', NULL, NULL, 12.0, 13.5, NULL, 408.0),
    ('DP1-MAASIN-CITY-ST-NINO-R104-BH-1', 11, 114, '15.0', 'Not recorded', NULL, NULL, 13.5, 15.0, NULL, 428.0),
    ('DP1-MAASIN-CITY-ST-NINO-R104-BH-1', 12, 115, '16.5', 'Not recorded', NULL, 'Source SPT N-value: 42-46', 15.0, 16.5, NULL, 448.0),
    ('DP1-MAASIN-CITY-ST-NINO-R104-BH-1', 13, 116, '18.0', 'Not recorded', NULL, NULL, 16.5, 18.0, NULL, 469.0),
    ('DP1-MAASIN-CITY-ST-NINO-R104-BH-1', 14, 117, '19.5', 'Not recorded', NULL, 'Source SPT N-value: 47-51', 18.0, 19.5, NULL, 489.0),
    ('DP1-MAASIN-CITY-ST-NINO-R104-BH-1', 15, 118, '21.0', 'Not recorded', NULL, NULL, 19.5, 21.0, NULL, 509.0),
    ('DP1-MAASIN-CITY-ST-NINO-R104-BH-1', 16, 119, '22.5', 'Not recorded', NULL, 'Source SPT N-value: 55-58', 21.0, 22.5, NULL, 529.0),
    ('DP1-MAASIN-CITY-ST-NINO-R104-BH-1', 17, 120, '24.0', 'Not recorded', NULL, NULL, 22.5, 24.0, NULL, 1230.0),
    ('DP1-MAASIN-CITY-ST-NINO-R104-BH-1', 18, 121, '25.5', 'Not recorded', NULL, NULL, 24.0, 25.5, 64, 1282.0),
    ('DP1-MAASIN-CITY-ST-NINO-R104-BH-1', 19, 122, '27.0', 'Not recorded', NULL, NULL, 25.5, 27.0, 67, 966.0),
    ('DP1-MAASIN-CITY-ST-NINO-R104-BH-1', 20, 123, '28.5', 'Not recorded', NULL, NULL, 27.0, 28.5, 70, 1000.0),
    ('DP1-MAASIN-CITY-ST-NINO-R104-BH-1', 21, 124, '30.0', 'Not recorded', NULL, NULL, 28.5, 30.0, NULL, 1437.0),
    ('DP1-MAASIN-CITY-ST-NINO-R104-BH-2', 1, 125, '1.5', 'Not recorded', NULL, 'Source location: Maasin City / St. Nino', 0, 1.5, NULL, 52.0),
    ('DP1-MAASIN-CITY-ST-NINO-R104-BH-2', 2, 126, '2.0', 'Not recorded', NULL, NULL, 1.5, 2.0, NULL, 56.0),
    ('DP1-MAASIN-CITY-ST-NINO-R104-BH-2', 3, 127, '3.0', 'Not recorded', NULL, NULL, 2.0, 3.0, NULL, 95.0),
    ('DP1-MAASIN-CITY-ST-NINO-R104-BH-2', 4, 128, '4.5', 'Not recorded', NULL, NULL, 3.0, 4.5, NULL, 234.0),
    ('DP1-MAASIN-CITY-ST-NINO-R104-BH-2', 5, 129, '6.0', 'Not recorded', NULL, NULL, 4.5, 6.0, NULL, 297.0),
    ('DP1-MAASIN-CITY-ST-NINO-R104-BH-2', 6, 130, '7.5', 'Not recorded', NULL, NULL, 6.0, 7.5, NULL, 328.0),
    ('DP1-MAASIN-CITY-ST-NINO-R104-BH-2', 7, 131, '9.0', 'Not recorded', NULL, NULL, 7.5, 9.0, NULL, 415.0),
    ('DP1-MAASIN-CITY-ST-NINO-R104-BH-2', 8, 132, '10.5', 'Not recorded', NULL, NULL, 9.0, 10.5, NULL, 445.0),
    ('DP1-MAASIN-CITY-ST-NINO-R104-BH-2', 9, 133, '12.0', 'Not recorded', NULL, NULL, 10.5, 12.0, NULL, 476.0),
    ('DP1-MAASIN-CITY-ST-NINO-R104-BH-2', 10, 134, '13.5', 'Not recorded', NULL, NULL, 12.0, 13.5, NULL, 506.0),
    ('DP1-MAASIN-CITY-ST-NINO-R104-BH-2', 11, 135, '15.0', 'Not recorded', NULL, NULL, 13.5, 15.0, NULL, 537.0),
    ('DP1-MAASIN-CITY-ST-NINO-R104-BH-2', 12, 136, '16.5', 'Not recorded', NULL, NULL, 15.0, 16.5, NULL, 568.0),
    ('DP1-MAASIN-CITY-ST-NINO-R104-BH-2', 13, 137, '18.0', 'Not recorded', NULL, NULL, 16.5, 18.0, NULL, 598.0),
    ('DP1-MAASIN-CITY-ST-NINO-R104-BH-2', 14, 138, '19.5', 'Not recorded', NULL, NULL, 18.0, 19.5, NULL, 629.0),
    ('DP1-MAASIN-CITY-ST-NINO-R104-BH-2', 15, 139, '21.0', 'Not recorded', NULL, NULL, 19.5, 21.0, NULL, 660.0),
    ('DP1-MAASIN-CITY-ST-NINO-R104-BH-2', 16, 140, '22.2', 'Not recorded', NULL, NULL, 21.0, 22.2, NULL, 690.0),
    ('DP1-MAASIN-CITY-ST-NINO-R104-BH-2', 17, 141, '24.0', 'Not recorded', NULL, NULL, 22.2, 24.0, NULL, 721.0),
    ('DP1-MAASIN-CITY-ST-NINO-R104-BH-2', 18, 142, '25.5', 'Not recorded', NULL, NULL, 24.0, 25.5, NULL, 1247.0),
    ('DP1-MAASIN-CITY-ST-NINO-R104-BH-2', 19, 143, '27.0', 'Not recorded', NULL, NULL, 25.5, 27.0, NULL, 1299.0),
    ('DP1-MAASIN-CITY-ST-NINO-R104-BH-2', 20, 144, '28.5', 'Not recorded', NULL, NULL, 27.0, 28.5, NULL, 1351.0),
    ('DP1-MAASIN-CITY-ST-NINO-R104-BH-2', 21, 145, '30.0', 'Not recorded', NULL, NULL, 28.5, 30.0, NULL, 1402.0);

DROP PROCEDURE IF EXISTS sbcis_sheet3_dp1_import_20261202;
DELIMITER $$
CREATE PROCEDURE sbcis_sheet3_dp1_import_20261202(IN apply_import BOOLEAN, IN batch_key VARCHAR(80))
BEGIN
    DECLARE expected_boreholes INT DEFAULT 0;
    DECLARE expected_layers INT DEFAULT 0;
    DECLARE lock_acquired INT DEFAULT 0;
    DECLARE lock_name VARCHAR(64);
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        IF lock_acquired = 1 THEN DO RELEASE_LOCK(lock_name); END IF;
        RESIGNAL;
    END;

    IF apply_import = 1 THEN
        SET lock_name = SHA2(CONCAT(DATABASE(), ':sbcis-spreadsheet-import'), 256);
        SELECT GET_LOCK(lock_name, 10) INTO lock_acquired;
        IF COALESCE(lock_acquired, 0) <> 1 THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Another SBCIS spreadsheet import is in progress.';
        END IF;
        START TRANSACTION;
    END IF;

    INSERT INTO sbcis_s3dp1_targets
    SELECT h.borehole_code, m.municipality_id, g.barangay_id,
           COALESCE(existing.borehole_id, legacy.borehole_id),
           CASE
               WHEN COALESCE(existing.borehole_id, legacy.borehole_id) IS NOT NULL THEN 'Already exists'
               WHEN m.municipality_id IS NULL
                    OR (h.database_barangay IS NOT NULL AND g.barangay_id IS NULL)
                    THEN 'Missing location mapping'
               ELSE 'Ready for import'
           END
      FROM sbcis_s3dp1_boreholes h
      LEFT JOIN municipalities m ON m.municipality_name = h.database_municipality COLLATE utf8mb4_0900_ai_ci
      LEFT JOIN barangays g ON g.municipality_id = m.municipality_id
                           AND g.barangay_name = h.database_barangay COLLATE utf8mb4_0900_ai_ci
      LEFT JOIN boreholes existing ON existing.borehole_code = h.borehole_code COLLATE utf8mb4_0900_ai_ci
      LEFT JOIN boreholes legacy ON legacy.borehole_code = h.legacy_code COLLATE utf8mb4_0900_ai_ci;

    IF apply_import = 1 THEN
        IF EXISTS (SELECT 1 FROM sbcis_s3dp1_targets WHERE status = 'Missing location mapping') THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Location directory differs from the source mapping. Run preview.';
        END IF;

        SELECT COUNT(*) INTO expected_boreholes FROM sbcis_s3dp1_targets WHERE status = 'Ready for import';
        SELECT COUNT(*) INTO expected_layers
          FROM sbcis_s3dp1_layers l JOIN sbcis_s3dp1_targets t USING (borehole_code)
         WHERE t.status = 'Ready for import';

        INSERT INTO boreholes (borehole_code, municipality_id, barangay_id, borehole_depth_m, latitude, longitude)
        SELECT h.borehole_code, t.municipality_id, t.barangay_id, h.total_depth_m, h.latitude, h.longitude
          FROM sbcis_s3dp1_boreholes h JOIN sbcis_s3dp1_targets t USING (borehole_code)
         WHERE t.status = 'Ready for import'
         ORDER BY h.source_sheet DESC, h.first_row;
        IF ROW_COUNT() <> expected_boreholes THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Borehole count mismatch. Import rolled back.';
        END IF;

        UPDATE sbcis_s3dp1_targets t JOIN boreholes b
            ON b.borehole_code = t.borehole_code COLLATE utf8mb4_0900_ai_ci
           SET t.borehole_id = b.borehole_id
         WHERE t.status = 'Ready for import';

        INSERT INTO soil_layers (borehole_id, layer_number, soil_type, soil_classification, soil_description,
                                 depth_from_m, depth_to_m, spt_n_value, bearing_capacity_kpa)
        SELECT t.borehole_id, l.layer_number, l.soil_type, l.soil_classification, l.soil_description,
               l.depth_from_m, l.depth_to_m, l.spt_n_value, l.bearing_capacity_kpa
          FROM sbcis_s3dp1_layers l JOIN sbcis_s3dp1_targets t USING (borehole_code)
         WHERE t.status = 'Ready for import'
         ORDER BY t.borehole_id, l.layer_number;
        IF ROW_COUNT() <> expected_layers THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Soil layer count mismatch. Import rolled back.';
        END IF;

        INSERT INTO audit_log (action, entity_type, entity_id, details_json)
        SELECT 'import', 'spreadsheet_batch', batch_key,
               JSON_OBJECT('borehole_id', t.borehole_id, 'borehole_code', h.borehole_code,
                           'source_sheet', h.source_sheet, 'first_row', h.first_row, 'last_row', h.last_row,
                           'source_municipality', h.source_municipality, 'source_barangay', h.source_barangay,
                           'latitude', h.latitude, 'longitude', h.longitude,
                           'layer_count', h.last_row - h.first_row + 1, 'review_notes', h.review_notes)
          FROM sbcis_s3dp1_targets t JOIN sbcis_s3dp1_boreholes h USING (borehole_code)
         WHERE t.status = 'Ready for import';

        UPDATE sbcis_s3dp1_targets SET status = 'Inserted' WHERE status = 'Ready for import';
        COMMIT;
        DO RELEASE_LOCK(lock_name);
        SET lock_acquired = 0;
    END IF;

    SELECT h.source_sheet, t.status, COUNT(DISTINCT t.borehole_code) AS boreholes, COUNT(*) AS source_layers
      FROM sbcis_s3dp1_targets t JOIN sbcis_s3dp1_boreholes h USING (borehole_code)
      JOIN sbcis_s3dp1_layers l USING (borehole_code)
     GROUP BY h.source_sheet, t.status
     ORDER BY h.source_sheet DESC, t.status;

    SELECT h.source_sheet, h.first_row, h.last_row, t.status, t.borehole_id, h.borehole_code,
           h.source_bh_id, h.source_municipality, h.source_barangay, h.latitude, h.longitude,
           h.coordinate_source_rows, h.total_depth_m, h.review_notes
      FROM sbcis_s3dp1_targets t JOIN sbcis_s3dp1_boreholes h USING (borehole_code)
     ORDER BY h.source_sheet DESC, h.first_row;

    SELECT h.source_sheet, l.source_row, t.status, t.borehole_id, h.borehole_code,
           sl.soil_layer_id, l.layer_number, l.source_depth, l.depth_from_m, l.depth_to_m,
           l.soil_classification, l.spt_n_value, l.bearing_capacity_kpa, l.soil_description
      FROM sbcis_s3dp1_layers l JOIN sbcis_s3dp1_boreholes h USING (borehole_code)
      JOIN sbcis_s3dp1_targets t USING (borehole_code)
      LEFT JOIN soil_layers sl ON t.status = 'Inserted' AND sl.borehole_id = t.borehole_id
                              AND sl.layer_number = l.layer_number
     ORDER BY h.source_sheet DESC, l.source_row;

    SELECT 'Sheet3' AS source_sheet, 12 AS skipped_boreholes, 51 AS skipped_source_rows
    UNION ALL SELECT 'dp 1', 2, 20;
END$$
DELIMITER ;

CALL sbcis_sheet3_dp1_import_20261202(@sbcis_s3dp1_apply, @sbcis_s3dp1_batch);
DROP PROCEDURE sbcis_sheet3_dp1_import_20261202;
DROP TEMPORARY TABLE sbcis_s3dp1_targets, sbcis_s3dp1_layers, sbcis_s3dp1_boreholes;

