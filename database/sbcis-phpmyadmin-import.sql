-- SBCIS verified local batch for deployment, 2026-12-02.
-- Upload the entire file using the Import tab after selecting the SBCIS database.
-- Expected batch: Sheet3 39 boreholes / 105 layers, dp 1 2 boreholes / 15 layers.
-- Existing exact matches are retained. The import adds required directory entries that
-- are absent. Ambiguous locations or mismatched records block the entire transaction.
-- This is the verified local subset of the workbook. Coordinates are preserved as recorded.
-- Staging data is split into short, complete INSERT statements.
SET NAMES utf8mb4;
DROP TEMPORARY TABLE IF EXISTS sbcis_deploy_targets, sbcis_deploy_layers, sbcis_deploy_boreholes;

CREATE TEMPORARY TABLE sbcis_deploy_boreholes (
    borehole_code VARCHAR(50) PRIMARY KEY,
    source_tab VARCHAR(10) NOT NULL,
    source_row INT NOT NULL,
    municipality_name VARCHAR(100) NOT NULL,
    barangay_name VARCHAR(100) NOT NULL,
    borehole_depth_m DECIMAL(8,2) NOT NULL,
    latitude DECIMAL(10,7) NOT NULL,
    longitude DECIMAL(10,7) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TEMPORARY TABLE sbcis_deploy_layers (
    borehole_code VARCHAR(50) NOT NULL,
    layer_number INT UNSIGNED NOT NULL,
    source_row INT NOT NULL,
    soil_type VARCHAR(100) NOT NULL,
    soil_classification VARCHAR(100) NOT NULL,
    soil_description TEXT,
    depth_from_m DECIMAL(8,2) NOT NULL,
    depth_to_m DECIMAL(8,2) NOT NULL,
    spt_n_value INT UNSIGNED NOT NULL,
    bearing_capacity_kpa DECIMAL(10,2) NOT NULL,
    PRIMARY KEY (borehole_code, layer_number)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TEMPORARY TABLE sbcis_deploy_targets (
    borehole_code VARCHAR(50) PRIMARY KEY,
    municipality_id INT UNSIGNED,
    barangay_id INT UNSIGNED,
    existing_id INT UNSIGNED,
    header_match BOOLEAN NOT NULL,
    legacy_id INT UNSIGNED
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO sbcis_deploy_boreholes VALUES
    ('S3-ANAHAWAN-CAPACUHAN-BH-1', 'Sheet3', 2, 'Anahawan', 'Capacuhan', 3, 10.291185, 125.240545),
    ('S3-ANAHAWAN-CAPACUHAN-BH-2', 'Sheet3', 5, 'Anahawan', 'Capacuhan', 3, 10.291173, 125.240614),
    ('S3-ANAHAWAN-CAPACUHAN-BH-3', 'Sheet3', 8, 'Anahawan', 'Capacuhan', 3, 10.291117, 125.24064),
    ('S3-MALITBOG-CANTAMUAC-BH-1', 'Sheet3', 12, 'Malitbog', 'Cantamuac', 3, 10.109188, 125.009883),
    ('S3-MALITBOG-CANTAMUAC-BH-2', 'Sheet3', 15, 'Malitbog', 'Cantamuac', 3, 10.109177, 125.009829),
    ('S3-MALITBOG-CANTAMUAC-BH-3', 'Sheet3', 18, 'Malitbog', 'Cantamuac', 3, 10.109164, 125.009759);

INSERT INTO sbcis_deploy_boreholes VALUES
    ('S3-LILOAN-ANILAO-BH-1', 'Sheet3', 32, 'Liloan', 'Anilao', 3, 10.152706, 125.140642),
    ('S3-LILOAN-ANILAO-BH-2', 'Sheet3', 35, 'Liloan', 'Anilao', 3, 10.152632, 125.140586),
    ('S3-LILOAN-ANILAO-BH-3', 'Sheet3', 38, 'Liloan', 'Anilao', 3, 10.152538, 125.14051),
    ('S3-BONTOC-ESPERANZA-BH-1', 'Sheet3', 42, 'Bontoc', 'Esperanza', 3, 10.3586111, 124.9302778),
    ('S3-BONTOC-ESPERANZA-BH-2', 'Sheet3', 45, 'Bontoc', 'Esperanza', 3, 10.3586111, 124.9302778),
    ('S3-BONTOC-ESPERANZA-BH-3', 'Sheet3', 48, 'Bontoc', 'Esperanza', 3, 10.3586111, 124.9302778);

INSERT INTO sbcis_deploy_boreholes VALUES
    ('S3-TOMAS-OPPUS-MASLOG-BH-1', 'Sheet3', 52, 'Tomas Oppus', 'Maslog', 1.5, 10.27889, 124.981683),
    ('S3-TOMAS-OPPUS-MASLOG-BH-2', 'Sheet3', 53, 'Tomas Oppus', 'Maslog', 1.5, 10.278916, 124.981745),
    ('S3-TOMAS-OPPUS-MASLOG-BH-3', 'Sheet3', 54, 'Tomas Oppus', 'Maslog', 1.5, 10.27894, 124.981802),
    ('S3-SOGOD-LIBAS-BH-1', 'Sheet3', 60, 'Sogod', 'Libas', 3, 10.43201, 124.994202),
    ('S3-SOGOD-LIBAS-BH-2', 'Sheet3', 63, 'Sogod', 'Libas', 3, 10.43201, 124.994202),
    ('S3-SOGOD-LIBAS-BH-3', 'Sheet3', 66, 'Sogod', 'Libas', 3, 10.43201, 124.994202);

INSERT INTO sbcis_deploy_boreholes VALUES
    ('S3-BONTOC-DIVISORIA-BH-1', 'Sheet3', 80, 'Bontoc', 'Divisoria', 3, 10.341975, 124.965642),
    ('S3-BONTOC-DIVISORIA-BH-2', 'Sheet3', 83, 'Bontoc', 'Divisoria', 3, 10.342044, 124.965689),
    ('S3-BONTOC-DIVISORIA-BH-3', 'Sheet3', 86, 'Bontoc', 'Divisoria', 3, 10.34213, 124.965734),
    ('S3-MALITBOG-CABUL-ANONAN-BH-1', 'Sheet3', 90, 'Malitbog', 'Cabul-anonan (Pob.)', 3, 10.1630556, 124.9977778),
    ('S3-MALITBOG-CABUL-ANONAN-BH-2', 'Sheet3', 93, 'Malitbog', 'Cabul-anonan (Pob.)', 3, 10.1630556, 124.9977778),
    ('S3-MALITBOG-CABUL-ANONAN-BH-3', 'Sheet3', 96, 'Malitbog', 'Cabul-anonan (Pob.)', 3, 10.1630556, 124.9977778);

INSERT INTO sbcis_deploy_boreholes VALUES
    ('S3-BONTOC-PANGI-BH-1', 'Sheet3', 100, 'Bontoc', 'Pangi', 3, 10.3805556, 124.9569444),
    ('S3-BONTOC-PANGI-BH-2', 'Sheet3', 103, 'Bontoc', 'Pangi', 3, 10.3805556, 124.9569444),
    ('S3-BONTOC-PANGI-BH-3', 'Sheet3', 106, 'Bontoc', 'Pangi', 3, 10.3805556, 124.9569444),
    ('S3-PINTUYAN-COGON-BH-1', 'Sheet3', 110, 'Pintuyan', 'Cogon', 3, 9.913067, 125.26057),
    ('S3-PINTUYAN-COGON-BH-2', 'Sheet3', 113, 'Pintuyan', 'Cogon', 3, 9.913067, 125.26057),
    ('S3-PINTUYAN-COGON-BH-3', 'Sheet3', 116, 'Pintuyan', 'Cogon', 3, 9.913067, 125.26057);

INSERT INTO sbcis_deploy_boreholes VALUES
    ('S3-PINTUYAN-MANGLIT-BH-1', 'Sheet3', 120, 'Pintuyan', 'Manglit', 3, 9.9738889, 125.2211111),
    ('S3-PINTUYAN-MANGLIT-BH-2', 'Sheet3', 123, 'Pintuyan', 'Manglit', 3, 9.9738889, 125.2211111),
    ('S3-PINTUYAN-MANGLIT-BH-3', 'Sheet3', 126, 'Pintuyan', 'Manglit', 3, 9.9738889, 125.2211111),
    ('S3-HINUNANGAN-NAVA-BH-1', 'Sheet3', 130, 'Hinunangan', 'Nava', 1.5, 10.3058333, 125.1852778),
    ('S3-HINUNANGAN-NAVA-BH-2', 'Sheet3', 131, 'Hinunangan', 'Nava', 1.5, 10.3058333, 125.1852778),
    ('S3-HINUNANGAN-NAVA-BH-3', 'Sheet3', 132, 'Hinunangan', 'Nava', 1.5, 10.3058333, 125.1852778);

INSERT INTO sbcis_deploy_boreholes VALUES
    ('S3-SAN-FRANCISCO-CENTRAL-BH-1', 'Sheet3', 134, 'San Francisco', 'Central (Pob.)', 3, 10.0575, 125.1586111),
    ('S3-SAN-FRANCISCO-CENTRAL-BH-2', 'Sheet3', 137, 'San Francisco', 'Central (Pob.)', 3, 10.0575, 125.1586111),
    ('S3-SAN-FRANCISCO-CENTRAL-BH-3', 'Sheet3', 140, 'San Francisco', 'Central (Pob.)', 3, 10.0575, 125.1586111),
    ('DP1-MACROHON-ICHON-BH-1', 'dp 1', 22, 'Macrohon', 'Ichon', 15, 10.11169, 124.90613),
    ('DP1-MACROHON-ICHON-BH-2', 'dp 1', 32, 'Macrohon', 'Ichon', 15, 10.11169, 124.90613);

INSERT INTO sbcis_deploy_layers VALUES
    ('S3-ANAHAWAN-CAPACUHAN-BH-1', 1, 2, 'Silty Sand', 'Silty Sand', NULL, 0, 1.5, 18, 75),
    ('S3-ANAHAWAN-CAPACUHAN-BH-1', 2, 3, 'Silty Sand', 'Silty Sand', NULL, 1.5, 2, 40, 100),
    ('S3-ANAHAWAN-CAPACUHAN-BH-1', 3, 4, 'Silty Sand', 'Silty Sand', NULL, 2, 3, 58, 175),
    ('S3-ANAHAWAN-CAPACUHAN-BH-2', 1, 5, 'Silty Sand', 'Silty Sand', 'Foundation condition / type: Recommended', 0, 1.5, 18, 75),
    ('S3-ANAHAWAN-CAPACUHAN-BH-2', 2, 6, 'Silty Sand', 'Silty Sand', 'Foundation condition / type: footing width should not more than 2.5 meters', 1.5, 2, 42, 100),
    ('S3-ANAHAWAN-CAPACUHAN-BH-2', 3, 7, 'Silty Sand', 'Silty Sand', NULL, 2, 3, 58, 175);

INSERT INTO sbcis_deploy_layers VALUES
    ('S3-ANAHAWAN-CAPACUHAN-BH-3', 1, 8, 'Silty Sand', 'Silty Sand', NULL, 0, 1.5, 19, 75),
    ('S3-ANAHAWAN-CAPACUHAN-BH-3', 2, 9, 'Silty Sand', 'Silty Sand', NULL, 1.5, 2, 42, 100),
    ('S3-ANAHAWAN-CAPACUHAN-BH-3', 3, 10, 'Silty Sand', 'Silty Sand', NULL, 2, 3, 59, 175),
    ('S3-MALITBOG-CANTAMUAC-BH-1', 1, 12, 'Sandy Silt', 'Sandy Silt', NULL, 0, 1.5, 35, 85),
    ('S3-MALITBOG-CANTAMUAC-BH-1', 2, 13, 'Sandy Silt', 'Sandy Silt', NULL, 1.5, 2, 35, 115),
    ('S3-MALITBOG-CANTAMUAC-BH-1', 3, 14, 'Sandy Silt', 'Sandy Silt', NULL, 2, 3, 42, 160);

INSERT INTO sbcis_deploy_layers VALUES
    ('S3-MALITBOG-CANTAMUAC-BH-2', 1, 15, 'Sandy Silt', 'Sandy Silt', 'Foundation condition / type: Recommended', 0, 1.5, 37, 85),
    ('S3-MALITBOG-CANTAMUAC-BH-2', 2, 16, 'Sandy Silt', 'Sandy Silt', 'Foundation condition / type: footing width should not more than 2.5 meters', 1.5, 2, 37, 115),
    ('S3-MALITBOG-CANTAMUAC-BH-2', 3, 17, 'Sandy Silt', 'Sandy Silt', NULL, 2, 3, 43, 160),
    ('S3-MALITBOG-CANTAMUAC-BH-3', 1, 18, 'Sandy Silt', 'Sandy Silt', NULL, 0, 1.5, 40, 85),
    ('S3-MALITBOG-CANTAMUAC-BH-3', 2, 19, 'Sandy Silt', 'Sandy Silt', NULL, 1.5, 2, 40, 115),
    ('S3-MALITBOG-CANTAMUAC-BH-3', 3, 20, 'Sandy Silt', 'Sandy Silt', NULL, 2, 3, 45, 160);

INSERT INTO sbcis_deploy_layers VALUES
    ('S3-LILOAN-ANILAO-BH-1', 1, 32, 'Sandy Silt', 'Sandy Silt', NULL, 0, 1.5, 28, 75),
    ('S3-LILOAN-ANILAO-BH-1', 2, 33, 'Sandy Silt', 'Sandy Silt', NULL, 1.5, 2, 28, 100),
    ('S3-LILOAN-ANILAO-BH-1', 3, 34, 'Sandy Silt', 'Sandy Silt', NULL, 2, 3, 41, 150),
    ('S3-LILOAN-ANILAO-BH-2', 1, 35, 'Sandy Silt', 'Sandy Silt', 'Foundation condition / type: Recommended', 0, 1.5, 28, 75),
    ('S3-LILOAN-ANILAO-BH-2', 2, 36, 'Sandy Silt', 'Sandy Silt', 'Foundation condition / type: footing width should not more than 2.5 meters', 1.5, 2, 28, 100),
    ('S3-LILOAN-ANILAO-BH-2', 3, 37, 'Sandy Silt', 'Sandy Silt', NULL, 2, 3, 42, 150);

INSERT INTO sbcis_deploy_layers VALUES
    ('S3-LILOAN-ANILAO-BH-3', 1, 38, 'Sandy Silt', 'Sandy Silt', NULL, 0, 1.5, 29, 75),
    ('S3-LILOAN-ANILAO-BH-3', 2, 39, 'Sandy Silt', 'Sandy Silt', NULL, 1.5, 2, 29, 100),
    ('S3-LILOAN-ANILAO-BH-3', 3, 40, 'Sandy Silt', 'Sandy Silt', NULL, 2, 3, 42, 150),
    ('S3-BONTOC-ESPERANZA-BH-1', 1, 42, 'Sandy Silt', 'Sandy Silt', NULL, 0, 1.5, 12, 70),
    ('S3-BONTOC-ESPERANZA-BH-1', 2, 43, 'Sandy Silt', 'Sandy Silt', NULL, 1.5, 2, 12, 90),
    ('S3-BONTOC-ESPERANZA-BH-1', 3, 44, 'Sandy Silt', 'Sandy Silt', NULL, 2, 3, 19, 130);

INSERT INTO sbcis_deploy_layers VALUES
    ('S3-BONTOC-ESPERANZA-BH-2', 1, 45, 'Sandy Silt', 'Sandy Silt', 'Foundation condition / type: Recommended', 0, 1.5, 12, 70),
    ('S3-BONTOC-ESPERANZA-BH-2', 2, 46, 'Sandy Silt', 'Sandy Silt', 'Foundation condition / type: footing width should not more than 2.5 meters', 1.5, 2, 12, 90),
    ('S3-BONTOC-ESPERANZA-BH-2', 3, 47, 'Sandy Silt', 'Sandy Silt', NULL, 2, 3, 19, 130),
    ('S3-BONTOC-ESPERANZA-BH-3', 1, 48, 'Sandy Silt', 'Sandy Silt', NULL, 0, 1.5, 13, 70),
    ('S3-BONTOC-ESPERANZA-BH-3', 2, 49, 'Sandy Silt', 'Sandy Silt', NULL, 1.5, 2, 13, 90),
    ('S3-BONTOC-ESPERANZA-BH-3', 3, 50, 'Sandy Silt', 'Sandy Silt', NULL, 2, 3, 19, 130);

INSERT INTO sbcis_deploy_layers VALUES
    ('S3-TOMAS-OPPUS-MASLOG-BH-1', 1, 52, 'Clayey Silt', 'Clayey Silt', 'Foundation condition / type: Applicable only to a width of 3.0m equal or less', 1.05, 1.5, 16, 140),
    ('S3-TOMAS-OPPUS-MASLOG-BH-2', 1, 53, 'Clayey Silt', 'Clayey Silt', 'Foundation condition / type: ISOLATED', 1.05, 1.5, 17, 140),
    ('S3-TOMAS-OPPUS-MASLOG-BH-3', 1, 54, 'Clayey Silt', 'Clayey Silt', NULL, 1.05, 1.5, 19, 140),
    ('S3-SOGOD-LIBAS-BH-1', 1, 60, 'Sandy Silt', 'Sandy Silt', NULL, 0, 1.5, 39, 90),
    ('S3-SOGOD-LIBAS-BH-1', 2, 61, 'Sandy Silt', 'Sandy Silt', NULL, 1.5, 2, 39, 110),
    ('S3-SOGOD-LIBAS-BH-1', 3, 62, 'Sandy Silt', 'Sandy Silt', NULL, 2, 3, 61, 160);

INSERT INTO sbcis_deploy_layers VALUES
    ('S3-SOGOD-LIBAS-BH-2', 1, 63, 'Sandy Silt', 'Sandy Silt', 'Foundation condition / type: Recommended', 0, 1.5, 40, 90),
    ('S3-SOGOD-LIBAS-BH-2', 2, 64, 'Sandy Silt', 'Sandy Silt', 'Foundation condition / type: footing width should not more than 2.5 meters', 1.5, 2, 40, 110),
    ('S3-SOGOD-LIBAS-BH-2', 3, 65, 'Sandy Silt', 'Sandy Silt', NULL, 2, 3, 62, 160),
    ('S3-SOGOD-LIBAS-BH-3', 1, 66, 'Sandy Silt', 'Sandy Silt', NULL, 0, 1.5, 40, 90),
    ('S3-SOGOD-LIBAS-BH-3', 2, 67, 'Sandy Silt', 'Sandy Silt', NULL, 1.5, 2, 40, 110),
    ('S3-SOGOD-LIBAS-BH-3', 3, 68, 'Sandy Silt', 'Sandy Silt', NULL, 2, 3, 61, 160);

INSERT INTO sbcis_deploy_layers VALUES
    ('S3-BONTOC-DIVISORIA-BH-1', 1, 80, 'Sandy Silt', 'Sandy Silt', NULL, 0, 1.5, 11, 70),
    ('S3-BONTOC-DIVISORIA-BH-1', 2, 81, 'Sandy Silt', 'Sandy Silt', NULL, 1.5, 2, 11, 90),
    ('S3-BONTOC-DIVISORIA-BH-1', 3, 82, 'Sandy Silt', 'Sandy Silt', NULL, 2, 3, 11, 100),
    ('S3-BONTOC-DIVISORIA-BH-2', 1, 83, 'Sandy Silt', 'Sandy Silt', 'Foundation condition / type: Recommended', 0, 1.5, 11, 70),
    ('S3-BONTOC-DIVISORIA-BH-2', 2, 84, 'Sandy Silt', 'Sandy Silt', 'Foundation condition / type: footing width should not more than 2.5 meters', 1.5, 2, 11, 90),
    ('S3-BONTOC-DIVISORIA-BH-2', 3, 85, 'Sandy Silt', 'Sandy Silt', NULL, 2, 3, 12, 100);

INSERT INTO sbcis_deploy_layers VALUES
    ('S3-BONTOC-DIVISORIA-BH-3', 1, 86, 'Sandy Silt', 'Sandy Silt', NULL, 0, 1.5, 12, 70),
    ('S3-BONTOC-DIVISORIA-BH-3', 2, 87, 'Sandy Silt', 'Sandy Silt', NULL, 1.5, 2, 12, 90),
    ('S3-BONTOC-DIVISORIA-BH-3', 3, 88, 'Sandy Silt', 'Sandy Silt', NULL, 2, 3, 12, 100),
    ('S3-MALITBOG-CABUL-ANONAN-BH-1', 1, 90, 'Sandy Silt', 'Sandy Silt', NULL, 0, 1.5, 16, 70),
    ('S3-MALITBOG-CABUL-ANONAN-BH-1', 2, 91, 'Sandy Silt', 'Sandy Silt', NULL, 1.5, 2, 14, 90),
    ('S3-MALITBOG-CABUL-ANONAN-BH-1', 3, 92, 'Sandy Silt', 'Sandy Silt', NULL, 2, 3, 14, 125);

INSERT INTO sbcis_deploy_layers VALUES
    ('S3-MALITBOG-CABUL-ANONAN-BH-2', 1, 93, 'Sandy Silt', 'Sandy Silt', 'Foundation condition / type: Recommended', 0, 1.5, 16, 70),
    ('S3-MALITBOG-CABUL-ANONAN-BH-2', 2, 94, 'Sandy Silt', 'Sandy Silt', 'Foundation condition / type: footing width should not more than 2.5 meters', 1.5, 2, 15, 90),
    ('S3-MALITBOG-CABUL-ANONAN-BH-2', 3, 95, 'Sandy Silt', 'Sandy Silt', NULL, 2, 3, 15, 125),
    ('S3-MALITBOG-CABUL-ANONAN-BH-3', 1, 96, 'Sandy Silt', 'Sandy Silt', NULL, 0, 1.5, 17, 70),
    ('S3-MALITBOG-CABUL-ANONAN-BH-3', 2, 97, 'Sandy Silt', 'Sandy Silt', NULL, 1.5, 2, 15, 90),
    ('S3-MALITBOG-CABUL-ANONAN-BH-3', 3, 98, 'Sandy Silt', 'Sandy Silt', NULL, 2, 3, 15, 125);

INSERT INTO sbcis_deploy_layers VALUES
    ('S3-BONTOC-PANGI-BH-1', 1, 100, 'Sandy Silt', 'Sandy Silt', NULL, 0, 1.5, 18, 75),
    ('S3-BONTOC-PANGI-BH-1', 2, 101, 'Sandy Silt', 'Sandy Silt', NULL, 1.5, 2, 18, 100),
    ('S3-BONTOC-PANGI-BH-1', 3, 102, 'Sandy Silt', 'Sandy Silt', NULL, 2, 3, 36, 160),
    ('S3-BONTOC-PANGI-BH-2', 1, 103, 'Sandy Silt', 'Sandy Silt', 'Foundation condition / type: Recommended', 0, 1.5, 19, 75),
    ('S3-BONTOC-PANGI-BH-2', 2, 104, 'Sandy Silt', 'Sandy Silt', 'Foundation condition / type: footing width should not more than 2.5 meters', 1.5, 2, 19, 100),
    ('S3-BONTOC-PANGI-BH-2', 3, 105, 'Sandy Silt', 'Sandy Silt', NULL, 2, 3, 35, 160);

INSERT INTO sbcis_deploy_layers VALUES
    ('S3-BONTOC-PANGI-BH-3', 1, 106, 'Sandy Silt', 'Sandy Silt', NULL, 0, 1.5, 21, 75),
    ('S3-BONTOC-PANGI-BH-3', 2, 107, 'Sandy Silt', 'Sandy Silt', NULL, 1.5, 2, 35, 100),
    ('S3-BONTOC-PANGI-BH-3', 3, 108, 'Sandy Silt', 'Sandy Silt', NULL, 2, 3, 35, 160),
    ('S3-PINTUYAN-COGON-BH-1', 1, 110, 'Sandy Silt', 'Sandy Silt', NULL, 0, 1.5, 35, 90),
    ('S3-PINTUYAN-COGON-BH-1', 2, 111, 'Sandy Silt', 'Sandy Silt', NULL, 1.5, 2, 35, 110),
    ('S3-PINTUYAN-COGON-BH-1', 3, 112, 'Sandy Silt', 'Sandy Silt', NULL, 2, 3, 43, 160);

INSERT INTO sbcis_deploy_layers VALUES
    ('S3-PINTUYAN-COGON-BH-2', 1, 113, 'Sandy Silt', 'Sandy Silt', 'Foundation condition / type: Recommended', 0, 1.5, 36, 90),
    ('S3-PINTUYAN-COGON-BH-2', 2, 114, 'Sandy Silt', 'Sandy Silt', 'Foundation condition / type: footing width should not more than 2.5 meters', 1.5, 2, 36, 110),
    ('S3-PINTUYAN-COGON-BH-2', 3, 115, 'Sandy Silt', 'Sandy Silt', NULL, 2, 3, 45, 160),
    ('S3-PINTUYAN-COGON-BH-3', 1, 116, 'Sandy Silt', 'Sandy Silt', NULL, 0, 1.5, 38, 90),
    ('S3-PINTUYAN-COGON-BH-3', 2, 117, 'Sandy Silt', 'Sandy Silt', NULL, 1.5, 2, 38, 110),
    ('S3-PINTUYAN-COGON-BH-3', 3, 118, 'Sandy Silt', 'Sandy Silt', NULL, 2, 3, 47, 160);

INSERT INTO sbcis_deploy_layers VALUES
    ('S3-PINTUYAN-MANGLIT-BH-1', 1, 120, 'Clayey Silt', 'Clayey Silt', NULL, 0, 1.5, 32, 90),
    ('S3-PINTUYAN-MANGLIT-BH-1', 2, 121, 'Clayey Silt', 'Clayey Silt', NULL, 1.5, 2, 32, 110),
    ('S3-PINTUYAN-MANGLIT-BH-1', 3, 122, 'Clayey Silt', 'Clayey Silt', NULL, 2, 3, 42, 160),
    ('S3-PINTUYAN-MANGLIT-BH-2', 1, 123, 'Clayey Silt', 'Clayey Silt', 'Foundation condition / type: Recommended', 0, 1.5, 33, 90),
    ('S3-PINTUYAN-MANGLIT-BH-2', 2, 124, 'Clayey Silt', 'Clayey Silt', 'Foundation condition / type: footing width should not more than 2.5 meters', 1.5, 2, 33, 110),
    ('S3-PINTUYAN-MANGLIT-BH-2', 3, 125, 'Clayey Silt', 'Clayey Silt', NULL, 2, 3, 44, 160);

INSERT INTO sbcis_deploy_layers VALUES
    ('S3-PINTUYAN-MANGLIT-BH-3', 1, 126, 'Clayey Silt', 'Clayey Silt', NULL, 0, 1.5, 35, 90),
    ('S3-PINTUYAN-MANGLIT-BH-3', 2, 127, 'Clayey Silt', 'Clayey Silt', NULL, 1.5, 2, 35, 110),
    ('S3-PINTUYAN-MANGLIT-BH-3', 3, 128, 'Clayey Silt', 'Clayey Silt', NULL, 2, 3, 46, 160),
    ('S3-HINUNANGAN-NAVA-BH-1', 1, 130, 'Sandy Silt', 'Sandy Silt', 'Foundation condition / type: Applicable only to a width of 3.0m equal or less', 0, 1.5, 10, 130),
    ('S3-HINUNANGAN-NAVA-BH-2', 1, 131, 'Sandy Silt', 'Sandy Silt', 'Foundation condition / type: ISOLATED', 0, 1.5, 11, 130),
    ('S3-HINUNANGAN-NAVA-BH-3', 1, 132, 'Sandy Silt', 'Sandy Silt', NULL, 0, 1.5, 12, 130);

INSERT INTO sbcis_deploy_layers VALUES
    ('S3-SAN-FRANCISCO-CENTRAL-BH-1', 1, 134, 'Sandy Silt', 'Sandy Silt', NULL, 0, 1.5, 19, 75),
    ('S3-SAN-FRANCISCO-CENTRAL-BH-1', 2, 135, 'Sandy Silt', 'Sandy Silt', NULL, 1.5, 2, 19, 100),
    ('S3-SAN-FRANCISCO-CENTRAL-BH-1', 3, 136, 'Sandy Silt', 'Sandy Silt', NULL, 2, 3, 32, 160),
    ('S3-SAN-FRANCISCO-CENTRAL-BH-2', 1, 137, 'Sandy Silt', 'Sandy Silt', 'Foundation condition / type: Recommended', 0, 1.5, 23, 75),
    ('S3-SAN-FRANCISCO-CENTRAL-BH-2', 2, 138, 'Sandy Silt', 'Sandy Silt', 'Foundation condition / type: footing width should not more than 2.5 meters', 1.5, 2, 23, 100),
    ('S3-SAN-FRANCISCO-CENTRAL-BH-2', 3, 139, 'Sandy Silt', 'Sandy Silt', NULL, 2, 3, 36, 160);

INSERT INTO sbcis_deploy_layers VALUES
    ('S3-SAN-FRANCISCO-CENTRAL-BH-3', 1, 140, 'Sandy Silt', 'Sandy Silt', NULL, 0, 1.5, 25, 75),
    ('S3-SAN-FRANCISCO-CENTRAL-BH-3', 2, 141, 'Sandy Silt', 'Sandy Silt', NULL, 1.5, 2, 25, 100),
    ('S3-SAN-FRANCISCO-CENTRAL-BH-3', 3, 142, 'Sandy Silt', 'Sandy Silt', NULL, 2, 3, 38, 160),
    ('DP1-MACROHON-ICHON-BH-1', 1, 22, 'silty sand', 'silty sand', 'Foundation condition / type: medium dense', 0, 1.5, 11, 106),
    ('DP1-MACROHON-ICHON-BH-1', 2, 23, 'silty sand', 'silty sand', 'Foundation condition / type: medium dense', 1.5, 3, 11, 95),
    ('DP1-MACROHON-ICHON-BH-1', 3, 25, 'silty sand', 'silty sand', 'Foundation condition / type: medium dense', 4.5, 6, 14, 138);

INSERT INTO sbcis_deploy_layers VALUES
    ('DP1-MACROHON-ICHON-BH-1', 4, 26, 'silty sand', 'silty sand', 'Foundation condition / type: medium dense', 6, 7.5, 14, 138),
    ('DP1-MACROHON-ICHON-BH-1', 5, 28, 'silty sand', 'silty sand', 'Foundation condition / type: medium dense to dense', 9, 10.5, 21, 191),
    ('DP1-MACROHON-ICHON-BH-1', 6, 29, 'silty sand', 'silty sand', 'Foundation condition / type: gravel', 10.5, 12, 24, 180),
    ('DP1-MACROHON-ICHON-BH-2', 1, 32, 'silty sand', 'silty sand', 'Foundation condition / type: medium dense', 0, 1.5, 8, 106),
    ('DP1-MACROHON-ICHON-BH-2', 2, 33, 'silty sand', 'silty sand', 'Foundation condition / type: medium dense', 1.5, 3, 8, 95),
    ('DP1-MACROHON-ICHON-BH-2', 3, 34, 'silty sand', 'silty sand', 'Foundation condition / type: medium dense', 3, 4.5, 11, 117);

INSERT INTO sbcis_deploy_layers VALUES
    ('DP1-MACROHON-ICHON-BH-2', 4, 35, 'silty sand', 'silty sand', 'Foundation condition / type: medium dense', 4.5, 6, 14, 138),
    ('DP1-MACROHON-ICHON-BH-2', 5, 36, 'silty sand', 'silty sand', 'Foundation condition / type: medium dense to dense', 6, 7.5, 17, 138),
    ('DP1-MACROHON-ICHON-BH-2', 6, 37, 'silty sand', 'silty sand', 'Foundation condition / type: medium dense to dense', 7.5, 9, 16, 148),
    ('DP1-MACROHON-ICHON-BH-2', 7, 38, 'silty sand', 'silty sand', 'Foundation condition / type: medium dense to dense', 9, 10.5, 20, 191),
    ('DP1-MACROHON-ICHON-BH-2', 8, 39, 'silty sand', 'silty sand', 'Foundation condition / type: medium dense to dense', 10.5, 12, 20, 180),
    ('DP1-MACROHON-ICHON-BH-2', 9, 40, 'completely weathered boulders', 'completely weathered boulders', 'Foundation condition / type: completely weathered boulders', 12, 13.5, 23, 201);

SET @sbcis_lock_name = SHA2(CONCAT(DATABASE(), ':sbcis-spreadsheet-import'), 256);
SET @sbcis_lock = COALESCE(GET_LOCK(@sbcis_lock_name, 10), 0);
SET @sbcis_revision_before = NULL;
START TRANSACTION;

-- Use SET for internal reads so phpMyAdmin does not paginate a locking SELECT.
SET @sbcis_revision_before = (
    SELECT revision_value FROM system_revisions
     WHERE revision_name = 'interpolation_source' AND @sbcis_lock = 1
     FOR UPDATE
);

SET @sbcis_innodb = (SELECT COUNT(*) FROM information_schema.TABLES
 WHERE TABLE_SCHEMA = DATABASE()
   AND TABLE_NAME IN ('municipalities','barangays','boreholes','soil_layers','system_revisions')
   AND ENGINE = 'InnoDB');

-- phpMyAdmin can run diagnostic queries between statements. Read counts from
-- the tables rather than relying on the previous statement's ROW_COUNT().
SET @sbcis_new_municipalities = (SELECT COUNT(DISTINCT src.municipality_name)
  FROM sbcis_deploy_boreholes src
  LEFT JOIN municipalities m ON CONVERT(m.municipality_name USING utf8mb4) COLLATE utf8mb4_unicode_ci = src.municipality_name
 WHERE m.municipality_id IS NULL);

INSERT INTO municipalities (municipality_name)
SELECT DISTINCT src.municipality_name
  FROM sbcis_deploy_boreholes src
  LEFT JOIN municipalities m ON CONVERT(m.municipality_name USING utf8mb4) COLLATE utf8mb4_unicode_ci = src.municipality_name
 WHERE m.municipality_id IS NULL AND @sbcis_lock = 1 AND @sbcis_innodb = 5
   AND @sbcis_revision_before IS NOT NULL;

SET @sbcis_new_barangays = (SELECT COUNT(DISTINCT m.municipality_id, src.barangay_name)
  FROM sbcis_deploy_boreholes src
  JOIN municipalities m ON CONVERT(m.municipality_name USING utf8mb4) COLLATE utf8mb4_unicode_ci = src.municipality_name
  LEFT JOIN barangays g ON g.municipality_id = m.municipality_id
   AND CONVERT(g.barangay_name USING utf8mb4) COLLATE utf8mb4_unicode_ci IN
       (src.barangay_name, SUBSTRING_INDEX(src.barangay_name, ' (Pob.)', 1))
 WHERE g.barangay_id IS NULL);

INSERT INTO barangays (municipality_id, barangay_name)
SELECT DISTINCT m.municipality_id, src.barangay_name
  FROM sbcis_deploy_boreholes src
  JOIN municipalities m ON CONVERT(m.municipality_name USING utf8mb4) COLLATE utf8mb4_unicode_ci = src.municipality_name
  LEFT JOIN barangays g ON g.municipality_id = m.municipality_id
   AND CONVERT(g.barangay_name USING utf8mb4) COLLATE utf8mb4_unicode_ci IN
       (src.barangay_name, SUBSTRING_INDEX(src.barangay_name, ' (Pob.)', 1))
 WHERE g.barangay_id IS NULL AND @sbcis_lock = 1 AND @sbcis_innodb = 5
   AND @sbcis_revision_before IS NOT NULL;

INSERT INTO sbcis_deploy_targets
SELECT src.borehole_code, m.municipality_id, g.barangay_id, b.borehole_id,
       (b.municipality_id <=> m.municipality_id AND b.barangay_id <=> g.barangay_id
        AND b.borehole_depth_m <=> src.borehole_depth_m AND b.latitude <=> src.latitude
        AND b.longitude <=> src.longitude AND b.archived_at IS NULL),
       legacy.borehole_id
  FROM sbcis_deploy_boreholes src
  LEFT JOIN municipalities m ON CONVERT(m.municipality_name USING utf8mb4) COLLATE utf8mb4_unicode_ci = src.municipality_name
  LEFT JOIN barangays g ON g.municipality_id = m.municipality_id
   AND CONVERT(g.barangay_name USING utf8mb4) COLLATE utf8mb4_unicode_ci IN
       (src.barangay_name, SUBSTRING_INDEX(src.barangay_name, ' (Pob.)', 1))
  LEFT JOIN boreholes b ON CONVERT(b.borehole_code USING utf8mb4) COLLATE utf8mb4_unicode_ci = src.borehole_code
  LEFT JOIN boreholes legacy ON src.source_tab = 'Sheet3'
   AND CONVERT(legacy.borehole_code USING utf8mb4) COLLATE utf8mb4_unicode_ci = SUBSTRING(src.borehole_code, 4);
SET @sbcis_targets = (SELECT COUNT(*) FROM sbcis_deploy_targets);

SET @sbcis_missing_locations = (SELECT COUNT(*) FROM sbcis_deploy_targets
 WHERE municipality_id IS NULL OR barangay_id IS NULL);
SET @sbcis_header_conflicts = (SELECT COUNT(*) FROM sbcis_deploy_targets
 WHERE (existing_id IS NOT NULL AND header_match = 0) OR legacy_id IS NOT NULL);
SET @sbcis_layer_conflicts = (SELECT COUNT(*)
  FROM sbcis_deploy_layers src JOIN sbcis_deploy_targets t USING (borehole_code)
  LEFT JOIN soil_layers l ON l.borehole_id = t.existing_id AND l.layer_number = src.layer_number
 WHERE t.existing_id IS NOT NULL AND (l.soil_layer_id IS NULL OR NOT (
       BINARY l.soil_type <=> BINARY src.soil_type AND BINARY l.soil_classification <=> BINARY src.soil_classification
       AND BINARY l.soil_description <=> BINARY src.soil_description
       AND l.depth_from_m <=> src.depth_from_m AND l.depth_to_m <=> src.depth_to_m
       AND l.spt_n_value <=> src.spt_n_value AND l.bearing_capacity_kpa <=> src.bearing_capacity_kpa)));
SET @sbcis_extra_layers = (SELECT COUNT(*)
  FROM sbcis_deploy_targets t JOIN soil_layers l ON l.borehole_id = t.existing_id
  LEFT JOIN sbcis_deploy_layers src ON src.borehole_code = t.borehole_code AND src.layer_number = l.layer_number
 WHERE src.layer_number IS NULL);

SET @sbcis_ready = (@sbcis_lock = 1 AND @sbcis_revision_before IS NOT NULL AND @sbcis_innodb = 5
    AND @sbcis_targets = 41 AND @sbcis_missing_locations = 0 AND @sbcis_header_conflicts = 0
    AND @sbcis_layer_conflicts = 0 AND @sbcis_extra_layers = 0 AND (SELECT COUNT(*) FROM sbcis_deploy_layers) = 120);

SET @sbcis_expected_boreholes = (SELECT COUNT(*) FROM sbcis_deploy_targets WHERE existing_id IS NULL);
SET @sbcis_expected_layers = (SELECT COUNT(*) FROM sbcis_deploy_layers src JOIN sbcis_deploy_targets t USING (borehole_code)
 WHERE t.existing_id IS NULL);

INSERT INTO boreholes (borehole_code, municipality_id, barangay_id, borehole_depth_m, latitude, longitude)
SELECT src.borehole_code, t.municipality_id, t.barangay_id, src.borehole_depth_m, src.latitude, src.longitude
  FROM sbcis_deploy_boreholes src JOIN sbcis_deploy_targets t USING (borehole_code)
 WHERE t.existing_id IS NULL AND @sbcis_ready = 1
 ORDER BY src.source_tab DESC, src.source_row;
SET @sbcis_new_boreholes = (SELECT COUNT(*)
  FROM sbcis_deploy_boreholes src JOIN sbcis_deploy_targets t USING (borehole_code)
  JOIN boreholes b ON CONVERT(b.borehole_code USING utf8mb4) COLLATE utf8mb4_unicode_ci = src.borehole_code
 WHERE t.existing_id IS NULL AND b.municipality_id = t.municipality_id AND b.barangay_id = t.barangay_id
   AND b.borehole_depth_m = src.borehole_depth_m AND b.latitude = src.latitude AND b.longitude = src.longitude
   AND b.archived_at IS NULL);

INSERT INTO soil_layers (borehole_id, layer_number, soil_type, soil_classification, soil_description,
                         depth_from_m, depth_to_m, spt_n_value, bearing_capacity_kpa)
SELECT b.borehole_id, src.layer_number, src.soil_type, src.soil_classification, src.soil_description,
       src.depth_from_m, src.depth_to_m, src.spt_n_value, src.bearing_capacity_kpa
  FROM sbcis_deploy_layers src JOIN sbcis_deploy_targets t USING (borehole_code)
  JOIN boreholes b ON CONVERT(b.borehole_code USING utf8mb4) COLLATE utf8mb4_unicode_ci = src.borehole_code
 WHERE t.existing_id IS NULL AND @sbcis_ready = 1 AND @sbcis_new_boreholes = @sbcis_expected_boreholes
 ORDER BY b.borehole_id, src.layer_number;
SET @sbcis_new_layers = (SELECT COUNT(*)
  FROM sbcis_deploy_layers src JOIN sbcis_deploy_targets t USING (borehole_code)
  JOIN boreholes b ON CONVERT(b.borehole_code USING utf8mb4) COLLATE utf8mb4_unicode_ci = src.borehole_code
  JOIN soil_layers l ON l.borehole_id = b.borehole_id AND l.layer_number = src.layer_number
 WHERE t.existing_id IS NULL AND BINARY l.soil_type <=> BINARY src.soil_type
   AND BINARY l.soil_classification <=> BINARY src.soil_classification
   AND BINARY l.soil_description <=> BINARY src.soil_description
   AND l.depth_from_m <=> src.depth_from_m AND l.depth_to_m <=> src.depth_to_m
   AND l.spt_n_value <=> src.spt_n_value AND l.bearing_capacity_kpa <=> src.bearing_capacity_kpa);

-- Older deployments may lack revision triggers. Advance the revision once in that case.
UPDATE system_revisions SET revision_value = revision_value + 1
 WHERE revision_name = 'interpolation_source' AND revision_value = @sbcis_revision_before
   AND @sbcis_ready = 1 AND @sbcis_new_boreholes > 0 AND @sbcis_new_layers = @sbcis_expected_layers;
SET @sbcis_commit_ok = (@sbcis_ready = 1 AND @sbcis_new_boreholes = @sbcis_expected_boreholes
    AND @sbcis_new_layers = @sbcis_expected_layers AND (@sbcis_new_boreholes = 0 OR
        (SELECT revision_value FROM system_revisions WHERE revision_name = 'interpolation_source') > @sbcis_revision_before));

SET @sbcis_commit_sql = IF(@sbcis_commit_ok, 'COMMIT', 'DO 0');
PREPARE sbcis_commit_statement FROM @sbcis_commit_sql;
EXECUTE sbcis_commit_statement;
DEALLOCATE PREPARE sbcis_commit_statement;
ROLLBACK;
DO IF(@sbcis_lock = 1, RELEASE_LOCK(@sbcis_lock_name), 0);


SELECT src.source_tab, src.source_row, src.borehole_code, src.municipality_name, src.barangay_name,
       CASE WHEN @sbcis_commit_ok = 1 AND t.existing_id IS NULL THEN 'Inserted'
            WHEN @sbcis_commit_ok = 1 THEN 'Already present and matches source'
            WHEN t.borehole_code IS NULL THEN 'Batch blocked - see summary'
            WHEN t.municipality_id IS NULL OR t.barangay_id IS NULL THEN 'Location missing'
            WHEN (t.existing_id IS NOT NULL AND t.header_match = 0) OR t.legacy_id IS NOT NULL THEN 'Existing borehole conflict'
            ELSE 'Batch blocked - see summary' END AS status
  FROM sbcis_deploy_boreholes src LEFT JOIN sbcis_deploy_targets t USING (borehole_code)
 ORDER BY src.source_tab DESC, src.source_row;

DROP TEMPORARY TABLE sbcis_deploy_targets, sbcis_deploy_layers, sbcis_deploy_boreholes;

SELECT IF(@sbcis_commit_ok, 'Complete', 'Blocked - no records imported') AS status,
       IF(@sbcis_commit_ok, @sbcis_new_boreholes, 0) AS inserted_boreholes,
       IF(@sbcis_commit_ok, @sbcis_new_layers, 0) AS inserted_soil_layers,
       IF(@sbcis_commit_ok, @sbcis_new_municipalities, 0) AS inserted_municipalities,
       IF(@sbcis_commit_ok, @sbcis_new_barangays, 0) AS inserted_barangays,
       @sbcis_missing_locations AS missing_locations,
       @sbcis_header_conflicts AS existing_borehole_conflicts,
       @sbcis_layer_conflicts + @sbcis_extra_layers AS existing_soil_layer_conflicts,
       @sbcis_targets AS resolved_borehole_rows, @sbcis_expected_boreholes AS planned_boreholes,
       @sbcis_expected_layers AS planned_soil_layers,
       @sbcis_lock AS lock_acquired, @sbcis_innodb AS transaction_tables,
       (@sbcis_revision_before IS NOT NULL) AS source_revision_found;
