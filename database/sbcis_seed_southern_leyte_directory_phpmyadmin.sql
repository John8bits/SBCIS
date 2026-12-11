-- Southern Leyte SBCIS directory setup for the deployed database.
-- Reference: repository PSGC snapshot, 2026-09-12; PSA province code 0806400000.
-- 18 municipalities + City of Maasin, 500 barangays.
-- In phpMyAdmin select if0_42235161_sbcis and Import this entire file.
-- Preview produces counts without changing the permanent directory.
-- To add the missing entries, change the one setting below to 1 and import this file again.
-- Existing directory IDs are reused. New IDs are assigned by the database.
-- If an existing name does not resolve uniquely in the reference, review before committing.
SET @sbcis_seed_directory = 0;
SET NAMES utf8mb4;
DROP TEMPORARY TABLE IF EXISTS sbcis_psgc_barangays;
DROP TEMPORARY TABLE IF EXISTS sbcis_psgc_municipalities;
CREATE TEMPORARY TABLE sbcis_psgc_municipalities (
    psgc_code CHAR(9) PRIMARY KEY,
    municipality_name VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TEMPORARY TABLE sbcis_psgc_barangays (
    psgc_code CHAR(9) PRIMARY KEY,
    municipality_psgc CHAR(9) NOT NULL,
    barangay_name VARCHAR(100) NOT NULL,
    UNIQUE KEY uq_seed_psgc_parent_name (municipality_psgc, barangay_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO sbcis_psgc_municipalities VALUES
    ('086401000', 'Anahawan'),
    ('086402000', 'Bontoc'),
    ('086403000', 'Hinunangan'),
    ('086404000', 'Hinundayan'),
    ('086405000', 'Libagon'),
    ('086406000', 'Liloan'),
    ('086407000', 'City of Maasin'),
    ('086408000', 'Macrohon'),
    ('086409000', 'Malitbog'),
    ('086410000', 'Padre Burgos'),
    ('086411000', 'Pintuyan'),
    ('086412000', 'Saint Bernard'),
    ('086413000', 'San Francisco'),
    ('086414000', 'San Juan'),
    ('086415000', 'San Ricardo'),
    ('086416000', 'Silago'),
    ('086417000', 'Sogod'),
    ('086418000', 'Tomas Oppus'),
    ('086419000', 'Limasawa');
INSERT INTO sbcis_psgc_barangays VALUES
    ('086401001', '086401000', 'Amagusan'),
    ('086401002', '086401000', 'Calintaan'),
    ('086401003', '086401000', 'Canlabian'),
    ('086401004', '086401000', 'Capacuhan'),
    ('086401006', '086401000', 'Kagingkingan'),
    ('086401007', '086401000', 'Lewing'),
    ('086401008', '086401000', 'Lo-ok'),
    ('086401009', '086401000', 'Mahalo'),
    ('086401010', '086401000', 'Mainit'),
    ('086401011', '086401000', 'Manigawong'),
    ('086401012', '086401000', 'Poblacion'),
    ('086401013', '086401000', 'San Vicente'),
    ('086401014', '086401000', 'Tagup-on'),
    ('086401015', '086401000', 'Cogon'),
    ('086402001', '086402000', 'Banahao'),
    ('086402002', '086402000', 'Baugo'),
    ('086402003', '086402000', 'Beniton'),
    ('086402004', '086402000', 'Buenavista'),
    ('086402005', '086402000', 'Bunga'),
    ('086402006', '086402000', 'Casao'),
    ('086402007', '086402000', 'Catmon'),
    ('086402008', '086402000', 'Catoogan'),
    ('086402009', '086402000', 'Cawayanan'),
    ('086402010', '086402000', 'Dao'),
    ('086402011', '086402000', 'Divisoria'),
    ('086402012', '086402000', 'Esperanza'),
    ('086402013', '086402000', 'Guinsangaan'),
    ('086402014', '086402000', 'Hibagwan'),
    ('086402015', '086402000', 'Hilaan'),
    ('086402016', '086402000', 'Himakilo'),
    ('086402017', '086402000', 'Hitawos'),
    ('086402018', '086402000', 'Lanao'),
    ('086402019', '086402000', 'Lawgawan'),
    ('086402020', '086402000', 'Mahayahay'),
    ('086402021', '086402000', 'Malbago'),
    ('086402022', '086402000', 'Mauylab'),
    ('086402023', '086402000', 'Paku'),
    ('086402024', '086402000', 'Pamahawan'),
    ('086402025', '086402000', 'Pamigsian'),
    ('086402026', '086402000', 'Pangi'),
    ('086402027', '086402000', 'Poblacion'),
    ('086402028', '086402000', 'Sampongon'),
    ('086402029', '086402000', 'San Vicente'),
    ('086402030', '086402000', 'Santa Cruz'),
    ('086402031', '086402000', 'Taa'),
    ('086402032', '086402000', 'Talisay'),
    ('086402033', '086402000', 'Taytagan'),
    ('086402034', '086402000', 'Tuburan'),
    ('086402035', '086402000', 'Union'),
    ('086402036', '086402000', 'Olisihan'),
    ('086402037', '086402000', 'Anahao'),
    ('086402038', '086402000', 'Pong-on'),
    ('086402039', '086402000', 'San Ramon'),
    ('086402040', '086402000', 'Santo Niño'),
    ('086403001', '086403000', 'Ambacon'),
    ('086403002', '086403000', 'Badiangon'),
    ('086403003', '086403000', 'Bangcas A'),
    ('086403004', '086403000', 'Bangcas B'),
    ('086403005', '086403000', 'Biasong'),
    ('086403006', '086403000', 'Bugho'),
    ('086403007', '086403000', 'Calag-itan'),
    ('086403008', '086403000', 'Calayugan'),
    ('086403009', '086403000', 'Calinao'),
    ('086403010', '086403000', 'Canipaan'),
    ('086403011', '086403000', 'Catublian'),
    ('086403012', '086403000', 'Ilaya'),
    ('086403013', '086403000', 'Ingan'),
    ('086403014', '086403000', 'Labrador'),
    ('086403015', '086403000', 'Lumbog'),
    ('086403016', '086403000', 'Manalog'),
    ('086403017', '086403000', 'Manlico'),
    ('086403018', '086403000', 'Matin-ao'),
    ('086403019', '086403000', 'Nava'),
    ('086403020', '086403000', 'Nueva Esperanza'),
    ('086403021', '086403000', 'Otama'),
    ('086403022', '086403000', 'Palongpong'),
    ('086403023', '086403000', 'Panalaron'),
    ('086403024', '086403000', 'Patong'),
    ('086403025', '086403000', 'Poblacion'),
    ('086403026', '086403000', 'Pondol'),
    ('086403027', '086403000', 'Salog'),
    ('086403028', '086403000', 'Salvacion'),
    ('086403029', '086403000', 'San Pablo Island'),
    ('086403030', '086403000', 'San Pedro Island'),
    ('086403031', '086403000', 'Santo Niño I'),
    ('086403032', '086403000', 'Santo Niño II'),
    ('086403033', '086403000', 'Tahusan'),
    ('086403034', '086403000', 'Talisay'),
    ('086403035', '086403000', 'Tawog'),
    ('086403036', '086403000', 'Toptop'),
    ('086403037', '086403000', 'Tuburan'),
    ('086403038', '086403000', 'Union'),
    ('086403039', '086403000', 'Upper Bantawon'),
    ('086403040', '086403000', 'Libas'),
    ('086404001', '086404000', 'Amaga'),
    ('086404002', '086404000', 'Ambao'),
    ('086404003', '086404000', 'An-an'),
    ('086404004', '086404000', 'Baculod'),
    ('086404005', '086404000', 'Biasong'),
    ('086404006', '086404000', 'Bugho'),
    ('086404007', '086404000', 'Cabulisan'),
    ('086404008', '086404000', 'District I (Pob.)'),
    ('086404009', '086404000', 'District II (Pob.)'),
    ('086404010', '086404000', 'District III (Pob.)'),
    ('086404011', '086404000', 'Hubasan'),
    ('086404012', '086404000', 'Cat-iwing'),
    ('086404013', '086404000', 'Lungsodaan'),
    ('086404014', '086404000', 'Navalita'),
    ('086404015', '086404000', 'Plaridel'),
    ('086404016', '086404000', 'Sabang'),
    ('086404017', '086404000', 'Sagbok'),
    ('086405001', '086405000', 'Biasong'),
    ('086405002', '086405000', 'Bogasong'),
    ('086405003', '086405000', 'Cawayan'),
    ('086405004', '086405000', 'Gakat'),
    ('086405005', '086405000', 'Jubas (Pob.)'),
    ('086405006', '086405000', 'Magkasag'),
    ('086405007', '086405000', 'Mayuga'),
    ('086405008', '086405000', 'Nahaong'),
    ('086405009', '086405000', 'Nahulid'),
    ('086405010', '086405000', 'Otikon'),
    ('086405011', '086405000', 'Pangi'),
    ('086405012', '086405000', 'Punta'),
    ('086405013', '086405000', 'Talisay (Pob.)'),
    ('086405014', '086405000', 'Tigbao'),
    ('086406001', '086406000', 'Amaga'),
    ('086406002', '086406000', 'Anilao'),
    ('086406003', '086406000', 'Bahay'),
    ('086406004', '086406000', 'Cagbungalon'),
    ('086406005', '086406000', 'Calian'),
    ('086406006', '086406000', 'Caligangan'),
    ('086406007', '086406000', 'Candayuman'),
    ('086406008', '086406000', 'Estela'),
    ('086406009', '086406000', 'Gud-an'),
    ('086406010', '086406000', 'Guintoylan'),
    ('086406011', '086406000', 'Himayangan'),
    ('086406012', '086406000', 'Ilag'),
    ('086406013', '086406000', 'Magaupas'),
    ('086406014', '086406000', 'Malangsa'),
    ('086406015', '086406000', 'Pres. Quezon'),
    ('086406016', '086406000', 'Molopolo'),
    ('086406017', '086406000', 'Pandan'),
    ('086406018', '086406000', 'Poblacion'),
    ('086406019', '086406000', 'President Roxas'),
    ('086406020', '086406000', 'San Isidro'),
    ('086406021', '086406000', 'San Roque'),
    ('086406022', '086406000', 'Tabugon'),
    ('086406023', '086406000', 'Catig'),
    ('086406024', '086406000', 'Fatima'),
    ('086407001', '086407000', 'Abgao (Pob.)'),
    ('086407002', '086407000', 'Asuncion'),
    ('086407003', '086407000', 'Bactul II'),
    ('086407004', '086407000', 'Bactul I'),
    ('086407005', '086407000', 'Badiang'),
    ('086407006', '086407000', 'Bagtican'),
    ('086407007', '086407000', 'Basak'),
    ('086407008', '086407000', 'Bato II'),
    ('086407009', '086407000', 'Bato I'),
    ('086407010', '086407000', 'Batuan'),
    ('086407011', '086407000', 'Baugo'),
    ('086407012', '086407000', 'Bilibol'),
    ('086407013', '086407000', 'Bogo'),
    ('086407014', '086407000', 'Cabadiangan'),
    ('086407015', '086407000', 'Cabulihan'),
    ('086407016', '086407000', 'Cagnituan'),
    ('086407017', '086407000', 'Cambooc'),
    ('086407018', '086407000', 'Cansirong'),
    ('086407019', '086407000', 'Canturing'),
    ('086407020', '086407000', 'Canyuom'),
    ('086407021', '086407000', 'Dongon'),
    ('086407022', '086407000', 'Gawisan'),
    ('086407023', '086407000', 'Guadalupe'),
    ('086407024', '086407000', 'Hanginan'),
    ('086407025', '086407000', 'Hantag'),
    ('086407026', '086407000', 'Hinapu Daku'),
    ('086407027', '086407000', 'Hinapu Gamay'),
    ('086407028', '086407000', 'Ibarra'),
    ('086407029', '086407000', 'Isagani'),
    ('086407030', '086407000', 'Laboon'),
    ('086407031', '086407000', 'Lanao'),
    ('086407032', '086407000', 'Libhu'),
    ('086407033', '086407000', 'Lonoy'),
    ('086407034', '086407000', 'Lunas'),
    ('086407035', '086407000', 'Mahayahay'),
    ('086407036', '086407000', 'Malapoc Norte'),
    ('086407037', '086407000', 'Malapoc Sur'),
    ('086407038', '086407000', 'Mambajao (Pob.)'),
    ('086407039', '086407000', 'Manhilo'),
    ('086407040', '086407000', 'Mantahan (Pob.)'),
    ('086407041', '086407000', 'Maria Clara'),
    ('086407042', '086407000', 'Matin-ao'),
    ('086407043', '086407000', 'Nasaug'),
    ('086407044', '086407000', 'Nati'),
    ('086407045', '086407000', 'Nonok Norte'),
    ('086407046', '086407000', 'Nonok Sur'),
    ('086407047', '086407000', 'Panan-awan'),
    ('086407048', '086407000', 'Pansaan'),
    ('086407049', '086407000', 'Pinascohan'),
    ('086407050', '086407000', 'Rizal'),
    ('086407051', '086407000', 'San Isidro'),
    ('086407052', '086407000', 'San Jose'),
    ('086407053', '086407000', 'San Rafael'),
    ('086407054', '086407000', 'Santa Cruz'),
    ('086407055', '086407000', 'Santa Rosa'),
    ('086407056', '086407000', 'Santo Niño'),
    ('086407057', '086407000', 'Santo Rosario'),
    ('086407058', '086407000', 'Soro-soro'),
    ('086407059', '086407000', 'Tagnipa (Pob.)'),
    ('086407060', '086407000', 'Tam-is'),
    ('086407061', '086407000', 'Tawid'),
    ('086407062', '086407000', 'Tigbawan'),
    ('086407063', '086407000', 'Tomoy-tomoy'),
    ('086407064', '086407000', 'Tunga-tunga (Pob.)'),
    ('086407065', '086407000', 'Acasia'),
    ('086407066', '086407000', 'Combado'),
    ('086407067', '086407000', 'Libertad'),
    ('086407068', '086407000', 'Lib-og'),
    ('086407069', '086407000', 'Pasay'),
    ('086407070', '086407000', 'San Agustin'),
    ('086408001', '086408000', 'Aguinaldo'),
    ('086408002', '086408000', 'Amparo'),
    ('086408003', '086408000', 'Buscayan'),
    ('086408004', '086408000', 'Cambaro'),
    ('086408005', '086408000', 'Canlusay'),
    ('086408006', '086408000', 'Flordeliz'),
    ('086408007', '086408000', 'Ichon'),
    ('086408008', '086408000', 'Ilihan'),
    ('086408009', '086408000', 'Laray'),
    ('086408010', '086408000', 'Lower Villa Jacinta'),
    ('086408011', '086408000', 'Mabini'),
    ('086408012', '086408000', 'Mohon'),
    ('086408013', '086408000', 'Molopolo'),
    ('086408015', '086408000', 'Rizal'),
    ('086408016', '086408000', 'Salvador'),
    ('086408017', '086408000', 'San Isidro'),
    ('086408018', '086408000', 'San Joaquin'),
    ('086408019', '086408000', 'San Roque'),
    ('086408021', '086408000', 'Sindangan'),
    ('086408022', '086408000', 'Upper Villa Jacinta'),
    ('086408023', '086408000', 'Asuncion'),
    ('086408024', '086408000', 'Bagong Silang'),
    ('086408025', '086408000', 'Danao'),
    ('086408026', '086408000', 'Guadalupe'),
    ('086408027', '086408000', 'San Vicente Poblacion'),
    ('086408028', '086408000', 'Santo Niño'),
    ('086408029', '086408000', 'San Vicente'),
    ('086408030', '086408000', 'Santa Cruz (Pob.)'),
    ('086408031', '086408000', 'Santo Rosario (Pob.)'),
    ('086408032', '086408000', 'Upper Ichon'),
    ('086409001', '086409000', 'Abgao'),
    ('086409002', '086409000', 'Aurora'),
    ('086409003', '086409000', 'Benit'),
    ('086409004', '086409000', 'Caaga'),
    ('086409005', '086409000', 'Cabul-anonan (Pob.)'),
    ('086409006', '086409000', 'Cadaruhan'),
    ('086409007', '086409000', 'Candatag'),
    ('086409008', '086409000', 'Cantamuac'),
    ('086409009', '086409000', 'Caraatan'),
    ('086409010', '086409000', 'Concepcion'),
    ('086409011', '086409000', 'Guinabonan'),
    ('086409012', '086409000', 'Iba'),
    ('086409013', '086409000', 'Lambonao'),
    ('086409014', '086409000', 'Maningning'),
    ('086409015', '086409000', 'Maujo'),
    ('086409016', '086409000', 'Pasil (Pob.)'),
    ('086409017', '086409000', 'Sabang'),
    ('086409018', '086409000', 'San Antonio (Pob.)'),
    ('086409019', '086409000', 'San Jose'),
    ('086409020', '086409000', 'San Roque'),
    ('086409021', '086409000', 'San Vicente'),
    ('086409022', '086409000', 'Sangahon'),
    ('086409023', '086409000', 'Santa Cruz'),
    ('086409024', '086409000', 'Taliwa (Pob.)'),
    ('086409025', '086409000', 'Tigbawan I'),
    ('086409026', '086409000', 'Tigbawan II'),
    ('086409028', '086409000', 'Timba'),
    ('086409029', '086409000', 'Asuncion'),
    ('086409030', '086409000', 'Cadaruhan Sur'),
    ('086409031', '086409000', 'Fatima'),
    ('086409032', '086409000', 'Juangon'),
    ('086409033', '086409000', 'Kauswagan'),
    ('086409034', '086409000', 'Mahayahay'),
    ('086409035', '086409000', 'New Katipunan'),
    ('086409036', '086409000', 'Pancil'),
    ('086409037', '086409000', 'San Isidro'),
    ('086409038', '086409000', 'Santo Niño'),
    ('086410001', '086410000', 'Buenavista'),
    ('086410002', '086410000', 'Bunga'),
    ('086410003', '086410000', 'Laca'),
    ('086410005', '086410000', 'Lungsodaan'),
    ('086410007', '086410000', 'Poblacion'),
    ('086410010', '086410000', 'San Juan'),
    ('086410011', '086410000', 'Santa Sofia'),
    ('086410012', '086410000', 'Santo Rosario'),
    ('086410014', '086410000', 'Cantutang'),
    ('086410015', '086410000', 'Dinahugan'),
    ('086410016', '086410000', 'Tangkaan'),
    ('086411001', '086411000', 'Badiang'),
    ('086411002', '086411000', 'Balongbalong'),
    ('086411003', '086411000', 'Buenavista'),
    ('086411004', '086411000', 'Bulawan'),
    ('086411005', '086411000', 'Canlawis'),
    ('086411006', '086411000', 'Catbawan'),
    ('086411007', '086411000', 'Caubang'),
    ('086411008', '086411000', 'Cogon'),
    ('086411009', '086411000', 'Dan-an'),
    ('086411011', '086411000', 'Lobo'),
    ('086411012', '086411000', 'Mainit'),
    ('086411013', '086411000', 'Manglit'),
    ('086411014', '086411000', 'Nueva Estrella Sur'),
    ('086411015', '086411000', 'Poblacion Ibabao'),
    ('086411016', '086411000', 'Poblacion Ubos'),
    ('086411017', '086411000', 'Ponod'),
    ('086411019', '086411000', 'Son-ok I'),
    ('086411020', '086411000', 'Tautag'),
    ('086411021', '086411000', 'Nueva Estrella Norte'),
    ('086411023', '086411000', 'Pociano D. Equipilag'),
    ('086411024', '086411000', 'San Roque'),
    ('086411025', '086411000', 'Santa Cruz'),
    ('086411026', '086411000', 'Son-ok II'),
    ('086412001', '086412000', 'Atuyan'),
    ('086412002', '086412000', 'Ayahag'),
    ('086412003', '086412000', 'Bantawon'),
    ('086412004', '086412000', 'Bolodbolod'),
    ('086412005', '086412000', 'Nueva Esperanza'),
    ('086412006', '086412000', 'Cabagawan'),
    ('086412007', '086412000', 'Carnaga'),
    ('086412008', '086412000', 'Catmon'),
    ('086412009', '086412000', 'Guinsaugon'),
    ('086412010', '086412000', 'Himatagon (Pob.)'),
    ('086412011', '086412000', 'Himbangan'),
    ('086412012', '086412000', 'Himos-onan'),
    ('086412013', '086412000', 'Hindag-an'),
    ('086412014', '086412000', 'Kauswagan'),
    ('086412015', '086412000', 'Libas'),
    ('086412016', '086412000', 'Lipanto'),
    ('086412017', '086412000', 'Magatas'),
    ('086412018', '086412000', 'Magbagacay'),
    ('086412019', '086412000', 'Mahayag'),
    ('086412020', '086412000', 'Mahayahay'),
    ('086412021', '086412000', 'Malibago'),
    ('086412022', '086412000', 'Malinao'),
    ('086412023', '086412000', 'Panian'),
    ('086412024', '086412000', 'San Isidro'),
    ('086412025', '086412000', 'Santa Cruz'),
    ('086412026', '086412000', 'Sug-angon'),
    ('086412027', '086412000', 'Tabontabon'),
    ('086412028', '086412000', 'Tambis I'),
    ('086412029', '086412000', 'Tambis II'),
    ('086412030', '086412000', 'Hinabian'),
    ('086413001', '086413000', 'Anislagon'),
    ('086413002', '086413000', 'Bongbong'),
    ('086413003', '086413000', 'Central (Pob.)'),
    ('086413004', '086413000', 'Dakit (Pob.)'),
    ('086413005', '086413000', 'Habay'),
    ('086413006', '086413000', 'Marayag'),
    ('086413007', '086413000', 'Napantao'),
    ('086413008', '086413000', 'Pinamudlan'),
    ('086413009', '086413000', 'Santa Paz Norte'),
    ('086413010', '086413000', 'Santa Paz Sur'),
    ('086413011', '086413000', 'Sudmon'),
    ('086413012', '086413000', 'Tinaan'),
    ('086413013', '086413000', 'Tuno'),
    ('086413014', '086413000', 'Ubos (Pob.)'),
    ('086413015', '086413000', 'Bongawisan'),
    ('086413016', '086413000', 'Causi'),
    ('086413017', '086413000', 'Gabi'),
    ('086413018', '086413000', 'Cahayag'),
    ('086413019', '086413000', 'Malico'),
    ('086413020', '086413000', 'Pasanon'),
    ('086413021', '086413000', 'Punta'),
    ('086413022', '086413000', 'Santa Cruz'),
    ('086414001', '086414000', 'Agay-ay'),
    ('086414002', '086414000', 'Basak'),
    ('086414003', '086414000', 'Bobon A'),
    ('086414004', '086414000', 'Dayanog'),
    ('086414005', '086414000', 'Santa Filomena'),
    ('086414006', '086414000', 'Garrido'),
    ('086414007', '086414000', 'Minoyho'),
    ('086414008', '086414000', 'Pong-oy'),
    ('086414009', '086414000', 'San Jose (Pob.)'),
    ('086414010', '086414000', 'San Vicente'),
    ('086414011', '086414000', 'Santa Cruz (Pob.)'),
    ('086414012', '086414000', 'Santo Niño (Pob.)'),
    ('086414013', '086414000', 'Somoje'),
    ('086414014', '086414000', 'Sua'),
    ('086414015', '086414000', 'Timba'),
    ('086414016', '086414000', 'Osao'),
    ('086414017', '086414000', 'San Roque'),
    ('086414018', '086414000', 'Bobon B'),
    ('086415001', '086415000', 'Benit'),
    ('086415002', '086415000', 'Bitoon'),
    ('086415003', '086415000', 'Cabutan'),
    ('086415004', '086415000', 'Camang'),
    ('086415005', '086415000', 'Esperanza'),
    ('086415007', '086415000', 'Pinut-an'),
    ('086415008', '086415000', 'Poblacion'),
    ('086415009', '086415000', 'San Antonio'),
    ('086415010', '086415000', 'San Ramon'),
    ('086415011', '086415000', 'Saub'),
    ('086415012', '086415000', 'Timba'),
    ('086415013', '086415000', 'Esperanza Dos'),
    ('086415014', '086415000', 'Kinachawa'),
    ('086415015', '086415000', 'Inolinan'),
    ('086415016', '086415000', 'Looc'),
    ('086416002', '086416000', 'Balagawan'),
    ('086416003', '086416000', 'Catmon'),
    ('086416004', '086416000', 'Pob. District I'),
    ('086416005', '086416000', 'Pob. District II'),
    ('086416006', '086416000', 'Hingatungan'),
    ('086416007', '086416000', 'Katipunan'),
    ('086416008', '086416000', 'Laguma'),
    ('086416009', '086416000', 'Mercedes'),
    ('086416010', '086416000', 'Puntana'),
    ('086416011', '086416000', 'Salvacion'),
    ('086416012', '086416000', 'Sap-ang'),
    ('086416013', '086416000', 'Sudmon'),
    ('086416014', '086416000', 'Tuba-on'),
    ('086416015', '086416000', 'Tubod'),
    ('086416016', '086416000', 'Imelda'),
    ('086417001', '086417000', 'Benit'),
    ('086417002', '086417000', 'Buac Daku'),
    ('086417003', '086417000', 'Buac Gamay'),
    ('086417004', '086417000', 'Cabadbaran'),
    ('086417005', '086417000', 'Concepcion'),
    ('086417006', '086417000', 'Consolacion'),
    ('086417007', '086417000', 'Dagsa'),
    ('086417008', '086417000', 'Hibod-hibod'),
    ('086417009', '086417000', 'Hindangan'),
    ('086417010', '086417000', 'Hipantag'),
    ('086417011', '086417000', 'Javier'),
    ('086417012', '086417000', 'Kahupian'),
    ('086417013', '086417000', 'Kanangkaan'),
    ('086417014', '086417000', 'Kauswagan'),
    ('086417015', '086417000', 'La Purisima Concepcion'),
    ('086417016', '086417000', 'Libas'),
    ('086417017', '086417000', 'Lum-an'),
    ('086417018', '086417000', 'Mabicay'),
    ('086417019', '086417000', 'Mac'),
    ('086417020', '086417000', 'Magatas'),
    ('086417021', '086417000', 'Mahayahay'),
    ('086417022', '086417000', 'Malinao'),
    ('086417023', '086417000', 'Maria Plana'),
    ('086417024', '086417000', 'Milagroso'),
    ('086417025', '086417000', 'Pancho Villa'),
    ('086417026', '086417000', 'Pandan'),
    ('086417027', '086417000', 'Zone I (Pob.)'),
    ('086417028', '086417000', 'Zone II (Pob.)'),
    ('086417029', '086417000', 'Zone III (Pob.)'),
    ('086417030', '086417000', 'Zone IV (Pob.)'),
    ('086417031', '086417000', 'Zone V (Pob.)'),
    ('086417032', '086417000', 'Rizal'),
    ('086417033', '086417000', 'Salvacion'),
    ('086417034', '086417000', 'San Francisco Mabuhay'),
    ('086417035', '086417000', 'San Isidro'),
    ('086417036', '086417000', 'San Jose'),
    ('086417037', '086417000', 'San Juan'),
    ('086417038', '086417000', 'San Miguel'),
    ('086417039', '086417000', 'San Pedro'),
    ('086417040', '086417000', 'San Roque'),
    ('086417041', '086417000', 'San Vicente'),
    ('086417042', '086417000', 'Santa Maria'),
    ('086417043', '086417000', 'Suba'),
    ('086417044', '086417000', 'Tampoong'),
    ('086417045', '086417000', 'Olisihan'),
    ('086418001', '086418000', 'Anahawan'),
    ('086418002', '086418000', 'Banday (Pob.)'),
    ('086418003', '086418000', 'Bogo (Pob.)'),
    ('086418004', '086418000', 'Cabascan'),
    ('086418005', '086418000', 'Camansi'),
    ('086418006', '086418000', 'Cambite (Pob.)'),
    ('086418007', '086418000', 'Canlupao'),
    ('086418008', '086418000', 'Carnaga'),
    ('086418009', '086418000', 'Cawayan'),
    ('086418010', '086418000', 'Hinagtikan'),
    ('086418011', '086418000', 'Hinapo'),
    ('086418012', '086418000', 'Hugpa'),
    ('086418013', '086418000', 'Iniguihan Pob.'),
    ('086418014', '086418000', 'Looc'),
    ('086418015', '086418000', 'Maanyag'),
    ('086418016', '086418000', 'Maslog'),
    ('086418017', '086418000', 'Ponong'),
    ('086418018', '086418000', 'Rizal'),
    ('086418019', '086418000', 'San Isidro'),
    ('086418020', '086418000', 'San Miguel'),
    ('086418021', '086418000', 'Tinago'),
    ('086418022', '086418000', 'Biasong'),
    ('086418023', '086418000', 'Higosoan'),
    ('086418024', '086418000', 'Mag-ata'),
    ('086418025', '086418000', 'San Antonio'),
    ('086418026', '086418000', 'San Roque'),
    ('086418027', '086418000', 'Luan'),
    ('086418028', '086418000', 'Mapgap'),
    ('086418029', '086418000', 'San Agustin'),
    ('086419001', '086419000', 'Cabulihan'),
    ('086419002', '086419000', 'Lugsongan'),
    ('086419003', '086419000', 'Magallanes'),
    ('086419004', '086419000', 'San Agustin'),
    ('086419005', '086419000', 'San Bernardo'),
    ('086419006', '086419000', 'Triana');

DROP PROCEDURE IF EXISTS sbcis_seed_southern_leyte_directory;
DELIMITER $$
CREATE PROCEDURE sbcis_seed_southern_leyte_directory()
seed_directory: BEGIN
    DECLARE v_missing_municipalities INT DEFAULT 0;
    DECLARE v_missing_barangays INT DEFAULT 0;
    DECLARE v_added_municipalities INT DEFAULT 0;
    DECLARE v_added_barangays INT DEFAULT 0;
    DECLARE v_unknown_municipalities INT DEFAULT 0;
    DECLARE v_unknown_barangays INT DEFAULT 0;
    DECLARE v_state CHAR(5);
    DECLARE v_message TEXT;
    DECLARE EXIT HANDLER FOR SQLEXCEPTION, SQLWARNING
    BEGIN
        GET DIAGNOSTICS CONDITION 1 v_state = RETURNED_SQLSTATE, v_message = MESSAGE_TEXT;
        ROLLBACK;
        SELECT 'BLOCKED / ROLLED BACK' AS directory_status, v_state AS sql_state, v_message AS detail;
    END;

    IF NOT (BINARY DATABASE() <=> BINARY 'if0_42235161_sbcis') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Select if0_42235161_sbcis.';
    END IF;
    IF @sbcis_seed_directory IS NULL OR @sbcis_seed_directory NOT IN (0,1) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Directory mode must be 0 or 1.';
    END IF;
    IF (SELECT COUNT(*) FROM sbcis_psgc_municipalities) <> 19
       OR (SELECT COUNT(*) FROM sbcis_psgc_barangays) <> 500 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'The Southern Leyte PSGC manifest is incomplete.';
    END IF;
    IF EXISTS (SELECT 1 FROM sbcis_psgc_barangays b LEFT JOIN sbcis_psgc_municipalities m
               ON m.psgc_code=b.municipality_psgc WHERE m.psgc_code IS NULL) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'The PSGC manifest contains an unresolved parent.';
    END IF;
    SET TRANSACTION ISOLATION LEVEL SERIALIZABLE;
    START TRANSACTION;
    IF @@foreign_key_checks <> 1 OR
        (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE()
         AND TABLE_NAME IN ('municipalities','barangays') AND ENGINE='InnoDB') <> 2 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Expected transactional directory tables and enabled foreign key checks.';
    END IF;

    SELECT COUNT(*) INTO v_unknown_municipalities
    FROM municipalities m LEFT JOIN sbcis_psgc_municipalities d
        ON CONVERT(TRIM(m.municipality_name) USING utf8mb4) COLLATE utf8mb4_unicode_ci=d.municipality_name
    WHERE d.psgc_code IS NULL;
    SELECT COUNT(*) INTO v_unknown_barangays
    FROM barangays b LEFT JOIN municipalities m ON m.municipality_id=b.municipality_id
    LEFT JOIN sbcis_psgc_municipalities d
        ON CONVERT(TRIM(m.municipality_name) USING utf8mb4) COLLATE utf8mb4_unicode_ci=d.municipality_name
    LEFT JOIN sbcis_psgc_barangays r ON r.municipality_psgc=d.psgc_code
        AND CONVERT(TRIM(b.barangay_name) USING utf8mb4) COLLATE utf8mb4_unicode_ci=r.barangay_name
    WHERE r.psgc_code IS NULL;
    IF v_unknown_municipalities > 0 OR v_unknown_barangays > 0 THEN
        SELECT 'MUNICIPALITY OR CITY' AS kind, m.municipality_id AS existing_id,
               m.municipality_name, NULL AS barangay_name
        FROM municipalities m LEFT JOIN sbcis_psgc_municipalities d
            ON CONVERT(TRIM(m.municipality_name) USING utf8mb4) COLLATE utf8mb4_unicode_ci=d.municipality_name
        WHERE d.psgc_code IS NULL;
        SELECT 'BARANGAY' AS kind, b.barangay_id AS existing_id, m.municipality_name, b.barangay_name
        FROM barangays b LEFT JOIN municipalities m ON m.municipality_id=b.municipality_id
        LEFT JOIN sbcis_psgc_municipalities d
            ON CONVERT(TRIM(m.municipality_name) USING utf8mb4) COLLATE utf8mb4_unicode_ci=d.municipality_name
        LEFT JOIN sbcis_psgc_barangays r ON r.municipality_psgc=d.psgc_code
            AND CONVERT(TRIM(b.barangay_name) USING utf8mb4) COLLATE utf8mb4_unicode_ci=r.barangay_name
        WHERE r.psgc_code IS NULL;
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Review the existing names without a PSGC match before seeding.';
    END IF;
    IF EXISTS (
        SELECT 1 FROM municipalities m
        GROUP BY CONVERT(TRIM(m.municipality_name) USING utf8mb4) COLLATE utf8mb4_unicode_ci HAVING COUNT(*) > 1
    ) OR EXISTS (
        SELECT 1 FROM barangays b GROUP BY b.municipality_id,
        CONVERT(TRIM(b.barangay_name) USING utf8mb4) COLLATE utf8mb4_unicode_ci HAVING COUNT(*) > 1
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Existing duplicate or ambiguous directory names require review.';
    END IF;

    SELECT COUNT(*) INTO v_missing_municipalities FROM sbcis_psgc_municipalities d
    WHERE NOT EXISTS (SELECT 1 FROM municipalities m
        WHERE CONVERT(TRIM(m.municipality_name) USING utf8mb4) COLLATE utf8mb4_unicode_ci=d.municipality_name);
    SELECT COUNT(*) INTO v_missing_barangays FROM sbcis_psgc_barangays r
    JOIN sbcis_psgc_municipalities d ON d.psgc_code=r.municipality_psgc
    WHERE NOT EXISTS (
        SELECT 1 FROM barangays b JOIN municipalities m ON m.municipality_id=b.municipality_id
        WHERE CONVERT(TRIM(m.municipality_name) USING utf8mb4) COLLATE utf8mb4_unicode_ci=d.municipality_name
          AND CONVERT(TRIM(b.barangay_name) USING utf8mb4) COLLATE utf8mb4_unicode_ci=r.barangay_name
    );
    IF @sbcis_seed_directory=0 THEN
        ROLLBACK;
        SELECT 'DIRECTORY PREVIEW' AS directory_status,
               v_missing_municipalities AS missing_municipalities_and_cities,
               v_missing_barangays AS missing_barangays, 19 AS expected_municipalities_and_cities, 500 AS expected_barangays;
        LEAVE seed_directory;
    END IF;

    INSERT INTO municipalities (municipality_name)
    SELECT d.municipality_name FROM sbcis_psgc_municipalities d
    WHERE NOT EXISTS (SELECT 1 FROM municipalities m
        WHERE CONVERT(TRIM(m.municipality_name) USING utf8mb4) COLLATE utf8mb4_unicode_ci=d.municipality_name)
    ORDER BY d.psgc_code;
    SET v_added_municipalities=ROW_COUNT();

    INSERT INTO barangays (municipality_id,barangay_name)
    SELECT m.municipality_id,r.barangay_name FROM sbcis_psgc_barangays r
    JOIN sbcis_psgc_municipalities d ON d.psgc_code=r.municipality_psgc
    JOIN municipalities m ON CONVERT(TRIM(m.municipality_name) USING utf8mb4) COLLATE utf8mb4_unicode_ci=d.municipality_name
    WHERE NOT EXISTS (SELECT 1 FROM barangays b WHERE b.municipality_id=m.municipality_id
        AND CONVERT(TRIM(b.barangay_name) USING utf8mb4) COLLATE utf8mb4_unicode_ci=r.barangay_name)
    ORDER BY r.psgc_code;
    SET v_added_barangays=ROW_COUNT();
    IF v_added_municipalities<>v_missing_municipalities OR v_added_barangays<>v_missing_barangays
       OR (SELECT COUNT(*) FROM municipalities)<>19 OR (SELECT COUNT(*) FROM barangays)<>500 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Directory totals changed; all new entries rolled back.';
    END IF;
    COMMIT;
    SELECT 'DIRECTORY COMMITTED' AS directory_status, v_added_municipalities AS added_municipalities_and_cities,
           v_added_barangays AS added_barangays, 19 AS total_municipalities_and_cities, 500 AS total_barangays;
END$$
DELIMITER ;
CALL sbcis_seed_southern_leyte_directory();
DROP PROCEDURE sbcis_seed_southern_leyte_directory;
DROP TEMPORARY TABLE sbcis_psgc_barangays, sbcis_psgc_municipalities;
