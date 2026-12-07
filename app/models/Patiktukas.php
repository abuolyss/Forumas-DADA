<?php
// «entity» Patiktukas (įrašo arba komentaro)
class Patiktukas {
    private static function stulpelis(string $tipas): string { return $tipas === 'komentaras' ? 'fk_komentaras' : 'fk_irasas'; }

    public static function rasti(string $tipas, int $elementoId, int $naudotojasId): ?int {
        $st = db()->prepare('SELECT id_patiktukas FROM patiktukas WHERE ' . self::stulpelis($tipas) . ' = ? AND fk_naudotojas = ?');
        $st->execute([$elementoId, $naudotojasId]);
        $id = $st->fetchColumn();
        return $id === false ? null : (int)$id;
    }
    public static function sukurti(string $tipas, int $elementoId, int $naudotojasId): void {
        db()->prepare('INSERT INTO patiktukas (simbolis, patiktuko_data, ' . self::stulpelis($tipas) . ', fk_naudotojas) VALUES (?, ?, ?, ?)')
            ->execute(['♡', today(), $elementoId, $naudotojasId]);
    }
    public static function salinti(int $id): void {
        db()->prepare('DELETE FROM patiktukas WHERE id_patiktukas = ?')->execute([$id]);
    }
    /** Naudotojo patiktų elementų ID sąrašas (sąsajai pažymėti). */
    public static function naudotojoPatikti(string $tipas, array $elementuId, int $naudotojasId): array {
        if (!$elementuId) return [];
        $in = implode(',', array_fill(0, count($elementuId), '?'));
        $col = self::stulpelis($tipas);
        $st = db()->prepare("SELECT $col FROM patiktukas WHERE fk_naudotojas = ? AND $col IN ($in)");
        $st->execute([$naudotojasId, ...array_values($elementuId)]);
        return array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
    }
    public static function salintiIrasoPatiktukus(int $irasasId): void {
        db()->prepare('DELETE FROM patiktukas WHERE fk_irasas = ?')->execute([$irasasId]);
        db()->prepare('DELETE p FROM patiktukas p JOIN komentaras c ON c.id_komentaras = p.fk_komentaras WHERE c.fk_irasas = ?')->execute([$irasasId]);
    }
    public static function salintiKomentaroPatiktukus(int $komentarasId): void {
        db()->prepare('DELETE FROM patiktukas WHERE fk_komentaras = ?')->execute([$komentarasId]);
    }
}
