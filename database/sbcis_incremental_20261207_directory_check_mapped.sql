-- Read-only diagnostics for the name-mapped 2026-12-07 SBCIS import.
-- Select the intended database in phpMyAdmin, then run this whole file.
SELECT DATABASE() AS selected_database;
SELECT d.municipality_name, d.barangay_name, d.expected_municipality_id, d.expected_barangay_id,
       COUNT(DISTINCT m.municipality_id) AS municipality_name_matches,
       COUNT(br.barangay_id) AS barangay_name_matches,
       MIN(m.municipality_id) AS first_matching_municipality_id,
       MIN(br.barangay_id) AS first_matching_barangay_id,
       CASE
          WHEN COUNT(DISTINCT m.municipality_id) = 0 THEN 'MUNICIPALITY MISSING'
          WHEN COUNT(DISTINCT m.municipality_id) > 1 THEN 'AMBIGUOUS MUNICIPALITY'
          WHEN COUNT(br.barangay_id) = 0 THEN 'BARANGAY MISSING'
          WHEN COUNT(br.barangay_id) > 1 THEN 'AMBIGUOUS BARANGAY'
          WHEN MIN(m.municipality_id) <> d.expected_municipality_id
            OR MIN(br.barangay_id) <> d.expected_barangay_id THEN 'MATCHED BY NAME / TARGET IDS USED'
          ELSE 'MATCHED'
       END AS directory_status
FROM (
SELECT 3 AS expected_municipality_id, 436 AS expected_barangay_id, 'Saint Bernard' AS municipality_name, 'Catmon' AS barangay_name
UNION ALL
SELECT 3 AS expected_municipality_id, 440 AS expected_barangay_id, 'Saint Bernard' AS municipality_name, 'Himos-onan' AS barangay_name
UNION ALL
SELECT 3 AS expected_municipality_id, 449 AS expected_barangay_id, 'Saint Bernard' AS municipality_name, 'Panian' AS barangay_name
UNION ALL
SELECT 4 AS expected_municipality_id, 122 AS expected_barangay_id, 'City of Maasin' AS municipality_name, 'Mambajao (Pob.)' AS barangay_name
UNION ALL
SELECT 4 AS expected_municipality_id, 172 AS expected_barangay_id, 'City of Maasin' AS municipality_name, 'Santo Niño' AS barangay_name
UNION ALL
SELECT 5 AS expected_municipality_id, 26 AS expected_barangay_id, 'San Juan' AS municipality_name, 'Santa Filomena' AS barangay_name
UNION ALL
SELECT 5 AS expected_municipality_id, 486 AS expected_barangay_id, 'San Juan' AS municipality_name, 'Pong-oy' AS barangay_name
UNION ALL
SELECT 6 AS expected_municipality_id, 369 AS expected_barangay_id, 'Padre Burgos' AS municipality_name, 'Dinahugan' AS barangay_name
UNION ALL
SELECT 6 AS expected_municipality_id, 375 AS expected_barangay_id, 'Padre Burgos' AS municipality_name, 'Santo Rosario' AS barangay_name
UNION ALL
SELECT 8 AS expected_municipality_id, 494 AS expected_barangay_id, 'San Ricardo' AS municipality_name, 'Benit' AS barangay_name
UNION ALL
SELECT 9 AS expected_municipality_id, 565 AS expected_barangay_id, 'Sogod' AS municipality_name, 'Concepcion' AS barangay_name
UNION ALL
SELECT 9 AS expected_municipality_id, 573 AS expected_barangay_id, 'Sogod' AS municipality_name, 'Kanangkaan' AS barangay_name
UNION ALL
SELECT 9 AS expected_municipality_id, 579 AS expected_barangay_id, 'Sogod' AS municipality_name, 'Magatas' AS barangay_name
UNION ALL
SELECT 10 AS expected_municipality_id, 318 AS expected_barangay_id, 'Macrohon' AS municipality_name, 'Rizal' AS barangay_name
UNION ALL
SELECT 10 AS expected_municipality_id, 320 AS expected_barangay_id, 'Macrohon' AS municipality_name, 'San Isidro' AS barangay_name
UNION ALL
SELECT 10 AS expected_municipality_id, 321 AS expected_barangay_id, 'Macrohon' AS municipality_name, 'San Joaquin' AS barangay_name
UNION ALL
SELECT 10 AS expected_municipality_id, 322 AS expected_barangay_id, 'Macrohon' AS municipality_name, 'San Roque' AS barangay_name
UNION ALL
SELECT 10 AS expected_municipality_id, 328 AS expected_barangay_id, 'Macrohon' AS municipality_name, 'Sindangan' AS barangay_name
UNION ALL
SELECT 12 AS expected_municipality_id, 254 AS expected_barangay_id, 'Liloan' AS municipality_name, 'Calian' AS barangay_name
UNION ALL
SELECT 12 AS expected_municipality_id, 255 AS expected_barangay_id, 'Liloan' AS municipality_name, 'Caligangan' AS barangay_name
UNION ALL
SELECT 12 AS expected_municipality_id, 288 AS expected_barangay_id, 'Liloan' AS municipality_name, 'Guintoylan' AS barangay_name
UNION ALL
SELECT 12 AS expected_municipality_id, 290 AS expected_barangay_id, 'Liloan' AS municipality_name, 'Ilag' AS barangay_name
UNION ALL
SELECT 12 AS expected_municipality_id, 291 AS expected_barangay_id, 'Liloan' AS municipality_name, 'Magaupas' AS barangay_name
UNION ALL
SELECT 12 AS expected_municipality_id, 293 AS expected_barangay_id, 'Liloan' AS municipality_name, 'Molopolo' AS barangay_name
UNION ALL
SELECT 14 AS expected_municipality_id, 46 AS expected_barangay_id, 'Bontoc' AS municipality_name, 'Baugo' AS barangay_name
UNION ALL
SELECT 14 AS expected_municipality_id, 47 AS expected_barangay_id, 'Bontoc' AS municipality_name, 'Beniton' AS barangay_name
UNION ALL
SELECT 14 AS expected_municipality_id, 61 AS expected_barangay_id, 'Bontoc' AS municipality_name, 'Hitawos' AS barangay_name
UNION ALL
SELECT 14 AS expected_municipality_id, 64 AS expected_barangay_id, 'Bontoc' AS municipality_name, 'Mahayahay' AS barangay_name
UNION ALL
SELECT 14 AS expected_municipality_id, 76 AS expected_barangay_id, 'Bontoc' AS municipality_name, 'Santa Cruz' AS barangay_name
UNION ALL
SELECT 15 AS expected_municipality_id, 190 AS expected_barangay_id, 'Hinunangan' AS municipality_name, 'Canipaan' AS barangay_name
UNION ALL
SELECT 15 AS expected_municipality_id, 200 AS expected_barangay_id, 'Hinunangan' AS municipality_name, 'Nava' AS barangay_name
UNION ALL
SELECT 15 AS expected_municipality_id, 201 AS expected_barangay_id, 'Hinunangan' AS municipality_name, 'Nueva Esperanza' AS barangay_name
UNION ALL
SELECT 15 AS expected_municipality_id, 211 AS expected_barangay_id, 'Hinunangan' AS municipality_name, 'Santo Niño II' AS barangay_name
UNION ALL
SELECT 16 AS expected_municipality_id, 219 AS expected_barangay_id, 'Hinundayan' AS municipality_name, 'Amaga' AS barangay_name
UNION ALL
SELECT 16 AS expected_municipality_id, 220 AS expected_barangay_id, 'Hinundayan' AS municipality_name, 'Ambao' AS barangay_name
UNION ALL
SELECT 16 AS expected_municipality_id, 221 AS expected_barangay_id, 'Hinundayan' AS municipality_name, 'An-an' AS barangay_name
UNION ALL
SELECT 16 AS expected_municipality_id, 235 AS expected_barangay_id, 'Hinundayan' AS municipality_name, 'Sagbok' AS barangay_name
UNION ALL
SELECT 17 AS expected_municipality_id, 241 AS expected_barangay_id, 'Libagon' AS municipality_name, 'Magkasag' AS barangay_name
UNION ALL
SELECT 17 AS expected_municipality_id, 243 AS expected_barangay_id, 'Libagon' AS municipality_name, 'Nahaong' AS barangay_name
UNION ALL
SELECT 17 AS expected_municipality_id, 244 AS expected_barangay_id, 'Libagon' AS municipality_name, 'Nahulid' AS barangay_name
UNION ALL
SELECT 19 AS expected_municipality_id, 552 AS expected_barangay_id, 'Silago' AS municipality_name, 'Mercedes' AS barangay_name
UNION ALL
SELECT 20 AS expected_municipality_id, 608 AS expected_barangay_id, 'Tomas Oppus' AS municipality_name, 'Cabascan' AS barangay_name
UNION ALL
SELECT 20 AS expected_municipality_id, 612 AS expected_barangay_id, 'Tomas Oppus' AS municipality_name, 'Carnaga' AS barangay_name
UNION ALL
SELECT 20 AS expected_municipality_id, 624 AS expected_barangay_id, 'Tomas Oppus' AS municipality_name, 'Maslog' AS barangay_name
UNION ALL
SELECT 20 AS expected_municipality_id, 626 AS expected_barangay_id, 'Tomas Oppus' AS municipality_name, 'Rizal' AS barangay_name
) AS d
LEFT JOIN municipalities m ON CONVERT(m.municipality_name USING utf8mb4) COLLATE utf8mb4_unicode_ci
                               = CONVERT(d.municipality_name USING utf8mb4) COLLATE utf8mb4_unicode_ci
LEFT JOIN barangays br ON br.municipality_id = m.municipality_id
                          AND CONVERT(br.barangay_name USING utf8mb4) COLLATE utf8mb4_unicode_ci
                              = CONVERT(d.barangay_name USING utf8mb4) COLLATE utf8mb4_unicode_ci
GROUP BY d.municipality_name, d.barangay_name, d.expected_municipality_id, d.expected_barangay_id
ORDER BY d.municipality_name, d.barangay_name;
