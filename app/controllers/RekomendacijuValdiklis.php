<?php
// «control» Rekomendacijų valdiklis – PA „Rekomenduoti įrašą“: kas savaitę analizuoja naudotojo veiklą,
// generuoja rekomendacijas, išsaugo jas (esybė „Rekomendacija“) ir siunčia el. laišką per El. pašto sąsają.
// Savaitinis paleidimas: cron/rekomendacijos.php (Windows Task Scheduler).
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
        $siuntejas = new ElPastoSasaja();
        $issiusti = [];
        $klaidos = [];
        foreach ($this->perziurosVisiems() as $email) {
            $recipient = $email['naudotojas']['el_pastas'];
            try {
                $html = $this->htmlTurinys($email);
                $siuntejas->siusti($recipient, $email['tema'], $html);
                $this->issaugotiRekomendacija((int)$email['naudotojas']['id_naudotojas'], $html, array_column($email['irasai'], 'id_irasas'));
                $issiusti[] = $recipient;
            } catch (RuntimeException $ex) {
                $klaidos[] = ['gavejas' => $recipient, 'klaida' => $ex->getMessage()];
            }
        }
        return ['issiusti' => $issiusti, 'klaidos' => $klaidos];
    }

    private function issaugotiRekomendacija(int $naudotojasId, string $laiskas, array $irasuId): void {
        db()->prepare('INSERT INTO `Rekomendacija` (Laisko_turinys, Rekomenduojami_irasai, Gavimo_data, fk_Naudotojasid_Naudotojas) VALUES (?, ?, ?, ?)')
            ->execute([$laiskas, implode(',', array_map('intval', $irasuId)) ?: null, today(), $naudotojasId]);
    }

    private function rekomenduojamiIrasai(int $naudotojasId): array {
        $veikla = db()->prepare(
            'SELECT veikla.id_kategorija, SUM(veikla.svoris) AS balas
             FROM (
                 SELECT fk_Kategorijaid_Kategorija AS id_kategorija, 5 AS svoris FROM `Kategorijos_prenumerata` WHERE fk_Naudotojasid_Naudotojas = ?
                 UNION ALL
                 SELECT ki.fk_Kategorijaid_Kategorija, 4 FROM `Irasas` i JOIN `Kategorija-irasas` ki ON ki.`fk_Įrašasid_Įrašas` = i.id_Irasas WHERE i.fk_Naudotojasid_Naudotojas = ?
                 UNION ALL
                 SELECT ki.fk_Kategorijaid_Kategorija, 3 FROM `Komentaras` c JOIN `Kategorija-irasas` ki ON ki.`fk_Įrašasid_Įrašas` = c.`fk_Įrašasid_Įrašas` WHERE c.fk_Naudotojasid_Naudotojas = ?
                 UNION ALL
                 SELECT ki.fk_Kategorijaid_Kategorija, 3 FROM `Patiktukas` p JOIN `Kategorija-irasas` ki ON ki.`fk_Įrašasid_Įrašas` = p.`fk_Įrašasid_Įrašas` WHERE p.fk_Naudotojasid_Naudotojas = ? AND p.fk_Komentarasid_Komentaras IS NULL
                 UNION ALL
                 SELECT ki.fk_Kategorijaid_Kategorija, 2 FROM `Patiktukas` p JOIN `Kategorija-irasas` ki ON ki.`fk_Įrašasid_Įrašas` = p.`fk_Įrašasid_Įrašas` WHERE p.fk_Naudotojasid_Naudotojas = ? AND p.fk_Komentarasid_Komentaras IS NOT NULL
                 UNION ALL
                 SELECT fk_Kategorijaid_Kategorija, 1 FROM `Aplankytos_kategorijos` WHERE fk_Naudotojasid_Naudotojas = ?
             ) AS veikla
             GROUP BY veikla.id_kategorija'
        );
        $veikla->execute(array_fill(0, 6, $naudotojasId));
        $kategorijuBalai = [];
        foreach ($veikla->fetchAll() as $eilute) {
            $kategorijuBalai[(int)$eilute['id_kategorija']] = (int)$eilute['balas'];
        }

        $st = db()->prepare(
            'SELECT i.id_Irasas AS id_irasas, i.Pavadinimas AS pavadinimas, i.Iraso_turinys AS iraso_turinys, ki.fk_Kategorijaid_Kategorija AS fk_kategorija,
                    i.Paskelbimo_data AS paskelbimo_data, i.Patiktuku_skaicius AS patiktuku_skaicius, k.Pavadinimas AS kategorija,
                    COALESCE(i.Komentaru_skaicius, 0) AS komentaru_skaicius
             FROM `Irasas` i
             JOIN `Kategorija-irasas` ki ON ki.`fk_Įrašasid_Įrašas` = i.id_Irasas
             JOIN `Kategorija` k ON k.id_Kategorija = ki.fk_Kategorijaid_Kategorija
             WHERE i.fk_Naudotojasid_Naudotojas <> ? AND k.Uzrakinta = FALSE
               AND NOT EXISTS (SELECT 1 FROM `Patiktukas` p WHERE p.fk_Naudotojasid_Naudotojas = ? AND p.`fk_Įrašasid_Įrašas` = i.id_Irasas)
               AND NOT EXISTS (SELECT 1 FROM `Komentaras` c WHERE c.fk_Naudotojasid_Naudotojas = ? AND c.`fk_Įrašasid_Įrašas` = i.id_Irasas)'
        );
        $st->execute([$naudotojasId, $naudotojasId, $naudotojasId]);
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
