<?php
// «control» Patiktukų valdiklis – PA „Uždėti patiktuką“
class PatiktukuValdiklis {
    /**
     * Uždeda patiktuką, o jei jis jau uždėtas – nuima. Grąžina atnaujintą būseną ir skaičių.
     * @return array{ok: bool, error?: string, patinka?: bool, skaicius?: int}
     */
    public function perjungti(string $tipas, int $elementoId, array $naudotojas): array {
        if (!in_array($tipas, ['irasas', 'komentaras'], true)) return ['ok' => false, 'error' => 'Neteisingas elementas.'];
        $elementas = $tipas === 'irasas' ? Irasas::rasti($elementoId) : Komentaras::rasti($elementoId);
        if (!$elementas) return ['ok' => false, 'error' => 'Elementas nerastas.'];
        $naudotojasId = (int)$naudotojas['id_naudotojas'];

        db()->beginTransaction();
        try {
            $esamas = Patiktukas::rasti($tipas, $elementoId, $naudotojasId);
            if ($esamas === null) {
                Patiktukas::sukurti($tipas, $elementoId, $naudotojasId);
                $pokytis = 1;
            } else {
                Patiktukas::salinti($esamas);
                $pokytis = -1;
            }
            $tipas === 'irasas' ? Irasas::keistiPatiktukuSkaiciu($elementoId, $pokytis) : Komentaras::keistiPatiktukuSkaiciu($elementoId, $pokytis);
            db()->commit();
        } catch (Throwable $ex) {
            db()->rollBack();
            throw $ex;
        }
        $atnaujintas = $tipas === 'irasas' ? Irasas::rasti($elementoId) : Komentaras::rasti($elementoId);
        return ['ok' => true, 'patinka' => $pokytis === 1, 'skaicius' => (int)$atnaujintas['patiktuku_skaicius']];
    }
}
