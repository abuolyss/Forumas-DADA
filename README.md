# DADA forumas

PHP 8.1+ (be karkaso), MySQL/MariaDB, HTML/CSS/JS. Architektūra – MVC pagal analizės diagramas: «boundary» – puslapiai, «control» – valdikliai, «entity» – esybių klasės.

## Paleidimas (XAMPP, Windows)

1. Projektą nukopijuokite į `C:\xampp\htdocs\DADA\` (taip, kad `index.php` būtų tiesiai `DADA` aplanke).
2. XAMPP Control Panel → **Apache** ir **MySQL** → Start.
3. Atidarykite `http://localhost/phpmyadmin` → **Import** → pasirinkite `database/dada.sql` → **Import**. Sukuriama duomenų bazė `dada` su testiniais duomenimis. (Pakartotinis importas atkuria pradinę būseną.)
4. Atidarykite `http://localhost/DADA/`.

DB prisijungimas – `config.php` (XAMPP numatytieji: `root`, be slaptažodžio). Asmeniniai nustatymai (pvz. API raktas) – `config.local.php` (žr. `config.local.example.php`); šis failas į GitHub nekeliamas.

**Atnaujinus kodą, kuriame pasikeitė `database/dada.sql`, jį reikia importuoti iš naujo** (esami duomenys ištrinami).

**Testinės paskyros** (slaptažodis visoms: `slaptazodis123`): `admin` (administratorius), `Aistė V.`, `Mantas K.`, `Rūta S.`, `Lukas P.`, `Gabija N.` (privati paskyra), `Tomas B.`. Galima jungtis ir el. paštu (pvz. `aiste.v@pastas.lt`).

**Cenzūros filtro LLM:** nukopijuokite `config.local.example.php` į `config.local.php` ir įrašykite OpenRouter raktą bei nemokamo modelio ID (instrukcija faile). Be rakto naudojamas vietinis lietuviškų galūnių atmetimas – filtras veikia bet kuriuo atveju. LLM klaidos rašomos į Apache error.log (`[DADA] LLM sąsaja`).

## Struktūra

| Sluoksnis | Failai |
|---|---|
| «boundary» (langai) | `index.php`, `pages/*.php`, `admin/*.php`; modalinės formos – `<template>` tų puslapių viduje |
| «boundary» (išorinė sąsaja) | `app/boundaries/LlmSasaja.php` |
| «control» | `app/controllers/` – Registracijos, Prisijungimo, Įrašų, Komentarų, Kategorijos, Paskyros, Patiktukų, Rekomendacijų valdikliai |
| «entity» | `app/models/` – Naudotojas, ProfilioSuasmeninimai, Kategorija, Irasas, Komentaras, Nuotrauka, Patiktukas, NecenzurinisZodis, CenzurosPazeidimas |
| DB schema + testiniai duomenys | `database/dada.sql` |

## Realizuota

- **Bendra:** registracija, prisijungimas, atsijungimas (slaptažodžiai – `password_hash`, CSRF apsauga, sesijos); visi langai rodo duomenis iš DB.
- **Įrašai:** peržiūra, įkėlimas (su nuotraukomis), redagavimas (tik autorius, kategorija neuždaryta), šalinimas (autorius arba administratorius).
- **Komentarai:** įkėlimas su cenzūros filtru (sudėtinė funkcija), redagavimas (tik autorius; naujas tekstas taip pat tikrinamas filtru), šalinimas (tik autorius), patiktukai įrašams ir komentarams.
- **Kategorijos:** kūrimas, redagavimas, uždarymas, šalinimas (kartu su visais susijusiais duomenimis) – tik administratorius.
- **Paskyra:** peržiūra (privačios paskyros pranešimas), redagavimas (slapyvardis, slaptažodis, aprašymas, spalvos, nuotraukos, privatumas), pakvietimas į draugus, išmetimas iš draugų.

### Cenzūros filtras
Ilgio patikrinimas → normalizavimas (skaičiai/simboliai vietoj raidžių, pasikartojančios raidės, raidės atskirtos tarpais ar skyrybos ženklais, diakritika) → šaknys per LLM sąsają → palyginimas su „Necenzūrinis žodis“ → „Cenzūros pažeidimas“ registravimas → maskavimas (lengvas: paliekama pirma ir paskutinė raidė, sunkus: visas žodis) → išsaugojimas.

## TODO – sudėtinės funkcijos (kitų komandos narių dalys)

- **Kategorijos sekimas:** prenumerata + pranešimai el. paštu apie naujus įrašus (`KategorijosValdiklis`, mygtukas „Sekti kategoriją“).
- **Kategorijos statistika:** įsitraukimo balo ir augimo rodiklio skaičiavimas (`KategorijosValdiklis`, `pages/category-statistics.php`; dabar rodomos DB reikšmės).
- **Įrašų rekomendacija:** savaitinės rekomendacijos el. paštu (`RekomendacijuValdiklis`).
- Aplankytų kategorijų fiksavimas (reikalingas rekomendacijoms; testiniai duomenys jau yra DB).
