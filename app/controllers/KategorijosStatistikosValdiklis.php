<?php
// «control» Kategorijos statistikos valdiklis – PA „Peržiūrėti kategorijos statistiką“ (įsitraukimo balas, augimo rodiklis, grafikai).
class KategorijosStatistikosValdiklis
{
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

    /** Apskaičiuoja abu rodiklius ir išsaugo juos esybėje „Kategorija“. */
    public function atnaujintiRodiklius(int $kategorijaId, int $dienos = 7): array
    {
        $isitraukimas = $this->skaiciuotiIsitraukimoBala($kategorijaId, $dienos);
        $augimas = $this->skaiciuotiAugimoRodikli($kategorijaId, $dienos);
        Kategorija::issaugotiRodiklius($kategorijaId, $isitraukimas['balas'], $augimas['rodiklis']);
        return [$isitraukimas, $augimas];
    }
}
