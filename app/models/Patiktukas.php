<?php
// «entity» Patiktukas (įrašo patiktukas; fk_Komentarasid_Komentaras paliekamas NULL)
class Patiktukas {
    private static function stulpelis(string $tipas): string { return $tipas === 'komentaras' ? 'fk_Komentarasid_Komentaras' : '`fk_Įrašasid_Įrašas`'; }

    public static function rasti(string $tipas, int $elementoId, int $naudotojasId): ?int {
        $extra = $tipas === 'komentaras' ? '' : ' AND fk_Komentarasid_Komentaras IS NULL';
        $st = db()->prepare('SELECT id_Patiktukas FROM `Patiktukas` WHERE ' . self::stulpelis($tipas) . ' = ? AND fk_Naudotojasid_Naudotojas = ?' . $extra);
        $st->execute([$elementoId, $naudotojasId]);
        $id = $st->fetchColumn();
        return $id === false ? null : (int)$id;
    }
    public static function sukurti(string $tipas, int $elementoId, int $naudotojasId): void {
        if ($tipas === 'komentaras') {
            $komentaras = Komentaras::rasti($elementoId);
            db()->prepare('INSERT INTO `Patiktukas` (Simbolis, Patiktuko_data, fk_Naudotojasid_Naudotojas, `fk_Įrašasid_Įrašas`, fk_Komentarasid_Komentaras) VALUES (?, ?, ?, ?, ?)')
                ->execute(['♡', today(), $naudotojasId, (int)$komentaras['fk_irasas'], $elementoId]);
            return;
        }
        db()->prepare('INSERT INTO `Patiktukas` (Simbolis, Patiktuko_data, fk_Naudotojasid_Naudotojas, `fk_Įrašasid_Įrašas`) VALUES (?, ?, ?, ?)')
            ->execute(['♡', today(), $naudotojasId, $elementoId]);
    }
    public static function salinti(int $id): void {
        db()->prepare('DELETE FROM `Patiktukas` WHERE id_Patiktukas = ?')->execute([$id]);
    }
    /** Naudotojo patiktų elementų ID sąrašas (sąsajai pažymėti). */
    public static function naudotojoPatikti(string $tipas, array $elementuId, int $naudotojasId): array {
        if (!$elementuId) return [];
        $in = implode(',', array_fill(0, count($elementuId), '?'));
        $col = self::stulpelis($tipas);
        $extra = $tipas === 'komentaras' ? '' : ' AND fk_Komentarasid_Komentaras IS NULL';
        $st = db()->prepare("SELECT $col FROM `Patiktukas` WHERE fk_Naudotojasid_Naudotojas = ? AND $col IN ($in)$extra");
        $st->execute([$naudotojasId, ...array_values($elementuId)]);
        return array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
    }
    public static function salintiIrasoPatiktukus(int $irasasId): void {
        db()->prepare('DELETE FROM `Patiktukas` WHERE `fk_Įrašasid_Įrašas` = ?')->execute([$irasasId]);
    }
    public static function salintiKomentaroPatiktukus(int $komentarasId): void {
        db()->prepare('DELETE FROM `Patiktukas` WHERE fk_Komentarasid_Komentaras = ?')->execute([$komentarasId]);
    }
}
