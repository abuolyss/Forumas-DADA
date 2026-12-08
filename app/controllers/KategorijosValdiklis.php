<?php
// «control» Kategorijos valdiklis – kategorijų administravimas, prenumerata ir statistika.
class KategorijosValdiklis
{
    private const MAX_PAVADINIMAS = 100;
    private const MAX_APRASYMAS = 500;

    public function visos(): array
    {
        return Kategorija::visos();
    }

    public function gauti(int $id): ?array
    {
        return Kategorija::rasti($id);
    }

    /** Įrašų peržiūra: kategorijos įrašai pagal pasirinktą rikiavimą. */
    public function irasai(int $kategorijaId, string $rikiavimas): array
    {
        return Irasas::kategorijos($kategorijaId, $rikiavimas);
    }

    /** @return array{ok: bool, errors: array<string,string>, id?: int} */
    public function sukurti(array $naudotojas, array $duomenys): array
    {
        if (!$naudotojas['administratorius']) return ['ok' => false, 'errors' => ['bendra' => 'Veiksmas leidžiamas tik administratoriui.']];
        [$pavadinimas, $aprasymas, $errors] = $this->tikrinti($duomenys, 0);
        if ($errors) return ['ok' => false, 'errors' => $errors];
        return ['ok' => true, 'errors' => [], 'id' => Kategorija::sukurti($pavadinimas, $aprasymas)];
    }

    public function redaguoti(int $id, array $naudotojas, array $duomenys): array
    {
        if (!$naudotojas['administratorius']) return ['ok' => false, 'errors' => ['bendra' => 'Veiksmas leidžiamas tik administratoriui.']];
        if (!Kategorija::rasti($id)) return ['ok' => false, 'errors' => ['bendra' => 'Kategorija nerasta.']];
        [$pavadinimas, $aprasymas, $errors] = $this->tikrinti($duomenys, $id);
        if ($errors) return ['ok' => false, 'errors' => $errors];
        Kategorija::atnaujinti($id, $pavadinimas, $aprasymas);
        return ['ok' => true, 'errors' => []];
    }

    /** @return array{ok: bool, sekama: bool, klaida?: string} */
    public function perjungtiPrenumerata(int $id, array $naudotojas): array
    {
        $kategorija = Kategorija::rasti($id);
        if (!$kategorija) return ['ok' => false, 'sekama' => false, 'klaida' => 'Kategorija nerasta.'];
        $naudotojasId = (int)$naudotojas['id_naudotojas'];
        $sekama = Kategorija::sekama($naudotojasId, $id);
        if ($sekama) {
            Kategorija::nebesekti($naudotojasId, $id);
            return ['ok' => true, 'sekama' => false];
        }
        if (!Kategorija::sekti($naudotojasId, $id)) return ['ok' => true, 'sekama' => true];
        try {
            $siuntejas = new RekomendacijuElLaiskuSiuntejas();
            $tema = 'Prenumerata patvirtinta: ' . $kategorija['pavadinimas'];
            $nuoroda = rtrim(APP_URL, '/') . '/pages/category.php?id=' . $id;
            $turinys = '<div style="font-family:Arial,sans-serif;color:#17203a"><h2>Prenumerata patvirtinta</h2>'
                . '<p>Sekate kategoriją <strong>' . e($kategorija['pavadinimas']) . '</strong>.</p>'
                . '<p>Gausite pranešimus apie naujus įrašus šioje kategorijoje.</p>'
                . '<p><a href="' . e($nuoroda) . '">Atidaryti kategoriją</a></p></div>';
            $siuntejas->siusti($naudotojas['el_pastas'], $tema, $turinys);
            return ['ok' => true, 'sekama' => true];
        } catch (Throwable $ex) {
            return ['ok' => true, 'sekama' => true, 'klaida' => 'Prenumerata išsaugota, bet patvirtinimo laiško išsiųsti nepavyko: ' . $ex->getMessage()];
        }
    }

    public function uzdaryti(int $id, array $naudotojas): bool
    {
        $kategorija = Kategorija::rasti($id);
        if (!$naudotojas['administratorius'] || !$kategorija || $kategorija['uzrakinta']) return false;
        Kategorija::uzdaryti($id);
        return true;
    }

    public function salinti(int $id, array $naudotojas): bool
    {
        if (!$naudotojas['administratorius'] || !Kategorija::rasti($id)) return false;
        db()->beginTransaction();
        try {
            $failai = Kategorija::salintiSuSusijusiais($id);
            db()->commit();
        } catch (Throwable $ex) {
            db()->rollBack();
            throw $ex;
        }
        NuotraukuSaugykla::trinti($failai);
        return true;
    }

    private function tikrinti(array $duomenys, int $id): array
    {
        $pavadinimas = trim((string)($duomenys['pavadinimas'] ?? ''));
        $aprasymas = trim((string)($duomenys['aprasymas'] ?? ''));
        $errors = [];
        if ($pavadinimas === '') $errors['pavadinimas'] = 'Įveskite kategorijos pavadinimą.';
        elseif (mb_strlen($pavadinimas) > self::MAX_PAVADINIMAS) $errors['pavadinimas'] = 'Pavadinimas per ilgas (iki ' . self::MAX_PAVADINIMAS . ' simbolių).';
        elseif (Kategorija::pavadinimasUzimtas($pavadinimas, $id)) $errors['pavadinimas'] = 'Kategorija tokiu pavadinimu jau yra.';
        if (mb_strlen($aprasymas) > self::MAX_APRASYMAS) $errors['aprasymas'] = 'Aprašymas per ilgas (iki ' . self::MAX_APRASYMAS . ' simbolių).';
        return [$pavadinimas, $aprasymas, $errors];
    }

    /** DATE laukams naudojamos kalendorinės dienos. Dabartinis periodas apima ir šiandieną. */
    private function laikotarpioRibos(int $dienos): array
    {
        if (!in_array($dienos, [7, 30, 365], true)) $dienos = 7;
        $iki = (new DateTimeImmutable('today'))->modify('+1 day');
        $nuo = $iki->modify('-' . $dienos . ' days');
        $ankstesnisNuo = $nuo->modify('-' . $dienos . ' days');
        return [$nuo, $iki, $ankstesnisNuo];
    }

    public function skaiciuotiAugimoRodikli(int $kategorijaId, int $dienos): array
    {
        [$nuo, $iki, $ankstesnisNuo] = $this->laikotarpioRibos($dienos);
        $dabartinis = Kategorija::augimoBaloDuomenis($kategorijaId, $nuo->format('Y-m-d'), $iki->format('Y-m-d'));
        $ankstesnis = Kategorija::augimoBaloDuomenis($kategorijaId, $ankstesnisNuo->format('Y-m-d'), $nuo->format('Y-m-d'));

        if ($ankstesnis === 0) {
            return ['dabartinis' => $dabartinis, 'ankstesnis' => 0, 'rodiklis' => null, 'busena' => $dabartinis > 0 ? 'nauja_veikla' : 'nera_duomenu'];
        }

        $rodiklis = (($dabartinis - $ankstesnis) / $ankstesnis) * 100;
        return ['dabartinis' => $dabartinis, 'ankstesnis' => $ankstesnis, 'rodiklis' => round($rodiklis, 2), 'busena' => 'apskaiciuota'];
    }

    public function skaiciuotiIsitraukimoBala(int $kategorijaId, int $dienos): array
    {
        [$nuo, $iki] = $this->laikotarpioRibos($dienos);
        $d = Kategorija::isitraukimoDuomenys($kategorijaId, $nuo->format('Y-m-d'), $iki->format('Y-m-d'));
        $irasai = (int)($d['irasu_skaicius'] ?? 0);
        $komentarai = (int)($d['komentaru_skaicius'] ?? 0);
        $irasuPatiktukai = (int)($d['irasu_patiktukai'] ?? 0);

        if ($irasai === 0) return ['balas' => null, 'busena' => 'nera_duomenu'];

        $balas = ($irasuPatiktukai + 2 * $komentarai) / $irasai;
        return ['balas' => round($balas, 2), 'busena' => 'apskaiciuota', 'irasai' => $irasai, 'komentarai' => $komentarai, 'irasu_patiktukai' => $irasuPatiktukai];
    }

    /** Grąžina visas pasirinkto periodo dienas, įskaitant dienas be veiklos. */
    public function gautiGrafikoDuomenis(int $kategorijaId, int $dienos): array
    {
        [$nuo, $iki] = $this->laikotarpioRibos($dienos);
        $eilutes = Kategorija::statistikosGrafikoDuomenys($kategorijaId, $nuo->format('Y-m-d'), $iki->format('Y-m-d'));
        $pagalData = [];
        foreach ($eilutes as $eilute) $pagalData[$eilute['diena']] = $eilute;

        $rezultatai = [];
        for ($data = $nuo; $data < $iki; $data = $data->modify('+1 day')) {
            $raktas = $data->format('Y-m-d');
            $eilute = $pagalData[$raktas] ?? [];
            $rezultatai[] = [
                'data' => $raktas,
                'diena' => $data->format('d.m'),
                'irasai' => (int)($eilute['irasai'] ?? 0),
                'komentarai' => (int)($eilute['komentarai'] ?? 0),
                'patiktukai' => (int)($eilute['patiktukai'] ?? 0)
            ];
        }
        return $rezultatai;
    }
}
