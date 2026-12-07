-- READ-ONLY diagnostic for the failed SBCIS import preflight.
-- Run this in phpMyAdmin with the same database selected as the import attempt.
-- It does not insert or change any database rows.
SELECT
  t.municipality_name,
  t.barangay_name,
  (SELECT COUNT(*) FROM municipalities m
   WHERE m.municipality_name = t.municipality_name) AS municipality_matches,
  (SELECT GROUP_CONCAT(CONCAT(m.municipality_id, ': ', m.municipality_name)
                       ORDER BY m.municipality_id SEPARATOR ' | ')
   FROM municipalities m
   WHERE m.municipality_name = t.municipality_name) AS matching_municipality_rows,
  (SELECT COUNT(*) FROM barangays br
   JOIN municipalities m ON m.municipality_id = br.municipality_id
   WHERE m.municipality_name = t.municipality_name
     AND br.barangay_name = t.barangay_name) AS exact_barangay_matches,
  (SELECT GROUP_CONCAT(CONCAT(br.barangay_id, ': ', br.barangay_name)
                       ORDER BY br.barangay_name SEPARATOR ' | ')
   FROM barangays br
   JOIN municipalities m ON m.municipality_id = br.municipality_id
   WHERE m.municipality_name = t.municipality_name) AS barangays_saved_for_municipality
FROM (
SELECT 'Bontoc' AS municipality_name, 'Baugo' AS barangay_name
UNION ALL SELECT 'Bontoc' AS municipality_name, 'Beniton' AS barangay_name
UNION ALL SELECT 'Bontoc' AS municipality_name, 'Hitawos' AS barangay_name
UNION ALL SELECT 'Bontoc' AS municipality_name, 'Mahayahay' AS barangay_name
UNION ALL SELECT 'Bontoc' AS municipality_name, 'Paku' AS barangay_name
UNION ALL SELECT 'Bontoc' AS municipality_name, 'Santa Cruz' AS barangay_name
UNION ALL SELECT 'Hinunangan' AS municipality_name, 'Canipaan' AS barangay_name
UNION ALL SELECT 'Hinunangan' AS municipality_name, 'Nueva Esperanza' AS barangay_name
UNION ALL SELECT 'Hinunangan' AS municipality_name, 'San Pedro Island' AS barangay_name
UNION ALL SELECT 'Hinunangan' AS municipality_name, 'Santo Nino II' AS barangay_name
UNION ALL SELECT 'Hinundayan' AS municipality_name, 'Amaga' AS barangay_name
UNION ALL SELECT 'Hinundayan' AS municipality_name, 'An-An' AS barangay_name
UNION ALL SELECT 'Hinundayan' AS municipality_name, 'Sagbok' AS barangay_name
UNION ALL SELECT 'Libagon' AS municipality_name, 'Kawayan' AS barangay_name
UNION ALL SELECT 'Libagon' AS municipality_name, 'Magkasag' AS barangay_name
UNION ALL SELECT 'Libagon' AS municipality_name, 'Nahaong' AS barangay_name
UNION ALL SELECT 'Liloan' AS municipality_name, 'Caligangan' AS barangay_name
UNION ALL SELECT 'Liloan' AS municipality_name, 'Guintoylan' AS barangay_name
UNION ALL SELECT 'Liloan' AS municipality_name, 'Ilag' AS barangay_name
UNION ALL SELECT 'Liloan' AS municipality_name, 'Molopolo' AS barangay_name
UNION ALL SELECT 'Tomas Oppus' AS municipality_name, 'Cabascan' AS barangay_name
UNION ALL SELECT 'Tomas Oppus' AS municipality_name, 'Carnaga' AS barangay_name
UNION ALL SELECT 'Malitbog' AS municipality_name, 'Tigbawan' AS barangay_name
) AS t
ORDER BY t.municipality_name, t.barangay_name;
