<?php
// «entity» Nuotrauka
class Nuotrauka {
    public static function irasoNuotraukos(int $irasasId): array {
        $st = db()->prepare('SELECT * FROM nuotrauka WHERE fk_irasas = ? ORDER BY id_nuotrauka');
        $st->execute([$irasasId]);
        return $st->fetchAll();
    }
    public static function sukurti(string $failas, int $irasasId, int $naudotojasId): void {
        db()->prepare('INSERT INTO nuotrauka (failas, fk_irasas, fk_naudotojas) VALUES (?, ?, ?)')->execute([$failas, $irasasId, $naudotojasId]);
    }
    public static function salinti(int $id, int $irasasId): ?string {
        $st = db()->prepare('SELECT failas FROM nuotrauka WHERE id_nuotrauka = ? AND fk_irasas = ?');
        $st->execute([$id, $irasasId]);
        $failas = $st->fetchColumn();
        if ($failas === false) return null;
        db()->prepare('DELETE FROM nuotrauka WHERE id_nuotrauka = ?')->execute([$id]);
        return $failas;
    }
    public static function salintiIrasoNuotraukas(int $irasasId): array {
        $failai = array_column(self::irasoNuotraukos($irasasId), 'failas');
        db()->prepare('DELETE FROM nuotrauka WHERE fk_irasas = ?')->execute([$irasasId]);
        return $failai;
    }
}
