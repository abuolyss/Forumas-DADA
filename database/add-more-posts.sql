-- Papildomi testiniai duomenys: 20 įrašų ir aktyvumas iš esamų naudotojų.
-- Vykdyti tik po pradinio database/dada.sql importo.
-- Naudojami esami naudotojai (ID 2–7) ir atidarytos kategorijos (1, 2, 3, 5, 6).
-- 10 iš 20 įrašų turi komentarų ir patiktukų; kiti 10 paliekami be sąveikų.

START TRANSACTION;

INSERT INTO `irasas` (`pavadinimas`, `iraso_turinys`, `ikelimo_data`, `paskelbimo_data`, `redagavimo_data`, `paskutini_karta_skaitytas`, `patiktuku_skaicius`, `fk_kategorija`, `fk_naudotojas`) VALUES
('Kaip pasirinkti antrą monitorių darbui?', 'Svarstau, ar antras monitorius iš tiesų pagerina darbo eigą, ar tik užima vietą ant stalo. Kaip jūs jį naudojate – kodui, dokumentacijai ar bendravimui?', '2026-12-01', '2026-12-01', NULL, NULL, 0, 1, 2),
('Namų tinklo atnaujinimas: nuo ko pradėti?', 'Noriu susitvarkyti namų tinklą: geresnis Wi-Fi padengimas, atskiras svečių tinklas ir patikimesnis maršrutizatorius. Kokie pakeitimai davė daugiausia naudos?', '2026-12-02', '2026-12-02', NULL, NULL, 0, 1, 3),
('Ar verta projektui naudoti Docker?', 'Mažame universiteto projekte svarstome Docker. Atrodo patogu visiems turėti vienodą aplinką, bet nenorime apsunkinti paprasto PHP ir MySQL paleidimo. Kokia jūsų patirtis?', '2026-12-03', '2026-12-03', NULL, NULL, 0, 2, 4),
('Kaip tvarkote Git šakas komandoje?', 'Dirbant keliems žmonėms greitai atsiranda daug šakų. Kokį darbo procesą naudojate: feature šakos, pull request peržiūros, ar tiesiog trumpalaikės užduočių šakos?', '2026-12-04', '2026-12-04', NULL, NULL, 0, 2, 5),
('Kokį kooperacinį žaidimą rekomenduotumėte?', 'Ieškome žaidimo trims ar keturiems draugams vakarui. Norėtųsi bendradarbiavimo, o ne vien konkurencijos. Tinka ir trumpesni žaidimai, kuriuos galima užbaigti per kelis vakarus.', '2026-12-05', '2026-12-05', NULL, NULL, 0, 3, 7),
('Kodėl nepriklausomi žaidimai dažnai nustebina?', 'Pastaruoju metu keli mažesni žaidimai paliko stipresnį įspūdį nei dideli leidiniai. Gal kūrėjams lengviau eksperimentuoti, kai nereikia taikytis prie milžiniškos auditorijos?', '2026-12-06', '2026-12-06', NULL, NULL, 0, 3, 2),
('Kaip geriausiai planuoti mokymosi laiką?', 'Bandau suderinti paskaitas, laboratorinius darbus ir savarankišką mokymąsi. Ar planuojate savaitę iš anksto, ar kiekvieną dieną renkatės vieną svarbiausią užduotį?', '2026-12-01', '2026-12-01', NULL, NULL, 0, 5, 4),
('Ar verta lankyti mokslo populiarinimo renginius?', 'Kartais paskaitos apie temas už studijų ribų padeda pamatyti pažįstamus dalykus kitaip. Kokiuose renginiuose ar paskaitose pastaruoju metu teko apsilankyti?', '2026-12-03', '2026-12-03', NULL, NULL, 0, 5, 6),
('Jūsų mėgstamiausi savaitgalio maršrutai Lietuvoje', 'Norisi atrasti naujų vietų trumpoms vienos dienos išvykoms. Ką rekomenduotumėte aplankyti, jeigu pradžia būtų Kaunas ir norėtųsi daugiau gamtos?', '2026-12-04', '2026-12-04', NULL, NULL, 0, 6, 7),
('Knygos, prie kurių vis sugrįžtate', 'Kokią knygą esate skaitę daugiau nei vieną kartą? Įdomu ne tik grožinė literatūra – tinka ir mokslo, technologijų ar saviugdos knygos.', '2026-12-06', '2026-12-06', NULL, NULL, 0, 6, 3),
('SSD vietos trūkumas: kaip tvarkote failus?', 'Projektai, nuotraukos ir žaidimai greitai užpildo diską. Kaip atskiriate tai, kas turi likti SSD, nuo archyvo? Ar naudojate papildomą NAS arba išorinį diską?', '2026-12-02', '2026-12-02', NULL, NULL, 0, 1, 5),
('Kada verta pereiti prie TypeScript?', 'JavaScript projektas dar nedidelis, bet jau pasitaiko klaidų dėl neteisingų objektų struktūrų. Ar TypeScript verta įsivesti iš karto, ar palaukti, kol projektas paaugs?', '2026-12-05', '2026-12-05', NULL, NULL, 0, 2, 2),
('Kaip atrandate žaidimus be reklamų?', 'Parduotuvėse vis sunkiau atskirti tikrai įdomius projektus nuo tų, kuriuos iškelia reklama. Kokius šaltinius naudojate naujiems žaidimams atrasti?', '2026-12-02', '2026-12-02', NULL, NULL, 0, 3, 3),
('Ar verta naudoti seną kompiuterį kaip namų serverį?', 'Turiu nenaudojamą kompiuterį ir svarstau jį paversti namų serveriu atsarginėms kopijoms bei kelioms paslaugoms. Į ką pirmiausia atkreipti dėmesį dėl elektros sąnaudų ir saugumo?', '2026-12-03', '2026-12-03', NULL, NULL, 0, 1, 6),
('Kaip ruošiatės techniniams atsiskaitymams?', 'Man geriausiai veikia uždavinių sprendimas, bet teorijai kartais pritrūksta laiko. Kaip paskirstote pasiruošimą tarp formulių, sąvokų ir praktinių užduočių?', '2026-12-05', '2026-12-05', NULL, NULL, 0, 5, 5),
('Kas padeda išlaikyti tvarką didesniame PHP projekte?', 'Kai puslapių ir valdiklių daugėja, lengva pradėti dubliuoti logiką. Kokias taisykles ar katalogų struktūrą naudojate, kad projektas išliktų suprantamas?', '2026-12-06', '2026-12-06', NULL, NULL, 0, 2, 7),
('Kokias funkcijas norėtumėte matyti forumuose?', 'Be įprastų komentarų ir reakcijų, kokios funkcijos iš tiesų pagerina diskusijas? Man įdomios žymos, išsaugoti įrašai ir patogesnė paieška.', '2026-12-01', '2026-12-01', NULL, NULL, 0, 6, 4),
('Kaip susikurti patogią atsarginių kopijų sistemą?', 'Svarstau automatizuoti svarbių dokumentų ir projektų kopijas. Kiek kopijų laikote, ar vieną saugote atskirai nuo kompiuterio, ir kaip tikrinate, ar jos tikrai veikia?', '2026-12-04', '2026-12-04', NULL, NULL, 0, 1, 3),
('Ar mokymuisi geriau trumpi ar ilgi projektai?', 'Trumpi projektai leidžia greitai išbandyti naują technologiją, o ilgesni priverčia spręsti architektūros ir priežiūros klausimus. Koks formatas jums davė daugiau naudos?', '2026-12-05', '2026-12-05', NULL, NULL, 0, 5, 2),
('Ką pirmiausia atnaujinate darbo vietoje?', 'Jei galėtumėte pakeisti tik vieną darbo vietos dalyką – monitorių, kėdę, klaviatūrą ar apšvietimą – ką pasirinktumėte ir kodėl?', '2026-12-07', '2026-12-07', NULL, NULL, 0, 1, 6);

-- Komentarai pridedami prie 10 iš 20 naujų įrašų.
INSERT INTO `komentaras` (`komentaro_turinys`, `ikelimo_data`, `patiktuku_skaicius`, `fk_irasas`, `fk_naudotojas`)
SELECT v.komentaras, v.diena, 0, i.id_irasas, v.naudotojas
FROM (
    SELECT 'Antras ekranas labiausiai pasiteisina, kai viename laikau kodą, kitame dokumentaciją.' AS komentaras, '2026-12-02' AS diena, 3 AS naudotojas, 'Kaip pasirinkti antrą monitorių darbui?' AS pavadinimas
    UNION ALL SELECT 'Pradėčiau nuo maršrutizatoriaus vietos ir padengimo matavimo, o tada spręsčiau dėl papildomų prieigos taškų.', '2026-12-03', 5, 'Namų tinklo atnaujinimas: nuo ko pradėti?'
    UNION ALL SELECT 'Docker Compose mažam projektui gali būti visai paprastas – ypač kai visi naudoja tą pačią DB versiją.', '2026-12-04', 2, 'Ar verta projektui naudoti Docker?'
    UNION ALL SELECT 'Mums gerai veikia trumpai gyvuojančios feature šakos ir privaloma peržiūra prieš sujungimą.', '2026-12-05', 7, 'Kaip tvarkote Git šakas komandoje?'
    UNION ALL SELECT 'Deep Rock Galactic puikiai tinka komandiniam žaidimui, ypač jei norisi koordinuoti veiksmus.', '2026-12-06', 3, 'Kokį kooperacinį žaidimą rekomenduotumėte?'
    UNION ALL SELECT 'Sutinku dėl mažų studijų – jose dažnai būna drąsesnių mechanikų ir netikėtų idėjų.', '2026-12-07', 5, 'Kodėl nepriklausomi žaidimai dažnai nustebina?'
    UNION ALL SELECT 'Man padeda 40–50 minučių blokai ir iš anksto užrašytas konkretus tikslas.', '2026-12-02', 2, 'Kaip geriausiai planuoti mokymosi laiką?'
    UNION ALL SELECT 'Viešos universitetų paskaitos dažnai būna geras būdas atrasti naują temą.', '2026-12-04', 7, 'Ar verta lankyti mokslo populiarinimo renginius?'
    UNION ALL SELECT 'Rekomenduoju Kauno marių regioninį parką – galima rasti ir trumpų, ir ilgesnių takų.', '2026-12-05', 4, 'Jūsų mėgstamiausi savaitgalio maršrutai Lietuvoje'
    UNION ALL SELECT 'Prie kai kurių knygų grįžtu dėl idėjų, o ne dėl siužeto – antrą kartą pastebi visai kitus dalykus.', '2026-12-07', 6, 'Knygos, prie kurių vis sugrįžtate'
) AS v
JOIN `irasas` i ON i.`pavadinimas` = v.pavadinimas;

-- Po 2 patiktukus kiekvienam iš 10 įrašų; patys autoriai savo įrašų nelajkina.
INSERT INTO `patiktukas` (`simbolis`, `patiktuko_data`, `fk_irasas`, `fk_komentaras`, `fk_naudotojas`)
SELECT '♡', DATE_ADD(i.`paskelbimo_data`, INTERVAL v.poslinkis DAY), i.`id_irasas`, NULL, v.naudotojas
FROM (
    SELECT 3 AS naudotojas, 1 AS poslinkis, 'Kaip pasirinkti antrą monitorių darbui?' AS pavadinimas
    UNION ALL SELECT 7, 2, 'Kaip pasirinkti antrą monitorių darbui?'
    UNION ALL SELECT 2, 1, 'Namų tinklo atnaujinimas: nuo ko pradėti?'
    UNION ALL SELECT 4, 2, 'Namų tinklo atnaujinimas: nuo ko pradėti?'
    UNION ALL SELECT 2, 1, 'Ar verta projektui naudoti Docker?'
    UNION ALL SELECT 7, 2, 'Ar verta projektui naudoti Docker?'
    UNION ALL SELECT 3, 1, 'Kaip tvarkote Git šakas komandoje?'
    UNION ALL SELECT 4, 2, 'Kaip tvarkote Git šakas komandoje?'
    UNION ALL SELECT 2, 1, 'Kokį kooperacinį žaidimą rekomenduotumėte?'
    UNION ALL SELECT 5, 2, 'Kokį kooperacinį žaidimą rekomenduotumėte?'
    UNION ALL SELECT 3, 1, 'Kodėl nepriklausomi žaidimai dažnai nustebina?'
    UNION ALL SELECT 7, 2, 'Kodėl nepriklausomi žaidimai dažnai nustebina?'
    UNION ALL SELECT 3, 1, 'Kaip geriausiai planuoti mokymosi laiką?'
    UNION ALL SELECT 6, 2, 'Kaip geriausiai planuoti mokymosi laiką?'
    UNION ALL SELECT 2, 1, 'Ar verta lankyti mokslo populiarinimo renginius?'
    UNION ALL SELECT 5, 2, 'Ar verta lankyti mokslo populiarinimo renginius?'
    UNION ALL SELECT 2, 1, 'Jūsų mėgstamiausi savaitgalio maršrutai Lietuvoje'
    UNION ALL SELECT 5, 2, 'Jūsų mėgstamiausi savaitgalio maršrutai Lietuvoje'
    UNION ALL SELECT 4, 1, 'Knygos, prie kurių vis sugrįžtate'
    UNION ALL SELECT 7, 2, 'Knygos, prie kurių vis sugrįžtate'
) AS v
JOIN `irasas` i ON i.`pavadinimas` = v.pavadinimas
WHERE i.`fk_naudotojas` <> v.naudotojas;

-- Patiktukų skaitikliai sinchronizuojami su realiais naujų įrašų patiktukais.
UPDATE `irasas` i
JOIN (
    SELECT `fk_irasas`, COUNT(*) AS kiekis
    FROM `patiktukas`
    WHERE `fk_irasas` IS NOT NULL
    GROUP BY `fk_irasas`
) p ON p.`fk_irasas` = i.`id_irasas`
SET i.`patiktuku_skaicius` = p.kiekis
WHERE i.`pavadinimas` IN (
    'Kaip pasirinkti antrą monitorių darbui?',
    'Namų tinklo atnaujinimas: nuo ko pradėti?',
    'Ar verta projektui naudoti Docker?',
    'Kaip tvarkote Git šakas komandoje?',
    'Kokį kooperacinį žaidimą rekomenduotumėte?',
    'Kodėl nepriklausomi žaidimai dažnai nustebina?',
    'Kaip geriausiai planuoti mokymosi laiką?',
    'Ar verta lankyti mokslo populiarinimo renginius?',
    'Jūsų mėgstamiausi savaitgalio maršrutai Lietuvoje',
    'Knygos, prie kurių vis sugrįžtate'
);

COMMIT;
