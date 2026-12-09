# DADA forumas

PHP 8.1+ (be karkaso), MySQL/MariaDB, HTML/CSS/JS. Architektūra – MVC pagal analizės diagramas: «boundary» – puslapiai, «control» – valdikliai, «entity» – esybių klasės.

## Paleidimas (XAMPP, Windows)

1. Projektą nukopijuokite į `C:\xampp\htdocs\DADA\` (taip, kad `index.php` būtų tiesiai `DADA` aplanke).
2. XAMPP Control Panel → **Apache** ir **MySQL** → Start.
3. Atidarykite `http://localhost/phpmyadmin` → **Import** → pasirinkite `database/dada.sql` → **Import**. Sukuriama duomenų bazė `dada` su testiniais duomenimis. (Pakartotinis importas atkuria pradinę būseną.)
4. Atidarykite `http://localhost/DADA/`.
5. El. laiškų bandymams projekto kataloge paleiskite `composer install`.

DB prisijungimas – `config.php` (XAMPP numatytieji: `root`, be slaptažodžio). Asmeniniai nustatymai (pvz. API raktas) – `config.local.php` (žr. `config.local.example.php`); šis failas į GitHub nekeliamas.

**Atnaujinus kodą, kuriame pasikeitė `database/dada.sql`, jį reikia importuoti iš naujo** (esami duomenys ištrinami).

**Testinės paskyros** (slaptažodis visoms: `slaptazodis123`): `admin` (administratorius), `Aistė V.`, `Mantas K.`, `Rūta S.`, `Lukas P.`, `Gabija N.` (privati paskyra), `Tomas B.`. Galima jungtis ir el. paštu (pvz. `aiste.v@pastas.lt`).

**Cenzūros filtro LLM:** nukopijuokite `config.local.example.php` į `config.local.php` ir įrašykite OpenRouter raktą bei nemokamo modelio ID (instrukcija faile). Be rakto naudojamas vietinis lietuviškų galūnių atmetimas – filtras veikia bet kuriuo atveju. LLM klaidos rašomos į Apache error.log (`[DADA] LLM sąsaja`).

### El. laiškų bandymas su Mailpit

1. Įdiekite Mailpit iš [oficialių Windows leidimų](https://github.com/axllent/mailpit/releases/latest) ir paleiskite `mailpit.exe`, arba paleiskite jį su Docker:
   ```powershell
   docker run --rm --name dada-mailpit -p 127.0.0.1:8025:8025 -p 127.0.0.1:1025:1025 axllent/mailpit
   ```
   SMTP adresas yra `127.0.0.1:1025`; laiškų peržiūros langas – `http://localhost:8025`.
2. Numatytieji `config.php` nustatymai jau nurodo vietinį Mailpit. Jei projektas pasiekiamas ne per `http://localhost/Forumas-DADA`, nustatykite teisingą `APP_URL` reikšmę faile `config.local.php`.
3. Prisijunkite kaip administratorius, atidarykite **Rekomendacijos** ir spauskite **Siųsti bandomuosius laiškus visiems**.
4. Peržiūrėkite gautus laiškus Mailpit lange. Siuntimo funkcija priima tik vietinį SMTP serverį ir neleidžia netyčia siųsti į išorinį pašto serverį.

## Struktūra

| Sluoksnis | Failai |
|---|---|
| «boundary» (langai) | `index.php`, `pages/*.php`, `admin/*.php`; modalinės formos – `<template>` tų puslapių viduje |
| «boundary» (išorinės sąsajos) | `app/boundaries/LlmSasaja.php` (LLM sąsaja), `app/boundaries/ElPastoSasaja.php` (El. pašto sąsaja) |
| «control» | `app/controllers/` – Registracijos, Prisijungimo, Įrašų, Komentarų, Kategorijos, Kategorijos statistikos, Paskyros, Patiktukų, Rekomendacijų valdikliai |
| Savaitinės rekomendacijos | `cron/rekomendacijos.php` – Windows Task Scheduler kas savaitę: `C:\xampp\php\php.exe C:\xampp\htdocs\Forumas-DADA\cron\rekomendacijos.php` |
| «entity» | `app/models/` – Naudotojas, ProfilioSuasmeninimai, Kategorija, Irasas, Komentaras, Nuotrauka, Patiktukas, NecenzurinisZodis, CenzurosPazeidimas |
| DB schema + testiniai duomenys | `database/dada.sql` – lentelių ir stulpelių pavadinimai kaip ataskaitos DB schemoje (4.2 pav.) |

## Realizuota

- **Bendra:** registracija, prisijungimas, atsijungimas (slaptažodžiai – `password_hash`, CSRF apsauga, sesijos); visi langai rodo duomenis iš DB.
- **Įrašai:** peržiūra, įkėlimas (su nuotraukomis), redagavimas (tik autorius, kategorija neuždaryta), šalinimas (autorius arba administratorius).
- **Komentarai:** įkėlimas su cenzūros filtru (sudėtinė funkcija), redagavimas (tik autorius; naujas tekstas taip pat tikrinamas filtru), šalinimas (tik autorius), patiktukai įrašams ir komentarams.
- **Kategorijos:** kūrimas, redagavimas, uždarymas, šalinimas (kartu su visais susijusiais duomenimis) – tik administratorius.
- **Paskyra:** peržiūra (privačios paskyros pranešimas), redagavimas (slapyvardis, slaptažodis, aprašymas, spalvos, nuotraukos, privatumas), pakvietimas į draugus, išmetimas iš draugų.
- **Rekomendacijos:** administratorius gali peržiūrėti ir siųsti rekomendacijų el. laiškus visiems naudotojams į vietinį SMTP (`admin/recommendations.php`). Pašto pristatymui į realias dėžutes ir savaitiniam siuntimui reikėtų atskiro tiekėjo bei planuoklio. Duomenų bazės schemos keisti nereikia. Įrašai, su kuriais naudotojas jau sąveikavo, praleidžiami.

### Cenzūros filtras
Ilgio patikrinimas → normalizavimas (skaičiai/simboliai vietoj raidžių, pasikartojančios raidės, raidės atskirtos tarpais ar skyrybos ženklais, diakritika) → šaknys per LLM sąsają → palyginimas su „Necenzūrinis žodis“ → „Cenzūros pažeidimas“ registravimas → maskavimas (lengvas: paliekama pirma ir paskutinė raidė, sunkus: visas žodis) → išsaugojimas.

## TODO – sudėtinės funkcijos (kitų komandos narių dalys)

- **Kategorijos sekimas:** prenumerata + pranešimai el. paštu apie naujus įrašus (`KategorijosValdiklis`, mygtukas „Sekti kategoriją“).
- **Kategorijos statistika:** įsitraukimo balo ir augimo rodiklio skaičiavimas (`KategorijosValdiklis`, `pages/category-statistics.php`; dabar rodomos DB reikšmės).
- Aplankytų kategorijų fiksavimas (rekomendacijose naudojami tik esami DB įrašai, įskaitant testinius duomenis; nauji apsilankymai kol kas nefiksuojami).
