<?php
// «control» Įrašų valdiklis – PA „Peržiūrėti įrašą“, „Įkelti įrašą“, „Redaguoti įrašą“, „Šalinti įrašą“
class IrasuValdiklis {
    private const MAX_PAVADINIMAS = 150;
    private const MAX_TURINYS = 10000;
    private const MAX_NUOTRAUKU = 5;

    // ---------- Peržiūrėti įrašą ----------
    /** Grąžina įrašo lango duomenis arba null, jei įrašas nerastas. */
    public function perziureti(int $irasasId): ?array {
        $irasas = Irasas::rasti($irasasId);
        if (!$irasas) return null;
        Irasas::pazymetiPerskaityta($irasasId);
        return [
            'irasas' => $irasas,
            'kategorija' => Kategorija::rasti((int)$irasas['fk_kategorija']),
            'autorius' => Naudotojas::rasti((int)$irasas['fk_naudotojas']),
            'nuotraukos' => Nuotrauka::irasoNuotraukos($irasasId),
            'komentarai' => Komentaras::irasoKomentarai($irasasId),
        ];
    }

    public function galiRedaguoti(array $irasas, array $kategorija, ?array $naudotojas): bool {
        return $naudotojas !== null && (int)$irasas['fk_naudotojas'] === (int)$naudotojas['id_naudotojas'] && !$kategorija['uzrakinta'];
    }
    public function galiSalinti(array $irasas, ?array $naudotojas): bool {
        return $naudotojas !== null && ((int)$irasas['fk_naudotojas'] === (int)$naudotojas['id_naudotojas'] || $naudotojas['administratorius']);
    }

    // ---------- Įkelti įrašą ----------
    /** Patikrina, ar kategorijoje galima kurti įrašą. Grąžina klaidos tekstą arba null. */
    public function tikrintiKategorija(int $kategorijaId): ?string {
        $kategorija = Kategorija::rasti($kategorijaId);
        if (!$kategorija) return 'Kategorija nerasta.';
        if ($kategorija['uzrakinta']) return 'Kategorija uždaryta – naujų įrašų kurti negalima.';
        return null;
    }

    /** @return array{ok: bool, errors: array<string,string>, id?: int} */
    public function sukurti(array $naudotojas, array $duomenys, array $failai): array {
        $kategorijaId = (int)($duomenys['kategorija'] ?? 0);
        [$pavadinimas, $turinys, $errors] = $this->tikrintiTeksta($duomenys);
        if ($klaida = $this->tikrintiKategorija($kategorijaId)) $errors['kategorija'] = $klaida;
        $nuotraukos = $this->tikrintiNuotraukas($failai, 0, $errors);
        if ($errors) return ['ok' => false, 'errors' => $errors];

        $perkelti = [];
        db()->beginTransaction();
        try {
            $id = Irasas::sukurti($kategorijaId, (int)$naudotojas['id_naudotojas'], $pavadinimas, $turinys);
            foreach ($nuotraukos as $n) {
                $perkelti[] = $kelias = $this->perkeltiNuotrauka($n);
                Nuotrauka::sukurti($kelias, (int)$n['dydis'], $id, (int)$naudotojas['id_naudotojas']);
            }
            db()->commit();
        } catch (Throwable $ex) {
            db()->rollBack();
            $this->trintiFailus($perkelti);
            throw $ex;
        }
        $this->pranesintiPrenumeratoriams($kategorijaId, $id, $pavadinimas);
        return ['ok' => true, 'errors' => [], 'id' => $id];
    }

    // ---------- Redaguoti įrašą ----------
    /** Patikrina, ar naudotojas gali redaguoti įrašą. Grąžina klaidos tekstą arba null. */
    public function tikrintiRedagavima(?array $irasas, array $naudotojas): ?string {
        if (!$irasas) return 'Įrašas nerastas.';
        if ((int)$irasas['fk_naudotojas'] !== (int)$naudotojas['id_naudotojas']) return 'Redaguoti įrašą gali tik jo autorius.';
        $kategorija = Kategorija::rasti((int)$irasas['fk_kategorija']);
        if ($kategorija['uzrakinta']) return 'Įrašo kategorija uždaryta – redaguoti negalima.';
        return null;
    }

    /** @return array{ok: bool, errors: array<string,string>} */
    public function redaguoti(int $irasasId, array $naudotojas, array $duomenys, array $failai): array {
        $irasas = Irasas::rasti($irasasId);
        if ($klaida = $this->tikrintiRedagavima($irasas, $naudotojas)) return ['ok' => false, 'errors' => ['bendra' => $klaida]];
        [$pavadinimas, $turinys, $errors] = $this->tikrintiTeksta($duomenys);

        $salinami = array_map('intval', (array)($duomenys['salinti_nuotraukas'] ?? []));
        $likusios = count(Nuotrauka::irasoNuotraukos($irasasId)) - count($salinami);
        $nuotraukos = $this->tikrintiNuotraukas($failai, max(0, $likusios), $errors);
        if ($errors) return ['ok' => false, 'errors' => $errors];

        $perkelti = []; $istrinti = [];
        db()->beginTransaction();
        try {
            Irasas::atnaujinti($irasasId, $pavadinimas, $turinys);
            foreach ($salinami as $nuotraukaId) {
                if ($failas = Nuotrauka::salinti($nuotraukaId, $irasasId)) $istrinti[] = $failas;
            }
            foreach ($nuotraukos as $n) {
                $perkelti[] = $kelias = $this->perkeltiNuotrauka($n);
                Nuotrauka::sukurti($kelias, (int)$n['dydis'], $irasasId, (int)$naudotojas['id_naudotojas']);
            }
            db()->commit();
        } catch (Throwable $ex) {
            db()->rollBack();
            $this->trintiFailus($perkelti);
            throw $ex;
        }
        $this->trintiFailus($istrinti);
        return ['ok' => true, 'errors' => []];
    }

    // ---------- Šalinti įrašą ----------
    /** Šalina įrašą kartu su komentarais, jų cenzūros pažeidimais, patiktukais ir nuotraukomis. Grąžina kategorijos ID. */
    public function salinti(int $irasasId, array $naudotojas): ?int {
        $irasas = Irasas::rasti($irasasId);
        if (!$irasas || !$this->galiSalinti($irasas, $naudotojas)) return null;
        db()->beginTransaction();
        try {
            CenzurosPazeidimas::salintiIrasoKomentaruPazeidimus($irasasId);
            Komentaras::salintiIrasoKomentarus($irasasId);
            Patiktukas::salintiIrasoPatiktukus($irasasId);
            $failai = Nuotrauka::salintiIrasoNuotraukas($irasasId);
            Irasas::salinti($irasasId);
            db()->commit();
        } catch (Throwable $ex) {
            db()->rollBack();
            throw $ex;
        }
        $this->trintiFailus($failai);
        return (int)$irasas['fk_kategorija'];
    }

    // ---------- Pagalbinės ----------
    private function pranesintiPrenumeratoriams(int $kategorijaId, int $irasasId, string $pavadinimas): void {
        $kategorija = Kategorija::rasti($kategorijaId);
        if (!$kategorija) return;
        try {
            $siuntejas = new ElPastoSasaja();
            $nuoroda = rtrim(APP_URL, '/') . '/pages/post.php?id=' . $irasasId;
            foreach (Kategorija::prenumeratoriai($kategorijaId) as $naudotojas) {
                $tema = 'Naujas įrašas kategorijoje „' . $kategorija['pavadinimas'] . '“';
                $turinys = '<div style="font-family:Arial,sans-serif;color:#17203a"><h2>Naujas įrašas</h2>'
                    . '<p>Kategorijoje <strong>' . e($kategorija['pavadinimas']) . '</strong> paskelbtas įrašas:</p>'
                    . '<p><strong>' . e($pavadinimas) . '</strong></p>'
                    . '<p><a href="' . e($nuoroda) . '">Atidaryti įrašą</a></p></div>';
                try {
                    $siuntejas->siusti($naudotojas['el_pastas'], $tema, $turinys);
                } catch (Throwable) {
                    // Vieno gavėjo klaida neturi trukdyti kitiems pranešimams.
                }
            }
        } catch (Throwable) {
            // Kategorijos prenumeratos funkcionuoja ir tada, kai el. pašto serveris nepasiekiamas.
        }
    }

    private function tikrintiTeksta(array $duomenys): array {
        $pavadinimas = trim((string)($duomenys['pavadinimas'] ?? ''));
        $turinys = trim((string)($duomenys['turinys'] ?? ''));
        $errors = [];
        if ($pavadinimas === '') $errors['pavadinimas'] = 'Įveskite įrašo pavadinimą.';
        elseif (mb_strlen($pavadinimas) > self::MAX_PAVADINIMAS) $errors['pavadinimas'] = 'Pavadinimas per ilgas (iki ' . self::MAX_PAVADINIMAS . ' simbolių).';
        if ($turinys === '') $errors['turinys'] = 'Įveskite įrašo turinį.';
        elseif (mb_strlen($turinys) > self::MAX_TURINYS) $errors['turinys'] = 'Turinys per ilgas (iki ' . self::MAX_TURINYS . ' simbolių).';
        return [$pavadinimas, $turinys, $errors];
    }

    /** Grąžina tinkamų įkeltų failų sąrašą [tmp, ext]; klaidas įrašo į $errors. */
    private function tikrintiNuotraukas(array $failai, int $jauYra, array &$errors): array {
        $f = $failai['nuotraukos'] ?? null;
        if (!$f || !is_array($f['name'])) return [];
        $out = [];
        foreach ($f['name'] as $i => $name) {
            $r = NuotraukuSaugykla::tikrinti($name, $f['error'][$i], (int)$f['size'][$i], $f['tmp_name'][$i]);
            if (is_string($r)) $errors['nuotraukos'] = $r;
            elseif (is_array($r)) $out[] = $r;
        }
        if ($jauYra + count($out) > self::MAX_NUOTRAUKU) $errors['nuotraukos'] = 'Įrašas gali turėti ne daugiau kaip ' . self::MAX_NUOTRAUKU . ' nuotraukas.';
        return $out;
    }

    private function perkeltiNuotrauka(array $n): string { return NuotraukuSaugykla::issaugoti($n, 'irasai'); }
    private function trintiFailus(array $keliai): void { NuotraukuSaugykla::trinti($keliai); }
}
