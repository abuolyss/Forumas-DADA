-- DADA forumo duomenų bazė
-- Struktūra atitinka ataskaitos duomenų bazės schemą (4.2 pav.); lentelių ir stulpelių pavadinimai – kaip schemoje.
-- Nukrypimai nuo schemos (pažymėti komentarais): ilgi tekstai – TEXT vietoj varchar(255); Nuotrauka pirminis raktas – id_Nuotrauka;
-- Patiktukas.fk_Komentarasid_Komentaras leidžia NULL.
-- Importavimas: phpMyAdmin → Import → šis failas. SVARBU: importuojant iš naujo visi esami duomenys ištrinami.
-- Visų testinių naudotojų slaptažodis: slaptazodis123

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP DATABASE IF EXISTS `dada`;
CREATE DATABASE `dada` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `dada`;

CREATE TABLE `Naudotojas` (
    `Slapyvardis` VARCHAR(255) NOT NULL,
    `Administratorius` BOOLEAN NOT NULL DEFAULT FALSE,
    `Paskyros_slaptazodis` VARCHAR(255) NOT NULL,
    `El. pastas` VARCHAR(255) NOT NULL,
    `Prisiregistravimo_data` DATE NOT NULL,
    `Paskutinio_prisijungimo_data` DATE NOT NULL,
    `id_Naudotojas` INT NOT NULL AUTO_INCREMENT,
    PRIMARY KEY (`id_Naudotojas`),
    UNIQUE KEY `uq_Naudotojas_Slapyvardis` (`Slapyvardis`),
    UNIQUE KEY `uq_Naudotojas_El_pastas` (`El. pastas`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `Naudotojas-naudotojas` (
    `fk_Naudotojasid_Naudotojas` INT NOT NULL,
    `fk_Naudotojasid_Naudotojas1` INT NOT NULL,
    PRIMARY KEY (`fk_Naudotojasid_Naudotojas`, `fk_Naudotojasid_Naudotojas1`),
    CONSTRAINT `Draugauja` FOREIGN KEY (`fk_Naudotojasid_Naudotojas`) REFERENCES `Naudotojas` (`id_Naudotojas`) ON DELETE CASCADE,
    CONSTRAINT `Draugauja1` FOREIGN KEY (`fk_Naudotojasid_Naudotojas1`) REFERENCES `Naudotojas` (`id_Naudotojas`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `Profilio_suasmeninimai` (
    `Fono_spalva` VARCHAR(255) NULL,
    `Vardo_spalva` VARCHAR(255) NULL,
    `Fono_nuotrauka` VARCHAR(255) NULL,
    `Privatumas` BOOLEAN NOT NULL DEFAULT FALSE,
    `Asmeninis_aprasymas` VARCHAR(255) NULL,
    `Profilio_nuotrauka` VARCHAR(255) NULL,
    `id_Profilio suasmeninimai` INT NOT NULL AUTO_INCREMENT,
    `fk_Naudotojasid_Naudotojas` INT NOT NULL,
    PRIMARY KEY (`id_Profilio suasmeninimai`),
    UNIQUE KEY `uq_Profilio_suasmeninimai_Naudotojas` (`fk_Naudotojasid_Naudotojas`),
    CONSTRAINT `Nustato` FOREIGN KEY (`fk_Naudotojasid_Naudotojas`) REFERENCES `Naudotojas` (`id_Naudotojas`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `Kategorija` (
    `Pavadinimas` VARCHAR(255) NOT NULL,
    `Uzrakinta` BOOLEAN NOT NULL DEFAULT FALSE,
    `Sukurimo_data` DATE NOT NULL,
    `Redagavimo_data` DATE NULL,
    `Isitraukimo_balas` DOUBLE PRECISION NOT NULL DEFAULT 0,
    `Augimo_rodiklis` DOUBLE PRECISION NOT NULL DEFAULT 0,
    `Aprasymas` VARCHAR(255) NULL,
    `id_Kategorija` INT NOT NULL AUTO_INCREMENT,
    PRIMARY KEY (`id_Kategorija`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `Aplankytos_kategorijos` (
    `Apsilankymo_data` DATE NOT NULL,
    `Apsilankymu_skaicius` INT NOT NULL DEFAULT 1,
    `id_Aplankytos_kategorijos` INT NOT NULL AUTO_INCREMENT,
    `fk_Naudotojasid_Naudotojas` INT NOT NULL,
    `fk_Kategorijaid_Kategorija` INT NOT NULL,
    PRIMARY KEY (`id_Aplankytos_kategorijos`),
    UNIQUE KEY `uq_Aplankytos_kategorijos` (`fk_Naudotojasid_Naudotojas`, `fk_Kategorijaid_Kategorija`),
    CONSTRAINT `Apsilanko` FOREIGN KEY (`fk_Naudotojasid_Naudotojas`) REFERENCES `Naudotojas` (`id_Naudotojas`) ON DELETE CASCADE,
    CONSTRAINT `Aplankoma` FOREIGN KEY (`fk_Kategorijaid_Kategorija`) REFERENCES `Kategorija` (`id_Kategorija`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `Kategorijos_prenumerata` (
    `Prenumeravimo_data` DATE NOT NULL,
    `Pranesimai_el_pastu` BOOLEAN NOT NULL DEFAULT TRUE,
    `id_Kategorijos_prenumerata` INT NOT NULL AUTO_INCREMENT,
    `fk_Naudotojasid_Naudotojas` INT NOT NULL,
    `fk_Kategorijaid_Kategorija` INT NOT NULL,
    PRIMARY KEY (`id_Kategorijos_prenumerata`),
    UNIQUE KEY `uq_Kategorijos_prenumerata` (`fk_Naudotojasid_Naudotojas`, `fk_Kategorijaid_Kategorija`),
    CONSTRAINT `Prenumeravosi` FOREIGN KEY (`fk_Naudotojasid_Naudotojas`) REFERENCES `Naudotojas` (`id_Naudotojas`) ON DELETE CASCADE,
    CONSTRAINT `Prenumeruojama` FOREIGN KEY (`fk_Kategorijaid_Kategorija`) REFERENCES `Kategorija` (`id_Kategorija`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Iraso_turinys: TEXT vietoj varchar(255) – įrašas gali būti iki 10 000 simbolių
CREATE TABLE `Irasas` (
    `Komentaru_skaicius` INT NULL DEFAULT 0,
    `Patiktuku_skaicius` INT NOT NULL DEFAULT 0,
    `Iraso_turinys` TEXT NOT NULL,
    `Pavadinimas` VARCHAR(255) NOT NULL,
    `Paskelbimo_data` DATE NOT NULL,
    `Redagavimo_data` DATE NULL,
    `Perziuru_skaicius` INT NOT NULL DEFAULT 0,
    `id_Irasas` INT NOT NULL AUTO_INCREMENT,
    `fk_Naudotojasid_Naudotojas` INT NOT NULL,
    PRIMARY KEY (`id_Irasas`),
    CONSTRAINT `Turi_irasas` FOREIGN KEY (`fk_Naudotojasid_Naudotojas`) REFERENCES `Naudotojas` (`id_Naudotojas`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Įrašo ir kategorijos ryšys (vienas įrašas – viena kategorija, todėl įrašo stulpelis unikalus)
CREATE TABLE `Kategorija-irasas` (
    `fk_Įrašasid_Įrašas` INT NOT NULL,
    `fk_Kategorijaid_Kategorija` INT NOT NULL,
    PRIMARY KEY (`fk_Įrašasid_Įrašas`),
    CONSTRAINT `Priklauso_irasas` FOREIGN KEY (`fk_Įrašasid_Įrašas`) REFERENCES `Irasas` (`id_Irasas`) ON DELETE CASCADE,
    CONSTRAINT `Priklauso_kategorija` FOREIGN KEY (`fk_Kategorijaid_Kategorija`) REFERENCES `Kategorija` (`id_Kategorija`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Pirminis raktas – id_Nuotrauka (pirminis raktas ant fk_Naudotojas leistų naudotojui įkelti tik vieną nuotrauką)
CREATE TABLE `Nuotrauka` (
    `Failas` VARCHAR(255) NOT NULL,
    `Ikelimo data` DATE NOT NULL,
    `Dydis` INT NOT NULL,
    `id_Nuotrauka` INT NOT NULL AUTO_INCREMENT,
    `fk_Naudotojasid_Naudotojas` INT NOT NULL,
    `fk_Irasasid_Irasas` INT NOT NULL,
    PRIMARY KEY (`id_Nuotrauka`),
    CONSTRAINT `Ikelia` FOREIGN KEY (`fk_Naudotojasid_Naudotojas`) REFERENCES `Naudotojas` (`id_Naudotojas`) ON DELETE CASCADE,
    CONSTRAINT `Priklauso_nuotrauka` FOREIGN KEY (`fk_Irasasid_Irasas`) REFERENCES `Irasas` (`id_Irasas`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Laisko_turinys: TEXT vietoj varchar(255) – HTML laiškas ilgesnis nei 255 simboliai
CREATE TABLE `Rekomendacija` (
    `Laisko_turinys` TEXT NOT NULL,
    `Rekomenduojami_irasai` VARCHAR(255) NULL,
    `Gavimo_data` DATE NOT NULL,
    `id_Rekomendacija` INT NOT NULL AUTO_INCREMENT,
    `fk_Naudotojasid_Naudotojas` INT NOT NULL,
    PRIMARY KEY (`id_Rekomendacija`),
    CONSTRAINT `gauna` FOREIGN KEY (`fk_Naudotojasid_Naudotojas`) REFERENCES `Naudotojas` (`id_Naudotojas`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `Pazeidimo_lygiai` (
    `id_Pazeidimo_lygiai` INT NOT NULL,
    `name` VARCHAR(7) NOT NULL,
    PRIMARY KEY (`id_Pazeidimo_lygiai`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `Necenzurinis_zodis` (
    `Zodis` VARCHAR(255) NOT NULL,
    `Saknis` VARCHAR(255) NOT NULL,
    `Pridejimo_data` DATE NOT NULL,
    `Pazeidimo_lygis` INT NOT NULL,
    `id_Necenzurinis_zodis` INT NOT NULL AUTO_INCREMENT,
    PRIMARY KEY (`id_Necenzurinis_zodis`),
    UNIQUE KEY `uq_Necenzurinis_zodis_Saknis` (`Saknis`),
    CONSTRAINT `Pazeidimo_lygis` FOREIGN KEY (`Pazeidimo_lygis`) REFERENCES `Pazeidimo_lygiai` (`id_Pazeidimo_lygiai`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Komentaro_turinys: TEXT vietoj varchar(255) – komentaras gali būti iki 2000 simbolių
CREATE TABLE `Komentaras` (
    `Ikelimo_data` DATE NOT NULL,
    `Patiktuku_skaicius` INT NOT NULL DEFAULT 0,
    `Komentaro_turinys` TEXT NOT NULL,
    `Redagavimo_data` DATE NULL,
    `Cenzuruotas` BOOLEAN NOT NULL DEFAULT FALSE,
    `id_Komentaras` INT NOT NULL AUTO_INCREMENT,
    `fk_Įrašasid_Įrašas` INT NOT NULL,
    `fk_Naudotojasid_Naudotojas` INT NOT NULL,
    PRIMARY KEY (`id_Komentaras`),
    CONSTRAINT `Turi_komentaras_irasas` FOREIGN KEY (`fk_Įrašasid_Įrašas`) REFERENCES `Irasas` (`id_Irasas`) ON DELETE CASCADE,
    CONSTRAINT `Turi_komentaras_naudotojas` FOREIGN KEY (`fk_Naudotojasid_Naudotojas`) REFERENCES `Naudotojas` (`id_Naudotojas`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `Cenzuros_pazeidimas` (
    `Aptikimo_data` DATE NOT NULL,
    `Rasta_forma` VARCHAR(255) NOT NULL,
    `Pozicija_tekste` INT NOT NULL,
    `id_Cenzuros_pazeidimas` INT NOT NULL AUTO_INCREMENT,
    `fk_Komentarasid_Komentaras` INT NOT NULL,
    `fk_Necenzurinis_zodisid_Necenzurinis_zodis` INT NOT NULL,
    PRIMARY KEY (`id_Cenzuros_pazeidimas`),
    CONSTRAINT `Turi_pazeidimas` FOREIGN KEY (`fk_Komentarasid_Komentaras`) REFERENCES `Komentaras` (`id_Komentaras`) ON DELETE CASCADE,
    CONSTRAINT `Atitinka` FOREIGN KEY (`fk_Necenzurinis_zodisid_Necenzurinis_zodis`) REFERENCES `Necenzurinis_zodis` (`id_Necenzurinis_zodis`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- fk_Komentarasid_Komentaras leidžiamas NULL: patiktukas uždedamas įrašui
CREATE TABLE `Patiktukas` (
    `Simbolis` VARCHAR(255) NOT NULL,
    `Patiktuko_data` DATE NOT NULL,
    `id_Patiktukas` INT NOT NULL AUTO_INCREMENT,
    `fk_Naudotojasid_Naudotojas` INT NOT NULL,
    `fk_Įrašasid_Įrašas` INT NOT NULL,
    `fk_Komentarasid_Komentaras` INT NULL,
    PRIMARY KEY (`id_Patiktukas`),
    UNIQUE KEY `uq_Patiktukas` (`fk_Įrašasid_Įrašas`, `fk_Naudotojasid_Naudotojas`, `fk_Komentarasid_Komentaras`),
    CONSTRAINT `Uzdeti` FOREIGN KEY (`fk_Naudotojasid_Naudotojas`) REFERENCES `Naudotojas` (`id_Naudotojas`) ON DELETE CASCADE,
    CONSTRAINT `Priklauso_patiktukas` FOREIGN KEY (`fk_Įrašasid_Įrašas`) REFERENCES `Irasas` (`id_Irasas`) ON DELETE CASCADE,
    CONSTRAINT `Turi_patiktukas` FOREIGN KEY (`fk_Komentarasid_Komentaras`) REFERENCES `Komentaras` (`id_Komentaras`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- ===================== Testiniai duomenys =====================
-- Įterpiama priklausomybių tvarka (veikia ir su įjungtu užsienio raktų tikrinimu)
INSERT INTO `Naudotojas` (`Slapyvardis`, `Administratorius`, `Paskyros_slaptazodis`, `El. pastas`, `Prisiregistravimo_data`, `Paskutinio_prisijungimo_data`, `id_Naudotojas`) VALUES ('admin',1,'$2y$10$3xnH5RoxNzYfVxLo8ogKeegvR7oZRBwjTyal8X36LxmxK4orRz8Dy','admin@dada.lt','2024-01-01','2026-12-08',1),
('Aistė V.',0,'$2y$10$3xnH5RoxNzYfVxLo8ogKeegvR7oZRBwjTyal8X36LxmxK4orRz8Dy','aiste.v@pastas.lt','2024-01-14','2026-12-08',2),
('Mantas K.',0,'$2y$10$3xnH5RoxNzYfVxLo8ogKeegvR7oZRBwjTyal8X36LxmxK4orRz8Dy','mantas.k@pastas.lt','2024-02-03','2026-12-08',3),
('Rūta S.',0,'$2y$10$3xnH5RoxNzYfVxLo8ogKeegvR7oZRBwjTyal8X36LxmxK4orRz8Dy','ruta.s@pastas.lt','2024-03-22','2026-12-08',4),
('Lukas P.',0,'$2y$10$3xnH5RoxNzYfVxLo8ogKeegvR7oZRBwjTyal8X36LxmxK4orRz8Dy','lukas.p@pastas.lt','2024-04-09','2026-12-08',5),
('Gabija N.',0,'$2y$10$3xnH5RoxNzYfVxLo8ogKeegvR7oZRBwjTyal8X36LxmxK4orRz8Dy','gabija.n@pastas.lt','2024-06-18','2026-12-08',6),
('Tomas B.',0,'$2y$10$3xnH5RoxNzYfVxLo8ogKeegvR7oZRBwjTyal8X36LxmxK4orRz8Dy','tomas.b@pastas.lt','2024-07-01','2026-12-08',7);
INSERT INTO `Kategorija` (`Pavadinimas`, `Uzrakinta`, `Sukurimo_data`, `Redagavimo_data`, `Isitraukimo_balas`, `Augimo_rodiklis`, `Aprasymas`, `id_Kategorija`) VALUES ('Technologijos',0,'2024-02-14','2026-10-28',0,0,'Naujausios technologijų tendencijos, įrenginiai ir skaitmeninis gyvenimas.',1),
('Programavimas',0,'2024-01-21','2026-11-02',0,0,'Kodas, architektūra ir praktiniai patarimai kuriantiems produktus.',2),
('Žaidimai',0,'2024-03-08','2026-10-19',0,0,'Žaidimų naujienos, apžvalgos ir bendruomenės rekomendacijos.',3),
('Automobiliai',1,'2024-04-04','2026-09-11',0,0,'Kelionės, automobiliai, priežiūra ir elektrinio mobilumo ateitis.',4),
('Mokslas',0,'2024-05-17','2026-10-05',0,0,'Įdomūs faktai, tyrimai ir pokalbiai apie mus supantį pasaulį.',5),
('Laisvalaikis',0,'2024-02-27','2026-10-30',0,0,'Knygos, filmai, kelionės ir idėjos kokybiškam laisvalaikiui.',6);
INSERT INTO `Pazeidimo_lygiai` (`id_Pazeidimo_lygiai`, `name`) VALUES (1,'Lengvas'),
(2,'Sunkus');
INSERT INTO `Profilio_suasmeninimai` (`Fono_spalva`, `Vardo_spalva`, `Fono_nuotrauka`, `Privatumas`, `Asmeninis_aprasymas`, `Profilio_nuotrauka`, `id_Profilio suasmeninimai`, `fk_Naudotojasid_Naudotojas`) VALUES ('#1f2937','#111827',NULL,0,'Forumo administratorius.',NULL,1,1),
('#273858','#1e3a8a',NULL,0,'Dizainerė, mėgstanti aiškias sistemas ir gerą kavą.',NULL,2,2),
('#3b2a63','#5b21b6',NULL,0,'Full-stack kūrėjas. Dalinuosi tuo, ką išmokstu.',NULL,3,3),
('#6b2148','#9d174d',NULL,0,'Mokslas, kelionės ir smalsumas kiekvieną dieną.',NULL,4,4),
('#7a3d0c','#9a3412',NULL,0,'Žaidimai ir bendruomenės, kuriose gera būti.',NULL,5,5),
('#14532d','#166534',NULL,1,'Automobilių entuziastė ir savaitgalio keliautoja.',NULL,6,6),
('#1e1b4b','#3730a3',NULL,0,'Technologijos, muzika ir gyvenimas tarp dviejų ekranų.',NULL,7,7);
INSERT INTO `Naudotojas-naudotojas` (`fk_Naudotojasid_Naudotojas`, `fk_Naudotojasid_Naudotojas1`) VALUES (2,3),
(2,4),
(2,5),
(3,2),
(3,7),
(4,2),
(4,6),
(5,2),
(6,4),
(7,3);
INSERT INTO `Aplankytos_kategorijos` (`Apsilankymo_data`, `Apsilankymu_skaicius`, `id_Aplankytos_kategorijos`, `fk_Naudotojasid_Naudotojas`, `fk_Kategorijaid_Kategorija`) VALUES ('2026-11-08',3,1,2,1),
('2026-11-09',3,2,2,2),
('2026-11-05',3,3,2,6),
('2026-11-08',3,4,3,2),
('2026-11-06',3,5,3,3),
('2026-11-04',3,6,4,5),
('2026-11-02',3,7,4,6),
('2026-11-05',3,8,5,3),
('2026-11-07',3,9,7,1),
('2026-11-03',3,10,7,2);
INSERT INTO `Kategorijos_prenumerata` (`Prenumeravimo_data`, `Pranesimai_el_pastu`, `id_Kategorijos_prenumerata`, `fk_Naudotojasid_Naudotojas`, `fk_Kategorijaid_Kategorija`) VALUES ('2026-10-01',1,1,2,2),
('2026-10-02',1,2,3,2),
('2026-10-05',1,3,4,5),
('2026-10-07',1,4,5,3),
('2026-10-09',1,5,7,1),
('2026-10-11',1,6,6,4);
INSERT INTO `Irasas` (`Komentaru_skaicius`, `Patiktuku_skaicius`, `Iraso_turinys`, `Pavadinimas`, `Paskelbimo_data`, `Redagavimo_data`, `Perziuru_skaicius`, `id_Irasas`, `fk_Naudotojasid_Naudotojas`) VALUES (3,3,'Po kelių mažesnių projektų pagaliau ruošiuosi kurti produktą nuo nulio. Įdomu, kokius etapus planuojate jūs?\n\nKol kas turiu idėją, kelis eskizus ir labai daug klausimų: nuo ko pradėti – nuo duomenų modelio ar nuo sąsajos? Kiek laiko skiriate planavimui, kol parašote pirmą eilutę kodo?','Kaip planuojate savo pirmąjį didesnį projektą?','2026-11-08',NULL,47,1,3),
(1,2,'Atnaujinau savo darbo vietą ir supratau, kad ne monitorių skaičius lemia produktyvumą.\n\nDidžiausią skirtumą padarė trys dalykai: geras apšvietimas, kėdė, kurioje galima išsėdėti visą dieną, ir tvarkingi laidai. Viskas kita – malonus priedas.','Kasdienio darbo vieta: kas iš tiesų svarbu?','2026-11-07','2026-11-09',84,2,2),
(2,2,'Sudarau nedidelį sąrašą žaidimų tiems vakarams, kai norisi įtraukiančios istorijos, bet ne šimtų valandų grindo.\n\nKriterijai paprasti: iki 15 valandų, stipri atmosfera ir jokių mikromokėjimų. Papildykite sąrašą komentaruose!','Žaidimai, kuriuos verta išbandyti šį rudenį','2026-11-05',NULL,121,3,5),
(0,1,'Paprastas klausimas, kuris nuveda į labai gražią istoriją apie šviesą, Visatą ir mūsų stebėjimo ribas.\n\nOlberso paradoksas klausia: jei žvaigždžių begalė, kodėl naktis tamsi? Atsakymas susijęs su Visatos amžiumi ir plėtimusi.','Kodėl dangus naktį nėra visiškai juodas?','2026-11-04',NULL,158,4,4),
(0,0,'Kur galima ramiai praleisti kelias valandas su nešiojamuoju kompiuteriu? Dalinuosi savo mėgstamiausiomis vietomis.\n\nVertinau pagal tris dalykus: lizdai, triukšmas ir ar personalas nežiūri kreivai po trečios valandos.','Vilniaus kavinių žemėlapis darbui','2026-11-02',NULL,195,5,7),
(0,1,'Ką išmokau per pirmuosius metus, kiek iš tiesų kainuoja įkrovimas ir ką daryčiau kitaip.\n\nTrumpai: ilgose kelionėse planavimas būtinas, bet kasdien elektromobilis patogesnis nei tikėjausi.','Elektromobilis kelionėms: pirmųjų metų patirtis','2026-10-29','2026-10-30',42,6,6),
(0,0,'Studijose reikia ir Java, ir PHP, o laisvalaikiu noriu išmokti Rust. Ar tai nepadės pasimesti?\n\nKaip jūs skirstote laiką tarp kelių kalbų?','Ar verta mokytis kelių programavimo kalbų vienu metu?','2026-11-03',NULL,79,7,2),
(1,2,'Svarstau, ar antras monitorius iš tiesų pagerina darbo eigą, ar tik užima vietą ant stalo. Kaip jūs jį naudojate – kodui, dokumentacijai ar bendravimui?','Kaip pasirinkti antrą monitorių darbui?','2026-12-01',NULL,116,8,2),
(1,2,'Noriu susitvarkyti namų tinklą: geresnis Wi-Fi padengimas, atskiras svečių tinklas ir patikimesnis maršrutizatorius. Kokie pakeitimai davė daugiausia naudos?','Namų tinklo atnaujinimas: nuo ko pradėti?','2026-12-02',NULL,153,9,3),
(1,2,'Mažame universiteto projekte svarstome Docker. Atrodo patogu visiems turėti vienodą aplinką, bet nenorime apsunkinti paprasto PHP ir MySQL paleidimo. Kokia jūsų patirtis?','Ar verta projektui naudoti Docker?','2026-12-03',NULL,190,10,4),
(1,2,'Dirbant keliems žmonėms greitai atsiranda daug šakų. Kokį darbo procesą naudojate: feature šakos, pull request peržiūros, ar tiesiog trumpalaikės užduočių šakos?','Kaip tvarkote Git šakas komandoje?','2026-12-04',NULL,37,11,5),
(1,2,'Ieškome žaidimo trims ar keturiems draugams vakarui. Norėtųsi bendradarbiavimo, o ne vien konkurencijos. Tinka ir trumpesni žaidimai, kuriuos galima užbaigti per kelis vakarus.','Kokį kooperacinį žaidimą rekomenduotumėte?','2026-12-05',NULL,74,12,7),
(1,2,'Pastaruoju metu keli mažesni žaidimai paliko stipresnį įspūdį nei dideli leidiniai. Gal kūrėjams lengviau eksperimentuoti, kai nereikia taikytis prie milžiniškos auditorijos?','Kodėl nepriklausomi žaidimai dažnai nustebina?','2026-12-06',NULL,111,13,2),
(1,2,'Bandau suderinti paskaitas, laboratorinius darbus ir savarankišką mokymąsi. Ar planuojate savaitę iš anksto, ar kiekvieną dieną renkatės vieną svarbiausią užduotį?','Kaip geriausiai planuoti mokymosi laiką?','2026-12-01',NULL,148,14,4),
(1,2,'Kartais paskaitos apie temas už studijų ribų padeda pamatyti pažįstamus dalykus kitaip. Kokiuose renginiuose ar paskaitose pastaruoju metu teko apsilankyti?','Ar verta lankyti mokslo populiarinimo renginius?','2026-12-03',NULL,185,15,6),
(1,2,'Norisi atrasti naujų vietų trumpoms vienos dienos išvykoms. Ką rekomenduotumėte aplankyti, jeigu pradžia būtų Kaunas ir norėtųsi daugiau gamtos?','Jūsų mėgstamiausi savaitgalio maršrutai Lietuvoje','2026-12-04',NULL,32,16,7),
(1,2,'Kokią knygą esate skaitę daugiau nei vieną kartą? Įdomu ne tik grožinė literatūra – tinka ir mokslo, technologijų ar saviugdos knygos.','Knygos, prie kurių vis sugrįžtate','2026-12-06',NULL,69,17,3),
(0,0,'Projektai, nuotraukos ir žaidimai greitai užpildo diską. Kaip atskiriate tai, kas turi likti SSD, nuo archyvo? Ar naudojate papildomą NAS arba išorinį diską?','SSD vietos trūkumas: kaip tvarkote failus?','2026-12-02',NULL,106,18,5),
(0,0,'JavaScript projektas dar nedidelis, bet jau pasitaiko klaidų dėl neteisingų objektų struktūrų. Ar TypeScript verta įsivesti iš karto, ar palaukti, kol projektas paaugs?','Kada verta pereiti prie TypeScript?','2026-12-05',NULL,143,19,2),
(0,0,'Parduotuvėse vis sunkiau atskirti tikrai įdomius projektus nuo tų, kuriuos iškelia reklama. Kokius šaltinius naudojate naujiems žaidimams atrasti?','Kaip atrandate žaidimus be reklamų?','2026-12-02',NULL,180,20,3),
(0,0,'Turiu nenaudojamą kompiuterį ir svarstau jį paversti namų serveriu atsarginėms kopijoms bei kelioms paslaugoms. Į ką pirmiausia atkreipti dėmesį dėl elektros sąnaudų ir saugumo?','Ar verta naudoti seną kompiuterį kaip namų serverį?','2026-12-03',NULL,27,21,6),
(0,0,'Man geriausiai veikia uždavinių sprendimas, bet teorijai kartais pritrūksta laiko. Kaip paskirstote pasiruošimą tarp formulių, sąvokų ir praktinių užduočių?','Kaip ruošiatės techniniams atsiskaitymams?','2026-12-05',NULL,64,22,5),
(0,0,'Kai puslapių ir valdiklių daugėja, lengva pradėti dubliuoti logiką. Kokias taisykles ar katalogų struktūrą naudojate, kad projektas išliktų suprantamas?','Kas padeda išlaikyti tvarką didesniame PHP projekte?','2026-12-06',NULL,101,23,7),
(0,0,'Be įprastų komentarų ir reakcijų, kokios funkcijos iš tiesų pagerina diskusijas? Man įdomios žymos, išsaugoti įrašai ir patogesnė paieška.','Kokias funkcijas norėtumėte matyti forumuose?','2026-12-01',NULL,138,24,4),
(0,0,'Svarstau automatizuoti svarbių dokumentų ir projektų kopijas. Kiek kopijų laikote, ar vieną saugote atskirai nuo kompiuterio, ir kaip tikrinate, ar jos tikrai veikia?','Kaip susikurti patogią atsarginių kopijų sistemą?','2026-12-04',NULL,175,25,3),
(0,0,'Trumpi projektai leidžia greitai išbandyti naują technologiją, o ilgesni priverčia spręsti architektūros ir priežiūros klausimus. Koks formatas jums davė daugiau naudos?','Ar mokymuisi geriau trumpi ar ilgi projektai?','2026-12-05',NULL,22,26,2),
(0,0,'Jei galėtumėte pakeisti tik vieną darbo vietos dalyką – monitorių, kėdę, klaviatūrą ar apšvietimą – ką pasirinktumėte ir kodėl?','Ką pirmiausia atnaujinate darbo vietoje?','2026-12-07',NULL,59,27,6);
INSERT INTO `Kategorija-irasas` (`fk_Įrašasid_Įrašas`, `fk_Kategorijaid_Kategorija`) VALUES (2,1),
(8,1),
(9,1),
(18,1),
(21,1),
(25,1),
(27,1),
(1,2),
(7,2),
(10,2),
(11,2),
(19,2),
(23,2),
(3,3),
(12,3),
(13,3),
(20,3),
(6,4),
(4,5),
(14,5),
(15,5),
(22,5),
(26,5),
(5,6),
(16,6),
(17,6),
(24,6);
INSERT INTO `Komentaras` (`Ikelimo_data`, `Patiktuku_skaicius`, `Komentaro_turinys`, `Redagavimo_data`, `Cenzuruotas`, `id_Komentaras`, `fk_Įrašasid_Įrašas`, `fk_Naudotojasid_Naudotojas`) VALUES ('2026-11-08',2,'Labai artimas klausimas. Man padėjo pradėti nuo vieno aiškaus naudotojo scenarijaus.',NULL,0,1,1,2),
('2026-11-08',1,'Svarbiausia neperplanuoti. Mažas veikiantis prototipas dažnai pasako daugiau.',NULL,0,2,1,4),
('2026-11-09',0,'Aš visada pradedu nuo duomenų modelio – tada sąsaja beveik susidėlioja pati.',NULL,0,3,1,7),
('2026-11-07',1,'Mano atradimas – geras apšvietimas. Akys dėkoja labiau nei dar vienas aksesuaras.',NULL,0,4,2,7),
('2026-11-06',2,'Į sąrašą dar įtraukčiau praėjusių metų nepriklausomą hitą.',NULL,0,5,3,3),
('2026-11-06',0,'Išsisaugau savaitgaliui, ačiū!',NULL,0,6,3,2),
('2026-12-02',0,'Antras ekranas labiausiai pasiteisina, kai viename laikau kodą, kitame dokumentaciją.',NULL,0,7,8,3),
('2026-12-03',0,'Pradėčiau nuo maršrutizatoriaus vietos ir padengimo matavimo, o tada spręsčiau dėl papildomų prieigos taškų.',NULL,0,8,9,5),
('2026-12-04',0,'Docker Compose mažam projektui gali būti visai paprastas – ypač kai visi naudoja tą pačią DB versiją.',NULL,0,9,10,2),
('2026-12-05',0,'Mums gerai veikia trumpai gyvuojančios feature šakos ir privaloma peržiūra prieš sujungimą.',NULL,0,10,11,7),
('2026-12-06',0,'Deep Rock Galactic puikiai tinka komandiniam žaidimui, ypač jei norisi koordinuoti veiksmus.',NULL,0,11,12,3),
('2026-12-07',0,'Sutinku dėl mažų studijų – jose dažnai būna drąsesnių mechanikų ir netikėtų idėjų.',NULL,0,12,13,5),
('2026-12-02',0,'Man padeda 40–50 minučių blokai ir iš anksto užrašytas konkretus tikslas.',NULL,0,13,14,2),
('2026-12-04',0,'Viešos universitetų paskaitos dažnai būna geras būdas atrasti naują temą.',NULL,0,14,15,7),
('2026-12-05',0,'Rekomenduoju Kauno marių regioninį parką – galima rasti ir trumpų, ir ilgesnių takų.',NULL,0,15,16,4),
('2026-12-07',0,'Prie kai kurių knygų grįžtu dėl idėjų, o ne dėl siužeto – antrą kartą pastebi visai kitus dalykus.',NULL,0,16,17,6);
INSERT INTO `Patiktukas` (`Simbolis`, `Patiktuko_data`, `id_Patiktukas`, `fk_Naudotojasid_Naudotojas`, `fk_Įrašasid_Įrašas`, `fk_Komentarasid_Komentaras`) VALUES ('♡','2026-11-08',1,2,1,NULL),
('♡','2026-11-08',2,4,1,NULL),
('♡','2026-11-09',3,7,1,NULL),
('♡','2026-11-07',4,3,2,NULL),
('♡','2026-11-08',5,7,2,NULL),
('♡','2026-11-05',6,3,3,NULL),
('♡','2026-11-06',7,2,3,NULL),
('♡','2026-11-04',8,2,4,NULL),
('♡','2026-10-29',9,4,6,NULL),
('♡','2026-12-02',10,3,8,NULL),
('♡','2026-12-03',11,7,8,NULL),
('♡','2026-12-03',12,2,9,NULL),
('♡','2026-12-04',13,4,9,NULL),
('♡','2026-12-04',14,2,10,NULL),
('♡','2026-12-05',15,7,10,NULL),
('♡','2026-12-05',16,3,11,NULL),
('♡','2026-12-06',17,4,11,NULL),
('♡','2026-12-06',18,2,12,NULL),
('♡','2026-12-07',19,5,12,NULL),
('♡','2026-12-07',20,3,13,NULL),
('♡','2026-12-08',21,7,13,NULL),
('♡','2026-12-02',22,3,14,NULL),
('♡','2026-12-03',23,6,14,NULL),
('♡','2026-12-04',24,2,15,NULL),
('♡','2026-12-05',25,5,15,NULL),
('♡','2026-12-05',26,2,16,NULL),
('♡','2026-12-06',27,5,16,NULL),
('♡','2026-12-07',28,4,17,NULL),
('♡','2026-12-08',29,7,17,NULL),
('♡','2026-11-08',32,3,1,1),
('♡','2026-11-09',33,4,1,1),
('♡','2026-11-08',34,2,1,2),
('♡','2026-11-08',35,2,2,4),
('♡','2026-11-06',36,5,3,5),
('♡','2026-11-07',37,7,3,5);
INSERT INTO `Necenzurinis_zodis` (`Zodis`, `Saknis`, `Pridejimo_data`, `Pazeidimo_lygis`, `id_Necenzurinis_zodis`) VALUES ('kvailys','kvail','2026-11-01',1,1),
('durnas','durn','2026-11-01',1,2),
('idiotas','idiot','2026-11-01',1,3),
('debilas','debil','2026-11-01',1,4),
('šūdas','šūd','2026-11-01',1,5),
('nevykėlis','nevykėl','2026-11-01',1,6),
('kurva','kurv','2026-11-01',2,7),
('blet','blet','2026-11-01',2,8),
('bybis','byb','2026-11-01',2,9),
('pizda','pizd','2026-11-01',2,10),
('pyderas','pyder','2026-11-01',2,11),
('čiulpti','čiulp','2026-11-01',2,12),('suskis','susk','2026-11-01',1,13),('jebanas','jeban','2026-11-01',2,14);
