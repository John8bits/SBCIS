-- Read-only breakdown for the SBCIS 2026-12-07 preview.
-- Returns one row per candidate and identifies which existing keys cause a skip.
-- This checks existing identities and counts; it does not validate source measurement values.
WITH candidates AS (
    SELECT 'DP1-PADRE-BURGOS-DINAHUGAN-35F4AF9C-BH-2' AS candidate_code, 'Padre Burgos' AS municipality_name, 'Dinahugan' AS barangay_name, 10.0774200 AS latitude, 125.0233730 AS longitude, 15.00 AS candidate_depth_m, 10 AS candidate_layers, 'dp 1 row 12: Padre Burgos / Dinahugan / BH-2' AS source_reference
    UNION ALL
    SELECT 'DP1-MAASIN-CITY-ST-NINO-D5DEC8CE-BH-1' AS candidate_code, 'City of Maasin' AS municipality_name, 'Santo Niño' AS barangay_name, 10.2140960 AS latitude, 124.8731000 AS longitude, 30.00 AS candidate_depth_m, 3 AS candidate_layers, 'dp 1 row 104: Maasin City / St. Nino / BH-1' AS source_reference
    UNION ALL
    SELECT 'DP1-MAASIN-CITY-ST-NINO-27E50394-BH-2' AS candidate_code, 'City of Maasin' AS municipality_name, 'Santo Niño' AS barangay_name, 10.2141000 AS latitude, 124.8732000 AS longitude, 30.00 AS candidate_depth_m, 6 AS candidate_layers, 'dp 1 row 125: Maasin City / St. Nino / BH-2' AS source_reference
    UNION ALL
    SELECT 'DC-BONTOC-BAUGO-9FDDDF77-BH-1' AS candidate_code, 'Bontoc' AS municipality_name, 'Baugo' AS barangay_name, 10.2357761 AS latitude, 124.8731070 AS longitude, 3.00 AS candidate_depth_m, 3 AS candidate_layers, 'DATA CONSOLIDATION row 3: Bontoc / Baugo / BH-1' AS source_reference
    UNION ALL
    SELECT 'DC-BONTOC-BAUGO-CCF3E5BC-BH-2' AS candidate_code, 'Bontoc' AS municipality_name, 'Baugo' AS barangay_name, 10.2357761 AS latitude, 124.8731070 AS longitude, 3.00 AS candidate_depth_m, 3 AS candidate_layers, 'DATA CONSOLIDATION row 6: Bontoc / Baugo / BH-2' AS source_reference
    UNION ALL
    SELECT 'DC-BONTOC-BAUGO-7D846F14-BH-3' AS candidate_code, 'Bontoc' AS municipality_name, 'Baugo' AS barangay_name, 10.2357761 AS latitude, 124.8731070 AS longitude, 3.00 AS candidate_depth_m, 3 AS candidate_layers, 'DATA CONSOLIDATION row 9: Bontoc / Baugo / BH-3' AS source_reference
    UNION ALL
    SELECT 'DC-BONTOC-BENITON-53842D06-BH-1' AS candidate_code, 'Bontoc' AS municipality_name, 'Beniton' AS barangay_name, 10.3730731 AS latitude, 124.9234203 AS longitude, 3.00 AS candidate_depth_m, 3 AS candidate_layers, 'DATA CONSOLIDATION row 12: Bontoc / Beniton / BH-1' AS source_reference
    UNION ALL
    SELECT 'DC-BONTOC-BENITON-DABD3CA3-BH-2' AS candidate_code, 'Bontoc' AS municipality_name, 'Beniton' AS barangay_name, 10.3730731 AS latitude, 124.9234203 AS longitude, 3.00 AS candidate_depth_m, 3 AS candidate_layers, 'DATA CONSOLIDATION row 15: Bontoc / Beniton / BH-2' AS source_reference
    UNION ALL
    SELECT 'DC-BONTOC-BENITON-B40E9A4B-BH-3' AS candidate_code, 'Bontoc' AS municipality_name, 'Beniton' AS barangay_name, 10.3730731 AS latitude, 124.9234203 AS longitude, 3.00 AS candidate_depth_m, 3 AS candidate_layers, 'DATA CONSOLIDATION row 18: Bontoc / Beniton / BH-3' AS source_reference
    UNION ALL
    SELECT 'DC-BONTOC-HITAWOS-652BA358-BH-1' AS candidate_code, 'Bontoc' AS municipality_name, 'Hitawos' AS barangay_name, 10.4350262 AS latitude, 124.8980262 AS longitude, 3.00 AS candidate_depth_m, 3 AS candidate_layers, 'DATA CONSOLIDATION row 33: Bontoc / Hitawos / BH-1' AS source_reference
    UNION ALL
    SELECT 'DC-BONTOC-HITAWOS-8B899E1C-BH-2' AS candidate_code, 'Bontoc' AS municipality_name, 'Hitawos' AS barangay_name, 10.4350262 AS latitude, 124.8980262 AS longitude, 3.00 AS candidate_depth_m, 3 AS candidate_layers, 'DATA CONSOLIDATION row 36: Bontoc / Hitawos / BH-2' AS source_reference
    UNION ALL
    SELECT 'DC-BONTOC-HITAWOS-CD4C2C2D-BH-3' AS candidate_code, 'Bontoc' AS municipality_name, 'Hitawos' AS barangay_name, 10.4350262 AS latitude, 124.8980262 AS longitude, 3.00 AS candidate_depth_m, 3 AS candidate_layers, 'DATA CONSOLIDATION row 39: Bontoc / Hitawos / BH-3' AS source_reference
    UNION ALL
    SELECT 'DC-BONTOC-MAHAYAHAY-352C784B-BH-1' AS candidate_code, 'Bontoc' AS municipality_name, 'Mahayahay' AS barangay_name, 10.3084134 AS latitude, 124.9123703 AS longitude, 10.00 AS candidate_depth_m, 7 AS candidate_layers, 'DATA CONSOLIDATION row 44: Bontoc / Mahayahay / BH-1' AS source_reference
    UNION ALL
    SELECT 'DC-BONTOC-MAHAYAHAY-4F5072A3-BH-2' AS candidate_code, 'Bontoc' AS municipality_name, 'Mahayahay' AS barangay_name, 10.3084134 AS latitude, 124.9123703 AS longitude, 10.00 AS candidate_depth_m, 7 AS candidate_layers, 'DATA CONSOLIDATION row 51: Bontoc / Mahayahay / BH-2' AS source_reference
    UNION ALL
    SELECT 'DC-BONTOC-SANTA-CRUZ-CE31474F-BH-1' AS candidate_code, 'Bontoc' AS municipality_name, 'Santa Cruz' AS barangay_name, 10.3780777 AS latitude, 124.9686188 AS longitude, 3.00 AS candidate_depth_m, 3 AS candidate_layers, 'DATA CONSOLIDATION row 99: Bontoc / Santa Cruz / BH-1' AS source_reference
    UNION ALL
    SELECT 'DC-BONTOC-SANTA-CRUZ-BA260BCF-BH-2' AS candidate_code, 'Bontoc' AS municipality_name, 'Santa Cruz' AS barangay_name, 10.3780777 AS latitude, 124.9686188 AS longitude, 3.00 AS candidate_depth_m, 3 AS candidate_layers, 'DATA CONSOLIDATION row 102: Bontoc / Santa Cruz / BH-2' AS source_reference
    UNION ALL
    SELECT 'DC-BONTOC-SANTA-CRUZ-12AB8677-BH-3' AS candidate_code, 'Bontoc' AS municipality_name, 'Santa Cruz' AS barangay_name, 10.3780777 AS latitude, 124.9686188 AS longitude, 3.00 AS candidate_depth_m, 3 AS candidate_layers, 'DATA CONSOLIDATION row 105: Bontoc / Santa Cruz / BH-3' AS source_reference
    UNION ALL
    SELECT 'DC-HINUNANGAN-CANIPAAN-A518891F-BH-1' AS candidate_code, 'Hinunangan' AS municipality_name, 'Canipaan' AS barangay_name, 10.4129877 AS latitude, 125.1887702 AS longitude, 10.50 AS candidate_depth_m, 7 AS candidate_layers, 'DATA CONSOLIDATION row 127: Hinunangan / Canipaan / BH-1' AS source_reference
    UNION ALL
    SELECT 'DC-HINUNANGAN-CANIPAAN-AE02BDA3-BH-2' AS candidate_code, 'Hinunangan' AS municipality_name, 'Canipaan' AS barangay_name, 10.4129877 AS latitude, 125.1887702 AS longitude, 10.50 AS candidate_depth_m, 7 AS candidate_layers, 'DATA CONSOLIDATION row 134: Hinunangan / Canipaan / BH-2' AS source_reference
    UNION ALL
    SELECT 'DC-HINUNANGAN-CANIPAAN-DDD91CD2-BH-1' AS candidate_code, 'Hinunangan' AS municipality_name, 'Canipaan' AS barangay_name, 10.4153094 AS latitude, 125.1904936 AS longitude, 3.00 AS candidate_depth_m, 3 AS candidate_layers, 'DATA CONSOLIDATION row 141: Hinunangan / Canipaan / BH-1' AS source_reference
    UNION ALL
    SELECT 'DC-HINUNANGAN-CANIPAAN-C09AA8D2-BH-2' AS candidate_code, 'Hinunangan' AS municipality_name, 'Canipaan' AS barangay_name, 10.4153094 AS latitude, 125.1904936 AS longitude, 3.00 AS candidate_depth_m, 3 AS candidate_layers, 'DATA CONSOLIDATION row 144: Hinunangan / Canipaan / BH-2' AS source_reference
    UNION ALL
    SELECT 'DC-HINUNANGAN-CANIPAAN-049B69C9-BH-3' AS candidate_code, 'Hinunangan' AS municipality_name, 'Canipaan' AS barangay_name, 10.4153094 AS latitude, 125.1904936 AS longitude, 3.00 AS candidate_depth_m, 3 AS candidate_layers, 'DATA CONSOLIDATION row 147: Hinunangan / Canipaan / BH-3' AS source_reference
    UNION ALL
    SELECT 'DC-HINUNANGAN-NAVA-C6BD9B7D-BH-1' AS candidate_code, 'Hinunangan' AS municipality_name, 'Nava' AS barangay_name, 10.3010460 AS latitude, 125.1840030 AS longitude, 10.50 AS candidate_depth_m, 5 AS candidate_layers, 'DATA CONSOLIDATION row 157: Hinunangan / Nava / BH-1' AS source_reference
    UNION ALL
    SELECT 'DC-HINUNANGAN-NAVA-8B16A4A4-BH-2' AS candidate_code, 'Hinunangan' AS municipality_name, 'Nava' AS barangay_name, 10.3010460 AS latitude, 125.1840030 AS longitude, 10.50 AS candidate_depth_m, 2 AS candidate_layers, 'DATA CONSOLIDATION row 164: Hinunangan / Nava / BH-2' AS source_reference
    UNION ALL
    SELECT 'DC-HINUNANGAN-NUEVA-ESPERANZA-BBF93ED8-BH-1' AS candidate_code, 'Hinunangan' AS municipality_name, 'Nueva Esperanza' AS barangay_name, 10.3681370 AS latitude, 125.1680576 AS longitude, 9.00 AS candidate_depth_m, 6 AS candidate_layers, 'DATA CONSOLIDATION row 171: Hinunangan / Nueva Esperanza / BH-1' AS source_reference
    UNION ALL
    SELECT 'DC-HINUNANGAN-NUEVA-ESPERANZA-2B70CA72-BH-2' AS candidate_code, 'Hinunangan' AS municipality_name, 'Nueva Esperanza' AS barangay_name, 10.3681370 AS latitude, 125.1680576 AS longitude, 9.00 AS candidate_depth_m, 6 AS candidate_layers, 'DATA CONSOLIDATION row 177: Hinunangan / Nueva Esperanza / BH-2' AS source_reference
    UNION ALL
    SELECT 'DC-HINUNANGAN-SANTO-NINO-II-B6928A2D-BH-1' AS candidate_code, 'Hinunangan' AS municipality_name, 'Santo Niño II' AS barangay_name, 10.3707226 AS latitude, 125.1583399 AS longitude, 3.00 AS candidate_depth_m, 3 AS candidate_layers, 'DATA CONSOLIDATION row 201: Hinunangan / Santo Nino II / BH-1' AS source_reference
    UNION ALL
    SELECT 'DC-HINUNANGAN-SANTO-NINO-II-BF11C3BB-BH-2' AS candidate_code, 'Hinunangan' AS municipality_name, 'Santo Niño II' AS barangay_name, 10.3707226 AS latitude, 125.1583399 AS longitude, 3.00 AS candidate_depth_m, 3 AS candidate_layers, 'DATA CONSOLIDATION row 204: Hinunangan / Santo Nino II / BH-2' AS source_reference
    UNION ALL
    SELECT 'DC-HINUNANGAN-SANTO-NINO-II-524DACAA-BH-3' AS candidate_code, 'Hinunangan' AS municipality_name, 'Santo Niño II' AS barangay_name, 10.3707226 AS latitude, 125.1583399 AS longitude, 3.00 AS candidate_depth_m, 3 AS candidate_layers, 'DATA CONSOLIDATION row 207: Hinunangan / Santo Nino II / BH-3' AS source_reference
    UNION ALL
    SELECT 'DC-HINUNDAYAN-AMAGA-19FCEC9C-BH-1' AS candidate_code, 'Hinundayan' AS municipality_name, 'Amaga' AS barangay_name, 10.3233084 AS latitude, 125.2467709 AS longitude, 10.50 AS candidate_depth_m, 7 AS candidate_layers, 'DATA CONSOLIDATION row 218: Hinundayan / Amaga / BH-1' AS source_reference
    UNION ALL
    SELECT 'DC-HINUNDAYAN-AMAGA-0523FE56-BH-2' AS candidate_code, 'Hinundayan' AS municipality_name, 'Amaga' AS barangay_name, 10.3233084 AS latitude, 125.2467709 AS longitude, 10.50 AS candidate_depth_m, 7 AS candidate_layers, 'DATA CONSOLIDATION row 225: Hinundayan / Amaga / BH-2' AS source_reference
    UNION ALL
    SELECT 'DC-HINUNDAYAN-AMBAO-40618DF7-BH-1' AS candidate_code, 'Hinundayan' AS municipality_name, 'Ambao' AS barangay_name, 10.3339771 AS latitude, 125.2623859 AS longitude, 10.50 AS candidate_depth_m, 6 AS candidate_layers, 'DATA CONSOLIDATION row 232: Hinundayan / Ambao / BH-1' AS source_reference
    UNION ALL
    SELECT 'DC-HINUNDAYAN-AMBAO-4AB8069F-BH-2' AS candidate_code, 'Hinundayan' AS municipality_name, 'Ambao' AS barangay_name, 10.3339771 AS latitude, 125.2623859 AS longitude, 10.50 AS candidate_depth_m, 6 AS candidate_layers, 'DATA CONSOLIDATION row 239: Hinundayan / Ambao / BH-2' AS source_reference
    UNION ALL
    SELECT 'DC-HINUNDAYAN-AMBAO-296D5E9C-BH-3' AS candidate_code, 'Hinundayan' AS municipality_name, 'Ambao' AS barangay_name, 10.3339771 AS latitude, 125.2623859 AS longitude, 10.50 AS candidate_depth_m, 6 AS candidate_layers, 'DATA CONSOLIDATION row 246: Hinundayan / Ambao / BH-3' AS source_reference
    UNION ALL
    SELECT 'DC-HINUNDAYAN-AN-AN-BFDA5E42-BH-1' AS candidate_code, 'Hinundayan' AS municipality_name, 'An-an' AS barangay_name, 10.3810463 AS latitude, 125.2398721 AS longitude, 3.00 AS candidate_depth_m, 3 AS candidate_layers, 'DATA CONSOLIDATION row 253: Hinundayan / An-An / BH-1' AS source_reference
    UNION ALL
    SELECT 'DC-HINUNDAYAN-AN-AN-12E47EB7-BH-2' AS candidate_code, 'Hinundayan' AS municipality_name, 'An-an' AS barangay_name, 10.3810463 AS latitude, 125.2398721 AS longitude, 3.00 AS candidate_depth_m, 3 AS candidate_layers, 'DATA CONSOLIDATION row 256: Hinundayan / An-An / BH-2' AS source_reference
    UNION ALL
    SELECT 'DC-HINUNDAYAN-AN-AN-5A547A76-BH-3' AS candidate_code, 'Hinundayan' AS municipality_name, 'An-an' AS barangay_name, 10.3810463 AS latitude, 125.2398721 AS longitude, 3.00 AS candidate_depth_m, 3 AS candidate_layers, 'DATA CONSOLIDATION row 259: Hinundayan / An-An / BH-3' AS source_reference
    UNION ALL
    SELECT 'DC-HINUNDAYAN-SAGBOK-B4BBD99E-BH-1' AS candidate_code, 'Hinundayan' AS municipality_name, 'Sagbok' AS barangay_name, 10.3199467 AS latitude, 125.2642404 AS longitude, 3.00 AS candidate_depth_m, 3 AS candidate_layers, 'DATA CONSOLIDATION row 288: Hinundayan / Sagbok / BH-1' AS source_reference
    UNION ALL
    SELECT 'DC-HINUNDAYAN-SAGBOK-C5BFF601-BH-2' AS candidate_code, 'Hinundayan' AS municipality_name, 'Sagbok' AS barangay_name, 10.3199467 AS latitude, 125.2642404 AS longitude, 3.00 AS candidate_depth_m, 3 AS candidate_layers, 'DATA CONSOLIDATION row 291: Hinundayan / Sagbok / BH-2' AS source_reference
    UNION ALL
    SELECT 'DC-HINUNDAYAN-SAGBOK-BC535967-BH-3' AS candidate_code, 'Hinundayan' AS municipality_name, 'Sagbok' AS barangay_name, 10.3199467 AS latitude, 125.2642404 AS longitude, 3.00 AS candidate_depth_m, 3 AS candidate_layers, 'DATA CONSOLIDATION row 294: Hinundayan / Sagbok / BH-3' AS source_reference
    UNION ALL
    SELECT 'DC-LIBAGON-MAGKASAG-A725C0E1-BH-3' AS candidate_code, 'Libagon' AS municipality_name, 'Magkasag' AS barangay_name, 10.2431209 AS latitude, 125.0750736 AS longitude, 3.00 AS candidate_depth_m, 3 AS candidate_layers, 'DATA CONSOLIDATION row 319: Libagon / Magkasag / BH-3' AS source_reference
    UNION ALL
    SELECT 'DC-LIBAGON-NAHAONG-7C3D9D36-BH-1' AS candidate_code, 'Libagon' AS municipality_name, 'Nahaong' AS barangay_name, 10.3616077 AS latitude, 125.0286445 AS longitude, 10.50 AS candidate_depth_m, 7 AS candidate_layers, 'DATA CONSOLIDATION row 323: Libagon / Nahaong / BH-1' AS source_reference
    UNION ALL
    SELECT 'DC-LIBAGON-NAHAONG-91A1EC7B-BH-2' AS candidate_code, 'Libagon' AS municipality_name, 'Nahaong' AS barangay_name, 10.3616077 AS latitude, 125.0286445 AS longitude, 10.50 AS candidate_depth_m, 7 AS candidate_layers, 'DATA CONSOLIDATION row 330: Libagon / Nahaong / BH-2' AS source_reference
    UNION ALL
    SELECT 'DC-LIBAGON-NAHULID-0DE0E53D-BH-1' AS candidate_code, 'Libagon' AS municipality_name, 'Nahulid' AS barangay_name, 10.3529006 AS latitude, 125.0301414 AS longitude, 10.00 AS candidate_depth_m, 2 AS candidate_layers, 'DATA CONSOLIDATION row 337: Libagon / Nahulid / BH-1' AS source_reference
    UNION ALL
    SELECT 'DC-LIBAGON-NAHULID-E85912F3-BH-2' AS candidate_code, 'Libagon' AS municipality_name, 'Nahulid' AS barangay_name, 10.3529006 AS latitude, 125.0301414 AS longitude, 10.00 AS candidate_depth_m, 2 AS candidate_layers, 'DATA CONSOLIDATION row 340: Libagon / Nahulid / BH-2' AS source_reference
    UNION ALL
    SELECT 'DC-LILOAN-CALIAN-680A5186-BH-1' AS candidate_code, 'Liloan' AS municipality_name, 'Calian' AS barangay_name, 10.1344760 AS latitude, 125.1219150 AS longitude, 7.50 AS candidate_depth_m, 3 AS candidate_layers, 'DATA CONSOLIDATION row 368: Liloan / Calian / BH-1' AS source_reference
    UNION ALL
    SELECT 'DC-LILOAN-CALIAN-62D737D4-BH-2' AS candidate_code, 'Liloan' AS municipality_name, 'Calian' AS barangay_name, 10.1344760 AS latitude, 125.1219150 AS longitude, 7.50 AS candidate_depth_m, 3 AS candidate_layers, 'DATA CONSOLIDATION row 373: Liloan / Calian / BH-2' AS source_reference
    UNION ALL
    SELECT 'DC-LILOAN-CALIAN-B7169034-BH-3' AS candidate_code, 'Liloan' AS municipality_name, 'Calian' AS barangay_name, 10.1344760 AS latitude, 125.1219150 AS longitude, 7.50 AS candidate_depth_m, 3 AS candidate_layers, 'DATA CONSOLIDATION row 378: Liloan / Calian / BH-3' AS source_reference
    UNION ALL
    SELECT 'DC-LILOAN-CALIGANGAN-7107587F-BH-1' AS candidate_code, 'Liloan' AS municipality_name, 'Caligangan' AS barangay_name, 10.1257383 AS latitude, 125.2020939 AS longitude, 3.00 AS candidate_depth_m, 1 AS candidate_layers, 'DATA CONSOLIDATION row 383: Liloan / Caligangan / BH-1' AS source_reference
    UNION ALL
    SELECT 'DC-LILOAN-CALIGANGAN-53D63565-BH-2' AS candidate_code, 'Liloan' AS municipality_name, 'Caligangan' AS barangay_name, 10.1257383 AS latitude, 125.2020939 AS longitude, 4.50 AS candidate_depth_m, 2 AS candidate_layers, 'DATA CONSOLIDATION row 385: Liloan / Caligangan / BH-2' AS source_reference
    UNION ALL
    SELECT 'DC-LILOAN-GUINTOYLAN-034B71E0-BH-1' AS candidate_code, 'Liloan' AS municipality_name, 'Guintoylan' AS barangay_name, 10.1319214 AS latitude, 125.1650264 AS longitude, 3.00 AS candidate_depth_m, 3 AS candidate_layers, 'DATA CONSOLIDATION row 391: Liloan / Guintoylan / BH-1' AS source_reference
    UNION ALL
    SELECT 'DC-LILOAN-GUINTOYLAN-A64EC542-BH-2' AS candidate_code, 'Liloan' AS municipality_name, 'Guintoylan' AS barangay_name, 10.1319214 AS latitude, 125.1650264 AS longitude, 3.00 AS candidate_depth_m, 3 AS candidate_layers, 'DATA CONSOLIDATION row 394: Liloan / Guintoylan / BH-2' AS source_reference
    UNION ALL
    SELECT 'DC-LILOAN-GUINTOYLAN-5D3FE164-BH-3' AS candidate_code, 'Liloan' AS municipality_name, 'Guintoylan' AS barangay_name, 10.1319214 AS latitude, 125.1650264 AS longitude, 3.00 AS candidate_depth_m, 3 AS candidate_layers, 'DATA CONSOLIDATION row 397: Liloan / Guintoylan / BH-3' AS source_reference
    UNION ALL
    SELECT 'DC-LILOAN-ILAG-6845F633-BH-1' AS candidate_code, 'Liloan' AS municipality_name, 'Ilag' AS barangay_name, 10.2049608 AS latitude, 125.0939939 AS longitude, 3.00 AS candidate_depth_m, 3 AS candidate_layers, 'DATA CONSOLIDATION row 401: Liloan / Ilag / BH-1' AS source_reference
    UNION ALL
    SELECT 'DC-LILOAN-ILAG-EF3602A1-BH-2' AS candidate_code, 'Liloan' AS municipality_name, 'Ilag' AS barangay_name, 10.2049608 AS latitude, 125.0939939 AS longitude, 3.00 AS candidate_depth_m, 3 AS candidate_layers, 'DATA CONSOLIDATION row 404: Liloan / Ilag / BH-2' AS source_reference
    UNION ALL
    SELECT 'DC-LILOAN-ILAG-E4D010E2-BH-3' AS candidate_code, 'Liloan' AS municipality_name, 'Ilag' AS barangay_name, 10.2049608 AS latitude, 125.0939939 AS longitude, 3.00 AS candidate_depth_m, 3 AS candidate_layers, 'DATA CONSOLIDATION row 407: Liloan / Ilag / BH-3' AS source_reference
    UNION ALL
    SELECT 'DC-LILOAN-MAGAUPAS-8E2D3D27-BH-1' AS candidate_code, 'Liloan' AS municipality_name, 'Magaupas' AS barangay_name, 10.2259086 AS latitude, 125.0804418 AS longitude, 10.50 AS candidate_depth_m, 5 AS candidate_layers, 'DATA CONSOLIDATION row 410: Liloan / Magaupas / BH-1' AS source_reference
    UNION ALL
    SELECT 'DC-LILOAN-MAGAUPAS-A996905B-BH-2' AS candidate_code, 'Liloan' AS municipality_name, 'Magaupas' AS barangay_name, 10.2259086 AS latitude, 125.0804418 AS longitude, 10.50 AS candidate_depth_m, 5 AS candidate_layers, 'DATA CONSOLIDATION row 417: Liloan / Magaupas / BH-2' AS source_reference
    UNION ALL
    SELECT 'DC-LILOAN-MAGAUPAS-2574E09A-BH-3' AS candidate_code, 'Liloan' AS municipality_name, 'Magaupas' AS barangay_name, 10.2259086 AS latitude, 125.0804418 AS longitude, 10.50 AS candidate_depth_m, 5 AS candidate_layers, 'DATA CONSOLIDATION row 424: Liloan / Magaupas / BH-3' AS source_reference
    UNION ALL
    SELECT 'DC-LILOAN-MOLOPOLO-8303EB14-BH-1' AS candidate_code, 'Liloan' AS municipality_name, 'Molopolo' AS barangay_name, 10.1831578 AS latitude, 125.1348686 AS longitude, 10.50 AS candidate_depth_m, 7 AS candidate_layers, 'DATA CONSOLIDATION row 439: Liloan / Molopolo / BH-1' AS source_reference
    UNION ALL
    SELECT 'DC-LILOAN-MOLOPOLO-07E773B0-BH-2' AS candidate_code, 'Liloan' AS municipality_name, 'Molopolo' AS barangay_name, 10.1831578 AS latitude, 125.1348686 AS longitude, 10.50 AS candidate_depth_m, 7 AS candidate_layers, 'DATA CONSOLIDATION row 446: Liloan / Molopolo / BH-2' AS source_reference
    UNION ALL
    SELECT 'DC-MAASIN-CITY-MAMBAJAO-0B1F5423-BH-1' AS candidate_code, 'City of Maasin' AS municipality_name, 'Mambajao (Pob.)' AS barangay_name, 10.1318611 AS latitude, 124.8554444 AS longitude, 10.50 AS candidate_depth_m, 7 AS candidate_layers, 'DATA CONSOLIDATION row 542: Maasin City / Mambajao / BH-1' AS source_reference
    UNION ALL
    SELECT 'DC-MACROHON-RIZAL-EC4C9AB5-BH-1' AS candidate_code, 'Macrohon' AS municipality_name, 'Rizal' AS barangay_name, 10.0849830 AS latitude, 124.9338370 AS longitude, 5.75 AS candidate_depth_m, 3 AS candidate_layers, 'DATA CONSOLIDATION row 746: Macrohon / Rizal / BH-1' AS source_reference
    UNION ALL
    SELECT 'DC-MACROHON-RIZAL-59D9AAC8-BH-2' AS candidate_code, 'Macrohon' AS municipality_name, 'Rizal' AS barangay_name, 10.0851030 AS latitude, 124.9339210 AS longitude, 5.75 AS candidate_depth_m, 3 AS candidate_layers, 'DATA CONSOLIDATION row 750: Macrohon / Rizal / BH-2' AS source_reference
    UNION ALL
    SELECT 'DC-MACROHON-SAN-ISIDRO-2A6C7120-BH-1' AS candidate_code, 'Macrohon' AS municipality_name, 'San Isidro' AS barangay_name, 10.0500340 AS latitude, 124.9999250 AS longitude, 10.50 AS candidate_depth_m, 6 AS candidate_layers, 'DATA CONSOLIDATION row 755: Macrohon / San Isidro / BH-1' AS source_reference
    UNION ALL
    SELECT 'DC-MACROHON-SAN-ISIDRO-32392EE4-BH-2' AS candidate_code, 'Macrohon' AS municipality_name, 'San Isidro' AS barangay_name, 10.0500210 AS latitude, 124.9998640 AS longitude, 10.50 AS candidate_depth_m, 7 AS candidate_layers, 'DATA CONSOLIDATION row 761: Macrohon / San Isidro / BH-2' AS source_reference
    UNION ALL
    SELECT 'DC-MACROHON-SAN-JOAQUIN-9E0ACEB8-BH-1' AS candidate_code, 'Macrohon' AS municipality_name, 'San Joaquin' AS barangay_name, 10.0903150 AS latitude, 124.9205670 AS longitude, 10.50 AS candidate_depth_m, 7 AS candidate_layers, 'DATA CONSOLIDATION row 768: Macrohon / San Joaquin / BH-1' AS source_reference
    UNION ALL
    SELECT 'DC-MACROHON-SAN-JOAQUIN-8F333CBE-BH-2' AS candidate_code, 'Macrohon' AS municipality_name, 'San Joaquin' AS barangay_name, 10.0903860 AS latitude, 124.9206440 AS longitude, 10.50 AS candidate_depth_m, 7 AS candidate_layers, 'DATA CONSOLIDATION row 775: Macrohon / San Joaquin / BH-2' AS source_reference
    UNION ALL
    SELECT 'DC-MACROHON-SAN-ROQUE-710AE47B-BH-1' AS candidate_code, 'Macrohon' AS municipality_name, 'San Roque' AS barangay_name, 10.0326910 AS latitude, 125.0057990 AS longitude, 1.50 AS candidate_depth_m, 1 AS candidate_layers, 'DATA CONSOLIDATION row 782: Macrohon / San Roque / BH-1' AS source_reference
    UNION ALL
    SELECT 'DC-MACROHON-SAN-ROQUE-820B50B6-BH-2' AS candidate_code, 'Macrohon' AS municipality_name, 'San Roque' AS barangay_name, 10.0032600 AS latitude, 125.0058420 AS longitude, 1.50 AS candidate_depth_m, 1 AS candidate_layers, 'DATA CONSOLIDATION row 783: Macrohon / San Roque / BH-2' AS source_reference
    UNION ALL
    SELECT 'DC-MACROHON-SINDANGAN-8F9D92CC-BH-1' AS candidate_code, 'Macrohon' AS municipality_name, 'Sindangan' AS barangay_name, 10.1239710 AS latitude, 124.9361940 AS longitude, 9.00 AS candidate_depth_m, 3 AS candidate_layers, 'DATA CONSOLIDATION row 784: Macrohon / Sindangan / BH-1' AS source_reference
    UNION ALL
    SELECT 'DC-MACROHON-SINDANGAN-A8B7580F-BH-2' AS candidate_code, 'Macrohon' AS municipality_name, 'Sindangan' AS barangay_name, 10.1239350 AS latitude, 124.9361640 AS longitude, 9.00 AS candidate_depth_m, 3 AS candidate_layers, 'DATA CONSOLIDATION row 788: Macrohon / Sindangan / BH-2' AS source_reference
    UNION ALL
    SELECT 'DC-PADRE-BURGOS-SANTO-ROSARIO-AF48BD22-BH-1' AS candidate_code, 'Padre Burgos' AS municipality_name, 'Santo Rosario' AS barangay_name, 10.0875000 AS latitude, 125.0211111 AS longitude, 3.00 AS candidate_depth_m, 3 AS candidate_layers, 'DATA CONSOLIDATION row 942: Padre Burgos / Santo Rosario / BH-1' AS source_reference
    UNION ALL
    SELECT 'DC-PADRE-BURGOS-SANTO-ROSARIO-F9397107-BH-2' AS candidate_code, 'Padre Burgos' AS municipality_name, 'Santo Rosario' AS barangay_name, 10.0875000 AS latitude, 125.0211111 AS longitude, 3.00 AS candidate_depth_m, 3 AS candidate_layers, 'DATA CONSOLIDATION row 945: Padre Burgos / Santo Rosario / BH-2' AS source_reference
    UNION ALL
    SELECT 'DC-PADRE-BURGOS-SANTO-ROSARIO-1B404E5A-BH-3' AS candidate_code, 'Padre Burgos' AS municipality_name, 'Santo Rosario' AS barangay_name, 10.0875000 AS latitude, 125.0211111 AS longitude, 3.00 AS candidate_depth_m, 3 AS candidate_layers, 'DATA CONSOLIDATION row 948: Padre Burgos / Santo Rosario / BH-3' AS source_reference
    UNION ALL
    SELECT 'DC-SAINT-BERNARD-CATMON-E03BDC9E-BH-1' AS candidate_code, 'Saint Bernard' AS municipality_name, 'Catmon' AS barangay_name, 10.3516667 AS latitude, 125.1105556 AS longitude, 10.50 AS candidate_depth_m, 5 AS candidate_layers, 'DATA CONSOLIDATION row 1010: Saint Bernard / Catmon / BH-1' AS source_reference
    UNION ALL
    SELECT 'DC-SAINT-BERNARD-CATMON-DE561CD1-BH-2' AS candidate_code, 'Saint Bernard' AS municipality_name, 'Catmon' AS barangay_name, 10.3516667 AS latitude, 125.1105556 AS longitude, 10.50 AS candidate_depth_m, 5 AS candidate_layers, 'DATA CONSOLIDATION row 1017: Saint Bernard / Catmon / BH-2' AS source_reference
    UNION ALL
    SELECT 'DC-SAINT-BERNARD-CATMON-06773988-BH-3' AS candidate_code, 'Saint Bernard' AS municipality_name, 'Catmon' AS barangay_name, 10.3516667 AS latitude, 125.1108333 AS longitude, 10.50 AS candidate_depth_m, 5 AS candidate_layers, 'DATA CONSOLIDATION row 1024: Saint Bernard / Catmon / BH-3' AS source_reference
    UNION ALL
    SELECT 'DC-SAINT-BERNARD-HIMOS-ONAN-46B39948-BH-1' AS candidate_code, 'Saint Bernard' AS municipality_name, 'Himos-onan' AS barangay_name, 10.3573920 AS latitude, 125.1182810 AS longitude, 10.50 AS candidate_depth_m, 7 AS candidate_layers, 'DATA CONSOLIDATION row 1039: Saint Bernard / Himos-onan / BH-1' AS source_reference
    UNION ALL
    SELECT 'DC-SAINT-BERNARD-PANIAN-F3994F9F-BH-1' AS candidate_code, 'Saint Bernard' AS municipality_name, 'Panian' AS barangay_name, 10.2851150 AS latitude, 125.1200230 AS longitude, 3.00 AS candidate_depth_m, 3 AS candidate_layers, 'DATA CONSOLIDATION row 1063: Saint Bernard / Panian / BH-1' AS source_reference
    UNION ALL
    SELECT 'DC-SAINT-BERNARD-PANIAN-78F7DCF3-BH-2' AS candidate_code, 'Saint Bernard' AS municipality_name, 'Panian' AS barangay_name, 10.2850880 AS latitude, 125.1200800 AS longitude, 3.00 AS candidate_depth_m, 3 AS candidate_layers, 'DATA CONSOLIDATION row 1066: Saint Bernard / Panian / BH-2' AS source_reference
    UNION ALL
    SELECT 'DC-SAINT-BERNARD-PANIAN-B39C04DC-BH-3' AS candidate_code, 'Saint Bernard' AS municipality_name, 'Panian' AS barangay_name, 10.2850720 AS latitude, 125.1201220 AS longitude, 3.00 AS candidate_depth_m, 3 AS candidate_layers, 'DATA CONSOLIDATION row 1069: Saint Bernard / Panian / BH-3' AS source_reference
    UNION ALL
    SELECT 'DC-SAN-JUAN-SANTA-FILOMENA-E387EB8D-BH-1' AS candidate_code, 'San Juan' AS municipality_name, 'Santa Filomena' AS barangay_name, 10.2785410 AS latitude, 125.1788330 AS longitude, 3.00 AS candidate_depth_m, 3 AS candidate_layers, 'DATA CONSOLIDATION row 1139: San Juan / Santa Filomena / BH-1' AS source_reference
    UNION ALL
    SELECT 'DC-SAN-JUAN-SANTA-FILOMENA-0D3D1AFA-BH-2' AS candidate_code, 'San Juan' AS municipality_name, 'Santa Filomena' AS barangay_name, 10.2785180 AS latitude, 125.1788530 AS longitude, 3.00 AS candidate_depth_m, 3 AS candidate_layers, 'DATA CONSOLIDATION row 1142: San Juan / Santa Filomena / BH-2' AS source_reference
    UNION ALL
    SELECT 'DC-SAN-JUAN-SANTA-FILOMENA-755FB42B-BH-3' AS candidate_code, 'San Juan' AS municipality_name, 'Santa Filomena' AS barangay_name, 10.2785000 AS latitude, 125.1788730 AS longitude, 3.00 AS candidate_depth_m, 3 AS candidate_layers, 'DATA CONSOLIDATION row 1145: San Juan / Santa Filomena / BH-3' AS source_reference
    UNION ALL
    SELECT 'DC-SAN-JUAN-PONG-OY-60252AB6-BH-1' AS candidate_code, 'San Juan' AS municipality_name, 'Pong-oy' AS barangay_name, 10.2641667 AS latitude, 125.1719444 AS longitude, 1.50 AS candidate_depth_m, 1 AS candidate_layers, 'DATA CONSOLIDATION row 1150: San Juan / Pong-oy / BH-1' AS source_reference
    UNION ALL
    SELECT 'DC-SAN-RICARDO-BENIT-6BA339F6-BH-1' AS candidate_code, 'San Ricardo' AS municipality_name, 'Benit' AS barangay_name, 9.9199410 AS latitude, 125.2911980 AS longitude, 4.50 AS candidate_depth_m, 3 AS candidate_layers, 'DATA CONSOLIDATION row 1176: San Ricardo / Benit / BH-1' AS source_reference
    UNION ALL
    SELECT 'DC-SAN-RICARDO-BENIT-B4DEF491-BH-2' AS candidate_code, 'San Ricardo' AS municipality_name, 'Benit' AS barangay_name, 9.9199930 AS latitude, 125.2199540 AS longitude, 6.00 AS candidate_depth_m, 4 AS candidate_layers, 'DATA CONSOLIDATION row 1179: San Ricardo / Benit / BH-2' AS source_reference
    UNION ALL
    SELECT 'DC-SILAGO-MERCEDES-4BA4ADA6-BH-1' AS candidate_code, 'Silago' AS municipality_name, 'Mercedes' AS barangay_name, 10.4886111 AS latitude, 125.1833333 AS longitude, 1.50 AS candidate_depth_m, 1 AS candidate_layers, 'DATA CONSOLIDATION row 1230: Silago / Mercedes / BH-1' AS source_reference
    UNION ALL
    SELECT 'DC-SILAGO-MERCEDES-65F9CE76-BH-2' AS candidate_code, 'Silago' AS municipality_name, 'Mercedes' AS barangay_name, 10.4888889 AS latitude, 125.1830556 AS longitude, 1.50 AS candidate_depth_m, 1 AS candidate_layers, 'DATA CONSOLIDATION row 1231: Silago / Mercedes / BH-2' AS source_reference
    UNION ALL
    SELECT 'DC-SOGOD-KANANGKAAN-971E0C40-BH-1' AS candidate_code, 'Sogod' AS municipality_name, 'Kanangkaan' AS barangay_name, 10.4276344 AS latitude, 125.0189685 AS longitude, 3.00 AS candidate_depth_m, 2 AS candidate_layers, 'DATA CONSOLIDATION row 1265: Sogod / Kanangkaan / BH-1' AS source_reference
    UNION ALL
    SELECT 'DC-SOGOD-KANANGKAAN-789A7CD9-BH-2' AS candidate_code, 'Sogod' AS municipality_name, 'Kanangkaan' AS barangay_name, 10.4276344 AS latitude, 125.0189685 AS longitude, 3.00 AS candidate_depth_m, 2 AS candidate_layers, 'DATA CONSOLIDATION row 1267: Sogod / Kanangkaan / BH-2' AS source_reference
    UNION ALL
    SELECT 'DC-SOGOD-KANANGKAAN-1C78E59A-BH-1' AS candidate_code, 'Sogod' AS municipality_name, 'Kanangkaan' AS barangay_name, 10.4272222 AS latitude, 125.0188889 AS longitude, 3.00 AS candidate_depth_m, 3 AS candidate_layers, 'DATA CONSOLIDATION row 1269: Sogod / Kanangkaan / BH-1' AS source_reference
    UNION ALL
    SELECT 'DC-SOGOD-KANANGKAAN-C36A0864-BH-2' AS candidate_code, 'Sogod' AS municipality_name, 'Kanangkaan' AS barangay_name, 10.4272222 AS latitude, 125.0188889 AS longitude, 3.00 AS candidate_depth_m, 3 AS candidate_layers, 'DATA CONSOLIDATION row 1272: Sogod / Kanangkaan / BH-2' AS source_reference
    UNION ALL
    SELECT 'DC-SOGOD-KANANGKAAN-4899E483-BH-3' AS candidate_code, 'Sogod' AS municipality_name, 'Kanangkaan' AS barangay_name, 10.4272222 AS latitude, 125.0188889 AS longitude, 3.00 AS candidate_depth_m, 3 AS candidate_layers, 'DATA CONSOLIDATION row 1275: Sogod / Kanangkaan / BH-3' AS source_reference
    UNION ALL
    SELECT 'DC-SOGOD-CONCEPCION-9CF68308-BH-1' AS candidate_code, 'Sogod' AS municipality_name, 'Concepcion' AS barangay_name, 10.3889444 AS latitude, 124.9977222 AS longitude, 3.00 AS candidate_depth_m, 3 AS candidate_layers, 'DATA CONSOLIDATION row 1280: Sogod / Concepcion / BH-1' AS source_reference
    UNION ALL
    SELECT 'DC-SOGOD-CONCEPCION-CA7F6E95-BH-2' AS candidate_code, 'Sogod' AS municipality_name, 'Concepcion' AS barangay_name, 10.3890833 AS latitude, 124.9977222 AS longitude, 3.00 AS candidate_depth_m, 2 AS candidate_layers, 'DATA CONSOLIDATION row 1283: Sogod / Concepcion / BH-2' AS source_reference
    UNION ALL
    SELECT 'DC-SOGOD-CONCEPCION-5C7DAB9D-BH-3' AS candidate_code, 'Sogod' AS municipality_name, 'Concepcion' AS barangay_name, 10.3892222 AS latitude, 124.9976667 AS longitude, 3.00 AS candidate_depth_m, 3 AS candidate_layers, 'DATA CONSOLIDATION row 1286: Sogod / Concepcion / BH-3' AS source_reference
    UNION ALL
    SELECT 'DC-SOGOD-MAGATAS-B57202B1-BH-1' AS candidate_code, 'Sogod' AS municipality_name, 'Magatas' AS barangay_name, 10.4337380 AS latitude, 124.9989900 AS longitude, 8.55 AS candidate_depth_m, 1 AS candidate_layers, 'DATA CONSOLIDATION row 1293: Sogod / Magatas / BH-1' AS source_reference
    UNION ALL
    SELECT 'DC-SOGOD-MAGATAS-7E65315F-BH-2' AS candidate_code, 'Sogod' AS municipality_name, 'Magatas' AS barangay_name, 10.4337070 AS latitude, 124.9989890 AS longitude, 8.85 AS candidate_depth_m, 2 AS candidate_layers, 'DATA CONSOLIDATION row 1296: Sogod / Magatas / BH-2' AS source_reference
    UNION ALL
    SELECT 'DC-TOMAS-OPPUS-CABASCAN-D837328A-BH-1' AS candidate_code, 'Tomas Oppus' AS municipality_name, 'Cabascan' AS barangay_name, 10.3103286 AS latitude, 124.9626870 AS longitude, 7.50 AS candidate_depth_m, 5 AS candidate_layers, 'DATA CONSOLIDATION row 1370: Tomas Oppus / Cabascan / BH-1' AS source_reference
    UNION ALL
    SELECT 'DC-TOMAS-OPPUS-CABASCAN-608F7E5D-BH-2' AS candidate_code, 'Tomas Oppus' AS municipality_name, 'Cabascan' AS barangay_name, 10.3103286 AS latitude, 124.9626870 AS longitude, 7.50 AS candidate_depth_m, 5 AS candidate_layers, 'DATA CONSOLIDATION row 1375: Tomas Oppus / Cabascan / BH-2' AS source_reference
    UNION ALL
    SELECT 'DC-TOMAS-OPPUS-CARNAGA-DC9556EE-BH-1' AS candidate_code, 'Tomas Oppus' AS municipality_name, 'Carnaga' AS barangay_name, 10.2920258 AS latitude, 124.9377892 AS longitude, 3.00 AS candidate_depth_m, 2 AS candidate_layers, 'DATA CONSOLIDATION row 1383: Tomas Oppus / Carnaga / BH-1' AS source_reference
    UNION ALL
    SELECT 'DC-TOMAS-OPPUS-CARNAGA-2DD85786-BH-2' AS candidate_code, 'Tomas Oppus' AS municipality_name, 'Carnaga' AS barangay_name, 10.2920258 AS latitude, 124.9377892 AS longitude, 3.00 AS candidate_depth_m, 2 AS candidate_layers, 'DATA CONSOLIDATION row 1385: Tomas Oppus / Carnaga / BH-2' AS source_reference
    UNION ALL
    SELECT 'DC-TOMAS-OPPUS-CARNAGA-9358B5B8-BH-3' AS candidate_code, 'Tomas Oppus' AS municipality_name, 'Carnaga' AS barangay_name, 10.2920258 AS latitude, 124.9377892 AS longitude, 3.00 AS candidate_depth_m, 2 AS candidate_layers, 'DATA CONSOLIDATION row 1387: Tomas Oppus / Carnaga / BH-3' AS source_reference
    UNION ALL
    SELECT 'DC-TOMAS-OPPUS-MASLOG-D6E2F6E7-BH-1' AS candidate_code, 'Tomas Oppus' AS municipality_name, 'Maslog' AS barangay_name, 10.2786422 AS latitude, 124.9817968 AS longitude, 4.50 AS candidate_depth_m, 3 AS candidate_layers, 'DATA CONSOLIDATION row 1402: Tomas Oppus / Maslog / BH-1' AS source_reference
    UNION ALL
    SELECT 'DC-TOMAS-OPPUS-MASLOG-9C6D0EFC-BH-2' AS candidate_code, 'Tomas Oppus' AS municipality_name, 'Maslog' AS barangay_name, 10.2786422 AS latitude, 124.9817968 AS longitude, 4.50 AS candidate_depth_m, 3 AS candidate_layers, 'DATA CONSOLIDATION row 1405: Tomas Oppus / Maslog / BH-2' AS source_reference
    UNION ALL
    SELECT 'DC-TOMAS-OPPUS-RIZAL-B66E3D23-BH-1' AS candidate_code, 'Tomas Oppus' AS municipality_name, 'Rizal' AS barangay_name, 10.2733588 AS latitude, 124.9487677 AS longitude, 4.50 AS candidate_depth_m, 2 AS candidate_layers, 'DATA CONSOLIDATION row 1409: Tomas Oppus / Rizal / BH-1' AS source_reference
    UNION ALL
    SELECT 'DC-TOMAS-OPPUS-RIZAL-DCEBB329-BH-2' AS candidate_code, 'Tomas Oppus' AS municipality_name, 'Rizal' AS barangay_name, 10.2733588 AS latitude, 124.9487677 AS longitude, 4.50 AS candidate_depth_m, 3 AS candidate_layers, 'DATA CONSOLIDATION row 1412: Tomas Oppus / Rizal / BH-2' AS source_reference
), mapped AS (
    SELECT c.*,
           (SELECT MIN(m.municipality_id) FROM municipalities m
            WHERE CONVERT(m.municipality_name USING utf8mb4) COLLATE utf8mb4_unicode_ci = c.municipality_name COLLATE utf8mb4_unicode_ci) AS target_municipality_id,
           (SELECT MIN(br.barangay_id) FROM barangays br JOIN municipalities m ON m.municipality_id = br.municipality_id
            WHERE CONVERT(m.municipality_name USING utf8mb4) COLLATE utf8mb4_unicode_ci = c.municipality_name COLLATE utf8mb4_unicode_ci
              AND CONVERT(br.barangay_name USING utf8mb4) COLLATE utf8mb4_unicode_ci = c.barangay_name COLLATE utf8mb4_unicode_ci) AS target_barangay_id
    FROM candidates c
)
SELECT c.municipality_name, c.barangay_name, c.source_reference, c.candidate_code, c.candidate_layers,
       COUNT(bh.borehole_id) AS existing_identity_matches,
       GROUP_CONCAT(bh.borehole_code ORDER BY bh.borehole_code SEPARATOR ', ') AS matching_existing_codes,
       SUM(COALESCE(l.stored_layers, 0)) AS existing_layer_count,
       CASE
         WHEN COUNT(bh.borehole_id) > 1 THEN 'REVIEW: MULTIPLE EXISTING MATCHES'
         WHEN MAX(bh.borehole_id IS NOT NULL AND NOT (bh.borehole_depth_m <=> c.candidate_depth_m)) = 1
             THEN 'REVIEW: EXISTING DEPTH DIFFERS'
         WHEN COUNT(bh.borehole_id) = 1 AND SUM(COALESCE(l.stored_layers, 0)) <> c.candidate_layers
             THEN 'REVIEW: EXISTING LAYER COUNT DIFFERS'
         WHEN COUNT(bh.borehole_id) = 1 THEN 'EXISTING IDENTITY: WILL SKIP'
         WHEN c.target_barangay_id IS NULL THEN 'NEW CANDIDATE: DIRECTORY ENTRY REQUIRED'
         ELSE 'NEW CANDIDATE'
       END AS audit_status
FROM mapped c
LEFT JOIN boreholes bh ON CONVERT(bh.borehole_code USING utf8mb4) COLLATE utf8mb4_unicode_ci = c.candidate_code COLLATE utf8mb4_unicode_ci
    OR (bh.municipality_id = c.target_municipality_id AND bh.barangay_id = c.target_barangay_id
        AND bh.latitude = c.latitude AND bh.longitude = c.longitude
        AND RIGHT(UPPER(CONVERT(bh.borehole_code USING utf8mb4) COLLATE utf8mb4_unicode_ci), 4)
            = RIGHT(UPPER(c.candidate_code COLLATE utf8mb4_unicode_ci), 4))
LEFT JOIN (SELECT borehole_id, COUNT(*) AS stored_layers FROM soil_layers GROUP BY borehole_id) l ON l.borehole_id = bh.borehole_id
GROUP BY c.municipality_name, c.barangay_name, c.source_reference, c.candidate_code, c.candidate_layers,
         c.candidate_depth_m, c.target_barangay_id
ORDER BY audit_status, c.municipality_name, c.barangay_name, c.candidate_code;
