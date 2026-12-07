-- DADA forumo duomenų bazė
-- Sudaryta pagal dalykinės srities esybių klasių diagramą (2.3 pav.).
-- Importavimas: phpMyAdmin → Import → šis failas (sukuria duomenų bazę `dada` ir užpildo testiniais duomenimis).
-- Visų testinių naudotojų slaptažodis: slaptazodis123
-- SVARBU: importuojant iš naujo visi esami duomenys ištrinami.

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP DATABASE IF EXISTS `dada`;
CREATE DATABASE `dada` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `dada`;

-- Naudotojas
CREATE TABLE `naudotojas` (
    `id_naudotojas`          INT          NOT NULL AUTO_INCREMENT,
    `slapyvardis`            VARCHAR(50)  NOT NULL,
    `administratorius`       BOOLEAN      NOT NULL DEFAULT FALSE,
    `paskyros_slaptazodis`   VARCHAR(255) NOT NULL,
    `el_pastas`              VARCHAR(255) NOT NULL,
    `prisiregistravimo_data` DATE         NOT NULL,
    PRIMARY KEY (`id_naudotojas`),
    UNIQUE KEY `uq_naudotojas_slapyvardis` (`slapyvardis`),
    UNIQUE KEY `uq_naudotojas_el_pastas` (`el_pastas`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Profilio suasmeninimai (Naudotojas 1 — 0..1)
CREATE TABLE `profilio_suasmeninimai` (
    `id_profilio_suasmeninimai` INT          NOT NULL AUTO_INCREMENT,
    `fono_spalva`               VARCHAR(7)   NULL,
    `vardo_spalva`              VARCHAR(7)   NULL,
    `fono_nuotrauka`            VARCHAR(255) NULL,
    `privatumas`                BOOLEAN      NOT NULL DEFAULT FALSE,
    `asmeninis_aprasymas`       TEXT         NULL,
    `profilio_nuotrauka`        VARCHAR(255) NULL,
    `fk_naudotojas`             INT          NOT NULL,
    PRIMARY KEY (`id_profilio_suasmeninimai`),
    UNIQUE KEY `uq_profilio_suasmeninimai_naudotojas` (`fk_naudotojas`),
    CONSTRAINT `fk_profilio_suasmeninimai_naudotojas` FOREIGN KEY (`fk_naudotojas`) REFERENCES `naudotojas` (`id_naudotojas`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Draugauja (Naudotojas 0..* — 0..* Naudotojas)
CREATE TABLE `draugauja` (
    `fk_naudotojas` INT NOT NULL,
    `fk_draugas`    INT NOT NULL,
    PRIMARY KEY (`fk_naudotojas`, `fk_draugas`),
    CONSTRAINT `fk_draugauja_naudotojas` FOREIGN KEY (`fk_naudotojas`) REFERENCES `naudotojas` (`id_naudotojas`) ON DELETE CASCADE,
    CONSTRAINT `fk_draugauja_draugas` FOREIGN KEY (`fk_draugas`) REFERENCES `naudotojas` (`id_naudotojas`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Kategorija
CREATE TABLE `kategorija` (
    `id_kategorija`     INT          NOT NULL AUTO_INCREMENT,
    `pavadinimas`       VARCHAR(100) NOT NULL,
    `aprasymas`         TEXT         NULL,
    `uzrakinta`         BOOLEAN      NOT NULL DEFAULT FALSE,
    `sukurimo_data`     DATE         NOT NULL,
    `redagavimo_data`   DATE         NULL,
    `isitraukimo_balas` DOUBLE       NOT NULL DEFAULT 0,
    `augimo_rodiklis`   DOUBLE       NOT NULL DEFAULT 0,
    PRIMARY KEY (`id_kategorija`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Aplankytos kategorijos
CREATE TABLE `aplankytos_kategorijos` (
    `id_aplankytos_kategorijos` INT  NOT NULL AUTO_INCREMENT,
    `apsilankymo_data`          DATE NOT NULL,
    `fk_naudotojas`             INT  NOT NULL,
    `fk_kategorija`             INT  NOT NULL,
    PRIMARY KEY (`id_aplankytos_kategorijos`),
    CONSTRAINT `fk_aplankytos_kategorijos_naudotojas` FOREIGN KEY (`fk_naudotojas`) REFERENCES `naudotojas` (`id_naudotojas`) ON DELETE CASCADE,
    CONSTRAINT `fk_aplankytos_kategorijos_kategorija` FOREIGN KEY (`fk_kategorija`) REFERENCES `kategorija` (`id_kategorija`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Kategorijos prenumerata
CREATE TABLE `kategorijos_prenumerata` (
    `id_kategorijos_prenumerata` INT  NOT NULL AUTO_INCREMENT,
    `prenumeravimo_data`         DATE NOT NULL,
    `fk_naudotojas`              INT  NOT NULL,
    `fk_kategorija`              INT  NOT NULL,
    PRIMARY KEY (`id_kategorijos_prenumerata`),
    UNIQUE KEY `uq_kategorijos_prenumerata` (`fk_naudotojas`, `fk_kategorija`),
    CONSTRAINT `fk_kategorijos_prenumerata_naudotojas` FOREIGN KEY (`fk_naudotojas`) REFERENCES `naudotojas` (`id_naudotojas`) ON DELETE CASCADE,
    CONSTRAINT `fk_kategorijos_prenumerata_kategorija` FOREIGN KEY (`fk_kategorija`) REFERENCES `kategorija` (`id_kategorija`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Įrašas
CREATE TABLE `irasas` (
    `id_irasas`                 INT          NOT NULL AUTO_INCREMENT,
    `pavadinimas`               VARCHAR(150) NOT NULL,
    `iraso_turinys`             TEXT         NOT NULL,
    `ikelimo_data`              DATE         NOT NULL,
    `paskelbimo_data`           DATE         NOT NULL,
    `redagavimo_data`           DATE         NULL,
    `paskutini_karta_skaitytas` DATE         NULL,
    `patiktuku_skaicius`        INT          NOT NULL DEFAULT 0,
    `fk_kategorija`             INT          NOT NULL,
    `fk_naudotojas`             INT          NOT NULL,
    PRIMARY KEY (`id_irasas`),
    CONSTRAINT `fk_irasas_kategorija` FOREIGN KEY (`fk_kategorija`) REFERENCES `kategorija` (`id_kategorija`) ON DELETE CASCADE,
    CONSTRAINT `fk_irasas_naudotojas` FOREIGN KEY (`fk_naudotojas`) REFERENCES `naudotojas` (`id_naudotojas`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Nuotrauka (Įrašas 1 — 0..*, Naudotojas „Įkelia“ 1 — 0..*)
CREATE TABLE `nuotrauka` (
    `id_nuotrauka`  INT          NOT NULL AUTO_INCREMENT,
    `failas`        VARCHAR(255) NOT NULL,
    `fk_irasas`     INT          NOT NULL,
    `fk_naudotojas` INT          NOT NULL,
    PRIMARY KEY (`id_nuotrauka`),
    CONSTRAINT `fk_nuotrauka_irasas` FOREIGN KEY (`fk_irasas`) REFERENCES `irasas` (`id_irasas`) ON DELETE CASCADE,
    CONSTRAINT `fk_nuotrauka_naudotojas` FOREIGN KEY (`fk_naudotojas`) REFERENCES `naudotojas` (`id_naudotojas`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Komentaras
CREATE TABLE `komentaras` (
    `id_komentaras`      INT  NOT NULL AUTO_INCREMENT,
    `komentaro_turinys`  TEXT NOT NULL,
    `ikelimo_data`       DATE NOT NULL,
    `patiktuku_skaicius` INT  NOT NULL DEFAULT 0,
    `fk_irasas`          INT  NOT NULL,
    `fk_naudotojas`      INT  NOT NULL,
    PRIMARY KEY (`id_komentaras`),
    CONSTRAINT `fk_komentaras_irasas` FOREIGN KEY (`fk_irasas`) REFERENCES `irasas` (`id_irasas`) ON DELETE CASCADE,
    CONSTRAINT `fk_komentaras_naudotojas` FOREIGN KEY (`fk_naudotojas`) REFERENCES `naudotojas` (`id_naudotojas`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Patiktukas (Įrašas 1 — 0..*, Komentaras 1 — 0..*, Naudotojas „Uždėti“ 1 — 0..*); užpildomas lygiai vienas iš fk_irasas / fk_komentaras
CREATE TABLE `patiktukas` (
    `id_patiktukas`  INT         NOT NULL AUTO_INCREMENT,
    `simbolis`       VARCHAR(10) NOT NULL,
    `patiktuko_data` DATE        NOT NULL,
    `fk_irasas`      INT         NULL,
    `fk_komentaras`  INT         NULL,
    `fk_naudotojas`  INT         NOT NULL,
    PRIMARY KEY (`id_patiktukas`),
    UNIQUE KEY `uq_patiktukas_irasas` (`fk_irasas`, `fk_naudotojas`),
    UNIQUE KEY `uq_patiktukas_komentaras` (`fk_komentaras`, `fk_naudotojas`),
    CONSTRAINT `fk_patiktukas_irasas` FOREIGN KEY (`fk_irasas`) REFERENCES `irasas` (`id_irasas`) ON DELETE CASCADE,
    CONSTRAINT `fk_patiktukas_komentaras` FOREIGN KEY (`fk_komentaras`) REFERENCES `komentaras` (`id_komentaras`) ON DELETE CASCADE,
    CONSTRAINT `fk_patiktukas_naudotojas` FOREIGN KEY (`fk_naudotojas`) REFERENCES `naudotojas` (`id_naudotojas`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Rekomendacija
CREATE TABLE `rekomendacija` (
    `id_rekomendacija`      INT  NOT NULL AUTO_INCREMENT,
    `laisko_turinys`        TEXT NOT NULL,
    `rekomenduojami_irasai` TEXT NOT NULL,
    `gavimo_data`           DATE NOT NULL,
    `fk_naudotojas`         INT  NOT NULL,
    PRIMARY KEY (`id_rekomendacija`),
    CONSTRAINT `fk_rekomendacija_naudotojas` FOREIGN KEY (`fk_naudotojas`) REFERENCES `naudotojas` (`id_naudotojas`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Necenzūrinis žodis (žodis saugomas šaknies forma)
CREATE TABLE `necenzurinis_zodis` (
    `id_necenzurinis_zodis` INT                       NOT NULL AUTO_INCREMENT,
    `zodis`                 VARCHAR(100)              NOT NULL,
    `pazeidimo_lygis`       ENUM('Lengvas', 'Sunkus') NOT NULL,
    PRIMARY KEY (`id_necenzurinis_zodis`),
    UNIQUE KEY `uq_necenzurinis_zodis` (`zodis`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Cenzūros pažeidimas (naudojama analizės diagramose; reikia pridėti į esybių klasių diagramą)
CREATE TABLE `cenzuros_pazeidimas` (
    `id_cenzuros_pazeidimas` INT          NOT NULL AUTO_INCREMENT,
    `rastas_zodis`           VARCHAR(100) NOT NULL,
    `pazeidimo_data`         DATE         NOT NULL,
    `fk_komentaras`          INT          NOT NULL,
    `fk_necenzurinis_zodis`  INT          NOT NULL,
    PRIMARY KEY (`id_cenzuros_pazeidimas`),
    CONSTRAINT `fk_cenzuros_pazeidimas_komentaras` FOREIGN KEY (`fk_komentaras`) REFERENCES `komentaras` (`id_komentaras`) ON DELETE CASCADE,
    CONSTRAINT `fk_cenzuros_pazeidimas_zodis` FOREIGN KEY (`fk_necenzurinis_zodis`) REFERENCES `necenzurinis_zodis` (`id_necenzurinis_zodis`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- ===================== Testiniai duomenys =====================

INSERT INTO `naudotojas` (`id_naudotojas`, `slapyvardis`, `administratorius`, `paskyros_slaptazodis`, `el_pastas`, `prisiregistravimo_data`) VALUES
(1, 'admin',    TRUE,  '$2y$10$3xnH5RoxNzYfVxLo8ogKeegvR7oZRBwjTyal8X36LxmxK4orRz8Dy', 'admin@dada.lt',      '2024-01-01'),
(2, 'Aistė V.', FALSE, '$2y$10$3xnH5RoxNzYfVxLo8ogKeegvR7oZRBwjTyal8X36LxmxK4orRz8Dy', 'aiste.v@pastas.lt',  '2024-01-14'),
(3, 'Mantas K.',FALSE, '$2y$10$3xnH5RoxNzYfVxLo8ogKeegvR7oZRBwjTyal8X36LxmxK4orRz8Dy', 'mantas.k@pastas.lt', '2024-02-03'),
(4, 'Rūta S.',  FALSE, '$2y$10$3xnH5RoxNzYfVxLo8ogKeegvR7oZRBwjTyal8X36LxmxK4orRz8Dy', 'ruta.s@pastas.lt',   '2024-03-22'),
(5, 'Lukas P.', FALSE, '$2y$10$3xnH5RoxNzYfVxLo8ogKeegvR7oZRBwjTyal8X36LxmxK4orRz8Dy', 'lukas.p@pastas.lt',  '2024-04-09'),
(6, 'Gabija N.',FALSE, '$2y$10$3xnH5RoxNzYfVxLo8ogKeegvR7oZRBwjTyal8X36LxmxK4orRz8Dy', 'gabija.n@pastas.lt', '2024-06-18'),
(7, 'Tomas B.', FALSE, '$2y$10$3xnH5RoxNzYfVxLo8ogKeegvR7oZRBwjTyal8X36LxmxK4orRz8Dy', 'tomas.b@pastas.lt',  '2024-07-01');

INSERT INTO `profilio_suasmeninimai` (`fono_spalva`, `vardo_spalva`, `fono_nuotrauka`, `privatumas`, `asmeninis_aprasymas`, `profilio_nuotrauka`, `fk_naudotojas`) VALUES
('#1f2937', '#111827', NULL, FALSE, 'Forumo administratorius.', NULL, 1),
('#273858', '#1e3a8a', NULL, FALSE, 'Dizainerė, mėgstanti aiškias sistemas ir gerą kavą.', NULL, 2),
('#3b2a63', '#5b21b6', NULL, FALSE, 'Full-stack kūrėjas. Dalinuosi tuo, ką išmokstu.', NULL, 3),
('#6b2148', '#9d174d', NULL, FALSE, 'Mokslas, kelionės ir smalsumas kiekvieną dieną.', NULL, 4),
('#7a3d0c', '#9a3412', NULL, FALSE, 'Žaidimai ir bendruomenės, kuriose gera būti.', NULL, 5),
('#14532d', '#166534', NULL, TRUE,  'Automobilių entuziastė ir savaitgalio keliautoja.', NULL, 6),
('#1e1b4b', '#3730a3', NULL, FALSE, 'Technologijos, muzika ir gyvenimas tarp dviejų ekranų.', NULL, 7);

-- Draugystė saugoma abiem kryptimis
INSERT INTO `draugauja` (`fk_naudotojas`, `fk_draugas`) VALUES
(2, 3), (3, 2), (2, 4), (4, 2), (2, 5), (5, 2), (3, 7), (7, 3), (4, 6), (6, 4);

INSERT INTO `kategorija` (`id_kategorija`, `pavadinimas`, `aprasymas`, `uzrakinta`, `sukurimo_data`, `redagavimo_data`, `isitraukimo_balas`, `augimo_rodiklis`) VALUES
(1, 'Technologijos', 'Naujausios technologijų tendencijos, įrenginiai ir skaitmeninis gyvenimas.', FALSE, '2024-02-14', '2026-10-28', 0, 0),
(2, 'Programavimas', 'Kodas, architektūra ir praktiniai patarimai kuriantiems produktus.',         FALSE, '2024-01-21', '2026-11-02', 0, 0),
(3, 'Žaidimai',      'Žaidimų naujienos, apžvalgos ir bendruomenės rekomendacijos.',               FALSE, '2024-03-08', '2026-10-19', 0, 0),
(4, 'Automobiliai',  'Kelionės, automobiliai, priežiūra ir elektrinio mobilumo ateitis.',          TRUE,  '2024-04-04', '2026-09-11', 0, 0),
(5, 'Mokslas',       'Įdomūs faktai, tyrimai ir pokalbiai apie mus supantį pasaulį.',              FALSE, '2024-05-17', '2026-10-05', 0, 0),
(6, 'Laisvalaikis',  'Knygos, filmai, kelionės ir idėjos kokybiškam laisvalaikiui.',               FALSE, '2024-02-27', '2026-10-30', 0, 0);

INSERT INTO `aplankytos_kategorijos` (`apsilankymo_data`, `fk_naudotojas`, `fk_kategorija`) VALUES
('2026-11-09', 2, 2), ('2026-11-08', 2, 1), ('2026-11-05', 2, 6), ('2026-11-08', 3, 2), ('2026-11-06', 3, 3),
('2026-11-04', 4, 5), ('2026-11-02', 4, 6), ('2026-11-05', 5, 3), ('2026-11-07', 7, 1), ('2026-11-03', 7, 2);

INSERT INTO `kategorijos_prenumerata` (`prenumeravimo_data`, `fk_naudotojas`, `fk_kategorija`) VALUES
('2026-10-01', 2, 2), ('2026-10-02', 3, 2), ('2026-10-05', 4, 5), ('2026-10-07', 5, 3), ('2026-10-09', 7, 1), ('2026-10-11', 6, 4);

INSERT INTO `irasas` (`id_irasas`, `pavadinimas`, `iraso_turinys`, `ikelimo_data`, `paskelbimo_data`, `redagavimo_data`, `paskutini_karta_skaitytas`, `patiktuku_skaicius`, `fk_kategorija`, `fk_naudotojas`) VALUES
(1, 'Kaip planuojate savo pirmąjį didesnį projektą?', 'Po kelių mažesnių projektų pagaliau ruošiuosi kurti produktą nuo nulio. Įdomu, kokius etapus planuojate jūs?\n\nKol kas turiu idėją, kelis eskizus ir labai daug klausimų: nuo ko pradėti – nuo duomenų modelio ar nuo sąsajos? Kiek laiko skiriate planavimui, kol parašote pirmą eilutę kodo?', '2026-11-08', '2026-11-08', NULL, '2026-11-10', 3, 2, 3),
(2, 'Kasdienio darbo vieta: kas iš tiesų svarbu?', 'Atnaujinau savo darbo vietą ir supratau, kad ne monitorių skaičius lemia produktyvumą.\n\nDidžiausią skirtumą padarė trys dalykai: geras apšvietimas, kėdė, kurioje galima išsėdėti visą dieną, ir tvarkingi laidai. Viskas kita – malonus priedas.', '2026-11-07', '2026-11-07', '2026-11-09', '2026-11-10', 2, 1, 2),
(3, 'Žaidimai, kuriuos verta išbandyti šį rudenį', 'Sudarau nedidelį sąrašą žaidimų tiems vakarams, kai norisi įtraukiančios istorijos, bet ne šimtų valandų grindo.\n\nKriterijai paprasti: iki 15 valandų, stipri atmosfera ir jokių mikromokėjimų. Papildykite sąrašą komentaruose!', '2026-11-05', '2026-11-05', NULL, '2026-11-09', 2, 3, 5),
(4, 'Kodėl dangus naktį nėra visiškai juodas?', 'Paprastas klausimas, kuris nuveda į labai gražią istoriją apie šviesą, Visatą ir mūsų stebėjimo ribas.\n\nOlberso paradoksas klausia: jei žvaigždžių begalė, kodėl naktis tamsi? Atsakymas susijęs su Visatos amžiumi ir plėtimusi.', '2026-11-04', '2026-11-04', NULL, NULL, 1, 5, 4),
(5, 'Vilniaus kavinių žemėlapis darbui', 'Kur galima ramiai praleisti kelias valandas su nešiojamuoju kompiuteriu? Dalinuosi savo mėgstamiausiomis vietomis.\n\nVertinau pagal tris dalykus: lizdai, triukšmas ir ar personalas nežiūri kreivai po trečios valandos.', '2026-11-02', '2026-11-02', NULL, NULL, 0, 6, 7),
(6, 'Elektromobilis kelionėms: pirmųjų metų patirtis', 'Ką išmokau per pirmuosius metus, kiek iš tiesų kainuoja įkrovimas ir ką daryčiau kitaip.\n\nTrumpai: ilgose kelionėse planavimas būtinas, bet kasdien elektromobilis patogesnis nei tikėjausi.', '2026-10-29', '2026-10-29', '2026-10-30', NULL, 1, 4, 6),
(7, 'Ar verta mokytis kelių programavimo kalbų vienu metu?', 'Studijose reikia ir Java, ir PHP, o laisvalaikiu noriu išmokti Rust. Ar tai nepadės pasimesti?\n\nKaip jūs skirstote laiką tarp kelių kalbų?', '2026-11-03', '2026-11-03', NULL, NULL, 0, 2, 2);

INSERT INTO `komentaras` (`id_komentaras`, `komentaro_turinys`, `ikelimo_data`, `patiktuku_skaicius`, `fk_irasas`, `fk_naudotojas`) VALUES
(1, 'Labai artimas klausimas. Man padėjo pradėti nuo vieno aiškaus naudotojo scenarijaus.', '2026-11-08', 2, 1, 2),
(2, 'Svarbiausia neperplanuoti. Mažas veikiantis prototipas dažnai pasako daugiau.', '2026-11-08', 1, 1, 4),
(3, 'Aš visada pradedu nuo duomenų modelio – tada sąsaja beveik susidėlioja pati.', '2026-11-09', 0, 1, 7),
(4, 'Mano atradimas – geras apšvietimas. Akys dėkoja labiau nei dar vienas aksesuaras.', '2026-11-07', 1, 2, 7),
(5, 'Į sąrašą dar įtraukčiau praėjusių metų nepriklausomą hitą.', '2026-11-06', 2, 3, 3),
(6, 'Išsisaugau savaitgaliui, ačiū!', '2026-11-06', 0, 3, 2);

INSERT INTO `patiktukas` (`simbolis`, `patiktuko_data`, `fk_irasas`, `fk_komentaras`, `fk_naudotojas`) VALUES
('♡', '2026-11-08', 1, NULL, 2), ('♡', '2026-11-08', 1, NULL, 4), ('♡', '2026-11-09', 1, NULL, 7),
('♡', '2026-11-07', 2, NULL, 3), ('♡', '2026-11-08', 2, NULL, 7),
('♡', '2026-11-05', 3, NULL, 3), ('♡', '2026-11-06', 3, NULL, 2),
('♡', '2026-11-04', 4, NULL, 2), ('♡', '2026-10-29', 6, NULL, 4),
('♡', '2026-11-08', NULL, 1, 3), ('♡', '2026-11-09', NULL, 1, 4), ('♡', '2026-11-08', NULL, 2, 2),
('♡', '2026-11-08', NULL, 4, 2), ('♡', '2026-11-06', NULL, 5, 5), ('♡', '2026-11-07', NULL, 5, 7);

-- Necenzūriniai žodžiai saugomi šaknies forma (be diakritikos lyginama automatiškai)
INSERT INTO `necenzurinis_zodis` (`zodis`, `pazeidimo_lygis`) VALUES
('kvail', 'Lengvas'), ('durn', 'Lengvas'), ('idiot', 'Lengvas'), ('debil', 'Lengvas'), ('šūd', 'Lengvas'),
('kurv', 'Sunkus'), ('blet', 'Sunkus'), ('byb', 'Sunkus'), ('pizd', 'Sunkus'), ('pyder', 'Sunkus');
