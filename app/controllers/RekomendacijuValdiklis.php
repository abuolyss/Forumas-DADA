<?php
// «control» Rekomendacijų valdiklis – generuoja savaitinio el. laiško peržiūras.
class RekomendacijuValdiklis {
    private const LIMIT = 3;

    public function htmlTurinys(array $email): string {
        $appUrl = rtrim(APP_URL, '/');
        ob_start();
        include __DIR__ . '/../templates/rekomendaciju-el-laiskas.php';
        return (string)ob_get_clean();
    }

    public function perziurosVisiems(): array {
        $emails = [];
        foreach (Naudotojas::visi() as $naudotojas) {
            $emails[] = [
                'naudotojas' => $naudotojas,
                'tema' => 'DADA įrašai pagal jūsų pomėgius',
                'irasai' => $this->rekomenduojamiIrasai((int)$naudotojas['id_naudotojas']),
            ];
        }
        return $emails;
    }

    /** @return array{issiusti: array, klaidos: array} */
    public function siustiVisiems(): array {
        $siuntejas = new RekomendacijuElLaiskuSiuntejas();
        $issiusti = [];
        $klaidos = [];
        foreach ($this->perziurosVisiems() as $email) {
            $recipient = $email['naudotojas']['el_pastas'];
            try {
                $siuntejas->siusti($recipient, $email['tema'], $this->htmlTurinys($email));
                $issiusti[] = $recipient;
            } catch (RuntimeException $ex) {
                $klaidos[] = ['gavejas' => $recipient, 'klaida' => $ex->getMessage()];
            }
        }
        return ['issiusti' => $issiusti, 'klaidos' => $klaidos];
    }

    private function rekomenduojamiIrasai(int $naudotojasId): array {
        $veikla = db()->prepare(
            'SELECT veikla.id_kategorija, SUM(veikla.svoris) AS balas
             FROM (
                 SELECT fk_kategorija AS id_kategorija, 5 AS svoris FROM kategorijos_prenumerata WHERE fk_naudotojas = ?
                 UNION ALL
                 SELECT fk_kategorija, 4 FROM irasas WHERE fk_naudotojas = ?
                 UNION ALL
                 SELECT i.fk_kategorija, 3 FROM komentaras c JOIN irasas i ON i.id_irasas = c.fk_irasas WHERE c.fk_naudotojas = ?
                 UNION ALL
                 SELECT i.fk_kategorija, 3 FROM patiktukas p JOIN irasas i ON i.id_irasas = p.fk_irasas WHERE p.fk_naudotojas = ?
                 UNION ALL
                 SELECT i.fk_kategorija, 2 FROM patiktukas p JOIN komentaras c ON c.id_komentaras = p.fk_komentaras JOIN irasas i ON i.id_irasas = c.fk_irasas WHERE p.fk_naudotojas = ?
                 UNION ALL
                 SELECT fk_kategorija, 1 FROM aplankytos_kategorijos WHERE fk_naudotojas = ?
             ) AS veikla
             GROUP BY veikla.id_kategorija'
        );
        $veikla->execute(array_fill(0, 6, $naudotojasId));
        $kategorijuBalai = [];
        foreach ($veikla->fetchAll() as $eilute) {
            $kategorijuBalai[(int)$eilute['id_kategorija']] = (int)$eilute['balas'];
        }

        $st = db()->prepare(
            'SELECT i.id_irasas, i.pavadinimas, i.iraso_turinys, i.fk_kategorija, i.paskelbimo_data,
                    i.patiktuku_skaicius, k.pavadinimas AS kategorija,
                    (SELECT COUNT(*) FROM komentaras c WHERE c.fk_irasas = i.id_irasas) AS komentaru_skaicius
             FROM irasas i
             JOIN kategorija k ON k.id_kategorija = i.fk_kategorija
             WHERE i.fk_naudotojas <> ? AND k.uzrakinta = FALSE
               AND NOT EXISTS (
                   SELECT 1 FROM patiktukas p
                   WHERE p.fk_naudotojas = ? AND p.fk_irasas = i.id_irasas
               )
               AND NOT EXISTS (
                   SELECT 1 FROM komentaras c
                   WHERE c.fk_naudotojas = ? AND c.fk_irasas = i.id_irasas
               )
               AND NOT EXISTS (
                   SELECT 1 FROM patiktukas p
                   JOIN komentaras c ON c.id_komentaras = p.fk_komentaras
                   WHERE p.fk_naudotojas = ? AND c.fk_irasas = i.id_irasas
               )'
        );
        $st->execute([$naudotojasId, $naudotojasId, $naudotojasId, $naudotojasId]);
        $irasai = $st->fetchAll();

        foreach ($irasai as &$irasas) {
            $irasas['veiklos_balas'] = $kategorijuBalai[(int)$irasas['fk_kategorija']] ?? 0;
        }
        unset($irasas);

        usort($irasai, static function (array $a, array $b): int {
            $byInterest = (int)$b['veiklos_balas'] <=> (int)$a['veiklos_balas'];
            if ($byInterest !== 0) return $byInterest;

            $engagementA = (int)$a['patiktuku_skaicius'] + (int)$a['komentaru_skaicius'];
            $engagementB = (int)$b['patiktuku_skaicius'] + (int)$b['komentaru_skaicius'];
            $byEngagement = $engagementB <=> $engagementA;
            return $byEngagement !== 0 ? $byEngagement : strcmp($b['paskelbimo_data'], $a['paskelbimo_data']);
        });

        $irasai = array_slice($irasai, 0, self::LIMIT);
        foreach ($irasai as &$irasas) {
            $irasas['priezastis'] = $irasas['veiklos_balas'] > 0
                ? 'Pagal veiklą kategorijoje „' . $irasas['kategorija'] . '“'
                : 'Populiarus bendruomenės įrašas';
        }
        unset($irasas);
        return $irasai;
    }
}
