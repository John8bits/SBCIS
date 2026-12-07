-- READ-ONLY directory review. Run in phpMyAdmin on the SBCIS database.
-- Shows every saved municipality and barangay for the seven target municipalities.
-- No records are inserted or changed.
SELECT t.municipality_name AS requested_municipality,
       m.municipality_id,
       m.municipality_name AS saved_municipality,
       br.barangay_id,
       br.barangay_name AS saved_barangay
FROM (
SELECT 'Bontoc' AS municipality_name
UNION ALL SELECT 'Hinunangan' AS municipality_name
UNION ALL SELECT 'Hinundayan' AS municipality_name
UNION ALL SELECT 'Libagon' AS municipality_name
UNION ALL SELECT 'Liloan' AS municipality_name
UNION ALL SELECT 'Malitbog' AS municipality_name
UNION ALL SELECT 'Tomas Oppus' AS municipality_name
) AS t
LEFT JOIN municipalities m ON m.municipality_name=t.municipality_name
LEFT JOIN barangays br ON br.municipality_id=m.municipality_id
ORDER BY t.municipality_name, br.barangay_name;
